<?php

namespace Prometheus\Component\Auditoria\Administrator\Extension;

use Joomla\CMS\User\User;
use Prometheus\Component\Auditoria\Administrator\Model\EventosModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Quem vê o Histórico de um registro (RI-09, RN-72): quem lê a ficha dele, isto é, quem tem core.manage no componente
 * dono do contexto (o despachante de cada componente exige essa ação para abrir a ficha). A trilha inteira continua só
 * para quem tem core.manage na Auditoria; o Histórico não a concede.
 */
final class LeituraDoHistorico
{
    /**
     * Se o usuário lê a ficha do contexto (com_prometheus_prospeccoes.prospeccao: core.manage nas Prospecções).
     */
    public static function permite(User $usuario, string $contexto): bool
    {
        $componente = strstr($contexto, '.', true);

        return \is_string($componente) && preg_match('/^com_[a-z0-9_]+$/', $componente) === 1
            && (bool) $usuario->authorise('core.manage', $componente);
    }

    /**
     * Se o usuário abre o detalhe do evento: quem consulta a trilha abre qualquer um; quem só lê a ficha, os do
     * Histórico dela (os mesmos que a aba lista).
     */
    public static function permiteOEvento(User $usuario, \stdClass $evento): bool
    {
        if ($usuario->authorise('core.manage', AuditoriaComponent::OPCAO)) {
            return true;
        }

        return !\in_array((string) $evento->acao, EventosModel::FORA_DO_HISTORICO, true)
            && self::permite($usuario, (string) $evento->contexto);
    }
}
