# Roteiro de regressão do Prometheus

Versão do roteiro: pacote 1.3.5 (ADR 0023).

## 1. Para que serve

É o roteiro único que o agente roda com Playwright a cada pacote: na conferência, num Joomla descartável, e na instalação da AL_XAVIER, sempre com o pacote de idioma pt-BR oficial. Ele junta os passos que ainda valem dos roteiros das entregas 1, 2 e 3 (`entrega-1.md`, `entrega-2.md`, `entrega-3a.md`, `entrega-3a-acabamento.md`, `entrega-3b.md`, `entrega-3b-acabamento.md` e `entrega-3b-acabamento-2.md`), reescritos com o texto que a tela mostra hoje, e os passos dos pacotes 1.3.3 a 1.3.5. Os roteiros antigos ficam como estão, como registro da verificação de cada entrega.

Regras do roteiro:

- **Cada pacote atualiza este roteiro** no mesmo PR que muda o comportamento: passo novo para o que mudou, passo reescrito quando o texto da tela muda, passo tirado quando a decisão o superou.
- **O ID de cada passo é fixo.** Passo novo recebe o próximo número da área; passo tirado deixa o número sem uso. O relatório de cada rodada diz, por ID, se passou, falhou ou não se aplicou, e por quê.
- **Ao Bruno vão só as decisões** (seção 5) e os passos que falharam.

### 1.1 Como ler cada passo

| Marca | Quer dizer |
| --- | --- |
| **Super User** | Só a conta Super Users faz o passo. As contas `.teste` recebem 403 em Sistema › Gerenciar › Extensões, Sistema › Configuração global, Sistema › Fluxos de trabalho e no "Executar tarefa" das Tarefas agendadas. |
| **Só no descartável** | O passo pode apagar dado real se a proteção falhar. Na AL_XAVIER, só com o ok escrito do Bruno. |
| **Opcional** | Depende de data, de espera longa ou de idioma instalado; o relatório diz se foi feito. |
| "→ Ir" | O link da mensagem de recusa que rola até o campo e põe o foco nele. |
| Datas | Nos campos e fora deles, sempre dd/mm/aaaa (com hora, dd/mm/aaaa hh:mm) em pt-BR. "<data>" nos resultados esperados quer dizer uma data nesse formato; "hoje", o dia da rodada. |

Na AL_XAVIER, que já tem os dados das rodadas anteriores, o passo que cria o que já existe vira conferência: abre-se o registro e confere-se o esperado. O relatório marca o passo como "adaptado".

## 2. Preparação

### 2.1 Endereços

| O quê | Endereço |
| --- | --- |
| Administração | <http://localhost:8080/administrator/> |
| Site (só a confirmação do pedido de privacidade) | <http://localhost:8080/> |
| Caixa de e-mails de teste (Mailpit) | <http://localhost:8026/> |

O navegador do Playwright abre uma sessão por conta. Para duas pessoas ao mesmo tempo, usa dois contextos. Celular é 360 × 800 px; computador é 1280 px. Antes da rodada, as mensagens antigas do Mailpit são apagadas.

### 2.2 Idioma

- O idioma da administração é o pt-BR oficial, o mesmo da AL_XAVIER (6.0.3 ou mais novo), instalado pelo pacote de idioma do Joomla. A cópia do en-GB só serve para en-US e es-ES.
- No Joomla descartável, o plugin `system/guidedtours` fica desligado.
- Texto do núcleo que o pacote pt-BR não traduz sai como o pacote de idioma o traz. Não é falha do Prometheus. Ele só muda com um pacote de idioma novo (passo CFG-13).

### 2.3 Contas

Todas fictícias, no domínio `exemplo.invalid`. A senha é digitada por quem cria a conta e fica fora do repositório, de log e de captura. No Joomla descartável, as contas se criam pela linha de comando antes do pacote, por causa da consulta de senhas vazadas (seção 15 do `AGENTS.md`).

| Conta | Nome | Grupo | Colaborador |
| --- | --- | --- | --- |
| `admin.teste@exemplo.invalid` | Administrador Fictício | Administrador do sistema | não |
| `coord.teste@exemplo.invalid` | Coordenação Fictícia | Coordenação | sim (seção 2.5) |
| `leitor.teste@exemplo.invalid` | Leitor Fictício | Leitor | não |
| `lider1.teste@exemplo.invalid` | Líder Fictício Um | Líder Responsável | sim (passo COL-02) |
| `lider2.teste@exemplo.invalid` | Líder Fictício Dois | Líder Responsável | sim (passo COL-03) |
| `empresa.teste@exemplo.invalid` | Empresa Fictícia | Empresa / Parceiro convidado | não |
| `pmo.teste@exemplo.invalid` | PMO Fictício | PMO de PDI | não |
| `semprosp.teste@exemplo.invalid` | Conta sem acesso às Prospecções | grupo próprio, sem ligação com "Prometheus: interno", que abre Registrar demanda e Empresas mas não tem a ação de gerenciar as Prospecções | não |

Quem cria: o Super User cria `admin.teste`; o `admin.teste` cria as outras em Usuários › Gerenciar › Novo. Na AL_XAVIER, criar conta nova exige o ok do Bruno.

### 2.4 Dados dos cadastros

Os CNPJs têm dígitos verificadores válidos e não são de empresa real. Eles se criam nos passos das seções 3.11 e 3.12, na ordem do roteiro.

| Uso | CNPJ | Razão social | Sigla |
| --- | --- | --- | --- |
| Matriz com contratos e contatos | `11.222.333/0001-81` | Alfa Beta Indústria Ltda | ABI |
| Unidade da matriz acima | `11.222.333/0002-62` | (vem da matriz) | ABI |
| Sigla repetida | `44.555.666/0001-81` | Alfa Beta Inovação S.A. | ABI2 |
| Unidade cadastrada antes da matriz | `77.888.999/0002-62`, depois `77.888.999/0001-81` | Epsilon Componentes Ltda | EC |
| CNPJ alfanumérico | `A1.B2C.3D4/0001-93` | Gama Delta Tecnologia Ltda | GDT |
| Sigla reservada depois da exclusão | `99.000.111/0001-65`, depois `55.666.777/0001-81` | Zeta Ômega Ltda e Zeta Ômega S.A. | ZO e ZO2 |
| Excluída pela ficha | `33.444.555/0001-81` | Teta Exemplo Ltda | — |
| Cadastrada pelo PMO | `55.666.778/0001-26` | Delta Épsilon Ltda | DE |
| Parceira de PD&I | `77.665.544/0001-05` | Parceira Exemplo Instituto (tipo Instituição de pesquisa) | PEI |
| CNPJ com dígito errado | `11.222.333/0001-82` | — | — |

Contatos: "Contato Fictício Um" (`contato.um@exemplo.invalid`), "Contato Fictício Dois" (`contato.dois@exemplo.invalid`, telefone `(21) 90000-0001`) e "Contato Fictício Três" (`contato.tres@exemplo.invalid`). CNAE: `2930-1/01` (seção C) e `6201-5/01` (seção J).

Textos livres: frases curtas como "Teste fictício da regressão". Nenhum documento, CPF ou dado pessoal real em nenhum campo.

### 2.5 Depois da seção 3.14 e antes da 3.15 (Entrada)

Como `admin.teste`, depois da seção 3.14 (o `lider1.teste` e o `lider2.teste` viram colaboradores no COL-02 e no COL-03). O item 1 vem depois do COL-02 de propósito: a `coord.teste` entra no fim da fila de condução de IA Cognitiva, e o Líder Fictício Um continua antes dela.

1. Cadastros › Colaboradores › Novo: conta `coord.teste`, área principal IA Cognitiva, apto a conduzir (só colaborador ativo registra demanda sem escolher o Líder).
2. Abra os colaboradores de `lider1.teste` e `lider2.teste` e marque "Apto a executar projetos" nos dois. O de `coord.teste` fica sem essa aptidão: assim a fila de execução de IA Cognitiva tem só os dois Líderes.
3. Regras › Parâmetros: confira os valores de `conducao.limite_por_lider` (20), `execucao.limite_por_responsavel` (5), `prospeccao.ticket_medio_referencia` (R$ 400.000,00), `proposta.valor_minimo_sem_justificativa` (R$ 200.000,00), `trilha_simplificada.valor_maximo` (R$ 200.000,00), `trilha_simplificada.prazo_maximo_meses` (6 meses), `temperatura.minimo_quente` (7), `bloqueio.expira_minutos` (15 minutos), `privacidade.tentativas` (5) e `privacidade.tentativas_minutos` (15 minutos); os dois últimos valem já na seção 3.13 e se conferem antes dela. Todo passo que muda um deles o devolve ao fim.

### 2.6 Antes da seção 3.19 (etapas 3 a 6)

Como `lider1.teste`, em Entrada › Registrar demanda, registre as demandas da tabela: porta 1, data de hoje, descrição "Demanda fictícia da regressão". A P-13 é do `pmo.teste`, que não tem colaborador: a tela pede o Líder Responsável, e ele escolhe Líder Fictício Dois. Anote o código de cada uma (`ABI-NNN/AAAA` ou `GDT-NNN/AAAA`) ao lado do apelido.

Como `coord.teste`, leve cada uma ao status da tabela pelo "Mudar como exceção" do quadro, com o motivo "Preparação da regressão (fictício)". A exceção não leva à Aceita: a Aceita só se alcança pelo aceite (seção 3.21).

| Apelido | Empresa | Status depois da preparação | Para que serve |
| --- | --- | --- | --- |
| **P-1** | ABI | Demanda(s) identificada(s) | caminho completo até a Aceita, contrato, delegação e troca do responsável pela execução, handoff; sem área gravada (não passou pelo questionário) |
| **P-2** | ABI | Demanda(s) identificada(s) | trilha simplificada e justificativa estratégica |
| **P-3** | ABI | Definir fomento | desistência e o Cancelar da janela |
| **P-4** | ABI | Proposta em elaboração | quem encerra; exceção da Coordenação para Recusada |
| **P-5** | ABI | Em avaliação | recusa |
| **P-6** | ABI | Apresentação | desistência na Apresentação |
| **P-7** | ABI | Triagem (não mude) | decisão "Fora do perfil" com a causa |
| **P-8** | ABI | Demanda(s) identificada(s) | item "Valor da prospecção" e aviso do ticket por pessoa |
| **P-9** | ABI | Proposta em elaboração | parceiros e vinculadas, cláusula de PI, aceite, empresa nova, primeira delegação da execução |
| **P-10** | ABI | Em avaliação | quem encerra sem "Editar" |
| **P-11** | ABI | Em avaliação | quem edita sem "Encerrar a prospecção"; evidência sem dispensa |
| **P-13** | GDT | Triagem (não mude) | "Só as minhas" de quem registrou |

Ainda como `lider1.teste`, na **P-9**, abra "Dados da prospecção": Solução técnica com faixa mínima R$ 200.000,00, faixa máxima R$ 300.000,00 e prazo 8 meses; Comercial com Contratação "Contratação direta" e a fonte "Indústria/mercado" com R$ 250.000,00. Salve as duas (Valor R$ 250.000,00, abaixo do ticket: nenhum e-mail).

## 3. Passos

### 3.1 Instalação e versões

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| INS-01 (`RR-03`) | **Super User** | Sistema › Gerenciar › Extensões, filtro "prometheus". | Pacote Prometheus 1.3.5. Biblioteca 1.2.7; Prospecções 1.4.5; Regras 1.4.5; Empresas 1.3.4; Configuração 1.3.3; Demandas 1.2.3; Delegação 1.1.4; Auditoria 1.2.6; Contatos 1.3.1; Colaboradores 1.3.2; Termos 1.1.1; plugin "Sistema - Prometheus: ficha" 1.3.4; plugin de bloqueio 1.1.2; plugin de senha 1.1.2; template da administração 1.1.5. Tudo ativo. |
| INS-02 (`RR-03`) | `admin.teste` | Abra o menu do usuário (canto superior direito). | "Prometheus 1.3.5 · instalado em <dd/mm/aaaa>" e a versão do Joomla. |
| INS-03 (`RR-03`) | `admin.teste` | Depois de uma atualização: Cadastros, Configuração › Domínios, Regras › Parâmetros, Auditoria › Trilha e a lista de Prospecções com Situação "Todas". | Tudo o que havia antes continua: empresas, siglas, contratos, contatos (o anonimizado também), colaboradores e ordem das filas, valores dos domínios, vigências, eventos da trilha, e cada prospecção com o mesmo status, Líder, responsável pela execução e Histórico. |
| INS-04 (`RD-19`) | `admin.teste` | Configuração › Domínios. | Existem, entre outros: Decisão da Coordenação, Modelo de contratação, Fonte de receita, Causa principal da não conversão, Tipo da evidência do aceite, Tipo do parceiro de PD&I e Item do handoff. Têm cadeado (protegidos): os três valores da Decisão da Coordenação; "A definir", "Contratação direta" e "EMBRAPII"; as três fontes; "Fora de perfil" e "Outro"; "E-mail" e "Ata"; "Responsável pela execução delegado". |
| INS-05 | `coord.teste` | Abra o menu Prometheus. | Grupos Entrada (Prospecções, Registrar demanda), Delegação (Minhas delegações), Cadastros (Empresas, Contratos anteriores, Contatos, Colaboradores, Filas por área), Configuração, Auditoria e Regras (Dispensas; Requisitos da transição, antes de Dispensas, só aparece ao `admin.teste`). |
| INS-06 | **Super User** | Depois de uma atualização: Sistema › Tarefas agendadas. | A tarefa do Prometheus que renova as vigências anuais tem o título "Prometheus: renovar as vigências anuais e apagar as tentativas vencidas" (ou o mesmo texto no idioma em que foi criada); agenda, estado e última execução como estavam antes. Título que o Administrador tinha mudado fica como ele deixou. |

