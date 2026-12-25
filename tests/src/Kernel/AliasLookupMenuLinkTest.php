<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_menu_plugins\Kernel;

use Drupal\Core\Url;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\path_alias\Entity\PathAlias;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\yse_menu_plugins\Plugin\Menu\AliasLookupMenuLink;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests the menu link that looks up its page by URL alias.
 */
#[Group('yse_menu_plugins')]
#[RunTestsInSeparateProcesses]
class AliasLookupMenuLinkTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * Takes the year from the second part of the current address.
   */
  protected const YEAR = ['parameters' => ['pub_year' => ['uri_segment' => 2]]];

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'filter',
    'text',
    'node',
    'path_alias',
    'yse_menu_plugins',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('path_alias');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'user', 'node']);
    NodeType::create(['type' => 'page', 'name' => 'Page'])->save();
    $this->setUpCurrentUser([], ['access content']);
    // Node 1 is the 2024 issue and node 2 its bookshelf.
    foreach (['/canopy/2024', '/canopy/2024/bookshelf'] as $alias) {
      $node = Node::create(['type' => 'page', 'title' => $alias, 'status' => 1]);
      $node->save();
      $this->createAlias('/node/' . $node->id(), $alias);
    }
  }

  /**
   * Creates a URL alias.
   */
  protected function createAlias(string $path, string $alias): void {
    PathAlias::create(['path' => $path, 'alias' => $alias])->save();
  }

  /**
   * Creates a menu link.
   */
  protected function createLink(array $route_parameters, array $options = []): AliasLookupMenuLink {
    return AliasLookupMenuLink::create($this->container, [], 'test', [
      'title' => '',
      'route_parameters' => $route_parameters,
      'options' => $options,
    ]);
  }

  /**
   * Returns where a link goes when it is shown on a page.
   */
  protected function getLinkUrl(string $page, string $path, array $param_options = self::YEAR, array $options = []): Url {
    $this->container->get('request_stack')->push(Request::create($page));
    try {
      return $this->createLink(['_path' => $path, '_options' => $param_options], $options)->getUrlObject();
    }
    finally {
      $this->container->get('request_stack')->pop();
    }
  }

  /**
   * Tests that the link follows the year in the address of the page.
   */
  public function testLinkToNode(): void {
    $url = $this->getLinkUrl('/canopy/2024/bookshelf', '/canopy/{pub_year}', options: ['fragment' => 'stories']);
    $this->assertSame('entity.node.canonical', $url->getRouteName());
    $this->assertSame('/canopy/2024#stories', $url->toString());

    $url = $this->getLinkUrl('/canopy/2024', '/canopy/{pub_year}/bookshelf');
    $this->assertSame(['node' => '2'], $url->getRouteParameters());
    $this->assertSame('/canopy/2024/bookshelf', $url->toString());
  }

  /**
   * Tests that the number of the part can be quoted in the YAML file.
   */
  public function testQuotedSegment(): void {
    $quoted = ['parameters' => ['pub_year' => ['uri_segment' => '2']]];
    $this->assertSame('/canopy/2024', $this->getLinkUrl('/canopy/2024', '/canopy/{pub_year}', $quoted)->toString());
  }

  /**
   * Tests that a link to unpublished content is not accessible.
   */
  public function testLinkToUnpublishedNode(): void {
    $this->assertTrue($this->getLinkUrl('/canopy/2024', '/canopy/{pub_year}')->access());
    Node::load(1)->setUnpublished()->save();
    $this->container->get('entity_type.manager')->getAccessControlHandler('node')->resetCache();
    $this->assertFalse($this->getLinkUrl('/canopy/2024', '/canopy/{pub_year}')->access());
  }

  /**
   * Tests a path without placeholders.
   */
  public function testFixedPath(): void {
    $url = $this->createLink(['_path' => '/canopy/issues'])->getUrlObject();
    $this->assertSame('/canopy/issues', $url->toString());
  }

  /**
   * Tests that the link goes to the address itself if no content has the alias.
   */
  public function testMissingAlias(): void {
    // The year must not be read as the ID of a node, so use one that exists.
    $url = $this->getLinkUrl('/canopy/1', '/canopy/{pub_year}/bookshelf', options: ['fragment' => 'top']);
    $this->assertFalse($url->isRouted());
    $this->assertSame('/canopy/1/bookshelf#top', $url->toString());
    $this->assertTrue($url->access());

    // A path with a single part.
    $this->assertSame('/issues', $this->createLink(['_path' => '/issues'])->getUrlObject()->toString());
  }

  /**
   * Tests an alias that belongs to something other than a node.
   */
  public function testAliasOfOtherPage(): void {
    // The ID of the user must not be read as the ID of a node.
    $this->createAlias('/user/1', '/canopy/2022');
    $this->assertSame('/canopy/2022', $this->getLinkUrl('/canopy/2022', '/canopy/{pub_year}')->toString());
  }

  /**
   * Tests pages whose address does not hold a year.
   */
  public function testPageWithoutYear(): void {
    $this->assertSame('/canopy/', $this->getLinkUrl('/', '/canopy/{pub_year}')->toString());
    $this->assertSame('/canopy/team', $this->getLinkUrl('/about/team', '/canopy/{pub_year}')->toString());
  }

  /**
   * Tests a page whose address is too short to hold a year.
   */
  public function testPageWithShortAddress(): void {
    $this->assertSame('/canopy/', $this->getLinkUrl('/canopy', '/canopy/{pub_year}')->toString());
  }

  /**
   * Tests that the query string of the page is not taken as part of the year.
   */
  public function testPageWithQueryString(): void {
    $this->assertSame('/canopy/2024', $this->getLinkUrl('/canopy/2024?page=1', '/canopy/{pub_year}')->toString());
  }

  /**
   * Tests that placeholders without a value are left empty.
   */
  public function testPlaceholderWithoutValue(): void {
    $unknown = ['parameters' => ['pub_year' => ['unknown' => 2]]];
    $this->assertSame('/canopy/', $this->getLinkUrl('/canopy/2024', '/canopy/{pub_year}', $unknown)->toString());
    $this->assertSame('/canopy/', $this->getLinkUrl('/canopy/2024', '/canopy/{pub_year}', [])->toString());
  }

  /**
   * Tests the link text.
   */
  public function testTitle(): void {
    $this->assertSame('Bookshelf', (string) $this->createLink(['_name' => 'Bookshelf'])->getTitle());
    $this->assertSame('Aliased Link', (string) $this->createLink([])->getTitle());
  }

  /**
   * Tests that the link is not cached, because it differs from page to page.
   */
  public function testNotCached(): void {
    $this->assertSame(0, $this->createLink([])->getCacheMaxAge());
  }

}
