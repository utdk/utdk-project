<?php

namespace Drupal\utexas_iframe_title_filter\Hook;

use Drupal\Component\Utility\Html;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for utexas_iframe_title_filter.
 */
class IframeTitleFilterHooks {

  /**
   * Implements hook_preprocess_media_oembed_iframe().
   */
  #[Hook('preprocess_media_oembed_iframe')]
  public static function preprocessMediaOembedIframe(array &$variables) {
    /** @var \Drupal\media\OEmbed\Resource $resource */
    $resource = $variables['resource'];
    $media = $variables['media'];
    $html_dom = Html::load($media);
    $iframes = $html_dom->getElementsByTagName('iframe');
    foreach ($iframes as $iframe) {
      if (!$iframe->hasAttribute('title')) {
        $title = $resource->getTitle() ?? "Embedded content from " . $resource->getProvider()->getName();
        $iframe->setAttribute('title', $title);
      }
    }
    $variables['media'] = Html::serialize($html_dom);
  }

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public static function theme() {
    return [
      'media_oembed_iframe__utexas_iframe_title_filter' => [
        'variables' => [
          'resource' => NULL,
          'media' => NULL,
          'placeholder_token' => '',
        ],
      ],
    ];
  }

  /**
   * Implements hook_theme_suggestions_alter().
   */
  #[Hook('theme_suggestions_alter')]
  public static function themeSuggestionsAlter(array &$suggestions, array $variables, $hook) {
    // Use switch so we can easily add another hook in the future.
    switch ($hook) {
      case 'media_oembed_iframe':
        $suggestions[] = $hook . '__utexas_iframe_title_filter';
        break;
    }
  }

}
