<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Delegacao;

use Prometheus\Component\Delegacao\Administrator\Aplicacao\Aceitar;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\AssumirRedirecionamento;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Cancelar;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Delegar;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\FilaDaArea;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\PortasDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Recusar;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Redirecionar;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\RespostaDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\TrilhaDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\VizinhosDaDelegacao;
use Prometheus\Testes\Unidade\Dubles\AuditoriaEmMemoria;
use Prometheus\Testes\Unidade\Dubles\DelegacoesEmMemoria;
use Prometheus\Testes\Unidade\Dubles\RelogioParado;
use Prometheus\Testes\Unidade\Dubles\TransacaoEmMemoria;
use Prometheus\Testes\Unidade\Dubles\VizinhosDaDelegacaoEmMemoria;

/**
 * Os casos de uso da delegação ligados aos dublês. A prospecção 7, da área dados, tem o Líder 30 (área simulacao); a
 * fila de dados é 31 (conta 131), 32 (conta 132) e 33 (conta 133, inapto), com o limite 2.
 */
final class CenarioDaDelegacao
{
    public const PROSPECCAO = 7;

    public const COORDENACAO = 1;

    public readonly DelegacoesEmMemoria $delegacoes;

    public readonly VizinhosDaDelegacaoEmMemoria $vizinhos;

    public readonly AuditoriaEmMemoria $auditoria;

    public readonly TransacaoEmMemoria $transacao;

    public readonly PortasDaDelegacao $portas;

    public function __construct()
    {
        $this->delegacoes = new DelegacoesEmMemoria();
        $this->vizinhos   = new VizinhosDaDelegacaoEmMemoria();
        $this->auditoria  = new AuditoriaEmMemoria();
        $this->transacao  = new TransacaoEmMemoria();
        $this->transacao->participar($this->delegacoes, $this->vizinhos);
        $this->portas = new PortasDaDelegacao(
            $this->delegacoes,
            new VizinhosDaDelegacao($this->vizinhos, $this->vizinhos, $this->vizinhos),
            new TrilhaDaDelegacao(
                $this->auditoria,
                $this->transacao,
                'com_prometheus_delegacao.delegacao',
                'com_prometheus_prospeccoes.prospeccao'
            ),
            $this->delegacoes
        );
        $this->vizinhos->prospeccaoAberta(self::PROSPECCAO);
        $this->vizinhos->colaboradorAtivo(30, 'simulacao', 130);
        $this->vizinhos->colaboradorAtivo(31, 'dados', 131);
        $this->vizinhos->colaboradorAtivo(32, 'manufatura', 132);
        $this->vizinhos->colaboradorAtivo(33, 'dados', 133, false);
        $this->vizinhos->filas = ['dados' => [31, 32, 33]];
    }

    public function filas(): FilaDaArea
    {
        return new FilaDaArea($this->portas);
    }

    public function respostas(): RespostaDaDelegacao
    {
        return new RespostaDaDelegacao($this->portas);
    }

    public function delegar(): Delegar
    {
        return new Delegar($this->portas, $this->filas(), $this->respostas());
    }

    public function aceitar(): Aceitar
    {
        return new Aceitar($this->portas, $this->respostas(), new RelogioParado('2026-12-16 13:00:00'));
    }

    public function recusar(): Recusar
    {
        return new Recusar($this->portas, $this->respostas());
    }

    public function cancelar(): Cancelar
    {
        return new Cancelar($this->portas, $this->respostas());
    }

    public function redirecionar(): Redirecionar
    {
        return new Redirecionar($this->portas, $this->respostas());
    }

    public function assumir(): AssumirRedirecionamento
    {
        return new AssumirRedirecionamento($this->portas, $this->filas(), $this->respostas());
    }
}
