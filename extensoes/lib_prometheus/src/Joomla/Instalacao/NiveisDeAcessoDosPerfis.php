<?php

namespace Prometheus\Biblioteca\Joomla\Instalacao;

use Joomla\CMS\Table\ViewLevel;
use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Grupos dos perfis nos níveis de acesso do Joomla. Os módulos Barra, Título e Menu da administração são Special;
 * os grupos do Prometheus descendem de Registered e ficariam sem eles. O site só serve ao portal, cujo grupo fica
 * fora (especificação da entrega 1, "Escolhas").
 */
final class NiveisDeAcessoDosPerfis
{
    /** Nível Special da instalação do Joomla (installation/sql/mysql/base.sql) => códigos dos grupos. */
    public const NIVEIS = [3 => ['interno']];

    /** Prefixo do nível no registro do que já se fez (RegistroDaInstalacao, lista "acl"). */
    public const REGISTRO = 'nivel.';

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @param   list<string>        $codigos  Códigos dos grupos.
     * @param   array<string, int>  $grupos   Código => id.
     *
     * @return  bool  Se aplicou; false se o nível não existe mais.
     *
     * @throws  \RuntimeException  Grupo sem id (a criação falhou) ou nível que não gravou.
     */
    public function incluir(int $nivel, array $codigos, array $grupos): bool
    {
        $tabela = new ViewLevel($this->db);

        if (!$tabela->load($nivel)) {
            return false;
        }

        $ids    = array_map(
            static fn (string $codigo): int => $grupos[$codigo] ?? throw new \RuntimeException($codigo),
            $codigos
        );
        $atuais = json_decode((string) $tabela->rules, true);
        $regras = array_values(array_unique(array_merge(\is_array($atuais) ? array_map('intval', $atuais) : [], $ids)));

        if (!$tabela->save(['rules' => $regras])) {
            throw new \RuntimeException((string) $nivel);
        }

        return true;
    }
}
