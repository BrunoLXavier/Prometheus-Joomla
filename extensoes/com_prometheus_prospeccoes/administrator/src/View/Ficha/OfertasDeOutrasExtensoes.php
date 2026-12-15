<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View\Ficha;

use Prometheus\Biblioteca\Evento\AbaDaFicha;
use Prometheus\Biblioteca\Evento\AcaoDoRequisito;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que outras extensões oferecem à ficha pelas abas (AbasDaFichaEvent) para o quadro da etapa: a ação que cumpre um
 * requisito (o "Responder" do questionário) e o que cumpriu um requisito feito (o "Ver as respostas").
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
}
