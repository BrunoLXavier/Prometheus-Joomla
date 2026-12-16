<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\AvisosDoTicket;

/**
 * O aviso à Coordenação da faixa máxima acima do ticket médio de referência (RN-11, RF-TEC-003, decisão 6A), em dois
 * passos: na transação da gravação da Solução técnica (com a prospecção já travada por quem grava), decide se avisa e
 * grava a faixa como a última avisada; depois da gravação confirmada, manda o e-mail. O envio nunca fica dentro da
 * transação: a falha dele não desfaz a gravação, vai ao log e à mensagem da tela.
 */
final class AvisarTicket
{
    public function __construct(private readonly AvisosDoTicket $avisos)
    {
    }

    /**
     * @return  bool  Se é para avisar (a faixa máxima passa do ticket e é diferente da última avisada).
     */
    public function marcar(int $id): bool
    {
        $aviso = $this->avisos->situacao($id);

        if (!$aviso->avisar()) {
            return false;
        }

        $this->avisos->marcar($id, (string) $aviso->maxima);

        return true;
    }

    /**
     * Saindo a todas, o aviso entra na trilha da prospecção, de onde a ficha diz quando a Coordenação foi avisada.
     *
     * @return  bool  Se o e-mail saiu a todas as pessoas ativas da Coordenação.
     */
    public function enviar(int $id): bool
    {
        $aviso = $this->avisos->situacao($id);

        if (!$this->avisos->enviar($id, $aviso)) {
            return false;
        }

        $this->avisos->registrarEnvio($id, $aviso);

        return true;
    }
}
