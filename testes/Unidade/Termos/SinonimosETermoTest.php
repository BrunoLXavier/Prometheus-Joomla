<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Termos;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Termos\Administrator\Dominio\Sinonimos;
use Prometheus\Component\Termos\Administrator\Dominio\TermoDoDicionario;
use Prometheus\Component\Termos\Administrator\Dominio\TermoRecusado;
use Prometheus\Testes\Unidade\Dubles\Termos;

final class SinonimosETermoTest extends TestCase
{
    #[Test]
    #[TestDox('RF-I18N-006: os sinônimos se separam por vírgula, sem espaços extras e sem repetir maiúsculas')]
    public function limpaOsSinonimos(): void
    {
        $sinonimos = Sinonimos::deTextos([
            'pt-BR' => ' cliente ,Cliente,  parceiro   comercial ,,',
            'en-US' => 'client',
        ]);

        self::assertSame(['cliente', 'parceiro comercial'], $sinonimos->de('pt-BR'));
        self::assertSame(['client'], $sinonimos->de('en-US'));
        self::assertSame([], $sinonimos->de('es-ES'));
        self::assertSame('cliente, parceiro comercial', $sinonimos->texto('pt-BR'));
        self::assertSame(
            [
                'sinonimos_pt_br' => 'cliente, parceiro comercial',
                'sinonimos_en_us' => 'client',
                'sinonimos_es_es' => '',
            ],
            $sinonimos->campos()
        );
    }

    #[Test]
    #[TestDox('RF-I18N-006: recusa sinônimo sem letra ou com mais de 255 caracteres')]
    public function recusaSinonimoInvalido(): void
    {
        $casos = [
            TermoRecusado::SINONIMO_SEM_LETRA => ['pt-BR' => ['123']],
            TermoRecusado::SINONIMO_LONGO     => ['es-ES' => [str_repeat('a', 256)]],
        ];

        foreach ($casos as $codigo => $listas) {
            try {
                Sinonimos::deListas($listas);
                self::fail('Aceitou ' . $codigo);
            } catch (TermoRecusado $e) {
                self::assertSame($codigo, $e->codigo);
                self::assertSame((string) array_key_first($listas), $e->idioma);
            }
        }
    }

    #[Test]
    #[TestDox('RF-I18N-006: compara, soma e acha os sinônimos novos sem diferenciar maiúsculas')]
    public function comparaESoma(): void
    {
        $antes  = Sinonimos::deListas(['pt-BR' => ['cliente']]);
        $depois = Sinonimos::deListas(['pt-BR' => ['Cliente', 'freguês'], 'en-US' => ['client']]);

        $novos = $depois->alemDe($antes);

        self::assertSame(['pt-BR' => ['freguês'], 'en-US' => ['client'], 'es-ES' => []], $novos->todos());
        self::assertSame(['cliente', 'freguês'], $antes->somados($depois)->de('pt-BR'));
        self::assertTrue($antes->igual(Sinonimos::deListas(['pt-BR' => ['CLIENTE']])));
        self::assertFalse($antes->igual($depois));
        self::assertTrue(Sinonimos::vazios()->vazio());
        self::assertFalse($novos->vazio());
    }

    #[Test]
    #[TestDox('RF-I18N-003: sem tradução, o termo cai para o pt-BR')]
    public function termoCaiParaOPortugues(): void
    {
        $termo = Termos::termo('empresa', 'Empresa');

        self::assertSame('Empresa', $termo->termo('es-ES'));
        self::assertSame('Empresa', $termo->termo('en-US'));
    }

    #[Test]
    #[TestDox('RF-I18N-006: recusa termo sem código ou sem o termo em pt-BR')]
    public function recusaTermoIncompleto(): void
    {
        foreach ([['', 'Empresa'], ['empresa', ' ']] as [$codigo, $termo]) {
            try {
                Termos::termo($codigo, $termo);
                self::fail('Aceitou termo incompleto');
            } catch (\InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }

    #[Test]
    #[TestDox('RF-I18N-006: o termo vira os campos do cadastro e volta igual do array guardado')]
    public function camposEArray(): void
    {
        $termo = Termos::termo('empresa', 'Empresa', ['cliente'], 'Pessoa jurídica fictícia');

        self::assertSame(
            [
                'codigo' => 'empresa', 'termo_pt_br' => 'Empresa', 'termo_en_us' => '', 'termo_es_es' => '',
                'definicao' => 'Pessoa jurídica fictícia', 'nome_no_codigo' => '', 'fonte' => '',
                'sinonimos_pt_br' => 'cliente', 'sinonimos_en_us' => '', 'sinonimos_es_es' => '',
            ],
            $termo->campos()
        );
        self::assertEquals($termo, TermoDoDicionario::deArray($termo->paraArray()));
        $outro = $termo->comSinonimos(Sinonimos::deListas(['pt-BR' => ['freguês']]));
        self::assertSame(['freguês'], $outro->sinonimos->de('pt-BR'));
    }
}
