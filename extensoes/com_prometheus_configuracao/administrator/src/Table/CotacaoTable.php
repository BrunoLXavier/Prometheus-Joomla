<?php

namespace Prometheus\Component\Configuracao\Administrator\Table;

use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Valor\Cotacao;
use Prometheus\Biblioteca\Valor\Dinheiro;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Cotação salva (RD-17): uma por moeda e dia, valor decimal positivo com até Cotacao::CASAS casas.
 */
class CotacaoTable extends CadastroTable
{
    protected const UNICAS = ['moeda', 'data'];

    protected const string ERRO_REPETIDO = 'COM_PROMETHEUS_CONFIGURACAO_ERRO_COTACAO_REPETIDA';

    /**
     * Uma cotação ativa por moeda e dia; a inativada não impede registrar outra. No banco, o índice único junta a
     * coluna gerada _ativa (1 na ativa, NULL na inativa, e NULL não conflita); o sublinhado a deixa fora do que a
     * Table grava, porque coluna gerada não aceita valor.
     */
    protected const bool UNICAS_SO_ENTRE_ATIVOS = true;

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__prometheus_configuracao_cotacao', $db, $dispatcher);
    }

    protected function erroDeFormato(): ?string
    {
        // A coluna é só o dia: o formato da tela (DataField) ou AAAA-MM-DD, com ou sem a hora.
        $data       = DataNaTela::paraBanco((string) $this->data);
        $this->data = $data ?? $this->data;
        $valor      = (string) $this->valor;

        $decimal = Dinheiro::decimalValido($valor) && Dinheiro::casas($valor) <= Cotacao::CASAS;

        if (!$decimal || bccomp($valor, '0', Cotacao::CASAS) <= 0) {
            return 'COM_PROMETHEUS_CONFIGURACAO_ERRO_VALOR_DA_COTACAO';
        }

        $moeda = (bool) preg_match('/^[A-Z]{3}$/', (string) $this->moeda);

        return $data === null || trim((string) $this->fonte) === '' || !$moeda
            ? 'COM_PROMETHEUS_CONFIGURACAO_ERRO_COTACAO'
            : null;
    }
}
