<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * O que cria uma prospecção (C01 a C03): a empresa, fixa depois; a porta de entrada; o Líder, que é quem registra até
 * a primeira delegação aceita (RN-02); e, se vier, a demanda que a abriu (RN-03). Os códigos e a data de abertura são
 * do sistema.
 */
final class NovaProspeccao
{
    public string $codigo = '';

    public int $numero = 0;

    public ?\DateTimeImmutable $abertura = null;

    /** O usuário do Joomla que registra (created_by), não o Líder, que é um colaborador. */
    public int $criadoPor = 0;

    public function __construct(
        public readonly int $empresaId,
        public readonly string $porta,
        public readonly int $liderId,
        public readonly int $demandaId = 0
    ) {
        if ($liderId <= 0) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::SEM_LIDER);
        }

        if (trim($porta) === '') {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::PORTA_VAZIA);
        }
    }
}
