<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Component\Termos\Administrator\Dominio\ArquivoDoDicionario;
use Prometheus\Component\Termos\Administrator\Extension\Pendencia;
use Prometheus\Component\Termos\Administrator\Extension\TermosComponent;

/**
 * Dicionário de termos no banco: semente, importação do dicionario.json versionado e traduções pendentes.
 */
final class TermosTest extends TesteComBanco
{
    private const TERMOS     = '#__prometheus_termos_termo';
    private const SINONIMOS  = '#__prometheus_termos_sinonimo_proibido';
    private const DICIONARIO = __DIR__ . '/../../docs/termos/dicionario.json';

    #[Test]
    #[TestDox('RF-I18N-006: semear de novo não duplica os termos do dicionário')]
    public function semearDeNovoNaoDuplica(): void
    {
        $antes = $this->contar(self::TERMOS);

        $this->termos()->semear();

        self::assertSame($antes, $this->contar(self::TERMOS));
        self::assertSame(\count($this->dicionario()), $antes);
    }

    #[Test]
    #[TestDox('RF-I18N-005: importar o dicionário acrescenta o termo novo e não apaga o termo criado na tela')]
    public function importarNaoApagaOCriadoNaTela(): void
    {
        $daTela  = $this->inserir(self::TERMOS, [
            'codigo' => 'termo_da_tela', 'termo_pt_br' => 'Termo da tela', 'origem' => 'tela',
        ]);
        $arquivo = $this->dicionario();
        $arquivo[] = [
            'codigo' => 'termo_importado', 'nomeNoCodigo' => 'termoImportado', 'definicao' => 'Termo de teste',
            'fonte' => 'teste', 'termo' => ['pt-BR' => 'Termo importado', 'en-US' => 'Imported term',
            'es-ES' => 'Término importado'], 'sinonimosProibidos' => ['pt-BR' => [], 'en-US' => [], 'es-ES' => []],
        ];

        $plano = $this->termos()->importarDicionario()->aplicar(ArquivoDoDicionario::ler($arquivo), self::admin());

        self::assertCount(1, $plano->novos);
        self::assertSame('ativo', $this->linha(self::TERMOS, $daTela)['situacao']);
        self::assertSame(1, $this->contar(self::TERMOS, "codigo = 'termo_importado' AND situacao = 'ativo'"));
    }

    #[Test]
    #[TestDox('RF-I18N-005: o sinônimo proibido novo do arquivo se soma aos do termo, com auditoria')]
    public function importarSomaSinonimo(): void
    {
        $arquivo = $this->dicionario();
        $arquivo[0]['sinonimosProibidos']['en-US'][] = 'Lead de teste';
        $id = (int) $this->db->setQuery(
            $this->db->createQuery()->select('id')->from(self::TERMOS)
                ->where($this->db->quoteName('codigo') . ' = ' . $this->db->quote($arquivo[0]['codigo']))
        )->loadResult();

        $this->termos()->importarDicionario()->aplicar(ArquivoDoDicionario::ler($arquivo), self::admin());

        self::assertSame(1, $this->contar(self::SINONIMOS, "termo_id = {$id} AND sinonimo = 'Lead de teste'"));
        $ultimo = array_slice($this->eventos(TermosComponent::CONTEXTO_TERMO, $id), -1)[0];
        self::assertSame(AcaoAuditada::ALTERACAO, $ultimo->acao);
        self::assertSame('{"sinonimos_en_us":"Lead de teste"}', $ultimo->depois);
        self::assertNull($this->linha(self::TERMOS, $id)['checked_out']);
    }

    #[Test]
    #[TestDox('RF-I18N-004: o rótulo de domínio sem tradução em es-ES aparece nas traduções pendentes')]
    public function valorSemTraducaoPendente(): void
    {
        $dominio = $this->inserir('#__prometheus_configuracao_dominio', [
            'codigo' => 'porte_teste', 'nome_pt_br' => 'Porte de teste',
        ]);
        $this->inserir('#__prometheus_configuracao_dominio_valor', [
            'dominio_id' => $dominio, 'codigo' => 'grande', 'rotulo_pt_br' => 'Grande porte de teste',
            'rotulo_en_us' => 'Large',
        ]);

        $pendentes = array_filter(
            $this->termos()->pendencias(),
            fn (Pendencia $p) => $p->origem === Pendencia::VALOR && $p->texto === 'Grande porte de teste'
        );

        self::assertSame(['es-ES'], array_values(array_map(fn (Pendencia $p) => $p->idioma, $pendentes)));
        self::assertNotSame('', array_values($pendentes)[0]->link);
    }

    /**
     * @return  list<array<string, mixed>>
     */
    private function dicionario(): array
    {
        return json_decode((string) file_get_contents(self::DICIONARIO), true, 512, JSON_THROW_ON_ERROR);
    }

    private function termos(): TermosComponent
    {
        return self::componente(TermosComponent::class);
    }
}
