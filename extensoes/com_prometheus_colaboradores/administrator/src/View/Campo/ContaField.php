<?php

namespace Prometheus\Component\Colaboradores\Administrator\View\Campo;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Conta de acesso do colaborador: os usuários ativos dos grupos internos (ColaboradoresComponent::contas()). A conta
 * já ligada aparece mesmo que tenha saído da lista (bloqueada, por exemplo), para a ficha mostrar o que está gravado.
 *
 * <field name="usuario_id" type="Conta" addfieldprefix="Prometheus\Component\Colaboradores\Administrator\View\Campo" />
 */
class ContaField extends ListField
{
    /**
     * @var string
     */
    protected $type = 'Conta';

    /**
     * @var string
     */
    protected $layout = 'joomla.form.field.list-fancy-select';

    /**
     * @return  array<int, object>
     */
    protected function getOptions()
    {
        $opcoes     = parent::getOptions();
        $atual      = (int) $this->value;
        $componente = Factory::getApplication()->bootComponent(ColaboradoresComponent::OPCAO);
        $contas     = $componente instanceof ColaboradoresComponent ? $componente->contas($atual) : [];

        foreach ($contas as $id => $texto) {
            $opcoes[] = HTMLHelper::_('select.option', (string) $id, $texto);
        }

        return $opcoes;
    }
}
