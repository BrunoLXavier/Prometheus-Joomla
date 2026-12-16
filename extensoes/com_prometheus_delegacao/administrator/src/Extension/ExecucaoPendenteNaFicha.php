<?php

namespace Prometheus\Component\Delegacao\Administrator\Extension;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;
use Prometheus\Biblioteca\Evento\AbaDaFicha;
use Prometheus\Biblioteca\Evento\AcaoDoRequisito;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A delegação da execução pendente na ficha da Aceita (mockup "Ficha: Aceita"): a linha "Responsável pela execução"
 * do quadro diz a quem foi delegada, quando, e que aguarda o aceite, com "Ver a delegação" para quem delega; o
 * cabeçalho mostra quem a recebeu e a pílula "Aguarda o aceite". A aba não tem conteúdo próprio: só entrega a ação e
 * os textos ao quadro das Prospecções, que os acha pelos códigos.
 */
final class ExecucaoPendenteNaFicha
{
    /** Os códigos que o quadro e o cabeçalho das Prospecções procuram (AceitaNaTela::RESPONSAVEL e _PENDENTE). */
    public const RESPONSAVEL = 'responsavel_execucao';
    public const PENDENTE    = 'responsavel_execucao_pendente';

    public function __construct(private readonly CasosDoComponente $casos)
    {
    }

    /**
     * @param   array<string, mixed>  $pendente  A delegação da execução pendente.
     */
    public function aba(array $pendente, ?User $usuario): AbaDaFicha
    {
        $prospeccao = (int) $pendente['prospeccao_id'];
        $nome       = htmlspecialchars(
            (string) ($this->casos->vizinhos()->colaborador((int) $pendente['colaborador_id'])['nome'] ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
        $data       = HTMLHelper::_('date', (string) $pendente['delegado_em'], Text::_('DATE_FORMAT_LC4'));
        $ver        = $usuario?->authorise('prometheus.delegar', DelegacaoComponent::OPCAO) ? [(new AcaoDoRequisito(
            self::RESPONSAVEL,
            'index.php?option=' . DelegacaoComponent::OPCAO . '&view=delegar&tipo=execucao&prospeccao=' . $prospeccao,
            Text::_('COM_PROMETHEUS_DELEGACAO_EXECUCAO_TITULO'),
            Text::_('COM_PROMETHEUS_DELEGACAO_VER_A_DELEGACAO')
        ))->secundaria()] : [];

        return (new AbaDaFicha('delegacao_execucao', 'COM_PROMETHEUS_DELEGACAO_EXECUCAO_TITULO', 0, ''))
            ->comAcoes($ver)
            ->comFeitos([
                self::RESPONSAVEL => Text::sprintf('COM_PROMETHEUS_DELEGACAO_EXECUCAO_AGUARDA', $nome, $data),
                self::PENDENTE    => $nome . ' <span class="badge bg-warning text-dark">'
                    . Text::_('COM_PROMETHEUS_DELEGACAO_AGUARDA_O_ACEITE') . '</span>',
            ]);
    }
}
