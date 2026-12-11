<?php

declare(strict_types=1);

namespace Drupal\iframe_title_filter\Plugin\Filter;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\filter\Attribute\Filter;
use Drupal\filter\FilterProcessResult;
use Drupal\filter\Plugin\FilterBase;
use Drupal\filter\Plugin\FilterInterface;

/**
 * Stands in for the legacy module's filter, using its plugin ID.
 *
 * @Filter(
 *   id = "filter_iframe_title",
 *   title = @Translation("Add missing titles to iFrames (legacy)"),
 *   type = Drupal\filter\Plugin\FilterInterface::TYPE_TRANSFORM_REVERSIBLE,
 *   weight = 100
 * )
 */
#[Filter(
  id: 'filter_iframe_title',
  title: new TranslatableMarkup('Add missing titles to iFrames (legacy)'),
  type: FilterInterface::TYPE_TRANSFORM_REVERSIBLE,
  weight: 100
)]
class LegacyFilteriFrameTitle extends FilterBase {

  /**
   * {@inheritdoc}
   */
  public function process($text, $langcode) {
    return new FilterProcessResult($text);
  }

}
