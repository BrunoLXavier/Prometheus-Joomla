<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Termos;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Termos\Administrator\Dominio\ConferenciaDeSinonimos;
use Prometheus\Component\Termos\Administrator\Dominio\TermoRecusado;
use Prometheus\Testes\Unidade\Dubles\Termos;

final class ConferenciaDeSinonimosTest extends TestCase
{
    private ConferenciaDeSinonimos $conferencia;

    protected function setUp(): void
    {
        $this->conferencia = new ConferenciaDeSinonimos([
            10 => Termos::termo('empresa', 'Empresa', ['cliente', 'parceiro comercial']),
        ]);
    }

    #[Test]
    #[TestDox('RF-I18N-004: acha o sinônimo proibido como palavra inteira, sem diferenciar maiúsculas')]
    public function achaOSinonimo(): void
    {
        $achado = $this->conferencia->primeiroEm('Dados do Cliente convidado', 'pt-BR');

        self::assertSame('cliente', $achado?->sinonimo);
        self::assertSame('Empresa', $achado->termo);
        self::assertSame(10, $achado->chaveDoTermo);
        self::assertNotNull($this->conferencia->primeiroEm('O parceiro comercial assina', 'pt-BR'));
    }

    #[Test]
    #[TestDox('RF-I18N-004: não acusa sinônimo dentro de outra palavra, em outro idioma, entre crases ou em marcador')]
    public function naoAcusaFalsoPositivo(): void
    {
        foreach (['clientela fiel', '`cliente`', '%s cadastrada', '   '] as $texto) {
            self::assertNull($this->conferencia->primeiroEm($texto, 'pt-BR'), $texto);
        }

        self::assertNull($this->conferencia->primeiroEm('cliente', 'en-US'));
    }

    #[Test]
    #[TestDox('RF-I18N-006: recusa texto que usa sinônimo proibido e diz o termo certo')]
    public function recusaOTexto(): void
    {
        try {
            $this->conferencia->conferir('Novo cliente', 'pt-BR');
            self::fail('Aceitou o sinônimo proibido');
        } catch (TermoRecusado $e) {
            self::assertSame(TermoRecusado::USA_SINONIMO, $e->codigo);
            self::assertSame('cliente', $e->palavra);
            self::assertSame('Empresa', $e->termo);
        }

        $this->conferencia->conferir('Nova empresa', 'pt-BR');
    }
}
