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
use Prometheus\Biblioteca\Joomla\Mvc\NaoEncontrado;
use Prometheus\Component\Delegacao\Administrator\Extension\DelegacaoComponent;
use Prometheus\Component\Delegacao\Administrator\Extension\TelaDaDelegacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Delegar a condução ou a execução (mockups "Delegar a condução" e "Delegar a execução"): a justificativa, a fila da
 * área com a carga de cada um e o "Designar" de cada linha, e "Registrar a fila esgotada" (layout esgotada, na janela).
 */
class HtmlView extends BaseHtmlView
{
    /** @var array<string, mixed>  A prospecção, como o serviço das Prospecções a devolve. */
    public array $prospeccao = [];

    public string $area = '';

    /** O tipo da delegação: a condução ou a execução (Delegacao::TIPOS). */
    public string $tipo = '';

    /** @var array{nome: string, desde: string, delegouId: int}|null  A execução pendente; null sem ela. */
    public ?array $pendente = null;

    /** @var array{id: int, nome: string, desde: string}|null  O responsável pela execução já aceita (a troca pede o
     *       motivo, RN-35, decisão 4C); null sem ele ou com a execução pendente. */
    public ?array $responsavel = null;

    /** @var array<string, mixed>  TelaDaDelegacao::fila(). */
    public array $fila = [];

    public ?Form $form = null;

    /** A linha que a recusa anterior escolheu (volta marcada "Escolhido"); 0 sem recusa. */
    public int $escolhido = 0;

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
            throw NaoEncontrado::excecao();
        }

        $componente->carregarIdioma();
        $this->prospeccao = $prospeccao;
        $this->area       = $input->getCmd('area', '') ?: $prospeccao['area'];
        $this->tipo       = $input->getCmd('tipo', '') === TelaDaDelegacao::EXECUCAO
            ? TelaDaDelegacao::EXECUCAO : TelaDaDelegacao::CONDUCAO;
        $this->carregarFila($componente->tela());
        $this->form       = $this->getLayout() === 'esgotada' ? $this->esgotada() : $this->delegar();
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
     * A condução segue como na 3a; na execução, a pendente aparece no lugar da fila (o "Ver a delegação"), e sem ela
     * o responsável já aceito fica no aviso da troca e marcado na fila (RN-35, decisão 4C).
     */
    private function carregarFila(TelaDaDelegacao $tela): void
    {
        $execucao          = $this->tipo === TelaDaDelegacao::EXECUCAO;
        $id                = (int) $this->prospeccao['id'];
        $this->pendente    = $execucao ? $tela->pendente($id, TelaDaDelegacao::EXECUCAO) : null;
        $this->responsavel = $execucao && $this->pendente === null ? $tela->responsavelAtual($id) : null;
        $this->fila        = $tela->fila(
            $this->area,
            $this->tipo,
            (int) $this->prospeccao['liderId'],
            $this->responsavel['id'] ?? 0
        );
    }

    /**
     * O endereço da janela da fila esgotada, para o data-joomla-dialog.
     */
    public function janelaDaFilaEsgotada(): string
    {
        return (string) json_encode([
            'popupType'  => 'iframe',
            'src'        => Route::_('index.php?option=' . DelegacaoComponent::OPCAO . '&view=delegar&layout=esgotada'
                . '&tmpl=component&prospeccao=' . $this->prospeccao['id'] . '&area=' . $this->area
                . '&tipo=' . $this->tipo, false),
            'textHeader' => Text::sprintf('COM_PROMETHEUS_DELEGACAO_ESGOTADA_TITULO', $this->rotuloDaArea()),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function rotuloDaArea(): string
    {
        $fonte = Fontes::dosCampos();

        return $fonte === null ? $this->area : $fonte->rotulo('area', $this->area);
    }

    private function delegar(): Form
    {
        $form     = $this->formulario('delegar');
        $digitado = $this->digitado();

        $this->escolhido = (int) ($digitado['colaborador'] ?? 0);
        $form->setValue('area', null, $this->area);
        $form->setValue('justificativa', null, (string) ($digitado['justificativa'] ?? ''));
        $form->setValue('motivo_da_troca', null, (string) ($digitado['motivo_da_troca'] ?? ''));

        return $form;
    }

    private function esgotada(): Form
    {
        $form     = $this->formulario('esgotada');
        $digitado = $this->digitado();
        $form->setValue('decisao', null, (string) ($digitado['decisao'] ?? ''));
        $form->setValue('justificativa', null, (string) ($digitado['justificativa'] ?? ''));

        return $form;
    }

    /**
     * O que a recusa guardou volta uma vez só: a próxima abertura da tela começa limpa.
     *
     * @return  array<string, mixed>
     */
    private function digitado(): array
    {
        $app = Factory::getApplication();

        if (!$app instanceof CMSWebApplicationInterface) {
            return [];
        }

        $digitado = (array) $app->getUserState(DelegacaoComponent::DIGITADO, []);
        $app->setUserState(DelegacaoComponent::DIGITADO, null);

        return $digitado;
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
            Text::sprintf(
                $this->tipo === TelaDaDelegacao::EXECUCAO ? 'COM_PROMETHEUS_DELEGACAO_DELEGAR_TITULO_EXECUCAO'
                    : 'COM_PROMETHEUS_DELEGACAO_DELEGAR_TITULO',
                $this->prospeccao['identificacao']
            ),
            'users'
        );

        $toolbar->linkButton('cancelar', 'JTOOLBAR_CANCEL')
            ->url(Route::_(
                'index.php?option=com_prometheus_prospeccoes&view=ficha&id=' . $this->prospeccao['id'],
                false
            ))
            ->icon('icon-times');
    }
}
