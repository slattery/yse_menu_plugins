<?php

declare(strict_types=1);

namespace Drupal\yse_menu_plugins\Plugin\Menu;

use Drupal\Core\Menu\MenuLinkDefault;
use Drupal\Core\Menu\StaticMenuLinkOverridesInterface;
use Drupal\Core\Url;
use Drupal\path_alias\AliasManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Route;

/**
 * A menu link that finds its page by URL alias.
 *
 * The alias can have placeholders, which are filled with parts of the address
 * of the current page. The link is set up in its route_parameters:
 * - _name: The link text.
 * - _path: The alias, such as '/canopy/{pub_year}/bookshelf'.
 * - _options: (optional) Where the placeholders get their values, such as
 *   ['parameters' => ['pub_year' => ['uri_segment' => 2]]].
 */
class AliasLookupMenuLink extends MenuLinkDefault {

  /**
   * Constructs an AliasLookupMenuLink.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    StaticMenuLinkOverridesInterface $static_override,
    protected AliasManagerInterface $aliasManager,
    protected RequestStack $requestStack,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition, $static_override);
  }

  /**
   * {@inheritdoc}
   */
  public function getTitle() {
    $name = $this->pluginDefinition['route_parameters']['_name'] ?? NULL;
    // The link text comes from a module's YAML file.
    // phpcs:ignore Drupal.Semantics.FunctionT.NotLiteralString
    return $name === NULL ? $this->t('Aliased Link') : $this->t($name);
  }

  /**
   * {@inheritdoc}
   */
  public function getUrlObject($title_attribute = TRUE) {
    $config = $this->pluginDefinition['route_parameters'];
    $options = $this->pluginDefinition['options'];
    // Gives something like ['parameters' => ['pub_year' => '2023']].
    $values = array_map($this->dispatchParamGetters(...), $config['_options'] ?? []);
    $alias = $this->assembleAliasPath($config['_path'], $values);
    // This returns the alias itself if nothing has it.
    $path = $this->aliasManager->getPathByAlias($alias);
    // If the alias does not belong to a node, link to the address itself. A
    // view, a redirect or another kind of page may be there.
    if (preg_match('#^/node/(\d+)$#', $path, $matches)) {
      return new Url('entity.node.canonical', ['node' => $matches[1]], $options);
    }
    return Url::fromUri('base:' . $alias, $options);
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheMaxAge() {
    // The link depends on the address of the current page.
    return 0;
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheContexts() {
    return [];
  }

  /**
   * Gets the values of placeholders.
   *
   * @param array $params
   *   For each placeholder, an action and its argument, such as
   *   ['pub_year' => ['uri_segment' => 2]].
   *
   * @return array
   *   The values, keyed by placeholder. Placeholders with an unknown action are
   *   left out.
   */
  protected function dispatchParamGetters(array $params): array {
    $values = [];
    foreach ($params as $param => $action) {
      if (key($action) === 'uri_segment') {
        $values += $this->setParametersByUri($param, (int) $action['uri_segment']);
      }
    }
    return $values;
  }

  /**
   * Gets the value of a placeholder from the address of the current page.
   *
   * @param string $param
   *   The placeholder.
   * @param int $idx
   *   The part of the address to use. The first part is 1.
   *
   * @return array
   *   The value keyed by placeholder, or NULL if the address is too short.
   */
  protected function setParametersByUri(string $param, int $idx): array {
    // The path leaves out the query string.
    $segments = explode('/', $this->requestStack->getCurrentRequest()->getPathInfo());
    return [$param => ($segments[$idx] ?? '') ?: NULL];
  }

  /**
   * Fills the placeholders of an alias.
   *
   * @param string $template
   *   The alias with placeholders.
   * @param array $values
   *   An array with the values under 'parameters', keyed by placeholder.
   *
   * @return string
   *   The alias. Placeholders without a value are left empty.
   */
  protected function assembleAliasPath(string $template, array $values): string {
    $parameters = $values['parameters'] ?? [];
    $path = '';
    // The route compiler splits the alias into tokens, last one first.
    foreach ((new Route($template))->compile()->getTokens() as $token) {
      $path = $token[1] . ($token[0] === 'variable' ? $parameters[$token[3]] ?? '' : '') . $path;
    }
    return $path;
  }

}
