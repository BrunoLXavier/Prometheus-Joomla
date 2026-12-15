<?php

namespace Prometheus\Component\Demandas\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Component\Demandas\Administrator\Dominio\Ponto;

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
     *                papel: string, pontos: array<string, string>|null}>}|null  Null sem resposta; pontos nulos na
     *                resposta anterior à gravação deles.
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

        $itens = $this->itens((int) $linha->id);

        return [
            'versao'    => (int) $linha->versao_numero,
            'quando'    => (string) $linha->created,
            'quem'      => (int) $linha->created_by,
            'aderencia' => (string) $linha->resultado_aderencia,
            'area'      => (string) $linha->area,
            'apoio'     => array_values(array_filter(explode(',', (string) $linha->areas_apoio))),
            'natureza'  => (string) $linha->natureza,
            'itens'     => $itens,
        ];
    }

    /**
     * @return  list<array{enunciado: string, opcao: string, sigla: string, papel: string,
     *                pontos: array<string, string>|null}>
     */
    private function itens(int $id): array
    {
        $db = $this->db;

        return array_map(fn (array $i) => $this->item($i), $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName([
                    'enunciado', 'opcao', 'sigla', 'papel', 'pontos_aderencia', 'pontos_area', 'pontos_natureza',
                ]))
                ->from($db->quoteName(Tabelas::RESPOSTA_ITENS))
                ->where($db->quoteName('resposta_id') . ' = :resposta')
                ->bind(':resposta', $id, ParameterType::INTEGER)
                ->order($db->quoteName('ordem'))
        )->loadAssocList());
    }

    /**
     * @param   array<string, mixed>  $linha  O item como o banco o devolveu.
     *
     * @return  array{enunciado: string, opcao: string, sigla: string, papel: string,
     *                pontos: array<string, string>|null}
     */
    private function item(array $linha): array
    {
        return [
            'enunciado' => (string) $linha['enunciado'],
            'opcao'     => (string) $linha['opcao'],
            'sigla'     => (string) $linha['sigla'],
            'papel'     => (string) $linha['papel'],
            // Nulo é resposta anterior à gravação dos pontos: a tela diz "pontos não gravados", nunca zero.
            'pontos'    => $linha['pontos_aderencia'] === null ? null : [
                Ponto::ADERENCIA => (string) $linha['pontos_aderencia'],
                Ponto::AREA      => (string) $linha['pontos_area'],
                Ponto::NATUREZA  => (string) $linha['pontos_natureza'],
            ],
        ];
    }
}
