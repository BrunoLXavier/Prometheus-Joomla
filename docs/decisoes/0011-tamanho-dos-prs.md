# Registro de decisão de arquitetura (ADR) 0011: um PR por componente, sem o teto de ~400 linhas

Data: 2026-12-03 · Situação: Aceito · Decidido por: Bruno Xavier

## Contexto

O `AGENTS.md` (seção 10) e o plano pediam pull requests (PR) de até ~400 linhas fora dos arquivos gerados. Na prova de conceito (entrega 0), os PRs tiveram de 720 a 1.400 linhas: um componente mínimo do Joomla, com manifesto, provedor de serviços, controladores, modelos, visões, tabela, formulários, SQL, três idiomas e as camadas da Clean Architecture, passa das 400 linhas antes de ter regra de negócio. O relatório da prova (`docs/migracao/prova-de-conceito.md`, proposta 18) recomendou manter o teto e separar molde, regra e telas em PRs diferentes na entrega 1. O Bruno discordou em 03/12/2026 (resposta 18B).

## Decisão

- Um PR por componente ou por tarefa do plano, sem o teto de ~400 linhas.
- O resto da seção 10 do `AGENTS.md` continua: um ramo por tarefa, saindo do `main` atualizado; nada de push direto no `main`, commit vazio ou histórico reescrito; merge por squash com o CI verde e a revisão sem achado bloqueante (ADR 0008).

## Alternativas descartadas

- Manter ~400 linhas e separar molde, regra e telas em PRs diferentes (recomendação do relatório): um componente vira três ou quatro PRs que não se instalam sozinhos, e o desenho do componente se revisa em pedaços.

## Consequências

- Mais fácil: cada PR entrega um componente instalável e conferível inteiro; menos PRs e menos rodadas de CI.
- Mais difícil: a revisão de cada PR é mais longa. A revisão de código (`code-review`, e `security-review` quando toca acesso, dado pessoal ou saída de dados) continua obrigatória antes do merge.
- A fazer: separar o PR em commits legíveis (por exemplo, esqueleto e manifesto, domínio e casos de uso, MVC e telas, idiomas), para a revisão seguir por partes; o squash no merge junta tudo no `main`.
