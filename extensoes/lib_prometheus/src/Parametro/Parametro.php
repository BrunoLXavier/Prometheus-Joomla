<?php

namespace Prometheus\Biblioteca\Parametro;

/**
 * Parâmetro de regra com vigências (RD-07, RF-REG-005). Nada se apaga nem se sobrescreve: mudar o valor é agendar
 * uma vigência nova, e o valor de um instante passado não muda.
 */
final class Parametro
{
    /**
     * @var  list<Vigencia>  Em ordem de início.
     */
    private array $vigencias;

    /**
     * @param   string          $codigo     Código do parâmetro (por exemplo bloqueio.expira_minutos).
     * @param   list<Vigencia>  $vigencias  Vigências, em qualquer ordem, sem sobreposição.
     *
     * @throws  VigenciaRecusada
     */
    public function __construct(public readonly string $codigo, array $vigencias)
    {
        usort($vigencias, fn (Vigencia $a, Vigencia $b) => $a->inicio <=> $b->inicio);

        for ($i = 1; $i < \count($vigencias); $i++) {
            if ($vigencias[$i]->sobrepoe($vigencias[$i - 1])) {
                throw new VigenciaRecusada(VigenciaRecusada::SOBREPOSICAO);
            }
        }

        $this->vigencias = $vigencias;
    }

    /**
     * @return  list<Vigencia>  Em ordem de início.
     */
    public function vigencias(): array
    {
        return $this->vigencias;
    }

    /**
     * @param   \DateTimeImmutable  $instante  Quando.
     *
     * @return  string
     *
     * @throws  VigenciaRecusada  Nenhuma vigência contém o instante.
     */
    public function valorEm(\DateTimeImmutable $instante): string
    {
        foreach ($this->vigencias as $vigencia) {
            if ($vigencia->contem($instante)) {
                return $vigencia->valor;
            }
        }

        throw new VigenciaRecusada(VigenciaRecusada::SEM_VIGENCIA);
    }

    /**
     * @param   \DateTimeImmutable  $hoje  Agora.
     *
     * @return  Vigencia|null  A primeira vigência que ainda vai começar.
     */
    public function proxima(\DateTimeImmutable $hoje): ?Vigencia
    {
        foreach ($this->vigencias as $vigencia) {
            if ($vigencia->inicio > $hoje) {
                return $vigencia;
            }
        }

        return null;
    }

    /**
     * Agenda uma vigência de hoje em diante, sem fim (RF-REG-001): o fim só é posto aqui, ao encerrar a anterior. A
     * vigência sem fim que começou antes termina onde a nova começa; qualquer outra sobreposição é recusada (cancele
     * antes a futura). Início hoje, mas antes de agora, passa a ser agora: o valor de um instante passado não muda
     * (RD-07).
     *
     * @param   Vigencia            $nova  Vigência nova, sem fim.
     * @param   \DateTimeImmutable  $hoje  Agora; o dia é o do fuso do início da nova.
     *
     * @return  self
     *
     * @throws  VigenciaRecusada
     */
    public function agendar(Vigencia $nova, \DateTimeImmutable $hoje): self
    {
        if ($nova->fim !== null) {
            throw new VigenciaRecusada(VigenciaRecusada::AGENDADA_COM_FIM);
        }

        $diaDeHoje = $hoje->setTimezone($nova->inicio->getTimezone())->format('Y-m-d');

        if ($nova->inicio->format('Y-m-d') < $diaDeHoje) {
            throw new VigenciaRecusada(VigenciaRecusada::INICIO_NO_PASSADO);
        }

        if ($nova->inicio < $hoje) {
            $nova = new Vigencia($nova->valor, $hoje, null, $nova->motivo);
        }

        $vigencias = [];

        foreach ($this->vigencias as $vigencia) {
            $vigencias[] = $vigencia->fim === null && $vigencia->inicio < $nova->inicio
                ? $vigencia->encerradaEm($nova->inicio)
                : $vigencia;
        }

        $vigencias[] = $nova;

        return new self($this->codigo, $vigencias);
    }
}
