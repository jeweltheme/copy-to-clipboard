/**
 * Builds the button, icon or cover of a rule. The admin preview uses this too.
 */

const darker = (hex, amount) => {
    const full = hex.length === 4 ? hex.replace(/[0-9a-f]/gi, "$&$&") : hex;
    const channel = (at) => Math.round(parseInt(full.slice(at, at + 2), 16) * (1 - amount)).toString(16).padStart(2, "0");
    return `#${channel(1)}${channel(3)}${channel(5)}${full.slice(7)}`;
};

const mix = (hex, percent) => `color-mix(in srgb, ${hex} ${Math.min(100, percent)}%, transparent)`;

const variables = {
    button: (s) => ({
        color: s.text_color || "inherit",
        bg: s.bg_color || "transparent",
        "hover-bg": s.hover_bg_color || (s.bg_color ? darker(s.bg_color, 0.12) : "transparent"),
        radius: `${s.border_radius}px`,
        size: `${s.font_size}px`,
        "pad-x": `${s.padding_x}px`,
        "pad-y": `${s.padding_y}px`,
    }),
    icon: (s) => ({
        color: s.icon_color || "currentColor",
        "hover-color": s.icon_hover_color || s.icon_color || "currentColor",
        bg: s.bg_color || "transparent",
        border: `${s.border_width}px solid ${s.border_color || "transparent"}`,
        radius: `${s.border_radius}px`,
        size: `${s.icon_size}px`,
        "pad-x": `${s.padding}px`,
        "pad-y": `${s.padding}px`,
    }),
    cover: (s) => ({
        overlay: s.overlay_color ? mix(s.overlay_color, s.overlay_opacity) : "transparent",
        "hover-overlay": s.hover_overlay_color ? mix(s.hover_overlay_color, s.overlay_opacity + 10) : "transparent",
        blur: `${s.blur}px`,
        color: s.cover_text_color || "inherit",
        bg: s.cover_bg_color || "transparent",
        "hover-bg": s.cover_hover_bg_color || s.cover_bg_color || "transparent",
        radius: `${s.cover_border_radius}px`,
        size: `${s.cover_font_size}px`,
        "pad-x": `${s.cover_padding_x}px`,
        "pad-y": `${s.cover_padding_y}px`,
    }),
};

export function applyStyle(node, rule) {
    for (const [name, value] of Object.entries(variables[rule.visual_style](rule.style))) {
        node.style.setProperty(`--pxlabsc2c-${name}`, value);
    }
}

function setIcon(holder, svg) {
    holder.replaceChildren(document.importNode(new DOMParser().parseFromString(svg, "image/svg+xml").documentElement, true));
}

/** The clickable part. For a cover it fills the element and holds the pill. */
export function createButton(rule, icons) {
    const button = document.createElement("button");
    button.type = "button";
    button.dataset.pxlabsc2cUi = "";
    button.className = `pxlabsc2c_btn pxlabsc2c_btn--${rule.visual_style}`;
    if (rule.custom_css_class) {
        button.classList.add(...rule.custom_css_class.split(" "));
    }

    const isIcon = rule.visual_style === "icon";
    const face = rule.visual_style === "cover" ? document.createElement("span") : button;
    if (face !== button) {
        face.className = "pxlabsc2c_pill";
        button.append(face);
    }

    let icon;
    if (isIcon || rule.icon_enabled) {
        icon = document.createElement("span");
        icon.className = "pxlabsc2c_icon";
        setIcon(icon, icons[rule.icon_key]);
        face.append(icon);
    }

    let label;
    if (isIcon) {
        button.setAttribute("aria-label", rule.tooltip_text || rule.button_text);
    } else {
        label = document.createElement("span");
        label.className = "pxlabsc2c_label";
        label.textContent = rule.button_text;
        face[rule.icon_position === "right" ? "prepend" : "append"](label);
    }
    if (rule.tooltip_text) {
        button.dataset.pxlabsc2cTip = rule.tooltip_text;
    }

    let timer;
    button.pxlabsc2cShow = (text, state, duration) => {
        clearTimeout(timer);
        button.dataset.pxlabsc2cState = state;
        if (label) {
            label.textContent = text;
        }
        // An icon has no label to change, so its tooltip says it.
        if (isIcon) {
            button.dataset.pxlabsc2cTip = text;
        }
        if (icon && state === "copied") {
            setIcon(icon, icons.check);
        }
        timer = setTimeout(() => {
            delete button.dataset.pxlabsc2cState;
            if (label) {
                label.textContent = rule.button_text;
            }
            if (rule.tooltip_text) {
                button.dataset.pxlabsc2cTip = rule.tooltip_text;
            } else {
                delete button.dataset.pxlabsc2cTip;
            }
            if (icon) {
                setIcon(icon, icons[rule.icon_key]);
            }
        }, duration);
    };

    applyStyle(button, rule);
    return button;
}

// Wrapping one of these would break the table or list it is in.
const KEEPS_PLACE = "td, th, li, dt, dd, figure, body";
const VOID = "img, input, textarea, select, svg, video, canvas, iframe, hr";

/** Put a rule's button on an element. */
export function attach(element, rule, icons) {
    const button = createButton(rule, icons);
    const isCover = rule.visual_style === "cover";
    const outside = !isCover && rule.button_position.startsWith("outside_");
    button.dataset.pxlabsc2cAt = isCover ? "cover" : rule.button_position;

    let box = element;
    if (!element.matches(KEEPS_PLACE)) {
        const { display } = getComputedStyle(element);
        box = document.createElement(display.startsWith("inline") ? "span" : "div");
        box.className = `pxlabsc2c_wrap${display.startsWith("inline") ? " pxlabsc2c_wrap--inline" : ""}`;
        // The theme lays the element out by these.
        box.classList.add(...(element.getAttribute("class")?.match(/\balign(wide|full|left|right|center)\b/g) || []));
        element.replaceWith(box);
        box.append(element);
    } else if (element.matches(VOID)) {
        return null;
    } else {
        box.classList.add("pxlabsc2c_host");
    }
    box.dataset.pxlabsc2cRule = rule.id;

    if (outside) {
        const row = document.createElement("span");
        row.className = "pxlabsc2c_row";
        row.dataset.pxlabsc2cUi = "";
        row.dataset.pxlabsc2cAt = rule.button_position;
        row.append(button);
        box[rule.button_position.startsWith("outside_before") ? "prepend" : "append"](row);
    } else {
        box.append(button);
    }
    return button;
}
