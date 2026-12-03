<?php

namespace Prometheus\Biblioteca\Inativacao;

/**
 * Caso de uso comum que pede motivo: Inativar, Reativar e ExcluirDefinitivamente. O controlador base os executa do
 * mesmo jeito.
 */
interface CasoComMotivo
{
    /**
     * @throws  \DomainException  Recusa com motivo (MotivoVazio, SemBloqueio, RegistroInexistente e as do caso).
     */
    public function executar(ComandoComMotivo $comando): void;
}
