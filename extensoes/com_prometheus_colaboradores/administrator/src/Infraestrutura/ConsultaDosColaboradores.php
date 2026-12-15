<?php

namespace Prometheus\Component\Colaboradores\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Leituras para as telas e o serviço público: as áreas dos colaboradores de uma página, as filas de um colaborador e
 * os membros de uma fila, com o nome e a situação.
 */
final class ConsultaDosColaboradores
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  array{id: int, nome: string, usuarioId: int, situacao: string, aptoConduzir: bool,
     *                aptoExecutar: bool, area: string}|null  O nome é o da conta, se há conta; a área é a principal.
     */
    public function colaborador(int $id): ?array
    {
        $db    = $this->db;
        $linha = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['c.id', 'c.usuario_id', 'c.situacao', 'c.apto_conduzir', 'c.apto_executar']))
                ->select('COALESCE(' . $db->quoteName('u.name') . ', ' . $db->quoteName('c.nome') . ') AS '
                    . $db->quoteName('nome'))
                ->select($db->quoteName('a.area'))
                ->from($db->quoteName(Tabelas::COLABORADORES, 'c'))
                ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = '
                    . $db->quoteName('c.usuario_id'))
                ->join('LEFT', $db->quoteName(Tabelas::AREAS, 'a'), $db->quoteName('a.colaborador_id') . ' = '
                    . $db->quoteName('c.id') . ' AND ' . $db->quoteName('a.principal') . ' = 1')
                ->where($db->quoteName('c.id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject();

        return $linha ? [
            'id'           => (int) $linha->id,
            'nome'         => (string) $linha->nome,
            'usuarioId'    => (int) $linha->usuario_id,
            'situacao'     => (string) $linha->situacao,
            'aptoConduzir' => (int) $linha->apto_conduzir === 1,
            'aptoExecutar' => (int) $linha->apto_executar === 1,
            'area'         => (string) $linha->area,
        ] : null;
    }

    public function doUsuario(int $usuarioId): int
    {
        $db = $this->db;

        return $usuarioId <= 0 ? 0 : (int) $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName(Tabelas::COLABORADORES))
                ->where($db->quoteName('usuario_id') . ' = :usuario')
                ->bind(':usuario', $usuarioId, ParameterType::INTEGER)
        )->loadResult();
    }

    /**
     * @return  list<array{id: int, rotulo: string}>  Os colaboradores ativos com o texto no nome (o campo de relação).
     */
    public function buscar(string $texto, int $limite, bool $aptoConduzir = false): array
    {
        $db     = $this->db;
        $ativo  = 'ativo';
        $termo  = '%' . $db->escape(trim($texto), true) . '%';
        $nome   = 'COALESCE(' . $db->quoteName('u.name') . ', ' . $db->quoteName('c.nome') . ')';
        $consulta = $db->createQuery();

        if ($aptoConduzir) {
            $consulta->where($db->quoteName('c.apto_conduzir') . ' = 1');
        }

        $linhas = $db->setQuery(
            $consulta
                ->select($db->quoteName('c.id'))
                ->select($nome . ' AS ' . $db->quoteName('nome'))
                ->from($db->quoteName(Tabelas::COLABORADORES, 'c'))
                ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = '
                    . $db->quoteName('c.usuario_id'))
                ->where($db->quoteName('c.situacao') . ' = :ativo')
                ->where($nome . ' LIKE :termo')
                ->bind(':ativo', $ativo)
                ->bind(':termo', $termo)
                ->order($nome),
            0,
            $limite
        )->loadObjectList();

        return array_map(fn (object $l) => ['id' => (int) $l->id, 'rotulo' => (string) $l->nome], $linhas);
    }

    /**
     * @param   list<int>  $ids  Colaboradores.
     *
     * @return  array<int, list<array{area: string, principal: bool}>>  Colaborador => áreas, a principal primeiro.
     */
    public function areasDos(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $db     = $this->db;
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['colaborador_id', 'area', 'principal']))
                ->from($db->quoteName(Tabelas::AREAS))
                ->whereIn($db->quoteName('colaborador_id'), $ids)
                ->order($db->quoteName('principal') . ' DESC, ' . $db->quoteName('area') . ' ASC')
        )->loadObjectList();
        $areas  = [];

        foreach ($linhas as $linha) {
            $areas[(int) $linha->colaborador_id][] = [
                'area'      => (string) $linha->area,
                'principal' => (int) $linha->principal === 1,
            ];
        }

        return $areas;
    }

    /**
     * @return  list<array{area: string, tipo: string, posicao: int, total: int, ultimaDesignacao: ?string}>  As filas
     *          em que o colaborador está, com a posição e o tamanho de cada uma.
     */
    public function filasDo(int $colaboradorId): array
    {
        $db     = $this->db;
        $total  = '(SELECT COUNT(*) FROM ' . $db->quoteName(Tabelas::POSICOES, 't') . ' WHERE '
            . $db->quoteName('t.fila_id') . ' = ' . $db->quoteName('f.id') . ')';
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['f.area', 'f.tipo', 'p.posicao', 'p.ultima_designacao']))
                ->select($total . ' AS ' . $db->quoteName('total'))
                ->from($db->quoteName(Tabelas::POSICOES, 'p'))
                ->join(
                    'INNER',
                    $db->quoteName(Tabelas::FILAS, 'f'),
                    $db->quoteName('f.id') . ' = ' . $db->quoteName('p.fila_id')
                )
                ->where($db->quoteName('p.colaborador_id') . ' = :id')
                ->order($db->quoteName(['f.area', 'f.tipo']))
                ->bind(':id', $colaboradorId, ParameterType::INTEGER)
        )->loadObjectList();

        return array_map(fn (\stdClass $l) => [
            'area'             => (string) $l->area,
            'tipo'             => (string) $l->tipo,
            'posicao'          => (int) $l->posicao,
            'total'            => (int) $l->total,
            'ultimaDesignacao' => $l->ultima_designacao === null ? null : (string) $l->ultima_designacao,
        ], $linhas);
    }

    /**
     * @return  \stdClass|null  A fila da área e do tipo (id, versao, checked_out, checked_out_time); null se ainda não
     *                          foi criada.
     */
    public function fila(string $area, string $tipo): ?\stdClass
    {
        $db = $this->db;

        return $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'area', 'tipo', 'versao', 'checked_out', 'checked_out_time']))
                ->from($db->quoteName(Tabelas::FILAS))
                ->where($db->quoteName('area') . ' = :area')
                ->where($db->quoteName('tipo') . ' = :tipo')
                ->bind(':area', $area)
                ->bind(':tipo', $tipo)
        )->loadObject() ?: null;
    }

    /**
     * @return  list<\stdClass>  Os membros da fila, na ordem: colaborador_id, nome, posicao, entrada,
     *                           ultima_designacao, ajuste_manual e situacao.
     */
    public function membros(int $filaId): array
    {
        $db = $this->db;

        return $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['p.colaborador_id', 'p.posicao', 'p.entrada', 'p.ultima_designacao']))
                ->select($db->quoteName(['p.ajuste_manual', 'c.situacao']))
                ->select('COALESCE(' . $db->quoteName('u.name') . ', ' . $db->quoteName('c.nome') . ') AS '
                    . $db->quoteName('nome'))
                ->from($db->quoteName(Tabelas::POSICOES, 'p'))
                ->join(
                    'INNER',
                    $db->quoteName(Tabelas::COLABORADORES, 'c'),
                    $db->quoteName('c.id') . ' = ' . $db->quoteName('p.colaborador_id')
                )
                ->join(
                    'LEFT',
                    $db->quoteName('#__users', 'u'),
                    $db->quoteName('u.id') . ' = ' . $db->quoteName('c.usuario_id')
                )
                ->where($db->quoteName('p.fila_id') . ' = :fila')
                ->order($db->quoteName('p.posicao') . ' ASC')
                ->bind(':fila', $filaId, ParameterType::INTEGER)
        )->loadObjectList();
    }
}
