<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Prospeccoes;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\RegistrarApresentacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada as R;

final class RegistrarApresentacaoTest extends TestCase
{
    private const ID = CenarioDaProspeccao::ID;

    private const USUARIO = CenarioDaProspeccao::USUARIO;

    private CenarioDaProspeccao $cenario;

    private RegistrarApresentacao $registrar;

    protected function setUp(): void
    {
        $this->cenario                                       = new CenarioDaProspeccao('2026-12-11 15:00:00');
        $this->cenario->prospeccoes->status[self::ID]        = Etapas::APRESENTACAO;
        $this->cenario->prospeccoes->apresentacoes[self::ID] = Fotos::apresentacao(['percepcoes' => '']);
        $this->registrar = new RegistrarApresentacao($this->cenario->portasDaProspeccao);
    }

    #[Test]
    #[TestDox('RN-53: percepções novas gravam o instante, em UTC, e a mudança é auditada')]
    public function marcaPercepcoes(): void
    {
        $antes = $this->registrar->antes(self::ID);
        $this->cenario->prospeccoes->apresentacoes[self::ID] = Fotos::apresentacao();

        $this->registrar->executar(self::ID, $antes, self::USUARIO);

        self::assertSame('2026-12-11 15:00:00', $this->cenario->prospeccoes->percepcoesEm[self::ID]);
        $evento = $this->cenario->portas->auditoria->unico();
        self::assertSame(['percepcoes_registradas_em' => null], $evento->antes());
        self::assertSame(['percepcoes_registradas_em' => '2026-12-11 15:00:00'], $evento->depois());
    }

    #[Test]
    #[TestDox('RN-53: sem mudança nas percepções, o instante gravado fica como está')]
    public function semMudanca(): void
    {
        $antes = $this->registrar->antes(self::ID);

        $this->registrar->executar(self::ID, $antes, self::USUARIO);

        self::assertSame([], $this->cenario->prospeccoes->percepcoesEm);
        self::assertSame([], $this->cenario->portas->auditoria->eventos);
    }

    #[Test]
    #[TestDox('RF-APR-001: recusa data futura, prospecção encerrada ou inexistente')]
    public function recusa(): void
    {
        $antes = $this->registrar->antes(self::ID);
        $this->cenario->prospeccoes->apresentacoes[self::ID] = Fotos::apresentacao(['resumo' => '2026-12-12']);

        Recusa::esperar($this, R::DATA_FUTURA, fn () => $this->registrar->executar(self::ID, $antes, self::USUARIO));
        Recusa::esperar($this, R::INEXISTENTE, fn () => $this->registrar->antes(8));
        Recusa::esperar($this, R::INEXISTENTE, fn () => $this->registrar->executar(8, $antes, self::USUARIO));
        $this->cenario->prospeccoes->status[8] = Etapas::APRESENTACAO;
        Recusa::esperar($this, R::INEXISTENTE, fn () => $this->registrar->executar(8, $antes, self::USUARIO));
        $this->cenario->prospeccoes->status[self::ID] = Etapas::NAO_ADERENTE;
        Recusa::esperar($this, R::JA_ENCERRADA, fn () => $this->registrar->executar(self::ID, $antes, self::USUARIO));
    }
}
