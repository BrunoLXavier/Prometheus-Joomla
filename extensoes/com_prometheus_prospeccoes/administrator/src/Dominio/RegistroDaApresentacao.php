<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O registro da apresentação ou visita (RF-APR-001, RN-53, C16): o formato, a data, as percepções e oportunidades e
 * o instante em que o servidor as gravou, a data da visita e os ambientes visitados e a data do resumo à empresa.
 * Completo com formato, data e percepções; qualquer formato diferente de "on-line" é presencial e pede também a data
 * da visita e os ambientes (decisão 4C), que são outro requisito, como o resumo à empresa (RequisitosDaApresentacao),
 * porque a trilha simplificada os dispensa (RN-67). As
 * percepções gravadas depois do dia da apresentação (em America/Sao_Paulo) ganham a marca de atraso, que fica no
 * registro. As datas não são futuras.
 */
final class RegistroDaApresentacao
{
    /** O código do formato que não pede visita; o domínio o protege. */
    public const ON_LINE = 'on_line';

    public readonly string $formato;

    public readonly string $data;

    public readonly string $percepcoes;

    public readonly ?\DateTimeImmutable $percepcoesEm;

    public readonly string $visita;

    public readonly string $ambientes;

    public readonly string $resumo;

    /** @var list<string> */
    public readonly array $datas;

    /**
     * @param   array{formato: string, data: string, percepcoes: string, percepcoesEm: ?\DateTimeImmutable,
     *                visita: string, ambientes: string, resumo: string}  $campos  Datas em AAAA-MM-DD ('' sem
     *                data); o instante, em UTC.
     */
    public function __construct(array $campos)
    {
        $this->formato      = $campos['formato'];
        $this->data         = $campos['data'];
        $this->percepcoes   = trim($campos['percepcoes']);
        $this->percepcoesEm = $campos['percepcoesEm'];
        $this->visita       = $campos['visita'];
        $this->ambientes    = trim($campos['ambientes']);
        $this->resumo       = $campos['resumo'];
        $this->datas        = array_values(array_filter([$campos['data'], $campos['visita'], $campos['resumo']]));
    }

    public function completo(): bool
    {
        return $this->formato !== '' && $this->data !== '' && $this->percepcoes !== '';
    }

    /**
     * Se a data da visita e os ambientes visitados estão gravados (pedidos só fora do on-line).
     */
    public function visitaRegistrada(): bool
    {
        return $this->visita !== '' && $this->ambientes !== '';
    }

    /**
     * Se o formato pede a visita: qualquer um diferente de "on-line", inclusive o que o Administrador acrescentar.
     */
    public function presencial(): bool
    {
        return self::formatoPresencial($this->formato);
    }

    public static function formatoPresencial(string $formato): bool
    {
        return $formato !== '' && $formato !== self::ON_LINE;
    }

    /**
     * Se as percepções foram gravadas depois do dia da apresentação.
     */
    public function atrasado(): bool
    {
        if ($this->percepcoesEm === null || $this->data === '') {
            return false;
        }

        $dia = $this->percepcoesEm->setTimezone(new \DateTimeZone(Temperatura::FUSO))->format('Y-m-d');

        return $dia > substr($this->data, 0, 10);
    }

    /**
     * Se as percepções mudaram desde o registro anterior (e não ficaram vazias): o servidor grava o instante de novo.
     */
    public function percepcoesMudaramDesde(self $antes): bool
    {
        return $this->percepcoes !== '' && $this->percepcoes !== $antes->percepcoes;
    }

    /**
     * @throws  ProspeccaoRecusada  DATA_FUTURA: alguma data depois de hoje, em America/Sao_Paulo.
     */
    public function conferirDatas(\DateTimeImmutable $agora): void
    {
        $hoje = $agora->setTimezone(new \DateTimeZone(Temperatura::FUSO))->format('Y-m-d');

        foreach ($this->datas as $data) {
            if (substr($data, 0, 10) > $hoje) {
                throw new ProspeccaoRecusada(ProspeccaoRecusada::DATA_FUTURA);
            }
        }
    }
}
