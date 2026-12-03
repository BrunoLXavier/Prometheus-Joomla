<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

use Joomla\CMS\MVC\Model\AdminModel;
use Prometheus\Biblioteca\Joomla\Adaptador\ExpiracaoDoBloqueio;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base dos modelos de ficha dos componentes do Prometheus. Fixa $option pelas constantes da subclasse
 * (ADR 0012): o MVC do Joomla deduziria a opção do namespace (com_<capacidade>, sem o prefixo prometheus_). O
 * check-out encerra antes a posse vencida de outra pessoa (RF-BAS-005).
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

    /**
     * Posse de outra pessoa sem sinal de vida além de bloqueio.expira_minutos não segura o registro (RF-BAS-005): é
     * encerrada, com auditoria, antes do check-out nativo, que a recusaria. Vale para abrir a ficha e para as tarefas
     * da lista, que pegam o registro por aqui.
     *
     * @param   int|null  $pk  Registro.
     *
     * @return  bool
     */
    public function checkout($pk = null)
    {
        if ((int) $pk > 0) {
            $this->encerrarPosseVencida((int) $pk);
        }

        return parent::checkout($pk);
    }

    /**
     * @return  string  com_prometheus_<capacidade>.<entidade>, como a auditoria e o bloqueio nomeiam o registro.
     */
    public function contexto(): string
    {
        return $this->option . '.' . $this->getName();
    }

    private function encerrarPosseVencida(int $id): void
    {
        $tabela = $this->getTable();

        if (!$tabela->hasField('checked_out') || !$tabela->load($id)) {
            return;
        }

        $dono = (int) $tabela->{$tabela->getColumnAlias('checked_out')};

        if ($dono > 0 && $dono !== (int) $this->getCurrentUser()->id) {
            (new ExpiracaoDoBloqueio($this->getDatabase(), [$this->contexto() => $tabela->getTableName()]))
                ->encerrarSeVencido($this->contexto(), $id);
        }
    }
}
