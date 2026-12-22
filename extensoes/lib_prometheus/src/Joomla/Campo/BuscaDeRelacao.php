<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

/**
 * O componente dono que, além do rótulo, acha os registros pelo texto que a tela mostra (a identificação da
 * prospecção), para a busca de uma lista de outro componente que guarda só o contexto e o número do registro (a
 * lista Dispensas das Regras). A classe Extension do componente dono a implementa.
 */
interface BuscaDeRelacao extends FonteDeRelacao
{
    /**
     * @param   string  $entidade  Entidade do componente (por exemplo prospeccao).
     * @param   string  $texto     O que se digitou na busca.
     *
     * @return  list<int>  Os registros cujo rótulo contém o texto (sem diferenciar maiúsculas); vazia sem nenhum.
     */
    public function registrosDaBusca(string $entidade, string $texto): array;
}
