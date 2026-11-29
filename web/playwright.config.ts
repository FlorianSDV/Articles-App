import net from 'node:net'
import { defineConfig, devices } from '@playwright/test'

const portAttempts = 10

function readPort(name: string, fallback: number): number {
  const raw = process.env[name]
  if (raw === undefined || raw === '') {
    return fallback
  }

  const port = Number(raw)
  if (!Number.isInteger(port) || port < 1 || port > 65535) {
    throw new Error(`${name} must be a TCP port, received ${JSON.stringify(raw)}.`)
  }

  return port
}

function canListen(port: number, host: string): Promise<boolean> {
  return new Promise((resolve) => {
    const server = net.createServer()
    server.unref()
    server.once('error', (error: Error & { code?: string }) => {
      if (error.code === 'EADDRNOTAVAIL' || error.code === 'EAFNOSUPPORT') {
        resolve(true)
        return
      }
      resolve(false)
    })
    server.listen(port, host, () => {
      server.close(() => resolve(true))
    })
  })
}

// The dev server may be on 127.0.0.1 or on localhost as ::1. Either one means the port is taken.
async function portIsFree(port: number): Promise<boolean> {
  return await canListen(port, '127.0.0.1') && await canListen(port, '::1')
}

async function findOpenPorts(apiStart: number, webStart: number): Promise<{ apiPort: number, webPort: number }> {
  for (let attempt = 0; attempt < portAttempts; attempt++) {
    const apiPort = apiStart + attempt
    const webPort = webStart + attempt
    if (apiPort > 65535 || webPort > 65535) {
      continue
    }

    if (await portIsFree(apiPort) && await portIsFree(webPort)) {
      if (attempt > 0) {
        console.error(
          `API port ${apiStart} or UI port ${webStart} is in use. Playwright is using ${apiPort} and ${webPort}.`,
        )
      }
      return { apiPort, webPort }
    }
  }

  throw new Error(
    `No free API and UI ports after ${portAttempts} attempts, starting at ${apiStart} and ${webStart}.`,
  )
}

// Workers load this file again. The first load keeps the chosen ports in the environment,
// otherwise a worker sees the servers from this run as busy and picks the next pair.
function rememberPorts(ports: { apiPort: number, webPort: number }): void {
  process.env.API_PORT = String(ports.apiPort)
  process.env.WEB_PORT = String(ports.webPort)
  process.env.PLAYWRIGHT_PORTS_LOCKED = '1'
}

const apiPort = readPort('API_PORT', 8000)
const webPort = readPort('WEB_PORT', 5173)
const ports = process.env.PLAYWRIGHT_PORTS_LOCKED === '1'
  ? { apiPort, webPort }
  : await findOpenPorts(apiPort, webPort)
rememberPorts(ports)

export default defineConfig({
  testDir: './e2e',
  fullyParallel: false,
  workers: 1,
  forbidOnly: true,
  use: {
    baseURL: `http://127.0.0.1:${ports.webPort}`,
    trace: 'on-first-retry',
  },
  webServer: [
    {
      command: 'bash ../scripts/e2e-api.sh',
      url: `http://127.0.0.1:${ports.apiPort}/api/health`,
      reuseExistingServer: false,
      timeout: 120_000,
      env: {
        API_PORT: String(ports.apiPort),
        WEB_PORT: String(ports.webPort),
      },
    },
    {
      // Vite refuses a second dev server for this project unless the lock is bypassed.
      command: 'npm run dev -- --bypass-lock',
      url: `http://127.0.0.1:${ports.webPort}`,
      reuseExistingServer: false,
      timeout: 120_000,
      env: {
        API_PORT: String(ports.apiPort),
        WEB_PORT: String(ports.webPort),
        WEB_HOST: '127.0.0.1',
      },
    },
  ],
  projects: [
    {
      name: 'chromium',
      use: { ...devices['Desktop Chrome'] },
    },
  ],
})
