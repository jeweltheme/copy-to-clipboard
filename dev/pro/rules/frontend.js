/* global pxlabsc2c_config */
import { copyElement } from "../../../src/shared/pxlabsc2c-engine";
import { attach } from "./button";

const { icons, eventsUrl, token, postId, i18n } = pxlabsc2c_config;

const touch = navigator.maxTouchPoints > 1;
const agent = navigator.userAgent;
const device =
    /iPad|Tablet|PlayBook/i.test(agent) || (/Android/i.test(agent) && !/Mobile/i.test(agent)) || (/Macintosh/.test(agent) && touch)
        ? "tablet"
        : /Mobi|iPhone|iPod|Android/i.test(agent)
          ? "mobile"
          : "desktop";

// In this order: Edge and Opera also call themselves Chrome, and Chrome calls itself Safari.
const browser =
    [
        ["edge", /Edg/],
        ["opera", /OPR|Opera/],
        ["firefox", /Firefox|FxiOS/],
        ["chrome", /Chrome|CriOS/],
        ["safari", /Safari/],
    ].find(([, pattern]) => pattern.test(agent))?.[0] ?? "other";

function track(source, ruleId, enabled, result) {
    if (!eventsUrl || !enabled) {
        return;
    }
    const body = { token, rule_id: ruleId, source, success: result.ok, reason: result.reason, post_id: postId, url: location.href, device, browser };
    // Counting must never get in the way of copying.
    fetch(eventsUrl, { method: "POST", keepalive: true, credentials: "omit", headers: { "Content-Type": "application/json" }, body: JSON.stringify(body) }).catch(() => {});
}

// Shortcodes, blocks and widgets copy by themselves (dev/js/pxlabsc2c-copy.js) and say so here.
document.addEventListener("pxlabsc2c_copy", ({ target, detail }) => {
    track(detail.source, 0, detail.analytics, detail);
    const link = target.dataset.pxlabsc2cLink;
    if (detail.ok && link) {
        // "Copied" is seen for a moment first.
        setTimeout(() => window.open(link, "_blank", "noopener"), 400);
    }
});

// The [copy2clip] shortcode, its block and the automatic buttons (dev/js/copy-to-clipboard-frontend.js).
document.addEventListener("copy2clip:copied", ({ target }) => {
    const source = target.parentElement.matches(".copy2clip-auto") ? "automatic" : target.closest(".wp-block-copy-to-clipboard-copy-to-clipboard") ? "block" : "shortcode";
    track(source, 0, true, { ok: true });
});

const status = document.createElement("div");
status.className = "pxlabsc2c_status";
status.setAttribute("role", "status");
document.body.append(status);

const handled = new WeakSet();

async function copy(event, element, rule, button) {
    // The element can be inside a link or a clickable card.
    event.preventDefault();
    event.stopPropagation();

    const result = await copyElement(element, rule.copy_as, rule.image_format);
    let text = i18n.error;
    if (result.ok) {
        text = result.asText ? (result.needsHttps ? i18n.needsHttps : i18n.asText) : rule.success_text || i18n.copied;
    }
    button.pxlabsc2cShow(text, result.ok ? "copied" : "error", result.asText ? 3000 : 2000);
    status.textContent = "";
    requestAnimationFrame(() => (status.textContent = text));
    track("injector", rule.id, rule.analytics_enabled, result);
}

function apply(rules) {
    for (const rule of rules) {
        let elements;
        try {
            elements = document.querySelectorAll(rule.selector);
            if (rule.exclude_selector) {
                document.body.matches(rule.exclude_selector);
            }
        } catch {
            console.warn(`Copy to Clipboard: rule ${rule.id} has an invalid CSS selector.`);
            rules = rules.filter((other) => other !== rule);
            continue;
        }

        for (const element of elements) {
            if (
                handled.has(element) ||
                // Also buttons from the block, the shortcode and the automatic ones.
                element.closest("[data-pxlabsc2c-ui], .pxlabsc2c_wrap, .pxlabsc2c_host, .pxlabsc2c_copy, .pxlabsc2c_widget, .copy2clip-auto, .copy-to-clipboard, #wpadminbar") ||
                element.querySelector(".pxlabsc2c_btn") ||
                (rule.exclude_selector && element.closest(rule.exclude_selector))
            ) {
                continue;
            }
            handled.add(element);
            const button = attach(element, rule, icons);
            button?.addEventListener("click", (event) => copy(event, element, rule, button));
        }
    }
    return rules;
}

let rules = apply((window.pxlabsc2c_rules ?? []).filter((rule) => !rule.devices || rule.devices.includes(device)));

if (rules.length) {
    // Content loaded later: endless scroll, tabs, popups.
    let timer;
    new MutationObserver((changes) => {
        if (changes.some((change) => change.addedNodes.length)) {
            clearTimeout(timer);
            timer = setTimeout(() => (rules = apply(rules)), 100);
        }
    }).observe(document.body, { childList: true, subtree: true });
}
