<?php

namespace Prometheus\Component\Auditoria\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Bloqueio\Posse;
use Prometheus\Biblioteca\Joomla\Adaptador\LiberacaoDoBloqueioJoomla;
use Prometheus\Component\Auditoria\Administrator\Aplicacao\Porta\Desbloqueio;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Tira o check-out nativo do registro e o sinal de vida dele pela LiberacaoDoBloqueioJoomla da biblioteca, a mesma da
 * expiração do bloqueio (plg_system_prometheusbloqueio), nas tabelas de todos os componentes do Prometheus ligados.
 */
final class DesbloqueioJoomla implements Desbloqueio
{
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly MapaDosBloqueios $mapa
    ) {
    }

    public function liberar(string $contexto, int $id, Posse $comoLida): bool
    {
        return (new LiberacaoDoBloqueioJoomla($this->db, $this->mapa->tabelas()))->liberar($contexto, $id, $comoLida);
    }
}
