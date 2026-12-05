<?php

namespace Prometheus\Component\Colaboradores\Administrator\Controller;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\UserFactoryInterface;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Mvc\MensagemDaRecusa;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ColaboradorRecusado;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaRecusada;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaReservada;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A recusa de um caso de uso traduzida para a tela: as dos Colaboradores e das filas, e as comuns da biblioteca. Sai
 * como HTML (a fila de mensagens não escapa): o nome de quem reserva entra escapado.
 */
trait RecusasDoColaborador
{
    private const RECUSAS = [
        ColaboradorRecusado::SEM_NOME               => 'COM_PROMETHEUS_COLABORADORES_ERRO_SEM_NOME',
        ColaboradorRecusado::APTO_SEM_CONTA         => 'COM_PROMETHEUS_COLABORADORES_ERRO_APTO_SEM_CONTA',
        ColaboradorRecusado::CONTA_SO_ADMINISTRADOR => 'COM_PROMETHEUS_COLABORADORES_ERRO_CONTA_SO_ADMINISTRADOR',
        ColaboradorRecusado::CONTA_EM_USO           => 'COM_PROMETHEUS_COLABORADORES_ERRO_CONTA_EM_USO',
        ColaboradorRecusado::CONTA_INEXISTENTE      => 'COM_PROMETHEUS_COLABORADORES_ERRO_CONTA_INEXISTENTE',
        ColaboradorRecusado::CONTA_NAO_INTERNA      => 'COM_PROMETHEUS_COLABORADORES_ERRO_CONTA_NAO_INTERNA',
        ColaboradorRecusado::SEM_AREA_PRINCIPAL     => 'COM_PROMETHEUS_COLABORADORES_ERRO_SEM_AREA_PRINCIPAL',
        ColaboradorRecusado::MAIS_DE_UMA_PRINCIPAL  => 'COM_PROMETHEUS_COLABORADORES_ERRO_MAIS_DE_UMA_PRINCIPAL',
        ColaboradorRecusado::AREA_REPETIDA          => 'COM_PROMETHEUS_COLABORADORES_ERRO_AREA_REPETIDA',
        ColaboradorRecusado::AREA_FORA_DO_DOMINIO   => 'COM_PROMETHEUS_COLABORADORES_ERRO_AREA_FORA_DO_DOMINIO',
        ColaboradorRecusado::SETOR_FORA_DO_DOMINIO  => 'COM_PROMETHEUS_COLABORADORES_ERRO_SETOR_FORA_DO_DOMINIO',
        ColaboradorRecusado::LISTA_LONGA            => 'COM_PROMETHEUS_COLABORADORES_ERRO_LISTA_LONGA',
        ColaboradorRecusado::COMPETENCIA_REPETIDA   => 'COM_PROMETHEUS_COLABORADORES_ERRO_COMPETENCIA_REPETIDA',
        ColaboradorRecusado::INATIVO                => 'COM_PROMETHEUS_COLABORADORES_ERRO_INATIVO',
        FilaRecusada::VERSAO_DESATUALIZADA          => 'COM_PROMETHEUS_COLABORADORES_ERRO_FILA_MUDOU',
        FilaRecusada::ORDEM_INVALIDA                => 'COM_PROMETHEUS_COLABORADORES_ERRO_ORDEM_INVALIDA',
        FilaRecusada::FILA_INEXISTENTE              => 'COM_PROMETHEUS_COLABORADORES_ERRO_FILA_INEXISTENTE',
    ];

    /**
     * @throws  \DomainException  Recusa que ninguém traduz.
     */
    protected function mensagemDaRecusa(\DomainException $e): string
    {
        return match (true) {
            $e instanceof ColaboradorRecusado, $e instanceof FilaRecusada => Text::_(self::RECUSAS[$e->codigo]),
            $e instanceof FilaReservada => $this->filaReservada($e),
            default                     => MensagemDaRecusa::de($e),
        };
    }

    private function filaReservada(FilaReservada $e): string
    {
        $fonte = Fontes::dosCampos();
        $area  = $fonte === null ? $e->chave->area : $fonte->rotulo('area', $e->chave->area);
        $nome  = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($e->posse->usuarioId)->name;
        $desde = $e->posse->desde === null
            ? ''
            : HTMLHelper::_('date', $e->posse->desde->format('Y-m-d H:i:s'), Text::_('DATE_FORMAT_LC2'));

        $fila  = $area . ' · ' . Text::_(ColaboradoresComponent::TIPOS_DE_FILA[$e->chave->tipo->value]);

        return Text::sprintf(
            'COM_PROMETHEUS_COLABORADORES_ERRO_FILA_RESERVADA',
            htmlspecialchars($fila, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string) $nome, ENT_QUOTES, 'UTF-8'),
            $desde
        );
    }
}
