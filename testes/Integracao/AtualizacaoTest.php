<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * A atualização do pacote anterior (1.0.0, o da AL_XAVIER) para o atual, feita pelo ferramentas/preparar-integracao.sh:
 * compara o banco com a foto tirada antes dela (testes/Integracao/versao-anterior.php). RR-03; ponto de atenção 6 do
 * plano da entrega 2.
 */
final class AtualizacaoTest extends TestCase
{
    private const FOTO = '/tmp/prometheus-versao-anterior.json';

    /** @var array{tabelas: array<string, array<string, array<string, mixed>>>, opcoes: array<string, mixed>, regras: array<string, mixed>} */
    private static array $foto;

    private DatabaseInterface $db;

    public static function setUpBeforeClass(): void
    {
        $arquivo = JPATH_ROOT . self::FOTO;

        if (!is_file($arquivo)) {
            self::fail(
                "Sem a foto da versão anterior ({$arquivo}): rode o preparar-integracao.sh com PACOTE_ANTERIOR."
            );
        }

        self::$foto = json_decode((string) file_get_contents($arquivo), true, 512, JSON_THROW_ON_ERROR);
    }

    protected function setUp(): void
    {
        $this->db = Factory::getContainer()->get(DatabaseInterface::class);
    }

    #[Test]
    #[TestDox('RR-03: a atualização mantém cada linha que as tabelas do Prometheus tinham na versão anterior')]
    public function naoPerdeDados(): void
    {
        self::assertGreaterThan(10, \count(self::$foto['tabelas']));

        foreach (self::$foto['tabelas'] as $tabela => $linhas) {
            $atuais = $this->linhas($tabela);

            foreach ($linhas as $chave => $linha) {
                self::assertSame($linha, $atuais[$chave] ?? null, "{$tabela} #{$chave}");
            }
        }
    }

    #[Test]
    #[TestDox('RR-03: o dado gravado na versão anterior, com a trilha, continua depois da atualização')]
    public function dadoDaVersaoAnterior(): void
    {
        $cotacao = $this->db->setQuery(
            "SELECT valor, fonte FROM #__prometheus_configuracao_cotacao WHERE moeda = 'EUR' AND data = '2020-01-02'"
        )->loadAssoc();

        self::assertSame(['valor' => '6.12345678', 'fonte' => 'Teste da atualização'], $cotacao);
    }

    #[Test]
    #[TestDox('RR-03: as Opções e as permissões da Base, inclusive a mudada pelo Administrador, ficam como estavam')]
    public function naoPerdeOpcoes(): void
    {
        foreach (self::$foto['opcoes'] as $componente => $opcoes) {
            $elemento = $this->db->quote($componente);
            $atuais   = json_decode((string) $this->db->setQuery(
                "SELECT params FROM #__extensions WHERE type = 'component' AND element = " . $elemento
            )->loadResult(), true);
            $mantidas = array_intersect_key((array) $atuais, (array) $opcoes);

            // A ordem das chaves no JSON não importa: a reinstalação (ReinstalacaoTest) a muda.
            ksort($opcoes);
            ksort($mantidas);
            self::assertSame($opcoes, $mantidas, $componente);
        }

        foreach (self::$foto['regras'] as $componente => $regras) {
            $atuais = json_decode((string) $this->db->setQuery(
                'SELECT rules FROM #__assets WHERE name = ' . $this->db->quote($componente)
            )->loadResult(), true);

            foreach ($regras as $acao => $grupos) {
                self::assertSame($grupos, $atuais[$acao] ?? null, "{$componente} {$acao}");
            }
        }

        $coordenacao = (string) self::$foto['opcoes']['com_prometheus_configuracao']['grupo_coordenacao'];
        self::assertSame(0, self::$foto['regras']['com_prometheus_configuracao']['core.manage'][$coordenacao]);
    }

    /**
     * @return  array<string, array<string, mixed>>  Linha por chave primária (id ou a primeira coluna), como a foto.
     */
    private function linhas(string $tabela): array
    {
        $linhas = [];

        foreach ($this->db->setQuery('SELECT * FROM ' . $this->db->quoteName('#__' . $tabela))->loadAssocList() as $l) {
            $linhas[(string) ($l['id'] ?? reset($l))] = array_map(fn ($v) => $v === null ? null : (string) $v, $l);
        }

        return $linhas;
    }
}