### 3.2 Tema, padrão de telas e celular

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| TEL-01 | — | Saia e abra a administração. | Tela de entrada do Prometheus, fonte Figtree, faixa azul no topo do cartão e "ISI SVP · Firjan SENAI". |
| TEL-02 | `admin.teste` | Sistema › Estilos de templates da administração › "Prometheus: administração - Padrão" › Esquema de cores: Claro, grave e veja; depois Escuro; depois volte ao padrão (segue o sistema). | Cores da Firjan SENAI nos dois; texto legível; azul `#00ABE5` só como fundo. O campo Monocromático mostra "Sim" e "Não", nunca "Nunca". |
| TEL-03 (`RI-12`) | `admin.teste` | Abra Prospecções, Registrar demanda, a ficha de uma prospecção, Empresas (lista e ficha), Colaboradores e Regras › Parâmetros. Passe o mouse e depois o foco do teclado (Tab) no ⓘ de campos, colunas e títulos. | Todo campo e toda coluna têm um ⓘ só, azul e circular. O resumo abre ao passar o mouse e também ao focar pelo teclado, não some quando o mouse entra nele e fecha no Esc. Nenhum código (RN-, RF-, RD-, RS-, C01, D-…, M2, "decisão", "entrega", "rodada") aparece em rótulo, dica, mensagem ou título. Até a wiki, o ⓘ não abre link. |
| TEL-04 (`RI-08`) | `lider1.teste` | Registrar demanda: olhe a barra no alto antes de preencher; depois salve com tudo vazio. | A barra mostra "N de M obrigatórios preenchidos · Faltam: … · → Ir" e muda ao digitar. Ao salvar, "Corrija os campos (N):" lista cada campo pelo rótulo com "→ Ir", que rola até ele e põe o foco; o campo fica com a borda de erro. |
| TEL-05 (`RI-06`) | `coord.teste` | Prospecções no computador: filtre por etapa, por Líder e por "Atualizada desde"; clique em cada cabeçalho duas vezes; use "Colunas" para esconder e mostrar a coluna Temperatura. Depois a mesma lista a 360 px. | Filtros abertos no computador, uma etiqueta × por filtro ativo (o × tira só aquele); toda coluna ordena nos dois sentidos; "Colunas" esconde e mostra. No celular, filtros recolhidos e a lista em cartões. |
| TEL-06 (`RI-40`, `RI-53`) | `lider1.teste` | Em Registrar demanda, recolha e expanda um bloco pelo triângulo do título e recarregue a tela. Numa ficha, abra a janela "Dados da prospecção": minimize, restaure, maximize e feche. | O bloco recolhido continua recolhido ao recarregar. As mensagens ficam numa área só, abaixo da barra de botões (no alto, dentro da janela), cada uma com ×. A janela minimiza para a barra no canto, maximiza (só no computador) e fecha. |
| TEL-07 (`RI-10`) | `admin.teste` | A 360 px, claro e escuro: cada tela do menu Prometheus, o painel, Usuários, Grupos, Opções globais, Auditoria e Auditoria › Trilha com mais de uma página. | Nenhuma tela rola na horizontal; tabelas largas rolam por dentro; títulos longos terminam em reticências; a paginação quebra a linha. O módulo "Logged-in Users" do painel corta a coluna Data: é do núcleo e não conta como falha. |
| TEL-08 (`RI-06`) | `admin.teste` | Busque um texto (por exemplo "zz") e clique na lupa em Regras › Dispensas, Contatos, Empresas, Contratos anteriores, Colaboradores, Regras › Requisitos da transição, Configuração › Domínios, Moedas e Termos; depois "Limpar". Numa delas, marque um registro e use Inativar com o motivo vazio. | A busca envia e o texto fica no campo, em todas; "Limpar" a desfaz. O diálogo do motivo continua recusando o motivo vazio ("Informe o motivo.") e só envia com ele. |
| TEL-09 (`RI-10`) | `coord.teste` | No computador (janela de pelo menos 1000 px): Filas por área › IA Cognitiva e Minhas delegações, nas abas com linhas (Pendentes de resposta tem a caixa de seleção). | Cada coluna fica sob o seu cabeçalho, também a posição e o nome da fila e a prospecção da delegação. |

### 3.3 Datas (pacote 1.3.3)

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| DAT-01 (RD-15, regras de dados) | `admin.teste` | Regras › Parâmetros › `sessao.horas_maximas` › Nova vigência: escolha amanhã no calendário, valor 12, motivo "teste"; salve. Reabra a ficha. Depois cancele a vigência. | O calendário mostra e grava dd/mm/aaaa. A vigência fica agendada para amanhã, e a data aparece como dd/mm/aaaa ao reabrir (nunca "2021-12-26" nem "21.12.26" no campo). |
| DAT-02 | `coord.teste` | Configuração › Moedas e cotações › Nova cotação, USD: use o botão "Hoje" do calendário e digite a cotação; salve. | Grava; a lista mostra a data de hoje em dd/mm/aaaa (a cotação não se edita depois de gravada). |
| DAT-03 | `admin.teste` | Na Nova vigência de qualquer parâmetro, digite 31/02/2027 e salve. Depois digite 21/12/26 e salve. | As duas são recusadas com a mensagem do campo e "→ Ir"; o digitado volta ao campo. O ano precisa de quatro algarismos. A recusa sai igual com o pt-BR oficial. |
| DAT-04 | `coord.teste` | Contrato anterior da ABI (seção 3.11): escolha a data no calendário; depois tente 31/02/2025, digitada, também com a janela do mês aberta pelo foco e fechada antes de salvar. | A data do calendário grava. A inexistente é recusada com "Data: a data não existe ou não está no formato dd/mm/aaaa. Escolha o dia no calendário." e "→ Ir"; o digitado volta. |
| DAT-05 | várias | Em cada tela com data, escolha o dia pelo calendário ou pelo "Hoje": registrar demanda, apresentação e resumo à empresa, Solução técnica, aceite, encerramento, decisão da Triagem que encerra, contrato, handoff e "Mudar como exceção" para Recusada; e os filtros de data (Prospecções "Atualizada desde", Minhas delegações, Auditoria, Contratos anteriores). | Todas gravam ou filtram; ao reabrir, a data aparece em dd/mm/aaaa. Os passos das seções seguintes usam estas telas e conferem isso também. |
| DAT-06 | `coord.teste` | Abra um registro para editar e, noutra sessão, abra o mesmo registro. Depois veja a recusa da fila em reordenação (COL-10). | A faixa diz "Em edição por <nome> desde dd/mm/aaaa hh:mm." e a recusa da fila traz o "desde" no mesmo formato, na hora de Brasília. |
| DAT-07 | `admin.teste` | Olhe as datas fora dos campos: listas, Histórico, a coluna "Desde" de Auditoria › Bloqueios ativos, o cabeçalho da ficha, as mensagens e o "instalado em" do menu do usuário. Repita com o idioma da conta em en-US (**Opcional**, como no DAT-08). | Saem no formato do Prometheus: em pt-BR e es-ES, dd/mm/aaaa (por exemplo "21/12/2026") e, com hora, dd/mm/aaaa hh:mm ("21/12/2026 14:07"), na hora de Brasília; em en-US, mm/dd/yyyy. Nunca "21.12.26" nem AAAA-MM-DD. |
| DAT-08 (**Opcional**) | `lider1.teste` | Com o idioma da administração da conta em inglês (en-US instalado), abra uma tela de data. | O calendário mostra e aceita mm/dd/yyyy; 02/30/2026 é recusada com a mensagem em inglês. Volte o idioma ao fim. |
| DAT-09 (`RD-06`) | `admin.teste` | Prometheus › Sistema › Pedidos de privacidade ("Solicitado em"), Usuários › Gerenciar ("Última visita" e "Registrado em") e, como **Super User**, Sistema › Tarefas agendadas ("Última execução" e "Próxima execução"). Repita com o idioma da conta em en-US (**Opcional**, como no DAT-08). | Datas em dd/mm/aaaa hh:mm, na hora de Brasília, também com o pt-BR oficial (que formata as listas do Joomla como "dd.mm.aa"); quem nunca entrou continua com o "Nunca" do núcleo. Em en-US, mm/dd/yyyy hh:mm. O resto das três telas não muda. |

### 3.4 Configuração: domínios, moedas e cotações

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| CFG-01 | `admin.teste` | Domínios › Novo: "Teste de verificação", código `teste_verificacao`; grave. | O domínio aparece na lista. |
| CFG-02 | `admin.teste` | No domínio, crie os valores A, B e C, com rótulo em pt-BR e en-US; deixe o es-ES do C vazio. | Os três aparecem; o es-ES do C fica vazio na lista. |
| CFG-03 (`RF-I18N-004`) | `admin.teste` | Termos › Traduções pendentes, filtro es-ES. | O valor C aparece com o link do registro, que abre a ficha dele. |
| CFG-04 (`RF-BAS-001`) | `admin.teste` | Na lista de valores, inative o B com o motivo "teste". Abra a Trilha de auditoria. Depois reative o B com motivo. | Pede o motivo; B some da lista e aparece com Situação = Inativos. A inativação e a reativação entram na trilha com o motivo. |
| CFG-05 (`RD-19`) | `admin.teste` | Moedas: tente inativar e excluir o BRL. | Recusado nos dois: "Valor protegido: o sistema depende dele e só o rótulo pode mudar." |
| CFG-06 | `admin.teste` | Reordene os valores do domínio de teste pela alça e recarregue. | A ordem nova fica. |
| CFG-07 (`RF-ADM-003`) | `coord.teste` | Abra Configuração › Domínios e os valores do domínio de teste (pela URL, se o menu não mostra). | 403 nos dois: domínios, valores e moedas são telas de quem mantém o cadastro (exigem Criar, além de Gerenciar); a Coordenação abre só as Cotações. Se o Bruno quiser a lista só para leitura, a PEN-227 a traz. |
| CFG-08 (`RF-BAS-002`) | `admin.teste` | Depois da cotação do DAT-02: peça a exclusão definitiva do USD. Depois a do valor A do domínio de teste. | USD recusado: "Não dá para excluir: há registros que dependem deste…", com o link "Cotações desta moeda: 1". O valor A pede motivo, sai, e a exclusão entra na trilha com o motivo. |
| CFG-09 (`RD-16`) | `coord.teste` | Nova cotação, USD, data de ontem (dia útil), "Buscar na PTAX". | Contra o Banco Central de verdade: cotação de venda, data do boletim e fonte PTAX; grava. Em fim de semana ou feriado, vem o último boletim até a data. O Joomla descartável não alcança o Banco Central: lá o passo usa o servidor falso da seção 15 do `AGENTS.md`. |
| CFG-10 (`RD-16`) | `admin.teste` | Grave `cotacao.ptax_url` com `http://ptax.exemplo.invalid/odata`, depois com `https://10.0.0.1/odata`, depois com `https://ptax.exemplo.invalid/odata`. Repita o CFG-09. Volte o parâmetro ao fim. | As duas primeiras são recusadas ("Endereço https de um site com nome (não um número de IP)…"); a terceira grava. A busca diz, em até uns 5 segundos, "O serviço do Banco Central não está acessível agora. Digite a cotação ou tente de novo mais tarde.", sem erro do PHP; a cotação digitada grava. |
| CFG-11 (`RD-16`) | `leitor.teste` | Abra a busca da PTAX numa cotação. | "Você não tem permissão para buscar a cotação na PTAX neste cadastro." |
| CFG-12 (`RD-19`) | `admin.teste` | Domínio "Decisão da Coordenação". | Três valores (Seguir com a prospecção, Fora do perfil, Encaminhar ou coexecutar), protegidos: não se inativam nem mudam de código. |
| CFG-13 | `admin.teste` | Prometheus: configuração › engrenagem "Opções" › "Salvar e fechar", sem mudar nada. | Grava e mostra a mensagem do núcleo `COM_CONFIG_SAVE_SUCCESS` no texto do pacote pt-BR oficial ("Configuração salva." ou o texto que ele traz: a conferir na AL_XAVIER). Se o pacote não traduz a chave, sai "Configuration saved.": é do pacote de idioma do Joomla, não do Prometheus, e não conta como falha. |

### 3.5 Bloqueio de edição

Duas sessões: `coord.teste` (sessão 1) e `admin.teste` (sessão 2). Rode esta seção depois da 3.11: ela usa a empresa ABI, que a `coord.teste` edita (os valores de domínio só o Administrador edita).

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| BLQ-01 | sessão 1 | Abra a empresa ABI para editar e deixe aberto. | Abre normalmente. |
| BLQ-02 (`RF-BAS-004`) | sessão 2 | Abra a mesma empresa. | Faixa "Em edição por Coordenação Fictícia desde dd/mm/aaaa hh:mm. Você pode consultar; para editar, espere a pessoa salvar ou fechar e clique em “Tentar de novo”.", campos só leitura, botão "Tentar de novo"; a lista mostra o cadeado. A barra de preenchimento não aparece na ficha só leitura (nunca "Tudo pronto para salvar"). |
| BLQ-03 (`RF-BAS-006`) | sessão 2 | Auditoria › Bloqueios ativos › Encerrar, com motivo. | O bloqueio sai da lista; o encerramento entra na trilha. |
| BLQ-04 | sessão 1 | Grave sem mudar mais nada. | Grava ("Registro salvo."): ninguém alterou nem abriu a empresa depois que o bloqueio foi encerrado, então a posse se retoma. |
| BLQ-05 (`RF-BAS-005`) | as duas | Vigência de `bloqueio.expira_minutos` = 1 a partir de agora. Sessão 1 abre a empresa ABI e fecha a aba sem gravar; espere 2 minutos; sessão 2 abre, altera e grava. Sessão 1 volta pelo histórico do navegador e tenta gravar. Volte o parâmetro a 15. | Sessão 1 recusada com "Outra pessoa alterou este registro…": a tela mostra os valores atuais e mantém o que foi digitado. |

