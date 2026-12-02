# Registro de decisão de arquitetura (ADR) 0008: merge pelo agente com CI verde e instalação na AL_XAVIER por Remote Control ao fim de cada entrega

Data: 2026-12-02 · Situação: Aceito · Decidido por: Bruno Xavier

## Contexto

RR-18 manda o agente mesclar com CI verde. Faltava dizer quando e como o pacote chega à homologação e onde fica a homologação externa (ADR 0002 usa a VM do Azure, hoje com a versão congelada). Respostas do Bruno: 7A, 8B e 9A.

## Decisão

- O agente mescla (squash) cada PR com o CI verde e a revisão (`code-review`; `security-review` quando toca acesso, dado pessoal ou saída de dados) sem achado bloqueante, sem esperar o Bruno.
- Ao fim de cada entrega, o agente instala o `pkg_prometheus` na AL_XAVIER pelo Remote Control: cópia do banco e dos arquivos antes, instalação, comparação do núcleo (ADR 0006), testes de tela e aviso ao Bruno. Falhou, restaura a cópia. Nunca toca o projeto `prometheus-v2`.
- A homologação externa reaproveita a VM do Azure depois que a coleta do feedback sobre a versão congelada terminar e o Bruno liberar, no fluxo do ADR 0002.
- O Bruno verifica na homologação; achado só é marcado resolvido com o ok escrito dele.

## Alternativas descartadas

- Instalar a cada PR: muitas cópias e interrupções; a entrega é a unidade que o Bruno verifica.
- O Bruno instalar: tira dele um trabalho que o agente faz com cópia e volta atrás.
- Nova VM para a homologação externa: custo a mais enquanto a VM atual ainda serve à coleta.

## Consequências

- Mais fácil: o Bruno só verifica; o histórico do `main` anda sem esperar.
- Mais difícil: o `main` pode ter comportamento ainda não verificado; a instalação é por entrega, não por PR.
- A fazer: `docs/operacao/instalacao-do-pacote.md` na entrega 0.
