<?php

namespace Prometheus\Component\Empresas\Administrator\Aplicacao;

/**
 * O aviso sob o CNPJ de uma empresa nova (RF-ORG-005, manual 7.4): nenhum, "Matriz encontrada" (a raiz já tem matriz,
 * e o CNPJ é de unidade) ou "Já cadastrada". Nenhum dos dois bloqueia a digitação; a recusa só vem ao salvar.
 */
final class AvisoDoCnpj
{
    public const NENHUM            = '';
    public const MATRIZ_ENCONTRADA = 'matriz_encontrada';
    public const JA_CADASTRADA     = 'ja_cadastrada';

    /**
     * @param   string  $tipo       Uma das constantes desta classe.
     * @param   int     $empresaId  A matriz encontrada ou a empresa já cadastrada; 0 sem aviso.
     */
    public function __construct(public readonly string $tipo, public readonly int $empresaId = 0)
    {
    }
}
