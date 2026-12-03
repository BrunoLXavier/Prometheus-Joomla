<?php

namespace Prometheus\Component\Termos\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\Joomla\Idioma;
use Prometheus\Biblioteca\Joomla\Mvc\MensagemDaRecusa;
use Prometheus\Component\Termos\Administrator\Aplicacao\TermosEmEdicao;
use Prometheus\Component\Termos\Administrator\Dominio\ArquivoRecusado;
use Prometheus\Component\Termos\Administrator\Dominio\TermoRecusado;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Traduz as recusas do domínio dos termos em mensagens da tela, já em HTML escapado: a palavra e o detalhe vêm do que
 * foi digitado ou do arquivo enviado.
 */
final class MensagemDoTermo
{
    private const TERMO = [
        TermoRecusado::SINONIMO_SEM_LETRA => 'COM_PROMETHEUS_TERMOS_ERRO_SINONIMO_SEM_LETRA',
        TermoRecusado::SINONIMO_LONGO     => 'COM_PROMETHEUS_TERMOS_ERRO_SINONIMO_LONGO',
        TermoRecusado::USA_SINONIMO       => 'COM_PROMETHEUS_TERMOS_ERRO_USA_SINONIMO',
    ];

    private const ARQUIVO = [
        ArquivoRecusado::SEM_ARQUIVO     => 'COM_PROMETHEUS_TERMOS_ERRO_ARQUIVO_SEM_ARQUIVO',
        ArquivoRecusado::TIPO            => 'COM_PROMETHEUS_TERMOS_ERRO_ARQUIVO_TIPO',
        ArquivoRecusado::TAMANHO         => 'COM_PROMETHEUS_TERMOS_ERRO_ARQUIVO_TAMANHO',
        ArquivoRecusado::CODIFICACAO     => 'COM_PROMETHEUS_TERMOS_ERRO_ARQUIVO_CODIFICACAO',
        ArquivoRecusado::JSON            => 'COM_PROMETHEUS_TERMOS_ERRO_ARQUIVO_JSON',
        ArquivoRecusado::RAIZ            => 'COM_PROMETHEUS_TERMOS_ERRO_ARQUIVO_RAIZ',
        ArquivoRecusado::VAZIO           => 'COM_PROMETHEUS_TERMOS_ERRO_ARQUIVO_VAZIO',
        ArquivoRecusado::DEMAIS_TERMOS   => 'COM_PROMETHEUS_TERMOS_ERRO_ARQUIVO_DEMAIS_TERMOS',
        ArquivoRecusado::ITEM            => 'COM_PROMETHEUS_TERMOS_ERRO_ARQUIVO_ITEM',
        ArquivoRecusado::CAMPO           => 'COM_PROMETHEUS_TERMOS_ERRO_ARQUIVO_CAMPO',
        ArquivoRecusado::CODIGO          => 'COM_PROMETHEUS_TERMOS_ERRO_ARQUIVO_CODIGO',
        ArquivoRecusado::CODIGO_REPETIDO => 'COM_PROMETHEUS_TERMOS_ERRO_ARQUIVO_CODIGO_REPETIDO',
        ArquivoRecusado::SINONIMO        => 'COM_PROMETHEUS_TERMOS_ERRO_ARQUIVO_SINONIMO',
        ArquivoRecusado::USA_SINONIMO    => 'COM_PROMETHEUS_TERMOS_ERRO_ARQUIVO_USA_SINONIMO',
    ];

    private const IDIOMAS = [
        'pt-BR' => 'COM_PROMETHEUS_TERMOS_IDIOMA_PT_BR',
        'en-US' => 'COM_PROMETHEUS_TERMOS_IDIOMA_EN_US',
        'es-ES' => 'COM_PROMETHEUS_TERMOS_IDIOMA_ES_ES',
    ];

    public static function doTermo(TermoRecusado $e): string
    {
        return Text::sprintf(
            self::TERMO[$e->codigo],
            Text::_(self::IDIOMAS[$e->idioma] ?? 'COM_PROMETHEUS_TERMOS_IDIOMA_PT_BR'),
            self::escapar($e->palavra),
            self::escapar($e->termo)
        );
    }

    /**
     * @return  list<string>  Uma linha por problema, com a posição do termo no arquivo e o detalhe.
     */
    public static function doArquivo(ArquivoRecusado $e): array
    {
        return array_map(
            fn (array $p) => Text::sprintf(self::ARQUIVO[$p[0]], $p[1], self::escapar($p[2])),
            $e->problemas
        );
    }

    /**
     * @return  list<string>  Uma linha por termo em edição, com quem o edita e desde quando.
     */
    public static function emEdicao(TermosEmEdicao $e): array
    {
        Idioma::carregar();
        $linhas = [];

        foreach ($e->termos as $codigo => $posse) {
            $linhas[] = Text::sprintf(
                'COM_PROMETHEUS_TERMOS_ERRO_EM_EDICAO',
                self::escapar((string) $codigo),
                MensagemDaRecusa::de(new SemBloqueio($posse))
            );
        }

        return $linhas;
    }

    private static function escapar(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
    }
}
