<?php

// Arquivo de configuração: declara funções e devolve a configuração.
// phpcs:disable PSR1.Files.SideEffects

/**
 * Regra de dependência (AGENTS.md, seção 6; ADR 0005; RQ-MAN-07), conferida pelo Deptrac:
 * vendor/bin/deptrac analyse --config-file=deptrac.php --fail-on-uncovered
 *
 * Em PHP, e não em YAML, para montar as camadas de cada extensão a partir dos manifestos de extensoes/: cada
 * componente novo entra sozinho, com as mesmas regras, e "componente → classe interna de outro" fica conferido sem
 * repetir à mão as oito camadas de cada um dos componentes.
 *
 * Camadas de cada componente: Dominio, Aplicacao, Infraestrutura, Model, Table, Controller, View e Extension (o
 * serviço público, que bootComponent() devolve). Classe do componente fora delas cai na camada "<ext>/ForaDasCamadas",
 * que não pode usar nem ser usada por nada: camada nova se decide aqui, com a regra dela. Classe usada que não está em
 * camada nenhuma faz o CI falhar (--fail-on-uncovered).
 */

declare(strict_types=1);

use Deptrac\Deptrac\Contract\Config\Collector\ClassNameRegexConfig;
use Deptrac\Deptrac\Contract\Config\DeptracConfig;
use Deptrac\Deptrac\Contract\Config\Layer;
use Deptrac\Deptrac\Contract\Config\Ruleset;

/**
 * O que cada camada do componente pode usar, além dela mesma. "proprio:X" é a camada X do mesmo componente;
 * "joomla" é o núcleo do Joomla, o PSR e toda a biblioteca; "servicos" são as camadas Extension dos componentes.
 * Dominio → só a biblioteca pura (valores comuns, como Dinheiro); Aplicacao → Dominio e biblioteca pura;
 * Model e Table nunca → Dominio nem Aplicacao; nenhum componente → Table, Model ou Infraestrutura de outro.
 */
const PERMITIDO = [
    'Dominio'        => ['BibliotecaPura'],
    'Aplicacao'      => ['proprio:Dominio', 'BibliotecaPura'],
    'Infraestrutura' => ['proprio:Dominio', 'proprio:Aplicacao', 'proprio:Extension', 'joomla', 'servicos'],
    'Table'          => ['proprio:Extension', 'joomla'],
    'Model'          => ['proprio:Table', 'proprio:Extension', 'joomla', 'servicos'],
    'View'           => ['proprio:Model', 'proprio:Extension', 'joomla', 'servicos', 'eventos'],
    'Controller'     => [
        'proprio:Dominio', 'proprio:Aplicacao', 'proprio:Model', 'proprio:Table', 'proprio:Extension',
        'joomla', 'servicos',
    ],
    'Extension'      => [
        'proprio:Dominio', 'proprio:Aplicacao', 'proprio:Infraestrutura', 'proprio:Model', 'proprio:Table',
        'proprio:Controller', 'proprio:View', 'joomla', 'servicos', 'eventos',
    ],
];

/**
 * ClassNameRegexConfig::create() dobra cada barra invertida, para o formato que o Deptrac relê; a expressão vai com
 * as barras pela metade para chegar ao Deptrac como foi escrita.
 */
function camada(string $nome, string $regex): Layer
{
    return Layer::withName($nome)->collectors(ClassNameRegexConfig::create(str_replace('\\\\', '\\', $regex)));
}

/**
 * @return  array<string, string>  Namespace de cada extensão do tipo (com, plg), lido do <namespace> do manifesto.
 */
function namespaces(string $tipo): array
{
    $lista = [];

    foreach (glob(__DIR__ . '/extensoes/' . $tipo . '_*/*.xml') ?: [] as $manifesto) {
        $xml = simplexml_load_file($manifesto);

        if ($xml !== false && $xml->getName() === 'extension' && isset($xml->namespace)) {
            $lista[basename(dirname($manifesto))] = trim((string) $xml->namespace);
        }
    }

    return $lista;
}

function regex(string $namespace, string $resto): string
{
    return '#^' . preg_quote($namespace . '\\', '#') . $resto . '#';
}

