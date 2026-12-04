<?php

namespace Prometheus\Biblioteca\Joomla\Fluxo;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\WorkflowBehaviorTrait;
use Prometheus\Biblioteca\Joomla\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Fluxo de trabalho nativo (com_workflow) num modelo de ficha sem categoria (ADR 0012). O núcleo supõe catid e o
 * com_content; este trait dá o estágio inicial pelo fluxo padrão do contexto, liga o fluxo ao save(), troca os rótulos
 * do com_content pelos da biblioteca e deixa a mudança de estágio em lote fora dos comandos de lote, porque ela não
 * passa por onWorkflowBeforeTransition e furaria as regras RN-71 a RN-73.
 *
 * O modelo (ModeloDeFicha) implementa WorkflowModelInterface, usa este trait e chama $this->setUpWorkflow(<contexto>)
 * no construtor. A transição pedida na ficha passa pelo caso de uso do componente, que exige o bloqueio: o save() a
 * tira dos dados.
 */
trait FluxoSemCategoria
{
    use WorkflowBehaviorTrait {
        addTransitionField as private campoDeTransicaoDoNucleo;
    }

    /**
     * @param   array<string, mixed>  $data  Dados validados.
     *
     * @return  bool
     */
    public function save($data)
    {
        unset($data['transition']);

        $this->workflowBeforeSave();

        if (!parent::save($data)) {
            return false;
        }

        // Item novo ganha a associação com o estágio inicial do fluxo padrão.
        $this->workflowAfterSave($data);

        return true;
    }

    /**
     * @param   array<int>  $pks           Registros.
     * @param   int         $transitionId  Transição.
     *
     * @return  bool
     */
    public function executeTransition(array $pks, int $transitionId)
    {
        if (TransicaoComHistorico::executar($this->workflow, $pks, $transitionId, $this->getDatabase())) {
            return true;
        }

        if (TransicaoComHistorico::recusaAvisada()) {
            return false;
        }

        Idioma::carregar();
        Factory::getApplication()->enqueueMessage(Text::_('LIB_PROMETHEUS_FLUXO_ERRO_TRANSICAO'), 'warning');

        return false;
    }

    /**
     * @param   Form   $form   Formulário.
     * @param   mixed  $data   Dados.
     * @param   string $group  Grupo de plugins.
     *
     * @return  void
     */
    protected function preprocessForm(Form $form, $data, $group = 'content')
    {
        $this->workflowPreprocessForm($form, $data);

        parent::preprocessForm($form, $data, $group);
    }

    /**
     * O campo do núcleo, com o rótulo e o grupo de transições da biblioteca.
     *
     * @param   Form   $form  Formulário.
     * @param   mixed  $data  Dados.
     *
     * @return  void
     */
    protected function addTransitionField(Form $form, $data)
    {
        $this->campoDeTransicaoDoNucleo($form, $data);

        if (!$this->workflowEnabled) {
            return;
        }

        Idioma::carregar();
        FormHelper::addFieldPrefix(__NAMESPACE__);
        $form->setFieldAttribute('transition', 'type', 'transicao');
        $form->setFieldAttribute('transition', 'label', 'LIB_PROMETHEUS_FLUXO_STATUS');
    }

    /**
     * O registro não tem categoria: o estágio inicial é o do fluxo padrão do contexto.
     *
     * @param   Form   $form  Formulário.
     * @param   mixed  $data  Dados.
     *
     * @return  int|false
     */
    protected function getStageForNewItem(Form $form, $data)
    {
        return $this->workflow->getDefaultStageByCategory(0);
    }

    /**
     * Sem lote de estágio: o batchWorkflowStage() do núcleo muda o estágio sem disparar a regra das transições.
     *
     * @return  void
     */
    protected function enableWorkflowBatch()
    {
    }
}
