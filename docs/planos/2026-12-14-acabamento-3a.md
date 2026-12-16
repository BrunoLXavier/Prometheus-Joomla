# Acabamento da rodada 3a da entrega 3 (Entrada): plano

Data: 2026-12-14 · Especificação: `docs/especificacoes/2026-12-14-acabamento-3a.md` · Situação: rascunho

> **Para agentes:** execute com `superpowers:subagent-driven-development`, como o plano da 3a: cada tarefa em contexto novo, um PR por tarefa, sem teto de linhas, em commits legíveis (ADR 0011). Use a skill `joomla-prometheus` em todo código Joomla e `verification-before-completion` antes de dizer pronto. **Testes automatizados não entram nos PRs das tarefas 3.11 a 3.19** (AGENTS.md, seção 9). A conferência de cada tarefa usa os checks e um Joomla descartável no contêiner (AGENTS.md, seção 15). Os testes vêm na tarefa 3.10, depois da verificação do Bruno, e cobrem a 3a e este acabamento. Leia junto a especificação e o mockup (`docs/especificacoes/mockups/2026-12-11-entrada-3a.html`, versão 9): a nota acima de cada tela diz o comportamento.

**Objetivo:** pacote `pkg_prometheus` 1.2.1 com as decisões do Bruno de 14/12/2026 e os menores da PEN-214, instalado na AL_XAVIER sobre o 1.2.0 e verificado pelo Bruno; depois, a tarefa 3.10.

**Arquitetura:** a mesma da 3a. Regra nova (decisão que encerra, obrigatórios da Apresentação, ficha encerrada, temperatura só do Líder, Líder escolhido, cancelamento automático) vai em domínio e caso de uso; tela, em visão, layout e script do template; nada de componente lendo tabela de outro (a ordem dos rótulos de domínio vem do serviço da Configuração, o "Responder" do questionário vem das Demandas pelo evento).

**Pilha:** Joomla 6.2, PHP 8.4, MariaDB 11.8; Composer só para ferramentas; GitHub Actions nos runners gratuitos.

## Restrições globais

As do plano da 3a (`docs/planos/2026-12-11-entrega-3a-entrada.md`), mais:

- **Versões:**
  - pacote 1.2.1;
  - a primeira tarefa que muda uma extensão sobe a versão de correção dela e cria o `sql/updates/mysql/<versão>.sql` (vazio, se o banco não muda);
  - as tarefas seguintes acrescentam ao mesmo arquivo, sem subir de novo.
  - A tabela de versões abaixo é a referência.
- Nada que a semente já gravou muda só pela semente (a marca de semeado impede):
  - o valor protegido, o tipo de parâmetro e o requisito novo se acertam por método explícito do serviço dono, chamado pelo script do componente na atualização;
  - cada um é idempotente.
- Texto novo nos três `.ini`, com o `_DICA` de todo campo e coluna novos; nenhum código da documentação na tela (ADR 0016).
- Toda ação nova do servidor confere a ACL e o token. A recusa da ficha encerrada e da temperatura vale também pela URL direta.
- Conferência a 1280 e 360 × 800 px, claro e escuro, sem rolagem horizontal.

| Extensão | Versão hoje | Versão nova | Tarefa que sobe |
| --- | --- | --- | --- |
| `pkg_prometheus` | 1.2.0 | 1.2.1 | 3.19 |
| `lib_prometheus` | 1.2.0 | 1.2.1 | 3.12 |
| `tpl_prometheus_admin` | 1.1.0 | 1.1.1 | 3.11 |
| `plg_user_prometheussenha` | 1.1.0 | 1.1.1 | 3.11 |
| `plg_system_prometheusbloqueio` | 1.1.0 | 1.1.1 | 3.12 |
| `plg_system_prometheusficha` | 1.3.0 | 1.3.1 | 3.18 |
| `com_prometheus_auditoria` | 1.2.0 | 1.2.1 | 3.12 |
| `com_prometheus_configuracao` | 1.3.0 | 1.3.1 | 3.12 |
| `com_prometheus_contatos` | 1.2.0 | 1.2.1 | 3.12 |
| `com_prometheus_empresas` | 1.3.0 | 1.3.1 | 3.12 (se a lista tiver coluna de domínio) |
| `com_prometheus_colaboradores` | 1.3.0 | 1.3.1 | 3.12 (idem) |
| `com_prometheus_regras` | 1.3.0 | 1.3.1 | 3.12 (ordem do Valor) |
| `com_prometheus_demandas` | 1.2.0 | 1.2.1 | 3.14 |
| `com_prometheus_prospeccoes` | 1.3.0 | 1.3.1 | 3.14 (M31) |
| `com_prometheus_delegacao` | 1.0.0 | 1.0.1 | 3.18 |

