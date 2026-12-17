<?php

namespace Prometheus\Component\Delegacao\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Relogio\Relogio;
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
 * índice único de aberta_de e tipo segura a corrida de duas pendentes do mesmo tipo; a situação muda só se ainda é a
 * lida.
 */
final class RepositorioDeDelegacoesJoomla implements RepositorioDeDelegacoes
{
    private const CHAVE_REPETIDA = 1062;

    /** Impasse do InnoDB: o código do MySQL (mysqli) e o SQLSTATE (PDO). */
    private const IMPASSE = [1213, 40001];

    private const COLUNAS = ['id', 'prospeccao_id', 'tipo', 'colaborador_id', 'area', 'situacao', 'origem',
        'delegado_por', 'delegado_em', 'motivo_da_troca'];

    public function __construct(private readonly DatabaseInterface $db, private readonly Relogio $relogio)
    {
    }

    public function delegacao(int $id): ?array
    {
        $db = $this->db;

        return $this->linha($db->createQuery()->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER));
    }

    public function aberta(int $prospeccaoId, bool $travar = false, string $tipo = Delegacao::CONDUCAO): ?array
    {
        $db       = $this->db;
        $consulta = $db->createQuery()->where($db->quoteName('tipo') . ' = ' . $db->quote($tipo));

        if (!$travar) {
            return $this->linha($consulta->where($db->quoteName('aberta_de') . ' = :prospeccao')
                ->bind(':prospeccao', $prospeccaoId, ParameterType::INTEGER));
        }

        // A consulta que trava leva os valores no texto: o FOR UPDATE acrescentado a ela perderia o bind. A aberta que
        // outra transação gravou depois da foto desta dá 1020, e o banco desfaz esta inteira.
        try {
            return $this->linha($consulta->where($db->quoteName('aberta_de') . ' = ' . $prospeccaoId), true);
        } catch (\RuntimeException $erro) {
            throw ConflitoDeGravacao::de($erro) ?? $erro;
        }
    }

    public function inserir(array $linha): int
    {
        $objeto = (object) array_map(fn (mixed $v) => \is_bool($v) ? (int) $v : $v, $linha + [
            'tipo'        => Delegacao::CONDUCAO,
            'delegado_em' => $this->agora(),
        ]);

        try {
            $this->db->insertObject(Tabelas::DELEGACOES, $objeto, 'id');
        } catch (\RuntimeException $erro) {
            throw $erro->getCode() === self::CHAVE_REPETIDA
                ? new DelegacaoRecusada(DelegacaoRecusada::PENDENTE_EXISTENTE, (string) $objeto->tipo)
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

        try {
            $db->setQuery($consulta)->execute();
        } catch (\RuntimeException $erro) {
            throw ConflitoDeGravacao::de($erro) ?? $erro;
        }

        return $db->getAffectedRows() > 0;
    }

    public function responder(int $delegacaoId, string $situacao, ?string $motivo, int $usuarioId): void
    {
        $linha = (object) [
            'delegacao_id'   => $delegacaoId,
            'situacao'       => $situacao,
            'motivo'         => $motivo,
            'respondida_por' => $usuarioId,
            'respondida_em'  => $this->agora(),
        ];
        $this->db->insertObject(Tabelas::RESPOSTAS, $linha);
    }

    public function pendentesPara(
        array $colaboradorIds,
        bool $travar = false,
        ?string $tipo = Delegacao::CONDUCAO
    ): array {
        if ($colaboradorIds === []) {
            return [];
        }

        $db       = $this->db;
        $situacao = Delegacao::PENDENTE;
        $ids      = implode(', ', array_map('intval', $colaboradorIds));
        $consulta = $db->createQuery()
            ->select([$db->quoteName('colaborador_id'), 'COUNT(*) AS ' . $db->quoteName('quantas')])
            ->from($db->quoteName(Tabelas::DELEGACOES))
            ->where($db->quoteName('colaborador_id') . ' IN (' . $ids . ')')
            ->where($db->quoteName('situacao') . ' = ' . $db->quote($situacao))
            ->group($db->quoteName('colaborador_id'));

        if ($tipo !== null) {
            $consulta->where($db->quoteName('tipo') . ' = ' . $db->quote($tipo));
        }

        // A leitura que trava vê o que outra transação acabou de confirmar, não a foto do começo desta; a consulta leva
        // os valores no texto (inteiros e o valor citado), porque o FOR UPDATE acrescentado ao texto perderia os binds.
        $linhas    = $this->travando($travar ? $consulta . ' FOR UPDATE' : (string) $consulta);
        $pendentes = [];

        foreach ($linhas as $linha) {
            $pendentes[(int) $linha->colaborador_id] = (int) $linha->quantas;
        }

        return $pendentes;
    }

    /**
     * Duas delegações ao mesmo colaborador ao mesmo tempo podem travar uma à outra na releitura da carga; o banco
     * desfaz uma delas, que vira a recusa da carga que mudou, e não um erro.
     *
     * @return  list<object>
     */
    private function travando(string $consulta): array
    {
        try {
            return $this->db->setQuery($consulta)->loadObjectList();
        } catch (\RuntimeException $erro) {
            throw \in_array($erro->getCode(), self::IMPASSE, true)
                ? new DelegacaoRecusada(DelegacaoRecusada::CARGA_MUDOU)
                : $erro;
        }
    }

    /**
     * Se o colaborador recebeu a condução da prospecção por uma delegação aceita (ou assumiu o redirecionamento).
     */
    public function aceitaPara(int $prospeccaoId, int $colaboradorId): bool
    {
        $db       = $this->db;
        $situacao = Delegacao::ACEITA;
        $tipo     = Delegacao::CONDUCAO;

        return (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName(Tabelas::DELEGACOES))
                ->where([
                    $db->quoteName('prospeccao_id') . ' = :prospeccao',
                    $db->quoteName('colaborador_id') . ' = :colaborador',
                    $db->quoteName('situacao') . ' = :situacao',
                    $db->quoteName('tipo') . ' = :tipo',
                ])
                ->bind(':prospeccao', $prospeccaoId, ParameterType::INTEGER)
                ->bind(':colaborador', $colaboradorId, ParameterType::INTEGER)
                ->bind(':situacao', $situacao)
                ->bind(':tipo', $tipo)
        )->loadResult() > 0;
    }

    /**
     * @return  array<string, mixed>|null
     */
    private function linha(QueryInterface $consulta, bool $travar = false): ?array
    {
        $db    = $this->db;
        $consulta->select($db->quoteName(self::COLUNAS))->from($db->quoteName(Tabelas::DELEGACOES));
        $linha = $db->setQuery($travar ? $consulta . ' FOR UPDATE' : $consulta)->loadAssoc();

        if (!\is_array($linha)) {
            return null;
        }

        $linha['colaborador_id'] = (int) $linha['colaborador_id'];

        return $linha;
    }

    private function agora(): string
    {
        return $this->relogio->agora()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
