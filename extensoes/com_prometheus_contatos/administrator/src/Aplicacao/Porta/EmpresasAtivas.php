<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao\Porta;

/**
 * Porta das empresas, que o adaptador pergunta ao serviço público do com_prometheus_empresas (nunca às tabelas dele).
 */
interface EmpresasAtivas
{
    /**
     * Se a empresa existe e está ativa.
     */
    public function ativa(int $empresaId): bool;
}
