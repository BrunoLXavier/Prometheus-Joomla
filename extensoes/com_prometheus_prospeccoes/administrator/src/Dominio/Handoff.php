<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O handoff da prospecção Aceita (RN-40, D-15, decisão 5C): concluído com a execução aceita (o responsável e a data
 * da delegação gravados), a passagem à execução completa (RN-30) e uma marca ativa em cada item ativo do domínio
 * item_handoff, menos o do responsável, que a delegação aceita cumpre sozinha. Calculado a cada leitura, sem status
 * novo: o item novo do domínio entra pendente; o inativado deixa de contar.
 */
final class Handoff
{
    /** O item que a delegação da execução aceita cumpre, sem marca à mão (protegido no domínio). */
    public const RESPONSAVEL_DELEGADO = 'responsavel_delegado';

    /** @var list<string>  Os itens que se marcam, na ordem do domínio. */
    public readonly array $itens;

    /**
     * @param   list<string>           $itensAtivos  Os códigos ativos do domínio item_handoff, na ordem dele.
     * @param   array<string, string>  $marcas       Item => data (AAAA-MM-DD) da marca ativa.
     */
    public function __construct(
        public readonly bool $execucaoAceita,
        public readonly PassagemAExecucao $passagem,
        array $itensAtivos,
        public readonly array $marcas
    ) {
        $this->itens = array_values(array_filter(
            $itensAtivos,
            fn (string $item) => $item !== self::RESPONSAVEL_DELEGADO
        ));
    }

    public function marcado(string $item): bool
    {
        return isset($this->marcas[$item]);
    }

    /**
     * @return  list<string>  Os itens ativos ainda sem marca.
     */
    public function pendentes(): array
    {
        return array_values(array_filter($this->itens, fn (string $item) => !$this->marcado($item)));
    }

    public function concluido(): bool
    {
        return $this->execucaoAceita && $this->passagem->completa() && $this->pendentes() === [];
    }

    /**
     * @return  string|null  A data da última marca dos itens ativos, AAAA-MM-DD; null se não concluído ou sem marca.
     */
    public function concluidoEm(): ?string
    {
        $datas = array_values(array_intersect_key($this->marcas, array_flip($this->itens)));

        return $this->concluido() && $datas !== [] ? max($datas) : null;
    }
}
