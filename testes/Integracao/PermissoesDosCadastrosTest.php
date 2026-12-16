<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Table\Asset;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Biblioteca\Joomla\Mvc\FichaSoLeitura;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoComponent;

/**
 * Permissões que só o Administrador recebe e a ficha só para leitura (RF-ACL-006; decisões 1B e 5A da verificação
 * da entrega 2).
 */
final class PermissoesDosCadastrosTest extends TesteComBanco
{
    #[Test]
    #[TestDox('RD-04, decisão 5A: o core.admin do com_privacy não se concede a outro grupo que não o Administrador')]
    public function privacidadeSoDoAdministrador(): void
    {
        PluginHelper::importPlugin('user');
        $grupos = self::componente(ConfiguracaoComponent::class)->gruposDosPerfis();
        $antes  = $this->regras('com_privacy');

        foreach ([$grupos['coordenacao'], $grupos['empresa']] as $outro) {
            try {
                $this->gravarRegras('com_privacy', ['core.admin' => [$grupos['administrador'] => 1, $outro => 1]]);
                self::fail('Concedeu o core.admin do com_privacy ao grupo ' . $outro);
            } catch (\RuntimeException $e) {
                self::assertSame(Text::_('PLG_USER_PROMETHEUSGRUPOS_PRIVACIDADE_SO_ADMINISTRADOR'), $e->getMessage());
                self::assertSame($antes, $this->regras('com_privacy'));
            }
        }

        // O grupo do Super User do instalador (Super Users), sem supor o id que o Joomla lhe dá.
        $superUser = Access::getGroupsByUser(self::admin(), false)[0];
        $this->gravarRegras('com_privacy', ['core.admin' => [$grupos['administrador'] => 1, $superUser => 1]]);
        self::assertSame(
            [$grupos['administrador'] => 1, $superUser => 1],
            $this->regras('com_privacy')['core.admin']
        );
    }

    #[Test]
    #[TestDox('RD-04: a anonimização dos contatos não se concede a outro grupo que não o Administrador')]
    public function anonimizarSoDoAdministrador(): void
    {
        PluginHelper::importPlugin('user');
        $grupos = self::componente(ConfiguracaoComponent::class)->gruposDosPerfis();

        $this->expectExceptionObject(
            new \RuntimeException(Text::_('PLG_USER_PROMETHEUSGRUPOS_ANONIMIZAR_SO_ADMINISTRADOR'))
        );
        $this->gravarRegras('com_prometheus_contatos', ['prometheus.anonimizar' => [$grupos['coordenacao'] => 1]]);
    }

    #[Test]
    #[TestDox('RF-ACL-006, decisão 1B: a ficha só para leitura trava todo campo, também dentro de subformulário')]
    public function fichaSoLeitura(): void
    {
        $formulario = Form::getInstance('prometheus.teste.leitura', <<<'XML'
            <form>
                <field name="nome" type="text"/>
                <fields name="grupo"><field name="email" type="email"/></fields>
                <field name="empresas" type="subform" multiple="true">
                    <form><field name="cargo" type="text"/></form>
                </field>
            </form>
            XML);

        FichaSoLeitura::travar($formulario);

        $campos = $formulario->getXml()->xpath('//field') ?: [];
        self::assertCount(4, $campos);

        foreach ($campos as $campo) {
            self::assertSame('true', (string) $campo['readonly'], (string) $campo['name']);
        }
    }

    /**
     * @return  array<string, array<int|string, int>>
     */
    private function regras(string $ativo): array
    {
        return json_decode((string) $this->db->setQuery(
            'SELECT rules FROM #__assets WHERE name = ' . $this->db->quote($ativo)
        )->loadResult(), true);
    }

    /**
     * @param   array<string, array<int|string, int>>  $mudanca  Ação => grupo => 1, por cima das regras atuais.
     */
    private function gravarRegras(string $ativo, array $mudanca): void
    {
        $tabela = new Asset($this->db);
        self::assertTrue($tabela->loadByName($ativo), $ativo);
        $tabela->rules = (string) json_encode($mudanca + $this->regras($ativo));
        $tabela->store();
    }
}
