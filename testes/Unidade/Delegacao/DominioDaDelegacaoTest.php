<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Delegacao;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Delegacao\Administrator\Dominio\Candidato;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;
use Prometheus\Component\Delegacao\Administrator\Dominio\Redirecionamento;
use Prometheus\Component\Delegacao\Administrator\Dominio\SugestaoDaFila;

final class DominioDaDelegacaoTest extends TestCase
{
    #[Test]
    #[TestDox('RF-DEL-004: com a carga no limite ou acima, o colaborador está cheio')]
    public function cheio(): void
    {
        self::assertFalse((new Candidato(1, 1, 1, true))->cheio(2));
        self::assertTrue((new Candidato(1, 1, 2, true))->cheio(2));
    }

    #[Test]
    #[TestDox('RF-DEL-002: a fila sugere o primeiro, na ordem, com carga abaixo do limite')]
    public function sugerido(): void
    {
        $fila = $this->fila([2, 1, 0]);

        self::assertSame(2, $fila->sugerido()?->colaboradorId);
        self::assertFalse($fila->esgotada());
        self::assertSame(3, $fila->candidato(3)?->colaboradorId);
        self::assertNull($fila->candidato(9));
    }

    #[Test]
    #[TestDox('RN-38: ninguém abaixo do limite é a fila esgotada')]
    public function esgotada(): void
    {
        $fila = $this->fila([2, 3]);

        self::assertTrue($fila->esgotada());
        self::assertSame(
            ['carga_cheia' => true, 'fila_esgotada' => true, 'desvio_da_fila' => false],
            $fila->desvios($fila->candidatos[0])
        );
    }

    #[Test]
    #[TestDox('RN-37: escolher o sugerido não pede justificativa; fora da ordem ou com a carga cheia, pede')]
    public function justificativa(): void
    {
        $fila = $this->fila([2, 0, 1]);

        self::assertFalse($fila->exigeJustificativa($fila->candidatos[1]));
        self::assertSame(
            ['carga_cheia' => false, 'fila_esgotada' => false, 'desvio_da_fila' => true],
            $fila->desvios($fila->candidatos[2])
        );
        self::assertTrue($fila->exigeJustificativa($fila->candidatos[2]));
        self::assertTrue($fila->exigeJustificativa($fila->candidatos[0]));
    }

    #[Test]
    #[TestDox('RF-DEL-009: a sugestão abre com área diferente da do Líder, sem pendente e com a prospecção aberta')]
    public function redirecionamento(): void
    {
        self::assertTrue(Redirecionamento::deveAbrir('dados', 'simulacao', false, false));
        self::assertFalse(Redirecionamento::deveAbrir('dados', 'dados', false, false));
        self::assertFalse(Redirecionamento::deveAbrir('', 'dados', false, false));
        self::assertFalse(Redirecionamento::deveAbrir('dados', '', false, false));
        self::assertFalse(Redirecionamento::deveAbrir('dados', 'simulacao', true, false));
        self::assertFalse(Redirecionamento::deveAbrir('dados', 'simulacao', false, true));
        self::assertTrue(Redirecionamento::valeAinda('dados', 'dados', false));
        self::assertFalse(Redirecionamento::valeAinda('dados', 'simulacao', false));
        self::assertFalse(Redirecionamento::valeAinda('dados', 'dados', true));
    }

    #[Test]
    #[TestDox('RF-DEL-002: justificativa e motivo são obrigatórios e vão até 2.000 caracteres')]
    public function texto(): void
    {
        self::assertSame('ok', Delegacao::texto(' ok ', DelegacaoRecusada::SEM_MOTIVO));
        self::assertSame(2000, mb_strlen(Delegacao::texto(str_repeat('á', 2000), DelegacaoRecusada::SEM_MOTIVO)));
        $vazio = fn () => Delegacao::texto(' ', DelegacaoRecusada::SEM_MOTIVO);
        Recusa::esperar($this, DelegacaoRecusada::SEM_MOTIVO, $vazio);
        Recusa::esperar($this, DelegacaoRecusada::TEXTO_LONGO, fn () => Delegacao::texto(str_repeat('a', 2001), 'x'));
    }

    /**
     * @param   list<int>  $cargas  A carga de cada um, na ordem da fila; os ids começam em 1.
     */
    private function fila(array $cargas): SugestaoDaFila
    {
        $candidatos = [];

        foreach ($cargas as $i => $carga) {
            $candidatos[] = new Candidato($i + 1, $i + 1, $carga, true);
        }

        return new SugestaoDaFila($candidatos, 2);
    }
}
