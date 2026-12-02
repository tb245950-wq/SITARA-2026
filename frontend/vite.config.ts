import vue from '@vitejs/plugin-vue'
import { configDefaults, defineConfig } from 'vitest/config'

const localBackend = process.env.SITARA_LOCAL_BACKEND_URL

export default defineConfig({
  plugins: [vue()],
  test: { exclude: [...configDefaults.exclude, 'e2e/**'] },
  server: {
    port: 5173,
    strictPort: true,
    // Preserve explicit local and Cloudflare tunnel hostnames; never allow arbitrary hosts.
    allowedHosts: ['localhost', '127.0.0.1', 'sitaradev.my.id', 'dev.sitaradev.my.id', 'staging.sitaradev.my.id'],
    ...(localBackend ? { proxy: {
      '/api': { target: localBackend },
      '/sanctum': { target: localBackend },
    } } : {}),
  },
})
