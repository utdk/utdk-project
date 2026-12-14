<?php

declare(strict_types=1);

namespace Drupal\utexas\Install\Tasks;

use Drupal\Core\Extension\Install\TasksInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\utexas\Form\InstallationOptions;
use Drupal\utexas\InstallationHelper;

/**
 * Install tasks for the UTexas installation profile.
 */
class InstallTasks implements TasksInterface {

  use StringTranslationTrait;

  /**
   * Implements getTasks.
   */
  public function getTasks(array &$install_state): array {
    return [
      'utexas_installation_options' => [
        'display_name' => $this->t('Installation options'),
        'display' => TRUE,
        'type' => 'form',
        'function' => InstallationOptions::class,
      ],
      'utexas_install_features' => [
        'display' => FALSE,
        'type' => 'batch',
        'run' => INSTALL_TASK_RUN_IF_NOT_COMPLETED,
        'function' => [InstallTasks::class, 'installFeatures'],
      ],
      'utexas_install_demo_content' => [
        'display' => FALSE,
        'type' => 'batch',
        'run' => INSTALL_TASK_RUN_IF_NOT_COMPLETED,
        'function' => [InstallTasks::class, 'installDemoContent'],
      ],
      'utexas_install_cleanup' => [
        'display' => FALSE,
        'type' => 'batch',
        'run' => INSTALL_TASK_RUN_IF_NOT_COMPLETED,
        'function' => [InstallTasks::class, 'installCleanup'],
      ],
    ];
  }

  /**
   * Implements alter.
   */
  public function alter(array &$tasks, array $install_state): void {
    \Drupal::keyValue('utexas_install_tasks')->set('alter', 'ran');
  }

  /**
   * Batch install selected News/Event/Profile/Scheduled Transitions modules.
   */
  public static function installFeatures(&$install_state) {
    $state = \Drupal::state();
    if ($state->get('utexas_installation_options.install_news', FALSE)) {
      // We allow non-dependency injection calls.
      // phpcs:ignore
      \Drupal::service('module_installer')->install([
        'utnews',
        'utnews_content_type_news',
        'utnews_block_type_news_listing',
        'utnews_readonly',
        'utnews_view_listing_page',
        'utnews_vocabulary_authors',
        'utnews_vocabulary_categories',
        'utnews_vocabulary_tags',
        'utnews_overrides',
      ]);
    }
    if ($state->get('utexas_installation_options.install_event', FALSE)) {
      // We allow non-dependency injection calls.
      // phpcs:ignore
      \Drupal::service('module_installer')->install([
        'utevent',
        'utevent_content_type_event',
        'utevent_block_type_event_listing',
        'utevent_readonly',
        'utevent_view_listing_page',
        'utevent_vocabulary_location',
        'utevent_vocabulary_tags',
        'utevent_overrides',
      ]);
    }
    if ($state->get('utexas_installation_options.install_profile', FALSE)) {
      // We allow non-dependency injection calls.
      // phpcs:ignore
      \Drupal::service('module_installer')->install([
        'utprof',
        'utprof_content_type_profile',
        'utprof_block_type_profile_listing',
        'utprof_readonly',
        'utprof_view_profiles',
        'utprof_vocabulary_groups',
        'utprof_vocabulary_tags',
        'utprof_overrides',
      ]);
    }
    if ($state->get('utexas_installation_options.install_scheduled_transitions', FALSE)) {
      // We allow non-dependency injection calls.
      // phpcs:ignore
      \Drupal::service('module_installer')->install([
        'utexas_scheduled_transitions',
      ]);
    }
  }

  /**
   * Batch installation of demo content.
   *
   * This installs specific demo content, then invokes any implementations of
   * hook_utexas_demo_content().
   */
  public static function installDemoContent(&$install_state) {
    // Note: the equivalent can be achieved during a drush site installation:
    // drush si utexas utexas_installation_options.default_content=NULL -y .
    $create_default_content = \Drupal::state()->get('utexas_installation_options.default_content', FALSE);
    if ($create_default_content) {
      InstallationHelper::installFooterContent();
      InstallationHelper::installHeaderContent();
      InstallationHelper::installSocialLinks();
      $state = \Drupal::state();
      if ($state->get('utexas_installation_options.install_news', FALSE)) {
        // We allow non-dependency injection calls.
        // phpcs:ignore
        \Drupal::service('module_installer')->install(['utnews_demo_content']);
      }
      if ($state->get('utexas_installation_options.install_event', FALSE)) {
        // We allow non-dependency injection calls.
        // phpcs:ignore
        \Drupal::service('module_installer')->install(['utevent_demo_content']);
      }
      if ($state->get('utexas_installation_options.install_profile', FALSE)) {
        // We allow non-dependency injection calls.
        // phpcs:ignore
        \Drupal::service('module_installer')->install(['utprof_demo_content']);
      }
    }
  }

  /**
   * Perform final cleanup tasks.
   */
  public static function installCleanup(&$install_state) {
    // Set default country and timezone after form completion.
    \Drupal::configFactory()
      ->getEditable('system.date')
      ->set('timezone.default', 'America/Chicago')
      ->set('country.default', 'US')->save();
    // Reset installation options to ensure they cannot re-run.
    \Drupal::state()->delete('utexas_installation_options.default_content');
    \Drupal::state()->delete('utexas_installation_options.install_profile');
    \Drupal::state()->delete('utexas_installation_options.install_event');
    \Drupal::state()->delete('utexas_installation_options.install_news');
    \Drupal::state()->delete('utexas_installation_options.install_scheduled_transitions');
  }

}
