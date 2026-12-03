<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\MVC\Model\FormModel;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Joomla\Adaptador\BloqueioJoomla;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Bloqueio de edição na ficha (RF-BAS-003 a 005), sobre o check-out nativo:
 * - abrir registro que outra pessoa edita abre a ficha só para leitura, com a faixa "Em edição por…" e "Tentar de
 *   novo" do plg_system_prometheusbloqueio, em vez da recusa do núcleo, que voltava à lista;
 * - fechar essa ficha não devolve a posse de quem edita (o núcleo a devolveria a quem tem core.manage do com_checkin);
 * - gravar sem a posse (ela venceu ou foi encerrada) só vale se ninguém alterou nem pegou o registro desde que ele foi
 *   aberto; senão a gravação é recusada com quem edita ou com os valores atuais, e o que foi digitado fica na ficha.
 * "Alterado" se confere pela coluna modified, lembrada na sessão quando a posse é pega.
 */
trait PosseDaFicha
{
    /**
     * @param   BaseDatabaseModel  $model     Modelo da ficha.
     * @param   int|string         $recordId  Registro.
     * @param   string             $urlVar    Nome do id na URL.
     *
     * @return  bool
     */
    protected function attemptCheckout(BaseDatabaseModel $model, $recordId, $urlVar): bool
    {
        if (parent::attemptCheckout($model, $recordId, $urlVar)) {
            $this->lembrarVersao((int) $recordId);

            return true;
        }

        $posse = $this->bloqueioDaFicha()->de($this->contextoDaFicha(), (int) $recordId);

        if ($posse !== null && $posse->usuarioId !== $this->usuarioDaFicha()) {
            // A faixa da ficha diz quem edita e desde quando; a ficha abre pelo id guardado na sessão.
            $this->setMessage('');
            $this->holdEditId($this->option . '.edit.' . $this->context, (int) $recordId);
        }

        return false;
    }

    /**
     * @param   BaseDatabaseModel  $model     Modelo da ficha.
     * @param   int|string         $recordId  Registro.
     * @param   string             $urlVar    Nome do id na URL.
     *
     * @return  bool
     */
    protected function attemptCheckin(BaseDatabaseModel $model, $recordId, $urlVar): bool
    {
        $posse = $this->bloqueioDaFicha()->de($this->contextoDaFicha(), (int) $recordId);

        if ($posse !== null && $posse->usuarioId !== $this->usuarioDaFicha()) {
            return true;
        }

        return parent::attemptCheckin($model, $recordId, $urlVar);
    }

    /**
     * @param   string|null  $key     Chave primária.
     * @param   string|null  $urlVar  Nome do id na URL.
     *
     * @return  bool
     */
    public function save($key = null, $urlVar = null)
    {
        $this->checkToken();

        $id = (int) $this->input->getInt($urlVar ?: ($key ?: 'id'));

        if ($id > 0 && $this->app->getIdentity()->authorise('core.edit', $this->option) && !$this->retomarPosse($id)) {
            return false;
        }

        $gravou = parent::save($key, $urlVar);

        if ($gravou && $id > 0) {
            $this->lembrarVersao($id);
        }

        return $gravou;
    }

    /**
     * Garante a posse de quem grava (ponto de atenção 1 do plano). Recusada, enfileira a mensagem, guarda o digitado
     * e manda de volta à ficha; se o registro está livre, ele volta para quem grava, que já viu os valores atuais.
     *
     * @return  bool  Se quem grava tem a posse agora.
     */
    protected function retomarPosse(int $id): bool
    {
        $bloqueio = $this->bloqueioDaFicha();
        $posse    = $bloqueio->de($this->contextoDaFicha(), $id);

        if ($posse !== null && $posse->usuarioId === $this->usuarioDaFicha()) {
            return true;
        }

        $modelo = $this->modeloDaFicha();
        $tabela = $modelo->getTable();

        // O check-out encerra antes a posse vencida de outra pessoa (ModeloDeFicha) e recusa a viva.
        if ($tabela->load($id) && $this->versaoLembrada($id) === $this->versaoDe($tabela) && $modelo->checkout($id)) {
            return true;
        }

        $posse = $bloqueio->de($this->contextoDaFicha(), $id);

        if ($posse === null && $modelo->checkout($id)) {
            $this->lembrarVersao($id);
        }

        $this->app->setUserState(
            $this->option . '.edit.' . $this->context . '.data',
            $this->input->post->get('jform', [], 'array')
        );
        $this->app->enqueueMessage(RecusaSemPosse::mensagem($posse, $this->contextoDaFicha(), $tabela), 'error');
        $this->setRedirect($this->getRedirectUrlToItem($id, 'id'));

        return false;
    }

    private function lembrarVersao(int $id): void
    {
        $tabela = $this->modeloDaFicha()->getTable();

        if ($tabela->load($id)) {
            $this->app->setUserState($this->chaveDaVersao($id), $this->versaoDe($tabela));
        }
    }

    private function versaoLembrada(int $id): ?string
    {
        $versao = $this->app->getUserState($this->chaveDaVersao($id));

        return \is_string($versao) ? $versao : null;
    }

    private function versaoDe(Table $tabela): string
    {
        return $tabela->hasField('modified') ? (string) $tabela->modified : '';
    }

    private function chaveDaVersao(int $id): string
    {
        return $this->option . '.edit.' . $this->context . '.versao.' . $id;
    }

    private function contextoDaFicha(): string
    {
        return $this->option . '.' . $this->context;
    }

    private function usuarioDaFicha(): int
    {
        return (int) $this->app->getIdentity()->id;
    }

    private function modeloDaFicha(): FormModel
    {
        $modelo = $this->getModel();

        if (!$modelo instanceof FormModel) {
            throw new \LogicException(static::class . ': getModel() deve devolver o modelo da ficha');
        }

        return $modelo;
    }

    private function bloqueioDaFicha(): BloqueioJoomla
    {
        return new BloqueioJoomla(
            Factory::getContainer()->get(DatabaseInterface::class),
            [$this->contextoDaFicha() => $this->modeloDaFicha()->getTable()->getTableName()]
        );
    }
}
