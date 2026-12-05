<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Inativacao\CasoComMotivo;
use Prometheus\Biblioteca\Inativacao\ComandoComMotivo;
use Prometheus\Biblioteca\Inativacao\PortasComuns;
use Prometheus\Biblioteca\Inativacao\RegistroInexistente;
use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\CadastroDeContatos;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\LigacoesDosContatos;
use Prometheus\Component\Contatos\Administrator\Dominio\ContatoRecusado;
use Prometheus\Component\Contatos\Administrator\Dominio\SituacaoDoContato;

/**
 * Anonimiza o contato a pedido do titular (RD-04, LGPD art. 18): exige motivo e o bloqueio de quem age; troca o nome
 * por "Contato anonimizado nº <id>", apaga e-mail, telefone, observações, finalidade e os cargos, mantém as ligações
 * com as empresas e audita com o motivo, numa só transação. Não se desfaz. A permissão, só do Administrador, é
 * conferida por quem chama (prometheus.anonimizar). A ação "Anonimizar" da lista e da ficha e o serviço público (o
 * pedido de remoção da privacidade) usam este caso.
 */
final class Anonimizar implements CasoComMotivo
{
    public function __construct(
        private readonly CadastroDeContatos $contatos,
        private readonly LigacoesDosContatos $ligacoes,
        private readonly PortasComuns $portas
    ) {
    }

    /**
     * @throws  \DomainException  MotivoVazio, RegistroInexistente, SemBloqueio ou ContatoRecusado (ANONIMIZADO ou
     *                            NOME_ANONIMIZADO).
     */
    public function executar(ComandoComMotivo $comando): void
    {
        $motivo   = new Motivo($comando->motivo);
        $situacao = $this->contatos->situacao($comando->id) ?? throw new RegistroInexistente($comando->id);

        $this->portas->bloqueio->exigir($this->portas->contexto, $comando->id, $comando->usuarioId);

        if ($situacao === SituacaoDoContato::Anonimizado) {
            throw new ContatoRecusado(ContatoRecusado::ANONIMIZADO);
        }

        $nome   = $this->contatos->nomeAnonimizado($comando->id);
        $antes  = $this->contatos->dadosPessoais($comando->id);
        $depois = array_fill_keys(array_keys($antes), '');
        $depois['situacao'] = SituacaoDoContato::Anonimizado->value;

        $evento = (new EventoDeAuditoria(
            $this->portas->contexto,
            $comando->id,
            AcaoAuditada::ANONIMIZACAO,
            $comando->usuarioId
        ))->comValores($antes, $depois)->comMotivo($motivo->texto);

        $this->portas->transacao->executar(function () use ($comando, $motivo, $evento, $nome): void {
            $this->contatos->anonimizar($comando->id, $comando->usuarioId, $motivo->texto, $nome);
            $this->ligacoes->limparCargos($comando->id);
            $this->portas->auditoria->registrar($evento);
        });
    }
}
