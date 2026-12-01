# Glossário e dicionário de termos

Fonte: manual v1.13. Este arquivo traz a linguagem do domínio: os termos (seção 1), os status, as entidades e os termos proibidos ou ambíguos. Regra: termo novo entra no dicionário antes de aparecer em requisito, código ou tela. No código, o nome segue o "Nome no código" do termo.

## 1. Termos

Os termos do domínio são o dicionário do sistema, um cadastro do componente de termos como os domínios (RD-19, RF-I18N-006): cada termo tem a forma em PT-BR, EN-US e ES-ES, os sinônimos proibidos de cada idioma (as palavras que não podem aparecer na interface com esse sentido), a definição, o nome no código e a fonte. O Administrador o mantém em Administração › Termos › Dicionário; o padrão versionado é o [`docs/termos/dicionario.json`](../termos/dicionario.json), que a semente carrega e a exportação dos termos regrava para virar PR (ADR 0004, 8B). Na versão congelada, o `pnpm padrao` o usava para conferir os textos da interface; a conferência equivalente nos arquivos de idioma `.ini` sai do plano da migração (PEN-198). Gravar um termo com sinônimo novo avisa, na ficha, os outros termos ativos que já o usam. O arquivo versionado é a referência dos agentes. No Glossário da wiki, esta seção mostra os termos do dicionário em vigor, na língua de quem lê.

## 2. Status da prospecção (manual 2.4)

```text
Triagem ──► Apresentação ──► Demanda(s) Identificada(s) ──► Definir fomento ──► Proposta em elaboração ──► Em Avaliação ──► Aceita
   │              │                    │                          │                      │                     │
   ├► Não aderente└► Desistência       ├► Recusada                └► Desistência         └► Desistência        ├► Recusada
   └► Desistência                      └► Desistência                                                          └► Desistência
```

Status finais: Aceita, Recusada, Desistência, Não aderente (RN-72). Detalhe das transições no quadro 5 do manual; esta figura é só orientação.

## 3. Entidades principais (modelo conceitual)

```text
Empresa 1───* Prospecção *───1 Colaborador (Líder)
                     │ 1
                     ├──* Histórico de status
                     ├──0..1 NDA
                     ├──* Versão de proposta
                     ├──0..1 Encerramento / Handoff
                     └──0..1 Prospecção anterior (RN-22)
Colaborador *───* Área (com fila e carga)
Conta-alvo 0..1───* Prospecção (porta 5)
```

O modelo lógico (tabelas, tipos) fica na especificação de cada mudança, não aqui.

## 4. Termos proibidos ou ambíguos

| Não usar | Usar | Motivo |
| --- | --- | --- |
| Lead, oportunidade | Prospecção | O manual usa prospecção |
| Margem | Risco de P&D | O manual v1.9 trocou margem por Risco de P&D |
| Cliente, Organização | Empresa (a atendida) ou empresa parceira (quando participa sem ser a atendida) | Empresa cobre a atendida e as parceiras; no código o cadastro continua `organizacao` e a atendida `cliente` |
| Excluído (registro que o usuário tirou de uso) | Inativo | O usuário só inativa; excluir é a exclusão definitiva do Administrador. Status é só o da seção 2.4 |
