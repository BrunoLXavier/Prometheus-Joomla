<?php

namespace Prometheus\Component\Termos\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Termos\Administrator\Aplicacao\Porta\Dicionario;
use Prometheus\Component\Termos\Administrator\Dominio\Idioma;
use Prometheus\Component\Termos\Administrator\Dominio\Sinonimos;
use Prometheus\Component\Termos\Administrator\Dominio\TermoDoDicionario;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O dicionário nas tabelas #__prometheus_termos_termo e _sinonimo_proibido.
 */
final class DicionarioJoomla implements Dicionario
{
    public const TERMOS    = '#__prometheus_termos_termo';
    public const SINONIMOS = '#__prometheus_termos_sinonimo_proibido';
    public const SEMEADOS  = '#__prometheus_termos_semeado';

    /**
     * Origem do termo: veio do dicionario.json (semente ou importação) ou foi criado na tela.
     */
    public const ORIGEM_ARQUIVO = 'arquivo';

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function ativos(): array
    {
        $ativos = [];

        foreach ($this->termos(Situacao::Ativo) as $linha) {
            $ativos[(int) $linha['id']] = $linha['termo'];
        }

        return $ativos;
    }

    public function porCodigo(): array
    {
        $termos = [];

        foreach ($this->termos(null) as $linha) {
            $termos[$linha['termo']->codigo] = $linha['termo'];
        }

        return $termos;
    }

    public function idDe(string $codigo): ?int
    {
        $db = $this->db;
        $id = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName(self::TERMOS))
                ->where($db->quoteName('codigo') . ' = :codigo')
                ->bind(':codigo', $codigo)
        )->loadResult();

        return $id === null ? null : (int) $id;
    }

    public function sinonimosDe(int $id): Sinonimos
    {
        return $this->sinonimos([$id])[$id] ?? Sinonimos::vazios();
    }

    public function trocarSinonimos(int $id, Sinonimos $sinonimos): void
    {
        $db = $this->db;
        $db->setQuery(
            $db->createQuery()
                ->delete($db->quoteName(self::SINONIMOS))
                ->where($db->quoteName('termo_id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->execute();

        foreach ($sinonimos->todos() as $idioma => $lista) {
            foreach ($lista as $sinonimo) {
                $linha = (object) ['termo_id' => $id, 'idioma' => $idioma, 'sinonimo' => $sinonimo];
                $db->insertObject(self::SINONIMOS, $linha);
            }
        }
    }

    public function criarDoArquivo(TermoDoDicionario $termo): int
    {
        $agora   = Factory::getDate()->toSql();
        $usuario = (int) Factory::getApplication()->getIdentity()?->id;
        $linha   = (object) (array_diff_key($termo->campos(), $termo->sinonimos->campos()) + [
            'origem'      => self::ORIGEM_ARQUIVO,
            'situacao'    => Situacao::Ativo->value,
            'created'     => $agora,
            'created_by'  => $usuario,
            'modified'    => $agora,
            'modified_by' => $usuario,
        ]);

        $this->db->insertObject(self::TERMOS, $linha, 'id');
        $this->trocarSinonimos((int) $linha->id, $termo->sinonimos);

        return (int) $linha->id;
    }

    public function semeados(): array
    {
        $db = $this->db;

        return array_fill_keys(
            $db->setQuery($db->createQuery()->select($db->quoteName('codigo'))->from($db->quoteName(self::SEMEADOS)))
                ->loadColumn(),
            true
        );
    }

    public function marcarSemeados(array $codigos): void
    {
        $agora = Factory::getDate()->toSql();

        foreach ($codigos as $codigo) {
            $linha = (object) ['codigo' => $codigo, 'semeado' => $agora];
            $this->db->insertObject(self::SEMEADOS, $linha);
        }
    }

    public function pegar(int $id, int $usuarioId): bool
    {
        $db    = $this->db;
        $agora = Factory::getDate()->toSql();
        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName(self::TERMOS))
                ->set($db->quoteName('checked_out') . ' = :usuario')
                ->set($db->quoteName('checked_out_time') . ' = :agora')
                ->where($db->quoteName('id') . ' = :id')
                ->where('(' . $db->quoteName('checked_out') . ' IS NULL OR ' . $db->quoteName('checked_out') . ' = 0)')
                ->bind(':usuario', $usuarioId, ParameterType::INTEGER)
                ->bind(':agora', $agora)
                ->bind(':id', $id, ParameterType::INTEGER)
        )->execute();

        return $db->getAffectedRows() === 1;
    }

    public function devolver(int $id, int $usuarioId): void
    {
        $db = $this->db;
        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName(self::TERMOS))
                ->set($db->quoteName('checked_out') . ' = NULL')
                ->set($db->quoteName('checked_out_time') . ' = NULL')
                ->where($db->quoteName('id') . ' = :id')
                ->where($db->quoteName('checked_out') . ' = :usuario')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':usuario', $usuarioId, ParameterType::INTEGER)
        )->execute();
    }

    /**
     * @return  list<array{id: int, termo: TermoDoDicionario}>  Na ordem do cadastro (o arquivo, depois a tela).
     */
    private function termos(?Situacao $situacao): array
    {
        $db       = $this->db;
        $consulta = $db->createQuery()
            ->select('*')
            ->from($db->quoteName(self::TERMOS))
            ->order($db->quoteName('id'));

        if ($situacao !== null) {
            $valor = $situacao->value;
            $consulta->where($db->quoteName('situacao') . ' = :situacao')->bind(':situacao', $valor);
        }

        $linhas    = $db->setQuery($consulta)->loadAssocList();
        $sinonimos = $this->sinonimos(array_map(fn (array $l) => (int) $l['id'], $linhas));

        return array_map(
            fn (array $l) => ['id' => (int) $l['id'], 'termo' => self::termo($l, $sinonimos[(int) $l['id']] ?? null)],
            $linhas
        );
    }

    /**
     * @param   list<int>  $ids  Termos.
     *
     * @return  array<int, Sinonimos>
     */
    private function sinonimos(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $db     = $this->db;
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['termo_id', 'idioma', 'sinonimo']))
                ->from($db->quoteName(self::SINONIMOS))
                ->whereIn($db->quoteName('termo_id'), $ids)
                ->order($db->quoteName('id'))
        )->loadAssocList();
        $listas = [];

        foreach ($linhas as $linha) {
            $listas[(int) $linha['termo_id']][(string) $linha['idioma']][] = (string) $linha['sinonimo'];
        }

        return array_map([Sinonimos::class, 'deListas'], $listas);
    }

    /**
     * @param   array<string, mixed>  $linha  Linha da tabela.
     */
    private static function termo(array $linha, ?Sinonimos $sinonimos): TermoDoDicionario
    {
        $termos = [];

        foreach (Idioma::TODOS as $idioma => $sufixo) {
            $termos[$idioma] = (string) $linha['termo_' . $sufixo];
        }

        // A origem vai junto para a exportação, que põe os termos do arquivo antes dos criados na tela.
        $campos   = array_flip([...TermoDoDicionario::DETALHES, 'origem']);
        $detalhes = array_map('strval', array_intersect_key($linha, $campos));

        return new TermoDoDicionario((string) $linha['codigo'], $termos, $sinonimos ?? Sinonimos::vazios(), $detalhes);
    }
}
