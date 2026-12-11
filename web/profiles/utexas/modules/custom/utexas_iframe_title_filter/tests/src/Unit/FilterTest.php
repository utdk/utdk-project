<?php

declare(strict_types=1);

namespace Drupal\Tests\utexas_iframe_title_filter\Unit;

use PHPUnit\Framework\Attributes\Group;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\filter\Plugin\Filter\FilterHtml;
use Drupal\utexas_iframe_title_filter\Plugin\Filter\FilteriFrameTitle;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @coversDefaultClass \Drupal\utexas_iframe_title_filter\Plugin\Filter\FilteriFrameTitle
 * @group filter
 */
#[Group('filter')]
class FilterTest extends UnitTestCase {
  /**
   * The filter_html class.
   *
   * @var \Drupal\filter\Plugin\Filter\FilterHtml
   */
  protected $filter;

  /**
   * The utexas_iframe_title_filter class.
   *
   * @var \Drupal\utexas_iframe_title_filter\Plugin\Filter\FilteriFrameTitle
   */
  protected $iframeFilter;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $container = new ContainerBuilder();
    \Drupal::setContainer($container);
    $container->set('string_translation', self::getStringTranslationStub());
    // First run text through the filter_html filter to simulate most likely
    // use case.
    $configuration['settings'] = [
      'allowed_html' => '<iframe src title width height><a href> <p> <em> <strong> <cite> <blockquote> <code> <ul> <ol> <li> <dl> <dt> <dd> <br> <h3 id> <table class additional> <th> <tr> <td> <thead> <tbody> <tfoot>',
      'filter_html_help' => 1,
      'filter_html_nofollow' => 0,
    ];
    $this->filter = new FilterHtml($configuration, 'filter_html', ['provider' => 'test']);
    $this->filter->setStringTranslation($this->getStringTranslationStub());

    // See Drupal\Core\Plugin\PluginBase.
    $this->iframeFilter = new FilteriFrameTitle([], 'utexas_filter_iframe_title', ['provider' => 'test']);
  }

  /**
   * @covers ::process
   *
   * @dataProvider providerFilterAttributes
   *
   * @param string $html
   *   Input HTML.
   * @param string $expected
   *   The expected output string.
   */
  #[DataProvider('providerFilterAttributes')]
  public function testfilterAttributes($html, $expected) {
    $html_filter = $this->filter->filterAttributes($html);
    $result = $this->iframeFilter->process($html_filter, NULL)->getProcessedText();
    $this->assertSame($expected, $result);
  }

  /**
   * Provides data for testfilterAttributes.
   *
   * @return array
   *   An array of test data.
   */
  public static function providerFilterAttributes() {
    return [
      // Adds a title when none present, using the url host.
      [
        '<iframe src="https://test.com"></iframe>',
        '<iframe src="https://test.com" title="Embedded content from test.com"></iframe>',
      ],
      // Works with single quotes (converts).
      [
        "<iframe src='https://test.com'></iframe>",
        "<iframe src=\"https://test.com\" title=\"Embedded content from test.com\"></iframe>",
      ],
      // An existing title is not be overwritten.
      [
        '<iframe src="https://test.com" title="An existing title"></iframe>',
        '<iframe src="https://test.com" title="An existing title"></iframe>',
      ],
      // Other attributes are preserved.
      [
        '<iframe src="https://html.com" width="100%" height="500"></iframe>',
        '<iframe src="https://html.com" width="100%" height="500" title="Embedded content from html.com"></iframe>',
      ],
    ];
  }

}
