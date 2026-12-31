<?php

namespace Prometheus\Component\Regras\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Joomla\Adaptador\TransacaoJoomla;
use Prometheus\Biblioteca\Parametro\Parametro;
use Prometheus\Biblioteca\Parametro\RepositorioDeParametros;
use Prometheus\Biblioteca\Parametro\Vigencia;
use Prometheus\Biblioteca\Parametro\VigenciaRecusada;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Regras\Administrator\Dominio\UnidadeDoParametro;
use Prometheus\Component\Regras\Administrator\Infraestrutura\RepositorioDeParametrosJoomla;
use Prometheus\Component\Regras\Administrator\Table\ParametroTable;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Semente dos parâmetros que a Base usa (especificação da entrega 1, Regras), com vigência desde a instalação.
 * Idempotente pela vigência: cria o parâmetro que falta e dá a primeira vigência ao que não tem nenhuma (a instalação
 * interrompida se repara na seguinte); o que tem vigência fica como o Administrador o deixou. Parâmetro e primeira
 * vigência gravam numa transação só. O nome é uma chave de idioma do componente, traduzida na tela.
 */
final class SementeDosParametros
{
    public const PTAX_URL = 'cotacao.ptax_url';

    /**
     * Código => tipo, valor, regra de origem, a chave do nome e, nos de tempo, a unidade. sessao.horas_maximas (16 h)
     * e sessao.minutos_aviso (5 min), do manual (docs/processo/07-artefatos-e-ferramentas.md, "Tempo da sessão").
     */
    private const PARAMETROS = [
        'bloqueio.expira_minutos' => [
            'minutos', '15', 'RF-BAS-005', 'COM_PROMETHEUS_REGRAS_PARAMETRO_BLOQUEIO', 'minutos',
        ],
        'moeda_base'              => ['texto', 'BRL', 'RD-15', 'COM_PROMETHEUS_REGRAS_PARAMETRO_MOEDA_BASE'],
        'cotacao.ptax_ligada'     => ['inteiro', '1', 'RD-16', 'COM_PROMETHEUS_REGRAS_PARAMETRO_PTAX_LIGADA'],
        self::PTAX_URL            => [
            'url_https', 'https://olinda.bcb.gov.br/olinda/servico/PTAX/versao/v1/odata', 'RD-16',
            'COM_PROMETHEUS_REGRAS_PARAMETRO_PTAX_URL',
        ],
        'sessao.horas_maximas'    => [
            'inteiro', '16', 'RS-03', 'COM_PROMETHEUS_REGRAS_PARAMETRO_SESSAO_HORAS', 'horas',
        ],
        'sessao.minutos_aviso'    => [
            'minutos', '5', 'RS-03', 'COM_PROMETHEUS_REGRAS_PARAMETRO_SESSAO_AVISO', 'minutos',
        ],
    ];

    public function __construct(
        private readonly MVCFactoryInterface $fabrica,
        private readonly RepositorioDeParametros $parametros,
        private readonly Relogio $relogio
    ) {
    }

    /**
     * @throws  \RuntimeException  Parâmetro que não gravou.
     */
    public function semear(): void
    {
        foreach (self::PARAMETROS as $codigo => $semente) {
            $this->garantir($codigo, $semente);
        }
    }

    /**
     * Um parâmetro, desta semente ou da de outro componente (RegrasService::semearParametro()): cria o que falta e dá
     * a primeira vigência ao que não tem nenhuma, numa transação só. A unidade, se a semente a traz, se grava também
     * no parâmetro que já existia (acertarUnidade()), porque a semente não muda o resto do que já gravou.
     *
     * @param   array{0: string, 1: string, 2: string, 3: string, 4?: string}  $semente  Tipo, valor, regra, chave do
     *                                                                                   nome e a unidade, se houver.
     *
     * @throws  \RuntimeException  Parâmetro que não gravou.
     */
    public function garantir(string $codigo, array $semente): void
    {
        if (!$this->temVigencia($codigo)) {
            $motivo    = self::motivo();
            $transacao = new TransacaoJoomla(Factory::getContainer()->get(DatabaseInterface::class));
            $transacao->executar(fn () => $this->criar($codigo, $semente, $motivo));
        }

        if (isset($semente[4])) {
            $this->acertarUnidade($codigo, $semente[4]);
        }
    }

