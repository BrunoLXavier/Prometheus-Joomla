<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao\Porta;

/**
 * Porta das tentativas de confirmar um pedido de privacidade, por chave (endereço IP ou e-mail). É dado técnico: a
 * tentativa que saiu da janela é apagada.
 */
interface TentativasDeConfirmacao
{
    /**
     * @return  int  O número da tentativa gravada.
     */
    public function registrar(string $chave, \DateTimeImmutable $agora): int;

    /**
     * @return  list<\DateTimeImmutable>  As tentativas da chave desde o instante, menos a de número $propria.
     */
    public function outrasDesde(string $chave, int $propria, \DateTimeImmutable $desde): array;

    /**
     * @param   list<int>  $ids  Tentativas a apagar.
     */
    public function apagar(array $ids): void;

    /**
     * A retenção: apaga as tentativas anteriores ao instante, de todas as chaves.
     *
     * @return  int  Quantas apagou.
     */
    public function apagarAntesDe(\DateTimeImmutable $instante): int;
}
