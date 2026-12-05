<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Contatos;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Contatos\Administrator\Dominio\ContatoRecusado;
use Prometheus\Component\Contatos\Administrator\Dominio\DadosDoContato;
use Prometheus\Component\Contatos\Administrator\Dominio\EmpresasDoContato;

/**
 * Os dados obrigatórios do contato e as empresas a que ele se liga (RD-04, manual 7.4).
 */
final class DominioDosContatosTest extends TestCase
{
    /**
     * @return  array<string, array{array<string, string>, string}>
     */
    public static function incompletos(): array
    {
        $completo = ['nome' => 'Pessoa Fictícia', 'email' => 'pessoa@exemplo.invalid', 'telefone' => '',
            'finalidade' => 'prospeccao_relacionamento'];

        return [
            'sem nome'                 => [['nome' => '  '] + $completo, ContatoRecusado::SEM_NOME],
            'sem finalidade'           => [['finalidade' => ''] + $completo, ContatoRecusado::SEM_FINALIDADE],
            'sem e-mail nem telefone'  => [['email' => ' '] + $completo, ContatoRecusado::SEM_EMAIL_NEM_TELEFONE],
            'nada'                     => [[], ContatoRecusado::SEM_NOME],
        ];
    }

    /**
     * @param   array<string, string>  $campos
     */
    #[Test]
    #[DataProvider('incompletos')]
    #[TestDox('RD-04: recusa o contato sem nome, sem finalidade ou sem e-mail e sem telefone')]
    public function recusaIncompleto(array $campos, string $recusa): void
    {
        $this->expectExceptionObject(new ContatoRecusado($recusa));

        DadosDoContato::de($campos);
    }

    #[Test]
    #[TestDox('RD-04: basta o e-mail ou o telefone')]
    public function emailOuTelefone(): void
    {
        $base = ['nome' => 'Pessoa Fictícia', 'finalidade' => 'assinatura_contrato'];

        self::assertSame('', DadosDoContato::de($base + ['telefone' => '(21) 0000-0000'])->email);
        self::assertSame('', DadosDoContato::de($base + ['email' => 'pessoa@exemplo.invalid'])->telefone);
    }

    #[Test]
    #[TestDox('RD-04: as empresas do contato ignoram linha sem empresa, tiram os espaços do cargo e não se repetem')]
    public function empresasDoContato(): void
    {
        $empresas = EmpresasDoContato::de([
            ['empresa_id' => '7', 'cargo' => ' Diretora '],
            ['empresa_id' => '', 'cargo' => 'sem empresa'],
            'linha estranha',
            ['empresa_id' => 3],
        ]);

        self::assertSame([7 => 'Diretora', 3 => ''], $empresas->cargos);
        self::assertSame('3:; 7:Diretora', $empresas->comoTexto());

        $this->expectExceptionObject(new ContatoRecusado(ContatoRecusado::EMPRESA_REPETIDA));
        EmpresasDoContato::de([['empresa_id' => 7], ['empresa_id' => '7', 'cargo' => 'outro']]);
    }

    #[Test]
    #[TestDox('RD-04: compara as ligações sem a ordem e diz quais empresas são novas')]
    public function comparaLigacoes(): void
    {
        $antes  = EmpresasDoContato::gravadas([3 => 'Gerente', 7 => '']);
        $depois = EmpresasDoContato::gravadas([7 => '', 3 => 'Gerente', 9 => 'Analista']);

        self::assertTrue($antes->igual(EmpresasDoContato::gravadas([7 => '', 3 => 'Gerente'])));
        self::assertFalse($antes->igual(EmpresasDoContato::gravadas([3 => 'Diretor', 7 => ''])));
        self::assertSame([9], $depois->novasEmRelacaoA($antes));
        self::assertSame([], $antes->novasEmRelacaoA($depois));
    }
}
