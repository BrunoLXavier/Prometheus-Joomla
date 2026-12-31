<?php

namespace Prometheus\Plugin\User\Senha\Extension;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O motivo do fim da sessão até a página de entrada. Vai num cookie, não na sessão: o sinal automático que acha o prazo
 * vencido corre junto com outros pedidos da mesma página, e a sessão de visitante criada por um deles substitui a do
 * outro no navegador; além disso, a resposta da Ajax consome a fila de mensagens. O cookie só diz qual prazo venceu;
 * quem o forjar só vê a mensagem. A leitura não o apaga, para que toda aba que volta à entrada mostre o motivo: ele se
 * apaga quando a pessoa entra de novo ou sai pelo menu (apagar()), ou vence em uma hora.
 */
final class MotivoDoFim
{
    private const COOKIE = 'prometheus_sessao_fim';

    public function __construct(private readonly CMSApplication $app)
    {
    }

    /**
     * @param   string  $fim  'dia' ou 'inatividade'.
     */
    public function gravar(string $fim): void
    {
        $this->cookie($fim, time() + 3600);
    }

    public function apagar(): void
    {
        if ($this->app->getInput()->cookie->getCmd(self::COOKIE, '') !== '') {
            $this->cookie('', 1);
        }
    }

    /**
     * Em toda página de entrada da administração aberta enquanto o cookie vale. Nem o pedido da Ajax nem o
     * redirecionamento que um fetch segue (o do keepalive vencido vai à página de entrada) a mostram, porque a resposta
     * deles consumiria a mensagem; nem as tarefas `login` e `logout`, que redirecionam e levariam a mensagem na fila
     * (a da entrada, para a sessão que entra). Outro POST de visitante (o Salvar de uma aba velha) desenha a entrada na
     * mesma resposta: o núcleo troca a opção pelo com_login, que descarta a tarefa, e o motivo aparece.
     *
     * @param   \Closure(): ?int  $horas  O limite do dia, lido só quando é ele o motivo.
     */
    public function mostrar(\Closure $horas): void
    {
        $entrada = $this->app->getInput();
        $fim     = $entrada->cookie->getCmd(self::COOKIE, '');
        $pagina  = !\in_array($entrada->getCmd('task', ''), ['login', 'logout'], true)
            && $entrada->server->getString('HTTP_SEC_FETCH_DEST', 'document') === 'document'
            && $entrada->getCmd('option', '') !== 'com_ajax';

        if (!$pagina || !\in_array($fim, ['dia', 'inatividade'], true)) {
            return;
        }

        $this->app->enqueueMessage($this->mensagem($fim, $horas), 'warning');
    }

    /**
     * Sem o limite do dia legível, o texto sem o número de horas.
     *
     * @param   \Closure(): ?int  $horas  O limite do dia.
     */
    private function mensagem(string $fim, \Closure $horas): string
    {
        if ($fim === 'inatividade') {
            $minutos = intdiv($this->app->getSession()->getExpire(), 60);

            return Text::plural('PLG_USER_PROMETHEUSSENHA_N_MINUTOS_SEM_USO', $minutos);
        }

        $limite = $horas();

        return $limite === null
            ? Text::_('PLG_USER_PROMETHEUSSENHA_LIMITE_DO_DIA_ENCERRADA')
            : Text::plural('PLG_USER_PROMETHEUSSENHA_N_HORAS_ENCERRADA', $limite);
    }

    private function cookie(string $fim, int $validade): void
    {
        $this->app->getInput()->cookie->set(self::COOKIE, $fim, [
            'expires'  => $validade,
            'path'     => $this->app->get('cookie_path') ?: '/',
            'domain'   => $this->app->get('cookie_domain', ''),
            'secure'   => $this->app->isHttpsForced() || Uri::getInstance()->isSsl(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
