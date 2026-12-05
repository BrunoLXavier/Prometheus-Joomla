<?php

namespace Prometheus\Component\Colaboradores\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta\CadastroDeColaboradores;
use Prometheus\Component\Colaboradores\Administrator\Dominio\AreasDoColaborador;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ColaboradorRecusado;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ListaLivre;
use Prometheus\Component\Colaboradores\Administrator\Dominio\PerfilDoColaborador;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O cadastro em #__prometheus_colaboradores_colaborador e nas tabelas do perfil; a conta de acesso, em #__users (só
 * leitura).
 */
final class CadastroDeColaboradoresJoomla implements CadastroDeColaboradores
{
    /** Código do MySQL e do MariaDB para chave única repetida. */
    private const CHAVE_REPETIDA = 1062;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function situacao(int $id): ?string
    {
        $linha = $this->linha($id);

        return $linha === null ? null : (string) $linha->situacao;
    }

    public function contaDe(int $id): int
    {
        return (int) ($this->linha($id)->usuario_id ?? 0);
    }

    public function nomeDaConta(int $usuarioId): ?string
    {
        $db   = $this->db;
        $nome = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('name'))
                ->from($db->quoteName('#__users'))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $usuarioId, ParameterType::INTEGER)
        )->loadResult();

        return $nome === null ? null : (string) $nome;
    }

    public function contaInterna(int $usuarioId): bool
    {
        return (new ContasInternas($this->db))->interna($usuarioId);
    }

    public function contaEmUso(int $usuarioId, int $outroQue): bool
    {
        $db = $this->db;

        return (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName(Tabelas::COLABORADORES))
                ->where($db->quoteName('usuario_id') . ' = :usuario')
                ->where($db->quoteName('id') . ' <> :id')
                ->bind(':usuario', $usuarioId, ParameterType::INTEGER)
                ->bind(':id', $outroQue, ParameterType::INTEGER)
        )->loadResult() > 0;
    }

    public function perfil(int $id): ?PerfilDoColaborador
    {
        $linha = $this->linha($id);

        return $linha === null ? null : new PerfilDoColaborador(
            $linha->situacao === 'ativo',
            (int) $linha->apto_conduzir === 1,
            (int) $linha->apto_executar === 1,
            $this->areasDe($id)
        );
    }

    public function areasDe(int $id): AreasDoColaborador
    {
        $db     = $this->db;
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['area', 'principal']))
                ->from($db->quoteName(Tabelas::AREAS))
                ->where($db->quoteName('colaborador_id') . ' = :id')
                ->order($db->quoteName('principal') . ' DESC, ' . $db->quoteName('area') . ' ASC')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObjectList();

        $principal = '';
        $apoio     = [];

        foreach ($linhas as $linha) {
            if ((int) $linha->principal === 1 && $principal === '') {
                $principal = (string) $linha->area;

                continue;
            }

            $apoio[] = (string) $linha->area;
        }

        return AreasDoColaborador::gravadas($principal, $apoio);
    }

    public function competenciasDe(int $id): ListaLivre
    {
        return ListaLivre::gravada($this->coluna(Tabelas::COMPETENCIAS, 'competencia', $id, 'ordem'));
    }

    public function setoresDe(int $id): ListaLivre
    {
        return ListaLivre::gravada($this->coluna(Tabelas::SETORES, 'setor', $id, 'setor'));
    }

    public function substituirPerfil(
        int $id,
        AreasDoColaborador $areas,
        ListaLivre $competencias,
        ListaLivre $setores
    ): void {
        foreach ([Tabelas::AREAS, Tabelas::COMPETENCIAS, Tabelas::SETORES] as $tabela) {
            $this->apagar($tabela, $id);
        }

        foreach ($areas->codigos() as $area) {
            $this->inserir(Tabelas::AREAS, ['colaborador_id' => $id, 'area' => $area,
                'principal' => (int) ($area === $areas->principal)]);
        }

        try {
            foreach ($competencias->itens as $ordem => $competencia) {
                $this->inserir(Tabelas::COMPETENCIAS, ['colaborador_id' => $id, 'competencia' => $competencia,
                    'ordem' => $ordem + 1]);
            }
        } catch (\RuntimeException $erro) {
            // Duas que a colação do banco iguala e a ListaLivre não (chave repetida, 1062): recusa, sem erro 500.
            throw $erro->getCode() === self::CHAVE_REPETIDA
                ? new ColaboradorRecusado(ColaboradorRecusado::COMPETENCIA_REPETIDA)
                : $erro;
        }

        foreach ($setores->itens as $setor) {
            $this->inserir(Tabelas::SETORES, ['colaborador_id' => $id, 'setor' => $setor]);
        }
    }

    private function linha(int $id): ?\stdClass
    {
        if ($id <= 0) {
            return null;
        }

        $db = $this->db;

        return $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['situacao', 'usuario_id', 'apto_conduzir', 'apto_executar']))
                ->from($db->quoteName(Tabelas::COLABORADORES))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject() ?: null;
    }

    /**
     * @return  list<string>
     */
    private function coluna(string $tabela, string $coluna, int $id, string $ordem): array
    {
        $db = $this->db;

        return array_map('strval', $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName($coluna))
                ->from($db->quoteName($tabela))
                ->where($db->quoteName('colaborador_id') . ' = :id')
                ->order($db->quoteName($ordem) . ' ASC')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadColumn());
    }

    private function apagar(string $tabela, int $id): void
    {
        $db = $this->db;

        $db->setQuery(
            $db->createQuery()
                ->delete($db->quoteName($tabela))
                ->where($db->quoteName('colaborador_id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->execute();
    }

    /**
     * @param   array<string, int|string>  $valores  Coluna => valor.
     */
    private function inserir(string $tabela, array $valores): void
    {
        $linha = (object) $valores;
        $this->db->insertObject($tabela, $linha);
    }
}