### 3.6 Regras: parâmetros, vigências e requisitos

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| REG-01 (`RD-07`) | `admin.teste` | `sessao.horas_maximas`: nova vigência com valor 12, início amanhã, motivo "teste". Depois cancele-a. | O valor de hoje continua 16; a lista mostra a próxima vigência; a criação e o cancelamento entram na trilha. |
| REG-02 (`RF-REG-005`, `RI-06`, `RD-07`) | `admin.teste` | Lista de Parâmetros e a ficha de um parâmetro. Ordene pelas colunas Parâmetro e Regra, nos dois sentidos; busque "titular", depois "BLOQUEIO" e "sessao" (sem acento). | A coluna Regra mostra o nome da regra com o ⓘ (por exemplo "Bloqueio de edição", "Valor de referência do ticket"), sem código (nada de RN-25, RN-70, RD-, RS-, RF-). A ficha mostra "Regra: <nome>". Parâmetro e Regra ordenam pelo nome que a tela mostra, em ordem alfabética do idioma. "titular" acha os dois parâmetros da privacidade (regra "Direitos do titular"); a busca não diferencia maiúsculas nem acentos e continua achando pelo código. "Vale hoje" com a unidade nos parâmetros de tempo ("15 minutos", "16 horas", "6 meses", "3 anos"). |
| REG-03 (`RI-06`) | `admin.teste` | Regras › Requisitos da transição; ordene pela coluna Requisito nos dois sentidos; busque "visita"; abra a consulta de um requisito. | A coluna Requisito mostra o nome (por exemplo "Apresentação ou visita registrada"), sem código de domínio como `causa_principal`, e ordena pelo nome. "visita" acha "Apresentação ou visita registrada". A consulta tem o nome como título ("Consulta: <nome>") e não mostra o código. A coluna Transição continua ordenando pelo número da transição. |
| REG-04 (`RN-67`) | `admin.teste` | Requisitos da transição: ordene pela coluna "Dispensável pela trilha". | A coluna tem o ⓘ e mostra "Sim" ou "Não", nunca "Nunca". Só "Visita e ambientes" e "Data da apresentação formal" estão em "Sim". |
| REG-05 (`RN-77`, `RF-PRO-014`) | `admin.teste` | Requisitos da transição: a evidência do aceite, o "Valor da prospecção" e a "Cláusula de propriedade intelectual acordada". | A evidência do aceite (Em avaliação → Aceita) não tem grupo de dispensa. O "Valor da prospecção" (Demanda(s) identificada(s) → Definir fomento) e a cláusula (Proposta em elaboração → Em avaliação) são dispensáveis pela Coordenação. |
| REG-06 (`RD-16`, `RN-70`) | `admin.teste` | `temperatura.minimo_quente`: Nova vigência com 100000; depois com 7,5. Volte a 7. | 100000 é recusado; 7,5 grava (decimal de 0 a 99.999,999). |
| REG-07 (`RN-11`) | `admin.teste` | `prospeccao.ticket_medio_referencia`. | A ficha mostra "Renovação: Anual: copiada para o ano seguinte se ninguém criar a do ano", com o ⓘ. A vigência do ano vai até 31/12 do ano. |
| REG-08 (`RN-11`) | `admin.teste` | Sistema › Gerenciar › Tarefas agendadas. | Uma só tarefa "Prometheus: renovar as vigências anuais e apagar as tentativas vencidas", ativa, diária, com a próxima execução às 00:05 (Brasília) do dia seguinte. Numa instalação atualizada, a tarefa já gravada guarda o título que tinha ("Prometheus: renovar as vigências anuais"): a atualização não regrava a tarefa. |
| REG-09 (`RN-11`) | **Super User** | Tarefas agendadas: "Executar tarefa" da linha do REG-08 e feche o resultado. | Roda sem erro e não cria vigência fora do 01/01. |
| REG-10 (`RN-11`) | `admin.teste` | No ticket, se não houver a do ano seguinte: Nova vigência de R$ 420.000,00 a partir de 01/01 do ano seguinte, motivo "Vigência fictícia". Olhe o "Até" da do ano. Depois cancele a agendada, motivo "Cancelamento fictício". | Agendada, a do ano vai até 31/12 e a nova de 01/01 a 31/12 do ano seguinte, com você em "Por". Cancelada: "A vigência de 01/01/<ano seguinte> foi cancelada. A de <ano> continua até 31/12/<ano>; em 01/01/<ano seguinte> a cópia automática cria a do ano novo, se ninguém criar antes." A do ano continua até 31/12, não até o fim da cancelada. |
| REG-11 (`RN-11`) | `admin.teste` | `bloqueio.expira_minutos` (sem a marca anual): Nova vigência 20 a partir de 01/03 do ano seguinte; salve. A 360 px: "Cancelar vigência agendada" sem escolher a vigência e com motivo; depois escolha a vigência, apague o motivo e clique no botão; depois com os dois. Repita a sequência a 1280 px. | Agendada, a atual vai até a véspera de 01/03. Sem a vigência: "Vigência agendada: preencha este campo."; com a vigência e o motivo apagado, o clique envia (o botão não se move ao sair do motivo) e chega a recusa nova "Motivo do cancelamento: preencha este campo.", com "→ Ir" e o digitado de volta. Cancelada: "Vigência cancelada." e o "Até" da atual volta vazio. |
| REG-13 (`RN-11`, **Opcional**, em 02/01 ou depois) | `admin.teste` | Abra o ticket, se ninguém criou a vigência do ano novo. | Existe a de 01/01 a 31/12 do ano novo, com o valor de 31/12, motivo "Cópia automática da vigência de <ano>", "Por" Sistema. |
| REG-14 (`RD-07`) | `admin.teste` | Abra a ficha de `privacidade.tentativas_minutos`, a de `sessao.horas_maximas` e a de `bloqueio.expira_minutos`; no REG-11, olhe também as opções de "Vigência agendada". | O valor com a unidade, no plural do idioma ("15 minutos", "16 horas"; "1 minuto" no singular), no quadro do valor de hoje, na tabela de vigências, nas opções do cancelamento e ao lado do campo Valor da Nova vigência ("minutos", "horas"). `bloqueio.expira_minutos` mostra "15 minutos", não "15 min". O valor que se digita continua só o número. Parâmetro sem unidade (como `privacidade.tentativas`) mostra só o número. |

### 3.7 Auditoria e trilha

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| AUD-01 (`RD-12`) | `admin.teste` | Altere o rótulo pt-BR do valor C e grave. Na trilha, abra o evento. | Detalhe com o campo, o antes e o depois. |
| AUD-02 | `admin.teste` | Na trilha, filtre por período, pessoa, ação e componente; depois Exportar. | Os filtros funcionam; o filtro Pessoa lista os nomes (e "Sistema") e o Componente, o nome de cada componente; o CSV sai com as mesmas linhas. Sem botão de excluir. Sem aviso do PHP no log do Joomla ao abrir a trilha (o agente confere no log do contêiner). |
| AUD-03 (`RD-12`) | `admin.teste` | Filtro Ação da trilha; escolha "Mudança da temperatura", depois "Recálculo da temperatura", "Delegação da condução" e "Alteração". | Tem, entre outras: "Troca do responsável pela execução", "Delegação da condução", "Exceção da fila esgotada", "Mudança da temperatura" e "Recálculo da temperatura". Numa instalação atualizada, cada uma das três acha também os eventos gravados antes do 1.3.3, com a coluna Ação no rótulo novo; "Alteração" não os acha mais. |
| AUD-04 (`RF-PRO-006`, `RD-12`) | `coord.teste`, `admin.teste` | Numa instalação atualizada, abra o Histórico de uma prospecção com eventos gravados antes do 1.3.3 (delegação aceita, exceção da fila, temperatura). Como `admin.teste`, abra na trilha o detalhe de um deles e exporte a trilha. | A temperatura que mudou aparece como "Mudança da temperatura: de … para …"; a delegação aceita, como "Delegação da condução", sem o nome de quem passou a conduzir; a exceção da fila esgotada antiga, como "Exceção da fila esgotada", com a justificativa na coluna Motivo; o recálculo que só mudou os pontos não aparece. O detalhe mostra a ação nova e "Gravado como “Alteração” antes da versão 1.3.3.", com o antes e o depois como foram gravados; o CSV traz a ação com o rótulo da tela. O agente confere no banco que nenhuma linha da trilha mudou (contagem e `CHECKSUM TABLE` antes e depois da atualização). |

Os eventos novos do Histórico se conferem onde acontecem: DLC-04, DLC-08, APR-03, APR-04 e DLE-07.

### 3.8 Grupos, permissões e senha

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| ACL-01 (`RF-ADM-009`, **Só no descartável**) | `admin.teste` | Usuários › Grupos: tente excluir Coordenação. Depois o grupo Leitor (tem `leitor.teste`). | Recusado nos dois, com o motivo; no Leitor, listando o usuário. |
| ACL-02 (`RF-ACL-001`) | `admin.teste` | Prometheus: configuração › Opções › Permissões: conceda "Excluir definitivamente" à Coordenação e salve. | Recusado: "A exclusão definitiva só pode ser concedida ao grupo do perfil Administrador…"; nada é gravado. A mensagem pode terminar com o texto do núcleo "Erro: %s" (ou "Error: %s"): limitação do `com_config` do núcleo (seção 15 do `AGENTS.md`), não conta como falha. |
| ACL-03 | `admin.teste` | Troque o grupo de `leitor.teste` para Equipe técnica e grave. Volte-o a Leitor. | A trilha mostra "Permissão alterada", com os grupos antes e depois. |
| ACL-04 (`RF-ACL-006`) | `leitor.teste` | Entre; abra `index.php?option=com_prometheus_regras`. | O menu não tem Regras, Configuração, Auditoria nem Termos; a URL direta é recusada (403). |
| ACL-05 | `leitor.teste` | Editar conta: tente uma senha conhecida de vazamentos públicos (uma das dez mais comuns, com pelo menos 12 caracteres). | "Esta senha aparece em vazamentos de dados conhecidos e não pode ser usada." |
| ACL-06 | `admin.teste` | Título das Opções de cada componente: Configuração, Regras, Empresas, Contatos, Colaboradores, Auditoria, Termos, Demandas, Prospecções e Delegação (engrenagem da barra de cada lista). | Título traduzido, como "Opções das prospecções do Prometheus", nunca a chave crua (`com_prometheus_prospeccoes_configuration`). |
| ACL-07 (`RN-21`, decisão 9B) | `admin.teste` | Lista de Prospecções › engrenagem "Opções" › aba das permissões; olhe "Encerrar a prospecção" em cada grupo. | Permitida só para Líder Responsável e Coordenação; nos outros grupos, não permitida (herdado). É a decisão 9B do Bruno (ADR 0021), não defeito. |
| ACL-08 | `empresa.teste` | Entre na administração. | "Você não tem acesso a área administrativa deste site." |
| ACL-09 | `lider1.teste` | Abra `index.php?option=com_prometheus_demandas&view=versoes`. | Recusado: as versões do questionário são só do Administrador. |

### 3.9 Saúde dos plugins

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| SAU-01 (`RF-TEM-003`) | `admin.teste` | Sistema › Plugins: desligue "Sistema - Prometheus: ficha" e abra o painel. Ligue de volta. | Aviso de saúde: "O plugin “Sistema - Prometheus: ficha” está desligado…", dizendo também que as regras dos plugins de usuário deixam de valer. |
| SAU-02 | `admin.teste` | Desligue "Fluxo de trabalho - Prometheus: regras das transições" e abra o painel. Ligue de volta. | Aviso de saúde do plugin de fluxo de trabalho. |

### 3.10 Termos

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| TER-01 | `admin.teste` | Termos › Dicionário › Novo: um termo fictício; grave. | "Registro salvo."; o termo aparece na lista. |
| TER-02 (`RF-I18N-005`) | `admin.teste` | Importar e exportar › Importar o dicionário versionado. | A prévia mostra o que entra; sem nada a importar, não há o botão Importar; o termo do TER-01 continua. |
| TER-03 | `admin.teste` | Exportar. | Baixa `prometheus-termos.zip`, com `docs/termos/dicionario.json`, que traz o termo do TER-01. |

