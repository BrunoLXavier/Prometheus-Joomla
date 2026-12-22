<?php

namespace Prometheus\Component\Contatos\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Parametro\RepositorioDeParametros;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\LimiteDaConfirmacao;
use Prometheus\Component\Contatos\Administrator\Dominio\LimiteDeTentativas;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O limite de tentativas pelos parâmetros com vigência do com_prometheus_regras (RF-REG-005), alcançados pela porta
 * RepositorioDeParametros da biblioteca, que a classe Extension dele implementa.
 */
final class LimiteDaConfirmacaoJoomla implements LimiteDaConfirmacao
{
    public const TENTATIVAS = 'privacidade.tentativas';
    public const MINUTOS    = 'privacidade.tentativas_minutos';

    public function em(\DateTimeImmutable $instante): LimiteDeTentativas
    {
        $regras = Factory::getApplication()->bootComponent('com_prometheus_regras');

        if (!$regras instanceof RepositorioDeParametros) {
            throw new \RuntimeException('privacidade: sem as Regras');
        }

        return new LimiteDeTentativas(
            (int) $regras->porCodigo(self::TENTATIVAS)->valorEm($instante),
            (int) $regras->porCodigo(self::MINUTOS)->valorEm($instante)
        );
    }
}
