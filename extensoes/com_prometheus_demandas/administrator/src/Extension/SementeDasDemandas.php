<?php

namespace Prometheus\Component\Demandas\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Configuracao\Administrator\Extension\ItemDaSemente;
use Prometheus\Component\Demandas\Administrator\Infraestrutura\RegrasDoQuestionarioJoomla;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A semente das Demandas, a cada instalação: os domínios (RD-19) da porta de entrada, do resultado da aderência e do
 * papel da pergunta (o da decisão da Coordenação, C37, é das Prospecções), com os valores de que o código depende
 * protegidos; o parâmetro questionario.minimo_apoio; e a versão 2 do questionário (decisão 4A), pelo número. Cada
 * código semeado se anota: o que o Administrador excluiu não volta.
 */
final class SementeDasDemandas
{
    /** Domínio => [nome, valores (código => [nome, protegido])]. */
    private const DOMINIOS = [
        'porta_entrada'       => ['COM_PROMETHEUS_DEMANDAS_SEMENTE_PORTA', [
            'porta_1' => ['COM_PROMETHEUS_DEMANDAS_SEMENTE_PORTA_1', true],
            'porta_2' => ['COM_PROMETHEUS_DEMANDAS_SEMENTE_PORTA_2', true],
            'porta_3' => ['COM_PROMETHEUS_DEMANDAS_SEMENTE_PORTA_3', true],
            'porta_4' => ['COM_PROMETHEUS_DEMANDAS_SEMENTE_PORTA_4', true],
            'porta_5' => ['COM_PROMETHEUS_DEMANDAS_SEMENTE_PORTA_5', true],
        ]],
        'resultado_aderencia' => ['COM_PROMETHEUS_DEMANDAS_SEMENTE_ADERENCIA', [
            'dentro_do_perfil'           => ['COM_PROMETHEUS_DEMANDAS_SEMENTE_ADERENCIA_DENTRO', true],
            'fora_do_perfil'             => ['COM_PROMETHEUS_DEMANDAS_SEMENTE_ADERENCIA_FORA', false],
            'encaminhar_ou_coexecutar'   => ['COM_PROMETHEUS_DEMANDAS_SEMENTE_ADERENCIA_ENCAMINHAR', false],
            'avaliar_na_reuniao_semanal' => ['COM_PROMETHEUS_DEMANDAS_SEMENTE_ADERENCIA_AVALIAR', true],
        ]],
        RegrasDoQuestionarioJoomla::PAPEL => ['COM_PROMETHEUS_DEMANDAS_SEMENTE_PAPEL', [
            'maturidade_tecnologica' => ['COM_PROMETHEUS_DEMANDAS_SEMENTE_PAPEL_TECNOLOGICA', true],
            'maturidade_mercado'     => ['COM_PROMETHEUS_DEMANDAS_SEMENTE_PAPEL_MERCADO', true],
        ]],
    ];

    /** Tipo, valor, regra de origem e a chave do nome (RegrasService::semearParametro()). */
    private const MINIMO_APOIO = ['inteiro', '5', 'RF-DEM-008', 'COM_PROMETHEUS_DEMANDAS_PARAMETRO_MINIMO_APOIO'];

    /** @var array<string, Language> */
    private array $idiomas = [];

    /** @var array<string, true> */
    private array $semeados;

    public function __construct(
        private readonly ConfiguracaoService $configuracao,
        private readonly ?RegrasService $regras,
        private readonly CodigosSemeadosJoomla $marcas
    ) {
        $this->semeados = $marcas->todos();
    }

    /**
     * @throws  \RuntimeException  Domínio, valor ou parâmetro que não gravou.
     */
    public function semear(): void
    {
        $usadoEm = $this->texto('pt-BR', 'COM_PROMETHEUS_DEMANDAS_SEMENTE_USADO_EM');

        foreach (self::DOMINIOS as $dominio => [$chave, $valores]) {
            if (!isset($this->semeados['dominio:' . $dominio])) {
                $this->configuracao->semearDominio(new ItemDaSemente($dominio, $this->textos($chave)), $usadoEm);
                $this->marcas->marcar(['dominio:' . $dominio]);
            }

            $this->valores($dominio, $valores);
        }

        $marca = 'parametro:' . RegrasDoQuestionarioJoomla::MINIMO_APOIO;

        if ($this->regras !== null && !isset($this->semeados[$marca])) {
            $this->regras->semearParametro(RegrasDoQuestionarioJoomla::MINIMO_APOIO, self::MINIMO_APOIO);
            $this->marcas->marcar([$marca]);
        }
    }

    /**
     * @param   array<string, array{0: string, 1: bool}>  $valores  Código => [nome, protegido].
     */
    private function valores(string $dominio, array $valores): void
    {
        $novos = [];
        $ordem = 0;

        foreach ($valores as $codigo => [$nome, $protegido]) {
            $ordem++;

            if (!isset($this->semeados['valor:' . $dominio . '.' . $codigo])) {
                $novos[$codigo] = new ItemDaSemente($codigo, $this->textos($nome), $protegido, $ordem);
            }
        }

        if ($novos !== []) {
            $this->configuracao->semearValores($dominio, array_values($novos));
            $this->marcas->marcar(array_map(fn (string $c) => 'valor:' . $dominio . '.' . $c, array_keys($novos)));
        }
    }

    /**
     * @return  array<string, string>  Idioma => texto.
     */
    private function textos(string $chave): array
    {
        $textos = [];

        foreach (['pt-BR', 'en-US', 'es-ES'] as $tag) {
            $textos[$tag] = $this->texto($tag, $chave);
        }

        return $textos;
    }

    private function texto(string $tag, string $chave): string
    {
        if (!isset($this->idiomas[$tag])) {
            $idioma = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);
            $idioma->load(DemandasComponent::OPCAO, JPATH_ADMINISTRATOR . '/components/' . DemandasComponent::OPCAO);
            $this->idiomas[$tag] = $idioma;
        }

        return $this->idiomas[$tag]->_($chave);
    }
}