## Pontos de atenção

1. **Decisão que encerra** (tarefa 3.15):
   - a gravação da seção Triagem e a transição para Não aderente vão numa transação só;
   - a recusa da transição desfaz a gravação e volta com o digitado;
   - a transição usa a mesma conferência de requisitos e o mesmo histórico da mudança pelo quadro, nunca um `UPDATE` direto do status.
2. **Valores e tipos já semeados** (tarefas 3.13 e 3.15): na AL_XAVIER, o domínio `decisao_coordenacao` e os parâmetros `cotacao.ptax_url`, `temperatura.minimo_quente` e `temperatura.fator_tempo` já existem. A atualização os acerta pelo serviço dono, sem apagar vigência nem valor.
3. **Coluna que sai** (tarefa 3.13): o `1.3.1.sql` das Regras só tira as três colunas da dispensa. Antes, a conferência no Joomla descartável e na AL_XAVIER mostra que estão vazias. Nada de `DROP` em outra coluna.
4. **Digitar conta como uso** (tarefa 3.11):
   - o aviso de uso sai no máximo uma vez por minuto e nunca do keepalive;
   - com a sessão já vencida, o aviso de uso não a recria: ele é recusado, e a página vai à entrada, como hoje.
5. **"Designar" sem justificativa** (tarefa 3.18):
   - a recusa volta com o texto digitado e a linha escolhida;
   - dois cliques rápidos em "Designar" não criam duas delegações: o índice único `aberta_de` já recusa a segunda.
6. **Ficha encerrada** (tarefa 3.15):
   - Observações grava em status final;
   - qualquer outra seção é recusada no servidor, inclusive pelo `layout=secao` digitado;
   - o bloqueio de edição continua valendo para Observações.

## Implementação

### Tarefa 3.11: sessão (1A; M11, M12)

- [ ] `plg_user_prometheussenha` 1.1.1:
  - tarefa `uso` no `com_ajax` (POST, token), que conta como uso no `TempoDaSessao` e na sessão nativa, sem renovar o limite do dia;
  - devolve os prazos, como a consulta já devolve;
  - M11: `Secure` do cookie do motivo também com `Uri::getInstance()->isSsl()`.
- [ ] `tpl_prometheus_admin` 1.1.1:
  - `sessao.js` escuta `input` e `change` nos formulários da administração e chama `uso` no máximo uma vez por minuto;
  - override do `mod_user` com a pílula "N min" (o prazo mais perto, `title` e `aria-label` com o prazo) e os dois prazos no menu do usuário; cor de aviso com o aviso ativo;
  - M12: `pedir()` devolve os prazos da segunda consulta.
- [ ] Textos novos nos três idiomas (pílula, menu, dicas).
- [ ] Conferir no Joomla descartável, com prazos curtos (`$lifetime` e `sessao.minutos_aviso`):
  - digitar por mais tempo que a sessão mantém a pessoa conectada;
  - o limite do dia não muda;
  - a pílula reinicia ao digitar e muda de cor com o aviso;
  - duas abas se acertam;
  - a 360 px a pílula cabe no cabeçalho.

### Tarefa 3.12: padrão e listas das entregas 1 e 2 (7A; M1 a M5, M7, M21 do menu)

- [ ] `com_prometheus_configuracao` 1.3.1: o serviço ganha `ordemDosRotulos(string $dominio, string $idioma): array` (códigos na ordem do rótulo, com queda para pt-BR).
- [ ] M1: as listas com coluna de domínio pedem a ordem ao serviço e ordenam por `FIELD()` com os códigos, sem ler a tabela da Configuração. Componentes: Empresas, Contatos, Colaboradores e Configuração; conferir cada lista pelo `ORDENAVEIS`.
- [ ] M2: Parâmetros › Valor: os numéricos primeiro, por número; os outros por texto.
- [ ] M3: Contatos › Empresas pela razão social da primeira empresa ligada.
- [ ] M4: `lib_prometheus` 1.2.1 e `dica.js`: id do resumo único na linha clonada do subformulário.
- [ ] M5: `com_prometheus_auditoria` 1.2.1, comentário de `Bloqueios/HtmlView.php`.
- [ ] M7: `plg_system_prometheusbloqueio` 1.1.1, "Tentar de novo" sem sublinhado.
- [ ] M21 (parte do menu): o override do `mod_menu` carrega o preset uma vez.
- [ ] 7A: `.claude/skills/joomla-prometheus/template-e-override.md` registra a posição de "Consultar" e "Novo" (já aplicada na RI-49 e no mockup).
- [ ] Conferir: ordenar cada coluna mudada nos dois sentidos, em pt-BR e en-US; subformulário de empresas do contato com duas linhas novas (o `aria-describedby` de cada uma aponta o próprio resumo).

