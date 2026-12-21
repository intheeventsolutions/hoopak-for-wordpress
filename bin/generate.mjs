// Writes includes/contract.php and readme.txt from contract.json,
// readme.template.txt and the version in the main plugin file.
// With --check, changes nothing and fails if either is out of date.
import { readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const root = join(import.meta.dirname, '..');
const read = (path) => readFileSync(join(root, path), 'utf8');
const check = process.argv.includes('--check');

const contract = JSON.parse(read('contract.json'));
const version = /^ \* Version:\s+(\d+\.\d+\.\d+)$/m.exec(
  read('hoopak-australian-business-chatbot.php'),
)?.[1];
if (!version) throw new Error('No version in the main plugin file');

const CONSTANTS = {
  PRODUCT_NAME: 'productName',
  MARKETING_URL: 'marketingUrl',
  SIGNUP_URL: 'signupUrl',
  SHARE_URL: 'shareUrl',
  TERMS_URL: 'termsUrl',
  PRIVACY_URL: 'privacyUrl',
  SUPPORT_EMAIL: 'supportEmail',
  SHARE_SCREEN: 'shareScreen',
  COPY_LINK_LABEL: 'copyLinkLabel',
  ID_PATTERN: 'chatbotIdPattern',
  ID_MAX: 'chatbotIdMax',
  PAGE_PATTERN: 'pagePattern',
  PAGE_MAX: 'pageMax',
  PAGES_MAX: 'pagesMax',
};
const php = (value) => {
  if (Number.isInteger(value)) return String(value);
  if (typeof value !== 'string') throw new Error('The contract is missing a value');
  return `'${value.replace(/\\/g, '\\\\').replace(/'/g, "\\'")}'`;
};

const contractPhp = `<?php
/**
 * Written by bin/generate.mjs from contract.json. Don't edit it by hand.
 *
 * @package Hoopak_Australian_Business_Chatbot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AUBIZCHAT_APP_ORIGIN', ${php(contract.appOrigin)} );
${Object.entries(CONSTANTS)
  .map(([name, key]) => `define( 'AUBIZCHAT_${name}', ${php(contract[key])} );`)
  .join('\n')}
`;

const readme = read('readme.template.txt').replace(/\{\{(\w+)\}\}/g, (_, key) => {
  const value = key === 'version' ? version : contract[key];
  if (typeof value !== 'string') throw new Error(`Nothing for {{${key}}} in the readme`);
  return value;
});

let stale = false;
for (const [path, text] of [
  ['includes/contract.php', contractPhp],
  ['readme.txt', readme],
]) {
  if (check) {
    if (read(path) !== text) {
      console.error(`${path} is out of date. Run: npm run generate`);
      stale = true;
    }
  } else writeFileSync(join(root, path), text);
}
if (stale) process.exit(1);
console.log(check ? 'Generated files are up to date.' : 'Wrote includes/contract.php and readme.txt.');
