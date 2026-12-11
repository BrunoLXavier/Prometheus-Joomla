<?php

namespace Prometheus\Component\Contatos\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As leituras do serviço público, da aba da empresa e da busca do campo de relação.
 */
final class ConsultaDosContatos
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  list<int>  Os contatos com o e-mail, sem diferença de maiúsculas, fora os anonimizados.
     */
    public function porEmail(string $email): array
    {
        $db    = $this->db;
        $email = mb_strtolower(trim($email));

        if ($email === '') {
            return [];
        }

        return array_map('intval', $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName(Tabelas::CONTATOS))
                ->where('LOWER(' . $db->quoteName('email') . ') = :email')
                ->where($db->quoteName('situacao') . " <> 'anonimizado'")
                ->order($db->quoteName('id'))
                ->bind(':email', $email)
        )->loadColumn());
    }

    /**
     * @return  array{id: int, nome: string, email: string, telefone: string, finalidade: string|null,
     *                observacoes: string|null, situacao: string}|null
     */
    public function contato(int $id): ?array
    {
        $db    = $this->db;
        $linha = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'nome', 'email', 'telefone', 'finalidade', 'observacoes', 'situacao']))
                ->from($db->quoteName(Tabelas::CONTATOS))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadAssoc();

        return $linha === null ? null : ['id' => (int) $linha['id']] + $linha;
    }

    /**
     * @return  list<array{id: int, nome: string, cargo: string, email: string, situacao: string}>
     */
    public function ligadosAEmpresa(int $empresaId): array
    {
        $db = $this->db;

        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['c.id', 'c.nome', 'l.cargo', 'c.email', 'c.situacao']))
                ->from($db->quoteName(Tabelas::LIGACOES, 'l'))
                ->join('INNER', $db->quoteName(Tabelas::CONTATOS, 'c'), $db->quoteName('c.id') . ' = '
                    . $db->quoteName('l.contato_id'))
                ->where($db->quoteName('l.empresa_id') . ' = :empresa')
                ->order([$db->quoteName('c.situacao'), $db->quoteName('c.nome'), $db->quoteName('c.id')])
                ->bind(':empresa', $empresaId, ParameterType::INTEGER)
        )->loadAssocList();

        return array_map(fn (array $l) => ['id' => (int) $l['id']] + $l, $linhas);
    }

    /**
     * @return  list<array{empresa_id: int, cargo: string}>
     */
    public function empresasDe(int $contatoId): array
    {
        return $this->empresasDosContatos([$contatoId])[$contatoId] ?? [];
    }

    /**
     * @param   list<int>  $ids  Contatos.
     *
     * @return  array<int, list<array{empresa_id: int, cargo: string}>>  Contato => as empresas dele.
     */
    public function empresasDosContatos(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $db     = $this->db;
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['contato_id', 'empresa_id', 'cargo']))
                ->from($db->quoteName(Tabelas::LIGACOES))
                ->whereIn($db->quoteName('contato_id'), array_map('intval', $ids))
                ->order($db->quoteName('empresa_id'))
        )->loadAssocList();
        $porContato = [];

        foreach ($linhas as $l) {
            $porContato[(int) $l['contato_id']][] = ['empresa_id' => (int) $l['empresa_id'], 'cargo' => $l['cargo']];
        }

        return $porContato;
    }

    /**
     * @param   list<int>  $empresas  Empresas.
     *
     * @return  list<int>  Os contatos ligados a uma das empresas.
     */
    public function ligadosAs(array $empresas): array
    {
        if ($empresas === []) {
            return [];
        }

        $db = $this->db;

        return array_map('intval', $db->setQuery(
            $db->createQuery()
                ->select('DISTINCT ' . $db->quoteName('contato_id'))
                ->from($db->quoteName(Tabelas::LIGACOES))
                ->whereIn($db->quoteName('empresa_id'), array_map('intval', $empresas))
        )->loadColumn());
    }

    /**
     * @return  list<array{id: int, nome: string, email: string}>  Os contatos ativos com o texto no nome ou no e-mail.
     */
    public function buscar(string $texto, int $limite): array
    {
        $db    = $this->db;
        $termo = '%' . $db->escape(trim($texto), true) . '%';

        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'nome', 'email']))
                ->from($db->quoteName(Tabelas::CONTATOS))
                ->where($db->quoteName('situacao') . " = 'ativo'")
                ->where('(' . $db->quoteName('nome') . ' LIKE :nome OR ' . $db->quoteName('email') . ' LIKE :email)')
                ->order($db->quoteName('nome'))
                ->bind(':nome', $termo)
                ->bind(':email', $termo),
            0,
            $limite
        )->loadAssocList();

        return array_map(fn (array $l) => ['id' => (int) $l['id']] + $l, $linhas);
    }

    /**
     * @param   list<int>  $ids  Contatos.
     *
     * @return  list<int>  Os que existem e estão ativos.
     */
    public function ativos(array $ids): array
    {
        $db = $this->db;

        return array_map('intval', $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName(Tabelas::CONTATOS))
                ->whereIn($db->quoteName('id'), array_map('intval', $ids))
                ->where($db->quoteName('situacao') . " = 'ativo'")
        )->loadColumn());
    }
}
