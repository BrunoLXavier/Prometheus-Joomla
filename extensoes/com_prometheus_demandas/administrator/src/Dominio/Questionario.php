<?php

namespace Prometheus\Component\Demandas\Administrator\Dominio;

/**
 * Uma versão do questionário de qualificação (RF-DEM-008, RN-26, RN-60): só o rascunho muda; publicar põe a versão em
 * uso e arquiva a anterior. As conferências recebem do caso de uso quais resultados e papéis o domínio aceita.
 */
final class Questionario
{
    public const RASCUNHO  = 'rascunho';
    public const PUBLICADA = 'publicada';
    public const ARQUIVADA = 'arquivada';

    public const OPCOES_MINIMAS = 2;

    /**
     * @param   list<Pergunta>  $perguntas
     */
    public function __construct(
        public readonly int $id,
        public readonly int $numero,
        public readonly string $situacao,
        public readonly array $perguntas
    ) {
    }

    public function rascunho(): bool
    {
        return $this->situacao === self::RASCUNHO;
    }

    /**
     * @param   list<Pergunta>  $perguntas
     */
    public function comPerguntas(array $perguntas): self
    {
        return new self($this->id, $this->numero, $this->situacao, $perguntas);
    }

    /**
     * O que nem o rascunho pode ter: resultado ou papel fora do domínio e o mesmo papel em duas perguntas.
     *
     * @param   \Closure(string, string): bool  $aceitaResultado  Dimensão e resultado.
     * @param   \Closure(string): bool          $aceitaPapel
     *
     * @throws  DemandaRecusada
     */
    public function conferirRascunho(\Closure $aceitaResultado, \Closure $aceitaPapel): void
    {
        $papeis = [];

        foreach ($this->perguntas as $i => $pergunta) {
            foreach ($pergunta->opcoes as $opcao) {
                foreach ($opcao->pontos as $ponto) {
                    if (!$aceitaResultado($ponto->dimensao, $ponto->resultado)) {
                        throw new DemandaRecusada(DemandaRecusada::RESULTADO_DESCONHECIDO, $i + 1);
                    }
                }
            }

            if ($pergunta->papel === '') {
                continue;
            }

            if (!$aceitaPapel($pergunta->papel)) {
                throw new DemandaRecusada(DemandaRecusada::PAPEL_DESCONHECIDO, $i + 1);
            }

            if (isset($papeis[$pergunta->papel])) {
                throw new DemandaRecusada(DemandaRecusada::PAPEL_REPETIDO, $i + 1);
            }

            $papeis[$pergunta->papel] = true;
        }
    }

    /**
     * A conferência ao publicar: ao menos uma pergunta, cada uma com enunciado e duas opções com texto, além do que o
     * rascunho já exige. Pergunta sem pontos (informativa) vale.
     *
     * @param   \Closure(string, string): bool  $aceitaResultado
     * @param   \Closure(string): bool          $aceitaPapel
     *
     * @throws  DemandaRecusada
     */
    public function conferirParaPublicar(\Closure $aceitaResultado, \Closure $aceitaPapel): void
    {
        if ($this->perguntas === []) {
            throw new DemandaRecusada(DemandaRecusada::SEM_PERGUNTAS);
        }

        foreach ($this->perguntas as $i => $pergunta) {
            if (trim($pergunta->enunciado) === '') {
                throw new DemandaRecusada(DemandaRecusada::ENUNCIADO_VAZIO, $i + 1);
            }

            if (\count($pergunta->opcoes) < self::OPCOES_MINIMAS) {
                throw new DemandaRecusada(DemandaRecusada::POUCAS_OPCOES, $i + 1);
            }

            foreach ($pergunta->opcoes as $opcao) {
                if (trim($opcao->texto) === '') {
                    throw new DemandaRecusada(DemandaRecusada::OPCAO_VAZIA, $i + 1);
                }
            }
        }

        $this->conferirRascunho($aceitaResultado, $aceitaPapel);
    }
}