/**
 * @return  array{0: array<string, array<string, Layer>>, 1: list<Layer>}  Camadas de cada componente, por tipo, e as
 *          camadas "fora das camadas" (uma por componente e uma para o resto do Prometheus).
 */
function camadasDosComponentes(): array
{
    $tipos          = implode('|', array_keys(PERMITIDO));
    $componentes    = [];
    // Módulo e o que mais vier fora de componente, plugin e biblioteca: sem camada ainda, não usa nada.
    $foraDasCamadas = [camada('ForaDasCamadas', '#^Prometheus\\\\(?!Component\\\\|Plugin\\\\|Biblioteca\\\\)#')];

    foreach (namespaces('com') as $extensao => $namespace) {
        foreach (array_keys(PERMITIDO) as $tipo) {
            $regex                         = regex($namespace, '(?:Administrator|Site|Api)\\\\' . $tipo . '\\\\');
            $componentes[$extensao][$tipo] = camada($extensao . '/' . $tipo, $regex);
        }

        $resto            = regex($namespace, '(?!(?:Administrator|Site|Api)\\\\(?:' . $tipos . ')\\\\)');
        $foraDasCamadas[] = camada($extensao . '/ForaDasCamadas', $resto);
    }

    return [$componentes, $foraDasCamadas];
}

/**
 * @param   array<string, Layer>        $camadas  Camadas do componente, por tipo.
 * @param   array<string, list<Layer>>  $grupos   Camadas comuns, pelo nome usado em PERMITIDO.
 *
 * @return  list<Ruleset>
 */
function regrasDoComponente(array $camadas, array $grupos): array
{
    $regras = [];

    foreach ($camadas as $tipo => $camada) {
        $alvos = [];

        foreach (PERMITIDO[$tipo] as $item) {
            $proprio = str_starts_with($item, 'proprio:') ? substr($item, \strlen('proprio:')) : null;
            $alvos[] = $proprio !== null ? [$camadas[$proprio]] : $grupos[$item];
        }

        $regras[] = Ruleset::forLayer($camada)->accesses(...array_merge([], ...$alvos));
    }

    return $regras;
}

return static function (DeptracConfig $config): void {
    $pura      = camada('BibliotecaPura', '#^Prometheus\\\\Biblioteca\\\\(?!Joomla\\\\)#');
    $bibJoomla = camada('BibliotecaJoomla', '#^Prometheus\\\\Biblioteca\\\\Joomla\\\\#');
    $joomla    = [camada('Joomla', '#^Joomla\\\\#'), camada('Psr', '#^Psr\\\\#'), $pura, $bibJoomla];
    $rulesets  = [Ruleset::forLayer($bibJoomla)->accesses(...array_slice($joomla, 0, 3))];
    $plugins   = [];
    $eventos   = [];

    foreach (namespaces('plg') as $extensao => $namespace) {
        // Eventos da ponte entre componentes, públicos. Exceção até a tarefa 1.2, que os leva para a biblioteca.
        $eventos[$extensao] = camada($extensao . '/Evento', regex($namespace, 'Evento\\\\'));
        $plugins[$extensao] = camada($extensao, regex($namespace, '(?!Evento\\\\)'));
    }

    [$componentes, $foraDasCamadas] = camadasDosComponentes();
    $servicos                       = array_column($componentes, 'Extension');
    $grupos                         = [
        'joomla'         => $joomla,
        'BibliotecaPura' => [$pura],
        'servicos'       => $servicos,
        'eventos'        => array_values($eventos),
    ];

    foreach ($componentes as $camadas) {
        array_push($rulesets, ...regrasDoComponente($camadas, $grupos));
    }

    foreach ($plugins as $extensao => $camada) {
        $rulesets[] = Ruleset::forLayer($camada)->accesses(...$joomla, ...$servicos, ...array_values($eventos));
        $rulesets[] = Ruleset::forLayer($eventos[$extensao])->accesses(...$joomla, ...array_values($eventos));
    }

    $config
        ->paths('extensoes')
        ->layers(...$joomla, ...array_merge([], ...array_map('array_values', array_values($componentes))))
        ->layers(...array_values($plugins), ...array_values($eventos), ...$foraDasCamadas)
        ->rulesets(...$rulesets);
};
