<?php

namespace Prometheus\Biblioteca\Auditoria;

/**
 * O que aconteceu com um registro, quem fez e, quando houver, os valores antes e depois e o motivo (RD-12).
 * A hora é de quem grava o evento (o adaptador, pelo relógio em UTC).
 */
final class EventoDeAuditoria
{
    /**
     * O que fica no lugar do valor de um campo da RN-51 (documento societário, CPF, signatário), que nunca entra na
     * trilha.
     */
    public const MASCARA = '[RN-51]';

    /**
     * O que fica no lugar do valor de um campo de dado pessoal (sensivel="pessoal"): a chave de idioma, que a tela
     * traduz ao exibir. O domínio não carrega o Joomla, então a trilha guarda a chave e nunca o dado.
     */
    public const MASCARA_PESSOAL = 'LIB_PROMETHEUS_MASCARA_DADO_PESSOAL';

    /**
     * Na troca de quem ocupa um papel (AcaoAuditada::TROCA_DO_RESPONSAVEL_PELA_EXECUCAO, DELEGACAO_DA_CONDUCAO), o
     * nome de quem sai (antes) e o de quem entra (depois), gravados no evento: o Histórico os mostra ao lado da ação
     * sem perguntar ao cadastro dono da pessoa.
     */
    public const PESSOA = 'pessoa';

    /**
     * @var array<string, mixed>
     */
    private array $antes = [];

    /**
     * @var array<string, mixed>
     */
    private array $depois = [];

    private ?string $motivo = null;

    /**
     * Antes, depois e motivo entram por comValores() e comMotivo(): o construtor fica no limite de quatro parâmetros
     * (AGENTS.md, seção 7).
     *
     * @param   string  $contexto    com_prometheus_<capacidade>.<entidade>.
     * @param   int     $registroId  Registro afetado.
     * @param   string  $acao        Uma das constantes de AcaoAuditada.
     * @param   int     $usuarioId   Quem agiu.
     */
    public function __construct(
        public readonly string $contexto,
        public readonly int $registroId,
        public readonly string $acao,
        public readonly int $usuarioId
    ) {
        if ($contexto === '' || !\in_array($acao, AcaoAuditada::todas(), true)) {
            throw new \InvalidArgumentException('acao');
        }
    }

    /**
     * @param   array<string, mixed>  $antes   Valores antes da ação.
     * @param   array<string, mixed>  $depois  Valores depois da ação.
     *
     * @return  self  Cópia com os valores.
     */
    public function comValores(array $antes, array $depois): self
    {
        $copia         = clone $this;
        $copia->antes  = $antes;
        $copia->depois = $depois;

        return $copia;
    }

    /**
     * @param   array<string, string>  $campos  Campo => máscara (MASCARA ou MASCARA_PESSOAL), dos campos marcados
     *                                          sensivel="rn51" ou sensivel="pessoal" no formulário do contexto.
     *
     * @return  self  Cópia com o valor desses campos trocado pela máscara, antes e depois; vazio continua vazio.
     */
    public function mascarado(array $campos): self
    {
        $copia         = clone $this;
        $copia->antes  = self::mascarar($this->antes, $campos);
        $copia->depois = self::mascarar($this->depois, $campos);

        return $copia;
    }

    public function comMotivo(string $motivo): self
    {
        $copia         = clone $this;
        $copia->motivo = $motivo;

        return $copia;
    }

    /**
     * @return  array<string, mixed>
     */
    public function antes(): array
    {
        return $this->antes;
    }

    /**
     * @return  array<string, mixed>
     */
    public function depois(): array
    {
        return $this->depois;
    }

    public function motivo(): ?string
    {
        return $this->motivo;
    }

    /**
     * @param   array<string, mixed>   $valores  Antes ou depois.
     * @param   array<string, string>  $campos   Campo => máscara.
     *
     * @return  array<string, mixed>
     */
    private static function mascarar(array $valores, array $campos): array
    {
        foreach (array_intersect_key($campos, $valores) as $campo => $mascara) {
            if ($valores[$campo] !== null && $valores[$campo] !== '') {
                $valores[$campo] = $mascara;
            }
        }

        return $valores;
    }
}
