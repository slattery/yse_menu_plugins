<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_menu_plugins\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\system\Entity\Menu;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests who can manage menus and custom menu links.
 */
#[Group('yse_menu_plugins')]
#[RunTestsInSeparateProcesses]
class MenuAccessTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'node',
    'path_alias',
    'link',
    'menu_link_content',
    'yse_menu_plugins',
  ];

  /**
   * A menu.
   */
  protected Menu $menu;

  /**
   * A custom link in the menu, to a page only some administrators can open.
   */
  protected MenuLinkContent $link;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('menu_link_content');
    $this->installConfig(['system', 'user']);
    // The first user has every permission, so don't test with it.
    $this->createUser();
    $this->menu = Menu::create(['id' => 'test', 'label' => 'Test']);
    $this->menu->save();
    $this->link = MenuLinkContent::create([
      'title' => 'Test',
      'link' => ['uri' => 'internal:/admin/reports/status'],
      'menu_name' => 'test',
    ]);
    $this->link->save();
  }

  /**
   * Tests that only menu administrators can edit and delete.
   */
  public function testEditAndDelete(): void {
    $admin = $this->createUser(['administer menu', 'link to any page']);
    $visitor = $this->createUser();
    foreach ([$this->menu, $this->link] as $entity) {
      foreach (['update', 'delete'] as $operation) {
        $this->assertTrue($entity->access($operation, $admin));
        $this->assertFalse($entity->access($operation, $visitor));
      }
    }
  }

  /**
   * Tests that menu administrators can view menus and their labels.
   */
  public function testViewMenu(): void {
    $admin = $this->createUser(['administer menu']);
    $visitor = $this->createUser();
    $this->assertTrue($this->menu->access('view', $admin));
    $this->assertFalse($this->menu->access('view', $visitor));
    $this->assertTrue($this->menu->access('view label', $visitor));
  }

  /**
   * Tests that only menu administrators can view custom menu link entities.
   */
  public function testViewLink(): void {
    $this->assertTrue($this->link->access('view', $this->createUser(['administer menu'])));
    $this->assertFalse($this->link->access('view', $this->createUser()));
  }

  /**
   * Tests that editing a link requires access to the page it goes to.
   */
  public function testEditLinkToRestrictedPage(): void {
    $this->assertFalse($this->link->access('update', $this->createUser(['administer menu'])));
    $this->assertTrue($this->link->access('update', $this->createUser([
      'administer menu',
      'administer site configuration',
    ])));
  }

}
