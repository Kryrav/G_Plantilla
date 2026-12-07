/**
 * Panel lateral de acceso.
 *
 * En vez de duplicar el formulario dentro de cada vista pública, se pide el
 * MISMO fragmento que usa /login (login.php?embed=1) y se inserta sobre la
 * página actual. Así el markup del login existe en un único lugar.
 *
 * El enlace de acceso sigue siendo un <a href="/login"> real: si el JS no
 * carga (por ejemplo si el usuario navega con JS desactivado) el acceso
 * sigue funcionando como antes. Solo se intercepta el clic cuando el script
 * está disponible.
 */
(function () {
    "use strict";

    var MEDIA          = window.MEDIA_BASE || "";
    var URL_LOGIN      = (window.BASE_URL || "") + "/Login";
    var selectorTrigger = "[data-open-login]";
    var drawer, backdrop, elementoPrevio, cargando = false;

    /* ---------------------------------------------------------
       Utilidades
       --------------------------------------------------------- */
    function cargarScript(src) {
        return new Promise(function (resolve, reject) {
            if (document.querySelector('script[data-login-drawer="' + src + '"]')) {
                resolve();
                return;
            }
            var s = document.createElement("script");
            s.src = src;
            s.async = false;   // conserva el orden de ejecución
            s.setAttribute("data-login-drawer", src);
            s.onload = resolve;
            s.onerror = function () { reject(new Error("No se pudo cargar " + src)); };
            document.body.appendChild(s);
        });
    }

    /* El login usa SweetAlert y FontAwesome, que en las páginas públicas no
       están cargados (solo jQuery y bootstrap). Se añaden una sola vez. */
    function asegurarDependencias() {
        var tareas = [];
        if (typeof window.swal === "undefined") {
            tareas.push(cargarScript(MEDIA + "/js/plugins/sweetalert.min.js"));
        }
        if (window.initLoginUI === undefined) {
            tareas.push(cargarScript(MEDIA + "/js/functions_login.js"));
        }
        return Promise.all(tareas);
    }

    /* ---------------------------------------------------------
       Inyección del fragmento
       --------------------------------------------------------- */
    function inyectarFragmento() {
        return fetch(URL_LOGIN + "?embed=1", {
            headers: { "X-Requested-With": "XMLHttpRequest" },
            credentials: "same-origin"
        })
            .then(function (r) {
                if (!r.ok) throw new Error("HTTP " + r.status);
                return r.text();
            })
            .then(function (html) {
                var contenedor = document.createElement("div");
                contenedor.innerHTML = html;
                // backdrop y <aside> son hermanos dentro del contenedor
                backdrop = contenedor.querySelector(".login-drawer__backdrop");
                drawer   = contenedor.querySelector(".login-drawer");
                if (!drawer) throw new Error("El fragmento no trae el panel");

                document.body.appendChild(backdrop);
                document.body.appendChild(drawer);

                // aria-modal sin role="dialog" duplicado, y foco al campo usuario
                drawer.setAttribute("tabindex", "-1");
            })
            .then(asegurarDependencias)
            .then(function () {
                // functions_login.js ya está en el DOM, así que hay que
                // reiniciar los listeners sobre el fragmento recién insertado.
                if (typeof window.initLoginUI === "function") window.initLoginUI();
            });
    }

    /* ---------------------------------------------------------
       Abrir / cerrar
       --------------------------------------------------------- */
    function abrir(trigger) {
        if (cargando || (drawer && drawer.classList.contains("is-open"))) return;
        elementoPrevio = trigger || null;
        cargando = true;

        var listo = drawer ? Promise.resolve() : inyectarFragmento();

        listo
            .then(function () {
                // Forzar reflow: sin esto el navegador agrupa el estado
                // inicial y final de la transición y el panel no se anima.
                void drawer.offsetWidth;
                drawer.classList.add("is-open");
                backdrop.classList.add("is-open");
                document.body.classList.add("login-drawer-open");

                var usuario = drawer.querySelector("#txtEmail");
                if (usuario) usuario.focus();
            })
            .catch(function (err) {
                console.error("Login lateral:", err);
                // Si algo falla, se cae de vuelta a la página de login.
                window.location.href = URL_LOGIN;
            })
            .then(function () { cargando = false; });
    }

    function cerrar() {
        if (!drawer) return;
        drawer.classList.remove("is-open");
        backdrop.classList.remove("is-open");
        document.body.classList.remove("login-drawer-open");

        // Se conserva el nodo en el DOM: reabrirlo es instantáneo y evita
        // volver a pedir el fragmento. Se retira el foco del panel cerrado
        // para que el teclado no quede atrapado en un elemento invisible.
        if (elementoPrevio) elementoPrevio.focus();
    }

    function estaAbierto() {
        return !!(drawer && drawer.classList.contains("is-open"));
    }

    /* ---------------------------------------------------------
       Enlaces que abren el panel
       --------------------------------------------------------- */
    function engancharTriggers() {
        document.querySelectorAll(selectorTrigger).forEach(function (el) {
            el.addEventListener("click", function (e) {
                e.preventDefault();
                if (estaAbierto()) cerrar();
                else abrir(el);
            });
        });
    }

    function cerrarAlPulsarFuera(e) {
        if (!estaAbierto()) return;
        if (e.target.closest("[data-login-drawer-close]")) {
            e.preventDefault();
            cerrar();
        }
    }

    function cerrarConEscape(e) {
        if (e.key === "Escape" && estaAbierto()) cerrar();
    }

    /* ---------------------------------------------------------
       Arranque
       --------------------------------------------------------- */
    function init() {
        engancharTriggers();
        document.addEventListener("click", cerrarAlPulsarFuera);
        document.addEventListener("keydown", cerrarConEscape);
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init, false);
    } else {
        init();
    }

})();