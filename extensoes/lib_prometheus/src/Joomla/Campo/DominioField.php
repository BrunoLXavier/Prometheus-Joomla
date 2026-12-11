<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Seleção de um valor de domínio (RD-19): só os ativos, na ordem do domínio; o valor inativo já gravado no registro
 * continua aparecendo, com a marca "inativo", para não se perder ao gravar. Aceita multiple="true". Com
 * incluir="true" (as tags da prospecção), a seleção com busca aceita um texto novo, que chega como "#new#<texto>" e
 * quem grava o converte num valor do domínio (RD-19).
 *
 * <field name="porte" type="Dominio" dominio="porte" addfieldprefix="Prometheus\Biblioteca\Joomla\Campo" />
 */
class DominioField extends ListField
{
    /**
     * @var string
     */
    protected $type = 'Dominio';

    /** Prefixo do texto novo, o mesmo do campo de tags do núcleo. */
    public const PREFIXO_DO_NOVO = '#new#';

    protected function getInput()
    {
        if ((string) $this->element['incluir'] !== 'true' || $this->readonly || $this->disabled) {
            return parent::getInput();
        }

        $this->layout = 'joomla.form.field.list-fancy-select';
        $incluir      = ' allow-custom new-item-prefix="' . self::PREFIXO_DO_NOVO . '"';

        return (string) preg_replace('/<joomla-field-fancy-select\b/', '$0' . $incluir, parent::getInput(), 1);
    }

    /**
     * @return  array<int, object>
     */
    protected function getOptions()
    {
        Idioma::carregar();

        $opcoes  = parent::getOptions();
        $dominio = (string) $this->element['dominio'];
        $fonte   = Fontes::dosCampos();

        if ($fonte === null || $dominio === '') {
            return $opcoes;
        }

        // As opções fixas do XML (como "todas" num filtro) não são valores do domínio nem viram "inativo".
        $codigos = array_map(fn (object $opcao) => (string) $opcao->value, $opcoes);

        foreach ($fonte->valoresAtivos($dominio) as $valor) {
            $codigos[] = $valor->codigo();
            $opcoes[]  = HTMLHelper::_('select.option', $valor->codigo(), $fonte->rotulo($dominio, $valor->codigo()));
        }

        // No campo multiple (multiple="true"), o valor é a lista dos códigos gravados.
        $atuais = array_filter(array_map('strval', (array) $this->value), fn (string $c) => $c !== '');

        foreach (array_diff($atuais, $codigos) as $atual) {
            $rotulo   = Text::sprintf('LIB_PROMETHEUS_CAMPO_VALOR_INATIVO', $fonte->rotulo($dominio, $atual));
            $opcoes[] = HTMLHelper::_('select.option', $atual, $rotulo);
        }

        return $opcoes;
    }
}
