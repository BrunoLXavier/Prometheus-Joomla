<?php

namespace Prometheus\Plugin\User\Senha\Extension;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os dois prazos da sessão da administração (RS-03): o limite do dia (sessao.horas_maximas desde a entrada, que nada
 * renova: é a proteção contra o cookie roubado) e a inatividade, contada aqui do último uso, com o tempo de sessão da
 * Configuração Global. A sessão nativa continua como teto técnico, mas o keepalive das telas de edição a renova; por
 * isso o último uso é o do plugin, e os sinais que não são uso (o keepalive, o sinal de vida do bloqueio e a consulta
 * dos prazos) não o renovam. Vencido um dos prazos, a sessão termina no servidor.
 */
final class TempoDaSessao
{
    private const REGRAS = 'com_prometheus_regras';

    private const HORAS_MAXIMAS = 'sessao.horas_maximas';

    private const MINUTOS_AVISO = 'sessao.minutos_aviso';

    /** Instante da entrada (timestamp Unix), na sessão de quem entrou. */
    private const ENTRADA = 'prometheus.sessao.entrada';

    /** Instante do último uso (timestamp Unix): a requisição de quem usa o sistema, não os sinais automáticos. */
    private const ULTIMO_USO = 'prometheus.sessao.ultimo_uso';

    /** Marca na sessão: a falta de um parâmetro já foi para o log nesta sessão. */
    private const FALHA_REGISTRADA = 'prometheus.sessao.falha_registrada';

    /** O plugin da Ajax que responde o aviso (consulta dos prazos e "Continuar conectado"). */
    public const PLUGIN_DO_AVISO = 'prometheussenha';

    /** Opção da saída que encerra pelo prazo: o motivo fica para a entrada (Senha::aoSair()). */
    public const FIM_PELO_PRAZO = 'prometheus_fim_pelo_prazo';

    /** Sinal de vida do bloqueio de edição (plg_system_prometheusbloqueio). */
    private const SINAL_DO_BLOQUEIO = 'prometheusbloqueio';

    public function __construct(private readonly CMSApplication $app)
    {
    }

    public function marcarEntrada(): void
    {
        $this->app->getSession()->set(self::ENTRADA, time());
        $this->app->getSession()->set(self::ULTIMO_USO, time());
    }

    /**
     * A cada requisição da administração, sem exceção: também o pedido do aviso passa pela conferência, e só não conta
     * como uso por ela (o `uso` e o "Continuar conectado" renovam a inatividade no responder()). A sessão aberta
     * antes de o plugin contar começa a contar agora.
     */
    public function conferir(): void
    {
        $usuario = (int) $this->app->getIdentity()?->id;

        if (!$this->app->isClient('administrator')) {
            return;
        }

        if ($usuario === 0) {
            (new MotivoDoFim($this->app))->mostrar(fn () => $this->parametro(self::HORAS_MAXIMAS));

            return;
        }

        if ((int) $this->app->getSession()->get(self::ENTRADA, 0) === 0) {
            $this->marcarEntrada();

            return;
        }

        $fim = $this->fim();

        if ($fim !== null) {
            $this->encerrar($usuario, $fim);

            return;
        }

        if (!$this->sinalSemUso()) {
            $this->app->getSession()->set(self::ULTIMO_USO, time());
        }
    }

    /**
     * Resposta do aviso: os prazos e, em "Continuar conectado" e em "uso" (digitar numa tela; POST com o token), a
     * renovação da inatividade, só se a sessão ainda vale. O limite do dia não muda. A sessão vencida já terminou na
     * conferência (conferir()): o pedido chega aqui só com a sessão valendo. O token recusado volta como `erro`, não
     * como exceção: no formato json, o com_ajax responde toda exceção com success false, que o navegador guarda para
     * quem não é mais usuário.
     *
     * @return  array<string, mixed>
     */
    public function responder(string $tarefa): array
    {
        if (\in_array($tarefa, ['continuarConectado', 'uso'], true)) {
            if ($this->app->getInput()->getMethod() !== 'POST' || !Session::checkToken()) {
                return ['erro' => Text::_('JINVALID_TOKEN_NOTICE')];
            }

            $this->app->getSession()->set(self::ULTIMO_USO, time());
        }

        return $this->prazos();
    }

