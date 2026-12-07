import fs from 'node:fs';
import { execFileSync } from 'node:child_process';
import { environment } from '../../playwright.config.js';

export default async function () {
    fs.mkdirSync('storage/app/private', { recursive: true });
    fs.writeFileSync(environment.DB_DATABASE, '', { flag: 'wx' });
    execFileSync('php', ['artisan', 'migrate', '--seed', '--force', '--no-interaction'], { env: environment, stdio: 'pipe' });
    execFileSync('php', ['tests/Browser/fixture.php'], { env: environment, stdio: 'pipe' });
}
