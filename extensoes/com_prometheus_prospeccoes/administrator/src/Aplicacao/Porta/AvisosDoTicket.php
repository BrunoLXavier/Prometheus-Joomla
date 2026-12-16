<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta;

use Prometheus\Component\Prospeccoes\Administrator\Dominio\AvisoDoTicket;

/**
 * A faixa máxima, o ticket médio de referência e a última faixa avisada de uma prospecção, e o aviso por e-mail à
 * Coordenação (RN-11, decisão 6A).
 */
interface AvisosDoTicket
{
    /**
     * @return  AvisoDoTicket  Como está gravado, com o ticket que vale agora.
     */
    public function situacao(int $id): AvisoDoTicket;

    /**
     * Grava a faixa máxima (decimal na moeda base) como a última avisada, na transação de quem chama.
     */
    public function marcar(int $id, string $faixa): void;

    /**
     * Manda o e-mail a cada pessoa ativa da Coordenação, no idioma dela; a falha vai ao log.
     *
     * @return  bool  Se saiu a todas (sem ninguém na Coordenação, não saiu).
     */
    public function enviar(int $id, AvisoDoTicket $aviso): bool;

    /**
     * Grava na trilha da prospecção, como do sistema, que o aviso saiu, com a faixa e o ticket avisados.
     */
    public function registrarEnvio(int $id, AvisoDoTicket $aviso): void;

    /**
     * @return  string|null  Quando (UTC, AAAA-MM-DD hh:mm:ss) saiu o aviso desta faixa máxima (decimal na moeda
     *          base); null se nenhum aviso dela saiu.
     */
    public function enviadoEm(int $id, string $faixa): ?string;
}
