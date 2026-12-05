<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Colaboradores;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Colaboradores\Administrator\Dominio\AreasDoColaborador;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ColaboradorRecusado;
use Prometheus\Component\Colaboradores\Administrator\Dominio\DadosDoColaborador;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ListaLivre;
use Prometheus\Component\Colaboradores\Administrator\Dominio\PerfilDoColaborador;

/**
 * Dados, áreas, listas livres e filas esperadas do colaborador (RF-ORG-003, D-18, C34, RN-37).
 */
final class DominioDosColaboradoresTest extends TestCase
{
    #[Test]
    #[TestDox('RF-ORG-003: uma área principal e as de apoio; linha vazia não conta')]
    public function areas(): void
    {
        $areas = AreasDoColaborador::de([
            ['area' => 'iac', 'principal' => 0], ['area' => ' scf ', 'principal' => '1'], ['area' => ''],
            (object) ['area' => 'ms'],
        ]);

        self::assertSame(['scf', 'iac', 'ms'], $areas->codigos());
        self::assertSame(['scf*', 'iac', 'ms'], $areas->comoLista());
        self::assertSame(['iac'], AreasDoColaborador::gravadas('', ['iac'])->comoLista());
    }

    #[Test]
    #[TestDox('RF-ORG-003: recusa área repetida, mais de uma principal ou nenhuma principal')]
    public function areasRecusadas(): void
    {
        $casos = [
            ColaboradorRecusado::AREA_REPETIDA         => [['area' => 'scf', 'principal' => 1], ['area' => 'scf']],
            ColaboradorRecusado::MAIS_DE_UMA_PRINCIPAL => [['area' => 'scf', 'principal' => 1],
                ['area' => 'iac', 'principal' => 1]],
            ColaboradorRecusado::SEM_AREA_PRINCIPAL    => [['area' => 'scf']],
        ];

        foreach ($casos as $recusa => $linhas) {
            try {
                AreasDoColaborador::de($linhas);
                self::fail('Aceitou: ' . $recusa);
            } catch (ColaboradorRecusado $e) {
                self::assertSame($recusa, $e->codigo);
            }
        }
    }

    #[Test]
    #[TestDox('RF-ORG-003 (C34): a lista livre junta espaços, ignora vazios e não repete, sem olhar acento ou caixa')]
    public function listaLivre(): void
    {
        $itens = ['  Visão   computacional ', '', 'visao computacional', 'Straße', 'strasse', 'IA'];
        $lista = ListaLivre::de($itens, 5, 30);

        self::assertSame(['Visão computacional', 'Straße', 'IA'], $lista->itens);
        self::assertSame(['IA'], $lista->novosEmRelacaoA(ListaLivre::gravada(['Visão computacional', 'Straße'])));
        self::assertTrue($lista->igual(ListaLivre::gravada(['Visão computacional', 'Straße', 'IA'])));
        self::assertSame('aeoe', ListaLivre::chave('Æœ'));
    }

    #[Test]
    #[TestDox('RF-ORG-003 (C34): recusa a lista com item longo demais ou com itens demais')]
    public function listaLonga(): void
    {
        foreach ([[['abcdef'], 5, 5], [['a', 'b', 'c'], 2, 5]] as [$itens, $maximo, $tamanho]) {
            try {
                ListaLivre::de($itens, $maximo, $tamanho);
                self::fail('Aceitou lista longa');
            } catch (ColaboradorRecusado $e) {
                self::assertSame(ColaboradorRecusado::LISTA_LONGA, $e->codigo);
            }
        }
    }

    #[Test]
    #[TestDox('RF-ORG-003: o nome é obrigatório e quem é apto a conduzir ou executar precisa de conta de acesso')]
    public function dados(): void
    {
        $dados = DadosDoColaborador::de(['nome' => ' Pessoa Fictícia ', 'conta' => -3, 'conduzir' => false,
            'executar' => false]);
        self::assertSame(['Pessoa Fictícia', 0], [$dados->nome, $dados->contaId]);

        $recusas = [
            [' ', 5, false, ColaboradorRecusado::SEM_NOME],
            ['P', 0, true, ColaboradorRecusado::APTO_SEM_CONTA],
        ];

        foreach ($recusas as [$nome, $conta, $apto, $recusa]) {
            try {
                DadosDoColaborador::de(['nome' => $nome, 'conta' => $conta, 'conduzir' => false, 'executar' => $apto]);
                self::fail('Aceitou: ' . $recusa);
            } catch (ColaboradorRecusado $e) {
                self::assertSame($recusa, $e->codigo);
            }
        }
    }

    #[Test]
    #[TestDox('RN-37: o colaborador ativo fica nas filas de condução e de execução de cada área, conforme a aptidão')]
    public function filasDoPerfil(): void
    {
        $areas = AreasDoColaborador::gravadas('scf', ['iac']);

        self::assertSame(
            ['scf.conducao', 'scf.execucao', 'iac.conducao', 'iac.execucao'],
            array_keys((new PerfilDoColaborador(true, true, true, $areas))->filas())
        );
        $soExecutar = new PerfilDoColaborador(true, false, true, $areas);
        self::assertSame(['scf.execucao', 'iac.execucao'], array_keys($soExecutar->filas()));
        self::assertSame([], (new PerfilDoColaborador(false, true, true, $areas))->filas());
        self::assertSame([], (new PerfilDoColaborador(true, false, false, $areas))->filas());
    }
}
