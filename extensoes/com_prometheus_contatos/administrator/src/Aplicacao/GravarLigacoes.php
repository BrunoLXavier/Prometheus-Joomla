<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\LigacoesDosContatos;
use Prometheus\Component\Contatos\Administrator\Dominio\EmpresasDoContato;

/**
 * Grava as empresas do contato, já conferidas (ConferirContato), e audita a mudança (RD-05): o controlador chama
 * dentro da transação em que o contato foi gravado, com a posse da ficha.
 */
final class GravarLigacoes
{
    public const CAMPO = 'empresas';

    public function __construct(
        private readonly LigacoesDosContatos $ligacoes,
        private readonly Auditoria $auditoria,
        private readonly string $contexto
    ) {
    }

    public function executar(int $contatoId, int $usuarioId, EmpresasDoContato $empresas): void
    {
        $antes = $this->ligacoes->empresasDe($contatoId);

        if ($antes->igual($empresas)) {
            return;
        }

        $this->ligacoes->substituir($contatoId, $empresas);
        $this->auditoria->registrar(
            (new EventoDeAuditoria($this->contexto, $contatoId, AcaoAuditada::ALTERACAO, $usuarioId))
                ->comValores([self::CAMPO => $antes->comoTexto()], [self::CAMPO => $empresas->comoTexto()])
        );
    }
}
