<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseDriver;
use Joomla\Database\ParameterType;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaApresentacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaTriagem;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\Tabelas;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A linha dos itens feitos do quadro (RF-PRO-014): o dado que cumpriu o requisito, como o mockup mostra. Só os
 * requisitos que esta extensão confere e cujo dado ela tem; o do questionário vem das Demandas pela aba da ficha, e o
 * da Delegação, dela. O texto sai escapado.
 */
final class FeitosDoQuadro
{
    public function __construct(private readonly DatabaseDriver $db)
    {
    }

    /**
     * @return  array<string, string>  Código do requisito => o que cumpriu, já escapado.
     */
    public function de(int $id): array
    {
        $db    = $this->db;
        $linha = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['area', 'natureza', 'temperatura', 'lider_id', 'temperatura_avaliada_em',
                    'data_resumo_cliente']))
                ->from($db->quoteName(Tabelas::PROSPECCOES))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject();

        if (!$linha) {
            return [];
        }

        $porte  = Text::_('COM_PROMETHEUS_PROSPECCOES_FEITO_EMPRESA_PORTE_UF');
        $feitos = [RequisitosDaTriagem::EMPRESA_PORTE_UF => $porte]
            + $this->doEnquadramento($linha) + $this->daTemperatura($linha) + $this->doResumo($linha);
        $lider  = Rotulos::colaborador((int) $linha->lider_id);

        if ($lider !== '') {
            $feitos[RequisitosDaApresentacao::LIDER_DESIGNADO] = Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_FEITO_LIDER_DESIGNADO',
                $lider
            );
        }

        return array_map(fn (string $texto) => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'), $feitos)
            + (new SolucaoTecnicaNaTela())->feitos($id) + (new ComercialNaTela($this->db))->feitos($id)
            + (new FechamentoNaTela($this->db))->feitos($id);
    }

    /**
     * Só o que existe: sem um dos dois, sem a parte dele; sem nenhum, sem linha (a explicação toma o lugar).
     *
     * @return  array<string, string>
     */
    private function doEnquadramento(object $linha): array
    {
        $partes = array_filter([
            Rotulos::valor('area', (string) $linha->area),
            Rotulos::valor('natureza_servico', (string) $linha->natureza),
        ]);

        return $partes === [] ? [] : [RequisitosDaTriagem::AREA_E_NATUREZA => Text::sprintf(
            'COM_PROMETHEUS_PROSPECCOES_FEITO_AREA_E_NATUREZA',
            implode(' · ', $partes)
        )];
    }

    /**
     * @return  array<string, string>  A data do envio do resumo à empresa (só a data, sem fuso).
     */
    private function doResumo(object $linha): array
    {
        if ($linha->data_resumo_cliente === null) {
            return [];
        }

        return [RequisitosDaApresentacao::RESUMO_A_EMPRESA => Text::sprintf(
            'COM_PROMETHEUS_PROSPECCOES_FEITO_RESUMO_A_EMPRESA',
            HTMLHelper::_('date', (string) $linha->data_resumo_cliente, Text::_('DATE_FORMAT_LC4'), null)
        )];
    }

    /**
     * @return  array<string, string>
     */
    private function daTemperatura(object $linha): array
    {
        if ((string) $linha->temperatura === '' || $linha->temperatura_avaliada_em === null) {
            return [];
        }

        return [RequisitosDaApresentacao::TEMPERATURA_CALCULADA => Text::sprintf(
            'COM_PROMETHEUS_PROSPECCOES_FEITO_TEMPERATURA',
            Rotulos::valor('temperatura', (string) $linha->temperatura),
            HTMLHelper::_('date', (string) $linha->temperatura_avaliada_em, Text::_('DATE_FORMAT_LC4'))
        )];
    }
}