### Tarefa 3.13: Regras e PTAX (M6, M13 a M17, M20, M21 do provider, M24 do tipo)

- [ ] `com_prometheus_regras` (1.3.1, já subido na 3.12):
  - M6: `1.3.1.sql` tira `motivo_inativacao`, `checked_out` e `checked_out_time` de `#__prometheus_regras_dispensa` (ponto de atenção 3); o comentário da tabela explica `created` e `concedida_*`.
  - M13 e M24: tipos novos no `TipoDoParametro`, `url_https` (pelo leitor da biblioteca) e número com limites (0 a 99.999,999); faixas do fator de tempo com o fator entre 0 e 9,999.
  - O serviço ganha `acertarTipo(string $codigo, string $tipo)`, que muda o tipo de um parâmetro já semeado se a vigência atual couber no tipo novo, e senão registra no log e deixa como está.
  - M20: `AcessoAsDispensas` abre a lista para quem tem dispensa ativa concedida por ele, filtrada às dele.
  - M21: `PessoasDaDispensaJoomla` registrado uma vez.
- [ ] `lib_prometheus`:
  - M13: leitor `Parametro\UrlHttps`;
  - M14: memória do "disponível" por requisição;
  - M15: `PtaxField` vazio em registro existente;
  - M16: mensagens separadas de tempo esgotado, erro HTTP e resposta ilegível;
  - M17: em Cotações, a busca exige `prometheus.cotacao_criar`.
- [ ] Script das Regras na atualização: `acertarTipo('cotacao.ptax_url', 'url_https')`. O acerto dos parâmetros da temperatura fica com o script das Prospecções, na 3.17.
- [ ] Conferir:
  - vigência de `cotacao.ptax_url` com `http://`, IP, `?` e host válido;
  - servidor falso da PTAX que demora, responde 500 e responde texto ilegível;
  - dispensa encerrada por quem saiu dos grupos;
  - a coluna que saiu não aparece em nenhuma consulta (`grep`).

### Tarefa 3.14: Demandas (2B; M18 das Demandas, M30, M31)

- [ ] `com_prometheus_demandas` 1.2.1:
  - 2B: o formulário de registro ganha `lider` (campo de relação de colaboradores ativos aptos a conduzir), mostrado só para a conta sem colaborador ativo;
  - o `RegistrarDemanda` recebe o Líder escolhido e confere: a conta não tem colaborador ativo; o escolhido é ativo e apto a conduzir; o escolhido de uma conta que tem colaborador é recusado;
  - o `ColaboradoresService` já expõe `doUsuario()` e `colaborador()`; se faltar "apto a conduzir" na resposta, acrescentar ao serviço dos Colaboradores (1.3.1);
  - M18: o bloco da empresa só lista as prospecções da raiz a quem tem `core.manage` nas Prospecções;
  - M30: `1.2.1.sql` acrescenta a `resposta_item` as colunas dos pontos por dimensão; o `ResponderQuestionario` as grava; a revisão das respostas antigas diz "pontos não gravados".
- [ ] M31 (com as Prospecções, que sobem para 1.3.1 aqui): as Demandas respondem ao `onPrometheusAbasDaFicha` com a ação "Responder" do questionário (URL e ACL delas); o `default_quadro.php` das Prospecções usa a ação recebida e deixa de escrever a URL.
- [ ] Mockup: tela "Registrar demanda: sem colaborador".
- [ ] Conferir: registro como Administrador sem colaborador (o campo aparece, e o escolhido vira Líder); como `lider1` (o campo não aparece; um POST forjado com `lider` é recusado); a resposta nova grava os pontos; "Responder" no quadro continua abrindo a janela.

### Tarefa 3.15: Prospecções, Triagem e encerramento (3C, 6C; M19)

