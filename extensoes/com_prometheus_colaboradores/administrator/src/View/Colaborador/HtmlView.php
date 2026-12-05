<?php

namespace Prometheus\Component\Colaboradores\Administrator\View\Colaborador;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Biblioteca\Evento\AbaDaFicha;
use Prometheus\Biblioteca\Evento\AbasDaFichaEvent;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Mvc\PermissaoComMotivo;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;
use Prometheus\Component\Colaboradores\Administrator\Model\ColaboradorModel;
use Prometheus\Component\Colaboradores\Administrator\View\TextoDaCarga;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do colaborador (RF-ORG-003, D-18, C34, RN-34, RN-35, RN-37): aba "Dados e perfil" com o quadro "Registro";
 * aba "Carga e filas", só leitura, com a carga (— até a entrega 3) e a posição em cada fila; as abas das outras
 * extensões (Histórico).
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
     * @var array<string, string>  Tipo da fila => a carga contra o limite ("— de 20" sem dado).
     */
    public array $carga = [];

    /**
     * @var list<array{fila: string, posicao: int, total: int, ultimaDesignacao: ?string}>
     */
    public array $filas = [];

    /**
     * Se a barra tem o Inativar: a tela imprime o diálogo do motivo e o cid[] da ficha.
     */
    public bool $comMotivo = false;

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var ColaboradorModel $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->form = $model->getForm();
        $this->item = $model->getItem();
        $id         = (int) $this->item->id;

        /** @var ColaboradoresComponent $componente */
        $componente  = Factory::getApplication()->bootComponent(ColaboradoresComponent::OPCAO);
        $limites     = $componente->limites();
        $cargas      = $id > 0 ? $componente->cargas([$id])[$id] : [];

        foreach ($limites as $tipo => $limite) {
            $this->carga[$tipo] = TextoDaCarga::de($cargas[$tipo] ?? null, $limite);
        }

        $this->filas = $id > 0 ? $this->filasDe($componente, $id) : [];
        $this->abas  = $id > 0 ? $this->abasDasOutrasExtensoes($id) : [];

        $this->form->addControlField('task');
        $ativos = $this->getDocument()->getWebAssetManager();
        $ativos->getRegistry()->addExtensionRegistryFile(ColaboradoresComponent::OPCAO);
        $ativos->useScript('keepalive')->useScript('form.validate')->useScript('com_prometheus_colaboradores.areas');

        $this->addToolbar();

        parent::display($tpl);
    }

    /**
     * @return  string|null  O nome do usuário; null sem usuário.
     */
    public function nomeDoUsuario(int $id): ?string
    {
        /** @var ColaboradorModel $model */
        $model = $this->getModel();

        return $model->nomeDoUsuario($id);
    }

    /**
     * @return  list<array{fila: string, posicao: int, total: int, ultimaDesignacao: ?string}>
     */
    private function filasDe(ColaboradoresComponent $componente, int $id): array
    {
        $fonte = Fontes::dosCampos();

        return array_map(fn (array $f) => [
            'fila'             => ($fonte === null ? $f['area'] : $fonte->rotulo('area', $f['area'])) . ' · '
                . Text::_(ColaboradoresComponent::TIPOS_DE_FILA[$f['tipo']] ?? $f['tipo']),
            'posicao'          => $f['posicao'],
            'total'            => $f['total'],
            'ultimaDesignacao' => $f['ultimaDesignacao'],
        ], $componente->consulta()->filasDo($id));
    }

    /**
     * @return  AbaDaFicha[]
     */
    private function abasDasOutrasExtensoes(int $id): array
    {
        $evento = new AbasDaFichaEvent(ColaboradoresComponent::CONTEXTO, $id);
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
        $canDo     = ContentHelper::getActions(ColaboradoresComponent::OPCAO);

        ToolbarHelper::title(
            Text::_($novo ? 'COM_PROMETHEUS_COLABORADORES_NOVO' : 'COM_PROMETHEUS_COLABORADORES_EDITAR'),
            'pencil'
        );

        // Aplicar volta à ficha já gravada, que se abre com core.edit: quem só cria fica com Salvar e fechar.
        if ($canDo->get('core.edit') && ($novo ? $canDo->get('core.create') : true)) {
            $toolbar->apply('colaborador.apply');
        }

        if ($canDo->get($novo ? 'core.create' : 'core.edit')) {
            $toolbar->save('colaborador.save');
        }

        if (!$novo && PermissaoComMotivo::pode('inativar', $this->getCurrentUser(), ColaboradoresComponent::OPCAO)) {
            $toolbar->standardButton('inativar', 'COM_PROMETHEUS_COLABORADORES_INATIVAR', 'colaboradores.inativar')
                ->icon('icon-unpublish');
            $this->comMotivo = true;
        }

        $toolbar->cancel('colaborador.cancel', $novo ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
    }
}
