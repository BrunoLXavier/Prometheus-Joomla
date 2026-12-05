<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use PHPUnit\Framework\TestCase;

/**
 * Base dos testes que escrevem no banco: cada teste roda numa transação desfeita no fim, então nenhum deixa rastro
 * para o seguinte. As transações do Prometheus (TransacaoJoomla) viram pontos de salvamento dentro dela.
 */
abstract class TesteComBanco extends TestCase
{
    protected DatabaseInterface $db;

    protected function setUp(): void
    {
        $this->db = Factory::getContainer()->get(DatabaseInterface::class);
        $this->db->transactionStart();
    }

    protected function tearDown(): void
    {
        $this->db->transactionRollback();
        // O núcleo guarda os grupos de cada usuário; o grupo posto pelo teste saiu com a transação.
        Access::clearStatics();
    }

    protected static function admin(): int
    {
        return (int) Factory::getApplication()->getIdentity()?->id;
    }

    /**
     * O componente do Prometheus já com o tipo dele, pela constante OPCAO da classe.
     *
     * @template T of ComponentInterface
     *
     * @param   class-string<T>  $classe  Classe do componente.
     *
     * @return  T
     */
    protected static function componente(string $classe): ComponentInterface
    {
        $componente = Factory::getApplication()->bootComponent((string) \constant($classe . '::OPCAO'));

        return $componente instanceof $classe ? $componente : throw new \LogicException("{$classe} não carregou.");
    }

    /**
     * Põe o Super User também no grupo Administrador do Prometheus, só dentro da transação do teste: as ações só do
     * Administrador (anonimizar, excluir definitivamente) conferem o grupo, não o core.admin.
     */
    protected function comoAdministradorDoPrometheus(int $grupo): void
    {
        $ligacao = (object) ['user_id' => self::admin(), 'group_id' => $grupo];
        $this->db->insertObject('#__user_usergroup_map', $ligacao);
        Access::clearStatics();
    }

    protected static function agora(string $deslocamento = 'now'): string
    {
        return (new \DateTimeImmutable($deslocamento, new \DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    }

    /**
     * @param   array<string, mixed>  $campos  Colunas da linha; created e modified vêm de agora se faltarem.
     */
    protected function inserir(string $tabela, array $campos): int
    {
        $linha = (object) ($campos + ['created' => self::agora(), 'modified' => self::agora()]);
        $this->db->insertObject($tabela, $linha, 'id');

        return (int) $linha->id;
    }

    /**
     * Abre o registro para edição (check-out) pelo Super User, como a ficha faz.
     */
    protected function abrir(string $tabela, int $id, string $desde = 'now'): void
    {
        $linha = (object) ['id' => $id, 'checked_out' => self::admin(), 'checked_out_time' => self::agora($desde)];
        $this->db->updateObject($tabela, $linha, 'id');
    }

    /**
     * @return  array<string, mixed>|null
     */
    protected function linha(string $tabela, int $id): ?array
    {
        return $this->db->setQuery(
            $this->db->createQuery()->select('*')->from($this->db->quoteName($tabela))
                ->where($this->db->quoteName('id') . ' = :id')->bind(':id', $id, ParameterType::INTEGER)
        )->loadAssoc();
    }

    /**
     * @return  list<object>  Eventos da trilha do registro, do mais antigo ao mais novo.
     */
    protected function eventos(string $contexto, int $id): array
    {
        $db = $this->db;

        return $db->setQuery(
            $db->createQuery()->select('*')->from($db->quoteName('#__prometheus_auditoria_evento'))
                ->where($db->quoteName('contexto') . ' = :contexto')
                ->where($db->quoteName('registro_id') . ' = :id')
                ->order($db->quoteName('id'))
                ->bind(':contexto', $contexto)
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObjectList();
    }

    protected function contar(string $tabela, string $onde = '1 = 1'): int
    {
        return (int) $this->db->setQuery(
            $this->db->createQuery()->select('COUNT(*)')->from($this->db->quoteName($tabela))->where($onde)
        )->loadResult();
    }
}
