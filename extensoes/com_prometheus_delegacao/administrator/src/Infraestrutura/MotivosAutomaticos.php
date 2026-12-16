<?php

namespace Prometheus\Component\Delegacao\Administrator\Infraestrutura;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\AvisosDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Extension\DelegacaoComponent;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os motivos que o sistema grava sozinho (cancelamento e fechamento automáticos): texto gravado como dado, então sai
 * no idioma padrão da administração e não no de quem causou a mudança; sem arquivo nesse idioma, cai para o pt-BR
 * (AGENTS.md, seção 15).
 */
final class MotivosAutomaticos
{
    private const CHAVES = [
        AvisosDaDelegacao::MOTIVO_PENDENTE_ENCERRADA => 'COM_PROMETHEUS_DELEGACAO_MOTIVO_PENDENTE_ENCERRADA',
        AvisosDaDelegacao::MOTIVO_SUGESTAO_AREA      => 'COM_PROMETHEUS_DELEGACAO_MOTIVO_SUGESTAO_AREA',
        AvisosDaDelegacao::MOTIVO_SUGESTAO_ENCERRADA => 'COM_PROMETHEUS_DELEGACAO_MOTIVO_SUGESTAO_ENCERRADA',
    ];

    public function texto(string $motivo, string $dado): string
    {
        $tag    = (string) ComponentHelper::getParams('com_languages')->get('administrator', 'pt-BR');
        $chave  = self::CHAVES[$motivo];
        $idioma = $this->idioma($tag);

        if (!$idioma->hasKey($chave)) {
            $tag    = 'pt-BR';
            $idioma = $this->idioma($tag);
        }

        if ($motivo === AvisosDaDelegacao::MOTIVO_SUGESTAO_AREA) {
            $dado = Fontes::dosCampos()?->rotulo('area', $dado, $tag) ?? $dado;
        }

        if ($motivo === AvisosDaDelegacao::MOTIVO_PENDENTE_ENCERRADA) {
            $dado = $this->nomeDoStatus($dado, $idioma);
        }

        return sprintf($idioma->_($chave), $dado);
    }

    /**
     * Pelo serviço público das Prospecções (ADR 0005); sem elas, fica o código.
     */
    private function nomeDoStatus(string $status, Language $idioma): string
    {
        $prospeccoes = Factory::getApplication()->bootComponent('com_prometheus_prospeccoes');

        return $prospeccoes instanceof ProspeccoesService ? $prospeccoes->nomeDoStatusEm($status, $idioma) : $status;
    }

    private function idioma(string $tag): Language
    {
        $idioma = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);
        $idioma->load(DelegacaoComponent::OPCAO, JPATH_ADMINISTRATOR . '/components/' . DelegacaoComponent::OPCAO);

        return $idioma;
    }
}
