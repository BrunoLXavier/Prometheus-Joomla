# Prometheus em Joomla

Sistema que controla todo o processo de prospecção de projetos de pesquisa, desenvolvimento e inovação (PD&I) do Instituto SENAI de Inovação em Sistemas Virtuais de Produção (ISI SVP), da demanda ao contrato e à delegação da execução, com portal para a empresa convidada.

Esta é a versão em Joomla 6 (sempre na minor atual), com MySQL ou MariaDB, decidida em 01/12/2026 ([ADR 0003](docs/decisoes/0003-migracao-para-o-joomla.md) e [ADR 0004](docs/decisoes/0004-decisoes-do-mapeamento-joomla.md)). A versão anterior, em TypeScript, está congelada em `BrunoLXavier/Prometheus`.

Situação: só documentação, levada da versão congelada no commit `27fa6c4` mais o ADR 0003. Nenhum código ainda.

## Por onde começar

- Regras para agentes de IA: [`AGENTS.md`](AGENTS.md) (o Claude Code lê [`CLAUDE.md`](CLAUDE.md), que importa o AGENTS.md).
- Requisitos: [`docs/requisitos/00-guia-dos-requisitos.md`](docs/requisitos/00-guia-dos-requisitos.md); os que ainda descrevem a pilha TypeScript estão na PEN-198.
- Manual do processo: [`docs/processo/00-indice.md`](docs/processo/00-indice.md).
- Dicionário de termos do domínio: [`docs/termos/dicionario.json`](docs/termos/dicionario.json).
- Roteiro de verificação da versão congelada, base para o desta versão: [`docs/verificacao/roteiro.md`](docs/verificacao/roteiro.md).
- Levantamento de skills e boas práticas do Joomla: [`docs/migracao/skills-e-boas-praticas.md`](docs/migracao/skills-e-boas-praticas.md).
