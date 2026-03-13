import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import vue from "@vitejs/plugin-vue";
import { resolve } from "node:path";

export default defineConfig({
    plugins: [
        laravel({
            input: "resources/js/app.ts",
            refresh: true,
            ssr: false,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    build: {
        sourcemap: true,
        chunkSizeWarningLimit: 500,
        emptyOutDir: false,
        rollupOptions: {
            output: {
                manualChunks: {
                    utils: ["@inertiajs/vue3"],
                },
            },
        },
    },
    resolve: {
        alias: {
            "@/": resolve(__dirname, "resources/js"),
        },
    },
    server: {
        hmr: {
            overlay: false,
        },
    },
});
