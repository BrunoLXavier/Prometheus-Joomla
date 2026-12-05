<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Component\Empresas\Administrator\Aplicacao\AvisoDoCnpj;
use Prometheus\Component\Empresas\Administrator\Aplicacao\PedidoDeSigla;
use Prometheus\Component\Empresas\Administrator\Dominio\EmpresaRecusada;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;

/**
 * Empresas, sigla da raiz e empresa nova contra o banco (RF-ORG-001, RF-ORG-002, RF-ORG-006, RN-25; pontos de atenção
 * 1 a 3 do plano). CNPJs fictícios, com dígitos válidos.
 */
final class EmpresasTest extends TesteComBanco
{
    use CadastrosFicticios;

    private const SIGLAS = '#__prometheus_empresas_sigla_raiz';

    #[Test]
    #[TestDox('RF-ORG-001: o CNPJ colado com máscara e espaços é conferido normalizado; o já gravado é recusado')]
    public function cnpjColadoNormalizado(): void
    {
        $id       = $this->empresa('11222333000181', 'Alfa Beta Comércio');
        $conferir = self::componente(EmpresasComponent::class)->casos()->conferirCnpjNovo();

        self::assertSame('11222333000262', $conferir->executar("  11.222.333 / 0002-62\n")->numero);

        try {
            $conferir->executar(' 11 222 333 0001 81 ');
            self::fail('Aceitou CNPJ já cadastrado');
        } catch (EmpresaRecusada $e) {
            self::assertSame([EmpresaRecusada::CNPJ_REPETIDO, $id], [$e->codigo, $e->empresaId]);
        }
    }

    #[Test]
    #[TestDox('RF-ORG-005: com a unidade digitada completa, o aviso aponta a matriz da raiz')]
    public function avisoDaMatriz(): void
    {
        $matriz   = $this->empresa('11222333000181', 'Alfa Beta Comércio');
        $consulta = self::componente(EmpresasComponent::class)->casos()->consultarAvisoDoCnpj();

        $aviso = $consulta->executar('11.222.333/0002-62');
        self::assertSame([AvisoDoCnpj::MATRIZ_ENCONTRADA, $matriz], [$aviso->tipo, $aviso->empresaId]);
        self::assertSame(AvisoDoCnpj::NENHUM, $consulta->executar('11.222.333/0002-6')->tipo);
    }

    #[Test]
    #[TestDox('RF-ORG-006: a primeira empresa da raiz grava a sigla, única, e a criação entra na trilha')]
    public function siglaDaPrimeiraEmpresa(): void
    {
        $id = $this->empresa('11222333000262', 'Alfa Beta Comércio');

        self::assertSame('ABC', $this->gerarSigla('11222333', 'Alfa Beta Comércio', $id));
        self::assertSame('ABC', self::componente(EmpresasComponent::class)->sigla('11222333'));

        $evento = $this->eventos(EmpresasComponent::CONTEXTO_EMPRESA, $id)[0];
        self::assertSame(AcaoAuditada::CRIACAO, $evento->acao);
        self::assertSame(['sigla' => 'ABC', 'raiz' => '11222333'], json_decode($evento->depois, true));
    }

    #[Test]
    #[TestDox('RF-ORG-006: a matriz gravada depois da unidade herda a sigla que a unidade gerou para a raiz')]
    public function matrizHerdaASiglaDaUnidade(): void
    {
        $unidade = $this->empresa('11222333000262', 'Alfa Beta Comércio');
        $this->gerarSigla('11222333', 'Alfa Beta Comércio', $unidade);
        $matriz  = $this->empresa('11222333000181', 'Razão Social Diferente');

        self::assertSame('ABC', $this->gerarSigla('11222333', 'Razão Social Diferente', $matriz));
        self::assertSame(1, $this->contar(self::SIGLAS, "raiz = '11222333'"));
        self::assertSame([], $this->eventos(EmpresasComponent::CONTEXTO_EMPRESA, $matriz));
    }

    #[Test]
    #[TestDox('RF-ORG-006: sigla já usada por outra raiz, mesmo em minúsculas, faz a nova ganhar o próximo algarismo')]
    public function siglaRepetidaPeloIndiceUnico(): void
    {
        $this->inserirSigla('44555666', 'abc');
        $this->inserirSigla('77888999', 'ABC2');
        $id = $this->empresa('11222333000181', 'Alfa Beta Comércio');

        self::assertSame('ABC3', $this->gerarSigla('11222333', 'Alfa Beta Comércio', $id));
    }

    #[Test]
    #[TestDox('RF-ORG-006: a raiz que já tem sigla não aceita outra: a reserva acusa a raiz ocupada')]
    public function raizOcupada(): void
    {
        $this->inserirSigla('11222333', 'XYZ');
        $siglas = self::componente(EmpresasComponent::class)->casos()->siglas(self::admin());

        self::assertSame('raiz_ocupada', $siglas->reservar('11222333', 'QQQ'));
        self::assertSame('sigla_ocupada', $siglas->reservar('44555666', 'xyz'));
        self::assertSame('XYZ', $siglas->daRaizConfirmada('11222333'));
    }

    #[Test]
    #[TestDox('RN-25: a empresa é nova até ter contrato anterior ativo da raiz nos últimos 3 anos')]
    public function empresaNova(): void
    {
        $empresas = self::componente(EmpresasComponent::class);
        $id       = $this->empresa('11222333000262', 'Alfa Beta Comércio');

        self::assertSame(['nova' => true, 'contrato' => null, 'anos' => 3], $empresas->empresaNova('11222333'));

        // O contrato fora do período não conta nem aparece.
        $this->contrato($id, 'C-1', (new \DateTimeImmutable('-4 years'))->format('Y-m-d'));
        self::assertSame(['nova' => true, 'contrato' => null, 'anos' => 3], $empresas->empresaNova('11222333'));

        $recente = (new \DateTimeImmutable('-1 year'))->format('Y-m-d');
        $this->contrato($id, 'C-2', $recente);
        self::assertSame(['nova' => false, 'contrato' => $recente, 'anos' => 3], $empresas->empresaNova('11222333'));
    }

    private function contrato(int $empresa, string $numero, string $data): void
    {
        $this->inserir('#__prometheus_empresas_contrato_anterior', [
            'empresa_id' => $empresa, 'numero' => $numero, 'data' => $data, 'natureza' => 'pdi', 'origem' => 'isi_svp',
        ]);
    }

    private function inserirSigla(string $raiz, string $sigla): void
    {
        $linha = (object) ['raiz' => $raiz, 'sigla' => $sigla, 'created' => self::agora(), 'created_by' => 0];
        $this->db->insertObject(self::SIGLAS, $linha);
    }

    private function gerarSigla(string $raiz, string $razao, int $empresa): string
    {
        return self::componente(EmpresasComponent::class)->casos()->gerarSiglaDaRaiz(self::admin())
            ->executar(new PedidoDeSigla($raiz, $razao, $empresa, self::admin()));
    }
}
