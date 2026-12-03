<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

use Joomla\CMS\MVC\Controller\AdminController;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base dos controladores de lista dos componentes do Prometheus.
 * Fixa $option e $view_list pelas constantes da subclasse (ADR 0012): o MVC do Joomla deduziria a opção do
 * namespace (com_<capacidade>, sem o prefixo prometheus_).
 */
abstract class ControladorDeLista extends AdminController
{
    /**
     * Opção do componente (com_prometheus_<capacidade>); a subclasse a declara.
     */
    protected const string OPCAO = '';

    /**
     * Visão da lista (o inflector do Joomla é inglês: "item" não vira "itens"); a subclasse a declara.
     */
    protected const string LISTA = '';

    /**
     * @param   mixed  ...$argumentos  Os do construtor do AdminController, repassados sem mudança.
     */
    public function __construct(mixed ...$argumentos)
    {
        $this->option    = ConstanteDaSubclasse::exigir(static::OPCAO, static::class);
        $this->view_list = ConstanteDaSubclasse::exigir(static::LISTA, static::class);

        parent::__construct(...$argumentos);
    }
}
