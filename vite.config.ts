import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

const jsRoot = 'resources/js';
const featureDomains = ['account', 'auth', 'identity'];
const importPrefix = String.raw`(?:@/|(?:\.\.?/)+)`;

function restrictImports(files: string[], ...patterns: string[]) {
    return {
        files: files.map((file) => `${jsRoot}/${file}`),
        rules: {
            'no-restricted-imports': [
                'error',
                {
                    patterns: patterns.map((regex) => ({
                        regex,
                        message:
                            'This import crosses a frontend ownership boundary.',
                    })),
                },
            ],
        },
    } as const;
}

function fromRoots(...roots: string[]): string {
    return `^${importPrefix}(?:${roots.join('|')})(?:/|$)`;
}

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        inertia(),
        tailwindcss(),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        wayfinder({
            // Generate route helpers for both registration settings; set in PHP so wrapper shims cannot drop it.
            command: `php -r '$_SERVER["AUTH_REGISTRATION_ENABLED"] = "true"; require "artisan";' -- wayfinder:generate`,
            formVariants: true,
        }),
    ]),
    server: {
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/vendor/**',
            ],
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'tailwind.config.js',
            'resources/js/actions/**',
            'resources/js/components/ui/*',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
        ],
        overrides: [
            restrictImports(['layouts/**'], fromRoots('pages', 'features')),
            restrictImports(
                ['components/layout/**'],
                fromRoots('pages', 'layouts', 'features'),
            ),
            restrictImports(
                ['components/shared/**'],
                fromRoots(
                    'pages',
                    'layouts',
                    'features',
                    'components/layout',
                    'layout',
                ),
            ),
            restrictImports(
                ['composables/**'],
                fromRoots('pages', 'layouts', 'features', 'components'),
            ),
            restrictImports(
                ['lib/**'],
                fromRoots(
                    'pages',
                    'layouts',
                    'features',
                    'components',
                    'composables',
                ),
            ),
            restrictImports(
                ['features/**'],
                fromRoots('pages', 'layouts', 'components/layout', 'features'),
            ),
            ...featureDomains.map((domain) => {
                const otherDomains = featureDomains.filter(
                    (other) => other !== domain,
                );

                return restrictImports(
                    [`features/${domain}/**`],
                    fromRoots(
                        'pages',
                        'layouts',
                        'components/layout',
                        ...otherDomains.map((other) => `features/${other}`),
                    ),
                    String.raw`^(?:\.\./)+(?:${otherDomains.join('|')})(?:/|$)`,
                );
            }),
        ],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            '.github/**',
            'composer.json',
            'resources/js/components/ui/*',
            'resources/views/mail/*',
            '.lerd.yaml',
            '.ai/rules/**',
            'boost.json',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
});
