import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import { fileURLToPath } from 'node:url'
export default defineConfig({
  plugins: [vue()],
  build: { outDir: process.env.SITARA_ADMIN_BUILD_DIR || '/tmp/sitara-task006-build', emptyOutDir: false,
    rollupOptions: { input: { main: fileURLToPath(new URL('../index.html', import.meta.url)), admin: fileURLToPath(new URL('../admin.html', import.meta.url)) } } },
})
