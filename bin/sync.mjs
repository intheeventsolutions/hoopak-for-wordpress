// Brings contract.json up to date with the app, whose private repository is
// expected beside this one (or at APP_REPO), then writes the generated files.
// With --check, changes nothing and fails if contract.json is out of date.
import { execFileSync } from 'node:child_process';
import { existsSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const root = join(import.meta.dirname, '..');
const app = process.env.APP_REPO ?? join(root, '..', 'hoopak');
const check = process.argv.includes('--check');
if (!existsSync(join(app, 'scripts', 'plugin-contract.ts'))) {
  console.error(`No app repository with the contract exporter at ${app}. Set APP_REPO to its folder.`);
  process.exit(1);
}

const folder = mkdtempSync(join(tmpdir(), 'plugin-contract-'));
try {
  const file = join(folder, 'contract.json');
  execFileSync(
    'npm',
    [
      'run', '--silent', 'plugin:contract', '--',
      '--app', 'https://app.hoopak.com.au',
      '--marketing', 'https://hoopak.com.au',
      '--support', 'support@hoopak.com.au',
      file,
    ],
    { cwd: app, stdio: ['ignore', 'ignore', 'inherit'] },
  );
  const fresh = readFileSync(file, 'utf8');
  const target = join(root, 'contract.json');
  if (!check) writeFileSync(target, fresh);
  else if (readFileSync(target, 'utf8') !== fresh) {
    console.error('contract.json is out of date with the app. Run: npm run sync');
    process.exitCode = 1;
  } else console.log('contract.json matches the app.');
} finally {
  rmSync(folder, { recursive: true, force: true });
}
if (process.exitCode !== 1) {
  execFileSync('node', [join(root, 'bin', 'generate.mjs'), ...(check ? ['--check'] : [])], {
    stdio: 'inherit',
  });
}
