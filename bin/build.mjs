// Builds dist/australian-business-chatbot/ and its zip from a fixed list of
// files, so anything else in this folder can never reach owners.
import { execFileSync } from 'node:child_process';
import { cpSync, mkdirSync, rmSync } from 'node:fs';
import { dirname, join } from 'node:path';

const FILES = [
  'australian-business-chatbot.php',
  'uninstall.php',
  'readme.txt',
  'LICENSE',
  'includes/contract.php',
  'includes/frontend.php',
  'includes/link.php',
  'includes/options.php',
  'includes/pages.php',
  'includes/settings.php',
];
const NAME = 'australian-business-chatbot';
const root = join(import.meta.dirname, '..');
const dist = join(root, 'dist');

execFileSync('node', [join(root, 'bin', 'generate.mjs'), '--check'], { stdio: 'inherit' });
rmSync(dist, { recursive: true, force: true });
for (const file of FILES) {
  mkdirSync(dirname(join(dist, NAME, file)), { recursive: true });
  cpSync(join(root, file), join(dist, NAME, file));
}
execFileSync('zip', ['-qrX', `${NAME}.zip`, NAME], { cwd: dist });
console.log(`Built dist/${NAME}.zip with ${FILES.length} files.`);
