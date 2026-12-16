<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View\Prospeccao;

use Joomla\CMS\Form\Form;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que a janela sugere enquanto vazio (mockup): no aceite, o valor final igual ao Valor da prospecção, na moeda base;
 * no aceite, no encerramento e na decisão da Triagem que encerra, a data da decisão de hoje, no fuso em que o domínio
 * confere que ela não é futura (America/Sao_Paulo).
 */
final class SugestoesDaJanela
{
    /** As seções que gravam a data da decisão. */
    private const COM_DATA = ['aceite', 'encerramento', 'triagem'];

    /**
     * @param   array<string, mixed>|null  $valor   O Valor da prospecção ('decimal' e 'base'); null sem ele.
     */
    public static function aplicar(Form $form, string $secao, ?array $valor): void
    {
        $decimal = (string) ($valor['decimal'] ?? '');

        if ($secao === 'aceite' && empty($form->getValue('valor_final')) && $decimal !== '') {
            $form->setValue('valor_final', null, ['valor' => $decimal, 'moeda' => (string) ($valor['base'] ?? '')]);
        }

        $editavel = \in_array($secao, self::COM_DATA, true) && $form->getField('data_decisao') !== false
            && $form->getFieldAttribute('data_decisao', 'readonly') !== 'true';

        if ($editavel && (string) $form->getValue('data_decisao') === '') {
            $form->setValue('data_decisao', null, self::hoje());
        }
    }

    /**
     * @return  string  Hoje, AAAA-MM-DD, no fuso do domínio: o mesmo dia que a conferência da data não futura aceita.
     */
    public static function hoje(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone(ProspeccoesComponent::FUSO)))->format('Y-m-d');
    }
}
