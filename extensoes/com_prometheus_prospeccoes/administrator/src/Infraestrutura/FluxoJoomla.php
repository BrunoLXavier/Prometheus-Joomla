<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Joomla\CMS\Workflow\Workflow;
use Joomla\Database\DatabaseDriver;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Joomla\Registry\Registry;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Joomla\Fluxo\TransicaoComHistorico;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\FluxoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Transicao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O fluxo "Prospecção" no com_workflow. O status de cada estágio sai do mapa gravado pela semente (EstagiosDoFluxo),
 * pelo id: o título do estágio (COM_PROMETHEUS_PROSPECCOES_STATUS_<CÓDIGO>, que a semente grava) o Administrador pode
 * trocar. A transição de exceção tem a marca prometheus_excecao nas opções.
 */
final class FluxoJoomla implements FluxoDaProspeccao
{
    public const PREFIXO_DO_STATUS = 'COM_PROMETHEUS_PROSPECCOES_STATUS_';

    public const MARCA_DA_EXCECAO = 'prometheus_excecao';

    public function __construct(private readonly DatabaseDriver $db, private readonly EstagiosDoFluxo $estagios)
    {
    }

    public function iniciar(int $id): void
    {
        $fluxo   = $this->fluxo();
        $estagio = (int) $fluxo->getDefaultStageByCategory(0);

        if ($estagio <= 0 || !$fluxo->createAssociation($id, $estagio)) {
            throw new \RuntimeException('fluxo: estágio inicial');
        }
    }

    public function transicao(int $transicaoId): ?Transicao
    {
        $linha = $this->db->setQuery(
            $this->consultaDasTransicoes()
                ->where($this->db->quoteName('t.id') . ' = :id')
                ->bind(':id', $transicaoId, ParameterType::INTEGER)
        )->loadObject();

        return $linha ? $this->daLinha($linha) : null;
    }

    public function excecaoPara(string $status): ?int
    {
        $de      = -1;
        $estagio = $this->estagios->estagio($status);
        $linhas  = $this->db->setQuery(
            $this->consultaDasTransicoes()
                ->where($this->db->quoteName('t.from_stage_id') . ' = :de')
                ->where($this->db->quoteName('t.to_stage_id') . ' = :para')
                ->bind(':de', $de, ParameterType::INTEGER)
                ->bind(':para', $estagio, ParameterType::INTEGER)
        )->loadObjectList();

        foreach ($linhas as $linha) {
            if ($this->daLinha($linha)?->excecao) {
                return (int) $linha->id;
            }
        }

        return null;
    }

    public function executar(int $id, int $transicaoId): bool
    {
        return TransicaoComHistorico::executar($this->fluxo(), [$id], $transicaoId, $this->db);
    }

    private function fluxo(): Workflow
    {
        return new Workflow(Contexto::PROSPECCOES_PROSPECCAO, Factory::getApplication(), $this->db);
    }

    private function consultaDasTransicoes(): QueryInterface
    {
        $db       = $this->db;
        $contexto = Contexto::PROSPECCOES_PROSPECCAO;
        $ligada   = 1;

        return $db->createQuery()
            ->select($db->quoteName(['t.id', 't.options', 't.from_stage_id', 't.to_stage_id']))
            ->from($db->quoteName('#__workflow_transitions', 't'))
            ->join('INNER', $db->quoteName('#__workflows', 'w'), $db->quoteName('w.id') . ' = '
                . $db->quoteName('t.workflow_id'))
            ->where($db->quoteName('w.extension') . ' = :contexto')
            ->where($db->quoteName('t.published') . ' = :ligada')
            ->bind(':contexto', $contexto)
            ->bind(':ligada', $ligada, ParameterType::INTEGER);
    }

    private function daLinha(object $linha): ?Transicao
    {
        $para = $this->estagios->status((int) $linha->to_stage_id);

        if ($para === null) {
            return null;
        }

        return new Transicao(
            (int) $linha->id,
            (int) $linha->from_stage_id === -1 ? null : $this->estagios->status((int) $linha->from_stage_id),
            $para,
            (bool) (new Registry((string) $linha->options))->get(self::MARCA_DA_EXCECAO, false)
        );
    }
}
