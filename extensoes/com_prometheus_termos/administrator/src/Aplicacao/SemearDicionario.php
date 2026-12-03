<?php

namespace Prometheus\Component\Termos\Administrator\Aplicacao;

use Prometheus\Biblioteca\Inativacao\Transacao;
use Prometheus\Component\Termos\Administrator\Aplicacao\Porta\Dicionario;
use Prometheus\Component\Termos\Administrator\Dominio\TermoDoDicionario;

/**
 * Semente do dicionário (RF-I18N-006), em toda instalação e atualização: cria só o termo de código que nunca foi
 * semeado e que o cadastro não tem. O código semeado fica anotado, e o termo que o Administrador excluiu
 * definitivamente não volta. O termo que já existe fica como ele o deixou, com os sinônimos dele.
 */
final class SemearDicionario
{
    public function __construct(
        private readonly Dicionario $dicionario,
        private readonly CriacaoDoArquivo $criacao,
        private readonly Transacao $transacao
    ) {
    }

    /**
     * @param   list<TermoDoDicionario>  $arquivo  Os termos do dicionario.json do pacote.
     *
     * @return  int  Quantos termos criou.
     */
    public function executar(array $arquivo): int
    {
        $semeados   = $this->dicionario->semeados();
        $existentes = $this->dicionario->porCodigo();
        $criados    = 0;

        $this->transacao->executar(function () use ($arquivo, $semeados, $existentes, &$criados): void {
            $novos = [];

            foreach ($arquivo as $termo) {
                if (isset($semeados[$termo->codigo])) {
                    continue;
                }

                if (!isset($existentes[$termo->codigo])) {
                    $this->criacao->criar($termo, 0);
                    $criados++;
                }

                $novos[] = $termo->codigo;
            }

            $this->dicionario->marcarSemeados($novos);
        });

        return $criados;
    }
}
