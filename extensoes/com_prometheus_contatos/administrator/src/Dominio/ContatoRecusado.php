<?php

namespace Prometheus\Component\Contatos\Administrator\Dominio;

/**
 * Recusa ao gravar, vincular, reativar ou anonimizar um contato (RD-04, manual 7.4). Leva um código, que a camada MVC
 * traduz numa chave de idioma.
 */
final class ContatoRecusado extends \DomainException
{
    public const SEM_NOME               = 'SEM_NOME';
    public const SEM_FINALIDADE         = 'SEM_FINALIDADE';
    public const SEM_EMAIL_NEM_TELEFONE = 'SEM_EMAIL_NEM_TELEFONE';
    public const EMPRESA_INATIVA        = 'EMPRESA_INATIVA';
    public const EMPRESA_REPETIDA       = 'EMPRESA_REPETIDA';
    public const SO_EMPRESAS_INATIVAS   = 'SO_EMPRESAS_INATIVAS';
    public const LIGADO_A_EMPRESA       = 'LIGADO_A_EMPRESA';
    public const INATIVO                = 'INATIVO';
    public const ANONIMIZADO            = 'ANONIMIZADO';
    public const NOME_ANONIMIZADO       = 'NOME_ANONIMIZADO';

    /**
     * @param   string  $codigo  Uma das constantes desta classe.
     */
    public function __construct(public readonly string $codigo)
    {
        parent::__construct($codigo);
    }
}
