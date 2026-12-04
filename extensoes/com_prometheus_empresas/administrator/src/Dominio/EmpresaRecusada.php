<?php

namespace Prometheus\Component\Empresas\Administrator\Dominio;

/**
 * Recusa ao gravar uma empresa. Leva um código, que a camada MVC traduz numa chave de idioma, e, quando há, a empresa
 * que já existe (para o link).
 */
final class EmpresaRecusada extends \DomainException
{
    public const CNPJ_INVALIDO  = 'CNPJ_INVALIDO';
    public const CNPJ_REPETIDO  = 'CNPJ_REPETIDO';
    public const MATRIZ_INATIVA = 'MATRIZ_INATIVA';
    public const NAO_E_MATRIZ   = 'NAO_E_MATRIZ';
    public const SEM_SIGLA      = 'SEM_SIGLA';

    /**
     * @param   string  $codigo     Uma das constantes desta classe.
     * @param   int     $empresaId  A empresa que já tem o CNPJ, no CNPJ_REPETIDO; 0 nos outros.
     */
    public function __construct(public readonly string $codigo, public readonly int $empresaId = 0)
    {
        parent::__construct($codigo);
    }
}
