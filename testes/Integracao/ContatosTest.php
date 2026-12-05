<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use Joomla\CMS\Plugin\PluginHelper;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Inativacao\ComandoComMotivo;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoComponent;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;
use Prometheus\Component\Contatos\Administrator\Model\ContatoModel;

/**
 * O dado pessoal do contato nunca chega à tabela da trilha, nem na alteração, na inativação, na anonimização ou no
 * lote (RD-04, decisão 5A; ponto de atenção 4 do plano), e o nome anonimizado é gravado em português (decisão 7B).
 */
final class ContatosTest extends TesteComBanco
{
    use CadastrosFicticios;

    private const CONTATOS = '#__prometheus_contatos_contato';

    protected function setUp(): void
    {
        parent::setUp();
        $this->comoAdministradorDoPrometheus(
            self::componente(ConfiguracaoComponent::class)->gruposDosPerfis()['administrador']
        );
    }

    #[Test]
    #[TestDox('RD-04: alterar nome, e-mail, telefone e observações grava na trilha a máscara, nunca o valor')]
    public function alteracaoComMascara(): void
    {
        PluginHelper::importPlugin('content');
        $id     = $this->contato('Pessoa Antiga', 'antiga@exemplo.invalid');
        $modelo = self::componente(ContatosComponent::class)->getMVCFactory()
            ->createModel('Contato', 'Administrator', ['ignore_request' => true]);
        self::assertInstanceOf(ContatoModel::class, $modelo);

        self::assertTrue($modelo->save([
            'id' => $id, 'nome' => 'Pessoa Nova', 'email' => 'nova@exemplo.invalid', 'telefone' => '(21) 1111-1111',
            'observacoes' => 'Observação nova', 'finalidade' => 'assinatura_contrato',
        ]), implode(' ', $modelo->getErrors()));

        $evento = $this->eventos(ContatosComponent::CONTEXTO, $id)[0];
        $antes  = json_decode($evento->antes, true);
        self::assertSame(AcaoAuditada::ALTERACAO, $evento->acao);

        foreach (['nome', 'email', 'telefone', 'observacoes'] as $campo) {
            self::assertSame(EventoDeAuditoria::MASCARA_PESSOAL, $antes[$campo], $campo);
            self::assertSame(EventoDeAuditoria::MASCARA_PESSOAL, json_decode($evento->depois, true)[$campo], $campo);
        }

        $pessoais = ['Pessoa Antiga', 'Pessoa Nova', 'exemplo.invalid', '0000-0000', '1111-1111', 'Observação'];

        foreach ($pessoais as $texto) {
            $this->foraDaTrilha($texto);
        }
    }

    #[Test]
    #[TestDox('RD-04: inativar contatos em lote audita cada um com o motivo, sem dado pessoal')]
    public function inativacaoEmLoteSemDadoPessoal(): void
    {
        $inativar = self::componente(ContatosComponent::class)->inativar(ContatosComponent::CONTEXTO);
        $ids      = [
            $this->contato('Pessoa Um', 'um@exemplo.invalid'),
            $this->contato('Pessoa Dois', 'dois@exemplo.invalid'),
        ];

        foreach ($ids as $id) {
            $this->abrir(self::CONTATOS, $id);
            $inativar->executar(new ComandoComMotivo($id, self::admin(), 'saiu da empresa'));

            self::assertSame('inativo', $this->linha(self::CONTATOS, $id)['situacao']);
            self::assertSame(AcaoAuditada::INATIVACAO, $this->eventos(ContatosComponent::CONTEXTO, $id)[0]->acao);
        }

        foreach (['Pessoa Um', 'Pessoa Dois', 'exemplo.invalid', '0000-0000'] as $texto) {
            $this->foraDaTrilha($texto);
        }
    }

    #[Test]
    #[TestDox('RD-04, decisão 7B: anonimizar em lote grava o nome em português, apaga o pessoal e mantém as ligações')]
    public function anonimizacaoEmLote(): void
    {
        $empresa = $this->empresa('11222333000181', 'Alfa Beta Comércio');
        $um      = $this->contato('Pessoa Um', 'um@exemplo.invalid', [$empresa => 'Diretora']);
        $dois    = $this->contato('Pessoa Dois', 'dois@exemplo.invalid');

        $contatos = self::componente(ContatosComponent::class);
        self::assertSame(2, $contatos->anonimizar([$um, $dois, $um], 'pedido do titular'));

        foreach ([$um, $dois] as $id) {
            $linha = $this->linha(self::CONTATOS, $id);
            self::assertSame('Contato anonimizado nº ' . $id, $linha['nome']);
            self::assertSame(['', '', null, null, 'anonimizado', 'pedido do titular', null], [
                $linha['email'], $linha['telefone'], $linha['observacoes'], $linha['finalidade'], $linha['situacao'],
                $linha['motivo_anonimizacao'], $linha['checked_out'],
            ]);
            self::assertSame(AcaoAuditada::ANONIMIZACAO, $this->eventos(ContatosComponent::CONTEXTO, $id)[0]->acao);
        }

        self::assertSame(1, $this->contar(
            '#__prometheus_contatos_contato_empresa',
            "contato_id = {$um} AND empresa_id = {$empresa} AND cargo = ''"
        ));

        foreach (['Pessoa Um', 'Pessoa Dois', 'exemplo.invalid', '0000-0000', 'Observação'] as $texto) {
            $this->foraDaTrilha($texto);
        }
    }

    #[Test]
    #[TestDox('RD-04: o contato já anonimizado fica fora do lote e não é contado de novo')]
    public function anonimizadoForaDoLote(): void
    {
        $contatos = self::componente(ContatosComponent::class);
        $id       = $this->contato('Pessoa Um', 'um@exemplo.invalid');
        $contatos->anonimizar([$id], 'primeira vez');

        self::assertSame(0, $contatos->anonimizar([$id], 'de novo'));
        self::assertCount(1, $this->eventos(ContatosComponent::CONTEXTO, $id));
    }
}
