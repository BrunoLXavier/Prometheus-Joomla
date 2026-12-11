<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Factory;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaService;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As datas da régua e da janela da etapa já feita (RF-PRO-007): quando a prospecção saiu de cada etapa, e quem a fez
 * sair, e quando entrou na etapa atual. Lidas do histórico de status (RN-73), pelo serviço da Auditoria; sem ele (não
 * instalado ou desligado), a régua fica sem datas.
 */
final class DatasDasEtapas
{
    private const AUDITORIA = 'com_prometheus_auditoria';

    /**
     * @return  array{saidas: array<string, array{quando: string, usuario: int}>, entrada: string|null}  Etapa =>
     *          a última saída dela; entrada: a última chegada à etapa atual. Horas em UTC (AAAA-MM-DD hh:mm:ss).
     */
    public static function daProspeccao(ProspeccoesComponent $componente, int $id, string $etapaAtual): array
    {
        $auditoria = Factory::getApplication()->bootComponent(self::AUDITORIA);
        $historico = $auditoria instanceof AuditoriaService
            ? $auditoria->historicoDeStatus(ProspeccoesComponent::CONTEXTO, $id) : [];
        $datas     = ['saidas' => [], 'entrada' => null];

        foreach ($historico as $mudanca) {
            $de   = self::etapaDoEstagio($componente, $mudanca['de']);
            $para = self::etapaDoEstagio($componente, $mudanca['para']);

            if ($de === $para) {
                continue;
            }

            if ($de !== null) {
                $datas['saidas'][$de] = ['quando' => $mudanca['criado'], 'usuario' => $mudanca['usuario']];
            }

            if ($para === $etapaAtual) {
                $datas['entrada'] = $mudanca['criado'];
            }
        }

        return $datas;
    }

    private static function etapaDoEstagio(ProspeccoesComponent $componente, ?int $estagio): ?string
    {
        $status = $estagio === null ? null : $componente->estagios()->status($estagio);

        return $status === null ? null : Etapas::etapa($status);
    }
}
