# Entrega 1, a Base: plano

Data: 2026-12-03 · Especificação: `docs/especificacoes/2026-12-03-entrega-1-base.md` · Situação: aprovado (Bruno, 03/12/2026)

> **Para agentes:** execute com `superpowers:subagent-driven-development`, como o plano de desenvolvimento já prevê (cada tarefa em contexto novo, um PR por componente ou tarefa, sem teto de linhas, commits legíveis; ADR 0011). Use a skill `joomla-prometheus` em todo código Joomla e `verification-before-completion` antes de dizer pronto. **Testes automatizados não entram nos PRs das tarefas 1.1 a 1.12** (AGENTS.md, seção 9): a conferência de cada tarefa é feita pelos checks e num Joomla descartável no contêiner (AGENTS.md, seção 15); os testes vêm no PR da tarefa 1.13, depois da verificação do Bruno. Os passos usam caixas (`- [ ]`).

**Objetivo:** entregar a Base do `pkg_prometheus` (biblioteca, quatro componentes, plugins transversais, pacote com semente, menu e tema da administração), instalada na AL_XAVIER e verificada pelo Bruno.

**Arquitetura:** a biblioteca concentra valores, portas e adaptadores comuns e a base do MVC; cada componente da Base segue o molde da prova (`com_prometheus_poc`), com CRUD no ciclo nativo `AdminModel → Table` e regra em caso de uso; plugins para o que o Joomla resolve por evento; o pacote semeia grupos, ACL, parâmetros, moedas, termos e o menu.

**Pilha:** Joomla 6.2, PHP 8.4, MariaDB 11.8; Composer só para ferramentas; GitHub Actions nos runners gratuitos.

## Restrições globais

As do plano de desenvolvimento (`docs/planos/2026-12-02-plano-de-desenvolvimento-joomla.md`, "Restrições globais"), mais:

- Namespace da biblioteca `Prometheus\Biblioteca`; componente `Prometheus\Component\<Capacidade>`; plugin `Prometheus\Plugin\<Grupo>\<Função>`.
- Tabelas com prefixo `#__prometheus_<capacidade>_<entidade>`; datas `DATETIME` em UTC (decisão 4 da especificação); dinheiro `DECIMAL(20,4)` mais `CHAR(3)` da moeda; cotação `DECIMAL(20,8)`.
- Toda tabela de negócio tem `situacao` (`ativo`/`inativo`), `motivo_inativacao`, `checked_out`, `checked_out_time`, `created`, `created_by`, `modified`, `modified_by`; nenhuma tem `state` de Lixeira.
- Ações de ACL próprias com prefixo `prometheus.` no `access.xml` (`prometheus.inativar`, `prometheus.reativar`, `prometheus.excluir_definitivo`, e as de cada componente).
- Toda tarefa entrega também `sql/updates/mysql/1.0.0.sql` (vazio quando não há mudança) e os três `.ini` e `.sys.ini`.

## Pontos de atenção

Situações que a especificação implica e que podem passar despercebidas; a tarefa dona confere cada uma na verificação:

1. **Gravar com o bloqueio vencido e o registro alterado por outro** (tarefa 1.8): recusa com os valores atuais na tela e o que foi digitado preservado; nunca grava por cima.
2. **Valor de domínio usado e depois inativado** (tarefa 1.5): o registro que já o usa continua mostrando o rótulo, com a marca "inativo", e a edição desse registro não o oferece mais na lista.
3. **Atualização do pacote com dados** (tarefa 1.4): instalar 1.0.1 sobre 1.0.0 não duplica grupo, módulo de menu, semente nem padrão das Opções que o Administrador mudou.
4. **Usuário sem permissão digitando a URL** (tarefa 1.4): tarefa e tela recusam com 403, também para `task=` de inativar, reativar e excluir.
5. **Texto de usuário na auditoria e nos rótulos** (tarefas 1.3 e 1.7): motivo, rótulo e valores antigos aparecem escapados (sem HTML executável) na trilha e no detalhe.

---

## Estrutura de arquivos

