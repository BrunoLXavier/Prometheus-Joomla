# 13. Transição e implantação

Base: BABOK v3 (requisitos de transição). Atualizado em 2026-10-30: sem migração de histórico, Prometheus apagado, mesmo repositório, Notion editável em paralelo, sem treinamento formal.

| ID | Nome | Enunciado | Origem | Prior. |
| --- | --- | --- | --- | --- |
| RT-01 | Histórico reescrito | O histórico do repositório é reescrito: o ramo principal recomeça de um commit novo com a nova estrutura (`docs/requisitos/`, `docs/processo/`, `AGENTS.md`, `CLAUDE.md`); os demais ramos são apagados; a remoção das referências dos PRs antigos (`refs/pull/*`) e das visualizações em cache exige pedido ao suporte do GitHub. | Bruno | Deve |
| RT-02 | Manual em markdown | O manual v1.13 é convertido em markdown (um arquivo por seção) e todos os diagramas BPMN são redesenhados em Mermaid antes de apagar o `.docx`. | Bruno | Deve |
| RT-03 | Data de corte e piloto | Data de corte definida pela Coordenação; antes dela, piloto com 2 ou 3 Líderes. | Bruno | Deve |
| RT-04 | Pilha antiga na AL_XAVIER | A pilha do Prometheus na AL_XAVIER (contêineres, volumes, imagens, runner do CI, tarefa "Prometheus - vigia do runner do CI", variável `RUNNER_PILHA` e segredo `RUNNERS_LEITURA` do repositório) é removida em 2026-10-30, sem dump. | Bruno | Deve |
| RT-05 | Início sem histórico | O sistema começa sem histórico; a equipe cadastra as prospecções em andamento. | Bruno | Deve |
| RT-06 | Wiki no lugar do treinamento | A wiki e a ajuda das telas substituem o treinamento formal. | Bruno | Deve |
| RT-07 | Reversão do piloto | Critério de reversão do piloto: falha que impeça o registro adia a data de corte. | — | Deve |
| RT-08 | Implantação automática | Implantação automática da homologação: a AL_XAVIER atualiza a pilha sozinha a cada commit novo na `main`; se a versão nova falhar, a anterior volta e o Windows avisa. Não copia o banco (migrações não têm volta). | Bruno | Deve |
