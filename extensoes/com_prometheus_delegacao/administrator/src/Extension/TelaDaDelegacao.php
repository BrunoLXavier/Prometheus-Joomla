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
    public function __construct(private readonly CasosDoComponente $casos)
    {
    }

    /**
     * @return  array{limite: int, erro: string, esgotada: bool, sugerido: int, linhas: list<array{id: int,
     *          nome: string, posicao: int, carga: int, principal: bool, cheio: bool, exige: bool}>}  A fila de
     *          condução da área, com a carga de cada um; erro: a recusa traduzida (sem o limite, por exemplo).
     */
    public function fila(string $area): array
    {
        try {
            $fila = $this->casos->filas()->de($area);
        } catch (DelegacaoRecusada $e) {
            return ['limite' => 0, 'erro' => Mensagens::de($e), 'esgotada' => false, 'sugerido' => 0, 'linhas' => []];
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
                'exige'     => $fila->exigeJustificativa($c),
            ], $fila->candidatos),
        ];
    }

    /**
     * @return  array{id: int, prospeccaoId: int, prospeccao: string, empresa: string, status: string,
     *          qualificacao: string, delegouId: int, delegadaEm: string, carga: int, limite: int|null,
     *          pendente: bool}|null  A delegação de condução feita a quem vê; null se não existe ou não é dele.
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
            // A pendente já conta na carga (RN-78): "com esta".
            'carga'        => $this->casos->filas()->cargas([$eu])[$eu] ?? 0,
            'limite'       => $vizinhos->limite(),
            'pendente'     => $pendente,
        ];
    }

    private function rotulo(string $dominio, string $codigo): string
    {
        $fonte = Fontes::dosCampos();

        return $codigo === '' || $fonte === null ? $codigo : $fonte->rotulo($dominio, $codigo);
    }
}
