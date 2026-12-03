<?php

namespace Prometheus\Component\Auditoria\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Auditoria\Administrator\Dominio\Diferenca;

/**
 * Grava na trilha uma gravação vista de fora (o plugin da auditoria): recebe o registro inteiro antes e depois e
 * guarda só os campos que mudaram (RD-12). Gravação que não mudou nada não entra na trilha.
 */
final class RegistrarMudanca
{
    public function __construct(private readonly Auditoria $auditoria)
    {
    }

    /**
     * @param   EventoDeAuditoria  $completo  O evento com o registro inteiro em antes e depois.
     */
    public function executar(EventoDeAuditoria $completo): void
    {
        $diferenca = Diferenca::entre($completo->antes(), $completo->depois());

        if (!$diferenca->vazia()) {
            $this->auditoria->registrar($completo->comValores($diferenca->antes, $diferenca->depois));
        }
    }
}
