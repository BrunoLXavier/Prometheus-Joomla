<?php

namespace Prometheus\Component\Configuracao\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Coluna do texto em cada idioma da interface (nome_pt_br, rotulo_en_us...). Sem tradução no idioma de quem vê, a tela
 * cai para o pt-BR (RF-I18N-003).
 */
final class ColunaDoIdioma
{
    /**
     * Idiomas da interface (RR-05) => sufixo da coluna. O primeiro é o de queda.
     */
    public const IDIOMAS = ['pt-BR' => 'pt_br', 'en-US' => 'en_us', 'es-ES' => 'es_es'];

    /**
     * @param   string  $prefixo  nome ou rotulo.
     * @param   string  $idioma   Tag do idioma pedido (o e-mail, no de quem recebe); vazio, o de quem vê.
     *
     * @return  string  A coluna no idioma de quem vê; num idioma fora dos três, a do pt-BR.
     */
    public static function atual(string $prefixo, string $idioma = ''): string
    {
        $tag = $idioma !== '' ? $idioma : Factory::getApplication()->getLanguage()->getTag();

        return $prefixo . '_' . (self::IDIOMAS[$tag] ?? self::IDIOMAS['pt-BR']);
    }

    /**
     * @param   string  $prefixo  nome ou rotulo.
     * @param   string  $alias    Alias da tabela na consulta.
     * @param   string  $idioma   Tag do idioma pedido; vazio, o de quem vê.
     *
     * @return  string  Expressão SQL do texto no idioma de quem vê, com a queda para o pt-BR quando está vazio.
     */
    public static function expressao(string $prefixo, string $alias, string $idioma = ''): string
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $atual = $db->quoteName($alias . '.' . self::atual($prefixo, $idioma));
        $queda = $db->quoteName($alias . '.' . $prefixo . '_pt_br');

        return 'COALESCE(NULLIF(' . $atual . ', ' . $db->quote('') . '), ' . $queda . ')';
    }
}
