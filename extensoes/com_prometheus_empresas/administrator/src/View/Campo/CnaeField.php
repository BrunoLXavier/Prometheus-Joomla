<?php

namespace Prometheus\Component\Empresas\Administrator\View\Campo;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Empresas\Administrator\Extension\Cnae;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Subclasse da CNAE (C06, RF-ORG-007): seleção com busca no servidor (tarefa empresa.cnae) pelo código, com ou sem
 * máscara, ou por parte da descrição. A CNAE já gravada aparece com a máscara e a descrição; a inativada, com a marca
 * "inativa"; o código fora do domínio, com "fora da lista", até ser trocado.
 *
 * <field name="cnae" type="Cnae" addfieldprefix="Prometheus\Component\Empresas\Administrator\View\Campo" />
 */
class CnaeField extends ListField
{
    private const MINIMO_DA_BUSCA = 2;

    /**
     * @var string
     */
    protected $type = 'Cnae';

    /**
     * @var string
     */
    protected $layout = 'joomla.form.field.list-fancy-select';

    /**
     * @return  string
     */
    protected function getInput()
    {
        $url = Route::_(
            'index.php?option=' . EmpresasComponent::OPCAO . '&task=empresa.cnae&format=json&'
            . Session::getFormToken() . '=1',
            false
        );
        // A busca no servidor é a do empresa.js, que agrupa as subclasses pela seção (a remote-search do núcleo só
        // aceita a lista simples); o endereço e o mínimo entram no elemento que o layout do núcleo monta.
        $busca = ' data-prometheus-cnae="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"'
            . ' min-term-length="' . self::MINIMO_DA_BUSCA . '"';

        return (string) preg_replace('/<joomla-field-fancy-select\b/', '$0' . $busca, parent::getInput(), 1);
    }

    /**
     * @return  array<int, object>
     */
    protected function getOptions()
    {
        $opcoes = parent::getOptions();
        $codigo = (string) $this->value;

        if ($codigo !== '') {
            $opcoes[] = HTMLHelper::_('select.option', $codigo, $this->rotuloAtual($codigo));
        }

        return $opcoes;
    }

    private function rotuloAtual(string $codigo): string
    {
        $fonte   = Factory::getApplication()->bootComponent('com_prometheus_configuracao');
        $mascara = Cnae::mascarar($codigo);

        if (!$fonte instanceof ConfiguracaoService) {
            return $mascara;
        }

        try {
            $valor = $fonte->valor(Cnae::DOMINIO, $codigo);
        } catch (\DomainException) {
            return Text::sprintf('COM_PROMETHEUS_EMPRESAS_CNAE_FORA_DA_LISTA', $mascara);
        }

        $texto = $mascara . ' ' . $fonte->rotulo(Cnae::DOMINIO, $codigo);

        return $valor->ativo() ? $texto : Text::sprintf('COM_PROMETHEUS_EMPRESAS_CNAE_INATIVA', $texto);
    }
}
