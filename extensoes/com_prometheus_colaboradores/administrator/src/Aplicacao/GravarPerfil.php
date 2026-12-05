<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta\CadastroDeColaboradores;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ColaboradorRecusado;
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
     * @throws  FilaReservada | ColaboradorRecusado
     */
    public function executar(int $colaboradorId, int $usuarioId, ColaboradorConferido $conferido): void
    {
        $antes  = [
            'areas'        => $this->cadastro->areasDe($colaboradorId)->comoLista(),
            'competencias' => $this->cadastro->competenciasDe($colaboradorId)->itens,
            'setores'      => $this->cadastro->setoresDe($colaboradorId)->itens,
        ];
        $depois = [
            'areas'        => $conferido->areas->comoLista(),
            'competencias' => $conferido->competencias->itens,
            'setores'      => $conferido->setores->itens,
        ];

        if ($antes !== $depois) {
            $this->cadastro->substituirPerfil(
                $colaboradorId,
                $conferido->areas,
                $conferido->competencias,
                $conferido->setores
            );
            $this->auditar($colaboradorId, $usuarioId, $antes, $depois);
        }

        $this->filas->executar($colaboradorId, $usuarioId);
    }

    /**
     * Audita só o campo que mudou de conteúdo: a mesma lista em outra ordem não é alteração.
     *
     * @param   array<string, list<string>>  $antes   Campo => itens gravados.
     * @param   array<string, list<string>>  $depois  Campo => itens novos.
     */
    private function auditar(int $colaboradorId, int $usuarioId, array $antes, array $depois): void
    {
        $mudou = array_keys(array_filter($antes, fn (array $itens, string $campo) => self::ordenada($itens)
            !== self::ordenada($depois[$campo]), ARRAY_FILTER_USE_BOTH));

        if ($mudou === []) {
            return;
        }

        $texto = fn (array $campos) => array_map(fn (array $itens) => implode(', ', $itens), $campos);

        $this->auditoria->registrar(
            (new EventoDeAuditoria($this->contexto, $colaboradorId, AcaoAuditada::ALTERACAO, $usuarioId))
                ->comValores(
                    $texto(array_intersect_key($antes, array_flip($mudou))),
                    $texto(array_intersect_key($depois, array_flip($mudou)))
                )
        );
    }

    /**
     * @param   list<string>  $itens
     *
     * @return  list<string>
     */
    private static function ordenada(array $itens): array
    {
        sort($itens);

        return $itens;
    }
}
