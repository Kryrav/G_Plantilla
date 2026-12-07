// functions_login.js - VERSIÓN MEJORADA

/**
 * Arranca los formularios de login.
 *
 * Se expone como window.initLoginUI porque el mismo formulario puede
 * aparecer dos veces en el proyecto:
 *   - Página completa /login  → se inicializa al cargar.
 *   - Panel lateral incrustado sobre Inicio/Institución/Contacto
 *     → el fragmento se inserta DESPUÉS de DOMContentLoaded, por lo que
 *     hay que llamarla de nuevo tras inyectarlo.
 *
 * Es idempotente: usa onclick (no addEventListener) y permite que el
 * flip se reinicie en cada llamada.
 */
function initLoginUI() {

$('.login-content [data-toggle="flip"]').click(function() {
    $('.login-box').toggleClass('flipped');
    return false;
});

const divLoading = document.querySelector("#divLoading");

    // Helper para peticiones fetch con estado de botón premium
    function setBtnLoading(btn, loading){
        if(!btn) return;
        if(loading){
            btn.classList.add('is-loading');
            btn.setAttribute('disabled','disabled');
            btn.dataset.origHtml = btn.innerHTML;
            // cambia icono a spinner — el CSS hace ::before animado si mantiene i
            const icon = btn.querySelector('i');
            if(icon){ icon.className = 'fas fa-spinner fa-spin'; }
        } else {
            btn.classList.remove('is-loading');
            btn.removeAttribute('disabled');
            if(btn.dataset.origHtml){ btn.innerHTML = btn.dataset.origHtml; delete btn.dataset.origHtml; }
        }
    }
    async function sendFormData(url, formData, btn) {
        try {
            if(btn) setBtnLoading(btn,true);
            else divLoading.style.display = "flex";
            const response = await fetch(url, {
                method: 'POST',
                body: formData
            });
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error en la petición:', error);
            swal("Error", "Error en el proceso. Intente nuevamente.", "error");
            return null;
        } finally {
            if(btn) setBtnLoading(btn,false);
            else divLoading.style.display = "none";
        }
    }

    // --- Formulario de Login ---
    const formLogin = document.querySelector("#formLogin");
    if (formLogin) {
            formLogin.onsubmit = async function(e) {
            e.preventDefault();

            let strEmail = document.querySelector('#txtEmail').value;
            let strPassword = document.querySelector('#txtPassword').value;

            // NOTA v2.0: eliminados console.log de credenciales — quedaban
            // visibles en DevTools de cualquier usuario (hallazgo C3).

            if(strEmail == "" || strPassword == "") {
                swal("Por favor", "Escribe usuario y contraseña.", "error");
                return false;
            }

            const btn = e.target.querySelector('button[type="submit"]');
            const formData = new FormData(formLogin);
            const result = await sendFormData(base_url + '/Login/loginUser', formData, btn);

            if (result && result.status) {
                window.location = base_url + '/dashboard';
            } else if (result) {
                swal("Atención", result.msg, "error");
                document.querySelector('#txtPassword').value = "";
            }
        };
    }

    // --- Formulario de Reset de Contraseña ---
    const formResetPass = document.querySelector("#formRecetPass");
    if (formResetPass) {
        formResetPass.onsubmit = async function(e) {
            e.preventDefault();

            const txtEmailReset = document.querySelector('#txtEmailReset').value.trim();
            if (!txtEmailReset) {
                swal("Por favor", "Escribe tu correo electrónico.", "error");
                return;
            }

            const btn = e.target.querySelector('button[type="submit"]');
            const formData = new FormData(formResetPass);
            const result = await sendFormData(base_url + '/Login/resetPass', formData, btn);

            if (result && result.status) {
                swal({
                    title: "",
                    text: result.msg,
                    type: "success",
                    confirmButtonText: "Aceptar",
                    closeOnConfirm: false,
                }, function() {
                    window.location = base_url;
                });
            } else if (result) {
                swal("Atención", result.msg, "error");
            }
        };
    }

    // --- Formulario de Cambiar Contraseña ---
    const formCambiarPass = document.querySelector("#formCambiarPass");
    if (formCambiarPass) {
        formCambiarPass.onsubmit = async function(e) {
            e.preventDefault();

            const txtPassword = document.querySelector('#txtPassword').value;
            const txtPasswordConfirm = document.querySelector('#txtPasswordConfirm').value;

            if (!txtPassword || !txtPasswordConfirm) {
                swal("Por favor", "Escribe la nueva contraseña.", "error");
                return;
            }

            // Alineado con servidor: mínimo 6 caracteres (antes 5 aquí, 6 allá)
            if (txtPassword.length < 6) {
                swal("Atención", "La contraseña debe tener un mínimo de 6 caracteres.", "info");
                return;
            }

            if (txtPassword !== txtPasswordConfirm) {
                swal("Atención", "Las contraseñas no son iguales.", "error");
                return;
            }

            const btn = e.target.querySelector('button[type="submit"]');
            const formData = new FormData(formCambiarPass);
            const result = await sendFormData(base_url + '/Login/setPassword', formData, btn);

            if (result && result.status) {
                swal({
                    title: "",
                    text: result.msg,
                    type: "success",
                    confirmButtonText: "Iniciar sesión",
                    closeOnConfirm: false,
                }, function() {
                    window.location = base_url + '/login';
                });
            } else if (result) {
                swal("Atención", result.msg, "error");
            }
        };
    }

}

// Arranque automático: cubre el modo página completa y, si el script se
// cargó tarde, el fragmento que ya estuviera en el DOM.
window.initLoginUI = initLoginUI;
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLoginUI, false);
} else {
    initLoginUI();
}