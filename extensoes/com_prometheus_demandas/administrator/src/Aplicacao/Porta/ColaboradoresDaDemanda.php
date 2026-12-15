<?php

namespace Prometheus\Component\Demandas\Administrator\Aplicacao\Porta;

/**
 * O que as demandas pedem aos Colaboradores (pelo serviço público deles): o Líder do registro (RN-02, RF-PRO-001).
 */
interface ColaboradoresDaDemanda
{
    /** O colaborador ativo ligado à conta de acesso; 0 se a conta não tem colaborador ativo. */
    public function ativoDoUsuario(int $usuarioId): int;

    /** Se o colaborador existe, está ativo e é apto a conduzir. */
    public function aptoAConduzir(int $colaboradorId): bool;
}
