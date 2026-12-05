# Entrega 2, os Cadastros: plano

Data: 2026-12-04 · Especificação: `docs/especificacoes/2026-12-04-entrega-2-cadastros.md` · Situação: aprovado (Bruno, 04/12/2026)

> **Para agentes:** execute com `superpowers:subagent-driven-development`, como o plano de desenvolvimento já prevê (cada tarefa em contexto novo, um PR por componente ou tarefa, sem teto de linhas, commits legíveis; ADR 0011). Use a skill `joomla-prometheus` em todo código Joomla e `verification-before-completion` antes de dizer pronto. **Testes automatizados não entram nos PRs das tarefas 2.1 a 2.6** (AGENTS.md, seção 9): a conferência de cada tarefa é feita pelos checks e num Joomla descartável no contêiner (AGENTS.md, seção 15); os testes vêm na tarefa 2.7, depois da verificação do Bruno. Os passos usam caixas (`- [ ]`).

**Objetivo:** entregar os Cadastros do `pkg_prometheus` (empresas, contatos, colaboradores e o plugin de privacidade), instalados na AL_XAVIER e verificados pelo Bruno.

**Arquitetura:** cada componente segue o molde da Base (`com_prometheus_configuracao`, `com_prometheus_regras`): CRUD no ciclo nativo `AdminModel → Table` com as bases da `lib_prometheus`; regra (CNPJ, sigla, empresa nova, filas, anonimização) em domínio e caso de uso, sem classe do Joomla; adaptadores em `Infraestrutura/`. Contatos e Colaboradores usam Empresas só pelo serviço público (`bootComponent()`); o plugin de privacidade usa Contatos pelo serviço público. A entrega 3 responde às portas que hoje devolvem "nada" (prospecções da raiz, carga) por evento.

**Pilha:** Joomla 6.2, PHP 8.4, MariaDB 11.8; Composer só para ferramentas; GitHub Actions nos runners gratuitos.

## Restrições globais

As do plano da entrega 1 (`docs/planos/2026-12-03-entrega-1-base.md`, "Restrições globais"), mais:

- Namespaces `Prometheus\Component\Empresas`, `Prometheus\Component\Contatos`, `Prometheus\Component\Colaboradores` e `Prometheus\Plugin\Privacy\Prometheus`.
- Tabelas `#__prometheus_empresas_*`, `#__prometheus_contatos_*`, `#__prometheus_colaboradores_*`; versão dos componentes novos 1.0.0, com `sql/updates/mysql/1.0.0.sql`; pacote e biblioteca 1.1.0.
- Dados de exemplo e de conferência fictícios, com e-mails `@exemplo.invalid` e CNPJ inventado com dígitos válidos.
- Menu: cada tarefa de componente acrescenta os itens dela ao preset `prometheus` do `com_prometheus_configuracao`, no grupo "Cadastros".

## Pontos de atenção

1. **CNPJ colado com máscara e espaços** (tarefa 2.2): normaliza antes de validar, consultar e gravar; a consulta do aviso só sai com o número completo e válido.
2. **Sigla em corrida** (tarefa 2.2): duas empresas novas de raízes diferentes que gerariam a mesma sigla, gravadas ao mesmo tempo; o índice único decide e a segunda tenta o próximo algarismo, sem erro para quem grava.
3. **Matriz depois da unidade** (tarefa 2.2): a unidade gravada antes já tem a sigla da raiz; a matriz herda essa sigla, não gera outra.
4. **Dado pessoal fora da trilha** (tarefas 2.1 e 2.3): nem o antes nem o depois do nome, do e-mail, do telefone e das observações do contato chegam à tabela da auditoria, também na inativação, na anonimização e no lote.
5. **Fila reservada** (tarefa 2.5): gravar um colaborador que mudaria a fila reservada por outra pessoa é recusado sem gravar nada; a reserva expira como o bloqueio da Base.
6. **Pacote sobre a 1.0.0 da AL_XAVIER** (tarefa 2.6): os componentes novos se instalam com as tabelas; a biblioteca 1.1.0 não perde os dados nem as Opções da Base.

## Implementação

### Tarefa 2.1: biblioteca, máscara de dado pessoal

- [ ] `CamposDoFormulario::sensiveis()` passa a devolver também os campos marcados `sensivel="pessoal"`; a máscara desses é a chave de idioma do dado pessoal (texto "[dado pessoal]"), a dos `rn51` continua `[RN-51]`.
- [ ] Biblioteca 1.1.0; nenhuma mudança de comportamento nos componentes da Base.
- [ ] Conferir: checks verdes; num Joomla descartável, um formulário de teste com um campo `sensivel="pessoal"` grava a trilha com a máscara no antes e no depois.

