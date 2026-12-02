# Registro de decisão de arquitetura (ADR) 0009: produção numa VM do Azure pelo crédito pessoal do Bruno

Data: 2026-12-02 · Situação: Aceito · Decidido por: Bruno Xavier

## Contexto

RR-02 deixou a produção para o plano da migração, sem recurso exclusivo de provedor; RR-01 pede tudo gratuito. Resposta do Bruno: 10C.

## Decisão

- Produção numa máquina virtual (VM) do Azure paga pelo crédito pessoal do Bruno, com Docker e o `compose.yaml` da AL_XAVIER adaptado (sem Mailpit, servidor de e-mail real, HTTPS).
- Nenhum serviço exclusivo do Azure: a VM se troca por outra máquina com Docker sem mudar o sistema.
- Backup pelo Akeeba Backup Core, conferido por restauração, antes de abrir o portal (RR-15). Varredura `claude-security` antes da primeira publicação e antes de cada mudança grande.
- Toda publicação em produção só com o ok explícito do Bruno.

## Alternativas descartadas

- Hospedagem compartilhada gratuita: limites de PHP, de banco e de e-mail que o sistema não cabe.
- Serviço gerenciado do Azure (App Service, banco gerenciado): exclusivo do provedor (RR-02) e fora do crédito.

## Consequências

- Mais fácil: o mesmo ambiente da AL_XAVIER; sair do Azure é copiar a VM.
- Mais difícil: o sistema operacional, as atualizações e o HTTPS da VM ficam conosco; o crédito acaba e a continuidade precisa de nova decisão.
- A fazer: guia da produção na entrega escolhida pelo Bruno como mínima.
