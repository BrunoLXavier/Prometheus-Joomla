<?php

namespace Prometheus\Biblioteca\Auditoria;

/**
 * Ações que entram na trilha de auditoria (RD-05, RF-ACL-003, RF-REG-003), como códigos estáveis gravados no evento.
 */
final class AcaoAuditada
{
    public const CRIACAO                  = 'criacao';
    public const ALTERACAO                = 'alteracao';
    public const INATIVACAO               = 'inativacao';
    public const REATIVACAO               = 'reativacao';
    public const EXCLUSAO_DEFINITIVA      = 'exclusao_definitiva';
    public const ENCERRAMENTO_DE_BLOQUEIO = 'encerramento_de_bloqueio';
    public const MUDANCA_DE_STATUS        = 'mudanca_de_status';
    public const PERMISSAO                = 'permissao';
    public const VIGENCIA                 = 'vigencia';
    public const ANONIMIZACAO             = 'anonimizacao';

    /**
     * @return  list<string>
     */
    public static function todas(): array
    {
        return array_values((new \ReflectionClass(self::class))->getConstants());
    }
}
