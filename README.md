# YSE Menu Plugins

## Introduction

This module lets other modules define menu links that depend on the address of
the page being read. For example, a *Bookshelf* link can go to
`/canopy/2024/bookshelf` on the pages of the 2024 issue, and to
`/canopy/2023/bookshelf` on those of the 2023 issue.

It is for menus that are not built by Views. Pathauto gives the pages reliable
addresses, but its tokens can't be used in menu links, and token support for
menus became too unstable. This module fills in the addresses instead.

## Requirements

- Drupal 11.5 or later, with the core Node and Path alias modules
- PHP 8.3 or later

Sites on Drupal 10 should stay on version 1.2.

## Installation

Install as you would any custom Drupal module. If this repository is listed in
your project's `composer.json`:

```bash
composer require slattery/yse_menu_plugins:^3.0
drush pm:install yse_menu_plugins
```

When updating from version 1.2, read [CHANGELOG.md](CHANGELOG.md) first: who can
view and edit menus has changed.

## Configuration

There are no settings. In your module's `.links.menu.yml` file, define a link
with the class `AliasLookupMenuLink`, then clear the site's caches:

```yaml
my_module.bookshelf:
  menu_name: main
  class: Drupal\yse_menu_plugins\Plugin\Menu\AliasLookupMenuLink
  route_parameters:
    _name: 'Bookshelf'
    _path: '/canopy/{pub_year}/bookshelf'
    _options:
      parameters:
        pub_year:
          uri_segment: 2
  options:
    fragment: 'reviews'
```

| Key | Meaning |
|---|---|
| `_name` | The link text |
| `_path` | The URL alias to link to, with placeholders in braces |
| `_options` | For each placeholder, the part of the current address to use. In `/canopy/2024`, part 1 is `canopy` and part 2 is `2024`. Leave out if there are no placeholders. |
| `options` | Optional: the usual link options, such as a fragment or CSS classes |

How the link behaves:

- If a node has the alias, the link goes to that node, and only shows to people
  who can view it.
- Otherwise it goes to the address itself, whether or not there is a page.
- It does not check what it takes from the address. On `/about/team`, the link
  above goes to `/canopy/team/bookshelf`. Limit the menu block to the pages
  where the links make sense.
- It is worked out again on every page, and not cached.

The [YSE Canopy](https://github.com/slattery/yse_canopy) module is a full
example. With the core Help module installed, see also
`/admin/help/topic/yse_menu_plugins.alias_lookup`.

## Maintainers

- [slattery](https://github.com/slattery)
