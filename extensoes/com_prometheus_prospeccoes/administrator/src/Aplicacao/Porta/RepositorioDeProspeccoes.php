<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta;

use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\NovaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\FotoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Qualificacao;

/**
 * As prospecções gravadas. Os métodos que escrevem rodam dentro da transação de quem chama.
 */
interface RepositorioDeProspeccoes
{
    /**
     * Próximo sequencial do escopo no ano: '' para o código interno, a raiz do CNPJ para o número da empresa.
     */
    public function proximoSequencial(string $escopo, int $ano): int;

    /**
     * @return  int  O id da prospecção criada.
     */
    public function criar(NovaProspeccao $nova): int;

    /**
     * Trava a prospecção até o fim da transação (a segunda transição espera a primeira terminar).
     *
     * @return  string|null  O status atual; null se não existe.
     */
    public function travar(int $id): ?string;

    /**
     * @return  FotoDaProspeccao|null  Como está gravada agora; null se não existe.
     */
    public function foto(int $id): ?FotoDaProspeccao;

    /**
     * @return  array<string, mixed>  Os campos da qualificação como estão, para a auditoria.
     */
    public function gravarQualificacao(int $id, Qualificacao $qualificacao): array;

    /**
     * @return  int  O Líder anterior.
     */
    public function trocarLider(int $id, int $colaboradorId): int;
}
