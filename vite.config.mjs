import { defineConfig } from "vite";
import autoprefixer from "autoprefixer";
import postcss from "postcss";
import * as sass from "sass-embedded";
import wpPot from "wp-pot";
import path from "node:path";
import fs from "node:fs/promises";

// WordPress enqueues every file directly, so each one is built on its own as a
// plain script: an IIFE bundle can only have a single entry.
const SCRIPTS = {
    frontend: ["dev/js/copy-to-clipboard-frontend.js", "assets/js/copy-to-clipboard-frontend.js"],
    builder: ["dev/builder/index.jsx", "assets/js/copy-to-clipboard-builder.js"],
    block: ["src/blocks/copy-to-clipboard/index.js", "assets/blocks/copy-to-clipboard/index.js"],
    pxlabsc2cCopy: ["dev/js/pxlabsc2c-copy.js", "assets/js/pxlabsc2c-copy.js"],
    pxlabsc2cBlocks: ["src/blocks/pxlabsc2c/index.jsx", "assets/blocks/pxlabsc2c/index.js"],
    proEditor: ["dev/pro/editor.jsx", "Pro/assets/editor.js"],
    proFrontend: ["dev/pro/frontend.js", "Pro/assets/frontend.js"],
    proRules: ["dev/pro/rules/frontend.js", "Pro/assets/rules.js"],
};

const STYLES = {
    "dev/scss/frontend.scss": "assets/css/copy-to-clipboard-frontend.css",
    "dev/scss/pxlabsc2c-copy.scss": "assets/css/pxlabsc2c-copy.css",
    "dev/scss/builder.scss": "assets/css/copy-to-clipboard-builder.css",
    "dev/scss/survey.scss": "assets/css/copy-to-clipboard-survey.css",
    "dev/scss/sdk.scss": "assets/css/copy-to-clipboard-admin.css",
    "dev/scss/pro-rules.scss": "Pro/assets/rules.css",
};

// Provided by WordPress at runtime, never bundled. Keep in step with the
// wp_register_script() dependencies in Libs/Assets.php and Pro/Coupon.php.
const GLOBALS = {
    "@wordpress/api-fetch": "wp.apiFetch",
    "@wordpress/block-editor": "wp.blockEditor",
    "@wordpress/blocks": "wp.blocks",
    "@wordpress/components": "wp.components",
    "@wordpress/data": "wp.data",
    "@wordpress/element": "wp.element",
    "@wordpress/hooks": "wp.hooks",
    "@wordpress/i18n": "wp.i18n",
};

const staticFiles = (isProduction) => ({
    name: "copy-to-clipboard-static-files",
    // Once per build, not once per script.
    applyToEnvironment: (environment) => environment.name === "frontend",

    async buildStart() {
        for await (const file of fs.glob(["src/blocks/**/block.json", "dev/scss/**/*.scss"])) {
            this.addWatchFile(path.resolve(file));
        }
    },

    async closeBundle() {
        await fs.mkdir("assets/css", { recursive: true });
        for await (const file of fs.glob("blocks/**/block.json", { cwd: "src" })) {
            await fs.mkdir(path.dirname(path.join("assets", file)), { recursive: true });
            await fs.copyFile(path.join("src", file), path.join("assets", file));
        }

        for (const [from, to] of Object.entries(STYLES)) {
            const { css } = await sass.compileAsync(from, {
                style: isProduction ? "compressed" : "expanded",
            });
            const result = await postcss([autoprefixer]).process(css, { from, to });
            await fs.writeFile(to, result.css);
        }

        if (isProduction) {
            wpPot({
                destFile: "languages/copy-to-clipboard.pot",
                domain: "copy-to-clipboard",
                package: "Copy to Clipboard",
                src: ["*.php", "Inc/**/*.php", "Libs/**/*.php", "Pro/**/*.php"],
            });
        }
    },
});

export default defineConfig(({ mode }) => {
    const isProduction = mode === "production";

    return {
        plugins: [staticFiles(isProduction)],
        // Classic JSX: the react-jsx-runtime script only exists since WordPress 6.6.
        oxc: { jsx: { runtime: "classic", pragma: "createElement", pragmaFrag: "Fragment" } },
        environments: Object.fromEntries(
            Object.entries(SCRIPTS).map(([name, [input, output]]) => [
                name,
                {
                    consumer: "client",
                    build: {
                        outDir: path.dirname(output),
                        emptyOutDir: false,
                        target: "es2020",
                        minify: isProduction ? "oxc" : false,
                        rolldownOptions: {
                            input: path.resolve(import.meta.dirname, input),
                            external: Object.keys(GLOBALS),
                            output: { format: "iife", entryFileNames: path.basename(output), globals: GLOBALS },
                        },
                    },
                },
            ])
        ),
        builder: {
            async buildApp(builder) {
                for (const name of Object.keys(SCRIPTS)) {
                    await builder.build(builder.environments[name]);
                }
            },
        },
    };
});
