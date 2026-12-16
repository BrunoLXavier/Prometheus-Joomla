<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Prospeccoes;

use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\AvaliarTemperatura;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\DecidirAderencia;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\MudarDeStatus;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\PortasDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Transicao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\TransicaoForaDoQuadro;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\TrilhaDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\VizinhosDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Temperatura;
use Prometheus\Testes\Unidade\Dubles\FluxoEmMemoria;
use Prometheus\Testes\Unidade\Dubles\Portas;
use Prometheus\Testes\Unidade\Dubles\ProspeccoesEmMemoria;
use Prometheus\Testes\Unidade\Dubles\RelogioParado;
use Prometheus\Testes\Unidade\Dubles\VizinhosDaProspeccaoEmMemoria;

/**
 * Os casos de uso da prospecção ligados aos dublês, com a prospecção 7 em Triagem, aberta pelo usuário 10, e o fluxo:
 * 1 Triagem → Apresentação, 2 Triagem → Não aderente, 3 exceção para Em avaliação, 4 Apresentação → Demandas.
 */
final class CenarioDaProspeccao
{
    public const CONTEXTO = 'com_prometheus_prospeccoes.prospeccao';

    public const ID = 7;

    public const USUARIO = 10;

    public readonly ProspeccoesEmMemoria $prospeccoes;

    public readonly FluxoEmMemoria $fluxo;

    public readonly VizinhosDaProspeccaoEmMemoria $vizinhos;

    public readonly Portas $portas;

    public readonly PortasDaProspeccao $portasDaProspeccao;

    public function __construct(string $agora = '2026-12-11 15:00:00')
    {
        $this->prospeccoes = new ProspeccoesEmMemoria();
        $this->fluxo       = new FluxoEmMemoria($this->prospeccoes);
        $this->vizinhos    = new VizinhosDaProspeccaoEmMemoria();
        $this->portas      = new Portas(self::CONTEXTO);
        $this->portas->transacao->participar($this->prospeccoes);
        $this->portasDaProspeccao = new PortasDaProspeccao(
            $this->prospeccoes,
            $this->fluxo,
            new VizinhosDaProspeccao($this->fluxo, $this->vizinhos, $this->vizinhos, $this->vizinhos),
            new TrilhaDaProspeccao(
                $this->portas->auditoria,
                $this->portas->transacao,
                new RelogioParado($agora),
                self::CONTEXTO
            )
        );
        $this->fluxo->transicoes = [
            1 => new Transicao(1, Etapas::TRIAGEM, Etapas::APRESENTACAO, false),
            2 => new Transicao(2, Etapas::TRIAGEM, Etapas::NAO_ADERENTE, false),
            3 => new Transicao(3, null, Etapas::EM_AVALIACAO, true),
            4 => new Transicao(4, Etapas::APRESENTACAO, Etapas::DEMANDAS_IDENTIFICADAS, false),
        ];
        $this->prospeccoes->status[self::ID]       = Etapas::TRIAGEM;
        $this->prospeccoes->temperaturas[self::ID] = [
            'respostas' => array_fill_keys(Temperatura::QUESTOES, 'alta'),
            'abertura'  => '2026-12-01',
            'avaliada'  => false,
        ];
        $this->portas->abrir(self::ID, self::USUARIO);
    }

    public function avaliar(): AvaliarTemperatura
    {
        return new AvaliarTemperatura($this->portasDaProspeccao, $this->fluxo);
    }

    public function mudar(): MudarDeStatus
    {
        return new MudarDeStatus($this->portasDaProspeccao, $this->portas->bloqueio, $this->avaliar());
    }

    public function foraDoQuadro(): TransicaoForaDoQuadro
    {
        return new TransicaoForaDoQuadro($this->portasDaProspeccao, $this->portas->bloqueio, $this->avaliar());
    }

    public function decidir(): DecidirAderencia
    {
        return new DecidirAderencia($this->portasDaProspeccao, $this->mudar());
    }
}
