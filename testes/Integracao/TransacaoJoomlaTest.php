<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Biblioteca\Joomla\Adaptador\TransacaoJoomla;

final class TransacaoJoomlaTest extends TesteComBanco
{
    private const TABELA = '#__prometheus_configuracao_dominio';

    #[Test]
    #[TestDox('RS-08: a transação confirma a gravação e a auditoria juntas')]
    public function confirma(): void
    {
        (new TransacaoJoomla($this->db))->executar(fn () => $this->dominio('confirmado'));

        self::assertSame(1, $this->contar(self::TABELA, "codigo = 'confirmado'"));
    }

    #[Test]
    #[TestDox('RS-08: se o trabalho falha, a transação desfaz tudo e repassa o erro')]
    public function desfaz(): void
    {
        try {
            (new TransacaoJoomla($this->db))->executar(function (): void {
                $this->dominio('desfeito');
                throw new \RuntimeException('falhou depois de gravar');
            });
            self::fail('A transação engoliu o erro');
        } catch (\RuntimeException $e) {
            self::assertSame('falhou depois de gravar', $e->getMessage());
        }

        self::assertSame(0, $this->contar(self::TABELA, "codigo = 'desfeito'"));
    }

    #[Test]
    #[TestDox('RS-08: a transação de dentro que falha desfaz só o que é dela; a de fora confirma o resto')]
    public function aninhada(): void
    {
        $transacao = new TransacaoJoomla($this->db);

        $transacao->executar(function () use ($transacao): void {
            $this->dominio('de_fora');

            try {
                $transacao->executar(function (): void {
                    $this->dominio('de_dentro');
                    throw new \RuntimeException('falhou dentro');
                });
            } catch (\RuntimeException) {
                // A de fora segue: só a de dentro se desfaz.
            }
        });

        self::assertSame(1, $this->contar(self::TABELA, "codigo = 'de_fora'"));
        self::assertSame(0, $this->contar(self::TABELA, "codigo = 'de_dentro'"));
    }

    #[Test]
    #[TestDox('RS-08: a falha da de fora desfaz também o que a de dentro já tinha confirmado')]
    public function foraDesfazDentro(): void
    {
        $transacao = new TransacaoJoomla($this->db);

        try {
            $transacao->executar(function () use ($transacao): void {
                $transacao->executar(fn () => $this->dominio('de_dentro'));
                throw new \RuntimeException('falhou fora');
            });
            self::fail('A transação engoliu o erro');
        } catch (\RuntimeException) {
            self::assertSame(0, $this->contar(self::TABELA, "codigo = 'de_dentro'"));
        }
    }

    private function dominio(string $codigo): void
    {
        $this->inserir(self::TABELA, ['codigo' => $codigo, 'nome_pt_br' => 'Domínio ' . $codigo]);
    }
}
