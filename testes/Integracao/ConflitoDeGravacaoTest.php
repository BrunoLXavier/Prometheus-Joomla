<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\Exception\ExecutionFailureException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;
use Prometheus\Component\Delegacao\Administrator\Infraestrutura\ConflitoDeGravacao;

/**
 * O conflito de gravação simultânea que a Delegação traduz em recusa de negócio (tarefa 3.18): o erro 1020 do
 * MariaDB com innodb_snapshot_isolation, o impasse 1213 e o SQLSTATE 40001 do PDO. RF-DEL-005, RN-37.
 */
final class ConflitoDeGravacaoTest extends TestCase
{
    private const FILA = '#__prometheus_colaboradores_fila';

    #[Test]
    #[TestDox('RN-37: a leitura travada de linha que outra conexão confirmou depois da foto vira a recusa SIMULTANEA')]
    public function leituraDesatualizadaDoBanco(): void
    {
        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $outra  = $this->outraConexao();
        $tabela = $db->replacePrefix(self::FILA);
        $id     = (int) $db->setQuery('SELECT MIN(id) FROM ' . $tabela)->loadResult();
        $erro   = null;

        $db->transactionStart();

        try {
            // A foto desta transação nasce na primeira leitura; a outra conexão confirma uma versão nova depois dela.
            $db->setQuery('SELECT versao FROM ' . $tabela . ' WHERE id = ' . $id)->loadResult();
            $outra->query('UPDATE ' . $tabela . ' SET versao = versao + 1 WHERE id = ' . $id);
            $db->setQuery('SELECT versao FROM ' . $tabela . ' WHERE id = ' . $id . ' FOR UPDATE')->loadResult();
        } catch (ExecutionFailureException $e) {
            $erro = $e;
        } finally {
            $db->transactionRollback();
            $outra->query('UPDATE ' . $tabela . ' SET versao = versao - 1 WHERE id = ' . $id);
            $outra->close();
        }

        self::assertInstanceOf(ExecutionFailureException::class, $erro, 'O banco não acusou a leitura desatualizada');
        self::assertSame(1020, $erro->getCode());
        self::assertSame(DelegacaoRecusada::SIMULTANEA, ConflitoDeGravacao::de($erro)?->codigo);
    }

    #[Test]
    #[TestDox('RN-37: o impasse (1213) e o SQLSTATE 40001 do PDO também viram SIMULTANEA; outro erro do banco, não')]
    public function outrosCodigos(): void
    {
        $pdo            = new \PDOException('impasse');
        $pdo->errorInfo = ['40001', 1213, 'Deadlock found'];

        foreach (
            [
                new \RuntimeException('impasse', 1213),
                new \RuntimeException('de cima', 0, new \RuntimeException('de baixo', 1020)),
                new ExecutionFailureException('consulta', 'pdo', 0, $pdo),
                new \RuntimeException('sqlstate', 40001),
            ] as $erro
        ) {
            $recusa = ConflitoDeGravacao::de($erro);
            self::assertSame(DelegacaoRecusada::SIMULTANEA, $recusa?->codigo, $erro->getMessage());
        }

        self::assertNull(ConflitoDeGravacao::de(new \RuntimeException('chave repetida', 1062)));
        self::assertNull(ConflitoDeGravacao::de(new \RuntimeException('sem código')));
    }

    private function outraConexao(): \mysqli
    {
        $app = Factory::getApplication();

        return new \mysqli(
            (string) $app->get('host'),
            (string) $app->get('user'),
            (string) $app->get('password'),
            (string) $app->get('db')
        );
    }
}
