<?php

namespace Prometheus\Component\Demandas\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A leitura da última resposta de uma prospecção (RF-DEM-014: a última vale), com o texto da versão em que foi dada.
 */
final class RespostasJoomla
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  array{versao: int, quando: string, quem: int, aderencia: string, area: string, apoio: list<string>,
     *                natureza: string, itens: list<array{enunciado: string, opcao: string, sigla: string,
     *                papel: string}>}|null  Null sem resposta.
     */
    public function ultima(int $prospeccaoId): ?array
    {
        $db    = $this->db;
        $linha = $db->setQuery(
            $db->createQuery()
                ->select('*')
                ->from($db->quoteName(Tabelas::RESPOSTAS))
                ->where($db->quoteName('prospeccao_id') . ' = :prospeccao')
                ->bind(':prospeccao', $prospeccaoId, ParameterType::INTEGER)
                ->order($db->quoteName('id') . ' DESC'),
            0,
            1
        )->loadObject();

        if (!$linha) {
            return null;
        }

        $id    = (int) $linha->id;
        $itens = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['enunciado', 'opcao', 'sigla', 'papel']))
                ->from($db->quoteName(Tabelas::RESPOSTA_ITENS))
                ->where($db->quoteName('resposta_id') . ' = :resposta')
                ->bind(':resposta', $id, ParameterType::INTEGER)
                ->order($db->quoteName('ordem'))
        )->loadAssocList();

        return [
            'versao'    => (int) $linha->versao_numero,
            'quando'    => (string) $linha->created,
            'quem'      => (int) $linha->created_by,
            'aderencia' => (string) $linha->resultado_aderencia,
            'area'      => (string) $linha->area,
            'apoio'     => array_values(array_filter(explode(',', (string) $linha->areas_apoio))),
            'natureza'  => (string) $linha->natureza,
            'itens'     => array_map(fn (array $i) => array_map('strval', $i), $itens),
        ];
    }
}
