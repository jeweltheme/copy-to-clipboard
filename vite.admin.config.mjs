import { defineConfig } from "vite";
import react from "@vitejs/plugin-react";
import tailwindcss from "@tailwindcss/vite";
import path from "node:path";

// The Copy Rules app: React and Tailwind, one script and one stylesheet for wp_enqueue_*().
export default defineConfig(({ mode }) => ({
    plugins: [react(), tailwindcss()],
    // Fonts are looked up beside the stylesheet, wherever the plugin is installed.
    base: "./",
    publicDir: false,
    resolve: { alias: { "@": path.resolve(import.meta.dirname, "dev/pro/admin/src") } },
    define: { "process.env.NODE_ENV": JSON.stringify(mode) },
    build: {
        outDir: "Pro/assets",
        emptyOutDir: false,
        target: "es2020",
        cssCodeSplit: false,
        assetsInlineLimit: 0,
        rolldownOptions: {
            input: path.resolve(import.meta.dirname, "dev/pro/admin/src/main.tsx"),
            output: {
                format: "iife",
                entryFileNames: "admin.js",
                assetFileNames: (asset) => (asset.names?.[0]?.endsWith(".css") ? "admin.css" : "fonts/[name][extname]"),
            },
        },
    },
}));
