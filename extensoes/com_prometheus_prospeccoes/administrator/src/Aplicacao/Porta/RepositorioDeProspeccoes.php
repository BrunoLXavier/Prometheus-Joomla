<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta;

use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\NovaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\AvaliacaoDaTemperatura;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\FotoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Qualificacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RegistroDaApresentacao;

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

    /**
     * @return  RegistroDaApresentacao|null  Como está gravado agora; null se a prospecção não existe.
     */
    public function apresentacao(int $id): ?RegistroDaApresentacao;

    /**
     * Grava o instante em que as percepções da apresentação foram gravadas.
     *
     * @return  string|null  O instante anterior (AAAA-MM-DD hh:mm:ss, UTC), para a auditoria.
     */
    public function marcarPercepcoes(int $id, \DateTimeImmutable $quando): ?string;

    /**
     * @return  array{respostas: array<string, string|null>, abertura: string, avaliada: bool}|null  As respostas da
     *          avaliação de temperatura, o dia do registro e se já há uma avaliação completa gravada; null se a
     *          prospecção não existe.
     */
    public function respostasDaTemperatura(int $id): ?array;

    /**
     * Grava a avaliação (null: sem as seis respostas, a temperatura fica vazia), quando e em que momento; sem o
     * momento e o instante, os gravados ficam como estão.
     *
     * @return  array{temperatura: string|null, temperatura_pontos: string|null}  Como estava, para a auditoria.
     */
    public function gravarTemperatura(
        int $id,
        ?AvaliacaoDaTemperatura $avaliacao,
        ?string $momento,
        ?\DateTimeImmutable $quando
    ): array;
}
