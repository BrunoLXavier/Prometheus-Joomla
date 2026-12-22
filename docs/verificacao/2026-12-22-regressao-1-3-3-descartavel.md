# Roteiro de regressão no Joomla descartável — pacote 1.3.3, com o pt-BR emulado

Data: 22/12/2026. Tarefa 3.48. Joomla 6.2.2 descartável na nuvem (`joomla:6.2-php8.4-apache`, MariaDB 11.8, Mailpit), contas `.teste` e dados fictícios (`exemplo.invalid`). Pacote `pkg_prometheus-1.3.3.zip`, SHA-256 `4d675748a2775abd889b4c15845f62d2b64f0748b3c945ab1be9bb0e91bca0e7` (com as correções da 3.48b à 3.48e e as da revisão final; antes, `0abc8fb4…` na primeira rodada, `1ed32841…` na 3.48b, `6ead1cab…` na 3.48c, `eae355d5…` na 3.48d e `5bc5eaac…` na 3.48e), instalado por atualização sobre o 1.3.2 (SHA-256 `65f8487d…`). Roteiro: `docs/verificacao/regressao.md`. Capturas fora do repositório.

O pt-BR do descartável é a cópia do en-GB com as chaves de data do pt-BR oficial 6.0.3 (seção 15 do `AGENTS.md`): as frases do núcleo saem em inglês, e isso não conta como falha. O texto do pacote oficial se confere na instalação da AL_XAVIER.

**Totais (233 passos), depois das rodadas de correção 3.48b a 3.48e:** 204 passaram, 20 passaram com ressalva, 2 falharam (SES-02, com a PEN-226, e ACT-01), 4 simulados e 3 não se aplicam no descartável. Antes delas: 196, 27, 2, 5 e 3.

## Conferência da atualização 1.3.2 → 1.3.3

- Foto do banco antes e depois (`mariadb-dump --skip-extended-insert --order-by-primary --no-create-info`, por tabela, comparada sem ordem). Mudou só o previsto:
  - versões das extensões do pacote (`#__extensions`, 15 linhas) e o `#__schemas` dos componentes (10);
  - os itens do menu de componentes que o núcleo recria (`#__menu`, 16 linhas);
  - a tabela nova `#__prometheus_contatos_tentativa` (vazia);
  - os parâmetros novos `privacidade.tentativas` (5) e `privacidade.tentativas_minutos` (15), com a vigência semeada, e as duas anotações em `#__prometheus_contatos_semeado`.
- Núcleo comparado com o pacote oficial 6.2.2 (SHA-256 `b8987dfd…`, conferido): 0 alterados, 0 faltando, 0 sobrando.
- Instalação limpa do 1.3.3 no segundo serviço (`joomla2`, outro banco): todas as extensões do pacote instaladas e ativas, `pkg_prometheus` 1.3.3.

Rodada de correção 3.48b: o descartável foi refeito do zero (1.3.2, dados da versão anterior, atualização para o pacote com as correções). Na foto do banco, além do que está acima, mudou só o previsto pelas correções:

- `#__prometheus_configuracao_dominio`: o "Usado em" dos 8 domínios das Empresas, sem "(com_prometheus_empresas)";
- `#__workflow_stages`: os 10 estágios das Prospecções com `ordering` de 1 a 10, na ordem dos status, e a anotação `estagios:ordem` em `#__prometheus_prospeccoes_semeado`;
- `#__assets` sem mudança: a ACL das transições gravada antes continua.

Na instalação limpa (`joomla2`, refeita), os estágios saem com `ordering` de 1 a 10 e a anotação gravada; `pkg_prometheus` 1.3.3, nenhuma extensão desligada. O núcleo não foi comparado de novo com o pacote oficial: as correções não mudam arquivo fora de `extensoes/` (`verificar-nucleo-intocado.sh` verde).

## 3.1 Instalação e versões

| Passo | Resultado | Observação |
| --- | --- | --- |
| INS-01 | Passou | Super User, Extensões, filtro "prometheus": Pacote 1.3.3, Biblioteca 1.2.5, Prospecções 1.4.3, Regras 1.4.3, Empresas 1.3.3, Configuração 1.3.3, Demandas 1.2.3, Delegação 1.1.3, Auditoria 1.2.4, Contatos 1.3.0, Colaboradores 1.3.2, Termos 1.1.1, ficha 1.3.3, bloqueio 1.1.2, template 1.1.3; as 19 extensões do pacote com `enabled=1`. A coluna "Locked" mostra "Nunca" (texto do núcleo, `JNO` do pt-BR emulado). |
| INS-02 | Passou | Menu do usuário: "Prometheus 1.3.3 · instalado em 22/12/2026" e "Joomla 6.2.2". |
| INS-03 | Passou | Dados criados no 1.3.2 pela tela (empresa PAI, contrato PRE-2020-01, Contato Pré Atualização, dois colaboradores da área SCF com a fila, três prospecções com delegações aceitas, a fila esgotada e a temperatura) continuam iguais nas listas e no Histórico; a foto do banco não mostra diferença em nenhuma tabela de negócio. A trilha mostra o Registro das prospecções e delegações como o contexto técnico (`com_prometheus_prospeccoes.prospeccao nº 1`): achado 4. |
| INS-04 | Passou | Os sete domínios existem; protegidos: os três da Decisão da Coordenação, "A definir", "Contratação direta" e "EMBRAPII", as três fontes, "Fora de perfil" e "Outro", "E-mail" e "Ata", "Responsável pela execução delegado". |
| INS-05 | Passou com ressalva | Grupos Entrada (Prospecções, Registrar demanda), Delegação (Minhas delegações), Cadastros (Empresas, Contratos anteriores, Contatos, Colaboradores, Filas por área), Configuração (Moedas e cotações), Auditoria e Regras (Dispensas). A Coordenação não vê Requisitos da transição (é do Administrador); a ordem "Requisitos da transição, Dispensas" se conferiu no menu do `admin.teste`. |

## 3.2 Tema, padrão de telas e celular