    /**
     * Os prazos para o aviso no navegador, em milissegundos, com o relógio do servidor para corrigir o do navegador.
     *
     * @return  array<string, mixed>
     */
    public function prazos(): array
    {
        $sessao  = $this->app->getSession();
        $horas   = $this->parametro(self::HORAS_MAXIMAS);
        $entrada = (int) $sessao->get(self::ENTRADA, time());

        return [
            'encerrada'   => $this->fim() !== null,
            'agora'       => time() * 1000,
            'ultimoUso'   => $this->ultimoUso() * 1000,
            'inatividade' => $sessao->getExpire() * 1000,
            'fimDoDia'    => $horas === null ? null : ($entrada + $horas * 3600) * 1000,
        ];
    }

    /**
     * Os prazos e o que o script do aviso precisa para pedir de novo e para mostrar o aviso.
     *
     * @return  array<string, mixed>
     */
    public function opcoesDoAviso(): array
    {
        $usuario = $this->app->getIdentity();
        $aviso   = $this->parametro(self::MINUTOS_AVISO);

        return $this->prazos() + [
            'usuario' => (int) $usuario?->id,
            'horas'   => $this->parametro(self::HORAS_MAXIMAS),
            'aviso'   => $aviso === null ? null : $aviso * 60000,
            'fuso'    => (string) $usuario?->getParam('timezone', $this->app->get('offset', 'UTC')),
            'token'   => Session::getFormToken(),
            'pedido'  => Route::_(
                'index.php?option=com_ajax&group=user&plugin=' . self::PLUGIN_DO_AVISO . '&format=json',
                false
            ),
            'entrada' => Route::_('index.php', false),
        ];
    }

    /**
     * @return  ?string  'dia' ou 'inatividade', o prazo vencido; null com a sessão valendo.
     */
    private function fim(): ?string
    {
        $horas   = $this->parametro(self::HORAS_MAXIMAS);
        $entrada = (int) $this->app->getSession()->get(self::ENTRADA, time());

        if ($horas !== null && time() - $entrada >= $horas * 3600) {
            return 'dia';
        }

        return time() - $this->ultimoUso() >= $this->app->getSession()->getExpire() ? 'inatividade' : null;
    }

    private function ultimoUso(): int
    {
        $sessao = $this->app->getSession();

        if ((int) $sessao->get(self::ULTIMO_USO, 0) === 0) {
            $sessao->set(self::ULTIMO_USO, time());
        }

        return (int) $sessao->get(self::ULTIMO_USO);
    }

    /**
     * O motivo segue para a página de entrada (MotivoDoFim), também quando quem achou o prazo vencido foi um sinal
     * automático, que não redireciona.
     */
    private function encerrar(int $usuario, string $fim): void
    {
        $this->app->logout($usuario, [self::FIM_PELO_PRAZO => true]);
        (new MotivoDoFim($this->app))->gravar($fim);

        if (!$this->sinalSemUso()) {
            $this->app->redirect(Route::_('index.php', false));
        }
    }

    /**
     * O keepalive nativo (com_ajax sem plugin, módulo nem template), o sinal de vida do bloqueio e o pedido do aviso.
     */
    private function sinalSemUso(): bool
    {
        $entrada = $this->app->getInput();

        if ($entrada->getCmd('option', '') !== 'com_ajax') {
            return false;
        }

        $semAlvo = $entrada->getCmd('plugin', '') === '' && $entrada->getCmd('module', '') === ''
            && $entrada->getCmd('template', '') === '';

        return $semAlvo || $this->ajaxDe(self::SINAL_DO_BLOQUEIO) || $this->ajaxDe(self::PLUGIN_DO_AVISO);
    }

    /**
     * No com_ajax, módulo e template vêm antes do plugin: com um deles no pedido, o plugin não é quem responde.
     */
    private function ajaxDe(string $plugin): bool
    {
        $entrada = $this->app->getInput();

        return $entrada->getCmd('module', '') === '' && $entrada->getCmd('template', '') === ''
            && strtolower($entrada->getCmd('plugin', '')) === $plugin;
    }

    /**
     * Sem o parâmetro, o prazo dele não vale e a sessão segue: encerrar a cada requisição impediria até o
     * Administrador de entrar para corrigir. A falha vai para o log uma vez por sessão, não a cada requisição.
     */
    private function parametro(string $codigo): ?int
    {
        $sessao = $this->app->getSession();

        try {
            $regras = $this->app->bootComponent(self::REGRAS);

            if (!$regras instanceof RegrasService) {
                throw new \RuntimeException(self::REGRAS);
            }

            $valor = (int) $regras->valor($codigo);

            return $valor > 0 ? $valor : throw new \DomainException($codigo);
        } catch (\Throwable $erro) {
            if (!$sessao->get(self::FALHA_REGISTRADA, false)) {
                $sessao->set(self::FALHA_REGISTRADA, true);
                RegistroNoLog::erro($erro);
            }

            return null;
        }
    }
}
