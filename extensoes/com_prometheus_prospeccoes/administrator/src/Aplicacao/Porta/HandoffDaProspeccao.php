<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta;

/**
 * O checklist de handoff da prospecção Aceita (C31, RN-40): os itens do domínio item_handoff (Configuração) e as
 * marcas, numa tabela própria, uma ativa por item; desmarcar inativa a marca, e marcar de novo cria outra. Os métodos
 * que escrevem rodam dentro da transação de quem chama.
 */
interface HandoffDaProspeccao
{
    /**
     * @return  list<string>  Os códigos ativos do domínio item_handoff, na ordem dele.
     */
    public function itensAtivos(): array;

    /**
     * @return  array<string, array{data: string, observacao: string, autor: int, instante: string}>  Item => a marca
     *          ativa (data AAAA-MM-DD; instante em UTC).
     */
    public function marcas(int $id): array;

    /**
     * @param   array{data: string, observacao: string, autor: int, instante: string}  $marca
     *
     * @throws  \DomainException  O item já tem marca ativa (outra gravação chegou antes).
     */
    public function marcar(int $id, string $item, array $marca): void;

    public function desmarcar(int $id, string $item): void;
}
