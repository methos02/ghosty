import { defineConfig } from 'vitest/config'
import vue from '@vitejs/plugin-vue'
import path from 'node:path'
import { fileURLToPath } from 'node:url'
import { releaseHelper } from './src/core/helpers/release-helper.js'

const __dirname = path.dirname(fileURLToPath(import.meta.url))

export default defineConfig({
  plugins: [vue()],
  define: {
    __APP_VERSION__: JSON.stringify(releaseHelper.version(__dirname)),
  },
  resolve: {
    alias: {
      '@': path.resolve(__dirname, './src'),
      '&': path.resolve(__dirname, './tests'),
    },
  },
  test: {
    environment: 'jsdom',
    env: {
      VITE_GHOSTY_APP_URL: 'http://ghosty.test',
    },
    globals: true,
    globalSetup: './vitest.global-setup.js',
    setupFiles: 'vitest.setup',
  },
})
