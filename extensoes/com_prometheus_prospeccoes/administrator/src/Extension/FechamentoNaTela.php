<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Campo\DinheiroNaTela;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Aceite;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Proposta;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaProposta as DaProposta;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDoAceite as DoAceite;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDoEncerramento as DoEncerramento;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\FechamentoJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\Tabelas;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A Proposta, o aceite e o encerramento para o quadro da ficha (a visão não usa o domínio): a linha de cada item
 * feito das etapas 5 e 6 e da saída sem conversão.
 */
final class FechamentoNaTela
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  array<string, string>  Requisito feito => o dado que o cumpriu, escapado.
     */
    public function feitos(int $id): array
    {
        $db    = $this->db;
        $linha = $db->setQuery(
            $db->createQuery()
                ->select('*')
                ->from($db->quoteName(Tabelas::PROSPECCOES))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject();

        if (!$linha) {
            return [];
        }

        $feitos = $this->daProposta(FechamentoJoomla::proposta($linha))
            + $this->doAceite(FechamentoJoomla::aceite($linha));
        $causa  = FechamentoJoomla::encerramento($linha)->causa;

        if ($causa !== '') {
            $feitos[DoEncerramento::CAUSA_PRINCIPAL] = Rotulos::valor('motivo_nao_conversao', $causa);
        }

        return array_map(fn (string $texto) => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'), $feitos);
    }

    /**
     * @return  array<string, string>
     */
    private function daProposta(Proposta $proposta): array
    {
        $feitos = [];

        if ($proposta->prazoDefinido()) {
            $feitos[DaProposta::PRAZO_EM_MESES] = Text::plural(
                'COM_PROMETHEUS_PROSPECCOES_FEITO_PRAZO_EM_MESES',
                (int) $proposta->prazoMeses
            );
        }

        if ($proposta->bolsistasDefinidos()) {
            $feitos[DaProposta::BOLSISTAS_PREVISTOS] = Text::plural(
                'COM_PROMETHEUS_PROSPECCOES_FEITO_BOLSISTAS_PREVISTOS',
                (int) $proposta->bolsistas
            );
        }

        if ($proposta->potencialPi !== null) {
            $feitos[DaProposta::POTENCIAL_DE_PI] = Text::_($proposta->potencialPi
                ? 'COM_PROMETHEUS_PROSPECCOES_FEITO_POTENCIAL_DE_PI_SIM'
                : 'COM_PROMETHEUS_PROSPECCOES_FEITO_POTENCIAL_DE_PI_NAO');
        }

        // Com o potencial em Não, a cláusula que sobrou de antes não é o feito: vale o "Não se aplica" (decisão 10B).
        if ($proposta->clausula !== '' && $proposta->potencialPi === true) {
            $feitos[DaProposta::CLAUSULA_DE_PI] = $proposta->clausula;
        }

        if ($proposta->registroNosSistemas()) {
            $feitos[DaProposta::REGISTRO_NOS_SISTEMAS] = $proposta->link;
        }

        return $feitos;
    }

    /**
     * @return  array<string, string>
     */
    private function doAceite(Aceite $aceite): array
    {
        $feitos = [];

        if ($aceite->valorFinal !== null) {
            $feitos[DoAceite::VALOR_FINAL] = DinheiroNaTela::formatar(
                $aceite->valorFinal->valor(),
                $aceite->valorFinal->moeda()
            );
        }

        if ($aceite->temEvidencia()) {
            $feitos[DoAceite::EVIDENCIA_DO_ACEITE] = Rotulos::valor('tipo_evidencia_aceite', $aceite->tipoEvidencia)
                . ' · ' . $aceite->evidencia;
        }

        if ($aceite->temDataDaDecisao()) {
            $feitos[DoAceite::DATA_DA_DECISAO] = HTMLHelper::_(
                'date',
                $aceite->dataDecisao,
                Text::_('DATE_FORMAT_LC4'),
                null
            );
        }

        return $feitos;
    }
}
