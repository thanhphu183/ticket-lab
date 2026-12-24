import tailwindcss from '@tailwindcss/vite'
import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'

export default defineConfig({
  plugins: [vue(), tailwindcss()],
  server: {
    port: 5180,
    // Same-origin /api in dev, exactly like nginx does in the container.
    proxy: { '/api': 'http://localhost:8000' },
  },
})
