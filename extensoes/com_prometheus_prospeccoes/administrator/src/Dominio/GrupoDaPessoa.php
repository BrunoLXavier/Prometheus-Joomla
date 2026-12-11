<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O grupo de cada pessoa da prospecção (C02), calculado ao gravar: o contato de uma empresa da prospecção (a principal
 * ou uma vinculada) é de Empresa e parceiros, o outro contato é de Outros institutos e áreas, e o colaborador, do
 * ISI SVP. O grupo Negócios é o do Agente de negócios, que tem campo próprio.
 */
final class GrupoDaPessoa
{
    public const EMPRESA_PARCEIROS = 'empresa_parceiros';
    public const NEGOCIOS          = 'negocios';
    public const ISI_SVP           = 'isi_svp';
    public const OUTROS            = 'outros';

    /**
     * @param   list<int>  $empresasDoContato     Empresas a que o contato se liga; vazio para colaborador.
     * @param   list<int>  $empresasDaProspeccao  A principal e as vinculadas.
     */
    public static function de(bool $colaborador, array $empresasDoContato, array $empresasDaProspeccao): string
    {
        if ($colaborador) {
            return self::ISI_SVP;
        }

        return array_intersect($empresasDoContato, $empresasDaProspeccao) === [] ? self::OUTROS
            : self::EMPRESA_PARCEIROS;
    }
}
