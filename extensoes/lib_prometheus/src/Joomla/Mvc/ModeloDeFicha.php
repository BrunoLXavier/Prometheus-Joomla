<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

use Joomla\CMS\MVC\Model\AdminModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base dos modelos de ficha dos componentes do Prometheus. Fixa $option pelas constantes da subclasse
 * (ADR 0012): o MVC do Joomla deduziria a opção do namespace (com_<capacidade>, sem o prefixo prometheus_).
 */
abstract class ModeloDeFicha extends AdminModel
{
    /**
     * Opção do componente (com_prometheus_<capacidade>); a subclasse a declara.
     */
    protected const string OPCAO = '';

    /**
     * @param   mixed  ...$argumentos  Os do construtor do AdminModel, repassados sem mudança.
     */
    public function __construct(mixed ...$argumentos)
    {
        $this->option = ConstanteDaSubclasse::exigir(static::OPCAO, static::class);

        parent::__construct(...$argumentos);
    }
}
