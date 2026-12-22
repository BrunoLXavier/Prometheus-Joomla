<?php

namespace Prometheus\Component\Contatos\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\Factory\MVCFactoryServiceInterface;
use Joomla\Component\Actionlogs\Administrator\Model\ActionlogModel;
use Joomla\Component\Messages\Administrator\Model\MessageModel;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\AvisoDaConfirmacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que o ConfirmModel do núcleo faz depois de confirmar, pelos mesmos meios e com os mesmos textos: a mensagem aos
 * superusuários (MessageModel::notifySuperUsers do com_messages) e a linha do registro de ações (ActionlogModel do
 * com_actionlogs). Como no núcleo, a falha de um não impede o outro nem desfaz a confirmação; vai para o log, sem o
 * e-mail do pedido.
 */
final class AvisoDaConfirmacaoJoomla implements AvisoDaConfirmacao
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function avisar(int $pedidoId): void
    {
        $email = '';

        $this->semFalhar($pedidoId, function () use ($pedidoId, &$email): void {
            $email  = $this->emailDoPedido($pedidoId);
            $idioma = Factory::getApplication()->getLanguage();
            $idioma->load('com_privacy', JPATH_SITE)
                || $idioma->load('com_privacy', JPATH_SITE . '/components/com_privacy');
        });
        $this->semFalhar($pedidoId, function () use ($email): void {
            $this->modelo('com_messages', 'Message', MessageModel::class)->notifySuperUsers(
                Text::_('COM_PRIVACY_ADMIN_NOTIFICATION_USER_CONFIRMED_REQUEST_SUBJECT'),
                Text::sprintf('COM_PRIVACY_ADMIN_NOTIFICATION_USER_CONFIRMED_REQUEST_MESSAGE', $email)
            );
        });
        $this->semFalhar($pedidoId, function () use ($email, $pedidoId): void {
            $mensagem = [
                'action'       => 'request-confirmed',
                'subjectemail' => $email,
                'id'           => $pedidoId,
                'itemlink'     => 'index.php?option=com_privacy&view=request&id=' . $pedidoId,
            ];
            $this->modelo('com_actionlogs', 'Actionlog', ActionlogModel::class)
                ->addLog([$mensagem], 'COM_PRIVACY_ACTION_LOG_CONFIRMED_REQUEST', 'com_privacy.request');
        });
    }

    /**
     * @template  T of object
     *
     * @param   string           $opcao   Componente do núcleo.
     * @param   string           $nome    Modelo da administração dele.
     * @param   class-string<T>  $classe  A classe esperada.
     *
     * @return  T
     */
    private function modelo(string $opcao, string $nome, string $classe): object
    {
        $componente = Factory::getApplication()->bootComponent($opcao);
        $modelo     = $componente instanceof MVCFactoryServiceInterface
            ? $componente->getMVCFactory()->createModel($nome, 'Administrator', ['ignore_request' => true]) : null;

        if (!$modelo instanceof $classe) {
            throw new \RuntimeException($opcao);
        }

        return $modelo;
    }

    private function semFalhar(int $pedidoId, \Closure $aviso): void
    {
        try {
            $aviso();
        } catch (\Throwable $erro) {
            Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
            Log::add('privacidade: aviso do pedido ' . $pedidoId . ': ' . $erro::class, Log::ERROR, 'prometheus');
        }
    }

    private function emailDoPedido(int $id): string
    {
        $db = $this->db;

        return (string) $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('email'))
                ->from($db->quoteName(Tabelas::PEDIDOS_DE_PRIVACIDADE))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadResult();
    }
}