| Pasta | Responsabilidade |
| --- | --- |
| `extensoes/lib_prometheus/src/Valor/` | `Dinheiro`, `Moeda`, `Cotacao`, `Situacao`, `Motivo` (PHP puro) |
| `extensoes/lib_prometheus/src/Parametro/` | `Parametro`, `Vigencia`, porta `RepositorioDeParametros` |
| `extensoes/lib_prometheus/src/Dominio/` | `ValorDeDominio`, porta `RepositorioDeDominios` |
| `extensoes/lib_prometheus/src/Relogio/` | porta `Relogio`, `RelogioDoSistema` |
| `extensoes/lib_prometheus/src/Auditoria/`, `Bloqueio/`, `Inativacao/`, `ExclusaoDefinitiva/`, `FiltroDaEmpresa/` | portas e casos de uso comuns |
| `extensoes/lib_prometheus/src/Joomla/` | adaptadores Joomla das portas, campos de formulário, classe-base do MVC, trait do fluxo, leitura do `config.xml` |
| `extensoes/lib_prometheus/src/Evento/` | eventos próprios, resultados, interfaces dos ouvintes, contextos (vindos do `plg_system_prometheusficha` da prova) |
| `extensoes/com_prometheus_<x>/` | componentes da Base, no molde do `com_prometheus_poc` |
| `extensoes/plg_*`, `extensoes/tpl_prometheus_admin/` | plugins e tema |
| `ferramentas/` | checks do CI |

`com_prometheus_poc` e `com_prometheus_pocsatelite` saíram do pacote na tarefa 1.4: a atualização para o 1.0.0 os desinstala de quem ainda os tem (a tabela de itens da prova fica). O código fica no repositório, fora do pacote (`FORA_DO_PACOTE` em `ferramentas/montar-pacote.sh`), como molde dos componentes da Base, e sai quando nenhuma tarefa o usar mais.

## Implementação

### Tarefa 1.1: CI completo

**Arquivos:** `.github/workflows/ci.yml`, `composer.json`, `phpstan.neon`, `ferramentas/phpstan-constantes.php`, `deptrac.php`, `phpmd.xml`, `ferramentas/verificar-linhas.php`, `ferramentas/verificar-idiomas.php`, `ferramentas/verificar-telas.php`, `ferramentas/excecoes-de-telas.txt`, `ferramentas/verificar-manifestos.sh`, `ferramentas/esquemas/` (XSD do Joomla 6.2, com a origem no cabeçalho).

- [ ] Acrescentar ao `composer.json` (dev): `phpstan/phpstan`, `deptrac/deptrac`, `phpmd/phpmd`, `phpunit/phpunit`, e o stub do Joomla para o PHPStan (`joomla/joomla-cms` na etiqueta `6.2.2`, só como `scanDirectories`, sem autoload no pacote).
- [ ] `phpstan.neon`: nível 6, `paths: [extensoes, ferramentas]`, código do Joomla em `scanDirectories`.
- [ ] `deptrac.php` (em PHP para montar as camadas de cada componente a partir dos manifestos): camadas por componente (`Dominio`, `Aplicacao`, `Infraestrutura`, `Model`, `Table`, `Controller`, `View`) e componentes entre si. Regras: `Dominio` → só a biblioteca pura (valores comuns, como `Dinheiro`); `Aplicacao` → `Dominio` e `Prometheus\Biblioteca` puro; `Model` e `Table` não → `Dominio` nem `Aplicacao`; nenhum componente → `Table`/`Model`/`Infraestrutura` de outro; tudo → `lib_prometheus`; nada fora de `Joomla/` e `Infraestrutura/` → `Joomla\`.
- [ ] `phpmd.xml` com `CyclomaticComplexity` 10, `ExcessiveMethodLength` 40, `ExcessiveParameterList` 4; `verificar-linhas.php` falha em arquivo PHP acima de 300 linhas.
- [ ] `verificar-idiomas.php`: toda chave `[A-Z_]+` usada em PHP e XML de uma extensão existe nos três `.ini`/`.sys.ini` dela; nenhuma chave sobra; nenhum texto literal em `Text::_('...')` que não seja chave. Sai com código 1 e a lista.
- [ ] `verificar-telas.php`: em `tmpl/` e `layouts/`, falha em `style=`, cor literal (`#[0-9a-f]{3,6}`) e classe fora da lista do Atum/Bootstrap, salvo linha listada em `excecoes-de-telas.txt`; falha também se o arquivo de exceções ganhou linhas em relação ao `main`.
- [ ] `verificar-manifestos.sh`: `xmllint --noout --schema` de cada manifesto.
- [ ] `ci.yml`: passos na ordem núcleo intocado, sintaxe, padrão de código, PHPStan, Deptrac, PHPMD e linhas, idiomas, telas, manifestos, `composer audit`, build do pacote, PHPUnit (sem testes ainda: passo que só roda se `testes/` existir). Cache do Composer. `timeout-minutes: 10`.
- [ ] Conferir: rodar tudo localmente sobre o código da prova; corrigir o que a prova violar (ou registrar exceção de tela, se for o caso, com o motivo). Abrir o PR; o CI fica verde em ≤ 10 min (link da execução no PR).