- [ ] Domínio:
  - `RequisitosDaTriagem`: `DECISAO_DA_COORDENACAO` só com `seguir_com_a_prospeccao`;
  - `RequisitosDoEncerramento` (novo), com `ENCAMINHAMENTO_NA_JUSTIFICATIVA` (RN-39) para a transição Triagem → Não aderente;
  - `Etapas::FINAIS` decide a ficha encerrada e a lista `SECOES_EDITAVEIS_NO_FINAL = ['observacoes']`.
- [ ] Caso de uso `DecidirAderencia`, chamado pelo save da seção Triagem:
  - grava a decisão;
  - quando ela encerra, executa a transição para Não aderente pelo `MudarDeStatus`, na mesma transação (ponto de atenção 1);
  - recusa a decisão fora da Triagem.
- [ ] Semente e atualização:
  - os três valores de `decisao_coordenacao` protegidos, pelo método novo do serviço da Configuração `protegerValor(string $dominio, string $codigo)` (a Configuração já está em 1.3.1 desde a 3.12);
  - o requisito novo semeado na transição Triagem → Não aderente.
- [ ] 6C:
  - `1.3.1.sql` acrescenta `observacoes` (`TEXT`) à prospecção, e o formulário ganha a seção `observacoes`;
  - o `ProspeccaoController` e o `ProspeccaoModel` recusam no status final toda seção que não está em `SECOES_EDITAVEIS_NO_FINAL`;
  - na ficha encerrada: o bloco "Prospecção encerrada…" no lugar do quadro, a barra sem as ações e "Dados da prospecção" sem "Editar" (menos Observações);
  - dispensa, delegação, questionário e temperatura recusados no status final (as Regras, as Demandas e a Delegação perguntam o status final ao `ProspeccoesService`, que já o devolve em `prospeccao()`).
- [ ] Janela da Triagem: o aviso e o texto do botão por script do componente, ao trocar a decisão (sem `<input>` feito à mão; o campo é o do formulário).
- [ ] M19: `TarefasDoQuadro` confere `core.execute.transition` no ativo da transição; o `DecidirAderencia` também.
- [ ] Mockup: janela da Triagem com "Encaminhar ou coexecutar"; ficha encerrada; janela Observações.
- [ ] Conferir:
  - "Fora do perfil" encerra;
  - "Encaminhar" sem justificativa é recusado e volta com o digitado; com justificativa, encerra;
  - "Seguir" libera a pendência;
  - a ficha encerrada a 360 px;
  - POST da seção Pessoas numa encerrada é recusado; Observações grava, com auditoria;
  - transição negada no `com_workflow` para um grupo não é executada.

### Tarefa 3.16: Prospecções, ficha igual ao mockup e menores (11A; M8 a M10, M18 do `daRaiz`, M22, M23)

- [x] 11A:
  - cabeçalho "Razão social (SIGLA) · UF", com o link de leitura;
  - linha de explicação de cada requisito (chave `<REQUISITO>_EXPLICACAO` nos três idiomas; os de fora pelo evento dos requisitos, que ganha o campo `explicacao`; o da Delegação, C14, devolve o seu na 3.18);
  - a linha dos feitos com o dado que cumpriu;
  - título e texto da janela Dispensar;
  - Líder só leitura no alto de Pessoas;
  - motivo preservado na recusa da dispensa e da exceção, pelo estado do usuário.
- [x] M8: título e Voltar na leitura como página. M9: o rótulo no `QUADRO_SEM_RESPOSTA`. M10: 404 para ficha desconhecida.
- [x] M22: `daRaiz` numa consulta, com as empresas de uma vez pelo serviço; docblock da `identificacao()`.
- [x] M23: sufixo no código da tag que colide; recusa do valor inativo de mesmo rótulo.
- [x] Conferir: as cinco diferenças lado a lado com o mockup, a 1280 e a 360 px; uma raiz com cinco prospecções (as consultas do `daRaiz` não crescem com elas); tag "Indústria" com um valor inativo "industria".

### Tarefa 3.17: Prospecções, Apresentação e temperatura (4C, 8C; M24 do leitor, M25 a M29)

- [ ] 4C:
  - `RegistroDaApresentacao::completo()` exige a data da visita e os ambientes quando o formato não é `on_line`;
  - `RequisitosDaApresentacao` ganha `RESUMO_A_EMPRESA` (seção `apresentacao`, semeado na transição);
  - na janela, `showon` e marca de obrigatório na visita e nos ambientes fora do on-line; textos do quadro e dicas.
