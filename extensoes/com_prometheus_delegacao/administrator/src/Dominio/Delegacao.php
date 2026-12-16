<?php

namespace Prometheus\Component\Delegacao\Administrator\Dominio;

/**
 * A delegação da condução ou da execução de uma prospecção (RF-DEL-002, RF-DEL-007, RF-DEL-008, RN-02, decisão 4A):
 * pendente até a resposta de quem recebe (aceita ou recusada) ou o cancelamento por quem delegou ou pela Coordenação;
 * uma pendente por prospecção e tipo. A exceção
 * da fila esgotada sem designar (RN-38) e a sugestão do redirecionamento (RF-DEL-009) ficam na mesma tabela: a
 * sugestão aberta ocupa o lugar da pendente, até alguém assumir (aceita) ou ela se fechar (cancelada).
 */
final class Delegacao
{
    /** Tipos, códigos do domínio tipo_delegacao (protegidos). */
    public const CONDUCAO = 'conducao';
    public const EXECUCAO = 'execucao';
    public const TIPOS    = [self::CONDUCAO, self::EXECUCAO];

    /** Situações, códigos do domínio situacao_delegacao (protegidos). */
    public const PENDENTE  = 'pendente';
    public const SUGERIDA  = 'sugerida';
    public const ACEITA    = 'aceita';
    public const RECUSADA  = 'recusada';
    public const CANCELADA = 'cancelada';
    public const EXCECAO   = 'excecao';

    /** De onde veio: a Coordenação delegou ou a área sugeriu o redirecionamento. */
    public const DELEGADA       = 'delegacao';
    public const REDIRECIONADA  = 'redirecionamento';

    /** Limite dos textos livres (justificativa e motivo). */
    public const LIMITE_DO_TEXTO = 2000;

    /**
     * @throws  DelegacaoRecusada  Texto vazio (codigo) ou longo demais.
     */
    public static function texto(string $texto, string $codigoSeVazio): string
    {
        $texto = trim($texto);

        if ($texto === '') {
            throw new DelegacaoRecusada($codigoSeVazio);
        }

        if (mb_strlen($texto) > self::LIMITE_DO_TEXTO) {
            throw new DelegacaoRecusada(DelegacaoRecusada::TEXTO_LONGO);
        }

        return $texto;
    }
}
