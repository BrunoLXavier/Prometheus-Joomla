# 01. Visão e requisitos de negócio

Situação: rascunho 0.3 (2026-10-30), com as decisões do Bruno aplicadas.

## 1. Problema

O ISI SVP conduz a prospecção de projetos de PD&I com um processo documentado (7 macroprocessos, 80 regras de negócio, 28 modelos de documento, dezenas de modelos de e-mail), mas o registro vive em ferramentas que não conhecem o processo (Notion e planilhas). Consequências conhecidas:

- o status e os campos obrigatórios de cada etapa dependem da disciplina de cada Líder;
- indicadores (funil, ticket médio, empresa nova/retida, Indicadores Nacionais D-27) são apurados à mão;
- a carga de cada colaborador (limite de 20 prospecções, RN-34) não é vista em tempo real;
- documentos (propostas, atas, cronograma de custos) são montados em arquivos soltos;
- a empresa não tem onde acompanhar a própria prospecção.

## 2. Objetivos de negócio

Ordem de valor decidida: registro confiável primeiro, depois gestão, depois indicadores.

| ID | Objetivo | Medida | Meta |
| --- | --- | --- | --- |
| NEG-01 | Toda prospecção nova registrada no sistema, segundo o processo | % de prospecções abertas no período que estão no sistema | 100% a partir da data de corte definida pela Coordenação |
| NEG-02 | Status confiável | % de prospecções com campos obrigatórios da etapa completos | ≥ 95% no checklist D-25 |
| NEG-03 | Gestão sem planilha | Fechamento mensal, reunião semanal e carga feitos no sistema | sim |
| NEG-04 | Indicadores Nacionais apurados pelo sistema | Planilha D-27 gerada a partir dos registros | sim |
| NEG-05 | Documentos gerados no sistema | Propostas, atas, apresentações e cronograma de custos gerados por formulário e impressos em PDF | sim |
| NEG-06 | Empresa acompanha a prospecção | Convidado da empresa vê status, documentos liberados e registra feedback | sim |
| NEG-07 | Manual vivo | Regras e processo consultados na wiki, sempre iguais ao comportamento do sistema | sim |

## 3. Escopo

**Tudo o que o manual descreve**, com todos os perfis, mais as funcionalidades do Prometheus que o Bruno decidiu manter: ACL configurável, três idiomas com termos editáveis, IA com configuração institucional e por usuário, temas e módulos, wiki, auditoria com consulta a valores anteriores, captura de bugs, portal da empresa, geração de documentos web, cronograma de custos web, motor de regras configurável e link para a pasta de trabalho no Teams.

O escopo pode crescer durante o projeto. Toda ideia nova entra em `pendencias.md` com a onda em que entraria, para que o plano mostre o que ela adia.

### 3.1 Ordem de entrega

1. Estrutura de dados, CRUDs das entidades básicas e padronização de telas e campos.
2. Funcionalidades de processo que agregam valor aos cadastros.
3. Funcionalidades secundárias (chat de IA, captura de bugs, tradução, temas, wiki etc.).
4. Testes de interface e usabilidade com uma pessoa, sem automação.
5. Testes automatizados que fixam o estado aprovado.
6. Implantação local na AL_XAVIER com Docker (homologação). Produção depois, em serviços gratuitos.

Detalhe das ondas em [especificação](../especificacoes/2026-10-30-sistema-de-prospeccao.md).

### 3.2 Continua fora

| Item | Motivo |
| --- | --- |
| Envio de e-mail à empresa pelo sistema | O sistema abre o aplicativo de e-mail com o modelo preenchido |
| Integração com o sistema de acompanhamento EMBRAPII e com plataformas de fomento | Sem API pública conhecida; o Líder registra lá (RN-59) |
| Migração do histórico do Notion e do Prometheus | Bruno |
| Treinamento formal | Wiki e ajuda das telas |

## 4. Critérios de sucesso do projeto

1. Ondas 1 a 3 entregues em homologação e aprovadas na onda 4 pelo Bruno.
2. Equipe usando o sistema na data de corte.
3. Custo de desenvolvimento dentro da regra de pausa a 95% do limite semanal.
4. A TI consegue operar o sistema pelo guia de operação.

## 5. Premissas de negócio

- O sistema é a referência do processo; o manual em markdown acompanha o sistema e é publicado na wiki.
- O convidado externo acessa só o portal, e só as prospecções em que foi convidado.
- O Notion continua editável em paralelo depois da data de corte.
- Nenhum usuário apaga dados: ele inativa o registro. Só o Administrador apaga do banco, e só registros sem dependências (RD-10, RD-14).
- Valores podem estar em qualquer moeda cadastrada, com a cotação gravada no registro (RD-15 a RD-18).
