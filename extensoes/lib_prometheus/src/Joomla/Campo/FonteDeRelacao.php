<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

/**
 * O que o RelacaoField lê do componente dono do registro relacionado: o rótulo do registro já escolhido. A classe
 * Extension do componente dono a implementa. A busca por texto é a tarefa <entidade>.buscar do mesmo componente, que
 * confere o token e a permissão e responde em JSON [{"value": id, "text": rótulo}], como o campo do núcleo espera.
 */
interface FonteDeRelacao
{
    /**
     * @param   string  $entidade  Entidade do componente (por exemplo empresa).
     * @param   int     $id        Registro.
     *
     * @return  string|null  Rótulo no idioma de quem vê; null se o registro não existe ou quem vê não pode vê-lo.
     */
    public function rotulo(string $entidade, int $id): ?string;
}
