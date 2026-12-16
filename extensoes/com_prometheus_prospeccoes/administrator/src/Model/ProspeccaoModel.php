<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Model;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Campo\ColunasDoDinheiro;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeFicha;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresService;
use Prometheus\Component\Prospeccoes\Administrator\Extension\AvaliacaoNaTela;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;
use Prometheus\Component\Prospeccoes\Administrator\Table\ProspeccaoTable;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A edição por seção da prospecção (RF-PRO-013): o formulário só com os campos da seção pedida, no ciclo AdminModel →
 * Table. A área, as áreas de apoio e a natureza só se trocam com prometheus.enquadrar (RN-26, RN-33); a decisão da
 * Coordenação, com prometheus.decidir_aderencia (RN-60). As pessoas e as empresas vinculadas vêm das tabelas próprias.
 */
class ProspeccaoModel extends ModeloDeFicha
{
    protected const string OPCAO = ProspeccoesComponent::OPCAO;

    public const SECOES = [
        'empresa', 'pessoas', 'empresas', 'qualificacao', 'enquadramento', 'triagem', 'apresentacao', 'pasta',
        'temperatura', 'solucao_tecnica', 'observacoes',
    ];

    /** Os campos de dinheiro (DinheiroField), cada um em quatro colunas (ColunasDoDinheiro). */
    private const DINHEIRO = ['faixa_minima', 'faixa_maxima'];

    /** Campo => ação de que depende. */
    private const CAMPOS_COM_ACAO = [
        'area'              => 'prometheus.enquadrar',
        'areas_apoio'       => 'prometheus.enquadrar',
        'natureza'          => 'prometheus.enquadrar',
        'decisao_aderencia' => 'prometheus.decidir_aderencia',
    ];

    public $typeAlias = ProspeccoesComponent::CONTEXTO;

    /**
     * Só o fieldset da seção pedida; campo cuja ação o usuário não tem fica só para leitura.
     *
     * @param   array<string, mixed>  $data      Dados.
     * @param   bool                  $loadData  Carrega os dados no formulário.
     *
     * @return  Form|false
     */
    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm(
            ProspeccoesComponent::CONTEXTO . '.' . $this->secao(),
            'prospeccao',
            ['control' => 'jform', 'load_data' => $loadData]
        );

        foreach ($form->getFieldsets() as $nome => $conjunto) {
            if ($nome !== $this->secao()) {
                foreach (array_keys($form->getFieldset($nome)) as $campo) {
                    $form->removeField((string) preg_replace('/^jform_/', '', $campo));
                }
            }
        }

        $this->travarSemAcao($form);
        AvaliacaoNaTela::rotularQuestoes($form);

