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
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaService;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Confere uma transição antes de ela acontecer: lê os requisitos cadastrados pelo RegrasService (RF-REG-002, RN-71),
 * tira os que o registro tem dispensados, pergunta aos componentes que conferem o resto pela ponte
 * (onPrometheusRequisitosDaTransicao) e exige que o histórico de status possa ser gravado (RN-73). Sem as Regras,
 * sem a ponte, sem a Auditoria ou sem a resposta de um componente, a transição é recusada (RF-TEM-003): a regra não
 * abre por falha. Cada recusa vai para a fila de mensagens.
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
        $regras = $this->regras();

        if ($regras === null || !$this->historicoDisponivel()) {
            return false;
        }

        $aprovada       = true;
        $semConferencia = [];

        foreach ($pks as $id) {
            $evento = $this->perguntar($regras, $contexto, $id, $transicao);

            if ($evento === null) {
                return false;
            }

            $semConferencia = [...$semConferencia, ...$evento->semConferencia()];

            foreach ($evento->pendentes() as $requisito) {
                if ($aprovada) {
                    $this->explicarEtapa();
                }

                $this->avisarPendencia(\count($pks) > 1 ? $id : 0, $requisito);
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
     * Pergunta pela ponte os requisitos da transição que o registro não tem dispensados (RN-71, RF-REG-002).
     *
     * @return  RequisitosDaTransicaoEvent|null  O pedido respondido; null se as Regras ou a ponte não responderam.
     */
    private function perguntar(
        RegrasService $regras,
        string $contexto,
        int $id,
        int $transicao
    ): ?RequisitosDaTransicaoEvent {
        try {
            $dispensados = $regras->dispensados($transicao, $contexto, $id);
            $pedidos     = [];

            foreach ($regras->requisitos($transicao) as $requisito) {
                if (!\in_array($requisito['codigo'], $dispensados, true)) {
                    $pedidos[] = ['codigo' => $requisito['codigo'], 'componente' => $requisito['componente']];
                }
            }
        } catch (\Throwable $erro) {
            LogDaRegra::registrar(self::REGRAS, $erro);
            $this->avisarSemConferencia(self::REGRAS);

            return null;
        }

        $evento = new RequisitosDaTransicaoEvent($contexto, $id, $transicao, $pedidos);
        $this->app->getDispatcher()->dispatch($evento->getName(), $evento);

        if (!$evento->passouPelaPonte()) {
            $this->app->enqueueMessage(Text::_('PLG_WORKFLOW_PROMETHEUS_SEM_PONTE'), 'error');

            return null;
        }

        return $evento;
    }

    private function regras(): ?RegrasService
    {
        try {
            $regras = ComponentHelper::isEnabled(self::REGRAS) ? $this->app->bootComponent(self::REGRAS) : null;

            if (!$regras instanceof RegrasService) {
                throw new \RuntimeException('serviço indisponível');
            }

            return $regras;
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

    /**
     * Antes das pendências, uma vez: o ⓘ geral do que a etapa pede.
     */
    private function explicarEtapa(): void
    {
        $chave = 'PLG_WORKFLOW_PROMETHEUS_ETAPA_PEDE';
        $dica  = Dica::comResumo(Text::_($chave), Text::_($chave . Dica::SUFIXO), 'prometheus-dica-recusa-');

        $this->app->enqueueMessage(
            Text::_('PLG_WORKFLOW_PROMETHEUS_PENDENCIAS') . $dica,
            'error'
        );
    }

    /**
     * A pendência pelo rótulo (com o que falta neste registro, se quem confere o disse), com o ⓘ da regra e o "→ Ir"
     * que leva aonde se cumpre (o destino no title e no aria-label; um link, porque o Joomla tira da mensagem o title
     * de um botão e o atributo sem valor).
     *
     * @param   int  $id  O registro, só na transição de vários (no lote); 0 na de um só, que a pessoa já sabe qual é.
     */
    private function avisarPendencia(int $id, RequisitoDaTransicao $requisito): void
    {
        $detalhe   = $requisito->detalhe();
        $texto     = $detalhe === '' ? $requisito->descricao
            : Text::sprintf('PLG_WORKFLOW_PROMETHEUS_REQUISITO_COM_DETALHE', $requisito->descricao, $detalhe);
        $descricao = htmlspecialchars($texto, ENT_QUOTES, 'UTF-8')
            . Dica::comResumo($requisito->descricao, $requisito->dica(), 'prometheus-dica-recusa-');

        if ($requisito->link !== '') {
            $href      = htmlspecialchars(Route::_($requisito->link, false), ENT_QUOTES, 'UTF-8');
            $destino   = htmlspecialchars(
                Text::sprintf('PLG_WORKFLOW_PROMETHEUS_IR_PARA', $requisito->descricao),
                ENT_QUOTES,
                'UTF-8'
            );
            $descricao .= ' <a href="' . $href . '" data-prometheus-ir="" title="' . $destino . '" aria-label="'
                . $destino . '">' . Text::_('PLG_WORKFLOW_PROMETHEUS_IR') . '</a>';
        }

        $this->app->enqueueMessage(
            $id > 0
                ? Text::sprintf('PLG_WORKFLOW_PROMETHEUS_REQUISITO_PENDENTE_NO_REGISTRO', $id, $descricao)
                : Text::sprintf('PLG_WORKFLOW_PROMETHEUS_REQUISITO_PENDENTE', $descricao),
            'error'
        );
    }
}
