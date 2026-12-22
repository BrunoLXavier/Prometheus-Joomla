<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

use Joomla\CMS\Form\Field\RadioField;
use Prometheus\Biblioteca\Joomla\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Rádio Sim/Não com as chaves da biblioteca (LIB_PROMETHEUS_SIM e LIB_PROMETHEUS_NAO), no lugar de JYES e JNO do
 * núcleo, que o pacote pt-BR oficial traduz como "Nunca" (ADR 0022). As opções vêm do XML, na ordem que o layout pede;
 * o campo só carrega o idioma da biblioteca antes de traduzi-las, porque a tela pode ser de fora do Prometheus (as
 * Opções do com_config, o estilo do template no com_templates).
 *
 * <field name="x" type="SimNao" layout="joomla.form.field.radio.switcher"
 *     addfieldprefix="Prometheus\Biblioteca\Joomla\Campo">
 *     <option value="0">LIB_PROMETHEUS_NAO</option>
 *     <option value="1">LIB_PROMETHEUS_SIM</option>
 * </field>
 */
class SimNaoField extends RadioField
{
    /**
     * @var string
     */
    protected $type = 'SimNao';

    /**
     * @return  array<int, object>
     */
    protected function getOptions()
    {
        Idioma::carregar();

        return parent::getOptions();
    }
}
