<?php

namespace Prometheus\Component\Regras\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Como as telas das Regras nomeiam o requisito: pelo nome do componente que o confere, nunca pelo código; na lista das
 * dispensas, "nome · transição", e a transição removida do fluxo pelo número.
 */
final class RotuloDoRequisito
{
    /**
     * @param   object              $linha       Com codigo, componente e transicao_id.
     * @param   array<int, string>  $transicoes  Transição => "Fluxo: transição" (OrigensDosRequisitos).
     */
    public static function de(object $linha, array $transicoes): string
    {
        $transicao = (int) $linha->transicao_id;

        return Text::sprintf(
            'COM_PROMETHEUS_REGRAS_REQUISITO_DA_TRANSICAO',
            self::nome($linha),
            $transicoes[$transicao] ?? Text::sprintf('COM_PROMETHEUS_REGRAS_TRANSICAO_REMOVIDA', $transicao)
        );
    }

    /**
     * @param   object  $linha  Com codigo e componente.
     */
    public static function nome(object $linha): string
    {
        $chave = self::chave((string) $linha->codigo, (string) $linha->componente);

        return $chave === '' ? (string) $linha->codigo : Text::_($chave);
    }

    /**
     * O nome do requisito é a chave <OPÇÃO>_REQUISITO_<CÓDIGO> do idioma do componente que o confere, a mesma do
     * quadro da ficha dele; o ⓘ, a mesma chave com _DICA (Dica::html()).
     *
     * @return  string  A chave do nome; vazia sem ela (componente desinstalado): a tela mostra o código.
     */
    public static function chave(string $codigo, string $componente): string
    {
        if (!preg_match('/^com_prometheus_[a-z0-9_]+$/', $componente)) {
            return '';
        }

        $idioma = Factory::getApplication()->getLanguage();
        $chave  = strtoupper($componente . '_REQUISITO_' . $codigo);
        $idioma->load($componente, JPATH_ADMINISTRATOR . '/components/' . $componente);

        return $idioma->hasKey($chave) ? $chave : '';
    }
}
