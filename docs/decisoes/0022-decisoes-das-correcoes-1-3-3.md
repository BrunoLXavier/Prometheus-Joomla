# Registro de decisão de arquitetura (ADR) 0022: decisões das correções do pacote 1.3.3

Data: 2026-12-22 · Situação: Aceito · Decidido por: Bruno Xavier

## Contexto

Em 21/12/2026, a pedido do Bruno, o agente rodou com Playwright, na AL_XAVIER, o roteiro do 1.3.2 e os seis roteiros antigos, contra o pacote 1.3.2 e o idioma pt-BR oficial (relatório `docs/verificacao/2026-12-21-roteiros-antigos-playwright.md`). Os Joomla descartáveis das conferências usavam um pt-BR copiado do en-GB e esconderam defeitos de data e de tradução. O Bruno respondeu a seis perguntas em 22/12/2026: 1A 2A 3A 4B 5A 6C.

## Decisão

1. **Datas (A):** o Prometheus fixa o formato das datas pelos próprios arquivos de idioma (dd/mm/aaaa em pt-BR e es-ES), num campo e num conversor da biblioteca, sem depender do pacote de idioma do Joomla instalado.
2. **Sim/Não (A):** chaves próprias nos três idiomas, no lugar de `JYES` e `JNO` do núcleo.
3. **Pedido de privacidade (A):** o contato sem conta confirma o pedido pelo link do e-mail, numa página própria do Prometheus no site, sem login, com limite de tentativas e mensagem única de recusa.
4. **Histórico (B):** a delegação da condução e a exceção da fila esgotada sempre; o recálculo da temperatura só quando muda de faixa.
5. **Escopo (A):** um pacote 1.3.3 com tudo, depois a tarefa 3.28 (testes).
6. **Regressão (C):** um roteiro de regressão único (`docs/verificacao/regressao.md`), atualizado a cada pacote e rodado pelo agente com Playwright, inclusive na AL_XAVIER; os roteiros antigos ficam como registro. As conferências passam a usar o pt-BR oficial.

## Alternativas descartadas

- Datas: AAAA-MM-DD fixo (lê mal para o brasileiro), substituição de idioma pelo pacote (muda o núcleo e as outras extensões) e override só na AL_XAVIER (a produção repetiria o defeito).
- Sim/Não: substituição da chave `JNO` (muda telas do núcleo) e esperar o pacote pt-BR atualizado (sem prazo).
- Privacidade: confirmação pelo Administrador (passo manual, recomendada pelo agente), conta no site para o contato e adiar para o portal.
- Histórico: os três sempre (uma linha por mês do recálculo) e manter.
- Regressão: manter os roteiros antigos sem mudança, ou atualizar os seis.

## Consequências

- A biblioteca ganha o campo e o conversor de datas; toda leitura de data passa por eles.
- O `com_prometheus_contatos` ganha uma parte de site com uma página pública; passa por `security-review`. Ganha também uma tabela técnica de tentativas, que a retenção apaga, e dois parâmetros (`privacidade.tentativas` e `privacidade.tentativas_minutos`).
- Cada pacote atualiza o roteiro de regressão no mesmo PR que muda o comportamento.
- PEN-222, PEN-223 e PEN-224 se resolvem no 1.3.3.
