<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Configuracao\Administrator\Extension\ItemDaSemente;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\DecisaoDaCoordenacao as Decisao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\AvisosDoTicketJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\SolucaoTecnicaJoomla as Solucao;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\ParametrosDaTemperaturaJoomla as Temperatura;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A semente das Prospecções, a cada instalação: os domínios (RD-19) de que os campos dependem, com os valores de que
 * o código depende protegidos, os parâmetros (RF-REG-005), o modelo do e-mail do ticket médio e os requisitos das
 * transições do quadro (RN-71, SementeDosRequisitos). Cada código semeado se anota: o que o Administrador excluiu não
 * volta.
 */
final class SementeDasProspeccoes
{
    /**
     * Domínio => [nome, valores (código => [nome, protegido])]. As questões da temperatura (D-28) e as respostas de
     * cada uma: os códigos são protegidos porque o cálculo depende deles (as colunas das respostas e os pontos).
     */
    private const DOMINIOS = [
        'temperatura'       => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_TEMPERATURA', [
            'quente' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_TEMPERATURA_QUENTE', true],
            'fria'   => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_TEMPERATURA_FRIA', true],
        ]],
        'etapa_prospeccao'  => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_ETAPA', [
            Etapas::TRIAGEM                => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_ETAPA_TRIAGEM', true],
            Etapas::APRESENTACAO           => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_ETAPA_APRESENTACAO', true],
            Etapas::DEMANDAS_IDENTIFICADAS => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_ETAPA_DEMANDAS_IDENTIFICADAS', true],
            Etapas::DEFINIR_FOMENTO        => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_ETAPA_DEFINIR_FOMENTO', true],
            Etapas::PROPOSTA_EM_ELABORACAO => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_ETAPA_PROPOSTA_EM_ELABORACAO', true],
            Etapas::EM_AVALIACAO           => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_ETAPA_EM_AVALIACAO', true],
            Etapas::ENCERRAMENTO           => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_ETAPA_ENCERRAMENTO', true],
        ]],
        'papel_organizacao' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_PAPEL', [
            'cliente_pagante'                    => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_PAPEL_CLIENTE_PAGANTE', true],
            'beneficiario_com_recursos_proprios' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_PAPEL_BENEFICIARIO', true],
            'parceiro_de_pdi'                    => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_PAPEL_PARCEIRO_DE_PDI', false],
        ]],
        'decisao_coordenacao' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_DECISAO', [
            Decisao::SEGUIR     => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_DECISAO_SEGUIR', true],
            Decisao::FORA       => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_DECISAO_FORA', true],
            Decisao::ENCAMINHAR => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_DECISAO_ENCAMINHAR', true],
        ]],
        'tag'               => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_TAG', []],
        'formato_apresentacao' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_FORMATO', [
            'no_isi'     => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_FORMATO_NO_ISI', false],
            'no_cliente' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_FORMATO_NO_CLIENTE', false],
            'on_line'    => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_FORMATO_ON_LINE', true],
        ]],
        'criterio_temperatura' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CRITERIO', [
            'q1' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CRITERIO_Q1', true],
            'q2' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CRITERIO_Q2', true],
            'q3' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CRITERIO_Q3', true],
            'q4' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CRITERIO_Q4', true],
            'q5' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CRITERIO_Q5', true],
            'q6' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CRITERIO_Q6', true],
        ]],
        'resposta_temperatura_q1' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q1', [
            'baixa' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q1_BAIXA', true],
            'media' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q1_MEDIA', true],
            'alta' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q1_ALTA', true],
        ]],
        'resposta_temperatura_q2' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q2', [
            'baixa' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q2_BAIXA', true],
            'media' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q2_MEDIA', true],
            'alta' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q2_ALTA', true],
        ]],
        'resposta_temperatura_q3' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q3', [
            'baixa' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q3_BAIXA', true],
            'media' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q3_MEDIA', true],
            'alta' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q3_ALTA', true],
        ]],
        'resposta_temperatura_q4' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q4', [
            'baixa' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q4_BAIXA', true],
            'media' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q4_MEDIA', true],
            'alta' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q4_ALTA', true],
        ]],
        'resposta_temperatura_q5' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q5', [
            'baixa' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q5_BAIXA', true],
            'media' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q5_MEDIA', true],
            'alta' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q5_ALTA', true],
        ]],
        'resposta_temperatura_q6' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q6', [
            'baixa' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q6_BAIXA', true],
            'media' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q6_MEDIA', true],
            'alta' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_RESPOSTA_Q6_ALTA', true],
        ]],
    ];

    /**
     * Parâmetro => tipo, valor, regra de origem, a chave do nome e, no de tempo, a unidade
     * (RegrasService::semearParametro()). Os valores são os do manual (D-28): Quente com 7 pontos ou mais; fator 1,0
     * até 60 dias, 0,8 até 120, 0,6 até 180 e 0,4 acima; cada resposta vale 0, 1 ou 2 pontos, pelo código dela
     * (baixa, media, alta).
     */
    private const PARAMETROS = [
        Temperatura::MINIMO_QUENTE => ['limitado', '7', 'RN-70', 'COM_PROMETHEUS_PROSPECCOES_PARAMETRO_MINIMO_QUENTE'],
        Temperatura::FATOR_TEMPO   => [
            'faixas', '60=1.0; 120=0.8; 180=0.6; 0.4', 'RN-70', 'COM_PROMETHEUS_PROSPECCOES_PARAMETRO_FATOR_TEMPO',
        ],
        Temperatura::PONTOS_RESPOSTA => [
            'por_codigo', 'baixa=0; media=1; alta=2', 'RN-70', 'COM_PROMETHEUS_PROSPECCOES_PARAMETRO_PONTOS_RESPOSTA',
        ],
        Solucao::VALOR_MAXIMO => [
            'dinheiro', '200000.00', 'RN-67', 'COM_PROMETHEUS_PROSPECCOES_PARAMETRO_TRILHA_VALOR_MAXIMO',
        ],
        Solucao::PRAZO_MAXIMO => [
            'inteiro', '6', 'RN-67', 'COM_PROMETHEUS_PROSPECCOES_PARAMETRO_TRILHA_PRAZO_MAXIMO', 'meses',
        ],
        // O Administrador pode já ter criado este pelas Regras: a semente só dá a vigência a quem não tem nenhuma.
        Solucao::MINIMO_SEM_JUSTIFICATIVA => [
            'dinheiro', '200000.00', 'RN-12', 'COM_PROMETHEUS_PROSPECCOES_PARAMETRO_MINIMO_SEM_JUSTIFICATIVA',
        ],
        // Até o plano anual (entrega 6), o ticket médio de referência é este parâmetro, com vigência por ano civil: a
        // Coordenação cria a do ano, e a rotina diária copia a do ano anterior se ninguém a criou (RN-11, decisão 7D).
        Solucao::TICKET => ['dinheiro', '400000.00', 'RN-11', 'COM_PROMETHEUS_PROSPECCOES_PARAMETRO_TICKET'],
    ];

    /**
     * Valores que passaram a protegidos depois de semeados (a decisão da Coordenação, decisão 3C): a semente os marca
     * a cada instalação e atualização, porque a marca de semeado impede regravá-los.
     */
    private const PROTEGIDOS_DEPOIS = ['decisao_coordenacao' => Decisao::CODIGOS];

    /** @var array<string, Language> */
    private array $idiomas = [];

    public function __construct(
        private readonly ConfiguracaoService $configuracao,
        private readonly ?RegrasService $regras,
        private readonly CodigosSemeadosJoomla $marcas,
        private readonly AvisosDoTicketJoomla $ticket
    ) {
    }

    /**
     * @param   array<string, int>  $transicoes  "de>para" => id da transição do quadro; "*>para", da de exceção.
     *
     * @throws  \RuntimeException  Domínio, valor ou requisito que não gravou.
     */
    public function semear(array $transicoes): void
    {
        $semeados = $this->marcas->todos();

        $dominios = self::DOMINIOS + DominiosDoComercial::DOMINIOS + DominiosDaProposta::DOMINIOS
            + DominiosDaProposta::DO_ENCERRAMENTO + DominiosDaAceita::DOMINIOS;

        foreach ($dominios as $dominio => [$chave, $valores]) {
            $this->semearDominio($semeados, $dominio, $chave, $valores);
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        PermissaoDoHandoff::conceder($db, $this->marcas, $semeados);
        PermissaoDoEncerrar::conceder($db, $this->marcas, $semeados);
        PermissaoDoEncerrar::restringir($db, $this->marcas, $semeados);

        if (!isset($semeados['email:' . AvisosDoTicketJoomla::MODELO])) {
            $this->ticket->semearModelo();
            $this->marcas->marcar(['email:' . AvisosDoTicketJoomla::MODELO]);
        }

        foreach (self::PROTEGIDOS_DEPOIS as $dominio => $codigos) {
            array_map(fn (string $codigo) => $this->configuracao->protegerValor($dominio, $codigo), $codigos);
        }

        if ($this->regras === null) {
            return;
        }

        foreach (self::PARAMETROS as $codigo => $semente) {
            if (!isset($semeados['parametro:' . $codigo])) {
                $this->regras->semearParametro($codigo, $semente);
                $this->marcas->marcar(['parametro:' . $codigo]);
            }
        }

        $this->acertarParametros($this->regras, $semeados);

        (new SementeDosRequisitos($this->configuracao, $this->regras, $this->marcas))->semear($semeados, $transicoes);
    }

    /**
     * Os tipos que os parâmetros ganharam depois de semeados (decisão M24): o mínimo para Quente, número com limites
     * (a coluna da pontuação guarda até 99.999,999), e as faixas do fator de tempo, cujo limite por fator o leitor
     * já confere. O serviço das Regras muda só o que cabe nas vigências e não repete o que já está certo. A unidade do
     * prazo da trilha simplificada (decisão 8A) se grava a cada instalação, para a tela a mostrar junto do valor. O
     * ticket médio vale por ano civil (RN-11, decisão 7D): a marca, e a vigência da semente, se ninguém a mudou,
     * termina em 31/12 do ano; uma vez só (anotado), para a vigência que alguém mudou não ir ao log a cada atualização.
     *
     * @param   array<string, true>  $semeados
     */
    private function acertarParametros(RegrasService $regras, array $semeados): void
    {
        $regras->acertarTipo(Temperatura::MINIMO_QUENTE, 'limitado');
        $regras->acertarTipo(Temperatura::FATOR_TEMPO, 'faixas');
        $regras->acertarUnidade(Solucao::PRAZO_MAXIMO, self::PARAMETROS[Solucao::PRAZO_MAXIMO][4]);

        if (!isset($semeados['renovacao:' . Solucao::TICKET])) {
            $regras->marcarRenovacaoAnual(Solucao::TICKET);
            $regras->encerrarVigenciaDaSemente(Solucao::TICKET, self::PARAMETROS[Solucao::TICKET][1]);
            $this->marcas->marcar(['renovacao:' . Solucao::TICKET]);
        }
    }

    /**
     * @param   array<string, true>  $semeados
     * @param   array<string, array{0: string, 1: bool}>  $valores   Código => [nome, protegido].
     */
    private function semearDominio(array $semeados, string $dominio, string $chave, array $valores): void
    {
        if (!isset($semeados['dominio:' . $dominio])) {
            $this->configuracao->semearDominio(
                new ItemDaSemente($dominio, $this->textos($chave)),
                $this->texto('pt-BR', 'COM_PROMETHEUS_PROSPECCOES_SEMENTE_USADO_EM')
            );
            $this->marcas->marcar(['dominio:' . $dominio]);
        }

        $novos = [];
        $ordem = 0;

        foreach ($valores as $codigo => [$nome, $protegido]) {
            $ordem++;

            if (!isset($semeados['valor:' . $dominio . '.' . $codigo])) {
                $novos[$codigo] = new ItemDaSemente(
                    $codigo,
                    $this->textos($nome),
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
