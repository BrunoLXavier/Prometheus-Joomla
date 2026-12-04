<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Inativacao\PortasComuns;
use Prometheus\Biblioteca\Inativacao\RegistroInexistente;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\CadastroDeContatos;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\EmpresasAtivas;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\LigacoesDosContatos;
use Prometheus\Component\Contatos\Administrator\Dominio\ContatoRecusado;
use Prometheus\Component\Contatos\Administrator\Dominio\EmpresasDoContato;
use Prometheus\Component\Contatos\Administrator\Dominio\SituacaoDoContato;

/**
 * "Vincular contato existente" da ficha da empresa (especificação da entrega 2): liga um contato ativo a uma empresa
 * ativa a que ele ainda não está ligado, com o bloqueio de quem age no contato, e audita a mudança.
 */
final class VincularContato
{
    public function __construct(
        private readonly CadastroDeContatos $contatos,
        private readonly LigacoesDosContatos $ligacoes,
        private readonly EmpresasAtivas $empresas,
        private readonly PortasComuns $portas
    ) {
    }

    /**
     * @throws  \DomainException  RegistroInexistente, SemBloqueio ou ContatoRecusado (ANONIMIZADO, INATIVO,
     *                            EMPRESA_INATIVA, LIGADO_A_EMPRESA).
     */
    public function executar(PedidoDeVinculo $pedido): void
    {
        $situacao = $this->contatos->situacao($pedido->contatoId)
            ?? throw new RegistroInexistente($pedido->contatoId);

        if ($situacao !== SituacaoDoContato::Ativo) {
            throw new ContatoRecusado($situacao === SituacaoDoContato::Anonimizado
                ? ContatoRecusado::ANONIMIZADO
                : ContatoRecusado::INATIVO);
        }

        if (!$this->empresas->ativa($pedido->empresaId)) {
            throw new ContatoRecusado(ContatoRecusado::EMPRESA_INATIVA);
        }

        $antes = $this->ligacoes->empresasDe($pedido->contatoId);

        if (isset($antes->cargos[$pedido->empresaId])) {
            throw new ContatoRecusado(ContatoRecusado::LIGADO_A_EMPRESA);
        }

        $this->portas->bloqueio->exigir($this->portas->contexto, $pedido->contatoId, $pedido->usuarioId);

        $depois = EmpresasDoContato::gravadas($antes->cargos + [$pedido->empresaId => trim($pedido->cargo)]);
        $evento = (new EventoDeAuditoria(
            $this->portas->contexto,
            $pedido->contatoId,
            AcaoAuditada::ALTERACAO,
            $pedido->usuarioId
        ))->comValores([GravarLigacoes::CAMPO => $antes->comoTexto()], [GravarLigacoes::CAMPO => $depois->comoTexto()]);

        $this->portas->transacao->executar(function () use ($pedido, $depois, $evento): void {
            $this->ligacoes->substituir($pedido->contatoId, $depois);
            $this->portas->auditoria->registrar($evento);
        });
    }
}
