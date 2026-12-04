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
 * @var array{form: \Joomla\CMS\Form\Form, aviso?: string} $displayData
 */
$aviso = (string) ($displayData['aviso'] ?? '');

$rodape = '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">' . Text::_('JCANCEL') . '</button>'
    . '<button type="button" class="btn btn-primary" data-prometheus-confirmar></button>';

// O alerta é o da tarefa (por exemplo, que a anonimização não se desfaz); o aviso vale para toda tarefa da tela.
$corpo = '<div class="p-3"><div class="alert alert-warning" role="alert" data-prometheus-alerta hidden></div>'
    . '<p class="text-muted" data-prometheus-explicacao></p>'
    . $displayData['form']->renderField('motivo')
    . ($aviso === '' ? '' : '<div class="alert alert-info mb-0">' . htmlspecialchars($aviso, ENT_QUOTES, 'UTF-8')
        . '</div>')
    . '</div>';

echo HTMLHelper::_(
    'bootstrap.renderModal',
    'prometheus-motivo',
    ['title' => '', 'footer' => $rodape, 'modalCss' => 'modal-dialog-centered'],
    $corpo
);
