<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ChavesDosTextos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que a edição de uma seção pede além do ciclo do núcleo: a prospecção encerrada só edita as Observações (RN-72,
 * decisão 6C), ao abrir e ao gravar, mesmo pela URL direta; e a decisão da Coordenação gravada na Triagem, que pode
 * encerrar a prospecção (RN-60, decisão 3C).
 */
trait SecaoNaFicha
{
    /** Se a decisão da Coordenação gravada agora encerrou a prospecção. */
    private bool $encerrou = false;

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

        if (!$this->componente()->secaoEditavel($id, $this->secaoPedida())) {
            return $this->recusarNoFinal($id);
        }

        return parent::edit($key, $urlVar);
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
     * Seção que não se edita na prospecção encerrada, mesmo pela URL direta: volta à ficha com o motivo.
     */
    private function recusarNoFinal(int $id): bool
    {
        $this->setRedirect(
            $this->depoisDaJanela($id),
            Text::_(ChavesDosTextos::erro(ProspeccaoRecusada::SO_OBSERVACOES)),
            'error'
        );

        return false;
    }
}
