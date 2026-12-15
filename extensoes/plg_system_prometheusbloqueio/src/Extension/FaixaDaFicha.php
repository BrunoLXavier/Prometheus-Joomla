<?php

namespace Prometheus\Plugin\System\Bloqueio\Extension;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\User\UserFactoryInterface;
use Prometheus\Biblioteca\Bloqueio\Posse;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A faixa no alto da ficha (mockup da entrega 1, "Registro em edição por outro"): para quem tem a posse, o aviso de que
 * o registro está bloqueado para ele e o sinal de vida da tela; para quem não tem, "Em edição por <nome> desde <hora>",
 * com quem, desde quando e o último sinal, e a barra só com Tentar de novo (na janela, que não tem barra, o botão vai
 * na faixa), Encerrar bloqueio (quem pode encerrar, nos Bloqueios ativos) e Fechar. Todo texto que veio de usuário
 * sai escapado; datas em UTC, exibidas no fuso de quem vê.
 */
final class FaixaDaFicha
{
    /**
     * Intervalo do sinal de vida. Com 25 pessoas, um pedido por minuto por tela aberta pesa pouco no servidor.
     */
    public const INTERVALO_DO_SINAL_EM_SEGUNDOS = 60;

    private const SINAL = 'index.php?option=com_ajax&group=system&plugin=prometheusbloqueio&format=json';

    public function __construct(
        private readonly CMSApplicationInterface $app,
        private readonly HtmlDocument $documento,
        private readonly TelaDeEdicao $tela
    ) {
    }

    public function daPosse(): void
    {
        $prazo = $this->tela->bloqueio->prazo();
        $texto = $prazo === null
            ? Text::_('PLG_SYSTEM_PROMETHEUSBLOQUEIO_FAIXA_SUA')
            : Text::plural('PLG_SYSTEM_PROMETHEUSBLOQUEIO_FAIXA_SUA_N_MINUTOS', $prazo->minutos);

        $this->antesDaFicha(
            '<div class="alert alert-info" role="status"><span class="icon-lock" aria-hidden="true"></span> '
            . $texto . '</div>'
        );

        $ativos = $this->documento->getWebAssetManager();
        $ativos->getRegistry()->addExtensionRegistryFile('plg_system_prometheusbloqueio');
        $ativos->useScript('plg_system_prometheusbloqueio.sinal');
        Text::script('PLG_SYSTEM_PROMETHEUSBLOQUEIO_PERDEU_A_POSSE');
        $this->documento->addScriptOptions('prometheus.bloqueio', [
            'url'       => Route::_(self::SINAL, false),
            'contexto'  => $this->tela->contexto(),
            'id'        => $this->tela->id,
            'intervalo' => self::INTERVALO_DO_SINAL_EM_SEGUNDOS * 1000,
        ]);
    }

    public function deOutraPessoa(): void
    {
        /** @var Posse $posse */
        $posse  = $this->tela->posse();
        $nome   = $this->escapar((string) Factory::getContainer()->get(UserFactoryInterface::class)
            ->loadUserById($posse->usuarioId)->name);
        $desde  = $this->data($posse->desde, 'PLG_SYSTEM_PROMETHEUSBLOQUEIO_DESDE_DESCONHECIDO');
        $titulo = Text::sprintf('PLG_SYSTEM_PROMETHEUSBLOQUEIO_FAIXA_EM_EDICAO_POR', $nome, $desde);

        $this->antesDaFicha(
            '<div class="alert alert-warning" role="status"><p><span class="icon-lock" aria-hidden="true"></span> '
            . '<strong>' . $titulo . '</strong> ' . Text::_('PLG_SYSTEM_PROMETHEUSBLOQUEIO_FAIXA_CONSULTA') . '</p>'
            . '<dl class="row mb-0">'
            . $this->item('PLG_SYSTEM_PROMETHEUSBLOQUEIO_COM', $nome)
            . $this->item('PLG_SYSTEM_PROMETHEUSBLOQUEIO_DESDE', $desde)
            . $this->item(
                'PLG_SYSTEM_PROMETHEUSBLOQUEIO_ULTIMO_SINAL',
                $this->data($posse->ultimoSinal, 'PLG_SYSTEM_PROMETHEUSBLOQUEIO_SEM_SINAL')
            )
            . '</dl>' . $this->tentarDeNovoNaJanela() . '</div>'
        );
        $this->barraDeQuemConsulta();
    }

    /**
     * Na janela (tmpl=component) não há barra: o Tentar de novo vai na faixa e reabre a mesma tela, na janela.
     */
    private function tentarDeNovoNaJanela(): string
    {
        $entrada = $this->app->getInput();

        if ($entrada->getCmd('tmpl', '') !== 'component') {
            return '';
        }

        $secao = $entrada->getCmd('secao', '');
        $url   = Route::_(
            $this->editar() . '&layout=' . $entrada->getCmd('layout', 'edit') . '&tmpl=component'
            . ($secao !== '' ? '&secao=' . $secao : ''),
            false
        );

        return '<p class="mb-0 mt-2"><a class="btn btn-primary btn-sm text-decoration-none" href="'
            . $this->escapar($url) . '">'
            . '<span class="icon-refresh" aria-hidden="true"></span> '
            . Text::_('PLG_SYSTEM_PROMETHEUSBLOQUEIO_TENTAR_DE_NOVO') . '</a></p>';
    }

    private function editar(): string
    {
        return 'index.php?option=' . $this->tela->opcao . '&task=' . $this->tela->ficha . '.edit&id=' . $this->tela->id;
    }

    private function barraDeQuemConsulta(): void
    {
        $barra = $this->documento->getToolbar();
        $barra->setItems([]);
        $barra->linkButton('tentar-de-novo', 'PLG_SYSTEM_PROMETHEUSBLOQUEIO_TENTAR_DE_NOVO')
            ->url(Route::_($this->editar(), false))
            ->icon('icon-refresh')
            ->buttonClass('btn btn-primary');

        if ($this->app->getIdentity()->authorise('prometheus.encerrar_bloqueio', 'com_prometheus_auditoria')) {
            $barra->linkButton('encerrar-bloqueio', 'PLG_SYSTEM_PROMETHEUSBLOQUEIO_ENCERRAR_BLOQUEIO')
                ->url(Route::_('index.php?option=com_prometheus_auditoria&view=bloqueios', false))
                ->icon('icon-unlock');
        }

        $barra->cancel($this->tela->ficha . '.cancel', 'JTOOLBAR_CLOSE');
    }

    private function antesDaFicha(string $html): void
    {
        $this->documento->setBuffer($html . $this->documento->getBuffer('component'), ['type' => 'component']);
    }

    private function item(string $rotulo, string $valor): string
    {
        return '<dt class="col-sm-3">' . Text::_($rotulo) . '</dt><dd class="col-sm-9">' . $valor . '</dd>';
    }

    private function data(?\DateTimeImmutable $data, string $semData): string
    {
        return $data === null
            ? Text::_($semData)
            : HTMLHelper::_('date', $data->format('Y-m-d H:i:s'), Text::_('DATE_FORMAT_LC5'));
    }

    private function escapar(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
    }
}
