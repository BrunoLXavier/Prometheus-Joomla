<?php

namespace Prometheus\Component\Demandas\Administrator\Dominio;

/**
 * As respostas a uma versão do questionário (RF-DEM-009, RF-DEM-013): para cada pergunta respondida, a opção
 * escolhida. A revisão aceita respostas faltando; gravar exige todas (exigirTodas()). Cada item guarda o texto da
 * versão em que foi dado.
 */
final class RespostasDadas
{
    /** O papel da pergunta que dá a maturidade tecnológica (valor protegido do domínio papel_da_pergunta). */
    public const MATURIDADE_TECNOLOGICA = 'maturidade_tecnologica';

    /**
     * @param   array<int, int>  $escolhas  Posição da pergunta (a partir de 0) => posição da opção (a partir de 0).
     *
     * @throws  DemandaRecusada  Opção que não existe.
     */
    public function __construct(public readonly Questionario $versao, private readonly array $escolhas)
    {
        foreach ($escolhas as $i => $opcao) {
            if (!isset($versao->perguntas[$i]->opcoes[$opcao])) {
                throw new DemandaRecusada(DemandaRecusada::OPCAO_INEXISTENTE, $i + 1);
            }
        }
    }

    /**
     * @return  list<int>  As perguntas sem resposta, numeradas a partir de 1.
     */
    public function faltam(): array
    {
        $faltam = [];

        foreach (array_keys($this->versao->perguntas) as $i) {
            if (!isset($this->escolhas[$i])) {
                $faltam[] = $i + 1;
            }
        }

        return $faltam;
    }

    /**
     * @throws  DemandaRecusada  A primeira pergunta sem resposta.
     */
    public function exigirTodas(): void
    {
        $faltam = $this->faltam();

        if ($faltam !== []) {
            throw new DemandaRecusada(DemandaRecusada::FALTA_RESPOSTA, $faltam[0]);
        }
    }

    /**
     * @return  list<Ponto>  Os pontos de todas as opções escolhidas.
     */
    public function pontos(): array
    {
        $pontos = [];

        foreach ($this->opcoesEscolhidas() as $opcao) {
            array_push($pontos, ...$opcao->pontos);
        }

        return $pontos;
    }

    /**
     * @return  array<int, array{enunciado: string, opcao: string, sigla: string, papel: string,
     *          pontos: array<string, string>}>  Posição da pergunta => o texto da versão e os pontos da opção por
     *          dimensão ("resultado=pontos", separados por vírgula; vazio sem pontos), só das respondidas.
     */
    public function itens(): array
    {
        $itens = [];

        foreach ($this->opcoesEscolhidas() as $i => $opcao) {
            $itens[$i] = [
                'enunciado' => $this->versao->perguntas[$i]->enunciado,
                'opcao'     => $opcao->texto,
                'sigla'     => $opcao->sigla,
                'papel'     => $this->versao->perguntas[$i]->papel,
                'pontos'    => $this->pontosPorDimensao($opcao),
            ];
        }

        return $itens;
    }

    /**
     * O nível do TRL respondido (RF-DEM-014): o número da sigla da opção da pergunta de maturidade tecnológica ("TRL 4"
     * dá 4); null sem a pergunta, sem resposta ou sem número na sigla. A faixa da escala, quem confere é a prospecção.
     */
    public function nivelDoTrl(): ?int
    {
        foreach ($this->itens() as $item) {
            if ($item['papel'] === self::MATURIDADE_TECNOLOGICA && preg_match('/\d+/', $item['sigla'], $nivel) === 1) {
                return (int) $nivel[0];
            }
        }

        return null;
    }

    /**
     * @return  array<int, int>  As escolhas, como vieram.
     */
    public function escolhas(): array
    {
        return $this->escolhas;
    }

    /**
     * @return  array<string, string>  Dimensão => os pontos da opção nela.
     */
    private function pontosPorDimensao(Opcao $opcao): array
    {
        $porDimensao = array_fill_keys(array_keys(Ponto::DOMINIOS), []);

        foreach ($opcao->pontos as $ponto) {
            $porDimensao[$ponto->dimensao][] = $ponto->resultado . '=' . $ponto->pontos;
        }

        return array_map(fn (array $pontos) => implode(',', $pontos), $porDimensao);
    }

    /**
     * @return  array<int, Opcao>
     */
    private function opcoesEscolhidas(): array
    {
        $opcoes = [];

        foreach ($this->versao->perguntas as $i => $pergunta) {
            if (isset($this->escolhas[$i])) {
                $opcoes[$i] = $pergunta->opcoes[$this->escolhas[$i]];
            }
        }

        return $opcoes;
    }
}
