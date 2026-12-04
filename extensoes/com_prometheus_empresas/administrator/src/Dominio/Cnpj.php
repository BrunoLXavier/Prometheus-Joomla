<?php

namespace Prometheus\Component\Empresas\Administrator\Dominio;

/**
 * CNPJ da empresa (RF-ORG-001, manual 7.4): aceito com ou sem máscara e com espaços, guardado nas 14 posições, com os
 * dígitos verificadores conferidos. Desde a IN RFB 2.229/2024 as 12 primeiras posições podem ser letras maiúsculas ou
 * algarismos; os 2 verificadores continuam algarismos. A raiz (8 primeiras posições) junta as empresas que são uma
 * só; a ordem 0001 é a matriz (RF-ORG-002).
 */
final class Cnpj
{
    /** A ordem do CNPJ da matriz: a fonte única (EmpresasComponent::ORDEM_DA_MATRIZ a repassa às telas). */
    public const ORDEM_DA_MATRIZ = '0001';

    /** 12 posições alfanuméricas e os 2 verificadores. */
    private const FORMATO = '/^[A-Z0-9]{12}\d{2}$/';

    private function __construct(public readonly string $numero)
    {
    }

    /**
     * @throws  EmpresaRecusada  CNPJ_INVALIDO: não tem as 14 posições (fora pontos, barra, hífen e espaços) ou os
     *                           dígitos verificadores não conferem.
     */
    public static function de(string $texto): self
    {
        $numero = self::normalizar($texto);

        return $numero !== null && self::verificadoresConferem($numero)
            ? new self($numero)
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
     * @return  string|null  As 14 posições, letras em maiúsculas; null se sobra outro caractere que não máscara ou
     *                       espaço, ou se não estão no formato.
     */
    public static function normalizar(string $texto): ?string
    {
        $numero = strtoupper(preg_replace('/[\s.\/-]+/u', '', $texto) ?? '');

        return preg_match(self::FORMATO, $numero) ? $numero : null;
    }

    /**
     * O texto de uma busca que é um CNPJ, inteiro ou o começo: só algarismos, ou letras e algarismos com a máscara.
     *
     * @return  string|null  As posições sem a máscara, em maiúsculas; null se o texto não parece CNPJ (nome, sigla).
     */
    public static function paraBusca(string $texto): ?string
    {
        $texto      = trim($texto);
        $pareceCnpj = preg_match('/^[\d\s.\/-]+$/', $texto)
            || preg_match('/^[A-Za-z0-9\s]*[.\/-][A-Za-z0-9\s.\/-]*$/', $texto);

        return $pareceCnpj && preg_match('/\d/', $texto)
            ? strtoupper((string) preg_replace('/[\s.\/-]+/', '', $texto))
            : null;
    }

    public function raiz(): string
    {
        return substr($this->numero, 0, 8);
    }

    public function ordem(): string
    {
        return substr($this->numero, 8, 4);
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
        return self::mascarar($this->numero);
    }

    /**
     * @param   string  $numero  14 posições como gravadas; outro texto volta como veio.
     */
    public static function mascarar(string $numero): string
    {
        return preg_match('/^([A-Z0-9]{2})([A-Z0-9]{3})([A-Z0-9]{3})([A-Z0-9]{4})(\d{2})$/', $numero, $p)
            ? $p[1] . '.' . $p[2] . '.' . $p[3] . '/' . $p[4] . '-' . $p[5]
            : $numero;
    }

    /**
     * @param   string  $raiz  8 posições.
     *
     * @return  string  11.222.333.
     */
    public static function mascararRaiz(string $raiz): string
    {
        return preg_match('/^([A-Z0-9]{2})([A-Z0-9]{3})([A-Z0-9]{3})$/', $raiz, $p)
            ? $p[1] . '.' . $p[2] . '.' . $p[3]
            : $raiz;
    }

    /**
     * Módulo 11 com os pesos 5 a 2 e 9 a 2 (o segundo dígito também pesa o primeiro). Todos os algarismos iguais
     * conferem na conta, mas não são CNPJ.
     */
    private static function verificadoresConferem(string $numero): bool
    {
        if (preg_match('/^(\d)\1{13}$/', $numero)) {
            return false;
        }

        return self::verificador(substr($numero, 0, 12)) === $numero[12]
            && self::verificador(substr($numero, 0, 13)) === $numero[13];
    }

    private static function verificador(string $base): string
    {
        $pesos = \strlen($base) === 12 ? [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2] : [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $soma  = 0;

        foreach ($pesos as $i => $peso) {
            // Cada posição vale o código ASCII menos 48: algarismo vale ele mesmo, "A" vale 17 (IN RFB 2.229/2024).
            $soma += (\ord($base[$i]) - 48) * $peso;
        }

        $resto = $soma % 11;

        return (string) ($resto < 2 ? 0 : 11 - $resto);
    }
}
