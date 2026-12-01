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

## Campos personalizados (`com_fields`)

Não usar para dado de negócio do Prometheus: o valor fica em texto em `#__fields_values`, sem decimal, sem moeda, sem domínio com vigência e sem auditoria de antes e depois. Se a especificação de alguma capacidade pedir campos personalizados, o componente implementa `FieldsServiceInterface` na `Extension` (contextos e validação de seção), e a decisão vai antes ao Bruno.
