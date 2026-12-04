<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Joomla\Adaptador\TransacaoJoomla;

/**
 * A transação de fora é a do próprio Prometheus, sem a do teste em volta: confere a armadilha do START TRANSACTION
 * aninhado, que confirmaria a de fora no MySQL e no MariaDB (AGENTS.md, seção 15). Apaga o que gravou no fim.
 */
final class TransacaoDeTopoTest extends TestCase
{
    private const TABELA = '#__prometheus_configuracao_dominio';

    private DatabaseInterface $db;

    protected function setUp(): void
    {
        $this->db = Factory::getContainer()->get(DatabaseInterface::class);
    }

    protected function tearDown(): void
    {
        $this->db->setQuery(
            $this->db->createQuery()->delete($this->db->quoteName(self::TABELA))
                ->where($this->db->quoteName('codigo') . " LIKE 'topo\\_%'")
        )->execute();
    }

    #[Test]
    #[TestDox('RS-08: a transação de dentro não confirma a de fora; a falha da de fora desfaz as duas')]
    public function deDentroNaoConfirmaADeFora(): void
    {
        $transacao = new TransacaoJoomla($this->db);

        try {
            $transacao->executar(function () use ($transacao): void {
                $this->dominio('topo_fora');
                $transacao->executar(fn () => $this->dominio('topo_dentro'));
                throw new \RuntimeException('falhou fora');
            });
            self::fail('A transação engoliu o erro');
        } catch (\RuntimeException) {
            self::assertSame(0, $this->contar());
        }
    }

    #[Test]
    #[TestDox('RS-08: a de dentro que falha não leva a de fora, que confirma no banco')]
    public function deForaConfirma(): void
    {
        $transacao = new TransacaoJoomla($this->db);

        $transacao->executar(function () use ($transacao): void {
            $this->dominio('topo_fora');

            try {
                $transacao->executar(function (): void {
                    $this->dominio('topo_dentro');
                    throw new \RuntimeException('falhou dentro');
                });
            } catch (\RuntimeException) {
                // Só a de dentro se desfaz.
            }
        });

        self::assertSame(1, $this->contar());
    }

    private function dominio(string $codigo): void
    {
        $agora = gmdate('Y-m-d H:i:s');
        $linha = (object) ['codigo' => $codigo, 'nome_pt_br' => $codigo, 'created' => $agora, 'modified' => $agora];
        $this->db->insertObject(self::TABELA, $linha);
    }

    private function contar(): int
    {
        return (int) $this->db->setQuery(
            $this->db->createQuery()->select('COUNT(*)')->from($this->db->quoteName(self::TABELA))
                ->where($this->db->quoteName('codigo') . " LIKE 'topo\\_%'")
        )->loadResult();
    }
}
