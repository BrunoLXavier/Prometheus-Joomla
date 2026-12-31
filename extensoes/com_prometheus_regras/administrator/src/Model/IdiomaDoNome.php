<?php

namespace Prometheus\Component\Regras\Administrator\Model;

use Joomla\CMS\Factory;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O nome do parâmetro é uma chave de idioma do componente que o semeou (RegrasService::semearParametro()): a tela das
 * Regras carrega o idioma desse componente, achado pelo prefixo da chave (COM_PROMETHEUS_<CAPACIDADE>_...).
 */
final class IdiomaDoNome
{
    public static function carregar(string $chave): void
    {
        if (!preg_match('/^COM_PROMETHEUS_([A-Z]+)_/', $chave, $partes) || $partes[1] === 'REGRAS') {
            return;
        }

        $opcao = 'com_prometheus_' . strtolower($partes[1]);
        $pasta = JPATH_ADMINISTRATOR . '/components/' . $opcao;

        if (is_dir($pasta)) {
            Factory::getApplication()->getLanguage()->load($opcao, $pasta);
        }
    }
}
