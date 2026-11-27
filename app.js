// Connexion au backend PHP hébergé sur VastServe.
// Mets ici la même valeur que ACCESS_KEY dans ton fichier index.php.
// IMPORTANT : cette clé sera visible publiquement dans le code du site.
const API_URL = "https://phpserver.vastserve.com/index.php";
const API_KEY = "publickey6795";

const form = document.querySelector("#nav-form");
const address = document.querySelector("#address");
const frame = document.querySelector("#page-frame");
const state = document.querySelector("#view-state");
const title = document.querySelector("#tab-title");

function normalizeUrl(value) {
    let url = value.trim();
    if (!url) throw new Error("Entre une adresse.");

    if (!/^https?:\/\//i.test(url)) {
        url = url.includes(".")
            ? "https://" + url
            : "https://www.google.com/search?q=" + encodeURIComponent(url);
    }

    const parsed = new URL(url);
    if (!["http:", "https:"].includes(parsed.protocol)) {
        throw new Error("Seules les adresses HTTP et HTTPS sont acceptées.");
    }
    return parsed.href;
}

function showError(message) {
    frame.hidden = true;
    state.hidden = false;
    state.innerHTML = "<div class='empty-icon'>⚠️</div><h2>Navigation impossible</h2><p></p>";
    state.querySelector("p").textContent = message;
}

function navigate(raw) {
    let target;
    try {
        target = normalizeUrl(raw);
    } catch (error) {
        showError(error.message);
        return;
    }

    if (API_KEY === "REMPLACE_PAR_TA_CLE_ACCESS_KEY") {
        showError("Configure API_KEY dans app.js avec la même clé que ACCESS_KEY dans index.php.");
        return;
    }

    state.hidden = false;
    frame.hidden = true;
    state.innerHTML = "<div class='empty-icon'>⏳</div><h2>Connexion…</h2><p>Le serveur PHP charge la page.</p>";

    const proxy = API_URL
        + "?key=" + encodeURIComponent(API_KEY)
        + "&url=" + encodeURIComponent(target);

    let loaded = false;
    const loadTimeout = window.setTimeout(() => {
        if (!loaded) showError("Le serveur PHP n'a pas terminé l'affichage après 20 secondes. Vérifie le fichier index.php sur VastServe.");
    }, 20000);

    frame.onload = () => {
        loaded = true;
        window.clearTimeout(loadTimeout);
        state.hidden = true;
        frame.hidden = false;
        title.textContent = new URL(target).hostname;
        address.value = target;
    };

    frame.onerror = () => {
        window.clearTimeout(loadTimeout);
        showError("Impossible de charger la page via le serveur PHP.");
    };

    frame.src = "about:blank";
    window.setTimeout(() => { frame.src = proxy; }, 50);
}

form.addEventListener("submit", event => {
    event.preventDefault();
    navigate(address.value);
});

document.querySelectorAll("[data-url]").forEach(button => {
    button.addEventListener("click", () => {
        address.value = button.dataset.url;
        navigate(button.dataset.url);
    });
});

document.querySelector("#home-btn").addEventListener("click", () => {
    frame.src = "about:blank";
    frame.hidden = true;
    state.hidden = false;
    title.textContent = "Nouvel onglet";
    address.value = "";
    state.innerHTML = "<div class='empty-icon'>🌐</div><h2>Prêt à naviguer ?</h2><p>Entre une adresse autorisée dans la barre ci-dessus pour commencer.</p>";
});
