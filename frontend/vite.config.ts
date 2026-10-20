import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'

export default defineConfig({
  plugins: [vue()],
  server: {
    port: 5173,
    strictPort: true,
    // Preserve explicit local and Cloudflare tunnel hostnames; never allow arbitrary hosts.
    allowedHosts: ['localhost', '127.0.0.1', 'sitaradev.my.id'],
  },
})
