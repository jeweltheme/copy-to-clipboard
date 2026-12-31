import { __ } from "./types";

type Options = [value: string, label: string][];

export const VISUAL_STYLES: Options = [
    ["button", __("Button", "copy-to-clipboard")],
    ["icon", __("Icon", "copy-to-clipboard")],
    ["cover", __("Cover", "copy-to-clipboard")],
];

export const COPY_AS: Options = [
    ["text", __("Text Only", "copy-to-clipboard")],
    ["text_and_html", __("Smart Copy", "copy-to-clipboard")],
    ["html", __("HTML Code", "copy-to-clipboard")],
    ["image", __("Image", "copy-to-clipboard")],
    ["json", __("Formatted JSON", "copy-to-clipboard")],
    ["svg", __("SVG Code", "copy-to-clipboard")],
];

export const COPY_AS_SHORT: Record<string, string> = {
    text: __("Plain text only", "copy-to-clipboard"),
    text_and_html: __("Text and formatting", "copy-to-clipboard"),
    html: __("Raw markup", "copy-to-clipboard"),
    image: __("Picture", "copy-to-clipboard"),
    json: __("Indented", "copy-to-clipboard"),
    svg: __("Vector markup", "copy-to-clipboard"),
};

export const COPY_AS_HELP: Record<string, string> = {
    text: __("What a visitor reads, without any markup.", "copy-to-clipboard"),
    text_and_html: __("Keeps bold, links and lists in Word or Google Docs, and pastes as plain text elsewhere. Code is always copied as text.", "copy-to-clipboard"),
    html: __("The element's markup, to paste into an editor.", "copy-to-clipboard"),
    image: __("The first image in the element. Needs HTTPS; otherwise its address is copied.", "copy-to-clipboard"),
    json: __("Valid JSON is indented; anything else is copied as text.", "copy-to-clipboard"),
    svg: __("The code of the first SVG in the element.", "copy-to-clipboard"),
};

export const POSITIONS: Options = [
    ["inside_top_right", __("Inside, top right", "copy-to-clipboard")],
    ["inside_top_left", __("Inside, top left", "copy-to-clipboard")],
    ["inside_bottom_right", __("Inside, bottom right", "copy-to-clipboard")],
    ["inside_bottom_left", __("Inside, bottom left", "copy-to-clipboard")],
    ["outside_before_left", __("Before the element, left", "copy-to-clipboard")],
    ["outside_before_right", __("Before the element, right", "copy-to-clipboard")],
    ["outside_after_left", __("After the element, left", "copy-to-clipboard")],
    ["outside_after_right", __("After the element, right", "copy-to-clipboard")],
];

export const ICONS: Record<string, string[]> = {
    button: ["clipboard", "copy", "paperclip", "link", "document", "check"],
    icon: ["clipboard", "copy", "paperclip", "link", "document", "check"],
    cover: ["clipboard", "copy", "eye", "click", "lock", "check"],
};

export const STYLE_LABELS: Record<string, string> = {
    text_color: __("Text", "copy-to-clipboard"),
    bg_color: __("Background", "copy-to-clipboard"),
    hover_bg_color: __("Background on hover", "copy-to-clipboard"),
    border_radius: __("Corner radius", "copy-to-clipboard"),
    font_size: __("Font size", "copy-to-clipboard"),
    padding_x: __("Padding, sides", "copy-to-clipboard"),
    padding_y: __("Padding, top and bottom", "copy-to-clipboard"),
    icon_color: __("Icon", "copy-to-clipboard"),
    icon_hover_color: __("Icon on hover", "copy-to-clipboard"),
    border_color: __("Border", "copy-to-clipboard"),
    icon_size: __("Icon size", "copy-to-clipboard"),
    padding: __("Padding", "copy-to-clipboard"),
    border_width: __("Border width", "copy-to-clipboard"),
    overlay_color: __("Overlay", "copy-to-clipboard"),
    hover_overlay_color: __("Overlay on hover", "copy-to-clipboard"),
    overlay_opacity: __("Overlay strength (%)", "copy-to-clipboard"),
    blur: __("Blur", "copy-to-clipboard"),
    cover_text_color: __("Button text", "copy-to-clipboard"),
    cover_bg_color: __("Button background", "copy-to-clipboard"),
    cover_hover_bg_color: __("Button on hover", "copy-to-clipboard"),
    cover_border_radius: __("Button corner radius", "copy-to-clipboard"),
    cover_font_size: __("Button font size", "copy-to-clipboard"),
    cover_padding_x: __("Button padding, sides", "copy-to-clipboard"),
    cover_padding_y: __("Button padding, top and bottom", "copy-to-clipboard"),
};

export const COUNT_LABELS: Record<string, string> = {
    injector: __("Copy rules", "copy-to-clipboard"),
    automatic: __("Automatic buttons", "copy-to-clipboard"),
    shortcode: __("Shortcodes", "copy-to-clipboard"),
    block: __("Blocks", "copy-to-clipboard"),
    elementor: "Elementor",
    desktop: __("Desktop", "copy-to-clipboard"),
    tablet: __("Tablet", "copy-to-clipboard"),
    mobile: __("Mobile", "copy-to-clipboard"),
    chrome: "Chrome",
    edge: "Edge",
    firefox: "Firefox",
    opera: "Opera",
    safari: "Safari",
    other: __("Other", "copy-to-clipboard"),
    "": __("Archives and other pages", "copy-to-clipboard"),
    empty_source: __("Nothing to copy", "copy-to-clipboard"),
    insecure_context: __("Page not on HTTPS", "copy-to-clipboard"),
    iframe_restriction: __("Blocked inside a frame", "copy-to-clipboard"),
    permission_denied: __("Browser denied access", "copy-to-clipboard"),
    clipboard_write_unsupported: __("Not supported by the browser", "copy-to-clipboard"),
};

export const find = (options: Options, value: string) => options.find(([key]) => key === value)?.[1] ?? value;
