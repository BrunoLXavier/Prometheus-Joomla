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

    /** Cookie com o prazo que venceu ('dia' ou 'inatividade'), para a mensagem na página de entrada. */
    private const MOTIVO_DO_FIM = 'prometheus_sessao_fim';

    /** Marca na sessão: a falta de um parâmetro já foi para o log nesta sessão. */
    private const FALHA_REGISTRADA = 'prometheus.sessao.falha_registrada';

    /** O plugin da Ajax que responde o aviso (consulta dos prazos e "Continuar conectado"). */
    public const PLUGIN_DO_AVISO = 'prometheussenha';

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
     * A cada requisição da administração. A sessão aberta antes de o plugin contar começa a contar agora. O pedido do
     * aviso confere a sessão na resposta, sem encerrá-la aqui: quem a encerra, com a mensagem, é a página que o aviso
     * abre ao vencer.
     */
    public function conferir(): void
    {
        $usuario = (int) $this->app->getIdentity()?->id;

        if (!$this->app->isClient('administrator') || $this->ajaxDe(self::PLUGIN_DO_AVISO)) {
            return;
        }

        if ($usuario === 0) {
            $this->mostrarMotivoDoFim();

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
     * Resposta do aviso: os prazos e, em "Continuar conectado" (POST com o token), a renovação da inatividade, só
     * se a sessão ainda vale. O limite do dia não muda. Quem encerra a sessão vencida é a página que o aviso abre.
     *
     * @return  array<string, mixed>
     *
     * @throws  \RuntimeException  "Continuar conectado" sem POST ou sem o token.
     */
    public function responder(string $tarefa): array
    {
        if ($tarefa === 'continuarConectado') {
            if ($this->app->getInput()->getMethod() !== 'POST' || !Session::checkToken()) {
                throw new \RuntimeException(Text::_('JINVALID_TOKEN_NOTICE'), 403);
            }

            if ($this->fim() === null) {
                $this->app->getSession()->set(self::ULTIMO_USO, time());
            }
        }

        $fim = $this->fim();

        // A página que o aviso abre ao vencer leva o motivo, mesmo se um sinal automático encerrar a sessão antes dela.
        if ($fim !== null) {
            $this->cookieDoMotivo($fim, time() + 3600);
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
     * O motivo vai num cookie, não na sessão: o sinal automático que acha o prazo vencido corre junto com outros
     * pedidos da mesma página, e a sessão de visitante criada por um deles substitui a do outro no navegador. O cookie
     * só diz qual prazo venceu; quem o forjar só vê a mensagem.
     */
    private function encerrar(int $usuario, string $fim): void
    {
        $this->app->logout($usuario);
        $this->cookieDoMotivo($fim, time() + 3600);

        if (!$this->sinalSemUso()) {
            $this->app->redirect(Route::_('index.php', false));
        }
    }

    /**
     * Na primeira página aberta depois do fim. Nem o pedido da Ajax nem o redirecionamento que um fetch segue (o do
     * keepalive vencido vai à página de entrada) a mostram, porque a resposta deles consumiria a mensagem.
     */
    private function mostrarMotivoDoFim(): void
    {
        $entrada = $this->app->getInput();
        $fim     = $entrada->cookie->getCmd(self::MOTIVO_DO_FIM, '');
        $pagina  = $entrada->server->getString('HTTP_SEC_FETCH_DEST', 'document') === 'document'
            && $entrada->getCmd('option', '') !== 'com_ajax';

        if (!$pagina || !\in_array($fim, ['dia', 'inatividade'], true)) {
            return;
        }

        $this->cookieDoMotivo('', 1);
        $minutos  = intdiv($this->app->getSession()->getExpire(), 60);
        $mensagem = $fim === 'dia'
            ? Text::plural('PLG_USER_PROMETHEUSSENHA_N_HORAS_ENCERRADA', (int) $this->parametro(self::HORAS_MAXIMAS))
            : Text::plural('PLG_USER_PROMETHEUSSENHA_N_MINUTOS_SEM_USO', $minutos);
        $this->app->enqueueMessage($mensagem, 'warning');
    }

    private function cookieDoMotivo(string $fim, int $validade): void
    {
        $this->app->getInput()->cookie->set(self::MOTIVO_DO_FIM, $fim, [
            'expires'  => $validade,
            'path'     => $this->app->get('cookie_path') ?: '/',
            'domain'   => $this->app->get('cookie_domain', ''),
            'secure'   => $this->app->isHttpsForced(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /**
     * O keepalive nativo (com_ajax sem plugin, módulo nem template) e o sinal de vida do bloqueio.
     */
    private function sinalSemUso(): bool
    {
        $entrada = $this->app->getInput();

        if ($entrada->getCmd('option', '') !== 'com_ajax') {
            return false;
        }

        $semAlvo = $entrada->getCmd('plugin', '') === '' && $entrada->getCmd('module', '') === ''
            && $entrada->getCmd('template', '') === '';

        return $semAlvo || $this->ajaxDe(self::SINAL_DO_BLOQUEIO);
    }

    private function ajaxDe(string $plugin): bool
    {
        $entrada = $this->app->getInput();

        return $entrada->getCmd('option', '') === 'com_ajax' && strtolower($entrada->getCmd('plugin', '')) === $plugin;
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
