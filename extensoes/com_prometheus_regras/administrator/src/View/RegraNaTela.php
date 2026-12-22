<?php

namespace Prometheus\Component\Regras\Administrator\View;

use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Tela\Dica;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Nome com o ⓘ, nunca o código da documentação (ADR 0016): a regra de origem de um parâmetro (gravada pela semente
 * de quem o semeou). O nome do requisito de uma transição vem do RotuloDoRequisito.
 */
final class RegraNaTela
{
    /** Regra de origem gravada pela semente => chave do nome; o ⓘ vem da mesma chave com _DICA. */
    private const REGRAS = [
        'RD-15'      => 'COM_PROMETHEUS_REGRAS_REGRA_MOEDAS',
        'RD-16'      => 'COM_PROMETHEUS_REGRAS_REGRA_COTACAO',
        'RS-03'      => 'COM_PROMETHEUS_REGRAS_REGRA_SESSAO',
        'RS-21'      => 'COM_PROMETHEUS_REGRAS_REGRA_PRIVACIDADE',
        'RF-BAS-005' => 'COM_PROMETHEUS_REGRAS_REGRA_BLOQUEIO',
        'RF-DEM-008' => 'COM_PROMETHEUS_REGRAS_REGRA_QUESTIONARIO',
        'RN-11'      => 'COM_PROMETHEUS_REGRAS_REGRA_TICKET',
        'RN-12'      => 'COM_PROMETHEUS_REGRAS_REGRA_JUSTIFICATIVA',
        'RN-25'      => 'COM_PROMETHEUS_REGRAS_REGRA_EMPRESA_NOVA',
        'RN-34'      => 'COM_PROMETHEUS_REGRAS_REGRA_CARGA_CONDUCAO',
        'RN-35'      => 'COM_PROMETHEUS_REGRAS_REGRA_CARGA_EXECUCAO',
        'RN-67'      => 'COM_PROMETHEUS_REGRAS_REGRA_TRILHA',
        'RN-70'      => 'COM_PROMETHEUS_REGRAS_REGRA_TEMPERATURA',
    ];

    /**
     * @return  string  HTML: o nome da regra com o ⓘ; a regra fora da lista sai como gravada, escapada.
     */
    public static function regra(string $regra): string
    {
        $chave = self::REGRAS[$regra] ?? '';

        if ($chave === '') {
            return htmlspecialchars($regra, ENT_QUOTES, 'UTF-8');
        }

        return htmlspecialchars(Text::_($chave), ENT_QUOTES, 'UTF-8') . Dica::html($chave);
    }
}
