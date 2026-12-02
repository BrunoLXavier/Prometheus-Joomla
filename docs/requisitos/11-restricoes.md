# 11. Restrições

Base: IREB CPRE (*constraints*); Volere (*mandated constraints*). Atualizado em 2026-10-30; RR-02, RR-03, RR-04 e RR-06 revistos em 2026-12-01 pela migração para o Joomla ([ADR 0003](../decisoes/0003-migracao-para-o-joomla.md)); RR-03, RR-12 e RR-16, pelo [ADR 0004](../decisoes/0004-decisoes-do-mapeamento-joomla.md); RR-02 e RR-07, em 2026-12-02, pelo plano de desenvolvimento ([ADR 0007](../decisoes/0007-ci-e-estrategia-de-testes.md) a [0009](../decisoes/0009-producao-em-vm-no-azure.md)).

| ID | Nome | Restrição | Origem | Situação |
| --- | --- | --- | --- | --- |
| RR-01 | Tudo gratuito | Tudo gratuito: licenças, serviços e hospedagem | Bruno | Fixa |
| RR-02 | Homologação e produção | Homologação numa instalação nova do Joomla no Docker da AL_XAVIER, instalada pelo agente ao fim de cada entrega; homologação externa na VM do Azure depois da liberação do Bruno; produção numa VM do Azure pelo crédito pessoal do Bruno, com Docker; sem recurso exclusivo de um provedor | Bruno (ADR 0003, 0008 e 0009) | Fixa |
| RR-03 | Joomla 6 na minor atual | O sistema é um conjunto de extensões do Joomla 6, sempre na versão intermediária (minor) atual (6.2 em 01/12/2026), em componentes, módulos, plugins e template, num pacote instalável, sem alterar o núcleo; substitui a pilha TypeScript da versão congelada | Bruno (ADR 0003 e 0004) | Fixa |
| RR-04 | Banco MySQL ou MariaDB | Banco MySQL ou MariaDB | Bruno (ADR 0003) | Fixa |
| RR-05 | Idiomas da documentação | Documentação em português do Brasil; interface em PT-BR, EN-US e ES-ES | Bruno | Fixa |
| RR-06 | Repositório próprio | Repositório `BrunoLXavier/Prometheus-Joomla`, privado, com os requisitos, o manual e os ADRs levados de `BrunoLXavier/Prometheus`, que guarda a versão congelada | Bruno (ADR 0003) | Fixa |
| RR-07 | CI nos runners do GitHub | CI em runners gratuitos hospedados pelo GitHub, ≤ 10 min por PR, mesmo sem testes; checks no ADR 0007 | Bruno (ADR 0007) | Fixa |
| RR-08 | LGPD e normas internas | LGPD e normas internas da Firjan/SENAI | Lei | Fixa |
| RR-09 | Documentos sem formato proprietário | Sem formatos proprietários na geração de documentos: HTML/CSS e impressão em PDF pelo navegador | Bruno | Fixa |
| RR-10 | Desenvolvimento por agentes | Desenvolvimento por agentes de IA sob o AGENTS.md; pausa a 95% do limite semanal de uso | Bruno | Fixa |
| RR-11 | Sem OpenSpec | Sem OpenSpec | Decisão de 2026-10-30 | Fixa |
| RR-12 | Manual em markdown, depois na wiki | Manual do processo em markdown (`docs/processo/`) até a carga inicial da wiki; depois dela, nos artigos da wiki no Joomla (ADR 0004); o `.docx` é apagado | Bruno | Fixa |
| RR-13 | Testes após verificação humana | Testes (de tela ou automatizados) só entram no Git depois da verificação humana | Bruno | Fixa |
| RR-14 | Contas locais e link mágico | Contas locais sem MFA no início; convidados por link mágico | Bruno | Fixa |
| RR-15 | Backup antes do portal | Sem backup por enquanto; backup obrigatório antes de abrir o portal em produção | Bruno | Fixa |
| RR-16 | SOLID e Clean Architecture | Código segue SOLID, Clean Code e Clean Architecture dentro de cada componente, com o MVC do Joomla como interface (RQ-MAN-02, 07 e 08; ADR 0004) | Bruno | Fixa |
| RR-17 | Sem a wiki do Prometheus | Nada da wiki do Prometheus (repositório `Prometheus-wiki`, conteúdo, código, configuração) é reaproveitado; a wiki nova nasce de `docs/processo/` | Bruno | Fixa |
| RR-18 | Merge com CI verde | O agente mescla cada PR assim que o CI fica verde e a revisão não tem achado bloqueante, sem esperar o Bruno | Bruno | Fixa |
| RR-19 | Skills de planejamento e design | Planejamento e decisões com a skill de brainstorming; design e layout de telas e documentos com a skill frontend-design | Bruno | Fixa |
| RR-20 | Decisões aplicadas na hora | Decisões são aplicadas na hora nos arquivos afetados, sem diário de decisões; o git é o histórico. Decisão de arquitetura ou de processo vira registro de decisão de arquitetura (ADR) em `docs/decisoes/` (ADR 0001, 2026-11-29) | Bruno | Fixa |
