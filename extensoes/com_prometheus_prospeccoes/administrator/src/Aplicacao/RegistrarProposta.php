<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Valor\Dinheiro;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\LigacoesDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\ParceirosDePdi;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * Os parceiros de PD&I da Proposta (C21, decisão 1A), depois da gravação da seção pelo ciclo AdminModel → Table e na
 * mesma transação (a posse foi conferida pelo controlador): cada empresa uma vez só, ativa no cadastro e com o tipo
 * ativo no domínio tipo_parceiro_pdi (o parceiro que já estava fica, mesmo inativado depois), nunca a empresa principal
 * nem uma vinculada (decisão 1B), e o repasse, quando vem, em dinheiro e não negativo. A recusa desfaz a gravação.
 */
final class RegistrarProposta
{
    public function __construct(
        private readonly ParceirosDePdi $parceiros,
        private readonly LigacoesDaProspeccao $ligacoes,
        private readonly PortasDaProspeccao $portas
    ) {
    }

    /**
     * @param   array<array-key, mixed>  $linhas  As linhas do subformulário, filtradas: empresa, tipo e o repasse.
     *
     * @throws  ProspeccaoRecusada  Prospecção inexistente ou encerrada, ou parceiro repetido, inativo, com tipo fora
     *                              do domínio, com repasse inválido, ou que é a principal ou uma vinculada.
     */
    public function executar(int $id, array $linhas, int $usuarioId): void
    {
        $status = $this->portas->prospeccoes->travar($id)
            ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);

        if (Etapas::final($status)) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::JA_ENCERRADA);
        }

        $antes  = $this->parceiros->ativos($id);
        $depois = [];

        foreach ($linhas as $linha) {
            $linha   = \is_array($linha) ? $linha : [];
            $empresa = (int) ($linha['empresa_id'] ?? 0);
            $tipo    = trim((string) ($linha['tipo'] ?? ''));

            if (isset($depois[$empresa]) || !$this->aceito($empresa, $tipo, $antes[$empresa] ?? null)) {
                throw new ProspeccaoRecusada(ProspeccaoRecusada::PARCEIRO_INVALIDO);
            }

            $depois[$empresa] = ['tipo' => $tipo, 'repasse' => $this->repasse($linha['repasse'] ?? null)];
        }

        $this->conferirEmpresasDaProspeccao($id, array_keys($depois));
        $this->parceiros->gravar($id, $depois);
        $this->auditar($id, $usuarioId, $antes, $depois);
    }

    /**
     * A empresa principal e as vinculadas (janela Empresas) não são parceiras de PD&I (C21, decisão 1B).
     *
     * @param   list<int>  $parceiros  As empresas parceiras que se gravam.
     *
     * @throws  ProspeccaoRecusada  Com o nome da primeira que é a principal ou uma vinculada.
     */
    private function conferirEmpresasDaProspeccao(int $id, array $parceiros): void
    {
        $principal  = $this->ligacoes->cabeca($id)['empresa'];
        $vinculadas = array_column($this->ligacoes->empresas($id), 'empresa');

        foreach ($parceiros as $empresa) {
            $codigo = match (true) {
                $empresa === $principal                => ProspeccaoRecusada::PARCEIRO_PRINCIPAL,
                \in_array($empresa, $vinculadas, true) => ProspeccaoRecusada::PARCEIRO_VINCULADO,
                default                                => '',
            };

            if ($codigo !== '') {
                throw new ProspeccaoRecusada($codigo, $this->portas->vizinhos->empresas->nome($empresa));
            }
        }
    }

    /**
     * A empresa e o tipo que entram agora precisam estar ativos; os que já estavam gravados ficam.
     *
     * @param   array{tipo: string, repasse: ?Dinheiro}|null  $gravado  O parceiro como estava.
     */
    private function aceito(int $empresa, string $tipo, ?array $gravado): bool
    {
        $empresaAtiva = $gravado !== null || ($this->portas->vizinhos->empresas->empresa($empresa)['ativa'] ?? false);
        $tipoAtivo    = ($gravado['tipo'] ?? '') === $tipo || $this->parceiros->tipoAtivo($tipo);

        return $empresa > 0 && $tipo !== '' && $empresaAtiva && $tipoAtivo;
    }

    /**
     * @throws  ProspeccaoRecusada  Repasse que não é dinheiro ou que fica abaixo de zero.
     */
    private function repasse(mixed $partes): ?Dinheiro
    {
        $partes = \is_array($partes) ? array_map('strval', $partes) : [];

        if (trim($partes['valor'] ?? '') === '') {
            return null;
        }

        try {
            $repasse = $this->parceiros->dinheiro($partes);
        } catch (\DomainException) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::PARCEIRO_INVALIDO);
        }

        return bccomp($repasse->valor(), '0', 4) < 0
            ? throw new ProspeccaoRecusada(ProspeccaoRecusada::PARCEIRO_INVALIDO) : $repasse;
    }

    /**
     * @param   array<int, array{tipo: string, repasse: ?Dinheiro}>  $antes
     * @param   array<int, array{tipo: string, repasse: ?Dinheiro}>  $depois
     */
    private function auditar(int $id, int $usuarioId, array $antes, array $depois): void
    {
        $texto = function (array $parceiros): string {
            ksort($parceiros);

            return (string) json_encode(array_map(
                fn (array $p) => $p['tipo'] . ($p['repasse'] === null ? ''
                    : ' ' . $p['repasse']->moeda()->codigoIso . ' ' . $p['repasse']->valor()),
                $parceiros
            ), JSON_UNESCAPED_UNICODE);
        };

        if ($texto($antes) === $texto($depois)) {
            return;
        }

        $this->portas->trilha->auditoria->registrar(
            (new EventoDeAuditoria($this->portas->trilha->contexto, $id, AcaoAuditada::ALTERACAO, $usuarioId))
                ->comValores(['parceiros' => $texto($antes)], ['parceiros' => $texto($depois)])
        );
    }
}
