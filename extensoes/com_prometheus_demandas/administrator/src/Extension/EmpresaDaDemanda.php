<?php

namespace Prometheus\Component\Demandas\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Tela\Referencia;
use Prometheus\Component\Demandas\Administrator\Infraestrutura\ColaboradoresJoomla;
use Prometheus\Component\Demandas\Administrator\Infraestrutura\ProspeccoesJoomla;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que o registro da demanda pergunta aos Cadastros e às Prospecções, só pelos serviços deles: o Líder (o colaborador
 * ativo de quem registra) e o bloco da empresa (UF, porte, empresa nova e as prospecções da mesma raiz do CNPJ,
 * RF-DEM-007).
 */
final class EmpresaDaDemanda
{
    /**
     * @return  int  O colaborador ativo do usuário; 0 sem colaborador ativo ligado a ele.
     */
    public static function liderDe(int $usuarioId): int
    {
        return (new ColaboradoresJoomla())->ativoDoUsuario($usuarioId);
    }

    /**
     * @return  array{uf: string, porte: string, nova: string, prospeccoes: list<array{id: int, nome: string,
     *                encerrada: bool, html: string}>}
     */
    public static function bloco(int $empresaId): array
    {
        $empresas = Factory::getApplication()->bootComponent('com_prometheus_empresas');
        $empresa  = $empresas instanceof EmpresasService && $empresaId > 0 ? $empresas->empresa($empresaId) : null;

        if ($empresa === null) {
            return ['uf' => '', 'porte' => '', 'nova' => '', 'prospeccoes' => []];
        }

        // M18: a lista da mesma raiz só aparece a quem consulta prospecções (core.manage nelas).
        $consulta    = Factory::getApplication()->getIdentity()->authorise('core.manage', 'com_prometheus_prospeccoes');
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
            $consulta ? (new ProspeccoesJoomla())->servico()->daRaiz($empresaId) : []
        );

        return [
            'uf'          => self::rotulo('uf', $empresa['uf']),
            'porte'       => self::rotulo('porte', $empresa['porte']),
            'nova'        => self::nova($empresas, $empresa['raiz']),
            'prospeccoes' => $prospeccoes,
        ];
    }

    /**
     * A empresa nova (RN-25) em uma frase; a recusa do cálculo, com a mensagem dela.
     */
    private static function nova(EmpresasService $empresas, string $raiz): string
    {
        try {
            $nova = $empresas->empresaNova($raiz);
        } catch (\DomainException $e) {
            return $e->getMessage();
        }

        if ($nova === null) {
            return Text::_('COM_PROMETHEUS_DEMANDAS_EMPRESA_NOVA_SEM_PARAMETRO');
        }

        if ($nova['nova']) {
            return Text::sprintf('COM_PROMETHEUS_DEMANDAS_EMPRESA_NOVA_SIM', $nova['anos']);
        }

        if ($nova['contrato'] === null) {
            return Text::sprintf('COM_PROMETHEUS_DEMANDAS_EMPRESA_NOVA_NAO_ACEITA', $nova['anos']);
        }

        return Text::sprintf(
            'COM_PROMETHEUS_DEMANDAS_EMPRESA_NOVA_NAO',
            HTMLHelper::_('date', (string) $nova['contrato'], Text::_('DATE_FORMAT_LC4'), null),
            $nova['anos']
        );
    }

    private static function rotulo(string $dominio, string $codigo): string
    {
        return $codigo === '' ? '' : (Fontes::dosCampos()?->rotulo($dominio, $codigo) ?? $codigo);
    }
}
