<?php

namespace Prometheus\Component\Auditoria\Administrator\Controller;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Joomla\Config\CamposDoFormulario;
use Prometheus\Component\Auditoria\Administrator\Dominio\CelulaDoCsv;
use Prometheus\Component\Auditoria\Administrator\Model\Rotulos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O CSV da trilha: UTF-8 com BOM (a planilha reconhece os acentos), separador do idioma de quem exporta, hora no fuso
 * dele, campo da RN-51 mascarado e cada célula protegida contra injeção de fórmula.
 */
final class CsvDaTrilha
{
    private const COLUNAS = [
        'COM_PROMETHEUS_AUDITORIA_COLUNA_EVENTO', 'COM_PROMETHEUS_AUDITORIA_COLUNA_QUANDO',
        'COM_PROMETHEUS_AUDITORIA_COLUNA_QUEM', 'COM_PROMETHEUS_AUDITORIA_COLUNA_USUARIO_ID',
        'COM_PROMETHEUS_AUDITORIA_COLUNA_ACAO',
        'COM_PROMETHEUS_AUDITORIA_COLUNA_REGISTRO', 'COM_PROMETHEUS_AUDITORIA_COLUNA_CONTEXTO',
        'COM_PROMETHEUS_AUDITORIA_COLUNA_MOTIVO', 'COM_PROMETHEUS_AUDITORIA_COLUNA_ANTES',
        'COM_PROMETHEUS_AUDITORIA_COLUNA_DEPOIS',
    ];

    private readonly string $separador;

    /**
     * @param   resource  $saida  Para onde o CSV vai.
     */
    public function __construct(private $saida)
    {
        $this->separador = Text::_('COM_PROMETHEUS_AUDITORIA_CSV_SEPARADOR');
    }

    /**
     * @param   iterable<\stdClass>  $eventos  Linhas da consulta da trilha.
     */
    public function escrever(iterable $eventos): void
    {
        fwrite($this->saida, "\xEF\xBB\xBF");
        $this->linha(array_map([Text::class, '_'], self::COLUNAS));

        foreach ($eventos as $evento) {
            $this->linha([
                (string) $evento->id,
                HTMLHelper::_('date', $evento->criado, 'Y-m-d H:i:s'),
                Rotulos::quem($evento->quem, (int) $evento->usuario_id),
                (string) $evento->usuario_id,
                Rotulos::acaoDoEvento($evento),
                Rotulos::registro($evento->contexto, (int) $evento->registro_id),
                $evento->contexto,
                (string) $evento->motivo,
                $this->valores($evento->contexto, (string) $evento->antes),
                $this->valores($evento->contexto, (string) $evento->depois),
            ]);
        }
    }

    /**
     * @param   list<string>  $celulas  Textos da linha.
     */
    private function linha(array $celulas): void
    {
        fputcsv($this->saida, array_map([CelulaDoCsv::class, 'segura'], $celulas), $this->separador, '"', '');
    }

    /**
     * O JSON gravado, com o campo da RN-51 mascarado mesmo que tenha entrado inteiro.
     */
    private function valores(string $contexto, string $json): string
    {
        $valores = (array) json_decode($json, true);
        $evento  = (new EventoDeAuditoria($contexto, 0, AcaoAuditada::ALTERACAO, 0))->comValores($valores, [])
            ->mascarado(CamposDoFormulario::sensiveis($contexto));

        $visiveis = array_map(
            static fn ($valor) => $valor === EventoDeAuditoria::MASCARA_PESSOAL ? Text::_($valor) : $valor,
            $evento->antes()
        );

        return $valores === [] ? '' : (string) json_encode($visiveis, JSON_UNESCAPED_UNICODE);
    }
}
