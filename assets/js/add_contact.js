// Independent AJAX submission for the New Contact form

document.addEventListener("submit", async function (event) {

    const form = event.target;

    if (!form.matches(".add-contact-form")) return;

    event.preventDefault();

    // Prevent duplicate submissions
    if (form.dataset.submitting === "true") return;

    form.dataset.submitting = "true";

    const submitButton = form.querySelector('button[type="submit"]');

    if (submitButton) {
        submitButton.disabled = true;
    }

    try {

        // Send contact information to PHP
        const response = await fetch(form.action, {
            method: "POST",
            body: new FormData(form)
        });

        // Handle expired login sessions
        if (
            response.redirected &&
            new URL(response.url).pathname.endsWith("/login.php")
        ) {
            window.location.assign(response.url);
            return;
        }

        if (!response.ok && response.status !== 403) {
            throw new Error("Unable to submit contact. Please try again.");
        }

        // Retrieve the updated HTML
        const html = await response.text();

        const parser = new DOMParser();

        const page = parser.parseFromString(html, "text/html");

        const updatedContent =
            page.querySelector(".add-contact-page");

        const currentContent =
            document.querySelector(".add-contact-page");

        if (!updatedContent || !currentContent) {
            throw new Error("Unable to display the contact form response.");
        }

        // Update only the contact form area
        // Preserve the header and sidebar
        currentContent.replaceWith(updatedContent);

    } catch (error) {

        const message =
            document.querySelector(".add-contact-message");

        if (message) {

            message.textContent = error.message;

            message.classList.remove("success");
            message.classList.add("error");

        } else {

            alert(error.message);

        }

    } finally {

        delete form.dataset.submitting;

        if (submitButton) {
            submitButton.disabled = false;
        }

    }

});


// Reset the form when New Contact is clicked again

document.addEventListener("click", async function (event) {

    const link =
        event.target.closest("a[aria-current='page']");

    if (
        !link ||
        !new URL(link.href).pathname.endsWith("/add_contact.php")
    ) return;

    if (
        event.ctrlKey ||
        event.metaKey ||
        event.shiftKey ||
        event.altKey
    ) return;

    const currentContent =
        document.querySelector(".add-contact-page");

    if (!currentContent) return;

    event.preventDefault();

    try {

        const response = await fetch(link.href);

        if (
            response.redirected &&
            new URL(response.url).pathname.endsWith("/login.php")
        ) {
            window.location.assign(response.url);
            return;
        }

        if (!response.ok) {
            throw new Error("Unable to load the contact form.");
        }

        const html = await response.text();

        const parser = new DOMParser();

        const page = parser.parseFromString(html, "text/html");

        const updatedContent =
            page.querySelector(".add-contact-page");

        if (!updatedContent) {
            throw new Error("Contact form not found.");
        }

        currentContent.replaceWith(updatedContent);

    } catch (error) {

        alert(error.message);

    }

});