### Tarefa 1.2: biblioteca, valores e base do MVC

**Arquivos:** `extensoes/lib_prometheus/` (manifesto `lib_prometheus.xml`, `src/Valor/`, `src/Parametro/`, `src/Dominio/`, `src/Relogio/`, `src/Evento/`, `src/Joomla/Mvc/`), `extensoes/plg_system_prometheusficha/src/Evento/` (passa a usar os da biblioteca).

**Produz:**
- `final class Dinheiro { static fromString(string $valor, Moeda $moeda, ?Cotacao $cotacao = null): self; valor(): string; moeda(): Moeda; cotacao(): ?Cotacao; convertido(Moeda $base): self; somar(self $outro): self }`, com `bcmath`, escala 4; `convertido()` exige cotação quando a moeda difere da base e lança `CotacaoAusente`, e lança `CotacaoParaOutraMoeda` quando a cotação gravada é para outra moeda base; `somar()` exige a mesma moeda e, fora da base, a mesma cotação (senão `CotacoesDiferentes`: converte-se antes, RD-18).
- `final class Moeda { __construct(string $codigoIso, int $casas) }` (código validado `[A-Z]{3}`); `final class ParDeMoedas { __construct(Moeda $de, Moeda $para) }` (a moeda cotada e a base); `final class Cotacao { __construct(ParDeMoedas $par, string $valor, \DateTimeImmutable $data, string $fonte) }` (valor positivo, até 8 casas).
- `final class Vigencia { __construct(string $valor, \DateTimeImmutable $inicio, ?\DateTimeImmutable $fim, string $motivo) }`; `final class Parametro { valorEm(\DateTimeImmutable $instante): string; proxima(\DateTimeImmutable $hoje): ?Vigencia; agendar(Vigencia $nova, \DateTimeImmutable $hoje): self }` (recusa início antes de hoje, vigência agendada com fim e sobreposição; início hoje antes de agora passa a ser agora; o fim só é posto ao encerrar a anterior; RD-07, RF-REG-001).
- `interface RepositorioDeParametros { porCodigo(string $codigo): Parametro; gravar(Parametro $p): void }`.
- `final class ValorDeDominio { codigo(): string; protegido(): bool; ativo(): bool; inativar(Motivo $m): self }` (protegido lança `ValorProtegido`); `interface RepositorioDeDominios { valoresAtivos(string $dominio): array; valor(string $dominio, string $codigo): ValorDeDominio }`.
- `interface Relogio { agora(): \DateTimeImmutable }` (sempre UTC); `RelogioDoSistema`; exibição em America/Sao_Paulo é do Joomla (`HTMLHelper::date`).
- `abstract class ControladorDeLista extends AdminController` e `abstract class ControladorDeFicha extends FormController`, `abstract class ModeloDeLista extends ListModel`, `abstract class ModeloDeFicha extends AdminModel`, em `Prometheus\Biblioteca\Joomla\Mvc`, que fixam `$option` e `$view_list` a partir de constantes da subclasse (`OPCAO`, `LISTA`) (ADR 0012).
- Eventos em `Prometheus\Biblioteca\Evento`: `AbasDaFichaEvent`, `RequisitosDaTransicaoEvent`, `AbaDaFicha`, `RequisitoDaTransicao`, `OuveAbasDaFicha`, `OuveRequisitosDaTransicao`, e `final class Contexto` com constantes `com_prometheus_<capacidade>.<entidade>`. Interfaces e resultados sem guarda `_JEXEC`.

