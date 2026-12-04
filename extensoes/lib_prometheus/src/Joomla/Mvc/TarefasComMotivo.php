<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\Model\FormModel;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Inativacao\CasoComMotivo;
use Prometheus\Biblioteca\Inativacao\ComandoComMotivo;
use Prometheus\Biblioteca\Joomla\Idioma;
use Prometheus\Biblioteca\Valor\MotivoVazio;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Tarefas inativar, reativar e excluirDefinitivamente do controlador de lista (RD-10, RD-14, RF-BAS-001, 002): token,
 * permissão (PermissaoComMotivo: ação prometheus.* e, na exclusão, o perfil Administrador), motivo do diálogo
 * (DialogoDeMotivo) e bloqueio de quem age, que a tarefa pega no registro livre e devolve no fim; registro aberto por
 * outra pessoa é recusado com quem o edita. Cada registro do lote é um caso à parte: erro num não perde os outros.
 */
trait TarefasComMotivo
{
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

    /**
     * @return  array<string, string>  Tarefa => ação da ACL que a libera (PermissaoComMotivo::ACOES, salvo na lista
     *                                 que a sobrescreve).
     */
    protected function acoesComMotivo(): array
    {
        return PermissaoComMotivo::ACOES;
    }

    /**
     * A tarefa com motivo pedida: as três comuns e as que o controlador acrescenta (acoesComMotivo(), casoComMotivo()
     * e feitoComMotivo()), como o anonimizar dos Contatos.
     */
    protected function executarComMotivo(string $tarefa): void
    {
        $this->checkToken();
        Idioma::carregar();

        $usuario = $this->app->getIdentity();

        $pode = PermissaoComMotivo::pode($tarefa, $usuario, $this->option, $this->acoesComMotivo());

        if (static::CONTEXTO === '' || !$pode) {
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
            $this->setMessage(Text::plural($this->feitoComMotivo($tarefa), $feitos));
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
                $this->comPosse(
                    $id,
                    $usuario,
                    fn () => $caso->executar(new ComandoComMotivo($id, $usuario, $motivo)),
                    true
                );
                $feitos++;
            } catch (\DomainException $e) {
                $this->app->enqueueMessage(
                    Text::sprintf('LIB_PROMETHEUS_ERRO_NO_REGISTRO', $id, $this->mensagemDaRecusa($e)),
                    'error'
                );

                if ($e instanceof MotivoVazio) {
                    break;
                }
            } catch (\Exception $e) {
                // Falha técnica (banco, auditoria): a transação do caso de uso já desfez este registro.
                $this->registrarNoLog($e);
                $this->app->enqueueMessage(
                    Text::sprintf('LIB_PROMETHEUS_ERRO_NO_REGISTRO', $id, Text::_('LIB_PROMETHEUS_ERRO_INESPERADO')),
                    'error'
                );
            }
        }

        return $feitos;
    }

    /**
     * Em administrator/logs/prometheus.php. A consulta usa parâmetros ligados: a mensagem do banco não traz o motivo.
     */
    private function registrarNoLog(\Exception $e): void
    {
        Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
        Log::add($e::class . ': ' . $e->getMessage(), Log::ERROR, 'prometheus');
    }

    /**
     * @return  string  Chave de idioma (plural) do aviso de quantos registros a tarefa tratou.
     */
    protected function feitoComMotivo(string $tarefa): string
    {
        return self::FEITOS_COM_MOTIVO[$tarefa];
    }

    /**
     * A recusa traduzida para a tela; o controlador que acrescenta tarefa traduz também as recusas do caso dela.
     *
     * @throws  \DomainException  Recusa que ninguém traduz.
     */
    protected function mensagemDaRecusa(\DomainException $e): string
    {
        return MensagemDaRecusa::de($e);
    }

    protected function casoComMotivo(string $tarefa): CasoComMotivo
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
     * fica com ela: o caso de uso recusa (SemBloqueio). Registro já aberto por quem age continua com ele (a ficha
     * aberta em outra aba segue bloqueada para os outros, RF-BAS-003), salvo com $soltarAPropria: nas tarefas com
     * motivo (o Inativar da ficha), o registro inativado ou excluído não se edita mais.
     */
    protected function comPosse(int $id, int $usuario, \Closure $acao, bool $soltarAPropria = false): void
    {
        $modelo = $this->getModel();

        if (!$modelo instanceof FormModel) {
            throw new \LogicException(static::class . ': getModel() deve devolver o modelo da ficha');
        }

        $tabela   = $modelo->getTable();
        $carregou = $tabela->load($id);
        $jaEra    = $carregou && (int) $tabela->checked_out === $usuario;
        $soltar   = $jaEra && $soltarAPropria;
        $pegou    = $carregou && !$jaEra && $modelo->checkout($id);

        try {
            $acao();
        } finally {
            if ($pegou || $soltar) {
                $this->devolverPosse($tabela, $id, $usuario);
            }
        }
    }

    /**
     * Desfaz o check-out só se ainda é de quem agiu: nunca solta a posse que outra pessoa pegou nesse meio-tempo.
     */
    private function devolverPosse(Table $tabela, int $id, int $usuario): void
    {
        $db         = Factory::getContainer()->get(DatabaseInterface::class);
        $checkedOut = $tabela->getColumnAlias('checked_out');
        $hora       = $tabela->getColumnAlias('checked_out_time');

        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName($tabela->getTableName()))
                ->set($db->quoteName($checkedOut) . ' = NULL')
                ->set($db->quoteName($hora) . ' = NULL')
                ->where($db->quoteName($tabela->getKeyName()) . ' = :id')
                ->where($db->quoteName($checkedOut) . ' = :usuario')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':usuario', $usuario, ParameterType::INTEGER)
        )->execute();
    }
}
