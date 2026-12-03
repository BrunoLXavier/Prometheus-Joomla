<?php

namespace Prometheus\Component\Regras\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\User\User;
use Prometheus\Biblioteca\Parametro\Parametro;
use Prometheus\Biblioteca\Parametro\RepositorioDeParametros;
use Prometheus\Biblioteca\Parametro\Vigencia;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Regras\Administrator\Table\ParametroTable;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Semente dos parâmetros que a Base usa (especificação da entrega 1, Regras), com vigência desde a instalação.
 * Idempotente pelo código: só cria o parâmetro que falta; o que existe fica como o Administrador o deixou. O nome é
 * uma chave de idioma do componente, traduzida na tela.
 */
final class SementeDosParametros
{
    /**
     * Código => tipo, valor, regra de origem e a chave do nome. sessao.horas_maximas: 16 h, do manual
     * (docs/processo/07-artefatos-e-ferramentas.md, "Tempo da sessão").
     */
    private const PARAMETROS = [
        'bloqueio.expira_minutos' => ['minutos', '15', 'RF-BAS-005', 'COM_PROMETHEUS_REGRAS_PARAMETRO_BLOQUEIO'],
        'moeda_base'              => ['texto', 'BRL', 'RD-15', 'COM_PROMETHEUS_REGRAS_PARAMETRO_MOEDA_BASE'],
        'sessao.horas_maximas'    => ['inteiro', '16', 'RS-03', 'COM_PROMETHEUS_REGRAS_PARAMETRO_SESSAO_HORAS'],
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
        $motivo = $this->motivo();

        foreach (self::PARAMETROS as $codigo => [$tipo, $valor, $regra, $nome]) {
            /** @var ParametroTable $tabela */
            $tabela = $this->fabrica->createTable('Parametro', 'Administrator');
            $tabela->setCurrentUser(Factory::getApplication()->getIdentity() ?? new User());

            if ($tabela->load(['codigo' => $codigo])) {
                continue;
            }

            if (!$tabela->save(['codigo' => $codigo, 'nome' => $nome, 'regra' => $regra, 'tipo' => $tipo])) {
                throw new \RuntimeException($codigo);
            }

            $this->parametros->gravar(
                new Parametro($codigo, [new Vigencia($valor, $this->relogio->agora(), null, $motivo)])
            );
        }
    }

    /**
     * O motivo da vigência semeada, gravado em pt-BR (o idioma da documentação): é texto do registro, não da tela.
     */
    private function motivo(): string
    {
        $idioma = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage('pt-BR');
        $idioma->load(RegrasComponent::OPCAO, JPATH_ADMINISTRATOR . '/components/' . RegrasComponent::OPCAO);

        return $idioma->_('COM_PROMETHEUS_REGRAS_SEMENTE_MOTIVO');
    }
}
