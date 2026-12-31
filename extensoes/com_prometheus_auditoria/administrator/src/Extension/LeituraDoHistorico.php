<?php

namespace Prometheus\Component\Auditoria\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\AcaoExibida;
use Prometheus\Biblioteca\Evento\LeituraDoRegistroEvent;
use Prometheus\Component\Auditoria\Administrator\Model\EventosAntigos;
use Prometheus\Component\Auditoria\Administrator\Model\EventosModel;
use Prometheus\Component\Auditoria\Administrator\Model\Rotulos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Quem vê o Histórico de um registro (RI-09, RN-72, RD-12): quem abre a ficha dele, pela regra do controlador do
 * componente dono, que responde à LeituraDoRegistroEvent. Contexto que nenhum dono reconhece, registro que não existe
 * e falha do dono dão não. A trilha inteira continua só para quem tem core.manage na Auditoria; o Histórico não a
 * concede.
 */
final class LeituraDoHistorico
{
    /** Ações que só quem consulta a trilha vê: a ACL é do Administrador, e o registro excluído não tem mais ficha. */
    private const SO_NA_TRILHA = [AcaoAuditada::PERMISSAO, AcaoAuditada::EXCLUSAO_DEFINITIVA];

    public static function consultaATrilha(User $usuario): bool
    {
        return (bool) $usuario->authorise('core.manage', AuditoriaComponent::OPCAO);
    }

    /**
     * Se o usuário abre a ficha do registro, segundo o dono do contexto.
     */
    public static function permite(User $usuario, string $contexto, int $idDoRegistro): bool
    {
        if ($idDoRegistro <= 0) {
            return false;
        }

        try {
            $pergunta = new LeituraDoRegistroEvent($contexto, $idDoRegistro, $usuario);
            Factory::getApplication()->getDispatcher()->dispatch($pergunta->getName(), $pergunta);

            return $pergunta->permitida();
        } catch (\Throwable $erro) {
            // A ponte recusa quando um componente não inicia: sem a resposta, o Histórico não abre. O log leva o
            // contexto e o erro, sem o usuário.
            Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
            Log::add(
                LeituraDoRegistroEvent::NOME . ' (' . $contexto . '): ' . $erro::class . ': ' . $erro->getMessage(),
                Log::ERROR,
                'prometheus'
            );

            return false;
        }
    }

    /**
     * Se o usuário abre o detalhe do evento: quem consulta a trilha abre qualquer um; os outros, só os que a aba
     * Histórico de uma ficha que eles abrem lista.
     */
    public static function permiteOEvento(User $usuario, \stdClass $evento): bool
    {
        if (self::consultaATrilha($usuario)) {
            return true;
        }

        $fora = [...EventosModel::FORA_DO_HISTORICO, ...self::SO_NA_TRILHA];

        if (\in_array(Rotulos::codigoExibido($evento), $fora, true)) {
            return false;
        }

        return self::permite($usuario, (string) $evento->contexto, (int) $evento->registro_id)
            || self::daExcecaoAntiga($usuario, $evento);
    }

    /**
     * A criação antiga da exceção da fila esgotada está no Histórico da prospecção (decisão 6C): abre para quem abre a
     * ficha dela, como o evento que o 1.3.3 grava na prospecção.
     */
    private static function daExcecaoAntiga(User $usuario, \stdClass $evento): bool
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        if (!EventosAntigos::ehExcecaoAntiga($db, $evento)) {
            return false;
        }

        $depois = (array) json_decode((string) $evento->depois, true);

        return self::permite($usuario, AcaoExibida::CONTEXTO_DA_PROSPECCAO, (int) $depois['prospeccao_id']);
    }
}
