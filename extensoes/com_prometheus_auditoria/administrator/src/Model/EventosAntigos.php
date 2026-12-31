<?php

namespace Prometheus\Component\Auditoria\Administrator\Model;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\AcaoExibida;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A regra da AcaoExibida em SQL, para o filtro Ação da trilha e o Histórico da ficha (RD-12, decisão 6C): a mesma
 * assinatura, montada com as constantes da biblioteca, para a consulta e a tela classificarem igual. Só lê a trilha;
 * nenhuma linha gravada muda. Usa JSON_EXTRACT, JSON_UNQUOTE, JSON_LENGTH e JSON_CONTAINS_PATH (MySQL 5.7 ou mais,
 * MariaDB 10.2 ou mais).
 */
final class EventosAntigos
{
    /**
     * A expressão da ação exibida de cada linha da trilha (apelido "a"): a gravada, fora dos eventos antigos.
     */
    public static function acao(DatabaseInterface $db): string
    {
        $temperatura = $db->quote('$.' . AcaoExibida::CHAVES_DA_TEMPERATURA[0]);
        $antes       = 'JSON_EXTRACT(' . $db->quoteName('a.antes') . ', ' . $temperatura . ')';
        $depois      = 'JSON_EXTRACT(' . $db->quoteName('a.depois') . ', ' . $temperatura . ')';
        $daProspeccao = $db->quoteName('a.contexto') . ' = ' . $db->quote(AcaoExibida::CONTEXTO_DA_PROSPECCAO)
            . ' AND ' . $db->quoteName('a.acao') . ' = ' . $db->quote(AcaoAuditada::ALTERACAO);

        return 'CASE'
            . ' WHEN ' . $daProspeccao . ' AND ' . self::soAsChaves($db, AcaoExibida::CHAVES_DA_TEMPERATURA)
            . ' THEN IF(' . self::iguais($antes, $depois) . ', '
            . $db->quote(AcaoAuditada::RECALCULO_DA_TEMPERATURA) . ', '
            . $db->quote(AcaoAuditada::MUDANCA_DE_TEMPERATURA) . ')'
            . ' WHEN ' . $daProspeccao . ' AND ' . self::soAsChaves($db, AcaoExibida::CHAVES_DA_CONDUCAO)
            . ' THEN ' . $db->quote(AcaoAuditada::DELEGACAO_DA_CONDUCAO)
            . ' ELSE ' . $db->quoteName('a.acao') . ' END';
    }

    /**
     * A condição da criação antiga da exceção da fila esgotada na prospecção: a forma da AcaoExibida::formaDaExcecao()
     * e nenhum par gravado pelo 1.3.3 (o evento da prospecção do mesmo usuário, com a justificativa como motivo, até
     * AcaoExibida::SEGUNDOS_DO_PAR antes ou depois).
     */
    public static function excecaoDaProspeccao(DatabaseInterface $db, int $prospeccaoId): string
    {
        $depois        = $db->quoteName('a.depois');
        $justificativa = 'JSON_UNQUOTE(JSON_EXTRACT(' . $depois . ', ' . $db->quote('$.justificativa') . '))';
        $segundos      = (int) AcaoExibida::SEGUNDOS_DO_PAR;
        $marca         = $db->quote('$.' . AcaoExibida::MARCA_DA_EXCECAO);
        $par           = $db->createQuery()
            ->select('1')
            ->from($db->quoteName(EventosModel::TABELA, 'b'))
            ->where($db->quoteName('b.contexto') . ' = ' . $db->quote(AcaoExibida::CONTEXTO_DA_PROSPECCAO))
            ->where($db->quoteName('b.registro_id') . ' = ' . $prospeccaoId)
            ->where($db->quoteName('b.acao') . ' = ' . $db->quote(AcaoAuditada::EXCECAO_DA_FILA_ESGOTADA))
            ->where($db->quoteName('b.usuario_id') . ' = ' . $db->quoteName('a.usuario_id'))
            ->where('BINARY ' . $db->quoteName('b.motivo') . ' = BINARY ' . $justificativa)
            ->where(
                $db->quoteName('b.criado') . ' BETWEEN ' . $db->quoteName('a.criado') . ' - INTERVAL ' . $segundos
                . ' SECOND AND ' . $db->quoteName('a.criado') . ' + INTERVAL ' . $segundos . ' SECOND'
            );

        return '(' . $db->quoteName('a.contexto') . ' = ' . $db->quote(AcaoExibida::CONTEXTO_DA_DELEGACAO)
            . ' AND ' . $db->quoteName('a.acao') . ' = ' . $db->quote(AcaoAuditada::CRIACAO)
            . ' AND JSON_UNQUOTE(JSON_EXTRACT(' . $depois . ', ' . $marca . ')) = ' . $db->quote('true')
            . ' AND ' . self::contemAsChaves($db, 'a.depois', AcaoExibida::CHAVES_DA_EXCECAO)
            . ' AND CAST(JSON_UNQUOTE(JSON_EXTRACT(' . $depois . ', ' . $db->quote('$.prospeccao_id') . '))'
            . ' AS UNSIGNED) = ' . $prospeccaoId
            . ' AND NOT EXISTS (' . $par . '))';
    }

