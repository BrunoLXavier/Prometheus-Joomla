<?php

namespace Prometheus\Biblioteca\Joomla\Email;

use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O idioma em que o com_mails monta o e-mail: o de quem recebe, com os textos do componente (da administração), e o
 * pt-BR por baixo, para a chave sem tradução (RF-I18N-003). O MailsHelper do núcleo só carrega um idioma por extensão
 * em cada requisição e procura os textos do componente no site: daí esta fábrica própria.
 */
final class IdiomaDoEmail implements LanguageFactoryInterface
{
    /**
     * @param   LanguageFactoryInterface  $fabrica  A fábrica do núcleo.
     * @param   string                    $opcao    O componente dono dos textos (com_prometheus_<capacidade>).
     */
    public function __construct(private readonly LanguageFactoryInterface $fabrica, private readonly string $opcao)
    {
    }

    public function createLanguage($lang, $debug = false): Language
    {
        $idioma = $this->fabrica->createLanguage($lang, $debug);
        $pasta  = JPATH_ADMINISTRATOR . '/components/' . $this->opcao;

        foreach (array_unique(['pt-BR', (string) $lang]) as $tag) {
            $idioma->load($this->opcao, $pasta, $tag, true, false);
        }

        return $idioma;
    }
}
