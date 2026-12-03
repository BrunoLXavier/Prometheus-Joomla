<?php

namespace Prometheus\Plugin\System\Bloqueio\Extension;

use Joomla\Application\WebApplicationInterface;
use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\Exception\ExecutionFailureException;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\Joomla\Adaptador\BloqueioJoomla;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O sinal de vida da ficha aberta (RF-BAS-005): com o token e só de quem tem a posse viva do registro, grava a hora
 * (UTC) em #__prometheus_bloqueio_sinal. Qualquer outro pedido é recusado com 403, e a tela avisa quem editava que
 * perdeu o bloqueio (encerrado pelo Administrador ou vencido).
 */
final class SinalDeVida
{
    private const CONTEXTO = '/^(com_prometheus_[a-z0-9_]+)\.[a-z0-9_]+$/';

    public function __construct(
        private readonly CMSApplicationInterface $app,
        private readonly DatabaseInterface $db
    ) {
    }

    /**
     * @return  array{ultimo_sinal: string}  A hora gravada, em UTC.
     *
     * @throws  NotAllowed  Sem token, contexto desconhecido ou sem a posse.
     */
    public function registrar(): array
    {
        if (!Session::checkToken()) {
            $this->recusar('JINVALID_TOKEN');
        }

        $entrada  = $this->app->getInput()->post;
        $contexto = (string) $entrada->getString('contexto');
        $id       = (int) $entrada->getInt('id');
        $usuario  = (int) $this->app->getIdentity()?->id;

        if (!preg_match(self::CONTEXTO, $contexto, $partes) || $id <= 0 || $usuario <= 0) {
            $this->recusar('JERROR_ALERTNOAUTHOR');
        }

        $tabelas = TelaDeEdicao::tabelas($this->app, $partes[1]);

        if (!isset($tabelas[$contexto])) {
            $this->recusar('JERROR_ALERTNOAUTHOR');
        }

        try {
            (new BloqueioJoomla($this->db, $tabelas))->exigir($contexto, $id, $usuario);
        } catch (SemBloqueio) {
            $this->recusar('PLG_SYSTEM_PROMETHEUSBLOQUEIO_ERRO_SEM_POSSE');
        }

        $agora = gmdate('Y-m-d H:i:s');
        $this->gravar($contexto, $id, $usuario, $agora);

        return ['ultimo_sinal' => $agora];
    }

    private function gravar(string $contexto, int $id, int $usuario, string $agora): void
    {
        $db = $this->db;

        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName(BloqueioJoomla::TABELA_DE_SINAIS))
                ->set($db->quoteName('usuario_id') . ' = :usuario')
                ->set($db->quoteName('ultimo_sinal') . ' = :agora')
                ->where($db->quoteName('contexto') . ' = :contexto')
                ->where($db->quoteName('registro_id') . ' = :id')
                ->bind(':usuario', $usuario, ParameterType::INTEGER)
                ->bind(':agora', $agora)
                ->bind(':contexto', $contexto)
                ->bind(':id', $id, ParameterType::INTEGER)
        )->execute();

        if ($db->getAffectedRows() > 0) {
            return;
        }

        $linha = (object) ['contexto' => $contexto, 'registro_id' => $id, 'usuario_id' => $usuario,
            'ultimo_sinal' => $agora];

        try {
            $db->insertObject(BloqueioJoomla::TABELA_DE_SINAIS, $linha);
        } catch (ExecutionFailureException $erro) {
            // Chave duplicada: o UPDATE não contou a linha porque ela já tinha estes valores (dois sinais no mesmo
            // segundo). Qualquer outra falha, ou a linha que não está lá, não é sinal gravado.
            if (!$this->gravado($contexto, $id, $usuario, $agora)) {
                throw $erro;
            }
        }
    }

    private function gravado(string $contexto, int $id, int $usuario, string $agora): bool
    {
        $db = $this->db;

        return (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName(BloqueioJoomla::TABELA_DE_SINAIS))
                ->where($db->quoteName('contexto') . ' = :contexto')
                ->where($db->quoteName('registro_id') . ' = :id')
                ->where($db->quoteName('usuario_id') . ' = :usuario')
                ->where($db->quoteName('ultimo_sinal') . ' = :agora')
                ->bind(':contexto', $contexto)
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':usuario', $usuario, ParameterType::INTEGER)
                ->bind(':agora', $agora)
        )->loadResult() > 0;
    }

    /**
     * @throws  NotAllowed
     */
    private function recusar(string $chave): never
    {
        if ($this->app instanceof WebApplicationInterface) {
            $this->app->setHeader('status', '403', true);
        }

        throw new NotAllowed(Text::_($chave), 403);
    }
}