- [ ] 8C:
  - o "Responder às questões" da janela e o "Avaliar" do quadro só para o Líder;
  - o save da seção `temperatura` recusa quem não é o Líder, com a mensagem da especificação.
- [ ] M24:
  - os leitores dos parâmetros da temperatura aceitam os limites;
  - o script das Prospecções chama `acertarTipo` das Regras para `temperatura.minimo_quente` e `temperatura.fator_tempo`.
- [ ] M25 a M28:
  - régua montada num método da Aplicação;
  - `AvaliacaoNaTela` passa a ligar a visão a um caso de uso de consulta;
  - `RegistrarApresentacao::antes()`;
  - momento da avaliação só na passagem de incompleto a completo.
- [ ] M29: dica própria da Q1.
- [ ] Mockup: quadro da Apresentação com "Resumo enviado à empresa"; janela com a visita obrigatória; janela Temperatura do Líder e dos outros.
- [ ] Conferir:
  - "Na empresa" sem visita fica pendente, e "on-line" não pede visita;
  - sem resumo, a mudança de etapa é recusada com "→ Ir";
  - a Coordenação vê a temperatura só leitura, e o POST dela é recusado;
  - Salvar um campo opcional não muda o "Avaliada".

### Tarefa 3.18: Delegação (9B, 10A; M32, M33)

- [ ] 9B:
  - `tmpl/delegar/default.php`: a justificativa acima da fila; "Designar" em cada linha (`<button type="submit" name="colaborador" value="<id>">`, o nome escapado no `aria-label`); etiquetas "Sugerido", "Exige justificativa" e "Escolhido";
  - a barra só com "Cancelar"; o `delegar.xml` perde o rádio;
  - o `DelegacaoController::delegar` lê o colaborador do botão e, na recusa, guarda a justificativa e o escolhido no estado do usuário.
- [ ] 10A:
  - modelo `com_prometheus_delegacao.cancelada_automatica` (`com_mails`, três idiomas, assunto e corpo como chaves, `_TITLE` e `_DESC`), semeado pela marca;
  - `Redirecionar::depoisDaMudanca` grava o motivo automático (no idioma padrão da administração, com queda para pt-BR) e, na pendente cancelada pelo encerramento, chama `avisos->canceladaAutomatica()` só ao designado;
  - a sugestão fechada grava o motivo, sem e-mail.
- [ ] C14: o requisito da Delegação devolve a linha de explicação (para a 3.16).
- [ ] M32: `depoisDaMudanca` relê a aberta e segue quando já não está aberta; o aviso de recusa do plugin chama `avisarRecusa()` (sem a mensagem duplicada).
- [ ] M33: `plg_system_prometheusficha` 1.3.1, docblock do modo de falha de cada evento no `Ficha.php`.
- [ ] Mockup: Delegar a condução com "Designar"; a recusa sem justificativa; o e-mail do cancelamento automático.
- [ ] Conferir:
  - "Designar" no sugerido;
  - "Designar" em linha que exige justificativa, sem e depois com ela;
  - dois cliques rápidos (ponto de atenção 5);
  - encerrar uma prospecção com delegação pendente: o motivo no Histórico e o e-mail no SMTP falso do descartável;
  - trocar a área com sugestão aberta: o motivo, sem e-mail;
  - a disputa do M32, com o aceite chegando no meio de uma transição (gatilho de conferência, como na 3.8).

### Tarefa 3.19: pacote 1.2.1, instalação e roteiro

- [ ] Pacote 1.2.1; `verificar-atualizacoes-sql.sh` verde; versões conferidas contra a tabela acima.
- [ ] Conferência da atualização no Joomla descartável:
  - montar o 1.2.0 do commit `0a54990` (SHA-256 `6ed9ac8e…`, o instalado na AL_XAVIER);
  - criar pela tela os dados da verificação (prospecções em Triagem e Apresentação, uma Não aderente, uma dispensa ativa, uma delegação pendente);
  - atualizar para o 1.2.1;
  - foto do banco antes e depois, por tabela (só versões, menu de componentes, as colunas novas, as três colunas que saíram, os valores protegidos e os tipos acertados podem mudar);
  - reinstalar por cima sem duplicar.
