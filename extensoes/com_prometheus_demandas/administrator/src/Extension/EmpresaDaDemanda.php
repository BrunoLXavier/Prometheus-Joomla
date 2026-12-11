<?php

namespace Prometheus\Component\Demandas\Administrator\Extension;

use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Tela\Referencia;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresService;
use Prometheus\Component\Demandas\Administrator\Infraestrutura\ProspeccoesJoomla;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que o registro da demanda pergunta aos Cadastros e às Prospecções, só pelos serviços deles: o Líder (o colaborador
 * de quem registra) e o bloco da empresa (UF, porte e as prospecções da mesma raiz do CNPJ, RF-DEM-007).
 */
final class EmpresaDaDemanda
{
    /**
     * @return  int  O colaborador do usuário; 0 sem colaborador ligado a ele.
     */
    public static function liderDe(int $usuarioId): int
    {
        $colaboradores = Factory::getApplication()->bootComponent('com_prometheus_colaboradores');

        return $colaboradores instanceof ColaboradoresService ? $colaboradores->doUsuario($usuarioId) : 0;
    }

    /**
     * @return  array{uf: string, porte: string, prospeccoes: list<array{id: int, nome: string, encerrada: bool,
     *                html: string}>}
     */
    public static function bloco(int $empresaId): array
    {
        $empresas = Factory::getApplication()->bootComponent('com_prometheus_empresas');
        $empresa  = $empresas instanceof EmpresasService && $empresaId > 0 ? $empresas->empresa($empresaId) : null;

        if ($empresa === null) {
            return ['uf' => '', 'porte' => '', 'prospeccoes' => []];
        }

        $prospeccoes = array_map(
            fn (array $p) => [
                'id'        => $p['id'],
                'nome'      => $p['identificacao'] . ' · ' . $p['nomeDoStatus'],
                'encerrada' => $p['encerrada'],
                'html'      => Referencia::link([
                    'nome'   => $p['identificacao'] . ' · ' . $p['nomeDoStatus'],
                    'opcao'  => 'com_prometheus_prospeccoes',
                    'ficha'  => 'prospeccao',
                    'id'     => $p['id'],
                    'janela' => true,
                ]),
            ],
            (new ProspeccoesJoomla())->servico()->daRaiz($empresaId)
        );

        return [
            'uf'          => self::rotulo('uf', $empresa['uf']),
            'porte'       => self::rotulo('porte', $empresa['porte']),
            'prospeccoes' => $prospeccoes,
        ];
    }

    private static function rotulo(string $dominio, string $codigo): string
    {
        return $codigo === '' ? '' : (Fontes::dosCampos()?->rotulo($dominio, $codigo) ?? $codigo);
    }
}
