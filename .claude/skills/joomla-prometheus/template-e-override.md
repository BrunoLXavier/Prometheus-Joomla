# Template e override

Duas frentes (ADR 0004, decisão 2): a administração, com o Atum, para os internos; o site, com template filho do Cassiopeia, só para o portal. Nada se escreve nas pastas originais `administrator/templates/atum/` e `templates/cassiopeia/`: a atualização do Joomla as regrava.

## Template filho

O Atum e o Cassiopeia são herdáveis (`<inheritable>1</inheritable>` no `templateDetails.xml` da 6.2.2). O filho guarda só o que muda e herda o resto. É também a forma de levar overrides da administração dentro do pacote.

```xml
<?xml version="1.0" encoding="UTF-8"?>
<extension type="template" client="site" method="upgrade">
    <name>prometheus_portal</name>
    <version>0.1.0</version>
    <creationDate>2026-12</creationDate>
    <author>ISI SVP</author>
    <description>TPL_PROMETHEUS_PORTAL_XML_DESCRIPTION</description>
    <inheritable>0</inheritable>
    <parent>cassiopeia</parent>
    <files>
        <filename>templateDetails.xml</filename>
        <folder>html</folder>
        <folder>language</folder>
    </files>
    <media destination="templates/site/prometheus_portal" folder="media">
        <folder>css</folder>
        <folder>images</folder>
    </media>
</extension>
```

- Para a administração: `client="administrator"`, `<parent>atum</parent>` e mídia em `templates/administrator/<nome>`.
- Só a identidade institucional (cores, logo, fonte) e os overrides que a especificação pedir. Cores e logo da administração vêm primeiro das opções do próprio Atum (mapeamento: nativo); o filho entra para o que as opções não cobrem.
- CSS e JavaScript do template pelo `joomla.asset.json` do template; nada de `<link>` à mão.

### O que a 1.12 aprendeu no `tpl_prometheus_admin` (Joomla 6.2.2)

- O `joomla.asset.json` do filho fica na pasta do template (`administrator/templates/<filho>/`) e é lido depois do pai. O `index.php` do Atum só carrega o `template.user`: o filho redefine esse ativo para depender do seu CSS (`template.prometheus_admin`), que assim entra em toda tela, inclusive a de entrada.
- O padrão das opções do `<config>` só vira parâmetro do estilo na instalação, e só para campo filho direto do `<fieldset>` (`Installer::getParams()`): os fieldsets aninhados do Atum (logos) ficam de fora. Atualizar o template não muda os parâmetros do estilo que já existe.
- Nome do template: o Gerenciador de Templates traduz o `<name>` em maiúsculas, sem prefixo (`PROMETHEUS_ADMIN` no `.sys.ini`, como `ATUM`). O título do estilo criado pela CLI fica com a chave crua `JLIB_INSTALLER_DEFAULT_STYLE`: o script do pacote grava o título (`TemaDaAdministracao`).
- O pacote põe o filho como padrão da administração só na instalação que o criou (para não desfazer a escolha do Administrador) e, no `uninstall()`, devolve a administração ao Atum: o Joomla recusa desinstalar o template padrão, e o script do pacote roda antes das extensões saírem.
- As variáveis do Atum não têm o prefixo `bs-` (`--body-bg`, `--link-color`, `--header-bg`, `--sidebarwrapper-bg`, `--btn-primary-bg`…). O Atum escreve algumas num `<style>` a partir das opções; `html:root` vence o `:root` dele e o `[data-bs-theme=dark]`. O tema escuro do filho vai em `:root[data-bs-theme="dark"]`.
- A tela de entrada não tem `option` na URL nem a classe `com_login` no `body`: mire com `body:has(#content .login)`. O cabeçalho tem `d-flex` (com `!important`): para escondê-lo, `display: none !important`.
- O `searchtools.css` carrega depois do CSS do template: regra sobre os botões da busca precisa de mais especificidade (`html .js-stools-container-bar …`).

