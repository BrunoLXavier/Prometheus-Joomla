<?php

namespace Prometheus\Plugin\User\Senha\Extension;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Event\Plugin\AjaxEvent;
use Joomla\CMS\Event\User\AfterLogoutEvent;
use Joomla\CMS\Event\User\BeforeSaveEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Senha e sessão (RS-02, RS-03; especificação da entrega 1, plugins):
 * - recusa a senha nova que está entre as vazadas, e também quando a consulta não responde (falha fechada);
 * - encerra a sessão da administração pelo limite do dia ou pela inatividade (TempoDaSessao), publica os prazos para o
 *   aviso do template e responde o "Continuar conectado".
 * O mínimo de 12 caracteres e o algoritmo da senha são os nativos do Joomla (Opções de Usuários, semente do pacote).
 * O plugin de sistema da ficha o carrega em toda requisição, para a conferência da sessão.
 */
final class Senha extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    protected $autoloadLanguage = true;

    /**
     * @return  array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onUserBeforeSave'      => 'conferirSenha',
            'onUserAfterLogin'      => 'marcarEntrada',
            'onUserAfterLogout'     => 'aoSair',
            'onAfterRoute'          => 'conferirSessao',
            'onBeforeCompileHead'   => 'publicarPrazos',
            'onAjaxPrometheussenha' => 'responderAoAviso',
        ];
    }

    /**
     * Só quando há senha nova. A exceção chega a quem grava como o motivo da recusa (User::save()).
     *
     * @throws  \RuntimeException  Senha vazada ou consulta sem resposta.
     */
    public function conferirSenha(BeforeSaveEvent $event): void
    {
        $senha = (string) ($event->getData()['password_clear'] ?? '');

        if ($senha === '') {
            return;
        }

        try {
            $vazada = (new SenhasVazadas())->vazada($senha);
        } catch (\RuntimeException $erro) {
            RegistroNoLog::erro($erro);

            throw new \RuntimeException(Text::_('PLG_USER_PROMETHEUSSENHA_CONSULTA_FALHOU'), 0, $erro);
        }

        if ($vazada) {
            throw new \RuntimeException(Text::_('PLG_USER_PROMETHEUSSENHA_SENHA_VAZADA'));
        }
    }

    public function marcarEntrada(): void
    {
        $app = $this->getApplication();

        if ($app instanceof CMSApplication) {
            (new TempoDaSessao($app))->marcarEntrada();
        }

        if ($app instanceof CMSApplication && $app->isClient('administrator')) {
            (new MotivoDoFim($app))->apagar();
        }
    }

    /**
     * Quem sai pelo menu não vê na entrada o motivo de um fim anterior. O fim pelo prazo (TempoDaSessao::encerrar())
     * também passa por aqui e grava o motivo logo depois.
     */
    public function aoSair(AfterLogoutEvent $event): void
    {
        $app = $this->getApplication();

        if (
            $app instanceof CMSApplication && $app->isClient('administrator')
            && !isset($event->getOptions()[TempoDaSessao::FIM_PELO_PRAZO])
        ) {
            (new MotivoDoFim($app))->apagar();
        }
    }

    public function conferirSessao(): void
    {
        $app = $this->getApplication();

        if ($app instanceof CMSApplication) {
            (new TempoDaSessao($app))->conferir();
        }
    }

    /**
     * Os prazos da sessão para o aviso do template (tpl_prometheus_admin), em toda página da administração de quem
     * entrou: a cada resposta, o navegador recebe a contagem do servidor.
     */
    public function publicarPrazos(): void
    {
        $app     = $this->getApplication();
        $usuario = (int) $app->getIdentity()?->id;

        if (!$app instanceof CMSApplication || !$app->isClient('administrator') || $usuario === 0) {
            return;
        }

        $documento = $app->getDocument();

        if ($documento instanceof HtmlDocument) {
            $documento->addScriptOptions('prometheus.sessao', (new TempoDaSessao($app))->opcoesDoAviso());
        }
    }

    /**
     * index.php?option=com_ajax&group=user&plugin=prometheussenha&format=json&tarefa=prazos|continuarConectado|uso.
     * Quem não entrou não chega aqui: o com_ajax da administração recusa o visitante, com success false. A falha do
     * plugin volta como `erro`, para que o navegador não a tome por sessão encerrada.
     */
    public function responderAoAviso(AjaxEvent $event): void
    {
        $app = $this->getApplication();

        if ($app instanceof CMSApplication && $app->isClient('administrator')) {
            try {
                $resposta = (new TempoDaSessao($app))->responder($app->getInput()->getCmd('tarefa', ''));
            } catch (\Throwable $erro) {
                RegistroNoLog::erro($erro);
                $resposta = ['erro' => Text::_('PLG_USER_PROMETHEUSSENHA_AVISO_FALHOU')];
            }

            $event->addResult($resposta);
        }
    }
}
