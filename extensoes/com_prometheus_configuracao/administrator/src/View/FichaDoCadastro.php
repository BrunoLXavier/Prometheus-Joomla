<?php

namespace Prometheus\Component\Configuracao\Administrator\View;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Biblioteca\Evento\AbaDaFicha;
use Prometheus\Biblioteca\Evento\AbasDaFichaEvent;
use Prometheus\Biblioteca\Evento\UsoDoValorEvent;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoComponent;
use Prometheus\Component\Configuracao\Administrator\Model\FichaDoCadastro as ModeloDaFicha;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base das fichas dos cadastros: formulário, quadro "Registro" e as abas que as outras extensões acrescentam (a do
 * Histórico vem da auditoria, onPrometheusAbasDaFicha).
 */
abstract class FichaDoCadastro extends HtmlView
{
    /**
     * Entidade da ficha (tarefas <ficha>.save) e contexto do registro.
     */
    protected const string FICHA    = '';
    protected const string CONTEXTO = '';

    /**
     * Chaves dos títulos de registro novo e de edição.
     */
    protected const string TITULO_NOVO   = '';
    protected const string TITULO_EDITAR = '';

    /**
     * @var \Joomla\CMS\Form\Form
     */
    public $form;

    /**
     * @var \stdClass
     */
    public $item;

    /**
     * @var AbaDaFicha[]
     */
    public array $abas = [];

    /**
     * Onde o registro é usado, para o quadro "Registro".
     *
     * @var list<\Prometheus\Biblioteca\ExclusaoDefinitiva\Dependencia>
     */
    public array $usos = [];

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var ModeloDaFicha $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->form = $model->getForm();
        $this->item = $model->getItem();
        $this->abas = $this->abasDasOutrasExtensoes((int) $this->item->id);
        $this->usos = (int) $this->item->id ? $this->usos() : [];

        $this->addToolbar();
        $this->form->addControlField('task');
        $this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');

        parent::display($tpl);
    }

    /**
     * Registro novo não tem abas de outras extensões: elas dependem do id.
     *
     * @return  AbaDaFicha[]
     */
    private function abasDasOutrasExtensoes(int $id): array
    {
        if ($id === 0) {
            return [];
        }

        $evento = new AbasDaFichaEvent(static::CONTEXTO, $id);
        $this->getDispatcher()->dispatch($evento->getName(), $evento);

        return $evento->abas();
    }

    /**
     * Os registros dos outros componentes que usam este (onPrometheusUsoDoValor), onde a ficha os mostra.
     *
     * @return  list<\Prometheus\Biblioteca\ExclusaoDefinitiva\Dependencia>
     */
    protected function usos(): array
    {
        return [];
    }

    /**
     * @return  list<\Prometheus\Biblioteca\ExclusaoDefinitiva\Dependencia>
     */
    protected function perguntarUso(string $dominio, string $codigo): array
    {
        $evento = new UsoDoValorEvent($dominio, $codigo);
        $this->getDispatcher()->dispatch($evento->getName(), $evento);

        return $evento->usos();
    }

    /**
     * Quem pode gravar esta ficha: o mesmo que o controlador confere.
     */
    protected function podeGravar(bool $novo): bool
    {
        return ContentHelper::getActions(ConfiguracaoComponent::OPCAO)->get($novo ? 'core.create' : 'core.edit');
    }

    protected function addToolbar(): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $novo      = empty($this->item->id);
        $toolbar   = $documento->getToolbar();

        ToolbarHelper::title(Text::_($novo ? static::TITULO_NOVO : static::TITULO_EDITAR), 'pencil');

        // Aplicar volta à ficha já gravada, que se abre com core.edit: quem só cria fica com Salvar e fechar.
        if ($this->podeGravar($novo) && $this->podeGravar(false)) {
            $toolbar->apply(static::FICHA . '.apply');
        }

        if ($this->podeGravar($novo)) {
            $toolbar->save(static::FICHA . '.save');
        }

        $toolbar->cancel(static::FICHA . '.cancel', $novo ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
    }
}
