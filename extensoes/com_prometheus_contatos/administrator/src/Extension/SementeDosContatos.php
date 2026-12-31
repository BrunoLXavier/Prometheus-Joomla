<?php

namespace Prometheus\Component\Contatos\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Configuracao\Administrator\Extension\ItemDaSemente;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\LimiteDaConfirmacaoJoomla;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\Tabelas;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\UsoDosValores;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Semente dos Contatos (especificação da entrega 2, "Sementes"; manual, seção 7.4.1): o domínio finalidade do
 * tratamento, pelo serviço público da Configuração, com os valores do mockup, sem proteção (o Administrador os mantém),
 * e os parâmetros do limite de tentativas da confirmação do pedido de privacidade, pelo serviço público das Regras
 * (RS-21: 5 tentativas a cada 15 minutos). Só trata código nunca semeado: o que o Administrador mudou fica, e o que
 * ele excluiu definitivamente não volta (SementeDoComponente). Os textos vêm do .ini de cada idioma.
 */
final class SementeDosContatos
{
    /** Código => chave do rótulo. */
    private const VALORES = [
        'prospeccao_relacionamento' => 'COM_PROMETHEUS_CONTATOS_SEMENTE_FINALIDADE_PROSPECCAO',
        'assinatura_contrato'       => 'COM_PROMETHEUS_CONTATOS_SEMENTE_FINALIDADE_ASSINATURA',
    ];

    /**
     * Parâmetro => tipo, valor, regra de origem, a chave do nome e, no de tempo, a unidade
     * (RegrasService::semearParametro()).
     */
    private const PARAMETROS = [
        LimiteDaConfirmacaoJoomla::TENTATIVAS => [
            'positivo', '5', 'RS-21', 'COM_PROMETHEUS_CONTATOS_PARAMETRO_PRIVACIDADE_TENTATIVAS',
        ],
        LimiteDaConfirmacaoJoomla::MINUTOS    => [
            'positivo', '15', 'RS-21', 'COM_PROMETHEUS_CONTATOS_PARAMETRO_PRIVACIDADE_MINUTOS', 'minutos',
        ],
    ];

    /** @var array<string, Language> */
    private array $idiomas = [];

    public function __construct(
        private readonly ConfiguracaoService $configuracao,
        private readonly RegrasService $regras,
        private readonly CodigosSemeadosJoomla $marcas
    ) {
    }

    /**
     * @throws  \RuntimeException  Sem a Configuração ou as Regras.
     */
    public static function doSistema(DatabaseInterface $db): self
    {
        $app          = Factory::getApplication();
        $configuracao = $app->bootComponent('com_prometheus_configuracao');
        $regras       = $app->bootComponent('com_prometheus_regras');

        if (!$configuracao instanceof ConfiguracaoService || !$regras instanceof RegrasService) {
            throw new \RuntimeException(ContatosComponent::OPCAO . ': a semente exige a Configuração e as Regras');
        }

        return new self($configuracao, $regras, new CodigosSemeadosJoomla($db, Tabelas::SEMEADOS));
    }

    /**
     * @throws  \RuntimeException  Domínio ou valor que não gravou.
     */
    public function semear(): void
    {
        $semeados = $this->marcas->todos();
        $dominio  = UsoDosValores::DOMINIO;

        if (!isset($semeados['dominio:' . $dominio])) {
            $this->configuracao->semearDominio(
                new ItemDaSemente($dominio, $this->textos('COM_PROMETHEUS_CONTATOS_SEMENTE_FINALIDADE')),
                $this->texto('pt-BR', 'COM_PROMETHEUS_CONTATOS_SEMENTE_USADO_EM')
            );
            $this->marcas->marcar(['dominio:' . $dominio]);
        }

        $novos = [];
        $ordem = 0;

        foreach (self::VALORES as $codigo => $chave) {
            $ordem++;

            if (!isset($semeados['valor:' . $dominio . '.' . $codigo])) {
                $novos[$codigo] = new ItemDaSemente($codigo, $this->textos($chave), false, $ordem);
            }
        }

        if ($novos !== []) {
            $this->configuracao->semearValores($dominio, array_values($novos));
            $this->marcas->marcar(array_map(fn (string $c) => 'valor:' . $dominio . '.' . $c, array_keys($novos)));
        }

        $this->parametros($semeados);
    }

    /**
     * @param   array<string, true>  $semeados  Os códigos já tratados.
     */
    private function parametros(array $semeados): void
    {
        foreach (self::PARAMETROS as $codigo => $semente) {
            if (!isset($semeados['parametro:' . $codigo])) {
                $this->regras->semearParametro($codigo, $semente);
                $this->marcas->marcar(['parametro:' . $codigo]);
            }

            // A semente não muda o parâmetro já semeado: a unidade (decisão 8A) se acerta a cada instalação.
            if (isset($semente[4])) {
                $this->regras->acertarUnidade($codigo, $semente[4]);
            }
        }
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
            $idioma = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);
            $idioma->load(ContatosComponent::OPCAO, JPATH_ADMINISTRATOR . '/components/' . ContatosComponent::OPCAO);
            $this->idiomas[$tag] = $idioma;
        }

        return $this->idiomas[$tag]->_($chave);
    }
}
