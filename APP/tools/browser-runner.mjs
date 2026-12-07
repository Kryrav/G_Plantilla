import { spawn } from 'node:child_process';
import { once } from 'node:events';
import { environment } from '../playwright.config.js';

// PHP se inicia directamente: no deja procesos hijos de cmd o artisan en Windows.
const existing = await fetch(environment.APP_URL + '/up').then(() => true).catch(() => false);
if (existing) throw new Error('El puerto 8014 está ocupado. Cierra el servidor de pruebas anterior.');
const server = spawn('php', ['-S', '127.0.0.1:8014', '-t', 'public', 'tests/Browser/router.php'], { env: environment, stdio: 'ignore', windowsHide: true });
let runner;
const stop = () => { runner?.kill(); server.kill(); };
process.once('SIGINT', stop);
process.once('SIGTERM', stop);
try {
    let ready = false;
    for (let attempt = 0; attempt < 100; attempt++) {
        ready = await fetch(environment.APP_URL + '/up').then(r => r.ok).catch(() => false);
        if (ready) break;
        await new Promise(resolve => setTimeout(resolve, 100));
    }
    if (!ready) throw new Error('El servidor de pruebas no respondió.');
    runner = spawn(process.execPath, ['node_modules/@playwright/test/cli.js', 'test', ...process.argv.slice(2)], { env: environment, stdio: 'inherit', windowsHide: true });
    const [code] = await once(runner, 'exit');
    process.exitCode = code ?? 1;
} finally {
    server.kill();
}
