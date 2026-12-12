// Extraído de index.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
(function() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const snowContainer = document.getElementById("snow-container");
    // Menos copos en pantallas pequeñas (mismo efecto, menos trabajo para el móvil)
    const snowflakes = window.innerWidth < 768 ? 40 : 80;
    const frag = document.createDocumentFragment();

    for (let i = 0; i < snowflakes; i++) {
        const snowflake = document.createElement("span");
        snowflake.textContent = "❄";
        snowflake.className = "absolute text-white opacity-70 select-none";

        const size = Math.random() * 12 + 8;
        const left = Math.random() * 100;
        const duration = Math.random() * 8 + 7;
        const delay = Math.random() * 10;
        const drift = Math.random() * 200 - 100;

        snowflake.style.fontSize = `${size}px`;
        snowflake.style.left = `${left}%`;
        snowflake.style.top = `-${size}px`;
        snowflake.style.animation = `snowfall ${duration}s linear ${delay}s infinite`;
        snowflake.style.setProperty("--drift", `${drift}px`);
        frag.appendChild(snowflake);
    }
    snowContainer.appendChild(frag);
})();

