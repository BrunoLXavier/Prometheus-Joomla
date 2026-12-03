<?php

namespace Prometheus\Component\Configuracao\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Traducao\TextoNosIdiomas;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Configuracao\Administrator\Extension\ColunaDoIdioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os textos que os cadastros da Configuração gravam nos três idiomas: o rótulo de cada valor ativo de domínio ativo e o
 * nome de cada moeda ativa, com a ficha onde se traduzem (RF-I18N-004). Inativo sai das seleções e da lista.
 */
final class TextosDosCadastros
{
    private const FICHA = 'index.php?option=com_prometheus_configuracao&task=%s.edit&id=%d';

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  list<TextoNosIdiomas>
     */
    public function todos(): array
    {
        return array_merge($this->valores(), $this->moedas());
    }

    /**
     * @return  list<TextoNosIdiomas>
     */
    private function valores(): array
    {
        $db    = $this->db;
        $ativo = Situacao::Ativo->value;
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['v.id', 'd.codigo'], ['id', 'dominio']))
                ->select($db->quoteName($this->colunas('v.rotulo_')))
                ->from($db->quoteName(RepositorioDeDominiosJoomla::VALORES, 'v'))
                ->join('INNER', $db->quoteName(RepositorioDeDominiosJoomla::DOMINIOS, 'd'), 'd.id = v.dominio_id')
                ->where($db->quoteName('v.situacao') . ' = :ativo')
                ->where($db->quoteName('d.situacao') . ' = :ativod')
                ->bind(':ativo', $ativo)
                ->bind(':ativod', $ativo)
                ->order($db->quoteName(['d.codigo', 'v.ordem', 'v.id']))
        )->loadAssocList();

        return array_map(
            fn (array $l) => new TextoNosIdiomas(
                TextoNosIdiomas::VALOR_DE_DOMINIO,
                (string) $l['dominio'],
                $this->textos($l, 'rotulo_'),
                sprintf(self::FICHA, 'valor', (int) $l['id'])
            ),
            $linhas
        );
    }

    /**
     * @return  list<TextoNosIdiomas>
     */
    private function moedas(): array
    {
        $db     = $this->db;
        $ativo  = Situacao::Ativo->value;
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'codigo']))
                ->select($db->quoteName($this->colunas('nome_')))
                ->from($db->quoteName(RepositorioDeMoedasJoomla::MOEDAS))
                ->where($db->quoteName('situacao') . ' = :ativo')
                ->bind(':ativo', $ativo)
                ->order($db->quoteName('codigo'))
        )->loadAssocList();

        return array_map(
            fn (array $l) => new TextoNosIdiomas(
                TextoNosIdiomas::MOEDA,
                (string) $l['codigo'],
                $this->textos($l, 'nome_'),
                sprintf(self::FICHA, 'moeda', (int) $l['id'])
            ),
            $linhas
        );
    }

    /**
     * @return  list<string>  As três colunas do texto (rotulo_pt_br...), com o apelido da tabela se houver.
     */
    private function colunas(string $prefixo): array
    {
        return array_map(fn (string $sufixo) => $prefixo . $sufixo, array_values(ColunaDoIdioma::IDIOMAS));
    }

    /**
     * @param   array<string, mixed>  $linha    Linha lida.
     * @param   string                $prefixo  rotulo_ ou nome_.
     *
     * @return  array<string, string>  Idioma => texto.
     */
    private function textos(array $linha, string $prefixo): array
    {
        $textos = [];

        foreach (ColunaDoIdioma::IDIOMAS as $tag => $sufixo) {
            $textos[$tag] = (string) ($linha[$prefixo . $sufixo] ?? '');
        }

        return $textos;
    }
}
