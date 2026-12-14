import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

export default defineConfig({
  plugins: [react()],
  // /api requests are forwarded to Laravel, so no URL is hard-coded and there is no CORS setup.
  server: { proxy: { '/api': 'http://127.0.0.1:8001' } },
})
