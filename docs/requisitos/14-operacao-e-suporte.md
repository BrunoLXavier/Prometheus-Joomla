# 14. Operação e suporte

Base: ISO 25010 (confiabilidade, recuperabilidade); práticas de SRE. Atualizado em 2026-10-30: sem backup por enquanto; TI opera com guia.

| ID | Nome | Enunciado | Prior. |
| --- | --- | --- | --- |
| RO-01 | Backup diário cifrado | Backup diário cifrado com cópia fora do servidor, do banco e do volume dos arquivos juntos, no mesmo horário. **Adiado**; obrigatório antes de qualquer dado de empresa externa em produção. | Adiado |
| RO-02 | Teste de restauração | Teste de restauração documentado. **Adiado** junto com RO-01. | Adiado |
| RO-03 | Verificação de saúde | Verificação de saúde (endpoint) e aviso por e-mail quando o sistema falhar. | Deve |
| RO-04 | Atualização com volta | Atualização por procedimento escrito, com caminho de volta. | Deve |
| RO-05 | Guia de operação | Guia de operação em `docs/operacao/` que permite à TI subir, atualizar e diagnosticar o sistema. | Deve |
| RO-06 | Versão e data na tela | A tela mostra a versão e a data do deploy. | Deveria |
| RO-07 | Canal de suporte | Achados registrados pela captura de bugs (BUG) são o canal de suporte. | Deve |
| RO-08 | Monitoração do disco | Disco e espaço do banco monitorados, com alerta a 80% de uso (na AL_XAVIER, o disco cheio já derrubou o Docker em 2026-10-25). | Deveria |
| RO-09 | Log da implantação | O log da implantação automática fica em `_implantacao/implantacao-AAAA-MM.log` (pasta fora do git, na raiz). Para desligar: `powershell -ExecutionPolicy Bypass -File scripts\homologacao\remover-tarefa.ps1`, que não mexe na pilha; para religar, `instalar-tarefa.ps1`. | Deve |
