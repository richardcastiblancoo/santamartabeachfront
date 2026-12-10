// Extraído de php/reserva-apartamento/apartamento.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
// Traducir ya (antes del primer pintado) si el idioma elegido no es español
applyTranslations(getLang());

// --- 1. UTILIDADES Y COMPARTIR ---
function shareApartment() {
    const shareText = t('Mira este increíble apartamento en Santa Marta');
    const copyText = t('¡Enlace copiado al portapapeles!');

    if (navigator.share) {
        navigator.share({
            title: window.__APT_PAGE__.titulo,
            text: shareText,
            url: window.location.href
        }).catch(console.error);
    } else if (navigator.clipboard) {
        navigator.clipboard.writeText(window.location.href).then(() => {
            alert(copyText);
        });
    }
}

function toggleServices() {
    const extras = document.querySelectorAll('.service-item-extra');
    const btn = document.getElementById('toggle-services-btn');
    let isHidden = true;

    extras.forEach(item => {
        if (item.classList.contains('hidden')) {
            item.classList.remove('hidden');
            isHidden = false;
        } else {
            item.classList.add('hidden');
            isHidden = true;
        }
    });

    const key = isHidden ? 'Mostrar más' : 'Mostrar menos';
    btn.setAttribute('data-i18n', key);
    btn.textContent = t(key);
}

// --- 2. GALERÍA Y LIGHTBOX ---
const galleryItems = window.__APT_PAGE__.galeria;

let currentIndex = 0;

// Botón "Ver todas las fotos" dentro de la foto principal: no repetir el clic del contenedor
function openGalleryButton(event) {
    event.stopPropagation();
    openGallery();
}