        return $form;
    }

    /**
     * Campo cuja ação o usuário não tem fica só para leitura e não se grava; a decisão da Coordenação, também fora da
     * Triagem (decisão 3C): depois dela, é história.
     */
    private function travarSemAcao(Form $form): void
    {
        $usuario = $this->getCurrentUser();
        $id      = Factory::getApplication()->getInput()->getInt('id', 0);
        $triagem = ($this->componente()->prospeccao($id)['status'] ?? '') === ProspeccoesComponent::ETAPAS[0];

        foreach (self::CAMPOS_COM_ACAO as $campo => $acao) {
            $fixo = $campo === 'decisao_aderencia' && !$triagem;

            if ($form->getField($campo) && ($fixo || !$usuario->authorise($acao, self::OPCAO))) {
                $form->setFieldAttribute($campo, 'readonly', 'true');
                $form->setFieldAttribute($campo, 'filter', 'unset');
            }
        }
    }

    /**
     * @return  string  A seção pedida (secao=), a primeira se não veio uma válida.
     */
    public function secao(): string
    {
        $secao = Factory::getApplication()->getInput()->getCmd('secao', '');

        return \in_array($secao, self::SECOES, true) ? $secao : self::SECOES[0];
    }

    public function getItem($pk = null)
    {
        $item = parent::getItem($pk);

        if (!\is_object($item) || empty($item->id)) {
            return $item;
        }

        foreach (['areas_apoio', 'tags'] as $lista) {
            $item->$lista = array_values(array_filter(explode(',', (string) $item->$lista)));
        }

        foreach (self::DINHEIRO as $campo) {
            $item->$campo = ColunasDoDinheiro::dasColunas($item, $campo);
        }

        $pessoa         = ['colaborador_id', 'contato_id', 'ponto_focal', 'grupo'];
        $item->pessoas  = $this->linhas('pessoa', $pessoa, (int) $item->id);
        $item->empresas = $this->linhas('empresa', ['empresa_id', 'papel'], (int) $item->id);

        return $item;
    }

    /**
     * Fora do on-line, a data da visita e os ambientes são obrigatórios (decisão 4C): os campos nascem obrigatórios
     * e escondidos pelo showon quando o formato é on-line (o campo escondido não vai no envio), e a conferência
     * tira a obrigação de quem o grava on-line e da prospecção na trilha simplificada, que os dispensa (RN-67).
     *
     * @param   Form                       $form   Formulário.
     * @param   array<string, mixed>       $data   Dados enviados.
     * @param   string|null                $group  Grupo.
     *
     * @return  array<string, mixed>|false
     */
    public function validate($form, $data, $group = null)
    {
        $formato = (string) ($data['formato_apresentacao'] ?? '');
        $id      = (int) ($data['id'] ?? 0);

        if (!$this->componente()->formatoPresencial($formato) || $this->componente()->naTrilhaSimplificada($id)) {
            foreach (['data_visita', 'ambientes_visitados'] as $campo) {
                $form->setFieldAttribute($campo, 'required', 'false');
            }
        }

        return parent::validate($form, $data, $group);
    }

    /**
     * Grava só os campos da seção (os outros ficam como estão no banco); o que só os casos de uso gravam sai antes.
     *
     * @param   array<string, mixed>  $data  Dados enviados.
     *
     * @return  bool
     */
    public function save($data)
    {
        $form    = $this->getForm([], false);
        $campos  = array_map(
            fn (string $nome) => (string) preg_replace('/^jform_/', '', $nome),
            array_keys($form->getFieldset($this->secao()))
        );
        $daSecao = array_intersect_key($data, array_flip(['id', ...$campos]));

        // Na prospecção encerrada, só as Observações (RN-72), e a Temperatura só do Líder (RN-70): o controlador já
        // recusa, mas quem grava é o modelo.
        $pedida = (int) ($daSecao['id'] ?? 0);

        if (!$this->componente()->secaoEditavel($pedida, $this->secao())) {
            $this->setError(Text::_('COM_PROMETHEUS_PROSPECCOES_ERRO_SO_OBSERVACOES'));

            return false;
        }

        if ($this->secao() === 'temperatura' && !$this->componente()->ehLider($pedida)) {
            $this->setError(Text::_('COM_PROMETHEUS_PROSPECCOES_ERRO_SO_LIDER_NA_TEMPERATURA'));

            return false;
        }

        if (isset($daSecao['agente_negocios_id']) && !$this->agenteAceito($daSecao)) {
            $this->setError(Text::_('COM_PROMETHEUS_PROSPECCOES_ERRO_AGENTE_INATIVO'));

            return false;
        }

        foreach (array_intersect(self::DINHEIRO, array_keys($daSecao)) as $campo) {
            $daSecao += ColunasDoDinheiro::paraColunas($campo, $daSecao[$campo], $this->moedaBase());
            unset($daSecao[$campo]);
        }

        return parent::save(array_diff_key($daSecao, array_flip([...ProspeccaoTable::FIXOS, 'pessoas', 'empresas'])));
    }

    /**
     * @param   string                $name     Tabela.
     * @param   string                $prefix   Prefixo.
     * @param   array<string, mixed>  $options  Opções.
     *
     * @return  \Joomla\CMS\Table\Table
     */
    public function getTable($name = 'Prospeccao', $prefix = 'Administrator', $options = [])
    {
        return parent::getTable($name, $prefix, $options);
    }

    /**
     * @return  mixed
     */
    protected function loadFormData()
    {
        $app   = Factory::getApplication();
        $dados = $app instanceof CMSWebApplicationInterface
            ? $app->getUserState($this->option . '.edit.prospeccao.data', [])
            : [];

        return $dados ?: $this->getItem();
    }

    /**
     * O Agente de negócios novo precisa existir e estar ativo; o que já estava gravado fica, mesmo inativado depois.
     *
     * @param   array<string, mixed>  $dados  Os campos da seção.
     */
    private function agenteAceito(array $dados): bool
    {
        $agente = (int) $dados['agente_negocios_id'];
        $tabela = $this->getTable();
        $gravou = $tabela->load((int) ($dados['id'] ?? 0)) && (int) $tabela->agente_negocios_id === $agente;

        if ($agente <= 0 || $gravou) {
            return true;
        }

        $colaboradores = Factory::getApplication()->bootComponent('com_prometheus_colaboradores');

        return $colaboradores instanceof ColaboradoresService
            && ($colaboradores->colaborador($agente)['situacao'] ?? '') === 'ativo';
    }

    /**
     * @return  string  O código da moeda base, que fica sem cotação; '' sem a Configuração (o DinheiroField já recusou
     *                  o envio).
     */
    private function moedaBase(): string
    {
        try {
            return Fontes::dosCampos()?->moedaBase()->codigoIso ?? '';
        } catch (\DomainException) {
            return '';
        }
    }

    private function componente(): ProspeccoesComponent
    {
        /** @var ProspeccoesComponent */
        return Factory::getApplication()->bootComponent(self::OPCAO);
    }

    protected function canDelete($record)
    {
        return false;
    }

    /**
     * @param   list<string>  $colunas
     *
     * @return  array<string, array<string, mixed>>  As linhas do subformulário, pela chave que ele usa.
     */
    private function linhas(string $tabela, array $colunas, int $id): array
    {
        $db     = $this->getDatabase();
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName($colunas))
                ->from($db->quoteName('#__prometheus_prospeccoes_prospeccao_' . $tabela))
                ->where($db->quoteName('prospeccao_id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->order($db->quoteName('id'))
        )->loadAssocList();
        $chaves = [];

        foreach ($linhas as $i => $linha) {
            $chaves[$tabela . 's' . $i] = $linha;
        }

        return $chaves;
    }
}
