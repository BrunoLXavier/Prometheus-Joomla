<?php

namespace Prometheus\Component\Contatos\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\PedidosDePrivacidade;
use Prometheus\Component\Contatos\Administrator\Dominio\PedidoPendente;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os pedidos de privacidade do núcleo (#__privacy_requests), com as mesmas gravações do ConfirmModel do com_privacy: a
 * confirmação põe o status 1 e limpa o código; o código vencido põe o status -1, limpa o código e a data dele. As
 * gravações só valem para o pedido ainda pendente: duas confirmações ao mesmo tempo não passam as duas.
 */
final class PedidosDePrivacidadeJoomla implements PedidosDePrivacidade
{
    /** A colação da coluna email do #__privacy_requests no SQL de instalação do núcleo. */
    private const COLACAO = 'utf8mb4_unicode_ci';

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function pendentesDoEmail(string $email): array
    {
        $db = $this->db;

        // O e-mail compara sem diferença de maiúsculas pela colação da coluna, como o load() da tabela do núcleo.
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'confirm_token', 'confirm_token_created_at']))
                ->from($db->quoteName(Tabelas::PEDIDOS_DE_PRIVACIDADE))
                ->where($db->quoteName('email') . ' = :email')
                ->where($db->quoteName('status') . ' = 0')
                ->order($db->quoteName('id'))
                ->bind(':email', $email)
        )->loadObjectList();

        return array_map(
            static fn (object $linha) => new PedidoPendente(
                (int) $linha->id,
                (string) $linha->confirm_token,
                $linha->confirm_token_created_at === null ? null
                    : new \DateTimeImmutable((string) $linha->confirm_token_created_at, new \DateTimeZone('UTC'))
            ),
            $linhas
        );
    }

    /**
     * O peso do texto na colação da coluna email do núcleo (utf8mb4_unicode_ci), que é a da busca dos pendentes.
     */
    public function formaDoEmail(string $email): string
    {
        $db = $this->db;

        return (string) $db->setQuery(
            $db->createQuery()
                ->select('HEX(WEIGHT_STRING(CONVERT(:email USING utf8mb4) COLLATE ' . self::COLACAO . '))')
                ->bind(':email', $email)
        )->loadResult();
    }

    public function confirmar(int $id): bool
    {
        return $this->gravar($id, ['status = 1', 'confirm_token = ' . $this->db->quote('')]);
    }

    public function invalidar(int $id): void
    {
        $vazio = $this->db->quote('');
        $this->gravar($id, ['status = -1', 'confirm_token = ' . $vazio, 'confirm_token_created_at = NULL']);
    }

    /**
     * @param   list<string>  $valores  As atribuições do SET, só com valores fixos.
     *
     * @return  bool  Se o pedido ainda estava pendente.
     */
    private function gravar(int $id, array $valores): bool
    {
        $db = $this->db;
        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName(Tabelas::PEDIDOS_DE_PRIVACIDADE))
                ->set($valores)
                ->where($db->quoteName('id') . ' = :id')
                ->where($db->quoteName('status') . ' = 0')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->execute();

        return $db->getAffectedRows() > 0;
    }
}
