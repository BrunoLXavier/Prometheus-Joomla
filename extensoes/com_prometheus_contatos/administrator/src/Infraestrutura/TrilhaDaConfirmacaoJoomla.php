<?php

namespace Prometheus\Component\Contatos\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\TrilhaDaConfirmacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A linha da trilha da confirmação do pedido de privacidade: mudança de status do pedido, de pendente (0) a confirmado
 * (1), com o motivo em pt-BR (o idioma da documentação: é texto do registro, não da tela). Nunca o e-mail nem o código.
 */
final class TrilhaDaConfirmacaoJoomla implements TrilhaDaConfirmacao
{
    private const OPCAO = 'com_prometheus_contatos';

    public function __construct(private readonly Auditoria $auditoria)
    {
    }

    public function registrar(int $pedidoId, int $usuarioId): void
    {
        $acao   = AcaoAuditada::MUDANCA_DE_STATUS;
        $evento = new EventoDeAuditoria(Contexto::PRIVACIDADE_PEDIDO, $pedidoId, $acao, $usuarioId);

        $this->auditoria->registrar($evento->comValores(['status' => 0], ['status' => 1])->comMotivo(self::motivo()));
    }

    private static function motivo(): string
    {
        $idioma = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage('pt-BR');
        $idioma->load(self::OPCAO, JPATH_ADMINISTRATOR . '/components/' . self::OPCAO);

        return $idioma->_('COM_PROMETHEUS_CONTATOS_PRIVACIDADE_MOTIVO');
    }
}
