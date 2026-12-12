// Extraído de auth/login.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
function toggleLangHeaderDesktop(e) {
    e.stopPropagation();
    document.getElementById('langMenuDesktop').classList.toggle('hidden');
}

function toggleLangHeaderMobile(e) {
    e.stopPropagation();
    document.getElementById('langMenuMobileHeader').classList.toggle('hidden');
}

function selectLanguage(lang) {
    document.getElementById('langMenuDesktop')?.classList.add('hidden');
    document.getElementById('langMenuMobileHeader')?.classList.add('hidden');
    if (typeof changeLanguage === 'function') {
        changeLanguage(lang);
    }
}
window.addEventListener('click', () => {
    document.getElementById('langMenuDesktop')?.classList.add('hidden');
    document.getElementById('langMenuMobileHeader')?.classList.add('hidden');
});

function togglePassword() {
    const passwordInput = document.getElementById('passwordInput');
    const passwordIcon = document.getElementById('passwordIcon');
    const show = passwordInput.type === 'password';
    passwordInput.type = show ? 'text' : 'password';
    passwordIcon.textContent = show ? 'visibility_off' : 'visibility';
    passwordIcon.parentElement.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
}

