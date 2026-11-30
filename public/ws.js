(() => {
  const configEl = document.getElementById('appConfig');
  if (!configEl) return;

  const wsUrl = configEl.dataset.wsUrl || 'ws://localhost:8080/notificaciones';
  const usuarioNombre = configEl.dataset.usuarioNombre || 'Usuario';

  const estadoWsEl = document.getElementById('estadoWs');
  const formEnvio = document.getElementById('formNotificacion');
  const selectTipo = document.getElementById('tipoNotificacion');
  const inputMensaje = document.getElementById('textoNotificacion');
  const inputExtra = document.getElementById('datosExtra');
  const contenedorFeed = document.getElementById('listaNotificaciones');
  const contadorNoLeidas = document.getElementById('contadorNoLeidas');
  const filtroTipo = document.getElementById('filtroTipo');
  const btnTema = document.getElementById('btnTema');

  let notificacionesCache = [];
  let socket = null;
  let reconexionTimer = null;

  function escaparHtml(texto) {
    const div = document.createElement('div');
    div.textContent = String(texto ?? '');
    return div.innerHTML;
  }

  function actualizarEstadoWs(conectado, texto) {
    if (!estadoWsEl) return;
    estadoWsEl.textContent = texto;
    estadoWsEl.className = conectado
      ? 'badge rounded-pill text-bg-success estado-badge'
      : 'badge rounded-pill text-bg-secondary estado-badge';
  }

  function etiquetaTipo(tipo) {
    const mapa = {
      mensaje: 'Pedido / Mensaje',
      mencion: 'Mención',
      archivo: 'Comprobante / Archivo',
      sistema: 'Alerta / Sistema',
    };
    return mapa[tipo] || 'Aviso';
  }

  function badgeColorTipo(tipo) {
    const mapa = {
      mensaje: 'primary',
      mencion: 'purple',
      archivo: 'success',
      sistema: 'warning',
    };
    return mapa[tipo] || 'secondary';
  }

  function actualizarContador() {
    if (!contadorNoLeidas) return;
    const noLeidas = notificacionesCache.filter((n) => Number(n.leida) === 0).length;
    contadorNoLeidas.textContent = String(noLeidas);
  }

  function renderizarNotificaciones() {
    if (!contenedorFeed) return;
    const tipoSeleccionado = filtroTipo ? filtroTipo.value : 'todos';

    const filtradas = notificacionesCache.filter((item) => {
      if (tipoSeleccionado === 'todos') return true;
      return item.tipo === tipoSeleccionado;
    });

    actualizarContador();

    if (filtradas.length === 0) {
      contenedorFeed.innerHTML =
        '<div class="text-center text-body-secondary py-4">No hay notificaciones para mostrar.</div>';
      return;
    }

    contenedorFeed.innerHTML = filtradas
      .map((item) => {
        const tipoSafe = escaparHtml(item.tipo || 'mensaje');
        const remitenteSafe = escaparHtml(item.remitente || 'Usuario');
        const mensajeSafe = escaparHtml(item.mensaje || '');
        const extraHtml = item.datos_extra
          ? `<div class="small text-body-secondary mt-1">Detalle: ${escaparHtml(item.datos_extra)}</div>`
          : '';
        const fechaSafe = escaparHtml(item.fecha || '');
        const leida = Number(item.leida) === 1;

        return `
          <div class="card notif-card notif-tipo-${tipoSafe} mb-2 ${leida ? 'opacity-75' : ''}" data-id="${Number(item.id || 0)}">
            <div class="card-body py-2 px-3">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <div class="d-flex align-items-center gap-2">
                  <span class="badge text-bg-${badgeColorTipo(tipoSafe)}">${escaparHtml(etiquetaTipo(tipoSafe))}</span>
                  <strong class="small">${remitenteSafe}</strong>
                </div>
                <small class="text-body-secondary">${fechaSafe}</small>
              </div>
              <div class="mb-0">${mensajeSafe}</div>
              ${extraHtml}
            </div>
          </div>
        `;
      })
      .join('');
  }

  function agregarNotificacionLocal(notif, alInicio = true) {
    if (!notif || !notif.mensaje) return;
    if (notif.id && notificacionesCache.some((n) => Number(n.id) === Number(notif.id))) {
      return;
    }
    if (alInicio) {
      notificacionesCache.unshift(notif);
    } else {
      notificacionesCache.push(notif);
    }
    renderizarNotificaciones();
  }

  async function cargarHistorial() {
    try {
      const resp = await fetch('../mensajes/listar.php', { cache: 'no-store' });
      if (!resp.ok) return;
      const data = await resp.json();
      if (data.ok && Array.isArray(data.notificaciones)) {
        notificacionesCache = data.notificaciones;
        renderizarNotificaciones();
      }
    } catch (err) {
      console.error('Error al cargar historial:', err);
    }
  }

  function conectarWebSocket() {
    clearTimeout(reconexionTimer);
    actualizarEstadoWs(false, 'Conectando...');

    try {
      socket = new WebSocket(wsUrl);
    } catch (err) {
      actualizarEstadoWs(false, 'Sin conexión WS');
      reconexionTimer = setTimeout(conectarWebSocket, 3000);
      return;
    }

    socket.addEventListener('open', () => {
      actualizarEstadoWs(true, 'WebSocket conectado');
    });

    socket.addEventListener('message', (event) => {
      try {
        const payload = JSON.parse(event.data);
        if (payload.error) {
          console.warn('WS aviso:', payload.error);
          return;
        }
        agregarNotificacionLocal(
          {
            id: payload.id || null,
            tipo: payload.tipo || 'mensaje',
            mensaje: payload.mensaje || '',
            remitente: payload.remitente || 'Operador Libreria Nexo',
            datos_extra: payload.datos_extra || null,
            leida: 0,
            fecha: payload.fecha || new Date().toLocaleTimeString(),
          },
          true
        );
      } catch (err) {
        console.error('Mensaje WS no válido:', err);
      }
    });

    socket.addEventListener('close', () => {
      actualizarEstadoWs(false, 'Reconectando...');
      reconexionTimer = setTimeout(conectarWebSocket, 3000);
    });

    socket.addEventListener('error', () => {
      actualizarEstadoWs(false, 'Error de conexión');
    });
  }

  if (formEnvio) {
    formEnvio.addEventListener('submit', async (e) => {
      e.preventDefault();

      const tipo = selectTipo ? selectTipo.value : 'mensaje';
      const mensaje = inputMensaje ? inputMensaje.value.trim() : '';
      const datosExtra = inputExtra ? inputExtra.value.trim() : '';

      if (!mensaje) {
        inputMensaje?.focus();
        return;
      }

      try {
        const resp = await fetch('../mensajes/enviar.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            tipo,
            mensaje,
            datos_extra: datosExtra || null,
          }),
        });

        const data = await resp.json();
        if (!resp.ok || !data.ok) {
          alert(data.error || 'No se pudo enviar la notificación.');
          return;
        }

        const notifGuardada = data.notificacion || {
          id: Date.now(),
          tipo,
          mensaje,
          remitente: usuarioNombre,
          datos_extra: datosExtra || null,
          leida: 0,
          fecha: new Date().toLocaleTimeString(),
        };

        agregarNotificacionLocal(notifGuardada, true);

        if (socket && socket.readyState === WebSocket.OPEN) {
          socket.send(
            JSON.stringify({
              id: notifGuardada.id,
              tipo: notifGuardada.tipo,
              mensaje: notifGuardada.mensaje,
              remitente: notifGuardada.remitente || usuarioNombre,
              datos_extra: notifGuardada.datos_extra,
              fecha: notifGuardada.fecha,
            })
          );
        }

        if (inputMensaje) inputMensaje.value = '';
        if (inputExtra) inputExtra.value = '';
        inputMensaje?.focus();
      } catch (err) {
        console.error('Error al enviar notificación:', err);
        alert('Error de red al enviar la notificación.');
      }
    });
  }

  if (filtroTipo) {
    filtroTipo.addEventListener('change', renderizarNotificaciones);
  }

  if (btnTema) {
    btnTema.addEventListener('click', () => {
      const htmlEl = document.documentElement;
      const actual = htmlEl.getAttribute('data-bs-theme') || 'light';
      const siguiente = actual === 'light' ? 'dark' : 'light';
      htmlEl.setAttribute('data-bs-theme', siguiente);
    });
  }

  cargarHistorial().then(conectarWebSocket);
})();