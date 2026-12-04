<?php

namespace Prometheus\Plugin\User\Senha\Extension;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Event\User\BeforeSaveEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;
use Joomla\Session\SessionInterface;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Senha e sessão (RS-02, RS-03; especificação da entrega 1, plugins):
 * - recusa a senha nova que está entre as vazadas, e também quando a consulta não responde (falha fechada);
 * - encerra a sessão da administração que passa de sessao.horas_maximas desde a entrada. O limite não se renova com o
 *   uso: é a proteção contra o cookie roubado. A inatividade é o tempo de sessão nativo da Configuração Global.
 * O mínimo de 12 caracteres e o algoritmo da senha são os nativos do Joomla (Opções de Usuários, semente do pacote).
 * O plugin de sistema da ficha o carrega em toda requisição, para a conferência da sessão.
 */
final class Senha extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    private const REGRAS = 'com_prometheus_regras';

    /** O parâmetro do limite do dia, em horas (com_prometheus_regras). */
    private const HORAS_MAXIMAS = 'sessao.horas_maximas';

    /** Instante da entrada (timestamp Unix), na sessão de quem entrou. */
    private const ENTRADA = 'prometheus.sessao.entrada';

    /** Marca na sessão: a falta do parâmetro já foi para o log nesta sessão. */
    private const FALHA_REGISTRADA = 'prometheus.sessao.falha_registrada';

    protected $autoloadLanguage = true;

    /**
     * @return  array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onUserBeforeSave' => 'conferirSenha',
            'onUserAfterLogin' => 'marcarEntrada',
            'onAfterRoute'     => 'conferirSessao',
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
            $this->registrarNoLog($erro);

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
            $app->getSession()->set(self::ENTRADA, time());
        }
    }

    /**
     * A sessão aberta antes de o plugin existir começa a contar agora. Sem o parâmetro, a sessão segue e a falha vai
     * para o log: encerrar a cada requisição impediria até o Administrador de entrar para corrigir.
     */
    public function conferirSessao(): void
    {
        $app     = $this->getApplication();
        $usuario = (int) $app->getIdentity()?->id;

        if (!$app instanceof CMSApplication || !$app->isClient('administrator') || $usuario === 0) {
            return;
        }

        $sessao  = $app->getSession();
        $entrada = (int) $sessao->get(self::ENTRADA, 0);

        if ($entrada === 0) {
            $sessao->set(self::ENTRADA, time());

            return;
        }

        $horas = $this->horasMaximas($sessao);

        if ($horas === null || time() - $entrada < $horas * 3600) {
            return;
        }

        $app->logout($usuario);
        $app->enqueueMessage(Text::plural('PLG_USER_PROMETHEUSSENHA_N_HORAS_ENCERRADA', $horas), 'warning');
        $app->redirect(Route::_('index.php', false));
    }

    /**
     * A falha vai para o log uma vez por sessão, não a cada requisição.
     */
    private function horasMaximas(SessionInterface $sessao): ?int
    {
        try {
            $regras = $this->getApplication()->bootComponent(self::REGRAS);

            if (!$regras instanceof RegrasService) {
                throw new \RuntimeException(self::REGRAS);
            }

            $horas = (int) $regras->valor(self::HORAS_MAXIMAS);

            return $horas > 0 ? $horas : throw new \DomainException(self::HORAS_MAXIMAS);
        } catch (\Throwable $erro) {
            if (!$sessao->get(self::FALHA_REGISTRADA, false)) {
                $sessao->set(self::FALHA_REGISTRADA, true);
                $this->registrarNoLog($erro);
            }

            return null;
        }
    }

    private function registrarNoLog(\Throwable $erro): void
    {
        Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
        Log::add('senha: ' . $erro::class . ': ' . $erro->getMessage(), Log::ERROR, 'prometheus');
    }
}
