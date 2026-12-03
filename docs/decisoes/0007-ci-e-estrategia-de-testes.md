# Registro de decisão de arquitetura (ADR) 0007: CI nos runners do GitHub e testes em três camadas depois da verificação humana

Data: 2026-12-02 · Situação: Aceito; o padrão de código passou a PSR-12 e o CI ganhou o `php -l` pelo [ADR 0012](0012-decisoes-da-prova-de-conceito.md) · Decidido por: Bruno Xavier

## Contexto

RR-07 pede CI nos runners do GitHub, em até 10 minutos; RR-13 diz que teste só entra no Git depois da verificação humana. As ferramentas da versão congelada (dependency-cruiser, Vitest, Playwright, `pnpm padrao`) não servem ao PHP (PEN-198). Na entrevista do plano, o Bruno escolheu 5A e 6A.

## Decisão

- CI só nos runners gratuitos do GitHub, em todo PR e no `main`, com: núcleo intocado, PHP_CodeSniffer com o padrão do Joomla, PHPStan, Deptrac (Clean Architecture e dependência entre componentes), PHP Mess Detector e script de linhas (RQ-MAN-02), idiomas nos três arquivos, padrão de telas com lista de exceções que só diminui (RI-48), manifestos válidos, `composer audit`, build do pacote, PHPUnit.
- Testes, todos depois da verificação do Bruno e citando o requisito: unidade (PHPUnit) no domínio e nos casos de uso, no CI; integração (PHPUnit com MariaDB como serviço do runner), no CI; tela (Cypress com `joomla-cypress`) só nos fluxos sensíveis (RN-18, portal, ACL), na AL_XAVIER.
- Meta de cobertura: 80% das linhas de `Dominio/` e `Aplicacao/` (proposta do agente, ajustável pelo Bruno).

## Alternativas descartadas

- Cypress no CI: estoura os 10 minutos e precisa de um Joomla inteiro no runner a cada PR.
- Testes de tela em tudo: caro de manter; a verificação humana cobre o resto.
- Runner na AL_XAVIER: o Bruno não quer o PC dele como runner.

## Consequências

- Mais fácil: o erro de arquitetura, de idioma e de tamanho aparece no PR.
- Mais difícil: o PR que muda comportamento entra sem teste e o teste vem depois, num PR próprio.
- A fazer: CI mínimo na entrega 0 e completo na entrega 1; seção 9 e 10 do AGENTS.md.