    /**
     * Grava a unidade de um parâmetro (RegrasService::acertarUnidade()). Idempotente: só escreve se ela muda; sem
     * auditoria, como o acerto do tipo (é dado da semente, que a tela não edita). A unidade que não existe, ou o
     * parâmetro que não existe, vai ao log.
     */
    public function acertarUnidade(string $codigo, string $unidade): void
    {
        if (UnidadeDoParametro::tryFrom($unidade) === null || !$this->gravarUnidade($codigo, $unidade)) {
            RenovacaoAnualDasRegras::avisarNoLog('a unidade de ' . $codigo . ' não mudou para ' . $unidade);
        }
    }

    /**
     * @return  bool  Se o parâmetro ficou com a unidade; false se ele não existe.
     */
    private function gravarUnidade(string $codigo, string $unidade): bool
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName(RepositorioDeParametrosJoomla::PARAMETROS))
                ->set($db->quoteName('unidade') . ' = :unidade')
                ->where($db->quoteName('codigo') . ' = :codigo')
                ->where('(' . $db->quoteName('unidade') . ' IS NULL OR ' . $db->quoteName('unidade') . ' <> :antes)')
                ->bind(':unidade', $unidade)
                ->bind(':antes', $unidade)
                ->bind(':codigo', $codigo)
        )->execute();

        return (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName(RepositorioDeParametrosJoomla::PARAMETROS))
                ->where($db->quoteName('codigo') . ' = :codigo')
                ->where($db->quoteName('unidade') . ' = :unidade')
                ->bind(':codigo', $codigo)
                ->bind(':unidade', $unidade)
        )->loadResult() > 0;
    }

    private function temVigencia(string $codigo): bool
    {
        try {
            return $this->parametros->porCodigo($codigo)->vigencias() !== [];
        } catch (VigenciaRecusada) {
            return false;
        }
    }

    /**
     * @param   array{0: string, 1: string, 2: string, 3: string, 4?: string}  $semente  Tipo, valor, regra, chave do
     *                                                                                   nome e a unidade, se houver.
     *
     * @throws  \RuntimeException  Parâmetro que não gravou.
     */
    private function criar(string $codigo, array $semente, string $motivo): void
    {
        [$tipo, $valor, $regra, $nome] = $semente;

        /** @var ParametroTable $tabela */
        $tabela = $this->fabrica->createTable('Parametro', 'Administrator');
        $tabela->setCurrentUser(Factory::getApplication()->getIdentity() ?? new User());

        $existe = $tabela->load(['codigo' => $codigo]);

        // Parâmetro em dinheiro nasce na moeda base vigente (RD-15): sem moeda, a vigência nova seria recusada.
        $moeda = $tipo === 'dinheiro'
            ? $this->parametros->porCodigo('moeda_base')->valorEm($this->relogio->agora()) : null;
        $linha = ['codigo' => $codigo, 'nome' => $nome, 'regra' => $regra, 'tipo' => $tipo, 'moeda' => $moeda];

        if (!$existe && !$tabela->save($linha)) {
            throw new \RuntimeException($codigo);
        }

        $this->parametros->gravar(
            new Parametro($codigo, [new Vigencia($valor, $this->relogio->agora(), null, $motivo)])
        );
    }

    /**
     * O motivo da vigência semeada, gravado em pt-BR (o idioma da documentação): é texto do registro, não da tela. Pelo
     * motivo a renovação anual reconhece a vigência que ainda é a da semente (RenovacaoAnualDasRegras).
     */
    public static function motivo(): string
    {
        $idioma = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage('pt-BR');
        $idioma->load(RegrasComponent::OPCAO, JPATH_ADMINISTRATOR . '/components/' . RegrasComponent::OPCAO);

        return $idioma->_('COM_PROMETHEUS_REGRAS_SEMENTE_MOTIVO');
    }
}
