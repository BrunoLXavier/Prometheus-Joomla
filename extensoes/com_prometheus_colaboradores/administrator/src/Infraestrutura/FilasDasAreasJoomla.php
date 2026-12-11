<?php

namespace Prometheus\Component\Colaboradores\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta\FilasDasAreas;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ChaveDaFila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\Fila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaRecusada;
use Prometheus\Component\Colaboradores\Administrator\Dominio\PosicaoNaFila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\TipoDeFila;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As filas em #__prometheus_colaboradores_fila e as posições em #__prometheus_colaboradores_fila_posicao (datas em
 * UTC). A versão da fila só sobe se ainda é a lida: duas gravações ao mesmo tempo não se perdem.
 */
final class FilasDasAreasJoomla implements FilasDasAreas
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function fila(ChaveDaFila $chave): Fila
    {
        $id = $this->idDa($chave);

        if ($id === 0) {
            $this->criar($chave);
            $id = $this->idDa($chave);
        }

        return $this->porId($id);
    }

    public function existente(ChaveDaFila $chave): ?Fila
    {
        $id = $this->idDa($chave);

        return $id === 0 ? null : $this->porId($id);
    }

    /**
     * Tranca a linha da fila até o fim da transação de quem chama (a designação); sem a fila, nada.
     */
    public function travar(ChaveDaFila $chave): void
    {
        $id = $this->idDa($chave);

        if ($id > 0) {
            $db = $this->db;
            $db->setQuery(
                'SELECT ' . $db->quoteName('id') . ' FROM ' . $db->quoteName(Tabelas::FILAS) . ' WHERE '
                . $db->quoteName('id') . ' = ' . $id . ' FOR UPDATE'
            )->execute();
        }
    }

    public function porId(int $id): Fila
    {
        $db    = $this->db;
        $linha = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'area', 'tipo', 'versao']))
                ->from($db->quoteName(Tabelas::FILAS))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject();

        if (!$linha) {
            throw new FilaRecusada(FilaRecusada::FILA_INEXISTENTE);
        }

        return new Fila(
            (int) $linha->id,
            new ChaveDaFila((string) $linha->area, TipoDeFila::from((string) $linha->tipo)),
            (int) $linha->versao,
            $this->posicoes((int) $linha->id)
        );
    }

    public function filasDe(int $colaboradorId): array
    {
        $db     = $this->db;
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['f.area', 'f.tipo']))
                ->from($db->quoteName(Tabelas::POSICOES, 'p'))
                ->join(
                    'INNER',
                    $db->quoteName(Tabelas::FILAS, 'f'),
                    $db->quoteName('f.id') . ' = ' . $db->quoteName('p.fila_id')
                )
                ->where($db->quoteName('p.colaborador_id') . ' = :id')
                ->bind(':id', $colaboradorId, ParameterType::INTEGER)
        )->loadObjectList();

        $filas = [];

        foreach ($linhas as $linha) {
            $chave                   = new ChaveDaFila((string) $linha->area, TipoDeFila::from((string) $linha->tipo));
            $filas[$chave->texto()] = $chave;
        }

        return $filas;
    }

    public function gravar(Fila $fila): void
    {
        $db     = $this->db;
        $versao = $fila->versao;
        $id     = $fila->id;

        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName(Tabelas::FILAS))
                ->set($db->quoteName('versao') . ' = ' . $db->quoteName('versao') . ' + 1')
                ->where($db->quoteName('id') . ' = :id')
                ->where($db->quoteName('versao') . ' = :versao')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':versao', $versao, ParameterType::INTEGER)
        )->execute();

        if ($db->getAffectedRows() === 0) {
            throw new FilaRecusada(FilaRecusada::VERSAO_DESATUALIZADA);
        }

        $db->setQuery(
            $db->createQuery()
                ->delete($db->quoteName(Tabelas::POSICOES))
                ->where($db->quoteName('fila_id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->execute();

        foreach ($fila->posicoes as $indice => $posicao) {
            $linha = (object) [
                'fila_id'           => $fila->id,
                'colaborador_id'    => $posicao->colaboradorId,
                'posicao'           => $indice + 1,
                'entrada'           => $posicao->entrada->format('Y-m-d H:i:s'),
                'ultima_designacao' => $posicao->ultimaDesignacao?->format('Y-m-d H:i:s'),
                'ajuste_manual'     => (int) $posicao->ajusteManual,
            ];
            $db->insertObject(Tabelas::POSICOES, $linha);
        }
    }

    /**
     * @return  list<PosicaoNaFila>
     */
    private function posicoes(int $filaId): array
    {
        $db     = $this->db;
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['colaborador_id', 'entrada', 'ultima_designacao', 'ajuste_manual']))
                ->from($db->quoteName(Tabelas::POSICOES))
                ->where($db->quoteName('fila_id') . ' = :id')
                ->order($db->quoteName('posicao') . ' ASC')
                ->bind(':id', $filaId, ParameterType::INTEGER)
        )->loadObjectList();

        return array_map(fn (\stdClass $l) => new PosicaoNaFila(
            (int) $l->colaborador_id,
            self::utc((string) $l->entrada),
            $l->ultima_designacao ? self::utc((string) $l->ultima_designacao) : null,
            (int) $l->ajuste_manual === 1
        ), $linhas);
    }

    private function idDa(ChaveDaFila $chave): int
    {
        $db   = $this->db;
        $area = $chave->area;
        $tipo = $chave->tipo->value;

        return (int) $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName(Tabelas::FILAS))
                ->where($db->quoteName('area') . ' = :area')
                ->where($db->quoteName('tipo') . ' = :tipo')
                ->bind(':area', $area)
                ->bind(':tipo', $tipo)
        )->loadResult();
    }

    /**
     * Fila vazia da área nova. Duas gravações que a criam ao mesmo tempo: o índice único deixa uma só.
     */
    private function criar(ChaveDaFila $chave): void
    {
        $linha = (object) ['area' => $chave->area, 'tipo' => $chave->tipo->value, 'versao' => 0];

        try {
            $this->db->insertObject(Tabelas::FILAS, $linha);
        } catch (\RuntimeException) {
            // Já criada por outra gravação: o idDa() seguinte a acha.
        }
    }

    private static function utc(string $data): \DateTimeImmutable
    {
        return new \DateTimeImmutable($data, new \DateTimeZone('UTC'));
    }
}
