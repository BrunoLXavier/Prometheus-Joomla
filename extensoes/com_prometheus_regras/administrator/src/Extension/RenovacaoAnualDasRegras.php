<?php

namespace Prometheus\Component\Regras\Administrator\Extension;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Joomla\Adaptador\BloqueioJoomla;
use Prometheus\Biblioteca\Parametro\Parametro;
use Prometheus\Biblioteca\Parametro\VigenciaRecusada;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Regras\Administrator\Aplicacao\RenovarVigenciasAnuais;
use Prometheus\Component\Regras\Administrator\Dominio\RenovacaoAnual;
use Prometheus\Component\Regras\Administrator\Infraestrutura\RepositorioDeParametrosJoomla;
use Prometheus\Component\Regras\Administrator\Infraestrutura\VigenciasAnuaisJoomla;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que o serviço público das Regras faz pela vigência por ano civil (RN-11, decisão 7D): a marca e o fim da vigência
 * semeada, que a semente do componente dono do parâmetro pede, e a rotina diária do agendador, que o
 * plg_system_prometheusficha chama.
 */
final class RenovacaoAnualDasRegras
{
    private const MOTIVO = 'COM_PROMETHEUS_REGRAS_COPIA_AUTOMATICA_MOTIVO';

    public function __construct(
        private readonly VigenciasAnuaisJoomla $anuais,
        private readonly RepositorioDeParametrosJoomla $parametros,
        private readonly RenovarVigenciasAnuais $renovar,
        private readonly Relogio $relogio
    ) {
    }

    public function marcar(string $codigo): void
    {
        $this->anuais->marcar($codigo);
    }

    /**
     * A vigência aberta que continua como a semente a gravou (o valor e o motivo da semente, sem fim) passa a terminar
     * em 31/12 do ano de hoje. A que alguém mudou fica, com uma linha no log; sem vigência aberta, nada (idempotente).
     */
    public function encerrarDaSemente(string $codigo, string $valor): void
    {
        try {
            $vigencias = $this->parametros->porCodigo($codigo)->vigencias();
        } catch (VigenciaRecusada) {
            return;
        }

        $aberta = array_key_last($vigencias);

        if ($aberta === null || $vigencias[$aberta]->fim !== null) {
            return;
        }

        if ($vigencias[$aberta]->valor !== $valor || $vigencias[$aberta]->motivo !== SementeDosParametros::motivo()) {
            self::avisarNoLog('a vigência aberta de ' . $codigo . ' ficou sem fim: não é mais a da semente');

            return;
        }

        $vigencias[$aberta] = $vigencias[$aberta]->encerradaEm(RenovacaoAnual::fimDoAno($this->relogio->agora()));
        $this->parametros->gravar(new Parametro($codigo, $vigencias));
    }

    /**
     * O parâmetro aberto para edição fica para o dia seguinte, com uma linha no log.
     *
     * @return  int  Quantas vigências copiou.
     */
    public function renovar(\DateTimeImmutable $hoje): int
    {
        $db        = Factory::getContainer()->get(DatabaseInterface::class);
        $prazo     = (new BloqueioJoomla($db, RegrasComponent::TABELAS))->prazo();
        $resultado = $this->renovar->executar($hoje, $this->motivo(RenovacaoAnual::anoDe($hoje) - 1), $prazo);

        foreach ($resultado['puladas'] as $codigo) {
            self::avisarNoLog('a vigência de ' . $codigo . ' fica para amanhã: o parâmetro está aberto para edição');
        }

        return $resultado['copiadas'];
    }

    public static function avisarNoLog(string $mensagem): void
    {
        Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
        Log::add(RegrasComponent::OPCAO . ': ' . $mensagem, Log::WARNING, 'prometheus');
    }

    /**
     * Texto gravado como dado: no idioma padrão da administração, não no de quem visitou o site quando o agendador
     * rodou; sem o arquivo nesse idioma, o pt-BR (AGENTS.md, seção 15).
     */
    private function motivo(int $ano): string
    {
        $fabrica = Factory::getContainer()->get(LanguageFactoryInterface::class);
        $pasta   = JPATH_ADMINISTRATOR . '/components/' . RegrasComponent::OPCAO;
        $tag     = (string) ComponentHelper::getParams('com_languages')->get('administrator', 'pt-BR');

        foreach ([$tag, 'pt-BR'] as $tentativa) {
            $idioma = $fabrica->createLanguage($tentativa);
            $idioma->load(RegrasComponent::OPCAO, $pasta, $tentativa);

            if ($idioma->hasKey(self::MOTIVO)) {
                return sprintf($idioma->_(self::MOTIVO), $ano);
            }
        }

        return (string) $ano;
    }
}
