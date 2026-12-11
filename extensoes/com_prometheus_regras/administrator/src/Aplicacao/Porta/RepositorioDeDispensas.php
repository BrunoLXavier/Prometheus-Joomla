<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao\Porta;

use Prometheus\Component\Regras\Administrator\Aplicacao\PedidoDeDispensa;
use Prometheus\Component\Regras\Administrator\Dominio\Dispensa;
use Prometheus\Component\Regras\Administrator\Dominio\DispensaRecusada;
use Prometheus\Component\Regras\Administrator\Dominio\Encerramento;
use Prometheus\Component\Regras\Administrator\Dominio\RegistroDispensado;

/**
 * As dispensas dos requisitos das transições (RN-71, decisão 5B) e o grupo que pode dispensar cada requisito.
 */
interface RepositorioDeDispensas
{
    /**
     * @return  int|null  O grupo de dispensa do requisito ativo (0: ninguém dispensa); null se ele não existe ou está
     *                    inativo.
     */
    public function grupoDoRequisito(int $requisitoId): ?int;

    public function temAtiva(int $requisitoId, RegistroDispensado $registro): bool;

    /**
     * @param   string  $motivo  O motivo, já conferido.
     *
     * @return  int  O número da dispensa gravada, ativa.
     *
     * @throws  DispensaRecusada  JA_DISPENSADO, quando outra ativa do mesmo registro e requisito foi gravada no meio.
     */
    public function conceder(PedidoDeDispensa $pedido, string $motivo, \DateTimeImmutable $quando): int;

    public function porId(int $id): ?Dispensa;

    /**
     * @return  list<Dispensa>  As dispensas ativas do registro, de qualquer requisito.
     */
    public function ativasDoRegistro(RegistroDispensado $registro): array;

    /**
     * @return  bool  Se encerrou; false se ela já não estava ativa (outra pessoa a encerrou nesse meio-tempo).
     */
    public function encerrar(int $dispensaId, Encerramento $encerramento): bool;
}
