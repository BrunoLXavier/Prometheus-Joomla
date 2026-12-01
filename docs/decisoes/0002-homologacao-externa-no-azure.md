# Registro de decisão de arquitetura (ADR) 0002: homologação externa numa VM no Azure, com o GitHub como origem e o Azure Repos como espelho

Data: 2026-11-30 · Situação: Aceito · Decidido por: Bruno

## Contexto

O Bruno quer soltar uma versão para um grupo selecionado (colegas do ISI SVP e contatos de empresas pelo portal), com dados reais, antes da produção. A empresa usa o Azure DevOps (projeto "Prometheus - Prospecções"), e a assinatura Azure disponível é a do benefício Visual Studio do Bruno. Os agentes trabalham pelo GitHub, e o CI roda só nos runners do GitHub. A AL_XAVIER continua como a homologação em que o Bruno confere cada versão.

## Decisão

- A homologação externa roda numa VM Linux em `brazilsouth`, com a mesma pilha Docker Compose da AL_XAVIER, um proxy com HTTPS, e-mail pelo Azure Communication Services, cópia diária cifrada fora da VM e aviso de queda (especificação `docs/especificacoes/2026-11-30-homologacao-no-azure.md`).
- O GitHub continua a origem do código. Um workflow espelha a `main` e o ramo `homologacao-azure` no Azure Repos.
- O grupo só recebe versão conferida pelo Bruno: o `homologacao-azure` avança para um commit da `main` quando ele escreve "libera", e a VM busca esse ramo uma vez por semana.
- A IA fica desligada nessa homologação.

## Alternativas descartadas

- Contêineres e banco gerenciados (Container Apps e PostgreSQL Flexible): mais caros para o crédito disponível; ficam como candidatos da produção (tarefa 6.2).
- Mover o código só para o Azure Repos: os agentes perderiam o acesso ao repositório e o CI atual.
- Azure Pipelines implantando, ou GitHub Actions implantando direto na VM: um segundo CI, ou a VM aberta ao GitHub.
- A VM seguindo a `main`: o grupo receberia, com dados reais, versão que o Bruno não conferiu.

## Consequências

- Os itens de antes da produção RO-01 a RO-03 e a PEN-004 passam a valer já nesta homologação.
- Duas pilhas a manter (AL_XAVIER e Azure), com scripts próprios em `scripts/azure/`.
- Liberar uma versão ao grupo é um passo explícito do Bruno.
- A pilha depende da assinatura pessoal do Bruno até a produção ir para uma assinatura da empresa.
