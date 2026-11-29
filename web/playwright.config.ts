import { defineConfig, devices } from '@playwright/test'

const apiPort = process.env.API_PORT ?? '8000'
const webPort = process.env.WEB_PORT ?? '5173'

export default defineConfig({
  testDir: './e2e',
  fullyParallel: false,
  workers: 1,
  forbidOnly: true,
  use: {
    baseURL: `http://127.0.0.1:${webPort}`,
    trace: 'on-first-retry',
  },
  webServer: [
    {
      command: 'bash ../scripts/e2e-api.sh',
      url: `http://127.0.0.1:${apiPort}/api/health`,
      reuseExistingServer: false,
      timeout: 120_000,
      env: {
        API_PORT: apiPort,
        WEB_PORT: webPort,
      },
    },
    {
      command: 'npm run dev',
      url: `http://127.0.0.1:${webPort}`,
      reuseExistingServer: false,
      timeout: 120_000,
      env: {
        API_PORT: apiPort,
        WEB_PORT: webPort,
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
