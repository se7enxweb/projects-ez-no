# projects-ez-no: site changelog

## 2026-12-10: main rebuilt on the Exponential kernel history

- The site now runs Exponential 6.0.15. `main` was replaced by a branch that starts at the kernel's tag
  `v6.0.11`, adds the site's own files in one commit, and merges the kernel's 6.0.15 commit (`ffdcb8ff6ffc`) the way
  the upgrade tool does. Future kernel upgrades are fast-forward merges of the kernel's own history.
- The site's earlier history is kept as tags: `pre-rebuild-defcc2b362` (the old `main`) and
  `pre-rebuild-6d1e62bab6` (the first import).
- That earlier history was rewritten on 2026-12-09 to take out settings files that held passwords
  (`settings/override/site.ini.append.php`, the siteaccess `site.ini.append.php` files and their `~` copies,
  `superuser.ini.append.php`) and a hard-coded credential in `extension/ezprojects/bin/php/post-commit.php`.
  Clones made before that date still hold the old history: delete them and clone again.
- Settings with passwords, keys or tokens are never committed; each install keeps them in its own
  `settings/override` files, listed in `.git/info/exclude`.
