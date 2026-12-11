<?php

// Arquivo de configuração: declara funções e devolve a configuração.
// phpcs:disable PSR1.Files.SideEffects

/**
 * Regra de dependência (AGENTS.md, seção 6; ADR 0005; RQ-MAN-07), conferida pelo Deptrac:
 * vendor/bin/deptrac analyse --config-file=deptrac.php --fail-on-uncovered
 *
 * Em PHP, e não em YAML, para montar as camadas de cada extensão a partir dos manifestos de extensoes/: cada
 * componente novo entra sozinho, com as mesmas regras, e "componente → classe interna de outro" fica conferido sem
 * repetir à mão as camadas de cada um dos componentes.
 *
 * Camadas de cada componente: Dominio, Aplicacao, Infraestrutura, Model, Table, Controller, View, Dispatcher (o
 * despachante do Joomla, que confere o acesso ao componente) e Extension (o serviço público, que bootComponent()
 * devolve). Classe do componente fora delas cai na camada "<ext>/ForaDasCamadas",
 * que não pode usar nem ser usada por nada: camada nova se decide aqui, com a regra dela. Classe usada que não está em
 * camada nenhuma faz o CI falhar (--fail-on-uncovered).
 *
 * Arquivo sem classe também entra em camada, pelo caminho: "<ext>/Tela" (tmpl/ e layouts/, com as regras da View),
 * "<ext>/Arranque" (services/provider.php, que monta o componente ou o plugin), "Instalador" (script.php, só o
 * Joomla) e "Override" (html/ dos templates: o Joomla, a biblioteca e os serviços públicos dos componentes, como a
 * contagem dos contatos no pedido de privacidade, ADR 0015). Outro arquivo PHP de extensoes/ fora de src/ cai em
 * "ArquivoForaDasCamadas", que não usa nada.
 */

declare(strict_types=1);

use Deptrac\Deptrac\Contract\Config\Collector\BoolConfig;
use Deptrac\Deptrac\Contract\Config\Collector\ClassNameRegexConfig;
use Deptrac\Deptrac\Contract\Config\Collector\DirectoryConfig;
use Deptrac\Deptrac\Contract\Config\DeptracConfig;
use Deptrac\Deptrac\Contract\Config\EmitterType;
use Deptrac\Deptrac\Contract\Config\Layer;
use Deptrac\Deptrac\Contract\Config\Ruleset;

/**
 * O que cada camada do componente pode usar, além dela mesma. "proprio:X" é a camada X do mesmo componente;
 * "joomla" é o núcleo do Joomla, o PSR e a biblioteca (menos os eventos); "servicos" são as camadas Extension dos
 * componentes; "eventos" são as classes dos eventos entre componentes, na biblioteca (Prometheus\Biblioteca\Evento).
 * Dominio → só a biblioteca pura (valores comuns, como Dinheiro); Aplicacao → Dominio e biblioteca pura;
 * Model e Table nunca → Dominio nem Aplicacao; nenhum componente → Table, Model ou Infraestrutura de outro.
 * Infraestrutura → eventos: o adaptador que pergunta aos outros componentes (VerificadorDeDependencias) dispara
 * o evento.
 */
const PERMITIDO = [
    'Dominio'        => ['BibliotecaPura'],
    'Aplicacao'      => ['proprio:Dominio', 'BibliotecaPura'],
    'Infraestrutura' => ['proprio:Dominio', 'proprio:Aplicacao', 'proprio:Extension', 'joomla', 'servicos', 'eventos'],
    'Table'          => ['proprio:Extension', 'joomla'],
    'Model'          => ['proprio:Table', 'proprio:Extension', 'joomla', 'servicos'],
    'View'           => ['proprio:Model', 'proprio:Extension', 'joomla', 'servicos', 'eventos'],
    'Controller'     => [
        'proprio:Dominio', 'proprio:Aplicacao', 'proprio:Model', 'proprio:Table', 'proprio:Extension',
        'joomla', 'servicos',
    ],
    'Dispatcher'     => ['proprio:Extension', 'joomla', 'servicos'],
    'Extension'      => [
        'proprio:Dominio', 'proprio:Aplicacao', 'proprio:Infraestrutura', 'proprio:Model', 'proprio:Table',
        'proprio:Controller', 'proprio:View', 'joomla', 'servicos', 'eventos',
    ],
    'Tela'           => ['proprio:View', 'proprio:Model', 'proprio:Extension', 'joomla', 'servicos', 'eventos'],
    'Arranque'       => [
        'proprio:Dominio', 'proprio:Aplicacao', 'proprio:Infraestrutura', 'proprio:Model', 'proprio:Table',
        'proprio:Controller', 'proprio:View', 'proprio:Extension', 'joomla', 'servicos', 'eventos',
    ],
];

