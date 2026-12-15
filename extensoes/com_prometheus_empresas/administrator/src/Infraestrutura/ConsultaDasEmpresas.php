<?php

namespace Prometheus\Component\Empresas\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Empresas\Administrator\Dominio\Cnpj;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Leituras do serviço público (EmpresasService) e do campo de relação: a empresa com a sigla da raiz e a busca.
 */
final class ConsultaDasEmpresas
{
    private const COLUNAS = ['e.id', 'e.cnpj', 'e.raiz', 'e.ordem', 'e.razao_social', 'e.nome_fantasia', 'e.uf',
        'e.porte', 'e.situacao'];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  array{id: int, cnpj: string, raiz: string, matriz: bool, razaoSocial: string, nomeFantasia: string,
     *                sigla: string, uf: string, porte: string, situacao: string}|null
     */
    public function empresa(int $id): ?array
    {
        $db    = $this->db;
        $linha = $db->setQuery(
            $this->consulta()
                ->where($db->quoteName('e.id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject();

        return $linha ? $this->empresaDaLinha($linha) : null;
    }

    /**
     * @param   list<int>  $ids  Empresas.
     *
     * @return  array<int, array<string, mixed>>  Id => empresa, numa só consulta.
     */
    public function empresas(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $db     = $this->db;
        $linhas = $db->setQuery(
            $this->consulta()->whereIn($db->quoteName('e.id'), array_map('intval', $ids))
        )->loadObjectList();
        $mapa   = [];

        foreach ($linhas as $linha) {
            $mapa[(int) $linha->id] = $this->empresaDaLinha($linha);
        }

        return $mapa;
    }

    /**
     * @param   list<int>  $ids  Empresas.
     *
     * @return  list<int>  As mesmas empresas, pela razão social, depois pela raiz e pela ordem do CNPJ.
     */
    public function ordemPelaRazaoSocial(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $db = $this->db;

        return array_map('intval', $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName(Tabelas::EMPRESAS))
                ->whereIn($db->quoteName('id'), array_map('intval', $ids))
                ->order($db->quoteName(['razao_social', 'raiz', 'ordem']))
        )->loadColumn());
    }

    /**
     * @return  list<array{id: int, rotulo: string}>
     */
    public function buscar(string $texto, int $limite): array
    {
        $db       = $this->db;
        $ativo    = Situacao::Ativo->value;
        $termo    = '%' . $db->escape(trim($texto), true) . '%';
        $noCnpj   = $db->escape(Cnpj::paraBusca($texto) ?? trim($texto), true) . '%';
        $consulta = $this->consulta()
            ->where($db->quoteName('e.situacao') . ' = :ativo')
            ->where('(' . implode(' OR ', [
                $db->quoteName('e.razao_social') . ' LIKE :termo',
                $db->quoteName('e.nome_fantasia') . ' LIKE :termo',
                $db->quoteName('s.sigla') . ' LIKE :termo',
                $db->quoteName('e.cnpj') . ' LIKE :cnpj',
            ]) . ')')
            ->bind(':ativo', $ativo)
            ->bind(':termo', $termo)
            ->bind(':cnpj', $noCnpj)
            ->order($db->quoteName(['e.razao_social', 'e.raiz', 'e.ordem']));
        $linhas   = $db->setQuery($consulta, 0, max(1, $limite))->loadObjectList();

        return array_map(
            fn (object $linha): array => [
                'id'     => (int) $linha->id,
                'rotulo' => self::rotulo($this->empresaDaLinha($linha)),
            ],
            $linhas
        );
    }

    /**
     * @return  list<int>  As empresas da raiz do CNPJ.
     */
    public function idsDaRaiz(string $raiz): array
    {
        $db = $this->db;

        return array_map('intval', $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName(Tabelas::EMPRESAS))
                ->where($db->quoteName('raiz') . ' = :raiz')
                ->bind(':raiz', $raiz)
        )->loadColumn());
    }

    /**
     * O quadro "Raiz do CNPJ" da empresa nova: a sigla, o CNPJ da matriz e quantas unidades (fora a matriz) a raiz já
     * tem, de qualquer situação.
     *
     * @return  array{sigla: string|null, matriz: string|null, unidades: int}
     */
    public function resumoDaRaiz(string $raiz): array
    {
        $db     = $this->db;
        $linhas = $db->setQuery(
            $this->consulta()
                ->where($db->quoteName('e.raiz') . ' = :raiz')
                ->bind(':raiz', $raiz)
        )->loadObjectList();
        $matriz = array_values(array_filter($linhas, fn (object $l): bool => $l->ordem === Cnpj::ORDEM_DA_MATRIZ));

        return [
            'sigla'    => $linhas === [] ? null : ((string) $linhas[0]->sigla ?: null),
            'matriz'   => $matriz === [] ? null : Cnpj::mascarar((string) $matriz[0]->cnpj),
            'unidades' => \count($linhas) - \count($matriz),
        ];
    }

    /**
     * @param   array{cnpj: string, razaoSocial: string, sigla: string}  $empresa  A empresa.
     *
     * @return  string  Razão social, sigla e CNPJ com máscara, para as seleções.
     */
    public static function rotulo(array $empresa): string
    {
        $sigla = $empresa['sigla'] === '' ? '' : ' (' . $empresa['sigla'] . ')';

        return $empresa['razaoSocial'] . $sigla . ' · ' . Cnpj::mascarar($empresa['cnpj']);
    }

    private function consulta(): QueryInterface
    {
        $db = $this->db;

        return $db->createQuery()
            ->select($db->quoteName(self::COLUNAS))
            ->select($db->quoteName('s.sigla'))
            ->from($db->quoteName(Tabelas::EMPRESAS, 'e'))
            ->join(
                'LEFT',
                $db->quoteName(Tabelas::SIGLAS, 's'),
                $db->quoteName('s.raiz') . ' = ' . $db->quoteName('e.raiz')
            );
    }

    /**
     * @return  array{id: int, cnpj: string, raiz: string, matriz: bool, razaoSocial: string, nomeFantasia: string,
     *                sigla: string, uf: string, porte: string, situacao: string}
     */
    private function empresaDaLinha(object $linha): array
    {
        return [
            'id'           => (int) $linha->id,
            'cnpj'         => (string) $linha->cnpj,
            'raiz'         => (string) $linha->raiz,
            'matriz'       => $linha->ordem === Cnpj::ORDEM_DA_MATRIZ,
            'razaoSocial'  => (string) $linha->razao_social,
            'nomeFantasia' => (string) $linha->nome_fantasia,
            'sigla'        => (string) $linha->sigla,
            'uf'           => (string) $linha->uf,
            'porte'        => (string) $linha->porte,
            'situacao'     => (string) $linha->situacao,
        ];
    }
}