## Override de tela

Caminho no template filho:

| Saída original | Override |
| --- | --- |
| `components/com_x/tmpl/<visão>/<layout>.php` | `html/com_x/<visão>/<layout>.php` |
| `modules/mod_x/tmpl/<layout>.php` | `html/mod_x/<layout>.php` |
| `plugins/<grupo>/<elemento>/tmpl/<layout>.php` | `html/plg_<grupo>_<elemento>/<layout>.php` |
| `layouts/joomla/<grupo>/<arquivo>.php` | `html/layouts/joomla/<grupo>/<arquivo>.php` |
| `components/com_x/layouts/<id>.php` | `html/layouts/com_x/<id>.php` |

- O override parte da cópia do arquivo da versão instalada (Sistema › Templates › criar override faz a cópia certa). Mantenha a estrutura e mude o mínimo.
- Layout alternativo (escolhido no item de menu ou no módulo) tem nome próprio, sem sublinhado (`cartao.php`, não `cartao_novo.php`), porque o sublinhado separa sublayouts.
- O Joomla avisa no gerenciador de templates quando o original de um override muda numa atualização. A cada minor nova, revise esses avisos antes de dar o teste da minor por encerrado.
- No cabeçalho do override, uma linha de comentário com o porquê da mudança (não o quê).
- Overrides nativos do `tpl_prometheus_admin` (ADR 0015): `html/com_privacy/request/default.php` (contagem dos contatos antes do Excluir dados) e `html/mod_menu/default.php` (o item "Pedidos de privacidade" para quem tem `core.admin` só no `com_privacy`: o `CssMenu::preprocess()` o tira antes do layout, então o override o recoloca a partir do preset: o item entra cru, como o `MenusHelper::loadPreset()` o lê, sem o `preprocess()` do `CssMenu` (sem a conferência de componente ligado, de ACL e de idioma que ele faria), por isso o override confere o `core.admin` no `com_privacy` e o componente ligado por conta própria e é revisto a cada minor, junto com os avisos de override do gerenciador de templates). Cada um diz de qual versão foi copiado. O idioma do template só carrega na montagem do documento: o override de visão de componente carrega o `tpl_prometheus_admin` antes do `Text::_()`. Deptrac: a camada Override usa o serviço público dos componentes (`bootComponent()`), nunca as tabelas.
- Listas do núcleo com as datas no formato do Prometheus (RD-06, decisão 5B, tarefa 3.54), cópias da 6.2.2 em que só as datas mudam para `DataNaTela::comHora()`: `html/com_privacy/requests/default.php` ("Solicitado em"; a data que o `date.relative` mostra depois de quatro semanas leva `DataNaTela::formato()`), `html/com_users/users/default.php` ("Última visita" e "Registrado em") e `html/com_scheduler/tasks/default.php` com `default_linha.php` ("Última execução", "Próxima execução" e "em execução desde"; o original passa de 300 linhas, e o laço das linhas vai pelo `loadTemplate('linha')`, que não vê as variáveis locais de quem chama). Três diferenças além das datas: o tipo do pedido sai pela chave inteira (o `verificar-idiomas` não confere chave montada), o campo oculto da ordem das tarefas é `type="hidden"` (o `verificar-telas` recusa o `text`, e o `draggable.js` o lê pelo `name`) e as linhas longas ficam como no original, com `phpcs:disable Generic.Files.LineLength`. A cada versão do Joomla, o rastreador de overrides (Sistema › Templates › Administrador) aponta os originais que mudaram: compare com `diff` o original novo com cada override (o `default_linha.php` é o laço `foreach` do original).

### Peças comuns do padrão de telas (ADR 0016 e 0018, tarefa 3.1)

