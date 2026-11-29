import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import { defineConfig, loadEnv } from 'vite'

const apiRoot = new URL('../api', import.meta.url).pathname

function devPort(name: 'API_PORT' | 'WEB_PORT', fallback: number, env: Record<string, string>): number {
  const raw = (process.env[name] ?? env[name] ?? '').trim()

  if (raw === '') {
    return fallback
  }

  if (!/^\d+$/.test(raw) || String(Number(raw)) !== raw) {
    throw new Error(`${name} must be an integer from 1 to 65535.`)
  }

  const port = Number(raw)

  if (port < 1 || port > 65535) {
    throw new Error(`${name} must be an integer from 1 to 65535.`)
  }

  return port
}

export default defineConfig(({ mode }) => {
  const env = {
    ...loadEnv(mode, apiRoot, 'API_'),
    ...loadEnv(mode, apiRoot, 'WEB_'),
  }
  const apiPort = devPort('API_PORT', 8000, env)
  const webPort = devPort('WEB_PORT', 5173, env)

  return {
    plugins: [react(), tailwindcss()],
    resolve: {
      alias: {
        '@': new URL('./src', import.meta.url).pathname,
      },
    },
    server: {
      host: process.env.WEB_HOST,
      port: webPort,
      strictPort: true,
      proxy: {
        '/api': `http://127.0.0.1:${apiPort}`,
        '/sanctum': `http://127.0.0.1:${apiPort}`,
      },
    },
  }
})
