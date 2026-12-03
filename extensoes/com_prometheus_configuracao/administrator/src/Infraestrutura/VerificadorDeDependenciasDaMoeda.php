<?php

namespace Prometheus\Component\Configuracao\Administrator\Infraestrutura;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Evento\UsoDoValorEvent;
use Prometheus\Biblioteca\ExclusaoDefinitiva\Dependencia;
use Prometheus\Biblioteca\ExclusaoDefinitiva\VerificadorDeDependencias;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que usa uma moeda (RD-14): as cotações dela e os valores em dinheiro dos outros componentes, pelo evento
 * onPrometheusUsoDoValor.
 */
final class VerificadorDeDependenciasDaMoeda implements VerificadorDeDependencias
{
    private const COTACOES_DA_MOEDA = 'index.php?option=com_prometheus_configuracao&view=cotacoes&filter[moeda]=';

    public function __construct(private readonly RepositorioDeMoedasJoomla $moedas)
    {
    }

    public function dependencias(int $id): array
    {
        $codigo = $this->moedas->codigoDe($id);

        if ($codigo === null) {
            return [];
        }

        $usos      = PerguntaDeUso::usos(UsoDoValorEvent::MOEDA, $codigo);
        $cotacoes  = $this->moedas->quantasCotacoes($codigo);

        if ($cotacoes > 0) {
            $link   = Route::_(self::COTACOES_DA_MOEDA . $codigo, false);
            $usos[] = new Dependencia(Text::_('COM_PROMETHEUS_CONFIGURACAO_DEPENDENCIA_COTACOES'), $cotacoes, $link);
        }

        return $usos;
    }
}
