<?php

namespace Prometheus\Component\Regras\Administrator\Model;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\Form\Form;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista dos requisitos das transições (RF-REG-002, RN-71), filtrada pela transição, com quem pode dispensar e se a
 * trilha simplificada os dispensa (RN-67).
 */
class RequisitosModel extends ListaDasRegras
{
    protected const string TABELA = '#__prometheus_regras_requisito_transicao';

    protected const BUSCA = ['a.codigo', 'a.componente'];

    protected const ORDENAVEIS = [
        'a.codigo', 'a.componente', 'a.transicao_id', 'grupo', 'a.dispensavel_pela_trilha', 'a.situacao',
    ];

    /**
     * "componente:código" => nome traduzido; lido uma vez por requisição (a lista e o total).
     *
     * @var array<string, string>|null
     */
    private ?array $nomes = null;

    /**
     * @param   string  $id  Prefixo.
     *
     * @return  string
     */
    protected function getStoreId($id = '')
    {
        return parent::getStoreId($id . ':' . $this->getState('filter.transicao'));
    }

    /**
     * O filtro da transição com as transições dos fluxos do Prometheus.
     *
     * @param   array<string, mixed>  $data      Dados.
     * @param   bool                  $loadData  Carrega os dados no formulário.
     *
     * @return  Form|null
     */
    public function getFilterForm($data = [], $loadData = true)
    {
        $form  = parent::getFilterForm($data, $loadData);
        $campo = $form?->getField('transicao', 'filter');

        foreach ($this->origens()->transicoes() as $id => $texto) {
            if ($campo instanceof ListField) {
                $campo->addOption($texto, ['value' => (string) $id]);
            }
        }

        return $form;
    }

    /**
     * As transições e os componentes que dão nome às colunas da lista.
     */
    public function origens(): OrigensDosRequisitos
    {
        return new OrigensDosRequisitos($this->getDatabase());
    }

    /**
     * A coluna Requisito ordena pelo nome que a tela mostra, no idioma de quem vê (RI-06); a Transição continua pelo
     * número.
     *
     * @return  list<string>
     */
    protected function termosDaOrdem(string $ordem, string $direcao): array
    {
        if ($ordem !== 'a.codigo') {
            return parent::termosDaOrdem($ordem, $direcao);
        }

        $db = $this->getDatabase();

        return [
            OrdemPeloNome::campo($db, $this->chave(), OrdemPeloNome::codigos($this->nomes())) . ' ' . $direcao,
            $db->quoteName('a.transicao_id') . ' ' . $direcao,
        ];
    }

    protected function buscaPeloNome(string $busca): array
    {
        return $this->dentre($this->chave(), OrdemPeloNome::contendo($this->nomes(), $busca));
    }

    /**
     * O mesmo código pode vir de dois componentes, com nomes diferentes: a chave junta os dois.
     */
    private function chave(): string
    {
        $db = $this->getDatabase();

        return 'CONCAT(' . $db->quoteName('a.componente') . ", ':', " . $db->quoteName('a.codigo') . ')';
    }

    /**
     * @return  array<string, string>
     */
    private function nomes(): array
    {
        if ($this->nomes === null) {
            $db          = $this->getDatabase();
            $this->nomes = [];
            $linhas      = $db->setQuery(
                $db->createQuery()
                    ->select('DISTINCT ' . implode(', ', $db->quoteName(['codigo', 'componente'])))
                    ->from($db->quoteName(static::TABELA))
            )->loadObjectList();

            foreach ($linhas as $linha) {
                $this->nomes[$linha->componente . ':' . $linha->codigo] = RotuloDoRequisito::nome($linha);
            }
        }

        return $this->nomes;
    }

    protected function ampliar(QueryInterface $consulta): void
    {
        $db        = $this->getDatabase();
        $transicao = (int) $this->getState('filter.transicao');

        $consulta->select($db->quoteName([
            'a.transicao_id', 'a.codigo', 'a.componente', 'a.grupo_dispensa', 'a.dispensavel_pela_trilha',
        ]))
            ->select($db->quoteName('g.title', 'grupo'))
            ->join(
                'LEFT',
                $db->quoteName('#__usergroups', 'g'),
                $db->quoteName('g.id') . ' = ' . $db->quoteName('a.grupo_dispensa')
            );

        if ($transicao > 0) {
            $consulta->where($db->quoteName('a.transicao_id') . ' = :transicao')
                ->bind(':transicao', $transicao, ParameterType::INTEGER);
        }
    }
}