- Overrides de layout do núcleo no `tpl_prometheus_admin`, copiados da 6.2.2: `joomla/form/renderlabel.php` e `joomla/searchtools/grid/sort.php` (põem o ⓘ, `Dica::html()` da biblioteca, quando existe a chave `<RÓTULO>_DICA`) e `joomla/system/message.php`, o gancho de toda página, inclusive `tmpl=component`: o `HtmlDocument` renderiza a mensagem antes do `<head>`, então é ali que os scripts das telas (`template.prometheus_admin.*`) são ligados e os textos vão para o `Joomla.Text` (`Text::script`).
- O `verificar-telas` só aceita nos layouts as classes do Atum e do Bootstrap: as peças novas se marcam por atributos `data-prometheus-*`, e o CSS (`media/css/telas.css` e `media/css/janela-e-listas.css`, cada um abaixo de 300 linhas) e os scripts (`media/js/`) miram esses atributos.
- Cabeçalho de coluna que não ordena: `Dica::coluna('CHAVE')` (o título num `<span>`, que o `table.columns` lê como nome da coluna). O seletor nativo de colunas (`useScript('table.columns')`) só roda acima de 992 px e tira o `d-md-table-cell` das células: o `janela-e-listas.css` devolve `display: table-cell` às células das listas em cartões.
- Referência a outro registro: `Referencia::link([...])`, que renderiza `prometheus.registro.link` da biblioteca (parâmetros `nome`, `opcao`, `ficha`, `id`, `janela`, `pagina`). Na lista, a consulta `view=leitura&ficha=<ficha>&id=<id>` como página (título e Voltar, sem check-out: nunca `task=<ficha>.edit`, que bloquearia o registro só para consultá-lo); de dentro de uma ficha (`'janela' => true`), a mesma consulta com `&tmpl=component` no `joomla-dialog` (pelo `joomla.dialog-autocreate`). "Abrir como página" só aparece com `pagina`, o endereço que sai da ficha de origem liberando o bloqueio dela. A visão `leitura` de cada componente estende `VisaoDeLeitura` da biblioteca (constantes `OPCAO`, `FICHAS` e `CAMPO_DO_NOME`, o campo do título) e passa o id ao `getForm()`, porque há fichas que montam o formulário conforme o registro seja novo (a Sigla da empresa). Filtro de lista com `_DICA`: o override de `joomla/searchtools/default/filters.php` põe o ⓘ visível ao lado do campo e o rótulo escondido sem ele.
- `joomla-dialog`: o núcleo guarda o link que abriu a janela em `JoomlaDialogTrigger`; o evento `close` do `<dialog>` chega numa tarefa à parte, depois do `close()`, por isso o `janela.js` conta as trocas entre modal e não modal em vez de usar uma marca que volta a falso logo depois.
- Rolagem única (ADR 0018): `html { overflow-y: scroll; scrollbar-gutter: stable; }` no `telas.css`; nada de altura fixa com rolagem dentro de tabela, bloco ou lista.
- Campo de relação (`RelacaoField`, RI-49): "Consultar" e "Novo" ficam acima do campo, à direita do rótulo, em todo o sistema (decisão 7A do Bruno de 14/12/2026); nenhum campo de relação põe os botões ao lado da caixa ou abaixo dela.
- Subformulário com ⓘ: a linha clonada pelo `joomla-field-subform` repete o `id` do resumo do modelo; o `dica.js` o troca no evento `subform-row-add` e aponta o `aria-describedby` da linha para o resumo dela.

## Layout reutilizável (`LayoutHelper`)

```php
use Joomla\CMS\Layout\LayoutHelper;

echo LayoutHelper::render('prometheus.ficha.resumo', ['registro' => $registro]);
```

- Identificador com pontos vira caminho: `prometheus.ficha.resumo` → `layouts/prometheus/ficha/resumo.php` do componente ou do template.
- Dentro do layout, os dados chegam em `$displayData`.
- `HTMLHelper`, `Route`, `Text`, `LayoutHelper` e `Uri` sempre pelo nome com namespace; os apelidos `JHtml`, `JRoute`, `JText`, `JLayoutHelper` e `JUri` só existem com o plugin de compatibilidade, desligado em instalação nova.

