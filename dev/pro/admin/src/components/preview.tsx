import { useEffect, useRef } from "react";
import { boot, type Rule } from "@/lib/types";
import { __ } from "@/lib/types";
// The code that runs on the site, so the preview cannot differ from it.
import { attach, createButton } from "../../../rules/button";
import { copyElement } from "../../../../../src/shared/pxlabsc2c-engine";

const SAMPLES: Record<string, string> = {
    text: "<pre>npm install\nnpm run build</pre>",
    text_and_html: "<blockquote>Simplicity is the <b>ultimate</b> sophistication.</blockquote>",
    html: "<blockquote>Simplicity is the <b>ultimate</b> sophistication.</blockquote>",
    json: '<pre>{"name":"Ada","admin":true}</pre>',
    svg: '<figure><svg width="72" height="72" viewBox="0 0 72 72"><circle cx="36" cy="36" r="34" fill="#5754d2"/></svg></figure>',
    image: '<img alt="" width="260" height="120">',
};

/** What a selector most likely points at. Coupons first: ".coupon-code" is no code block. */
const TARGETS: [RegExp, string][] = [
    [/coupon|promo|voucher|discount/i, '<div class="coupon">SAVE20</div>'],
    [/\bsku\b/i, '<div class="sku">BEANIE-01</div>'],
    [/\b(td|th)\b/i, "<table><tbody><tr><th>Size</th><td>Medium</td></tr></tbody></table>"],
    [/\btable\b/i, "<table><tbody><tr><th>Size</th><td>Medium</td></tr><tr><th>Color</th><td>Blue</td></tr></tbody></table>"],
    [/quote/i, SAMPLES.text_and_html],
    [/\b(pre|code)\b|hljs|language-/i, SAMPLES.text],
];

/** An example of what the rule targets. Pictures, SVG and JSON need an element that holds one. */
function sampleFor({ copy_as, selector }: Rule) {
    if (["text", "text_and_html", "html"].includes(copy_as)) {
        for (const part of selector.split(",")) {
            const target = TARGETS.find(([pattern]) => pattern.test(part));
            if (target) {
                return target[1];
            }
        }
    }
    return SAMPLES[copy_as] ?? SAMPLES.text;
}

const CSS = `
:host { display: block; font: 14px/1.6 system-ui, sans-serif; color: #18181b; }
pre, blockquote, figure { margin: 0; padding: 18px 20px; min-height: 84px; box-sizing: border-box; border-radius: 10px; }
pre { background: #1e293b; color: #e2e8f0; font: 13px/1.7 ui-monospace, Menlo, monospace; }
blockquote { border-left: 3px solid #cecdf8; border-radius: 0; background: #fafafa; }
figure { background: #fafafa; }
.coupon, .sku { padding: 18px 20px; min-height: 64px; box-sizing: border-box; border-radius: 10px; font: 600 16px/28px ui-monospace, Menlo, monospace; }
.coupon { border: 2px dashed #cecdf8; background: #fafafa; }
.sku { background: #fafafa; }
table { width: 100%; border-collapse: collapse; }
th, td { height: 56px; padding: 0 16px; border: 1px solid #e4e4e7; text-align: left; }
th { width: 25%; background: #fafafa; font-weight: 600; }
img { display: block; border-radius: 10px; }
`;

function samplePicture() {
    const canvas = document.createElement("canvas");
    canvas.width = 520;
    canvas.height = 240;
    const context = canvas.getContext("2d")!;
    const colors = context.createLinearGradient(0, 0, 520, 240);
    colors.addColorStop(0, "#cecdf8");
    colors.addColorStop(1, "#8b89f5");
    context.fillStyle = colors;
    context.fillRect(0, 0, 520, 240);
    return canvas.toDataURL();
}

function shadowOf(host: HTMLElement) {
    if (host.shadowRoot) {
        return host.shadowRoot;
    }
    const root = host.attachShadow({ mode: "open" });
    const link = Object.assign(document.createElement("link"), { rel: "stylesheet", href: boot.previewCss });
    const style = Object.assign(document.createElement("style"), { textContent: CSS });
    root.append(link, style, document.createElement("div"));
    return root;
}

/** A sample element with the rule on it. Clicking it really copies. */
export function Preview({ rule }: { rule: Rule }) {
    const host = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const stage = shadowOf(host.current!).querySelector("div")!;
        stage.innerHTML = sampleFor(rule);
        const cell = /\b(td|th)\b/i.test(rule.selector) ? stage.querySelector("td") : null;
        const element = (cell ?? stage.firstElementChild) as HTMLElement;
        if (element instanceof HTMLImageElement) {
            element.src = samplePicture();
        }
        const button = attach(element, { id: 0, ...rule }, boot.icons) as (HTMLButtonElement & { pxlabsc2cShow: (...args: unknown[]) => void }) | null;
        button?.addEventListener("click", async () => {
            const result = await copyElement(element, rule.copy_as, rule.image_format);
            button.pxlabsc2cShow(result.ok ? rule.success_text : __("Copy failed", "copy-to-clipboard"), result.ok ? "copied" : "error", 2000);
        });
    }, [rule]);

    return <div ref={host} />;
}

/** The button alone, for lists. Not clickable. */
export function ButtonSample({ rule }: { rule: Pick<Rule, "visual_style" | "style"> & Partial<Rule> }) {
    const host = useRef<HTMLSpanElement>(null);

    useEffect(() => {
        const stage = shadowOf(host.current!).querySelector("div")!;
        // A cover needs an element to lie on; its pill says enough in a list.
        const button = createButton({ ...boot.defaults, tooltip_text: "", ...rule }, boot.icons) as HTMLElement;
        if (rule.visual_style === "cover") {
            const pill = button.querySelector<HTMLElement>(".pxlabsc2c_pill")!;
            pill.style.cssText = `${button.style.cssText};color:var(--pxlabsc2c-color);font:500 var(--pxlabsc2c-size)/1.2 system-ui;box-shadow:0 0 0 1px rgb(9 9 11/.1)`;
            stage.replaceChildren(pill);
        } else {
            stage.replaceChildren(button);
        }
    }, [rule]);

    return <span ref={host} inert aria-hidden className="inline-block max-w-full overflow-hidden p-px" />;
}