- [x] Escrever as classes acima; nenhuma de `Valor/`, `Parametro/`, `Dominio/`, `Relogio/` usa `Joomla\`.
- [x] Mover os eventos do `plg_system_prometheusficha` para a biblioteca e apontar o plugin e o `com_prometheus_poc` para eles.
- [x] Conferir: checks verdes; num script descartável em `_scratch/`, `Dinheiro::fromString('0.1')` somado dez vezes dá `1.0000`; `Parametro` com vigências 5 (até 28/02) e 6 (desde 01/03) responde 6 em 02/12/2026 e 5 em 15/02/2026.

### Tarefa 1.3: biblioteca, portas comuns, campos e trait do fluxo

**Arquivos:** `extensoes/lib_prometheus/src/{Auditoria,Bloqueio,Inativacao,ExclusaoDefinitiva,FiltroDaEmpresa}/`, `src/Joomla/{Adaptador,Campo,Fluxo,Config}/`.

**Produz:**
- `interface Auditoria { registrar(EventoDeAuditoria $e): void }`; `final class EventoDeAuditoria { __construct(string $contexto, int $registroId, string $acao, int $usuarioId, array $antes, array $depois, ?string $motivo) }`; ações em `final class AcaoAuditada` (constantes `CRIACAO`, `ALTERACAO`, `INATIVACAO`, `REATIVACAO`, `EXCLUSAO_DEFINITIVA`, `ENCERRAMENTO_DE_BLOQUEIO`, `MUDANCA_DE_STATUS`, `PERMISSAO`, `VIGENCIA`).
- `interface Bloqueio { de(string $contexto, int $id): ?Posse; exigir(string $contexto, int $id, int $usuarioId): void }` (lança `SemBloqueio`); `final class Posse { usuarioId, desde, ultimoSinal }`.
- `final class Inativar` e `final class Reativar` (casos de uso: exigem bloqueio, motivo não vazio, valor não protegido; gravam e auditam); `interface RepositorioInativavel { situacao(int $id): Situacao; mudarSituacao(int $id, Situacao $s, Motivo $m): void }`.
- `final class ExcluirDefinitivamente` com `interface VerificadorDeDependencias { dependencias(int $id): array }` (lista de `Dependencia { descricao, quantidade, link }`); recusa com a lista ou apaga e audita na mesma transação (porta `Transacao`, adaptador `TransacaoJoomla`); a inativação e a reativação também gravam e auditam numa transação só, e falha na auditoria desfaz a mudança.
- `interface FiltroDaEmpresa { filtrar(array $dados): array }` com a lista de chaves proibidas da RN-18 (`hh`, `risco_pd`, `custo_por_natureza`, e as que cada componente registrar), comparadas sem diferenciar maiúsculas; objeto que não é array, `stdClass` nem `JsonSerializable` é recusado com exceção.
- Adaptadores Joomla: `AuditoriaJoomla` (grava em `#__prometheus_auditoria_evento`, criada na 1.7; até lá a 1.3 só define a porta e o adaptador), `BloqueioJoomla` (sobre `checked_out` e a tabela de sinais da 1.8), `RepositorioInativavelJoomla` (genérico por tabela).
- Campos de formulário: `DinheiroField` (moeda + valor, cotação e data quando fora da base), `DominioField` (lista do domínio, só ativos, mostra o inativo já gravado com a marca), `RelacaoField` (busca por texto).
- `trait FluxoSemCategoria` (ADR 0012): `getStageForNewItem()` pelo fluxo padrão do contexto, `workflowBeforeSave()`/`workflowAfterSave()` no `save()`, rótulos próprios (`LIB_PROMETHEUS_FLUXO_*`), `workflowstage_id` fora de `$batch_commands`.
- `final class PadroesDoConfig { static ler(string $caminhoConfigXml): array }`: campos com `default`, fora o tipo `rules`.
- Controlador base ganha as tarefas `inativar`, `reativar` (diálogo com motivo) e `excluirDefinitivamente`, cada uma com `authorise()` da ação `prometheus.*` e o `Bloqueio::exigir()`; erro inesperado num item vira mensagem daquele item (e linha no log `prometheus`), sem perder as dos outros. A barra segue o filtro de situação: Inativar na lista de ativos, Reativar na de inativos.
- Exclusão definitiva só para o perfil Administrador (RD-14): além da ação `prometheus.excluir_definitivo`, o usuário precisa estar no grupo Administrador. Contrato: `interface PerfilAdministrador { ehAdministrador(int $usuarioId): bool }` (`Joomla\Mvc`), implementada pela classe Extension do `com_prometheus_configuracao` (tarefa 1.5); sem o componente ou sem a interface, `PermissaoComMotivo` nega.
- `DinheiroField`: valor e cotação no formato do idioma (`LIB_PROMETHEUS_SEPARADOR_DECIMAL` e `_DE_MILHAR`), gravados com ponto; moeda inativa já gravada aparece marcada "(inativo)" e é aceita.

