/* ============================================================================
 * Configuración del Sistema —Institución
 * PATRÓN OBLIGATORIO del proyecto: SweetAlert v1 (NO usar Swal.fire, v2 no
 * está cargada). swal() retorna undefined, por eso la recarga se agenda con
 * setTimeout() y nunca encadenando .then() sobre swal().
 * ==========================================================================*/
var divLoading = null;
function showLoading(on) {
  if (!divLoading) divLoading = document.querySelector("#divLoading");
  if (divLoading) divLoading.style.display = on ? "flex" : "none";
}

document.addEventListener('DOMContentLoaded', function () {
  // El id del form cambió al crear la vista de Configuración (#formInstitucion).
  // Se aceptan ambos para que el JS no quede silenciosamente sin efecto si una
  // de las dos vistas se despliega antes que la otra: antes, un id distinto
  // hacía que querySelector devolviera null y el return de la línea siguiente
  // dejara el formulario sin submit, sin error visible en consola.
  const form = document.querySelector("#formInstitucion, #formConfig");
  if (!form) return;

  form.onsubmit = async function (e) {
    e.preventDefault();
    const btn = form.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;
    showLoading(true);

    try {
      const res = await fetch(base_url + "/Configuracion/setInstitucion", {
        method: "POST",
        body: new FormData(form)
      });
      const data = await res.json();

      if (!res.ok) throw data;
      if (!data.status) {
        swal("Atención", data.msg || "No fue posible guardar la configuración.", "error");
        return;
      }
      swal("Institución", data.msg, "success");
      setTimeout(function () { window.location.reload(); }, 1200);
    } catch (err) {
      // console.error ANTES del alert: sin esto un fallo de JS se reportaba
      // como "error de comunicación" y escondía la causa real.
      console.error("[Configuracion] setInstitucion:", err);
      swal("Atención", err.msg || "Sin comunicación con el servidor.", "error");
    } finally {
      showLoading(false);
      if (btn) btn.disabled = false;
    }
  };
});
