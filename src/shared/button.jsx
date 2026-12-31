import { createElement, Fragment } from "@wordpress/element";
import { SelectControl, TextControl, ToggleControl } from "@wordpress/components";
import { applyFilters } from "@wordpress/hooks";
import { __ } from "@wordpress/i18n";

// Opt in to the current control sizes, older ones are deprecated in WordPress.
const size = { __next40pxDefaultSize: true, __nextHasNoMarginBottom: true };

/**
 * What the Pro add-on has here: disabled fields without any function behind them.
 */
function ProPreview() {
    const [url, label] = window.COPYTOCLIPBOARDCORE.pro_link;
    const withBadge = (text) => (
        <>
            {text} <span className="copy-to-clipboard-badge-pro">{__("Pro", "copy-to-clipboard")}</span>
        </>
    );

    return (
        <div className="copy-to-clipboard-pro-row">
            <TextControl
                label={withBadge(__("Link to open after copying", "copy-to-clipboard"))}
                placeholder="https://"
                value=""
                onChange={() => {}}
                disabled
                {...size}
            />
            <ToggleControl
                label={withBadge(__("Hide the text until it is copied", "copy-to-clipboard"))}
                checked={false}
                onChange={() => {}}
                disabled
                __nextHasNoMarginBottom
            />
            <p>
                <a href={url}>{label}</a>
            </p>
        </div>
    );
}

/**
 * Option fields, used by the Builder page and the block sidebar.
 */
export function ButtonControls({ attributes, setAttributes }) {
    const field = (name) => ({
        value: attributes[name],
        onChange: (value) => setAttributes({ [name]: value }),
        ...size,
    });

    return (
        <>
            <TextControl label={__("Text to copy", "copy-to-clipboard")} {...field("text_to_copied")} />
            <TextControl
                label={__("Text shown, if different", "copy-to-clipboard")}
                help={__("For example a short name for a long link.", "copy-to-clipboard")}
                {...field("display_text")}
            />
            <SelectControl
                label={__("Layout", "copy-to-clipboard")}
                options={[
                    { value: "", label: __("Field with button", "copy-to-clipboard") },
                    { value: "inline", label: __("Text with button, for use in a sentence", "copy-to-clipboard") },
                    { value: "button", label: __("Button only", "copy-to-clipboard") },
                ]}
                {...field("layout")}
            />
            <TextControl
                label={__("Button text", "copy-to-clipboard")}
                placeholder={__("Copy", "copy-to-clipboard")}
                {...field("btn_copy_text")}
            />
            <TextControl
                label={__("Text after copying", "copy-to-clipboard")}
                placeholder={__("Copied", "copy-to-clipboard")}
                {...field("copied_text")}
            />
            <SelectControl
                label={__("Button position", "copy-to-clipboard")}
                options={[
                    { value: "", label: __("Right", "copy-to-clipboard") },
                    { value: "left", label: __("Left", "copy-to-clipboard") },
                    { value: "below", label: __("Below", "copy-to-clipboard") },
                ]}
                {...field("btn_position")}
            />
            <TextControl
                type="color"
                label={__("Button color", "copy-to-clipboard")}
                {...field("btn_bg_color")}
                value={attributes.btn_bg_color || "#0882f6"}
            />
            <TextControl
                type="color"
                label={__("Button text color", "copy-to-clipboard")}
                {...field("btn_text_color")}
                value={attributes.btn_text_color || "#ffffff"}
            />
            <ToggleControl
                label={__("Show the copied message in a tooltip", "copy-to-clipboard")}
                checked={attributes.tooltip === "yes"}
                onChange={(checked) => setAttributes({ tooltip: checked ? "yes" : "" })}
                __nextHasNoMarginBottom
            />
            {/* Copy to Clipboard Pro puts its options here. */}
            {applyFilters("copyToClipboard.controls", <ProPreview />, { attributes, setAttributes })}
        </>
    );
}

/**
 * Same markup as Inc/Classes/Shortcode.php.
 */
export function ButtonPreview({ attributes }) {
    const { layout } = attributes;
    const text = attributes.text_to_copied || __("Hello, this content will be copied", "copy-to-clipboard");
    const shown = attributes.display_text || text;
    const position = attributes.btn_position ? ` copy2clip-${attributes.btn_position}` : "";
    const Wrapper = layout ? "span" : "div";

    return (
        <Wrapper
            className={`copy-to-clipboard${position}${layout ? ` copy2clip-layout-${layout}` : ""}`}
            style={{
                "--copy2clip-bg": attributes.btn_bg_color || undefined,
                "--copy2clip-color": attributes.btn_text_color || undefined,
            }}
        >
            {layout === "inline" && <span className="copy2clip-text">{shown}</span>}
            {!layout && (
                <input
                    className="copy2clip-btn-wrap"
                    type="text"
                    readOnly
                    aria-label={__("Text to copy", "copy-to-clipboard")}
                    value={shown}
                />
            )}
            <button
                type="button"
                className="copy2clip-btn"
                data-clipboard-text={layout || attributes.display_text ? text : undefined}
                data-copied-text={attributes.copied_text || __("Copied", "copy-to-clipboard")}
                data-tooltip={attributes.tooltip || undefined}
            >
                {attributes.btn_copy_text || __("Copy", "copy-to-clipboard")}
            </button>
        </Wrapper>
    );
}
