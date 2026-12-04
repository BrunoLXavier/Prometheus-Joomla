<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Termos;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Termos\Administrator\Dominio\ArquivoRecusado;
use Prometheus\Component\Termos\Administrator\Dominio\ConferenciaDeSinonimos;
use Prometheus\Component\Termos\Administrator\Dominio\PlanoDeImportacao;
use Prometheus\Testes\Unidade\Dubles\Termos;

final class PlanoDeImportacaoTest extends TestCase
{
    #[Test]
    #[TestDox('RF-I18N-005: a importação acrescenta termos novos e sinônimos e mantém o que foi criado na tela')]
    public function planoDaImportacao(): void
    {
        $existentes = [
            'empresa'  => Termos::termo('empresa', 'Empresa', ['cliente']),
            'da_tela'  => Termos::termo('da_tela', 'Termo criado na tela'),
            'contrato' => Termos::termo('contrato', 'Contrato', ['acordo']),
        ];
        $arquivo    = [
            Termos::termo('empresa', 'Empresa', ['Cliente', 'freguês']),
            Termos::termo('contrato', 'Contrato', ['acordo']),
            Termos::termo('prospeccao', 'Prospecção'),
        ];

        $plano = PlanoDeImportacao::de($existentes, $arquivo);

        self::assertSame(['prospeccao'], array_map(fn ($t) => $t->codigo, array_values($plano->novos)));
        self::assertSame([2], array_keys($plano->novos));
        self::assertSame(['freguês'], $plano->acrescimos['empresa']->de('pt-BR'));
        self::assertArrayNotHasKey('contrato', $plano->acrescimos);
        self::assertSame(1, $plano->mantidos);
        self::assertSame(1, $plano->quantosSinonimos());
        self::assertFalse($plano->vazio());
    }

    #[Test]
    #[TestDox('RF-I18N-005: importar o mesmo dicionário de novo não muda nada')]
    public function importacaoRepetidaEVazia(): void
    {
        $termo = Termos::termo('empresa', 'Empresa', ['cliente']);

        $plano = PlanoDeImportacao::de(['empresa' => $termo], [$termo]);

        self::assertTrue($plano->vazio());
        self::assertSame(0, $plano->quantosSinonimos());
    }

    #[Test]
    #[TestDox('RF-I18N-006: o dicionário depois da importação soma os sinônimos e os termos novos')]
    public function dicionarioDepois(): void
    {
        $ativos = [5 => Termos::termo('empresa', 'Empresa', ['cliente'])];
        $plano  = PlanoDeImportacao::de(['empresa' => $ativos[5]], [
            Termos::termo('empresa', 'Empresa', ['freguês']),
            Termos::termo('prospeccao', 'Prospecção'),
        ]);

        $depois = $plano->dicionarioDepois($ativos);

        self::assertSame(['cliente', 'freguês'], $depois[5]->sinonimos->de('pt-BR'));
        self::assertSame('prospeccao', $depois['novo:prospeccao']->codigo);
    }

    #[Test]
    #[TestDox('RF-I18N-006: recusa importar termo novo que usa sinônimo proibido, com a posição no arquivo')]
    public function recusaTermoNovoComSinonimo(): void
    {
        $ativos = [5 => Termos::termo('empresa', 'Empresa', ['cliente'])];
        $plano  = PlanoDeImportacao::de(['empresa' => $ativos[5]], [
            Termos::termo('contato', 'Contato', [], 'Pessoa do cliente'),
            Termos::termo('prospeccao', 'Prospecção'),
        ]);

        try {
            $plano->conferirNovos(new ConferenciaDeSinonimos($plano->dicionarioDepois($ativos)));
            self::fail('Aceitou o termo com sinônimo proibido');
        } catch (ArquivoRecusado $e) {
            self::assertSame([[ArquivoRecusado::USA_SINONIMO, 1, 'contato: cliente']], $e->problemas);
        }
    }
}
