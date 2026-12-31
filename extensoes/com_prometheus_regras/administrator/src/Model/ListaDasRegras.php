<?php

namespace Prometheus\Component\Regras\Administrator\Model;

use Joomla\Database\QueryInterface;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeLista;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base das listas das Regras: os ativos ou, pelo filtro, os inativos (RD-10), a busca, a ordenação da barra do Atum e
 * quem tem o registro aberto para edição.
 */
abstract class ListaDasRegras extends ModeloDeLista
{
    protected const string OPCAO = RegrasComponent::OPCAO;

    /**
     * #__prometheus_regras_<entidade>.
     */
    protected const string TABELA = '';

    /**
     * Colunas em que a busca procura.
     *
     * @var list<string>
     */
    protected const BUSCA = ['a.codigo'];

    /**
     * Colunas (ou apelidos) por que a lista se ordena; a primeira é a ordem padrão.
     *
     * @var list<string>
     */
    protected const ORDENAVEIS = ['a.codigo'];

    protected const string DIRECAO = 'ASC';

    /**
     * @param   mixed  ...$argumentos  Os do construtor do ListModel, repassados sem mudança.
     */
    public function __construct(mixed ...$argumentos)
    {
        parent::__construct(...$argumentos);

        $this->filter_fields = static::ORDENAVEIS;
    }

    /**
     * @param   string|null  $ordering   Ordem.
     * @param   string|null  $direction  Direção.
     *
     * @return  void
     */
    protected function populateState($ordering = null, $direction = null)
    {
        parent::populateState($ordering ?? static::ORDENAVEIS[0], $direction ?? static::DIRECAO);
    }

    /**
     * @param   string  $id  Prefixo.
     *
     * @return  string
     */
    protected function getStoreId($id = '')
    {
        return parent::getStoreId(
            $id . ':' . $this->getState('filter.situacao') . ':' . $this->getState('filter.search')
        );
    }

    /**
     * @return  QueryInterface
     */
    protected function getListQuery()
    {
        $db       = $this->getDatabase();
        $situacao = (Situacao::tryFrom((string) $this->getState('filter.situacao')) ?? Situacao::Ativo)->value;
        $ordem    = (string) $this->getState('list.ordering');
        $ordem    = \in_array($ordem, static::ORDENAVEIS, true) ? $ordem : static::ORDENAVEIS[0];
        $direcao  = strtoupper((string) $this->getState('list.direction', static::DIRECAO)) === 'DESC' ? 'DESC' : 'ASC';

        $consulta = $db->createQuery()
            ->select($db->quoteName(['a.id', 'a.situacao', 'a.checked_out', 'a.checked_out_time']))
            ->select($db->quoteName('u.name', 'editor'))
            ->from($db->quoteName(static::TABELA, 'a'))
            ->join(
                'LEFT',
                $db->quoteName('#__users', 'u'),
                $db->quoteName('u.id') . ' = ' . $db->quoteName('a.checked_out')
            )
            ->where($db->quoteName('a.situacao') . ' = :situacao')
            ->bind(':situacao', $situacao)
            ->order($this->termosDaOrdem($ordem, $direcao));

        $this->buscar($consulta);
        $this->ampliar($consulta);

        return $consulta;
    }

    /**
     * @return  list<string>  Os termos do ORDER BY da coluna; a lista com ordem própria os sobrescreve.
     */
    protected function termosDaOrdem(string $ordem, string $direcao): array
    {
        return [$this->getDatabase()->quoteName($ordem) . ' ' . $direcao];
    }

    /**
     * Colunas, junções e filtros próprios da lista.
     */
    abstract protected function ampliar(QueryInterface $consulta): void;

    /**
     * @return  list<string>  Condições a mais no OR da busca, pelo nome que só existe traduzido no PHP (RI-06).
     */
    protected function buscaPeloNome(string $busca): array
    {
        return [];
    }

    /**
     * @param   list<string>  $codigos  Os códigos achados pelo nome.
     *
     * @return  list<string>  "<expressão> IN (...)"; sem códigos, nada.
     */
    protected function dentre(string $expressao, array $codigos): array
    {
        if ($codigos === []) {
            return [];
        }

        $db = $this->getDatabase();

        return [$expressao . ' IN (' . implode(', ', array_map([$db, 'quote'], $codigos)) . ')'];
    }

    private function buscar(QueryInterface $consulta): void
    {
        $busca = trim((string) $this->getState('filter.search'));

        if ($busca === '') {
            return;
        }

        $db     = $this->getDatabase();
        $termo  = '%' . $db->escape($busca, true) . '%';
        $partes = [];

        foreach (static::BUSCA as $i => $coluna) {
            $partes[] = $db->quoteName($coluna) . ' LIKE :busca' . $i;
            $consulta->bind(':busca' . $i, $termo);
        }

        $partes = [...$partes, ...$this->buscaPeloNome($busca)];

        $consulta->where('(' . implode(' OR ', $partes) . ')');
    }
}
