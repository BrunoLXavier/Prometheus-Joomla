<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O registro da apresentação ou visita (RF-APR-001, RN-53, C16): o formato, a data, as percepções e oportunidades e
 * o instante em que o servidor as gravou. Completo com formato, data e percepções. As percepções gravadas depois do
 * dia da apresentação (em America/Sao_Paulo) ganham a marca de atraso, que fica no registro. As datas não são
 * futuras.
 */
final class RegistroDaApresentacao
{
    public readonly string $formato;

    public readonly string $data;

    public readonly string $percepcoes;

    public readonly ?\DateTimeImmutable $percepcoesEm;

    /** @var list<string> */
    public readonly array $datas;

    /**
     * @param   array{formato: string, data: string, percepcoes: string, percepcoesEm: ?\DateTimeImmutable,
     *                outrasDatas: list<string>}  $campos  Datas em AAAA-MM-DD ('' sem data); o instante, em UTC.
     */
    public function __construct(array $campos)
    {
        $this->formato      = $campos['formato'];
        $this->data         = $campos['data'];
        $this->percepcoes   = trim($campos['percepcoes']);
        $this->percepcoesEm = $campos['percepcoesEm'];
        $this->datas        = array_values(array_filter([$campos['data'], ...$campos['outrasDatas']]));
    }

    public function completo(): bool
    {
        return $this->formato !== '' && $this->data !== '' && $this->percepcoes !== '';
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