### 3.11 Empresas e contratos anteriores

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| EMP-01 (`RF-ORG-001`) | `coord.teste` | Empresas › Novo: CNPJ `11.222.333/0001-82`, "Alfa Beta Indústria Ltda", tipo Empresa privada, porte PME, fonte Declaração da empresa, UF RJ; salve. | "CNPJ inválido: confira as 14 posições e os dígitos verificadores."; o digitado continua. |
| EMP-02 (`RF-ORG-006`) | `coord.teste` | Corrija para `11.222.333/0001-81`, CNAE `2930-1/01` (busque "2930" ou "carrocerias"); salve. | "Registro salvo." Sigla ABI só leitura ("Gerada pelo sistema na primeira empresa da raiz; herdada pelas unidades."); Segmento "Indústrias de transformação", com cadeado. A criação na trilha traz a sigla. |
| EMP-03 (`RF-ORG-001`) | `coord.teste` | Empresas › Novo, `11.222.333/0001-81` de novo; salve. Clique no link da mensagem. | "Este CNPJ já está cadastrado: <link da empresa>." O link abre a consulta da empresa (só leitura), sem bloqueá-la para edição. |
| EMP-04 (`RF-ORG-005`) | `coord.teste` | Empresas › Novo: digite devagar `11.222.333/0002-62`. | Com o número completo: "Matriz encontrada: Alfa Beta Indústria Ltda (ABI). Esta empresa entra como unidade dela, com a mesma sigla.", com link, sem travar a digitação. |
| EMP-05 (`RF-ORG-002`) | `coord.teste` | Na ficha da ABI, "Nova unidade desta matriz": fim `0002-62`, UF SP; salve. | Veio com raiz, razão social, porte, tipo e CNAE. Unidade com sigla ABI, recuada sob a matriz na lista. |
| EMP-06 (`RF-ORG-006`) | `coord.teste` | Novo: `44.555.666/0001-81`, "Alfa Beta Inovação S.A."; salve. | Sigla ABI2. |
| EMP-07 (`RF-ORG-002`) | `coord.teste` | Novo: a unidade `77.888.999/0002-62`, "Epsilon Componentes Ltda"; salve. Depois a matriz `77.888.999/0001-81`. | A unidade grava com EC; a matriz herda a EC, e a unidade passa a aparecer recuada sob ela. |
| EMP-08 (`RF-ORG-001`) | `coord.teste` | Novo: CNPJ ` a1.b2c.3d4/0001-93 ` (minúsculas e espaços), "Gama Delta Tecnologia Ltda"; salve. Busque `a1b2c3d4`. | Grava como `A1.B2C.3D4/0001-93`, sigla GDT; a busca acha. |
| EMP-09 (`RF-ORG-007`) | `coord.teste` | Na ABI, CNAE `6201-5/01`; salve. Filtre Segmento = Informação e comunicação; depois Indústrias de transformação. Volte a CNAE. | O segmento vira "Informação e comunicação"; o primeiro filtro acha a ABI, o segundo não. |
| EMP-10 (`RF-ORG-006`) | `admin.teste` | Novo `99.000.111/0001-65`, "Zeta Ômega Ltda" (ZO); Excluir definitivamente, com motivo. Novo `55.666.777/0001-81`, "Zeta Ômega S.A.". | A exclusão pede motivo e entra na trilha. A outra raiz recebe ZO2: a ZO fica reservada à raiz excluída. |
| EMP-11 (`RF-BAS-001`) | `coord.teste`, `admin.teste`, `leitor.teste` | Inative a ABI2 com o motivo "Teste da ficha inativa". Filtre Inativos e abra a ABI2 pelo nome, com cada conta. | Só leitura, com o nome no título; aviso "Empresa inativa desde <data>, por Coordenação Fictícia: “Teste da ficha inativa”. Só consulta: reative para editar."; no quadro Registro, o selo Inativo e "Inativada em"; sem barra de preenchimento. Barra: "Mais ações" (Reativar) e Fechar; o `admin.teste` tem também Excluir definitivamente; o `leitor.teste` só Fechar. A ABI2 não aparece em Bloqueios ativos. |
| EMP-12 (`RF-BAS-001`) | `coord.teste` | Na ficha da ABI2, Mais ações › Reativar, com motivo. | O diálogo é o mesmo da lista; volta a ativa e a tela volta à lista; aberta de novo, a ficha é de edição. |
| EMP-13 (`RF-BAS-002`) | `admin.teste`, `coord.teste` | Crie "Teta Exemplo Ltda" (`33.444.555/0001-81`), inative e abra a ficha; Mais ações › Excluir definitivamente, com motivo. | Pede o motivo; exclui; trilha com o motivo; volta à lista. Como `coord.teste`, a ficha inativa não tem Excluir definitivamente. |
| EMP-14 (`RN-25`) | `coord.teste` | Abra a ABI, quadro "Registro". | "Empresa nova: Sim: sem contrato anterior nem prospecção Aceita nos últimos 3 anos." |
| EMP-15 | `coord.teste` | Aba Contratos anteriores › Novo: `CA-2020-01`, data 10/01/2020 (pelo calendário), natureza PD&I, origem ISI SVP; salve. | "Registro salvo."; a aba mostra (1); a ABI continua "Sim". |
| EMP-16 (`RN-25`) | `coord.teste` | Novo contrato: `CA-2025-07`, 15/07/2025, Serviço tecnológico, ISI SVP; salve e volte à empresa. | "Empresa nova: Não: contrato anterior de 15/07/2025, dentro dos últimos 3 anos." A unidade `0002-62` também mostra "Não". |
| EMP-17 (`RF-ORG-004`) | `coord.teste` | Novo contrato com a data de amanhã. | "A data do contrato não pode ser futura." |
| EMP-18 (`RF-ORG-004`) | `coord.teste` | Novo contrato `CA-2025-07` de novo, mesma empresa, origem ISI SVP, 01/08/2025. Depois com a origem IST EDI. | Recusado: "Já há contrato ativo com este número nesta empresa e origem", com o link do contrato do EMP-16. Com IST EDI, grava. |
| EMP-19 | `coord.teste` | Cadastros › Contratos anteriores. | Contratos com empresa e sigla; filtros de situação, origem, período (datas dd/mm/aaaa) e empresa funcionam. |
| EMP-20 (`RF-BAS-001`) | `coord.teste` | Inative o `CA-2020-01` com motivo; abra-o pela lista (Inativos) e pela aba da ABI; reative por Mais ações. | Só leitura, número no título, aviso "Contrato anterior inativo desde …, por …: “…”. Só consulta: reative para editar.", Mais ações › Reativar e Fechar, sem "Tudo pronto para salvar". Reativado, volta a editar. |
| EMP-21 (chamado do Azure) | `pmo.teste` | Sem ajuda, cadastre "Delta Épsilon Ltda", `55.666.778/0001-26`, Empresa privada, PME, Declaração da empresa, RJ. | O caminho é Prometheus › Cadastros › Empresas › Novo; grava com a sigla DE. |
| EMP-22 | `admin.teste` | Novo: `77.665.544/0001-05`, "Parceira Exemplo Instituto", tipo Instituição de pesquisa, UF RJ, porte e fonte do porte quaisquer. | Grava. |

### 3.12 Contatos

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| CON-01 (`RD-04`) | `coord.teste` | Contatos › Novo: "Contato Fictício Um", `contato.um@exemplo.invalid`, sem finalidade; salve. | Barrado: a finalidade do tratamento aparece como campo que falta. O formulário mostra o aviso fixo de que CPF, documentos pessoais e dados de signatário não entram no cadastro. |
| CON-02 (`RD-04`) | `coord.teste` | Finalidade "Prospecção e relacionamento", sem e-mail nem telefone; salve. | "Informe o e-mail ou o telefone: ao menos um." |
| CON-03 | `coord.teste` | Volte o e-mail, ligue à ABI com o cargo "Gerente de Inovação"; salve. | "Registro salvo." Na ABI, aba Contatos (1) com o contato e o cargo. |
| CON-04 (`RD-04`) | `coord.teste`, `admin.teste` | Troque o e-mail para `contato.um.novo@exemplo.invalid` e salve. Na trilha, abra o evento. | E-mail com "[dado pessoal]" no antes e no depois; nenhum dos dois e-mails aparece. |
| CON-05 | `coord.teste` | Crie "Contato Fictício Dois", `contato.dois@exemplo.invalid`, `(21) 90000-0001`, Prospecção e relacionamento, ABI, cargo "Diretora". | Aba Contatos da ABI (2). |
| CON-06 (`RF-BAS-002`) | `admin.teste` | Empresas: marque a ABI › Excluir definitivamente, com motivo. | Recusado, com a lista do que depende e o número de cada um: "Contratos anteriores da empresa", "Contatos ligados à empresa" (e "Prospecções", se já houver). |
| CON-07 (`RF-BAS-001`) | `coord.teste` | Crie "Contato Fictício Três", `contato.tres@exemplo.invalid`, só na ABI2. Inative-o e inative a ABI2, com motivo. Abra o contato (Inativos) › Mais ações › Reativar. Reative a ABI2 e depois o contato. | Ficha só leitura com o aviso de quem, quando e o motivo; Mais ações só com Reativar (Anonimizar é do Administrador). O Reativar é recusado: "A empresa está inativa: reative-a antes de reativar este registro." Depois de reativar a ABI2, o contato reativa e volta a editar. |
| CON-08 | `coord.teste` | Contatos: marque o Contato Fictício Um. | Sem Anonimizar. Inativar e Reativar, com motivo, funcionam. |

### 3.13 Privacidade (confirmação sem login: pacote 1.3.3)

O e-mail do pedido é o do núcleo, com o link e o código. A confirmação é feita por um visitante do site, sem conta e sem estar conectado.

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| PRI-01 (`RS-21`) | `admin.teste` | Prometheus › Sistema › Pedidos de privacidade › Novo: `contato.um.novo@exemplo.invalid`, tipo Exportação; salve. | O item do menu aparece para o `admin.teste`. O pedido fica Pendente; chega o e-mail do núcleo no Mailpit, com o link e o código. |
| PRI-02 (`RS-21`) | visitante | Num navegador sem sessão no site, abra o link do e-mail. | Abre a página "Confirmar o pedido de privacidade", com "Para confirmar que o pedido é seu, informe o e-mail para o qual ele foi aberto. O código já veio do link do e-mail.", o código já preenchido, o campo E-mail, "O código vale 24 horas a partir do envio do e-mail." e o botão "Confirmar o pedido". Não pede login. |
| PRI-03 (`RS-21`) | visitante | Digite `outro@exemplo.invalid` e confirme. Depois troque um caractere do código, com o e-mail certo, e confirme. | As duas recusas dizem a mesma coisa: "Não foi possível confirmar. Confira o e-mail e o código, ou peça um novo link a quem registrou o pedido." Nada diz se o e-mail existe. |
| PRI-04 (`RS-21`) | visitante, `admin.teste` | Com o código do link e o e-mail `contato.um.novo@exemplo.invalid` (pode ser com maiúsculas), confirme. Abra o pedido na administração e a trilha. | "Pedido confirmado. A equipe vai atendê-lo e responder por e-mail." e "Você já pode fechar esta página." O pedido fica Confirmado; os administradores recebem o aviso do núcleo; a trilha tem a linha da mudança de status do pedido. |
| PRI-05 (`RS-21`) | visitante | Abra o mesmo link de novo e confirme com o e-mail certo. | A mesma recusa do PRI-03: o pedido já confirmado não confirma de novo. |
| PRI-06 (`RS-21`) | visitante | O limite conta por IP e por e-mail, e os passos PRI-03 a PRI-05 já gastaram 4 tentativas do IP do visitante. Antes deste passo, espere 15 minutos (`privacidade.tentativas_minutos`) ou, **só no Joomla descartável**, apague as linhas de `#__prometheus_contatos_tentativa`. Num pedido novo (tipo Remoção, `contato.dois@exemplo.invalid`, criado como no PRI-01), erre o e-mail seis vezes em menos de 15 minutos. Depois, ainda dentro do prazo, confirme com o e-mail certo. | Da sexta tentativa em diante: "Não foi possível confirmar. Confira o e-mail e o código, ou peça um novo link a quem registrou o pedido. Novas tentativas a partir de <data> HH:MM." e "O botão volta em <data> HH:MM.", sempre com o dia e a hora, na hora de Brasília. A tentativa com o e-mail certo dentro do prazo também é recusada. Passado o prazo, confirma. O bloqueio é do IP: até passar o prazo, toda confirmação do mesmo visitante é recusada, também nos passos seguintes (o PRI-09 usa o pedido já confirmado). |
| PRI-07 | `admin.teste` | Conectado no site com uma conta, abra o link de um pedido. | Segue o fluxo do núcleo, sem a página do Prometheus. |
| PRI-08 (`RS-21`) | `admin.teste` | Abra o pedido do PRI-04 (Exportação) e use Exportar dados. | O XML traz o grupo "Prometheus: contatos" com nome, e-mail, telefone, finalidade, observações, empresas e cargos do Contato Fictício Um; nada do Contato Fictício Dois. |
| PRI-09 (`RD-04`) | `admin.teste` | Abra o pedido de Remoção do PRI-06, já confirmado. Leia o quadro "O que será removido"; use Excluir dados. Em Contatos, busque "anonimizado". | O quadro diz "1 contato do Prometheus com este e-mail será anonimizado: nome, e-mail, telefone e observações serão apagados; as ligações com empresas ficam." (o pedido de Exportação não tem o quadro). Ao excluir: "1 contato do Prometheus anonimizado." O contato vira "Contato anonimizado nº <número>", situação Anonimizado, sem e-mail, telefone, observações, finalidade e cargo; só consulta. A ABI continua listando-o. A trilha registra a anonimização com o motivo "Pedido de privacidade nº <número>". |
| PRI-10 | `admin.teste` | Contatos: marque o Contato Fictício Um › Anonimizar; cancele. | Pede motivo e avisa "Não se desfaz. Nome, e-mail, telefone e observações serão apagados."; Cancelar não muda nada. |

