import { createElement, Fragment } from "@wordpress/element";
import { SelectControl, TextControl, ToggleControl } from "@wordpress/components";
import { __ } from "@wordpress/i18n";

// Opt in to the current control sizes, older ones are deprecated in WordPress.
const size = { __next40pxDefaultSize: true, __nextHasNoMarginBottom: true };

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
        </>
    );
}

/**
 * Same markup as Inc/Classes/Shortcode.php.
 */
export function ButtonPreview({ attributes }) {
    const position = attributes.btn_position ? ` copy2clip-${attributes.btn_position}` : "";

    return (
        <div
            className={`copy-to-clipboard${position}`}
            style={{
                "--copy2clip-bg": attributes.btn_bg_color || undefined,
                "--copy2clip-color": attributes.btn_text_color || undefined,
            }}
        >
            <input
                className="copy2clip-btn-wrap"
                type="text"
                readOnly
                aria-label={__("Text to copy", "copy-to-clipboard")}
                value={attributes.text_to_copied || __("Hello, this content will be copied", "copy-to-clipboard")}
            />
            <button
                type="button"
                className="copy2clip-btn"
                data-copied-text={attributes.copied_text || __("Copied", "copy-to-clipboard")}
                data-tooltip={attributes.tooltip || undefined}
            >
                {attributes.btn_copy_text || __("Copy", "copy-to-clipboard")}
            </button>
        </div>
    );
}
