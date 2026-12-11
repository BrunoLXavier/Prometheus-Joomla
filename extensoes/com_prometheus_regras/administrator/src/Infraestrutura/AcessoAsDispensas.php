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
 * Quem abre a lista Dispensas, que é a única tela das Regras fora do core.manage: quem tem core.manage nas Regras ou
 * quem está no grupo de dispensa de algum requisito ativo, porque quem concede encerra a própria (EncerrarDispensa).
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

        $id = (int) $usuario->id;

        foreach ($this->gruposDeDispensa() as $grupo) {
            if ($this->pessoas->estaNoGrupo($id, $grupo)) {
                return true;
            }
        }

        return false;
    }

    public function encerraQualquer(User $usuario): bool
    {
        return $this->pessoas->ehAdministrador((int) $usuario->id);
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
