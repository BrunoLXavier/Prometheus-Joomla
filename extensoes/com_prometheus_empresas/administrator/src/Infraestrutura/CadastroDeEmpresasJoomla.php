<?php

namespace Prometheus\Component\Empresas\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\CadastroDeEmpresas;
use Prometheus\Component\Empresas\Administrator\Dominio\Cnpj;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Empresas em #__prometheus_empresas_empresa.
 */
final class CadastroDeEmpresasJoomla implements CadastroDeEmpresas
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function idDoCnpj(string $cnpj): ?int
    {
        return $this->id('cnpj', $cnpj);
    }

    public function matrizDaRaiz(string $raiz): ?int
    {
        return $this->id('cnpj', $raiz . Cnpj::ORDEM_DA_MATRIZ, true);
    }

    public function ativa(int $id): ?bool
    {
        $linha = $this->linha($id);

        return $linha === null ? null : $linha->situacao === Situacao::Ativo->value;
    }

    public function identificacao(int $id): ?array
    {
        $linha = $this->linha($id);

        return $linha === null ? null : [
            'raiz'        => (string) $linha->raiz,
            'ordem'       => (string) $linha->ordem,
            'razaoSocial' => (string) $linha->razao_social,
        ];
    }

    /**
     * @param   bool  $prefixo  O valor é o começo do CNPJ (a raiz e a ordem da matriz, sem os verificadores).
     */
    private function id(string $coluna, string $valor, bool $prefixo = false): ?int
    {
        $db       = $this->db;
        $consulta = $db->createQuery()
            ->select($db->quoteName('id'))
            ->from($db->quoteName(Tabelas::EMPRESAS));

        if ($prefixo) {
            $inicio = $db->escape($valor, true) . '%';
            $consulta->where($db->quoteName($coluna) . ' LIKE :valor')->bind(':valor', $inicio);
        } else {
            $consulta->where($db->quoteName($coluna) . ' = :valor')->bind(':valor', $valor);
        }

        $id = $db->setQuery($consulta, 0, 1)->loadResult();

        return $id === null ? null : (int) $id;
    }

    private function linha(int $id): ?object
    {
        $db = $this->db;

        return $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['raiz', 'ordem', 'razao_social', 'situacao']))
                ->from($db->quoteName(Tabelas::EMPRESAS))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject() ?: null;
    }
}
