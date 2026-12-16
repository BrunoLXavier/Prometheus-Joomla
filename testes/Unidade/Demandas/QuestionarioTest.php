<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Demandas;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;
use Prometheus\Component\Demandas\Administrator\Dominio\Opcao;
use Prometheus\Component\Demandas\Administrator\Dominio\Pergunta;
use Prometheus\Component\Demandas\Administrator\Dominio\Ponto;
use Prometheus\Component\Demandas\Administrator\Dominio\PortaDeEntrada;
use Prometheus\Component\Demandas\Administrator\Dominio\Questionario;

final class QuestionarioTest extends TestCase
{
    #[Test]
    #[TestDox('RF-DEM-008: o ponto é de uma das três dimensões, com resultado e de 0 a 999 pontos')]
    public function ponto(): void
    {
        self::assertSame(999, (new Ponto(Ponto::AREA, 'dados', 999))->pontos);
        Recusa::esperar($this, DemandaRecusada::RESULTADO_DESCONHECIDO, fn () => new Ponto('porte', 'x', 1));
        Recusa::esperar($this, DemandaRecusada::RESULTADO_DESCONHECIDO, fn () => new Ponto(Ponto::AREA, ' ', 1));
        Recusa::esperar($this, DemandaRecusada::PONTOS_INVALIDOS, fn () => new Ponto(Ponto::AREA, 'dados', -1));
        Recusa::esperar($this, DemandaRecusada::PONTOS_INVALIDOS, fn () => new Ponto(Ponto::AREA, 'dados', 1000));
    }

    #[Test]
    #[TestDox('RF-DEM-011: a sigla vai até 12 caracteres e a ajuda da opção e da pergunta até 500')]
    public function textosLongos(): void
    {
        self::assertSame('TRL 4 ou mai', (new Opcao('x', [], 'TRL 4 ou mai', str_repeat('á', 500)))->sigla);
        Recusa::esperar($this, DemandaRecusada::TEXTO_LONGO, fn () => new Opcao('x', [], str_repeat('a', 13)));
        Recusa::esperar($this, DemandaRecusada::TEXTO_LONGO, fn () => new Opcao('x', [], '', str_repeat('a', 501)));
        Recusa::esperar($this, DemandaRecusada::TEXTO_LONGO, fn () => new Pergunta('x', [], str_repeat('a', 501)));
    }

    #[Test]
    #[TestDox('RF-DEM-008: a pergunta como dado, para a auditoria, traz as opções com a sigla, a ajuda e os pontos')]
    public function perguntaComoDado(): void
    {
        $pergunta = new Pergunta('Qual o porte?', [
            new Opcao(
                'Grande',
                [new Ponto(Ponto::ADERENCIA, 'alta', 3), new Ponto(Ponto::AREA, 'dados', 1)],
                'G',
                'ajuda'
            ),
            new Opcao('Pequena'),
        ], 'dica', 'porte');

        self::assertSame([
            'enunciado' => 'Qual o porte?',
            'ajuda'     => 'dica',
            'papel'     => 'porte',
            'opcoes'    => [
                ['texto' => 'Grande', 'sigla' => 'G', 'ajuda' => 'ajuda',
                    'pontos' => ['aderencia:alta' => 3, 'area:dados' => 1]],
                ['texto' => 'Pequena', 'sigla' => '', 'ajuda' => '', 'pontos' => []],
            ],
        ], $pergunta->comoDado());
    }

