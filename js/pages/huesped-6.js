// Extraído de php/dashboard-huesped/huesped.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
// Funciones para la Modal de Reseña
window.prepararYAbrirModal = function(id) {
    console.log("Abriendo modal para ID:", id);
    var modal = document.getElementById('contenedorModalResena');
    var inputId = document.getElementById('modal_id_apartamento');

    if (modal && inputId) {
        inputId.value = id;
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    } else {
        console.error("No se encontró la modal.");
    }
};

window.cerrarLaModal = function() {
    var modal = document.getElementById('contenedorModalResena');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
};

window.marcarEstrellas = function(n) {
    var stars = document.querySelectorAll('.js-estrella');
    document.getElementById('input_estrellas_valor').value = n;
    stars.forEach((s, i) => {
        s.style.color = (i < n) ? '#d4af37' : '#525252';
        if (i < n) {
            s.classList.add('fill-1');
        } else {
            s.classList.remove('fill-1');
        }
    });
};

