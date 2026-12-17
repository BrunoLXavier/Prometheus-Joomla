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
     * Agenda uma vigência de hoje em diante (RF-REG-001). A vigência que contém o início da nova termina onde a nova
     * começa, e a nova fica com o fim que ela tinha: sem fim, se ela não tinha; com o fim do ano, na vigência por ano
     * civil (RN-11), que termina sem outra logo depois.
     * Qualquer outra sobreposição é recusada (cancele antes a futura). Início hoje, mas antes de agora, passa a ser
     * agora: o valor de um instante passado não muda (RD-07).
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
        $fim       = null;

        foreach ($this->vigencias as $vigencia) {
            $contem = $vigencia->inicio < $nova->inicio && $vigencia->contem($nova->inicio);

            if ($contem && !$this->seguida($vigencia)) {
                $fim      = $vigencia->fim;
                $vigencia = $vigencia->encerradaEm($nova->inicio);
            }

            $vigencias[] = $vigencia;
        }

        $vigencias[] = new Vigencia($nova->valor, $nova->inicio, $fim, $nova->motivo);

        return new self($this->codigo, $vigencias);
    }

    /**
     * @return  bool  Se outra vigência começa onde esta termina (o fim veio dela; a sem fim nunca é seguida).
     */
    private function seguida(Vigencia $vigencia): bool
    {
        foreach ($this->vigencias as $outra) {
            if ($vigencia->fim !== null && $outra->inicio == $vigencia->fim) {
                return true;
            }
        }

        return false;
    }
}