/** Camadas de arquivo sem classe, pelo caminho dentro da pasta do componente. */
const CAMADAS_DE_ARQUIVO = [
    'Tela'     => '/(?:administrator|site)/(?:tmpl|layouts)/',
    'Arranque' => '/(?:administrator|site|api)/services/',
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
 * Camada pelo caminho do arquivo; o Deptrac põe a expressão entre "#...#i". Como create() dobra as barras
 * invertidas, o caminho não leva nenhuma: ponto literal se escreve [.].
 */
function camadaDeArquivo(string $nome, string $caminho): Layer
{
    return Layer::withName($nome)->collectors(DirectoryConfig::create($caminho));
}

/**
 * @return  array<string, string>  Namespace de cada extensão do tipo (com, plg), lido do <namespace> do manifesto.
 *
 * @throws  RuntimeException  Pasta do tipo sem manifesto com <namespace>: as classes dela ficariam sem camada.
 */
function namespaces(string $tipo): array
{
    $lista = [];

    foreach (glob(__DIR__ . '/extensoes/' . $tipo . '_*', GLOB_ONLYDIR) ?: [] as $pasta) {
        foreach (glob($pasta . '/*.xml') ?: [] as $manifesto) {
            $xml = simplexml_load_file($manifesto);

            if ($xml !== false && $xml->getName() === 'extension' && trim((string) $xml->namespace) !== '') {
                $lista[basename($pasta)] = trim((string) $xml->namespace);
            }
        }

        if (!isset($lista[basename($pasta)])) {
            throw new RuntimeException(sprintf(
                'deptrac.php: extensoes/%s não tem manifesto (<extension>) com <namespace>; sem ele as classes da '
                . 'extensão ficam fora das camadas. Declare <namespace path="src">Prometheus\\...</namespace>.',
                basename($pasta)
            ));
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
    $tipos          = implode('|', array_keys(array_diff_key(PERMITIDO, CAMADAS_DE_ARQUIVO)));
    $componentes    = [];
    // Módulo e o que mais vier fora de componente, plugin e biblioteca: sem camada ainda, não usa nada.
    $foraDasCamadas = [camada('ForaDasCamadas', '#^Prometheus\\\\(?!Component\\\\|Plugin\\\\|Biblioteca\\\\)#')];

    foreach (namespaces('com') as $extensao => $namespace) {
        foreach (array_keys(PERMITIDO) as $tipo) {
            $componentes[$extensao][$tipo] = isset(CAMADAS_DE_ARQUIVO[$tipo])
                ? camadaDeArquivo($extensao . '/' . $tipo, '/extensoes/' . $extensao . CAMADAS_DE_ARQUIVO[$tipo])
                : camada($extensao . '/' . $tipo, regex($namespace, '(?:Administrator|Site|Api)\\\\' . $tipo . '\\\\'));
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

/**
 * Arranque dos plugins, instaladores e o resto dos arquivos sem classe.
 *
 * @param   array<string, Layer>        $plugins  Camada de cada plugin.
 * @param   array<string, list<Layer>>  $grupos   Camadas comuns, pelo nome usado em PERMITIDO.
 *
 * @return  array{0: list<Layer>, 1: list<Ruleset>}
 */
function camadasDosArquivos(array $plugins, array $grupos): array
{
    $instalador = camadaDeArquivo('Instalador', '/extensoes/[^/]+/script[.]php$');
    $override   = camadaDeArquivo('Override', '/extensoes/tpl_[^/]+/html/');
    $fora       = Layer::withName('ArquivoForaDasCamadas')->collectors(
        BoolConfig::create()
            ->must(DirectoryConfig::create('/extensoes/.*[.]php$'))
            ->mustNot(DirectoryConfig::create('/(?:src|tmpl|layouts|services)/|/tpl_[^/]+/html/|/script[.]php$'))
    );
    $camadas = [$instalador, $override, $fora];
    $regras  = [
        Ruleset::forLayer($instalador)->accesses(...$grupos['joomla']),
        Ruleset::forLayer($override)->accesses(...$grupos['joomla'], ...$grupos['servicos']),
    ];

    foreach ($plugins as $extensao => $plugin) {
        $arranque = camadaDeArquivo($extensao . '/Arranque', '/extensoes/' . $extensao . '/services/');
        $camadas[] = $arranque;
        $regras[]  = Ruleset::forLayer($arranque)->accesses($plugin, ...$grupos['joomla'], ...$grupos['eventos']);
    }

    return [$camadas, $regras];
}

return static function (DeptracConfig $config): void {
    // Eventos da ponte entre componentes: estendem o evento do Joomla, então ficam fora da biblioteca pura.
    $pura      = camada('BibliotecaPura', '#^Prometheus\\\\Biblioteca\\\\(?!Joomla\\\\|Evento\\\\)#');
    $eventos   = camada('BibliotecaEvento', '#^Prometheus\\\\Biblioteca\\\\Evento\\\\#');
    $bibJoomla = camada('BibliotecaJoomla', '#^Prometheus\\\\Biblioteca\\\\Joomla\\\\#');
    $joomla    = [camada('Joomla', '#^Joomla\\\\#'), camada('Psr', '#^Psr\\\\#'), $pura, $bibJoomla];
    $rulesets  = [
        Ruleset::forLayer($bibJoomla)->accesses(...array_slice($joomla, 0, 3)),
        Ruleset::forLayer($eventos)->accesses(...array_slice($joomla, 0, 3)),
    ];
    $plugins   = [];

    foreach (namespaces('plg') as $extensao => $namespace) {
        $plugins[$extensao] = camada($extensao, regex($namespace, ''));
    }

    [$componentes, $foraDasCamadas] = camadasDosComponentes();
    $servicos                       = array_column($componentes, 'Extension');
    $grupos                         = [
        'joomla'         => $joomla,
        'BibliotecaPura' => [$pura],
        'servicos'       => $servicos,
        'eventos'        => [$eventos],
    ];

    foreach ($componentes as $camadas) {
        array_push($rulesets, ...regrasDoComponente($camadas, $grupos));
    }

    foreach ($plugins as $camada) {
        $rulesets[] = Ruleset::forLayer($camada)->accesses($eventos, ...$joomla, ...$servicos);
    }

    [$arquivos, $regrasDosArquivos] = camadasDosArquivos($plugins, $grupos);
    array_push($rulesets, ...$regrasDosArquivos);

    $config
        // Só o código que vai no pacote: os testes (testes/) usam o domínio e os casos de uso de fora, pelos dublês
        // das portas, e não são camada de nenhuma extensão.
        ->paths('extensoes')
        // FILE_TOKEN: também o código fora de classe (tmpl, layouts, provider, script), que o padrão não analisa.
        ->analysers(EmitterType::CLASS_TOKEN, EmitterType::FUNCTION_TOKEN, EmitterType::FILE_TOKEN)
        ->layers(...$joomla, ...array_merge([], ...array_map('array_values', array_values($componentes))))
        ->layers($eventos, ...array_values($plugins), ...$foraDasCamadas, ...$arquivos)
        ->rulesets(...$rulesets);
};
