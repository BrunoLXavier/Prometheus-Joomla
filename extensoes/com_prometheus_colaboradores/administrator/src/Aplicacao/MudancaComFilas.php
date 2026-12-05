<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao;

use Prometheus\Biblioteca\Inativacao\CasoComMotivo;
use Prometheus\Biblioteca\Inativacao\ComandoComMotivo;
use Prometheus\Biblioteca\Inativacao\Transacao;

/**
 * Inativar, reativar ou excluir definitivamente um colaborador junto com as filas (manual 7.2.16, regra 4), numa
 * transação só: o inativado sai das filas, o reativado volta para o fim delas, o excluído sai de todas antes. Se uma
 * fila a mudar está reservada por outra pessoa, nada muda (ponto de atenção 5).
 */
final class MudancaComFilas implements CasoComMotivo
{
    /**
     * @param   CasoComMotivo     $caso       Inativar, Reativar ou ExcluirDefinitivamente, da biblioteca.
     * @param   SincronizarFilas  $filas      As filas do colaborador.
     * @param   Transacao         $transacao  Junta o caso e as filas.
     * @param   bool              $exclusao   Sai de todas as filas antes de excluir (depois, não há mais cadastro).
     */
    public function __construct(
        private readonly CasoComMotivo $caso,
        private readonly SincronizarFilas $filas,
        private readonly Transacao $transacao,
        private readonly bool $exclusao = false
    ) {
    }

    public function executar(ComandoComMotivo $comando): void
    {
        $this->transacao->executar(function () use ($comando): void {
            if ($this->exclusao) {
                $this->filas->retirarDeTodas($comando->id, $comando->usuarioId);
                $this->caso->executar($comando);

                return;
            }

            $this->caso->executar($comando);
            $this->filas->executar($comando->id, $comando->usuarioId);
        });
    }
}
