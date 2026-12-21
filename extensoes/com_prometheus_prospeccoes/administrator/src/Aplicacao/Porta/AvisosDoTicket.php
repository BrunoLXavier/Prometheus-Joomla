<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta;

use Prometheus\Component\Prospeccoes\Administrator\Dominio\AvisoDoTicket;

/**
 * A faixa máxima, o ticket médio de referência, a última faixa avisada e a marca de cada pessoa da Coordenação que
 * recebeu o aviso de uma prospecção, e o aviso por e-mail (RN-11, decisões 6A e 8B).
 */
interface AvisosDoTicket
{
    /**
     * @return  AvisoDoTicket  Como está gravado, com o ticket que vale agora, as pessoas ativas da Coordenação e as que
     *                         têm a marca da faixa máxima gravada.
     */
    public function situacao(int $id): AvisoDoTicket;

    /**
     * Grava a faixa máxima (decimal na moeda base) como a última avisada, na transação de quem chama.
     */
    public function marcar(int $id, string $faixa): void;

    /**
     * Grava que a pessoa recebeu o aviso da faixa (decimal na moeda base), na transação de quem chama. A marca que
     * outra gravação pôs antes (o índice único) fica: não é erro.
     */
    public function marcarPessoa(int $id, int $usuarioId, string $faixa): void;

    /**
     * Manda o e-mail a uma pessoa, no idioma dela; a falha vai ao log.
     *
     * @return  bool  Se saiu.
     */
    public function enviarA(int $id, AvisoDoTicket $aviso, int $usuarioId): bool;

    /**
     * A vez de mandar o aviso desta prospecção, fora de transação: quem grava ao mesmo tempo espera, um pouco, que a
     * outra gravação termine de mandar e de marcar.
     *
     * @return  bool  Se tomou a vez (false: a espera passou).
     */
    public function tomarAVez(int $id): bool;

    public function liberarAVez(int $id): void;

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
