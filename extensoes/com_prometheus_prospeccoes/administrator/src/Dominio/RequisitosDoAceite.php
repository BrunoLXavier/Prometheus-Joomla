<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O que a prospecção precisa para sair de Em avaliação para Aceita (RN-77): o valor final, o tipo e a referência da
 * evidência do aceite e a data da decisão, que a janela do aceite grava junto com a mudança.
 */
final class RequisitosDoAceite
{
    public const VALOR_FINAL         = 'valor_final';
    public const EVIDENCIA_DO_ACEITE = 'evidencia_do_aceite';
    public const DATA_DA_DECISAO     = 'data_da_decisao';

    /** Código => seção da ficha onde se preenche: a janela do aceite. */
    public const SECOES = [
        self::VALOR_FINAL         => 'aceite',
        self::EVIDENCIA_DO_ACEITE => 'aceite',
        self::DATA_DA_DECISAO     => 'aceite',
    ];
}
