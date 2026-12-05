<?php

namespace Prometheus\Component\Contatos\Administrator\View\Contato;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Biblioteca\Evento\AbaDaFicha;
use Prometheus\Biblioteca\Evento\AbasDaFichaEvent;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Joomla\Mvc\FichaSoLeitura;
use Prometheus\Biblioteca\Joomla\Mvc\PermissaoComMotivo;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;
use Prometheus\Component\Contatos\Administrator\Extension\ServicoDosContatos;
use Prometheus\Component\Contatos\Administrator\Model\ContatoModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do contato (RD-03, RD-04, RS-20, RN-51): aba Dados com o aviso da RN-51, as empresas e os cargos e o quadro
 * "Registro"; as abas das outras extensões (Histórico). O anonimizado abre na tela só de leitura (layout anonimizado),
 * sem abas e só com o Fechar. O inativo abre só para leitura (decisão 1B): campos travados, o aviso de quem inativou,
 * quando e por quê, e a barra com "Mais ações" (Reativar e Anonimizar, para quem pode) e Fechar.
 */
class HtmlView extends BaseHtmlView
{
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
     * Se a barra tem uma tarefa com motivo (Inativar, Reativar, Anonimizar): a tela imprime o diálogo e o cid[] da
     * ficha.
     */
    public bool $comMotivo = false;

    /**
     * Se o contato só se consulta: o inativo, ou qualquer um para quem não edita (o Leitor).
     */
    public bool $soLeitura = false;

    /**
     * Se o contato está inativo (o aviso de quem inativou e o "Mais ações").
     */
    public bool $inativo = false;

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var ContatoModel $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->form = $model->getForm();
        $this->item = $model->getItem();

        if ($this->anonimizado()) {
            $this->setLayout('anonimizado');
        } else {
            $this->inativo   = ($this->item->situacao ?? '') === 'inativo';
            $this->soLeitura = $this->inativo || (!empty($this->item->id)
                && !ContentHelper::getActions(ContatosComponent::OPCAO)->get('core.edit'));

            if ($this->soLeitura) {
                FichaSoLeitura::travar($this->form);
            }

            $this->abas = $this->abasDasOutrasExtensoes((int) $this->item->id);
            $this->form->addControlField('task');
            $this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');
        }

        $this->addToolbar();

