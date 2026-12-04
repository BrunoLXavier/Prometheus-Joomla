<?php

namespace Prometheus\Component\Empresas\Administrator\Dominio;

/**
 * CNPJ da empresa (RF-ORG-001, manual 7.4): aceito com ou sem máscara e com espaços, guardado nos 14 dígitos, com os
 * dígitos verificadores conferidos. A raiz (8 primeiros dígitos) junta as empresas que são uma só; a ordem 0001 é a
 * matriz (RF-ORG-002).
 */
final class Cnpj
{
    private const ORDEM_DA_MATRIZ = '0001';

    private function __construct(public readonly string $digitos)
    {
    }

    /**
     * @throws  EmpresaRecusada  CNPJ_INVALIDO: não tem 14 dígitos (fora pontos, barra, hífen e espaços) ou os
     *                           dígitos verificadores não conferem.
     */
    public static function de(string $texto): self
    {
        $digitos = self::normalizar($texto);

        return $digitos !== null && self::verificadoresConferem($digitos)
            ? new self($digitos)
            : throw new EmpresaRecusada(EmpresaRecusada::CNPJ_INVALIDO);
    }

    /**
     * @return  self|null  O CNPJ, ou null se o texto ainda não é um CNPJ completo e válido.
     */
    public static function talvez(string $texto): ?self
    {
        try {
            return self::de($texto);
        } catch (EmpresaRecusada) {
            return null;
        }
    }

    /**
     * @return  string|null  Os 14 dígitos; null se sobra outro caractere que não máscara ou espaço, ou se não são 14.
     */
    public static function normalizar(string $texto): ?string
    {
        $digitos = preg_replace('/[\s.\/-]+/u', '', $texto) ?? '';

        return preg_match('/^\d{14}$/', $digitos) ? $digitos : null;
    }

    public function raiz(): string
    {
        return substr($this->digitos, 0, 8);
    }

    public function ordem(): string
    {
        return substr($this->digitos, 8, 4);
    }

    public function ehMatriz(): bool
    {
        return $this->ordem() === self::ORDEM_DA_MATRIZ;
    }

    /**
     * @return  string  11.222.333/0001-81.
     */
    public function comMascara(): string
    {
        return self::mascarar($this->digitos);
    }

    /**
     * @param   string  $digitos  14 dígitos como gravados; outro texto volta como veio.
     */
    public static function mascarar(string $digitos): string
    {
        return preg_match('/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/', $digitos, $p)
            ? $p[1] . '.' . $p[2] . '.' . $p[3] . '/' . $p[4] . '-' . $p[5]
            : $digitos;
    }

    /**
     * @param   string  $raiz  8 dígitos.
     *
     * @return  string  11.222.333.
     */
    public static function mascararRaiz(string $raiz): string
    {
        return preg_match('/^(\d{2})(\d{3})(\d{3})$/', $raiz, $p) ? $p[1] . '.' . $p[2] . '.' . $p[3] : $raiz;
    }

    /**
     * Módulo 11 com os pesos 5 a 2 e 9 a 2 (o segundo dígito também pesa o primeiro). Todos os dígitos iguais
     * conferem na conta, mas não são CNPJ.
     */
    private static function verificadoresConferem(string $digitos): bool
    {
        if (preg_match('/^(\d)\1{13}$/', $digitos)) {
            return false;
        }

        return self::verificador(substr($digitos, 0, 12)) === $digitos[12]
            && self::verificador(substr($digitos, 0, 13)) === $digitos[13];
    }

    private static function verificador(string $base): string
    {
        $pesos = \strlen($base) === 12 ? [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2] : [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $soma  = 0;

        foreach ($pesos as $i => $peso) {
            $soma += (int) $base[$i] * $peso;
        }

        $resto = $soma % 11;

        return (string) ($resto < 2 ? 0 : 11 - $resto);
    }
}
