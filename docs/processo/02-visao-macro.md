# 2 Visão macro do processo (N1)

## 2.1 Cadeia de macroprocessos

Quadro 4 – Cadeia de macroprocessos

| **\#** | **Macroprocesso**           | **Objetivo**                                                                                                                         | **Gatilho**                                      | **Saída**                                                                                                                                   | **Status**                      |
|--------|-----------------------------|--------------------------------------------------------------------------------------------------------------------------------------|--------------------------------------------------|---------------------------------------------------------------------------------------------------------------------------------------------|---------------------------------|
| 1      | Receber demanda             | Captar, registrar e qualificar a oportunidade                                                                                        | Demanda recebida                                 | Prospecção com Líder designado ou encerrada como Não aderente                                                                               | Triagem (ou Não aderente)       |
| 2      | Realizar apresentação       | Apresentar o ISI à empresa; identificar o problema principal e o escopo inicial                                                     | Demanda qualificada                              | Interesse confirmado; escopo inicial e envolvimento de parceiros, negócios e fomento identificados                                          | Apresentação                    |
| 3      | Pesquisar solução técnica   | Formalizar o NDA ([processo de apoio 2](05-processos-de-apoio.md#52-formalizar-nda)); detalhar o escopo; estimar a ordem de grandeza de tempo e custo           | Interesse da empresa confirmado                  | Ordem de grandeza apresentada ([D-07](09-modelos-de-documento/D-07.md#d-07-apresentação-do-projeto-modelo-de-apresentação-anexo)) e aprovada, ou decisão de buscar fomento | Demanda(s) Identificada(s)      |
| 4      | Pesquisar solução comercial | Priorizar o fomento e apresentar cenários de contratação                                                                             | Ordem de grandeza aprovada ou busca de fomento   | Fomento definido (Capa Azul, EMBRAPII ou outros)                                                                                            | Definir fomento                 |
| 5      | Elaborar proposta           | Detalhar o [cronograma de custos](09-modelos-de-documento/D-08.md#d-08-cronograma-de-custos-modelo-de-planilha-anexo) e formalizar escopo, investimento e condições | Fomento definido                                 | Proposta validada e enviada; viabilidade nos [sistemas corporativos](07-artefatos-e-ferramentas.md#7214-sistemas-corporativos-sti-src-e-sgi)                                  | Proposta em elaboração          |
| 6      | Renegociação                | Ajustar tempo × custo × escopo até o acordo                                                                                          | Objeções ou pedido de ajuste                     | Nova versão em avaliação ou encerramento                                                                                                    | Em Avaliação                    |
| 7      | Encerrar prospecção         | Registrar o resultado, formalizar o instrumento, submeter ao fomento (quando exigido) e delegar a execução                           | Aceite, recusa, desistência ou 1 mês sem retorno | Instrumento assinado e execução delegada, ou encerramento documentado                                                                       | Aceita, Recusada ou Desistência |

Fonte: elaborado pelo autor (2026).

## 2.2 Diagrama BPMN da visão macro

O diagrama a seguir mostra o encadeamento dos sete macroprocessos (detalhados no [capítulo 4](04-subprocessos.md#4-subprocessos-detalhados-n2)), as decisões que interrompem ou desviam a prospecção (aderência, aprovação da ordem de grandeza e busca de fomento) e o gateway baseado em eventos que trata a resposta da empresa à proposta: aceite, pedido de ajuste, recusa ou 1 mês sem retorno.

Figura 3 – Processo de Prospecção, visão macro (N1) – parte 1 de 2

```mermaid
flowchart LR
  subgraph cli["Empresa / Parceiro"]
    c1["Demanda"]
    c2["Apresentação institucional"]
    c3["NDA e ordem de grandeza"]
  end
  subgraph isi["ISI SVP – Líder Responsável e equipe"]
    s(("Demanda identificada<br/>(5 portas de entrada)"))
    a1[["1. Receber demanda"]]
    g1{"Demanda aderente ao ISI SVP?"}
    e1((("Prospecção encerrada<br/>como Não aderente")))
    a2[["2. Realizar apresentação"]]
    a3[["3. Pesquisar solução técnica<br/>(inclui formalizar o NDA)"]]
    g2{"Empresa aprova a ordem de grandeza?"}
    g3{"Buscar captação de recursos?"}
    la(("A – Pesquisar solução comercial"))
    lb(("B – Encerrar prospecção"))
  end
  c1 -.-> s
  s --> a1 --> g1
  g1 -- Não --> e1
  g1 -- Sim --> a2 --> a3 --> g2
  g2 -- Sim --> la
  g2 -- Não --> g3
  g3 -- "Sim (fomento)" --> la
  g3 -- Não --> lb
  a2 -.-> c2
  a3 -.-> c3
```

Fonte: elaborado pelo autor (2026).

Figura 3 – Processo de Prospecção, visão macro (N1) – parte 2 de 2

```mermaid
flowchart LR
  subgraph cli["Empresa / Parceiro"]
    c1["Cenários comerciais"]
    c2["Proposta"]
    c3["Aceite (e-mail ou reunião)"]
    c4["Instrumento contratual ou encerramento"]
  end
  subgraph isi["ISI SVP – Líder Responsável e equipe"]
    la(("A"))
    a4[["4. Pesquisar solução comercial"]]
    af["Definir fomento: Capa Azul, EMBRAPII ou outros fomentos"]
    a5[["5. Elaborar proposta<br/>(caminho do fomento definido)"]]
    g1{"Resposta da empresa<br/>(baseado em eventos)"}
    ev1(["Aceite"])
    ev2(["Solicitação de ajustes"])
    ev3(["Recusa"])
    ev4(["Sem retorno em 1 mês"])
    a6[["6. Renegociação"]]
    g2{"Acordo alcançado?"}
    lb(("B – ordem de grandeza não aprovada"))
    a7[["7. Encerrar prospecção"]]
    e1((("Prospecção encerrada<br/>ou execução delegada")))
  end
  la --> a4 --> af --> a5 --> g1
  g1 --> ev1 --> a7
  g1 --> ev2 --> a6 --> g2
  g2 -- "Sim – nova versão" --> a5
  g2 -- Não --> a7
  g1 --> ev3 --> a7
  g1 --> ev4 --> a7
  lb --> a7
  a7 --> e1
  a4 -.-> c1
  a5 -.-> c2
  c3 -.-> ev1
  a7 -.-> c4
```

Fonte: elaborado pelo autor (2026).

O link "A" leva a Pesquisar solução comercial e o link "B" (ordem de grandeza não aprovada, sem busca de fomento) leva direto a Encerrar prospecção.

## 2.3 Narrativa do fluxo macro

O fluxo macro segue esta sequência:

1)  a demanda é qualificada em Receber demanda; fora do perfil ([D-23](09-modelos-de-documento/D-23.md#d-23-questionário-de-aderência-ao-perfil-do-isi-svp)), a prospecção é encerrada como Não aderente e o demandante recebe retorno;

2)  aderente a demanda, a Coordenação designa o Líder ([processo de apoio 1](05-processos-de-apoio.md#51-delegar-responsável--prospecção-e-execução) – Delegar responsável) e a equipe faz a apresentação no ISI, na empresa ou on-line, seguindo a [Jornada do Visitante](04-subprocessos.md#422-jornada-do-visitante-como-processo) (seção [4.2.2](04-subprocessos.md#422-jornada-do-visitante-como-processo));

3)  confirmado o interesse, Pesquisar solução técnica começa com a formalização do NDA ([processo de apoio 2](05-processos-de-apoio.md#52-formalizar-nda) – Formalizar NDA); com os documentos da empresa, a equipe compara rotas tecnológicas e apresenta a ordem de grandeza de escopo, prazo e custo ([D-26](09-modelos-de-documento/D-26.md#d-26-estimativa-rápida-de-ordem-de-grandeza));

4)  aprovada a ordem de grandeza, ou decidida a busca de fomento, a equipe prioriza o fomento e a empresa escolhe o cenário de contratação; sem aprovação nem busca de fomento, a prospecção é encerrada;

5)  a equipe detalha e valida o [cronograma de custos](09-modelos-de-documento/D-08.md#d-08-cronograma-de-custos-modelo-de-planilha-anexo) e elabora a proposta no caminho do fomento (seções [4.5.1](04-subprocessos.md#451-proposta-capa-azul--proposta-comercial-técnica-e-cronograma-de-custos) a [4.5.3](04-subprocessos.md#453-outros-fomentos)); o Líder a envia à área de Mercado/Negócios, que a encaminha à empresa (RN-69); pedidos de ajuste levam à Renegociação;

6)  aceite, recusa, desistência ou 1 mês sem retorno levam a Encerrar prospecção; no aceite, o instrumento é formalizado, submetido ao fomento quando exigido, e a execução é delegada pelo [processo de apoio 1](05-processos-de-apoio.md#51-delegar-responsável--prospecção-e-execução), com handoff ao PMO.

## 2.4 Status da prospecção

A prospecção tem um único domínio de status, usado no [sistema de prospecções](07-artefatos-e-ferramentas.md#721-sistema-de-prospecções), nas fichas dos subprocessos e nos indicadores.

Quadro 5 – Status da prospecção

| **Status**                 | **Etapa**                              | **Descrição**                                                                                                                                                                   | **Próximo status**                        |
|----------------------------|----------------------------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|-------------------------------------------|
| Triagem                    | 1\. Receber demanda                    | Demanda registrada; em qualificação, aderência e delegação.                                                                                                                     | Apresentação, Não aderente ou Desistência |
| Apresentação               | 2\. Realizar apresentação              | Prospecção aderente, com Líder designado; apresentação em preparação ou realizada.                                                                                              | Demanda(s) Identificada(s) ou Desistência |
| Demanda(s) Identificada(s) | 3\. Pesquisar solução técnica          | Interesse confirmado; NDA, levantamento técnico e ordem de grandeza.                                                                                                            | Definir fomento, Recusada ou Desistência  |
| Definir fomento            | 4\. Pesquisar solução comercial        | Ordem de grandeza aprovada (ou busca de fomento); cenários de contratação em análise.                                                                                           | Proposta em elaboração ou Desistência     |
| Proposta em elaboração     | 5\. Elaborar proposta                  | Fomento definido; [cronograma de custos](09-modelos-de-documento/D-08.md#d-08-cronograma-de-custos-modelo-de-planilha-anexo) e proposta em elaboração e validação.                                             | Em Avaliação ou Desistência               |
| Em Avaliação               | 5 e 6. Proposta enviada e renegociação | Proposta com a empresa, inclusive durante a renegociação (cada versão no [D-12](09-modelos-de-documento/D-12.md#d-12-registro-de-renegociação)).                                                               | Aceita, Recusada ou Desistência           |
| Aceita                     | 7\. Encerrar prospecção                | Empresa aceitou a proposta; formalização, submissão ao fomento (se exigida) e delegação da execução.                                                                            | Status final                              |
| Recusada                   | 3 a 7                                  | Empresa recusou a ordem de grandeza ou a proposta.                                                                                                                              | Status final                              |
| Desistência                | 2 a 7                                  | Empresa ou ISI desistiu, ou a empresa ficou 1 mês sem retorno, mantidos os contatos semanais (RN-23).                                                                 | Status final                              |
| Não aderente               | 1\. Receber demanda                    | Demanda fora do perfil do instituto ([D-23](09-modelos-de-documento/D-23.md#d-23-questionário-de-aderência-ao-perfil-do-isi-svp)); o demandante recebe retorno ([E-21](08-modelos-de-email/E-21.md#e-21--retorno-a-demanda-não-aderente)). | Status final                              |

Fonte: elaborado pelo autor (2026).

O status só muda para um dos próximos status do quadro e com os campos obrigatórios da etapa preenchidos (RN-71). Status finais não são alterados; em Aceita, só se atualizam os campos de formalização, submissão ao fomento e handoff, e se guardam os documentos internos de encerramento e handoff (RN-72). Cada mudança registra data, hora e usuário em histórico não editável (RN-73). Nova oportunidade com a empresa de uma prospecção encerrada é aberta pelo colaborador como nova prospecção em Triagem, vinculada à anterior (RN-22).
