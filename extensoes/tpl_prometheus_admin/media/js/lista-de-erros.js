/**
 * Lista de erros com "→ Ir" (ADR 0016). Quando o formulário é recusado, a mensagem de erro passa a listar cada campo
 * com problema, pelo rótulo e pelo motivo, com o botão que leva ao campo e põe o foco nele:
 * - recusa no navegador (validate.js do núcleo): os campos marcados como inválidos;
 * - recusa do servidor: cada mensagem que cita o rótulo de um campo do formulário ganha o botão, e o campo fica com a
 *   borda de erro.
 */
(() => {
  'use strict';

  const { texto, rotuloDo, botaoIr } = window.PrometheusTelas;
  const CONTROLES = 'input:not([type=hidden]), select, textarea';

  const formulario = () => document.querySelector('form.form-validate');

  const motivoDo = (campo) => {
    const rotulo = document.getElementById(`${campo.id}-lbl`);
    const mensagem = rotulo ? rotulo.querySelector('.form-control-feedback') : null;

    return mensagem ? mensagem.textContent.trim() : '';
  };

  const listarInvalidos = (alerta, form) => {
    const vistos = new Set();
    const invalidos = [...form.querySelectorAll(CONTROLES)].filter((campo) => {
      const invalido = campo.getAttribute('aria-invalid') === 'true' && !vistos.has(campo.name);
      vistos.add(campo.name);

      return invalido;
    });

    if (!invalidos.length || alerta.querySelector('[data-prometheus-erros]')) {
      return;
    }

    const titulo = document.createElement('p');
    titulo.textContent = texto('TPL_PROMETHEUS_ADMIN_ERROS_CAMPOS').replace('%s', String(invalidos.length));
    const lista = document.createElement('ul');
    lista.setAttribute('data-prometheus-erros', '');
    invalidos.forEach((campo) => {
      const item = document.createElement('li');
      const rotulo = rotuloDo(campo);
      const motivo = motivoDo(campo);
      item.append(motivo ? `${rotulo}: ${motivo}` : rotulo, ' ', botaoIr(campo, rotulo));
      lista.append(item);
    });
    (alerta.querySelector('.alert-wrapper') || alerta).append(titulo, lista);
  };

  /** Liga cada mensagem do servidor ao campo cujo rótulo (o mais longo que couber) ela cita. */
  const ligarMensagens = (alerta, form) => {
    const campos = [...form.querySelectorAll(CONTROLES)]
      .map((campo) => ({ campo, rotulo: rotuloDo(campo) }))
      .filter((item) => item.rotulo.length > 1)
      .sort((a, b) => b.rotulo.length - a.rotulo.length);

    // A mensagem com lista (os valores atuais da recusa por falta de posse, as dependências) cita rótulos sem que o
    // campo tenha erro: fica sem o botão.
    alerta.querySelectorAll('.alert-message').forEach((mensagem) => {
      if (mensagem.querySelector('[data-prometheus-ir], ul')) {
        return;
      }

      const achado = campos.find((item) => mensagem.textContent.includes(item.rotulo));

      if (achado) {
        achado.campo.classList.add('invalid');
        achado.campo.setAttribute('aria-invalid', 'true');
        mensagem.append(' ', botaoIr(achado.campo, achado.rotulo));
      }
    });
  };

  const tratar = (alerta) => {
    const form = formulario();
    const tipo = alerta.getAttribute('type');

    if (!form || (tipo !== 'danger' && tipo !== 'warning')) {
      return;
    }

    ligarMensagens(alerta, form);
    listarInvalidos(alerta, form);
  };

  const iniciar = () => {
    const area = document.getElementById('system-message-container');

    if (!area) {
      return;
    }

    area.querySelectorAll('joomla-alert').forEach(tratar);
    new MutationObserver((mudancas) => mudancas.forEach((mudanca) => mudanca.addedNodes.forEach((no) => {
      if (no.nodeName === 'JOOMLA-ALERT') {
        tratar(no);
      }
    }))).observe(area, { childList: true });
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
  } else {
    iniciar();
  }
})();
