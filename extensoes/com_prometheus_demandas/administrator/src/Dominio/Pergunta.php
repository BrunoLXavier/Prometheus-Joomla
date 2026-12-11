<?php

namespace Prometheus\Component\Demandas\Administrator\Dominio;

/**
 * Pergunta do questionário (RF-DEM-008): o enunciado, a ajuda opcional do "?" (até 500), o papel opcional (código do
 * domínio papel_da_pergunta, um por versão) e as opções, na ordem.
 */
final class Pergunta
{
    /**
     * @param   list<Opcao>  $opcoes
     *
     * @throws  DemandaRecusada  Ajuda longa demais.
     */
    public function __construct(
        public readonly string $enunciado,
        public readonly array $opcoes,
        public readonly string $ajuda = '',
        public readonly string $papel = ''
    ) {
        if (mb_strlen($ajuda) > Opcao::AJUDA_MAXIMA) {
            throw new DemandaRecusada(DemandaRecusada::TEXTO_LONGO);
        }
    }

    /**
     * A pergunta inteira como dado, para a auditoria do rascunho: enunciado, ajuda, papel e as opções com a sigla, a
     * ajuda e os pontos ("dimensão:resultado" => pontos).
     *
     * @return  array{enunciado: string, ajuda: string, papel: string, opcoes: list<array{texto: string,
     *                sigla: string, ajuda: string, pontos: array<string, int>}>}
     */
    public function comoDado(): array
    {
        return [
            'enunciado' => $this->enunciado,
            'ajuda'     => $this->ajuda,
            'papel'     => $this->papel,
            'opcoes'    => array_map(fn (Opcao $o) => [
                'texto'  => $o->texto,
                'sigla'  => $o->sigla,
                'ajuda'  => $o->ajuda,
                'pontos' => array_combine(
                    array_map(fn (Ponto $p) => $p->dimensao . ':' . $p->resultado, $o->pontos),
                    array_map(fn (Ponto $p) => $p->pontos, $o->pontos)
                ),
            ], $this->opcoes),
        ];
    }
}
