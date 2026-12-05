<?php

namespace Prometheus\Component\Contatos\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Mvc\MensagemDaRecusa;
use Prometheus\Component\Contatos\Administrator\Dominio\ContatoRecusado;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A recusa de um caso de uso traduzida para a tela: as dos Contatos e as comuns da biblioteca.
 */
trait RecusasDoContato
{
    private const RECUSAS = [
        ContatoRecusado::SEM_NOME               => 'COM_PROMETHEUS_CONTATOS_ERRO_SEM_NOME',
        ContatoRecusado::SEM_FINALIDADE         => 'COM_PROMETHEUS_CONTATOS_ERRO_SEM_FINALIDADE',
        ContatoRecusado::SEM_EMAIL_NEM_TELEFONE => 'COM_PROMETHEUS_CONTATOS_ERRO_SEM_EMAIL_NEM_TELEFONE',
        ContatoRecusado::EMPRESA_INATIVA        => 'COM_PROMETHEUS_CONTATOS_ERRO_EMPRESA_INATIVA',
        ContatoRecusado::EMPRESA_REPETIDA       => 'COM_PROMETHEUS_CONTATOS_ERRO_EMPRESA_REPETIDA',
        ContatoRecusado::SO_EMPRESAS_INATIVAS   => 'COM_PROMETHEUS_CONTATOS_ERRO_SO_EMPRESAS_INATIVAS',
        ContatoRecusado::LIGADO_A_EMPRESA       => 'COM_PROMETHEUS_CONTATOS_ERRO_LIGADO_A_EMPRESA',
        ContatoRecusado::INATIVO                => 'COM_PROMETHEUS_CONTATOS_ERRO_INATIVO',
        ContatoRecusado::ANONIMIZADO            => 'COM_PROMETHEUS_CONTATOS_ERRO_ANONIMIZADO',
        ContatoRecusado::NOME_ANONIMIZADO       => 'COM_PROMETHEUS_CONTATOS_ERRO_NOME_ANONIMIZADO',
    ];

    /**
     * @throws  \DomainException  Recusa que ninguém traduz.
     */
    protected function mensagemDaRecusa(\DomainException $e): string
    {
        return $e instanceof ContatoRecusado ? Text::_(self::RECUSAS[$e->codigo]) : MensagemDaRecusa::de($e);
    }
}
