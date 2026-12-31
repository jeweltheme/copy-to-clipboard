import { createElement, Fragment } from "@wordpress/element";
import { TextControl, ToggleControl } from "@wordpress/components";
import { addFilter } from "@wordpress/hooks";
import { __ } from "@wordpress/i18n";

addFilter("copyToClipboard.controls", "copy-to-clipboard-pro", (controls, { attributes, setAttributes }) => (
    <>
        {controls}
        <TextControl
            type="url"
            label={__("Link to open after copying", "copy-to-clipboard")}
            help={__("Opens in a new tab, for example your shop or an affiliate link.", "copy-to-clipboard")}
            placeholder="https://"
            value={attributes.link}
            onChange={(link) => setAttributes({ link })}
            __next40pxDefaultSize
            __nextHasNoMarginBottom
        />
        <ToggleControl
            label={__("Hide the text until it is copied", "copy-to-clipboard")}
            help={__("For coupon codes. The preview still shows the text.", "copy-to-clipboard")}
            checked={attributes.reveal === "yes"}
            onChange={(checked) => setAttributes({ reveal: checked ? "yes" : "" })}
            __nextHasNoMarginBottom
        />
    </>
));
