<?php

namespace Prometheus\Component\Colaboradores\Administrator\Dominio;

/**
 * Recusa ao gravar um colaborador (RF-ORG-003, D-18, C34). Leva um código, que a camada MVC traduz numa chave de
 * idioma.
 */
final class ColaboradorRecusado extends \DomainException
{
    public const SEM_NOME               = 'SEM_NOME';
    public const APTO_SEM_CONTA         = 'APTO_SEM_CONTA';
    public const CONTA_SO_ADMINISTRADOR = 'CONTA_SO_ADMINISTRADOR';
    public const CONTA_EM_USO           = 'CONTA_EM_USO';
    public const CONTA_INEXISTENTE      = 'CONTA_INEXISTENTE';
    public const CONTA_NAO_INTERNA      = 'CONTA_NAO_INTERNA';
    public const SEM_AREA_PRINCIPAL     = 'SEM_AREA_PRINCIPAL';
    public const MAIS_DE_UMA_PRINCIPAL  = 'MAIS_DE_UMA_PRINCIPAL';
    public const AREA_REPETIDA          = 'AREA_REPETIDA';
    public const AREA_FORA_DO_DOMINIO   = 'AREA_FORA_DO_DOMINIO';
    public const SETOR_FORA_DO_DOMINIO  = 'SETOR_FORA_DO_DOMINIO';
    public const LISTA_LONGA            = 'LISTA_LONGA';
    public const COMPETENCIA_REPETIDA   = 'COMPETENCIA_REPETIDA';
    public const INATIVO                = 'INATIVO';

    /**
     * @param   string  $codigo  Uma das constantes desta classe.
     */
    public function __construct(public readonly string $codigo)
    {
        parent::__construct($codigo);
    }
}
