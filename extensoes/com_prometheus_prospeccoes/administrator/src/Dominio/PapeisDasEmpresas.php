<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * As empresas de uma prospecção como ficam depois de uma gravação: a principal, as vinculadas (janela Empresas) e as
 * parceiras de PD&I ativas (Proposta). Cada empresa tem um papel só (C21, decisões 1B e 6B): a principal não é
 * vinculada nem parceira, e a vinculada não é parceira. A conferência é a mesma para a gravação de qualquer um dos
 * três; o papel que se grava só escolhe o texto da recusa.
 */
final class PapeisDasEmpresas
{
    public const PRINCIPAL = 'principal';
    public const VINCULADA = 'vinculada';
    public const PARCEIRA  = 'parceira';

    private const PRINCIPAL_VINCULADA = 'principal_vinculada';
    private const PRINCIPAL_PARCEIRA  = 'principal_parceira';
    private const VINCULADA_PARCEIRA  = 'vinculada_parceira';

    /** Papel que se grava => colisão que ele pode causar => código da recusa. */
    private const RECUSAS = [
        self::PRINCIPAL => [
            self::PRINCIPAL_VINCULADA => ProspeccaoRecusada::PRINCIPAL_VINCULADA,
            self::PRINCIPAL_PARCEIRA  => ProspeccaoRecusada::PRINCIPAL_PARCEIRA,
        ],
        self::VINCULADA => [
            self::PRINCIPAL_VINCULADA => ProspeccaoRecusada::EMPRESA_INVALIDA,
            self::VINCULADA_PARCEIRA  => ProspeccaoRecusada::VINCULADA_PARCEIRA,
        ],
        self::PARCEIRA  => [
            self::PRINCIPAL_PARCEIRA  => ProspeccaoRecusada::PARCEIRO_PRINCIPAL,
            self::VINCULADA_PARCEIRA  => ProspeccaoRecusada::PARCEIRO_VINCULADO,
        ],
    ];

    /**
     * @param   list<int>  $vinculadas  As empresas vinculadas.
     * @param   list<int>  $parceiras   As parceiras de PD&I ativas.
     */
    public function __construct(
        private readonly int $principal,
        private readonly array $vinculadas,
        private readonly array $parceiras
    ) {
    }

    /**
     * @param   string                $gravado  O papel que se grava agora: PRINCIPAL, VINCULADA ou PARCEIRA.
     * @param   callable(int):string  $nome     O nome de uma empresa, para a recusa.
     *
     * @throws  ProspeccaoRecusada  Com o nome da primeira empresa que tem dois papéis.
     */
    public function conferir(string $gravado, callable $nome): void
    {
        foreach ($this->colisoes() as $colisao => $empresa) {
            $codigo = self::RECUSAS[$gravado][$colisao] ?? '';

            if ($codigo !== '') {
                throw new ProspeccaoRecusada($codigo, $nome($empresa));
            }
        }
    }

    /**
     * @return  array<string, int>  Colisão => a primeira empresa com ela.
     */
    private function colisoes(): array
    {
        $vinculadaParceira = array_values(array_intersect($this->vinculadas, $this->parceiras));

        return array_filter([
            self::PRINCIPAL_VINCULADA => \in_array($this->principal, $this->vinculadas, true) ? $this->principal : 0,
            self::PRINCIPAL_PARCEIRA  => \in_array($this->principal, $this->parceiras, true) ? $this->principal : 0,
            self::VINCULADA_PARCEIRA  => $vinculadaParceira[0] ?? 0,
        ]);
    }
}
