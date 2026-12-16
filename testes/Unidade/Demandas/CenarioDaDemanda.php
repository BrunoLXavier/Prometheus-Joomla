<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Demandas;

use Prometheus\Component\Demandas\Administrator\Aplicacao\Contextos;
use Prometheus\Component\Demandas\Administrator\Aplicacao\PortasDaDemanda;
use Prometheus\Component\Demandas\Administrator\Aplicacao\RegistrarDemanda;
use Prometheus\Component\Demandas\Administrator\Aplicacao\ResponderQuestionario;
use Prometheus\Component\Demandas\Administrator\Aplicacao\TrilhaDaDemanda;
use Prometheus\Component\Demandas\Administrator\Aplicacao\VizinhosDaDemanda;
use Prometheus\Component\Demandas\Administrator\Dominio\Opcao;
use Prometheus\Component\Demandas\Administrator\Dominio\Pergunta;
use Prometheus\Component\Demandas\Administrator\Dominio\Ponto;
use Prometheus\Component\Demandas\Administrator\Dominio\Questionario;
use Prometheus\Testes\Unidade\Dubles\DemandasEmMemoria;
use Prometheus\Testes\Unidade\Dubles\Portas;
use Prometheus\Testes\Unidade\Dubles\QuestionarioEmMemoria;
use Prometheus\Testes\Unidade\Dubles\RelogioParado;
use Prometheus\Testes\Unidade\Dubles\VizinhosDaDemandaEmMemoria;

/**
 * Os casos de uso das demandas ligados aos dublês, com a versão 1 do questionário em uso.
 */
final class CenarioDaDemanda
{
    public readonly QuestionarioEmMemoria $questionario;

    public readonly DemandasEmMemoria $demandas;

    public readonly VizinhosDaDemandaEmMemoria $vizinhos;

    public readonly Portas $portas;

    public readonly PortasDaDemanda $portasDaDemanda;

    /**
     * @param   string  $agora  Instante do relógio, em UTC.
     */
    public function __construct(string $agora = '2026-12-11 15:00:00')
    {
        $this->questionario = new QuestionarioEmMemoria();
        $this->demandas     = new DemandasEmMemoria();
        $this->vizinhos     = new VizinhosDaDemandaEmMemoria();
        $this->portas       = new Portas(Contextos::VERSAO);
        $this->portas->transacao->participar($this->questionario, $this->demandas, $this->vizinhos);
        $this->portasDaDemanda = new PortasDaDemanda(
            $this->questionario,
            $this->demandas,
            new VizinhosDaDemanda($this->vizinhos, $this->questionario, $this->vizinhos),
            new TrilhaDaDemanda(
                $this->portas->auditoria,
                $this->portas->transacao,
                new RelogioParado($agora),
                $this->portas->bloqueio
            )
        );
        $this->questionario->versoes[1] = new Questionario(1, 1, Questionario::PUBLICADA, self::perguntas());
    }

    public function responder(): ResponderQuestionario
    {
        return new ResponderQuestionario($this->portasDaDemanda);
    }

    public function registrar(): RegistrarDemanda
    {
        return new RegistrarDemanda($this->portasDaDemanda, $this->responder());
    }

    /**
     * @return  list<Pergunta>
     */
    public static function perguntas(): array
    {
        return [
            new Pergunta('Maturidade', [
                new Opcao(
                    'Protótipo',
                    [new Ponto(Ponto::ADERENCIA, 'alta', 2), new Ponto(Ponto::AREA, 'dados', 4)],
                    'TRL 6'
                ),
                new Opcao('Ideia', [new Ponto(Ponto::ADERENCIA, 'baixa', 2)], 'TRL 1'),
            ], '', 'maturidade_tecnologica'),
            new Pergunta('Natureza', [
                new Opcao('Pesquisa', [new Ponto(Ponto::NATUREZA, 'pdi', 1), new Ponto(Ponto::AREA, 'simulacao', 3)]),
                new Opcao('Serviço', [new Ponto(Ponto::NATUREZA, 'servico', 1)]),
            ]),
        ];
    }
}
