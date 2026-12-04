<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Biblioteca\Auditoria\HistoricoNaoGravado;
use Prometheus\Biblioteca\Auditoria\MudancaDeStatus;
use Prometheus\Component\Auditoria\Administrator\Aplicacao\Porta\HistoricoDeStatus;

/**
 * Dublê do histórico de status (RN-73): guarda as mudanças e, se pedido, falha como a gravação no banco.
 */
final class HistoricoEmMemoria implements HistoricoDeStatus, ParticipaDaTransacao
{
    /** @var list<MudancaDeStatus> */
    public array $mudancas = [];

    public bool $falhar = false;

    public function registrar(MudancaDeStatus $mudanca): void
    {
        if ($this->falhar) {
            throw new HistoricoNaoGravado('histórico fora do ar');
        }

        $this->mudancas[] = $mudanca;
    }

    public function estado(): array
    {
        return ['mudancas' => $this->mudancas];
    }

    public function restaurar(array $estado): void
    {
        $this->mudancas = $estado['mudancas'];
    }
}
