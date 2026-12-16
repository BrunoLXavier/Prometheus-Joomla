<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Aceite;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Encerramento;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Proposta;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A Proposta, o aceite e o encerramento sem conversão lidos das colunas da prospecção (o valor final em quatro
 * colunas, valor_final_*; a data da decisão e as lições, nas duas janelas).
 */
final class FechamentoJoomla
{
    /**
     * @param   object  $linha  A linha da prospecção.
     */
    public static function proposta(object $linha): Proposta
    {
        return new Proposta(
            $linha->prazo_meses === null ? null : (int) $linha->prazo_meses,
            $linha->bolsistas_previstos === null ? null : (int) $linha->bolsistas_previstos,
            $linha->potencial_pi === null ? null : (bool) $linha->potencial_pi,
            ['clausula' => (string) $linha->clausula_pi, 'link' => (string) $linha->link_sistemas_corporativos]
        );
    }

    /**
     * @param   object  $linha  A linha da prospecção.
     */
    public static function aceite(object $linha): Aceite
    {
        $fonte = Fontes::dosCampos();

        return new Aceite($fonte === null ? null : DinheiroGravado::daLinha($fonte, $linha, 'valor_final_'), [
            'tipoEvidencia' => (string) $linha->tipo_evidencia_aceite,
            'evidencia'     => (string) $linha->evidencia_aceite,
            'dataDecisao'   => (string) $linha->data_decisao,
        ]);
    }

    /**
     * @param   object  $linha  A linha da prospecção.
     */
    public static function encerramento(object $linha): Encerramento
    {
        return new Encerramento([
            'causa'       => (string) $linha->causa_nao_conversao,
            'dataDecisao' => (string) $linha->data_decisao,
            'licoes'      => (string) $linha->licoes_aprendidas,
        ]);
    }
}
