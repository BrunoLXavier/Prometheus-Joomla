<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Model;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Campo\ColunasDoDinheiro;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeFicha;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresService;
use Prometheus\Component\Prospeccoes\Administrator\Extension\AvaliacaoNaTela;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ChavesDosTextos;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;
use Prometheus\Component\Prospeccoes\Administrator\Table\ProspeccaoTable;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A edição por seção da prospecção (RF-PRO-013): o formulário só com os campos da seção pedida, no ciclo AdminModel →
 * Table; o campo cuja ação o usuário não tem fica só para leitura (CamposTravados). As pessoas, as empresas
 * vinculadas, as fontes de receita e os parceiros de PD&I vêm das tabelas próprias.
 */
class ProspeccaoModel extends ModeloDeFicha
{
    protected const string OPCAO = ProspeccoesComponent::OPCAO;

    public const SECOES = [
        'empresa', 'pessoas', 'empresas', 'qualificacao', 'enquadramento', 'triagem', 'apresentacao', 'pasta',
        'temperatura', 'solucao_tecnica', 'comercial', 'proposta', 'aceite', 'encerramento', 'observacoes', 'contrato',
    ];

    /** Os campos de dinheiro (DinheiroField), cada um em quatro colunas (ColunasDoDinheiro). */
    private const DINHEIRO = ['faixa_minima', 'faixa_maxima', 'valor_final'];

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

        // Tira as outras seções inteiras, não campo a campo: o prazo está na Solução técnica e na Proposta.
        foreach ($form->getXml()->xpath('/form/fieldset[@name!="' . $this->secao() . '"]') ?: [] as $outra) {
            $no = dom_import_simplexml($outra);
            $no->parentNode?->removeChild($no);
        }

        $this->travarSemAcao($form);
        AvaliacaoNaTela::rotularQuestoes($form);

        return $form;
    }

    private function travarSemAcao(Form $form): void
    {
        $id      = Factory::getApplication()->getInput()->getInt('id', 0);
        $triagem = ($this->componente()->prospeccao($id)['status'] ?? '') === ProspeccoesComponent::ETAPAS[0];

        CamposTravados::aplicar($form, $this->getCurrentUser(), self::OPCAO, $triagem);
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

        $db             = $this->getDatabase();
        $pessoa         = ['colaborador_id', 'contato_id', 'ponto_focal', 'grupo'];
        $item->pessoas  = LinhasDaProspeccao::de($db, 'pessoa', $pessoa, (int) $item->id);
        $item->empresas = LinhasDaProspeccao::de($db, 'empresa', ['empresa_id', 'papel'], (int) $item->id);
        $item->fontes   = LinhasDaProspeccao::fontes($db, (int) $item->id);
        $item->parceiros = LinhasDaProspeccao::parceiros($db, (int) $item->id);
        $item->receitas  = LinhasDaProspeccao::receitas($db, (int) $item->id);

        return $item;
    }

    /**
     * Fora do on-line, a data da visita e os ambientes são obrigatórios (decisão 4C): os campos nascem obrigatórios
     * e escondidos pelo showon quando o formato é on-line (o campo escondido não vai no envio), e a conferência
     * tira a obrigação de quem o grava on-line e da prospecção na trilha simplificada, que os dispensa (RN-67). Na
     * Triagem, a causa e a data do encerramento, do mesmo jeito, só são obrigatórias com a decisão que encerra.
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

        $semVisita = !$this->componente()->formatoPresencial($formato)
            || $this->componente()->visitaDispensadaPelaTrilha($id);
        $decisao   = (string) ($data['decisao_aderencia'] ?? '');
        $semCausa  = $form->getFieldAttribute('decisao_aderencia', 'readonly') === 'true'
            || !\in_array($decisao, ProspeccoesComponent::DECISOES_QUE_ENCERRAM, true);
        $soltos    = [
            'data_visita'         => $semVisita,
            'ambientes_visitados' => $semVisita,
            'causa_nao_conversao' => $semCausa && $this->secao() === 'triagem',
            'data_decisao'        => $semCausa && $this->secao() === 'triagem',
        ];

        foreach (array_keys(array_filter($soltos)) as $campo) {
            $form->setFieldAttribute($campo, 'required', 'false');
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

        $recusa = $this->recusa($daSecao);

        if ($recusa !== '') {
            $this->setError(Text::_($recusa));

            return false;
        }

        // A decisão que não encerra não deixa causa, data nem lições da que encerrava (RN-21).
        if (
            isset($daSecao['decisao_aderencia'])
            && !\in_array($daSecao['decisao_aderencia'], ProspeccoesComponent::DECISOES_QUE_ENCERRAM, true)
        ) {
            $daSecao = array_fill_keys(CamposTravados::DO_ENCERRAMENTO, null) + $daSecao;
        }

        foreach (array_intersect(self::DINHEIRO, array_keys($daSecao)) as $campo) {
            $daSecao += ColunasDoDinheiro::paraColunas($campo, $daSecao[$campo], $this->moedaBase());
            unset($daSecao[$campo]);
        }

        $foraDaTabela = [...ProspeccaoTable::FIXOS, 'pessoas', 'empresas', 'fontes', 'parceiros', 'receitas'];

        return parent::save(array_diff_key($daSecao, array_flip($foraDaTabela)));
    }

    /**
     * Na prospecção encerrada, só as Observações, e na Aceita também o contrato (RN-72); a Temperatura só do Líder
     * (RN-70): o controlador já recusa, mas quem grava é o modelo. Os agentes escolhidos precisam estar ativos.
     *
     * @param   array<string, mixed>  $daSecao  Os campos da seção.
     *
     * @return  string  A chave da mensagem da recusa; '' quando grava.
     */
    private function recusa(array $daSecao): string
    {
        $pedida = (int) ($daSecao['id'] ?? 0);

        $travada = $this->componente()->recusaDaSecao($pedida, $this->secao());

        if ($travada !== '') {
            return ChavesDosTextos::erro($travada);
        }

        if ($this->secao() === 'temperatura' && !$this->componente()->ehLider($pedida)) {
            return 'COM_PROMETHEUS_PROSPECCOES_ERRO_SO_LIDER_NA_TEMPERATURA';
        }

        foreach (['agente_negocios_id', 'agente_dicap_id'] as $agente) {
            if (isset($daSecao[$agente]) && !$this->agenteAceito($daSecao, $agente)) {
                return 'COM_PROMETHEUS_PROSPECCOES_ERRO_AGENTE_INATIVO';
            }
        }

        return '';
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
     * O Agente de negócios (ou da DICAP) novo precisa existir e estar ativo; o que já estava gravado fica, mesmo
     * inativado depois.
     *
     * @param   array<string, mixed>  $dados  Os campos da seção.
     */
    private function agenteAceito(array $dados, string $campo): bool
    {
        $agente = (int) $dados[$campo];
        $tabela = $this->getTable();
        $gravou = $tabela->load((int) ($dados['id'] ?? 0)) && (int) $tabela->$campo === $agente;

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
        return Fontes::moedaBase()->codigoIso ?? '';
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
}
