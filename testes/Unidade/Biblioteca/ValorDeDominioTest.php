<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Biblioteca;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Dominio\ValorDeDominio;
use Prometheus\Biblioteca\Dominio\ValorProtegido;
use Prometheus\Biblioteca\Traducao\TextoNosIdiomas;
use Prometheus\Biblioteca\Valor\Motivo;

final class ValorDeDominioTest extends TestCase
{
    #[Test]
    #[TestDox('RF-BAS-001: inativar um valor de domínio com motivo o deixa inativo')]
    public function inativaComMotivo(): void
    {
        $valor = new ValorDeDominio('porte', 'medio', false, true);

        $inativo = $valor->inativar(new Motivo('duplicado'));

        self::assertFalse($inativo->ativo());
        self::assertSame('medio', $inativo->codigo());
        self::assertTrue($valor->ativo());
    }

    #[Test]
    #[TestDox('RD-19: recusa inativar valor protegido, de que o código depende')]
    public function recusaInativarProtegido(): void
    {
        $valor = new ValorDeDominio('porte', 'grande', true, true);

        self::assertTrue($valor->protegido());
        $this->expectException(ValorProtegido::class);

        $valor->inativar(new Motivo('teste'));
    }

    #[Test]
    #[TestDox('RD-19: recusa valor de domínio sem domínio ou sem código estável')]
    public function recusaSemCodigo(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ValorDeDominio('porte', '', false, true);
    }

    #[Test]
    #[TestDox('RF-I18N-004: o texto de cada idioma vem sem espaços; o que falta vem vazio, como pendência')]
    public function textoNosIdiomas(): void
    {
        $texto = new TextoNosIdiomas(
            TextoNosIdiomas::VALOR_DE_DOMINIO,
            'porte',
            ['pt-BR' => ' Médio ', 'en-US' => 'Medium', 'es-ES' => '  '],
            'index.php?option=com_prometheus_configuracao&task=valor.edit&id=3'
        );

        self::assertSame('Médio', $texto->texto('pt-BR'));
        self::assertSame('', $texto->texto('es-ES'));
        self::assertSame('', $texto->texto('fr-FR'));
    }
}
