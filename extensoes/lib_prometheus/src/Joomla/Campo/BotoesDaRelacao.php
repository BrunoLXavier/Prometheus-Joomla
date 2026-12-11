<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\User\User;
use Prometheus\Biblioteca\Joomla\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O "Consultar" e o "Novo" do campo de relação (RelacaoField) e o que o script deles (lib_prometheus.relacao) precisa:
 * o endereço da leitura do escolhido (visão leitura do dono, sem check-out) e o do cadastro novo (tarefa <entidade>.add
 * do dono com relacao=1, que o ControladorDeFicha leva até a gravação e troca, salvo, pela leitura que devolve o
 * registro ao campo). Consultar pede core.manage no dono; Novo, core.create: o dono confere as duas de novo. Consultar
 * aparece com um escolhido; Novo, quando a busca não acha (o script mostra e esconde os dois).
 */
final class BotoesDaRelacao
{
    private const TEXTOS = ['LIB_PROMETHEUS_RELACAO_SALVAR', 'LIB_PROMETHEUS_RELACAO_CANCELAR'];

    /** Ação => [texto, dica], por extenso para o verificar-idiomas achar as chaves. */
    private const ROTULOS = [
        'consultar' => ['LIB_PROMETHEUS_RELACAO_CONSULTAR', 'LIB_PROMETHEUS_RELACAO_CONSULTAR_DICA'],
        'novo'      => ['LIB_PROMETHEUS_RELACAO_NOVO', 'LIB_PROMETHEUS_RELACAO_NOVO_DICA'],
    ];

    /**
     * @param   string  $componente  O componente dono do cadastro.
     * @param   string  $entidade    A ficha do cadastro no dono.
     * @param   bool    $escolhido   Se o campo já vem com um registro escolhido.
     */
    public function __construct(
        private readonly string $componente,
        private readonly string $entidade,
        private readonly bool $escolhido
    ) {
    }

    /**
     * @param   string  $campo      O HTML do campo de busca.
     * @param   bool    $consultar  Se o campo oferece o Consultar.
     * @param   bool    $novo       Se o campo oferece o Novo (não em campo só de leitura).
     *
     * @return  string  O campo com os botões que quem vê pode usar.
     */
    public function em(string $campo, bool $consultar, bool $novo, ?User $quem): string
    {
        $consultar = $consultar && $quem?->authorise('core.manage', $this->componente);
        $novo      = $novo && $quem?->authorise('core.create', $this->componente);
        $app       = Factory::getApplication();

        if ((!$consultar && !$novo) || !$app instanceof CMSWebApplicationInterface) {
            return $campo;
        }

        Idioma::carregar();
        $ativos = $app->getDocument()->getWebAssetManager();
        $ativos->getRegistry()->addExtensionRegistryFile('lib_prometheus');
        $ativos->useScript('lib_prometheus.relacao');

        foreach (self::TEXTOS as $chave) {
            Text::script($chave);
        }

        $botoes = ($consultar ? $this->botao('consultar', $this->leitura(), !$this->escolhido) : '')
            . ($novo ? $this->botao('novo', $this->cadastroNovo(), true) : '');

        // Acima do campo: abaixo, a lista aberta da busca ("sem resultado") cobriria o Novo.
        return '<div data-prometheus-relacao data-prometheus-relacao-entidade="' . $this->entidade . '">'
            . '<div class="d-flex flex-wrap justify-content-end gap-2 mb-1">' . $botoes . '</div>' . $campo . '</div>';
    }

    private function botao(string $acao, string $url, bool $escondido): string
    {
        [$texto, $dica] = self::ROTULOS[$acao];

        return '<button type="button" class="btn btn-sm btn-outline-secondary' . ($escondido ? ' d-none' : '')
            . '" data-prometheus-relacao-acao="' . $acao
            . '" data-prometheus-relacao-url="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"'
            . ' title="' . htmlspecialchars(Text::_($dica), ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars(Text::_($texto), ENT_QUOTES, 'UTF-8') . '</button>';
    }

    /**
     * @return  string  A leitura do escolhido, com ID no lugar do id, que o script troca.
     */
    private function leitura(): string
    {
        return Route::_(
            'index.php?option=' . $this->componente . '&view=leitura&ficha=' . $this->entidade
            . '&tmpl=component&id=ID',
            false
        );
    }

    private function cadastroNovo(): string
    {
        return Route::_(
            'index.php?option=' . $this->componente . '&task=' . $this->entidade . '.add&tmpl=component&relacao=1',
            false
        );
    }
}
