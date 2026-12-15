<?php

namespace Prometheus\Biblioteca\Joomla\Tela;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Prometheus\Biblioteca\Joomla\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ícone ⓘ de um campo, de uma coluna ou de um título (ADR 0016): o resumo vem da chave do rótulo com o sufixo _DICA,
 * nos arquivos de idioma da extensão. Sem a chave, nada: os campos e as colunas do núcleo do Joomla ficam como estão.
 * Até a wiki chegar, o ícone só mostra o resumo e não abre link.
 */
final class Dica
{
    public const SUFIXO = '_DICA';

    /**
     * Numera os resumos da página, para o aria-describedby de cada ícone apontar só para o seu. A linha clonada de um
     * subformulário ganha o id dela no dica.js do template.
     */
    private static int $contador = 0;

    /**
     * @param   string  $chave  Chave de idioma do rótulo (a mesma do label do campo ou do cabeçalho da coluna).
     *
     * @return  string  O ícone com o resumo, ou vazio se o rótulo não tem a chave _DICA.
     */
    public static function html(string $chave): string
    {
        $idioma = Factory::getApplication()->getLanguage();

        if ($chave === '' || !$idioma->hasKey($chave . self::SUFIXO)) {
            return '';
        }

        return self::comResumo(Text::_($chave), Text::_($chave . self::SUFIXO));
    }

    /**
     * O ícone de um campo, pela chave do rótulo. O campo cujo rótulo vem de um cadastro (o texto de uma questão num
     * domínio) não tem chave de rótulo: o resumo vem da chave fixa do atributo dica, e o nome do artigo da wiki, da
     * chave do atributo artigo (sem ela, o próprio rótulo). Como no html(), chave que não existe não dá ícone.
     */
    public static function doCampo(FormField $campo): string
    {
        $chave = (string) $campo->getAttribute('dica');

        if ($chave === '') {
            return self::html((string) $campo->getAttribute('label'));
        }

        $idioma = Factory::getApplication()->getLanguage();
        $artigo = (string) $campo->getAttribute('artigo');

        if (!$idioma->hasKey($chave)) {
            return '';
        }

        return self::comResumo(
            $artigo !== '' && $idioma->hasKey($artigo) ? Text::_($artigo) : (string) $campo->getAttribute('label'),
            Text::_($chave)
        );
    }

    /**
     * O ícone com um resumo já traduzido, quando ele não vem de uma chave _DICA desta extensão (o resumo da regra de
     * um requisito, que o componente dono manda na resposta do evento).
     *
     * @param   string  $prefixo  Do id do resumo: a mensagem montada num pedido e mostrada no seguinte usa outro, para
     *                            não repetir o id de um ícone da página.
     *
     * @return  string  O ícone, ou vazio sem resumo.
     */
    public static function comResumo(string $rotulo, string $resumo, string $prefixo = 'prometheus-dica-'): string
    {
        if (trim($resumo) === '') {
            return '';
        }

        Idioma::carregar();

        return LayoutHelper::render(
            'prometheus.campo.rotulo',
            ['rotulo' => $rotulo, 'resumo' => $resumo, 'id' => $prefixo . ++self::$contador],
            JPATH_LIBRARIES . '/prometheus/layouts'
        );
    }

    /**
     * Cabeçalho de coluna que não ordena: o título num span, que o seletor de colunas do Joomla (table.columns) lê
     * como o nome da coluna, e o ícone ao lado.
     */
    public static function coluna(string $chave): string
    {
        return '<span>' . Text::_($chave) . '</span>' . self::html($chave);
    }
}
