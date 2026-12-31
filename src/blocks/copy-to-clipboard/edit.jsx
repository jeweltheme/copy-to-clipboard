import { createElement } from "@wordpress/element";
import { InspectorControls, useBlockProps } from "@wordpress/block-editor";
import { PanelBody } from "@wordpress/components";
import { __ } from "@wordpress/i18n";
import { ButtonControls, ButtonPreview } from "../../shared/button.jsx";

export default function Edit({ attributes, setAttributes }) {
    return (
        <div {...useBlockProps()}>
            <InspectorControls>
                <PanelBody title={__("Copy button", "copy-to-clipboard")}>
                    <ButtonControls attributes={attributes} setAttributes={setAttributes} />
                </PanelBody>
            </InspectorControls>
            <ButtonPreview attributes={attributes} />
        </div>
    );
}
