<?php

namespace Prometheus\Component\Configuracao\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\User\User;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Component\Configuracao\Administrator\Table\MoedaTable;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Semente das moedas (especificação da entrega 1): BRL, USD e EUR, pela tabela do componente. Idempotente pelo código
 * ISO 4217: só trata código nunca semeado, e cria a moeda só se o cadastro não a tem; a que existe fica como o
 * Administrador a deixou, e a que ele excluiu definitivamente não volta (SementeDoComponente). Os nomes vêm do .ini de
 * cada idioma.
 */
final class SementeDasMoedas
{
    /**
     * Código => símbolo, casas decimais (RD-15) e a chave do nome.
     */
    private const MOEDAS = [
        'BRL' => ['R$', 2, 'COM_PROMETHEUS_CONFIGURACAO_SEMENTE_MOEDA_BRL'],
        'USD' => ['US$', 2, 'COM_PROMETHEUS_CONFIGURACAO_SEMENTE_MOEDA_USD'],
        'EUR' => ['€', 2, 'COM_PROMETHEUS_CONFIGURACAO_SEMENTE_MOEDA_EUR'],
    ];

    /** Códigos já tratados pela semente. */
    public const SEMEADAS = '#__prometheus_configuracao_moeda_semeada';

    public function __construct(
        private readonly MVCFactoryInterface $fabrica,
        private readonly CodigosSemeadosJoomla $semeadas
    ) {
    }

    /**
     * @throws  \RuntimeException  Moeda que não gravou.
     */
    public function semear(): void
    {
        $semeadas = $this->semeadas->todos();

        foreach (array_diff_key(self::MOEDAS, $semeadas) as $codigo => [$simbolo, $casas, $nome]) {
            $tabela = $this->tabela();

            if (!$tabela->load(['codigo' => $codigo])) {
                $dados = ['codigo' => $codigo, 'simbolo' => $simbolo, 'casas' => $casas] + $this->nomes($nome);

                if (!$tabela->save($dados)) {
                    throw new \RuntimeException($codigo);
                }
            }

            $this->semeadas->marcar([$codigo]);
        }
    }

    private function tabela(): MoedaTable
    {
        /** @var MoedaTable $tabela */
        $tabela = $this->fabrica->createTable('Moeda', 'Administrator');
        $tabela->setCurrentUser(Factory::getApplication()->getIdentity() ?? new User());

        return $tabela;
    }

    /**
     * @return  array<string, string>  nome_pt_br, nome_en_us e nome_es_es.
     */
    private function nomes(string $chave): array
    {
        $nomes = [];
        $pasta = JPATH_ADMINISTRATOR . '/components/' . ConfiguracaoComponent::OPCAO;

        foreach (ColunaDoIdioma::IDIOMAS as $tag => $sufixo) {
            $idioma = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);
            $idioma->load(ConfiguracaoComponent::OPCAO, $pasta);
            $nomes['nome_' . $sufixo] = $idioma->_($chave);
        }

        return $nomes;
    }
}
