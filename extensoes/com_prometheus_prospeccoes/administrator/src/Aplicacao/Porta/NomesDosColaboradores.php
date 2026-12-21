<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta;

/**
 * O nome de um colaborador, lido do cadastro dele, para a trilha da troca do responsável pela execução (RN-35,
 * decisão 5B), que o guarda com o evento.
 */
interface NomesDosColaboradores
{
    /**
     * @return  string  O nome; vazio se o colaborador não existe.
     */
    public function nome(int $colaboradorId): string;
}