### Tarefa 2.2: `com_prometheus_empresas`

- [ ] Domínio: `Cnpj` (normaliza, valida os dígitos, raiz, ordem, matriz), `GeradorDeSigla` (regra da especificação, "Escolhas do agente"), `EmpresaNova` (contratos ativos no período e a porta `ProspeccoesAceitasDaRaiz`, que hoje devolve zero).
- [ ] Casos de uso: gravar empresa (CNPJ único, sigla da raiz criada na mesma transação), gravar contrato anterior (data não futura, número único por empresa e origem, empresa ativa), consultar o aviso do CNPJ.
- [ ] Tabelas: `empresa` (CNPJ único, raiz, ordem, campos da C04 a C06), `sigla_raiz` (raiz chave, sigla única sem diferença de maiúsculas), `contrato_anterior`.
- [ ] Telas do mockup: Empresas L (unidade sob a matriz, filtros e busca da especificação), Empresa E (abas Dados, Unidades, Contratos anteriores, Contatos, Histórico; a aba Contatos se preenche pelo evento `onPrometheusAbasDaFicha`), Nova empresa com o aviso do CNPJ (pedido AJAX com token, só para quem consulta empresas), Contratos anteriores L/E; campo CNAE com busca no servidor; cartões no celular.
- [ ] `access.xml` e semente da ACL (especificação, "Escolhas do agente"); exclusão definitiva pela porta `ExclusaoDefinitiva` (contratos e contatos ligados; contatos pelo serviço público de Contatos, quando instalado).
- [ ] `ferramentas/gerar-cnae.php`: lê o arquivo oficial das subclasses da CNAE 2.3 da CONCLA (baixado à parte; a URL e a data ficam no cabeçalho da semente gerada) e grava a semente versionada do componente. Se o contêiner não alcança o site do IBGE, baixar pela máquina do Bruno (pasta aprovada `C:\Projetos`).
- [ ] Semente: domínios tipo de empresa, porte, fonte do porte, UF, segmento, subclasse da CNAE, origem do contrato e natureza do serviço; parâmetros `cliente.anos_cliente_novo`, `conducao.limite_por_lider` e `execucao.limite_por_responsavel` pelo serviço público das Regras.
- [ ] Serviço público `EmpresasService` (`empresa(id)`, `ativa(id)`, `buscar(texto)`, `sigla(raiz)`) para Contatos e para a entrega 3.
- [ ] Acrescentar a entrada ao `pkg_prometheus.xml` e os itens ao menu.
- [ ] Conferir: pontos de atenção 1 a 3; os critérios RF-ORG-001, 002, 004 a 007 e RN-25 no Joomla descartável; telas a 360 px.

### Tarefa 2.3: `com_prometheus_contatos`

- [ ] Domínio e casos de uso: gravar contato (finalidade, e-mail ou telefone, empresa ativa para ligação nova), anonimizar (motivo, irreversível, mantém as ligações).
- [ ] Tabelas: `contato` (situação `ativo`, `inativo` ou `anonimizado`), `contato_empresa` (contato, empresa, cargo).
- [ ] Formulário com nome, e-mail, telefone e observações `sensivel="pessoal"` (ponto de atenção 4).
- [ ] Telas do mockup: Contatos L, Contato E (empresas e cargos, aviso da RN-51), Contato anonimizado (só leitura), diálogo de anonimizar; aba Contatos na ficha da empresa pelo evento `onPrometheusAbasDaFicha` (Vincular contato existente).
- [ ] Ação `prometheus.anonimizar` só do Administrador (o `plg_user_prometheusgrupos` recusa concedê-la a outro grupo, como a exclusão definitiva).
- [ ] Serviço público `ContatosService` (`porEmail(email)`, `exportar(ids)`, `anonimizar(ids, motivo)`, `ligadosAEmpresa(id)`).
- [ ] Semente: domínio finalidade do tratamento; ACL; entrada no pacote e itens do menu.
- [ ] Conferir: ponto de atenção 4 (consulta direta na tabela da auditoria), critérios de RD-04; telas a 360 px.

### Tarefa 2.4: `plg_privacy_prometheus`

