import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

export default defineConfig({
  base: '/',
  plugins: [react()],
  server: {
    proxy: {
      '/api.php': 'http://127.0.0.1:8000',
      '/upload.php': 'http://127.0.0.1:8000',
      '/unlock.php': 'http://127.0.0.1:8000',
      '/add.php': 'http://127.0.0.1:8000',
      '/uploads': 'http://127.0.0.1:8000',
    },
  },
})
