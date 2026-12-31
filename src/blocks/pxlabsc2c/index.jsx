import { AlignmentControl, BlockControls, InspectorControls, useBlockProps } from "@wordpress/block-editor";
import { registerBlockType } from "@wordpress/blocks";
import { ComboboxControl, PanelBody, SelectControl, TextareaControl, TextControl, ToggleControl } from "@wordpress/components";
import { useSelect } from "@wordpress/data";
import { createElement, Fragment, useState } from "@wordpress/element";
import { __ } from "@wordpress/i18n";
import copyButton from "./copy-button/block.json";
import copyIcon from "./copy-icon/block.json";
import icon from "./icon/block.json";
import socialShare from "./social-share/block.json";
import termTitle from "./term-title/block.json";

const icons = window.pxlabsc2c_block_icons;

// Our own fixed set, from PHP.
const Svg = ({ name }) => <span className="pxlabsc2c_icons" aria-hidden dangerouslySetInnerHTML={{ __html: icons[name] }} />;

function Content({ attributes, setAttributes, help }) {
    return (
        <TextareaControl
            __nextHasNoMarginBottom
            label={__("Text to copy", "copy-to-clipboard")}
            help={help}
            value={attributes.content}
            onChange={(content) => setAttributes({ content })}
        />
    );
}

const Settings = ({ children }) => (
    <InspectorControls>
        <PanelBody title={__("Settings", "copy-to-clipboard")}>{children}</PanelBody>
    </InspectorControls>
);

const orPost = __("Left empty, the text of the post is copied. In a Query Loop, that is each post of the loop.", "copy-to-clipboard");

const text = (label, name, { attributes, setAttributes }, placeholder) => (
    <TextControl
        __next40pxDefaultSize
        __nextHasNoMarginBottom
        label={label}
        placeholder={placeholder}
        value={attributes[name]}
        onChange={(value) => setAttributes({ [name]: value })}
    />
);

const toggle = (label, name, { attributes, setAttributes }) => (
    <ToggleControl __nextHasNoMarginBottom label={label} checked={attributes[name]} onChange={(value) => setAttributes({ [name]: value })} />
);

function CopyButton(props) {
    return (
        <>
            <Settings>
                <Content {...props} help={orPost} />
                {text(__("Button text", "copy-to-clipboard"), "buttonText", props, __("Copy", "copy-to-clipboard"))}
                {text(__("Text after copying", "copy-to-clipboard"), "buttonTextCopied", props, __("Copied!", "copy-to-clipboard"))}
            </Settings>
            <div {...useBlockProps()}>
                <span className="pxlabsc2c_copy pxlabsc2c_copy--button">
                    <Svg name="clipboard" />
                    <span className="pxlabsc2c_copy_label">{props.attributes.buttonText || __("Copy", "copy-to-clipboard")}</span>
                </span>
            </div>
        </>
    );
}

const IconPreview = () => (
    <span className="pxlabsc2c_copy pxlabsc2c_copy--icon">
        <Svg name="clipboard" />
    </span>
);

function CopyIcon(props) {
    return (
        <>
            <Settings>
                <Content {...props} help={orPost} />
            </Settings>
            <div {...useBlockProps()}>
                <IconPreview />
            </div>
        </>
    );
}

function Icon(props) {
    const { attributes, setAttributes } = props;
    return (
        <>
            <BlockControls group="block">
                <AlignmentControl value={attributes.alignment} onChange={(alignment) => setAttributes({ alignment: alignment ?? "left" })} />
            </BlockControls>
            <Settings>
                <Content {...props} help={__("Without a text, visitors do not see the icon. Shortcodes are run.", "copy-to-clipboard")} />
            </Settings>
            <div {...useBlockProps({ style: { textAlign: attributes.alignment } })}>
                <IconPreview />
            </div>
        </>
    );
}

function SocialShare(props) {
    const { attributes } = props;
    return (
        <>
            <Settings>
                {toggle(__("Show label", "copy-to-clipboard"), "showLabel", props)}
                {attributes.showLabel && text(__("Label", "copy-to-clipboard"), "label", props)}
                {toggle("WhatsApp", "whatsapp", props)}
                {toggle("Facebook", "facebook", props)}
                {toggle("X", "twitter", props)}
            </Settings>
            <div {...useBlockProps({ className: "pxlabsc2c_share" })}>
                {attributes.showLabel && <span className="pxlabsc2c_share_label">{attributes.label}</span>}
                {["whatsapp", "facebook", "twitter"].map((name) => attributes[name] && <Svg key={name} name={name} />)}
            </div>
        </>
    );
}

function TermTitle({ attributes: { taxonomy, termId }, setAttributes }) {
    const [search, setSearch] = useState("");
    const { taxonomies, terms, term } = useSelect(
        (select) => {
            const { getEntityRecord, getEntityRecords, getTaxonomies } = select("core");
            return {
                taxonomies: getTaxonomies({ per_page: -1 }),
                terms: getEntityRecords("taxonomy", taxonomy, { search, per_page: 20, _fields: "id,name" }),
                term: termId ? getEntityRecord("taxonomy", taxonomy, termId) : null,
            };
        },
        [taxonomy, termId, search]
    );

    const options = (terms ?? []).map(({ id, name }) => ({ value: String(id), label: name }));
    if (term && !options.some(({ value }) => value === String(termId))) {
        options.unshift({ value: String(termId), label: term.name });
    }

    return (
        <>
            <Settings>
                <SelectControl
                    __next40pxDefaultSize
                    __nextHasNoMarginBottom
                    label={__("Taxonomy", "copy-to-clipboard")}
                    value={taxonomy}
                    options={(taxonomies ?? []).filter(({ visibility }) => visibility?.public !== false).map(({ slug, name }) => ({ value: slug, label: name }))}
                    onChange={(value) => setAttributes({ taxonomy: value, termId: 0 })}
                />
                <ComboboxControl
                    __next40pxDefaultSize
                    __nextHasNoMarginBottom
                    label={__("Term", "copy-to-clipboard")}
                    help={__("Without a term, the title of the archive being viewed is shown.", "copy-to-clipboard")}
                    value={termId ? String(termId) : null}
                    options={options}
                    onFilterValueChange={setSearch}
                    onChange={(value) => setAttributes({ termId: Number(value) || 0 })}
                />
            </Settings>
            <h2 {...useBlockProps()}>{term ? <a href="#term" onClick={(event) => event.preventDefault()}>{term.name}</a> : __("Term title", "copy-to-clipboard")}</h2>
        </>
    );
}

for (const [metadata, edit] of [
    [copyButton, CopyButton],
    [copyIcon, CopyIcon],
    [icon, Icon],
    [socialShare, SocialShare],
    [termTitle, TermTitle],
]) {
    registerBlockType(metadata, { edit, save: () => null });
}
