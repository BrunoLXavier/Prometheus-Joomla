<?php

namespace Prometheus\Biblioteca\Joomla\Cotacao;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Session\Session;
use Prometheus\Biblioteca\Cotacao\CotacaoExterna;
use Prometheus\Biblioteca\Cotacao\CotacaoExternaFalhou;
use Prometheus\Biblioteca\Joomla\Adaptador\PtaxDoBancoCentral;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Joomla\Campo\FonteDosCampos;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Idioma;
use Prometheus\Biblioteca\Joomla\Campo\NumeroNoIdioma;
use Prometheus\Biblioteca\Valor\Moeda;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * "Buscar na PTAX" (RD-16, RD-17): o pedido do navegador (POST com token, pelo com_ajax) e a conferência de que a
 * busca vale. Só com a moeda base BRL e cotacao.ptax_ligada. Quem pede precisa poder gravar o registro do formulário
 * (core.edit ou core.create no componente dele) ou, nas Cotações, ter a ação cotacao.criar. A resposta traz a cotação
 * e o dia do boletim, ou o motivo da falha, sem o detalhe técnico, que vai ao log.
 */
final class BuscaDaPtax
{
    public const TAREFA = 'ptax';

    /** Fonte do cadastro de cotações. */
    private const CONFIGURACAO = Fontes::CONFIGURACAO;

    /** Motivo da falha da fonte (CotacaoExternaFalhou) => chave da mensagem da tela. */
    private const MENSAGEM_DA_FALHA = [
        CotacaoExternaFalhou::CONFIGURACAO      => 'LIB_PROMETHEUS_PTAX_ERRO_CONFIGURACAO',
        CotacaoExternaFalhou::RESPOSTA_INVALIDA => 'LIB_PROMETHEUS_PTAX_ERRO_RESPOSTA_INVALIDA',
        CotacaoExternaFalhou::TEMPO_ESGOTADO    => 'LIB_PROMETHEUS_PTAX_ERRO_TEMPO_ESGOTADO',
        CotacaoExternaFalhou::ERRO_HTTP         => 'LIB_PROMETHEUS_PTAX_ERRO_HTTP',
        CotacaoExternaFalhou::FORA_DO_AR        => 'LIB_PROMETHEUS_PTAX_ERRO_FORA_DO_AR',
    ];

    /** O "disponível" já calculado nesta requisição (PHP não guarda estado entre requisições). */
    private static ?bool $disponivelNaRequisicao = null;

    public function __construct(
        private readonly ParametrosDaPtax $parametros = new ParametrosDaPtax(),
        private readonly ?CotacaoExterna $externa = null
    ) {
    }

    /**
     * Se o botão "Buscar na PTAX" aparece: a base é BRL e a integração está ligada.
     */
    public function disponivel(?FonteDosCampos $fonte): bool
    {
        if ($fonte === null) {
            return false;
        }

        // Cada campo de dinheiro da tela pergunta de novo: a resposta vale pela requisição inteira.
        return self::$disponivelNaRequisicao ??= $this->parametros->ligada() && $this->baseEhReal($fonte);
    }

    /**
     * O mesmo que responder(), com a falha inesperada no log e como `erro`: o com_ajax responderia a exceção com
     * success false, que a página tomaria por sessão encerrada.
     *
     * @return  array<string, mixed>
     */
    public function responderSemExcecao(CMSApplicationInterface $app): array
    {
        try {
            return $this->responder($app);
        } catch (\Throwable $erro) {
            Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
            Log::add('ptax: ' . $erro::class . ': ' . $erro->getMessage(), Log::ERROR, 'prometheus');

            return ['erro' => Text::_('LIB_PROMETHEUS_PTAX_ERRO_FORA_DO_AR')];
        }
    }

