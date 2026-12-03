<?php

namespace Prometheus\Biblioteca\Joomla\Adaptador;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\ExclusaoDefinitiva\RepositorioExcluivel;
use Prometheus\Biblioteca\Inativacao\RegistroInexistente;
use Prometheus\Biblioteca\Inativacao\RepositorioInativavel;
use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Biblioteca\Valor\Situacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Inativação, reativação e exclusão definitiva genéricas, para toda tabela de negócio com as colunas comuns (id,
 * situacao, motivo_inativacao, modified, modified_by) e, se houver, protegido (RD-19).
 */
final class RepositorioInativavelJoomla implements RepositorioInativavel, RepositorioExcluivel
{
    /**
     * @param   DatabaseInterface  $db               Banco do Joomla.
     * @param   string             $tabela           #__prometheus_<capacidade>_<entidade>.
     * @param   string|null        $contextoDoFluxo  Contexto no com_workflow, se o registro tem fluxo: a exclusão leva
     *                                               junto a associação com o estágio.
     */
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly string $tabela,
        private readonly ?string $contextoDoFluxo = null
    ) {
    }

    public function situacao(int $id): Situacao
    {
        $valor = $this->coluna($id, 'situacao');

        return $valor === null ? throw new RegistroInexistente($id) : Situacao::from((string) $valor);
    }

    public function protegido(int $id): bool
    {
        if (!\array_key_exists('protegido', $this->db->getTableColumns($this->tabela))) {
            return $this->dados($id) === null ? throw new RegistroInexistente($id) : false;
        }

        $valor = $this->coluna($id, 'protegido');

        return $valor === null ? throw new RegistroInexistente($id) : (bool) $valor;
    }

    public function mudarSituacao(int $id, Situacao $s, Motivo $m): void
    {
        $db       = $this->db;
        $situacao = $s->value;
        $motivo   = $s === Situacao::Inativo ? $m->texto : null;
        $agora    = Factory::getDate()->toSql();
        $usuario  = (int) Factory::getApplication()->getIdentity()?->id;

        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName($this->tabela))
                ->set($db->quoteName('situacao') . ' = :situacao')
                ->set($db->quoteName('motivo_inativacao') . ' = :motivo')
                ->set($db->quoteName('modified') . ' = :agora')
                ->set($db->quoteName('modified_by') . ' = :usuario')
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':situacao', $situacao)
                ->bind(':motivo', $motivo, $motivo === null ? ParameterType::NULL : ParameterType::STRING)
                ->bind(':agora', $agora)
                ->bind(':usuario', $usuario, ParameterType::INTEGER)
                ->bind(':id', $id, ParameterType::INTEGER)
        )->execute();
    }

    public function dados(int $id): ?array
    {
        $db = $this->db;

        return $db->setQuery(
            $db->createQuery()
                ->select('*')
                ->from($db->quoteName($this->tabela))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadAssoc();
    }

    public function excluir(int $id, \Closure $naMesmaTransacao): void
    {
        $db = $this->db;
        $db->transactionStart();

        try {
            $db->setQuery(
                $db->createQuery()
                    ->delete($db->quoteName($this->tabela))
                    ->where($db->quoteName('id') . ' = :id')
                    ->bind(':id', $id, ParameterType::INTEGER)
            )->execute();

            $this->excluirAssociacaoDoFluxo($id);
            $naMesmaTransacao();
            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();

            throw $e;
        }
    }

    private function excluirAssociacaoDoFluxo(int $id): void
    {
        if ($this->contextoDoFluxo === null) {
            return;
        }

        $db       = $this->db;
        $contexto = $this->contextoDoFluxo;

        $db->setQuery(
            $db->createQuery()
                ->delete($db->quoteName('#__workflow_associations'))
                ->where($db->quoteName('item_id') . ' = :id')
                ->where($db->quoteName('extension') . ' = :contexto')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':contexto', $contexto)
        )->execute();
    }

    private function coluna(int $id, string $coluna): mixed
    {
        $db = $this->db;

        return $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName($coluna))
                ->from($db->quoteName($this->tabela))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadResult();
    }
}
