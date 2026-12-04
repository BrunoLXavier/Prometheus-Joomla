<?php

namespace Prometheus\Component\Contatos\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Configuracao\Administrator\Extension\ItemDaSemente;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\UsoDosValores;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Semente dos Contatos (especificação da entrega 2, "Sementes"; manual, seção 7.4.1): o domínio finalidade do
 * tratamento, pelo serviço público da Configuração, com os valores do mockup, sem proteção (o Administrador os mantém).
 * Só trata código nunca semeado: o que o Administrador mudou fica, e o que ele excluiu definitivamente não volta
 * (SementeDoComponente). Os textos vêm do .ini de cada idioma.
 */
final class SementeDosContatos
{
    /** Código => chave do rótulo. */
    private const VALORES = [
        'prospeccao_relacionamento' => 'COM_PROMETHEUS_CONTATOS_SEMENTE_FINALIDADE_PROSPECCAO',
        'assinatura_contrato'       => 'COM_PROMETHEUS_CONTATOS_SEMENTE_FINALIDADE_ASSINATURA',
    ];

    /** @var array<string, Language> */
    private array $idiomas = [];

    public function __construct(
        private readonly ConfiguracaoService $configuracao,
        private readonly CodigosSemeadosJoomla $marcas
    ) {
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
