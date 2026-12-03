# Migração para o Joomla: skills e boas práticas

Levantamento de 01/12/2026. Primeiro passo da migração do Prometheus para o Joomla, decidida pelo Bruno em 01/12.

## 1. Resultado em uma linha

Não há skill oficial do Joomla nem do Anthropic. Há skills da comunidade boas para módulos, plugins, overrides e banco, e uma razoável para componentes. Recomendo lê-las, juntar o que presta numa skill própria versionada no repositório e completar com o manual oficial.

Resultado (01/12/2026): a skill própria está em `.claude/skills/joomla-prometheus/`; o que entrou e o que foi descartado de cada skill abaixo está em `fontes-e-descartes.md`, na mesma pasta. A seção 3 abaixo é o levantamento inicial; onde divergir da skill, vale a skill.

## 2. Skills encontradas

| Skill | Autor | Cobre | Versão do Joomla | Auditoria no skills.sh |
| --- | --- | --- | --- | --- |
| `joomla` | Joomla-Bible-Study | Componentes (administração e site), MVC, PSR-4, service providers, manifesto, migrações, idiomas | 5 e 6.1 | não consultada |
| `joomla-conventions` | zb-ss | Componentes e plugins, MVC, CSRF, checagem de permissão, formulários XML, idiomas | 4 e 5 (não cita o 6) | não consultada |
| `joomla-module-development` | nicolasflores9 | Módulos com PSR-4, injeção de dependência e manifesto | 5 e 6 | aprovada nas três |
| `joomla-plugin-development` | nicolasflores9 | Plugins com `SubscriberInterface` e eventos | 5 e 6 | aprovada; Snyk com alerta não lido |
| `joomla-template-overrides` | nicolasflores9 | Overrides de telas de componentes, módulos e plugins | 5 e 6 | aprovada; Socket com alerta não lido |
| `joomla-database-queries` | nicolasflores9 | Consultas, prepared statements, paginação, SQL injection | 5 e 6 | aprovada nas três |
| `joomla-custom-fields` | nicolasflores9 | Campos personalizados | não lido | não lido |
| `php-lsp` (plugin) | Anthropic (diretório oficial) | Servidor de linguagem PHP: erros e navegação no código | qualquer | oficial |

Limite do que verifiquei: li só a introdução de cada página (o resto fica atrás de "Show more"). A profundidade real de cada skill só se sabe lendo o SKILL.md inteiro.

Cuidado: skill de terceiro vira instrução para o agente. Por isso recomendo não instalar direto, e sim ler, filtrar e versionar uma skill própria (pergunta 4).

## 3. Boas práticas do Joomla que importam para o Prometheus

Fonte: manual oficial (manual.joomla.org) e o que sei do Joomla 5 e 6. Os itens marcados com (a conferir) são do meu conhecimento e ainda não foram checados página a página.

### Base comum a toda extensão
- Joomla 6.1 era tido como a versão atual neste levantamento; o mapeamento mostrou que o 6.2.0 saiu em 12/10/2026 e que só a minor atual recebe correções. O Prometheus segue a minor atual do Joomla 6 ([ADR 0004](../decisoes/0004-decisoes-do-mapeamento-joomla.md)). PHP 8.3 ou superior (a conferir).
- Código com namespace e PSR-4, declarado no manifesto; serviços registrados em `services/provider.php` (injeção de dependência).
- Tudo empacotado num pacote (`pkg_prometheus`) que instala componentes, módulos, plugins, template e idiomas de uma vez, com servidor de atualização próprio.
- Textos em arquivos de idioma `.ini` (pt-BR, en-GB, es-ES), nunca no código.
- CSS e JavaScript pelo Web Asset Manager (`joomla.asset.json`).
- Padrão de código PSR-12 no PHPCS, como o `ruleset.xml` do núcleo 6.x (o pacote `joomla/coding-standards` é o padrão antigo; ADR 0012), e análise estática com PHPStan.

