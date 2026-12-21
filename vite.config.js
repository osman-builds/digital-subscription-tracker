import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

/**
 * Prevent @alpinejs/csp from reading Chrome-deprecated Fenced Frame globals
 * during startup globalThis enumeration while preserving strict CSP sandboxing.
 */
function alpineCspSkipDeprecatedGlobals() {
    return {
        name: 'alpine-csp-skip-deprecated-globals',
        transform(code, id) {
            if (!id.replaceAll('\\', '/').includes('@alpinejs/csp/')) {
                return null;
            }
            const next = code
                .replace(
                    'if (key === "styleMedia" || key === "sharedStorage")',
                    'if (key === "styleMedia" || key === "sharedStorage" || key === "fence" || key === "FencedFrameConfig" || key === "HTMLFencedFrameElement")'
                )
                .replace(
                    '"constructor",',
                    '"constructor","fence","FencedFrameConfig","HTMLFencedFrameElement",'
                );
            return next === code ? null : { code: next, map: null };
        },
    };
}

export default defineConfig({
    plugins: [
        alpineCspSkipDeprecatedGlobals(),
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    build: {
        target: 'es2022',
    },
});
