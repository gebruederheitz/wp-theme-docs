<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Unit;

use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Icons;
use Gebruederheitz\Wordpress\AdminPage\Tests\Unit\Support\TestCase;

class IconsSectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->wp->themeDir = $this->fixture('themes/ghwp-fixture-child');
    }

    public function testListsSvgPartialsInTheThemeAndOneLevelBelow(): void
    {
        $list = (new Icons())->getIconList();
        sort($list);

        $this->assertSame(['arrow-right', 'social/facebook'], $list);
    }

    public function testHonoursACustomIconsPath(): void
    {
        $icons = new Icons();
        $icons->setIconsPath('/template-parts/svg/social/');

        $this->assertSame(['facebook'], $icons->getIconList());
    }

    public function testListsNothingWhenTheThemeHasNoIconPartials(): void
    {
        $icons = new Icons();
        $icons->setIconsPath('/does-not-exist/');

        $this->assertSame([], $icons->getIconList());
    }

    public function testPrettyNameUsesTheLastPathSegment(): void
    {
        $icons = new Icons();

        $this->assertSame(
            'Arrow Right',
            $icons->getIconPrettyName('arrow-right'),
        );
        $this->assertSame(
            'Facebook',
            $icons->getIconPrettyName('social/facebook'),
        );
    }
}