### Componentes (o grosso do Prometheus)
- MVC com namespace, com parte de administração e parte do site.
- ACL: ações em `access.xml`, permissões em `config.xml`, verificação com `$user->authorise()` em todo controlador. Esconder botão não é controle, como hoje.
- Formulários em XML com filtros e validação; token CSRF em toda gravação.
- Bloqueio de edição: o check-out e check-in nativo das tabelas substitui o nosso.
- Banco só pelo `DatabaseDriver`, com parâmetros vinculados.

### Recursos nativos que substituem código nosso (a conferir um a um no mapeamento)
- Workflows (`com_workflow`): estágios e transições, candidato para o motor de status (RN-71 a RN-73).
- Agendador de tarefas (`com_scheduler`): candidato para o `tarefas:diarias`.
- Modelos de e-mail (`com_mails`): candidato para os modelos E-xx.
- Registro de ações (Action Logs): auditoria, mas sem valores de antes e depois; isso continua sob medida.
- Tours guiados: candidato para os tutoriais da wiki.
- Campos personalizados, usuários, grupos e níveis de acesso, idiomas.

### Plugins
- `SubscriberInterface` e `getSubscribedEvents()`; é aqui que entram regras transversais (auditoria com antes e depois, filtro da RN-18).

### Módulos e template
- Módulos para blocos de tela (painéis, alertas).
- Template filho do Cassiopeia (site e portal) e overrides do Atum (administração) com a identidade do Prometheus; nada de alterar o núcleo.

### Testes
- PHPUnit para unidade e Cypress (`joomla-cypress`) para o sistema, como o próprio projeto Joomla faz (a conferir).

## 4. Próximos passos sugeridos, um por conversa

1. ADR da migração e revisão do `AGENTS.md` e do `CLAUDE.md` (a pilha TypeScript, a Clean Architecture e os comandos `pnpm` deixam de valer).
2. Mapeamento do estado atual: cada componente e cada regra do Prometheus classificado como "nativo do Joomla", "extensão da comunidade" ou "desenvolver".
3. Instalação nova do Joomla no Docker da AL_XAVIER, ao lado da homologação atual.
4. Plano de desenvolvimento e instalação dos pacotes.

## Fontes

- [Manual do desenvolvedor do Joomla](https://manual.joomla.org/docs/)
- [Tutorial de componente](https://manual.joomla.org/docs/building-extensions/components/component-development-tutorial/)
- [Manifesto de instalação](https://manual.joomla.org/docs/building-extensions/install-update/installation/manifest/)
- [Segurança de extensões](https://raw.githubusercontent.com/joomla/Manual/a0912738de97dafb781fe3ca472bdb150d9dbeca/docs/building-extensions/security.md)
- [Boas práticas (docs.joomla.org)](https://docs.joomla.org/Development_Best_Practices/en)
- [Joomla 6.1 lançado](https://www.joomla.org/announcements/release-news/joomla-6-1-is-here.html)
- [Skill joomla (Joomla-Bible-Study)](https://skills.rest/skill/joomla)
- [Skill joomla-conventions](https://skill-web-8ek.pages.dev/skill/joomla-conventions)
- [Skills da coleção nicolasflores9](https://www.skills.sh/nicolasflores9/skills/joomla-module-development)

## 5. Decisões do Bruno (01/12/2026)

1. Joomla 6.1. Alterada pelo [ADR 0004](../decisoes/0004-decisoes-do-mapeamento-joomla.md): minor atual do Joomla 6 (6.2 em 01/12/2026).
2. Banco MySQL ou MariaDB.
3. O Prometheus atual fica na homologação como está, sem funcionalidade nova nem correção. O Bruno está coletando o feedback de dois membros da equipe sobre ele; as correções que saírem do feedback entram só no novo Prometheus em Joomla (no mapeamento).
4. Skills: ler as da comunidade e montar uma skill própria, versionada no repositório.
5. Onda 5 cancelada.
