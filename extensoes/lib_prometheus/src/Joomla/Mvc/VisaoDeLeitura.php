<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Biblioteca\Joomla\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Consulta de um registro só para leitura (ADR 0018), aberta pelo link de outro registro (layout
 * prometheus.registro.link): na janela, a partir de uma ficha, ou como página, a partir de uma lista. O formulário da
 * ficha, com os campos travados, sem bloqueio de edição (não faz check-out) e sem gravar nada; como página, só com o
 * título e o Voltar. Entra só quem entra no componente (o despachante confere core.manage), como na lista.
 */
abstract class VisaoDeLeitura extends HtmlView
{
    /**
     * Componente dono das fichas (com_prometheus_<x>).
     */
    protected const string OPCAO = '';

    /**
     * Fichas que se consultam: o nome da visão da ficha, que é também o do modelo dela.
     *
     * @var list<string>
     */
    protected const array FICHAS = [];

    /**
     * Campo do registro que dá o título da consulta como página.
     */
    protected const string CAMPO_DO_NOME = 'nome';

    public Form $form;

    public \stdClass $item;

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @throws  \RuntimeException  Ficha que não se consulta aqui ou registro que não existe (404).
     */
    public function display($tpl = null): void
    {
        $entrada = Factory::getApplication()->getInput();
        $ficha   = $entrada->getCmd('ficha');
        $id      = $entrada->getInt('id');
        $modelo  = \in_array($ficha, static::FICHAS, true) && $id > 0 ? $this->modelo($ficha) : null;
        $item    = $modelo?->getItem($id);

        if ($modelo === null || !$item instanceof \stdClass || (int) $item->id !== $id) {
            throw new \RuntimeException(Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
        }

        // Sem os dados da sessão (o que a pessoa digitava em outra ficha): só o registro gravado. O id vai junto porque
        // há fichas que montam o formulário conforme o registro seja novo ou não (a Sigla da empresa).
        $formulario = $modelo->getForm(['id' => $id], false);
        $formulario->bind($item);
        FichaSoLeitura::travar($formulario);
        $this->form = $formulario;
        $this->item = $item;

        if ($entrada->getCmd('tmpl') !== 'component') {
            $this->barraDaPagina($item);
        }

        parent::display($tpl);
    }

    private function barraDaPagina(\stdClass $item): void
    {
        Idioma::carregar();
        $nome = trim((string) ($item->{static::CAMPO_DO_NOME} ?? ''));
        $titulo = $nome === ''
            ? Text::_('LIB_PROMETHEUS_CONSULTA')
            : Text::sprintf('LIB_PROMETHEUS_CONSULTA_DE', $this->escape($nome));
        ToolbarHelper::title($titulo, 'eye');
        ToolbarHelper::back();
    }

    /**
     * O modelo da ficha, novo e sem ler a requisição, criado pela fábrica do próprio componente.
     */
    private function modelo(string $ficha): ?AdminModel
    {
        $componente = Factory::getApplication()->bootComponent(static::OPCAO);
        $modelo     = $componente instanceof MVCComponent
            ? $componente->getMVCFactory()->createModel(ucfirst($ficha), 'Administrator', ['ignore_request' => true])
            : null;

        return $modelo instanceof AdminModel ? $modelo : null;
    }
}
