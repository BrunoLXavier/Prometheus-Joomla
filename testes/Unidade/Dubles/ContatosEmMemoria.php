<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\CadastroDeContatos;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\EmpresasAtivas;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\LigacoesDosContatos;
use Prometheus\Component\Contatos\Administrator\Dominio\EmpresasDoContato;
use Prometheus\Component\Contatos\Administrator\Dominio\SituacaoDoContato;

/**
 * Dublê do cadastro dos contatos, das ligações com as empresas e das empresas ativas (RD-04), com dados fictícios.
 */
final class ContatosEmMemoria implements CadastroDeContatos, LigacoesDosContatos, EmpresasAtivas, ParticipaDaTransacao
{
    /** @var array<int, array<string, string|null>> Id => dados pessoais e situação. */
    public array $contatos = [];

    /** @var array<int, array<int, string>> Contato => empresa => cargo. */
    public array $ligacoes = [];

    /** @var array<int, bool> Empresa => ativa. */
    public array $empresas = [];

    public function contato(int $id, SituacaoDoContato $situacao = SituacaoDoContato::Ativo): void
    {
        $this->contatos[$id] = [
            'nome'        => 'Pessoa Fictícia ' . $id,
            'email'       => 'pessoa' . $id . '@exemplo.invalid',
            'telefone'    => '(21) 0000-000' . $id,
            'observacoes' => 'Observação fictícia',
            'finalidade'  => 'prospeccao_relacionamento',
            'situacao'    => $situacao->value,
        ];
    }

    public function situacao(int $id): ?SituacaoDoContato
    {
        return isset($this->contatos[$id]) ? SituacaoDoContato::from((string) $this->contatos[$id]['situacao']) : null;
    }

    public function dadosPessoais(int $id): array
    {
        return $this->contatos[$id] ?? [];
    }

    public function nomeAnonimizado(int $id): string
    {
        return 'Contato anonimizado nº ' . $id;
    }

    public function anonimizar(int $id, int $usuarioId, string $motivo, string $nome): void
    {
        $this->contatos[$id] = ['nome' => $nome, 'email' => '', 'telefone' => '', 'observacoes' => null,
            'finalidade' => null, 'situacao' => SituacaoDoContato::Anonimizado->value];
    }

    public function empresasDe(int $contatoId): EmpresasDoContato
    {
        return EmpresasDoContato::gravadas($this->ligacoes[$contatoId] ?? []);
    }

    public function substituir(int $contatoId, EmpresasDoContato $empresas): void
    {
        $this->ligacoes[$contatoId] = $empresas->cargos;
    }

    public function limparCargos(int $contatoId): void
    {
        $this->ligacoes[$contatoId] = array_map(fn () => '', $this->ligacoes[$contatoId] ?? []);
    }

    public function ativa(int $empresaId): bool
    {
        return $this->empresas[$empresaId] ?? false;
    }

    public function estado(): array
    {
        return ['contatos' => $this->contatos, 'ligacoes' => $this->ligacoes];
    }

    public function restaurar(array $estado): void
    {
        $this->contatos = $estado['contatos'];
        $this->ligacoes = $estado['ligacoes'];
    }
}
