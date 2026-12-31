import test from "node:test";
import assert from "node:assert/strict";
import { buildShortcode } from "./shortcode.js";

test("leaves out empty attributes", () => {
    assert.equal(buildShortcode({ text_to_copied: "", tooltip: "" }), "[copy2clip]");
    assert.equal(buildShortcode({ text_to_copied: "SAVE20", tooltip: "" }), '[copy2clip text_to_copied="SAVE20"]');
});

test("escapes characters that would break the shortcode", () => {
    assert.equal(
        buildShortcode({ text_to_copied: '<a href="x">[y] & C:\\new' }),
        '[copy2clip text_to_copied="&lt;a href=&quot;x&quot;&gt;&#91;y&#93; &amp; C:&#92;new"]'
    );
});
