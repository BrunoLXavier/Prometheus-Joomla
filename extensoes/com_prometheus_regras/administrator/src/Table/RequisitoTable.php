<?php

namespace Prometheus\Component\Regras\Administrator\Table;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Event\DispatcherInterface;
use Prometheus\Biblioteca\Valor\Situacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Requisito de uma transição (RF-REG-002, RN-71): o código que o componente confere, o componente e o grupo que pode
 * dispensar. Um requisito ativo por código em cada transição (o banco também recusa, pelo índice único com a coluna
 * gerada _ativo, que o sublinhado deixa fora do que a Table grava).
 */
class RequisitoTable extends RegistroDasRegras
{
    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__prometheus_regras_requisito_transicao', $db, $dispatcher);
    }

    protected function erroDeFormato(): ?string
    {
        $formato = (int) $this->transicao_id > 0
            && preg_match('/^[a-z][a-z0-9_.]{0,99}$/', (string) $this->codigo)
            && preg_match('/^com_prometheus_[a-z0-9_]+$/', (string) $this->componente);

        if (!$formato) {
            return 'COM_PROMETHEUS_REGRAS_ERRO_REQUISITO';
        }

        return $this->repetido() ? 'COM_PROMETHEUS_REGRAS_ERRO_REQUISITO_REPETIDO' : null;
    }

    private function repetido(): bool
    {
        $ativo = Situacao::Ativo->value;

        if (($this->situacao ?: $ativo) !== $ativo) {
            return false;
        }

        $db        = $this->getDatabase();
        $id        = (int) $this->id;
        $transicao = (int) $this->transicao_id;
        $codigo    = (string) $this->codigo;

        return (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName($this->getTableName()))
                ->where($db->quoteName('id') . ' <> :id')
                ->where($db->quoteName('situacao') . ' = :ativo')
                ->where($db->quoteName('transicao_id') . ' = :transicao')
                ->where($db->quoteName('codigo') . ' = :codigo')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':ativo', $ativo)
                ->bind(':transicao', $transicao, ParameterType::INTEGER)
                ->bind(':codigo', $codigo)
        )->loadResult() > 0;
    }
}
