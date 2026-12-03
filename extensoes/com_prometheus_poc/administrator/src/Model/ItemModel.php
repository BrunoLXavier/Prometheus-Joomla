<?php

namespace Prometheus\Component\Poc\Administrator\Model;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\MVC\Model\WorkflowBehaviorTrait;
use Joomla\CMS\MVC\Model\WorkflowModelInterface;
use Prometheus\Component\Poc\Administrator\Extension\PocComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Modelo de um item (a ficha).
 */
class ItemModel extends AdminModel implements WorkflowModelInterface
{
    use WorkflowBehaviorTrait;

    /**
     * Ver PocComponent::OPCAO.
     *
     * @var string
     */
    protected $option = PocComponent::OPCAO;

    /**
     * @var string
     */
    public $typeAlias = PocComponent::CONTEXTO_ITEM;

    /**
     * @param   array<string, mixed>       $config       Configuração.
     * @param   MVCFactoryInterface|null   $factory      Fábrica do MVC.
     * @param   FormFactoryInterface|null  $formFactory  Fábrica de formulários.
     */
    public function __construct(
        $config = [],
        ?MVCFactoryInterface $factory = null,
        ?FormFactoryInterface $formFactory = null
    ) {
        parent::__construct($config, $factory, $formFactory);

        $this->setUpWorkflow(PocComponent::CONTEXTO_ITEM);
    }

    /**
     * @param   array<string, mixed>  $data      Dados.
     * @param   bool                  $loadData  Carrega os dados no formulário.
     *
     * @return  Form|false
     */
    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm(PocComponent::CONTEXTO_ITEM, 'item', ['control' => 'jform', 'load_data' => $loadData]);

        // Item novo entra no estágio inicial; a transição só aparece depois de salvo. Ao salvar, o id vem em $data;
        // ao exibir, no formulário já preenchido (o preprocessForm recebe dados vazios ao salvar).
        if (!($data['id'] ?? $form->getValue('id'))) {
            $form->removeField('transition');
        }

        return $form;
    }

    /**
     * @param   array<string, mixed>  $data  Dados validados.
     *
     * @return  bool
     */
    public function save($data)
    {
        // A transição só passa pelo caso de uso MudarSituacao, que confere o bloqueio de quem age.
        unset($data['transition']);

        $this->workflowBeforeSave();

        if (!parent::save($data)) {
            return false;
        }

        // Para item novo, grava a associação com o estágio inicial do fluxo padrão.
        $this->workflowAfterSave($data);

        return true;
    }

    /**
     * @return  mixed
     */
    protected function loadFormData()
    {
        $app   = Factory::getApplication();
        $dados = $app instanceof CMSWebApplicationInterface
            ? $app->getUserState($this->option . '.edit.item.data', [])
            : [];

        return $dados ?: $this->getItem();
    }

    /**
     * @param   Form    $form   Formulário.
     * @param   mixed   $data   Dados.
     * @param   string  $group  Grupo de plugins.
     *
     * @return  void
     */
    protected function preprocessForm(Form $form, $data, $group = 'content')
    {
        $this->workflowPreprocessForm($form, $data);

        $form->setFieldAttribute('transition', 'label', 'COM_PROMETHEUS_POC_CAMPO_SITUACAO_LABEL');

        parent::preprocessForm($form, $data, $group);
    }

    /**
     * O item não tem categoria: o estágio inicial vem do fluxo padrão do contexto.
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
     * Ninguém apaga registro de negócio (RD-10): a exclusão definitiva é outra ação, fora desta prova.
     *
     * @param   object  $record  Registro.
     *
     * @return  bool
     */
    protected function canDelete($record)
    {
        return false;
    }
}
