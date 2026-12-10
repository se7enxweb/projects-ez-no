# projects-ez-no

The site files of **projects.exponential.earth** (and projects.se7enx.com, extension(s)., design(s)., plugin(s).
ezpublish.se7enx.com, soap.projects. and edit.projects.): its own extensions, designs and settings.

## What is here, and what is not

- **Here:** only the site's own paths: the site extensions (`extension/ezprojects*`, `extension/syndication` is
  its own repository), `settings/override/`, the site's siteaccesses, `clr`, `g` and two old logos.
- **Not here:** the Exponential kernel. It comes from
  [se7enxweb/exponential](https://github.com/se7enxweb/exponential) and is installed and upgraded with xne
  (Exponential Network) and Composer. The site runs Exponential 6.0.15.
- **Never here:** settings with passwords, keys or tokens. Each installation keeps them in its own
  `settings/override/` files, listed in its `.git/info/exclude`.

## How an installation is laid out

The live checkout is a git repository whose own branch starts at the kernel's tag `v6.0.11` and carries the site
files as one commit on top; xne merges each new kernel commit into it (its git method). It has two remotes:

- `exponential`: the kernel, se7enxweb/exponential (fetch only).
- `site`: this repository, for site commits.

## History

- The earlier history (the whole tree with the kernel inside) is kept as the tags `pre-rebuild-defcc2b362` and
  `pre-rebuild-6d1e62bab6`.
- That history was rewritten on 2026-12-09 to take out settings files with passwords and a hard-coded credential.
  Clones made before that date still hold the old history: delete them and clone again.
- See `SITE-CHANGELOG.md`.
