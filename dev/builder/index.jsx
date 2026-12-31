import { createElement, createRoot, render, useState } from "@wordpress/element";
import { Button } from "@wordpress/components";
import { __ } from "@wordpress/i18n";
import { ButtonControls, ButtonPreview } from "../../src/shared/button.jsx";
import { buildShortcode } from "../../src/shared/shortcode.js";
import metadata from "../../src/blocks/copy-to-clipboard/block.json";

const DEFAULTS = Object.fromEntries(Object.keys(metadata.attributes).map((name) => [name, ""]));

function Builder() {
    const [attributes, setState] = useState(DEFAULTS);

    return (
        <div className="copy-to-clipboard-builder">
            <section className="copy-to-clipboard-builder__card">
                <h2>{__("Options", "copy-to-clipboard")}</h2>
                <ButtonControls
                    attributes={attributes}
                    setAttributes={(changes) => setState((current) => ({ ...current, ...changes }))}
                />
                <Button variant="secondary" onClick={() => setState(DEFAULTS)}>
                    {__("Reset", "copy-to-clipboard")}
                </Button>
            </section>
            <div className="copy-to-clipboard-builder__output">
                <section className="copy-to-clipboard-builder__card">
                    <h2>{__("Preview", "copy-to-clipboard")}</h2>
                    <ButtonPreview attributes={attributes} />
                </section>
                <section className="copy-to-clipboard-builder__card">
                    <h2>{__("Shortcode", "copy-to-clipboard")}</h2>
                    <p>{__("Paste this into any post, page or widget.", "copy-to-clipboard")}</p>
                    <ButtonPreview attributes={{ text_to_copied: buildShortcode(attributes) }} />
                </section>
            </div>
        </div>
    );
}

const container = document.getElementById("copy-to-clipboard-builder");

// createRoot only exists since WordPress 6.2.
if (createRoot) {
    createRoot(container).render(<Builder />);
} else {
    render(<Builder />, container);
}
