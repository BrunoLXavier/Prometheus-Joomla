<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\SiglasDasRaizes;

/**
 * Dublê das siglas das raízes (RF-ORG-006): a raiz é a chave e a sigla é única sem diferença de maiúsculas, como os
 * índices da tabela. A corrida simula outra gravação que confirma a sigla de uma raiz entre a leitura e a reserva.
 */
final class SiglasEmMemoria implements SiglasDasRaizes
{
    /** @var array<int|string, string> Raiz => sigla (a raiz só de algarismos vira chave inteira no PHP). */
    public array $siglas = [];

    /** @var array<int|string, string> Raiz => sigla que outra gravação confirma no momento da reserva. */
    public array $corrida = [];

    /** @var list<string> As siglas tentadas, em ordem. */
    public array $tentadas = [];

    public function daRaiz(string $raiz): ?string
    {
        return $this->siglas[$raiz] ?? null;
    }

    public function daRaizConfirmada(string $raiz): ?string
    {
        return $this->siglas[$raiz] ?? null;
    }

    public function reservar(string $raiz, string $sigla): string
    {
        $this->tentadas[] = $sigla;

        if (isset($this->corrida[$raiz])) {
            $this->siglas[$raiz] = $this->corrida[$raiz];
            unset($this->corrida[$raiz]);
        }

        if (isset($this->siglas[$raiz])) {
            return self::RAIZ_OCUPADA;
        }

        if (\in_array(mb_strtoupper($sigla), array_map('mb_strtoupper', $this->siglas), true)) {
            return self::SIGLA_OCUPADA;
        }

        $this->siglas[$raiz] = $sigla;

        return self::RESERVADA;
    }
}