## Segurança na saída

- Escape tudo que vem de dado: `$this->escape($v)` em visão de componente, `htmlspecialchars($v, ENT_QUOTES, 'UTF-8')` em layout e módulo. HTML editado em campo de editor só sai depois do filtro de texto do Joomla, nunca cru.
- Atributo e URL também se escapam; URL interna sai de `Route::_()`.
- Override e layout do site passam pelo filtro da RN-18 como a visão original ([regras-sensiveis.md](regras-sensiveis.md)): o override não pode buscar dado por conta própria.
- Nada de texto fixo em override: chave de idioma no `.ini` do template filho, com o prefixo `TPL_<NOME>_`.
- **Layout da aba da ficha** que um componente devolve a outro pelo `onPrometheusAbasDaFicha`: quem recebe insere o HTML como veio, então o layout da extensão dona escapa tudo (`htmlspecialchars`, `Text::_()` de chave fixa, cast para `int`, URL por `Route::_()`) e não confia em dado do registro ([regras-sensiveis.md](regras-sensiveis.md)).

## Celular nas telas nativas (ADR 0010 e ADR 0012)

Regra: **nenhuma tela rola na horizontal** a 360 px. Nas telas nativas, a camada de CSS do `tpl_prometheus_admin` faz as tabelas largas rolarem por dentro e põe reticência nos títulos longos; o Atum já recolhe a barra de ferramentas num botão, abre o menu lateral pelo rodapé e põe formulários e abas em uma coluna. Medida na prova de conceito (`docs/migracao/prova-de-conceito.md`, tarefa 0.5): com estas regras, as 12 telas nativas que rolavam deixaram de rolar.

```css
.header-title { min-width: 0; }
.header-title > .d-flex, .header-title .container-title { min-width: 0; overflow: hidden; }
.header-title .page-title { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
#content table.table { display: block; position: relative; max-width: 100%; overflow-x: auto; }
#content table.table td a { overflow-wrap: anywhere; }
```

- O `position: relative` na tabela é necessário: o texto oculto dos botões de ordenação (`visually-hidden`, posição absoluta) escapa da tabela e alarga a página.
- Duas regras além das cinco da prova, achadas na 1.12: `.container-main { min-width: 0; }` (item flexível que não encolhia; Usuários e Idiomas instalados rolavam a 1366 px) e, abaixo de 768 px, `.card-columns { grid-template-columns: minmax(0, 1fr); }` (o painel rolava a 360 px, também no Atum puro).
- A lista de cartões das listas próprias (abaixo de 768 px) mira as linhas `tr.d-block.d-md-table-row` e os rótulos `span.d-md-none.fw-bold` dos nossos layouts: o rótulo vem do `.ini`, o CSS só arruma.
- **Cartões só nas listas próprias do Prometheus**, em layout nosso, com o rótulo de cada campo vindo do `.ini`. Cartão só com CSS numa lista nativa perde o cabeçalho da coluna, e pôr o rótulo no CSS seria texto de interface fora dos `.ini`.
- **Override de lista nativa só onde o Bruno pedir** (Usuários fica sem override, decisão 3A da entrega 1: grupos e e-mail, que o Atum esconde abaixo de 768 px, ficam na tabela que rola por dentro). Cada override é uma cópia de layout do núcleo a conferir a cada minor.
- A cada minor nova, conferir a 360 px as telas medidas na prova (`document.documentElement.scrollWidth > clientWidth` acusa a rolagem). Com `debug` ligado, a barra de depuração cobre o botão do menu no rodapé.

## Campos personalizados (`com_fields`)

Não usar para dado de negócio do Prometheus: o valor fica em texto em `#__fields_values`, sem decimal, sem moeda, sem domínio com vigência e sem auditoria de antes e depois. Se a especificação de alguma capacidade pedir campos personalizados, o componente implementa `FieldsServiceInterface` na `Extension` (contextos e validação de seção), e a decisão vai antes ao Bruno.