- [x] Escrever; conferir no Joomla descartável com o `com_prometheus_poc` adaptado: inativar sem motivo recusa; inativar com motivo some da lista; o diálogo funciona a 360 px.

### Tarefa 1.4: pacote definitivo, semente e menu

**Arquivos:** `extensoes/pkg_prometheus/` (`pkg_prometheus.xml`, `script.php`), `extensoes/lib_prometheus/src/Joomla/Instalacao/` (os passos do script, no lugar de `pkg_prometheus/src/Semente/`: o Joomla só copia o `script.php` do pacote para a desinstalação, e a biblioteca está carregada nas três fases), `ferramentas/montar-pacote.sh`, `ferramentas/verificar-atualizacoes-sql.sh`.

- [x] Manifesto lista o que já existe (a biblioteca e os dois plugins) e tira as duas extensões da prova; cada tarefa de componente, plugin ou tema acrescenta a sua entrada ao `pkg_prometheus.xml`. Versão do pacote, da biblioteca e dos plugins: 1.0.0.
- [x] `script.php`: `preflight` guarda o que já existia; `postflight` (nunca aborta, avisa por chave de idioma) grava padrões das Opções (`PadroesDoConfig`), liga os plugins, marca `protected` em `plg_workflow_prometheus` e `plg_system_prometheusficha`, cria os grupos (especificação, "Escolhas"), a ACL da Base, o módulo `mod_menu` com o preset `prometheus`, e chama a semente de cada componente (interface `SementeDoComponente { semear(): void }` da biblioteca, que cada tarefa de componente implementa). Tudo idempotente pelo código estável. As sementes rodam em toda instalação (idempotentes); o que se faz uma vez só (grupos, ACL, menu) fica anotado nos parâmetros do pacote (`RegistroDaInstalacao`): a atualização não refaz o que o Administrador mudou ou apagou, e o passo que falhou é tentado de novo na instalação seguinte. Também desinstala as extensões que saíram do pacote e apaga os arquivos antigos de `plugins/system/prometheusficha/src/Evento/`.
- [x] Desinstalação remove o módulo do menu.
- [x] `verificar-atualizacoes-sql.sh` no build e no CI: cada componente tem `sql/updates/mysql/<versão>.sql` para a versão do manifesto.
- [x] Conferir no Joomla descartável: instalar 1.0.0; usuárias fictícias de três grupos (Administrador, Coordenação, Leitor; e-mails `@exemplo.invalid`) veem só o que podem no menu e recebem 403 pela URL; desligar `plg_workflow_prometheus` pelo Gerenciador de Extensões é recusado; instalar 1.0.1 sobre 1.0.0 com dados não duplica nada. Conferido com um `com_prometheus_configuracao` provisório, fora do repositório, no pacote 1.0.1 (preset, `access.xml`, `config.xml` e semente); as telas e as URLs dos componentes de verdade se conferem nas tarefas deles.

### Tarefa 1.5: `com_prometheus_configuracao`

