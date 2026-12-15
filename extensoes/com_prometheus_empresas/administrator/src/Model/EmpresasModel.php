<?php

namespace Prometheus\Component\Empresas\Administrator\Model;

use Joomla\Database\QueryInterface;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;
use Prometheus\Component\Empresas\Administrator\Extension\Mascara;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista das empresas (RF-ORG-002, 005, 007): cada unidade logo abaixo da matriz da raiz, com a sigla da raiz e o
 * segmento pela seção da CNAE; filtros de segmento, porte, UF e tipo; busca por razão social, nome fantasia, CNPJ
 * (com ou sem máscara) e sigla.
 */
class EmpresasModel extends ListaDoCadastro
{
    protected const string TABELA = '#__prometheus_empresas_empresa';

    protected const BUSCA = ['a.razao_social', 'a.nome_fantasia', 'a.cnpj', 's.sigla'];

    protected const ORDENAVEIS = ['nome', 'a.cnpj', 'sigla', 'a.uf', 'a.porte', 'segmento', 'a.situacao'];

    protected const DOMINIOS = ['a.uf' => 'uf', 'a.porte' => 'porte', 'segmento' => 'segmento_cnae'];

    protected const FILTROS = ['segmento', 'porte', 'uf', 'tipo'];

    /**
     * Valores dos filtros ligados à consulta (bind() por referência).
     *
     * @var array<string, string>
     */
    private array $valores = [];

    /** Filtro => coluna em que se confere o código do domínio. */
    private const COLUNAS_DOS_FILTROS = [
        'segmento' => 'd.secao', 'porte' => 'a.porte', 'uf' => 'a.uf', 'tipo' => 'a.tipo',
    ];

    /**
     * O CNPJ com máscara se busca sem ela.
     *
     * @param   string|null  $ordering   Ordem.
     * @param   string|null  $direction  Direção.
     *
     * @return  void
     */
    protected function populateState($ordering = null, $direction = null)
    {
        parent::populateState($ordering, $direction);

        // getState() aqui chamaria o populateState() de novo: o núcleo só marca o estado pronto depois dele.
        $busca = trim((string) $this->state->get('filter.search'));

        $cnpj  = Mascara::cnpjDaBusca($busca);

        if ($cnpj !== null) {
            $this->setState('filter.search', $cnpj);
        }
    }

    protected function ampliar(QueryInterface $consulta): void
    {
        $db = $this->getDatabase();
        $consulta
            ->select($db->quoteName(['a.cnpj', 'a.raiz', 'a.ordem', 'a.razao_social', 'a.nome_fantasia', 'a.uf']))
            ->select($db->quoteName(['a.porte', 'a.tipo', 'a.cnae', 's.sigla', 'd.secao', 'm.id'], [
                'porte', 'tipo', 'cnae', 'sigla', 'segmento', 'matriz_id',
            ]))
            ->select('COALESCE(' . $db->quoteName('m.razao_social') . ', ' . $db->quoteName('a.razao_social') . ') AS '
                . $db->quoteName('nome'))
            ->join('LEFT', $db->quoteName('#__prometheus_empresas_sigla_raiz', 's'), $db->quoteName('s.raiz') . ' = '
                . $db->quoteName('a.raiz'))
            ->join('LEFT', $db->quoteName('#__prometheus_empresas_cnae_divisao', 'd'), $db->quoteName('d.divisao')
                . ' = LEFT(' . $db->quoteName('a.cnae') . ', 2)')
            ->join('LEFT', $db->quoteName('#__prometheus_empresas_empresa', 'm'), $db->quoteName('m.raiz') . ' = '
                . $db->quoteName('a.raiz') . ' AND ' . $db->quoteName('m.ordem') . ' = '
                . $db->quote(EmpresasComponent::ORDEM_DA_MATRIZ)
                . ' AND ' . $db->quoteName('m.id') . ' <> ' . $db->quoteName('a.id'))
            ->order($db->quoteName(['a.raiz', 'a.ordem']));

        // bind() guarda a referência: cada filtro precisa da sua própria variável, não da do laço.
        $this->valores = [];

        foreach (self::COLUNAS_DOS_FILTROS as $filtro => $coluna) {
            $this->valores[$filtro] = (string) $this->getState('filter.' . $filtro);

            if ($this->valores[$filtro] !== '') {
                $consulta->where($db->quoteName($coluna) . ' = :' . $filtro)
                    ->bind(':' . $filtro, $this->valores[$filtro]);
            }
        }
    }
}
