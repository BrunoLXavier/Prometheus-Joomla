<?php

namespace Prometheus\Component\Empresas\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Configuracao\Administrator\Extension\ItemDaSemente;
use Prometheus\Component\Empresas\Administrator\Infraestrutura\AnosDeClienteNovoJoomla;
use Prometheus\Component\Empresas\Administrator\Infraestrutura\DivisoesDaCnae;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Semente das Empresas (especificação da entrega 2, "Sementes"; manual, seção 7.4.1): os domínios pelo serviço público
 * da Configuração, o parâmetro cliente.anos_cliente_novo pelo das Regras e as subclasses e divisões da CNAE da semente
 * gerada (semente/cnae.json). Só trata código nunca semeado: o que o Administrador mudou fica, e o que ele excluiu
 * definitivamente não volta (SementeDoComponente). Os textos vêm do .ini de cada idioma; a CNAE, em português nos três.
 */
final class SementeDasEmpresas
{
    /**
     * Domínio => chave do nome e os valores (código => chave do rótulo e se é protegido, RD-19). A UF e a CNAE ficam
     * fora: o rótulo da UF é a sigla, e a CNAE vem da semente gerada.
     */
    private const DOMINIOS = [
        'tipo_empresa'     => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_TIPO_EMPRESA', [
            'empresa_privada'      => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_TIPO_EMPRESA_PRIVADA', false],
            'empresa_publica'      => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_TIPO_EMPRESA_PUBLICA', false],
            'sistema_industria'    => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_TIPO_SISTEMA_INDUSTRIA', false],
            'agencia_fomento'      => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_TIPO_AGENCIA_FOMENTO', false],
            'instituicao_pesquisa' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_TIPO_INSTITUICAO_PESQUISA', false],
            'isi_outro_dr'         => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_TIPO_ISI_OUTRO_DR', false],
        ]],
        'porte'            => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_PORTE', [
            'pme'    => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_PORTE_PME', true],
            'grande' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_PORTE_GRANDE', true],
        ]],
        'fonte_porte'      => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_FONTE_PORTE', [
            'declaracao_empresa' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_FONTE_DECLARACAO', false],
            'dado_publico'       => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_FONTE_DADO_PUBLICO', false],
        ]],
        'origem_contrato'  => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_ORIGEM_CONTRATO', [
            'isi_svp' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_ORIGEM_ISI_SVP', false],
            'ist_edi' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_ORIGEM_IST_EDI', false],
        ]],
        'natureza_servico' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_NATUREZA_SERVICO', [
            'pdi'                             => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_NATUREZA_PDI', true],
            'servico_tecnologico'             => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_NATUREZA_ST', true],
            'servico_tecnologico_padronizado' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_NATUREZA_STP', true],
        ]],
        Cnae::SEGMENTO     => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SEGMENTO', [
            'a' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_A', false],
            'b' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_B', false],
            'c' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_C', false],
            'd' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_D', false],
            'e' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_E', false],
            'f' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_F', false],
            'g' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_G', false],
            'h' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_H', false],
            'i' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_I', false],
            'j' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_J', false],
            'k' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_K', false],
            'l' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_L', false],
            'm' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_M', false],
            'n' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_N', false],
            'o' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_O', false],
            'p' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_P', false],
            'q' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_Q', false],
            'r' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_R', false],
            's' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_S', false],
            't' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_T', false],
            'u' => ['COM_PROMETHEUS_EMPRESAS_SEMENTE_SECAO_U', false],
        ]],
    ];

    /** As 27 unidades da federação, pelo código em minúscula; o rótulo é a sigla. */
    private const UFS = ['ac', 'al', 'ap', 'am', 'ba', 'ce', 'df', 'es', 'go', 'ma', 'mt', 'ms', 'mg', 'pa', 'pb', 'pr',
        'pe', 'pi', 'rj', 'rn', 'rs', 'ro', 'rr', 'sc', 'sp', 'se', 'to'];

    /** Parâmetro da RN-25: tipo, valor, regra, a chave do nome e a unidade (RegrasService::semearParametro()). */
    private const PARAMETRO = ['inteiro', '3', 'RN-25', 'COM_PROMETHEUS_EMPRESAS_PARAMETRO_ANOS_CLIENTE_NOVO', 'anos'];

    /** @var array<string, Language> */
    private array $idiomas = [];

    /** @var array<string, true> */
    private array $semeados;

    public function __construct(
        private readonly ConfiguracaoService $configuracao,
        private readonly RegrasService $regras,
        private readonly CodigosSemeadosJoomla $marcas,
        private readonly DivisoesDaCnae $divisoes
    ) {
        $this->semeados = $marcas->todos();
    }

    /**
     * @throws  \RuntimeException  Domínio, valor ou parâmetro que não gravou.
     */
    public function semear(): void
    {
        $usadoEm = $this->texto('pt-BR', 'COM_PROMETHEUS_EMPRESAS_SEMENTE_USADO_EM');

        foreach (self::DOMINIOS as $dominio => [$nome, $valores]) {
            $itens = [];
            $ordem = 0;

            foreach ($valores as $codigo => [$rotulo, $protegido]) {
                $itens[] = new ItemDaSemente($codigo, $this->textos($rotulo), $protegido, ++$ordem);
            }

            $this->dominio($dominio, $this->textos($nome), $usadoEm, $itens);
        }

        $ufs = array_map(
            fn (string $uf, int $i) => new ItemDaSemente($uf, self::emTodos(strtoupper($uf)), false, $i + 1),
            self::UFS,
            array_keys(self::UFS)
        );
        $this->dominio('uf', $this->textos('COM_PROMETHEUS_EMPRESAS_SEMENTE_UF'), $usadoEm, $ufs);
        $this->cnae($usadoEm);
        $this->parametro();
    }

    /**
     * As subclasses (código de 7 dígitos => descrição oficial, em português nos três idiomas) e as divisões da semente
     * gerada por ferramentas/gerar-cnae.php. Sem a semente gerada, o domínio nasce vazio e o Administrador inclui.
     */
    private function cnae(string $usadoEm): void
    {
        $gerada     = $this->sementeGerada();
        $subclasses = [];

        foreach ($gerada['subclasses'] as $codigo => $descricao) {
            $subclasses[] = new ItemDaSemente((string) $codigo, self::emTodos($descricao));
        }

        $this->dominio(Cnae::DOMINIO, $this->textos('COM_PROMETHEUS_EMPRESAS_SEMENTE_CNAE'), $usadoEm, $subclasses);
        $this->divisoes->semear($gerada['divisoes']);
    }

    /**
     * @param   array<string, string>  $nome     Nome do domínio nos três idiomas.
     * @param   list<ItemDaSemente>    $valores  Valores do domínio.
     */
    private function dominio(string $codigo, array $nome, string $usadoEm, array $valores): void
    {
        $marca = 'dominio:' . $codigo;

        if (!isset($this->semeados[$marca])) {
            $this->configuracao->semearDominio(new ItemDaSemente($codigo, $nome), $usadoEm);
            $this->marcar([$marca]);
        }

        $novos = array_values(array_filter(
            $valores,
            fn (ItemDaSemente $valor) => !isset($this->semeados['valor:' . $codigo . '.' . $valor->codigo])
        ));

        if ($novos !== []) {
            $this->configuracao->semearValores($codigo, $novos);
            $this->marcar(array_map(fn (ItemDaSemente $valor) => 'valor:' . $codigo . '.' . $valor->codigo, $novos));
        }
    }

    private function parametro(): void
    {
        $marca = 'parametro:' . AnosDeClienteNovoJoomla::PARAMETRO;

        if (!isset($this->semeados[$marca])) {
            $this->regras->semearParametro(AnosDeClienteNovoJoomla::PARAMETRO, self::PARAMETRO);
            $this->marcar([$marca]);
        }

        // A semente não muda o parâmetro já semeado: a unidade (decisão 8A) se acerta a cada instalação.
        $this->regras->acertarUnidade(AnosDeClienteNovoJoomla::PARAMETRO, self::PARAMETRO[4]);
    }

    /**
     * @param   list<string>  $marcas  Códigos tratados agora.
     */
    private function marcar(array $marcas): void
    {
        $this->marcas->marcar($marcas);
        $this->semeados += array_fill_keys($marcas, true);
    }

    /**
     * @return  array{subclasses: array<string, string>, divisoes: array<string, string>}
     */
    private function sementeGerada(): array
    {
        $arquivo = JPATH_ADMINISTRATOR . '/components/' . EmpresasComponent::OPCAO . '/semente/cnae.json';
        $texto   = is_file($arquivo) ? (string) file_get_contents($arquivo) : '{}';
        $gerada  = json_decode($texto, true, 4, JSON_THROW_ON_ERROR);

        return [
            'subclasses' => array_map('strval', (array) ($gerada['subclasses'] ?? [])),
            'divisoes'   => array_map('strval', (array) ($gerada['divisoes'] ?? [])),
        ];
    }

    /**
     * @return  array<string, string>  O mesmo texto nos três idiomas (a sigla da UF, a CNAE em português).
     */
    private static function emTodos(string $texto): array
    {
        return array_fill_keys(['pt-BR', 'en-US', 'es-ES'], $texto);
    }

    /**
     * @return  array<string, string>  Idioma => texto da chave.
     */
    private function textos(string $chave): array
    {
        $textos = [];

        foreach (['pt-BR', 'en-US', 'es-ES'] as $tag) {
            $textos[$tag] = $this->texto($tag, $chave);
        }

        return $textos;
    }

    private function texto(string $tag, string $chave): string
    {
        if (!isset($this->idiomas[$tag])) {
            $idioma = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);
            $idioma->load(EmpresasComponent::OPCAO, JPATH_ADMINISTRATOR . '/components/' . EmpresasComponent::OPCAO);
            $this->idiomas[$tag] = $idioma;
        }

        return $this->idiomas[$tag]->_($chave);
    }
}
