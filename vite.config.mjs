import { fileURLToPath } from 'node:url'
import { defineConfig, lazyPlugins } from 'vite-plus'
import laravel from 'laravel-vite-plugin'
import createVuePlugin from '@vitejs/plugin-vue'
import tailwindcss from '@tailwindcss/vite'

export default defineConfig({
  staged: {
    '*': 'vp check --fix',
  },
  lint: {
    ignorePatterns: ['vendor', 'node_modules', 'public'],
    options: {
      typeAware: true,
      typeCheck: true,
    },
    jsPlugins: [
      {
        name: 'vite-plus',
        specifier: 'vite-plus/oxlint-plugin',
      },
    ],
    rules: {
      'vite-plus/prefer-vite-plus-imports': 'error',
    },
  },
  fmt: {
    trailingComma: 'all',
    semi: false,
    singleQuote: true,
    printWidth: 120,
    sortPackageJson: false,
    ignorePatterns: ['public/vendor'],
  },
  plugins: lazyPlugins(() => [
    tailwindcss(),
    process.env.VITEST
      ? null
      : laravel({
          valetTls: 'gkk.test',
          input: [
            'resources/css/main.css',
            'resources/js/app.js',
            'resources/js/landing.js',
            'resources/js/live/live-overlay.js',
            'resources/js/live/control/live-control.js',
            'resources/js/live/speaker/live-speaker.js',
          ],
          refresh: true,
        }),
    createVuePlugin({
      template: {
        transformAssetUrls: {
          base: null,
          includeAbsolute: false,
        },
        compilerOptions: {
          // The rich text editor is a custom element, not a Vue component.
          isCustomElement: (tag) => tag === 'trix-editor',
        },
      },
    }),
  ]),
  test: {
    globals: true,
    environment: 'jsdom',
    include: ['tests/client/**/*.{test,spec}.{js,mjs,cjs,ts,mts,cts,jsx,tsx}'],
  },
  build: {
    chunkSizeWarningLimit: 2048,
  },
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
    },
  },
})
