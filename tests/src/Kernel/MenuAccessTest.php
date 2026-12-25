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
      'link' => ['uri' => 'internal:/admin/config'],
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

}
