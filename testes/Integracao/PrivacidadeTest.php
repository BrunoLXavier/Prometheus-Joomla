<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use Joomla\CMS\Event\Privacy\CanRemoveDataEvent;
use Joomla\CMS\Event\Privacy\ExportRequestEvent;
use Joomla\CMS\Event\Privacy\RemoveDataEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Component\Privacy\Administrator\Export\Domain;
use Joomla\Component\Privacy\Administrator\Removal\Status;
use Joomla\Component\Privacy\Administrator\Table\RequestTable;
use Joomla\Event\Event;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoComponent;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;

/**
 * O plugin de privacidade sobre o componente nativo: exporta e anonimiza os contatos do e-mail do titular (RD-04,
 * RS-21; especificação da entrega 2, "Plugin de privacidade"). Dados fictícios.
 */
final class PrivacidadeTest extends TesteComBanco
{
    use CadastrosFicticios;

    private const EMAIL = 'titular@exemplo.invalid';

    protected function setUp(): void
    {
        parent::setUp();
        PluginHelper::importPlugin('privacy');
        $this->comoAdministradorDoPrometheus(
            self::componente(ConfiguracaoComponent::class)->gruposDosPerfis()['administrador']
        );
    }

    #[Test]
    #[TestDox('RD-04: o pedido de remoção concluído anonimiza os contatos do e-mail, mantém as ligações e audita')]
    public function remocaoAnonimiza(): void
    {
        $empresa = $this->empresa('11222333000181', 'Alfa Beta Comércio');
        $um      = $this->contato('Titular Fictício', self::EMAIL, [$empresa => 'Gerente']);
        $dois    = $this->contato('Titular Repetido', self::EMAIL);
        $outro   = $this->contato('Outra Pessoa', 'outra@exemplo.invalid');

        $this->disparar(new RemoveDataEvent('onPrivacyRemoveData', ['subject' => $this->pedido(31), 'user' => null]));

        foreach ([$um, $dois] as $id) {
            self::assertSame('anonimizado', $this->linha('#__prometheus_contatos_contato', $id)['situacao']);
            $evento = $this->eventos(ContatosComponent::CONTEXTO, $id)[0];
            self::assertSame(AcaoAuditada::ANONIMIZACAO, $evento->acao);
            // O site de teste fala en-GB, sem arquivo do Prometheus: o motivo cai para o pt-BR, só com o número.
            self::assertSame('Pedido de privacidade nº 31', $evento->motivo);
        }

        self::assertSame('ativo', $this->linha('#__prometheus_contatos_contato', $outro)['situacao']);
        self::assertSame(1, $this->contar('#__prometheus_contatos_contato_empresa', "contato_id = {$um}"));
        $this->foraDaTrilha(self::EMAIL);
        $this->foraDaTrilha('Titular');
    }

    #[Test]
    #[TestDox('RD-04: a remoção é recusada antes, com o motivo, se um contato do e-mail está em edição por outro')]
    public function remocaoRecusadaComContatoEmEdicao(): void
    {
        $id     = $this->contato('Titular Fictício', self::EMAIL);
        $outro  = self::admin() + 1000;
        $this->db->setQuery(
            'UPDATE #__prometheus_contatos_contato SET checked_out = ' . $outro . ', checked_out_time = '
            . $this->db->quote(self::agora()) . ' WHERE id = ' . $id
        )->execute();

        $evento = new CanRemoveDataEvent('onPrivacyCanRemoveData', ['subject' => $this->pedido(32), 'user' => null]);
        $this->disparar($evento);
        $recusas = array_filter((array) $evento->getArgument('result'), fn (Status $s) => !$s->canRemove);

        self::assertCount(1, $recusas);
        self::assertNotSame('', (string) array_values($recusas)[0]->reason);
        self::assertSame('ativo', $this->linha('#__prometheus_contatos_contato', $id)['situacao']);
    }

    #[Test]
    #[TestDox('RD-04: a exportação traz os contatos do e-mail com os dados pessoais e as empresas, e nenhum outro')]
    public function exportacao(): void
    {
        $empresa = $this->empresa('11222333000181', 'Alfa Beta Comércio');
        $id      = $this->contato('Titular Fictício', self::EMAIL, [$empresa => 'Gerente']);
        $this->contato('Outra Pessoa', 'outra@exemplo.invalid');

        $evento = new ExportRequestEvent('onPrivacyExportRequest', ['subject' => $this->pedido(33), 'user' => null]);
        $this->disparar($evento);
        $dominios = array_merge(...array_values((array) $evento->getArgument('result')));
        $nossos   = array_values(array_filter($dominios, fn (Domain $d) => $d->name === 'prometheus_contatos'));

        self::assertCount(1, $nossos);
        $itens = $nossos[0]->getItems();
        self::assertCount(1, $itens);
        self::assertSame($id, (int) $itens[0]->id);

        $campos = [];

        foreach ($itens[0]->getFields() as $campo) {
            $campos[$campo->name] = $campo->value;
        }

        self::assertSame(['Titular Fictício', self::EMAIL], [$campos['nome'], $campos['email']]);
        self::assertStringContainsString('Alfa Beta Comércio — Gerente', $campos['empresas']);
    }

    private function pedido(int $id): RequestTable
    {
        $pedido        = new RequestTable($this->db);
        $pedido->id    = $id;
        $pedido->email = self::EMAIL;

        return $pedido;
    }

    private function disparar(Event $evento): void
    {
        Factory::getApplication()->getDispatcher()->dispatch($evento->getName(), $evento);
    }
}
