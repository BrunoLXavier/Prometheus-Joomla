<?php

namespace Prometheus\Component\Delegacao\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\RepositorioDeDelegacoes;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As delegações em #__prometheus_delegacao_delegacao e as respostas em #__prometheus_delegacao_resposta (UTC). O
 * índice único de aberta_de segura a corrida de duas pendentes; a situação muda só se ainda é a lida.
 */
final class RepositorioDeDelegacoesJoomla implements RepositorioDeDelegacoes
{
    private const CHAVE_REPETIDA = 1062;

    private const COLUNAS = ['id', 'prospeccao_id', 'colaborador_id', 'area', 'situacao', 'origem', 'delegado_por',
        'delegado_em'];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function delegacao(int $id): ?array
    {
        $db = $this->db;

        return $this->linha($db->createQuery()->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER));
    }

    public function aberta(int $prospeccaoId): ?array
    {
        $db = $this->db;

        return $this->linha($db->createQuery()->where($db->quoteName('aberta_de') . ' = :prospeccao')
            ->bind(':prospeccao', $prospeccaoId, ParameterType::INTEGER));
    }

    public function inserir(array $linha): int
    {
        $objeto = (object) array_map(fn (mixed $v) => \is_bool($v) ? (int) $v : $v, $linha + [
            'tipo'        => Delegacao::CONDUCAO,
            'delegado_em' => gmdate('Y-m-d H:i:s'),
        ]);

        try {
            $this->db->insertObject(Tabelas::DELEGACOES, $objeto, 'id');
        } catch (\RuntimeException $erro) {
            throw $erro->getCode() === self::CHAVE_REPETIDA
                ? new DelegacaoRecusada(DelegacaoRecusada::PENDENTE_EXISTENTE)
                : $erro;
        }

        return (int) $objeto->id;
    }

    public function mudarSituacao(int $id, string $de, string $para, int $colaboradorId = 0): bool
    {
        $db       = $this->db;
        $consulta = $db->createQuery()
            ->update($db->quoteName(Tabelas::DELEGACOES))
            ->set($db->quoteName('situacao') . ' = :para')
            ->where($db->quoteName('id') . ' = :id')
            ->where($db->quoteName('situacao') . ' = :de')
            ->bind(':para', $para)
            ->bind(':id', $id, ParameterType::INTEGER)
            ->bind(':de', $de);

        if ($colaboradorId > 0) {
            $consulta->set($db->quoteName('colaborador_id') . ' = :colaborador')
                ->bind(':colaborador', $colaboradorId, ParameterType::INTEGER);
        }

        $db->setQuery($consulta)->execute();

        return $db->getAffectedRows() > 0;
    }

    public function responder(int $delegacaoId, string $situacao, ?string $motivo, int $usuarioId): void
    {
        $linha = (object) [
            'delegacao_id'   => $delegacaoId,
            'situacao'       => $situacao,
            'motivo'         => $motivo,
            'respondida_por' => $usuarioId,
            'respondida_em'  => gmdate('Y-m-d H:i:s'),
        ];
        $this->db->insertObject(Tabelas::RESPOSTAS, $linha);
    }

    public function pendentesPara(array $colaboradorIds): array
    {
        if ($colaboradorIds === []) {
            return [];
        }

        $db       = $this->db;
        $situacao = Delegacao::PENDENTE;
        $linhas   = $db->setQuery(
            $db->createQuery()
                ->select([$db->quoteName('colaborador_id'), 'COUNT(*) AS ' . $db->quoteName('quantas')])
                ->from($db->quoteName(Tabelas::DELEGACOES))
                ->whereIn($db->quoteName('colaborador_id'), array_map('intval', $colaboradorIds))
                ->where($db->quoteName('situacao') . ' = :situacao')
                ->bind(':situacao', $situacao)
                ->group($db->quoteName('colaborador_id'))
        )->loadObjectList();
        $pendentes = [];

        foreach ($linhas as $linha) {
            $pendentes[(int) $linha->colaborador_id] = (int) $linha->quantas;
        }

        return $pendentes;
    }

    /**
     * Se o colaborador recebeu a condução da prospecção por uma delegação aceita (ou assumiu o redirecionamento).
     */
    public function aceitaPara(int $prospeccaoId, int $colaboradorId): bool
    {
        $db       = $this->db;
        $situacao = Delegacao::ACEITA;

        return (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName(Tabelas::DELEGACOES))
                ->where([
                    $db->quoteName('prospeccao_id') . ' = :prospeccao',
                    $db->quoteName('colaborador_id') . ' = :colaborador',
                    $db->quoteName('situacao') . ' = :situacao',
                ])
                ->bind(':prospeccao', $prospeccaoId, ParameterType::INTEGER)
                ->bind(':colaborador', $colaboradorId, ParameterType::INTEGER)
                ->bind(':situacao', $situacao)
        )->loadResult() > 0;
    }

    /**
     * @return  array<string, mixed>|null
     */
    private function linha(QueryInterface $consulta): ?array
    {
        $db    = $this->db;
        $linha = $db->setQuery(
            $consulta->select($db->quoteName(self::COLUNAS))->from($db->quoteName(Tabelas::DELEGACOES))
        )->loadAssoc();

        if (!\is_array($linha)) {
            return null;
        }

        $linha['colaborador_id'] = (int) $linha['colaborador_id'];

        return $linha;
    }
}
