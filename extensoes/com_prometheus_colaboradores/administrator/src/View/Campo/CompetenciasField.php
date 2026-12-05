<?php

namespace Prometheus\Component\Colaboradores\Administrator\View\Campo;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Competências do colaborador (C34): lista livre, sem domínio. A seleção do núcleo com allow-custom: cada texto
 * digitado vira uma competência; as já gravadas aparecem como opções.
 *
 * <field name="competencias" type="Competencias" multiple="true"
 *     addfieldprefix="Prometheus\Component\Colaboradores\Administrator\View\Campo" />
 */
class CompetenciasField extends ListField
{
    /**
     * @var string
     */
    protected $type = 'Competencias';

    /**
     * @var string
     */
    protected $layout = 'joomla.form.field.list-fancy-select';

    /**
     * @return  string
     */
    protected function getInput()
    {
        return (string) preg_replace('/<joomla-field-fancy-select\b/', '$0 allow-custom', parent::getInput(), 1);
    }

    /**
     * @return  array<int, object>
     */
    protected function getOptions()
    {
        $opcoes = parent::getOptions();

        foreach ((array) $this->value as $competencia) {
            if ((string) $competencia !== '') {
                $opcoes[] = HTMLHelper::_('select.option', (string) $competencia, (string) $competencia);
            }
        }

        return $opcoes;
    }
}
