<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao;

/**
 * O colaborador que se quer gravar, como veio do formulário, e se quem grava pode ligar a conta de acesso (só o
 * Administrador, manual 7.2.16).
 */
final class PedidoDeColaborador
{
    /**
     * @param   int                   $id              O colaborador; 0 se é novo.
     * @param   array<string, mixed>  $campos          nome, usuario_id (ausente: fica a gravada), apto_conduzir e
     *                                                 apto_executar.
     * @param   array<string, mixed>  $perfil          areas (linhas com area e principal), competencias e setores.
     * @param   bool                  $podeLigarConta  Se quem grava pode mudar a conta de acesso.
     */
    public function __construct(
        public readonly int $id,
        public readonly array $campos,
        public readonly array $perfil,
        public readonly bool $podeLigarConta
    ) {
    }
}
