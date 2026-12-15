<?php

namespace Prometheus\Component\Configuracao\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\QueryInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Dominio\RepositorioDeDominios;
use Prometheus\Biblioteca\Dominio\ValorDeDominio;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Configuracao\Administrator\Extension\ColunaDoIdioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Domínios e valores das listas (RD-19), nas tabelas #__prometheus_configuracao_dominio e _dominio_valor.
 */
final class RepositorioDeDominiosJoomla implements RepositorioDeDominios
{
    public const DOMINIOS = '#__prometheus_configuracao_dominio';
    public const VALORES  = '#__prometheus_configuracao_dominio_valor';

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * Os valores ativos de um domínio ativo: o domínio inativo sai de todas as seleções.
     */
    public function valoresAtivos(string $dominio): array
    {
        $ativo    = Situacao::Ativo->value;
        $consulta = $this->consulta($dominio)
            ->where($this->db->quoteName('v.situacao') . ' = :ativo')
            ->where($this->db->quoteName('d.situacao') . ' = :ativo')
            ->bind(':ativo', $ativo)
            ->order($this->db->quoteName(['v.ordem', 'v.id']));

        return array_map(
            fn (object $linha) => $this->valorDaLinha($dominio, $linha),
            $this->db->setQuery($consulta)->loadObjectList()
        );
    }

    /**
     * @throws  \DomainException  Valor fora do domínio.
     */
    public function valor(string $dominio, string $codigo): ValorDeDominio
    {
        $consulta = $this->consulta($dominio)
            ->where($this->db->quoteName('v.codigo') . ' = :codigo')
            ->bind(':codigo', $codigo);
        $linha    = $this->db->setQuery($consulta)->loadObject();

        return $linha ? $this->valorDaLinha($dominio, $linha) : throw new \DomainException($dominio . '.' . $codigo);
    }

    /**
     * @return  string  O rótulo no idioma de quem vê (ou o do pt-BR); o código, se o valor não existe.
     */
    public function rotulo(string $dominio, string $codigo, string $idioma = ''): string
    {
        $db       = $this->db;
        $consulta = $this->consulta($dominio)
            ->clear('select')
            ->select(ColunaDoIdioma::expressao('rotulo', 'v', $idioma))
            ->where($db->quoteName('v.codigo') . ' = :codigo')
            ->bind(':codigo', $codigo);
        $rotulo   = $db->setQuery($consulta)->loadResult();

        return $rotulo === null || $rotulo === '' ? $codigo : (string) $rotulo;
    }

    /**
     * @return  list<string>  Os códigos de todos os valores do domínio, na ordem do rótulo no idioma pedido (o
     *                        pt-BR, se falta), e na do domínio quando o rótulo empata.
     */
    public function ordemDosRotulos(string $dominio, string $idioma = ''): array
    {
        $db       = $this->db;
        $consulta = $this->consulta($dominio)
            ->clear('select')
            ->select($db->quoteName('v.codigo'))
            ->order(ColunaDoIdioma::expressao('rotulo', 'v', $idioma))
            ->order($db->quoteName(['v.ordem', 'v.codigo']));

        return array_map('strval', $db->setQuery($consulta)->loadColumn());
    }

    /**
     * Busca nos valores ativos de um domínio ativo: pelo começo do código, com ou sem a máscara (o texto sem pontos,
     * traços, barras e espaços), ou por parte do rótulo no idioma de quem vê.
     *
     * @return  array<string, string>  Código => rótulo, na ordem do domínio, até o limite.
     */
    public function buscarValores(string $dominio, string $texto, int $limite): array
    {
        $db       = $this->db;
        $ativo    = Situacao::Ativo->value;
        $rotulo   = ColunaDoIdioma::expressao('rotulo', 'v');
        $noRotulo = '%' . $db->escape(trim($texto), true) . '%';
        $noCodigo = $db->escape((string) preg_replace('/[\s.\/-]+/', '', $texto), true) . '%';
        $consulta = $this->consulta($dominio)
            ->clear('select')
            ->select($db->quoteName('v.codigo'))
            ->select($rotulo . ' AS ' . $db->quoteName('rotulo'))
            ->where($db->quoteName('v.situacao') . ' = :ativo')
            ->where($db->quoteName('d.situacao') . ' = :ativo')
            ->where('(' . $db->quoteName('v.codigo') . ' LIKE :codigo OR ' . $rotulo . ' LIKE :rotulo)')
            ->bind(':ativo', $ativo)
            ->bind(':codigo', $noCodigo)
            ->bind(':rotulo', $noRotulo)
            ->order($db->quoteName(['v.ordem', 'v.codigo']));

        return $db->setQuery($consulta, 0, max(1, $limite))->loadAssocList('codigo', 'rotulo');
    }

    /**
     * @return  array{0: string, 1: string}|null  Os códigos do domínio e do valor; null se o valor não existe.
     */
    public function codigosDoValor(int $id): ?array
    {
        $db    = $this->db;
        $linha = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['d.codigo', 'v.codigo'], ['dominio', 'valor']))
                ->from($db->quoteName(self::VALORES, 'v'))
                ->join('INNER', $db->quoteName(self::DOMINIOS, 'd'), $db->quoteName('d.id') . ' = '
                    . $db->quoteName('v.dominio_id'))
                ->where($db->quoteName('v.id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject();

        return $linha ? [(string) $linha->dominio, (string) $linha->valor] : null;
    }

    /**
     * Se o domínio tem valor protegido (RD-19): inativá-lo tiraria o valor das listas.
     */
    public function temValorProtegido(int $dominioId): bool
    {
        $db = $this->db;

        return (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName(self::VALORES))
                ->where($db->quoteName('dominio_id') . ' = :id')
                ->where($db->quoteName('protegido') . ' = 1')
                ->bind(':id', $dominioId, ParameterType::INTEGER)
        )->loadResult() > 0;
    }

    private function consulta(string $dominio): QueryInterface
    {
        $db = $this->db;

        return $db->createQuery()
            ->select($db->quoteName(['v.codigo', 'v.protegido', 'v.situacao']))
            ->from($db->quoteName(self::VALORES, 'v'))
            ->join('INNER', $db->quoteName(self::DOMINIOS, 'd'), $db->quoteName('d.id') . ' = '
                . $db->quoteName('v.dominio_id'))
            ->where($db->quoteName('d.codigo') . ' = :dominio')
            ->bind(':dominio', $dominio);
    }

    private function valorDaLinha(string $dominio, object $linha): ValorDeDominio
    {
        return new ValorDeDominio(
            $dominio,
            (string) $linha->codigo,
            (bool) $linha->protegido,
            $linha->situacao === Situacao::Ativo->value
        );
    }
}
