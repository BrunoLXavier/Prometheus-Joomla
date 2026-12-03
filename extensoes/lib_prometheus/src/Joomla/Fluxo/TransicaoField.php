<?php

namespace Prometheus\Biblioteca\Joomla\Fluxo;

use Joomla\CMS\Form\Field\TransitionField;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O campo de transição do núcleo com o grupo "Executar transição" do Prometheus: o do núcleo usa a chave do
 * com_content (COM_CONTENT_RUN_TRANSITION), que não vale fora dele (ADR 0012).
 */
class TransicaoField extends TransitionField
{
    /**
     * @var string
     */
    protected $type = 'Transicao';

    /**
     * @return  array<int|string, mixed>
     */
    protected function getGroups()
    {
        Idioma::carregar();

        $doNucleo = Text::_('COM_CONTENT_RUN_TRANSITION');
        $grupos   = [];

        foreach (parent::getGroups() as $titulo => $opcoes) {
            $grupos[$titulo === $doNucleo ? Text::_('LIB_PROMETHEUS_FLUXO_EXECUTAR_TRANSICAO') : $titulo] = $opcoes;
        }

        return $grupos;
    }
}
