# Changelog

## v3.0.0

Requires Drupal 11.5 and PHP 8.3 or later. Sites on Drupal 10 should stay on
v1.2.

### Changed: who can view and edit menus

The module no longer changes access to menus and custom menu links. Until v1.2
it did so for every menu on the site, through `hook_menu_access()` and
`hook_menu_link_content_access()`. Drupal core's own rules now apply. As before,
only users with the *Administer menus and menu links* permission can edit or
delete them.

| | Until v1.2 | From v3.0.0 |
|---|---|---|
| View a menu entity | Nobody, not even administrators | Menu administrators |
| View the label of a menu | Nobody, not even administrators | Everyone |
| View a custom menu link entity | Everyone, including anonymous visitors | Menu administrators |
| Edit a custom link to a page you cannot open | Menu administrators | Menu administrators who also have *Link to any page* |
| Access given by other modules, for example per menu | Blocked | Works |

Viewing an entity means reading it directly, for example through JSON:API or in
an autocomplete field. It does not affect which links show in a menu block.

Check these before updating:

- Autocomplete fields that offer custom menu links no longer list them for users
  who are not menu administrators.
- Clients that read custom menu links through JSON:API need the *Administer
  menus and menu links* permission.
- Menu administrators may need *Link to any page* to edit some links.
- If another module gives access to menus, check that it gives what you expect.

### Changed: alias lookup links

- If no node has the alias, the link goes to the address itself. Before, a
  number in the second part of the address was read as a node ID: the link went
  to an unrelated node, or was hidden.
- An alias of something other than a node, such as a user, no longer leads to
  the node with the same ID.
- Links that do not go to a node now keep their options, such as a fragment or a
  CSS class.
- For classes that extend `AliasLookupMenuLink`: the constructor has a new
  `$requestStack` argument, `create()` is inherited from core, methods have
  types, and `assembleAliasByFieldValue()`, `getInternalPathFromRoute()` and
  `generateInternalPath()` are gone.

### Fixed

- The query string of the current page became part of the link.
- PHP warnings on pages with a short address, and a crash if a placeholder has
  an unknown action.
- The help page tried to show a README that was not in the release.

### Added

- The Node and Path alias modules are now declared as dependencies.
- A help topic, a README and automated tests.
