<?php

declare(strict_types=1);

namespace Drupal\yse_menu_plugins\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for yse_menu_plugins.
 */
class YseMenuPluginsHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    if ($route_name !== 'help.page.yse_menu_plugins') {
      return NULL;
    }
    $topic = Url::fromRoute('help.help_topic', ['id' => 'yse_menu_plugins.alias_lookup']);
    return '<h2>' . $this->t('About') . '</h2>'
      . '<p>' . $this->t('The YSE Menu Plugins module lets other modules define menu links that depend on the address of the current page. See <a href=":topic">Defining a menu link that follows the current page</a> for details.', [':topic' => $topic->toString()]) . '</p>';
  }

}
