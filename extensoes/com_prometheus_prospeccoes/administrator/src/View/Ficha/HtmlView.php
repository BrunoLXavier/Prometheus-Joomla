<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View\Ficha;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Biblioteca\Evento\AbaDaFicha;
use Joomla\CMS\User\UserFactoryInterface;
use Prometheus\Biblioteca\Joomla\Mvc\NaoEncontrado;
use Prometheus\Component\Prospeccoes\Administrator\Extension\DatasDasEtapas;
use Prometheus\Component\Prospeccoes\Administrator\Extension\PermissaoDoEncerrar;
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
    use JanelaDoHandoff;
    use OfertasDeOutrasExtensoes;

    /**
     * @var array{id: int, codigo: string, identificacao: string, empresaId: int, liderId: int, status: string,
     *            etapa: string, area: string, temperatura: string, abertura: string, situacao: string}
     */
    public array $prospeccao;

    /**
     * @var array{proximo: ?string, principal: int, aceite: bool, itens: list<array<string, mixed>>,
     *            outras: list<array{id: int, titulo: string, para: string, final: bool}>,
     *            semConferencia: list<string>}|array{}
     */
    public array $quadro = [];

    /**
     * @var list<AbaDaFicha>  O que outros componentes devolvem, como ação do cabeçalho que abre uma janela.
     */
    public array $abas = [];

    /**
     * @var list<AbaDaFicha>  O que outros componentes devolvem com a chave aviso_*: sai no alto da ficha, como o
     *                        redirecionamento da condução (RF-DEL-009).
     */
    public array $avisos = [];

    /** A tela Delegar a condução, para quem delega (com_prometheus_delegacao); vazio sem ela. */
    public string $delegar = '';

    /** A prospecção como o modelo da edição a lê (com as pessoas e as empresas). */
    public \stdClass $item;

    /**
     * @var array{saidas: array<string, array{quando: string, usuario: int}>, entrada: string|null, entradaPor: int}
     */
    public array $datas = ['saidas' => [], 'entrada' => null, 'entradaPor' => 0];

    /** Se quem vê edita as seções (o Editar e o Preencher). */
    public bool $edita = false;

    /** Se quem vê é o Líder da prospecção: só ele responde às questões da temperatura (decisão 8C). */
    public bool $ehLider = false;

    /** Se quem vê muda o status pelo quadro. */
    public bool $transita = false;

    /** Se quem vê faz a transição fora do quadro (a Coordenação) e há para onde ir (não é final). */
    public bool $excecao = false;

    /**
     * @var array{concluidoEm: string, itens: list<array{codigo: string, chave: string, descricao: string,
     *            explicacao: string, cumprido: bool, feito: string, acao: string}>}|null
     *      Na Aceita, o quadro da passagem à execução e do handoff (decisão 5C); null fora dela.
     */
    public ?array $aceita = null;

    /** Se quem vê marca e desmarca o handoff desta prospecção (RN-40). */
    public bool $podeHandoff = false;

    /**
     * @var array{valor: string, decimal: string, minima: string, maxima: string, base: string, trilha: bool,
     *            criterios: array<string, array{naProspeccao: string, limite: string, atende: bool}>}|null
     *      O Valor e a trilha simplificada, calculados na leitura; null sem a moeda base.
     */
    public ?array $solucao = null;

    /**
     * @param   string|null  $tpl  Sublayout.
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
            throw NaoEncontrado::excecao();
        }

        $usuario          = $this->getCurrentUser();
        $this->prospeccao = $prospeccao;
        $this->item       = $item;
        $this->edita      = $usuario->authorise('core.edit', ProspeccoesComponent::OPCAO);
        $this->ehLider    = $componente->ehLider($id);
        $this->transita   = $usuario->authorise('core.execute.transition', ProspeccoesComponent::OPCAO);
        $this->encerra    = $this->transita
            && $usuario->authorise(PermissaoDoEncerrar::ACAO, ProspeccoesComponent::OPCAO);
        $this->excecao    = $usuario->authorise('prometheus.transicao_excecao', ProspeccoesComponent::OPCAO)
            && $componente->destinosDaExcecao($prospeccao['status']) !== [];
        $this->datas      = DatasDasEtapas::daProspeccao($componente, $id, $prospeccao['etapa']);
        $this->solucao    = $componente->solucaoNaTela()->doId($id);
        $this->getDocument()->getWebAssetManager()->useScript('joomla.dialog-autocreate');

        $this->podeHandoff = $this->naAceita() && $componente->podeHandoff($id);

        if ($this->getLayout() !== 'default') {
            $this->prepararJanela();
            $this->titularALeituraComoPagina();
        } else {
            $this->prepararFicha($id);
        }

        parent::display($tpl);
    }

    /**
     * A ficha inteira (layout default): o quadro da etapa ou, na Aceita, o da passagem à execução (decisão 5C), as
     * abas e os avisos das outras extensões e a barra.
     */
    private function prepararFicha(int $id): void
    {
        $componente    = $this->componente();
        $this->aceita  = $this->naAceita() ? $componente->aceitaNaTela()->quadro($id) : null;
        $this->quadro  = $this->naAceita() ? [] : $componente->quadro($id, $this->prospeccao['status']);
        $abas          = $this->abasDasOutrasExtensoes($id);
        $aviso         = fn (AbaDaFicha $aba) => str_starts_with($aba->chave, 'aviso_');
        $this->avisos  = array_values(array_filter($abas, $aviso));
        $this->abas    = array_values(array_filter($abas, fn (AbaDaFicha $aba) => !$aviso($aba)));
        $this->delegar = $this->telaDeDelegar($id);
        $this->addToolbar();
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
     * @return  string  Desde quando a prospecção está na etapa atual (a chegada, ou a abertura), em America/Sao_Paulo.
     */
    public function desde(): string
    {
        $formato = Text::_('DATE_FORMAT_LC4');

        // A chegada é hora em UTC; a abertura é só a data, sem fuso para converter.
        if ($this->datas['entrada'] !== null) {
            return HTMLHelper::_('date', $this->datas['entrada'], $formato);
        }

        return $this->prospeccao['abertura'] === ''
            ? '' : HTMLHelper::_('date', $this->prospeccao['abertura'], $formato, null);
    }

    /**
     * @return  string  "Saiu de <etapa> em <data> às <hora>, por <pessoa>.", ou vazio sem o histórico dessa saída.
     */
    public function saida(string $etapa, string $nome): string
    {
        $saida = $this->datas['saidas'][$etapa] ?? null;

        if ($saida === null) {
            return '';
        }

        $quem = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($saida['usuario'])->name;

        return Text::sprintf(
            'COM_PROMETHEUS_PROSPECCOES_ETAPA_SAIU',
            $nome,
            HTMLHelper::_('date', $saida['quando'], Text::_('DATE_FORMAT_LC4')),
            HTMLHelper::_('date', $saida['quando'], 'H:i'),
            (string) $quem
        );
    }

    /**
     * Se a prospecção está na Encerramento (status final): o registro da apresentação e as respostas não mudam mais.
     */
    public function encerrada(): bool
    {
        $etapas = ProspeccoesComponent::ETAPAS;

        return $this->prospeccao['etapa'] === $etapas[array_key_last($etapas)];
    }

    /**
     * @return  list<string>  As seções da janela que têm o Editar: na prospecção encerrada, só as Observações; o
     *          Encerramento nunca (o aceite se grava pela transição para Aceita).
     */
    public function editaveis(): array
    {
        return $this->encerrada() ? ProspeccoesComponent::SECOES_EDITAVEIS_NO_FINAL
            : array_values(array_diff($this->secoes, ['encerramento']));
    }

    /**
     * Se quem vê executa a transição: core.execute.transition no ativo dela, que o Administrador ajusta no
     * com_workflow (M19); o servidor confere de novo.
     */
    public function podeTransicao(int $transicaoId): bool
    {
        return $this->transita && $this->getCurrentUser()->authorise(
            'core.execute.transition',
            ProspeccoesComponent::OPCAO . '.transition.' . $transicaoId
        );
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

    private function addToolbar(): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);
        // No alto, com a barra: o aviso que fica enquanto a faixa passa do ticket (RN-11).
        $this->componente()->solucaoNaTela()->avisarNaFicha($this->prospeccao['id']);

        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $empresa   = \Prometheus\Component\Prospeccoes\Administrator\View\Rotulos::nomeDaEmpresa(
            $this->prospeccao['empresaId']
        );

        ToolbarHelper::title(
            $this->escape($this->prospeccao['identificacao'] . ($empresa === '' ? '' : ' · ' . $empresa)),
            'compass'
        );
        if ($this->delegar !== '') {
            $documento->getToolbar()->linkButton('delegar', $this->rotuloDeDelegar())
                ->url(Route::_($this->delegar, false))
                ->icon('icon-users')->buttonClass('btn btn-primary');
        }

        $this->botaoDoHandoff($documento->getToolbar());
        $documento->getToolbar()->linkButton('fechar', 'JTOOLBAR_CLOSE')
            ->url(Route::_('index.php?option=' . ProspeccoesComponent::OPCAO . '&view=prospeccoes', false))
            ->icon('icon-times');
    }
}
