import { cpSync, mkdirSync, rmSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

import { build } from 'vite';

/**
 * Builds the extension into `dist/`: each script as one self-contained file (content scripts
 * cannot load modules), plus the manifest, pages and styles. Load `dist/` with
 * chrome://extensions > Load unpacked.
 */
const root = fileURLToPath(new URL('.', import.meta.url));
const dist = `${root}/dist`;
const ENTRIES = ['content', 'background', 'popup', 'options'];
const STATIC_FILES = [
    'manifest.json',
    'src/popup.html',
    'src/options.html',
    'src/ui.css',
    'src/content.css',
];

rmSync(dist, { recursive: true, force: true });
mkdirSync(dist, { recursive: true });

for (const entry of ENTRIES) {
    await build({
        configFile: false,
        logLevel: 'warn',
        root,
        resolve: { alias: { '@': `${root}/src` } },
        build: {
            outDir: dist,
            emptyOutDir: false,
            minify: false,
            lib: {
                entry: `${root}/src/${entry}.ts`,
                formats: ['iife'],
                name: `PostSensei_${entry}`,
                fileName: () => `${entry}.js`,
            },
        },
    });
}

for (const file of STATIC_FILES) {
    cpSync(`${root}/${file}`, `${dist}/${file.split('/').at(-1)}`);
}

console.log(`PostSensei extension built in ${dist}`);
