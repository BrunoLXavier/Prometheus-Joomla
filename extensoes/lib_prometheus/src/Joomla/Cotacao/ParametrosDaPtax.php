<?php

namespace Prometheus\Biblioteca\Joomla\Cotacao;

use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Parametro\RepositorioDeParametros;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Biblioteca\Relogio\RelogioDoSistema;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os parâmetros da PTAX (RD-16): cotacao.ptax_ligada (1 liga, 0 desliga) e cotacao.ptax_url, lidos pelo serviço
 * público do com_prometheus_regras. Sem o componente ou sem vigência, a PTAX fica desligada.
 */
final class ParametrosDaPtax
{
    public const REGRAS = 'com_prometheus_regras';
    public const LIGADA = 'cotacao.ptax_ligada';
    public const URL    = 'cotacao.ptax_url';

    public function __construct(private readonly Relogio $relogio = new RelogioDoSistema())
    {
    }

    public function ligada(): bool
    {
        return $this->valor(self::LIGADA) === '1';
    }

    public function url(): string
    {
        return (string) $this->valor(self::URL);
    }

    private function valor(string $codigo): ?string
    {
        $regras = Factory::getApplication()->bootComponent(self::REGRAS);

        if (!$regras instanceof RepositorioDeParametros) {
            return null;
        }

        try {
            return $regras->porCodigo($codigo)->valorEm($this->relogio->agora());
        } catch (\DomainException) {
            return null;
        }
    }
}
