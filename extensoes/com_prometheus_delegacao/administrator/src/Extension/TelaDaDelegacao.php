<?php

namespace Prometheus\Component\Delegacao\Administrator\Extension;

use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Component\Delegacao\Administrator\Dominio\Candidato;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que as telas Delegar e Responder mostram, já em valores simples: a visão não conhece o domínio.
 */
final class TelaDaDelegacao
{
    /** Os tipos da delegação, para as visões, que não usam o domínio. */
    public const CONDUCAO = Delegacao::CONDUCAO;

    public const EXECUCAO = Delegacao::EXECUCAO;

    public function __construct(private readonly CasosDoComponente $casos)
    {
    }

    /**
     * @param   int  $liderId        O Líder da prospecção, primeiro na execução e marcado na tela; 0 sem ele.
     * @param   int  $responsavelId  O responsável pela execução já aceita, marcado "Responsável atual" e pulado pela
     *                               sugestão (decisão 7B); 0 sem ele.
     *
     * @return  array{limite: int, erro: string, esgotada: bool, sugerido: int, linhas: list<array{id: int,
     *          nome: string, posicao: int, carga: int, principal: bool, cheio: bool, exige: bool, lider: bool,
     *          atual: bool}>}  A fila da área no tipo, com a carga de cada um; erro: a recusa traduzida (sem o limite,
     *          por exemplo). Sem área, nenhuma linha: a fila só aparece depois da escolha (PEN-223).
     */
    public function fila(
        string $area,
        string $tipo = Delegacao::CONDUCAO,
        int $liderId = 0,
        int $responsavelId = 0
    ): array {
        $vazia = ['limite' => 0, 'erro' => '', 'esgotada' => false, 'sugerido' => 0, 'linhas' => []];

        try {
            $fila = $area === '' ? null : $this->casos->filas()->de($area, $tipo, $liderId, $responsavelId);
        } catch (DelegacaoRecusada $e) {
            return ['erro' => Mensagens::de($e)] + $vazia;
        }

        if ($fila === null) {
            return $vazia;
        }

        return [
            'limite'   => $fila->limite,
            'erro'     => '',
            'esgotada' => $fila->esgotada(),
            'sugerido' => $fila->sugerido()->colaboradorId ?? 0,
            'linhas'   => array_map(fn (Candidato $c) => [
                'id'        => $c->colaboradorId,
                'nome'      => $fila->nomes[$c->colaboradorId] ?? '',
                'posicao'   => $c->posicao,
                'carga'     => $c->carga,
                'principal' => $c->principal,
                'cheio'     => $c->cheio($fila->limite),
                // O responsável atual não se escolhe de novo (decisão 4B): a linha dele não pede justificativa.
                'exige'     => $c->colaboradorId !== $responsavelId && $fila->exigeJustificativa($c),
                'lider'     => $tipo === Delegacao::EXECUCAO && $c->colaboradorId === $liderId,
                'atual'     => $responsavelId > 0 && $c->colaboradorId === $responsavelId,
            ], $fila->candidatos),
        ];
    }

    /**
     * @return  array{id: int, nome: string, desde: string}|null  O responsável pela execução já aceita e a data da
     *          delegação (AAAA-MM-DD), para o aviso da troca (RN-35, decisão 4C); null sem execução aceita.
     */
    public function responsavelAtual(int $prospeccaoId): ?array
    {
        $vizinhos    = $this->casos->vizinhos();
        $responsavel = $vizinhos->responsavelPelaExecucao($prospeccaoId);

        return $responsavel === null ? null : [
            'id'    => $responsavel['colaboradorId'],
            'nome'  => (string) ($vizinhos->colaborador($responsavel['colaboradorId'])['nome'] ?? ''),
            'desde' => $responsavel['data'],
        ];
    }

    /**
     * @return  array{nome: string, desde: string, delegouId: int}|null  A delegação pendente da prospecção no tipo
     *          (a quem, desde quando, em UTC, e quem delegou); null sem ela.
     */
    public function pendente(int $prospeccaoId, string $tipo): ?array
    {
        $aberta = $this->casos->repositorio()->aberta($prospeccaoId, false, $tipo);

        if ($aberta === null || $aberta['situacao'] !== Delegacao::PENDENTE) {
            return null;
        }

        return [
            'nome'      => (string) ($this->casos->vizinhos()->colaborador($aberta['colaborador_id'])['nome'] ?? ''),
            'desde'     => (string) $aberta['delegado_em'],
            'delegouId' => (int) $aberta['delegado_por'],
        ];
    }

    /**
     * @return  array{id: int, prospeccaoId: int, prospeccao: string, empresa: string, status: string,
     *          qualificacao: string, delegouId: int, delegadaEm: string, carga: int, limite: int|null,
     *          pendente: bool, tipo: string}|null  A delegação feita a quem vê; null se não existe ou não é dele.
     */
    public function resumo(int $id, int $usuarioId): ?array
    {
        $linha    = $this->casos->repositorio()->delegacao($id);
        $vizinhos = $this->casos->vizinhos();
        $eu       = $vizinhos->doUsuario($usuarioId);

        $doDesignado = $linha !== null && $eu > 0 && $linha['colaborador_id'] === $eu;

        if (!$doDesignado || $linha['origem'] !== Delegacao::DELEGADA) {
            return null;
        }

        $prospeccao = $vizinhos->prospeccao((int) $linha['prospeccao_id']);
        $empresas   = Factory::getApplication()->bootComponent('com_prometheus_empresas');
        $empresa    = $empresas instanceof EmpresasService && $prospeccao !== null
            ? $empresas->empresa($prospeccao['empresaId']) : null;
        $pendente   = $linha['situacao'] === Delegacao::PENDENTE;
        $tipo       = (string) $linha['tipo'];

        return [
            'id'           => $id,
            'prospeccaoId' => (int) $linha['prospeccao_id'],
            'prospeccao'   => (string) ($prospeccao['identificacao'] ?? ''),
            'empresa'      => (string) ($empresa['razaoSocial'] ?? ''),
            'status'       => (string) ($prospeccao['nomeDoStatus'] ?? ''),
            'qualificacao' => implode(' · ', array_filter([
                $this->rotulo('resultado_aderencia', (string) ($prospeccao['resultado'] ?? '')),
                $this->rotulo('area', (string) $linha['area']),
                $this->rotulo('natureza_servico', (string) ($prospeccao['natureza'] ?? '')),
            ])),
            'delegouId'    => (int) $linha['delegado_por'],
            'delegadaEm'   => (string) $linha['delegado_em'],
            // A pendente já conta na carga (RN-78 e RN-35): "com esta".
            'carga'        => $this->casos->filas()->cargas([$eu], false, $tipo)[$eu] ?? 0,
            'limite'       => $vizinhos->limite($tipo),
            'pendente'     => $pendente,
            'tipo'         => $tipo,
        ];
    }

    private function rotulo(string $dominio, string $codigo): string
    {
        $fonte = Fontes::dosCampos();

        return $codigo === '' || $fonte === null ? $codigo : $fonte->rotulo($dominio, $codigo);
    }
}
