<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Controller;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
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
 * médio, que sai depois da gravação (RN-11); as fontes de receita do Comercial (RN-28) e os parceiros da Proposta; o
 * aceite, que só se abre em Em avaliação e muda para Aceita junto com a gravação (RN-77); e o encerramento sem
 * conversão, que muda para a saída escolhida no quadro junto com a gravação (RN-21).
 */
trait SecaoNaFicha
{
    /** Se a decisão da Coordenação gravada agora encerrou a prospecção. */
    private bool $encerrou = false;

    /** O status final a que a janela que grava e muda (aceite ou encerramento) levou a prospecção agora; '' sem. */
    private string $mudouPara = '';

    /** Se a Solução técnica gravada agora pede o aviso do ticket médio, que sai depois da transação. */
    private bool $avisarTicket = false;

    /**
     * Abre a seção para edição (check-out); numa prospecção encerrada, só as Observações e, na Aceita, o contrato
     * (RN-72).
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
     * O aceite ou o encerramento sem conversão, na transação da gravação da janela: a prospecção muda para o status
     * final ou tudo se desfaz (RN-77, RN-21).
     *
     * @throws  ProspeccaoRecusada  Saída que não existe no status atual, data futura, transição negada ou com
     *                              requisito pendente.
     */
    private function mudarPelaJanela(int $id, string $para): void
    {
        $this->componente()->encerrar($id, $para);
        $this->mudouPara = $para;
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
        $this->avisarTicket = $casos->avisarTicket()->pedeAviso($id);
    }

    /**
     * Depois da gravação confirmada, o e-mail do ticket a quem da Coordenação ainda não o recebeu (decisões 6B e 8B):
     * a falha não desfaz a gravação nem marca quem ficou sem ele; vai ao log, e a ficha diz para quantas pessoas o
     * aviso não saiu e que será tentado de novo para elas.
     */
    private function avisarCoordenacao(int $id, bool $gravou): void
    {
        if (!$gravou || !$this->avisarTicket) {
            return;
        }

        $usuario = (int) $this->app->getIdentity()->id;
        $envio   = $this->componente()->casos()->avisarTicketDepoisDaGravacao($id, $usuario);

        if ($envio === null) {
            return;
        }

        // Só a tentativa que falhou faz a ficha dizer que o aviso será tentado de novo, com quantos ficaram sem ele.
        if ($envio->falhou()) {
            $this->app->setUserState(
                $this->option . '.ticket_falhou.' . $id,
                ['naoSaiu' => $envio->naoSaiu, 'coordenacao' => $envio->coordenacao]
            );

            return;
        }

        $this->app->enqueueMessage(Text::_('COM_PROMETHEUS_PROSPECCOES_TICKET_AVISADO'), 'info');
    }

    /**
     * As linhas de um subformulário de dinheiro (as fontes de receita, os parceiros) pelo filtro do formulário da
     * seção (o valor de cada uma com ponto decimal); a validação já passou no save() do núcleo. Sem linha, o
     * subformulário posta o campo vazio (''), que não é linha.
     *
     * @param   array<string, mixed>  $dados  O que veio do formulário.
     *
     * @return  array<array-key, mixed>
     */
    private function linhasFiltradas(array $dados, string $campo): array
    {
        $modelo   = $this->getModel();
        $form     = $modelo instanceof ProspeccaoModel ? $modelo->getForm([], false) : false;
        $linhas   = array_filter((array) ($dados[$campo] ?? []), 'is_array');
        $filtrado = $form instanceof Form ? $form->filter([$campo => $linhas]) : [];

        return (array) ($filtrado[$campo] ?? []);
    }

    /**
     * Gravou: a janela fecha e a ficha recarrega; se a gravação mudou o status (a decisão que encerra, o aceite, o
     * encerramento), a mensagem diz para onde, no lugar do "salvo" do núcleo.
     */
    private function fecharDepoisDeGravar(int $id, bool $gravou): bool
    {
        $mensagem = match (true) {
            $this->encerrou                       => Text::_('COM_PROMETHEUS_PROSPECCOES_DECISAO_ENCERROU'),
            $this->mudouPara === Etapas::ACEITA   => Text::_('COM_PROMETHEUS_PROSPECCOES_ACEITE_FEITO'),
            $this->mudouPara !== ''               => Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_ENCERRAMENTO_FEITO',
                Text::_(ChavesDosTextos::STATUS[$this->mudouPara] ?? $this->mudouPara)
            ),
            default                               => null,
        };

        if ($gravou) {
            $this->setRedirect($this->depoisDaJanela($id), $mensagem);
        }

        return $gravou;
    }

    /**
     * Seção que quem pede não edita, mesmo pela URL direta: na prospecção encerrada, todas menos as Observações (na
     * Aceita, também o contrato; fora dela, o contrato nunca) (RN-72); a Temperatura, de quem não é o Líder da
     * prospecção (RN-70, decisão 8C); o aceite, fora de Em avaliação; o encerramento, para um status que não sai do
     * quadro do atual; as duas, sem "Encerrar a prospecção" e a transição (decisão 10D).
     * Volta à ficha com o motivo.
     *
     * @return  bool  Se recusou (o redirecionamento já está posto).
     */
    private function secaoRecusada(int $id, string $secao): bool
    {
        $componente = $this->componente();
        $travada    = $componente->recusaDaSecao($id, $secao);
        $codigo     = match (true) {
            $travada !== ''                                  => $travada,
            $secao === 'temperatura' && !$componente->ehLider($id) => ProspeccaoRecusada::SO_LIDER_NA_TEMPERATURA,
            $secao === 'aceite' && ($componente->prospeccao($id)['status'] ?? '') !== Etapas::EM_AVALIACAO
                => ProspeccaoRecusada::ACEITE_FORA_DA_AVALIACAO,
            $secao === 'encerramento' && !Etapas::saidaSemConversao(
                (string) ($componente->prospeccao($id)['status'] ?? ''),
                $this->paraPedido()
            )                                                => ProspeccaoRecusada::SAIDA_INVALIDA,
            $this->janelaFinalRecusada($id, $secao)          => ProspeccaoRecusada::TRANSICAO_NEGADA,
            default                                          => '',
        };

        if ($codigo !== '') {
            $this->setRedirect($this->depoisDaJanela($id), Text::_(ChavesDosTextos::erro($codigo)), 'error');
        }

        return $codigo !== '';
    }
}
