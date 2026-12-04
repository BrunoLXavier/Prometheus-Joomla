<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Prometheus\Biblioteca\Joomla\Adaptador\ExpiracaoDoBloqueio;
use Prometheus\Biblioteca\Joomla\Campo\ValoresDosDominios;
use Prometheus\Biblioteca\Joomla\Idioma;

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
    /**
     * Além da validação do formulário, confere os códigos dos campos de domínio no servidor (ValoresDosDominios).
     *
     * @param   Form                  $form   Formulário.
     * @param   array<string, mixed>  $data   Dados enviados.
     * @param   string|null           $group  Grupo de campos.
     *
     * @return  array<string, mixed>|false
     */
    public function validate($form, $data, $group = null)
    {
        $validos = parent::validate($form, $data, $group);

        if ($validos === false || $group !== null) {
            return $validos;
        }

        $tabela  = $this->getTable();
        $id      = (int) ($validos[$tabela->getKeyName()] ?? 0);
        $gravado = $id > 0 && $tabela->load($id) ? $tabela : null;
        $campo   = ValoresDosDominios::foraDoDominio($form, $validos, $gravado);

        if ($campo !== null) {
            Idioma::carregar();
            $this->setError(Text::sprintf('LIB_PROMETHEUS_ERRO_FORA_DO_DOMINIO', $campo));

            return false;
        }

        return $validos;
    }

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
