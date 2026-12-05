<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Empresas;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Empresas\Administrator\Aplicacao\AvisoDoCnpj;
use Prometheus\Component\Empresas\Administrator\Aplicacao\ConferirCnpjNovo;
use Prometheus\Component\Empresas\Administrator\Aplicacao\ConferirContratoAnterior;
use Prometheus\Component\Empresas\Administrator\Aplicacao\ConferirMatrizDaUnidade;
use Prometheus\Component\Empresas\Administrator\Aplicacao\ConferirReativacaoDoContrato;
use Prometheus\Component\Empresas\Administrator\Aplicacao\ConsultarAvisoDoCnpj;
use Prometheus\Component\Empresas\Administrator\Aplicacao\ConsultarEmpresaNova;
use Prometheus\Component\Empresas\Administrator\Aplicacao\PedidoDeContrato;
use Prometheus\Component\Empresas\Administrator\Dominio\ContratoRecusado;
use Prometheus\Component\Empresas\Administrator\Dominio\EmpresaRecusada;
use Prometheus\Testes\Unidade\Dubles\EmpresasEmMemoria;
use Prometheus\Testes\Unidade\Dubles\RelogioParado;

/**
 * Casos de uso das empresas e dos contratos anteriores, com o cadastro em memória (RF-ORG-001 a 005, RN-25).
 */
final class CasosDasEmpresasTest extends TestCase
{
    private const MATRIZ  = '11222333000181';
    private const UNIDADE = '11222333000262';

    private EmpresasEmMemoria $empresas;

    private RelogioParado $relogio;

    protected function setUp(): void
    {
        $this->empresas = new EmpresasEmMemoria();
        $this->relogio  = new RelogioParado('2026-12-05 15:00:00');
        $this->empresas->empresa(1, self::MATRIZ);
    }

    #[Test]
    #[TestDox('RF-ORG-001: o CNPJ novo colado com máscara chega normalizado; o já cadastrado recusa com a empresa')]
    public function cnpjNovo(): void
    {
        $conferir = new ConferirCnpjNovo($this->empresas);

        self::assertSame(self::UNIDADE, $conferir->executar(' 11.222.333/0002-62 ')->numero);

        try {
            $conferir->executar('11 222 333 0001 81');
            self::fail('Aceitou CNPJ repetido');
        } catch (EmpresaRecusada $e) {
            self::assertSame([EmpresaRecusada::CNPJ_REPETIDO, 1], [$e->codigo, $e->empresaId]);
        }
    }

    #[Test]
    #[TestDox('RF-ORG-005: o aviso sai só com o CNPJ completo e válido: matriz encontrada ou empresa já cadastrada')]
    public function avisoDoCnpj(): void
    {
        $consultar = new ConsultarAvisoDoCnpj($this->empresas);

        self::assertSame([AvisoDoCnpj::MATRIZ_ENCONTRADA, 1], self::aviso($consultar->executar('11.222.333/0002-62')));
        self::assertSame([AvisoDoCnpj::JA_CADASTRADA, 1], self::aviso($consultar->executar('11.222.333/0001-81')));
        self::assertSame([AvisoDoCnpj::NENHUM, 0], self::aviso($consultar->executar('11.222.333/0002')));
        self::assertSame([AvisoDoCnpj::NENHUM, 0], self::aviso($consultar->executar('44.555.666/0003-43')));
        self::assertSame([AvisoDoCnpj::NENHUM, 0], self::aviso($consultar->executar('44.555.666/0001-81')));
    }

    #[Test]
    #[TestDox('RF-ORG-002: a unidade nova só nasce de uma matriz ativa')]
    public function matrizDaUnidade(): void
    {
        $conferir = new ConferirMatrizDaUnidade($this->empresas);
        $this->empresas->empresa(2, self::UNIDADE);
        $this->empresas->empresa(3, '44555666000181', false);

        $matriz = ['raiz' => '11222333', 'ordem' => '0001', 'razaoSocial' => 'Fictícia 1'];
        self::assertSame($matriz, $conferir->executar(1));
        self::assertSame(EmpresaRecusada::NAO_E_MATRIZ, self::recusaDaMatriz($conferir, 2));
        self::assertSame(EmpresaRecusada::NAO_E_MATRIZ, self::recusaDaMatriz($conferir, 99));
        self::assertSame(EmpresaRecusada::MATRIZ_INATIVA, self::recusaDaMatriz($conferir, 3));
    }