    /**
     * @return  array<string, mixed>  `cotacao` (valor, valorNaTela, data, dataNaTela) ou `erro`, o texto para a tela.
     */
    public function responder(CMSApplicationInterface $app): array
    {
        Idioma::carregar();

        $entrada = $app->getInput();

        if ($entrada->getMethod() !== 'POST' || !Session::checkToken()) {
            return ['erro' => Text::_('JINVALID_TOKEN_NOTICE')];
        }

        $opcao = $entrada->getCmd('opcao', '');
        $moeda = strtoupper($entrada->getString('moeda', ''));
        $data  = $this->data($entrada->getString('data', ''));

        if (!$this->pode($app, $opcao)) {
            return ['erro' => Text::_('LIB_PROMETHEUS_PTAX_ERRO_ACESSO')];
        }

        if (!preg_match('/^[A-Z]{3}$/', $moeda) || $data === null) {
            return ['erro' => Text::_('LIB_PROMETHEUS_PTAX_ERRO_PEDIDO')];
        }

        return $this->buscar($moeda, $data);
    }

    /**
     * @return  array<string, mixed>
     */
    private function buscar(string $codigo, \DateTimeImmutable $data): array
    {
        $fonte = Fontes::dosCampos();

        if (!$this->disponivel($fonte)) {
            return ['erro' => Text::_('LIB_PROMETHEUS_PTAX_ERRO_INDISPONIVEL')];
        }

        try {
            $moeda = $fonte->moeda($codigo);

            if ($moeda->igual($fonte->moedaBase())) {
                return ['erro' => Text::_('LIB_PROMETHEUS_PTAX_ERRO_DA_BASE')];
            }

            $cotacao = $this->externa($this->parametros->url())->venda($moeda, $data);
        } catch (CotacaoExternaFalhou $erro) {
            $this->registrar($erro);

            $chave = self::MENSAGEM_DA_FALHA[$erro->motivo] ?? self::MENSAGEM_DA_FALHA[$erro::FORA_DO_AR];

            return ['erro' => Text::_($chave)];
        } catch (\DomainException) {
            return ['erro' => Text::_('LIB_PROMETHEUS_PTAX_ERRO_PEDIDO')];
        }

        if ($cotacao === null) {
            return ['erro' => Text::sprintf('LIB_PROMETHEUS_PTAX_ERRO_SEM_BOLETIM', $codigo)];
        }

        return ['cotacao' => [
            'valor'       => $cotacao->valor,
            'valorNaTela' => NumeroNoIdioma::paraTela($cotacao->valor, 0),
            'data'        => $cotacao->data->format('Y-m-d'),
            'dataNaTela'  => DataNaTela::paraTela($cotacao->data->format('Y-m-d')),
            'fonte'       => $cotacao->fonte,
        ]];
    }

    private function externa(string $url): CotacaoExterna
    {
        return $this->externa ?? new PtaxDoBancoCentral($url);
    }

    private function pode(CMSApplicationInterface $app, string $opcao): bool
    {
        $usuario = $app->getIdentity();

        if ($usuario === null || $usuario->guest) {
            return false;
        }

        if (preg_match('/^com_prometheus_[a-z0-9_]+$/', $opcao) !== 1) {
            return false;
        }

        // Nas Cotações, a ação cotacao.criar; nos outros cadastros, quem pode gravar o registro.
        if ($opcao === self::CONFIGURACAO) {
            return $usuario->authorise('prometheus.cotacao_criar', $opcao);
        }

        return $usuario->authorise('core.edit', $opcao) || $usuario->authorise('core.create', $opcao);
    }

    private function baseEhReal(FonteDosCampos $fonte): bool
    {
        try {
            return $fonte->moedaBase()->igual(new Moeda('BRL', 2));
        } catch (\DomainException) {
            return false;
        }
    }

    /**
     * @param   string  $texto  A data como o campo a mostra (DataNaTela), ou vazio para hoje (America/Sao_Paulo).
     */
    private function data(string $texto): ?\DateTimeImmutable
    {
        if (trim($texto) === '') {
            return new \DateTimeImmutable('today', new \DateTimeZone('America/Sao_Paulo'));
        }

        $dia = DataNaTela::paraBanco($texto);

        return $dia === null ? null : new \DateTimeImmutable($dia);
    }

    private function registrar(CotacaoExternaFalhou $erro): void
    {
        Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
        Log::add('ptax: ' . $erro->getMessage(), Log::WARNING, 'prometheus');
    }
}
