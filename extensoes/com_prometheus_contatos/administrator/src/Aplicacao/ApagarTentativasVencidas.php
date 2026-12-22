<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao;

use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\LimiteDaConfirmacao;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\TentativasDeConfirmacao;

/**
 * A retenção das tentativas de confirmar um pedido de privacidade (RS-21): dado técnico, apagado quando sai da janela
 * do limite. Cada tentativa nova já apaga as velhas; esta é a da rotina diária, para as que ficariam sem tentativa
 * depois delas.
 */
final class ApagarTentativasVencidas
{
    public function __construct(
        private readonly TentativasDeConfirmacao $tentativas,
        private readonly LimiteDaConfirmacao $limite,
        private readonly Relogio $relogio
    ) {
    }

    /**
     * @return  int  Quantas apagou.
     *
     * @throws  \RuntimeException  Sem os parâmetros do limite, ou falha do banco.
     */
    public function executar(): int
    {
        $agora = $this->relogio->agora();

        return $this->tentativas->apagarAntesDe($this->limite->em($agora)->inicioDaJanela($agora));
    }
}
