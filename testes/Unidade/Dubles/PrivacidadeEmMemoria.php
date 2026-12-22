<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\CodigoDoPedido;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\PedidosDePrivacidade;
use Prometheus\Component\Contatos\Administrator\Dominio\PedidoPendente;

/**
 * Dublê dos pedidos de privacidade do núcleo e da conferência do código: o hash do código "x" é "hash:x". Anota
 * cada conferência com o número de tentativas já gravadas naquele instante, para o teste ver a ordem.
 */
final class PrivacidadeEmMemoria implements PedidosDePrivacidade, CodigoDoPedido, ParticipaDaTransacao
{
    /** @var array<int, array{email: string, hash: string, geradoEm: ?\DateTimeImmutable, status: int}> */
    public array $pedidos = [];

    /** @var list<array{hash: string, tentativas: int}> */
    public array $conferencias = [];

    /** Simula outra requisição que tirou o pedido de pendente entre a leitura e a gravação. */
    public bool $outraJaConfirmou = false;

    public function __construct(private readonly TentativasEmMemoria $tentativas)
    {
    }

    public function pedido(int $id, string $email, string $codigo, ?string $geradoEm): void
    {
        $this->pedidos[$id] = [
            'email'    => $email,
            'hash'     => $codigo === '' ? '' : 'hash:' . $codigo,
            'geradoEm' => $geradoEm === null ? null : new \DateTimeImmutable($geradoEm, new \DateTimeZone('UTC')),
            'status'   => 0,
        ];
    }

    public function pendentesDoEmail(string $email): array
    {
        $pendentes = [];

        foreach ($this->pedidos as $id => $pedido) {
            if ($pedido['status'] === 0 && $this->formaDoEmail($pedido['email']) === $this->formaDoEmail($email)) {
                $pendentes[] = new PedidoPendente($id, $pedido['hash'], $pedido['geradoEm']);
            }
        }

        return $pendentes;
    }

    /**
     * Como a colação da busca: sem caixa e sem acento.
     */
    public function formaDoEmail(string $email): string
    {
        return strtr(mb_strtolower($email), ['á' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o',
            'ô' => 'o', 'ú' => 'u', 'ç' => 'c']);
    }

    public function confirmar(int $id): bool
    {
        if ($this->outraJaConfirmou || $this->pedidos[$id]['status'] !== 0) {
            return false;
        }

        $this->pedidos[$id]['status'] = 1;
        $this->pedidos[$id]['hash']   = '';

        return true;
    }

    public function invalidar(int $id): void
    {
        $this->pedidos[$id]['status'] = -1;
        $this->pedidos[$id]['hash']   = '';
    }

    public function confere(string $codigo, string $hash): bool
    {
        $this->conferencias[] = ['hash' => $hash, 'tentativas' => \count($this->tentativas->linhas)];

        return $hash !== '' && $hash === 'hash:' . $codigo;
    }

    /**
     * @return  list<int>  O status de cada pedido, pelo número.
     */
    public function status(): array
    {
        return array_map(fn (array $pedido): int => $pedido['status'], $this->pedidos);
    }

    public function estado(): array
    {
        return ['pedidos' => $this->pedidos];
    }

    public function restaurar(array $estado): void
    {
        $this->pedidos = $estado['pedidos'];
    }
}