| Passo | Resultado | Observação |
| --- | --- | --- |
| TEL-01 | Passou | Entrada com a fonte Figtree, borda azul (#00ABE5, 4 px) no topo do cartão e "ISI SVP · Firjan SENAI"; a 360 px sem rolagem (345 px). |
| TEL-02 | Passou | Esquema Claro e Escuro gravados e vistos na lista de Prospecções (texto #212529 no claro; fundo escuro com texto claro); devolvido a "os". Monocromático mostra "Não" e "Sim". |
| TEL-03 | Passou | Prospecções, Registrar demanda, ficha, Empresas (lista e ficha), Colaboradores e Parâmetros: um ⓘ por rótulo, circular (50%), fundo azul; abre ao passar o mouse e ao focar pelo Tab, fica aberto com o mouse sobre o resumo e fecha no Esc; nenhum código da documentação no texto das telas nem nos resumos; o ⓘ não tem link. |
| TEL-04 | Passou | Refeito na 3.48b: Novo (como coord): a barra diz "0 de 2 obrigatórios · Faltam: Porta de entrada, Empresa"; escolhida a porta, "1 de 2"; escolhida a empresa, "2 de 2 … Tudo pronto para salvar". Como lider1 (que tem também o Líder Responsável obrigatório), salvar vazio dá "Corrija os campos (2)", com os mesmos campos que a barra conta. Antes da correção a barra não contava as seleções com busca. |
| TEL-05 | Passou | Refeito na 3.48b: Status ASC: PAI-001 e PAI-003 (Triagem) antes de PAI-002 (Apresentação); DESC na ordem inversa. A 1280 px, filtros abertos e as 4 etiquetas × à vista; o × da Etapa tira só ela. A 360 px, filtros recolhidos com as etiquetas, lista em cartões sem rolagem horizontal (largura 345 px); "Colunas" esconde e mostra Temperatura. Oito colunas ordenam nos dois sentidos. Antes da correção o Status dava a mesma ordem nos dois sentidos. |
| TEL-06 | Passou | O bloco Pessoas recolhido continua recolhido ao recarregar. A janela "Dados da prospecção" minimiza para o canto (340 × 83), restaura, maximiza (1280 × 900) e fecha; as mensagens ficam numa área só, com ×. |
| TEL-07 | Passou | 33 telas a 360 px, claro e escuro (painel, Usuários, Grupos, Configuração global, Auditoria › Trilha com 5 por página e as 28 do menu Prometheus): nenhuma rola na horizontal (scrollWidth ≤ 360); título com reticência (text-overflow: ellipsis); paginação quebra a linha (flex-wrap). |

## 3.3 Datas (pacote 1.3.3)

| Passo | Resultado | Observação |
| --- | --- | --- |
| DAT-01 | Passou | Nova vigência de `sessao.horas_maximas` com o dia 23 escolhido no calendário: o campo mostra 23/12/2026, grava ("Vigência registrada."), a tabela mostra "12 agendada 23/12/2026"; cancelada depois. Nunca "2021-12-26" nem "21.12.26", com o `DATE_FORMAT_CALENDAR_DATE="%d.%m.%y"` do pt-BR emulado. |
| DAT-02 | Passou com ressalva | Nova cotação USD com o botão "Today" (o texto do calendário é do núcleo, em inglês no pt-BR emulado): 22/12/2026 no campo, grava, a lista mostra 22/12/2026. A cotação não se reabre: a lista não tem link e `cotacao.edit` responde "Edit not permitted." (a cotação não se edita); o roteiro pede "reabra" (correção do roteiro). |
| DAT-03 | Passou | 31/02/2027 e 21/12/26 recusadas com "Vale a partir de: a data não existe ou não está no formato dd/mm/aaaa. Escolha o dia no calendário." e "→ Ir"; o digitado volta ao campo; nenhuma vigência gravada. Com o pt-BR emulado (as chaves de data do pt-BR oficial 6.0.3); o pacote oficial completo fica para a AL_XAVIER. |
| DAT-04 | Passou | A data escolhida no calendário (10/01/2020) gravou (EMP-15); 31/02/2025 digitado é recusado com "Data: a data não existe ou não está no formato dd/mm/aaaa. Escolha o dia no calendário.", com "→ Ir" e a lista de erros; o digitado volta. |
| DAT-05 | Passou com ressalva | Coberto pelos passos que escolheram a data no calendário e reabriram em dd/mm/aaaa: apresentação (APR-06), Solução técnica (SOL), aceite (ACE-04), encerramento (ENC-05), contrato (CON), handoff (ACT-03/05), exceção (ENC), Nova vigência (REG); filtro "Atualizada desde" com 01/12/2026 (TEL-05, etiqueta em dd/mm/aaaa). Não refeito tela a tela num passo só; filtros de data de Minhas delegações, Auditoria e Contratos anteriores não exercitados aqui. |
| DAT-06 | Passou | Faixa "Em edição por Coordenação Fictícia desde 22/12/2026 15:42." (COL-07, BLQ) e a recusa da fila "…reordenada por Coordenação Fictícia desde 22/12/2026 15:44…" (COL-10), na hora de Brasília (o relógio do contêiner estava em 18:4x UTC). |
| DAT-07 | Passou com ressalva | Em pt-BR, dd/mm/aaaa e dd/mm/aaaa hh:mm na hora de Brasília: lista, cabeçalho da ficha, Histórico, Trilha, "Desde" de Bloqueios ativos (17:00 para 20:00 UTC), Minhas delegações e "instalado em 22/12/2026" no menu do usuário; nenhum AAAA-MM-DD nem dd.mm.aa nessas telas. Ressalva: o detalhe "Campos alterados" da Trilha mostra datas em AAAA-MM-DD (achado 4). Parte en-US não feita (opcional, sem en-US instalado). |
| DAT-08 | Não se aplica no descartável | Opcional; o descartável só tem en-GB e o pt-BR emulado, sem o pacote en-US. |

## 3.4 Configuração: domínios, moedas e cotações

| Passo | Resultado | Observação |
| --- | --- | --- |
| CFG-01 | Passou | Domínio "Teste de verificação" (`teste_verificacao`) gravado e listado. |
| CFG-02 | Passou | Valores A, B e C com pt-BR e en-US; o es-ES do C vazio na lista. |
| CFG-03 | Passou | Traduções pendentes, es-ES: "Valor C · Domínio teste_verificacao · Falta es-ES · Valor do domínio", com o link que abre a ficha do valor. |
| CFG-04 | Passou | Inativar B pediu o motivo; B saiu da lista e aparece em Inativos; reativado com motivo. Trilha: `inativacao` e `reativacao` com o motivo. |
| CFG-05 | Passou | Inativar e excluir o BRL: "Registro 1: Valor protegido: o sistema depende dele e só o rótulo pode mudar." |
| CFG-06 | Simulado | O Playwright não move o `dragula` (seção 15 do `AGENTS.md`): a nova ordem foi enviada pelo POST do `saveOrderAjax` da própria tela, com o token; depois de recarregar, a ordem C, A, B ficou. |
| CFG-07 | Passou | `coord.teste` nos valores do domínio de teste: barra sem botões e lista sem caixas de seleção (só leitura). |
| CFG-08 | Passou | USD: "Registro 2: Não dá para excluir: há registros que dependem deste…" com o link "Cotações desta moeda: 1" (filtra as cotações do USD). Valor A: pediu motivo, saiu; trilha `exclusao_definitiva` com o motivo. |
| CFG-09 | Simulado | Servidor PTAX falso no contêiner (`servidor-ptax.php` do repositório, com o certificado do `confiar-certificado-ptax.sh`), `cotacao.ptax_url` em `https://localhost:8443/ok`: "Cotação da PTAX encontrada: 5,4321 (fechamento de 10/12/2026)", fonte PTAX, data do boletim 10/12/2026 no campo; gravou. O pedido saiu com o período até 21/12/2026. |
| CFG-10 | Passou | `http://…` e `https://10.0.0.1/odata` recusados ("Endereço https de um site com nome (não um número de IP)…"); `https://ptax.exemplo.invalid/odata` gravou. A busca respondeu em menos de 0,1 s "O serviço do Banco Central não está acessível agora. Digite a cotação ou tente de novo mais tarde.", sem erro do PHP; a cotação digitada gravou. Parâmetro devolvido ao endereço do Banco Central. |
| CFG-11 | Passou com ressalva | O `leitor.teste` recebe 403 na Nova cotação, então não há botão a abrir; o pedido da busca forjado por POST (com o token da sessão dele) responde "Você não tem permissão para buscar a cotação na PTAX neste cadastro.". |
| CFG-12 | Passou | Três valores protegidos; Inativar "Fora do perfil": "Valor protegido…"; na ficha, o código fica só leitura. |
| CFG-13 | Passou com ressalva | Gravou e voltou à lista; a mensagem do núcleo saiu "Configuration saved." porque o pt-BR do descartável é emulado (sem a tradução do `com_config`). O texto do pacote oficial se confere na AL_XAVIER. |

## 3.5 Bloqueio de edição

| Passo | Resultado | Observação |
| --- | --- | --- |
| BLQ-01 | Passou com ressalva | Feito com a empresa PAI (nº 1), como na AL_XAVIER em 21/12: a `coord.teste` não edita os valores de domínio (CFG-07), então não abre o valor C para editar (correção do roteiro). Abriu normalmente, com o aviso do bloqueio próprio. |
| BLQ-02 | Passou | Sessão 2: "Em edição por Coordenação Fictícia desde 22/12/2026 15:06. Você pode consultar; para editar, espere a pessoa salvar ou fechar e clique em “Tentar de novo”.", campos só leitura, "Tentar de novo", cadeado na lista; a barra de preenchimento fica escondida. |
| BLQ-03 | Passou | Bloqueios ativos: "Empresa nº 1 · Coordenação Fictícia · 22/12/2026 15:06"; o diálogo pede o motivo; "Bloqueio encerrado."; trilha `encerramento_de_bloqueio` com o motivo. |
| BLQ-04 | Passou | Sessão 1 gravou ("Registro salvo."). |
| BLQ-05 | Passou com ressalva | `bloqueio.expira_minutos` = 1; sessão 1 saiu da ficha sem salvar; 130 s depois a sessão 2 abriu, alterou e gravou; a sessão 1 voltou pelo histórico e foi recusada com "Outra pessoa alterou este registro depois que você o abriu…", os valores atuais e o digitado na tela. Refeito na 3.48b: os valores atuais saem com os rótulos ("Tipo de empresa: Empresa privada", "Porte: PME", "Fonte: Dado público", "UF: RJ") e a lista de erros fica vazia (a linha da UF não é mais tomada por campo com erro). Ressalva: o CNPJ continua sem máscara ("24681357000140"), porque a máscara está no domínio das Empresas, fora do alcance da biblioteca. Parâmetro devolvido a 15. |

## 3.6 Regras: parâmetros, vigências e requisitos

| Passo | Resultado | Observação |
| --- | --- | --- |
| REG-01 | Passou | Vigência 12 a partir de 23/12/2026; "Vale hoje" continuou 16 e a lista mostrou "12 a partir de 23/12/2026"; cancelada; a trilha tem os dois eventos `vigencia` (criação e cancelamento), com o motivo. |
| REG-02 | Passou | Coluna Regra com o nome e o ⓘ (Bloqueio de edição, Classificação da empresa, Carga dos Líderes…), sem RN-/RD-/RS-/RF-; a ficha do ticket mostra "Regra: Valor de referência do ticket", com o ⓘ. |
| REG-03 | Passou com ressalva | A coluna Requisito mostra o nome, sem código. A consulta (`view=leitura&ficha=requisito`) tem o título "Consulta: Visita e ambientes" e não mostra o código. Ressalva: o link da lista, para o Administrador, abre a edição ("Editar requisito", com check-out), que mostra o "Código do requisito" (`visita_e_ambientes`) em campo só de leitura; a consulta só se abriu pelo endereço. |
| REG-04 | Passou | Ordenada por "Dispensável pela trilha" (decrescente): só "Visita e ambientes" e "Data da apresentação formal" em "Sim"; o resto "Não"; nenhum "Nunca"; a coluna tem o ⓘ. |
| REG-05 | Passou | Evidência do aceite: "Ninguém" em Dispensável por; Valor da prospecção (→ Definir fomento) e Cláusula de propriedade intelectual acordada (→ Em avaliação): "Coordenação". |
| REG-06 | Passou com ressalva | 100000 recusado ("Número de 0 a 99.999,999, com até três casas decimais, depois da vírgula."); 7,5 gravado; volta a 7. Ressalva: antes da correção, a tabela das vigências mostrava "7.5", com ponto (o tipo `limitado` cai no `default` do layout `valor.php`), e a recusa leva também a linha "Nenhum evento nesta lista." (mensagem da aba Histórico). Refeito na 3.48b: a tabela das vigências mostra "7,5" (agendada para 10/12/2027) e a lista dos parâmetros "7,5 a partir de…". A linha "Nenhum evento nesta lista." na recusa continua (ressalva). |
| REG-07 | Passou | "Renovação: Anual: copiada para o ano seguinte se ninguém criar a do ano", com o ⓘ; a vigência de 2026 vai até 31/12/2026. Sem rolagem lateral a 360 px. |
| REG-08 | Passou | Uma só tarefa do Prometheus, título antigo "Prometheus: renovar as vigências anuais" (instalação atualizada), tipo "…e apagar as tentativas vencidas", próxima execução 23.12.26 00:05 (formato do núcleo com o pt-BR emulado). |
| REG-09 | Passou | Super User: "Run Task" → "Status: Completed"; nenhuma vigência criada. |
| REG-10 | Passou | Agendada: a de 2026 até 31/12/2026 e a nova de 01/01/2027 a 31/12/2027, "Por" Administrador Fictício. Cancelada com a mensagem exata do roteiro; a de 2026 continua até 31/12/2026. Antes da correção, a lista "Escolha a vigência" do cancelamento mostrava o valor cru ("A partir de 01/01/2027: 420000.00"). Refeito na 3.48b: a lista do cancelamento mostra "A partir de 10/12/2027: 7,5" e, no dinheiro, "BRL 420.000,00". |
| REG-11 | Passou | Agendada: a atual (15 min) vai até 28/02/2027. Cancelada: "Vigência cancelada." e o "Até" da atual volta a "—". |
| REG-13 | Simulado | A rotina chamada por um script em `cli/` com a data 02/01/2027: criou a de 01/01/2027 a 31/12/2027, BRL 400.000,00, "Cópia automática da vigência de 2026", "Por" Sistema. |

## 3.7 Auditoria e trilha

| Passo | Resultado | Observação |
| --- | --- | --- |
| AUD-01 | Passou | Rótulo pt-BR do valor C trocado; o evento da trilha mostra "Campos alterados: Rótulo (pt-BR) — antes Valor C, depois C alterado AUD-01". O Registro aparece como "Valor de domínio nº 1513" com o contexto técnico (achado da trilha). |
| AUD-02 | Passou | Filtros de período (22/12/2026 a 22/12/2026), pessoa (Administrador Fictício) e ação (Vigência): 19 linhas, todas da pessoa e da ação; o CSV exportado tem as mesmas 19 linhas. A barra só tem Exportar e Opções, sem excluir. |
| AUD-03 | Passou | O filtro Ação tem "Troca do responsável pela execução", "Delegação da condução", "Exceção da fila esgotada", "Mudança da temperatura" e "Recálculo da temperatura", entre outras. |
| AUD-04 | Passou | Histórico da prospecção 1 (dados do 1.3.2): aceite da delegação e temperatura continuam "Alteração", com a exceção como "Mudança de status fora do quadro"; a prospecção 3 (fila esgotada no 1.3.2) só tem "Criação" no Histórico: a exceção ficou na trilha da delegação. Sem migração. |

## 3.8 Grupos, permissões e senha

| Passo | Resultado | Observação |
| --- | --- | --- |
| ACL-01 | Passou | Coordenação: "O grupo Coordenação é um perfil de que o Prometheus depende (…) e não pode ser excluído, nem o grupo acima dele. Nada foi excluído." Leitor: "O grupo Leitor, ou um grupo abaixo dele, tem usuários: Leitor Fictício. Tire-os do grupo antes de excluí-lo. Nada foi excluído." Os dois grupos continuam. |
| ACL-02 | Passou | "A exclusão definitiva só pode ser concedida ao grupo do perfil Administrador, escolhido nas Opções da Configuração do Prometheus. Nada foi gravado." seguida do texto do núcleo "Could not save data. Error: %s" (en-GB, porque o pt-BR é emulado); o `rules` do ativo não mudou. |
| ACL-03 | Passou | Leitor → Equipe técnica → Leitor: dois eventos "Permissão alterada", o detalhe com "Grupos (perfis): antes Leitor, depois Equipe técnica". |
| ACL-04 | Passou | Menu do leitor sem Regras, Configuração, Auditoria e Termos; a URL direta das Regras responde 403. |
| ACL-05 | Simulado | O contêiner não alcança o serviço de senhas vazadas: a primeira tentativa recebeu a recusa por falha fechada ("…o serviço de consulta não respondeu…"). Com o endereço do serviço trocado, só no arquivo instalado do descartável, por um servidor local que devolve o sufixo do hash de "password1234", a recusa foi "Esta senha aparece em vazamentos de dados conhecidos e não pode ser usada. Escolha outra.". O arquivo foi restaurado depois. |
| ACL-06 | Passou | Os dez títulos traduzidos ("Opções das prospecções do Prometheus", "Opções da delegação do Prometheus"…), nenhuma chave crua. |
| ACL-07 | Passou | "Encerrar a prospecção": Allowed só para Líder Responsável (11) e Coordenação (12); os outros grupos "Not Allowed (Inherited)"; Super User por ser Super User. |
| ACL-08 | Passou com ressalva | Entrada recusada com "You do not have access to the Administrator section of this site.": a frase é do núcleo, em en-GB, porque o pt-BR do descartável é a cópia emulada do en-GB; o texto em português se confere com o pt-BR oficial na AL_XAVIER. |
| ACL-09 | Passou | `lider1.teste`: 403 nas versões do questionário. |

## 3.9 Saúde dos plugins

| Passo | Resultado | Observação |
| --- | --- | --- |
| SAU-01 | Passou | Com o plugin desligado, o painel avisa: "O plugin “Sistema - Prometheus: ficha” está desligado. Enquanto estiver, as transições do Prometheus são recusadas, (…) a auditoria das permissões e do lote de usuários e o limite de horas da sessão. Ligue-o em Sistema > Plugins." Religado, o aviso some. |
| SAU-02 | Passou | "O plugin “Fluxo de trabalho - Prometheus: regras das transições” está desligado. Enquanto estiver, as transições do Prometheus passam sem conferir os requisitos e não entram no histórico de status. (…)" Religado, o aviso some. |

## 3.10 Termos

| Passo | Resultado | Observação |
| --- | --- | --- |
| TER-01 | Passou | "Registro salvo."; "Termo fictício da regressão" (`termo_ficticio_regressao`) na lista, Ativo. |
| TER-02 | Passou | Prévia do `docs/termos/dicionario.json`: "0 termos novos, 0 termos ganham sinônimos proibidos, nenhum termo removido (1 termo do cadastro fica como está)."; sem o botão Importar; o termo do TER-01 continua. |
| TER-03 | Passou | Baixou `prometheus-termos.zip` com `docs/termos/dicionario.json`, que traz `termo_ficticio_regressao`. |

## 3.11 Empresas e contratos anteriores

| Passo | Resultado | Observação |
| --- | --- | --- |
| EMP-01 | Passou | "CNPJ inválido: confira as 14 posições e os dígitos verificadores." com a lista "Corrija os campos (1): CNPJ → Ir"; CNPJ, razão social e UF digitados continuam. |
| EMP-02 | Passou com ressalva | "Registro salvo."; Sigla ABI só leitura ("Gerada pelo sistema na primeira empresa da raiz; herdada pelas unidades."); Segmento "Indústrias de transformação" só leitura; a criação na trilha traz "Sigla da raiz: ABI". Ressalva: o Segmento é um campo cinza só de leitura, sem ícone de cadeado (o roteiro antigo já descrevia assim; na rodada de 21/12 o passo C-02 foi tomado por "travado"). |
| EMP-03 | Passou | "Este CNPJ já está cadastrado: abrir a empresa." (também "…: Alfa Beta Indústria Ltda."); o link abre "Consulta: Alfa Beta Indústria Ltda", só leitura, e a ABI ficou sem check-out. |
| EMP-04 | Passou | Ao completar `11.222.333/0002-62` digitado devagar: "Matriz encontrada: Alfa Beta Indústria Ltda (ABI). Esta empresa entra como unidade dela, com a mesma sigla.", com o link "Copiar os dados da matriz"; a digitação não travou. |
| EMP-05 | Passou | "Nova unidade desta matriz" trouxe raiz, razão social, tipo, porte, fonte e CNAE; gravada com UF SP e sigla ABI, recuada (›) sob a matriz na lista. |
| EMP-06 | Passou | Sigla ABI2. |
| EMP-07 | Passou | A unidade gravou com EC; a matriz herdou a EC e a unidade aparece recuada sob ela. |
| EMP-08 | Passou | Gravou `A1.B2C.3D4/0001-93`, sigla GDT; a busca `a1b2c3d4` acha. |
| EMP-09 | Passou | CNAE 6201-5/01 na ABI: segmento "Informação e comunicação"; o filtro desse segmento acha a ABI (matriz); o de "Indústrias de transformação" não a acha (só a unidade 0002-62, que tem a própria CNAE 2930). Voltou à CNAE 2930-1/01. |
| EMP-10 | Passou | "Zeta Ômega Ltda" gravou com ZO; Excluir definitivamente pediu o motivo ("Excluir “Zeta Ômega Ltda” definitivamente? … O motivo fica na auditoria."), "Registro excluído definitivamente." e a trilha tem `exclusao_definitiva` com o motivo. "Zeta Ômega S.A." recebeu ZO2. |
| EMP-11 | Passou | Com as três contas: título "Alfa Beta Inovação S.A.", só leitura, aviso "Empresa inativa desde 22/12/2026, por Coordenação Fictícia: “Teste da ficha inativa”. Só consulta: reative para editar.", quadro Registro com Inativo e "Inativada em 22/12/2026 15:27 por Coordenação Fictícia", sem barra de preenchimento. Barra: coord "Mais ações (Reativar) \| Fechar"; admin também Excluir definitivamente; leitor só Fechar. Fora dos Bloqueios ativos. O aviso traz só a data (o roteiro dizia "data e hora": texto do roteiro corrigido). |
| EMP-12 | Passou | Mais ações › Reativar abre o mesmo diálogo da lista ("Reativar “Alfa Beta Inovação S.A.”? O registro volta às listas e seleções."); "Registro reativado."; a tela volta à lista e, aberta de novo, a ficha é de edição (Salvar, Inativar…). Texto do roteiro corrigido para dizer que volta à lista. |
| EMP-13 | Passou | Teta criada, inativada; como coord a ficha inativa só tem Reativar e Fechar; como admin, Mais ações › Excluir definitivamente pediu o motivo, excluiu, a trilha tem o motivo e a tela voltou à lista. |
| EMP-14 | Passou | Quadro Registro da ABI: "Empresa nova: Sim: sem contrato anterior nem prospecção Aceita nos últimos 3 anos." |
| EMP-15 | Passou | Pela barra da ABI, "Novo contrato anterior" (empresa já escolhida); `CA-2020-01`, 10/01/2020 escolhido no calendário (navegando ano e mês), PD&I, ISI SVP: "Registro salvo."; a aba mostra Contratos anteriores (1) e a ABI continua "Sim". |
| EMP-16 | Passou | `CA-2025-07`, 15/07/2025, Serviço tecnológico, ISI SVP: "Empresa nova: Não: contrato anterior de 15/07/2025, dentro dos últimos 3 anos.", também na unidade 0002-62. |
| EMP-17 | Passou | 23/12/2026 (amanhã) escolhido no calendário: "A data do contrato não pode ser futura."; número e data digitados voltam. |
| EMP-18 | Passou | ISI SVP, 01/08/2025: "Já há contrato ativo com este número nesta empresa e origem: abrir o contrato."; com IST EDI, grava. Antes da correção, o link "abrir o contrato" ia para `task=contrato.edit`, abria a edição e fazia o check-out do contrato, em vez da consulta (`view=leitura`), como o link do CNPJ repetido do EMP-03. Refeito na 3.48b: o link vai para a consulta (`view=leitura&ficha=contrato`): "Consulta: PRE-2020-01", campos travados, contrato sem check-out. |
| EMP-19 | Passou | A lista mostra número, empresa com a sigla ("Alfa Beta Indústria Ltda (ABI)"), data dd/mm/aaaa, natureza, origem e situação; filtros: origem IST EDI (1 linha), período 01/01/2025 a 31/07/2025 (só o CA-2025-07 de 15/07/2025; os campos continuam em dd/mm/aaaa), empresa (PAI: só o PRE-2020-01) e situação (Inativos: nenhum). |
| EMP-20 | Passou | Inativado com motivo; aberto pela lista (Inativos) e pela aba da ABI: título "CA-2020-01", só leitura, aviso "Contrato anterior inativo desde 22/12/2026, por Coordenação Fictícia: “Inativação fictícia do contrato”. Só consulta: reative para editar.", barra Mais ações (Reativar) e Fechar, sem "Tudo pronto para salvar". Reativado por Mais ações; volta a editar. |
| EMP-21 | Passou | O caminho do menu é Prometheus › Cadastros › Empresas; Novo, "Delta Épsilon Ltda" gravou com a sigla DE. |
| EMP-22 | Passou | Gravou com tipo Instituição de pesquisa e UF RJ, com porte e fonte do porte preenchidos: o roteiro não os citava e eles são obrigatórios ("Corrija os campos (2): Porte (critério ISI)…"); texto do roteiro corrigido. |

## 3.12 Contatos

| Passo | Resultado | Observação |
| --- | --- | --- |
| CON-01 | Passou | Barrado: a barra mostra "Faltam: Finalidade do tratamento" e a lista "Corrija os campos (1): Finalidade do tratamento" (com a frase do núcleo em en-GB, pelo pt-BR emulado); o aviso fixo "Não registre CPF, documentos pessoais ou dados de signatário aqui. Eles vão para a pasta 08_Restrito da prospecção." aparece no formulário. |
| CON-02 | Passou | "Informe o e-mail ou o telefone: ao menos um." |
| CON-03 | Passou | "Registro salvo."; a aba Contatos (1) da ABI lista o Contato Fictício Um (link que abre a consulta em janela). |
| CON-04 | Passou | O evento da trilha mostra "E-mail: [dado pessoal] → [dado pessoal]"; nenhum dos dois e-mails está na página. |
| CON-05 | Passou | Contato Fictício Dois gravado; a aba da ABI passa a Contatos (2). |
| CON-06 | Passou com ressalva | Recusado: "Não dá para excluir: há registros que dependem deste. (…) Contratos anteriores da empresa: 3 Contatos ligados à empresa: 2", cada item com link para a lista filtrada. Ressalva: a mensagem começa por "Registro 2:", o número interno, e não o nome da empresa. |
| CON-07 | Passou | Contato inativo: só leitura, aviso "Contato inativo desde 22/12/2026, por Coordenação Fictícia: “…”. Só consulta: reative para editar.", Mais ações só com Reativar. Com a ABI2 inativa, o Reativar é recusado: "Contato nº 4: A empresa está inativa: reative-a antes de reativar este registro." Reativada a ABI2, o contato reativa e volta a editar. |
| CON-08 | Passou | Com o Contato Fictício Um marcado, a barra tem Inativar (e, nos inativos, Reativar), sem Anonimizar; os dois funcionam com motivo. |

## 3.13 Privacidade (confirmação sem login: pacote 1.3.3)

| Passo | Resultado | Observação |
| --- | --- | --- |
| PRI-01 | Passou | O item "Pedidos de privacidade" está no menu do `admin.teste`; o pedido de Exportação ficou Pendente e o e-mail do núcleo chegou ao Mailpit com o link (`…/component/privacy/confirm?confirm_token=…`) e o código (texto do núcleo em en-GB, pelo pt-BR emulado). |
| PRI-02 | Passou | Sem sessão, o link abre "Confirmar o pedido de privacidade" com o texto, o código preenchido, o campo E-mail, "O código vale 24 horas a partir do envio do e-mail." e "Confirmar o pedido"; não pede login. Sem rolagem lateral a 360 px. |
| PRI-03 | Passou | E-mail errado e código com um caractere trocado: as duas recusas são "Não foi possível confirmar. Confira o e-mail e o código, ou peça um novo link a quem registrou o pedido." |
| PRI-04 | Passou | Com `Contato.Um.Novo@Exemplo.invalid`: "Pedido confirmado. A equipe vai atendê-lo e responder por e-mail." e "Você já pode fechar esta página."; o pedido fica Confirmed; o aviso do núcleo foi ao Super User (único com o aviso ligado); a trilha tem "Mudança de status · Pedido de privacidade nº 1", por Sistema, com o motivo da confirmação pelo titular. |
| PRI-05 | Passou | O mesmo link com o e-mail certo: a mesma recusa do PRI-03. |
| PRI-06 | Passou | Depois de apagar as tentativas (8 linhas, só no descartável), pedido de Remoção para `contato.dois@exemplo.invalid`: as cinco primeiras com o e-mail errado têm a recusa comum; a sexta: "… Novas tentativas a partir das 15:52." e "O botão volta às 15:52."; o e-mail certo dentro do prazo também é recusado (na mesma aba, o campo fica travado). A passagem do prazo foi simulada recuando 16 minutos as linhas de `#__prometheus_contatos_tentativa`; depois disso, confirmou. |
| PRI-07 | Passou | Conectado no site como `admin.teste`, o link abre o formulário do núcleo ("Confirmation Token"), sem a página do Prometheus. |
| PRI-08 | Passou | "Export Data" baixou `export-request-1.xml` com o grupo "Prometheus: contatos": nome, e-mail, telefone, finalidade, empresas e cargo ("ABI · Alfa Beta Indústria Ltda — Gerente de Inovação") e observações do Contato Fictício Um; nada do Dois. O pedido de Exportação não tem o quadro "O que será removido". |
| PRI-09 | Passou com ressalva | Quadro "O que será removido": "1 contato do Prometheus com este e-mail será anonimizado: …; as ligações com empresas ficam."; "Delete Data": "1 contato do Prometheus anonimizado."; o contato virou "Contato anonimizado nº 3", Anonimizado, sem e-mail, telefone, observações, finalidade e cargo, só consulta; a ABI continua listando-o; trilha "Anonimização" com "Pedido de privacidade nº 2". Ressalva: a aba da ABI diz "Contatos (1)" e lista as duas linhas (o anonimizado e o Contato Fictício Um). |
| PRI-10 | Passou | O diálogo pede motivo e avisa "Não se desfaz. Nome, e-mail, telefone e observações serão apagados. …"; Cancelar não mudou nada. |

## 3.14 Colaboradores e filas

| Passo | Resultado | Observação |
| --- | --- | --- |
| COL-01 | Passou | Apto a conduzir sem conta: "Quem é apto precisa de conta de acesso para aceitar a delegação."; sem a aptidão, "Registro salvo."; os rádios mostram "Não" e "Sim". |
| COL-02 | Passou | Com a conta `lider1.teste`, o nome veio da conta ("Líder Fictício Um"); "Registro salvo."; posição 1 da fila IA Cognitiva · Condução. A mesma conta num segundo colaborador: "Essa conta de acesso já é de outro colaborador." |
| COL-03 | Passou | Líder Fictício Dois na posição 1 da condução de Modelagem e Simulação; a de IA Cognitiva não mudou. |
| COL-04 | Passou | Com a área de apoio IA Cognitiva, o Dois entrou no fim (posição 2); a ficha mostra "IA Cognitiva · Condução · Posição 2 de 2"; trilha "Entrada na fila" (ordem 4 → 4,5). |
| COL-05 | Passou | Inativado o Um: sai da fila e o Dois sobe para 1; trilha "Saída da fila". Reativado, volta no fim (2). |
| COL-06 | Passou | Para a `coord.teste`, o campo Conta de acesso vem desabilitado (seleção travada, sem nome no envio). |
| COL-07 | Passou | A lista da sessão 2 mostra "Em reordenação por Coordenação Fictícia desde 22/12/2026 15:42."; ao abrir a fila: "Em edição por Coordenação Fictícia desde 22/12/2026 15:42. Você pode consultar; …". |
| COL-08 | Passou | A sessão 2 encerrou a reserva em Bloqueios ativos ("Fila de colaboradores nº 3"), reordenou e gravou com motivo; a sessão 1, ao salvar: "A fila mudou desde que você a abriu: nada foi gravado. Feche e reordene de novo a partir da ordem atual."; ficou a ordem da sessão 2. |
| COL-09 | Passou | Pede o motivo, grava "Teste de reordenação"; trilha "Reordenação da fila" com a ordem antes e depois e o motivo; "Voltar à ordem automática" devolve a ordem automática na tela (gravada no COL-11). |
| COL-10 | Passou | "A fila IA Cognitiva · Condução está sendo reordenada por Coordenação Fictícia desde 22/12/2026 15:44: nada foi gravado. Tente de novo quando a reordenação acabar."; a área ficou. |
| COL-11 | Passou | O diálogo "Esta ordem é igual à automática" diz o nome da fila e tem Cancelar, Fixar esta ordem e Manter automática; Cancelar não gravou; Fixar (com motivo) gravou e os dois ficaram "Ajuste manual"; Manter automática (com motivo) tirou as marcas ("Disponível"). |

## 3.15 Demanda e questionário

| Passo | Resultado | Observação |
| --- | --- | --- |
| DEM-01 | Passou | Porta 1, data de ontem (21/12/2026) pelo calendário, ABI por `11222333`: o bloco mostra UF RJ, porte PME, "Empresa nova: Não. Contrato anterior de 01/08/2025, dentro dos 3 anos." e as prospecções da raiz; sem campo Líder, o painel diz "Você (Líder Fictício Um), até a delegação aceita". Abriu a ficha em Triagem, ABI-001/2026 (A-1), Líder Fictício Um. |
| DEM-02 | Passou | Porta 4 sem a anterior: "Corrija os campos (1): Prospecção anterior: One of the options must be selected" (frase do núcleo em en-GB, pelo pt-BR emulado). |
| DEM-03 | Passou | Para o `admin.teste` aparece "Líder Responsável", que lista só os ativos aptos a conduzir (Coordenação, Líder Um, Líder Dois, Pré Um, Pré Dois; o colaborador sem aptidão não aparece). Sem ele: "Líder Responsável: One of the options must be selected", e o digitado continua; com o Líder Dois, gravou (prospecção 5), Líder Fictício Dois, "Líder com delegação aceita" pendente. |
| DEM-04 | Passou | "2 de 16 respondidas · Faltam: 3, 4, … 16 · → Ir"; o "→ Ir" leva à pergunta 3; as sem resposta ficam tracejadas, com o selo "Sem resposta". Antes da correção, a barra visível do progresso ficava vazia (value 0) com 2 respondidas. Refeito na 3.48b: com 2 respondidas, a barra visível está em 2 de 16. |
| DEM-05 | Passou | Revisão: "Dentro do perfil", área IA Cognitiva, apoio, natureza PD&I, maturidade "TRL 1 e CRL 1"; "Respostas gravadas: a qualificação foi preenchida."; a Qualificação mostra área, apoio, natureza, resultado e TRL. Refeito na 3.48b: a seção Qualificação mostra também "Questionário: Versão 2, em 22/12/2026 17:22, por Líder Fictício Um." (P-1) e "Ainda não respondido" na prospecção sem questionário, como pede o texto original do roteiro (RF-DEM-014). A cor verde não foi conferida. |
| DEM-06 | Passou | Rascunho "Registro salvo."; "Versão publicada: ela está em uso e a anterior foi arquivada."; a Versão 2 abre só leitura com o título "Versão 2 · Arquivada" e a barra com Fechar (a 360 px, atrás da engrenagem, sem rolagem lateral); a A-1 continua com o texto da versão 2. O texto original voltou publicando a versão 4. |
| DEM-07 | Passou | A-2 (ABI-003/2026, porta 2, pergunta 9 "Exige investimento não previsto"): resultado "Avaliar na reunião semanal" e a pendência "Decisão da Coordenação" no quadro. Na Triagem, o Líder vê a decisão travada (só a justificativa editável); a Coordenação gravou "Seguir com a prospecção", a pendência sumiu (4 de 6) e a A-2 continua em Triagem. |
| DEM-08 | Passou | `semprosp.teste`: UF, porte e contrato, com "Nenhuma prospecção desta raiz do CNPJ."; `lider1.teste`: a lista das prospecções da raiz (ABI-001 a 003/2026). |

## 3.16 Ficha, quadro, Triagem, exceção e dispensa

| Passo | Resultado | Observação |
| --- | --- | --- |
| TRI-01 | Passou com ressalva | Cabeçalho "Alfa Beta Indústria Ltda (ABI) · RJ"; cada pendência e cada feito tem a linha de explicação. Ressalva: na A-1 (questionário "Dentro do perfil"), o feito "Decisão da Coordenação" traz a explicação da pendência ("O questionário deu “Avaliar na reunião semanal”: a Coordenação registra…"), que não vale para ela. |
| TRI-02 | Passou | A janela traz só as pessoas, com o Líder só leitura no alto; a sessão 2 (`lider2.teste`) vê "Em edição por Líder Fictício Um desde 22/12/2026 15:52. …" e não edita; com o Contato Fictício Um como ponto focal, salvou e a pendência ficou feita (5 de 6). Fechar pelo × sem salvar (na A-2) deixou a prospecção sem check-out. |
| TRI-03 | Passou | Na A-2 com pendência: "Mudar para Apresentação" desabilitado; "4 de 6 feitos" e a lista do que falta; a 360 px sem rolagem lateral. |
| TRI-04 | Passou | Motivo vazio: "Informe o motivo." e Apresentação continua escolhida (a validação do navegador foi tirada para ver a recusa do servidor); com o motivo: "Status mudado fora do quadro; a exceção está no histórico."; Histórico com "Mudança de status fora do quadro" e o motivo (e uma linha "Mudança de status" no mesmo instante). O Líder não vê "Mudar como exceção" e a URL dá 403. |
| TRI-05 | Passou | Janela "Dispensar “Área e natureza” nesta prospecção?" com "ABI-004/2026 poderá ir para Apresentação sem este item. A dispensa vale até a prospecção sair da etapa Triagem…"; sem motivo: "Informe o motivo."; com motivo: "Requisito dispensado nesta prospecção." e a pendência deixa de contar; em Regras › Dispensas, Ativa e, depois da mudança para Apresentação (pela exceção), "Encerrada … o registro saiu da etapa.". O Líder não vê "Dispensar". |
| TRI-06 | Passou | "Dispensa encerrada." pela `coord.teste` e pelo `admin.teste`, e a pendência volta; diálogo "Encerrar a dispensa de “Ponto focal da empresa · ABI-005/2026”?", sem código. O `pmo.teste` não está em grupo de dispensa nesta instalação: posto na Coordenação só para este passo (e tirado depois), viu as dispensas da `coord.teste` sem caixa de seleção; as encerradas não têm caixa. |
| TRI-07 | Passou | A busca acha por "ABI-005" e "004/2026" e pelo motivo; "ABI" sozinho não acha nada; a coluna Requisito, o filtro e o diálogo mostram o nome; filtros Situação, Requisito e Concedida por e a ordenação funcionam. |
| TRI-08 | Passou | Com a `coord.teste` só no Leitor (pela tela de Usuários), a lista abre com as dispensas dela e ela encerra a sua ("Dispensa encerrada."). Não havia dispensa de outra pessoa para conferir que não a vê. Grupos devolvidos. |
| TRI-10 | Passou | Régua "Etapa 2 de 7 · Apresentação · desde 22/12/2026", um botão por etapa feita, sem rolagem lateral a 360 px; a janela mostra "Saiu de Triagem em 22/12/2026 às 15:54, por Coordenação Fictícia." e os campos. |
| TRI-11 | Passou | A tag nova gravou (industria_ficticia_de_verificacao) e foi reaproveitada na segunda prospecção. "Indústria" criou o código industria; "Industria" (mesmo código gerado, rótulo diferente) criou industria_2, sem recusa. Texto do roteiro ajustado: o caso do _2 é o rótulo que gera o mesmo código. |
| TRI-12 | Passou | A-4 (PROS-2026-0009): com "Fora do perfil", aviso "Ao salvar, a prospecção vai para Não aderente…" e botão "Salvar e encerrar como Não aderente"; gravou "Prospecção encerrada como Não aderente pela decisão da Coordenação."; Histórico com Mudança de status por Coordenação Fictícia; ficha com o bloco de encerramento e só o Editar das Observações. |
| TRI-13 | Passou | Feito na T-b (PROS-2026-0008), porque a T-c foi encerrada por engano do agente como Fora do perfil ao listar as opções. Justificativa vazia: "A decisão não foi gravada. O status não mudou… falta cumprir: Encaminhamento registrado na justificativa da aderência → Ir"; a decisão voltou na janela; ficou em Triagem. Com a justificativa: Não aderente. |
| TRI-14 | Passou | Como lider1, a Triagem da A-1 abre com a Decisão da Coordenação só leitura (só a Justificativa editável); um POST forjado com a decisão salva o resto e a decisão continua vazia no banco. Como coord, a Triagem da T-a (Apresentação) também mostra a decisão só leitura. |
| TRI-15 | Passou | Na A-2: área principal igual a uma das áreas de apoio; "A área escolhida também está em Áreas de apoio: tire-a de lá ou escolha outra área. → Ir" (antes, a frase do núcleo "Save failed with the following error:", em inglês pela emulação do pt-BR); o "→ Ir" foca a busca das Áreas de apoio. |
| TRI-16 | Passou | A-4: ficha com "Prospecção encerrada em 22/12/2026 como Não aderente", sem botões de mudança, só o Editar das Observações (coord e lider1); o Histórico abre (TRI-12). A URL da seção Triagem: "Prospecção encerrada: só as Observações se editam.", sem campos editáveis. |
| TRI-17 | Passou | A-4: Observações editadas e salvas ("Registro salvo."), linha Alteração no Histórico; lider1 abrindo ao mesmo tempo vê "Em edição por Coordenação Fictícia desde 22/12/2026 16:03…" com "Tentar de novo". |
| TRI-18 | Passou | Refeito na 3.48b: a aba Permissões da transição (Sistema › Fluxos de trabalho › Prospecção › Transições › Triagem → Não aderente) traz a ação "Executar transição" para cada grupo; negada pela tela à Coordenação, o ativo 126 ficou {"core.execute.transition":{"12":0}} e o botão "Marcar como não aderente" sumiu da ficha da coord. Na rodada anterior, com a mesma regra gravada direto no banco: a janela aberta pela URL recusa "Você não tem permissão para esta mudança de status."; a decisão "Fora do perfil" recusa com a mesma mensagem e não grava nada. Regra devolvida ({}) e o botão voltou. |
| TRI-19 | Passou | A lista de transições do fluxo Prospecção traz as da Triagem e da Apresentação (Mudar para Apresentação, Marcar como não aderente, Mudar para Demanda(s) identificada(s)) e as das etapas 3 a 6: Mudar para Definir fomento, Mudar para Proposta em elaboração, Mudar para Em avaliação, Registrar o aceite, Registrar a recusa e Registrar desistência. |
| TRI-20 | Passou | pmo abre a ficha pela lista; a janela de etapa que não vale para o status (etapa=aceite ou apresentacao na A-1, em Triagem) dá 404 "Não encontrado: o registro não existe ou esta tela não vale para ele no status atual.", sem chave crua; a seção do aceite pela URL recusa com a mensagem do aceite. |

## 3.17 Delegação da condução

| Passo | Resultado | Observação |
| --- | --- | --- |
| DLC-01 | Passou | A-1: Área já vem com IA Cognitiva e a fila dela; "1 de 20" etc. contra o limite, alinhamento ("Área principal", "Área de apoio"), "Sugerido" no primeiro abaixo do limite (Líder Dois) e "Exige justificativa" nos outros; um "Designar" por linha, sem botão na barra (só Cancel) nem rádio. A opção vazia "Escolha a área" existe; escolhida, a tela volta com IA Cognitiva (a área gravada). |
| DLC-02 | Passou | P-11 (ABI-008, sem questionário): o campo abre vazio "Escolha a área" com "A fila aparece depois que você escolhe a área.", sem fila, justificativa nem "Registrar a fila esgotada"; escolhida IA Cognitiva, a tela recarrega com a fila de IA Cognitiva. |
| DLC-03 | Passou | Com conducao.limite_por_lider = 1 desde agora, na P-11 (IA Cognitiva) a linha do Líder Um traz "1 de 1 Cheia" e "Exige justificativa". Sem justificativa: "Justificativa: obrigatória para quem está com a carga cheia, para quem não é o sugerido e com a fila esgotada. → Ir", com a linha marcada "Escolhido" de volta. Com "Conhece a empresa (fictício)" e dois cliques rápidos no Designar: uma delegação só (id 5) e um e-mail só ao designado. A mensagem de sucesso não foi lida neste passo (a navegação dos dois cliques); conferida no DLC-04. A pendente anterior (do primeiro ensaio) foi cancelada pela barra, com o motivo obrigatório. |
| DLC-04 | Passou | Na A-1, Designar no sugerido (Líder Dois): "Condução delegada. O Líder muda quando o designado aceitar."; Líder Dois foi ao fim da fila. E-mail "Delegação da condução da prospecção ABI-001/2026 aguarda sua resposta" a lider2, em pt-BR (idioma da administração dele). Minhas delegações com o número 1 no menu; Responder mostra o resumo (empresa, status, qualificação, quem delegou, carga); Aceitar: "Delegação aceita: você é o Líder da prospecção.". Como coord: Líder Fictício Dois no cabeçalho, 6 de 6 feitos com "Líder com delegação aceita" feito; Histórico "Delegação da condução: Líder Fictício Dois passou a conduzir", em nome de Líder Fictício Dois. |
| DLC-05 | Passou | P-12: cancelar e recusar pedem motivo (o diálogo não fecha sem ele). E-mail "Delegação da prospecção ABI-008/2026 cancelada" ao designado (lider1) no cancelamento da P-11; na P-12 o primeiro designado era a própria coord, que cancelou, e quem age não recebe aviso (AvisosPorEmail.php:75). Recusa de lider1 com motivo: "Delegação recusada. Quem delegou recebe o aviso." e e-mail "Delegação da prospecção ABI-009/2026 recusada" a coord. O Líder não mudou. As pendentes da Coordenação ficam em "Pendentes de resposta". |
| TRI-09 | Passou | Sessão 2 com lider2 (depois do DLC-04 o Líder da A-1 é o designado, Líder Dois): desmarcou o ponto focal e salvou; a sessão 1 (coord), com o botão ainda habilitado, clicou "Mudar para Apresentação": "O status não mudou: falta cumprir o que esta etapa pede… Ponto focal da empresa → Ir", com o ⓘ; ficou em Triagem. Ponto focal marcado de novo. |
| DLC-06 | Passou | A-1 levada à Apresentação ("Status mudado."). Filas por área › IA Cognitiva e "Delegar a condução" da P-13 mostram a mesma carga do Líder da A-1 (Líder Dois): 2 de 20 nas duas telas (no descartável ele já conduzia a A-admin, por isso 2 e não 1). |
| DLC-07 | Passou | A-3 = ABI-012 (registrada por lider1, pergunta 1 em Simulação…): "Sugerido o redirecionamento a Líder Fictício Dois: o primeiro que assumir vira Líder."; lider1 vê o aviso sem botão; lider2 vê "Assumir a condução", assume ("Condução assumida: você é o Líder da prospecção.") e vira Líder. Refeito na 3.48d e na 3.48e (descartável novo, instalação limpa, a prospecção PAI-002): o Histórico abre para os dois Líderes e mostra "Delegação da condução: Líder Fictício Dois passou a conduzir". Na 3.48b tinha falhado: os Líderes não tinham a aba Histórico. |
| DLC-08 | Passou | Limite 1; Líder Dois, Líder Um e Coordenação (com uma pendente na P-14) todos "Cheia" e "Exige justificativa" na P-13. A janela "Fila de IA Cognitiva esgotada" diz "Todos da fila estão com a carga cheia ou fora do tema. A decisão é da gestão e fica registrada como exceção."; gravou "Fila esgotada registrada como exceção."; Histórico "Exceção da fila esgotada" com a justificativa na coluna Motivo, sem designado. Limite devolvido a 20. |
| DLC-09 | Passou | P-14 (ABI-011) com delegação pendente à Coordenação: "Marcar como não aderente" (janela) gravou "Encerramento gravado: a prospecção mudou para Não aderente."; em Minhas delegações › Respondidas: "Cancelada pelo sistema: a prospecção foi encerrada como Não aderente."; e-mail "Delegação da prospecção ABI-011/2026 cancelada pelo sistema" ao designado. |
| DLC-10 | Passou com ressalva | Feito como coord: o lider1 não edita a Qualificação (só a Coordenação enquadra), texto do roteiro ajustado. Na P-16 (ABI-013, sugestão de redirecionamento aberta), a troca da área principal para IA Cognitiva fechou a sugestão com "Fechada pelo sistema: a área principal mudou para IA Cognitiva." (gravado na resposta da delegação); nenhum e-mail (Mailpit 11 → 11). Na P-11, trocar a área não cancelou a delegação pendente (id 5 continua pendente). Ressalva: a sugestão fechada e o motivo não aparecem em nenhuma tela que o agente achou (não está em Minhas delegações de ninguém nem na ficha); conferido no banco. |

## 3.18 Apresentação e temperatura

| Passo | Resultado | Observação |
| --- | --- | --- |
| APR-01 | Passou | A-1 como lider2 (o Líder depois do DLC-04). "Na empresa" sem visita nem ambientes: o envio é barrado no navegador (nenhum POST), com visita e ambientes obrigatórios. Completo (data de anteontem pelo calendário, visita, ambientes, percepções): "Registro salvo." e, ao reabrir, "Percepções gravadas em 22/12/2026 às 16:22. Com atraso". No "On-line", visita e ambientes somem e deixam de ser obrigatórios. |
| APR-02 | Passou | Pasta https://arquivos.exemplo.invalid/pasta e canal https://canal.exemplo.invalid/canal gravados; o quadro passou de 3 para 4 de 6 feitos, sem a linha "Pasta de trabalho e canal". |
| APR-03 | Passou | As seis respondidas (todas com 2 pontos): cabeçalho Quente; a janela Temperatura mostra as questões, respostas e pontos e "12 × fator 1,0 = 12,0 (Quente a partir de 7)", avaliada "22/12/2026, ao gravar as respostas"; nenhum campo para escolher a temperatura. Histórico (coord): "Mudança da temperatura: de não calculada para Quente". |
| APR-04 | Passou | Mudar só a 1ª resposta (12 → 11 pontos, continua Quente) não aparece no Histórico; na trilha da Auditoria (admin) sai "Recálculo da temperatura". Todas em 0 pontos: Histórico "Mudança da temperatura: de Quente para Fria". (Na trilha a coluna Registro mostra "com_prometheus_prospeccoes.prospeccao nº 4": achado da trilha já listado.) Refeito na 3.48b: o Registro sai "Prospecção nº N". |
| APR-05 | Passou | coord e admin: a janela Temperatura é só leitura, com "Quem responde: Líder Fictício Dois, o Líder da prospecção", sem "Responder às questões". A URL da seção: "Só o Líder da prospecção responde às questões da temperatura.". |
| APR-06 | Passou | Sem a data do resumo, o "Mudar para Demanda(s) identificada(s)" vem desabilitado e, forçado, recusa com "Resumo enviado à empresa → Ir" (linha própria no quadro). "Preencher" abre a janela da Apresentação com a data do resumo; com a data de ontem pelo calendário: "Status mudado.", Demanda(s) identificada(s); ao reabrir, 21/12/2026. |

## 3.19 Solução técnica, Valor, ticket e trilha (etapa 3)

| Passo | Resultado | Observação |
| --- | --- | --- |
| SOL-01 | Passou | P-1: ao digitar, Valor R$ 450.000,00 só leitura; grava; cabeçalho "Valor da prospecção R$ 450.000,00"; a janela mostra "Ponto médio da estimativa rápida" e "(R$ 380.000,00 + R$ 520.000,00) ÷ 2". |
| SOL-02 | Passou | O aviso "Ao salvar, a Coordenação recebe um aviso por e-mail." aparece acima de R$ 400.000,00 e some abaixo (390 mil: some; 410 mil: volta). Depois de salvar: "A faixa máxima (R$ 520.000,00) passa do ticket médio de referência (R$ 400.000,00). A Coordenação foi avisada por e-mail em 22/12/2026 às 16:27."; e-mail "ABI-014/2026: estimativa acima do ticket médio" à única conta da Coordenação; Histórico "Sistema · Aviso por e-mail" com a faixa e o ticket. |
| SOL-03 | Passou com ressalva | Regravar sem mudar não mandou e-mail (só os dois de 520 mil e 540 mil saíram); a faixa máxima 540 mil mandou e-mail novo e o Valor foi a R$ 460.000,00. Ressalva: ao reabrir com a faixa já avisada, a janela continua dizendo "Ao salvar, a Coordenação recebe um aviso por e-mail.", embora não vá sair e-mail. |
| SOL-04 | Passou | Na P-1, entre os feitos: "Justificativa estratégica — Não se aplica: o Valor não fica abaixo do mínimo." Na P-2 (R$ 125.000,00, prazo 5, sem data formal): "Justificativa estratégica" pendente; nenhum e-mail. |
| SOL-05 | Passou | P-8 (sem faixa), quadro "Para chegar a Definir fomento": "Valor da prospecção" pendente; o Líder só tem "Preencher" (nenhum "Dispensar"), a Coordenação tem "Dispensar" nas quatro linhas; "Preencher" abre a Solução técnica. |
| SOL-06 | Passou | Com "Enviar e-mail" = Não (Configuração global, pela tela): P-8 grava; "…passa do ticket médio… mas o aviso por e-mail não saiu para a única pessoa da Coordenação. Ele será tentado de novo na próxima vez que a Solução técnica for salva…"; nenhum e-mail; "Valor da prospecção" feito: "R$ 450.000,00, ponto médio da faixa." com "Ver a conta". |
| SOL-07 | Passou | "Enviar e-mail" = Sim; P-8 salva sem mudar: "a Coordenação recebeu o aviso por e-mail" e e-mail "ABI-021/2026: estimativa acima do ticket médio" a coord; Histórico "Sistema · Aviso por e-mail". |
| SOL-08 | Passou | pmo posto também na Coordenação (admin, ficha do usuário); P-8 salva sem mudar a faixa: só pmo.teste recebeu. |
| SOL-09 | Passou | Na faixa máxima R$ 600.000,00, coord e pmo receberam; salvar de novo sem mudar não mandou nenhum. pmo tirado da Coordenação. |
| SOL-10 | Passou | Antes: selo "Completa", com Modelo de contratação e Propriedade intelectual em "Ainda sem dado" (Não atende). Depois de Comercial (Contratação direta, sem fontes) e Proposta (prazo 5, bolsistas 0, PI Não, link): selo "Simplificada"; a janela Trilha mostra os quatro critérios com o valor, o limite e "Atende". |
| SOL-11 | Passou | Na P-2, "Data da apresentação formal — Dispensado pela trilha simplificada." entre os feitos; com a justificativa estratégica escrita, 4 de 4 feitos e "Mudar para Definir fomento" liberado. |
| SOL-12 | Passou | Com prazo 8: selo "Completa", Prazo "8 meses · Até 6 meses · Não atende", a data formal volta a pendente (3 de 4). Com 5: "Simplificada" e "Mudar para Definir fomento" mudou sem a data ("Status mudado."). |
| SOL-13 | Passou | Lista de Prospecções (coord) com as colunas Valor e Trilha; Valor ordena como número nos dois sentidos (R$ 125.000,00 < 250.000,00 < 460.000,00 < 490.000,00; "a calcular" no início do crescente e no fim do decrescente); P-1 R$ 460.000,00 Completa, P-2 R$ 125.000,00 Simplificada. Filtro Trilha "Simplificada": só a P-2; filtro Etapa "Definir fomento": P-2 e P-3. |

## 3.20 Comercial e Proposta (etapas 4 e 5)

| Passo | Resultado | Observação |
| --- | --- | --- |
| COM-01 | Passou | P-1 foi para Definir fomento ("Status mudado."); quadro "Para chegar a Proposta em elaboração" com Contratação definida, Papel de cada empresa e Valor por fonte de receita. |
| COM-02 | Passou | Comercial com "A definir" e Indústria/mercado R$ 459.999,99: ao digitar, "Soma das fontes: R$ 459.999,99 de R$ 460.000,00. Faltam R$ 0,01."; grava; Contratação e Valor por fonte continuam pendentes (0 de 3) e o botão desabilitado. |
| COM-03 | Passou | A fonte repetida: "Cada fonte de receita entra uma vez só, escolhida entre as ativas, com o valor em dinheiro."; com uma (R$ 460.000,00): "Igual ao Valor."; Papel da ABI escolhido na seção Empresa; 3 de 3 e "Status mudado." para Proposta em elaboração. |
| PRO-01 | Passou | P-1, Proposta: com "Sim" a cláusula aparece; grava; "Cláusula de propriedade intelectual acordada" pendente com "Preencher"; potencial feito ("Sim."); 4 de 5 e "Mudar para Em avaliação" desabilitado. Os rádios: "Sim" e "Não". |
| PRO-02 | Passou com ressalva | Com "Não" a cláusula some; com "Sim" e a cláusula, todos feitos e a P-1 foi para Em avaliação. Ressalva: o parceiro sai como "Gama Delta Tecnologia Ltda (GDT) · A1.B2C.3D4/0001-93 · ISI de outro DR · R$ 50.000,00", com o CNPJ no meio, que o roteiro não prevê (conferir qual é o esperado). |
| PRO-03 | Passou | P-9, Proposta (PI Não, prazo 8, bolsistas 0, link): a cláusula entre os feitos com "Não se aplica" e "O potencial de propriedade intelectual é Não.", contada no 5 de 5. |
| PRO-04 | Passou | P-9, parceiro ABI com R$ 10.000,00: "Parceiros de PD&I: Alfa Beta Indústria Ltda é a empresa principal desta prospecção e não pode ser também parceira de PD&I." com "→ Ir"; a linha digitada volta (empresa, tipo e valor); nada gravado. |
| PRO-05 | Passou | GDT vinculada à P-9 em Empresas ("Registro salvo."). Na Proposta, parceiro GDT: "Parceiros de PD&I: Gama Delta Tecnologia Ltda já é uma empresa vinculada a esta prospecção e não pode ser também parceira de PD&I." com "→ Ir". A aba Empresas mostra a coluna Principal com "Sim" para a ABI e "Não" para a GDT. |
| PRO-06 | Passou | Parceiro "Parceira Exemplo Instituto" (Outra instituição, R$ 5.000,00) gravou na Proposta. Em Empresas, vinculá-la: "Empresas vinculadas: Parceira Exemplo Instituto já é parceira de PD&I desta prospecção e não pode ser também vinculada." com "→ Ir". |
| PRO-07 | Passou | Na P-9, a seção Empresa só tem o papel da empresa principal (jform[papel_principal]); nenhum campo troca a principal. |
| PRO-08 | Passou | P-9 com potencial "Sim" sem cláusula: 4 de 5 e o botão desabilitado. Com "Cláusula fictícia de PI": todos feitos e a P-9 foi para Em avaliação. |

## 3.21 Aceite e quem encerra (etapa 6)

| Passo | Resultado | Observação |
| --- | --- | --- |
| ACE-01 | Passou | pmo na P-4: edita as seções ("Preencher"), sem "Registrar desistência"; a URL da janela volta à ficha com "Você não tem permissão para esta mudança de status." e nada grava. |
| ACE-02 | Passou | lider1 e coord veem "Registrar desistência" na P-4 e a janela abre; fechada sem confirmar, a P-4 continua em Proposta em elaboração. |
| ACE-03 | Passou | Na P-1, "Aceita": título "Mudar ABI-014/2026 para Aceita?", "Aceita é status final: depois, só o contrato, as receitas, a execução e o handoff mudam.", valor final sugerido R$ 460.000,00 e a data 22/12/2026 (dd/mm/aaaa). Confirmar vazio: barra "2 de 4 obrigatórios preenchidos · Faltam: Tipo da evidência, Evidência do aceite → Ir" e nenhum envio. |
| ACE-04 | Passou | Valor final R$ 540.000,00, E-mail, evidência fictícia; a evidência para em 500 caracteres (600 colados → 500); nenhum campo de anexo. "Aceite gravado: a prospecção mudou para Aceita."; Histórico com a Mudança de status em nome de Líder Fictício Um. |
| ACE-05 | Passou | Editar do Líder Responsável = Negado nas Opções das Prospecções (admin). Na P-10: sem Editar nas seções, com "Aceita", "Registrar a recusa" e "Registrar desistência" (e "Preencher" só nos itens do aceite); desistência com "Sem retorno": "Encerramento gravado: a prospecção mudou para Desistência.". Editar devolvido (Permitido, como estava). |
| ACE-06 | Passou | Encerrar a prospecção do Líder = Negado. Na P-11, sem "Aceita", recusa ou desistência; o quadro tem valor final, evidência e data sem "Preencher", e "Valor por fonte de receita" com "Preencher". A URL da seção aceite: "Você não tem permissão para esta mudança de status.". Encerrar devolvido. |
| ACE-07 | Passou | Na P-11, "Dispensar" em três itens (valor final, data, valor por fonte), nenhum na evidência. Pela URL com requisito=29 (evidência): a janela abre, e gravar recusa "Este requisito não se dispensa: ele está inativo ou não tem grupo de dispensa."; nada dispensado. |
| ACE-08 | Passou | P-9 Aceita ("Aceite gravado: a prospecção mudou para Aceita."). Em Registrar demanda, Parceira Exemplo Instituto: "Empresa nova: Sim. Sem contrato anterior nem prospecção Aceita nos últimos 3 anos."; ABI: "Não. Contrato anterior de 01/08/2025, dentro dos 3 anos."; cancelado. |

## 3.22 Encerramento sem conversão

| Passo | Resultado | Observação |
| --- | --- | --- |
| ENC-01 | Passou | P-6: desistência sem causa não muda nada (continua Apresentação); com "Sem retorno", data de hoje e lições: "Encerramento gravado: a prospecção mudou para Desistência."; ficha só leitura (só o Editar das Observações); cabeçalho "Causa principal Sem retorno" e "Decidida em 22/12/2026". |
| ENC-02 | Passou | A janela Encerramento da P-6 é só leitura: status, causa, data, lições e "Registrado por Líder Fictício Um, 22/12/2026 16:40"; só Observações tem Editar. |
| ENC-03 | Passou | P-3: escolhida a causa e Cancelar, nada grava (continua Definir fomento); com "Mudança de prioridade da empresa" e confirmação, Desistência com a causa gravada. |
| ENC-04 | Passou | P-5: "Registrar a recusa" com "Preço/orçamento": "Encerramento gravado: a prospecção mudou para Recusada.", causa gravada. |
| ENC-05 | Passou | Na exceção da P-4, com Recusada aparecem causa*, data da decisão* (sugerida 22/12/2026) e lições; somem com outro status. Sem a causa, a janela não envia e o foco vai à causa. Com "Escopo/solução técnica": "Status mudado fora do quadro; a exceção está no histórico.", Recusada, causa e data gravadas. |
| ENC-06 | Passou | P-7: "Fora do perfil" traz a causa "Fora de perfil", a data de hoje e as lições, com o botão "Salvar e encerrar como Não aderente"; "Encaminhar ou coexecutar" sugere "Outro". Gravou Não aderente ("Prospecção encerrada como Não aderente pela decisão da Coordenação."), causa no cabeçalho. |
| ENC-07 | Passou | leitor na P-8 (Demanda(s) identificada(s)) e na P-2 (Definir fomento): nenhum botão de Aceita, recusa, desistência, mudança ou edição. |

## 3.23 Aceita, contrato e handoff

| Passo | Resultado | Observação |
| --- | --- | --- |
| ACT-01 | Falhou | P-1 Aceita: a URL da seção comercial volta com "Prospecção Aceita: os dados das etapas anteriores ficam travados. Só o contrato, as receitas, a delegação da execução e o handoff ainda mudam." O Histórico abre para o lider1 (refeito na 3.48d e na 3.48e, descartável novo, prospecção levada à Aceita pelo banco: aba com os eventos, detalhe 200, trilha geral 403). Falhou no resto do esperado: em "Dados da prospecção" só Observações tem Editar (o roteiro pede Contrato e Observações) e a mensagem do travamento não aparece dentro dos Dados (achado 12). |
| ACT-02 | Passou | Sem o contrato, a barra da P-1 tem "Handoff" e não "Delegar a execução" (lider1 e coord). A URL da delegação da execução: "A passagem à execução ainda não está completa: faltam a data de assinatura, o valor por fonte ou a receita por ano.". |
| ACT-03 | Passou | Contrato da P-1: anos 2026 e 2027 sugeridos pelo prazo de 10 meses; com 500.000,00 + 39.999,99: "Faltam R$ 0,01." e grava (receita pendente); com 40.000,00: "Igual ao valor final.", itens feitos, e a barra ganha "Delegar a execução" (para a Coordenação; o lider1 não delega, a barra dele continua só com Handoff). A assinatura reabre como 22/12/2026. |
| ACT-04 | Passou com ressalva | pmo na P-1: data futura recusada ("A data não pode ser futura.") e a observação volta; os seis itens marcados com a data que a janela traz (hoje), "Feito em" e "Por" (PMO Fictício); sem anexo; observação até 2.000. Ressalva (texto do roteiro): com os seis marcados o handoff não conclui neste ponto, porque ainda falta a execução aceita ("O handoff conclui com todos marcados e a execução aceita"; quadro 9 de 10); a conclusão fica para depois do DLE (ver ACT-05). |
| ACT-05 | Passou | Feito depois do DLE-03 (o handoff só conclui com a execução aceita). Concluído: a P-1 sai de "Em andamento" e está em "Encerradas". Desmarcar pede motivo ("Desmarcar o item do handoff?…"): "Item desmarcado; ele volta a pendente."; volta a "Em andamento" e o quadro a 9 de 10. Remarcado: de novo concluído. |
| ACT-06 | Passou | coord e lider2 abrem o Handoff da P-1 e veem os itens (6 de 6), sem Marcar nem Desmarcar. |
| ACT-07 | Passou | P-9: contrato CT-2026-0002 com assinatura de hoje e receitas 200.000,00 + 50.000,00 ("Igual ao valor final."); como coord, "Delegar a execução" sem aviso de troca nem campo do motivo (primeira delegação da execução). |

## 3.24 Delegação da execução

| Passo | Resultado | Observação |
| --- | --- | --- |
| DLE-01 | Passou | Título "Delegar a execução: ABI-014/2026"; Área vazia "Escolha a área"; "A fila aparece depois que você escolhe a área."; sem fila. |
| DLE-02 | Passou | IA Cognitiva: o Líder (Líder Um) primeiro com "Líder desta prospecção", "Sugerido" e "0 de 5"; depois a fila de execução (Líder Dois, "Exige justificativa"). Designar no Líder Um: "Execução delegada. O responsável pela execução muda quando o designado aceitar."; e-mail "Delegação da execução da prospecção ABI-014/2026 aguarda sua resposta"; quadro "Delegada a Líder Fictício Um em 22/12/2026; aguarda o aceite." com "Ver a delegação"; cabeçalho "Execução · Líder Fictício Um · Aguarda o aceite". |
| DLE-03 | Passou | Minhas delegações do lider1 com a coluna "O quê" = Execução (filtro com Condução e Execução); recusa com motivo: "Delegação recusada. Quem delegou recebe o aviso."; e-mail "Delegação da prospecção ABI-014/2026 recusada" a coord; a barra volta a oferecer "Delegar a execução". Nova delegação e aceite: "Delegação aceita: você é o responsável pela execução da prospecção."; cabeçalho "Execução Líder Fictício Um"; a linha do quadro feita: "Líder Fictício Um, aceita em 22/12/2026". Com isso, "Handoff concluído em 22/12/2026" e 10 de 10. |
| DLE-04 | Passou | "A execução está com Líder Fictício Um desde 22/12/2026. Uma nova delegação aceita troca o responsável."; "Motivo da troca do responsável *" acima da Área, com a explicação; linha do Líder Um: "Líder desta prospecção", "Responsável atual", "1 de 5", "Já é o responsável: não se escolhe de novo", sem "Sugerido" nem "Exige justificativa"; "Sugerido" no Líder Dois. |
| DLE-05 | Não se aplica no descartável | A fila de execução de IA Cognitiva só tem o sugerido (Líder Dois) além do responsável atual, que não se escolhe; o roteiro manda pular. |
| DLE-06 | Passou | Designar o sugerido sem motivo: "Motivo da troca do responsável: obrigatório para delegar a execução que já foi aceita por alguém." com "→ Ir", que foca o campo; a linha escolhida volta ("Escolhido"); nada delegado. |
| DLE-07 | Passou | Com o motivo, Designar o sugerido (Líder Dois) sem justificativa: "Execução delegada…"; e-mail a lider2. Depois do aceite, cabeçalho "Execução Líder Fictício Dois". Histórico (coord): uma linha "Troca do responsável pela execução: Líder Fictício Um → Líder Fictício Dois" com o motivo, sem "Alteração" para essa troca. |
| DLE-08 | Passou | Trilha filtrada por "Troca do responsável pela execução": a linha da P-1; o detalhe tem o motivo e "Pessoa: Líder Fictício Um → Líder Fictício Dois". Refeito na 3.48b: num evento igual da troca, gravado no descartável refeito, "Campos alterados" mostra "Execução: Líder Fictício Um → Líder Fictício Dois" e a data como 20/12/2026 → 22/12/2026, e o Registro sai "Prospecção nº 1" (pelo número: limitação, achado 4). |
| DLE-09 | Passou | Com o value do único "Designar" trocado pelo do responsável atual (Líder Dois, 5): "Esta pessoa já é o responsável pela execução desta prospecção: escolha outra pessoa da fila."; nada delegado. |
| DLE-10 | Passou | Com execucao.limite_por_responsavel = 1 desde hoje, "Delegar a execução" da P-9 (IA Cognitiva): Líder Dois (responsável pela P-1) com "1 de 1", "Cheia" e "Exige justificativa". Filas por área › IA Cognitiva › Execução conta a execução: Líder Dois 1 de 1 "Carga cheia". Limite devolvido a 5. |
| REG-12 | Passou | A vigência anterior à do DLE-10 está encerrada e o "Até" mostra 22/12/2026, o último dia em que valeu (a seguinte começou no mesmo dia, às 16:49, por isso não é a véspera). |

## 3.25 Lista de Prospecções e "Minhas"

| Passo | Resultado | Observação |
| --- | --- | --- |
| LIS-01 | Passou | lider1, "Só as minhas" em andamento: as abertas em que é Líder, responsável ou quem registrou; a P-1 (handoff concluído) fica fora e entra com "Todas", junto com as encerradas. A 360 px, etiquetas "Situação: Todas" e "Minhas: Só as minhas" com ×. |
| LIS-02 | Passou | pmo, "Só as minhas": GDT-001 (P-13) e PAI-003, que ele registrou (a Delta Épsilon não tem prospecção). |
| LIS-03 | Passou | lider2, "Só as minhas": P-13, A-1 (ABI-001), A-3 (ABI-012) e ABI-002, que conduz; com "Todas" entra a P-1 (responsável pela execução desde o DLE-07; ela está encerrada pelo handoff concluído). |
| LIS-04 | Passou | leitor, "Só as minhas": vazia com "Nenhuma prospecção em que você seja o Líder, o responsável pela execução ou quem registrou a demanda. Tire o filtro Minhas para ver todas." |
| LIS-05 | Passou | lider1, coord e leitor: Situação padrão "Em andamento" (e Minhas vazio). |

## 3.26 Sessão

| Passo | Resultado | Observação |
| --- | --- | --- |
| SES-01 | Passou | Sessão de 7 min, lider2 digitando a cada minuto por 4 min na seção Observações: a pílula ficou em "Sessão 7 min" a cada digitação, sem aviso. Parado desde 183 s, o aviso "Sua sessão termina em 5 minutos por falta de uso." com "Continuar conectado" veio aos 312 s (captura SES-01-aviso-1280). Tempo de sessão devolvido a 15. |
| SES-02 | Falhou | Duas abas: aviso nas duas; "Continuar conectado" numa tirou o aviso das duas, sem sair. Ao vencer (refeito com 3 min), as duas voltaram à entrada (182 s e 192 s), mas só a primeira a chegar mostrou "A sessão terminou depois de N minutos sem uso. Entre de novo."; a outra entrou sem mensagem (o cookie do motivo é lido uma vez). O roteiro espera a mensagem nas duas. Reclassificado na 3.48b; fica para depois (PEN-226, achado 11). |
| SES-03 | Passou | Menu do usuário: "Sem uso: a sessão termina em 7 minutos" e "Limite: amanhã às 08:54"; pílula "Sessão N min". Limite do dia não muda ao digitar (mesmo horário antes e depois do SES-01). |
| SES-04 | Não se aplica no descartável | Opcional; exige ficar perto do limite de 1 hora de uso, que não cabe no tempo da conferência (o limite do dia aparece no menu, SES-03). |

## 3.27 Permissões de consulta

| Passo | Resultado | Observação |
| --- | --- | --- |
| PER-01 | Passou | leitor: Empresas, Contratos anteriores e Contatos com a lista sem botões e a ficha só leitura (nome no título, nenhum campo editável, só Fechar). A URL task=empresa.edit&id=2 abre a ficha só leitura, sem check-out (a ABI não fica bloqueada). |
| PER-02 | Passou | leitor: a lista e as fichas da A-1, A-4, P-1 (Aceita) e P-6 sem nenhuma ação (Registrar demanda, Preencher, Editar, Mudar, Dispensar, Delegar, Designar, Confirmar, Marcar, Minhas delegações); as janelas Valor, Trilha, Encerramento e Handoff abrem (200) sem botão de ação. |
| PER-03 | Passou | semprosp abrindo a ficha da P-1 pela URL: 403 "You don't have permission to access this." (frase do núcleo, em inglês pela emulação do pt-BR; no pt-BR oficial, "Você não tem permissão para acessar isto."). |

## 3.28 Celular

| Passo | Resultado | Observação |
| --- | --- | --- |
| CEL-01 | Passou com ressalva | A 360 px, claro e escuro, 29 telas sem rolagem horizontal: Empresas (lista, ficha da ABI, Nova), Contatos (lista, ficha, anonimizado), Colaboradores, Pedidos de privacidade, Prospecções com "Só as minhas", Registrar demanda, fichas em Triagem, Apresentação, Recusada e Aceita, as janelas das seções (Empresa, Apresentação, Temperatura, Solução técnica, Comercial, Proposta, Aceite, Encerramento, Contrato, Handoff), Minhas delegações, Dispensas, Versões; listas em cartões; pílula da sessão na barra inferior ao lado do menu do usuário. Não refeitos a 360 neste passo: diálogos (motivo, Reordenar, ordem automática), página de confirmação do site, Designar e as recusas com "→ Ir" (vistos a 1280 nos passos próprios). |

## Achados

Os nove achados da primeira rodada foram corrigidos na rodada 3.48b, dentro do pacote 1.3.3, e conferidos no descartável com Playwright (passos marcados "Refeito na 3.48b"):

1. **TEL-04:** a barra de preenchimento conta as seleções com busca (`choices`); o `<select>` original fica escondido, e a barra agora olha o `.choices` em volta dele.
2. **TEL-05:** a coluna Status ordena pela ordem dos status. Os estágios ganham `ordering` na criação e, no fluxo já instalado, uma vez só, nos que estão em 0. As etiquetas × dos filtros aparecem também no computador.
3. **BLQ-05:** a recusa por posse vencida mostra os rótulos dos domínios e as datas da tela, e a lista de erros não toma mais a linha da recusa por campo com erro. Limitação: o CNPJ sai sem máscara (a máscara é do domínio das Empresas).
4. **APR-04 e DLE-08, trilha:** o Registro sai "Prospecção nº N", "Delegação nº N", "Demanda nº N", sem o contexto técnico; "Campos alterados" com rótulos, datas da tela e o nome do colaborador no lugar do id. Limitações:
   - o Registro da prospecção sai pelo número, não pelo código, porque a Auditoria fica abaixo das Prospecções e não pode perguntar a elas (Deptrac), e as Prospecções não têm `FonteDeRelacao`;
   - campos técnicos sem rótulo no formulário (id, raiz, ordem, situação) continuam pelo nome;
   - o CNPJ continua sem máscara.
5. **"Usado em"** sem "(com_prometheus_empresas)", também no banco já instalado (`sql/updates` da Configuração).
6. **REG-06 e REG-10:** o valor `limitado` sai no formato decimal do idioma ("7,5"), e a lista do cancelamento sai formatada.
7. **EMP-18:** o link "abrir o contrato" vai para a consulta, sem check-out. Ele é montado pelo `Route`, como o do CNPJ repetido, e não pelo `Referencia::link()`, porque a mensagem com HTML passa pelo filtro da fila de mensagens.
8. **DEM-04:** a barra visível do questionário avança.
9. **TRI-18:** o `access.xml` das Prospecções tem a seção `transition`, e as permissões da transição se editam pela tela; a ACL gravada antes se mantém.

Também corrigido na 3.48b:

- **DEM-05:** a seção Qualificação mostra a versão do questionário e quem respondeu, ou "Ainda não respondido" (RF-DEM-014). O texto original do roteiro voltou.

Corrigido nas rodadas 3.48c a 3.48e:

10. **ACT-01 e DLC-07: o Líder não via o Histórico da prospecção.** A aba exigia `core.manage` na Auditoria. Agora a aba Histórico e o detalhe de cada evento dela são de quem abre a ficha do registro, e quem decide é o componente dono, pelo evento `onPrometheusLeituraDoRegistro`, com a mesma regra do controlador que abre a ficha (desde a 3.48e, o próprio controlador responde: só leitura onde a ficha abre só para leitura, senão a permissão de editar, `core.edit`, e a recusa do registro inativo onde a ficha a faz; na Configuração, também a visão, que fora das Cotações exige `core.create`; nas Prospecções, `core.manage`) e o registro existindo. Por isso, nas fichas que só abrem para edição (Colaboradores, Cotações, domínios, valores, moedas, parâmetros, requisitos e termos), o Histórico é só de quem pode editar e, nas que recusam o inativo (Colaboradores, Configuração, Regras e Termos), nunca do registro inativo. Sem resposta do dono, 403: eventos de permissão da ACL, de exclusão definitiva, sem registro e de contexto sem ficha (delegação, demanda, grupos). A trilha inteira continua só para quem consulta a Auditoria. No contato anonimizado, o motivo da inativação só aparece ao Administrador. Conferido com Playwright num descartável novo (instalação limpa, 3.48d, refeito na 3.48e):
    - lider1 abre o evento da prospecção (200) e recebe 403 nos eventos de permissão das Prospecções (dois), de exclusão definitiva de um domínio, da delegação, da demanda e do grupo de usuários, todos pela URL direta; o id que não existe dá 404;
    - Líder (lider1), Leitor e Financeiro recebem 403 no evento de um colaborador ativo (a ficha do colaborador só abre para edição, e eles não têm `core.edit` nos Colaboradores; achado da revisão da 3.48d); o lider1 abre o evento da empresa;
    - Financeiro recebe 403 no evento da cotação (a ficha da cotação só abre para edição, e ele não tem `core.edit` na Configuração; na 3.48d, abria);
    - colaborador inativado com motivo: o evento da inativação dá 403 à Coordenação e ao Administrador pela regra do dono (a ficha recusa "Colaborador inativo não se edita: reative antes."), conferido com a consulta à trilha negada aos dois só no descartável; com a trilha, como na instalação, os dois o abrem por ela;
    - pela regra do dono, sem a trilha: Coordenação recebe 403 no evento da cotação e abre o do colaborador ativo; o Administrador abre os dois; na ficha, a aba Histórico do colaborador ativo aparece à Coordenação, e o lider1 nem abre a ficha ("Edit not permitted.");
    - um usuário interno de um grupo de conferência, com `core.manage` negado nas Prospecções, recebe 403 no evento da prospecção, na aba Histórico pela URL direta, na exclusão, na permissão e na trilha geral, e abre o evento da empresa;
    - Coordenação, que consulta a trilha geral pelo perfil, abre o evento de permissão, o da cotação e o do colaborador inativo pela trilha (comportamento mantido);
    - contato inativado com motivo e com a anonimização simulada na trilha (o evento `anonimizacao` gravado pelo banco): o motivo não aparece na aba Histórico da ficha ao lider1 nem à Coordenação; aparece ao Administrador. No detalhe do evento aberto pela trilha geral, a Coordenação o vê, porque consulta a trilha (mantido).

Corrigido na revisão final (conferido com Playwright num descartável novo, instalação limpa):

- `privacidade.tentativas` e `privacidade.tentativas_minutos` são do tipo "Inteiro positivo": a vigência com 0 é recusada ("Número inteiro, de 1 em diante."), e a com 3 grava.
- O motivo da inativação do contato anonimizado segue a mesma regra na aba Histórico e no detalhe do evento: aparece à Coordenação e ao Administrador, que consultam a trilha, e não ao lider1 (nem à Coordenação com a trilha negada só no descartável).
- O limite de tentativas da confirmação conta o IPv6 pelo prefixo /64 (o IPv4 continua inteiro); conferido só pela função, porque o descartável não recebe pedidos por IPv6.

Achados que ficam abertos:

11. **SES-02: com duas abas, só a primeira a chegar à entrada mostra o motivo** da sessão vencida (o cookie do motivo é lido uma vez). Registrado como PEN-226, para depois.
12. **ACT-01: na prospecção Aceita, a janela "Dados da prospecção" não segue o roteiro.** Só Observações tem Editar (o roteiro pede também o Contrato, que hoje se preenche pelo quadro, ACT-03) e a mensagem do travamento só aparece na ficha e na URL direta da seção, não dentro dos Dados. Fica para o Bruno decidir: corrigir a janela ou o texto do roteiro, com base no RN-72 e na especificação da 3b.

Para olhar (passaram com ressalva; podem ser defeito):

- **SOL-03:** a janela diz "Ao salvar, a Coordenação recebe um aviso por e-mail." mesmo quando a faixa já foi avisada e nenhum e-mail vai sair.
- **DLC-10:** a sugestão de redirecionamento fechada pelo sistema (área principal mudou) não aparece em nenhuma tela; o motivo fica só na resposta da delegação.
- **TRI-01:** na A-1, o feito "Decisão da Coordenação" traz a explicação da pendência, que não vale para ele.
- **PRI-09:** o texto do quadro "O que será removido".
- **CON-06:** a recusa da exclusão começa por "Registro 2:", o número interno, e não o nome da empresa.

Ressalvas menores, sem defeito claro:

- **REG-03:** o link da consulta.
- **EMP-02:** a trilha.
- **ENC:** a exceção grava também "Mudança de status".
- **PRO-02:** o parceiro sai com o CNPJ no meio da linha.
- **REG-06:** a recusa leva também a linha "Nenhum evento nesta lista.".

Correções do texto do roteiro (commit próprio da primeira rodada): INS-05, DAT-02, BLQ-01, EMP-11, EMP-12, EMP-22, TRI-11, TRI-09, DLC-10, ACT-03 e ACT-04/05. Na 3.48b, TEL-05, DEM-05 e DLC-07 voltaram ao texto original, e a seção BLQ ficou coerente (usa a empresa ABI, depois da 3.11).

## Estado deixado

Descartável desmontado ao fim (`docker compose -p conf348 down -v`), também depois da rodada 3.48b. Durante a rodada, o que se mudou para um passo voltou ao fim dele:

- limites de condução e execução;
- grupos do `pmo.teste`;
- permissões do Líder;
- envio de e-mail;
- tempo de sessão de volta a 15 minutos.
