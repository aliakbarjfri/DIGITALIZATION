import { defineConfig } from 'vite';
import { copyFileSync, mkdirSync } from 'node:fs';
import { resolve } from 'node:path';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

const copyTesseractAssets = {
    name: 'copy-local-tesseract-ocr-assets',
    buildStart() {
        const root = process.cwd();
        const target = resolve(root, 'public/vendor/tesseract');
        const assets = [
            ['node_modules/tesseract.js/dist/worker.min.js', 'worker.min.js'],
            ['node_modules/tesseract.js-core/tesseract-core-lstm.wasm.js', 'tesseract-core-lstm.wasm.js'],
            ['node_modules/tesseract.js-core/tesseract-core-lstm.wasm', 'tesseract-core-lstm.wasm'],
            ['node_modules/@tesseract.js-data/eng/4.0.0_best_int/eng.traineddata.gz', 'lang/4.0.0_best_int/eng.traineddata.gz'],
        ];

        for (const [source, destination] of assets) {
            const output = resolve(target, destination);
            mkdirSync(resolve(output, '..'), { recursive: true });
            copyFileSync(resolve(root, source), output);
        }
    },
};
export default defineConfig({
    plugins: [copyTesseractAssets,
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
