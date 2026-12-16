<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Demandas;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Demandas\Administrator\Aplicacao\Contextos;
use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;
use Prometheus\Component\Demandas\Administrator\Dominio\Questionario;

final class ResponderQuestionarioTest extends TestCase
{
    private const PROSPECCAO = 101;

    private CenarioDaDemanda $cenario;

    protected function setUp(): void
    {
        $this->cenario                                     = new CenarioDaDemanda();
        $this->cenario->vizinhos->status[self::PROSPECCAO] = 'triagem';
    }

    #[Test]
    #[TestDox('RF-DEM-009: a revisão calcula o resultado sem gravar, mesmo com respostas faltando')]
    public function revisa(): void
    {
        [$respostas, $resultado] = $this->cenario->responder()->revisar(1, [1 => 1]);

        self::assertSame([1], $respostas->faltam());
        self::assertSame('servico', $resultado->natureza);
        self::assertSame([], $this->cenario->questionario->respostas);
    }

    #[Test]
    #[TestDox('RF-DEM-009: a revisão recusa sem versão em uso ou com a versão trocada no meio')]
    public function recusaVersao(): void
    {
        Recusa::esperar($this, DemandaRecusada::VERSAO_MUDOU, fn () => $this->cenario->responder()->revisar(2, []));
        $this->cenario->questionario->versoes[1] = new Questionario(1, 1, Questionario::ARQUIVADA, []);
        $responder = $this->cenario->responder();
        Recusa::esperar($this, DemandaRecusada::SEM_VERSAO_EM_USO, fn () => $responder->revisar(1, []));
    }

    #[Test]
    #[TestDox('RN-60: gravar as respostas na Triagem qualifica a prospecção, com o TRL inicial, e audita')]
    public function grava(): void
    {
        $this->cenario->responder()->executar(self::PROSPECCAO, 1, [0 => 1, 1 => 1], 10);

        self::assertSame(
            ['resultado_aderencia' => 'baixa', 'area' => '', 'areas_apoio' => [], 'natureza' => 'servico',
                'trl_inicial' => 1],
            $this->cenario->vizinhos->qualificacoes[self::PROSPECCAO]
        );
        $evento = $this->cenario->portas->auditoria->unico();
        self::assertSame(Contextos::RESPOSTA, $evento->contexto);
        self::assertSame(
            ['prospeccao_id' => self::PROSPECCAO, 'versao' => 1, 'respostas' => 2, 'resultado_aderencia' => 'baixa',
                'area' => '', 'areas_apoio' => [], 'natureza' => 'servico'],
            $evento->depois()
        );
    }

    #[Test]
    #[TestDox('RF-DEM-014: o questionário só se responde na Triagem de uma prospecção que existe')]
    public function soNaTriagem(): void
    {
        $this->cenario->vizinhos->status[self::PROSPECCAO] = 'apresentacao';

        Recusa::esperar($this, DemandaRecusada::FORA_DA_TRIAGEM, fn () => $this->cenario->responder()
            ->executar(self::PROSPECCAO, 1, [0 => 0, 1 => 0], 10));
        Recusa::esperar($this, DemandaRecusada::INEXISTENTE, fn () => $this->cenario->responder()
            ->executar(999, 1, [0 => 0, 1 => 0], 10));
        self::assertSame([], $this->cenario->questionario->respostas);
    }

    #[Test]
    #[TestDox('RF-DEM-009: gravar exige todas as respostas e desfaz a transação')]
    public function exigeTodas(): void
    {
        Recusa::esperar($this, DemandaRecusada::FALTA_RESPOSTA, fn () => $this->cenario->responder()
            ->executar(self::PROSPECCAO, 1, [1 => 0], 10), 1);
        self::assertSame(1, $this->cenario->portas->transacao->desfeitas);
        self::assertSame([], $this->cenario->vizinhos->qualificacoes);
    }
}
