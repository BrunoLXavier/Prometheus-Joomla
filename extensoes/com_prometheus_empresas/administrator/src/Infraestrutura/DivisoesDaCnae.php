<?php

namespace Prometheus\Component\Empresas\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A seção de cada divisão da CNAE (#__prometheus_empresas_cnae_divisao), de onde sai o segmento da empresa
 * (RF-ORG-007), também para a CNAE que o Administrador incluiu à mão.
 */
final class DivisoesDaCnae
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  string|null  O código do segmento (a seção, em minúscula); null sem CNAE ou com divisão desconhecida.
     */
    public function secao(?string $cnae): ?string
    {
        if ($cnae === null || \strlen($cnae) < 2) {
            return null;
        }

        $db      = $this->db;
        $divisao = substr($cnae, 0, 2);
        $secao   = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('secao'))
                ->from($db->quoteName(Tabelas::DIVISOES))
                ->where($db->quoteName('divisao') . ' = :divisao')
                ->bind(':divisao', $divisao)
        )->loadResult();

        return $secao === null ? null : strtolower((string) $secao);
    }

    /**
     * Grava as divisões que faltam; a que existe fica.
     *
     * @param   array<string, string>  $divisoes  Divisão (2 dígitos) => seção (letra).
     */
    public function semear(array $divisoes): void
    {
        $db         = $this->db;
        $existentes = array_flip($db->setQuery(
            $db->createQuery()->select($db->quoteName('divisao'))->from($db->quoteName(Tabelas::DIVISOES))
        )->loadColumn());

        foreach (array_diff_key($divisoes, $existentes) as $divisao => $secao) {
            $linha = (object) ['divisao' => (string) $divisao, 'secao' => strtolower($secao)];
            $db->insertObject(Tabelas::DIVISOES, $linha);
        }
    }
}
