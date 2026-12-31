<?php

namespace Prometheus\Component\Contatos\Site\Controller;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\Utilities\IpHelper;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Component\Contatos\Administrator\Aplicacao\PedidoDeConfirmacao;
use Prometheus\Component\Contatos\Administrator\Aplicacao\ResultadoDaConfirmacao;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * "Confirmar o pedido" da página pública do pedido de privacidade (RS-21). Sem o token do formulário, recusa como o
 * núcleo. Toda recusa volta com a mesma mensagem, e a do limite com o dia e a hora para tentar de novo. Na recusa, o
 * e-mail digitado volta à página pelo estado do usuário, e o código pela URL, como veio no link do e-mail: o código
 * não fica na sessão. Nenhum dos dois vai para o log.
 */
class ConfirmacaoController extends BaseController
{
    /**
     * Ver ContatosComponent::OPCAO.
     *
     * @var string
     */
    protected $option = ContatosComponent::OPCAO;

    /** Tamanho da coluna email do #__privacy_requests e um teto folgado para o código (o do núcleo tem 32). */
    private const EMAIL_MAXIMO  = 100;
    private const CODIGO_MAXIMO = 64;

    public function confirmar(): void
    {
        $this->checkToken();

        $dados     = $this->input->post->get('jform', [], 'array');
        $email     = mb_substr(trim(self::texto($dados, 'email')), 0, self::EMAIL_MAXIMO);
        $codigo    = (string) preg_replace('/[^A-Za-z0-9]/', '', self::texto($dados, 'codigo'));
        $codigo    = substr($codigo, 0, self::CODIGO_MAXIMO);
        $resultado = $this->executar($email, $codigo);
        $estado    = ContatosComponent::ESTADO_DA_CONFIRMACAO;

        $digitado  = $resultado->confirmado ? null : ['email' => $email];
        $visao     = '&view=' . ContatosComponent::VISAO_DA_CONFIRMACAO;
        $volta     = $resultado->confirmado || $codigo === '' ? '' : '&codigo=' . $codigo;
        $app       = $this->app;

        if ($app instanceof CMSWebApplicationInterface) {
            $app->setUserState($estado . '.confirmado', $resultado->confirmado ? true : null);
            $app->setUserState($estado . '.digitado', $digitado);
            $app->setUserState($estado . '.libera_em', $resultado->liberaEm?->format('Y-m-d H:i:s'));
        }

        $this->setRedirect(
            Route::_('index.php?option=' . $this->option . $visao . $volta, false),
            ...$this->mensagem($resultado)
        );
    }

    /**
     * Falha inesperada (banco, parâmetro sem vigência) também é recusa para quem pede; o log leva só a classe do erro.
     */
    private function executar(string $email, string $codigo): ResultadoDaConfirmacao
    {
        $contatos = $this->app->bootComponent(ContatosComponent::OPCAO);
        $usuario  = (int) $this->app->getIdentity()?->id;

        try {
            if (!$contatos instanceof ContatosComponent) {
                throw new \RuntimeException(ContatosComponent::OPCAO);
            }

            return $contatos->casos()->confirmarPedidoDePrivacidade()->executar(
                new PedidoDeConfirmacao($email, $codigo, (string) IpHelper::getIp(), $usuario)
            );
        } catch (\Throwable $erro) {
            Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
            Log::add('privacidade: confirmação recusada por falha: ' . $erro::class, Log::ERROR, 'prometheus');

            return ResultadoDaConfirmacao::recusado();
        }
    }

    /**
     * @param   array<mixed>  $dados  O jform do POST.
     */
    private static function texto(array $dados, string $campo): string
    {
        return \is_string($dados[$campo] ?? null) ? $dados[$campo] : '';
    }

    /**
     * @return  array{0: string, 1: string}  O texto e o tipo da mensagem.
     */
    private function mensagem(ResultadoDaConfirmacao $resultado): array
    {
        if ($resultado->confirmado) {
            return [Text::_('COM_PROMETHEUS_CONTATOS_CONFIRMAR_CONFIRMADO'), 'success'];
        }

        if ($resultado->liberaEm === null) {
            return [Text::_('COM_PROMETHEUS_CONTATOS_CONFIRMAR_RECUSA'), 'error'];
        }

        // Sempre com o dia: perto da meia-noite, só a hora seria lida como a do dia corrente.
        $quando = DataNaTela::comHora($resultado->liberaEm);

        return [Text::sprintf('COM_PROMETHEUS_CONTATOS_CONFIRMAR_RECUSA_ATE', $quando), 'warning'];
    }
}
