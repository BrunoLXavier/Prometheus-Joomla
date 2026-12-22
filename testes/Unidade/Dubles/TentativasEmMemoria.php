<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\TentativasDeConfirmacao;

/**
 * Dublê das tentativas de confirmar um pedido de privacidade, por chave.
 */
final class TentativasEmMemoria implements TentativasDeConfirmacao
{
    /** @var array<int, array{chave: string, quando: \DateTimeImmutable}> */
    public array $linhas = [];

    private int $ultimo = 0;

    public function registrar(string $chave, \DateTimeImmutable $agora): int
    {
        $this->linhas[++$this->ultimo] = ['chave' => $chave, 'quando' => $agora];

        return $this->ultimo;
    }

    public function outrasDesde(string $chave, int $propria, \DateTimeImmutable $desde): array
    {
        $outras = [];

        foreach ($this->linhas as $id => $linha) {
            if ($id !== $propria && $linha['chave'] === $chave && $linha['quando'] >= $desde) {
                $outras[] = $linha['quando'];
            }
        }

        return $outras;
    }

    public function apagar(array $ids): void
    {
        foreach ($ids as $id) {
            unset($this->linhas[$id]);
        }
    }

    public function apagarAntesDe(\DateTimeImmutable $instante): int
    {
        $antes = \count($this->linhas);

        $this->linhas = array_filter(
            $this->linhas,
            fn (array $linha): bool => $linha['quando'] >= $instante
        );

        return $antes - \count($this->linhas);
    }

    /**
     * @return  list<string>  As chaves gravadas, na ordem.
     */
    public function chaves(): array
    {
        return array_values(array_map(fn (array $linha): string => $linha['chave'], $this->linhas));
    }
}