    #[Test]
    #[TestDox('RF-DEM-008: o rascunho recusa resultado e papel fora do domínio e o mesmo papel em duas perguntas')]
    public function conferenciaDoRascunho(): void
    {
        $aceita = fn (string $dimensao, string $resultado) => $resultado !== 'sumiu';
        $papel  = fn (string $p) => $p !== 'desconhecido';
        $boa    = new Pergunta('a', [new Opcao('x', [new Ponto(Ponto::AREA, 'dados', 1)])], '', 'porte');
        $sem    = new Pergunta('b', [new Opcao('x')]);

        $this->versao([$boa, $sem])->conferirRascunho($aceita, $papel);
        Recusa::esperar($this, DemandaRecusada::RESULTADO_DESCONHECIDO, fn () => $this->versao([
            $sem,
            new Pergunta('c', [new Opcao('x', [new Ponto(Ponto::AREA, 'sumiu', 1)])]),
        ])->conferirRascunho($aceita, $papel), 2);
        Recusa::esperar($this, DemandaRecusada::PAPEL_DESCONHECIDO, fn () => $this->versao([
            new Pergunta('c', [], '', 'desconhecido'),
        ])->conferirRascunho($aceita, $papel), 1);
        Recusa::esperar($this, DemandaRecusada::PAPEL_REPETIDO, fn () => $this->versao([$boa, $sem, $boa])
            ->conferirRascunho($aceita, $papel), 3);
    }

    #[Test]
    #[TestDox('RF-DEM-008: publicar exige perguntas com enunciado e duas opções com texto; a informativa vale')]
    public function conferenciaParaPublicar(): void
    {
        $sim    = fn () => true;
        $opcoes = [new Opcao('Sim'), new Opcao('Não')];

        $this->versao([new Pergunta('Informativa', $opcoes)])->conferirParaPublicar($sim, $sim);
        Recusa::esperar($this, DemandaRecusada::SEM_PERGUNTAS, fn () => $this->versao([])
            ->conferirParaPublicar($sim, $sim));
        Recusa::esperar($this, DemandaRecusada::ENUNCIADO_VAZIO, fn () => $this->versao([
            new Pergunta('ok', $opcoes),
            new Pergunta(' ', $opcoes),
        ])->conferirParaPublicar($sim, $sim), 2);
        Recusa::esperar($this, DemandaRecusada::POUCAS_OPCOES, fn () => $this->versao([new Pergunta('a', [$opcoes[0]])])
            ->conferirParaPublicar($sim, $sim), 1);
        Recusa::esperar($this, DemandaRecusada::OPCAO_VAZIA, fn () => $this->versao([
            new Pergunta('a', [new Opcao('Sim'), new Opcao('')]),
        ])->conferirParaPublicar($sim, $sim), 1);
        Recusa::esperar($this, DemandaRecusada::PAPEL_DESCONHECIDO, fn () => $this->versao([
            new Pergunta('a', $opcoes, '', 'x'),
        ])->conferirParaPublicar($sim, fn () => false), 1);
    }

    #[Test]
    #[TestDox('RF-DEM-008: só o rascunho muda; trocar as perguntas mantém a versão')]
    public function rascunho(): void
    {
        $versao = $this->versao([]);
        $nova   = $versao->comPerguntas([new Pergunta('a', [])]);

        self::assertTrue($versao->rascunho());
        self::assertFalse((new Questionario(1, 1, Questionario::PUBLICADA, []))->rascunho());
        self::assertSame([7, 3, Questionario::RASCUNHO], [$nova->id, $nova->numero, $nova->situacao]);
        self::assertCount(1, $nova->perguntas);
    }

    #[Test]
    #[TestDox('RN-22: na porta 4 a prospecção anterior é obrigatória e válida; nas outras portas, não se confere')]
    public function portaDeEntrada(): void
    {
        PortaDeEntrada::conferir('porta_1', 0, false);
        PortaDeEntrada::conferir(PortaDeEntrada::REATIVACAO, 5, true);
        Recusa::esperar($this, DemandaRecusada::SEM_PORTA, fn () => PortaDeEntrada::conferir(' ', 0, false));
        Recusa::esperar($this, DemandaRecusada::SEM_ANTERIOR, fn () => PortaDeEntrada::conferir('porta_4', 0, false));
        $invalida = fn () => PortaDeEntrada::conferir('porta_4', 5, false);
        Recusa::esperar($this, DemandaRecusada::ANTERIOR_INVALIDA, $invalida);
    }

    /**
     * @param   list<Pergunta>  $perguntas
     */
    private function versao(array $perguntas): Questionario
    {
        return new Questionario(7, 3, Questionario::RASCUNHO, $perguntas);
    }
}
