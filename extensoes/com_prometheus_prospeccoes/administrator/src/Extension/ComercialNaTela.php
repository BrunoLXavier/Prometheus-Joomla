<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Campo\DinheiroNaTela;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDoComercial as Requisitos;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\ComercialJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\SolucaoTecnicaJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\Tabelas;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O Comercial para o quadro da ficha (a visão não usa o domínio): a linha de cada item feito da etapa 4.
 */
final class ComercialNaTela
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  array<string, string>  Requisito feito => o dado que o cumpriu, escapado: a contratação, os papéis e a
     *          soma das fontes, igual ao Valor.
     */
    public function feitos(int $id): array
    {
        $linha = $this->linha($id);

        if ($linha === null) {
            return [];
        }

        $comercial = (new ComercialJoomla($this->db))->daLinha($id, $linha);
        $valor     = (new SolucaoTecnicaJoomla())->doId($id)?->valor();
        $feitos    = [];

        if ($comercial->contratacaoDefinida()) {
            $feitos[Requisitos::CONTRATACAO_DEFINIDA] = Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_FEITO_CONTRATACAO_DEFINIDA',
                Rotulos::valor('modelo_contratacao', $comercial->contratacao)
            );
        }

        if ($comercial->papeisDefinidos()) {
            $feitos[Requisitos::PAPEL_DE_CADA_EMPRESA] = Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_FEITO_PAPEL_DE_CADA_EMPRESA',
                implode(', ', Rotulos::valores('papel_organizacao', array_unique($comercial->papeis)))
            );
        }

        if ($valor !== null && $comercial->fontesIgualamOValor($valor)) {
            $feitos[Requisitos::VALOR_POR_FONTE] = Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_FEITO_VALOR_POR_FONTE',
                DinheiroNaTela::formatar($valor->valor, $valor->base)
            );
        }

        return array_map(fn (string $texto) => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'), $feitos);
    }

    private function linha(int $id): ?object
    {
        $db = $this->db;

        return $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['contratacao', 'papel_principal']))
                ->from($db->quoteName(Tabelas::PROSPECCOES))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject() ?: null;
    }
}
