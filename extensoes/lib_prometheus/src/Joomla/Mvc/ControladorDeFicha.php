<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\FormController;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base dos controladores de ficha dos componentes do Prometheus.
 * Fixa $option e $view_list pelas constantes da subclasse (ADR 0012): o MVC do Joomla deduziria a opção do
 * namespace (com_<capacidade>, sem o prefixo prometheus_). O bloqueio de edição da ficha vem do PosseDaFicha.
 * Nenhuma ficha tem lote: o batchWorkflowStage() do núcleo mudaria o estágio sem a regra das transições.
 */
abstract class ControladorDeFicha extends FormController
{
    use PosseDaFicha;

    /**
     * Opção do componente (com_prometheus_<capacidade>); a subclasse a declara.
     */
    protected const string OPCAO = '';

    /**
     * Visão da lista (o inflector do Joomla é inglês: "item" não vira "itens"); a subclasse a declara.
     */
    protected const string LISTA = '';

    /**
     * @param   mixed  ...$argumentos  Os do construtor do FormController, repassados sem mudança.
     */
    public function __construct(mixed ...$argumentos)
    {
        $this->option    = ConstanteDaSubclasse::exigir(static::OPCAO, static::class);
        $this->view_list = ConstanteDaSubclasse::exigir(static::LISTA, static::class);

        parent::__construct(...$argumentos);
    }

    /**
     * Recusa a tarefa de lote com 403 (o núcleo daria 500 sem a visão do lote).
     *
     * @param   mixed  $model  Modelo.
     *
     * @return  never
     *
     * @throws  NotAllowed
     */
    public function batch($model = null)
    {
        throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
    }
}