    /**
     * Se o evento é a criação antiga da exceção da fila esgotada, que o Histórico da prospecção lista.
     */
    public static function ehExcecaoAntiga(DatabaseInterface $db, \stdClass $evento): bool
    {
        $depois = (array) json_decode((string) $evento->depois, true);

        if (!AcaoExibida::formaDaExcecao((string) $evento->contexto, (string) $evento->acao, $depois)) {
            return false;
        }

        $id = (int) $evento->id;

        return (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName(EventosModel::TABELA, 'a'))
                ->where($db->quoteName('a.id') . ' = :id')
                ->where(self::excecaoDaProspeccao($db, (int) $depois['prospeccao_id']))
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadResult() > 0;
    }

    /**
     * Na aba Histórico de um registro, a linha que veio de outro contexto é a exceção antiga: entra como "Exceção da
     * fila esgotada", com a justificativa na coluna Motivo, como o 1.3.3 a grava.
     */
    public static function noHistorico(\stdClass $item, string $contexto): void
    {
        if ($item->contexto === $contexto) {
            return;
        }

        $depois               = (array) json_decode((string) $item->depois, true);
        $item->acao_exibida   = AcaoAuditada::EXCECAO_DA_FILA_ESGOTADA;
        $item->motivo         = (string) ($depois['justificativa'] ?? '');
    }

    /**
     * Os dois valores JSON iguais, como o === do PHP no valor decodificado: mesmo tipo e mesmo texto, com maiúsculas e
     * acentos. O = entre dois JSON_EXTRACT no MariaDB dá falso até para "quente" e "quente".
     */
    private static function iguais(string $antes, string $depois): string
    {
        return '(JSON_TYPE(' . $antes . ') <=> JSON_TYPE(' . $depois . ')'
            . ' AND BINARY JSON_UNQUOTE(' . $antes . ') <=> BINARY JSON_UNQUOTE(' . $depois . '))';
    }

    /**
     * @param   list<string>  $chaves  Exatamente estas chaves, antes e depois.
     */
    private static function soAsChaves(DatabaseInterface $db, array $chaves): string
    {
        $total = \count($chaves);

        return 'JSON_LENGTH(' . $db->quoteName('a.antes') . ') = ' . $total
            . ' AND JSON_LENGTH(' . $db->quoteName('a.depois') . ') = ' . $total
            . ' AND ' . self::contemAsChaves($db, 'a.antes', $chaves)
            . ' AND ' . self::contemAsChaves($db, 'a.depois', $chaves);
    }

    /**
     * @param   list<string>  $chaves  Chaves que a coluna JSON precisa ter.
     */
    private static function contemAsChaves(DatabaseInterface $db, string $coluna, array $chaves): string
    {
        $caminhos = array_map(static fn (string $chave): string => $db->quote('$.' . $chave), $chaves);

        return 'JSON_CONTAINS_PATH(' . $db->quoteName($coluna) . ', ' . $db->quote('all') . ', '
            . implode(', ', $caminhos) . ') = 1';
    }
}
