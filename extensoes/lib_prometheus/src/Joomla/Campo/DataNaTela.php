<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O formato único das datas na tela (PEN-224): o dos arquivos de idioma do Prometheus (dd/mm/aaaa em pt-BR e es-ES,
 * mm/dd/yyyy em en-US), nunca o do pacote de idioma do Joomla instalado, que pode trazer a exibição e a leitura
 * incoerentes (o pt-BR 6.0.3 mostra "%d.%m.%y" e lê "d.m.y"). Toda data que vem da tela passa por aqui antes do banco,
 * e a que vai ao campo também. Aceita ainda AAAA-MM-DD, com ou sem a hora: o valor do banco, o de um link e o que a
 * tela de uma versão anterior deixou no estado de um filtro.
 */
final class DataNaTela
{
    /** AAAA-MM-DD, com ou sem a hora, que se descarta. */
    private const ISO = '/^(\d{4}-\d{2}-\d{2})(?:[ T]\d{2}:\d{2}(?::\d{2})?)?$/';

    /**
     * @return  string  O formato do date() em que a data se mostra e se lê no idioma da tela ("d/m/Y").
     */
    public static function formato(): string
    {
        return self::texto('LIB_PROMETHEUS_DATA_LEITURA');
    }

    /**
     * Data e hora de um instante, no formato de leitura da tela e no fuso do usuário (o do site, America/Sao_Paulo,
     * quando o usuário não escolheu outro), sem o formato do pacote de idioma do Joomla (que em en-GB é AAAA-MM-DD).
     *
     * @param   \DateTimeInterface|string|null  $instante  Em qualquer fuso; o texto é o do banco, em UTC.
     *
     * @return  string  '' sem o instante.
     */
    public static function comHora(\DateTimeInterface|string|null $instante): string
    {
        return self::noFuso($instante, self::formato() . ' H:i');
    }

    /**
     * Só o dia em que o instante cai, no mesmo formato e fuso do comHora(). A data sem hora (coluna DATE) não se
     * converte de fuso: essa vai pelo paraTela().
     *
     * @param   \DateTimeInterface|string|null  $instante  Como no comHora().
     * @param   string|null                     $fuso      O fuso fixo da regra; null para o do usuário.
     *
     * @return  string  '' sem o instante.
     */
    public static function diaDoInstante(\DateTimeInterface|string|null $instante, ?string $fuso = null): string
    {
        return self::noFuso($instante, self::formato(), $fuso);
    }

    /**
     * @return  string  O mesmo formato, como o calendário do Joomla o lê ("%d/%m/%Y").
     */
    public static function formatoDoCalendario(): string
    {
        return self::texto('LIB_PROMETHEUS_DATA_CALENDARIO');
    }

    /**
     * @param   string  $texto  A data no formato da tela ou AAAA-MM-DD (com ou sem a hora).
     *
     * @return  string|null  AAAA-MM-DD; null se vazia, fora do formato ou se o dia não existe (31/02).
     */
    public static function paraBanco(string $texto): ?string
    {
        $texto = trim($texto);

        if (preg_match(self::ISO, $texto, $partes)) {
            return self::ler('Y-m-d', $partes[1]);
        }

        return $texto === '' ? null : self::ler(self::formato(), $texto);
    }

    /**
     * Para quem lê a data do POST sem o formulário (as janelas que não passam pelo DataField).
     *
     * @param   string  $rotulo  O rótulo do campo, já traduzido.
     *
     * @return  string  AAAA-MM-DD; '' se vazia.
     *
     * @throws  \DomainException  A data não existe ou está fora do formato, com a mensagem do campo.
     */
    public static function paraBancoOuRecusa(string $texto, string $rotulo): string
    {
        $dia = self::paraBanco($texto);

        if ($dia === null && trim($texto) !== '') {
            throw new \DomainException(self::recusa($rotulo));
        }

        return $dia ?? '';
    }

    /**
     * @return  string  A data no formato da tela; '' se vazia ou se não vale.
     */
    public static function paraTela(string $texto): string
    {
        $dia = self::paraBanco($texto);

        return $dia === null ? '' : (new \DateTimeImmutable($dia))->format(self::formato());
    }

    /**
     * @return  \DateTimeImmutable|null  O dia à meia-noite no fuso dado; null se a data não vale.
     */
    public static function dia(string $texto, \DateTimeZone $fuso): ?\DateTimeImmutable
    {
        $dia = self::paraBanco($texto);

        return $dia === null ? null : new \DateTimeImmutable($dia, $fuso);
    }

    /**
     * @param   string  $rotulo  O rótulo do campo, já traduzido: a lista de erros da tela liga a mensagem ao campo.
     */
    public static function recusa(string $rotulo): string
    {
        Idioma::carregar();

        return Text::sprintf('LIB_PROMETHEUS_DATA_INVALIDA', $rotulo);
    }

    private static function noFuso(
        \DateTimeInterface|string|null $instante,
        string $formato,
        ?string $fuso = null
    ): string {
        if ($instante instanceof \DateTimeInterface) {
            $utc      = \DateTimeImmutable::createFromInterface($instante)->setTimezone(new \DateTimeZone('UTC'));
            $instante = $utc->format('Y-m-d H:i:s');
        }

        // O HTMLHelper::date mostraria o instante de agora no lugar do vazio.
        return (string) $instante === '' ? '' : HTMLHelper::_('date', $instante, $formato, $fuso ?? true);
    }

    private static function ler(string $formato, string $texto): ?string
    {
        $data  = \DateTimeImmutable::createFromFormat('!' . $formato, $texto);
        $erros = \DateTimeImmutable::getLastErrors();

        // O aviso é o dia que não existe (31/02 viraria 03/03).
        if ($data === false || ($erros !== false && $erros['warning_count'] + $erros['error_count'] > 0)) {
            return null;
        }

        // Só o ano com quatro algarismos: "21/12/26" seria o ano 26.
        return (int) $data->format('Y') < 1000 ? null : $data->format('Y-m-d');
    }

    /**
     * O formato sem as marcas do modo de depuração do idioma, como faz o CalendarField do núcleo.
     */
    private static function texto(string $chave): string
    {
        Idioma::carregar();

        $idioma = Factory::getApplication()->getLanguage();
        $debug  = $idioma->setDebug(false);
        $texto  = Text::_($chave);
        $idioma->setDebug($debug);

        return $texto;
    }
}
