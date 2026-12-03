async function render() {
        const result = await cargarEntregas("available");
        const list = result.items || [];
        document.querySelector("#orders").innerHTML =
          list.length
            ? list
                .map(
                  (p) =>
                    `<article class="card order">
                      <div class="order-head">
                        <div class="order-main">
                          <p class="name">${p.cliente_nombre} ${p.cliente_apellido}</p>
                          <p class="muted">Pedido #${p.id_pedido}</p>
                        </div>
                        <div class="earn"><strong>${fmt(p.total)}</strong></div>
                      </div>
                      <div class="route"><svg class="lucide-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg> Recoger: ${p.negocio_nombre}<br><svg class="lucide-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 22V4"/><path d="M4 4c4-3 8 3 12 0v12c-4 3-8-3-12 0"/></svg> Entregar: ${p.direccion_entrega}</div>
                      ${
                        p.pedido_estado === "Preparado"
                          ? `<div style="background:#ecfdf5;border:1px solid #a7f3d0;color:#047857;padding:6px 10px;border-radius:8px;font-size:12px;font-weight:800;margin:8px 0">
                              <svg class="lucide-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 13a4 4 0 0 1 .8-7.9A5 5 0 0 1 16 6a4 4 0 1 1 2 7"/><path d="M6 13v6a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2v-6"/><path d="M6 17h12"/></svg> ¡Plato PREPARADO y listo para recoger!
                             </div>`
                          : p.tiempo_preparacion
                            ? `<div style="background:#fff7ed;border:1px solid #fed7aa;color:#c2410c;padding:6px 10px;border-radius:8px;font-size:12px;font-weight:800;margin:8px 0">
                                <svg class="lucide-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2"/><path d="M5 3 3 5"/><path d="m19 3 2 2"/><path d="M12 5V3"/></svg> Tiempo prep: ~${p.minutos_restantes !== null && p.minutos_restantes > 0 ? p.minutos_restantes + " min restantes" : p.tiempo_preparacion + " min"}
                               </div>`
                            : ""
                      }
                      <div class="actions">
                        <button class="btn-green"  onclick="accept('${p.id_entrega}')">
                          Aceptar pedido
                        </button>
                      </div>
                    </article>`,
                )
                .join("")
            : `<div class="card" style="padding:32px;text-align:center;color:#9ca3af;font-size:13px">No hay pedidos disponibles ahora</div>`;
      }
      async function accept(id) {
        try {
          await actualizarEntrega("accept", id);
          window.location.href = "activos.html";
        } catch (error) {
          alert(error.message);
        }
      }
      render();
      initChat();
