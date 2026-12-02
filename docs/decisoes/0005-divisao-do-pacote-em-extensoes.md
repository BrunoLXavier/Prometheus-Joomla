# Registro de decisão de arquitetura (ADR) 0005: um componente por capacidade dentro do pkg_prometheus

Data: 2026-12-02 · Situação: Aceito · Decidido por: Bruno Xavier

## Contexto

O ADR 0003 fez do Prometheus um pacote de extensões do Joomla, e o ADR 0004 pôs a Clean Architecture dentro de cada componente. Faltava dizer em quantas extensões o sistema se divide. Na entrevista do plano (02/12/2026, resposta 3C), o Bruno pediu um componente por capacidade (por exemplo, um para empresas, outro para colaboradores) e quis ver a divisão em detalhe antes; depois escolheu EMBRAPII em componente próprio, Contatos próprio e Documentos separado de E-mails (1A 2A 3A).

## Decisão

- 26 componentes `com_prometheus_<capacidade>`, agrupados em Base, Cadastros, Processo, Gestão, Portal e Apoio; 1 biblioteca `lib_prometheus` com o que todos usam; 8 plugins; 5 módulos da administração; 2 templates filhos. Lista completa na especificação `docs/especificacoes/2026-12-02-plano-de-desenvolvimento-joomla.md`, seção 2.
- A dependência só aponta para cima. Um componente usa outro só pelo serviço público dele (`bootComponent()`), nunca pelas tabelas. Quem está abaixo pergunta a quem está acima por eventos próprios: `onPrometheusRequisitosDaTransicao` e `onPrometheusAbasDaFicha`.
- A regra é conferida no CI pelo Deptrac, junto com a da Clean Architecture.
- O nome com sublinhado e os eventos são confirmados na prova de conceito (entrega 0).

## Alternativas descartadas

- Um componente por grupo (Base, Cadastros, Processo...): menos peças, mas o Bruno quer cada capacidade separada, com permissões e ligar ou desligar próprios.
- Um componente só: contraria a resposta 3C e mistura regras de capacidades diferentes.
- Prospecções conhecendo NDA, Canvas e Custos direto: mais simples, mas desligar um opcional (RF-TEM-003) quebraria a ficha.

## Consequências

- Mais fácil: ligar e desligar capacidades; permissões por capacidade; PRs pequenos por componente.
- Mais difícil: 26 manifestos, 78 `.sys.ini` e 26 abas de Permissões; a ficha é montada por eventos. Mitigação: biblioteca comum, molde de componente na skill e uma só tabela de semente da ACL.
- A fazer: prova de conceito do nome com sublinhado e dos eventos; Deptrac no CI; molde na skill.