### 3.14 Colaboradores e filas

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| COL-01 (`RF-ORG-003`) | `admin.teste` | Colaboradores › Novo: sem conta, "Colaborador Fictício Sem Conta", área principal IA Cognitiva, apto a conduzir; salve. Desmarque a aptidão e salve. | "Quem é apto precisa de conta de acesso para aceitar a delegação." Sem a aptidão, grava. Os rádios de aptidão mostram "Não" e "Sim", nunca "Nunca". |
| COL-02 | `admin.teste` | Novo: conta `lider1.teste`, área principal IA Cognitiva, apto a conduzir; salve. Filas por área › IA Cognitiva › condução. | O nome vem da conta; "Registro salvo."; Líder Fictício Um na posição 1. Com a conta já ligada a outro colaborador, a recusa é "Essa conta de acesso já é de outro colaborador." |
| COL-03 | `admin.teste` | Novo: conta `lider2.teste`, área principal Modelagem e Simulação, apto a conduzir; salve. | Posição 1 da fila de condução de Modelagem e Simulação; a de IA Cognitiva não muda. |
| COL-04 (`RN-37`) | `admin.teste` | No Líder Fictício Dois, acrescente a área de apoio IA Cognitiva; salve. | Ele entra no fim da fila de IA Cognitiva (posição 2); a ficha mostra "IA Cognitiva · Condução 2 de 2"; a trilha registra "Entrada na fila". |
| COL-05 (`RN-37`) | `admin.teste` | Inative o Líder Fictício Um, com motivo. Reative-o. | Ele sai da fila e o Dois sobe para 1; trilha com "Saída da fila". Reativado, volta no fim (2). |
| COL-06 | `coord.teste` | Colaboradores › Novo: tente escolher a conta de acesso. | Campo Conta de acesso só leitura. |
| COL-07 (`RN-37`) | sessão 1 `coord.teste`, sessão 2 `admin.teste` | Sessão 1: Filas por área › IA Cognitiva, condução › Reordenar; Descer no primeiro, sem salvar. Sessão 2: olhe a lista Filas por área; depois abra a mesma fila. | Na lista, a fila mostra "Em reordenação por Coordenação Fictícia desde dd/mm/aaaa hh:mm.". Ao abrir a fila, a sessão 2 vê a faixa do bloqueio: "Em edição por Coordenação Fictícia desde dd/mm/aaaa hh:mm. Você pode consultar; …". |
| COL-08 (`RN-37`) | as duas | Sessão 2: Auditoria › Bloqueios ativos › encerre a reserva da fila, com motivo; abra a fila › Reordenar › mude › Salvar nova ordem, com motivo › Concluir. Sessão 1: Salvar nova ordem, com motivo. | Sessão 1: "A fila mudou desde que você a abriu: nada foi gravado…". Fica a ordem da sessão 2. |
| COL-09 (`RN-37`) | sessão 1 | Feche, Reordenar de novo, mude a ordem, Salvar nova ordem com o motivo "Teste de reordenação". Depois "Voltar à ordem automática". | Pede o motivo, grava; trilha "Reordenação da fila" com a ordem antes e depois e o motivo. "Voltar à ordem automática" devolve a ordem. |
| COL-10 | as duas | Com a sessão 1 em Reordenar, a sessão 2 tira a área de apoio IA Cognitiva do Líder Fictício Dois e salva. Devolva a área depois. | "A fila IA Cognitiva · Condução está sendo reordenada por Coordenação Fictícia desde dd/mm/aaaa hh:mm: nada foi gravado." |
| COL-11 (`RN-37`, decisão 9C) | sessão 1 | Reordenar › Voltar à ordem automática › Salvar nova ordem: no diálogo "Esta ordem é igual à automática", Cancelar; depois Fixar esta ordem, com motivo. Por fim, Voltar à ordem automática › Salvar › Manter automática, com motivo. | O diálogo diz o nome da fila e oferece Cancelar, Fixar esta ordem e Manter automática; Cancelar não grava. Fixar grava e todos ficam com "Ajuste manual"; Manter tira as marcas. |

### 3.15 Demanda e questionário

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| DEM-01 (`RF-PRO-001`) | `lider1.teste` | Registrar demanda: porta 1, data do contato de ontem (calendário), empresa ABI (busque `11222333`), "Demanda fictícia da regressão". Registre sem o questionário. Esta é a **A-1**. | O bloco da empresa mostra UF, porte, "Empresa nova: Não. Contrato anterior de <data>, dentro dos 3 anos." e as prospecções da raiz. Sem campo Líder: o painel diz que você será o Líder. Abre a ficha: Triagem, `ABI-NNN/AAAA`, Líder Fictício Um. |
| DEM-02 (`RF-DEM-001`, `RN-22`) | `lider1.teste` | Registrar demanda, porta 4, ABI, sem a prospecção anterior. | "Prospecção anterior: Uma das opções deve ser selecionada" (a anterior encerrada é obrigatória na porta 4). |
| DEM-03 (`RF-PRO-001`) | `admin.teste` (sem colaborador) | Registrar demanda: porta 1, data, ABI, descrição; registre sem o Líder. Depois escolha o Líder e registre. | O campo "Líder Responsável" aparece e lista só colaboradores ativos aptos a conduzir. Sem ele: "Líder Responsável: Uma das opções deve ser selecionada", e o digitado volta. Com ele, grava, e a ficha mostra o escolhido como Líder; "Líder com delegação aceita" continua pendente. |
| DEM-04 (`RF-DEM-012`) | `lider1.teste` | Na A-1, "Responder" do questionário; responda só as perguntas 1 e 2. | "2 de 16 respondidas · Faltam: 3, 4, … · → Ir"; o "→ Ir" foca a 3; as sem resposta ficam tracejadas. |
| DEM-05 (`RF-DEM-013`) | `lider1.teste` | Responda todas (na 1, "Modelo de IA, visão computacional ou análise avançada de dados industriais"; nas outras, a primeira opção), "Revisar respostas", grave. Abra "Dados da prospecção". | Revisão: aderência "Dentro do perfil" em verde, área IA Cognitiva, apoio, natureza PD&I, maturidade. "Respostas gravadas: a qualificação foi preenchida." Na Qualificação: área, apoio, natureza, resultado, versão e quem respondeu. |
| DEM-06 (`RF-DEM-008`) | `admin.teste` | Questionário › Versões › Nova versão: mude o enunciado da 1 e salve; depois "Publicar esta versão". Abra a versão anterior (Arquivada) pela lista. Volte à Qualificação da A-1. | O rascunho grava com "Registro salvo.". A nova fica em uso e a anterior, Arquivada, abre só leitura com o título "Versão N · Arquivada" e a barra com Fechar (a 360 px, atrás da engrenagem do Atum). A resposta da A-1 mostra o texto da versão em que foi respondida. Devolva o texto original publicando outra versão. Na AL_XAVIER, faça este passo logo depois do "Publicar esta versão", como `admin.teste`: em 21/12 a arquivada abriu sem barra nem Fechar e o defeito não se reproduziu no descartável. |
| DEM-07 (`RN-60`) | `lider1.teste`, `coord.teste` | Registre outra demanda (ABI, porta 2) e responda como no DEM-05, mas na pergunta 9 "Exige investimento não previsto". Esta é a **A-2**. Como `lider1.teste`, abra a Triagem; como `coord.teste`, grave na Triagem "Seguir com a prospecção". | Resultado "Avaliar na reunião semanal" e pendência "Decisão da Coordenação" no quadro. O Líder vê a decisão travada. A Coordenação grava e a pendência some; a A-2 continua em Triagem. |
| DEM-08 | `semprosp.teste`, `lider1.teste` | Registrar demanda, empresa ABI, com cada conta. | Na `semprosp.teste`, o bloco da empresa mostra UF, porte e contrato, mas "Nenhuma prospecção desta raiz do CNPJ"; para `lider1.teste`, a lista aparece. |

### 3.16 Ficha, quadro, Triagem, exceção e dispensa

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| TRI-01 (`RF-PRO-014`) | `coord.teste` | Abra a ficha da A-1. | Cabeçalho "Alfa Beta Indústria Ltda (ABI) · RJ"; cada pendência e cada feito do quadro tem a linha de explicação. |
| TRI-02 (`RF-PRO-013`) | `lider1.teste`, `lider2.teste` | Na A-1, "Ponto focal da empresa" › Preencher. Com a janela aberta, abra a mesma ficha como `lider2.teste` e tente editar. Na primeira, acrescente o Contato Fictício Um, marque ponto focal e salve. | A janela traz só as pessoas, com o Líder só leitura no alto. A segunda sessão vê "Em edição por Líder Fictício Um desde dd/mm/aaaa hh:mm." e não edita. Salvar fecha a janela e a pendência fica feita. Fechar pelo × sem salvar libera a prospecção. |
| TRI-03 | `coord.teste` | Numa prospecção em Triagem com pendência, olhe o quadro. | "Mudar para Apresentação" desabilitado; "N de M feitos" e a barra mostram o que falta. |
| TRI-04 (`RF-PRO-012`) | `coord.teste`, `lider1.teste` | Noutra prospecção em Triagem: "Mudar como exceção" › Apresentação, motivo vazio; com motivo e sem o novo status; Recusada sem a causa; Recusada sem a data (apague-a); depois motivo "Empresa pediu a apresentação antes (fictício)". Abra o Histórico. Como `lider1.teste`, procure a ação e abra `index.php?option=com_prometheus_prospeccoes&view=ficha&layout=excecao&id=<número>&tmpl=component`. | Vazio: "Informe o motivo.", e o status escolhido volta. Sem o novo status: "Novo status: preencha este campo." com "→ Ir"; com Recusada e sem a causa ou sem a data: "Causa principal: preencha este campo." ou "Data da decisão: preencha este campo.", com "→ Ir" e o digitado de volta. Com o motivo: "Status mudado fora do quadro; a exceção está no histórico."; o Histórico mostra "Mudança de status fora do quadro" com o motivo. O Líder não vê a ação e a URL é recusada (403). |
| TRI-05 (`RN-71`) | `coord.teste`, `lider1.teste` | Numa prospecção em Triagem: "Dispensar" na pendência "Área e natureza"; leia o título e o texto; envie sem motivo; depois com motivo. Mude para Apresentação; abra Regras › Dispensas. Como `lider1.teste`, procure o "Dispensar". | O título traz o nome do requisito e o texto diz até quando a dispensa vale; sem motivo, "Informe o motivo." e o digitado volta. Com motivo: "Requisito dispensado nesta prospecção."; a pendência deixa de contar; a dispensa aparece Ativa e, depois da mudança de etapa, Encerrada. O Líder não vê "Dispensar". |
| TRI-06 (`RN-71`) | `coord.teste`, `admin.teste`, `pmo.teste` | Conceda uma dispensa e encerre-a em Regras › Dispensas, com motivo. Conceda outra e encerre-a como `admin.teste`. Como `pmo.teste` (grupo de dispensa que não concedeu), tente encerrar uma da `coord.teste`. | "Dispensa encerrada." e a pendência volta. O diálogo diz "Encerrar a dispensa de “<nome do requisito> · <registro>”?", sem código. O PMO vê a dispensa sem caixa de seleção (não encerra a dos outros). A encerrada não encerra de novo. |
| TRI-07 (`RN-71`) | `coord.teste` | Regras › Dispensas: busque pelo número da prospecção (por exemplo "ABI-007" ou "007/2026") e pelo motivo; filtros Situação, Requisito e Concedida por; ordene por cada coluna. | A busca acha pelo número (precisa de pelo menos um algarismo: só a sigla não busca) e pelo motivo. A coluna Requisito, o filtro e o diálogo mostram o nome do requisito, sem código. Filtros e ordenação funcionam e ficam ao voltar à lista. |
| TRI-08 (`RN-71`) | `coord.teste` | Tire a `coord.teste` de todo grupo de dispensa, deixando só o grupo Leitor (como `admin.teste`). Entre como ela e abra Regras › Dispensas. Devolva os grupos. | Abre a lista e vê só as dispensas dela; encerra as dela (com motivo) e nenhuma de outra pessoa. |
| TRI-10 (`RI-52`) | `coord.teste` | Ficha a 360 px; clique numa etapa já feita da régua. | "Etapa N de 7 · <nome> · desde <data>", um botão por etapa feita, sem rolagem horizontal; a janela da etapa mostra "Saiu de <etapa> em <data> às <hora>, por <nome>" e os campos. |
| TRI-11 (`RD-19`) | `coord.teste` | Enquadramento › Tags: digite a tag nova "Indústria fictícia de verificação" e confirme com Enter na lista; salve. Repita noutra prospecção. Depois digite um rótulo igual ao de uma tag ativa de outro código (como "Indústria"). | A tag nova grava; na segunda vez, usa a existente. O rótulo que gera o mesmo código de uma tag ativa de outro rótulo ("Industria" com "Indústria" já ativa) cria a tag com o código terminado em `_2`, sem recusar; o rótulo exatamente igual reaproveita a tag. |
| TRI-12 (`RN-60`) | `coord.teste` | Registre (como `lider1.teste`) a **A-4** (ABI, porta 2, sem questionário). Na Triagem, decisão "Fora do perfil"; olhe o aviso e o botão; salve. | O botão vira "Salvar e encerrar como Não aderente". Grava Não aderente; Histórico em nome da Coordenação; ficha só leitura. |
| TRI-13 (`RN-39`) | `coord.teste` | Noutra em Triagem: "Encaminhar ou coexecutar", justificativa vazia, salve. Depois com a justificativa. | "A decisão não foi gravada." com "Encaminhamento registrado na justificativa da aderência → Ir"; a decisão volta na janela; fica em Triagem. Com a justificativa, Não aderente. |
| TRI-14 | `lider1.teste`, `coord.teste` | Como Líder, abra a Triagem de uma em Triagem. Como Coordenação, a de uma em Apresentação. | O Líder não grava a decisão; fora da Triagem, o campo aparece só leitura. |
| TRI-15 (`RF-PRO-012`, área repetida) | `coord.teste` | Na Qualificação de uma prospecção, escolha como área principal uma que está nas áreas de apoio; salve. | "A área escolhida também está em Áreas de apoio: tire-a de lá ou escolha outra área." com "→ Ir", que foca a busca das áreas de apoio. |
| TRI-16 (`RN-72`) | `coord.teste`, `lider1.teste` | Abra a A-4 (Não aderente). Abra a seção Triagem pela URL `index.php?option=com_prometheus_prospeccoes&task=prospeccao.edit&layout=secao&secao=triagem&tmpl=component&id=<A-4>`. | "Prospecção encerrada em <data> como Não aderente", sem botões de mudança; só Observações tem Editar; o Histórico abre. A URL: "Prospecção encerrada: só as Observações se editam." |
| TRI-17 (`RN-72`) | `coord.teste`, `lider1.teste` | Em Observações da A-4: Editar, escreva, salve. Com outra pessoa editando Observações ao mesmo tempo, abra. | "Registro salvo."; linha de alteração na trilha; a outra pessoa vê "Em edição por …". |
| TRI-18 (`RF-PRO-012`, **Super User**) | **Super User**, `coord.teste` | Sistema › Fluxos de trabalho › Prospecção › Transições: na Triagem → Não aderente, negue "Executar transição" à Coordenação. Como `coord.teste`, tente "Marcar como não aderente" e a decisão "Fora do perfil". Devolva a permissão. | Nenhum dos dois encerra; recusa com a mensagem de permissão; a decisão não fica gravada pela metade. |
| TRI-19 | **Super User** | Sistema › Fluxos de trabalho › Prospecção › Transições. | Estão lá as transições da Triagem e da Apresentação e as das etapas 3 a 6: "Mudar para Definir fomento", "Mudar para Proposta em elaboração", "Mudar para Em avaliação", "Registrar o aceite", "Registrar a recusa" e "Registrar desistência". |
| TRI-20 | `pmo.teste` | Abra uma ficha a partir do menu e a janela de uma etapa que não vale para o status, pela URL. | "Não encontrado: o registro não existe ou esta tela não vale para ele no status atual." Nunca a chave crua. |

