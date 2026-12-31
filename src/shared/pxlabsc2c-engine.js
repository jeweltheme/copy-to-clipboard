/**
 * Puts things on the clipboard. Every function resolves to { ok, reason, asText, needsHttps }.
 */

const done = { ok: true };
const failed = (reason) => ({ ok: false, reason });

// The old way: works on plain http, inside a click only.
function copySelection(fill) {
    const holder = document.createElement("div");
    holder.contentEditable = "true";
    holder.style.cssText = "position:fixed;top:0;left:-9999px;white-space:pre-wrap;user-select:text;-webkit-user-select:text";
    fill(holder);
    document.body.append(holder);

    const active = document.activeElement;
    const selection = window.getSelection();
    const range = document.createRange();
    range.selectNodeContents(holder);
    selection.removeAllRanges();
    selection.addRange(range);

    let ok = false;
    try {
        ok = document.execCommand("copy");
    } catch {
        ok = false;
    }

    selection.removeAllRanges();
    holder.remove();
    active?.focus?.({ preventScroll: true });
    return ok;
}

function copyWithTextarea(text) {
    const area = document.createElement("textarea");
    area.value = text;
    area.readOnly = true;
    area.style.cssText = "position:fixed;top:0;left:-9999px";
    document.body.append(area);
    const active = document.activeElement;
    area.select();
    area.setSelectionRange(0, text.length);

    let ok = false;
    try {
        ok = document.execCommand("copy");
    } catch {
        ok = false;
    }
    area.remove();
    active?.focus?.({ preventScroll: true });
    return ok;
}

function whyFailed(error) {
    if (error?.name === "NotAllowedError") {
        return window.self === window.top ? "permission_denied" : "iframe_restriction";
    }
    return window.isSecureContext ? "clipboard_write_unsupported" : "insecure_context";
}

export async function copyText(text) {
    if (!text) {
        return failed("empty_source");
    }
    let error;
    if (navigator.clipboard?.writeText) {
        try {
            await navigator.clipboard.writeText(text);
            return done;
        } catch (e) {
            error = e;
        }
    }
    return copyWithTextarea(text) ? done : failed(whyFailed(error));
}

/** Formatted for a word processor, plain for a text field. */
async function copyRich(html, text) {
    if (!text && !html) {
        return failed("empty_source");
    }
    if (window.ClipboardItem && navigator.clipboard?.write) {
        try {
            await navigator.clipboard.write([
                new ClipboardItem({
                    "text/html": new Blob([html], { type: "text/html" }),
                    "text/plain": new Blob([text], { type: "text/plain" }),
                }),
            ]);
            return done;
        } catch {
            // Falls through to the old way.
        }
    }
    // Parsed without running anything in it: the holder is only filled with inert nodes.
    const ok = copySelection((holder) => holder.append(...new DOMParser().parseFromString(html, "text/html").body.childNodes));
    return ok ? done : copyText(text);
}

function toBlob(image, type) {
    return new Promise((resolve, reject) => {
        const draw = () => {
            try {
                const canvas = document.createElement("canvas");
                canvas.width = image.naturalWidth || image.width;
                canvas.height = image.naturalHeight || image.height;
                canvas.getContext("2d").drawImage(image, 0, 0);
                canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error("no blob"))), type);
            } catch (e) {
                reject(e); // An image from another site taints the canvas.
            }
        };
        if (image.complete && image.naturalWidth) {
            draw();
        } else {
            image.addEventListener("load", draw, { once: true });
            image.addEventListener("error", () => reject(new Error("not loaded")), { once: true });
        }
    });
}

async function copyImage(element, format, text) {
    const image = element.matches("img") ? element : element.querySelector("img:not(.emoji)");
    const asText = async (needsHttps) => {
        const result = await copyText(text || image?.currentSrc || image?.src || "");
        return result.ok ? { ...result, asText: true, needsHttps } : result;
    };

    if (!image) {
        return asText(false);
    }
    if (!window.ClipboardItem || !navigator.clipboard?.write) {
        return asText(!window.isSecureContext);
    }

    // Browsers take PNG; the others only where they say so.
    let type = `image/${format || "png"}`;
    if (type !== "image/png" && !ClipboardItem.supports?.(type)) {
        type = "image/png";
    }
    try {
        // The promise goes in as it is: Safari allows the write only inside the click.
        await navigator.clipboard.write([new ClipboardItem({ [type]: toBlob(image, type) })]);
        return done;
    } catch {
        return asText(false);
    }
}

function prettyJson(text) {
    try {
        return JSON.stringify(JSON.parse(text), null, 2);
    } catch {
        return text;
    }
}

const UI = "[data-pxlabsc2c-ui]";

/** What a person sees in an element, without our own buttons. */
export function getText(element) {
    if (element.matches("input, textarea, select")) {
        return element.value;
    }
    const ui = [...element.querySelectorAll(UI)];
    const shown = ui.map((node) => node.style.display);
    ui.forEach((node) => node.style.setProperty("display", "none", "important"));

    // innerText leaves images out, and an emoji is one.
    const emoji = [...element.querySelectorAll("img.emoji")].map((image) => {
        const text = document.createTextNode(image.alt);
        image.replaceWith(text);
        return () => text.replaceWith(image);
    });
    const text = element.innerText ?? element.textContent;
    emoji.forEach((restore) => restore());
    ui.forEach((node, i) => (node.style.display = shown[i]));

    return isCode(element) ? text.replace(/\n+$/, "") : text.trim();
}

export const isCode = (element) => element.matches("pre, code, .hljs");

function getHtml(element) {
    const clone = element.cloneNode(true);
    clone.querySelectorAll(UI).forEach((node) => node.remove());
    clone.querySelectorAll("img.emoji").forEach((image) => image.replaceWith(image.alt));
    return clone.innerHTML.trim();
}

/** Copy an element as text, html, text_and_html, image, json or svg. */
export function copyElement(element, as, imageFormat) {
    const text = getText(element);
    switch (as) {
        case "html":
            return copyText(getHtml(element));
        case "text_and_html":
            // Code pasted with its colours is rarely what somebody wants.
            return isCode(element) ? copyText(text) : copyRich(getHtml(element), text);
        case "image":
            return copyImage(element, imageFormat, text);
        case "json":
            return copyText(prettyJson(text));
        case "svg": {
            const svg = element.matches("svg") ? element : [...element.querySelectorAll("svg")].find((node) => !node.closest(UI));
            return svg ? copyText(svg.outerHTML) : Promise.resolve(failed("empty_source"));
        }
        default:
            return copyText(text);
    }
}
