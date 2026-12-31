/* global ClipboardJS, copy2clipConfig */
const RESET_AFTER = 5000;
const resets = new WeakMap();

// Buttons added automatically => the element they copy.
const sources = new Map();

function addButtons({ selectors, copy, copied }) {
    for (const selector of selectors) {
        let elements = [];
        try {
            elements = document.querySelectorAll(selector);
        } catch (error) {
            console.warn(`Copy to Clipboard: "${selector}" is not a valid CSS selector.`);
        }

        for (const element of elements) {
            if (element.closest(".copy2clip-auto, .copy-to-clipboard")) {
                continue;
            }

            const button = document.createElement("button");
            button.type = "button";
            button.className = "copy2clip-btn";
            button.textContent = copy;
            button.dataset.copiedText = copied;

            let parent = element;
            if (element.tagName === "PRE") {
                // Code scrolls sideways, a button inside would scroll along.
                parent = document.createElement("div");
                parent.className = ["copy2clip-code", ...(element.className.match(/\balign\w+/g) || [])].join(" ");
                element.replaceWith(parent);
                parent.append(element);
            }
            parent.classList.add("copy2clip-auto");
            parent.append(button);
            sources.set(button, element);
        }
    }
}

function getText(element) {
    // innerText keeps the line breaks but includes our buttons while they are visible.
    const buttons = element.querySelectorAll(".copy2clip-btn");
    buttons.forEach((button) => (button.style.display = "none"));
    const text = element.innerText;
    buttons.forEach((button) => (button.style.display = ""));

    return element.tagName === "PRE" ? text.replace(/\n+$/, "") : text.trim();
}

if (typeof copy2clipConfig !== "undefined") {
    addButtons(copy2clipConfig);
}

// The label change of a button is not read out reliably.
const status = document.createElement("div");
status.setAttribute("role", "status");
status.className = "copy2clip-status";
document.body.append(status);

const clipboard = new ClipboardJS(".copy2clip-btn", {
    text: (button) => (sources.has(button) ? getText(sources.get(button)) : button.dataset.clipboardText),
    // Without a text of its own, a button copies the field next to it.
    target: (button) => button.parentNode.querySelector(".copy2clip-btn-wrap") || undefined,
});

clipboard.on("success", ({ trigger, text }) => {
    const pending = resets.get(trigger);
    const label = pending ? pending.label : trigger.textContent;

    if (pending) {
        clearTimeout(pending.timer);
    }

    trigger.classList.add("is-copied");
    status.textContent = trigger.dataset.copiedText;
    if (!trigger.dataset.tooltip) {
        trigger.textContent = trigger.dataset.copiedText;
    }

    const timer = setTimeout(() => {
        resets.delete(trigger);
        trigger.classList.remove("is-copied");
        trigger.textContent = label;
        status.textContent = "";
    }, RESET_AFTER);

    resets.set(trigger, { label, timer });

    trigger.dispatchEvent(new CustomEvent("copy2clip:copied", { bubbles: true, detail: { text } }));
});
