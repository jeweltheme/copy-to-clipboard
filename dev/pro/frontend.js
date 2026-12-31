/* global copy2clipStats */
document.addEventListener("copy2clip:copied", ({ target: button, detail }) => {
    const { reveal, link, label, signature, clipboardText } = button.dataset;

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

    // Before a new tab takes over.
    if (typeof copy2clipStats !== "undefined") {
        const data = new FormData();
        data.append("post", copy2clipStats.post);
        data.append("label", label ?? detail.text.trim().slice(0, 500));
        data.append("signature", signature ?? "");
        navigator.sendBeacon(copy2clipStats.url, data);
    }

    if (link) {
        window.open(link, "_blank", "noopener");
    }
});
