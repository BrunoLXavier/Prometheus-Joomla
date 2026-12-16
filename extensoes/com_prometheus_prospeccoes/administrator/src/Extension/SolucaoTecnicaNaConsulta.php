<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\TrilhaSimplificada;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\SolucaoTecnicaJoomla as Leitor;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O Valor e a trilha simplificada em SQL, só para a lista ordenar e filtrar no banco (a tela mostra o que o domínio
 * calcula de cada linha): a mesma conta do ValorDaProspeccao (cada faixa convertida pela cotação gravada e
 * arredondada em 4 casas, o ponto médio nas casas da moeda base) e os mesmos critérios da TrilhaSimplificada, com os
 * parâmetros que valem agora. Sem a moeda base, o Valor é nulo e nenhuma prospecção está na trilha.
 */
final class SolucaoTecnicaNaConsulta
{
    public function __construct(private readonly DatabaseInterface $db, private readonly Leitor $leitor = new Leitor())
    {
    }

    /**
     * @return  list<string>  O que a lista seleciona: as colunas que o domínio lê (para a tela) e o Valor e a trilha
     *          calculados (valor_da_prospeccao e na_trilha, para ordenar).
     */
    public function colunas(): array
    {
        $db = $this->db;

        return [
            ...array_map(fn (string $coluna) => $db->quoteName('a.' . $coluna), Leitor::COLUNAS),
            $this->valor() . ' AS ' . $db->quoteName('valor_da_prospeccao'),
            $this->trilha() . ' AS ' . $db->quoteName('na_trilha'),
        ];
    }

    /**
     * @return  string  A expressão do Valor na moeda base (nula a calcular), com a tabela da prospecção como "a".
     */
    public function valor(): string
    {
        try {
            $base = Fontes::dosCampos()?->moedaBase();
        } catch (\DomainException) {
            $base = null;
        }

        if ($base === null) {
            return 'NULL';
        }

        return 'ROUND((' . $this->faixa('faixa_minima', $base->codigoIso) . ' + '
            . $this->faixa('faixa_maxima', $base->codigoIso) . ') / 2, ' . $base->casas . ')';
    }

    /**
     * @return  string  A expressão que dá 1 na trilha simplificada e 0 fora dela.
     */
    public function trilha(): string
    {
        $maximo = $this->leitor->parametro(Leitor::VALOR_MAXIMO);
        $prazo  = $this->leitor->parametro(Leitor::PRAZO_MAXIMO);
        $valor  = $this->valor();

        // O limite vai como literal decimal (comparado a texto, o banco passaria a ponto flutuante).
        if (!preg_match('/^\d+(?:\.\d+)?$/', (string) $maximo) || $prazo === null || $valor === 'NULL') {
            return '0';
        }

        $db     = $this->db;
        $limite = (string) $maximo;
        $base   = (string) Fontes::dosCampos()?->moedaBase()->codigoIso;

        return 'COALESCE(' . $valor . ' < ' . $limite
            . ' AND ' . $this->faixa('faixa_maxima', $base) . ' < ' . $limite
            . ' AND ' . $db->quoteName('a.contratacao') . ' = ' . $db->quote(TrilhaSimplificada::CONTRATACAO_DIRETA)
            . ' AND ' . $db->quoteName('a.potencial_pi') . ' = 0'
            . ' AND ' . $db->quoteName('a.prazo_meses') . ' <= ' . (int) $prazo . ', 0)';
    }

    /**
     * A faixa na moeda base: como gravada na base; fora dela, só com a cotação e a data da cotação.
     */
    private function faixa(string $campo, string $base): string
    {
        $db = $this->db;
        [$valor, $moeda, $cotacao, $data] = array_map(
            fn (string $coluna) => $db->quoteName('a.' . $coluna),
            [$campo . '_valor', $campo . '_moeda', $campo . '_cotacao', $campo . '_data_cotacao']
        );

        return '(CASE WHEN ' . $moeda . ' = ' . $db->quote($base) . ' THEN ' . $valor
            . ' WHEN ' . $data . ' IS NOT NULL THEN ROUND(' . $valor . ' * ' . $cotacao . ', 4) END)';
    }
}
