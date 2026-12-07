/* ========================================================================
 * funciones_cobro.js — Helper reutilizable "Recibido + Cambio"
 * Componente usado por Ventas (cobro) y Pedidos (abono) para NO duplicar
 * la lógica de cálculo del cambio (recibido - base) y su estilo de error.
 * El campo "Recibido" queda centralizado aquí: SOLO caracteres numéricos
 * (sin botones de incremento), obligatorio y SIN rellenado automático;
 * el monto lo escribe el usuario.
 * Uso:
 *   var cobro = CobroHelper.crear({
 *     recibidoSel: '#montoRecibido',   // selector del input "Recibido"
 *     cambioSel:   '#lblCambio',        // selector del texto del cambio
 *     getBase:     function () { return totalActual; } // monto aplicado
 *   });
 *   cobro.recalcular();   // recalcula el cambio en cualquier momento
 *   cobro.valido();       // true si el campo Recibido cumple la validación
 * ======================================================================== */
var CobroHelper = (function () {
  'use strict';

  function fmtBs(n) {
    return 'Bs ' + (Number(n) || 0).toFixed(2);
  }

  // Solo dígitos y UN separador decimal en punto (.). Nada más.
  // Solo se normaliza la coma decimal; no se eliminan caracteres ambiguos.
  function crear(opts) {
    opts = opts || {};
    var $rec = $(opts.recibidoSel || '#montoRecibido');
    var $lbl = $(opts.cambioSel || '#lblCambio');
    var getBase = opts.getBase || function () { return 0; };

    // Recibido: campo de texto con solo caracteres numéricos y obligatorio.
    $rec.attr({
      type: 'text',
      inputmode: 'decimal',
      pattern: '\\d*(\\.\\d{1,2})?',
      required: 'required'
    });

    function recalcular() {
      var base = Number(getBase()) || 0;
      var rec = Number($rec.val()) || 0;
      var efectivo = !opts.esEfectivo || opts.esEfectivo();
      var cambio = efectivo ? Math.max(0, rec - base) : 0;
      var valido = Number.isFinite(rec) && rec >= base - 0.001 && (efectivo || Math.abs(rec-base)<0.001);
      if ($rec[0]) $rec[0].setCustomValidity(valido ? '' : (efectivo ? 'El recibido debe cubrir el total.' : 'El pago electrónico debe coincidir con el total.'));
      $lbl.text(fmtBs(cambio))
         .toggleClass('text-danger', rec > 0 && rec < base - 0.001);
      return cambio;
    }

    $rec.on('input', function () {
      var value=String($rec.val());
      if (/^\d+,\d{0,2}$/.test(value)) $rec.val(value.replace(',', '.'));
      recalcular();
    });
    return {
      recalcular: recalcular,
      valido: function () { return $rec[0] ? $rec[0].checkValidity() : true; }
    };
  }

  return { crear: crear };
})();