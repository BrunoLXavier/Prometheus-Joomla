<?php

namespace Prometheus\Component\Termos\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Termos\Administrator\Aplicacao\TermosEmEdicao;
use Prometheus\Component\Termos\Administrator\Dominio\ArquivoRecusado;
use Prometheus\Component\Termos\Administrator\Dominio\Idioma;
use Prometheus\Component\Termos\Administrator\Dominio\PlanoDeImportacao;
use Prometheus\Component\Termos\Administrator\Dominio\TermoDoDicionario;
use Prometheus\Component\Termos\Administrator\Extension\TermosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Importar e exportar o dicionário (RF-I18N-005). Importar tem dois passos: a prévia lê e confere o arquivo enviado e
 * guarda na sessão só os termos já conferidos (o arquivo não fica no servidor); aplicar grava a partir deles. Exportar
 * entrega o zip para virar PR. Cada tarefa confere o token e a sua ação.
 */
class ImportacaoController extends BaseController
{
    /**
     * Ver TermosComponent::OPCAO.
     *
     * @var string
     */
    protected $option = TermosComponent::OPCAO;

    /**
     * Como no FormController do núcleo: a administração é uma aplicação web (sessão e cabeçalhos).
     *
     * @var CMSWebApplicationInterface
     */
    protected $app;

    /**
     * Onde a prévia fica na sessão entre os dois passos.
     */
    public const ESTADO = 'com_prometheus_termos.importacao';

    public function previa(): void
    {
        $this->exigir('prometheus.importar');
        $this->app->setUserState(self::ESTADO, null);

        $envio = (array) ($this->input->files->get('jform', [], 'raw')['arquivo'] ?? []);

        try {
            $termos = $this->componente()->lerArquivoEnviado($envio);
            $plano  = $this->componente()->importarDicionario()->previa($termos, (int) $this->app->getIdentity()->id);
        } catch (ArquivoRecusado | TermosEmEdicao $e) {
            $this->recusar($e);

            return;
        }

        $this->app->setUserState(self::ESTADO, [
            'termos' => array_map(fn (TermoDoDicionario $t) => $t->paraArray(), $termos),
            'resumo' => self::resumo($plano),
        ]);
    }

    public function aplicar(): void
    {
        $this->exigir('prometheus.importar');

        $guardado = (array) $this->app->getUserState(self::ESTADO, []);
        $this->app->setUserState(self::ESTADO, null);

        if (empty($guardado['termos'])) {
            $this->setMessage(Text::_('COM_PROMETHEUS_TERMOS_IMPORTACAO_SEM_PREVIA'), 'warning');

            return;
        }

        $termos  = array_map([TermoDoDicionario::class, 'deArray'], (array) $guardado['termos']);
        $usuario = (int) $this->app->getIdentity()->id;

        try {
            $plano = $this->componente()->importarDicionario()->aplicar($termos, $usuario);
        } catch (ArquivoRecusado | TermosEmEdicao $e) {
            $this->recusar($e);

            return;
        }

        $this->setMessage(Text::sprintf(
            'COM_PROMETHEUS_TERMOS_IMPORTACAO_APLICADA',
            Text::plural('COM_PROMETHEUS_TERMOS_N_TERMOS_NOVOS', \count($plano->novos)),
            Text::plural('COM_PROMETHEUS_TERMOS_N_SINONIMOS_ACRESCENTADOS', $plano->quantosSinonimos())
        ));
    }

    public function cancelar(): void
    {
        $this->exigir('prometheus.importar');
        $this->app->setUserState(self::ESTADO, null);
    }

    public function exportar(): void
    {
        $this->exigir('prometheus.exportar');

        $pedido = (array) ($this->input->post->get('jform', [], 'array')['exportar'] ?? []);
        $zip    = $this->componente()->exportar(
            \in_array('dicionario', $pedido, true),
            \in_array('sobreposicoes', $pedido, true)
        );

        if ($zip === null) {
            $this->setMessage(Text::_('COM_PROMETHEUS_TERMOS_EXPORTACAO_VAZIA'), 'warning');

            return;
        }

        $this->app->setHeader('Content-Type', 'application/zip', true);
        $this->app->setHeader('Content-Disposition', 'attachment; filename="prometheus-termos.zip"', true);
        $this->app->setHeader('Content-Length', (string) filesize($zip), true);
        $this->app->setHeader('X-Content-Type-Options', 'nosniff', true);
        $this->app->sendHeaders();
        readfile($zip);
        unlink($zip);
        $this->app->close();
    }

    /**
     * Token, a ação pedida e, depois, a volta à página de importar e exportar.
     */
    private function exigir(string $acao): void
    {
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise($acao, $this->option)) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=importacao', false));
    }

    /**
     * Nada foi gravado: a mensagem diz por que, um problema por linha.
     */
    private function recusar(ArquivoRecusado|TermosEmEdicao $e): void
    {
        $problemas = $e instanceof TermosEmEdicao ? MensagemDoTermo::emEdicao($e) : MensagemDoTermo::doArquivo($e);
        $linhas    = implode('<br>', $problemas);
        $this->setMessage(Text::_('COM_PROMETHEUS_TERMOS_IMPORTACAO_RECUSADA') . '<br>' . $linhas, 'error');
    }

    /**
     * @return  array{novos: array<string, string>, sinonimos: array<string, string>, mantidos: int}  Para a tela: os
     *          termos novos (código => termo), os sinônimos acrescentados (código => "pt-BR: a, b") e quantos ficam.
     */
    private static function resumo(PlanoDeImportacao $plano): array
    {
        $novos     = [];
        $sinonimos = [];

        foreach ($plano->novos as $termo) {
            $novos[$termo->codigo] = $termo->termo(Idioma::PT_BR);
        }

        foreach ($plano->acrescimos as $codigo => $ganhos) {
            $partes = [];

            foreach ($ganhos->todos() as $idioma => $lista) {
                if ($lista !== []) {
                    $partes[] = $idioma . ': ' . implode(', ', $lista);
                }
            }

            $sinonimos[$codigo] = implode('; ', $partes);
        }

        return ['novos' => $novos, 'sinonimos' => $sinonimos, 'mantidos' => $plano->mantidos];
    }

    private function componente(): TermosComponent
    {
        /** @var TermosComponent $componente */
        $componente = $this->app->bootComponent($this->option);

        return $componente;
    }
}