### 3.17 Delegação da condução

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| DLC-01 (`RF-DEL-002`) | `coord.teste` | Na A-1 (área IA Cognitiva gravada pelo questionário): "Delegar a condução". | O campo Área já vem com IA Cognitiva e a fila filtrada por ela; carga "N de 20" contra o limite, alinhamento ao tema e "Sugerido" no primeiro abaixo do limite. Um botão "Designar" por linha; sem botão na barra nem rádio. A opção vazia "Escolha a área" também está no campo; escolhida, a tela volta com a área gravada. |
| DLC-02 (PEN-223) | `coord.teste` | Numa prospecção em Triagem sem questionário (sem área gravada): "Delegar a condução". Depois escolha IA Cognitiva no campo. | O campo abre vazio, "Escolha a área", com "A fila aparece depois que você escolhe a área."; sem fila, motivo, justificativa nem "Registrar a fila esgotada". Escolhida a área, a tela recarrega com a fila de IA Cognitiva. |
| DLC-03 (`RF-DEL-002`) | `admin.teste`, `coord.teste` | `conducao.limite_por_lider` = 1 a partir de agora; deixe o Líder Fictício Um com carga cheia; noutra prospecção de IA Cognitiva, "Designar" na linha dele sem justificativa; depois com "Conhece a empresa (fictício)". Dê dois cliques rápidos no "Designar". Volte o limite a 20. | A linha tem "Exige justificativa". Sem ela: "Justificativa: obrigatória para quem está com a carga cheia, para quem não é o sugerido e com a fila esgotada." com "→ Ir"; o digitado e a linha escolhida voltam. Com ela: "Condução delegada. O Líder muda quando o designado aceitar." Os dois cliques criam uma delegação só. |
| DLC-04 (`RF-DEL-008`, `RF-PRO-006`) | `coord.teste`, designado | Na A-1, "Designar" no sugerido. Mailpit. Como o designado: Minhas delegações (o número no item do menu) › Responder › Aceitar. Como `coord.teste`, a ficha e o Histórico. | O designado vai para o fim da fila. E-mail "Delegação da condução da prospecção ABI-NNN/AAAA aguarda sua resposta", no idioma da administração dele. A resposta mostra o resumo; "Delegação aceita: você é o Líder da prospecção."; "Líder com delegação aceita" feito; novo Líder no cabeçalho. O Histórico mostra "Delegação da condução: <designado> passou a conduzir", em nome de quem aceitou. |
| DLC-05 | `coord.teste`, designado | Noutra prospecção, delegue e cancele a pendente com motivo. Delegue de novo; o designado recusa com motivo. | Cancelar e recusar pedem motivo. E-mails: "Delegação da prospecção … cancelada" ao designado e "Delegação da prospecção … recusada" a quem delegou. O Líder não muda. A pendente da Coordenação fica na aba "Pendentes de resposta". |
| TRI-09 (`RF-PRO-004`) | sessão 1 `coord.teste`, sessão 2 o Líder da A-1 (o designado aceito no DLC-04) | Rode este passo da Triagem aqui, depois do DLC-04 e antes do DLC-06: na A-1, com tudo feito na Triagem, sessão 1 abre a ficha; sessão 2 desmarca o ponto focal e salva; sessão 1 clica "Mudar para Apresentação". Volte a marcar o ponto focal. | "O status não mudou: falta cumprir o que esta etapa pede." com "Ponto focal da empresa → Ir" e o ⓘ; fica em Triagem. |
| DLC-06 (`RN-78`) | `coord.teste` | Leve a A-1 à Apresentação ("Mudar para Apresentação"). Filas por área › IA Cognitiva e "Delegar a condução" de outra. | O Líder da A-1 tem carga 1 nas duas telas. |
| DLC-07 (`RF-DEL-009`) | `lider1.teste`, `lider2.teste` | Registre como `lider1.teste` a **A-3** (ABI, porta 2) com a pergunta 1 em "Simulação, gêmeo digital, realidade estendida ou modelagem computacional". Abra como os dois Líderes; como `lider2.teste`, "Assumir a condução". | O Líder Um vê o aviso do redirecionamento sem botão; o Líder Dois vê "Assumir a condução" e vira Líder. O Histórico mostra "Delegação da condução: Líder Fictício Dois passou a conduzir". |
| DLC-08 (`RN-38`, `RF-PRO-006`) | `admin.teste`, `coord.teste` | `conducao.limite_por_lider` = 1; todos da fila de IA Cognitiva com carga cheia. Em "Delegar a condução" de outra prospecção de IA Cognitiva, "Registrar a fila esgotada" primeiro com a justificativa vazia, depois com decisão e justificativa. Abra o Histórico. Volte o limite. | Todos com "Cheia" e "Exige justificativa"; a janela "Fila de IA Cognitiva esgotada" diz "Todos da fila estão com a carga cheia ou fora do tema. A decisão é da gestão e fica registrada como exceção." e grava; com a justificativa vazia, volta "Justificativa: obrigatória…" com "→ Ir" e a decisão escolhida. O Histórico mostra "Exceção da fila esgotada", com a justificativa na coluna Motivo e sem "designado" (a exceção não designa ninguém). |
| DLC-09 (`RF-DEL-008`) | `coord.teste` | Com uma delegação pendente, encerre a prospecção ("Marcar como não aderente"). Minhas delegações › Respondidas; Mailpit. | Cancelada com "Cancelada pelo sistema: a prospecção foi encerrada como Não aderente"; e-mail "Delegação da prospecção … cancelada pelo sistema" ao designado. |
| DLC-10 (`RF-DEL-009`) | `coord.teste` | Com uma sugestão de redirecionamento aberta (como no DLC-07), mude a área principal da prospecção na Qualificação (só a Coordenação enquadra). | A sugestão fecha com "Fechada pelo sistema: a área principal mudou para …"; nenhum e-mail. Uma delegação pendente não é cancelada só por trocar a área. |

### 3.18 Apresentação e temperatura

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| APR-01 (`RF-APR-001`, `RN-53`) | `lider1.teste` (Líder da A-1) | Na A-1 (Apresentação): "Registrar a apresentação", formato "Na empresa", sem visita nem ambientes; salve. Depois com a data da apresentação de anteontem (calendário), visita, ambientes e percepções "Perdas no envase; interesse em visão computacional (fictício)". Depois troque o formato para "On-line". | Fora do on-line, visita e ambientes são obrigatórios e o envio é barrado. Completo: "Percepções gravadas em <data> às <hora>." com "Com atraso". No "On-line", visita e ambientes somem e não se exigem. |
| APR-02 | Líder da A-1 | "Preencher" da pasta e do canal: `https://arquivos.exemplo.invalid/pasta` e `https://canal.exemplo.invalid/canal`. | Contados como feitos. |
| APR-03 (`RN-70`, `RF-PRO-006`) | Líder da A-1 | "Avaliar a temperatura": responda as seis questões; salve. Procure um campo para escolher a temperatura. Abra o Histórico. | Quente ou Fria calculada pelos pontos e pelo fator de tempo, com o detalhe na janela ("12 × fator 1,0 = 12,0 (Quente a partir de 7)"); nenhum campo para escolher. Histórico: "Mudança da temperatura: de não calculada para Quente". |
| APR-04 (`RN-70`, `RF-PRO-006`) | Líder da A-1, `admin.teste` | Responda de novo mudando só uma resposta que não troca a faixa; salve. Depois mude respostas até trocar a faixa; salve. Abra o Histórico e a trilha da Auditoria. | O recálculo que não muda a faixa não aparece no Histórico; na trilha aparece como "Recálculo da temperatura". A troca de faixa aparece no Histórico como "Mudança da temperatura: de Quente para Fria" (ou o contrário). |
| APR-05 (`RF-PRO-010`) | `coord.teste`, `admin.teste` | Abra a janela Temperatura da A-1. Abra a URL `…&task=prospeccao.edit&layout=secao&secao=temperatura&tmpl=component&id=<A-1>`. | Só leitura, com "Quem responde: <Líder>, o Líder da prospecção"; sem "Responder às questões". A URL: "Só o Líder da prospecção responde às questões da temperatura." |
| APR-06 (`RN-53`) | Líder da A-1 | Sem a data do resumo à empresa, "Mudar para Demanda(s) identificada(s)". Depois "Preencher" do "Resumo enviado à empresa" (data pelo calendário) e de novo. | Linha própria "Resumo enviado à empresa"; recusa com "Resumo enviado à empresa → Ir". Com a data, muda; ao reabrir, a data em dd/mm/aaaa. |

### 3.19 Solução técnica, Valor, ticket e trilha (etapa 3)

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| SOL-01 (`RN-76`) | `lider1.teste` | Na P-1, "Preencher" da Estimativa rápida: faixa mínima R$ 380.000,00, máxima R$ 520.000,00, prazo 10 meses, data da apresentação formal de hoje (calendário). Olhe o Valor antes de salvar; salve. Clique no Valor do cabeçalho. | Ao digitar, Valor R$ 450.000,00, só leitura. Grava. Cabeçalho "Valor da prospecção R$ 450.000,00"; a janela mostra "Ponto médio da estimativa rápida", as duas faixas e "(R$ 380.000,00 + R$ 520.000,00) ÷ 2". |
| SOL-02 (`RN-11`) | `lider1.teste` | No SOL-01, repare no aviso ao digitar a faixa máxima; depois de salvar, Mailpit e Histórico. | Acima de R$ 400.000,00, a janela avisa que a Coordenação vai receber e-mail; abaixo, some. A ficha: "A faixa máxima (R$ 520.000,00) passa do ticket médio de referência (R$ 400.000,00). A Coordenação foi avisada por e-mail em <data> às <hora>." E-mail "ABI-NNN/AAAA: estimativa acima do ticket médio" a cada conta ativa da Coordenação, com faixa, ticket e link. Histórico com "Sistema · Aviso por e-mail". |
| SOL-03 (`RN-11`) | `lider1.teste` | Salve a Solução técnica sem mudar. Depois faixa máxima R$ 540.000,00; salve. | Regravar a mesma faixa não manda e-mail. A faixa nova manda e-mail novo; Valor R$ 460.000,00. |
| SOL-04 (`RN-12`) | `lider1.teste` | Na P-1, "Feitos" do quadro. Na P-2: faixa R$ 100.000,00 a R$ 150.000,00, prazo 5, sem data formal; salve. | Na P-1, "Justificativa estratégica" entre os feitos: "Não se aplica: o Valor não fica abaixo do mínimo." Na P-2 (R$ 125.000,00), pendente; nenhum e-mail. |
| SOL-05 (`RF-PRO-014`) | `lider1.teste`, `coord.teste` | Na P-8 (sem faixa), quadro "Para chegar a Definir fomento"; "Preencher" do "Valor da prospecção". | Pendente, sem "Dispensar" para o Líder (a Coordenação vê "Dispensar"). "Preencher" abre a Solução técnica. |
| SOL-06 (`RN-11`) | **Super User**, `lider1.teste` | Configuração global › Servidor › "Enviar e-mail" = Não. Na P-8, faixa R$ 380.000,00 a R$ 520.000,00, prazo 10; salve. | Grava. A ficha diz que a faixa passa do ticket, "mas o aviso por e-mail não saiu para a única pessoa da Coordenação" (ou "para N das M pessoas"), e que será tentado de novo. Nenhum e-mail. No quadro, "Valor da prospecção" feito: "R$ 450.000,00, ponto médio da faixa." com "Ver a conta". |
| SOL-07 (`RN-11`) | **Super User**, `lider1.teste` | "Enviar e-mail" = Sim. Na P-8, salve a Solução técnica sem mudar. | Sai o aviso a cada conta ativa da Coordenação; "a Coordenação recebeu o aviso por e-mail"; Histórico com "Sistema · Aviso por e-mail". |
| SOL-08 (`RN-11`) | `admin.teste`, `lider1.teste` | Ponha `pmo.teste` também na Coordenação. Salve a Solução técnica da P-8 sem mudar a faixa. | Só `pmo.teste` recebe: quem já recebeu a mesma faixa não recebe de novo. |
| SOL-09 (`RN-11`) | `lider1.teste`, `admin.teste` | Na P-8, faixa máxima R$ 600.000,00; salve. Salve de novo sem mudar. Tire `pmo.teste` da Coordenação. | Na faixa maior, `coord.teste` e `pmo.teste` recebem; na seguinte, nenhum e-mail. |
| SOL-10 (`RN-67`) | `lider1.teste` | Na P-2, Dados da prospecção: Comercial com "Contratação direta", sem fontes; Proposta com prazo 5, bolsistas 0, potencial de PI "Não", link `https://exemplo.invalid/registro/2`. Clique no selo da trilha. | Antes: "Completa", com contratação e PI em "Ainda sem dado". Depois: selo "Simplificada"; a janela Trilha mostra os quatro critérios com o valor, o limite e "Atende". |
| SOL-11 (`RN-67`) | `lider1.teste` | Quadro da P-2: a data da apresentação formal; escreva a justificativa estratégica. | A data entre os feitos como "Dispensado pela trilha simplificada."; com a justificativa, "Mudar para Definir fomento" liberado. Não mude ainda. |
| SOL-12 (`RN-67`) | `lider1.teste` | Prazo 8 na Solução técnica da P-2; salve. Volte a 5; salve; "Mudar para Definir fomento". | Com 8, "Completa", o prazo "Não atende" e a data formal pendente. Com 5, "Simplificada", e a mudança acontece sem a data. |
| SOL-13 (`RN-67`, `RN-76`) | `coord.teste` | Lista de Prospecções: colunas Valor e Trilha; ordene por Valor nos dois sentidos; filtre Trilha "Simplificada" e por Etapa. | P-1 R$ 460.000,00 "Completa"; P-2 R$ 125.000,00 "Simplificada". Valor ordena como número; sem faixa, "a calcular". Filtros funcionam. |

