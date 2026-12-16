<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\DecisaoDaCoordenacao as Decisao;

/**
 * A gravação de uma seção da ficha pelo modelo (ProspeccaoModel), com o que ela confere além do controlador: a
 * Temperatura só do Líder (RN-70, decisão 8C) e, na prospecção encerrada, só as Observações, na coluna nova (RN-72,
 * decisão 6C). Cada teste em processo próprio: o formulário do componente se carrega pelo JPATH_COMPONENT, uma
 * constante que a requisição de verdade define uma vez só.
 */
#[RunTestsInSeparateProcesses]
final class FichaDaProspeccaoTest extends TesteComBanco
{
    use EntradaFicticia;

    private int $id;

    private int $lider;

    protected function setUp(): void
    {
        parent::setUp();
        \define('JPATH_COMPONENT', JPATH_ADMINISTRATOR . '/components/com_prometheus_prospeccoes');
        self::ligarPlugins();
        $empresa     = $this->empresa('11444777000161', 'Empresa Fictícia da Ficha');
        $this->lider = $this->colaborador('Líder Fictício da Ficha', 'scf');
        $this->id    = $this->prospeccao($empresa, $this->lider);
        $this->abrir(self::PROSPECCOES, $this->id);
    }

    #[Test]
    #[TestDox('RN-70, decisão 8C: quem não é o Líder, nem o Super User, não grava a Temperatura')]
    public function temperaturaDeQuemNaoEOLider(): void
    {
        self::assertFalse(self::prospeccoes()->ehLider($this->id));

        $modelo = $this->modelo('temperatura');

        self::assertFalse($modelo->save(['id' => $this->id, 'temperatura_q1' => 'alta']));
        self::assertSame(Text::_('COM_PROMETHEUS_PROSPECCOES_ERRO_SO_LIDER_NA_TEMPERATURA'), $modelo->getError());
        self::assertNull($this->linha(self::PROSPECCOES, $this->id)['temperatura_q1']);
    }

    #[Test]
    #[TestDox('RN-70: o Líder, pela conta ligada ao colaborador, grava a Temperatura')]
    public function temperaturaDoLider(): void
    {
        $this->gravarColaborador($this->lider, ['usuario_id' => self::admin()]);
        self::assertTrue(self::prospeccoes()->ehLider($this->id));

        self::assertTrue($this->modelo('temperatura')->save(['id' => $this->id, 'temperatura_q1' => 'alta']));
        self::assertSame('alta', $this->linha(self::PROSPECCOES, $this->id)['temperatura_q1']);
    }

    #[Test]
    #[TestDox('RN-72, decisão 6C: na prospecção encerrada, só as Observações gravam, na coluna observacoes')]
    public function encerradaSoObservacoes(): void
    {
        $this->gravarNaProspeccao($this->id, [
            'decisao_aderencia'   => Decisao::FORA,
            'causa_nao_conversao' => 'fora_de_perfil',
            'data_decisao'        => '2026-12-01',
        ]);
        self::prospeccoes()->decidirAderencia($this->id, '');
        $this->abrir(self::PROSPECCOES, $this->id);

        $triagem = $this->modelo('triagem');
        self::assertFalse($triagem->save(['id' => $this->id, 'justificativa_aderencia' => 'Depois do fim']));
        self::assertSame(Text::_('COM_PROMETHEUS_PROSPECCOES_ERRO_SO_OBSERVACOES'), $triagem->getError());

        self::assertTrue($this->modelo('observacoes')->save(['id' => $this->id, 'observacoes' => 'Nota fictícia']));
        $linha = $this->linha(self::PROSPECCOES, $this->id);
        self::assertSame(['Nota fictícia', null], [$linha['observacoes'], $linha['justificativa_aderencia']]);
    }

    private function modelo(string $secao): AdminModel
    {
        Factory::getApplication()->getInput()->set('secao', $secao);
        $modelo = self::prospeccoes()->getMVCFactory()
            ->createModel('Prospeccao', 'Administrator', ['ignore_request' => true]);
        \assert($modelo instanceof AdminModel);

        return $modelo;
    }

    /**
     * @param   array<string, mixed>  $campos
     */
    private function gravarColaborador(int $id, array $campos): void
    {
        $linha = (object) (['id' => $id] + $campos);
        $this->db->updateObject('#__prometheus_colaboradores_colaborador', $linha, 'id');
    }
}
