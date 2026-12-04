<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Instala o pacote de novo sobre o já instalado, pela CLI do Joomla, como a atualização da AL_XAVIER: fora da
 * transação dos outros testes, porque a CLI roda noutra conexão.
 */
final class ReinstalacaoTest extends TestCase
{
    /** Tabelas que a instalação semeia => o que conta como uma linha. */
    private const CONTAGENS = [
        '#__prometheus_configuracao_moeda'       => '1 = 1',
        '#__prometheus_regras_parametro'         => '1 = 1',
        '#__prometheus_regras_vigencia'          => '1 = 1',
        '#__prometheus_termos_termo'             => '1 = 1',
        '#__prometheus_termos_sinonimo_proibido' => '1 = 1',
        '#__usergroups'                          => '1 = 1',
        '#__viewlevels'                          => '1 = 1',
        '#__menu'                                => "link LIKE '%com\\_prometheus%'",
        '#__modules'                             => "module = 'mod_menu' AND client_id = 1",
        '#__extensions'                          => "element LIKE '%prometheus%'",
    ];

    private DatabaseInterface $db;

    protected function setUp(): void
    {
        $this->db = Factory::getContainer()->get(DatabaseInterface::class);
    }

    #[Test]
    #[TestDox('RR-03: reinstalar o pacote com dados não perde nem duplica nada e mantém o que o Administrador mudou')]
    public function reinstalaSemDuplicar(): void
    {
        $antes  = $this->contagens();
        $opcoes = $this->opcoes();
        $dolar  = $this->nomeDoDolar();
        $this->gravarOpcoes(['grupo_coordenacao' => '17'] + $opcoes);
        $this->renomearDolar('Dólar de teste');

        try {
            $saida = $this->instalar();

            self::assertStringContainsString('[OK]', $saida);
            self::assertStringNotContainsString('[ERROR]', $saida);
            self::assertSame($antes, $this->contagens());
            self::assertSame('17', $this->opcoes()['grupo_coordenacao']);
            self::assertSame('Dólar de teste', $this->nomeDoDolar());
        } finally {
            // Só a chave mudada pelo teste, sobre as opções que a reinstalação deixou.
            $depois = $this->opcoes();
            unset($depois['grupo_coordenacao']);
            $this->gravarOpcoes($depois + array_intersect_key($opcoes, ['grupo_coordenacao' => true]));
            $this->renomearDolar($dolar);
        }
    }

    private function nomeDoDolar(): string
    {
        return (string) $this->db->setQuery(
            "SELECT nome_pt_br FROM #__prometheus_configuracao_moeda WHERE codigo = 'USD'"
        )->loadResult();
    }

    private function renomearDolar(string $nome): void
    {
        $this->db->setQuery(
            'UPDATE #__prometheus_configuracao_moeda SET nome_pt_br = ' . $this->db->quote($nome)
            . " WHERE codigo = 'USD'"
        )->execute();
    }

    private function instalar(): string
    {
        $manifesto = simplexml_load_file(__DIR__ . '/../../extensoes/pkg_prometheus/pkg_prometheus.xml')
            ?: throw new \RuntimeException('Sem o manifesto do pacote.');
        $pacote    = \dirname(__DIR__, 2) . '/build/pkg_prometheus-' . trim((string) $manifesto->version) . '.zip';
        $comando   = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(JPATH_ROOT . '/cli/joomla.php')
            . ' extension:install --path=' . escapeshellarg($pacote) . ' 2>&1';

        exec($comando, $linhas, $saida);
        self::assertSame(0, $saida, implode("\n", $linhas));

        return implode("\n", $linhas);
    }

    /**
     * @return  array<string, int>
     */
    private function contagens(): array
    {
        $contagens = [];

        foreach (self::CONTAGENS as $tabela => $onde) {
            $contagens[$tabela] = (int) $this->db->setQuery(
                $this->db->createQuery()->select('COUNT(*)')->from($this->db->quoteName($tabela))->where($onde)
            )->loadResult();
        }

        return $contagens;
    }

    /**
     * @return  array<string, string>
     */
    private function opcoes(): array
    {
        return json_decode((string) $this->db->setQuery(
            "SELECT params FROM #__extensions WHERE element = 'com_prometheus_configuracao'"
        )->loadResult(), true);
    }

    /**
     * @param   array<string, string>  $opcoes
     */
    private function gravarOpcoes(array $opcoes): void
    {
        $json = json_encode($opcoes);
        $this->db->setQuery(
            'UPDATE #__extensions SET params = ' . $this->db->quote((string) $json)
            . " WHERE element = 'com_prometheus_configuracao'"
        )->execute();
    }
}
