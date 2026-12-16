<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Prospeccoes;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\AvaliarTemperatura;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\ConsultaDaTemperatura;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada as R;

final class AvaliarTemperaturaTest extends TestCase
{
    private const ID = CenarioDaProspeccao::ID;

    private const USUARIO = CenarioDaProspeccao::USUARIO;

    private CenarioDaProspeccao $cenario;

    protected function setUp(): void
    {
        $this->cenario = new CenarioDaProspeccao();
    }

    #[Test]
    #[TestDox('RN-70: gravar as respostas calcula a temperatura, grava o momento e audita o que mudou')]
    public function depoisDasRespostas(): void
    {
        $this->cenario->avaliar()->depoisDasRespostas(self::ID, self::USUARIO);

        $gravada = $this->cenario->prospeccoes->avaliacoes[self::ID];
        self::assertSame(['quente', '12.000', AvaliarTemperatura::RESPOSTAS], [
            $gravada['temperatura'], $gravada['temperatura_pontos'], $gravada['momento'],
        ]);
        self::assertSame('2026-12-11', $gravada['quando']?->format('Y-m-d'));
        self::assertSame(['temperatura' => null, 'temperatura_pontos' => null], $this->cenario->portas->auditoria
            ->unico()->antes());
    }

    #[Test]
    #[TestDox('RN-70: responder de novo a avaliação completa mantém o momento e não audita os mesmos pontos')]
    public function avaliacaoJaCompleta(): void
    {
        $this->cenario->prospeccoes->avaliacoes[self::ID] = [
            'temperatura'        => 'quente',
            'temperatura_pontos' => '12',
            'momento'            => Etapas::APRESENTACAO,
            'quando'             => null,
        ];
        $this->cenario->prospeccoes->temperaturas[self::ID]['avaliada'] = true;

        $this->cenario->avaliar()->depoisDasRespostas(self::ID, self::USUARIO);

        self::assertSame(Etapas::APRESENTACAO, $this->cenario->prospeccoes->avaliacoes[self::ID]['momento']);
        self::assertSame([], $this->cenario->portas->auditoria->eventos);
    }

    #[Test]
    #[TestDox('RN-70: a resposta que falta esvazia a temperatura, e a mudança é auditada')]
    public function respostaQueFalta(): void
    {
        $this->cenario->prospeccoes->avaliacoes[self::ID] = [
            'temperatura' => 'fria', 'temperatura_pontos' => '3.000', 'momento' => null, 'quando' => null,
        ];
        $this->cenario->prospeccoes->temperaturas[self::ID]['respostas']['q3'] = null;

        $this->cenario->avaliar()->depoisDasRespostas(self::ID, self::USUARIO);

        self::assertSame(
            ['temperatura' => null, 'temperatura_pontos' => null],
            $this->cenario->portas->auditoria->unico()->depois()
        );
    }

    #[Test]
    #[TestDox('RN-70: os mesmos pontos com outra temperatura (mínimo novo) também são auditados')]
    public function mesmaPontuacaoOutraTemperatura(): void
    {
        $this->cenario->prospeccoes->avaliacoes[self::ID] = [
            'temperatura' => 'fria', 'temperatura_pontos' => '12.000', 'momento' => null, 'quando' => null,
        ];

        $this->cenario->avaliar()->executar(self::ID, Etapas::APRESENTACAO, self::USUARIO);

        self::assertSame('quente', $this->cenario->portas->auditoria->unico()->depois()['temperatura']);
    }

    #[Test]
    #[TestDox('RN-72: a temperatura não se recalcula na prospecção encerrada nem na que não existe')]
    public function recusa(): void
    {
        $avaliar = $this->cenario->avaliar();
        Recusa::esperar($this, R::INEXISTENTE, fn () => $avaliar->depoisDasRespostas(8, self::USUARIO));
        $this->cenario->prospeccoes->status[self::ID] = Etapas::ACEITA;
        Recusa::esperar($this, R::JA_ENCERRADA, fn () => $this->cenario->avaliar()
            ->depoisDasRespostas(self::ID, self::USUARIO));
        unset($this->cenario->prospeccoes->temperaturas[self::ID]);
        Recusa::esperar($this, R::INEXISTENTE, fn () => $this->cenario->avaliar()
            ->executar(self::ID, Etapas::ACEITA, self::USUARIO));
    }

    #[Test]
    #[TestDox('RN-70: o encerramento com parâmetro fora do formato muda o status e deixa a falha no log')]
    public function encerramentoComReguaInvalida(): void
    {
        $this->cenario->vizinhos->minimo = 'x';

        $this->cenario->avaliar()->naMudancaDeStatus(self::ID, Etapas::NAO_ADERENTE, self::USUARIO, false);

        self::assertCount(1, $this->cenario->fluxo->falhas);
    }

    #[Test]
    #[TestDox('RN-70: a tela mostra os pontos de cada resposta gravada; parâmetro inválido não mostra nenhum')]
    public function pontosNaTela(): void
    {
        $consulta = new ConsultaDaTemperatura($this->cenario->vizinhos);

        self::assertSame(
            ['q1' => '2', 'q2' => '0', 'q3' => '', 'q4' => '', 'q5' => '', 'q6' => ''],
            $consulta->pontosDasRespostas(['q1' => 'alta', 'q2' => 'baixa', 'q3' => '', 'q4' => 'inexistente'])
        );
        $this->cenario->vizinhos->faixas = '';
        $vazios = array_fill_keys(['q1', 'q2', 'q3', 'q4', 'q5', 'q6'], '');
        self::assertSame($vazios, $consulta->pontosDasRespostas(['q1' => 'alta']));
    }
}
