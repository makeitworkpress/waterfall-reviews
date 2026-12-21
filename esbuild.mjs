import esbuild from 'esbuild';
import less from 'less';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));

/**
 * esbuild plugin that compiles LESS files to CSS.
 *
 * – Resolves all @import directives via the `less` compiler so esbuild
 *   never sees them (no double-resolution).
 * – Exposes every imported file in `watchFiles` so --watch mode picks up
 *   changes in partials automatically.
 */
const lessPlugin = {
    name: 'less',
    setup(build) {
        build.onLoad({ filter: /\.less$/ }, async (args) => {
            const source = await fs.promises.readFile(args.path, 'utf8');
            const dir = path.dirname(args.path);

            try {
                const result = await less.render(source, {
                    filename: args.path,
                    paths: [dir],
                    math: 'always',
                });

                return {
                    contents: result.css,
                    loader: 'css',
                    watchFiles: result.imports,
                };
            } catch (err) {
                return {
                    errors: [
                        {
                            text: err.message,
                            location: {
                                file: err.filename || args.path,
                                line: err.line,
                                column: err.column,
                            },
                        },
                    ],
                };
            }
        });
    },
};

const isWatch = process.argv.includes('--watch');

/**
 * Options shared by all builds. Watch mode skips minification and adds source maps, so
 * changes build faster and are easier to debug. Production builds are minified without maps.
 *
 * @type {import('esbuild').BuildOptions}
 */
const shared = {
    bundle: true,
    minify: !isWatch,
    sourcemap: isWatch ? 'linked' : false,
    target: ['es2018'],
    logLevel: 'info',
};

/** @type {import('esbuild').BuildOptions} */
const cssConfig = {
    ...shared,
    entryPoints: ['assets/less/waterfall-reviews.less'],
    outdir: 'assets/css',
    plugins: [lessPlugin],
    entryNames: '[name].min',
};

/** @type {import('esbuild').BuildOptions} */
const jsConfig = {
    ...shared,
    entryPoints: ['assets/scripts/waterfall-reviews.ts', 'assets/scripts/wfr-admin.ts'],
    outdir: 'assets/js',
    format: 'iife',
    entryNames: '[name].min',
};

/**
 * Block editor scripts, following the approach of WP Components.
 *
 * Each assets/scripts/blocks/{name}/edit.tsx becomes assets/js/blocks/wfr-{name}-edit.min.js.
 * The entry is a generated (virtual) module, which registers the block on the client as wfr/{name}.
 * The block settings (title, attributes, category...) are registered in PHP (Views\Blocks) and merged in by WordPress.
 */
const blocksDir = path.resolve(__dirname, 'assets/scripts/blocks');
const blockNames = fs.existsSync(blocksDir)
    ? fs
          .readdirSync(blocksDir, { withFileTypes: true })
          .filter((entry) => entry.isDirectory() && fs.existsSync(path.join(blocksDir, entry.name, 'edit.tsx')))
          .map((entry) => entry.name)
          .sort()
    : [];

const blockEntryPlugin = {
    name: 'wfr-block-entry',
    setup(build) {
        build.onResolve({ filter: /^wfr-block:/ }, (args) => ({
            path: args.path.replace('wfr-block:', ''),
            namespace: 'wfr-block',
        }));

        build.onLoad({ filter: /.*/, namespace: 'wfr-block' }, (args) => {
            const file = path.join(blocksDir, args.path, 'edit.tsx');
            return {
                contents: [
                    `import Edit from ${JSON.stringify(file)};`,
                    `const { registerBlockType, getBlockType } = window.wp.blocks;`,
                    `if (!getBlockType("wfr/${args.path}")) {`,
                    `  registerBlockType("wfr/${args.path}", { edit: Edit, save: () => null });`,
                    `}`,
                ].join('\n'),
                loader: 'tsx',
                resolveDir: __dirname,
                watchFiles: [file],
            };
        });
    },
};

/** @type {import('esbuild').BuildOptions} */
const blocksConfig = {
    ...shared,
    entryPoints: blockNames.map((name) => ({ in: `wfr-block:${name}`, out: `wfr-${name}-edit.min` })),
    outdir: 'assets/js/blocks',
    format: 'iife',
    jsx: 'transform',
    jsxFactory: 'wp.element.createElement',
    jsxFragment: 'wp.element.Fragment',
    // WordPress packages and React are provided by WordPress as the window.wp globals
    external: ['react', 'react-dom', 'react/jsx-runtime', 'react/jsx-dev-runtime', '@wordpress/*'],
    plugins: [blockEntryPlugin],
};

const configs = [cssConfig, jsConfig, blocksConfig];

if (isWatch) {
    const contexts = await Promise.all(configs.map((config) => esbuild.context(config)));
    await Promise.all(contexts.map((context) => context.watch()));
    console.log('\n👀  Watching for changes in assets/less/ and assets/scripts/ …\n');
} else {
    // Remove source maps of earlier watch builds, so they are not shipped
    for (const dir of ['assets/css', 'assets/js', 'assets/js/blocks']) {
        if (fs.existsSync(dir)) {
            fs.readdirSync(dir)
                .filter((file) => file.endsWith('.map'))
                .forEach((file) => fs.unlinkSync(path.join(dir, file)));
        }
    }

    await Promise.all(configs.map((config) => esbuild.build(config)));
}
