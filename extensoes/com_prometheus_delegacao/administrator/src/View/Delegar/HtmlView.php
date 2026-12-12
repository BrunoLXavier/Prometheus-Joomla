<?php

namespace Prometheus\Component\Delegacao\Administrator\View\Delegar;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Component\Delegacao\Administrator\Extension\DelegacaoComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Delegar a condução (mockup "Delegar a condução"): a fila da área com a carga de cada um, o sugerido marcado, a
 * justificativa e "Registrar a fila esgotada" (layout esgotada, na janela).
 */
class HtmlView extends BaseHtmlView
{
    /** @var array<string, mixed>  A prospecção, como o serviço das Prospecções a devolve. */
    public array $prospeccao = [];

    public string $area = '';

    /** @var array<string, mixed>  TelaDaDelegacao::fila(). */
    public array $fila = [];

    public ?Form $form = null;

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @throws  \RuntimeException  Prospecção que não existe (404).
     */
    public function display($tpl = null): void
    {
        $componente = Factory::getApplication()->bootComponent(DelegacaoComponent::OPCAO);
        $input      = Factory::getApplication()->getInput();
        $prospeccao = $componente instanceof DelegacaoComponent
            ? $componente->casos()->vizinhos()->prospeccao($input->getInt('prospeccao', 0)) : null;

        if ($prospeccao === null) {
            throw new \RuntimeException(Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
        }

        $componente->carregarIdioma();
        $this->prospeccao = $prospeccao;
        $this->area       = $input->getCmd('area', '') ?: $prospeccao['area'];
        $this->fila       = $componente->tela()->fila($this->area);
        $this->form       = $this->getLayout() === 'esgotada' ? $this->formulario('esgotada') : $this->delegar();
        $this->getDocument()->getWebAssetManager()->useScript('joomla.dialog-autocreate')->useScript('form.validate');

        if ($this->fila['erro'] !== '') {
            Factory::getApplication()->enqueueMessage($this->fila['erro'], 'warning');
        }

        if ($this->getLayout() !== 'esgotada') {
            $this->addToolbar();
        }

        parent::display($tpl);
    }

    /**
     * O endereço da janela da fila esgotada, para o data-joomla-dialog.
     */
    public function janelaDaFilaEsgotada(): string
    {
        return (string) json_encode([
            'popupType'  => 'iframe',
            'src'        => Route::_('index.php?option=' . DelegacaoComponent::OPCAO . '&view=delegar&layout=esgotada'
                . '&tmpl=component&prospeccao=' . $this->prospeccao['id'] . '&area=' . $this->area, false),
            'textHeader' => Text::sprintf('COM_PROMETHEUS_DELEGACAO_ESGOTADA_TITULO', $this->rotuloDaArea()),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function rotuloDaArea(): string
    {
        $fonte = Fontes::dosCampos();

        return $fonte === null ? $this->area : $fonte->rotulo('area', $this->area);
    }

    /**
     * O rádio de uma linha da fila (mockup: a escolha fica na linha, junto da carga): o campo colaborador do formulário
     * (um formulário por linha, com só a opção dela); as linhas dividem o nome, e a escolha é uma só. Sem required: o
     * validador do Joomla confere cada rádio pelo próprio id e barraria as linhas não escolhidas; quem fica fora da
     * fila (inclusive nenhum) o caso de uso recusa.
     *
     * @param   array{id: int, nome: string}  $linha  A linha da fila.
     */
    public function escolha(array $linha): string
    {
        $id   = (int) $linha['id'];
        $xml  = new \SimpleXMLElement(
            '<form><field name="colaborador" type="radio" layout="joomla.form.field.radiobasic"/></form>'
        );
        // O sufixo evita que o rádio de uma linha (id + índice) repita o grupo de outra (12 + 0 = 120).
        $xml->field->addAttribute('id', 'colaborador_' . $id . '_linha');
        // O radiobasic imprime o texto da opção sem escape: o nome vai escapado para o HTML, e de novo para o XML.
        $xml->field->addChild('option', htmlspecialchars($this->escape($linha['nome']), ENT_XML1))
            ->addAttribute('value', (string) $id);
        $form = new Form(DelegacaoComponent::OPCAO . '.escolha.' . $id);
        $form->load($xml);

        return $form->getInput('colaborador', null, (string) $this->form->getValue('colaborador'));
    }

    private function delegar(): Form
    {
        $form     = $this->formulario('delegar');
        $app      = Factory::getApplication();
        $digitado = $app instanceof CMSWebApplicationInterface
            ? (array) $app->getUserState(DelegacaoComponent::DIGITADO, []) : [];

        $form->setValue('area', null, $this->area);
        $form->setValue('colaborador', null, $this->fila['sugerido'] ?: null);
        $form->setValue('justificativa', null, (string) ($digitado['justificativa'] ?? ''));

        return $form;
    }

    private function formulario(string $nome): Form
    {
        $form = Factory::getContainer()->get(FormFactoryInterface::class)
            ->createForm(DelegacaoComponent::OPCAO . '.' . $nome, ['control' => '']);
        $form->loadFile(JPATH_ADMINISTRATOR . '/components/' . DelegacaoComponent::OPCAO . '/forms/' . $nome . '.xml');

        return $form;
    }

    private function addToolbar(): void
    {
        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $toolbar   = $documento->getToolbar();

        Factory::getApplication()->getInput()->set('hidemainmenu', true);
        ToolbarHelper::title(
            Text::sprintf('COM_PROMETHEUS_DELEGACAO_DELEGAR_TITULO', $this->prospeccao['identificacao']),
            'users'
        );

        if ($this->fila['linhas'] !== []) {
            $toolbar->standardButton('delegar', 'COM_PROMETHEUS_DELEGACAO_DELEGAR', 'delegacao.delegar')
                ->icon('icon-users')
                ->buttonClass('btn btn-primary');
        }

        $toolbar->linkButton('cancelar', 'JTOOLBAR_CANCEL')
            ->url(Route::_(
                'index.php?option=com_prometheus_prospeccoes&view=ficha&id=' . $this->prospeccao['id'],
                false
            ))
            ->icon('icon-times');
    }
}
