<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View\Ficha;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Biblioteca\Evento\AbaDaFicha;
use Prometheus\Biblioteca\Evento\AbasDaFichaEvent;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;
use Prometheus\Component\Prospeccoes\Administrator\Model\ProspeccaoModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha da prospecção, sem abas (RF-PRO-007, RF-PRO-014): a régua das 7 etapas, o cabeçalho curto e o quadro da etapa
 * atual. Só leitura, sem check-out: cada ação do quadro abre uma janela (JanelasDaFicha), e a escrita pega o bloqueio
 * na hora (a seção, pela tarefa prospeccao.edit; a mudança de status, pelo comPosse do componente).
 */
class HtmlView extends BaseHtmlView
{
    use JanelasDaFicha;

    /**
     * @var array{id: int, codigo: string, identificacao: string, empresaId: int, liderId: int, status: string,
     *            etapa: string, area: string, temperatura: string, abertura: string, situacao: string}
     */
    public array $prospeccao;

    /**
     * @var array{proximo: ?string, principal: int, itens: list<array<string, mixed>>, outras: list<array{id: int,
     *            titulo: string, para: string}>, semConferencia: list<string>}|array{}
     */
    public array $quadro = [];

    /**
     * @var list<AbaDaFicha>  O que outros componentes devolvem, como ação do cabeçalho que abre uma janela.
     */
    public array $abas = [];

    /** A prospecção como o modelo da edição a lê (com as pessoas e as empresas). */
    public \stdClass $item;

    /** Se quem vê edita as seções (o Editar e o Preencher). */
    public bool $edita = false;

    /** Se quem vê muda o status pelo quadro. */
    public bool $transita = false;

    /** Se quem vê faz a transição fora do quadro (a Coordenação) e há para onde ir (não é final). */
    public bool $excecao = false;

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @throws  \RuntimeException  Prospecção que não existe (404).
     */
    public function display($tpl = null): void
    {
        $componente = $this->componente();
        $id         = Factory::getApplication()->getInput()->getInt('id');
        $prospeccao = $id > 0 ? $componente->prospeccao($id) : null;
        $modelo     = $componente->getMVCFactory()
            ->createModel('Prospeccao', 'Administrator', ['ignore_request' => true]);
        $item       = $modelo instanceof ProspeccaoModel ? $modelo->getItem($id) : null;

        if ($prospeccao === null || !$item instanceof \stdClass) {
            throw new \RuntimeException(Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
        }

        $usuario          = $this->getCurrentUser();
        $this->prospeccao = $prospeccao;
        $this->item       = $item;
        $this->edita      = $usuario->authorise('core.edit', ProspeccoesComponent::OPCAO);
        $this->transita   = $usuario->authorise('core.execute.transition', ProspeccoesComponent::OPCAO);
        $this->excecao    = $usuario->authorise('prometheus.transicao_excecao', ProspeccoesComponent::OPCAO)
            && $componente->destinosDaExcecao($prospeccao['status']) !== [];
        $this->getDocument()->getWebAssetManager()->useScript('joomla.dialog-autocreate');

        if ($this->getLayout() !== 'default') {
            $this->prepararJanela();
        } else {
            $this->quadro = $componente->quadro($id, $prospeccao['status']);
            $this->abas   = $this->abasDasOutrasExtensoes($id);
            $this->addToolbar();
        }

        parent::display($tpl);
    }

    /**
     * O botão que abre uma página do componente na janela do Joomla: ao fechar, solta o bloqueio da seção que tenha
     * ficado aberta (liberar) e recarrega a ficha; a página de "feito" (layout fechar) fecha a janela sozinha.
     *
     * @return  string  Os atributos do botão, escapados.
     */
    public function janela(string $url, string $titulo): string
    {
        $opcoes = json_encode([
            'popupType'  => 'iframe',
            'src'        => Route::_($url . '&tmpl=component', false),
            'textHeader' => $titulo,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $liberar = 'index.php?option=' . ProspeccoesComponent::OPCAO . '&task=prospeccao.liberar&id='
            . $this->prospeccao['id'];

        return 'data-joomla-dialog="' . $this->escape($opcoes) . '" data-close-on-message data-reload-on-close'
            . ' data-checkin-url="' . $this->escape(Route::_($liberar, false)) . '"';
    }

    /**
     * @return  string  O endereço da página de uma janela da ficha (sem o tmpl, que janela() põe).
     */
    public function pagina(string $layout, string $mais = ''): string
    {
        return 'index.php?option=' . ProspeccoesComponent::OPCAO . '&view=ficha&layout=' . $layout . '&id='
            . $this->prospeccao['id'] . $mais;
    }

    /**
     * @return  string  O endereço da edição de uma seção (a tarefa faz o check-out).
     */
    public function secao(string $secao): string
    {
        return 'index.php?option=' . ProspeccoesComponent::OPCAO . '&task=prospeccao.edit&layout=secao&secao='
            . $secao . '&id=' . $this->prospeccao['id'];
    }

    private function componente(): ProspeccoesComponent
    {
        /** @var ProspeccoesComponent */
        return Factory::getApplication()->bootComponent(ProspeccoesComponent::OPCAO);
    }

    /**
     * @return  list<AbaDaFicha>
     */
    private function abasDasOutrasExtensoes(int $id): array
    {
        $evento = new AbasDaFichaEvent(ProspeccoesComponent::CONTEXTO, $id);
        $this->getDispatcher()->dispatch($evento->getName(), $evento);

        return $evento->abas();
    }

    private function addToolbar(): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $empresa   = \Prometheus\Component\Prospeccoes\Administrator\View\Rotulos::nomeDaEmpresa(
            $this->prospeccao['empresaId']
        );

        ToolbarHelper::title(
            $this->escape($this->prospeccao['identificacao'] . ($empresa === '' ? '' : ' · ' . $empresa)),
            'compass'
        );
        $documento->getToolbar()->linkButton('fechar', 'JTOOLBAR_CLOSE')
            ->url(Route::_('index.php?option=' . ProspeccoesComponent::OPCAO . '&view=prospeccoes', false))
            ->icon('icon-times');
    }
}
