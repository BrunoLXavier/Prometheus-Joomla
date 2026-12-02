# Registro de decisão de arquitetura (ADR) 0006: núcleo do Joomla intocado e só o padrão oficial de extensões

Data: 2026-12-02 · Situação: Aceito · Decidido por: Bruno Xavier

## Contexto

Alterar arquivos do núcleo do Joomla faz a atualização da plataforma desfazer a mudança ou quebrar o sistema, e esconde da revisão o que de fato roda. O ADR 0003 já dizia "sem alterar o núcleo". Em 02/12/2026 o Bruno pediu que a regra valesse para todo desenvolvimento, de qualquer componente, módulo, plugin ou template, e que constasse no plano e nas instruções dos agentes.

## Decisão

- Nenhum arquivo do núcleo do Joomla é alterado, em nenhum ambiente.
- Todo desenvolvimento segue o padrão oficial de extensões do Joomla 6: manifesto XML, namespace PSR-4 próprio (`Prometheus\…`), `services/provider.php`, eventos do despachante, override de layout no template filho, plugin para mudar comportamento.
- Conferência no CI: o PR só pode mudar arquivos nas pastas do repositório previstas (`extensoes/`, `ferramentas/`, `testes/`, `docs/`, `.github/`, `.claude/` e a raiz), e as pastas de `extensoes/` têm de ter prefixo de extensão do Prometheus.
- Conferência na instalação: a cada instalação na AL_XAVIER e na produção, os arquivos do núcleo são comparados com o pacote oficial da mesma versão; diferença para a instalação.

## Alternativas descartadas

- Permitir mudança pequena no núcleo com registro: cada atualização do Joomla exigiria reaplicar e testar à mão.
- Só a regra escrita, sem conferência: os agentes erram; a conferência automática pega antes da homologação.

## Consequências

- Mais fácil: atualizar o Joomla para cada minor nova; revisar o que é nosso.
- Mais difícil: o que o núcleo não oferece por evento ou override precisa de caminho próprio (plugin de sistema, override), às vezes mais longo.
- A fazer: `ferramentas/verificar-nucleo-intocado.sh` no CI e `ferramentas/comparar-nucleo.sh` na instalação (entrega 0); regra na seção 6 do AGENTS.md e na skill `joomla-prometheus`.
