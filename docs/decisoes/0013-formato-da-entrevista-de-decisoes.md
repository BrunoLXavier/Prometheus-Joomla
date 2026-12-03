# Registro de decisão de arquitetura (ADR) 0013: entrevista de decisões com explicação e ao menos quatro opções

Data: 2026-12-03 · Situação: Aceito · Decidido por: Bruno Xavier

## Contexto

O `AGENTS.md` (seção 3) pedia entrevistas numeradas com opções A, B e C, uma recomendação e o motivo em uma linha. Ao responder às 18 propostas da prova de conceito, em 03/12/2026, o Bruno pediu que os próximos questionários, em todos os projetos, sigam o formato numerado e tragam mais: no mínimo quatro opções por pergunta e um texto que explique o problema e os prós e contras de cada opção, além da pergunta.

## Decisão

A entrevista numerada é um questionário clicável: as opções se marcam na tela e a resposta sai pronta para copiar. Cada pergunta traz:

1. o texto que explica o problema, com o que está em jogo;
2. no mínimo quatro opções (A, B, C, D…), cada uma com seus prós e contras;
3. a recomendação e o motivo em uma linha.

A resposta continua no formato "1A 2B 3C". Onde a interface não mostra questionário clicável, as mesmas perguntas vão em texto.

## Alternativas descartadas

- Manter três opções e o motivo em uma linha: o Bruno decide sem ver o problema e os custos de cada caminho, e a recomendação pesa mais do que deveria.

## Consequências

- Mais fácil: o Bruno decide com o contexto na própria pergunta, sem abrir o relatório.
- Mais difícil: questionários mais longos; quando não houver quatro caminhos reais, a quarta opção pode ser adiar a decisão ou decidir depois de medir, dita como tal, nunca uma opção inventada só para completar a conta.
- A fazer: o mesmo texto vai para o `instrucao-padrao.md` de `BrunoLXavier/padrao-projetos` (o `AGENTS.md` pede mudar os dois juntos) e para as preferências do Bruno no claude.ai, que valem nos outros projetos.
