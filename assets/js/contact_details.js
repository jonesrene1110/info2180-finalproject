// View Contact Details module: assign and switch only.
// The Add Note module has its own independent JavaScript.
document.addEventListener("submit", async function (event) {
    const form = event.target;
    if (!form.matches("[data-contact-details-action]")) return;

    event.preventDefault();

    if (form.dataset.submitting === "true") return;
    const actionButton = event.submitter;
    if (!actionButton || !["assign", "switch"].includes(actionButton.value)) return;

    form.dataset.submitting = "true";
    const formData = new FormData(form);
    formData.set("action", actionButton.value);
    const buttons = form.querySelectorAll("button[type='submit']");
    buttons.forEach(button => button.disabled = true);

    try {
        const response = await fetch(form.getAttribute("action"), {
            method: "POST",
            body: formData
        });

        if (response.redirected &&
            new URL(response.url).pathname.endsWith("/login.php")) {
            window.location.assign(response.url);
            return;
        }

        if (!response.ok && ![400, 403].includes(response.status)) {
            throw new Error("Unable to update contact. Please try again.");
        }

        const html = await response.text();
        const page = new DOMParser().parseFromString(html, "text/html");
        const newSummary = page.querySelector("#contact-summary");
        const currentSummary = document.getElementById("contact-summary");

        if (!newSummary || !currentSummary) {
            throw new Error("Unable to display the updated contact details.");
        }

        // Replace just the contact summary, never the header, sidebar or notes.
        currentSummary.replaceWith(newSummary);

    } catch (error) {
        const feedback = document.querySelector(".contact-feedback");
        if (feedback) {
            feedback.textContent = error.message;
            feedback.classList.remove("success");
            feedback.classList.add("error");
        } else {
            alert(error.message);
        }
    } finally {
        delete form.dataset.submitting;
        buttons.forEach(button => button.disabled = false);
    }
});
