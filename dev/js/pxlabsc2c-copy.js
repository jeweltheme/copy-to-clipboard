/* global pxlabsc2c_copy_i18n */
import { copyElement, copyText } from "../../src/shared/pxlabsc2c-engine";

const i18n = pxlabsc2c_copy_i18n;
const BUTTON = "[data-pxlabsc2c-source]";

const status = document.createElement("div");
status.className = "pxlabsc2c_copy_status";
status.setAttribute("role", "status");
document.body.append(status);

function find(root, selector) {
    try {
        return root?.querySelector(selector) ?? null;
    } catch {
        console.warn(`Copy to Clipboard: "${selector}" is not a valid CSS selector.`);
        return null;
    }
}

/** The element that holds what a button copies, for all but plain text. */
function source({ pxlabsc2cTarget: target, pxlabsc2cFrom: from, pxlabsc2cText: text, pxlabsc2cAs: as }, button) {
    if (target) {
        return find(document, target);
    }
    if (from) {
        return find(button.closest(".pxlabsc2c_widget"), from);
    }
    // A document of its own: nothing in it is run or loaded.
    const { body } = new DOMParser().parseFromString(text, "text/html");
    if (as === "image") {
        const image = new Image();
        image.src = body.querySelector("img")?.getAttribute("src") ?? text.trim();
        return image;
    }
    return body;
}

function copy(button) {
    const { pxlabsc2cAs: as, pxlabsc2cText: text } = button.dataset;
    if (text !== undefined && (!as || as === "html")) {
        return copyText(text);
    }
    const element = source(button.dataset, button);
    return element ? copyElement(element, as) : Promise.resolve({ ok: false, reason: "empty_source" });
}

const timers = new WeakMap();

function show(button, text, state) {
    clearTimeout(timers.get(button));
    const label = button.querySelector(".pxlabsc2c_copy_label");
    button.dataset.pxlabsc2cState = state;
    if (label) {
        label.dataset.text ??= label.textContent;
        label.textContent = text;
    } else {
        button.dataset.pxlabsc2cMessage = text;
    }
    status.textContent = "";
    requestAnimationFrame(() => (status.textContent = text));

    timers.set(
        button,
        setTimeout(() => {
            delete button.dataset.pxlabsc2cState;
            delete button.dataset.pxlabsc2cMessage;
            if (label) {
                label.textContent = label.dataset.text;
            }
        }, 2000)
    );
}

async function run(button) {
    const result = await copy(button);
    let text = i18n.error;
    if (result.ok) {
        text = result.asText ? (result.needsHttps ? i18n.needsHttps : i18n.asText) : button.dataset.pxlabsc2cDone || i18n.copied;
    }
    show(button, text, result.ok ? "copied" : "error");
    button.dispatchEvent(
        new CustomEvent("pxlabsc2c_copy", {
            bubbles: true,
            detail: { ...result, source: button.dataset.pxlabsc2cSource, analytics: button.dataset.pxlabsc2cAnalytics !== "0" },
        })
    );
    return result;
}

document.addEventListener("click", async (event) => {
    const button = event.target.closest?.(BUTTON);
    if (!button) {
        return;
    }
    // A link inside the text still is a link.
    const link = event.target.closest("a[href]");
    if (link && link !== button && button.contains(link)) {
        return;
    }
    event.preventDefault();
    event.stopPropagation();
    await run(button);

    // Coupon: the code shows, and the shop opens.
    if (button.matches(".pxlabsc2c_coupon_reveal")) {
        button.closest(".pxlabsc2c_coupon").classList.add("pxlabsc2c_coupon--open");
        if (button.target === "_self") {
            window.location.assign(button.href);
        } else if (button.getAttribute("href")) {
            window.open(button.href, "_blank", "noopener");
        }
    }
});

document.addEventListener("keydown", (event) => {
    if ((event.key === "Enter" || event.key === " ") && event.target.matches?.(`${BUTTON}[role="button"]`)) {
        event.preventDefault();
        if (!event.repeat) {
            event.target.click();
        }
    }
});

// AI prompt: one line for every field with a value.
document.addEventListener("input", (event) => {
    const widget = event.target.matches?.("[data-pxlabsc2c-field]") && event.target.closest(".pxlabsc2c_prompt");
    if (widget) {
        widget.querySelector(".pxlabsc2c_prompt_text").value = [...widget.querySelectorAll("[data-pxlabsc2c-field]")]
            .filter((field) => field.value.trim())
            .map((field) => `${field.dataset.pxlabsc2cField}: ${field.value.trim()}`)
            .join("\n");
    }
});
