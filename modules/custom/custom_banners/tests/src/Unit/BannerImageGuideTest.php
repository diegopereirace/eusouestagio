<?php

declare(strict_types=1);

namespace Drupal\Tests\custom_banners\Unit;

use Drupal\custom_banners\BannerImageGuide;
use Drupal\Tests\UnitTestCase;

/**
 * @coversDefaultClass \Drupal\custom_banners\BannerImageGuide
 * @group custom_banners
 */
class BannerImageGuideTest extends UnitTestCase {

  /**
   * @covers ::expectedRatios
   */
  public function testHomeMobileIsThreeByFour(): void {
    $ratios = BannerImageGuide::expectedRatios('home');
    $this->assertEqualsWithDelta(828 / 1104, $ratios['mobile'], 0.0001);
    $this->assertEqualsWithDelta(1920 / 730, $ratios['desktop'], 0.0001);
  }

  /**
   * @covers ::expectedRatios
   */
  public function testPePsMobileIsFourByThree(): void {
    foreach (['para_empresas', 'para_estudantes'] as $local) {
      $ratios = BannerImageGuide::expectedRatios($local);
      $this->assertEqualsWithDelta(4 / 3, $ratios['mobile'], 0.001);
      $this->assertSame([828, 621], BannerImageGuide::recommendedPixels($local)['mobile']);
    }
  }

  /**
   * @covers ::expectedRatios
   */
  public function testQuemSomosHasNoRatioGate(): void {
    $this->assertSame([], BannerImageGuide::expectedRatios('quem_somos'));
  }

  /**
   * @covers ::recommendedPixels
   */
  public function testRecommendedPixelsMatchQuickstart(): void {
    $this->assertSame([1920, 730], BannerImageGuide::recommendedPixels('home')['desktop']);
    $this->assertSame([1800, 500], BannerImageGuide::recommendedPixels('internas')['desktop']);
    $this->assertSame([], BannerImageGuide::recommendedPixels('quem_somos'));
  }

}