**Arquivos:** `extensoes/com_prometheus_configuracao/` no molde do `com_prometheus_poc`; tabelas `#__prometheus_configuracao_dominio`, `_dominio_valor`, `_moeda`, `_cotacao`; `presets/prometheus.xml`; `Infraestrutura/RepositorioDeDominiosJoomla`, `VerificadorDeDependenciasDoValor` (consulta os componentes pelo evento `onPrometheusUsoDoValor`, definido na biblioteca nesta tarefa, para não ler tabela alheia).

- [x] Telas do mockup: Domínios L/E, Valores do domínio L/E, Moedas L/E, Cotações L/E; cartões no celular.
- [x] Acrescentar a entrada ao `pkg_prometheus.xml` (logo depois da biblioteca).
- [x] Opções: os três grupos de que o código depende, nos campos `grupo_administrador`, `grupo_coordenacao` e `grupo_empresa` (o script do pacote os preenche com os grupos que criou, só se vazios; cada campo das Opções leva `default`, mesmo vazio, para os padrões se gravarem); Permissões com `prometheus.inativar`, `prometheus.reativar`, `prometheus.excluir_definitivo`, `prometheus.cotacao_criar`.
- [x] Serviço público `ConfiguracaoService` (`valoresAtivos()`, `rotulo()`, `moedaBase()`, `cotacao(Moeda, data)`) para os outros componentes.
- [x] A classe Extension implementa `FonteDosCampos` da biblioteca (`valoresAtivos()`, `valor()`, `rotulo()`, `moedasAtivas()`, `moeda(codigo)` com ativa ou inativa, `moedaBase()`) e `PerfilAdministrador` (`ehAdministrador()`: o usuário está no grupo Administrador escolhido nas Opções, RF-ADM-006).
- [x] Semente: BRL, USD, EUR, pela `SementeDoComponente` da biblioteca, que a classe Extension implementa (o script do pacote a chama em toda instalação e atualização; idempotente pelo código da moeda: só cria a que falta).
- [x] Conferir as telas a 360 px e os pontos de atenção 2 e 4.

### Tarefa 1.6: `com_prometheus_regras`

**Arquivos:** `extensoes/com_prometheus_regras/`; tabelas `#__prometheus_regras_parametro`, `_vigencia`, `_requisito_transicao`, `_dispensa`; `Infraestrutura/RepositorioDeParametrosJoomla`; caso de uso `AgendarVigencia`, `CancelarVigencia`.

- [x] Acrescentar a entrada ao `pkg_prometheus.xml` (componente, depois do `com_prometheus_configuracao`); a semente pela `SementeDoComponente` da classe Extension.
- [x] Telas do mockup: Parâmetros L/E (vigências), Requisitos da transição L/E, Dispensas L.
- [x] Serviço público `RegrasService` (`valor(string $codigo): string`, `requisitos(int $transicaoId): array`) que a biblioteca e os plugins usam; a classe Extension implementa também a porta `RepositorioDeParametros` da biblioteca, que o `MoedaBaseJoomla` do `com_prometheus_configuracao` usa para ler `moeda_base`.
- [x] Semente: `bloqueio.expira_minutos` 15, `moeda_base` BRL, `sessao.horas_maximas` (valor do manual ou da versão congelada, conferido antes; sem valor conhecido, perguntar ao Bruno).
- [x] Conferir: agendar vigência não muda o valor de hoje; cancelar a futura funciona; a passada não se cancela.

### Tarefa 1.7: `com_prometheus_auditoria` e `plg_content_prometheusauditoria`

**Arquivos:** `extensoes/com_prometheus_auditoria/` (tabelas `#__prometheus_auditoria_evento`, `_status_historico`, sem tarefa de excluir), `extensoes/plg_content_prometheusauditoria/`.

A tabela `#__prometheus_auditoria_evento` segue as colunas que o `AuditoriaJoomla` da 1.3 grava: `contexto`, `registro_id`, `acao`, `usuario_id`, `antes`, `depois`, `motivo`, `criado`.

