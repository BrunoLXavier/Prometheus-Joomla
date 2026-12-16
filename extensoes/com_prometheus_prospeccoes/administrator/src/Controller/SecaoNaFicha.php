<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Controller;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ChavesDosTextos;
use Prometheus\Component\Prospeccoes\Administrator\Model\ProspeccaoModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que a edição de uma seção pede além do ciclo do núcleo: a prospecção encerrada só edita as Observações (RN-72,
 * decisão 6C) e a Temperatura só se responde como Líder (decisão 8C), ao abrir e ao gravar, mesmo pela URL direta; e
 * a decisão da Coordenação gravada na Triagem, que pode encerrar a prospecção (RN-60, decisão 3C); o aviso do ticket
 * médio, que sai depois da gravação (RN-11); e as fontes de receita do Comercial (RN-28).
 */
trait SecaoNaFicha
{
    /** Se a decisão da Coordenação gravada agora encerrou a prospecção. */
    private bool $encerrou = false;

    /** Se a Solução técnica gravada agora pede o aviso do ticket médio, que sai depois da transação. */
    private bool $avisarTicket = false;

    /**
     * Abre a seção para edição (check-out); numa prospecção encerrada, só as Observações (RN-72).
     *
     * @param   string|null  $key     Chave primária.
     * @param   string|null  $urlVar  Nome do id na URL.
     *
     * @return  bool
     */
    public function edit($key = null, $urlVar = null)
    {
        $id = $this->input->getInt('id', 0);

        return $this->secaoRecusada($id, $this->secaoPedida()) ? false : parent::edit($key, $urlVar);
    }

    /**
     * A decisão da Coordenação vale só de quem a registra (RN-60): para os outros, o campo não se grava.
     */
    private function decidir(int $id, string $antes): void
    {
        if ($this->app->getIdentity()->authorise('prometheus.decidir_aderencia', $this->option)) {
            $this->encerrou = $this->componente()->decidirAderencia($id, $antes);
        }
    }

    /**
     * A faixa da estimativa (RN-62) e, na mesma transação, se a faixa máxima pede o aviso do ticket (RN-11).
     *
     * @throws  ProspeccaoRecusada  Prospecção encerrada ou faixa invertida.
     */
    private function depoisDaEstimativa(int $id): void
    {
        $casos = $this->componente()->casos();

        $casos->registrarEstimativa()->executar($id);
        $this->avisarTicket = $casos->avisarTicket()->marcar($id);
    }

    /**
     * Depois da gravação confirmada, o e-mail do ticket à Coordenação (decisão 6A): a falha não desfaz a gravação, vai
     * ao log e a mensagem diz que o aviso não saiu.
     */
    private function avisarCoordenacao(int $id, bool $gravou): void
    {
        if (!$gravou || !$this->avisarTicket) {
            return;
        }

        if ($this->componente()->casos()->avisarTicket()->enviar($id)) {
            $this->app->enqueueMessage(Text::_('COM_PROMETHEUS_PROSPECCOES_TICKET_AVISADO'), 'info');
        } else {
            $this->app->enqueueMessage(Text::_('COM_PROMETHEUS_PROSPECCOES_TICKET_NAO_AVISADO'), 'warning');
        }
    }

    /**
     * As linhas das fontes de receita pelo filtro do formulário da seção (o valor de cada uma com ponto decimal); a
     * validação já passou no save() do núcleo.
     *
     * @param   array<string, mixed>  $dados  O que veio do formulário.
     *
     * @return  array<array-key, mixed>
     */
    private function fontesFiltradas(array $dados): array
    {
        $modelo   = $this->getModel();
        $form     = $modelo instanceof ProspeccaoModel ? $modelo->getForm([], false) : false;
        $filtrado = $form instanceof Form ? $form->filter(['fontes' => (array) ($dados['fontes'] ?? [])]) : [];

        return (array) ($filtrado['fontes'] ?? []);
    }

    /**
     * Gravou: a janela fecha e a ficha recarrega, com o aviso se a decisão encerrou a prospecção.
     */
    private function fecharDepoisDeGravar(int $id, bool $gravou): bool
    {
        if ($gravou && $this->encerrou) {
            $this->app->enqueueMessage(Text::_('COM_PROMETHEUS_PROSPECCOES_DECISAO_ENCERROU'));
        }

        if ($gravou) {
            $this->setRedirect($this->depoisDaJanela($id));
        }

        return $gravou;
    }

    /**
     * Seção que quem pede não edita, mesmo pela URL direta: na prospecção encerrada, as que não são as Observações
     * (RN-72); a Temperatura, de quem não é o Líder da prospecção (RN-70, decisão 8C). Volta à ficha com o motivo.
     *
     * @return  bool  Se recusou (o redirecionamento já está posto).
     */
    private function secaoRecusada(int $id, string $secao): bool
    {
        $componente = $this->componente();
        $codigo     = match (true) {
            !$componente->secaoEditavel($id, $secao)         => ProspeccaoRecusada::SO_OBSERVACOES,
            $secao === 'temperatura' && !$componente->ehLider($id) => ProspeccaoRecusada::SO_LIDER_NA_TEMPERATURA,
            default                                          => '',
        };

        if ($codigo !== '') {
            $this->setRedirect($this->depoisDaJanela($id), Text::_(ChavesDosTextos::erro($codigo)), 'error');
        }

        return $codigo !== '';
    }
}
