// Builds the farming-first style files into public/build-agritech:  npx vite build --config frontend-agritech/vite.config.js
import { readFileSync } from 'node:fs';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// The navy of the normal website becomes green. The second form is how Tailwind writes see-through navy.
const greens = [
    [/(?<!\\)#0c365b/gi, '#14532d'],
    [/(?<!\\)#(071f37|092946|08223a)/gi, '#0d3b20'],
    [/(?<!\\)#051627/gi, '#0a2e19'],
    [/(?<!\\)#eaf1f8/gi, '#eaf4e8'],
    [/12, ?54, ?91/g, '20, 83, 45'],
    [/7, ?31, ?55/g, '13, 59, 32'],
    [/oklab\(32\.59\d*% -?\.0277\d* -?\.0746\d*/g, 'oklab(39.25% -.0795 .0413'],
    [/oklab\(23\.51\d*% -?\.0178\d* -?\.0521\d*/g, 'oklab(31.35% -.0617 .0308'],
];

export default defineConfig({
    plugins: [
        laravel({ input: ['resources/css/app.css', 'resources/js/app.js'], buildDirectory: 'build-agritech' }),
        {
            name: 'agritech-additions',
            enforce: 'pre',
            transform(code, id) {
                const type = id.match(/\/resources\/(css|js)\/app\.\1$/)?.[1];
                return type ? code + readFileSync(new URL(`./theme.${type}`, import.meta.url)) : null;
            },
            generateBundle() {
                this.emitFile({ type: 'asset', fileName: '.gitignore', source: '*\n' });
            },
        },
        tailwindcss(),
        {
            name: 'agritech-green',
            transform: (code, id) => (id.endsWith('/resources/css/app.css') ? greens.reduce((css, [navy, green]) => css.replace(navy, green), code) : null),
        },
    ],
});
