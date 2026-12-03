(function () {
  if (document.querySelector('.shizen-report-dialog')) return;

  const scriptUrl = document.currentScript && document.currentScript.src;
  const endpoint = new URL('../php/reportar.php', scriptUrl || window.location.href).href;
  const buttonImage = new URL('../assets/shizen-chat-leaf.png', scriptUrl || window.location.href).href;
  const stylesheet = document.createElement('link');
  stylesheet.rel = 'stylesheet';
  stylesheet.href = new URL('../css/reportes.css?v=20261130-report-smiling-leaf-5', scriptUrl || window.location.href).href;
  document.head.appendChild(stylesheet);
  const targets = [
    { value: 'negocio', label: 'Restaurante' },
    { value: 'repartidor', label: 'Repartidor' },
  ];

  const widget = document.createElement('div');
  widget.className = 'shizen-report-widget';
  widget.innerHTML = `
    <button type="button" class="shizen-report-trigger ayuda" aria-haspopup="dialog" aria-controls="shizen-report-dialog" aria-label="¿Necesitas ayuda?">
      <span class="ayuda-art" aria-hidden="true"><img src="${buttonImage}" alt=""></span>
      <span class="insignia" aria-hidden="true">?</span>
      <span class="tip" aria-hidden="true">¿Necesitas ayuda?</span>
    </button>
    <dialog class="shizen-report-dialog" id="shizen-report-dialog" aria-labelledby="shizen-report-title">
      <form class="shizen-report-sheet" id="shizen-report-form">
        <header class="shizen-report-heading">
          <h2 id="shizen-report-title">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 22V4"/><path d="M4 4c5-3 9 3 16 0v12c-7 3-11-3-16 0"/></svg>
            Reportar un problema
          </h2>
          <button type="button" class="shizen-report-close" aria-label="Cerrar reporte">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"/></svg>
          </button>
        </header>
        <label class="shizen-report-field">
          Tipo de reporte
          <select name="tipo_reportado" required>
            <option value="general">Problema general (sin pedido)</option>
            ${targets.map((target) => `<option value="${target.value}">${target.label} de un pedido</option>`).join('')}
          </select>
        </label>
        <label class="shizen-report-field shizen-report-order-field" hidden>
          Número de pedido
          <input type="number" name="id_pedido" min="1" step="1" inputmode="numeric">
        </label>
        <p class="shizen-report-hint" data-report-hint>El reporte general no requiere un número de pedido.</p>
        <label class="shizen-report-field">
          Motivo
          <select name="motivo" required>
            <option value="">Selecciona un motivo</option>
            <option value="pedido">Problema con el pedido</option>
            <option value="incumplimiento">Incumplimiento</option>
            <option value="conducta">Conducta inapropiada</option>
            <option value="seguridad">Seguridad</option>
            <option value="otro">Otro</option>
          </select>
        </label>
        <label class="shizen-report-field">
          Describe lo ocurrido
          <textarea name="descripcion" rows="4" minlength="10" maxlength="1500" required placeholder="Cuéntanos qué pasó…"></textarea>
        </label>
        <p class="shizen-report-error" role="alert" aria-live="polite" hidden></p>
        <button type="submit" class="shizen-report-submit">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.536 21.686a.5.5 0 0 0 .937-.024l6.5-19a.496.496 0 0 0-.635-.635l-19 6.5a.5.5 0 0 0-.024.937l7.93 3.18a2 2 0 0 1 1.112 1.11z"/><path d="m21.854 2.147-10.94 10.939"/></svg>
          Enviar reporte
        </button>
      </form>
    </dialog>`;

  const existingHelpButton = document.querySelector('.chat-bubble');
  let trigger = widget.querySelector('.shizen-report-trigger');
  if (existingHelpButton) {
    existingHelpButton.classList.remove('chat-bubble');
    existingHelpButton.classList.add('shizen-report-trigger', 'ayuda');
    existingHelpButton.removeAttribute('onclick');
    existingHelpButton.setAttribute('aria-haspopup', 'dialog');
    existingHelpButton.setAttribute('aria-controls', 'shizen-report-dialog');
    existingHelpButton.setAttribute('aria-label', '¿Necesitas ayuda?');
    existingHelpButton.innerHTML = trigger.innerHTML;
    trigger.remove();
    trigger = existingHelpButton;
  }

  document.body.appendChild(widget);

  const dialog = widget.querySelector('dialog');
  const form = widget.querySelector('form');
  const typeSelect = form.elements.tipo_reportado;
  const orderField = widget.querySelector('.shizen-report-order-field');
  const orderInput = form.elements.id_pedido;
  const hint = widget.querySelector('[data-report-hint]');
  const errorMessage = widget.querySelector('.shizen-report-error');
  const submitButton = widget.querySelector('.shizen-report-submit');

  trigger.addEventListener('click', function () {
    form.reset();
    orderField.hidden = true;
    orderInput.required = false;
    hint.hidden = false;
    errorMessage.hidden = true;
    errorMessage.textContent = '';
    dialog.showModal();
  });

  widget.querySelector('.shizen-report-close').addEventListener('click', function () {
    dialog.close();
  });

  dialog.addEventListener('click', function (event) {
    if (event.target === dialog) dialog.close();
  });

  typeSelect.addEventListener('change', function () {
    const requiresOrder = typeSelect.value !== 'general';
    orderField.hidden = !requiresOrder;
    orderInput.required = requiresOrder;
    if (!requiresOrder) orderInput.value = '';
    hint.hidden = requiresOrder;
    errorMessage.hidden = true;
  });

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    if (!form.reportValidity()) return;

    submitButton.disabled = true;
    errorMessage.hidden = true;
    errorMessage.textContent = '';
    try {
      const tokenResponse = await fetch(endpoint + '?action=csrf', {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      const tokenResult = await tokenResponse.json();
      if (!tokenResponse.ok || !tokenResult.csrf_token) {
        throw new Error(tokenResult.error || 'No se pudo validar la sesión.');
      }

      const body = new URLSearchParams(new FormData(form));
      body.set('csrf_token', tokenResult.csrf_token);
      const response = await fetch(endpoint, {
        method: 'POST',
        body,
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.error || 'No se pudo enviar el reporte.');
      }

      dialog.close();
      form.reset();
      if (window.Swal && typeof window.Swal.fire === 'function') {
        await window.Swal.fire({
          icon: 'success',
          title: 'Reporte enviado',
          text: result.mensaje || 'Tu reporte fue enviado para revisión.',
          showConfirmButton: false,
          timer: 2500,
          timerProgressBar: true,
        });
      } else {
        window.alert(result.mensaje || 'Tu reporte fue enviado para revisión.');
      }
    } catch (error) {
      errorMessage.textContent = error.message || 'No se pudo enviar el reporte.';
      errorMessage.hidden = false;
    } finally {
      submitButton.disabled = false;
    }
  });
})();
