# projects-ez-no: site changelog

## 2026-12-10: a site-only repository

- `main` now holds only the site's own paths (see README.md). The kernel comes from se7enxweb/exponential through
  xne and Composer; the site runs Exponential 6.0.15.
- The site commits of the rebuild were kept; kernel commits were filtered out (a few kernel commits that touched the
  same folders remain, reduced to those paths).
- The earlier full-tree history is kept as the tags `pre-rebuild-defcc2b362` (the old `main`) and
  `pre-rebuild-6d1e62bab6` (the first import).
- That earlier history was rewritten on 2026-12-09 to take out settings files that held passwords
  (`settings/override/site.ini.append.php`, the siteaccess `site.ini.append.php` files and their `~` copies,
  `superuser.ini.append.php`) and a hard-coded credential in `extension/ezprojects/bin/php/post-commit.php`.
  Clones made before that date still hold the old history: delete them and clone again.
