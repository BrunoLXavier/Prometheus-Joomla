<?php

namespace Prometheus\Biblioteca\Joomla\Adaptador;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os códigos que a semente de um componente já tratou (criou ou achou no cadastro), numa tabela técnica do componente
 * com as colunas codigo (chave) e semeado (DATETIME): o item que o Administrador excluiu definitivamente não volta na
 * atualização seguinte (SementeDoComponente).
 */
final class CodigosSemeadosJoomla
{
    /**
     * @param   string  $tabela  Tabela dos códigos semeados (#__prometheus_..._semeado).
     */
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly string $tabela
    ) {
    }

    /**
     * @return  array<string, true>  Os códigos já semeados.
     */
    public function todos(): array
    {
        $db = $this->db;

        return array_fill_keys(
            $db->setQuery($db->createQuery()->select($db->quoteName('codigo'))->from($db->quoteName($this->tabela)))
                ->loadColumn(),
            true
        );
    }

    /**
     * @param   list<string>  $codigos  Códigos que a semente não deve tratar de novo.
     */
    public function marcar(array $codigos): void
    {
        $agora = Factory::getDate()->toSql();

        foreach ($codigos as $codigo) {
            $linha = (object) ['codigo' => $codigo, 'semeado' => $agora];
            $this->db->insertObject($this->tabela, $linha);
        }
    }
}
