<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Identificacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\PapeisDasEmpresas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * Cria a prospecção em Triagem (RF-PRO-001, RN-04): a empresa ativa, o código interno pelo sequencial do ano e o
 * número da raiz do CNPJ no ano, numa transação só com a auditoria e o estágio inicial.
 */
final class CriarProspeccao
{
    private const FUSO = 'America/Sao_Paulo';

    public function __construct(private readonly PortasDaProspeccao $portas)
    {
    }

    /**
     * @return  int  O id da prospecção.
     *
     * @throws  ProspeccaoRecusada  Empresa inexistente ou inativa, ou que já tem outro papel na prospecção.
     */
    public function executar(NovaProspeccao $nova, int $usuarioId): int
    {
        $empresa = $this->portas->vizinhos->empresas->empresa($nova->empresaId);

        if ($empresa === null || !$empresa['ativa']) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::EMPRESA_INATIVA);
        }

        // A criação é o único caminho que grava a principal (C21, decisão 6B); a prospecção nova ainda não tem vinculada
        // nem parceira, então a conferência passa, mas a regra fica no mesmo lugar dos outros papéis.
        (new PapeisDasEmpresas($nova->empresaId, [], []))
            ->conferir(PapeisDasEmpresas::PRINCIPAL, $this->portas->vizinhos->empresas->nome(...));

        $abertura = $this->portas->trilha->relogio->agora()->setTimezone(new \DateTimeZone(self::FUSO));
        $id       = 0;

        $this->portas->trilha->transacao->executar(function () use ($nova, $empresa, $abertura, $usuarioId, &$id) {
            $repositorio    = $this->portas->prospeccoes;
            $ano            = (int) $abertura->format('Y');
            $nova->abertura = $abertura;
            $nova->criadoPor = $usuarioId;
            $nova->codigo   = Identificacao::codigo($ano, $repositorio->proximoSequencial('', $ano));
            $nova->numero   = $repositorio->proximoSequencial($empresa['raiz'], $ano);
            $id             = $repositorio->criar($nova);

            $this->portas->fluxo->iniciar($id);
            $this->portas->trilha->auditoria->registrar(
                (new EventoDeAuditoria($this->portas->trilha->contexto, $id, AcaoAuditada::CRIACAO, $usuarioId))
                    ->comValores([], [
                        'codigo'        => $nova->codigo,
                        'empresa_id'    => $nova->empresaId,
                        'porta_entrada' => $nova->porta,
                        'lider_id'      => $nova->liderId,
                    ])
            );
        });

        return $id;
    }
}
