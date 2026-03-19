const urlInput = document.getElementById("urlInput");
const codeInput = document.getElementById("codeInput");

const shortenBtn = document.getElementById("shortenBtn");
const statsBtn = document.getElementById("statsBtn");

const shortenMessage = document.getElementById("shortenMessage");
const statsMessage = document.getElementById("statsMessage");

const shortenResult = document.getElementById("shortenResult");
const statsResult = document.getElementById("statsResult");

shortenBtn.addEventListener("click", shortenUrl);
statsBtn.addEventListener("click", getStats);

async function shortenUrl() {
    clearShortenOutput();

    const url = urlInput.value.trim();

    if (url === "") {
        showMessage(shortenMessage, "Debes ingresar una URL.", false);
        return;
    }

    try {
        const response = await fetch("../src/api.php?action=shorten", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({ url })
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            showMessage(shortenMessage, data.message || "Ocurrió un error al acortar la URL.", false);
            return;
        }

        showMessage(shortenMessage, data.message, true);

        shortenResult.classList.remove("hidden");
        shortenResult.innerHTML = `
            <div class="result-box">
                <p><strong>URL original:</strong> ${escapeHtml(data.data.original_url)}</p>
                <p><strong>Código corto:</strong> ${escapeHtml(data.data.short_code)}</p>
                <p>
                    <strong>URL corta:</strong>
                    <a href="${data.data.short_url}" target="_blank">${data.data.short_url}</a>
                </p>
            </div>
        `;
    } catch (error) {
        showMessage(shortenMessage, "No fue posible conectar con la API.", false);
    }
}

async function getStats() {
    clearStatsOutput();

    const code = codeInput.value.trim();

    if (code === "") {
        showMessage(statsMessage, "Debes ingresar un código corto.", false);
        return;
    }

    try {
        const response = await fetch(`../src/api.php?action=stats&code=${encodeURIComponent(code)}`);
        const data = await response.json();

        if (!response.ok || !data.success) {
            showMessage(statsMessage, data.message || "No se pudieron obtener estadísticas.", false);
            return;
        }

        showMessage(statsMessage, data.message, true);

        statsResult.classList.remove("hidden");
        statsResult.innerHTML = `
            <div class="result-box">
                <p><strong>URL original:</strong> ${escapeHtml(data.data.original_url)}</p>
                <p><strong>Código corto:</strong> ${escapeHtml(data.data.short_code)}</p>
                <p>
                    <strong>URL corta:</strong>
                    <a href="${data.data.short_url}" target="_blank">${data.data.short_url}</a>
                </p>
                <p><strong>Fecha de creación:</strong> ${escapeHtml(data.data.created_at)}</p>
                <p><strong>Activa:</strong> ${data.data.is_active ? "Sí" : "No"}</p>
                <p><strong>Total de visitas:</strong> ${data.data.total_visits}</p>
            </div>
        `;
    } catch (error) {
        showMessage(statsMessage, "No fue posible conectar con la API.", false);
    }
}

function showMessage(element, text, success) {
    element.textContent = text;
    element.className = success ? "message success" : "message error";
}

function clearShortenOutput() {
    shortenMessage.textContent = "";
    shortenMessage.className = "message";
    shortenResult.classList.add("hidden");
    shortenResult.innerHTML = "";
}

function clearStatsOutput() {
    statsMessage.textContent = "";
    statsMessage.className = "message";
    statsResult.classList.add("hidden");
    statsResult.innerHTML = "";
}

function escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
}