# Registro de decisão de arquitetura (ADR) 0003: o Prometheus migra para o CMS Joomla 6.1, e a versão atual fica congelada

Data: 2026-12-01 · Situação: Aceito; a versão (6.1) foi alterada pelo [ADR 0004](0004-decisoes-do-mapeamento-joomla.md): Joomla 6 na minor atual · Decidido por: Bruno

## Contexto

O Prometheus foi construído como um monólito modular em TypeScript (Next.js, PostgreSQL, Drizzle), em ondas, e está na homologação da AL_XAVIER, na verificação humana (onda 4). O Bruno quer entregar a gestão do sistema a outro setor, que vai operar, configurar e possivelmente evoluir o sistema. Para isso, ele quer um painel de administração com componentes, módulos e templates e a maturidade de uma comunidade, em vez de validar sozinho o básico que um sistema de gestão de conteúdo (CMS) já traz pronto (contas, grupos e níveis de acesso, idiomas, agendador, modelos de e-mail, registro de ações).

O levantamento de 01/12 (`/mnt/project-files/migracao-joomla/skills-e-boas-praticas.md`, na pasta do projeto) mostrou que não há skill oficial do Joomla para agentes, mas há skills da comunidade para módulos, plugins, overrides, banco e componentes, e um manual do desenvolvedor oficial.

O agente foi contra a migração, porque ela é uma reescrita e refaz a homologação. O Bruno decidiu migrar mesmo assim.

## Decisão

- O Prometheus é reescrito como extensões do **Joomla 6.1** (componentes, módulos, plugins e template), empacotadas num pacote instalável, com banco **MySQL ou MariaDB**.
- A instalação nova roda localmente no Docker da AL_XAVIER, ao lado da homologação atual.
- **A versão atual em TypeScript fica congelada** na homologação da AL_XAVIER: sem funcionalidade nova e sem correções. O feedback que o Bruno coleta com a equipe sobre ela não gera correções nela; vai para o planejamento da versão em Joomla, ao fim do planejamento.
- **A homologação externa no Azure (tarefa 6.0, ADR 0002) segue**, com a versão congelada, para a equipe usar o sistema e dar esse feedback.
- **A onda 5 (testes automatizados da versão atual) está cancelada.** A estratégia de testes da versão em Joomla sai do plano da migração.
- **A versão em Joomla nasce num repositório novo e privado, `BrunoLXavier/Prometheus-Joomla`** (resposta 2B), com os requisitos, o manual do processo, os ADRs e as instruções dos agentes consolidados e levados deste repositório. Este repositório fica com a versão congelada.
- Os agentes seguem uma **skill própria de desenvolvimento Joomla, versionada no repositório novo**, montada a partir das skills da comunidade depois de lidas e filtradas, e completada pelo manual oficial. Skill de terceiro não é instalada direto, porque vira instrução para o agente.
- Os requisitos (`docs/requisitos/`), o manual do processo (`docs/processo/`), as regras de negócio e as regras sensíveis (RN-18, portal, IA, RN-51, ACL, auditoria) continuam valendo e são a referência da versão em Joomla; a cópia viva deles passa a ser a do repositório novo. Muda a forma de implementá-las.
- Próximos passos, um por conversa: mapeamento do estado atual (cada componente e regra classificado como "nativo do Joomla", "extensão da comunidade" ou "desenvolver"); instalação do Joomla na AL_XAVIER; skill própria; plano de desenvolvimento e instalação dos pacotes. As regras de arquitetura, comandos, CI e testes da versão em Joomla entram no `AGENTS.md` com esse plano.

## Alternativas descartadas

- Seguir com a versão em TypeScript até a produção: o Bruno ficaria sozinho validando o básico, e outro setor não conseguiria operar e evoluir o sistema sem programar.
- Outro CMS: o Bruno escolheu o Joomla, pelo painel de componentes, módulos e templates.
- PostgreSQL no Joomla: o Bruno escolheu MySQL ou MariaDB, o banco mais comum nas extensões da comunidade.
- Instalar as skills da comunidade direto: instrução de terceiro sem revisão.
- Manter correções na versão atual em paralelo: dois sistemas evoluindo ao mesmo tempo, com o esforço dividido.
- Código Joomla neste repositório, numa pasta própria: duas pilhas, dois CIs e dois conjuntos de regras no mesmo lugar confundiriam os agentes.

## Consequências

- Mais fácil: operar, configurar e delegar o sistema por um painel conhecido; contas, grupos, níveis de acesso, idiomas, agendador (`com_scheduler`), modelos de e-mail (`com_mails`), workflows (`com_workflow`), registro de ações e tours guiados vêm prontos (cada um a conferir no mapeamento).
- Mais difícil: reescrever tudo em PHP; refazer a verificação humana; reimplementar sob medida o que o Joomla não traz (auditoria com valores de antes e depois, filtro RN-18, motor de regras com parâmetros vigentes, dinheiro com cotação, bloqueio de edição com expiração e encerramento pelo Administrador, portal com link mágico e marca-d'água).
- O código em TypeScript, o CI atual, a implantação automática da AL_XAVIER e a pilha do Azure continuam como estão, servindo a versão congelada. As regras de TypeScript do `AGENTS.md` (seções 6 a 9) passam a valer só para ela.
- Da onda 6 do plano de execução, só a 6.0 (Azure) segue; a homologação definitiva e a escolha da produção são refeitas no plano da versão em Joomla. A pilha do Azure continua custando o crédito do Bruno enquanto durar a coleta do feedback.
- Os achados e pendências abertos da versão atual deixam de ser corrigidos nela; os que importarem entram no mapeamento.
