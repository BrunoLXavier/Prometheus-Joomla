<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\FormModel;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Inativacao\CasoComMotivo;
use Prometheus\Biblioteca\Inativacao\ComandoComMotivo;
use Prometheus\Biblioteca\Joomla\Idioma;
use Prometheus\Biblioteca\Valor\MotivoVazio;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Tarefas inativar, reativar e excluirDefinitivamente do controlador de lista (RD-10, RD-14, RF-BAS-001, 002): token,
 * ação prometheus.* da ACL no componente, motivo do diálogo (DialogoDeMotivo) e bloqueio de quem age, que a tarefa
 * pega no registro livre e devolve no fim; registro aberto por outra pessoa é recusado com quem o edita.
 */
trait TarefasComMotivo
{
    /**
     * Ação da ACL de cada tarefa; a exclusão definitiva só se concede ao Administrador (RF-ACL-001).
     */
    private const ACOES_COM_MOTIVO = [
        'inativar'               => 'prometheus.inativar',
        'reativar'               => 'prometheus.reativar',
        'excluirDefinitivamente' => 'prometheus.excluir_definitivo',
    ];

    private const FEITOS_COM_MOTIVO = [
        'inativar'               => 'LIB_PROMETHEUS_N_ITEMS_INATIVADOS',
        'reativar'               => 'LIB_PROMETHEUS_N_ITEMS_REATIVADOS',
        'excluirDefinitivamente' => 'LIB_PROMETHEUS_N_ITEMS_EXCLUIDOS',
    ];

    public function inativar(): void
    {
        $this->executarComMotivo('inativar');
    }

    public function reativar(): void
    {
        $this->executarComMotivo('reativar');
    }

    public function excluirDefinitivamente(): void
    {
        $this->executarComMotivo('excluirDefinitivamente');
    }

    private function executarComMotivo(string $tarefa): void
    {
        $this->checkToken();
        Idioma::carregar();

        $usuario = $this->app->getIdentity();

        if (static::CONTEXTO === '' || !$usuario?->authorise(self::ACOES_COM_MOTIVO[$tarefa], $this->option)) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=' . $this->view_list, false));

        $ids = array_values(array_unique(array_filter((array) $this->input->get('cid', [], 'int'))));

        if ($ids === []) {
            $this->app->enqueueMessage(Text::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'), 'warning');

            return;
        }

        $feitos = $this->aplicarComMotivo($this->casoComMotivo($tarefa), $ids, (int) $usuario->id);

        if ($feitos > 0) {
            $this->setMessage(Text::plural(self::FEITOS_COM_MOTIVO[$tarefa], $feitos));
        }
    }

    /**
     * @param   CasoComMotivo  $caso     Caso de uso.
     * @param   list<int>      $ids      Registros marcados.
     * @param   int            $usuario  Quem age.
     *
     * @return  int  Quantos deram certo; cada recusa vira uma mensagem de erro com o registro.
     */
    private function aplicarComMotivo(CasoComMotivo $caso, array $ids, int $usuario): int
    {
        // Como foi digitado: o motivo é registro da auditoria e sai escapado em toda tela (ponto de atenção 5).
        $motivo = (string) $this->input->get('motivo', '', 'raw');
        $feitos = 0;

        foreach ($ids as $id) {
            try {
                $this->comPosse($id, $usuario, fn () => $caso->executar(new ComandoComMotivo($id, $usuario, $motivo)));
                $feitos++;
            } catch (\DomainException $e) {
                $mensagem = Text::sprintf('LIB_PROMETHEUS_ERRO_NO_REGISTRO', $id, MensagemDaRecusa::de($e));
                $this->app->enqueueMessage($mensagem, 'error');

                if ($e instanceof MotivoVazio) {
                    break;
                }
            }
        }

        return $feitos;
    }

    private function casoComMotivo(string $tarefa): CasoComMotivo
    {
        $componente = $this->app->bootComponent($this->option);

        if (!$componente instanceof CasosDeUsoComuns) {
            throw new \LogicException($this->option . ': a classe Extension não implementa CasosDeUsoComuns');
        }

        return match ($tarefa) {
            'inativar' => $componente->inativar(static::CONTEXTO),
            'reativar' => $componente->reativar(static::CONTEXTO),
            default    => $componente->excluirDefinitivamente(static::CONTEXTO),
        };
    }

    /**
     * Pega o registro livre para quem age (check-out nativo), executa e o devolve. Registro aberto por outra pessoa
     * fica com ela: o caso de uso recusa (SemBloqueio). Registro já aberto por quem age continua aberto.
     */
    private function comPosse(int $id, int $usuario, \Closure $acao): void
    {
        $modelo = $this->getModel();

        if (!$modelo instanceof FormModel) {
            throw new \LogicException(static::class . ': getModel() deve devolver o modelo da ficha');
        }

        $tabela = $modelo->getTable();
        $pegou  = $tabela->load($id) && (int) $tabela->checked_out !== $usuario && $modelo->checkout($id);

        try {
            $acao();
        } finally {
            if ($pegou && $modelo->getTable()->load($id)) {
                $modelo->checkin($id);
            }
        }
    }
}
