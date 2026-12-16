<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View\Ficha;

use Joomla\CMS\Component\ComponentHelper;
use Prometheus\Biblioteca\Evento\AbaDaFicha;
use Prometheus\Biblioteca\Evento\AbasDaFichaEvent;
use Prometheus\Biblioteca\Evento\AcaoDoRequisito;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que outras extensões oferecem à ficha pelas abas (AbasDaFichaEvent) para o quadro da etapa: a ação que cumpre um
 * requisito (o "Responder" do questionário) e o que cumpriu um requisito feito (o "Ver as respostas"); e a tela
 * Delegar a condução, da Delegação.
 *
 * @property list<AbaDaFicha> $abas
 */
trait OfertasDeOutrasExtensoes
{
    /**
     * A ação que uma extensão oferece, pela aba dela, para cumprir o requisito (M31).
     */
    public function acaoDoRequisito(string $codigo): ?AcaoDoRequisito
    {
        foreach ($this->abas as $aba) {
            foreach ($aba->acoes as $acao) {
                if ($acao->requisito === $codigo) {
                    return $acao;
                }
            }
        }

        return null;
    }

    /**
     * A aba de outra extensão que traz o que cumpriu o requisito feito (o "Ver as respostas" do questionário).
     */
    public function abaDoFeito(string $codigo): ?AbaDaFicha
    {
        foreach ($this->abas as $aba) {
            if (isset($aba->feitos[$codigo])) {
                return $aba;
            }
        }

        return null;
    }

    /**
     * @return  list<AbaDaFicha>
     */
    private function abasDasOutrasExtensoes(int $id): array
    {
        $evento = new AbasDaFichaEvent(ProspeccoesComponent::CONTEXTO, $id);
        $this->getDispatcher()->dispatch($evento->getName(), $evento);

        return $evento->abas();
    }

    /**
     * A condução se delega na Delegação, enquanto a prospecção não se encerra; o mesmo endereço serve ao "Escolher" do
     * Líder no quadro. A tela confere a permissão de novo.
     */
    private function telaDeDelegar(int $id): string
    {
        $delegacao = 'com_prometheus_delegacao';
        $pode      = ComponentHelper::isEnabled($delegacao)
            && $this->getCurrentUser()->authorise('prometheus.delegar', $delegacao);

        return $pode && !$this->encerrada()
            ? 'index.php?option=' . $delegacao . '&view=delegar&prospeccao=' . $id : '';
    }
}
