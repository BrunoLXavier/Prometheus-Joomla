# Registro de decisão de arquitetura (ADR) 0012: ajustes do desenho depois da prova de conceito

Data: 2026-12-03 · Situação: Aceito · Decidido por: Bruno Xavier

## Contexto

A prova de conceito (entrega 0) confirmou o desenho da especificação no Joomla 6.2.2 sem alterar o núcleo, mas mostrou pontos em que o núcleo não faz o que a especificação supunha. O relatório (`docs/migracao/prova-de-conceito.md`, seção "Mudanças propostas à especificação e à skill") listou 18 propostas; o Bruno decidiu todas em 03/12/2026, pelas recomendações, exceto a 18 (tamanho dos PRs, [ADR 0011](0011-tamanho-dos-prs.md)). Este registro guarda as que mudam a arquitetura ou as ferramentas; as que só corrigem a skill estão nela.

## Decisão

Número da proposta entre parênteses; o porquê de cada uma em uma linha.

1. **Classe-base na `lib_prometheus` para `$option` e `$view_list` (2).** O MVC do núcleo deduz a opção do namespace (`com_poc` em vez de `com_prometheus_poc`) e pluraliza em inglês; sem a declaração, o redirecionamento dá 404, e o contorno se repetiria 26 vezes.
2. **Fluxo de trabalho sem categoria por um trait comum na `lib_prometheus` (4 e 7).** O fluxo do núcleo supõe `catid` e o `com_content`: o trait dá o estágio inicial pelo fluxo padrão do contexto, chama `workflowBeforeSave()`/`workflowAfterSave()` no `save()`, troca os rótulos `COM_CONTENT_*` e tira `workflowstage_id` dos comandos de lote, porque a mudança de estágio em lote não passa pelo evento da transição e furaria as regras RN-71 a RN-73; o controlador da ficha recusa o lote com 403.
3. **Plugins da regra protegidos e aviso de saúde no painel (8).** Desligar `plg_workflow_prometheus` ou `plg_system_prometheusficha` desliga a regra das transições em silêncio; a marca `protected` impede desligá-los pelo Gerenciador de Extensões, mas a tela de Plugins não a confere, então um aviso de saúde no painel acusa se algum estiver desligado.
4. **Falha de um componente na ponte não derruba os outros nem abre a regra (9).** A ponte registra a falha do `bootComponent()` no log, omite a aba do componente com aviso e recusa a transição ("não foi possível conferir os requisitos de X"): a regra não se abre por falha.
5. **Classes dos eventos na `lib_prometheus` (10).** Na prova ficaram no `plg_system_prometheusficha`; desinstalado o plugin, a ficha quebraria. Na biblioteca ficam também as interfaces dos ouvintes e os contextos como constantes.
6. **CRUD simples no ciclo nativo; regra de negócio em caso de uso (16).** A gravação comum segue `AdminModel → Table`, com o bloqueio de edição exigido no `allowSave()` do controlador; regras de negócio e transições ficam em casos de uso. Reescrever o `save()` por entidade para passar toda escrita por caso de uso custaria muito sem ganho de regra. O Deptrac confere que regra de negócio não mora no modelo. Refina a decisão 7 do [ADR 0004](0004-decisoes-do-mapeamento-joomla.md).
7. **Padrão de código PSR-12 (1).** O pacote `joomla/coding-standards` só existe em alfa de 2020, é o padrão antigo e recusa nomes que o núcleo obriga (827 violações no primeiro componente); o núcleo 6.x segue PSR-12. Altera o "padrão do Joomla" do [ADR 0007](0007-ci-e-estrategia-de-testes.md).
8. **`php -l` de todo PHP no CI, antes do build do pacote (17).** Erro de compilação num plugin de sistema derruba a administração e a linha de comando do Joomla, e só se conserta trocando o arquivo no disco.
9. **Script do pacote grava os padrões das Opções, liga e protege os plugins e nunca aborta no `postflight` (6, 12).** O instalador não grava os padrões do `config.xml` (o fluxo nasce desligado) e cria plugins desligados; se o `postflight` aborta, o núcleo deixa a extensão registrada e impossível de desinstalar. A desinstalação não é caminho de produção: deixa linhas de fluxo e tabelas e apaga ativos.
10. **Idioma do dono nas telas do `com_workflow` (5).** O `com_workflow` traduz os títulos sem carregar o idioma da extensão dona; o `plg_system_prometheusficha` carrega o `.sys.ini` do componente quando `option=com_workflow&extension=com_prometheus_*`.
11. **Telas nativas no celular sem rolagem da página (13).** Cartão com rótulo em cada campo exige override do layout de cada lista nativa, a refazer a cada minor; cinco regras de CSS no filho do Atum bastam para nenhuma tela rolar na horizontal. Nas nativas, tabelas largas rolam por dentro e títulos longos levam reticência; cartões só nas listas próprias do Prometheus; override de lista nativa só onde o Bruno pedir. Detalha o mobile-first do [ADR 0010](0010-telas-temas-e-identidade.md).
12. **Menu "Prometheus" por preset (14).** O `com_menus` registra presets de componente; um `heading` por grupo (Base, Cadastros, Processo, Gestão, Portal, Apoio), com o módulo `mod_menu` criado e removido pelo script do pacote; separador como rótulo de grupo é frágil quando o grupo fica vazio. As Opções de cada componente ficam na barra do componente, porque o menu só mostra `com_config` ao superusuário.
13. **Medir a ponte com 26 componentes antes de otimizar (15).** Cada evento inicia todos os componentes ligados; a lista de ouvintes nos parâmetros da ponte só entra se a medição da entrega 1 mostrar custo.

## Alternativas descartadas

- Só o molde na skill, sem classe-base nem trait (2, 4): o mesmo contorno escrito 26 vezes, com 26 chances de esquecer o lote aberto.
- Só proteger os plugins, ou só avisar (8): a marca não vale na tela de Plugins, e o aviso sozinho deixa desligar.
- Toda escrita por caso de uso (16): reescrever o `save()` de cada entidade, perdendo o ciclo nativo (eventos de conteúdo, check-out, auditoria por plugin).
- Override de toda lista nativa para virar cartões (13): cópias de layouts do núcleo de 150 a 300 linhas cada, a conferir a cada minor, para o que o CSS já resolve.

## Consequências

- Mais fácil: cada componente herda da biblioteca o que o núcleo não faz; a regra das transições não abre por plugin desligado, componente com erro ou lote; nenhuma tela nativa rola na horizontal sem override.
- Mais difícil: a `lib_prometheus` cresce (classe-base, trait do fluxo, eventos) e passa a ser dependência de instalação de todo componente; o script do pacote ganha a semente das Opções, dos plugins e do menu, e remove o módulo do menu na desinstalação.
- A fazer na entrega 1: tarefas 1.1 (o `php -l` entrou no CI junto com este registro), 1.2 e 1.3 (biblioteca), 1.4 (script do pacote e menu), 1.11 (ponte e regra) e 1.12 (camada de CSS), como no plano; a skill `joomla-prometheus` já traz os moldes corrigidos.
