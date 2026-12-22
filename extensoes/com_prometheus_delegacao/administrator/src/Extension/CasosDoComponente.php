<?php

namespace Prometheus\Component\Delegacao\Administrator\Extension;

use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Joomla\Adaptador\AuditoriaJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\TransacaoJoomla;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Aceitar;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\AssumirRedirecionamento;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Cancelar;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Delegar;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\FilaDaArea;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\PortasDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Recusar;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Redirecionar;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\RegistrarFilaEsgotada;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\RespostaDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\TrilhaDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\VizinhosDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Infraestrutura\AvisosPorEmail;
use Prometheus\Component\Delegacao\Administrator\Infraestrutura\RepositorioDeDelegacoesJoomla;
use Prometheus\Component\Delegacao\Administrator\Infraestrutura\VizinhosJoomla;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Monta os casos de uso da delegação com os adaptadores do Joomla (o único lugar que liga porta e adaptador).
 */
final class CasosDoComponente
{
    public function __construct(private readonly DatabaseInterface $db, private readonly Relogio $relogio)
    {
    }

    public function delegar(): Delegar
    {
        return new Delegar($this->portas(), $this->filas(), $this->respostas());
    }

    public function registrarFilaEsgotada(): RegistrarFilaEsgotada
    {
        return new RegistrarFilaEsgotada($this->portas(), $this->filas());
    }

    public function aceitar(): Aceitar
    {
        return new Aceitar($this->portas(), $this->respostas(), $this->relogio);
    }

    public function recusar(): Recusar
    {
        return new Recusar($this->portas(), $this->respostas());
    }

    public function cancelar(): Cancelar
    {
        return new Cancelar($this->portas(), $this->respostas());
    }

    public function redirecionar(): Redirecionar
    {
        return new Redirecionar($this->portas(), $this->respostas());
    }

    public function assumir(): AssumirRedirecionamento
    {
        return new AssumirRedirecionamento($this->portas(), $this->filas(), $this->respostas());
    }

    public function filas(): FilaDaArea
    {
        return new FilaDaArea($this->portas());
    }

    public function repositorio(): RepositorioDeDelegacoesJoomla
    {
        return new RepositorioDeDelegacoesJoomla($this->db, $this->relogio);
    }

    public function vizinhos(): VizinhosJoomla
    {
        return new VizinhosJoomla();
    }

    private function respostas(): RespostaDaDelegacao
    {
        return new RespostaDaDelegacao($this->portas());
    }

    private function portas(): PortasDaDelegacao
    {
        $vizinhos = $this->vizinhos();

        return new PortasDaDelegacao(
            $this->repositorio(),
            new VizinhosDaDelegacao($vizinhos, $vizinhos, $vizinhos),
            new TrilhaDaDelegacao(
                new AuditoriaJoomla($this->db, $this->relogio),
                new TransacaoJoomla($this->db),
                Contexto::DELEGACAO_DELEGACAO,
                Contexto::PROSPECCOES_PROSPECCAO
            ),
            new AvisosPorEmail($this->db)
        );
    }
}
