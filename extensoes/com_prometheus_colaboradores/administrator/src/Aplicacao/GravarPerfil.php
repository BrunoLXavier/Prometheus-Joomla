<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta\CadastroDeColaboradores;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaReservada;

/**
 * Grava as áreas, as competências e os setores do colaborador, já conferidos (ConferirColaborador), audita o que
 * mudou (RD-05) e acerta as filas (SincronizarFilas). O controlador chama dentro da transação em que o colaborador foi
 * gravado, com a posse da ficha: a recusa de uma fila reservada desfaz a gravação inteira.
 */
final class GravarPerfil
{
    public function __construct(
        private readonly CadastroDeColaboradores $cadastro,
        private readonly Auditoria $auditoria,
        private readonly SincronizarFilas $filas,
        private readonly string $contexto
    ) {
    }

    /**
     * @throws  FilaReservada
     */
    public function executar(int $colaboradorId, int $usuarioId, ColaboradorConferido $conferido): void
    {
        $antes = [
            'areas'        => $this->cadastro->areasDe($colaboradorId)->comoTexto(),
            'competencias' => $this->cadastro->competenciasDe($colaboradorId)->comoTexto(),
            'setores'      => $this->cadastro->setoresDe($colaboradorId)->comoTexto(),
        ];
        $depois = [
            'areas'        => $conferido->areas->comoTexto(),
            'competencias' => $conferido->competencias->comoTexto(),
            'setores'      => $conferido->setores->comoTexto(),
        ];

        if ($antes !== $depois) {
            $this->cadastro->substituirPerfil(
                $colaboradorId,
                $conferido->areas,
                $conferido->competencias,
                $conferido->setores
            );
            $mudou = array_keys(array_diff_assoc($depois, $antes));
            $this->auditoria->registrar(
                (new EventoDeAuditoria($this->contexto, $colaboradorId, AcaoAuditada::ALTERACAO, $usuarioId))
                    ->comValores(
                        array_intersect_key($antes, array_flip($mudou)),
                        array_intersect_key($depois, array_flip($mudou))
                    )
            );
        }

        $this->filas->executar($colaboradorId, $usuarioId);
    }
}
