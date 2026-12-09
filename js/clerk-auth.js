// Botones "Continuar con Google / Apple" usando Clerk (login.php y registro.php)
(function () {
  const TEXTOS = {
    es: { abriendo: "Abriendo…", error: "No se pudo conectar con el inicio de sesión. Inténtalo de nuevo.", cancelado: "Se canceló el inicio de sesión." },
    en: { abriendo: "Opening…", error: "Could not connect to sign-in. Please try again.", cancelado: "Sign-in was cancelled." },
    fr: { abriendo: "Ouverture…", error: "Impossible de se connecter. Veuillez réessayer.", cancelado: "La connexion a été annulée." },
    it: { abriendo: "Apertura…", error: "Impossibile connettersi. Riprova.", cancelado: "Accesso annullato." },
    pt: { abriendo: "Abrindo…", error: "Não foi possível conectar. Tente novamente.", cancelado: "O login foi cancelado." },
  };
  const t = (k) => (TEXTOS[localStorage.getItem("preferredLang") || localStorage.getItem("selectedLang") || "es"] || TEXTOS.es)[k];

  // El script de Clerk se carga en async: esperar a que exista window.Clerk
  function esperarClerk(ms) {
    return new Promise((resolve, reject) => {
      const inicio = Date.now();
      (function mirar() {
        if (window.Clerk) return resolve(window.Clerk);
        if (Date.now() - inicio > ms) return reject(new Error("clerk-timeout"));
        setTimeout(mirar, 100);
      })();
    });
  }

  function mostrarError(texto) {
    const p = document.getElementById("clerk-msg");
    if (!p) return;
    p.textContent = texto;
    p.classList.remove("hidden");
  }

  document.addEventListener("DOMContentLoaded", function () {
    const botones = document.querySelectorAll("[data-clerk-provider]");

    // Mensaje si se vuelve de un intento fallido (?clerk=error / cancelado)
    const estado = new URLSearchParams(location.search).get("clerk");
    if (estado === "error" || estado === "cancelado") mostrarError(t(estado));

    botones.forEach((btn) => {
      btn.addEventListener("click", async function () {
        const original = btn.querySelector("span").textContent;
        botones.forEach((b) => (b.disabled = true));
        btn.querySelector("span").textContent = t("abriendo");
        document.getElementById("clerk-msg")?.classList.add("hidden");
        try {
          const clerk = await esperarClerk(10000);
          await clerk.load();
          // Si quedó una sesión de Clerk vieja, cerrarla antes de entrar de nuevo
          if (clerk.session) await clerk.signOut(() => {}); // la función evita que Clerk lleve a la portada
          sessionStorage.setItem("clerkFlujo", String(Date.now()));
          const vuelta = location.origin + "/auth/clerk_sso.php";
          await clerk.client.signIn.authenticateWithRedirect({
            strategy: btn.dataset.clerkProvider,
            redirectUrl: vuelta,
            redirectUrlComplete: vuelta + "?fin=1",
          });
        } catch (e) {
          console.error("Clerk:", e);
          mostrarError(t("error"));
          botones.forEach((b) => (b.disabled = false));
          btn.querySelector("span").textContent = original;
        }
      });
    });
  });
})();
