<?php

namespace Prometheus\Component\Contatos\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\TentativasDeConfirmacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As tentativas de confirmar um pedido de privacidade, em #__prometheus_contatos_tentativa. A chave (endereço IP ou
 * e-mail) é dado pessoal: a tabela guarda só o HMAC dela com o segredo do site, que basta para contar e não deixa
 * voltar ao endereço.
 */
final class TentativasDeConfirmacaoJoomla implements TentativasDeConfirmacao
{
    private const FORMATO = 'Y-m-d H:i:s';

    public function __construct(private readonly DatabaseInterface $db, private readonly string $segredo)
    {
    }

    public function registrar(string $chave, \DateTimeImmutable $agora): int
    {
        $linha = (object) ['chave' => $this->hmac($chave), 'criada' => self::utc($agora)];
        $this->db->insertObject(Tabelas::TENTATIVAS, $linha, 'id');

        return (int) $linha->id;
    }

    public function outrasDesde(string $chave, int $propria, \DateTimeImmutable $desde): array
    {
        $db     = $this->db;
        $hmac   = $this->hmac($chave);
        $inicio = self::utc($desde);
        $datas  = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('criada'))
                ->from($db->quoteName(Tabelas::TENTATIVAS))
                ->where($db->quoteName('chave') . ' = :chave')
                ->where($db->quoteName('criada') . ' >= :inicio')
                ->where($db->quoteName('id') . ' <> :propria')
                ->bind(':chave', $hmac)
                ->bind(':inicio', $inicio)
                ->bind(':propria', $propria, ParameterType::INTEGER)
        )->loadColumn();

        return array_map(static fn ($data) => new \DateTimeImmutable((string) $data, new \DateTimeZone('UTC')), $datas);
    }

    public function apagar(array $ids): void
    {
        if ($ids === []) {
            return;
        }

        $db = $this->db;
        $db->setQuery(
            $db->createQuery()
                ->delete($db->quoteName(Tabelas::TENTATIVAS))
                ->whereIn($db->quoteName('id'), array_map('intval', $ids))
        )->execute();
    }

    public function apagarAntesDe(\DateTimeImmutable $instante): int
    {
        $db     = $this->db;
        $limite = self::utc($instante);
        $db->setQuery(
            $db->createQuery()
                ->delete($db->quoteName(Tabelas::TENTATIVAS))
                ->where($db->quoteName('criada') . ' < :limite')
                ->bind(':limite', $limite)
        )->execute();

        return $db->getAffectedRows();
    }

    private function hmac(string $chave): string
    {
        return hash_hmac('sha256', $chave, $this->segredo);
    }

    private static function utc(\DateTimeImmutable $instante): string
    {
        return $instante->setTimezone(new \DateTimeZone('UTC'))->format(self::FORMATO);
    }
}
