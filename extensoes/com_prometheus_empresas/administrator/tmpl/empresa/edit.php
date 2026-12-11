<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;

/** @var \Prometheus\Component\Empresas\Administrator\View\Empresa\HtmlView $this */

$layouts = JPATH_ADMINISTRATOR . '/components/com_prometheus_empresas/layouts';
$abas    = [];

if (!empty($this->item->id)) {
    $ativos = \count(array_filter($this->contratos, fn (object $c) => $c->situacao === 'ativo'));
    $abas[] = [
        'chave'  => 'unidades',
        'titulo' => Text::sprintf('COM_PROMETHEUS_EMPRESAS_ABA_UNIDADES', \count($this->unidades)),
        'html'   => LayoutHelper::render('unidades', ['view' => $this], $layouts),
    ];
    $abas[] = [
        'chave'  => 'contratos',
        'titulo' => Text::sprintf('COM_PROMETHEUS_EMPRESAS_ABA_CONTRATOS', $ativos),
        'html'   => LayoutHelper::render('contratos-da-empresa', ['view' => $this], $layouts),
    ];
}

echo LayoutHelper::render(
    'ficha',
    [
        'view'     => $this,
        'ficha'    => 'empresa',
        'dados'    => LayoutHelper::render('dados-da-empresa', ['view' => $this], $layouts),
        'abas'     => $abas,
        'registro' => ['empresaNova' => $this->empresaNova, 'recusa' => $this->recusaDaEmpresaNova],
        'lateral'  => LayoutHelper::render('raiz-do-cnpj', [], $layouts),
    ],
    $layouts
);
