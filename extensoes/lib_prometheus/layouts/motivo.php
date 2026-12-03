<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/**
 * Diálogo do motivo (Joomla/Mvc/DialogoDeMotivo). Título, explicação e botão de confirmar são da tarefa pedida e vêm
 * do script lib_prometheus.motivo, que os lê dos textos do idioma.
 *
 * @var array{form: \Joomla\CMS\Form\Form} $displayData
 */

$rodape = '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">' . Text::_('JCANCEL') . '</button>'
    . '<button type="button" class="btn btn-primary" data-prometheus-confirmar></button>';

$corpo = '<div class="p-3"><p class="text-muted" data-prometheus-explicacao></p>'
    . $displayData['form']->renderField('motivo') . '</div>';

echo HTMLHelper::_(
    'bootstrap.renderModal',
    'prometheus-motivo',
    ['title' => '', 'footer' => $rodape, 'modalCss' => 'modal-dialog-centered'],
    $corpo
);
