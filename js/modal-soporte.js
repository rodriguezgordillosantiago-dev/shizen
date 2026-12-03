(function () {
  var modal = document.getElementById('modal-soporte');
  var form = document.getElementById('form-soporte');
  if (!modal || !form) return;

  var errorEnvio = document.getElementById('e-envio');
  var ayuda = {
    injusto: 'Explícanos por qué crees que fue un error y qué pasó antes de la suspensión.',
    apelar: 'Cuéntanos por qué deberíamos revisar la decisión.',
    pregunta: 'Escribe tu pregunta sobre tu caso.',
    otro: 'Describe qué ocurrió y qué necesitas de nosotros.'
  };

  function marcar(idCampo, idError, texto) {
    var campo = document.getElementById(idCampo);
    var error = document.getElementById(idError);
    campo.closest('.campo').classList.toggle('invalido', !!texto);
    error.textContent = texto || '';
    campo.setAttribute('aria-invalid', texto ? 'true' : 'false');
    return !texto;
  }

  function validar() {
    var ok = true;
    ok = marcar('f-tipo', 'e-tipo', document.getElementById('f-tipo').value ? '' : 'Elige una opción.') && ok;
    ok = marcar('f-correo', 'e-correo', /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(document.getElementById('f-correo').value.trim()) ? '' : 'Escribe un correo válido.') && ok;
    ok = marcar('f-msg', 'e-msg', document.getElementById('f-msg').value.trim().length >= 20 ? '' : 'Cuéntanos un poco más (mínimo 20 caracteres).') && ok;
    return ok;
  }

  function limpiar() {
    ['tipo', 'correo', 'msg'].forEach(function (campo) {
      marcar('f-' + campo, 'e-' + campo, '');
    });
    errorEnvio.hidden = true;
    errorEnvio.textContent = '';
  }

  document.addEventListener('click', function (evento) {
    if (!(evento.target instanceof Element)) return;
    var enlace = evento.target.closest('a[href="#soporte"], a[href="#apelar"]');
    if (!enlace) return;

    evento.preventDefault();
    form.reset();
    limpiar();
    document.getElementById('f-tipo').value = enlace.getAttribute('href') === '#apelar' ? 'apelar' : '';
    document.getElementById('f-tipo').dispatchEvent(new Event('change'));
    document.getElementById('contador').textContent = '0/1000';
    modal.showModal();
  });

  modal.addEventListener('click', function (evento) {
    if (evento.target === modal || (evento.target instanceof Element && evento.target.closest('[data-cerrar]'))) {
      modal.close();
    }
  });

  document.getElementById('f-tipo').addEventListener('change', function () {
    document.getElementById('f-msg').placeholder = ayuda[this.value] || ayuda.otro;
  });

  document.getElementById('f-msg').addEventListener('input', function () {
    document.getElementById('contador').textContent = this.value.length + '/1000';
  });

  form.addEventListener('submit', async function (evento) {
    evento.preventDefault();
    if (!validar()) {
      var campoInvalido = form.querySelector('.invalido input, .invalido select, .invalido textarea');
      if (campoInvalido) campoInvalido.focus();
      return;
    }

    var enviar = document.getElementById('enviar');
    enviar.disabled = true;
    errorEnvio.hidden = true;
    var result;
    try {
      var datos = new FormData(form);
      datos.set('action', 'crear_ticket_baneo');
      var response = await fetch(form.getAttribute('action'), {
        method: 'POST',
        body: datos,
        credentials: 'same-origin',
        headers: { Accept: 'application/json' }
      });
      result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.error || 'No se pudo crear el ticket.');
      }
    } catch (error) {
      errorEnvio.textContent = error.message || 'No se pudo crear el ticket. Inténtalo de nuevo.';
      errorEnvio.hidden = false;
      return;
    } finally {
      enviar.disabled = false;
    }

    modal.close();
    form.reset();
    limpiar();
    if (window.Swal && typeof window.Swal.fire === 'function') {
      await window.Swal.fire({
        icon: 'success',
        title: 'Ticket creado',
        text: result.mensaje || 'Tu solicitud fue enviada a soporte.',
        showConfirmButton: false,
        timer: 2500,
        timerProgressBar: true
      });
    } else {
      window.alert(result.mensaje || 'Tu solicitud fue enviada a soporte.');
    }
  });
})();
