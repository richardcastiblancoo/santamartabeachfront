// Extraído de php/reserva-apartamento/reservar.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
const T = (k) => window.ReservaI18n ? ReservaI18n.t(k) : k;
const INPUT_CLS = window.__RESERVAR__.inputCls;

// Valida los campos obligatorios visibles de un paso antes de avanzar
function validStep(n) {
    const fields = document.querySelectorAll('#step' + n + ' input, #step' + n + ' select, #step' + n + ' textarea');
    for (const el of fields) {
        if (el.offsetParent !== null && !el.checkValidity()) {
            el.reportValidity();
            el.focus();
            return false;
        }
    }
    return true;
}

function nextStep(step) {
    const current = Number(document.querySelector('.tab-content.active').id.replace('step', ''));
    if (step > current && !validStep(current)) return;
    window.scrollTo({ top: 0, behavior: 'smooth' });
    document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
    document.getElementById('step' + step).classList.add('active');
    for (let i = 1; i <= 3; i++) {
        const label = document.getElementById('step' + i + '-label');
        label.classList.toggle('step-active', i <= step);
        label.classList.toggle('step-inactive', i > step);
    }
}

function addHuesped() {
    const container = document.getElementById('huespedes-container');
    const newRow = document.createElement('div');
    newRow.className = 'flex gap-3';
    newRow.innerHTML = `
        <input type="text" name="huespedes[]" maxlength="80" aria-label="${T('placeholder_guest')}" class="${INPUT_CLS}" data-ph="placeholder_guest" placeholder="${T('placeholder_guest')}">
        <button type="button" data-action="removeParent" class="size-14 flex-none rounded-2xl border border-red-500/40 bg-red-500/10 text-red-400 hover:bg-red-500/20 flex items-center justify-center transition-colors">
            <span class="material-symbols-outlined" aria-hidden="true">delete</span><span class="sr-only">Quitar</span>
        </button>`;
    container.appendChild(newRow);
    newRow.querySelector('input').focus();
}

// Muestra los detalles del banco solo con transferencia (y los vuelve obligatorios)
function toggleBankInput() {
    const box = document.getElementById('bank-input-container');
    const transfer = document.querySelector('input[name="metodo_pago"][value="transferencia"]').checked;
    box.classList.toggle('hidden', !transfer);
    box.querySelectorAll('[data-req-transfer]').forEach(el => {
        el.required = transfer;
        if (!transfer) el.value = '';
    });
}
document.querySelectorAll('input[name="metodo_pago"]').forEach(r => r.addEventListener('change', toggleBankInput));

function updateFileList(input) {
    const list = document.getElementById('file-list');
    const label = document.getElementById('file-label');
    list.textContent = '';
    if (input.files.length > 0) {
        label.textContent = input.files.length + ' ' + T('files_selected');
        Array.from(input.files).forEach(f => {
            const d = document.createElement('div');
            d.textContent = '• ' + f.name;
            list.appendChild(d);
        });
    } else {
        label.textContent = T('file_upload_text');
    }
}

// Al cambiar de idioma, refrescar el texto de archivos seleccionados
document.addEventListener('reserva:lang', () => {
    const input = document.querySelector('input[name="documento_id[]"]');
    if (input) updateFileList(input);
});


// Antes de enviar: el captcha de Cloudflare ("no soy robot") debe estar resuelto
document.getElementById('reservaForm').addEventListener('submit', (e) => {
    const widget = document.querySelector('#reservaForm .cf-turnstile');
    if (!widget) return;
    const token = document.querySelector('#reservaForm [name="cf-turnstile-response"]');
    const error = document.getElementById('captcha-error');
    if (!token || token.value === '') {
        e.preventDefault();
        error.classList.remove('hidden');
        widget.scrollIntoView({ behavior: 'smooth', block: 'center' });
    } else {
        error.classList.add('hidden');
    }
});