- [x] Acrescentar as duas entradas ao `pkg_prometheus.xml` (o componente com os componentes, o plugin com os plugins).
- [x] Plugin: `onContentBeforeSave` guarda o antes, `onContentAfterSave` grava o evento com antes e depois, só para contextos `com_prometheus_*`; `onUserAfterSaveGroup` e a gravação de regras da ACL viram evento `PERMISSAO`; máscara da RN-51 pelos campos marcados `sensivel="rn51"` no formulário.
- [x] Telas: Trilha L (filtros, Exportar CSV), Detalhe P, Bloqueios ativos L (Encerrar com motivo).
- [x] Conferir: o ponto de atenção 5 (motivo com `<script>` aparece como texto).

### Tarefa 1.8: `plg_system_prometheusbloqueio`

**Arquivos:** `extensoes/plg_system_prometheusbloqueio/` (tabela `#__prometheus_bloqueio_sinal`: contexto, registro, usuário, último sinal; script do sinal de vida em `media/`).

- [x] Acrescentar a entrada ao `pkg_prometheus.xml` (o script do pacote liga plugin novo).
- [x] Sinal de vida por `fetch` a cada minuto enquanto a tela de edição está aberta (`com_ajax`, com token).
- [x] Tarefa agendada (no próprio plugin, pelo evento do agendador nativo) que encerra posse sem sinal além de `bloqueio.expira_minutos`.
- [x] `BloqueioJoomla::exigir()` passa a aplicar `bloqueio.expira_minutos`: posse sem sinal além do prazo não vale como bloqueio.
- [x] Recusa de gravação sem posse (ponto de atenção 1), com mensagem "Em edição por <nome> desde <hora>" e os valores atuais.
- [x] Faixa "Em edição por…" e "Tentar de novo" nas telas de edição dos componentes do Prometheus.

### Tarefa 1.9: `com_prometheus_termos`

**Arquivos:** `extensoes/com_prometheus_termos/` (tabelas `#__prometheus_termos_termo`, `_sinonimo_proibido`).

- [x] Acrescentar a entrada ao `pkg_prometheus.xml` (componente); a semente pela `SementeDoComponente` da classe Extension.
- [x] Telas: Dicionário L/E, Traduções pendentes L (varre os `.ini` das extensões `prometheus`, as sobreposições nativas, os rótulos de domínio e moeda pelo `ConfiguracaoService` e os modelos de e-mail do `com_mails`), Importar e exportar P.
- [x] Semente a partir de `docs/termos/dicionario.json` copiado para o pacote no build. Anota os códigos semeados (`#__prometheus_termos_semeado`): termo excluído definitivamente não volta na atualização (regra de toda `SementeDoComponente`).

### Tarefa 1.10: `plg_user_prometheusgrupos` e `plg_user_prometheussenha`

- [x] Acrescentar as duas entradas ao `pkg_prometheus.xml`.
- [x] Grupos: recusa excluir os três protegidos e grupo com usuário (lista os usuários); recusa gravar regra da ACL que dê `prometheus.excluir_definitivo` a outro grupo que não o Administrador; grava na trilha a entrada e a saída de usuário dos grupos (`PERMISSAO`) e a exclusão de cada grupo, com o id, o título e o pai, um registro por grupo da árvore excluída (`EXCLUSAO_DEFINITIVA`, RF-ADM-011).
- [x] Senha: consulta de senha vazada por prefixo SHA-1 de 5 caracteres (k-anonimato), recusa se a consulta falhar; limite `sessao.horas_maximas` desde a entrada, conferido a cada requisição da administração.
- [x] Semente nas Opções de Usuários: mínimo de 12 caracteres.

### Tarefa 1.11: `plg_system_prometheusficha` e `plg_workflow_prometheus` definitivos

- [x] Os passos que o plano de desenvolvimento lista para a 1.11 (ponte com falha registrada e transição recusada; `.sys.ini` do dono no `com_workflow`; aviso de saúde no painel; lote sem `workflowstage_id`, `batch` recusado com 403; medir o custo da ponte com 26 componentes simulados e registrar o número no PR).
- [x] `plg_workflow_prometheus` lê os requisitos do `RegrasService` e grava o histórico de status em `#__prometheus_auditoria_status_historico` pelo serviço do `com_prometheus_auditoria`.

