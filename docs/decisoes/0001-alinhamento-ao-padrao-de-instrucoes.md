# Registro de decisão de arquitetura (ADR) 0001: alinhar as instruções dos agentes ao modelo `padrao-projetos`

Data: 2026-11-29 · Situação: Aceito · Decidido por: Bruno

## Contexto

As instruções dos agentes de inteligência artificial (IA) estavam espalhadas entre a instrução padrão do claude.ai, as instruções do projeto no app Claude e o `AGENTS.md`, cada repositório com uma estrutura. O repositório-modelo `BrunoLXavier/padrao-projetos` definiu um `AGENTS.md` base de 16 seções e um `CLAUDE.md` base (especificação `docs/especificacoes/2026-11-29-padrao-de-instrucoes-design.md` do modelo, seção 6.6). Duas regras do Prometheus divergiam do modelo: o mockup só era feito quando a tela fugia dos moldes, e não havia nenhum registro de decisões.

## Decisão

- O `AGENTS.md` segue as 16 seções do modelo; o que é do Prometheus (ondas, regras de dados, regras sensíveis, comandos, merge pela regra (a)) fica nas seções `[PROJETO]` e nos trechos "No Prometheus".
- Mockup aprovado pelo Bruno em toda tela e todo documento, também nas telas geradas por `pnpm nova:tela`.
- Decisão de arquitetura ou de processo vira ADR em `docs/decisoes/`; as demais decisões continuam sem diário, aplicadas na hora nos arquivos afetados.
- As instruções do projeto "Prometheus v2" no app Claude passam a ser só o ponteiro "Siga o AGENTS.md do repositório."

## Alternativas descartadas

- Manter o mockup só para a tela fora dos moldes: o Bruno valida os requisitos pelas telas, e a tela gerada também carrega campos e regras que precisam dessa validação.
- Continuar sem nenhum registro de decisões: o porquê de uma escolha de arquitetura ou de processo se perde no histórico do Git.

## Consequências

- Toda tela nova passa pelo portão do mockup antes do código, o que alonga um pouco o ciclo das telas geradas.
- Mudança nas seções comuns entra primeiro no modelo e depois nos repositórios.
- As referências a seções do `AGENTS.md` em código e documentação foram atualizadas para a numeração nova; especificações e planos antigos citam a numeração da época.
