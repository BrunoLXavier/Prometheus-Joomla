<?php

namespace Prometheus\Component\Regras\Administrator\Infraestrutura;

use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\PessoasDaDispensa;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Quem abre a lista Dispensas, que é a única tela das Regras fora do core.manage: quem tem core.manage nas Regras,
 * quem está no grupo de dispensa de algum requisito ativo ou quem tem dispensa ativa concedida por ele (mesmo que
 * tenha saído dos grupos), porque quem concede encerra a própria (EncerrarDispensa). Este último só vê as dele.
 */
final class AcessoAsDispensas
{
    public function __construct(private readonly DatabaseInterface $db, private readonly PessoasDaDispensa $pessoas)
    {
    }

    public function abreALista(User $usuario, string $opcao): bool
    {
        if ($usuario->authorise('core.manage', $opcao)) {
            return true;
        }

        return $this->estaNoGrupoDeDispensa((int) $usuario->id) || $this->temDispensaAtiva((int) $usuario->id);
    }

    /**
     * @return  bool  Se a lista de quem a abre se limita às dispensas que ele concedeu: sem core.manage e fora de
     *                todos os grupos de dispensa, entra só por ter dispensa ativa.
     */
    public function soAsDele(User $usuario, string $opcao): bool
    {
        return !$usuario->authorise('core.manage', $opcao) && !$this->estaNoGrupoDeDispensa((int) $usuario->id)
            && $this->temDispensaAtiva((int) $usuario->id);
    }

    public function encerraQualquer(User $usuario): bool
    {
        return $this->pessoas->ehAdministrador((int) $usuario->id);
    }

    private function estaNoGrupoDeDispensa(int $id): bool
    {
        foreach ($this->gruposDeDispensa() as $grupo) {
            if ($this->pessoas->estaNoGrupo($id, $grupo)) {
                return true;
            }
        }

        return false;
    }

    private function temDispensaAtiva(int $id): bool
    {
        $db    = $this->db;
        $ativa = 'ativa';

        return (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName(RepositorioDeRequisitosJoomla::DISPENSAS))
                ->where($db->quoteName('concedida_por') . ' = :id')
                ->where($db->quoteName('situacao') . ' = :ativa')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':ativa', $ativa)
        )->loadResult() > 0;
    }

    /**
     * @return  list<int>  Os grupos de dispensa dos requisitos ativos, sem o 0 (ninguém dispensa).
     */
    private function gruposDeDispensa(): array
    {
        $db    = $this->db;
        $ativo = Situacao::Ativo->value;

        return array_map('intval', $db->setQuery(
            $db->createQuery()
                ->select('DISTINCT ' . $db->quoteName('grupo_dispensa'))
                ->from($db->quoteName(RepositorioDeRequisitosJoomla::REQUISITOS))
                ->where($db->quoteName('grupo_dispensa') . ' > 0')
                ->where($db->quoteName('situacao') . ' = :ativo')
                ->bind(':ativo', $ativo, ParameterType::STRING)
        )->loadColumn());
    }
}
