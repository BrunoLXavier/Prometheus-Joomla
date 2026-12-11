<?php

namespace Prometheus\Component\Regras\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Configuracao\Administrator\Extension\ItemDaSemente;
use Prometheus\Component\Regras\Administrator\Dominio\SituacaoDaDispensa;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Semente do domínio situação da dispensa (RD-19; especificação da entrega 3a, "Sementes"), pelo serviço público da
 * Configuração: Ativa e Encerrada, protegidos, porque o código depende deles. A Configuração só cria o que falta pelo
 * código; os textos vêm do .ini de cada idioma.
 */
final class SementeDaDispensa
{
    public const DOMINIO = 'situacao_dispensa';

    /** Valor => chave do rótulo. */
    private const VALORES = [
        SituacaoDaDispensa::Ativa->value     => 'COM_PROMETHEUS_REGRAS_SEMENTE_DISPENSA_ATIVA',
        SituacaoDaDispensa::Encerrada->value => 'COM_PROMETHEUS_REGRAS_SEMENTE_DISPENSA_ENCERRADA',
    ];

    /** @var array<string, Language> */
    private array $idiomas = [];

    public function __construct(private readonly ConfiguracaoService $configuracao)
    {
    }

    /**
     * @throws  \RuntimeException  Domínio ou valor que não gravou.
     */
    public function semear(): void
    {
        $this->configuracao->semearDominio(
            new ItemDaSemente(self::DOMINIO, $this->textos('COM_PROMETHEUS_REGRAS_SEMENTE_DISPENSA')),
            $this->texto('pt-BR', 'COM_PROMETHEUS_REGRAS_SEMENTE_USADO_EM')
        );

        $valores = [];
        $ordem   = 0;

        foreach (self::VALORES as $codigo => $chave) {
            $valores[] = new ItemDaSemente($codigo, $this->textos($chave), true, ++$ordem);
        }

        $this->configuracao->semearValores(self::DOMINIO, $valores);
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
            $opcao  = RegrasComponent::OPCAO;
            $idioma = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);
            $idioma->load($opcao, JPATH_ADMINISTRATOR . '/components/' . $opcao);
            $this->idiomas[$tag] = $idioma;
        }

        return $this->idiomas[$tag]->_($chave);
    }
}
