<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Evento\DependenciasDoRegistroEvent;
use Prometheus\Biblioteca\Evento\UsoDoValorEvent;
use Prometheus\Biblioteca\ExclusaoDefinitiva\Dependencia;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As prospecções como dependência de outro registro (exclusão definitiva) e de um valor de domínio: quantas o citam,
 * com o link para a lista. Usa a consulta e o idioma do ProspeccoesComponent.
 */
trait DependenciasNasProspeccoes
{
    public function dependenciasDoRegistro(DependenciasDoRegistroEvent $event): void
    {
        $this->dependencia($event, $this->consulta()->citacoes($event->getContexto(), $event->getIdDoRegistro()));
    }

    public function usoDoValor(UsoDoValorEvent $event): void
    {
        $this->dependencia($event, $this->consulta()->usoDoValor($event->getDominio(), $event->getCodigo()));
    }

    private function dependencia(DependenciasDoRegistroEvent|UsoDoValorEvent $event, int $quantas): void
    {
        if ($quantas > 0) {
            $this->carregarIdioma();
            $event->addResult(new Dependencia(
                Text::_('COM_PROMETHEUS_PROSPECCOES_DEPENDENCIA'),
                $quantas,
                Route::_('index.php?option=' . self::OPCAO . '&view=prospeccoes', false)
            ));
        }
    }
}
