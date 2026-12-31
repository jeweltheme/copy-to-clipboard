const ENTITIES = {
    "&": "&amp;",
    '"': "&quot;",
    "<": "&lt;",
    ">": "&gt;",
    "[": "&#91;",
    "]": "&#93;",
    // WordPress runs stripcslashes() on shortcode attributes.
    "\\": "&#92;",
};

/**
 * Build the [copy2clip] shortcode, leaving out the attributes still at default.
 */
export const buildShortcode = (attributes) =>
    "[copy2clip" +
    Object.entries(attributes)
        .filter(([, value]) => value)
        .map(([name, value]) => ` ${name}="${value.replace(/[&"<>[\]\\]/g, (char) => ENTITIES[char])}"`)
        .join("") +
    "]";
