<?php

namespace Prometheus\Component\Contatos\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\LigacoesDosContatos;
use Prometheus\Component\Contatos\Administrator\Dominio\EmpresasDoContato;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As ligações em #__prometheus_contatos_contato_empresa. A chave estrangeira para a empresa (ON DELETE RESTRICT)
 * segura no banco a exclusão da empresa com contato ligado.
 */
final class LigacoesDosContatosJoomla implements LigacoesDosContatos
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function empresasDe(int $contatoId): EmpresasDoContato
    {
        $db     = $this->db;
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['empresa_id', 'cargo']))
                ->from($db->quoteName(Tabelas::LIGACOES))
                ->where($db->quoteName('contato_id') . ' = :contato')
                ->bind(':contato', $contatoId, ParameterType::INTEGER)
        )->loadAssocList('empresa_id', 'cargo');

        $cargos = [];

        foreach ($linhas as $empresa => $cargo) {
            $cargos[(int) $empresa] = (string) $cargo;
        }

        return EmpresasDoContato::gravadas($cargos);
    }

    public function substituir(int $contatoId, EmpresasDoContato $empresas): void
    {
        $db = $this->db;

        $db->setQuery(
            $db->createQuery()
                ->delete($db->quoteName(Tabelas::LIGACOES))
                ->where($db->quoteName('contato_id') . ' = :contato')
                ->bind(':contato', $contatoId, ParameterType::INTEGER)
        )->execute();

        foreach ($empresas->cargos as $empresa => $cargo) {
            $db->setQuery(
                $db->createQuery()
                    ->insert($db->quoteName(Tabelas::LIGACOES))
                    ->columns($db->quoteName(['contato_id', 'empresa_id', 'cargo']))
                    ->values(':contato, :empresa, :cargo')
                    ->bind(':contato', $contatoId, ParameterType::INTEGER)
                    ->bind(':empresa', $empresa, ParameterType::INTEGER)
                    ->bind(':cargo', $cargo)
            )->execute();
        }
    }

    public function limparCargos(int $contatoId): void
    {
        $db = $this->db;

        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName(Tabelas::LIGACOES))
                ->set($db->quoteName('cargo') . " = ''")
                ->where($db->quoteName('contato_id') . ' = :contato')
                ->bind(':contato', $contatoId, ParameterType::INTEGER)
        )->execute();
    }
}
