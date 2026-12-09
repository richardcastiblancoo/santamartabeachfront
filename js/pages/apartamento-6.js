// Extraído de php/reserva-apartamento/apartamento.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
const yearElement = document.getElementById('current-year');
const currentYear = new Date().getFullYear();
yearElement.textContent = currentYear;
yearElement.setAttribute('datetime', currentYear);

