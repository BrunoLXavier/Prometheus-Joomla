<?php

namespace Prometheus\Component\Regras\Administrator\Model;

use Joomla\CMS\Language\Text;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Como as telas das Regras nomeiam a regra de origem de um parâmetro (gravada pela semente de quem o semeou): pelo
 * nome, nunca pelo código da documentação (ADR 0016). A lista ordena e busca pelo mesmo nome (RI-06).
 */
final class RotuloDaRegra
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
     * @return  string  A chave do nome; vazia para a regra fora da lista.
     */
    public static function chave(string $regra): string
    {
        return self::REGRAS[$regra] ?? '';
    }

    /**
     * @return  string  O nome no idioma de quem vê; a regra fora da lista, como gravada.
     */
    public static function nome(string $regra): string
    {
        $chave = self::chave($regra);

        return $chave === '' ? $regra : Text::_($chave);
    }
}