    #[Test]
    #[TestDox('RF-ORG-004: o contrato novo exige empresa ativa, data não futura e número que não se repete')]
    public function contratoNovo(): void
    {
        $conferir = new ConferirContratoAnterior($this->empresas, $this->empresas, $this->relogio);
        $this->empresas->contrato(10, 1, 'C-1', '2025-01-01');
        $this->empresas->empresa(3, '44555666000181', false);

        $conferir->executar(0, new PedidoDeContrato(1, 'isi_svp', 'C-2', '2026-12-05'));
        self::assertSame(ContratoRecusado::NUMERO_REPETIDO, $this->recusaDoContrato(0, 1, 'C-1 ', '2026-01-01'));
        self::assertSame(ContratoRecusado::DATA_FUTURA, $this->recusaDoContrato(0, 1, 'C-2', '2026-12-06'));
        self::assertSame(ContratoRecusado::EMPRESA_INATIVA, $this->recusaDoContrato(0, 3, 'C-2', '2026-01-01'));
        self::assertSame(ContratoRecusado::SEM_EMPRESA, $this->recusaDoContrato(0, 99, 'C-2', '2026-01-01'));
    }

    #[Test]
    #[TestDox('RF-ORG-004: editar o contrato mantém o próprio número; a empresa vem do contrato, mesmo inativa')]
    public function contratoExistente(): void
    {
        $this->empresas->empresa(3, '44555666000181', false);
        $this->empresas->contrato(10, 3, 'C-1', '2025-01-01');
        $this->empresas->contrato(11, 3, 'C-2', '2025-01-01');
        $this->empresas->inativarContrato(11);

        self::assertNull($this->recusaDoContrato(10, 1, 'C-1', '2025-02-01'));
        self::assertNull($this->recusaDoContrato(10, 1, 'C-2', '2025-02-01'));
    }

    #[Test]
    #[TestDox('RF-ORG-004: reativar o contrato de empresa inativa é recusado')]
    public function reativacaoDoContrato(): void
    {
        $conferir = new ConferirReativacaoDoContrato($this->empresas, $this->empresas);
        $this->empresas->empresa(3, '44555666000181', false);
        $this->empresas->contrato(10, 1, 'C-1', '2025-01-01');
        $this->empresas->inativarContrato(10);
        $this->empresas->contrato(11, 3, 'C-2', '2025-01-01');
        $this->empresas->inativarContrato(11);

        $conferir->executar(10);
        $conferir->executar(99);
        $this->expectExceptionObject(new ContratoRecusado(ContratoRecusado::EMPRESA_INATIVA));
        $conferir->executar(11);
    }

    #[Test]
    #[TestDox('RN-25: a empresa é nova sem contrato ativo da raiz nos últimos cliente.anos_cliente_novo anos')]
    public function empresaNova(): void
    {
        $consultar = new ConsultarEmpresaNova($this->empresas, $this->empresas, $this->empresas, $this->relogio);
        $this->empresas->empresa(2, self::UNIDADE);
        $this->empresas->contrato(10, 2, 'C-1', '2023-12-04');
        $this->empresas->contrato(11, 2, 'C-2', '2025-06-01');
        $this->empresas->inativarContrato(11);

        self::assertTrue($consultar->executar('11222333')->nova);

        $this->empresas->contrato(12, 2, 'C-3', '2023-12-05');
        $resultado = $consultar->executar('11222333');
        self::assertFalse($resultado->nova);
        self::assertSame('2023-12-05', $resultado->contratoMaisRecente?->format('Y-m-d'));

        $this->empresas->anos = 2;
        self::assertTrue($consultar->executar('11222333')->nova);
    }

    /**
     * @return  array{string, int}
     */
    private static function aviso(AvisoDoCnpj $aviso): array
    {
        return [$aviso->tipo, $aviso->empresaId];
    }

    private static function recusaDaMatriz(ConferirMatrizDaUnidade $conferir, int $id): ?string
    {
        try {
            $conferir->executar($id);
        } catch (EmpresaRecusada $e) {
            return $e->codigo;
        }

        return null;
    }

    private function recusaDoContrato(int $id, int $empresa, string $numero, string $data): ?string
    {
        try {
            (new ConferirContratoAnterior($this->empresas, $this->empresas, $this->relogio))
                ->executar($id, new PedidoDeContrato($empresa, 'isi_svp', $numero, $data));
        } catch (ContratoRecusado $e) {
            return $e->codigo;
        }

        return null;
    }
}