### 3.20 Comercial e Proposta (etapas 4 e 5)

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| COM-01 | `lider1.teste` | Na P-1, "Mudar para Definir fomento". | Vai para Definir fomento; quadro "Para chegar a Proposta em elaboração" com Contratação, Papel de cada empresa e Valor por fonte. |
| COM-02 (`RN-28`) | `lider1.teste` | Comercial: "A definir"; fonte "Indústria/mercado" R$ 459.999,99; olhe a soma; salve. | Ao digitar, "Faltam R$ 0,01."; grava; Contratação e Valor por fonte continuam pendentes e o botão desabilitado. |
| COM-03 (`RN-28`) | `lider1.teste` | "Contratação direta", fonte R$ 460.000,00; tente a mesma fonte duas vezes; salve com uma. Papel da ABI, se pendente. Mude para Proposta em elaboração. | A fonte repetida: "Cada fonte de receita entra uma vez só, escolhida entre as ativas, com o valor em dinheiro." Com uma, 3 de 3 e a mudança acontece. |
| PRO-01 (`RN-71`) | `lider1.teste` | P-1, Proposta: prazo 10, bolsistas 0, potencial de PI "Sim", link `https://exemplo.invalid/registro/1`, sem a cláusula; salve. | Com "Sim", o campo da cláusula aparece; grava; "Cláusula de propriedade intelectual acordada" pendente com "Preencher"; o potencial feito ("Sim."); "Mudar para Em avaliação" desabilitado. Os rádios mostram "Não" e "Sim". |
| PRO-02 (`RN-71`) | `lider1.teste` | Escreva a cláusula; parceiro de PD&I GDT, tipo "ISI de outro DR", repasse R$ 50.000,00; salve. Troque o potencial para "Não" e olhe a cláusula; volte a "Sim" com a cláusula; salve; "Mudar para Em avaliação". | Com "Não", o campo da cláusula some. Com "Sim" e a cláusula, todos feitos, a cláusula com o texto, e a P-1 vai para Em avaliação. Parceiro "Gama Delta Tecnologia Ltda (GDT) · ISI de outro DR · R$ 50.000,00". |
| PRO-03 (`RF-PRO-014`) | `lider1.teste` | Na P-9, Proposta: potencial "Não", prazo 8, bolsistas 0, link `https://exemplo.invalid/registro/9`; salve. Olhe o quadro "Para chegar a Em avaliação". | A cláusula entre os feitos com "Não se aplica" e "O potencial de propriedade intelectual é Não.", contada no "N de M feitos". |
| PRO-04 (`C21`) | `lider1.teste` | Na P-9, Proposta: parceiro de PD&I **ABI** (repasse R$ 10.000,00); salve. | "Parceiros de PD&I: Alfa Beta Indústria Ltda é a empresa principal desta prospecção e não pode ser também parceira de PD&I." com "→ Ir"; o digitado volta; nada grava. |
| PRO-05 (`C21`) | `lider1.teste` | Feche. Em "Empresas", vincule a GDT; salve. Na Proposta, parceiro GDT; salve. | A GDT fica vinculada. Proposta: "Parceiros de PD&I: Gama Delta Tecnologia Ltda já é uma empresa vinculada a esta prospecção e não pode ser também parceira de PD&I." com "→ Ir". A coluna Principal das empresas mostra "Não" para a GDT, nunca "Nunca". |
| PRO-06 (`C21`) | `lider1.teste` | Parceiro "Parceira Exemplo Instituto"; salve. Em "Empresas", tente vinculá-la. | Proposta grava. Empresas: "Empresas vinculadas: Parceira Exemplo Instituto já é parceira de PD&I desta prospecção e não pode ser também vinculada." com "→ Ir". |
| PRO-07 (`C21`) | `lider1.teste` | Na P-9, seção Empresa ("Editar" ou "Preencher"). | Só o papel da empresa; nenhum campo troca a principal. |
| PRO-08 (`RF-PRO-014`) | `lider1.teste` | Na P-9, potencial "Sim" sem cláusula; salve. Depois a cláusula "Cláusula fictícia de PI"; salve; "Mudar para Em avaliação". | Sem a cláusula, pendente e o botão desabilitado. Com ela, todos feitos e a P-9 vai para Em avaliação. |

### 3.21 Aceite e quem encerra (etapa 6)

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| ACE-01 (`RN-21`, decisão 9B) | `pmo.teste` | Abra a P-4 (Proposta em elaboração). Abra `index.php?option=com_prometheus_prospeccoes&task=prospeccao.edit&layout=secao&secao=encerramento&para=desistencia&tmpl=component&id=<P-4>`. | O PMO edita as seções, mas não vê "Registrar desistência". A URL volta à ficha com "Você não tem permissão para esta mudança de status." e nada grava. |
| ACE-02 (`RN-21`) | `lider1.teste`, `coord.teste` | Na P-4, "Registrar desistência"; feche sem confirmar. | Os dois veem o botão e a janela abre; a P-4 não muda. |
| ACE-03 (`RN-77`) | `lider1.teste` | Na P-1, quadro "Para chegar a Aceita", "Aceita"; confirme com a evidência vazia. | "Mudar ABI-NNN/AAAA para Aceita?" com "Aceita é status final: depois, só o contrato, as receitas, a execução e o handoff mudam.", valor final sugerido R$ 460.000,00 e a data de hoje (dd/mm/aaaa, nunca "2021-12-26"). Barra "Faltam: Tipo da evidência, Evidência do aceite" com "→ Ir"; não envia. Quadro com valor final, evidência, data da decisão e valor por fonte. |
| ACE-04 (`RN-77`, `RN-51`) | `lider1.teste` | Valor final R$ 540.000,00, tipo "E-mail", evidência "E-mail fictício de hoje, assunto Aceite da proposta"; tente colar mais de 500 caracteres; procure anexo. Confirme. | Até 500 caracteres; sem anexo. "Aceite gravado: a prospecção mudou para Aceita."; Histórico com a mudança em nome de Líder Fictício Um. |
| ACE-05 (`RN-21`) | **Super User** ou `admin.teste`, `lider1.teste` | Permissões das Prospecções: "Editar" do Líder Responsável = Negado. Na P-10, "Registrar desistência", causa "Sem retorno", confirme. Devolva o "Editar". | Sem Editar nas seções, mas com "Aceita", "Registrar a recusa" e "Registrar desistência". "Encerramento gravado: a prospecção mudou para Desistência." |
| ACE-06 (`RN-21`) | `admin.teste`, `lider1.teste` | "Encerrar a prospecção" do Líder = Negado. Na P-11, olhe o quadro; abra `…&task=prospeccao.edit&layout=secao&secao=aceite&tmpl=component&id=<P-11>`. Devolva o Encerrar. | Edita as seções, sem "Aceita", recusa ou desistência, sem "Preencher" do valor final, da evidência e da data; o "Valor por fonte de receita" continua com "Preencher". A URL: "Você não tem permissão para esta mudança de status." |
| ACE-07 (`RN-77`) | `coord.teste` | Na P-11, quadro "Para chegar a Aceita". Copie o endereço do "Dispensar" do valor final, troque o `requisito=` pelo da evidência (ID em Requisitos da transição), abra e tente gravar. | A evidência não tem "Dispensar"; os outros três têm. Pela URL: "Este requisito não se dispensa: ele está inativo ou não tem grupo de dispensa."; nada dispensado. |
| ACE-08 (`RN-25`) | `lider1.teste` | Na P-9 (Em avaliação): "Aceita", valor final R$ 250.000,00, "E-mail", "E-mail fictício de hoje"; confirme. Em Registrar demanda, escolha a Parceira Exemplo Instituto e veja "Empresa nova"; depois a ABI. Cancele. | P-9 Aceita. Parceira: "Sim. Sem contrato anterior nem prospecção Aceita nos últimos 3 anos." ABI: "Não. …". |

### 3.22 Encerramento sem conversão

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| ENC-01 (`RN-21`) | `lider1.teste` | P-6 (Apresentação): "Registrar desistência" sem causa; depois "Sem retorno", data de hoje, lições "Teste fictício"; confirme. | Sem causa, nada muda. Com ela, Desistência; ficha só leitura; cabeçalho "Causa principal Sem retorno" e "Decidida em". |
| ENC-02 (`RN-21`) | `lider1.teste` | Na P-6, "Encerramento". | Só leitura: status, causa, data, lições e "Registrado por Líder Fictício Um, <data> <hora>". Só Observações tem Editar. |
| ENC-03 (`RN-21`) | `lider1.teste` | P-3 (Definir fomento): "Registrar desistência", escolha a causa, Cancelar. Repita com "Mudança de prioridade da empresa" e confirme. | Cancelar não grava. Confirmando, Desistência com a causa. |
| ENC-04 (`RN-21`) | `lider1.teste` | P-5 (Em avaliação): "Registrar a recusa", "Preço/orçamento"; confirme. | Recusada, causa no cabeçalho. |
| ENC-05 (`RN-21`) | `coord.teste` | P-4: "Mudar como exceção" para Recusada, com motivo, sem causa. Depois causa "Escopo/solução técnica" e a data da decisão sugerida (ou escolhida no calendário). | Com Recusada, causa, data e lições aparecem, causa e data obrigatórias (somem com outro status); sem a causa, a recusa vem do servidor ("Causa principal: preencha este campo." com "→ Ir" e a lista de erros), com o status e o motivo de volta, e nada muda. Com a causa e a data, Recusada, causa gravada. |
| ENC-06 (`RN-21`) | `coord.teste` | P-7 (Triagem): decisão "Fora do perfil"; olhe os campos; repare, sem salvar, em "Encaminhar ou coexecutar"; salve com "Fora do perfil". | "Fora do perfil" traz a causa "Fora de perfil", a data de hoje e as lições; botão "Salvar e encerrar como Não aderente". "Encaminhar ou coexecutar" sugere "Outro". Grava Não aderente, causa no cabeçalho. |
| ENC-07 | `leitor.teste` | Abra a P-1 antes do aceite (ou outra em andamento) e a P-2. | Sem Aceita, Registrar a recusa e Registrar desistência. |

As prospecções encerradas antes do pacote 1.3.0 mostram a causa "Não registrada: encerrada antes da versão 1.3.0" e "Decidida em —".

### 3.23 Aceita, contrato e handoff

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| ACT-01 (`RN-72`) | `lider1.teste` | P-1 (Aceita), "Dados da prospecção"; depois `…&task=prospeccao.edit&layout=secao&secao=comercial&tmpl=component&id=<P-1>`. | A janela abre com a mensagem no alto, com o cadeado: "Prospecção Aceita: os dados das etapas anteriores ficam travados. Só o contrato, as receitas, a delegação da execução e o handoff ainda mudam." Só Observações tem Editar (o contrato continua pelo "Preencher" do quadro da passagem à execução). A URL volta com a mesma mensagem. O Histórico abre. Nas encerradas sem conversão (Recusada, Desistência, Não aderente), a janela não tem essa mensagem. |
| ACT-02 (`RN-30`) | `lider1.teste`, `coord.teste` | Sem o contrato, a barra da P-1. Como `coord.teste`, `index.php?option=com_prometheus_delegacao&view=delegar&tipo=execucao&prospeccao=<P-1>`. | Sem "Delegar a execução" (tem "Handoff"). A URL: "A passagem à execução ainda não está completa: faltam a data de assinatura, o valor por fonte ou a receita por ano." |
| ACT-03 (`RN-30`) | `lider1.teste` | "Para concluir a passagem à execução", "Preencher" do contrato: assinatura hoje (calendário), `CT-2026-0001`; receitas somando R$ 539.999,99; salve. Depois somando R$ 540.000,00; salve. Reabra. | Anos sugeridos pelo prazo (10 meses). "Faltam R$ 0,01." e grava, receita pendente. Com a soma igual, feitos, e a barra da `coord.teste` (quem delega) ganha "Delegar a execução". A assinatura reabre em dd/mm/aaaa. |
| ACT-04 (`RN-40`, `RN-51`) | `pmo.teste` | P-1, "Handoff": marque um item com data futura; outro com a data apagada; depois os seis com a data que a janela traz (hoje) e uma observação curta. Procure anexo. | Data futura: "A data não pode ser futura." e a observação volta. Data apagada: "Feito em: preencha este campo." com "→ Ir" e a observação de volta. Seis itens com "Feito em" e "Por"; a data que a janela traz grava; sem anexo; observação até 2.000. Tudo marcado e com a execução já aceita (rode o fim deste passo e o ACT-05 depois do DLE-04): "Handoff concluído em <data>", borda verde. |
| ACT-05 (`RN-40`) | `pmo.teste`, `coord.teste` | Lista de Prospecções: "Em andamento", depois "Encerradas". No Handoff, desmarque um item com motivo; olhe lista e quadro. Remarque. | Concluído: sai de "Em andamento" e entra em "Encerradas". Desmarcar pede motivo: "Item desmarcado; ele volta a pendente."; volta a "Em andamento". |
| ACT-06 | `coord.teste`, `lider2.teste` | Abra o Handoff da P-1. | Veem os itens, sem Marcar nem Desmarcar. |
| ACT-07 (`RN-30`) | `lider1.teste`, `coord.teste` | P-9 (Aceita): contrato com assinatura hoje, `CT-2026-0002`, receitas somando R$ 250.000,00; salve. Como `coord.teste`, "Delegar a execução"; saia sem delegar. | Sem aviso de troca nem campo do motivo: primeira delegação da execução. |

