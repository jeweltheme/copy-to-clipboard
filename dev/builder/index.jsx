import { createElement, createRoot, render, useState } from "@wordpress/element";
import apiFetch from "@wordpress/api-fetch";
import { Button, Notice, TextControl } from "@wordpress/components";
import { __ } from "@wordpress/i18n";
import { ButtonControls, ButtonPreview } from "../../src/shared/button.jsx";
import { buildShortcode } from "../../src/shared/shortcode.js";
import metadata from "../../src/blocks/copy-to-clipboard/block.json";

const DEFAULTS = Object.fromEntries(Object.keys(metadata.attributes).map((name) => [name, ""]));
const NEW = { id: 0, title: "", attributes: DEFAULTS };
const API = "/copy-to-clipboard/v1/buttons";

function Builder() {
    const [buttons, setButtons] = useState(window.copy2clipButtons);
    // The button in the form, id 0 until it is saved.
    const [button, setButton] = useState(NEW);
    const [dirty, setDirty] = useState(false);
    const [busy, setBusy] = useState(false);
    const [notice, setNotice] = useState(null);

    const change = (changes) => {
        setButton((current) => ({ ...current, ...changes }));
        setDirty(true);
    };

    const open = (next) => {
        if (dirty && !window.confirm(__("Discard the changes you have not saved?", "copy-to-clipboard"))) {
            return;
        }
        setButton({ ...next, attributes: { ...DEFAULTS, ...next.attributes } });
        setDirty(false);
        setNotice(null);
    };

    const request = (options, done) => {
        setBusy(true);
        apiFetch(options)
            .then(done)
            .catch((error) => setNotice({ status: "error", text: error.message }))
            .finally(() => setBusy(false));
    };

    const save = () =>
        request({ path: API, method: "POST", data: button }, (saved) => {
            setButtons((list) =>
                list.some(({ id }) => id === saved.id)
                    ? list.map((item) => (item.id === saved.id ? saved : item))
                    : [...list, saved]
            );
            setButton({ ...saved, attributes: { ...DEFAULTS, ...saved.attributes } });
            setDirty(false);
            setNotice({ status: "success", text: __("Button saved.", "copy-to-clipboard") });
        });

    const remove = ({ id, title }) => {
        const question = __('Delete "%s"? Its shortcode will show nothing anymore.', "copy-to-clipboard");
        if (!window.confirm(question.replace("%s", title))) {
            return;
        }
        request({ path: `${API}/${id}`, method: "DELETE" }, () => {
            setButtons((list) => list.filter((item) => item.id !== id));
            if (button.id === id) {
                setButton(NEW);
                setDirty(false);
            }
            setNotice({ status: "success", text: __("Button deleted.", "copy-to-clipboard") });
        });
    };

    const idShortcode = (id) => `[copy2clip id="${id}"]`;

    return (
        <div className="copy-to-clipboard-builder">
            <p className="copy-to-clipboard-builder__intro">
                {__(
                    "Set up a copy button, save it, then paste its shortcode into any post, page or widget.",
                    "copy-to-clipboard"
                )}
            </p>
            {notice && (
                <Notice status={notice.status} onRemove={() => setNotice(null)}>
                    {notice.text}
                </Notice>
            )}
            <section className="copy-to-clipboard-builder__card">
                <header className="copy-to-clipboard-builder__header">
                    <h2>{__("Your buttons", "copy-to-clipboard")}</h2>
                    <Button variant="secondary" onClick={() => open(NEW)}>
                        {__("Add new button", "copy-to-clipboard")}
                    </Button>
                </header>
                {!buttons.length && (
                    <p>{__("No buttons saved yet. Set up your first one below.", "copy-to-clipboard")}</p>
                )}
                <ul className="copy-to-clipboard-builder__list">
                    {buttons.map((item) => (
                        <li key={item.id} className={item.id === button.id ? "is-current" : undefined}>
                            <strong>
                                {item.title}
                                {item.id === button.id && <em>{__("Editing", "copy-to-clipboard")}</em>}
                            </strong>
                            <ButtonPreview attributes={{ text_to_copied: idShortcode(item.id), layout: "inline" }} />
                            <span className="copy-to-clipboard-builder__actions">
                                <Button variant="link" onClick={() => open(item)}>
                                    {__("Edit", "copy-to-clipboard")}
                                </Button>
                                <Button
                                    variant="link"
                                    onClick={() =>
                                        open({
                                            ...item,
                                            id: 0,
                                            /* translators: %s: name of the copied button */
                                            title: __("%s (copy)", "copy-to-clipboard").replace("%s", item.title),
                                        })
                                    }
                                >
                                    {__("Duplicate", "copy-to-clipboard")}
                                </Button>
                                <Button variant="link" isDestructive disabled={busy} onClick={() => remove(item)}>
                                    {__("Delete", "copy-to-clipboard")}
                                </Button>
                            </span>
                        </li>
                    ))}
                </ul>
            </section>
            <div className="copy-to-clipboard-builder__editor">
                <section className="copy-to-clipboard-builder__card">
                    <h2>
                        {button.id ? __("Edit button", "copy-to-clipboard") : __("New button", "copy-to-clipboard")}
                    </h2>
                    <div className="copy-to-clipboard-builder__name">
                        <TextControl
                            label={__("Name", "copy-to-clipboard")}
                            help={__("Only you see it, in the list of your buttons.", "copy-to-clipboard")}
                            value={button.title}
                            onChange={(title) => change({ title })}
                            __next40pxDefaultSize
                            __nextHasNoMarginBottom
                        />
                    </div>
                    <ButtonControls
                        attributes={button.attributes}
                        setAttributes={(changes) => change({ attributes: { ...button.attributes, ...changes } })}
                    />
                    {/* Stays in view: the form is longer than the screen. */}
                    <div className="copy-to-clipboard-builder__actions copy-to-clipboard-builder__save">
                        <Button
                            variant="primary"
                            onClick={save}
                            isBusy={busy}
                            disabled={busy || (!dirty && !!button.id)}
                        >
                            {button.id
                                ? __("Save changes", "copy-to-clipboard")
                                : __("Save button", "copy-to-clipboard")}
                        </Button>
                        {dirty && <span>{__("You have unsaved changes.", "copy-to-clipboard")}</span>}
                    </div>
                </section>
                <div className="copy-to-clipboard-builder__output">
                    <section className="copy-to-clipboard-builder__card">
                        <h2>{__("Preview", "copy-to-clipboard")}</h2>
                        <div className="copy-to-clipboard-builder__stage">
                            <ButtonPreview attributes={button.attributes} />
                        </div>
                    </section>
                    <section className="copy-to-clipboard-builder__card">
                        <h2>{__("Shortcode", "copy-to-clipboard")}</h2>
                        <p>
                            {button.id
                                ? __(
                                      "Paste this into any post, page or widget. Changes you save here show everywhere it is used.",
                                      "copy-to-clipboard"
                                  )
                                : __(
                                      "Paste this into any post, page or widget. Or save the button: you get a short shortcode and can change the button later in one place.",
                                      "copy-to-clipboard"
                                  )}
                        </p>
                        <ButtonPreview
                            attributes={{
                                text_to_copied: button.id ? idShortcode(button.id) : buildShortcode(button.attributes),
                            }}
                        />
                    </section>
                </div>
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
