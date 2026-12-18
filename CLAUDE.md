# CLAUDE.md - WordPress plugin

A small, free WordPress plugin that loads the Hoopak embed widget. The app is a separate, private repository (`hoopak`), usually beside this one. Keep the plugin small: colours, answers and behaviour belong in the app.

## This repository is public

- Never put a secret, `.env` file, customer detail, or anything from the app's repository here, except `contract.json`, which only `npm run sync` writes.
- The plugin needs no secret to build, test or run. The only one is the WordPress.org SVN password, which the maintainer types into GitHub's protected `release` environment. Never ask for it, or put it in a file or command.
- After cloning: `git config core.hooksPath .githooks`, install [gitleaks](https://github.com/gitleaks/gitleaks), and set this repository's `user.email` to a GitHub no-reply address. Never skip the hooks (`--no-verify`).
- If something leaks, replace it at its source first, then clean the history. Deleting the file isn't enough.
- Work on a branch and open a pull request. The maintainer merges.

## Commands

| Command | Purpose |
| --- | --- |
| `npm ci --ignore-scripts` | Install the test tools |
| `npm run check` | Generated files are up to date, and the unit tests |
| `npm run sync` | Update `contract.json` from the app, then the generated files. `npm run sync -- --check` only compares. Run it before every release |
| `npm run generate` | Write `includes/contract.php` and `readme.txt` |
| `npm run build` | Build the plugin and its zip in `dist/` from a fixed list of files (`bin/build.mjs`) |
| `npm run wp start` | Start a test WordPress on port 8899 with the built plugin. Log in as `admin`, `password`. It can be reached from the local network, so run `npm run wp stop` when done |
| `npm run test:e2e` | Browser tests against it. They never call the real service |
| `npm run plugin-check` | WordPress's own Plugin Check |

## Rules

- `includes/contract.php` and `readme.txt` are generated. Edit `readme.template.txt`, or change the app and sync.
- Never write a price, trial length, message limit or plan feature here. Link to the pricing page.
- Australian English, no slang, no emoji, no em dashes.
- Every function, constant and option starts with `aubizchat_`. That prefix, the option name and the address `australian-business-chatbot-by-hoopak` are permanent. The repository is called `hoopak-for-wordpress`; never rename the plugin to match it, because WordPress doesn't allow "wordpress" in a plugin's address.
- Check who is asking (`manage_options` and the nonce), validate what comes in, and escape what goes out, at the point it's printed.
- Keep the script's address and `data-bot` on one tag. The widget and the app's website check both need it.
- Nothing contacts Hoopak until the owner saves a chat link. No tracking, adverts or site-wide notices.
- Follow the [directory guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/).

## Releasing

1. Change the version in `australian-business-chatbot-by-hoopak.php`, add the change to the changelog in `readme.template.txt`, and run `npm run sync`.
2. For a new WordPress version, test on it, then change "Tested up to".
3. After the pull request is merged, tag `main` with the version, such as `1.0.1`. The Release workflow waits for the maintainer's approval, then publishes.
