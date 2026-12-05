<?php

namespace Prometheus\Component\Colaboradores\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ChaveDaFila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\TipoDeFila;
use Prometheus\Component\Colaboradores\Administrator\Infraestrutura\FilasDasAreasJoomla;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Configuracao\Administrator\Extension\ItemDaSemente;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Semente dos Colaboradores (especificação da entrega 2, "Sementes" e "Escolhas do agente"; manual, seção 7.4.1; D-18):
 * os domínios área de enquadramento (as 3 linhas de pesquisa, protegidas) e trilha, pelo serviço público da
 * Configuração; os limites da carga (RN-34, RN-35), pelo das Regras; e as duas filas de cada área. Só trata código
 * nunca semeado: o que o Administrador mudou fica, e o que ele excluiu definitivamente não volta. Os textos vêm do .ini
 * de cada idioma.
 */
final class SementeDosColaboradores
{
    /**
     * Domínio => chave do nome e os valores (código => chave do rótulo e se é protegido, RD-19). O código da área é o
     * nome no código do dicionário (area); as siglas são as do manual (C11).
     */
    private const DOMINIOS = [
        'area'   => ['COM_PROMETHEUS_COLABORADORES_SEMENTE_AREA', [
            'scf' => ['COM_PROMETHEUS_COLABORADORES_SEMENTE_AREA_SCF', true],
            'iac' => ['COM_PROMETHEUS_COLABORADORES_SEMENTE_AREA_IAC', true],
            'ms'  => ['COM_PROMETHEUS_COLABORADORES_SEMENTE_AREA_MS', true],
        ]],
        'trilha' => ['COM_PROMETHEUS_COLABORADORES_SEMENTE_TRILHA', [
            'pesquisa' => ['COM_PROMETHEUS_COLABORADORES_SEMENTE_TRILHA_PESQUISA', false],
            'tecnica'  => ['COM_PROMETHEUS_COLABORADORES_SEMENTE_TRILHA_TECNICA', false],
        ]],
    ];

    /** Parâmetros dos limites: tipo, valor, regra e a chave do nome (RegrasService::semearParametro()). */
    private const PARAMETROS = [
        ColaboradoresComponent::LIMITE_CONDUCAO => [
            'inteiro', '20', 'RN-34', 'COM_PROMETHEUS_COLABORADORES_PARAMETRO_LIMITE_CONDUCAO',
        ],
        ColaboradoresComponent::LIMITE_EXECUCAO => [
            'inteiro', '5', 'RN-35', 'COM_PROMETHEUS_COLABORADORES_PARAMETRO_LIMITE_EXECUCAO',
        ],
    ];

    /** @var array<string, Language> */
    private array $idiomas = [];

    /** @var array<string, true> */
    private array $semeados;

    public function __construct(
        private readonly ConfiguracaoService $configuracao,
        private readonly RegrasService $regras,
        private readonly CodigosSemeadosJoomla $marcas,
        private readonly FilasDasAreasJoomla $filas
    ) {
        $this->semeados = $marcas->todos();
    }

    /**
     * @throws  \RuntimeException  Domínio, valor, parâmetro ou fila que não gravou.
     */
    public function semear(): void
    {
        $usadoEm = $this->texto('pt-BR', 'COM_PROMETHEUS_COLABORADORES_SEMENTE_USADO_EM');

        foreach (self::DOMINIOS as $dominio => [$nome, $valores]) {
            $itens = [];
            $ordem = 0;

            foreach ($valores as $codigo => [$rotulo, $protegido]) {
                $itens[] = new ItemDaSemente($codigo, $this->textos($rotulo), $protegido, ++$ordem);
            }

            $this->dominio($dominio, $this->textos($nome), $usadoEm, $itens);
        }

        foreach (self::PARAMETROS as $codigo => $semente) {
            if (!isset($this->semeados['parametro:' . $codigo])) {
                $this->regras->semearParametro($codigo, $semente);
                $this->marcar(['parametro:' . $codigo]);
            }
        }

        $this->filas();
    }

    /**
     * As duas filas de cada área semeada, vazias (a área que o Administrador criar depois ganha as filas na primeira
     * gravação de um colaborador dela).
     */
    private function filas(): void
    {
        foreach (array_keys(self::DOMINIOS['area'][1]) as $area) {
            foreach (TipoDeFila::cases() as $tipo) {
                $chave = new ChaveDaFila($area, $tipo);

                if (!isset($this->semeados['fila:' . $chave->texto()])) {
                    $this->filas->fila($chave);
                    $this->marcar(['fila:' . $chave->texto()]);
                }
            }
        }
    }

    /**
     * @param   array<string, string>  $nome     Nome do domínio nos três idiomas.
     * @param   list<ItemDaSemente>    $valores  Valores do domínio.
     */
    private function dominio(string $codigo, array $nome, string $usadoEm, array $valores): void
    {
        $marca = 'dominio:' . $codigo;

        if (!isset($this->semeados[$marca])) {
            $this->configuracao->semearDominio(new ItemDaSemente($codigo, $nome), $usadoEm);
            $this->marcar([$marca]);
        }

        $novos = array_values(array_filter(
            $valores,
            fn (ItemDaSemente $valor) => !isset($this->semeados['valor:' . $codigo . '.' . $valor->codigo])
        ));

        if ($novos !== []) {
            $this->configuracao->semearValores($codigo, $novos);
            $this->marcar(array_map(fn (ItemDaSemente $valor) => 'valor:' . $codigo . '.' . $valor->codigo, $novos));
        }
    }

    /**
     * @param   list<string>  $marcas  Códigos tratados agora.
     */
    private function marcar(array $marcas): void
    {
        $this->marcas->marcar($marcas);
        $this->semeados += array_fill_keys($marcas, true);
    }

    /**
     * @return  array<string, string>  Idioma => texto da chave.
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
            $opcao  = ColaboradoresComponent::OPCAO;
            $idioma = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);
            $idioma->load($opcao, JPATH_ADMINISTRATOR . '/components/' . $opcao);
            $this->idiomas[$tag] = $idioma;
        }

        return $this->idiomas[$tag]->_($chave);
    }
}
