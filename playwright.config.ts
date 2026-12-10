import { defineConfig, devices } from '@playwright/test';

const port = 8765;
const env = [
    'APP_ENV=testing', 'APP_DEBUG=false', `APP_URL=http://127.0.0.1:${port}`,
    'DB_CONNECTION=sqlite', `DB_DATABASE=${process.cwd()}/database/e2e.sqlite`,
    'SESSION_DRIVER=file', 'CACHE_STORE=file', 'QUEUE_CONNECTION=null', 'TENANCY_MODE=single',
].join(' ');

// E2E en viewport de teléfono, contra una base SQLite propia que se recrea en cada corrida.
export default defineConfig({
    testDir: './e2e',
    fullyParallel: false,
    workers: 1,
    retries: process.env.CI ? 1 : 0,
    reporter: [['list']],
    // El servidor embebido de PHP escribe cada petición en la salida: se descarta para no ensuciar el reporte.
    use: {
        baseURL: `http://127.0.0.1:${port}`,
        trace: 'on-first-retry',
        screenshot: 'only-on-failure',
        locale: 'es-PE',
    },
    projects: [{ name: 'telefono', use: { ...devices['Pixel 7'] } }],
    webServer: {
        command: `touch database/e2e.sqlite && ${env} php artisan migrate:fresh --seed --force && ${env} php -S 127.0.0.1:${port} -t public`,
        url: `http://127.0.0.1:${port}/login`,
        reuseExistingServer: !process.env.CI,
        timeout: 120_000,
    },
});
