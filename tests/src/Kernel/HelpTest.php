<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_menu_plugins\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests the module's help page and help topic.
 */
#[Group('yse_menu_plugins')]
#[RunTestsInSeparateProcesses]
class HelpTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'help',
    'field',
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
    $this->installEntitySchema('path_alias');
    $this->installConfig(['system', 'user']);
    $this->setUpCurrentUser([], ['access help pages']);
  }

  /**
   * Requests a page and returns its HTML.
   */
  protected function getPage(string $path): string {
    $response = $this->container->get('http_kernel')->handle(Request::create($path));
    $this->assertSame(200, $response->getStatusCode());
    return (string) $response->getContent();
  }

  /**
   * Tests that the help page links to the help topic.
   */
  public function testHelpPage(): void {
    $this->assertStringContainsString(
      'href="/admin/help/topic/yse_menu_plugins.alias_lookup"',
      $this->getPage('/admin/help/yse_menu_plugins'),
    );
  }

  /**
   * Tests the help topic and its example.
   */
  public function testHelpTopic(): void {
    $html = $this->getPage('/admin/help/topic/yse_menu_plugins.alias_lookup');
    $this->assertStringContainsString('Defining a menu link that follows the current page', $html);
    $this->assertStringContainsString("_path: '/canopy/{pub_year}/bookshelf'", $html);
    $this->assertStringContainsString('Drupal\yse_menu_plugins\Plugin\Menu\AliasLookupMenuLink', $html);
  }

}
