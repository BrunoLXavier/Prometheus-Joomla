<?php

namespace Prometheus\Component\Termos\Administrator\Dominio;

/**
 * Arquivo do dicionário recusado (RF-I18N-005): nada dele é gravado. Leva os problemas achados, até LIMITE, cada um
 * com o código, a posição do termo no arquivo (0 quando é do arquivo todo) e o detalhe (o campo ou a palavra).
 */
final class ArquivoRecusado extends \DomainException
{
    public const LIMITE = 20;

    public const SEM_ARQUIVO      = 'sem_arquivo';
    public const TIPO             = 'tipo';
    public const TAMANHO          = 'tamanho';
    public const CODIFICACAO      = 'codificacao';
    public const JSON             = 'json';
    public const RAIZ             = 'raiz';
    public const VAZIO            = 'vazio';
    public const DEMAIS_TERMOS    = 'demais_termos';
    public const ITEM             = 'item';
    public const CAMPO            = 'campo';
    public const CODIGO           = 'codigo';
    public const CODIGO_REPETIDO  = 'codigo_repetido';
    public const SINONIMO         = 'sinonimo';
    public const USA_SINONIMO     = 'usa_sinonimo';

    /**
     * @param   list<array{0: string, 1: int, 2: string}>  $problemas  Código, posição e detalhe de cada problema.
     */
    public function __construct(public readonly array $problemas)
    {
        parent::__construct($problemas[0][0] ?? self::JSON);
    }

    public static function um(string $codigo, int $posicao = 0, string $detalhe = ''): self
    {
        return new self([[$codigo, $posicao, $detalhe]]);
    }
}
