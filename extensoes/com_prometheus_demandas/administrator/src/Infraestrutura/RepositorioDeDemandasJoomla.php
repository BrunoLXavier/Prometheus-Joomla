<?php

namespace Prometheus\Component\Demandas\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Prometheus\Component\Demandas\Administrator\Aplicacao\NovaDemanda;
use Prometheus\Component\Demandas\Administrator\Aplicacao\Porta\RepositorioDeDemandas;
use Prometheus\Component\Demandas\Administrator\Dominio\PortaDeEntrada;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

final class RepositorioDeDemandasJoomla implements RepositorioDeDemandas
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function criar(NovaDemanda $demanda, int $usuarioId, \DateTimeImmutable $quando): int
    {
        $linha = (object) [
            'empresa_id'             => $demanda->empresaId,
            'porta_entrada'          => $demanda->porta,
            'prospeccao_anterior_id' => $demanda->porta === PortaDeEntrada::REATIVACAO ? $demanda->anteriorId : null,
            'data_contato'           => $demanda->dataDoContato?->format('Y-m-d'),
            'descricao'              => $demanda->descricao === '' ? null : $demanda->descricao,
            'created'                => $quando->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            'created_by'             => $usuarioId,
        ];
        $this->db->insertObject(Tabelas::DEMANDAS, $linha, 'id');

        return (int) $linha->id;
    }
}
