document.addEventListener("copy2clip:copied", ({ target: button }) => {
    const { reveal, link, clipboardText } = button.dataset;

    if (reveal) {
        const field = button.parentNode.querySelector(".copy2clip-btn-wrap");
        const text = button.parentNode.querySelector(".copy2clip-text");
        if (field) {
            field.value = clipboardText;
        }
        if (text) {
            text.textContent = clipboardText;
        }
    }

    if (link) {
        window.open(link, "_blank", "noopener");
    }
});