        parent::display($tpl);
    }

    public function anonimizado(): bool
    {
        return ($this->item->situacao ?? '') === 'anonimizado';
    }

    /**
     * @return  string|null  O nome do usuário; null sem usuário.
     */
    public function nomeDoUsuario(int $id): ?string
    {
        /** @var ContatoModel $model */
        $model = $this->getModel();

        return $model->nomeDoUsuario($id);
    }

    /**
     * O nome do anonimizado: o gravado (decisão 7B) ou, sem ele, o neutro no idioma de quem vê (RD-04).
     */
    public function nomeAnonimizado(): string
    {
        return ServicoDosContatos::nome([
            'id'       => (int) $this->item->id,
            'nome'     => (string) $this->item->nome,
            'situacao' => 'anonimizado',
        ]);
    }

    /**
     * O aviso do inativo, já traduzido e escapado: a inativação é a última alteração gravada (o inativo não se edita).
     */
    public function avisoDoInativo(): string
    {
        return Text::sprintf(
            'COM_PROMETHEUS_CONTATOS_INATIVO_DESDE',
            HTMLHelper::_('date', $this->item->modified, Text::_('DATE_FORMAT_LC4')),
            $this->escape($this->nomeDoUsuario((int) $this->item->modified_by) ?? Text::_('JUNDEFINED')),
            $this->escape((string) $this->item->motivo_inativacao)
        );
    }

    /**
     * @return  AbaDaFicha[]  Registro novo não tem abas de outras extensões: elas dependem do id.
     */
    private function abasDasOutrasExtensoes(int $id): array
    {
        if ($id === 0) {
            return [];
        }

        $evento = new AbasDaFichaEvent(Contexto::CONTATOS_CONTATO, $id);
        $this->getDispatcher()->dispatch($evento->getName(), $evento);

        return $evento->abas();
    }

    private function addToolbar(): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $toolbar   = $documento->getToolbar();
        $novo      = empty($this->item->id);

        if ($this->soConsulta()) {
            $this->barraDaConsulta($toolbar);

            return;
        }

        ToolbarHelper::title(
            Text::_($novo ? 'COM_PROMETHEUS_CONTATOS_CONTATO_NOVO' : 'COM_PROMETHEUS_CONTATOS_CONTATO_EDITAR'),
            'pencil'
        );

        $canDo = ContentHelper::getActions(ContatosComponent::OPCAO);

        // Aplicar volta à ficha já gravada, que se abre com core.edit: quem só cria fica com Salvar e fechar.
        if ($canDo->get('core.edit') && ($novo ? $canDo->get('core.create') : true)) {
            $toolbar->apply('contato.apply');
        }

        if ($canDo->get($novo ? 'core.create' : 'core.edit')) {
            $toolbar->save('contato.save');
        }

        if (!$novo) {
            $this->botoesComMotivo($toolbar);
        }

        $toolbar->cancel('contato.cancel', $novo ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
    }

    private function soConsulta(): bool
    {
        return $this->anonimizado() || $this->soLeitura;
    }

    /**
     * O anonimizado só tem o Fechar; o inativo, "Mais ações" com Reativar, Excluir definitivamente (manual 7.4) e
     * Anonimizar, cada um para quem pode (mockup "Contato inativo"), e Fechar; o ativo de quem só consulta, o Fechar.
     */
    private function barraDaConsulta(Toolbar $toolbar): void
    {
        if ($this->anonimizado()) {
            ToolbarHelper::title($this->escape($this->nomeAnonimizado()), 'eye-slash');
            $toolbar->cancel('contato.cancel', 'JTOOLBAR_CLOSE');

            return;
        }

        ToolbarHelper::title($this->escape((string) $this->item->nome), 'eye');

        $usuario = $this->getCurrentUser();
        $opcoes  = ContatosComponent::ACOES_COM_MOTIVO;
        $acoes   = $this->inativo
            ? FichaSoLeitura::doInativo('contatos', $usuario, ContatosComponent::OPCAO, $opcoes)
            : [];

        if ($this->inativo && PermissaoComMotivo::pode('anonimizar', $usuario, ContatosComponent::OPCAO, $opcoes)) {
            $acoes['anonimizar'] = ['COM_PROMETHEUS_CONTATOS_ANONIMIZAR', 'contatos.anonimizar'];
        }

        $this->comMotivo = $acoes !== [];
        FichaSoLeitura::barra($toolbar, $acoes, 'contato.cancel');
    }

    /**
     * Inativar e Anonimizar da ficha (mockup): as tarefas da lista, com o diálogo do motivo e o cid[] oculto da ficha.
     */
    private function botoesComMotivo(Toolbar $toolbar): void
    {
        $usuario = $this->getCurrentUser();
        $acoes   = ContatosComponent::ACOES_COM_MOTIVO;

        if (PermissaoComMotivo::pode('inativar', $usuario, ContatosComponent::OPCAO, $acoes)) {
            $toolbar->standardButton('inativar', 'COM_PROMETHEUS_CONTATOS_INATIVAR', 'contatos.inativar')
                ->icon('icon-unpublish');
            $this->comMotivo = true;
        }

        if (PermissaoComMotivo::pode('anonimizar', $usuario, ContatosComponent::OPCAO, $acoes)) {
            $toolbar->standardButton('anonimizar', 'COM_PROMETHEUS_CONTATOS_ANONIMIZAR', 'contatos.anonimizar')
                ->icon('icon-eye-slash');
            $this->comMotivo = true;
        }
    }
}
