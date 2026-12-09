<?php

namespace Gebruederheitz\Wordpress\AdminPage\Documentation\Section;

use Gebruederheitz\Wordpress\AdminPage\AdminPageSectionInterface;
use Gebruederheitz\Wordpress\AdminPage\AbstractAdminPageSection;
use Gebruederheitz\Wordpress\AdminPage\Helper\WordPress;

class Icons extends AbstractAdminPageSection implements
    AdminPageSectionInterface
{
    protected string $title = 'Available Icon-Partials';

    protected string $iconsPath = '/template-parts/svg/';

    public function __construct(?string $title = null)
    {
        if (!empty($title)) {
            $this->title = $title;
        }
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    protected function getDefaultPartial(): string
    {
        return __DIR__ . '/../../../templates/icons.php';
    }

    protected function getOverridePath(): string
    {
        return 'template-parts/meta/docs/icons.php';
    }

    /**
     * @return void
     */
    public function setIconsPath(string $iconsPath)
    {
        $this->iconsPath = $iconsPath;
    }

    /**
     * @return array<string> Icon slugs: paths below the icons path, without `.php`.
     */
    public function getIconList(): array
    {
        $iconDir =
            WordPress::getInstance()->getThemeFilePath() . $this->iconsPath;
        $icons = glob($iconDir . '{**/*.php,*.php}', GLOB_BRACE) ?: [];

        $escapedIconDir = preg_quote($iconDir, '/');
        $pattern = '/' . $escapedIconDir . '(.*)\.php/';

        return array_map(function (string $fullFilePath) use ($pattern) {
            return preg_filter($pattern, '$1', $fullFilePath) ?? $fullFilePath;
        }, $icons);
    }

    /**
     * @param string $iconSlug
     */
    public function getIconPrettyName($iconSlug): string
    {
        $slugTail =
            preg_filter('/(?:.*\/)?(\w+\-?+)/', "$1", $iconSlug) ?? $iconSlug;
        $parts = explode('-', $slugTail);
        $upperFirstParts = array_map('ucfirst', $parts);

        return implode(' ', $upperFirstParts);
    }
}
