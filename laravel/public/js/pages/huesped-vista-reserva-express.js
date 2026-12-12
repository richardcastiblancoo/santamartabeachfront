// Extraído de php/dashboard-huesped/vista_reserva_express.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
// CONFIGURACIÓN Y ESTADO
const basePrice = window.__RESERVA__.basePrice;
const cleaningFee = window.__RESERVA__.cleaningFee;
const bookedRanges = window.__RESERVA__.bookedRanges;
let currentStep = 1;
let guests = { adults: 1, children: 0, infants: 0 };

// FLATPICKR (se crea cuando terminan de cargar los scripts diferidos)
let fp = null;
document.addEventListener('DOMContentLoaded', () => {
fp = flatpickr("#calendar-container", {
    locale: ReservaI18n.lang === "en" ? "default" : ReservaI18n.lang,
    inline: true,
    minDate: window.__RESERVA__.hoy,
    mode: "range",
    dateFormat: "Y-m-d",
    disable: bookedRanges,
    // Marca en rojo solo los días ocupados (los pasados quedan apagados)
    onDayCreate: function(_d, _s, inst, el) {
        const ymd = inst.formatDate(el.dateObj, "Y-m-d");
        if (bookedRanges.some(r => ymd >= r.from && ymd <= r.to)) el.classList.add("is-booked");
    },
    showMonths: 1,
    animate: true,
    onChange: function(selectedDates) {
        if (selectedDates.length === 2) {
            document.getElementById('checkin').value = fp.formatDate(selectedDates[0], "Y-m-d");
            document.getElementById('checkout').value = fp.formatDate(selectedDates[1], "Y-m-d");
            calculatePrice(selectedDates[0], selectedDates[1]);
        } else {
            document.getElementById('checkin').value = "";
            document.getElementById('checkout').value = "";
            hidePrice();
        }
    }
});
});

// FUNCIONES LÓGICAS
function calculatePrice(start, end) {
    const diffTime = Math.abs(end - start);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

    if (diffDays > 0) {
        const subtotal = basePrice * diffDays;
        const total = subtotal + cleaningFee;

        // Update Hidden Input
        document.getElementById('input_total_price').value = total;

        // Update Preview Step 1
        document.getElementById('prev-base').innerText = basePrice.toLocaleString('es-CO');
        document.getElementById('prev-nights').innerText = diffDays;
        document.getElementById('prev-subtotal').innerText = subtotal.toLocaleString('es-CO');
        document.getElementById('prev-cleaning').innerText = cleaningFee.toLocaleString('es-CO');
        document.getElementById('prev-total').innerText = total.toLocaleString('es-CO');
        document.getElementById('price-preview').classList.remove('hidden');

        // Update Footer
        document.getElementById('footer-total-display').innerText = total.toLocaleString('es-CO');
        document.getElementById('footer-price').classList.remove('hidden');
        document.getElementById('footer-price').classList.add('flex');
    }
}

function hidePrice() {
    document.getElementById('price-preview').classList.add('hidden');
    document.getElementById('footer-price').classList.add('hidden');
    document.getElementById('footer-price').classList.remove('flex');
}

function updateGuest(type, delta) {
    const input = document.getElementById(type);
    let val = parseInt(input.value) + delta;
    if (val < 0) val = 0;
    if (type === 'adults' && val < 1) val = 1;
    input.value = val;
    guests[type] = val;
}

function changeStep(delta) {
    const nextStep = currentStep + delta;

    // Validaciones
    if (delta > 0) {
        if (currentStep === 1) {
            if (!document.getElementById('checkin').value || !document.getElementById('checkout').value) {
                alert(ReservaI18n.t("alert_dates"));
                return;
            }
        }
        if (currentStep === 2) {
            // Validar campos requeridos html5
            const required = document.querySelectorAll('#step-2 [required]');
            let valid = true;
            required.forEach(el => {
                if (!el.value) {
                    el.classList.add('border-red-500');
                    valid = false;
                } else {
                    el.classList.remove('border-red-500');
                }
            });
            if (!valid) {
                alert(ReservaI18n.t("alert_required"));
                return;
            }
        }
    }

    // Cambiar vista
    document.getElementById(`step-${currentStep}`).classList.add('hidden');
    document.getElementById(`step-${nextStep}`).classList.remove('hidden');

    // Actualizar indicadores
    document.querySelectorAll('.step-indicator').forEach(el => {
        const step = parseInt(el.dataset.step);
        const circle = el.querySelector('div');
        const text = el.querySelector('span');

        const OFF = ['bg-[#1b1a17]', 'border', 'border-[#2d2920]', 'text-neutral-400'];
        const ON = ['bg-gold-400', 'text-black'];
        const DONE = ['bg-gold-400/20', 'text-gold-300', 'border', 'border-gold-400/50'];
        circle.classList.remove(...OFF, ...ON, ...DONE);
        text.classList.remove('text-gold-400', 'text-gold-300', 'text-neutral-400');
        if (step === nextStep) {
            circle.classList.add(...ON);
            text.classList.add('text-gold-400');
        } else if (step < nextStep) {
            circle.classList.add(...DONE); // Completado
            text.classList.add('text-gold-300');
        } else {
            circle.classList.add(...OFF);
            text.classList.add('text-neutral-400');
        }
    });

    currentStep = nextStep;

    // Botones Footer
    document.getElementById('btn-back').classList.toggle('hidden', currentStep === 1);

    if (currentStep === 3) {
        document.getElementById('btn-next').classList.add('hidden');
        document.getElementById('btn-submit').classList.remove('hidden');
    } else {
        document.getElementById('btn-next').classList.remove('hidden');
        document.getElementById('btn-submit').classList.add('hidden');
    }
}

function addGuestField() {
    const container = document.getElementById('guests-list');
    const div = document.createElement('div');
    div.className = 'flex gap-2 animate-fade-in';
    div.innerHTML = `
        <input type="text" name="huespedes[]" maxlength="80" data-ph="placeholder_guest" placeholder="${ReservaI18n.t('placeholder_guest')}" class="flex-1 bg-[#1b1a17] border border-[#2d2920] rounded-xl p-3 text-sm focus:ring-gold-400 focus:border-gold-400 text-white placeholder:text-neutral-500">
        <button type="button" data-action="removeParent" aria-label="Quitar" class="p-3 text-red-400 hover:bg-red-500/10 rounded-xl transition-colors">
            <span class="material-symbols-outlined">delete</span>
        </button>
    `;
    container.appendChild(div);
}

// Detalles del banco solo con transferencia (y obligatorios en ese caso)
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

// Cambiar el idioma del calendario cuando cambia el idioma del panel
document.addEventListener('reserva:lang', (e) => {
    const l = e.detail.lang;
    if (fp) fp.set('locale', l === 'en' ? 'default' : l);
    const input = document.querySelector('input[name="documento_id[]"]');
    if (input && input.files.length) updateFileList(input);
});
function updateFileList(input) {
    const list = document.getElementById('file-list');
    const label = document.getElementById('file-label');
    if (input.files.length > 0) {
        label.innerText = input.files.length + " " + ReservaI18n.t("files_selected");
        list.textContent = '';
        Array.from(input.files).forEach(f => {
            const d = document.createElement('div');
            d.textContent = '• ' + f.name;
            list.appendChild(d);
        });
    } else {
        label.innerText = ReservaI18n.t("file_upload_text");
        list.innerHTML = "";
    }
}

