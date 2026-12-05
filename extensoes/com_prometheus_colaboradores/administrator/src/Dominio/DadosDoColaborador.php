<?php

namespace Prometheus\Component\Colaboradores\Administrator\Dominio;

/**
 * Nome, conta de acesso e aptidões do colaborador (RF-ORG-003, decisão 2A): o nome vem da conta quando há conta; sem
 * ela, é digitado. Quem é apto a conduzir ou a executar precisa da conta para aceitar a delegação.
 */
final class DadosDoColaborador
{
    private function __construct(
        public readonly string $nome,
        public readonly int $contaId,
        public readonly bool $aptoConduzir,
        public readonly bool $aptoExecutar
    ) {
    }

    /**
     * @param   array{nome: string, conta: int, conduzir: bool, executar: bool}  $campos  O nome (o da conta, se há
     *                                                                                    conta), a conta (0: sem) e
     *                                                                                    as aptidões.
     *
     * @throws  ColaboradorRecusado  SEM_NOME ou APTO_SEM_CONTA.
     */
    public static function de(array $campos): self
    {
        $nome = trim($campos['nome']);

        if ($nome === '') {
            throw new ColaboradorRecusado(ColaboradorRecusado::SEM_NOME);
        }

        if ($campos['conta'] <= 0 && ($campos['conduzir'] || $campos['executar'])) {
            throw new ColaboradorRecusado(ColaboradorRecusado::APTO_SEM_CONTA);
        }

        return new self($nome, max(0, $campos['conta']), $campos['conduzir'], $campos['executar']);
    }
}
