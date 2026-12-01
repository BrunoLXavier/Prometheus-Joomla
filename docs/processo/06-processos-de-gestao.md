# 6 Processos de gestão (N4)

Os processos de gestão formam o nível 4 (N4) da modelagem. Não pertencem a uma prospecção específica e dão à Coordenação e à Gerência a visão do conjunto das prospecções. São dois:

1)  [processo de gestão 1](#61-planejar-e-gerir-o-funil-de-prospecção) – Planejar e gerir o funil (seção [6.1](#61-planejar-e-gerir-o-funil-de-prospecção));

2)  [processo de gestão 2](#62-apurar-indicadores-nacionais) – Apurar indicadores nacionais (seção [6.2](#62-apurar-indicadores-nacionais)).

## 6.1 Planejar e gerir o funil de prospecção

O processo é gerido como um funil de vendas: parte das contas-alvo abordadas vira contato efetivo, parte dos contatos gera proposta e parte das propostas vira projeto contratado. As metas anuais são calculadas de trás para frente, do valor a contratar até o número de contas a abordar, e acompanhadas todo mês contra uma curva planejada.

Figura 17 – Etapas do funil e correspondência com os processos do manual

```mermaid
flowchart TB
  subgraph funil["Funil de prospecção"]
    direction TB
    f0["Backlog de contas-alvo"]
    f1["Prospecção"]
    f2["Proposta"]
    f3["Negociação"]
    f4["Fechamento"]
    f0 --> f1 --> f2 --> f3 --> f4
  end
  p0["PG1. Planejar e gerir o funil (plano anual, backlog, abordagem ativa)<br/>Marco M0 conta listada · M1 contato registrado"]
  p1["1. Receber demanda · 2. Realizar apresentação<br/>Entrada: M2 contato realizado · saída: M3 NDA assinado (PA2)"]
  p2["3. Solução técnica · 4. Solução comercial · 5. Elaborar proposta<br/>saída: M4 proposta enviada"]
  p3["Em Avaliação · 6. Renegociação<br/>Saída: aceite ou perda"]
  p4["7. Encerrar prospecção · PA1. Delegar responsável (execução)<br/>M5 contrato assinado · M6 execução delegada"]
  f0 -.- p0
  f1 -.- p1
  f2 -.- p2
  f3 -.- p3
  f4 -.- p4
  nota["Perdas (Recusada, Desistência ou Não aderente) podem ocorrer nas etapas e são tratadas em 7. Encerrar prospecção."]
  f4 -.- nota
```

Fonte: elaborado pelo autor (2026).

Quadro 44 – Ficha – Planejar e gerir o funil de prospecção

| **Objetivo**          | Transformar a meta anual em metas de funil, montar, qualificar e alocar o [backlog de contas-alvo](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo) e acompanhar mensalmente o funil realizado contra a curva planejada.                                                                                                                                                                                                                                                                                                                          |
|-----------------------|--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| **Eventos de início** | \(a\) Ciclo anual de planejamento, alinhado ao pacto de gestão com o DR; (b) fechamento mensal do funil.                                                                                                                                                                                                                                                                                                                                                                                                                       |
| **Entradas**          | Metas financeiras do instituto; histórico do funil (marcos M0 a M6) do [sistema de prospecções](07-artefatos-e-ferramentas.md#721-sistema-de-prospecções); cadastro de perfil, área e carga da equipe ([D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe)); áreas de atuação e setores prioritários (seção [1.5](01-introducao.md#15-áreas-de-atuação-e-enquadramento-das-prospecções)); listas de empresas por estratégia.                                                                                                                                                   |
| **Saídas**            | [Plano Anual de Prospecção](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção) com metas por área, por colaborador e curvas mensais ([D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção)); backlog qualificado e alocado ([D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo)); abordagens registradas ([E-25](08-modelos-de-email/E-25.md#e-25--abordagem-ativa-de-conta-alvo); [E-26](08-modelos-de-email/E-26.md#e-26--segunda-tentativa-de-abordagem); [D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo)); relatório mensal do funil ([E-27](08-modelos-de-email/E-27.md#e-27--relatório-mensal-do-funil)); demandas da prospecção ativa (porta (e) de Receber demanda). |
| **Atores**            | Gerência de PD&I, Coordenação, Mercado/Negócios, Líderes Responsáveis e colaboradores com contas alocadas.                                                                                                                                                                                                                                                                                                                                                                                                                     |
| **Ferramentas**       | Sistema de prospecções; [base de contas-alvo](07-artefatos-e-ferramentas.md#7217-base-de-contas-alvo-backlog); [cadastro de equipe](07-artefatos-e-ferramentas.md#7216-cadastro-de-equipe-e-cadastro-de-projetos); e-mail; [reunião semanal de prospecções](07-artefatos-e-ferramentas.md#724-canal-e-reunião-semanal-de-prospecções).                                                                                                                                                                                                                                                                                              |

Fonte: elaborado pelo autor (2026).

Figura 18 – Processo de gestão 1 – Planejar e gerir o funil de prospecção – parte 1 de 2

```mermaid
flowchart LR
  subgraph ger["Gerência de PD&I"]
    s(("Ciclo anual (pacto de gestão com o DR)"))
    g1["PG1.1 Definir metas de receita, despesa e investimento"]
  end
  subgraph coo["Coordenação ISI SVP"]
    g2["PG1.2 Calcular o funil reverso com taxas históricas e ticket médio"]
    g3["PG1.3 Distribuir metas por área e por colaborador"]
    g4["PG1.4 Montar backlog de contas-alvo por estratégia"]
    g6["PG1.6 Qualificar e priorizar contas (área, porte, UF, CNAE)"]
    g7["PG1.7 Alocar contas aos colaboradores da área"]
    la(("A"))
    d["Plano anual de prospecção (D-20) e backlog (D-19)"]
  end
  subgraph mer["Mercado / Negócios (Regional)"]
    g5["PG1.5 Indicar contas e relacionamentos da Regional"]
  end
  s --> g1 --> g2 --> g3 --> g4 --> g5 --> g6 --> g7 --> la
  g7 -.-> d
```

Fonte: elaborado pelo autor (2026).

Figura 18 – Processo de gestão 1 – Planejar e gerir o funil de prospecção – parte 2 de 2

```mermaid
flowchart LR
  subgraph ger["Gerência de PD&I"]
    g12["PG1.12 Aprovar revisão de metas"]
  end
  subgraph coo["Coordenação ISI SVP"]
    s1(("Fechamento mensal"))
    g10["PG1.10 Comparar funil realizado com a curva planejada"]
    gd{"Desvio relevante?"}
    g11["PG1.11 Definir ações: reforçar abordagem, realocar contas, rever premissas"]
    gr{"Exige revisão de metas?"}
    gm{"Junção"}
    e1((("Funil do mês revisado")))
  end
  subgraph lid["Líder Responsável (prospector)"]
    la(("A"))
    g8["PG1.8 Abordar contas alocadas (e-mail, telefone, rede profissional, eventos) – repetitiva"]
    gc{"Contato realizado com interesse?"}
    e2((("Demanda gerada (porta 5 de Receber demanda)")))
    g9["PG1.9 Registrar tentativa; reprogramar ou descartar a conta"]
    e3((("Conta mantida ou retirada do backlog")))
  end
  s1 --> g10 --> gd
  gd -- Sim --> g11 --> gr
  gd -- Não --> gm
  gr -- Sim --> g12 --> gm
  gr -- Não --> gm
  gm --> e1
  la --> g8 --> gc
  gc -- Sim --> e2
  gc -- Não --> g9 --> e3
```

Fonte: elaborado pelo autor (2026).

Quadro 45 – Atividades – Planejar e gerir o funil de prospecção

| **ID**                                                 | **Atividade**                        | **Executor** | **Descrição**                                                                                                                                                                                               | **Ações**                                                                                                                            | **Entradas**                                                                                                            | **Saídas**                                                                                                                                                    | **Ferramenta**                                      | **Modelo**                                                                                                                      |
|--------------------------------------------------------|--------------------------------------|--------------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|--------------------------------------------------------------------------------------------------------------------------------------|-------------------------------------------------------------------------------------------------------------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------------|-----------------------------------------------------|---------------------------------------------------------------------------------------------------------------------------------|
| **PG1.1**                                              | Definir metas financeiras            | Gerência     | Metas anuais alinhadas ao pacto de gestão com o DR, comparadas ao realizado do ano anterior.                                                                                                                | • Definir as metas anuais<br>• Registrar o realizado do ano anterior                                                                 | Pacto de gestão                                                                                                         | metas financeiras ([D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção))                                                                                                   | –                                                   | [D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção)                                                                                         |
| **PG1.2**                                              | Calcular o funil reverso             | Coordenação  | Conversão da meta de valor contratado em metas de funil com o ticket médio e as taxas históricas (RN-41), pelo funil reverso desta seção.                                                         | • Calcular o valor a contratar<br>• Calcular as metas de funil<br>• Registrar as premissas<br>• Montar as curvas mensais             | Metas financeiras ([D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção)); histórico do funil                                         | metas de funil e curvas ([D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção))                                                                                             | sistema de prospecções                              | [D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção)                                                                                         |
| **PG1.3**                                              | Distribuir metas                     | Coordenação  | Distribuição das metas por área e por colaborador, segundo cargo e capacidade, respeitando os limites de delegação do [processo de apoio 1](05-processos-de-apoio.md#51-delegar-responsável--prospecção-e-execução).                    | • Distribuir as metas por área<br>• Distribuir as metas por colaborador<br>• Registrar as metas individuais                          | Metas de funil ([D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção)); [D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe)       | metas por área e individuais ([D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção))                                                                                        | cadastro de equipe                                  | [D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção); [D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe)                                |
| <span id="act_PG1_4"></span>**PG1.4**   | Montar o backlog por estratégia      | Coordenação  | Formação do backlog de contas-alvo pelas estratégias do [D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo), excluindo temas em que o instituto não atua (seção [1.5](01-introducao.md#15-áreas-de-atuação-e-enquadramento-das-prospecções)). | • Listar contas-alvo por estratégia<br>• Eliminar contas fora da atuação do instituto<br>• Registrar as contas no backlog            | Listas de empresas; [D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção)                                                             | backlog ([D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo))                                                                                                                | base de contas-alvo                                 | [D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo)                                                                                            |
| **PG1.5**                                              | Indicar contas e relacionamentos     | Mercado      | Informações de relacionamento da área de Mercado/Negócios orientam a abordagem das contas.                                                                                                                  | • Apontar contas com relacionamento ativo<br>• Apontar negociações em curso e contatos                                               | Backlog ([D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo))                                                                          | contas indicadas ([D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo))                                                                                                       | base de contas-alvo                                 | [D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo)                                                                                            |
| <span id="act_PG1_6"></span>**PG1.6**   | Qualificar e priorizar contas        | Coordenação  | Qualificação de cada conta com os campos do [D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo) e priorização pelo alinhamento com as áreas e os setores prioritários.                                                     | • Qualificar as contas<br>• Priorizar as contas                                                                                      | Backlog ([D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo))                                                                          | backlog qualificado ([D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo))                                                                                                    | base de contas-alvo                                 | [D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo)                                                                                            |
| <span id="act_PG1_7"></span>**PG1.7**   | Alocar contas                        | Coordenação  | Contas em abordagem não contam no limite de prospecções até serem registradas como prospecção.                                                                                                              | • Alocar as contas aos colaboradores da área<br>• Registrar a alocação                                                               | Backlog qualificado ([D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo)); metas individuais ([D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção)) | contas alocadas ([D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo))                                                                                                        | base de contas-alvo                                 | [D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo)                                                                                            |
| <span id="act_PG1_8"></span>**PG1.8**   | Abordar contas alocadas              | Colaborador  | O número de tentativas por ciclo segue o [D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo); o contato realizado com interesse gera prospecção em Triagem (atividade [1.1](04-subprocessos.md#act_1_1)).                                    | • Abordar a conta<br>• Repetir a abordagem sem retorno<br>• Registrar a prospecção em Triagem, se houver interesse                   | Conta alocada ([D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo))                                                                    | abordagem enviada ([E-25](08-modelos-de-email/E-25.md#e-25--abordagem-ativa-de-conta-alvo); [E-26](08-modelos-de-email/E-26.md#e-26--segunda-tentativa-de-abordagem)); prospecção em Triagem (sistema de prospecções) | e-mail; base de contas-alvo; sistema de prospecções | [E-25](08-modelos-de-email/E-25.md#e-25--abordagem-ativa-de-conta-alvo); [E-26](08-modelos-de-email/E-26.md#e-26--segunda-tentativa-de-abordagem); [D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo) |
| <span id="act_PG1_9"></span>**PG1.9**   | Registrar tentativa                  | Colaborador  | Registro de cada tentativa de abordagem e do destino da conta.                                                                                                                                              | • Registrar a tentativa<br>• Reprogramar ou descartar a conta com motivo                                                             | Abordagem ([E-25](08-modelos-de-email/E-25.md#e-25--abordagem-ativa-de-conta-alvo); [E-26](08-modelos-de-email/E-26.md#e-26--segunda-tentativa-de-abordagem))                   | tentativa e situação da conta ([D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo))                                                                                          | base de contas-alvo                                 | [D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo)                                                                                            |
| <span id="act_PG1_10"></span>**PG1.10** | Comparar funil com a curva planejada | Coordenação  | Acompanhamento mensal do funil realizado contra as curvas planejadas.                                                                                                                                       | • Comparar os marcos acumulados com as curvas planejadas<br>• Analisar as taxas e os valores do funil<br>• Enviar o relatório mensal | Sistema de prospecções; [D-19](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo); [D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção)                   | relatório mensal ([E-27](08-modelos-de-email/E-27.md#e-27--relatório-mensal-do-funil))                                                                                                    | sistema de prospecções; base de contas-alvo; e-mail | [E-27](08-modelos-de-email/E-27.md#e-27--relatório-mensal-do-funil); [D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção)                                                |
| **PG1.11**                                             | Definir ações                        | Coordenação  | Desvio acima do critério registrado no [D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção) gera ação corretiva.                                                                                                         | • Analisar os desvios<br>• Definir as ações corretivas<br>• Registrar o plano de ação                                                | Relatório mensal ([E-27](08-modelos-de-email/E-27.md#e-27--relatório-mensal-do-funil))                                                              | plano de ação ([D-24](09-modelos-de-documento/D-24.md#d-24-pauta-e-registro-da-reunião-semanal-de-prospecções); [D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção))                                     | reunião semanal de prospecções                      | [D-24](09-modelos-de-documento/D-24.md#d-24-pauta-e-registro-da-reunião-semanal-de-prospecções); [D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção)                       |
| **PG1.12**                                             | Aprovar revisão de metas             | Gerência     | Aplica-se quando as premissas do plano se mostram inviáveis.                                                                                                                                                | • Revisar as metas<br>• Registrar a revisão no histórico do plano                                                                    | Plano de ação ([D-24](09-modelos-de-documento/D-24.md#d-24-pauta-e-registro-da-reunião-semanal-de-prospecções))                                        | plano revisado ([D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção))                                                                                                      | –                                                   | [D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção)                                                                                         |

Fonte: elaborado pelo autor (2026).

No sistema, o fechamento mensal (PG1.10 e PG1.11, RN-45) é feito pela rotina diária no primeiro dia útil do mês: para o mês anterior, grava por etapa (contas, contatos, propostas e contratos) o realizado acumulado do ano contra o planejado (meta anual da etapa ÷ 12, acumulada até o mês). Se alguma etapa ficar abaixo da curva em mais que o limite (parâmetro `funil.desvio_relevante`, 20%), a Coordenação recebe um alerta e registra no fechamento a ação (descrição, responsável e prazo), o que resolve o alerta. O painel Funil do ano (no menu) mostra o planejado × realizado por etapa e mês e exporta em planilha; sem plano do ano, o mês não fecha.

No sistema, a Coordenação registra o plano do ano (Plano anual no menu): a meta de valor a contratar, o ticket médio e as taxas de contato, proposta e conversão. O sistema sugere o ticket e as taxas pelo histórico dos últimos meses, calcula o funil reverso abaixo e exige a justificativa quando uma premissa escolhida difere da sugerida (RN-41). O ticket médio do plano é a premissa do funil reverso; o ticket médio de referência da RN-11 e da RN-66 é o do ano anterior (valor dos projetos convertidos nele ÷ número deles), que o plano mostra: na etapa 3, a Coordenação recebe um alerta quando a faixa da estimativa passa dele.

A meta do funil é de **valor contratado** no ano, calculada pela regra: valor a contratar = receita prevista no ano − receita já garantida pela carteira (por competência) + parcela dos novos contratos que cai no ano seguinte. O quadro a seguir converte esse valor em metas de funil.

Quadro 46 – Cálculo do funil reverso

| **Passo**                           | **Fórmula**                                                             | **Exemplo**                                                                                                            |
|-------------------------------------|-------------------------------------------------------------------------|------------------------------------------------------------------------------------------------------------------------|
| 1\. Conversões necessárias          | C = valor a contratar ÷ ticket médio                                    | R\$ 6.000.000 ÷ R\$ 150.000 = 40                                                                                       |
| 2\. Propostas necessárias           | P = C ÷ taxa de conversão                                               | 40 ÷ 20% = 200                                                                                                         |
| 3\. Contatos realizados necessários | K = P ÷ taxa de proposta                                                | 200 ÷ 80% = 250                                                                                                        |
| 4\. Contas no backlog               | B = K ÷ taxa de contato                                                 | 250 ÷ 50% = 500                                                                                                        |
| 5\. Metas por colaborador           | Dividir C, P, K e o valor a contratar pelo quadro, ponderando por cargo | Quadro de 10 colaboradores: 25 contatos, 20 propostas, 4 conversões e R\$ 600 mil por colaborador, antes da ponderação |
| 6\. Curvas mensais                  | Distribuir as metas acumuladas por mês                                  | Contatos: 10% da meta no mês 2, 50% no mês 6 e 100% no mês 12; propostas e conversões seguem as taxas, com defasagem   |

Fonte: elaborado pelo autor (2026).

Quadro 47 – Estratégias para montar o backlog

| **Estratégia**                        | **Fonte das listas**                                                                                                                             | **Critério de seleção**                                                                                                                      |
|---------------------------------------|--------------------------------------------------------------------------------------------------------------------------------------------------|----------------------------------------------------------------------------------------------------------------------------------------------|
| Rankings de inovação                  | Rankings de inovação publicados (Estadão – ranking ESG/inovação; MIT Technology Review – Innovative Workplaces; PwC/Strategy& – Inovação Brasil) | Empresas com aderência às áreas de atuação e aos setores prioritários (seção [1.5](01-introducao.md#15-áreas-de-atuação-e-enquadramento-das-prospecções)).      |
| Cidades inteligentes                  | Ranking Connected Smart Cities (prefeituras)                                                                                                     | Saneamento, utilities e operação remota de ativos distribuídos.                                                                              |
| Óleo e gás                            | Empresas de exploração e produção (ANP)                                                                                                          | Empresas com obrigação de investimento em P&D ANP (fonte de receita indústria).                                                              |
| Lei da Informática[^5]                | Empresas habilitadas (MCTI/CATI)                                                                                                                 | Temas sem sombreamento com Sistemas Embarcados (SC) em hardware (seção [1.5.1](01-introducao.md#151-o-que-o-instituto-não-faz-não-sombreamento-com-a-rede-isi)). |
| Defesa                                | Empresas credenciadas pelo Ministério da Defesa                                                                                                  | Simuladores e demais temas das áreas de atuação (seção [1.5](01-introducao.md#15-áreas-de-atuação-e-enquadramento-das-prospecções)).                            |
| Setores prioritários do instituto     | Empresas de mineração, siderurgia, energia, saúde e química, alimentos e bebidas, mobilidade, aeroespacial, agronegócio e logística              | Empresas com aderência às áreas de atuação (seção [1.5](01-introducao.md#15-áreas-de-atuação-e-enquadramento-das-prospecções)).                                 |
| Relacionamento da Regional e startups | Indicações de Mercado/Negócios; startups do ecossistema                                                                                          | Empresas novas e MPMEs (Indicadores Nacionais, linhas 20 e 22).                                                                              |

Fonte: elaborado pelo autor (2026).

Nas fichas do funil, cada rótulo e título de seção tem a dica. No fechamento do mês, **Etapas do funil** traz cada etapa com o planejado e o realizado acumulados no ano e quanto ficou abaixo da curva (passar do limite pede uma ação), e **Ação do desvio**, a ação registrada, com o responsável e o prazo. No plano anual, **Meta de valor a contratar** é o valor a contratar no ano, na moeda do plano; **Ticket médio** e as três taxas são as premissas escolhidas (de cada 100 contas, quantas chegam ao contato; de cada 100 contatos, quantos viram proposta; de cada 100 propostas, quantas viram contrato), e cada sugestão do histórico mostra o que ele sugeria ao gravar; **Ticket médio de referência** é o dos projetos convertidos no ano anterior, que as regras de valor usam; **Funil reverso** divide a meta pelo ticket e, de trás para a frente, por cada taxa, a cada leitura, sem gravar (**Contratos a assinar**, **Propostas a enviar**, **Contatos a realizar** e **Contas no backlog**).

### 6.1.1 Etapas e marcos do funil

As etapas (Prospecção, Proposta, Negociação, Fechamento) são as do Plano Anual de Prospecção ([D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção)), precedidas do backlog de contas-alvo. Os **marcos** são eventos datados que contam o funil sem ambiguidade e correspondem às colunas da base de contas-alvo.

Quadro 48 – Marcos do funil

| **Marco** | **Evento**                                                                            | **Coluna na base de contas-alvo**    | **Registro no processo**                                                   |
|-----------|---------------------------------------------------------------------------------------|--------------------------------------|----------------------------------------------------------------------------|
| M0        | Conta listada no backlog do ano (empresa-alvo)                                        | Empresa                              | Atividade [PG1.4](#act_PG1_4)                                              |
| M1        | Contato registrado: dados de contato de um interlocutor obtidos                       | Email (Contatos Registrados)         | Atividade [PG1.6](#act_PG1_6)                                              |
| M2        | Contato realizado: conversa efetiva com interlocutor que pode levar a demanda adiante | Contato Realizado                    | Atividade [1.2](04-subprocessos.md#act_1_2) (prospecção em Triagem)                          |
| M3        | NDA da prospecção assinado                                                            | NDA Assinado                         | Atividade [PA2.6](05-processos-de-apoio.md#act_PA2_6)                                              |
| M4        | Proposta enviada (1ª submissão formal)                                                | Proposta Enviada / Valor da Proposta | Atividade [5.11](04-subprocessos.md#act_5_11) e [D-16](09-modelos-de-documento/D-16.md#d-16-registro-de-proposta-submetida) |
| M5        | Projeto convertido: contrato assinado                                                 | Projeto Convertido                   | Atividade [7.6](04-subprocessos.md#act_7_6)                                                  |
| M6        | Execução delegada                                                                     | –                                    | Atividade [7.8](04-subprocessos.md#act_7_8)                                                  |

Fonte: elaborado pelo autor (2026).

Quadro 49 – Etapas do funil e status

| **Etapa**              | **Começa em**        | **Termina em**                           | **Processos** | **Status**                                                            |
|------------------------|----------------------|------------------------------------------|---------------|-----------------------------------------------------------------------|
| Backlog                | M0                   | M2 (vira prospecção) ou descarte         | PG1           | Base de contas-alvo (ainda não é prospecção)                          |
| Prospecção             | M2                   | Interesse confirmado após a apresentação | 1 e 2         | Triagem; Apresentação                                                 |
| Proposta               | Interesse confirmado | M4                                       | 3 a 5         | Demanda(s) Identificada(s) → Definir fomento → Proposta em elaboração |
| Negociação             | M4                   | Aceite ou perda                          | 6             | Em Avaliação                                                          |
| Fechamento             | Aceite               | M5 e M6                                  | 7 e PA1       | Aceita                                                                |
| Perda (qualquer etapa) | –                    | –                                        | 7             | Recusada; Desistência; Não aderente                                   |

Fonte: elaborado pelo autor (2026).

As taxas do funil (contato, NDA, proposta, conversão e ticket médio) estão definidas na seção [7.4.3](07-artefatos-e-ferramentas.md#743-indicadores-de-gestão-e-visões-das-rotinas). As taxas são calculadas sobre os últimos 12 a 24 meses (RN-41) e, quando houver volume, separadas por origem (prospecção ativa ou passiva), por área e por modalidade (contratação direta ou fomento).

## 6.2 Apurar indicadores nacionais

O processo apura a [Planilha de Indicadores Nacionais](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp) ([D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp)) em dois ciclos, fechamento do semestre e fechamento do ano, com verificação mensal da qualidade dos dados. A planilha reúne o realizado do ano anterior, a previsão do 1º semestre do ano corrente e as previsões do ano corrente e do seguinte. Cada dado de origem comercial é registrado na atividade em que nasce (seção [6.2.1](#621-onde-cada-indicador-nasce-no-processo)).

Quadro 50 – Ficha – Apurar indicadores nacionais

| **Objetivo**          | Apurar e reportar os Indicadores Nacionais com dados registrados na origem, conforme o roteiro [D-17](09-modelos-de-documento/D-17.md#d-17-roteiro-de-apuração-dos-indicadores-nacionais).                                                                                                                                                                                                       |
|-----------------------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| **Eventos de início** | \(a\) Fechamento do semestre (julho); (b) fechamento do ano (janeiro); (c) verificação mensal da qualidade dos dados ([D-25](09-modelos-de-documento/D-25.md#d-25-checklist-mensal-de-qualidade-dos-dados)).                                                                                                                                                                                     |
| **Entradas**          | Registros do [sistema de prospecções](07-artefatos-e-ferramentas.md#721-sistema-de-prospecções); dados de execução do cadastro de projetos; dados financeiros dos [sistemas corporativos](07-artefatos-e-ferramentas.md#7214-sistemas-corporativos-sti-src-e-sgi); checklist mensal ([D-25](09-modelos-de-documento/D-25.md#d-25-checklist-mensal-de-qualidade-dos-dados)); planilha do período anterior ([D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp)). |
| **Saídas**            | Planilha [D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp) aprovada pela Gerência de PD&I e enviada à DIPPT; base do período arquivada ([D-17](09-modelos-de-documento/D-17.md#d-17-roteiro-de-apuração-dos-indicadores-nacionais)); plano de ação ([D-24](09-modelos-de-documento/D-24.md#d-24-pauta-e-registro-da-reunião-semanal-de-prospecções)).                                                                     |
| **Atores**            | Coordenação, Líderes Responsáveis, PMO de PDI, Financeiro/Controladoria, Gerência de PD&I e DIPPT.                                                                                                                                                                                                                                                                |
| **Ferramentas**       | Sistema de prospecções; cadastro de projetos; sistemas corporativos; e-mail; [reunião semanal de prospecções](07-artefatos-e-ferramentas.md#724-canal-e-reunião-semanal-de-prospecções).                                                                                                                                                                                                           |

Fonte: elaborado pelo autor (2026).

Figura 19 – Processo de gestão 2 – Apurar indicadores nacionais – parte 1 de 2

```mermaid
flowchart LR
  subgraph coo["Coordenação ISI SVP"]
    s(("Calendário de reporte (semestral e anual)"))
    g1["PG2.1 Solicitar revisão dos registros no sistema de prospecções"]
    g3["PG2.3 Extrair do sistema de prospecções propostas, contratos, empresas e parceiros"]
    f1{{"Paralelo: início"}}
    f2{{"Paralelo: junção"}}
    la(("A"))
  end
  subgraph lid["Líder Responsável (prospector)"]
    g2["PG2.2 Revisar e completar registros (status, datas, classificação)"]
  end
  subgraph pmo["PMO de PDI"]
    g4["PG2.4 Apurar projetos em execução, prazo, satisfação, FTE"]
  end
  subgraph fin["Financeiro / Controladoria"]
    g5["PG2.5 Apurar receita e custo por competência e por fonte"]
  end
  s --> g1 --> g2 --> g3 --> f1
  f1 --> g4 --> f2
  f1 --> g5 --> f2
  f2 --> la
```

Fonte: elaborado pelo autor (2026).

Figura 19 – Processo de gestão 2 – Apurar indicadores nacionais – parte 2 de 2

```mermaid
flowchart LR
  subgraph ext["DIPPT (validação) e DN – SENAI"]
    d27["Planilha de Indicadores Nacionais (D-27)"]
  end
  subgraph coo["Coordenação ISI SVP"]
    la(("A"))
    g6["PG2.6 Consolidar planilha e comparar com metas e período anterior"]
    gi{"Há inconsistências?"}
    g8["PG2.8 Projetar ano corrente e seguinte (funil) e redigir observações"]
    g10["PG2.10 Enviar a planilha à DIPPT (valida e encaminha ao DN)"]
    g11["PG2.11 Levar desvios e ações à reunião de prospecções"]
    e1((("Indicadores reportados")))
  end
  subgraph lid["Líder Responsável (prospector)"]
    g7["PG2.7 Reconciliar com a fonte do dado"]
  end
  subgraph ger["Gerência de PD&I"]
    g9["PG2.9 Aprovar números e justificativas"]
  end
  la --> g6 --> gi
  gi -- Sim --> g7 --> g6
  gi -- Não --> g8 --> g9 --> g10 --> g11 --> e1
  g10 -.-> d27
```

Fonte: elaborado pelo autor (2026).

Quadro 51 – Atividades – Apurar indicadores nacionais

| **ID**                                                 | **Atividade**                           | **Executor**            | **Descrição**                                                                                                               | **Ações**                                                                                                                                             | **Entradas**                                                                  | **Saídas**                                                                                                                                                  | **Ferramenta**                                | **Modelo**                                                                                                           |
|--------------------------------------------------------|-----------------------------------------|-------------------------|-----------------------------------------------------------------------------------------------------------------------------|-------------------------------------------------------------------------------------------------------------------------------------------------------|-------------------------------------------------------------------------------|-------------------------------------------------------------------------------------------------------------------------------------------------------------|-----------------------------------------------|----------------------------------------------------------------------------------------------------------------------|
| <span id="act_PG2_1"></span>**PG2.1**   | Solicitar revisão dos registros         | Coordenação             | Abertura da apuração, com prazo e lista de pendências dos registros.                                                        | • Abrir a apuração com prazo<br>• Enviar a lista de pendências                                                                                        | [D-25](09-modelos-de-documento/D-25.md#d-25-checklist-mensal-de-qualidade-dos-dados)                         | solicitação enviada ([E-22](08-modelos-de-email/E-22.md#e-22--abertura-da-apuração-dos-indicadores))                                                                                    | e-mail; sistema de prospecções                | [E-22](08-modelos-de-email/E-22.md#e-22--abertura-da-apuração-dos-indicadores); [D-17](09-modelos-de-documento/D-17.md#d-17-roteiro-de-apuração-dos-indicadores-nacionais)      |
| **PG2.2**                                              | Revisar e completar registros           | Líderes                 | Abrange todas as prospecções movimentadas no período.                                                                       | • Completar os campos obrigatórios (seção [7.4](07-artefatos-e-ferramentas.md#74-registro-no-sistema-de-prospecções))<br>• Tratar as pendências apontadas                             | [E-22](08-modelos-de-email/E-22.md#e-22--abertura-da-apuração-dos-indicadores)                            | registros completos (sistema de prospecções)                                                                                                                | sistema de prospecções                        | [D-25](09-modelos-de-documento/D-25.md#d-25-checklist-mensal-de-qualidade-dos-dados)                                                                |
| **PG2.3**                                              | Extrair dados do sistema de prospecções | Coordenação             | Extração dos dados comerciais conforme o roteiro [D-17](09-modelos-de-documento/D-17.md#d-17-roteiro-de-apuração-dos-indicadores-nacionais).               | • Extrair propostas e contratos<br>• Extrair empresas e parceiros<br>• Extrair valores por fonte e funil aberto                                       | Registros completos                                                           | base do período ([D-17](09-modelos-de-documento/D-17.md#d-17-roteiro-de-apuração-dos-indicadores-nacionais))                                                                               | sistema de prospecções                        | [D-17](09-modelos-de-documento/D-17.md#d-17-roteiro-de-apuração-dos-indicadores-nacionais)                                                          |
| **PG2.4**                                              | Apurar dados de execução                | PMO                     | Apuração dos dados de execução dos projetos conforme o roteiro [D-17](09-modelos-de-documento/D-17.md#d-17-roteiro-de-apuração-dos-indicadores-nacionais). | • Apurar os dados de projetos e entregas<br>• Apurar a satisfação<br>• Apurar a equipe em tempo integral (FTE)<br>• Apurar os projetos em colaboração | [E-22](08-modelos-de-email/E-22.md#e-22--abertura-da-apuração-dos-indicadores)                            | dados de execução ([D-17](09-modelos-de-documento/D-17.md#d-17-roteiro-de-apuração-dos-indicadores-nacionais))                                                                             | cadastro de projetos                          | [D-17](09-modelos-de-documento/D-17.md#d-17-roteiro-de-apuração-dos-indicadores-nacionais)                                                          |
| **PG2.5**                                              | Apurar dados financeiros                | Financeiro              | Apuração dos dados financeiros conforme o roteiro [D-17](09-modelos-de-documento/D-17.md#d-17-roteiro-de-apuração-dos-indicadores-nacionais).              | • Apurar receita e custo<br>• Apurar repasses a e de parceiros<br>• Apurar investimentos                                                              | [E-22](08-modelos-de-email/E-22.md#e-22--abertura-da-apuração-dos-indicadores)                            | dados financeiros ([D-17](09-modelos-de-documento/D-17.md#d-17-roteiro-de-apuração-dos-indicadores-nacionais))                                                                             | sistemas corporativos                         | [D-17](09-modelos-de-documento/D-17.md#d-17-roteiro-de-apuração-dos-indicadores-nacionais)                                                          |
| **PG2.6**                                              | Consolidar                              | Coordenação             | Consolidação dos dados na planilha de indicadores, com as regras da seção [6.2.2](#622-regras-de-contagem).                     | • Preencher a planilha<br>• Calcular os derivados<br>• Comparar com metas, período anterior e previsão anterior                                       | Base do período; dados de execução; dados financeiros                         | planilha preliminar ([D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp))                                                                               | –                                             | [D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp); [D-17](09-modelos-de-documento/D-17.md#d-17-roteiro-de-apuração-dos-indicadores-nacionais) |
| <span id="act_PG2_7"></span>**PG2.7**   | Reconciliar                             | Líder ou área de origem | Divergências entre fontes são corrigidas na origem do dado.                                                                 | • Analisar as divergências<br>• Corrigir os dados na origem                                                                                           | Planilha preliminar ([D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp)) | dados corrigidos (sistema de prospecções; [D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp))                                                          | sistema de prospecções; sistemas corporativos | [D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp); [D-17](09-modelos-de-documento/D-17.md#d-17-roteiro-de-apuração-dos-indicadores-nacionais) |
| <span id="act_PG2_8"></span>**PG2.8**   | Projetar e redigir observações          | Coordenação             | As projeções seguem o método da seção [6.2.4](#624-projeções-a-partir-do-funil).                                                | • Elaborar as projeções<br>• Registrar avaliação e tendência<br>• Redigir as observações                                                              | Planilha preliminar ([D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp)) | planilha final ([D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp))                                                                                    | sistema de prospecções                        | [D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp); [D-17](09-modelos-de-documento/D-17.md#d-17-roteiro-de-apuração-dos-indicadores-nacionais) |
| <span id="act_PG2_9"></span>**PG2.9**   | Aprovar                                 | Gerência de PD&I        | Aprovação da apuração antes do envio à DIPPT.                                                                               | • Validar números, projeções e justificativas<br>• Aprovar a planilha                                                                                 | Planilha final ([D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp))      | planilha submetida ([E-23](08-modelos-de-email/E-23.md#e-23--submissão-dos-indicadores-para-aprovação)); aprovação registrada ([D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp)) | e-mail                                        | [E-23](08-modelos-de-email/E-23.md#e-23--submissão-dos-indicadores-para-aprovação); [D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp)      |
| **PG2.10**                                             | Enviar à DIPPT                          | Coordenação             | A DIPPT valida a planilha e a encaminha ao DN; o instituto não envia a planilha diretamente ao DR nem ao DN.                | • Enviar a planilha aprovada à DIPPT<br>• Tratar os ajustes pedidos pela DIPPT<br>• Arquivar a versão enviada com a base de dados                     | Planilha aprovada ([D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp))   | planilha enviada e arquivada ([D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp); [D-17](09-modelos-de-documento/D-17.md#d-17-roteiro-de-apuração-dos-indicadores-nacionais))         | e-mail                                        | [D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp); [D-17](09-modelos-de-documento/D-17.md#d-17-roteiro-de-apuração-dos-indicadores-nacionais) |
| <span id="act_PG2_11"></span>**PG2.11** | Levar à reunião de prospecções          | Coordenação             | Os resultados orientam ações sobre os indicadores de processo.                                                              | • Discutir os desvios dos indicadores<br>• Definir ações<br>• Registrar o plano de ação                                                               | Planilha enviada ([D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp))    | plano de ação ([D-24](09-modelos-de-documento/D-24.md#d-24-pauta-e-registro-da-reunião-semanal-de-prospecções))                                                                            | reunião semanal de prospecções                | [D-24](09-modelos-de-documento/D-24.md#d-24-pauta-e-registro-da-reunião-semanal-de-prospecções)                                                     |

Fonte: elaborado pelo autor (2026).

Quadro 52 – Calendário da apuração

| **Quando**                                | **O quê**                                                                                                                                                                                 | **Recorte da planilha**                                                                |
|-------------------------------------------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|----------------------------------------------------------------------------------------|
| Última reunião de prospecções de cada mês | Verificação de qualidade ([D-25](09-modelos-de-documento/D-25.md#d-25-checklist-mensal-de-qualidade-dos-dados)): prospecções sem classificação, propostas sem data, contratos sem valor por fonte e prospecções paradas. | –                                                                                      |
| 1ª quinzena de julho                      | Fechamento do semestre (atividades [PG2.1](#act_PG2_1) a [PG2.7](#act_PG2_7) com dados de janeiro a junho).                                                                               | Previsão 1º semestre (coluna M)                                                        |
| 1ª quinzena de janeiro                    | Fechamento do ano anterior (atividades [PG2.1](#act_PG2_1) a [PG2.7](#act_PG2_7)).                                                                                                        | Realizado (coluna L)                                                                   |
| Após cada fechamento                      | Projeções, observações, aprovação, envio à DIPPT e reunião de prospecções (atividades [PG2.8](#act_PG2_8) a [PG2.11](#act_PG2_11)).                                                       | Previsões do ano e do ano seguinte (colunas P e Q), avaliação, tendência e observações |

Fonte: elaborado pelo autor (2026).

Na ficha da apuração, cada rótulo e título de seção tem a dica: **Situação** traz o **Período** (o semestre ou o ano), a situação (em elaboração, submetida pela Coordenação ou aprovada pela Gerência de PD&I) e quem submeteu e aprovou, em que dia; cada indicador com texto usa como dica a regra de contagem dele.

### 6.2.1 Onde cada indicador nasce no processo

O quadro a seguir lista os indicadores da planilha que dependem de dados gerados na prospecção; "Linha" é a linha da aba "Indicadores (KPIs)". Indicadores financeiros e de pessoal são apurados pelo Financeiro e pelo PMO.

Quadro 53 – Onde cada indicador nasce no processo

| **Linha**    | **Indicador**                                                                 | **Onde o dado nasce**                                                      | **Registro**                                                                                                | **Dono do dado**               |
|--------------|-------------------------------------------------------------------------------|----------------------------------------------------------------------------|-------------------------------------------------------------------------------------------------------------|--------------------------------|
| 26           | Nº de propostas de PD&I submetidas                                            | 5.11 (e submissões a editais em 4.4)                                       | Registro de Proposta Submetida ([D-16](09-modelos-de-documento/D-16.md#d-16-registro-de-proposta-submetida)): nº, data de submissão, canal | Líder                          |
| 27           | Nº de projetos de PD&I contratados                                            | 7.6                                                                        | Data de assinatura e nº do contrato                                                                         | Líder / Coordenação            |
| 28           | Taxa de sucesso de aquisição (estratégico)                                    | Derivado                                                                   | –                                                                                                           | Coordenação                    |
| 29           | Nº de projetos de PD&I em execução (estratégico)                              | Após o handoff (7.9)                                                       | Cadastro do projeto no PMO                                                                                  | PMO                            |
| 25           | Receita média por projeto de PD&I                                             | Derivado                                                                   | –                                                                                                           | Financeiro / PMO               |
| 19           | Nº de empresas de PD&I (estratégico)                                          | 1.2 e 7.6                                                                  | Empresa (CNPJ) e papel "pagante"                                                                            | Líder                          |
| 20           | Nº de novas empresas de PD&I                                                  | 1.2                                                                        | Campo "Empresa nova (3 anos)"                                                                               | Líder (verifica) / Coordenação |
| 14           | Taxa de retenção de empresas                                                  | 1.2                                                                        | Histórico de contratos por CNPJ                                                                             | Coordenação                    |
| 22 / 23      | Nº de PMEs / grandes empresas atendidas                                       | 1.2 e 4.5                                                                  | Porte (faixa de receita) e papel (empresa pagante / beneficiário)                                                   | Líder                          |
| 17           | Nº de projetos de PD&I fora do próprio estado                                 | 1.2                                                                        | UF da unidade operacional atendida                                                                          | Líder                          |
| 9 / 10 / 11  | Parcelas da receita: indústria, programas de financiamento, Sistema Indústria | 4.5 e 7.9                                                                  | Valor por fonte de receita (R\$)                                                                            | Líder → Financeiro             |
| 21           | Dependência na empresa principal                                              | 4.5 e 7.9                                                                  | Fonte pagadora por projeto                                                                                  | Financeiro                     |
| 12 / 13      | Receita e parcela de PD&I                                                     | 1.7                                                                        | Natureza do serviço                                                                                         | Líder → Financeiro             |
| 42 / 43      | Projetos em colaboração / em coexecução com ISIs de outros DRs                | 5A.1                                                                       | Parceiro, tipo de parceiro                                                                                  | Líder                          |
| 40 / 41      | Receita de PD&I transferida a / recebida de parceiros                         | 5A.3 e 4.5                                                                 | Valor de repasse previsto; origem da receita                                                                | Líder → Financeiro             |
| 16           | Nº de aplicações de PI                                                        | 3.3 e 7.9 (sinalização)                                                    | Potencial de PI (sim/não) e cláusula acordada                                                               | Líder → NIT                    |
| 36           | Nº de bolsistas (FTE)                                                         | 5A.2                                                                       | Bolsistas previstos no cronograma                                                                           | Líder → PMO                    |
| 31 / 32 / 15 | Entregas no prazo, satisfação da empresa, publicações                         | Configurados no handoff ([D-15](09-modelos-de-documento/D-15.md#d-15-checklist-de-handoff-para-execução)) | Marcos, pesquisa de satisfação, autorização para publicar                                                   | PMO                            |
| 6 / 7 / 8    | Receita e custo de STI; custo coberto pela receita                            | Previsões usam o funil (seção [6.2.4](#624-projeções-a-partir-do-funil))       | Receita prevista por ano (7.9)                                                                              | Financeiro                     |

Fonte: elaborado pelo autor (2026).

### 6.2.2 Regras de contagem

As regras a seguir fixam a contagem dos indicadores em todos os períodos.

Quadro 54 – Definições operacionais

| **Conceito**                                | **Regra**                                                                                                                                                                                                                                                                                                                                                                                                                       |
|---------------------------------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| Escopo da apuração                          | Toda prospecção entra na apuração, inclusive as receitas do IST EDI e os serviços tecnológicos padronizados (B+P, metrologia/LEMM[^6] e Procel). A natureza do serviço (PD&I, serviço tecnológico ou serviço tecnológico padronizado) é registrada na atividade [1.7](04-subprocessos.md#act_1_7) (RN-26); indicadores de PD&I contam apenas a natureza PD&I.                                                                           |
| Proposta submetida (linha 26)               | Cada proposta formal de PD&I, com número, entregue a uma empresa ou submetida a edital ou chamada, contada na data de submissão. Nova versão gerada na renegociação não conta como nova proposta; a mesma solução submetida a dois editais conta como duas propostas.                                                                                                                                                            |
| Projeto contratado (linha 27)               | Contrato, termo de cooperação ou aceite formal assinado no período, contado na data da assinatura. Aditivos não contam; projeto com mais de uma fonte (por exemplo, EMBRAPII + empresa) é um único projeto.                                                                                                                                                                                                                     |
| Empresa de PD&I (linha 19)                  | Empresa que paga em dinheiro ao ISI por projeto de PD&I em execução no período. Em projetos com várias fontes pagantes, cada pagante conta como uma empresa.                                                                                                                                                                                                                                                        |
| Empresa nova (linha 20) e retida (linha 14) | Nova: sem projeto de PD&I contratado com o ISI nos 3 anos anteriores ao período. Retida: com outro projeto contratado em execução nos últimos 3 anos; a verificação usa o CNPJ (raiz) no histórico de contratos do ISI SVP, incluindo a carteira incorporada do IST EDI.                                                                                                                                                        |
| PME e grande empresa (linhas 22 e 23)       | Receita anual de até R\$ 50 milhões (PME) ou acima (grande), sem uso dos cortes do BNDES ou do Sebrae. Conta empresas e beneficiários que aportam recursos próprios, econômicos ou financeiros; registra-se a fonte da informação (declaração da empresa ou dado público).                                                                                                                                                      |
| Fora do estado (linha 17)                   | Vale a UF da unidade operacional atendida, e não a da sede. Empresa sediada em SP com unidade atendida no RJ não conta.                                                                                                                                                                                                                                                                                                         |
| Fonte de receita (linhas 9 a 11)            | Três categorias exclusivas: indústria/mercado (inclui Lei do Bem[^7], Lei da Informática, ANP e ANEEL), programas de financiamento externo (EMBRAPII, SEBRAE, BNDES, FINEP, FAPs, ministérios) e Sistema Indústria (SENAI, SESI, IEL, DRs, DN, Federações e Plataforma Inovação para a Indústria). Projeto com mais de uma fonte tem o valor dividido por fonte (seção [6.2.3](#623-modalidade-de-contratação-e-fonte-de-receita)). |
| Receita por competência                     | A receita entra no período em que a parte do projeto é executada, e não na assinatura ou no pagamento. O handoff (atividade [7.9](04-subprocessos.md#act_7_9)) registra a receita prevista por ano, derivada do cronograma de macroentregas.                                                                                                                                                                                                      |

Fonte: elaborado pelo autor (2026).

No sistema, a tela **Indicadores Nacionais** mostra a prévia calculada do período escolhido (o mês, o 1º semestre ou o ano), sem gravação (a prévia mensal serve à verificação mensal da qualidade dos dados; o mês é o mês civil sozinho, não o acumulado, e a apuração continua só semestral ou anual): nenhum número é digitado, e cada indicador abre a lista dos registros que o compõem, com link para corrigi-los na origem (RN-32); a lista só mostra os registros que o perfil pode consultar, e os demais aparecem só como contagem. A prévia calcula as linhas 26 (versão 1 de PD&I da proposta enviada à empresa e cada submissão formal "Submetida"), 27, 28 (contratados ÷ submetidas), 19, 20, 22, 23 e 17 com as regras acima. Enquanto o cadastro de projetos do PMO não existe, "em execução no período" é o projeto assinado até o fim do período com fim previsto (assinatura + prazo) depois do início; a UF de referência do "fora do estado" é o parâmetro `indicadores.uf_do_isi`. Os demais indicadores continuam apurados como descrito no roteiro [D-17](09-modelos-de-documento/D-17.md#d-17-roteiro-de-apuração-dos-indicadores-nacionais).

Na mesma tela, em duas abas ("Indicadores do período", com a prévia, e "Apurações gravadas", com a contagem), a Coordenação grava a **apuração** do período (PG2.3): o sistema guarda a foto dos números e dos registros usados, que não se recalcula, e só uma apuração ativa por período. No rascunho, a Coordenação redige a avaliação, a tendência e as observações de cada indicador (PG2.8) e submete a apuração à Gerência de PD&I, que a aprova no sistema (PG2.9); a ficha mostra quem submeteu e quem aprovou, e quando. A apuração aprovada não muda mais. Para corrigir um número antes da aprovação, corrige-se o registro de origem, inativa-se a apuração e grava-se outra. A ficha exporta a aba "Indicadores (KPIs)" da [D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp) em .xlsx, com o número na coluna L (apuração do ano) ou M (1º semestre) e os textos; as previsões das colunas P e Q ainda são preenchidas fora do sistema.

### 6.2.3 Modalidade de contratação e fonte de receita

Cada valor do campo Contratação do sistema de prospecções tem uma fonte de receita padrão na planilha. Quando a modalidade combina fontes, o valor é dividido por fonte na prospecção (atividade [4.5](04-subprocessos.md#act_4_5)).

Quadro 55 – Modalidade de contratação e fonte de receita

| **Valor no sistema de prospecções**                            | **Fonte de receita na planilha**       | **Observação**                                                                                     |
|----------------------------------------------------------------|----------------------------------------|----------------------------------------------------------------------------------------------------|
| Contratação Direta                                             | Indústria/mercado                      | Contratante SENAI, SESI, IEL, DR, DN ou Federação conta como Sistema Indústria.                    |
| Concorrência                                                   | Indústria/mercado                      | Empresa ou órgão público que contrata no mercado.                                                |
| ANP/ANEEL                                                      | Indústria/mercado                      | Fontes de isenção e agências reguladoras contam como indústria.                                    |
| Eletrobrás                                                     | Indústria/mercado                      | Inclusive via programa de P&D ANEEL.                                                               |
| Embrapii                                                       | Programas de financiamento + indústria | Parcela EMBRAPII em programas; contrapartida financeira da empresa em indústria.                   |
| FINEP, CNPq, CAPES, FAPERJ, BNDES, Agência de Fomento          | Programas de financiamento             | Contrapartida financeira de empresa, se houver, em indústria.                                      |
| Edital de Inovação SESI/SENAI                                  | Sistema Indústria                      | Editais de inovação do SENAI e do SESI.                                                            |
| Plataforma Inovação para a Indústria                           | Sistema Indústria                      | Editais da plataforma (SENAI e SESI).                                                              |
| Smart Factory                                                  | Programas de financiamento             | Contrapartida financeira de empresa, se houver, em indústria.                                      |
| Edital Fiocruz, iCS – Instituto Clima e Sociedade, Agenda Tech | Programas de financiamento             | Contrapartida financeira de empresa, se houver, em indústria.                                      |
| Parceiro                                                       | Depende de quem paga                   | Receita vinda de outro instituto ou DR também alimenta a linha 41 (receita recebida de parceiros). |
| A definir                                                      | Bloqueante                             | Não pode permanecer após a etapa 4 (RN-28).                                              |

Fonte: elaborado pelo autor (2026).

### 6.2.4 Projeções a partir do funil

As previsões da planilha (atividade [PG2.8](#act_PG2_8)) usam o histórico de status do sistema de prospecções; as metas de funil ficam no [processo de gestão 1](#61-planejar-e-gerir-o-funil-de-prospecção) (seção [6.1](#61-planejar-e-gerir-o-funil-de-prospecção)). No fechamento anual, a Coordenação recalcula as taxas de conversão por etapa a partir do histórico de status (RN-73) e as registra na observação da planilha ([D-27](09-modelos-de-documento/D-27.md#d-27-planilha-de-indicadores-nacionais--isi-svp)).

Em cada fechamento, a Coordenação aplica às prospecções abertas, com etapa atual e Valor (R\$) (RN-76), as fórmulas:

1)  **contratos previstos no ano** = Σ (prospecções abertas em cada etapa × taxa de conversão da etapa), considerando apenas as que devem decidir dentro do ano pelo tempo médio de ciclo;

2)  **receita prevista no ano (por competência)** = receita a executar dos contratos em carteira + Σ (valor das prospecções abertas × taxa de conversão da etapa × fração do cronograma que cai no ano);

3)  **propostas previstas** = média histórica de propostas por mês × meses restantes.

A temperatura (Quente/Fria) da avaliação [D-28](09-modelos-de-documento/D-28.md#d-28-avaliação-de-temperatura-da-prospecção-quentefria) não entra na projeção.

**O que o sistema calcula.** A tela "Indicadores Nacionais" mostra, ao lado do número do período, as previsões das colunas P (o ano corrente) e Q (o ano seguinte) das linhas 26, 27 e 28, calculadas do funil do dia e com as taxas do plano anual ativo do ano corrente ([D-20](09-modelos-de-documento/D-20.md#d-20-plano-anual-de-prospecção)); a apuração gravada guarda essas previsões na foto e não as recalcula (RN-32). Contam só as prospecções de PD&I (RN-26):

- **Propostas (linha 26):** P = propostas submetidas no ano até a data + média mensal das submetidas na janela do histórico (`funil.janela_historico_meses`) × meses depois do mês corrente; Q = média mensal × 12.
- **Contratos (linha 27):** P = contratos assinados no ano até a data + Σ das prospecções abertas (sem assinatura, fora dos status finais e com o Valor preenchido; a Aceita ainda sem assinatura fica fora) que decidem até o fim do ano; Q = Σ das que decidem no ano seguinte. Cada prospecção aberta vale a taxa de propostas → contratos do plano se está na Negociação (Em Avaliação) e o produto das taxas contatos → propostas e propostas → contratos se está antes dela. O ano da decisão é o M2 mais o tempo médio de ciclo (do M2 à assinatura dos contratos de PD&I assinados na janela); a decisão já vencida conta no ano corrente.
- **Taxa de sucesso (linha 28):** contratos previstos ÷ (propostas previstas + as propostas que as abertas antes da Negociação ainda gerariam, Σ da taxa contatos → propostas), em %, sobre os valores sem arredondar, para numerador e denominador ficarem na mesma base.

Sem plano anual ativo do ano corrente, ou sem contrato na janela que dê o tempo médio de ciclo, as previsões de contratos e da taxa ficam vazias e a tela diz por quê; com o parâmetro da janela inválido, as três ficam vazias. A receita prevista (fórmula 2) e os demais indicadores não têm previsão no sistema.

[^5]: Lei nº 8.248/1991 (Lei de TICs), que concede incentivos a empresas de tecnologia da informação condicionados a investimento em PD&I (ver CATI no Apêndice A).

[^6]: Serviço de metrologia do IST, classificado como serviço tecnológico padronizado; entra na apuração dos Indicadores Nacionais como as demais prospecções.

[^7]: Lei nº 11.196/2005, que concede incentivos fiscais a empresas que investem em pesquisa, desenvolvimento e inovação.
