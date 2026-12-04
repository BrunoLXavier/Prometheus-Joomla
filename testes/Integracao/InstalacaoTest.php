<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoComponent;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;

/**
 * O que a instalação limpa do pkg_prometheus deixou no Joomla (ferramentas/preparar-integracao.sh).
 */
final class InstalacaoTest extends TesteComBanco
{
    private const MANIFESTO = __DIR__ . '/../../extensoes/pkg_prometheus/pkg_prometheus.xml';

    private const COMPONENTES = [
        'com_prometheus_configuracao', 'com_prometheus_regras', 'com_prometheus_auditoria', 'com_prometheus_termos',
    ];

    #[Test]
    #[TestDox('RR-03: o pacote instala e liga cada extensão do manifesto, todas presas a ele')]
    public function instalaAsExtensoesDoManifesto(): void
    {
        $pacote   = $this->extensao('package', 'pkg_prometheus');
        $manifesto = simplexml_load_file(self::MANIFESTO) ?: throw new \RuntimeException('manifesto');

        self::assertSame(trim((string) $manifesto->version), json_decode($pacote->manifest_cache)->version);

        foreach ($manifesto->files->file as $arquivo) {
            $extensao = $this->extensao((string) $arquivo['type'], (string) $arquivo['id'], (string) $arquivo['group']);

            self::assertSame(1, (int) $extensao->enabled, (string) $arquivo['id']);
            self::assertSame((int) $pacote->extension_id, (int) $extensao->package_id, (string) $arquivo['id']);
        }
    }

    #[Test]
    #[TestDox('RF-ADM-006: as Opções apontam os três perfis de que o código depende para grupos que existem')]
    public function gruposDosPerfis(): void
    {
        $grupos = self::componente(ConfiguracaoComponent::class)->gruposDosPerfis();

        self::assertSame(['administrador', 'coordenacao', 'empresa'], array_keys($grupos));

        foreach ($grupos as $perfil => $id) {
            self::assertSame(1, $this->contar('#__usergroups', 'id = ' . (int) $id), $perfil);
        }
    }

    #[Test]
    #[TestDox('RF-ACL-001: a exclusão definitiva de cada componente é concedida só ao Administrador')]
    public function exclusaoDefinitivaSoDoAdministrador(): void
    {
        $administrador = (string) self::componente(ConfiguracaoComponent::class)->gruposDosPerfis()['administrador'];

        foreach (self::COMPONENTES as $componente) {
            $regras = json_decode((string) $this->ativo($componente)->rules, true);

            if ($componente !== 'com_prometheus_auditoria') {
                self::assertSame([$administrador => 1], $regras['prometheus.excluir_definitivo'], $componente);
            }

            self::assertSame([$administrador => 1], $regras['core.admin'], $componente);
        }
    }

    #[Test]
    #[TestDox('RD-15: a semente traz as moedas BRL, USD e EUR, ativas, e a moeda base BRL')]
    public function sementeDasMoedas(): void
    {
        $configuracao = self::componente(ConfiguracaoComponent::class);

        self::assertSame(['BRL', 'USD', 'EUR'], array_map(fn ($m) => $m->codigoIso, $configuracao->moedasAtivas()));
        self::assertSame('BRL', $configuracao->moedaBase()->codigoIso);
        self::assertSame(2, $configuracao->moeda('BRL')->casas);
    }

    #[Test]
    #[TestDox('RF-REG-005: a semente traz os parâmetros da Base, cada um com vigência desde a instalação')]
    public function sementeDosParametros(): void
    {
        $regras = self::componente(RegrasComponent::class);

        self::assertSame('15', $regras->valor('bloqueio.expira_minutos'));
        self::assertSame('BRL', $regras->valor('moeda_base'));
        self::assertSame('16', $regras->valor('sessao.horas_maximas'));

        foreach (['bloqueio.expira_minutos', 'moeda_base', 'sessao.horas_maximas'] as $codigo) {
            $vigencias = $regras->porCodigo($codigo)->vigencias();

            self::assertCount(1, $vigencias, $codigo);
            self::assertNull($vigencias[0]->fim, $codigo);
        }
    }

    #[Test]
    #[TestDox('RF-I18N-006: a semente do dicionário é o docs/termos/dicionario.json vigente, termo a termo')]
    public function sementeDoDicionario(): void
    {
        $arquivo = json_decode((string) file_get_contents(__DIR__ . '/../../docs/termos/dicionario.json'), true);
        $codigos = $this->db->setQuery('SELECT codigo FROM #__prometheus_termos_termo ORDER BY codigo')->loadColumn();
        $doArquivo = array_column($arquivo, 'codigo');
        sort($doArquivo);

        self::assertSame($doArquivo, $codigos);
        self::assertSame(\count($doArquivo), $this->contar('#__prometheus_termos_semeado'));
    }

    #[Test]
    #[TestDox('RI-31: a administração usa o tema do Prometheus, filho do Atum')]
    public function temaDaAdministracao(): void
    {
        $padrao = $this->db->setQuery(
            'SELECT template FROM #__template_styles WHERE client_id = 1 AND home = ' . $this->db->quote('1')
        )->loadResult();

        self::assertSame('prometheus_admin', $padrao);
    }

    private function extensao(string $tipo, string $elemento, string $grupo = ''): object
    {
        $db    = $this->db;
        $query = $db->createQuery()->select('*')->from('#__extensions')
            ->where($db->quoteName('type') . ' = ' . $db->quote($tipo))
            ->where($db->quoteName('element') . ' = ' . $db->quote($elemento))
            ->where($db->quoteName('folder') . ' = ' . $db->quote($grupo));

        return $db->setQuery($query)->loadObject() ?? throw new \RuntimeException($tipo . ' ' . $elemento);
    }

    private function ativo(string $nome): object
    {
        return $this->db->setQuery(
            'SELECT rules FROM #__assets WHERE name = ' . $this->db->quote($nome)
        )->loadObject() ?? throw new \RuntimeException($nome);
    }
}
