<?php

namespace Prometheus\Biblioteca\Auditoria;

/**
 * A ação que a tela mostra para um evento da trilha (RD-12, decisão 6C). Antes do pacote 1.3.3, a mudança da
 * temperatura, o recálculo dela e a delegação da condução se gravavam como "alteracao" na prospecção, e a exceção da
 * fila esgotada só na criação da delegação. A trilha não se reescreve: o Histórico, a trilha, o detalhe e a exportação
 * reconhecem esses eventos pelo conteúdo gravado e os mostram com a ação nova. A Auditoria monta com estas constantes
 * a mesma regra em SQL, para o filtro e o Histórico.
 */
final class AcaoExibida
{
    public const CONTEXTO_DA_PROSPECCAO = 'com_prometheus_prospeccoes.prospeccao';
    public const CONTEXTO_DA_DELEGACAO  = 'com_prometheus_delegacao.delegacao';

    /**
     * Chaves que a avaliação da temperatura gravava, exatamente estas, antes e depois; a primeira decide se a
     * temperatura mudou ou se só os pontos foram recalculados.
     */
    public const CHAVES_DA_TEMPERATURA = ['temperatura', 'temperatura_pontos'];

    /** A única chave, antes e depois, que a troca do Líder gravava. */
    public const CHAVES_DA_CONDUCAO = ['lider_id'];

    /** Marca da criação da delegação que registra a fila esgotada (verdadeira só nela). */
    public const MARCA_DA_EXCECAO = 'fila_esgotada';

    /** Chaves que a criação da exceção grava junto da marca. */
    public const CHAVES_DA_EXCECAO = ['decisao', 'justificativa', 'prospeccao_id'];

    /**
     * Distância máxima, em segundos, entre a criação da exceção e o evento da prospecção que o pacote 1.3.3 grava na
     * mesma transação: com esse par, a exceção já está no Histórico e a criação não é a antiga.
     */
    public const SEGUNDOS_DO_PAR = 60;

    /**
     * Ações gravadas com outro código antes do 1.3.3 e reconhecidas pelo conteúdo.
     */
    public const RECLASSIFICAVEIS = [
        AcaoAuditada::MUDANCA_DE_TEMPERATURA,
        AcaoAuditada::RECALCULO_DA_TEMPERATURA,
        AcaoAuditada::DELEGACAO_DA_CONDUCAO,
    ];

    /**
     * @param   array<mixed>  $antes   Valores gravados antes.
     * @param   array<mixed>  $depois  Valores gravados depois.
     *
     * @return  string  A ação a mostrar (uma das constantes de AcaoAuditada); a gravada, fora dos eventos antigos.
     */
    public static function de(string $contexto, string $acao, array $antes, array $depois): string
    {
        if ($contexto !== self::CONTEXTO_DA_PROSPECCAO || $acao !== AcaoAuditada::ALTERACAO) {
            return $acao;
        }

        if (self::soAsChaves($antes, $depois, self::CHAVES_DA_TEMPERATURA)) {
            $chave = self::CHAVES_DA_TEMPERATURA[0];

            return $antes[$chave] === $depois[$chave]
                ? AcaoAuditada::RECALCULO_DA_TEMPERATURA : AcaoAuditada::MUDANCA_DE_TEMPERATURA;
        }

        return self::soAsChaves($antes, $depois, self::CHAVES_DA_CONDUCAO)
            ? AcaoAuditada::DELEGACAO_DA_CONDUCAO : $acao;
    }

    /**
     * Se o evento tem a forma da criação da exceção da fila esgotada. A forma não basta para dizer que é a antiga: a
     * do 1.3.3 é igual e vem com o par na prospecção (SEGUNDOS_DO_PAR), que só o banco confere.
     *
     * @param   array<mixed>  $depois  Valores gravados depois.
     */
    public static function formaDaExcecao(string $contexto, string $acao, array $depois): bool
    {
        return $contexto === self::CONTEXTO_DA_DELEGACAO && $acao === AcaoAuditada::CRIACAO
            && ($depois[self::MARCA_DA_EXCECAO] ?? null) === true
            && array_diff(self::CHAVES_DA_EXCECAO, array_keys($depois)) === [];
    }

    /**
     * @param   array<mixed>  $antes   Valores antes.
     * @param   array<mixed>  $depois  Valores depois.
     * @param   list<string>  $chaves  As chaves esperadas, nem uma a mais nem a menos, dos dois lados.
     */
    private static function soAsChaves(array $antes, array $depois, array $chaves): bool
    {
        $esperadas = $chaves;
        sort($esperadas);

        foreach ([$antes, $depois] as $valores) {
            $gravadas = array_map('strval', array_keys($valores));
            sort($gravadas);

            if ($gravadas !== $esperadas) {
                return false;
            }
        }

        return true;
    }
}
