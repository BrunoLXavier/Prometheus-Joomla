<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

/**
 * Quem é do perfil Administrador do Prometheus: o grupo escolhido nas Opções do com_prometheus_configuracao
 * (RF-ADM-006), nunca o nome do grupo. A classe Extension do com_prometheus_configuracao a implementa (tarefa 1.5).
 */
interface PerfilAdministrador
{
    public function ehAdministrador(int $usuarioId): bool;
}
