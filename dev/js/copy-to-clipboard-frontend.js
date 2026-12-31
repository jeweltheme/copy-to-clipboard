/* global ClipboardJS */
const RESET_AFTER = 5000;
const resets = new WeakMap();

// Each button copies the field next to it, so several can share a page.
const clipboard = new ClipboardJS(".copy2clip-btn", {
    target: (button) => button.parentNode.querySelector(".copy2clip-btn-wrap"),
});

clipboard.on("success", ({ trigger }) => {
    const pending = resets.get(trigger);
    const label = pending ? pending.label : trigger.textContent;

    if (pending) {
        clearTimeout(pending.timer);
    }

    trigger.classList.add("is-copied");
    if (!trigger.dataset.tooltip) {
        trigger.textContent = trigger.dataset.copiedText;
    }

    const timer = setTimeout(() => {
        resets.delete(trigger);
        trigger.classList.remove("is-copied");
        trigger.textContent = label;
    }, RESET_AFTER);

    resets.set(trigger, { label, timer });
});
