/**
 * Pedidos da sessão ao servidor (com_ajax do plg_user_prometheussenha, opção prometheus.sessao), usados pelo sessao.js:
 * a consulta dos prazos, a renovação ("Continuar conectado") e o aviso de uso. Interpreta a resposta (recusa, falha
 * relatada pelo plugin, sessão encerrada), guarda os prazos que o servidor decide no estado de quem conta e os publica
 * para as outras abas da mesma pessoa pelo localStorage (só o último uso e o limite do dia). A falha relatada aparece
 * na tela pelo sessao-aviso.js.
 */
window.PrometheusSessaoPedidos = (opcoes, estado) => {
  'use strict';

  const chave = `prometheus.sessao.${opcoes.usuario}`;
  let alertaDeErro = null;

  const publicar = (prazos) => {
    try {
      localStorage.setItem(chave, JSON.stringify({ ultimoUso: prazos.ultimoUso, fimDoDia: prazos.fimDoDia }));
    } catch (erro) {
      // Sem localStorage, cada aba segue o servidor quando pergunta.
    }
  };

  const irParaEntrada = () => {
    window.location.href = opcoes.entrada;
  };

  /** Mostra a falha no lugar do aviso, trocando a anterior. */
  const erro = (texto) => {
    const Aviso = window.PrometheusSessaoAviso;
    alertaDeErro = Aviso.erro(Aviso.lugar(), texto, alertaDeErro);
  };

  // O com_ajax (format=json) responde success false a quem não é mais usuário, mas também a uma falha fora do plugin:
  // só a segunda recusa seguida, numa nova consulta, leva à entrada. A falha que o plugin relata (`erro`: token
  // recusado, erro interno) aparece na tela; erro passageiro (5xx, resposta estranha, sem rede) mantém a contagem e a
  // aba pergunta de novo. Devolve os prazos, ou null; os da consulta de confirmação levam `confirmacao`, porque a
  // tarefa original falhou. Com `silencioso` (o aviso automático de uso), a falha do plugin não vira alerta na tela.
  const pedir = (tarefa, corpo, confirmando = false, silencioso = false) => fetch(`${opcoes.pedido}&tarefa=${tarefa}`, {
    method: corpo ? 'POST' : 'GET', body: corpo, credentials: 'same-origin', headers: { Accept: 'application/json' },
  }).then((resposta) => {
    if (resposta.status === 401 || resposta.status === 403) {
      irParaEntrada();

      return null;
    }

    return resposta.ok ? resposta.json() : null;
  }).then((json) => {
    if (json && json.success === false) {
      if (confirmando) {
        irParaEntrada();

        return null;
      }

      return pedir('prazos', undefined, true, silencioso).then((prazos) => (prazos && { ...prazos, confirmacao: true }));
    }

    const prazos = json && json.success && Array.isArray(json.data) ? json.data[0] : null;

    if (prazos && prazos.erro) {
      if (!silencioso) {
        erro(prazos.erro);
      }

      return null;
    }

    if (prazos && prazos.encerrada) {
      irParaEntrada();

      return null;
    }

    if (prazos) {
      // O servidor decide: o último uso dele vale mesmo se for anterior ao que esta aba tinha.
      estado.ultimoUso = prazos.ultimoUso;
      estado.fimDoDia = prazos.fimDoDia;
      publicar(prazos);

      if (alertaDeErro) {
        alertaDeErro.remove();
        alertaDeErro = null;
      }
    }

    return prazos;
  }).catch(() => null);

  return { chave, publicar, pedir, erro };
};
