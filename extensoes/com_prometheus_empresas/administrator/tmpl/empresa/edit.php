<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;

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

// O Inativar da ficha manda este registro como o cid[] marcado da lista; o diálogo pede o motivo. Ele fica fora do
// formulário, senão o motivo obrigatório e vazio barra a validação do Salvar.
$extras = $this->inativavel
    ? '<span data-prometheus-nome="' . $this->escape((string) $this->item->razao_social) . '">'
        . '<input type="hidden" name="cid[]" value="' . (int) $this->item->id . '"></span>'
    : '';

echo LayoutHelper::render(
    'ficha',
    [
        'view'     => $this,
        'ficha'    => 'empresa',
        'dados'    => LayoutHelper::render('dados-da-empresa', ['view' => $this], $layouts),
        'abas'     => $abas,
        'registro' => ['empresaNova' => $this->empresaNova],
        'lateral'  => LayoutHelper::render('raiz-do-cnpj', [], $layouts),
        'extras'   => $extras,
    ],
    $layouts
);

echo $this->inativavel ? DialogoDeMotivo::html() : '';