### Tarefa 1.12: `tpl_prometheus_admin`

**Arquivos:** `extensoes/tpl_prometheus_admin/` (filho do Atum: `templateDetails.xml` com `<parent>atum</parent>`, `media/css/prometheus.css`, `media/fonts/` com a Figtree em `woff2` e a licença OFL, `joomla.asset.json`, `html/` só com os overrides necessários: tela de entrada e menu do usuário com a versão).

- [x] Acrescentar a entrada ao `pkg_prometheus.xml` (`type="template"`, `client="administrator"`, depois dos plugins).
- [x] Cores em variáveis CSS, claro e escuro, valores da especificação; contraste conferido (≥ 4,5:1 texto, ≥ 3:1 componentes) com script em `_scratch/`, resultado no PR.
- [x] Camada responsiva das telas nativas (as cinco regras da prova) e a lista de cartões das listas próprias.
- [x] Sem override de lista nativa (decisão 3A): a lista de Usuários fica com a tabela rolando por dentro.
- [x] Conferir a 360 px, com Playwright, todas as telas da Base e as 12 telas nativas que rolavam na prova; nenhuma rola na horizontal.

### Tarefa 1.13: instalação, verificação e testes

- [x] Montar `pkg_prometheus` 1.0.0; instalar na AL_XAVIER pelo Remote Control, com cópia do banco e dos arquivos antes e comparação do núcleo depois (`docs/operacao/instalacao-do-pacote.md`); falhou, restaura.
- [x] Escrever o roteiro de verificação da entrega em `docs/verificacao/entrega-1.md`, um passo por critério de aceite da especificação, e entregar ao Bruno.
- [x] Depois do ok escrito do Bruno (verificação de 04/12/2026): PR dos testes de unidade (biblioteca e casos de uso, meta de 80% das linhas de `Dominio/` e `Aplicacao/`), cada teste citando o ID do requisito.
- [x] PR seguinte, dos testes de integração (adaptadores, semente, instalação num Joomla limpo), num job próprio do CI com o Joomla 6.2 e o MariaDB 11.8.

## Como testar

- Checks do CI verdes em todo PR, com o link da execução.
- Cada tarefa conferida num Joomla descartável no contêiner (`joomla:6.2-php8.4-apache` e `mariadb:11.8`) e a 360 px com Playwright, com a evidência no PR.
- Verificação humana pelo roteiro da tarefa 1.13; testes automatizados só depois, num PR próprio.

## Riscos e volta atrás

- **Deptrac acusa a prova em massa** (1.1): corrigir na própria 1.1 o que for do código da prova; o que não for, registrar na regra com o motivo, nunca desligar a regra.
- **Sinal de vida pesa no servidor** (1.8): intervalo do sinal vira parâmetro; com 25 pessoas, um pedido por minuto por tela aberta é pouco.
- **Consulta de senhas vazadas fora do ar** (1.10): a RS-02 manda recusar; o aviso diz o porquê e o Administrador pode desligar o plugin em emergência, com auditoria.
- **Instalação falha na AL_XAVIER** (1.13): restaura a cópia feita antes.
- **Bruno escolhe outra fonte ou o manual muda as cores**: só variáveis e arquivos de fonte mudam (1.12).

## Andamento

- [x] Questionário respondido (Bruno, 03/12/2026: 1A 2A 3A 4A 5A)
- [x] Especificação e plano aprovados (Bruno, 03/12/2026; a 1.1 começou antes, pela decisão 5A)
- [x] 1.1 CI completo
- [x] 1.2 Biblioteca: valores e base do MVC
- [x] 1.3 Biblioteca: portas comuns, campos e trait do fluxo
- [x] 1.4 Pacote, semente e menu
- [x] 1.5 Configuração
- [x] 1.6 Regras
- [x] 1.7 Auditoria
- [x] 1.8 Bloqueio
- [x] 1.9 Termos
- [x] 1.10 Grupos e senha
- [x] 1.11 Ficha e workflow definitivos
- [x] 1.12 Tema da administração
- [x] 1.13 Instalação, verificação e testes
