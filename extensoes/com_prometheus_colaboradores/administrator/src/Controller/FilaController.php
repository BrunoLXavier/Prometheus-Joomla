<?php

namespace Prometheus\Component\Colaboradores\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeFicha;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\PedidoDeReordenacao;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;
use Prometheus\Component\Colaboradores\Administrator\Model\FilaModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Reordenação de uma fila (RN-37, decisão 4A, manual 7.2.16, regra 5). "Reordenar" (fila.edit) reserva a fila pelo
 * check-out, o bloqueio de edição da Base: quem chega depois a vê em edição, só para leitura. "Salvar nova ordem"
 * (fila.salvarOrdem) exige a reserva viva, o motivo e a versão lida (ReordenarFila), com a escolha de fixar a ordem
 * igual à automática (decisão 9C); "Concluir" (fila.cancel) devolve a reserva. Não há fila nova nem gravação pela
 * ficha: as filas nascem da semente e das gravações dos colaboradores.
 */
class FilaController extends ControladorDeFicha
{
    use RecusasDoColaborador;

    protected const string OPCAO = ColaboradoresComponent::OPCAO;

    protected const string LISTA = 'filas';

    /**
     * @param   string|null  $key     Chave primária.
     * @param   string|null  $urlVar  Nome do id na URL.
     *
     * @return  never
     *
     * @throws  NotAllowed
     */
    public function save($key = null, $urlVar = null)
    {
        throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
    }

    /**
     * Grava a ordem enviada (ordem[], na ordem da tela) com o motivo; volta à fila, que continua reservada.
     */
    public function salvarOrdem(): void
    {
        $this->checkToken();

        $id = (int) $this->input->getInt('id');

        if (!$this->allowEdit(['id' => $id])) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this->setRedirect($this->getRedirectUrlToItem($id, 'id'));

        // Renova a reserva de quem reordena; a vencida, se ninguém a pegou, volta para ele (a versão lida garante que
        // a fila não mudou). Reservada por outra pessoa, o caso de uso recusa dizendo quem.
        $modelo = $this->getModel();

        if ($modelo instanceof FilaModel) {
            $modelo->checkout($id);
        }

        try {
            $mudou = $this->componente()->casos()->reordenarFila()->executar(
                $this->pedido($id),
                (int) $this->app->getIdentity()->id,
                // Só vale com a ordem igual à automática (decisão 9C); a tela o pergunta nesse caso.
                (bool) $this->input->post->getInt('fixar')
            );
            $this->setMessage(Text::_($mudou
                ? 'COM_PROMETHEUS_COLABORADORES_ORDEM_SALVA'
                : 'COM_PROMETHEUS_COLABORADORES_ORDEM_SEM_MUDANCA'));
        } catch (\DomainException $e) {
            $this->setMessage($this->mensagemDaRecusa($e), 'error');
        }
    }

    /**
     * @param   array<string, mixed>  $data  Dados.
     *
     * @return  bool
     */
    protected function allowAdd($data = [])
    {
        return false;
    }

    /**
     * Reordenar é da Coordenação e do Administrador (prometheus.fila_reordenar), não do core.edit.
     *
     * @param   array<string, mixed>  $data  Dados.
     * @param   string                $key   Chave primária.
     *
     * @return  bool
     */
    protected function allowEdit($data = [], $key = 'id')
    {
        return $this->app->getIdentity()->authorise(ColaboradoresComponent::ACAO_REORDENAR, $this->option);
    }

    private function pedido(int $id): PedidoDeReordenacao
    {
        return new PedidoDeReordenacao(
            $id,
            array_map('intval', (array) $this->input->post->get('ordem', [], 'array')),
            (int) $this->input->post->getInt('versao'),
            // Como foi digitado: o motivo é registro da auditoria e sai escapado em toda tela.
            (string) $this->input->post->get('motivo', '', 'raw')
        );
    }

    private function componente(): ColaboradoresComponent
    {
        /** @var ColaboradoresComponent */
        return $this->app->bootComponent($this->option);
    }
}
