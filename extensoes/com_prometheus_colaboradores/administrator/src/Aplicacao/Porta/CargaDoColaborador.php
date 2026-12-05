<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta;

/**
 * Porta da carga do colaborador (RN-34, RN-35, RN-78, D-18): calculada a partir das prospecções e dos projetos, nunca
 * digitada. Até a entrega 3 não há prospecção no sistema, e a resposta é "sem dado" (null), que a tela mostra como "—".
 */
interface CargaDoColaborador
{
    /**
     * @return  int|null  Prospecções abertas, a partir de Apresentação, em que ele é Líder; null sem dado.
     */
    public function prospeccoesConduzidas(int $colaboradorId): ?int;

    /**
     * @return  int|null  Projetos em execução sob a responsabilidade dele; null sem dado.
     */
    public function projetosEmExecucao(int $colaboradorId): ?int;
}
