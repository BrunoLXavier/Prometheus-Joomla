<?php

namespace Prometheus\Component\Poc\Administrator\Model;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\WorkflowModelInterface;
use Prometheus\Biblioteca\Joomla\Fluxo\FluxoSemCategoria;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeFicha;
use Prometheus\Component\Poc\Administrator\Extension\PocComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Modelo de um item (a ficha).
 */
class ItemModel extends ModeloDeFicha implements WorkflowModelInterface
{
    use FluxoSemCategoria;

    protected const string OPCAO = PocComponent::OPCAO;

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
     * Ninguém apaga registro de negócio (RD-10): a exclusão definitiva é a tarefa excluirDefinitivamente da lista.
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