- [ ] Plugin `privacy` sobre `PrivacyPlugin` do núcleo: `onPrivacyCanRemoveData` (diz quantos contatos), `onPrivacyRemoveData` (anonimiza pelo `ContatosService`, motivo com o número do pedido), `onPrivacyExportRequest` (domínio "Prometheus: contatos" com os dados).
- [ ] Entrada no pacote (o script liga plugin novo); item nativo de pedidos de privacidade no grupo "Sistema" do menu.
- [ ] Conferir: pedido de exportação e de remoção criados pelo Administrador com o e-mail de um contato fictício; sem contato, o pedido segue sem erro.

### Tarefa 2.5: `com_prometheus_colaboradores`

- [ ] Domínio: `Fila` (entrar no fim, sair e recompactar, reordenar com a versão lida, designar para o fim, para a entrega 3), aptidão exige conta de acesso.
- [ ] Casos de uso: gravar colaborador (atualiza as filas na mesma transação, recusa se a fila afetada está reservada por outro), reordenar fila (reserva pelo bloqueio da Base, motivo, conflito de versão).
- [ ] Tabelas: `colaborador` (usuário único e opcional), `colaborador_area` (principal ou apoio), `colaborador_competencia`, `colaborador_setor`, `fila` (área e tipo condução ou execução, versão), `fila_posicao` (fila, colaborador, posição, entrada, última designação).
- [ ] Telas do mockup: Colaboradores L, Colaborador E (abas Dados e perfil, Carga e filas, Histórico; campo Conta de acesso só editável pelo Administrador), Filas por área P (área, abas Condução e Execução, Reordenar, arrastar e Subir e Descer, Salvar nova ordem com motivo).
- [ ] Porta `CargaDoColaborador` que devolve "sem dado" até a entrega 3.
- [ ] Semente: domínios área de enquadramento e trilha; filas das 3 áreas; ACL (inclui `prometheus.fila_reordenar` e `prometheus.conta_ligar`); entrada no pacote e itens do menu.
- [ ] Conferir: ponto de atenção 5; critérios de RF-ORG-003 e RN-37; reordenar a 360 px.

### Tarefa 2.6: pacote 1.1.0, instalação e roteiro

- [ ] Pacote 1.1.0 com tudo acima; `verificar-atualizacoes-sql.sh` verde.
- [ ] Conferir no Joomla descartável: instalar 1.0.0, criar dados fictícios na Base, atualizar para 1.1.0 (ponto de atenção 6).
- [ ] Instalar na AL_XAVIER pelo Remote Control (ADR 0008): cópia do banco e dos arquivos antes, comparação do núcleo depois; falhou, restaura.
- [ ] Roteiro `docs/verificacao/entrega-2.md`, um passo por critério de aceite, com dados fictícios; entregar ao Bruno.

### Tarefa 2.7: testes (depois da verificação do Bruno)

- [ ] Unidade: `Cnpj`, `GeradorDeSigla`, `EmpresaNova`, `Fila`, casos de uso com dublês; meta de 80% das linhas de `Dominio/` e `Aplicacao/`.
- [ ] Integração: tabelas, sementes, máscara de dado pessoal na trilha, anonimização pelo plugin de privacidade, atualização do pacote.
- [ ] Cada teste cita o requisito; PR próprio.

## Como testar

- Checks do projeto (AGENTS.md, seção 8), com a evidência em cada PR.
- Conferência de cada tarefa num Joomla descartável no contêiner (AGENTS.md, seção 15), com Playwright a 360 × 800 px.
- Verificação do Bruno na AL_XAVIER pelo roteiro `docs/verificacao/entrega-2.md`; achados pelo sistema de achados.
- Testes automatizados só na tarefa 2.7.

## Riscos e volta atrás

- **Arquivo da CNAE inacessível no contêiner** (palpite, não testado): baixar pela máquina do Bruno. A semente versionada não depende de rede na instalação.
- **Mudança na biblioteca afeta a Base** (tarefa 2.1): a máscara só acrescenta um tipo de campo; os testes da entrega 1 rodam no CI e acusam regressão.
- **Instalação na AL_XAVIER falha:** restaurar a cópia feita antes (guia `docs/operacao/instalacao-do-pacote.md`), com o ok do Bruno.
- Cada tarefa é um PR: desfazer é reverter o PR.

## Andamento

- [x] Especificação e plano aprovados
- [ ] 2.1 Biblioteca
- [ ] 2.2 Empresas
- [ ] 2.3 Contatos
- [ ] 2.4 Plugin de privacidade
- [ ] 2.5 Colaboradores
- [ ] 2.6 Pacote, instalação e roteiro
- [ ] Verificado pelo Bruno
- [ ] 2.7 Testes
