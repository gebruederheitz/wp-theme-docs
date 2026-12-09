<?php

namespace Gebruederheitz\Wordpress\AdminPage\Documentation\Section;

use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\ShortcodeDocumentation;
use Gebruederheitz\Wordpress\AdminPage\AdminPageSectionInterface;
use Gebruederheitz\Wordpress\AdminPage\Helper\AttributeReader;
use Gebruederheitz\Wordpress\AdminPage\Helper\FilterResult;
use Gebruederheitz\Wordpress\AdminPage\AbstractAdminPageSection;
use Gebruederheitz\Wordpress\AdminPage\Helper\WordPress;

class Shortcodes extends AbstractAdminPageSection implements
    AdminPageSectionInterface
{
    /**
     * @hook ghwp_filter_documented_shortcodes: Classes with ShortcodeDocumentation annotations.
     */
    public const HOOK_SHORTCODE_DOCS = 'ghwp_filter_documented_shortcodes';

    protected string $title = 'Available Shortcodes';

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
        return __DIR__ . '/../../../templates/shortcodes.php';
    }

    protected function getOverridePath(): string
    {
        return 'template-parts/meta/docs/shortcodes.php';
    }

    /**
     * @return list<ShortcodeDocumentation> Registered classes without the
     *     attribute are skipped.
     *
     * @throws \ReflectionException If a registered class doesn't exist.
     * @throws \UnexpectedValueException If a callback on the hook returns
     *     anything but an array of class names.
     */
    public function getDocumentedShortcodes(): array
    {
        $annotatedShortcodeClasses = FilterResult::strings(
            WordPress::getInstance()->applyFilters(
                self::HOOK_SHORTCODE_DOCS,
                [],
            ),
            self::HOOK_SHORTCODE_DOCS,
        );

        sort($annotatedShortcodeClasses);

        $docs = array_map(function ($className) {
            return AttributeReader::getShortcodeDocumentation($className);
        }, $annotatedShortcodeClasses);

        return array_values(
            array_filter(
                $docs,
                fn(?ShortcodeDocumentation $doc) => $doc !== null,
            ),
        );
    }

    public function renderRow(ShortcodeDocumentation $doc): void
    {
        WordPress::getInstance()->loadTemplate(
            __DIR__ . '/../../../templates/shortcode-table-row.php',
            false,
            [$doc],
        );
    }
}
