<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Configuracao\Administrator\Extension\ItemDaSemente;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaApresentacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaTriagem;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A semente das Prospecções, a cada instalação: os domínios (RD-19) de que os campos dependem, com os valores de que
 * o código depende protegidos, e os requisitos das transições do quadro (RN-71), dispensáveis pela Coordenação. Cada
 * código semeado se anota: o que o Administrador excluiu não volta.
 */
final class SementeDasProspeccoes
{
    /** Domínio => [valores (código => protegido), onde se usa]. */
    private const DOMINIOS = [
        'temperatura'       => [['quente' => true, 'fria' => true], 'TEMPERATURA'],
        'etapa_prospeccao'  => [[
            Etapas::TRIAGEM => true, Etapas::APRESENTACAO => true, Etapas::DEMANDAS_IDENTIFICADAS => true,
            Etapas::DEFINIR_FOMENTO => true, Etapas::PROPOSTA_EM_ELABORACAO => true, Etapas::EM_AVALIACAO => true,
            Etapas::ENCERRAMENTO => true,
        ], 'ETAPA'],
        'papel_organizacao' => [[
            'cliente_pagante' => true, 'beneficiario_com_recursos_proprios' => true, 'parceiro_de_pdi' => false,
        ], 'PAPEL'],
        'tag'               => [[], 'TAG'],
    ];

    /** Transição => requisitos. */
    private const REQUISITOS = [
        Etapas::TRIAGEM . '>' . Etapas::APRESENTACAO                     => RequisitosDaTriagem::SECOES,
        Etapas::APRESENTACAO . '>' . Etapas::DEMANDAS_IDENTIFICADAS      => RequisitosDaApresentacao::SECOES,
    ];

    /** @var array<string, Language> */
    private array $idiomas = [];

    public function __construct(
        private readonly ConfiguracaoService $configuracao,
        private readonly ?RegrasService $regras,
        private readonly CodigosSemeadosJoomla $marcas
    ) {
    }

    /**
     * @param   array<string, int>  $transicoes  "de>para" => id da transição do quadro.
     *
     * @throws  \RuntimeException  Domínio, valor ou requisito que não gravou.
     */
    public function semear(array $transicoes): void
    {
        $semeados = $this->marcas->todos();

        foreach (self::DOMINIOS as $dominio => [$valores, $sufixo]) {
            $this->semearDominio($semeados, $dominio, $valores, $sufixo);
        }

        if ($this->regras === null) {
            return;
        }

        $coordenacao = $this->configuracao->gruposDosPerfis()['coordenacao'];

        foreach (self::REQUISITOS as $transicao => $requisitos) {
            foreach (array_keys($requisitos) as $codigo) {
                $marca = 'requisito:' . $transicao . '.' . $codigo;

                if (!isset($semeados[$marca]) && isset($transicoes[$transicao])) {
                    $this->regras->semearRequisito(
                        $transicoes[$transicao],
                        $codigo,
                        ProspeccoesComponent::OPCAO,
                        $coordenacao
                    );
                    $this->marcas->marcar([$marca]);
                }
            }
        }
    }

    /**
     * @param   array<string, true>  $semeados
     * @param   array<string, bool>  $valores   Código => protegido.
     */
    private function semearDominio(array $semeados, string $dominio, array $valores, string $sufixo): void
    {
        $chave = 'COM_PROMETHEUS_PROSPECCOES_SEMENTE_' . $sufixo;

        if (!isset($semeados['dominio:' . $dominio])) {
            $this->configuracao->semearDominio(
                new ItemDaSemente($dominio, $this->textos($chave)),
                $this->texto('pt-BR', 'COM_PROMETHEUS_PROSPECCOES_SEMENTE_USADO_EM')
            );
            $this->marcas->marcar(['dominio:' . $dominio]);
        }

        $novos = [];
        $ordem = 0;

        foreach ($valores as $codigo => $protegido) {
            $ordem++;

            if (!isset($semeados['valor:' . $dominio . '.' . $codigo])) {
                $novos[$codigo] = new ItemDaSemente(
                    $codigo,
                    $this->textos($chave . '_' . strtoupper($codigo)),
                    $protegido,
                    $ordem
                );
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
            $idioma->load(
                ProspeccoesComponent::OPCAO,
                JPATH_ADMINISTRATOR . '/components/' . ProspeccoesComponent::OPCAO
            );
            $this->idiomas[$tag] = $idioma;
        }

        return $this->idiomas[$tag]->_($chave);
    }
}
