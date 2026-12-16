<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\EstimativaRapida;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\SolucaoTecnica;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\TrilhaSimplificada;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ValorDaProspeccao;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A Solução técnica lida das colunas da prospecção, com as moedas da Configuração e os parâmetros das Regras que valem
 * agora (lidos uma vez por instância, para a lista). Sem a moeda base, não há Valor nem trilha: null.
 */
final class SolucaoTecnicaJoomla
{
    public const VALOR_MAXIMO             = 'trilha_simplificada.valor_maximo';
    public const PRAZO_MAXIMO             = 'trilha_simplificada.prazo_maximo_meses';
    public const MINIMO_SEM_JUSTIFICATIVA = 'proposta.valor_minimo_sem_justificativa';
    public const TICKET                   = 'prospeccao.ticket_medio_referencia';

    /** As colunas que a leitura usa. */
    public const COLUNAS = ['faixa_minima_valor', 'faixa_minima_moeda', 'faixa_minima_cotacao',
        'faixa_minima_data_cotacao', 'faixa_maxima_valor', 'faixa_maxima_moeda', 'faixa_maxima_cotacao',
        'faixa_maxima_data_cotacao', 'prazo_meses', 'data_apresentacao_formal', 'justificativa_estrategica',
        'contratacao', 'potencial_pi'];

    /** @var array<string, ?string> */
    private array $parametros = [];

    public function doId(int $id): ?SolucaoTecnica
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $linha = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(self::COLUNAS))
                ->from($db->quoteName(Tabelas::PROSPECCOES))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject();

        return $linha ? $this->daLinha($linha) : null;
    }

    /**
     * @param   object  $linha  A linha da prospecção, com as COLUNAS.
     */
    public function daLinha(object $linha): ?SolucaoTecnica
    {
        $fonte = Fontes::dosCampos();
        $base  = Fontes::moedaBase();

        if ($fonte === null || $base === null) {
            return null;
        }

        $prazo      = $linha->prazo_meses === null ? null : (int) $linha->prazo_meses;
        $estimativa = new EstimativaRapida(
            DinheiroGravado::daLinha($fonte, $linha, 'faixa_minima_'),
            DinheiroGravado::daLinha($fonte, $linha, 'faixa_maxima_'),
            $prazo
        );
        $maximo     = $this->parametro(self::PRAZO_MAXIMO);
        $trilha     = new TrilhaSimplificada(
            new ValorDaProspeccao($estimativa, $base),
            ['contratacao' => (string) $linha->contratacao, 'prazoMeses' => $prazo,
                'potencialPi' => $linha->potencial_pi === null ? null : (bool) $linha->potencial_pi],
            ['valorMaximo' => $this->parametro(self::VALOR_MAXIMO),
                'prazoMaximoMeses' => $maximo === null ? null : (int) $maximo]
        );

        return new SolucaoTecnica($estimativa, [
            'dataFormal'    => (string) $linha->data_apresentacao_formal,
            'justificativa' => (string) $linha->justificativa_estrategica,
        ], $trilha, $this->parametro(self::MINIMO_SEM_JUSTIFICATIVA));
    }

    /**
     * @return  string|null  O valor que vale agora; null sem as Regras ou sem vigência.
     */
    public function parametro(string $codigo): ?string
    {
        if (!\array_key_exists($codigo, $this->parametros)) {
            $regras = Factory::getApplication()->bootComponent('com_prometheus_regras');

            try {
                $this->parametros[$codigo] = $regras instanceof RegrasService ? $regras->valor($codigo) : null;
            } catch (\Exception) {
                $this->parametros[$codigo] = null;
            }
        }

        return $this->parametros[$codigo];
    }
}
