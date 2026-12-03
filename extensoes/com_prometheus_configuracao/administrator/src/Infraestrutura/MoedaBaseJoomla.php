<?php

namespace Prometheus\Component\Configuracao\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Parametro\RepositorioDeParametros;
use Prometheus\Biblioteca\Relogio\Relogio;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A moeda base de hoje: o parâmetro moeda_base (RD-15), com vigência, mantido no com_prometheus_regras, alcançado
 * pelo serviço público dele (bootComponent()), a porta RepositorioDeParametros da biblioteca.
 */
final class MoedaBaseJoomla
{
    public const REGRAS    = 'com_prometheus_regras';
    public const PARAMETRO = 'moeda_base';

    public function __construct(private readonly Relogio $relogio)
    {
    }

    /**
     * @return  string|null  Código ISO 4217; null sem o com_prometheus_regras ou sem vigência do parâmetro hoje.
     */
    public function codigo(): ?string
    {
        $regras = Factory::getApplication()->bootComponent(self::REGRAS);

        if (!$regras instanceof RepositorioDeParametros) {
            return null;
        }

        try {
            return $regras->porCodigo(self::PARAMETRO)->valorEm($this->relogio->agora());
        } catch (\DomainException) {
            return null;
        }
    }
}
