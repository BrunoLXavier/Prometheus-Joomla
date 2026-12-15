<?php

namespace Prometheus\Component\Demandas\Administrator\Extension;

use Joomla\CMS\Factory;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresService;
use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;
use Prometheus\Component\Demandas\Administrator\Dominio\Questionario;
use Prometheus\Component\Demandas\Administrator\Infraestrutura\ProspeccoesJoomla;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que a tela do questionário mostra (RF-DEM-009, 012, 013): a versão em uso, a revisão das respostas (sem gravar) e
 * o Líder, para o aviso de área diferente.
 */
final class QuestionarioNaTela
{
    public function __construct(private readonly CasosDoComponente $casos)
    {
    }

    public function emUso(): ?Questionario
    {
        return $this->casos->questionario()->emUso();
    }

    /**
     * @param   array<int, int>  $escolhas  Posição da pergunta => posição da opção.
     *
     * @return  array{erro: string, faltam: list<int>, itens: array<int, array{enunciado: string, opcao: string,
     *                sigla: string, papel: string, pontos: array<string, string>}>, resultado: array<string, mixed>}
     */
    public function revisar(int $versaoId, array $escolhas): array
    {
        try {
            [$respostas, $resultado] = $this->casos->responderQuestionario()->revisar($versaoId, $escolhas);
        } catch (DemandaRecusada $e) {
            return ['erro' => Mensagens::de($e), 'faltam' => [], 'itens' => [], 'resultado' => []];
        }

        return [
            'erro'      => '',
            'faltam'    => $respostas->faltam(),
            'itens'     => $respostas->itens(),
            'resultado' => $resultado->paraProspeccao(),
        ];
    }

    /**
     * O Líder da prospecção, ou quem registra (o Líder da demanda nova).
     *
     * @return  array{nome: string, area: string}|null
     */
    public function lider(int $prospeccaoId, int $usuarioId): ?array
    {
        $colaboradores = Factory::getApplication()->bootComponent('com_prometheus_colaboradores');

        if (!$colaboradores instanceof ColaboradoresService) {
            return null;
        }

        $id = $prospeccaoId > 0
            ? (int) ((new ProspeccoesJoomla())->servico()->prospeccao($prospeccaoId)['liderId'] ?? 0)
            : $colaboradores->doUsuario($usuarioId);
        $lider = $colaboradores->colaborador($id);

        return $lider === null ? null : ['nome' => $lider['nome'], 'area' => $lider['area']];
    }
}
