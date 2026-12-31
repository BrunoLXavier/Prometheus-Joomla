<?php

namespace Prometheus\Component\Regras\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Database\QueryInterface;
use Prometheus\Biblioteca\Valor\Situacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista dos parâmetros (RF-ADM-002, RF-REG-001, RD-07): o valor que vale agora, desde quando, e a próxima vigência
 * agendada, se houver.
 */
class ParametrosModel extends ListaDasRegras
{
    protected const string TABELA = '#__prometheus_regras_parametro';

    protected const BUSCA = ['a.codigo', 'a.regra'];

    protected const ORDENAVEIS = ['a.codigo', 'a.regra', 'valor', 'desde', 'proximo_inicio'];

    private const VIGENCIAS = '#__prometheus_regras_vigencia';

    /**
     * Código do parâmetro => nome traduzido, e regra => nome; lidos uma vez por requisição (a lista e o total).
     *
     * @var array<string, array<string, string>>
     */
    private array $nomes = [];

    protected function ampliar(QueryInterface $consulta): void
    {
        // Os marcadores repetem o mesmo valor, que não muda até a consulta rodar.
        $db    = $this->getDatabase();
        $agora = Factory::getDate()->toSql();
        $ativo = Situacao::Ativo->value;

        $consulta->select($db->quoteName(['a.codigo', 'a.nome', 'a.regra', 'a.tipo', 'a.moeda', 'a.unidade']))
            ->select($db->quoteName(['v.valor', 'v.inicio'], ['valor', 'desde']))
            ->select($db->quoteName(['p.valor', 'p.inicio'], ['proximo_valor', 'proximo_inicio']))
            ->join(
                'LEFT',
                $db->quoteName(self::VIGENCIAS, 'v'),
                $db->quoteName('v.parametro_id') . ' = ' . $db->quoteName('a.id')
                . ' AND ' . $db->quoteName('v.situacao') . ' = :ativo'
                . ' AND ' . $db->quoteName('v.inicio') . ' <= :agora'
                . ' AND (' . $db->quoteName('v.fim') . ' IS NULL OR ' . $db->quoteName('v.fim') . ' > :agoraFim)'
            )
            ->join(
                'LEFT',
                '(' . $this->inicioDaProxima() . ') AS ' . $db->quoteName('f'),
                $db->quoteName('f.parametro_id') . ' = ' . $db->quoteName('a.id')
            )
            ->join(
                'LEFT',
                $db->quoteName(self::VIGENCIAS, 'p'),
                $db->quoteName('p.parametro_id') . ' = ' . $db->quoteName('a.id')
                . ' AND ' . $db->quoteName('p.inicio') . ' = ' . $db->quoteName('f.inicio')
                . ' AND ' . $db->quoteName('p.situacao') . ' = :ativoProxima'
            )
            ->bind(':ativo', $ativo)
            ->bind(':agora', $agora)
            ->bind(':agoraFim', $agora)
            ->bind(':ativoFutura', $ativo)
            ->bind(':agoraFutura', $agora)
            ->bind(':ativoProxima', $ativo);
    }

    /**
     * O valor ordena os numéricos primeiro, por número, e os outros depois, como texto (M2): "9" vem antes de "10".
     *
     * @return  list<string>
     */
    protected function termosDaOrdem(string $ordem, string $direcao): array
    {
        $db = $this->getDatabase();

        // Parâmetro e Regra ordenam pelo nome que a tela mostra, no idioma de quem vê (RI-06).
        if ($ordem === 'a.codigo' || $ordem === 'a.regra') {
            $coluna = $db->quoteName($ordem);
            $nomes  = $ordem === 'a.codigo' ? $this->nomesDosParametros() : $this->nomesDasRegras();

            return [
                OrdemPeloNome::campo($db, $coluna, OrdemPeloNome::codigos($nomes)) . ' ' . $direcao,
                $db->quoteName('a.codigo') . ' ' . $direcao,
            ];
        }

        if ($ordem !== 'valor') {
            return parent::termosDaOrdem($ordem, $direcao);
        }

        $valor    = $db->quoteName('v.valor');
        $numerico = $valor . " REGEXP '^-?[0-9]+([.][0-9]+)?$'";

        return [
            $numerico . ' DESC',
            'CASE WHEN ' . $numerico . ' THEN CAST(' . $valor . ' AS DECIMAL(40,10)) END ' . $direcao,
            $valor . ' ' . $direcao,
        ];
    }

    protected function buscaPeloNome(string $busca): array
    {
        $db = $this->getDatabase();

        return [
            ...$this->dentre($db->quoteName('a.codigo'), OrdemPeloNome::contendo($this->nomesDosParametros(), $busca)),
            ...$this->dentre($db->quoteName('a.regra'), OrdemPeloNome::contendo($this->nomesDasRegras(), $busca)),
        ];
    }

    /**
     * O nome do parâmetro é uma chave de idioma do componente que o semeou: carrega o idioma dele antes de traduzir.
     *
     * @return  array<string, string>
     */
    private function nomesDosParametros(): array
    {
        if (!isset($this->nomes['parametros'])) {
            $this->nomes['parametros'] = [];

            foreach ($this->colunas(['codigo', 'nome']) as $linha) {
                IdiomaDoNome::carregar((string) $linha->nome);
                $this->nomes['parametros'][(string) $linha->codigo] = Text::_((string) $linha->nome);
            }
        }

        return $this->nomes['parametros'];
    }

    /**
     * @return  array<string, string>  A regra sem nome conhecido entra pelo código gravado.
     */
    private function nomesDasRegras(): array
    {
        if (!isset($this->nomes['regras'])) {
            $this->nomes['regras'] = [];

            foreach ($this->colunas(['regra']) as $linha) {
                $this->nomes['regras'][(string) $linha->regra] = RotuloDaRegra::nome((string) $linha->regra);
            }
        }

        return $this->nomes['regras'];
    }

    /**
     * @param   list<string>  $colunas  Colunas da tabela dos parâmetros, sem repetição.
     *
     * @return  list<object>
     */
    private function colunas(array $colunas): array
    {
        $db = $this->getDatabase();

        return $db->setQuery(
            $db->createQuery()
                ->select('DISTINCT ' . implode(', ', $db->quoteName($colunas)))
                ->from($db->quoteName(static::TABELA))
        )->loadObjectList();
    }

    /**
     * O início da primeira vigência futura de cada parâmetro; os marcadores são ligados em ampliar().
     */
    private function inicioDaProxima(): QueryInterface
    {
        $db = $this->getDatabase();

        return $db->createQuery()
            ->select($db->quoteName('parametro_id'))
            ->select('MIN(' . $db->quoteName('inicio') . ') AS ' . $db->quoteName('inicio'))
            ->from($db->quoteName(self::VIGENCIAS))
            ->where($db->quoteName('situacao') . ' = :ativoFutura')
            ->where($db->quoteName('inicio') . ' > :agoraFutura')
            ->group($db->quoteName('parametro_id'));
    }
}
