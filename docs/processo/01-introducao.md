# 1 Introdução

## 1.1 Objetivo

Este manual descreve como o Instituto SENAI de Inovação em Sistemas Virtuais de Produção (ISI SVP) executa o Processo de Prospecção, do recebimento de uma demanda até a assinatura do contrato e a delegação da execução – ou até o encerramento documentado da oportunidade. Para cada etapa, apresenta o fluxo em Business Process Model and Notation (BPMN), quem faz o quê, os artefatos que entram e saem, os modelos e as ferramentas a usar e as regras de decisão.

É a referência de trabalho para quem conduz prospecções e para as áreas que participam delas – Mercado, Captação de Recursos, Escritório de Gestão de Projetos (PMO, do inglês Project Management Office), Núcleo de Inovação Tecnológica (NIT), Jurídico, Apoio Administrativo e Coordenação –, e o material de base para integrar novos colaboradores ao processo.

## 1.2 Escopo

Quadro 1 – Escopo do processo

| **Início do processo** | Uma demanda chega por uma das cinco portas de entrada: (1) encaminhamento da área de negócios; (2) contato direto da empresa; (3) oportunidade em site de fomento; (4) reativação ou reformulação de prospecção encerrada; (5) prospecção ativa – empresa do [backlog de contas-alvo](09-modelos-de-documento/D-19.md#d-19-backlog-de-contas-alvo) que responde à abordagem do instituto, planejada no [processo de gestão 1](06-processos-de-gestao.md#61-planejar-e-gerir-o-funil-de-prospecção) – Planejar e gerir o funil. |
|------------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| **Fim do processo**    | Prospecção convertida – instrumento contratual assinado, submetido à plataforma do fomento quando exigido e execução delegada pelo [processo de apoio 1](05-processos-de-apoio.md#51-delegar-responsável--prospecção-e-execução) – Delegar responsável – ou prospecção encerrada como Recusada, Desistência ou Não aderente, com o motivo registrado.                                                                                                                                           |
| **Dentro do escopo**   | Os sete macroprocessos, seus subprocessos e atividades; processos de apoio e de gestão; papéis; artefatos; ferramentas de apoio; modelos de comunicação e documentos; regras de negócio; indicadores.                                                                                                                                                                                                                                                               |
| **Fora do escopo**     | O desenho técnico do sistema (telas, integrações e automações), feito no projeto do sistema a partir deste manual (dicionário da seção [7.4](07-artefatos-e-ferramentas.md#74-registro-no-sistema-de-prospecções) e regras do [capítulo 10](10-regras-de-negocio.md#10-regras-de-negócio)). A execução do projeto após o kickoff, que pertence à gestão de projetos.                                                                                                                                                          |

Fonte: elaborado pelo autor (2026).

## 1.3 Como ler este manual

A modelagem está organizada em níveis de detalhe:

1)  **N1 – visão macro** ([capítulo 2](02-visao-macro.md#2-visão-macro-do-processo-n1)): os sete macroprocessos encadeados, com as decisões que os ligam e as trocas de mensagens com a empresa;

2)  **N2 – subprocessos** ([capítulo 4](04-subprocessos.md#4-subprocessos-detalhados-n2)): cada macroprocesso com raias por ator, atividades, decisões e artefatos, inclusive os três caminhos de elaboração da proposta (seções [4.5.1](04-subprocessos.md#451-proposta-capa-azul--proposta-comercial-técnica-e-cronograma-de-custos) a [4.5.3](04-subprocessos.md#453-outros-fomentos)) e a trilha simplificada (seção [4.8](04-subprocessos.md#48-trilha-simplificada-para-prospecções-de-pequeno-porte));

3)  **N3 – processos de apoio** ([capítulo 5](05-processos-de-apoio.md#5-processos-de-apoio-n3)): Delegar responsável, Formalizar NDA e Rotinas transversais;

4)  **N4 – processos de gestão** ([capítulo 6](06-processos-de-gestao.md#6-processos-de-gestão-n4)): Planejar e gerir o funil e Apurar indicadores nacionais.

Diagramas longos são divididos em partes ligadas por eventos de link (seta dentro de um círculo duplo): o link "A" no fim de uma parte continua no link "A" da parte seguinte. Os prazos referenciais das fichas são pontos de partida para medir o processo, não metas.

**Funções, não ferramentas.** O corpo do manual descreve o que é feito e com que função ([sistema de prospecções](07-artefatos-e-ferramentas.md#721-sistema-de-prospecções), [repositório de prospecções](07-artefatos-e-ferramentas.md#722-repositório-de-prospecções), [agenda on-line de visitas](07-artefatos-e-ferramentas.md#725-agenda-corporativa-convites-e-agenda-on-line-de-visitas), [sistemas corporativos](07-artefatos-e-ferramentas.md#7214-sistemas-corporativos-sti-src-e-sgi) etc.). As ferramentas, os endereços, as caixas de e-mail e as pessoas que exercem cada função não constam deste manual.

## 1.4 Legenda da notação

Figura 1 – Legenda da notação: eventos

> **Figura não reproduzida nesta versão em markdown.**

Fonte: elaborado pelo autor (2026).

Figura 2 – Legenda da notação: atividades, desvios e dados

> **Figura não reproduzida nesta versão em markdown.**

Fonte: elaborado pelo autor (2026).

## 1.5 Áreas de atuação e enquadramento das prospecções

O instituto atua em sistemas industriais ciberfísicos – a integração do físico (automação, eletrônica, prototipagem, fabricação) com o digital (simulação, IA, gêmeos digitais, realidade estendida). Toda prospecção é **enquadrada em uma das três áreas** abaixo, na triagem (atividade [1.4](04-subprocessos.md#act_1_4)). O enquadramento define a fila de colaboradores usada na delegação (seção [5.1](05-processos-de-apoio.md#51-delegar-responsável--prospecção-e-execução)) e alimenta o campo Linha de Pesquisa.

Quadro 2 – Áreas de atuação e enquadramento das prospecções

| **Área (sigla no manual)**              | **Foco principal**                                                                                                                                                                                            | **Exemplos de entregas**                                                                                                                                                                 |
|-----------------------------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| Sistemas Ciberfísicos Avançados (SCF)   | Integrar o mundo físico ao digital por meio de sensores, dispositivos, hardware, IoT, automação e protótipos funcionais; validar processos, equipamentos e arquiteturas em ambiente controlado.               | Plantas piloto instrumentadas; retrofit de máquinas com sensoriamento, visão e IA; células de sistemas especiais com twin operacional; inspeção e operação remota em ambientes críticos. |
| Inteligência Artificial Cognitiva (IAC) | Aprender com dados industriais, imagens e sinais operacionais para antecipar falhas, reconhecer padrões e apoiar decisões (modelos preditivos, visão computacional, análise avançada de dados, IA embarcada). | Plataformas de decisão para manufatura, offshore, energia e mineração; manutenção preditiva; inspeção por visão computacional.                                                           |
| Modelagem e Simulação (MS)              | Representar, simular e visualizar processos, sistemas e equipamentos antes ou durante a operação (modelos físicos, matemáticos e computacionais, FEM, CFD, realidade estendida).                              | Ambientes de comissionamento virtual e treinamento; simuladores; gêmeos digitais; estudos de cenários de engenharia.                                                                     |

Fonte: elaborado pelo autor (2026).

Quando uma demanda envolver mais de uma área, enquadre-a na área que concentra o **maior esforço** previsto e registre as demais como áreas de apoio; a delegação segue a área principal.

### 1.5.1 O que o instituto não faz (não sombreamento com a Rede ISI)

O instituto não atua, como foco, nas frentes do quadro a seguir, para não competir com outros ISIs. Demandas centradas nesses temas não são aderentes como projeto próprio: são encaminhadas ao ISI de referência ou tratadas em **coexecução**, com o instituto na camada virtual e de integração, o que conta no indicador nacional de projetos com ISIs de outros DRs (linha 43).

Quadro 3 – O que o instituto não faz (não sombreamento com a Rede ISI)

| **Não atuamos (como foco)**                                                                                                         | **ISI de referência na Rede**                            |
|-------------------------------------------------------------------------------------------------------------------------------------|----------------------------------------------------------|
| Robótica industrial pesada e offshore; construção de máquinas e equipamentos                                                        | Automação da Produção (BA) e Sistemas de Manufatura (SC) |
| Manufatura aditiva polimérica; laser e metais; processos e microfabricação                                                          | Manufatura Avançada (SP)                                 |
| Sistemas embarcados avançados; hardware especializado; eletrônica de potência                                                       | Sistemas Embarcados (SC)                                 |
| Metrologia de grandes volumes; sensoriamento e instrumentação como fim                                                              | Sistemas de Sensoriamento (RS)                           |
| Aplicativos e softwares unicamente digitais; modelos de IA plenamente autônomos; veículos automotores; design industrial + branding | Sem ISI de referência (fora do posicionamento)           |

Fonte: elaborado pelo autor (2026).
