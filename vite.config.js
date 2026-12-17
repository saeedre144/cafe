import { defineConfig } from "vite";
import vue from "@vitejs/plugin-vue";
import laravel from "laravel-vite-plugin";
import tailwindcss from "@tailwindcss/vite";
export default defineConfig({
    plugins: [
        laravel({
            input: ["resources/css/app.css", "resources/js/app.js"],
            refresh: true,
        }),
        vue(),
        tailwindcss(),
    ],
    build: {
        minify: true,
        cssMinify: true,
        rollupOptions: {
            output: {
                entryFileNames: "js/[name]-[hash].js",
                chunkFileNames: "js/[name]-[hash].js",
                assetFileNames: (a) =>
                    a.names[0]?.endsWith(".css")
                        ? "css/[name]-[hash][extname]"
                        : a.names[0]?.endsWith(".webp")
                          ? "images/[name]-[hash][extname]"
                          : "fonts/[name]-[hash][extname]",
            },
        },
    },
});