- [ ] Instalar na AL_XAVIER pelo Remote Control: cópia do banco e dos arquivos antes, comparação do núcleo depois; falhou, restaura com o ok do Bruno.
- [ ] Roteiro `docs/verificacao/entrega-3a-acabamento.md`:
  - um passo por critério de aceite da especificação, com as contas e os dados da verificação da 3a;
  - a seção "Conferido pelo agente";
  - as escolhas do agente para o Bruno confirmar (status final Não aderente, seção Observações).
  Entregar ao Bruno.

### Tarefa 3.10: testes (depois da verificação do acabamento)

O conteúdo do plano da 3a (`docs/planos/2026-12-11-entrega-3a-entrada.md`, tarefa 3.10), mais:

- [ ] Unidade:
  - `RequisitosDaTriagem` (só "Seguir" cumpre);
  - `RequisitosDoEncerramento` (RN-39);
  - `RegistroDaApresentacao` (visita fora do on-line);
  - `RequisitosDaApresentacao` (resumo);
  - `DecidirAderencia`;
  - a ficha encerrada (seções editáveis no final);
  - a temperatura só do Líder;
  - o Líder escolhido no `RegistrarDemanda`;
  - "Designar" com e sem justificativa;
  - o cancelamento automático com o motivo;
  - os tipos `url_https` e número com limites.
- [ ] Integração:
  - a decisão que encerra (transição e histórico na mesma transação, e a recusa que desfaz);
  - os valores protegidos e os tipos acertados na atualização;
  - a coluna `observacoes`;
  - os pontos por item da resposta;
  - o modelo de e-mail novo;
  - a ordem dos rótulos de domínio.
- [ ] Atualização no CI a partir do **1.2.0** (escolha 13 da especificação): `COMMIT` e `VERSAO` do `ferramentas/montar-pacote-anterior.sh` para o `0a54990` e o 1.2.0, em vez do 1.1.0. A foto da versão anterior é chaveada por id; os outros três ajustes pendentes da entrega 2 continuam.
- [ ] Cada teste cita o requisito; PR próprio.

## Como testar

- Checks do projeto (AGENTS.md, seção 8), com a evidência em cada PR.
- Conferência de cada tarefa num Joomla descartável com o 1.2.0 instalado e atualizado pela tarefa (AGENTS.md, seção 15), com Playwright a 1280 e 360 × 800 px, claro e escuro.
- Verificação do Bruno na AL_XAVIER pelo roteiro `docs/verificacao/entrega-3a-acabamento.md`; achados pelo sistema de achados.
- Testes automatizados só na tarefa 3.10.

## Riscos e volta atrás

- **Transação da decisão que encerra** (3.15): se o `com_workflow` não deixar executar a transição dentro da transação aberta pelo save, o caso de uso faz o save e a transição em sequência, e desfaz o save na recusa. A troca fica registrada no relatório da tarefa. A `TransacaoJoomla` já trata o aninhamento (AGENTS.md, seção 15).
- **Acerto de tipo de parâmetro com vigência fora do tipo novo** (3.13, 3.17): o acerto não muda o tipo, vai ao log e o roteiro avisa o Bruno. Nenhuma vigência é apagada.
- **Coluna que sai da dispensa com dado** (3.13): a atualização não a tira, avisa no log, e a coluna fica para a 3b.
- **Pílula no cabeçalho a 360 px** (3.11): se não couber com a IA, a ajuda e o usuário, ela vai para dentro do menu do usuário no celular. A troca fica registrada.
- **Instalação na AL_XAVIER falha:** restaurar a cópia feita antes (`docs/operacao/instalacao-do-pacote.md`), com o ok do Bruno.
- Cada tarefa é um PR: desfazer é reverter o PR.

## Andamento

- [x] Especificação, plano e mockup aprovados
- [x] 3.11 Sessão
- [x] 3.12 Padrão e listas das entregas 1 e 2
- [x] 3.13 Regras e PTAX
- [x] 3.14 Demandas
- [x] 3.15 Prospecções: Triagem e encerramento
- [x] 3.16 Prospecções: ficha igual ao mockup e menores
- [x] 3.17 Prospecções: Apresentação e temperatura
- [x] 3.18 Delegação
- [x] 3.19 Pacote 1.2.1, instalação e roteiro
- [x] Verificado pelo Bruno (15/12/2026, 37 passos passaram)
- [x] 3.10 Testes da 3a e do acabamento (PRs 74 e 75, 16/12/2026)
