// Independent Notes module: retrieve, display and add notes.
async function requestContactNotes(url, options = {}) {
    const container = document.getElementById("contact-notes");
    if (!container) return;

    try {
        const response = await fetch(url, options);

        if (response.redirected &&
            new URL(response.url).pathname.endsWith("/login.php")) {
            window.location.assign(response.url);
            return;
        }

        if (!response.ok && ![400, 403].includes(response.status)) {
            throw new Error("Unable to load or save notes. Please try again.");
        }

        const html = await response.text();
        const page = new DOMParser().parseFromString(html, "text/html");
        const notes = page.querySelector("section.notes");

        if (!notes) throw new Error("Unable to display notes.");

        // Replace only the notes section.
        container.replaceChildren(notes);

        // Reflect the contact's updated_at value without reloading the page.
        const timestamp = document.getElementById("contact-updated-at");
        const returnedTimestamp = notes.dataset.updatedAt;

        // MySQL DATETIME strings use YYYY-MM-DD HH:MM:SS. Avoid overwriting
        // a newer visible timestamp with an older response.
        if (timestamp && returnedTimestamp &&
            returnedTimestamp >= timestamp.textContent.trim()) {
            timestamp.textContent = returnedTimestamp;
        }

    } catch (error) {
        const feedback = container.querySelector(".note-feedback");
        if (feedback) {
            feedback.textContent = error.message;
            feedback.classList.remove("success");
            feedback.classList.add("error");
        } else {
            const status = document.createElement("p");
            status.className = "notes-loading";
            status.setAttribute("role", "status");
            status.textContent = error.message;
            container.replaceChildren(status);
        }
    }
}

// Retrieve existing notes when View Contact Details opens.
document.addEventListener("DOMContentLoaded", function () {
    const container = document.getElementById("contact-notes");
    if (container) requestContactNotes(container.dataset.notesUrl);
});

// Add notes using AJAX without reloading the contact page.
document.addEventListener("submit", async function (event) {
    const form = event.target;
    if (!form.matches(".add-note-form")) return;

    event.preventDefault();

    if (form.dataset.submitting === "true") return;
    form.dataset.submitting = "true";
    const button = form.querySelector("button[type='submit']");
    if (button) button.disabled = true;

    try {
        await requestContactNotes(form.getAttribute("action"), {
            method: "POST",
            body: new FormData(form)
        });
    } finally {
        delete form.dataset.submitting;
        if (button) button.disabled = false;
    }
});