function openGallery() {
    const modal = document.getElementById('gallery-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
}

function closeGallery() {
    const modal = document.getElementById('gallery-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';
}

function openLightbox(index) {
    currentIndex = index;
    updateLightboxContent();
    document.getElementById('lightbox-modal').classList.remove('hidden');
}

function updateLightboxContent() {
    const item = galleryItems[currentIndex];
    const content = document.getElementById('lightbox-content');
    if (!item) return;

    // Detener videos anteriores
    const oldVideo = content.querySelector('video');
    if (oldVideo) oldVideo.pause();

    if (item.type === 'image') {
        content.innerHTML = `<img src="${item.src}" alt="${t('Foto del apartamento')}" class="max-w-full max-h-full object-contain shadow-2xl rounded-lg">`;
    } else {
        content.innerHTML = `<video src="${item.src}" controls autoplay playsinline class="max-w-full max-h-full shadow-2xl rounded-lg"></video>`;
    }
}

function changeSlide(direction) {
    currentIndex += direction;
    if (currentIndex < 0) currentIndex = galleryItems.length - 1;
    if (currentIndex >= galleryItems.length) currentIndex = 0;
    updateLightboxContent();
}

function closeLightbox() {
    document.getElementById('lightbox-modal').classList.add('hidden');
    const content = document.getElementById('lightbox-content');
    const video = content.querySelector('video');
    if (video) video.pause();
    content.innerHTML = '';
}

// Navegación por teclado
document.addEventListener('keydown', function(e) {
    if (document.getElementById('lightbox-modal').classList.contains('hidden')) {
        if (e.key === 'Escape' && !document.getElementById('gallery-modal').classList.contains('hidden')) closeGallery();
        return;
    }
    if (e.key === 'ArrowLeft') changeSlide(-1);
    if (e.key === 'ArrowRight') changeSlide(1);
    if (e.key === 'Escape') closeLightbox();
});

// Deslizar con el dedo en el móvil para pasar de foto
(function() {
    const box = document.getElementById('lightbox-modal');
    let startX = null;
    box.addEventListener('touchstart', e => {
        startX = e.touches[0].clientX;
    }, {
        passive: true
    });
    box.addEventListener('touchend', e => {
        if (startX === null) return;
        const dx = e.changedTouches[0].clientX - startX;
        if (Math.abs(dx) > 50) changeSlide(dx < 0 ? 1 : -1);
        startX = null;
    }, {
        passive: true
    });
})();

// --- 3. LÓGICA DE RESERVA Y PRECIOS ---
const basePrice = window.__APT_PAGE__.precio;
const maxCapacity = 8;
const cleaningFee = window.__APT_PAGE__.limpieza; // App\Models\Reserva::TARIFA_LIMPIEZA

let guests = {
    adults: 1,
    children: 0,
    infants: 0,
    guideDog: false
};

let selectedDates = {
    checkin: null,
    checkout: null
};

const bookedRanges = window.__APT_PAGE__.ocupadas;

// Variable para controlar si el datepicker está abierto
let isDatePickerOpen = false;
let fp;

// Idioma del calendario de flatpickr (inglés viene incluido; el resto se descarga al usarlo)
function flatpickrLocale(lang) {
    if (lang === 'en' || typeof flatpickr === 'undefined') return Promise.resolve('default');
    if (flatpickr.l10ns && flatpickr.l10ns[lang]) return Promise.resolve(lang);
    return loadScript('https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/' + lang + '.js')
        .then(() => (flatpickr.l10ns && flatpickr.l10ns[lang]) ? lang : 'default')
        .catch(() => 'default');
}

function applyFlatpickrLocale(lang) {
    if (!fp) return;
    flatpickrLocale(lang).then(code => {
        if (lang !== getLang()) return; // el usuario ya eligió otro idioma
        const base = code === 'default' ? flatpickr.l10ns.default : flatpickr.l10ns[code];
        // La semana empieza el lunes en todos los idiomas, como el calendario de la página
        fp.set('locale', Object.assign({}, base, {
            firstDayOfWeek: 1
        }));
    });
}

function setStatus(key) {
    const el = document.getElementById('status-text');
    if (!el) return;
    el.setAttribute('data-i18n', key);
    el.textContent = t(key);
}

if (typeof flatpickr !== 'undefined') {
    fp = flatpickr("#checkin-input", {
        locale: {
            firstDayOfWeek: 1
        },
        minDate: "today",
        dateFormat: "Y-m-d",
        altInput: true,
        altFormat: "d/m/Y",
        mode: "range",
        disable: bookedRanges,
        onOpen: function() {
            isDatePickerOpen = true;
        },
        onClose: function() {
            isDatePickerOpen = false;
        },
        onChange: function(dates) {
            if (dates.length === 2) {
                selectedDates.checkin = dates[0];
                selectedDates.checkout = dates[1];
                document.getElementById('checkout-input').value = fp.formatDate(dates[1], "d/m/Y");
                calculatePrice();
                // Cuando se completan las fechas, ya no mostramos advertencia
                isDatePickerOpen = false;

                // Actualizar calendario personalizado
                setStatus('¡Listo!');
            } else {
                selectedDates.checkin = dates[0] || null;
                selectedDates.checkout = null;
                document.getElementById('checkout-input').value = "";
                document.getElementById('price-breakdown').classList.add('hidden');

                // Actualizar texto estado
                setStatus(selectedDates.checkin ? 'Seleccione su salida' : 'Seleccione su llegada');
            }
            // Siempre renderizar el calendario para mostrar selección
            if (typeof renderCustomCalendar === 'function') {
                renderCustomCalendar(currMonth, currYear);
            }
        }
    });
    // El placeholder del campo visible (altInput) también se traduce
    if (fp.altInput) fp.altInput.setAttribute('data-i18n-placeholder', 'Agrega fecha');
    applyFlatpickrLocale(getLang());
} else {
    console.error("Librería flatpickr no encontrada");
}

// Evento para prevenir que el usuario salga mientras selecciona fechas
window.addEventListener('beforeunload', function(e) {
    if (isDatePickerOpen) {
        e.preventDefault();
        e.returnValue = '';
        return '';
    }
});

document.getElementById('checkout-container').addEventListener('click', () => {
    if (fp) fp.open();
});

// Manejo de desplegable de huéspedes
const guestTrigger = document.getElementById('guest-selector-trigger');
const guestDropdown = document.getElementById('guest-dropdown');

guestTrigger.addEventListener('click', (e) => {
    e.stopPropagation();
    guestDropdown.classList.toggle('hidden');
});

document.addEventListener('click', (e) => {
    if (!guestDropdown.contains(e.target) && e.target !== guestTrigger) {
        guestDropdown.classList.add('hidden');
    }
});

function closeGuestDropdown() {
    guestDropdown.classList.add('hidden');
}

function updateGuest(type, change) {
    const newValue = guests[type] + change;

    if (type === 'adults') {
        if (newValue >= 1 && (newValue + guests.children) <= maxCapacity) {
            guests.adults = newValue;
        }
    } else if (type === 'children') {
        if (newValue >= 0 && (guests.adults + newValue) <= maxCapacity) {
            guests.children = newValue;
        }
    } else if (type === 'infants') {
        if (newValue >= 0 && newValue <= 5) {
            guests.infants = newValue;
        }
    }
    updateGuestUI();
}

function toggleGuideDog(checked) {
    guests.guideDog = checked;
    updateGuestUI();
}

function updateGuestUI() {
    document.getElementById('count-adults').textContent = guests.adults;
    document.getElementById('count-children').textContent = guests.children;
    document.getElementById('count-infants').textContent = guests.infants;

    let totalGuests = guests.adults + guests.children;
    let guestText = totalGuests > 1 ? t('Huéspedes') : t('Huésped');

    let summary = `${totalGuests} ${guestText}`;

    if (guests.infants > 0) {
        let infantText = guests.infants > 1 ? t('Bebés') : t('Bebé');
        summary += `, ${guests.infants} ${infantText}`;
    }
    if (guests.guideDog) {
        summary += `, ${t('Perro de guía')}`;
    }

    document.getElementById('guest-summary').textContent = summary;

    // Estado de botones
    document.getElementById('btn-adults-minus').disabled = guests.adults <= 1;
    document.getElementById('btn-children-minus').disabled = guests.children <= 0;
    document.getElementById('btn-infants-minus').disabled = guests.infants <= 0;

    const atMax = (guests.adults + guests.children) >= maxCapacity;
    document.getElementById('btn-adults-plus').disabled = atMax;
    document.getElementById('btn-children-plus').disabled = atMax;
    document.getElementById('btn-infants-plus').disabled = guests.infants >= 5;
}

function calculatePrice() {
    if (!selectedDates.checkin || !selectedDates.checkout) return;

    const timeDiff = Math.abs(selectedDates.checkout.getTime() - selectedDates.checkin.getTime());
    const nights = Math.ceil(timeDiff / (1000 * 3600 * 24));

    if (nights > 0) {
        const subtotal = basePrice * nights;
        const total = subtotal + cleaningFee;

        document.getElementById('base-price-display').textContent = basePrice.toLocaleString('es-CO');
        document.getElementById('nights-display').textContent = nights;
        document.getElementById('subtotal-display').textContent = subtotal.toLocaleString('es-CO');
        document.getElementById('cleaning-fee-display').textContent = cleaningFee.toLocaleString('es-CO');
        document.getElementById('total-display').textContent = total.toLocaleString('es-CO');

        const nightsText = document.getElementById('nights-text');
        if (nightsText) {
            const key = nights > 1 ? 'noches' : 'noche';
            nightsText.setAttribute('data-i18n', key);
            nightsText.textContent = t(key);
        }
        document.getElementById('price-breakdown').classList.remove('hidden');
    }
}

function goToReservation() {
    // Verificación de seguridad para flatpickr
    if (typeof fp === 'undefined') {
        console.error("Flatpickr no inicializado");
        alert(t('error_sistema_reservas'));
        return;
    }

    if (!selectedDates.checkin || !selectedDates.checkout) {
        alert(t('Por favor, selecciona las fechas de llegada y salida.'));
        fp.open();
        return;
    }

    try {
        const params = new URLSearchParams({
            id: window.__APT_PAGE__.id,
            checkin: fp.formatDate(selectedDates.checkin, "Y-m-d"),
            checkout: fp.formatDate(selectedDates.checkout, "Y-m-d"),
            adults: guests.adults,
            children: guests.children,
            infants: guests.infants,
            guideDog: guests.guideDog
        });

        if (window.__APT_PAGE__.embed) params.set('embed', '1');

        // Redirección explícita
        window.location.href = '/php/reserva-apartamento/reservar.php?' + params.toString();
    } catch (e) {
        console.error("Error al procesar reserva:", e);
        alert(t('error_procesar'));
    }
}

// --- 4. SISTEMA DE RESEÑAS ---
function toggleReviews() {
    const extra = document.querySelectorAll('.review-item-extra');
    const btn = document.getElementById('toggle-reviews-btn');
    if (!btn) return;

    const isHidden = extra.length > 0 && extra[0].classList.contains('hidden');
    extra.forEach(el => el.classList.toggle('hidden'));

    const key = isHidden ? 'Mostrar menos' : 'Mostrar todas las reseñas';
    btn.setAttribute('data-i18n', key);
    btn.textContent = t(key);
}

// --- 5. LOGICA CALENDARIO PERSONALIZADO (Integrada) ---
// Los nombres de meses y días salen del navegador (Intl) en el idioma actual
let currDate = new Date();
let currMonth = currDate.getMonth();
let currYear = currDate.getFullYear();

const calendarGrid = document.getElementById('custom-calendar-grid');
const monthYearLabel = document.getElementById('calendar-month-year');

function calendarLocale() {
    return LANG_LOCALES[getLang()] || 'es-CO';
}

function renderWeekdays() {
    const wrap = document.getElementById('custom-calendar-weekdays');
    if (!wrap) return;
    const fmt = new Intl.DateTimeFormat(calendarLocale(), {
        weekday: 'short'
    });
    // 2024-01-01 fue lunes
    Array.from(wrap.children).forEach((cell, i) => {
        cell.textContent = fmt.format(new Date(2024, 0, 1 + i)).replace('.', '');
    });
}

function formatDateISO(date) {
    return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
}

function initCustomCalendar() {
    if (!calendarGrid) return;
    renderWeekdays();
    renderCustomCalendar(currMonth, currYear);

    // Event Listeners para navegación
    const prevBtn = document.getElementById('prev-month');
    const nextBtn = document.getElementById('next-month');
    const resetBtn = document.getElementById('custom-reset-btn');

    if (prevBtn) prevBtn.addEventListener('click', () => {
        currMonth--;
        if (currMonth < 0) {
            currMonth = 11;
            currYear--;
        }
        renderCustomCalendar(currMonth, currYear);
    });

    if (nextBtn) nextBtn.addEventListener('click', () => {
        currMonth++;
        if (currMonth > 11) {
            currMonth = 0;
            currYear++;
        }
        renderCustomCalendar(currMonth, currYear);
    });

    if (resetBtn) resetBtn.addEventListener('click', () => {
        // Limpiar Flatpickr también limpiará el calendario personalizado a través de onChange
        if (fp) fp.clear();
        setStatus('Seleccione su llegada');
    });
}

function renderCustomCalendar(month, year) {
    if (!calendarGrid) return;
    monthYearLabel.textContent = new Intl.DateTimeFormat(calendarLocale(), {
        month: 'long',
        year: 'numeric'
    }).format(new Date(year, month, 1));
    calendarGrid.innerHTML = "";

    const firstDay = new Date(year, month, 1).getDay(); // 0 = Sun
    const adjustedFirstDay = firstDay === 0 ? 7 : firstDay; // 1 = Mon
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const frag = document.createDocumentFragment();

    // Rellenar días vacíos
    for (let i = 1; i < adjustedFirstDay; i++) {
        frag.appendChild(document.createElement('div'));
    }

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    for (let d = 1; d <= daysInMonth; d++) {
        const date = new Date(year, month, d);
        const dateStr = formatDateISO(date);

        // Check past
        const isPast = date < today;

        // Check booked
        let isBooked = false;
        bookedRanges.forEach(range => {
            if (dateStr >= range.from && dateStr <= range.to) isBooked = true;
        });

        const cellWrapper = document.createElement('div');
        cellWrapper.className = 'relative flex justify-center items-center py-1 sm:py-3';

        const cell = document.createElement('div');
        cell.className = 'day-cell z-10 w-9 h-9 sm:w-12 sm:h-12 flex items-center justify-center rounded-full text-sm sm:text-base transition-all';
        cell.innerText = d;

        const rangeBg = document.createElement('div');
        rangeBg.className = 'range-bg absolute inset-0 hidden';

        // Styles
        if (isPast || isBooked) {
            cell.className += " text-neutral-400 cursor-not-allowed line-through";
        } else {
            cell.className += " text-neutral-100 hover:ring-2 hover:ring-gold-400 cursor-pointer";
            cell.onclick = () => handleCustomDateClick(date);
        }

        // Selection styles from Global State (selectedDates)
        const sCheckin = selectedDates.checkin;
        const sCheckout = selectedDates.checkout;

        // Comparar fechas ignorando hora
        const dateTime = date.getTime();
        const checkinTime = sCheckin ? new Date(sCheckin.getFullYear(), sCheckin.getMonth(), sCheckin.getDate()).getTime() : null;
        const checkoutTime = sCheckout ? new Date(sCheckout.getFullYear(), sCheckout.getMonth(), sCheckout.getDate()).getTime() : null;

        if (checkinTime && dateTime === checkinTime) {
            cell.classList.add('selected-point');
        }
        if (checkoutTime && dateTime === checkoutTime) {
            cell.classList.add('selected-point');
        }

        // Range style
        if (checkinTime && checkoutTime) {
            if (dateTime > checkinTime && dateTime < checkoutTime) {
                rangeBg.classList.add('range-bg-active');
            }
        }

        cellWrapper.appendChild(rangeBg);
        cellWrapper.appendChild(cell);
        frag.appendChild(cellWrapper);
    }
    calendarGrid.appendChild(frag);
}

function handleCustomDateClick(date) {
    if (!fp) return;

    // Lógica para actualizar Flatpickr
    // Flatpickr se encargará de validar rangos ocupados a través de su config 'disable'

    let newCheckin = selectedDates.checkin;
    let newCheckout = selectedDates.checkout;

    if (!newCheckin || (newCheckin && newCheckout)) {
        // Nueva selección
        setStatus('Seleccione su salida');
        fp.setDate([date], true); // true dispara onChange
    } else if (date > newCheckin) {
        // Completar rango
        fp.setDate([newCheckin, date], true);
        setStatus('¡Listo!');
    } else {
        // Reiniciar con nueva fecha si es anterior
        setStatus('Seleccione su salida');
        fp.setDate([date], true);
    }
}

// Inicializar calendario al cargar
initCustomCalendar();

function openReviewModal() {
    const modal = document.getElementById('review-modal');
    if (!modal) return;
    setRating(0);
    const comment = document.getElementById('review-comentario');
    if (comment) comment.value = '';
    modal.classList.remove('hidden');
    modal.style.display = 'flex';
}

function closeReviewModal() {
    const modal = document.getElementById('review-modal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.style.display = 'none';
}

function setRating(rating) {
    const input = document.getElementById('review-calificacion');
    if (input) input.value = rating;
    const starsWrap = document.getElementById('star-rating');
    if (!starsWrap) return;
    const stars = starsWrap.children;
    for (let i = 1; i < stars.length; i++) {
        if (i <= rating) {
            stars[i].classList.add('text-gold-400');
            stars[i].classList.remove('text-neutral-300');
        } else {
            stars[i].classList.remove('text-gold-400');
            stars[i].classList.add('text-neutral-300');
        }
    }
}

function submitReview(e) {
    e.preventDefault();
    const form = document.getElementById('review-form');
    if (!form) return;

    const formData = new FormData(form);
    const rating = formData.get('calificacion');

    if (!rating || rating === '0') {
        alert(t('Por favor selecciona una calificación'));
        return;
    }

    fetch('../dashboard-huesped/guardar_resena_be.php', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                closeReviewModal();
                window.location.reload();
            } else {
                const errorMsg = t('Error: No se pudo guardar la reseña');
                alert(errorMsg + (data.message ? ': ' + data.message : ''));
            }
        })
        .catch(() => {
            alert(t('Ocurrió un error al enviar la reseña'));
        });
}

// --- 6. CAMBIO DE IDIOMA SIN RECARGAR ---
// Lo que esta página genera por JS se vuelve a pintar en el nuevo idioma.
document.addEventListener('langchange', function(e) {
    const lang = e.detail.lang;
    updateGuestUI();
    renderWeekdays();
    renderCustomCalendar(currMonth, currYear);
    applyFlatpickrLocale(lang);
    const lbImg = document.querySelector('#lightbox-content img');
    if (lbImg) lbImg.alt = t('Foto del apartamento');
});

// Resumen de huéspedes en el idioma actual desde el inicio
updateGuestUI();

