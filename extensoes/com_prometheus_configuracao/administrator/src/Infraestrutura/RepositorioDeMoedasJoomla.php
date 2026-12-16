<?php

namespace Prometheus\Component\Configuracao\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Valor\Cotacao;
use Prometheus\Biblioteca\Valor\Moeda;
use Prometheus\Biblioteca\Valor\ParDeMoedas;
use Prometheus\Biblioteca\Valor\Situacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Moedas (RD-15) e cotações salvas (RD-17), nas tabelas #__prometheus_configuracao_moeda e _cotacao.
 */
final class RepositorioDeMoedasJoomla
{
    public const MOEDAS   = '#__prometheus_configuracao_moeda';
    public const COTACOES = '#__prometheus_configuracao_cotacao';

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  list<Moeda>  Na ordem do cadastro.
     */
    public function moedasAtivas(): array
    {
        $db    = $this->db;
        $ativo = Situacao::Ativo->value;

        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['codigo', 'casas', 'simbolo']))
                ->from($db->quoteName(self::MOEDAS))
                ->where($db->quoteName('situacao') . ' = :ativo')
                ->bind(':ativo', $ativo)
                ->order($db->quoteName('id'))
        )->loadObjectList();

        return array_map(
            fn (object $linha) => new Moeda((string) $linha->codigo, (int) $linha->casas, (string) $linha->simbolo),
            $linhas
        );
    }

    /**
     * @throws  \DomainException  Moeda fora do cadastro.
     */
    public function moeda(string $codigo): Moeda
    {
        $db    = $this->db;
        $linha = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['casas', 'simbolo']))
                ->from($db->quoteName(self::MOEDAS))
                ->where($db->quoteName('codigo') . ' = :codigo')
                ->bind(':codigo', $codigo)
        )->loadObject();

        return $linha === null ? throw new \DomainException($codigo)
            : new Moeda($codigo, (int) $linha->casas, (string) $linha->simbolo);
    }

    /**
     * @return  string|null  Código da moeda do registro; null se ele não existe.
     */
    public function codigoDe(int $id): ?string
    {
        $db     = $this->db;
        $codigo = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('codigo'))
                ->from($db->quoteName(self::MOEDAS))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadResult();

        return $codigo === null ? null : (string) $codigo;
    }

    /**
     * A cotação ativa salva para a moeda num dia (RD-17).
     */
    public function cotacao(ParDeMoedas $par, \DateTimeImmutable $data): ?Cotacao
    {
        $db    = $this->db;
        $moeda = $par->de->codigoIso;
        $dia   = $data->format('Y-m-d');
        $ativo = Situacao::Ativo->value;

        $linha = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['valor', 'fonte']))
                ->from($db->quoteName(self::COTACOES))
                ->where($db->quoteName('moeda') . ' = :moeda')
                ->where($db->quoteName('data') . ' = :dia')
                ->where($db->quoteName('situacao') . ' = :ativo')
                ->bind(':moeda', $moeda)
                ->bind(':dia', $dia)
                ->bind(':ativo', $ativo)
        )->loadObject();

        if (!$linha) {
            return null;
        }

        $dataDoDia = new \DateTimeImmutable($dia, new \DateTimeZone('UTC'));

        return new Cotacao($par, (string) $linha->valor, $dataDoDia, (string) $linha->fonte);
    }

    /**
     * @return  int  Cotações da moeda, ativas ou inativas.
     */
    public function quantasCotacoes(string $codigo): int
    {
        $db = $this->db;

        return (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName(self::COTACOES))
                ->where($db->quoteName('moeda') . ' = :codigo')
                ->bind(':codigo', $codigo)
        )->loadResult();
    }

    public function haCotacao(): bool
    {
        $db = $this->db;

        return (bool) $db->setQuery(
            $db->createQuery()->select('1')->from($db->quoteName(self::COTACOES))->setLimit(1)
        )->loadResult();
    }
}
