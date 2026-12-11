<?php

namespace Prometheus\Component\Demandas\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Component\Demandas\Administrator\Dominio\Opcao;
use Prometheus\Component\Demandas\Administrator\Dominio\Pergunta;
use Prometheus\Component\Demandas\Administrator\Dominio\Ponto;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As perguntas e as opções de uma versão, lidas e gravadas na ordem.
 */
final class PerguntasJoomla
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  list<Pergunta>
     */
    public function da(int $versaoId): array
    {
        $db        = $this->db;
        $perguntas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'enunciado', 'ajuda', 'papel']))
                ->from($db->quoteName(Tabelas::PERGUNTAS))
                ->where($db->quoteName('versao_id') . ' = :versao')
                ->bind(':versao', $versaoId, ParameterType::INTEGER)
                ->order($db->quoteName('ordem'))
        )->loadObjectList();
        $opcoes = $this->opcoes(array_map(fn (object $p) => (int) $p->id, $perguntas));

        return array_map(fn (object $p) => new Pergunta(
            (string) $p->enunciado,
            $opcoes[(int) $p->id] ?? [],
            (string) $p->ajuda,
            (string) $p->papel
        ), $perguntas);
    }

    /**
     * @param   list<Pergunta>  $perguntas
     */
    public function gravar(int $versaoId, array $perguntas): void
    {
        $db = $this->db;
        $db->setQuery(
            $db->createQuery()
                ->delete($db->quoteName(Tabelas::PERGUNTAS))
                ->where($db->quoteName('versao_id') . ' = :versao')
                ->bind(':versao', $versaoId, ParameterType::INTEGER)
        )->execute();

        foreach ($perguntas as $ordem => $pergunta) {
            $linha = (object) [
                'versao_id' => $versaoId,
                'ordem'     => $ordem + 1,
                'enunciado' => $pergunta->enunciado,
                'ajuda'     => $pergunta->ajuda === '' ? null : $pergunta->ajuda,
                'papel'     => $pergunta->papel === '' ? null : $pergunta->papel,
            ];
            $db->insertObject(Tabelas::PERGUNTAS, $linha, 'id');

            foreach ($pergunta->opcoes as $posicao => $opcao) {
                $this->gravarOpcao((int) $linha->id, $posicao + 1, $opcao);
            }
        }
    }

    private function gravarOpcao(int $perguntaId, int $ordem, Opcao $opcao): void
    {
        $pontos = array_map(
            fn (Ponto $p) => ['dimensao' => $p->dimensao, 'resultado' => $p->resultado, 'pontos' => $p->pontos],
            $opcao->pontos
        );
        $linha  = (object) [
            'pergunta_id' => $perguntaId,
            'ordem'       => $ordem,
            'texto'       => $opcao->texto,
            'sigla'       => $opcao->sigla === '' ? null : $opcao->sigla,
            'ajuda'       => $opcao->ajuda === '' ? null : $opcao->ajuda,
            'pontos'      => json_encode($pontos, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ];
        $this->db->insertObject(Tabelas::OPCOES, $linha);
    }

    /**
     * @param   list<int>  $perguntas
     *
     * @return  array<int, list<Opcao>>  Pergunta => opções, na ordem.
     */
    private function opcoes(array $perguntas): array
    {
        if ($perguntas === []) {
            return [];
        }

        $db     = $this->db;
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['pergunta_id', 'texto', 'sigla', 'ajuda', 'pontos']))
                ->from($db->quoteName(Tabelas::OPCOES))
                ->whereIn($db->quoteName('pergunta_id'), $perguntas)
                ->order($db->quoteName(['pergunta_id', 'ordem']))
        )->loadObjectList();
        $opcoes = [];

        foreach ($linhas as $linha) {
            $pontos = json_decode((string) ($linha->pontos ?: '[]'), true, 4, JSON_THROW_ON_ERROR);
            $opcoes[(int) $linha->pergunta_id][] = new Opcao(
                (string) $linha->texto,
                array_map(
                    fn (array $p) => new Ponto((string) $p['dimensao'], (string) $p['resultado'], (int) $p['pontos']),
                    \is_array($pontos) ? $pontos : []
                ),
                (string) $linha->sigla,
                (string) $linha->ajuda
            );
        }

        return $opcoes;
    }
}
