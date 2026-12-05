<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

/**
 * Empresas e contatos fictícios gravados direto nas tabelas, para os testes dos Cadastros (dados fictícios, e-mails
 * em exemplo.invalid e CNPJs inventados com dígitos válidos).
 */
trait CadastrosFicticios
{
    private function empresa(string $cnpj, string $razao): int
    {
        return $this->inserir('#__prometheus_empresas_empresa', [
            'cnpj' => $cnpj, 'raiz' => substr($cnpj, 0, 8), 'ordem' => substr($cnpj, 8, 4), 'razao_social' => $razao,
            'tipo' => 'empresa_privada', 'porte' => 'pme', 'fonte_porte' => 'dado_publico', 'uf' => 'rj',
        ]);
    }

    /**
     * @param   array<int, string>  $cargos  Empresa => cargo.
     */
    private function contato(string $nome, string $email, array $cargos = []): int
    {
        $id = $this->inserir('#__prometheus_contatos_contato', [
            'nome' => $nome, 'email' => $email, 'telefone' => '(21) 0000-0000', 'finalidade' => 'assinatura_contrato',
            'observacoes' => 'Observação de ' . $nome,
        ]);

        foreach ($cargos as $empresa => $cargo) {
            $ligacao = (object) ['contato_id' => $id, 'empresa_id' => $empresa, 'cargo' => $cargo];
            $this->db->insertObject('#__prometheus_contatos_contato_empresa', $ligacao);
        }

        return $id;
    }

    /**
     * Confere que nada do texto chegou à tabela da trilha, em nenhuma coluna de nenhum evento.
     */
    private function foraDaTrilha(string $texto): void
    {
        $achados = (int) $this->db->setQuery(
            'SELECT COUNT(*) FROM #__prometheus_auditoria_evento WHERE CONCAT_WS(" ", antes, depois, motivo) LIKE '
            . $this->db->quote('%' . $this->db->escape($texto, true) . '%')
        )->loadResult();

        self::assertSame(0, $achados, 'Na trilha: ' . $texto);
    }
}
