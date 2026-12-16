<?php

namespace Prometheus\Component\Delegacao\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Biblioteca\Joomla\Email\ModeloDoComMails;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Configuracao\Administrator\Extension\ItemDaSemente;
use Prometheus\Component\Delegacao\Administrator\Infraestrutura\AvisosPorEmail;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A semente da Delegação, a cada instalação: os domínios da situação e do tipo da delegação (protegidos: o código
 * depende deles) e da decisão da fila esgotada, e os quatro modelos de e-mail do com_mails, que o Administrador edita
 * em Sistema › Modelos de e-mail. Cada código semeado se anota: o que o Administrador excluiu não volta.
 */
final class SementeDaDelegacao
{
    /** Domínio => [nome, valores (código => [nome, protegido])]. */
    private const DOMINIOS = [
        'situacao_delegacao'    => ['COM_PROMETHEUS_DELEGACAO_SEMENTE_SITUACAO', [
            'pendente'  => ['COM_PROMETHEUS_DELEGACAO_SITUACAO_PENDENTE', true],
            'sugerida'  => ['COM_PROMETHEUS_DELEGACAO_SITUACAO_SUGERIDA', true],
            'aceita'    => ['COM_PROMETHEUS_DELEGACAO_SITUACAO_ACEITA', true],
            'recusada'  => ['COM_PROMETHEUS_DELEGACAO_SITUACAO_RECUSADA', true],
            'cancelada' => ['COM_PROMETHEUS_DELEGACAO_SITUACAO_CANCELADA', true],
            'excecao'   => ['COM_PROMETHEUS_DELEGACAO_SITUACAO_EXCECAO', true],
        ]],
        'tipo_delegacao'        => ['COM_PROMETHEUS_DELEGACAO_SEMENTE_TIPO', [
            'conducao' => ['COM_PROMETHEUS_DELEGACAO_TIPO_CONDUCAO', true],
            'execucao' => ['COM_PROMETHEUS_DELEGACAO_TIPO_EXECUCAO', true],
        ]],
        'decisao_fila_esgotada' => ['COM_PROMETHEUS_DELEGACAO_SEMENTE_DECISAO', [
            'postergar'       => ['COM_PROMETHEUS_DELEGACAO_SEMENTE_DECISAO_POSTERGAR', false],
            'buscar_parceiro' => ['COM_PROMETHEUS_DELEGACAO_SEMENTE_DECISAO_BUSCAR_PARCEIRO', false],
        ]],
    ];

    /** Modelo => chaves do assunto e do corpo. */
    private const MODELOS = [
        AvisosPorEmail::RECEBIDA  => [
            'COM_PROMETHEUS_DELEGACAO_EMAIL_RECEBIDA_SUBJECT',
            'COM_PROMETHEUS_DELEGACAO_EMAIL_RECEBIDA_BODY',
        ],
        AvisosPorEmail::RECUSADA  => [
            'COM_PROMETHEUS_DELEGACAO_EMAIL_RECUSADA_SUBJECT',
            'COM_PROMETHEUS_DELEGACAO_EMAIL_RECUSADA_BODY',
        ],
        AvisosPorEmail::CANCELADA => [
            'COM_PROMETHEUS_DELEGACAO_EMAIL_CANCELADA_SUBJECT',
            'COM_PROMETHEUS_DELEGACAO_EMAIL_CANCELADA_BODY',
        ],
        AvisosPorEmail::CANCELADA_AUTOMATICA => [
            'COM_PROMETHEUS_DELEGACAO_EMAIL_CANCELADA_AUTOMATICA_SUBJECT',
            'COM_PROMETHEUS_DELEGACAO_EMAIL_CANCELADA_AUTOMATICA_BODY',
        ],
    ];

    /** @var array<string, Language> */
    private array $idiomas = [];

    /** @var array<string, true> */
    private array $semeados;

    public function __construct(
        private readonly ConfiguracaoService $configuracao,
        private readonly DatabaseInterface $db,
        private readonly CodigosSemeadosJoomla $marcas
    ) {
        $this->semeados = $marcas->todos();
    }

    /**
     * @throws  \RuntimeException  Domínio ou valor que não gravou.
     */
    public function semear(): void
    {
        $usadoEm = $this->texto('pt-BR', 'COM_PROMETHEUS_DELEGACAO_SEMENTE_USADO_EM');

        foreach (self::DOMINIOS as $dominio => [$chave, $valores]) {
            if (!isset($this->semeados['dominio:' . $dominio])) {
                $this->configuracao->semearDominio(new ItemDaSemente($dominio, $this->textos($chave)), $usadoEm);
                $this->marcas->marcar(['dominio:' . $dominio]);
            }

            $this->valores($dominio, $valores);
        }

        foreach (self::MODELOS as $modelo => $chaves) {
            if (!isset($this->semeados['email:' . $modelo])) {
                (new ModeloDoComMails($this->db))
                    ->garantir(DelegacaoComponent::OPCAO, $modelo, $chaves, AvisosPorEmail::MARCAS[$modelo]);
                $this->marcas->marcar(['email:' . $modelo]);
            }
        }
    }

    /**
     * @param   array<string, array{0: string, 1: bool}>  $valores  Código => [nome, protegido].
     */
    private function valores(string $dominio, array $valores): void
    {
        $novos = [];
        $ordem = 0;

        foreach ($valores as $codigo => [$nome, $protegido]) {
            $ordem++;

            if (!isset($this->semeados['valor:' . $dominio . '.' . $codigo])) {
                $novos[$codigo] = new ItemDaSemente($codigo, $this->textos($nome), $protegido, $ordem);
            }
        }

        if ($novos !== []) {
            $this->configuracao->semearValores($dominio, array_values($novos));
            $this->marcas->marcar(array_map(fn (string $c) => 'valor:' . $dominio . '.' . $c, array_keys($novos)));
        }
    }

    /**
     * @return  array<string, string>  Idioma => texto.
     */
    private function textos(string $chave): array
    {
        $textos = [];

        foreach (['pt-BR', 'en-US', 'es-ES'] as $tag) {
            $textos[$tag] = $this->texto($tag, $chave);
        }

        return $textos;
    }

    private function texto(string $tag, string $chave): string
    {
        if (!isset($this->idiomas[$tag])) {
            $idioma = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);
            $idioma->load(DelegacaoComponent::OPCAO, JPATH_ADMINISTRATOR . '/components/' . DelegacaoComponent::OPCAO);
            $this->idiomas[$tag] = $idioma;
        }

        return $this->idiomas[$tag]->_($chave);
    }
}