### 3.24 Delegação da execução

A P-1 não tem área gravada (chegou à Demanda(s) identificada(s) pela exceção).

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| DLE-01 (PEN-223) | `coord.teste` | Na P-1, "Delegar a execução". | Título "Delegar a execução: ABI-NNN/AAAA"; campo Área vazio, "Escolha a área"; "A fila aparece depois que você escolhe a área."; sem fila. |
| DLE-02 (`RN-35`, `RF-DEL-007`) | `coord.teste` | Escolha IA Cognitiva. Olhe a ordem e a carga; "Designar" na linha de `lider1.teste`. Mailpit e ficha. | O Líder primeiro, com "Líder desta prospecção" e "Sugerido", carga "0 de 5"; depois a fila de execução da área. "Execução delegada. O responsável pela execução muda quando o designado aceitar." E-mail "Delegação da execução da prospecção ABI-NNN/AAAA aguarda sua resposta". Quadro: "Delegada a Líder Fictício Um em <data>; aguarda o aceite." com "Ver a delegação"; cabeçalho "Execução · Aguarda o aceite". |
| DLE-03 (`RF-DEL-007`) | `lider1.teste`, `coord.teste` | Minhas delegações; filtro por tipo; recuse com motivo. Coordenação delega de novo; o Líder aceita. | Coluna "O quê" com "Execução"; filtro com Condução e Execução. "Delegação recusada. Quem delegou recebe o aviso."; e-mail "Delegação da prospecção ABI-NNN/AAAA recusada"; a ficha volta a oferecer "Delegar a execução". Aceite: "Delegação aceita: você é o responsável pela execução da prospecção."; cabeçalho com o responsável; a linha do quadro feita, com a data. |
| DLE-04 (`RN-35`, decisão 7B, PEN-222) | `coord.teste` | P-1 (execução aceita por `lider1.teste`): "Delegar a execução", IA Cognitiva. | "A execução está com Líder Fictício Um desde <data>. Uma nova delegação aceita troca o responsável."; "Motivo da troca do responsável" obrigatório, com ⓘ, acima da Área. A linha do Líder Um: "Líder desta prospecção", "Responsável atual", a carga e "Já é o responsável: não se escolhe de novo", sem "Sugerido" e sem "Exige justificativa". "Sugerido" fica no primeiro da fila que pode ser escolhido (Líder Fictício Dois, com só os dois na fila de execução). |
| DLE-05 (`RN-35`) | `coord.teste` | "Designar" na linha de uma pessoa que não é a sugerida, só com o motivo. | "Justificativa: obrigatória para quem está com a carga cheia, para quem não é o sugerido e com a fila esgotada." com "→ Ir"; o motivo volta. (Pule se a fila só tem o sugerido.) |
| DLE-06 (`RN-35`) | `coord.teste` | "Designar" o sugerido sem o motivo. Repita a 360 px, depois de clicar no motivo e sair dele vazio. | "Motivo da troca do responsável: obrigatório para delegar a execução que já foi aceita por alguém." com "→ Ir", que foca o campo; a escolha volta; nada delegado. A 360 px, o "Designar" não se move ao sair do motivo e a recusa chega. |
| DLE-07 (`RN-35`, `RF-DEL-007`) | `coord.teste`, `lider2.teste` | Motivo "Troca fictícia: o responsável saiu de férias longas", sem justificativa, "Designar" o sugerido (Líder Fictício Dois). Ele aceita. Histórico da P-1 (como `coord.teste`). | Delegada sem pedir justificativa; e-mail a `lider2.teste`. Depois do aceite, "Execução Líder Fictício Dois". O Histórico tem uma linha "Troca do responsável pela execução: Líder Fictício Um → Líder Fictício Dois" com o motivo, e nenhuma "Alteração" para essa troca. |
| DLE-08 (`RN-35`) | `admin.teste` | Trilha: filtre a Ação por "Troca do responsável pela execução" e abra a linha. | A linha da P-1; o detalhe com o motivo e "Pessoa" antes e depois. |
| DLE-09 (`RN-35`, **Opcional**) | `coord.teste` | Na tela de delegar, com F12, troque o `value` do "Designar" de uma linha pelo número do colaborador do responsável atual e clique. | "Esta pessoa já é o responsável pela execução desta prospecção: escolha outra pessoa da fila."; nada delegado. |
| DLE-10 (`RN-35`) | `admin.teste`, `coord.teste` | `execucao.limite_por_responsavel` = 1 a partir de hoje; abra "Delegar a execução" da P-9, IA Cognitiva. Saia sem delegar e volte o limite a 5. | Quem tem uma execução aparece com "1 de 1", "Cheia" e "Exige justificativa". Em Filas por área, a fila de execução conta a execução na carga. |
| REG-12 | `admin.teste` | Rode este passo das Regras aqui, depois do DLE-10: abra `execucao.limite_por_responsavel`. | A vigência que valia antes da do DLE-10 está encerrada, e o "Até" dela mostra o último dia em que valeu: a véspera da seguinte quando a seguinte começou à 00:00, ou o próprio dia quando a seguinte começou no meio dele (a vigência agendada "a partir de hoje" começa na hora em que se grava, e a anterior valeu até ali). |

### 3.25 Lista de Prospecções e "Minhas"

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| LIS-01 (`RF-ACO-001`) | `lider1.teste` | "Minhas" = "Só as minhas", Situação padrão; depois "Todas". | Em andamento: as abertas em que ele é Líder, responsável pela execução ou quem registrou; a P-1 com o handoff concluído fica fora. Com "Todas", entram as encerradas. Combina com os outros filtros e a ordenação; a 360 px, etiquetas "Situação: Todas" e "Minhas: Só as minhas" com ×. |
| LIS-02 (`RF-ACO-001`) | `pmo.teste` | "Só as minhas", "Todas". | A P-13, que ele registrou, e as outras que ele registrou (a Delta Épsilon não tem prospecção). |
| LIS-03 (`RF-ACO-001`) | `lider2.teste` | "Só as minhas", "Todas". | A P-1 (responsável pela execução desde o DLE-07), a P-13 e as que ele conduz. |
| LIS-04 (`RF-ACO-001`) | `leitor.teste` | "Só as minhas". | Vazia, com "Nenhuma prospecção em que você seja o Líder, o responsável pela execução ou quem registrou a demanda. Tire o filtro Minhas para ver todas." |
| LIS-05 | `lider1.teste`, `coord.teste`, `leitor.teste` | Lista sem mexer nos filtros. | Situação padrão "Em andamento". |
| LIS-06 (`RF-ACO-001`) | `coord.teste` | Busque pela identificação inteira de uma prospecção como a lista a mostra (por exemplo "ABI-007/2026"), depois só pelo número ("007/2026") e pela sigla com o número em minúsculas ("abi-007"). | As três acham a prospecção. |

### 3.26 Sessão

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| SES-01 (`RS-03`) | **Super User**, `lider1.teste` | Configuração global: tempo de sessão 7 minutos (`sessao.minutos_aviso` é 5). Como `lider1.teste`, abra uma seção e digite parando a cada minuto, por 10 minutos; olhe a pílula "Sessão N min". Depois pare de digitar. Volte o tempo de sessão. | A pílula reinicia a cada digitação; a sessão não vence nem avisa enquanto digita. Parado uns 2 minutos, a pílula muda de cor e vem "Sua sessão termina em 5 minutos por falta de uso." com "Continuar conectado". |
| SES-02 (`RS-03`) | **Super User**, `lider1.teste` | Duas abas da mesma conta, uma delas numa seção aberta para editar; espere o aviso nas duas e use "Continuar conectado" numa. Depois deixe vencer sem clicar. Recarregue a entrada numa aba. Abra de novo, numa terceira aba, uma ficha velha (aberta antes de vencer) e clique em Salvar. Entre de novo; depois saia pelo menu do usuário. | Na outra aba o aviso some, sem sair. Ao vencer, as duas voltam à entrada com "A sessão terminou depois de N minutos sem uso. Entre de novo."; recarregar a entrada mostra de novo; o Salvar da ficha velha cai na entrada com a mesma mensagem. Depois de entrar de novo, e depois de sair pelo menu, a entrada não mostra o motivo. |
| SES-03 (`RS-03`) | `lider1.teste` | Passe o mouse na pílula e abra o menu do usuário. | O texto da pílula diz o prazo mais perto; o menu mostra "Sem uso: a sessão termina em …" e o limite do dia: "Limite: hoje às HH:MM" ou, quando o limite cai depois da meia-noite, "Limite: amanhã às HH:MM". Digitar não renova o limite do dia. |
| SES-04 (`RS-03`, **Opcional**) | `admin.teste`, `lider1.teste` | `sessao.horas_maximas` = 1 hora; fique perto do limite. Depois volte o parâmetro. | O aviso vem sem "Continuar conectado", só para salvar: "Você chega ao limite de 1 hora de uso de hoje às HH:MM…" ou, se cair depois da meia-noite, "… chega amanhã às HH:MM…". |

### 3.27 Permissões de consulta

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| PER-01 (`RF-ACL-006`) | `leitor.teste` | Empresas, Contratos anteriores e Contatos: abra uma ficha de cada pela lista. Depois `index.php?option=com_prometheus_empresas&task=empresa.edit&id=<ABI>`. | Lista e ficha só leitura (nome no título, campos travados, só Fechar); sem Novo, Editar, Inativar nem Excluir. A URL de edição abre só leitura, sem bloqueio (a ABI não aparece em Bloqueios ativos). |
| PER-02 | `leitor.teste` | Prospecções e as fichas da A-1, A-4, P-1 (Aceita) e P-6, com as janelas Valor, Trilha, Encerramento e Handoff. | Consulta tudo; não vê Registrar demanda, Preencher, Editar, Mudar, Dispensar, Delegar, Designar, Confirmar, Marcar, Minhas delegações nem as saídas. |
| PER-03 | `semprosp.teste` | Abra a ficha da P-1 pela URL. | "Você não tem permissão para acessar isto." (403). |

### 3.28 Celular

| ID | Conta | Ação | Esperado |
| --- | --- | --- | --- |
| CEL-01 (`RI-10`) | as do passo | A 360 px, claro e escuro: Empresas (lista e ficha da ABI com as abas, Nova empresa, o aviso "Matriz encontrada"), Contratos anteriores, Contatos (lista, ficha, inativo, anonimizado), a ficha inativa com Mais ações aberto, Colaboradores, Filas por área e Reordenar (Subir e Descer, e o diálogo da ordem igual à automática), Pedidos de privacidade com o quadro "O que será removido", a página de confirmação do site (normal, recusa, limite, confirmado), Prospecções (com "Só as minhas"), Registrar demanda com o erro, questionário e revisão, a ficha em Triagem, Apresentação, encerrada e Aceita, as janelas (Dados da prospecção, Empresas, Histórico, Apresentação, Temperatura, Preencher, aceite, encerramento, Valor, Trilha, Encerramento, Handoff), as seções Solução técnica, Comercial com duas fontes, Proposta com o parceiro e a recusa, Contrato com três anos, Delegar a condução e a execução (com "Designar" e a recusa do motivo), Minhas delegações, Responder, Dispensas, Versões do questionário, a ficha do parâmetro do ticket depois do cancelamento e o calendário de uma Nova vigência. | Nenhuma tela rola na horizontal; listas próprias e embutidas (fontes, parceiros, receitas) em cartões; abas em sanfona; o diálogo do motivo cabe; a janela ocupa a tela; os botões da barra no menu do Atum; "Designar" cabe na linha; as recusas mostram o "→ Ir". A pílula da sessão fica na barra inferior, ao lado do menu do usuário. |

## 4. Fora deste roteiro

- Os critérios que o agente confere pela foto do banco e pela comparação do núcleo na instalação de cada pacote (`RR-03`): eles vão no relatório da instalação, não em passos de tela.
- O que ainda não é cobrado (NDA, Canvas, arquivos da prospecção, cronograma e propostas, submissões, Desistência automática e o portal): seção 7 de `entrega-3b.md`. Quando cada um chegar, entra aqui.
- Os testes automatizados (tarefa 3.28) cobrem por código o que este roteiro confere pela tela.

## 5. Perguntas para o Bruno

Nenhuma aberta. As duas da versão 1.3.4 (a fila da execução só com o responsável atual abaixo do limite e a ordem e a busca pelo nome nas Regras) foram respondidas pelo Bruno em 29/12/2026 (1A e 2C, ADR 0023) A 1A só pôs a frase na RN-35, sem mudar o sistema; a 2C está nos passos REG-02 e REG-03.
