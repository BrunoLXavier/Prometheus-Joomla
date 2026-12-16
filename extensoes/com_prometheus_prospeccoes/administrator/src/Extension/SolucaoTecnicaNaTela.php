<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Campo\NumeroNoIdioma;
use Prometheus\Biblioteca\Valor\Moeda;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaSolucaoTecnica as Requisitos;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\SolucaoTecnica;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\TrilhaSimplificada as Trilha;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\SolucaoTecnicaJoomla;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O Valor da prospecção e a trilha simplificada para a tela (a visão não usa o domínio): o dinheiro na moeda base,
 * com o código ISO e o número no formato do idioma, e os critérios da trilha com o valor na prospecção e o limite.
 */
final class SolucaoTecnicaNaTela
{
    public function __construct(private readonly SolucaoTecnicaJoomla $leitor = new SolucaoTecnicaJoomla())
    {
    }

    /**
     * @return  array{valor: string, minima: string, maxima: string, base: string, trilha: bool,
     *                criterios: array<string, array{naProspeccao: string, limite: string, atende: bool}>}|null
     *          O Valor ('' a calcular) e as faixas na moeda base, e a trilha; null sem a moeda base.
     */
    public function doId(int $id): ?array
    {
        $solucao = $this->leitor->doId($id);

        return $solucao === null ? null : $this->daSolucao($solucao);
    }

    /**
     * @param   object  $linha  A linha da lista, com as colunas da SolucaoTecnicaJoomla.
     *
     * @return  array{valor: string, trilha: bool}  O Valor ('' a calcular) e se está na trilha.
     */
    public function daLinha(object $linha): array
    {
        $solucao = $this->leitor->daLinha($linha);
        $valor   = $solucao?->valor();

        return [
            'valor'  => $valor === null ? '' : self::dinheiro($valor->valor, $valor->base),
            'trilha' => (bool) $solucao?->trilha->atende(),
        ];
    }

    /**
     * @return  array<string, string>  Requisito feito => o dado que o cumpriu, escapado: a faixa e o prazo, a data
     *          da apresentação formal e a justificativa registrada (só quando ela é pedida).
     */
    public function feitos(int $id): array
    {
        $solucao = $this->leitor->doId($id);

        if ($solucao === null) {
            return [];
        }

        $feitos = [];
        $faixa  = $solucao->valor();
        $prazo  = $solucao->estimativa->prazoMeses;

        if ($solucao->estimativa->completa() && $faixa->minima !== null && $faixa->maxima !== null) {
            $feitos[Requisitos::ESTIMATIVA_RAPIDA] = Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_FEITO_ESTIMATIVA_RAPIDA',
                self::dinheiro($faixa->minima, $faixa->base),
                self::dinheiro($faixa->maxima, $faixa->base),
                $prazo
            );
        }

        if ($solucao->dataFormal !== '') {
            $feitos[Requisitos::DATA_APRESENTACAO_FORMAL] = Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_FEITO_DATA_APRESENTACAO_FORMAL',
                HTMLHelper::_('date', $solucao->dataFormal, Text::_('DATE_FORMAT_LC4'), null)
            );
        }

        if ($solucao->justificativa !== '' && $solucao->pedeJustificativa()) {
            $feitos[Requisitos::JUSTIFICATIVA_ESTRATEGICA] = Text::_(
                'COM_PROMETHEUS_PROSPECCOES_FEITO_JUSTIFICATIVA_ESTRATEGICA'
            );
        }

        return array_map(fn (string $texto) => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'), $feitos);
    }

    /**
     * @return  string  "BRL 450.000,00": o código ISO e o número no formato do idioma, nas casas da moeda; ''
     *                  sem valor.
     */
    public static function dinheiro(?string $valor, Moeda $moeda): string
    {
        return $valor === null ? '' : $moeda->codigoIso . ' ' . NumeroNoIdioma::paraTela($valor, $moeda->casas);
    }

    /**
     * @return  array{valor: string, minima: string, maxima: string, base: string, trilha: bool,
     *                criterios: array<string, array{naProspeccao: string, limite: string, atende: bool}>}
     */
    private function daSolucao(SolucaoTecnica $solucao): array
    {
        $valor  = $solucao->valor();
        $trilha = $solucao->trilha;
        $na     = $this->naProspeccao($trilha);
        $limite = $this->limites($trilha);

        $criterios = [];

        foreach ($trilha->criterios() as $codigo => $atende) {
            $criterios[$codigo] = ['naProspeccao' => $na[$codigo], 'limite' => $limite[$codigo], 'atende' => $atende];
        }

        return [
            'valor'     => self::dinheiro($valor->valor, $valor->base),
            'minima'    => self::dinheiro($valor->minima, $valor->base),
            'maxima'    => self::dinheiro($valor->maxima, $valor->base),
            'base'      => $valor->base->codigoIso,
            'trilha'    => $trilha->atende(),
            'criterios' => $criterios,
        ];
    }

    /**
     * @return  array<string, string>  Critério => o dado da prospecção; "ainda sem" antes de existir.
     */
    private function naProspeccao(Trilha $trilha): array
    {
        $semDado = Text::_('COM_PROMETHEUS_PROSPECCOES_TRILHA_SEM_DADO');
        $valor   = $trilha->valor;
        $temPi   = $trilha->potencialPi === null ? '' : (string) (int) $trilha->potencialPi;
        $pi      = [
            '' => $semDado,
            '1' => Text::_('COM_PROMETHEUS_PROSPECCOES_TRILHA_COM_PI'),
            '0' => Text::_('COM_PROMETHEUS_PROSPECCOES_TRILHA_SEM_PI'),
        ];

        return [
            Trilha::VALOR                   => $valor->valor === null || $valor->maxima === null ? $semDado
                : Text::sprintf(
                    'COM_PROMETHEUS_PROSPECCOES_TRILHA_VALOR_E_FAIXA',
                    self::dinheiro($valor->valor, $valor->base),
                    self::dinheiro($valor->maxima, $valor->base)
                ),
            Trilha::CONTRATACAO             => $trilha->contratacao === '' ? $semDado
                : (Rotulos::valor('modelo_contratacao', $trilha->contratacao) ?: $trilha->contratacao),
            Trilha::PROPRIEDADE_INTELECTUAL => $pi[$temPi],
            Trilha::PRAZO                   => $trilha->prazoMeses === null ? $semDado
                : Text::sprintf('COM_PROMETHEUS_PROSPECCOES_TRILHA_MESES', $trilha->prazoMeses),
        ];
    }

    /**
     * @return  array<string, string>  Critério => o limite; "sem parâmetro vigente" sem ele.
     */
    private function limites(Trilha $trilha): array
    {
        $semLimite = Text::_('COM_PROMETHEUS_PROSPECCOES_TRILHA_SEM_LIMITE');

        return [
            Trilha::VALOR                   => $trilha->valorMaximo === null ? $semLimite : Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_TRILHA_ABAIXO_DE',
                self::dinheiro($trilha->valorMaximo, $trilha->valor->base)
            ),
            Trilha::CONTRATACAO             => Text::_('COM_PROMETHEUS_PROSPECCOES_TRILHA_CONTRATACAO_DIRETA'),
            Trilha::PROPRIEDADE_INTELECTUAL => Text::_('COM_PROMETHEUS_PROSPECCOES_TRILHA_SEM_PI'),
            Trilha::PRAZO                   => $trilha->prazoMaximoMeses === null ? $semLimite
                : Text::sprintf('COM_PROMETHEUS_PROSPECCOES_TRILHA_ATE_MESES', $trilha->prazoMaximoMeses),
        ];
    }
}
