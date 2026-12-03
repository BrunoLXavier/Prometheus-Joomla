<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao;

/**
 * O cadastro de moedas ou quem guarda dinheiro não respondeu (componente da configuração ausente ou desligado, ponte
 * dos eventos desligada). A regra que dependia da resposta recusa, em vez de aceitar às cegas.
 */
final class CadastroIndisponivel extends \DomainException
{
}
