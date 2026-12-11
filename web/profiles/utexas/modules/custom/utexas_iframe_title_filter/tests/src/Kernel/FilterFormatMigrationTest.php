<?php

declare(strict_types=1);

namespace Drupal\Tests\utexas_iframe_title_filter\Kernel;

use Drupal\filter\Entity\FilterFormat;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests moving text formats from the legacy iframe_title_filter module.
 *
 * The iframe_title_filter test module in tests/modules stands in for the
 * legacy module and provides the legacy 'filter_iframe_title' plugin.
 *
 * @group utexas_iframe_title_filter
 */
#[Group('utexas_iframe_title_filter')]
#[RunTestsInSeparateProcesses]
class FilterFormatMigrationTest extends KernelTestBase {

  /**
   * The legacy filter plugin ID.
   */
  protected const LEGACY_ID = 'filter_iframe_title';

  /**
   * The new filter plugin ID.
   */
  protected const NEW_ID = 'utexas_filter_iframe_title';

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'filter'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    // Uninstalling a module clears its rows from users_data.
    $this->installSchema('user', ['users_data']);
    $this->installConfig(['filter']);
  }

  /**
   * Tests the usual path: legacy module installed, then new module installed.
   */
  public function testMigrationWithLegacyModuleInstalled(): void {
    $this->container->get('module_installer')->install(['iframe_title_filter']);

    $this->createFormat('enabled_legacy', [
      self::LEGACY_ID => ['status' => TRUE, 'weight' => 50],
    ]);
    $this->createFormat('disabled_legacy', [
      self::LEGACY_ID => ['status' => FALSE, 'weight' => -5],
    ]);
    $this->createFormat('no_legacy', [
      'filter_autop' => ['status' => TRUE, 'weight' => 0],
    ]);

    // Sanity check: the legacy module can't be uninstalled yet.
    $this->assertNotEmpty($this->container->get('module_installer')->validateUninstall(['iframe_title_filter']));

    $this->container->get('module_installer')->install(['utexas_iframe_title_filter']);

    $enabled = $this->loadFilters('enabled_legacy');
    $this->assertArrayNotHasKey(self::LEGACY_ID, $enabled);
    $this->assertTrue($enabled[self::NEW_ID]['status']);
    $this->assertSame(50, $enabled[self::NEW_ID]['weight']);
    $this->assertSame('utexas_iframe_title_filter', $enabled[self::NEW_ID]['provider']);

    $module_dependencies = FilterFormat::load('enabled_legacy')->getDependencies()['module'] ?? [];
    $this->assertNotContains('iframe_title_filter', $module_dependencies);
    $this->assertContains('utexas_iframe_title_filter', $module_dependencies);

    $disabled = $this->loadFilters('disabled_legacy');
    $this->assertArrayNotHasKey(self::LEGACY_ID, $disabled);
    $this->assertFalse($disabled[self::NEW_ID]['status']);
    $this->assertSame(-5, $disabled[self::NEW_ID]['weight']);

    $untouched = $this->loadFilters('no_legacy');
    $this->assertArrayNotHasKey(self::NEW_ID, $untouched);
    $this->assertArrayHasKey('filter_autop', $untouched);

    // The legacy module can now be uninstalled, and the formats keep the new
    // filter.
    $this->assertSame([], $this->container->get('module_installer')->validateUninstall(['iframe_title_filter']));
    $this->container->get('module_installer')->uninstall(['iframe_title_filter']);
    $this->assertTrue($this->loadFilters('enabled_legacy')[self::NEW_ID]['status']);
  }

  /**
   * Tests migrating when the legacy module's code is already gone.
   *
   * This happens if a site removes the old package with Composer before the
   * new module is installed, leaving config that points at a missing plugin.
   */
  public function testMigrationWithLegacyCodeRemoved(): void {
    $this->config('filter.format.orphaned')->setData([
      'uuid' => $this->container->get('uuid')->generate(),
      'langcode' => 'en',
      'status' => TRUE,
      'dependencies' => ['module' => ['iframe_title_filter']],
      'name' => 'Orphaned',
      'format' => 'orphaned',
      'weight' => 0,
      'filters' => [
        self::LEGACY_ID => [
          'id' => self::LEGACY_ID,
          'provider' => 'iframe_title_filter',
          'status' => TRUE,
          'weight' => 20,
          'settings' => [],
        ],
      ],
    ])->save();

    $this->container->get('module_installer')->install(['utexas_iframe_title_filter']);

    $filters = $this->loadFilters('orphaned');
    $this->assertArrayNotHasKey(self::LEGACY_ID, $filters);
    $this->assertTrue($filters[self::NEW_ID]['status']);
    $this->assertSame(20, $filters[self::NEW_ID]['weight']);
    $this->assertNotContains('iframe_title_filter', FilterFormat::load('orphaned')->getDependencies()['module'] ?? []);
  }

  /**
   * Tests that a format already using the new filter keeps its config.
   */
  public function testExistingNewFilterConfigIsKept(): void {
    $this->container->get('module_installer')->install(['iframe_title_filter']);
    // Enable the new module without running hook_install(), so a format can
    // use both filters at once.
    $this->enableModules(['utexas_iframe_title_filter']);

    $this->createFormat('both', [
      self::LEGACY_ID => ['status' => TRUE, 'weight' => 50],
      self::NEW_ID => ['status' => TRUE, 'weight' => 75],
    ]);

    $this->container->get('module_handler')->loadInclude('utexas_iframe_title_filter', 'install');
    $this->assertSame(['both'], _utexas_iframe_title_filter_migrate_formats());

    $filters = $this->loadFilters('both');
    $this->assertArrayNotHasKey(self::LEGACY_ID, $filters);
    $this->assertSame(75, $filters[self::NEW_ID]['weight']);
  }

  /**
   * Tests that hook_install() leaves formats alone during a config import.
   */
  public function testInstallSkipsDuringConfigSync(): void {
    $this->container->get('module_installer')->install(['iframe_title_filter']);
    $this->enableModules(['utexas_iframe_title_filter']);
    $this->createFormat('synced', [
      self::LEGACY_ID => ['status' => TRUE, 'weight' => 50],
    ]);

    $this->container->get('module_handler')->loadInclude('utexas_iframe_title_filter', 'install');
    utexas_iframe_title_filter_install(TRUE);

    $filters = $this->loadFilters('synced');
    $this->assertArrayHasKey(self::LEGACY_ID, $filters);
    $this->assertArrayNotHasKey(self::NEW_ID, $filters);
  }

  /**
   * Creates and saves a text format.
   *
   * @param string $id
   *   The format ID.
   * @param array $filters
   *   Filter configuration, keyed by plugin ID.
   */
  protected function createFormat(string $id, array $filters): void {
    FilterFormat::create([
      'format' => $id,
      'name' => $id,
      'filters' => $filters,
    ])->save();
  }

  /**
   * Loads a text format's stored filter configuration.
   *
   * @param string $id
   *   The format ID.
   *
   * @return array
   *   The filter configuration, keyed by plugin ID.
   */
  protected function loadFilters(string $id): array {
    $this->container->get('entity_type.manager')->getStorage('filter_format')->resetCache([$id]);
    return FilterFormat::load($id)->get('filters');
  }

}
