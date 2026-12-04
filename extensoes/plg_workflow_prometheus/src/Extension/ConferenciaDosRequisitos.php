<?php

namespace Prometheus\Plugin\Workflow\Prometheus\Extension;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Workflow\Workflow;
use Prometheus\Biblioteca\Evento\RequisitoDaTransicao;
use Prometheus\Biblioteca\Evento\RequisitosDaTransicaoEvent;
use Prometheus\Biblioteca\Joomla\NomeDoComponente;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaService;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Confere uma transição antes de ela acontecer: lê os requisitos cadastrados pelo RegrasService (RF-REG-002, RN-71),
 * pergunta aos componentes que os conferem pela ponte (onPrometheusRequisitosDaTransicao) e exige que o histórico de
 * status possa ser gravado (RN-73). Sem as Regras, sem a ponte, sem a Auditoria ou sem a resposta de um componente, a
 * transição é recusada (RF-TEM-003): a regra não abre por falha. Cada recusa vai para a fila de mensagens.
 */
final class ConferenciaDosRequisitos
{
    private const REGRAS    = 'com_prometheus_regras';
    private const AUDITORIA = 'com_prometheus_auditoria';

    public function __construct(private readonly CMSApplicationInterface $app)
    {
    }

    /**
     * @param   string     $contexto   Contexto dos registros no com_workflow.
     * @param   list<int>  $pks        Registros marcados.
     * @param   int        $transicao  Transição pedida.
     *
     * @return  bool  Se a transição pode seguir para todos.
     */
    public function aprovar(string $contexto, array $pks, int $transicao): bool
    {
        $pedidos = $this->pedidos($transicao);

        if ($pedidos === null || !$this->historicoDisponivel()) {
            return false;
        }

        $aprovada       = true;
        $semConferencia = [];

        foreach ($pks as $id) {
            $evento = new RequisitosDaTransicaoEvent($contexto, $id, $transicao, $pedidos);
            $this->app->getDispatcher()->dispatch($evento->getName(), $evento);

            if (!$evento->passouPelaPonte()) {
                $this->app->enqueueMessage(Text::_('PLG_WORKFLOW_PROMETHEUS_SEM_PONTE'), 'error');

                return false;
            }

            $semConferencia = [...$semConferencia, ...$evento->semConferencia()];

            foreach ($evento->pendentes() as $requisito) {
                $this->avisarPendencia($id, $requisito);
                $aprovada = false;
            }
        }

        foreach (array_unique($semConferencia) as $opcao) {
            $this->avisarSemConferencia($opcao);
            $aprovada = false;
        }

        return $aprovada;
    }

    /**
     * @param   Workflow   $fluxo  O fluxo que executa a transição (subject do evento).
     * @param   list<int>  $pks    Registros.
     *
     * @return  array<int, int|null>  Id => estágio atual, para o histórico.
     */
    public function estagiosDe(Workflow $fluxo, array $pks): array
    {
        $estagios = [];

        foreach ($pks as $id) {
            $associacao    = $fluxo->getAssociation($id);
            $estagios[$id] = $associacao === null ? null : (int) $associacao->stage_id;
        }

        return $estagios;
    }

    /**
     * @return  list<array{codigo: string, componente: string}>|null  Os requisitos da transição; null se as Regras
     *          não responderam.
     */
    private function pedidos(int $transicao): ?array
    {
        try {
            $regras = ComponentHelper::isEnabled(self::REGRAS) ? $this->app->bootComponent(self::REGRAS) : null;

            if (!$regras instanceof RegrasService) {
                throw new \RuntimeException('serviço indisponível');
            }

            return array_map(
                fn (array $requisito) => ['codigo' => $requisito['codigo'], 'componente' => $requisito['componente']],
                $regras->requisitos($transicao)
            );
        } catch (\Throwable $erro) {
            LogDaRegra::registrar(self::REGRAS, $erro);
            $this->avisarSemConferencia(self::REGRAS);

            return null;
        }
    }

    private function historicoDisponivel(): bool
    {
        try {
            $ligada = ComponentHelper::isEnabled(self::AUDITORIA);

            if (!$ligada || !$this->app->bootComponent(self::AUDITORIA) instanceof AuditoriaService) {
                throw new \RuntimeException('serviço indisponível');
            }

            return true;
        } catch (\Throwable $erro) {
            LogDaRegra::registrar(self::AUDITORIA, $erro);
            $this->app->enqueueMessage(
                Text::sprintf('PLG_WORKFLOW_PROMETHEUS_SEM_HISTORICO', NomeDoComponente::de(self::AUDITORIA)),
                'error'
            );

            return false;
        }
    }

    private function avisarSemConferencia(string $opcao): void
    {
        $this->app->enqueueMessage(
            Text::sprintf('PLG_WORKFLOW_PROMETHEUS_SEM_CONFERENCIA', NomeDoComponente::de($opcao)),
            'error'
        );
    }

    private function avisarPendencia(int $id, RequisitoDaTransicao $requisito): void
    {
        $descricao = htmlspecialchars($requisito->descricao, ENT_QUOTES, 'UTF-8');

        if ($requisito->link !== '') {
            $href      = htmlspecialchars(Route::_($requisito->link, false), ENT_QUOTES, 'UTF-8');
            $descricao = '<a href="' . $href . '">' . $descricao . '</a>';
        }

        $this->app->enqueueMessage(
            Text::sprintf('PLG_WORKFLOW_PROMETHEUS_REQUISITO_PENDENTE', $id, $descricao),
            'error'
        );
    }
}
