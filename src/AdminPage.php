<?php

namespace Gebruederheitz\Wordpress\AdminPage;

use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\DocumentationSection;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Generic;
use Gebruederheitz\Wordpress\AdminPage\Helper\AttributeReader;
use Gebruederheitz\Wordpress\AdminPage\Helper\FilterResult;
use Gebruederheitz\Wordpress\AdminPage\Helper\WordPress;
use ReflectionException;

class AdminPage
{
    /**
     * @hook ghwp_filter_documentation_sections: Classes with DocumentationSection attributes.
     */
    public const HOOK_DOC_SECTIONS = 'ghwp_filter_documentation_sections';

    /**
     * @hook ghwp_filter_documentation_page_styles: CSS added to the page's <style> element; receives the page as second argument.
     */
    public const HOOK_PAGE_STYLES = 'ghwp_filter_documentation_page_styles';

    protected const HOOK_SECTIONS_PREFIX = 'ghwp_filter_sections_';

    protected const DEFAULT_OVERRIDE_PATH = 'template-parts/meta/docs/documentation-page.php';

    protected const PAGE_TEMPLATE_PATH =
        __DIR__ . '/../templates/documentation-page.php';

    protected string $title = 'Extras';

    protected string $menuSlug;

    protected string $menuLocation = 'themes.php';

    protected string $menuTitle;

    protected string $overridePath = '';

    protected string $i18nNamespace = 'ghwp';

    /**
     * CSS added to this page only, through addStyles().
     */
    protected string $styles = '';

    public static function factory(
        string $menuSlug,
        ?string $title = null,
        ?string $menuLocation = 'themes.php',
        ?string $menuTitle = null,
        ?string $overridePath = null,
        ?string $i18nNamespace = 'ghwp',
    ): AdminPage {
        return new AdminPage(
            $menuSlug,
            $title,
            $menuLocation,
            $menuTitle,
            $overridePath,
            $i18nNamespace,
        );
    }

    public function __construct(
        string $menuSlug,
        ?string $title = null,
        ?string $menuLocation = 'themes.php',
        ?string $menuTitle = null,
        ?string $overridePath = null,
        ?string $i18nNamespace = 'ghwp',
    ) {
        $this->menuSlug = $menuSlug;
        $this->overridePath = $overridePath ?: static::DEFAULT_OVERRIDE_PATH;
        $this->i18nNamespace = $i18nNamespace ?? $this->i18nNamespace;

        if (!empty($title)) {
            $this->title = $title;
        }

        $this->menuTitle = $menuTitle ?: $this->title;

        if (!empty($menuLocation)) {
            $this->menuLocation = $menuLocation;
        }

        WordPress::getInstance()->addAction('admin_menu', [
            $this,
            'onAdminMenu',
        ]);
    }

    /**
     * @return non-empty-string
     */
    public function getSectionsHook(): string
    {
        return self::HOOK_SECTIONS_PREFIX . $this->menuSlug;
    }

    public function addSection(AdminPageSectionInterface $section): self
    {
        WordPress::getInstance()->addFilter($this->getSectionsHook(), [
            $section,
            'onPageSections',
        ]);

        return $this;
    }

    /**
     * @param array<AdminPageSectionInterface> $sections
     */
    public function addSections(array $sections): self
    {
        $hook = $this->getSectionsHook();
        foreach ($sections as $section) {
            WordPress::getInstance()->addFilter($hook, [
                $section,
                'onPageSections',
            ]);
        }

        return $this;
    }

    public function getI18nNamespace(): string
    {
        return $this->i18nNamespace;
    }

    /**
     * @return array<AdminPageSectionInterface>
     *
     * @throws \UnexpectedValueException If a callback on the sections hook
     *     returns anything but an array of sections.
     */
    public function getSections(): array
    {
        return FilterResult::instancesOf(
            WordPress::getInstance()->applyFilters(
                $this->getSectionsHook(),
                [],
            ),
            $this->getSectionsHook(),
            AdminPageSectionInterface::class,
        );
    }

    /**
     * Adds CSS to this page's <style> element, and to no other page. Each
     * call appends to the CSS of earlier calls.
     */
    public function addStyles(string $css): self
    {
        $this->styles .= $css . "\n";

        return $this;
    }

    /**
     * The CSS for the page's <style> element: the page's own, from
     * addStyles(), then what callbacks on the page styles hook add, so they
     * can override it. "</style" is written as "<\/style", so the CSS can't
     * end the element early: it means the same inside a CSS string, and all
     * other CSS stays intact.
     *
     * @throws \UnexpectedValueException If a callback on the page styles hook
     *     returns anything but a string.
     */
    public function getPageStyles(): string
    {
        $styles = FilterResult::string(
            WordPress::getInstance()->applyFilters(
                self::HOOK_PAGE_STYLES,
                '',
                $this,
            ),
            self::HOOK_PAGE_STYLES,
        );

        return str_ireplace('</style', '<\/style', $this->styles . $styles);
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function onAdminMenu(): void
    {
        $this->registerSubmenu();
    }

    /**
     * @return void
     */
    public function renderSubmenu()
    {
        $templatePathUsed = static::PAGE_TEMPLATE_PATH;

        if (
            $overriddenTemplate = WordPress::getInstance()->locateTemplate(
                $this->overridePath,
            )
        ) {
            $templatePathUsed = $overriddenTemplate;
        }

        WordPress::getInstance()->loadTemplate($templatePathUsed, false, [
            $this,
        ]);
    }

    public function processGenericSections(): self
    {
        $sectionAttributes = $this->getGenericSections();
        $sections = array_map(function (
            DocumentationSection $sectionAttribute,
        ) {
            return new Generic($sectionAttribute);
        }, $sectionAttributes);

        $this->addSections($sections);

        return $this;
    }

    /**
     * @return array<DocumentationSection>
     * @throws ReflectionException
     */
    private function getGenericSections(): array
    {
        $annotatedClasses = FilterResult::strings(
            WordPress::getInstance()->applyFilters(self::HOOK_DOC_SECTIONS, []),
            self::HOOK_DOC_SECTIONS,
        );

        sort($annotatedClasses);

        $attributesByClass = array_map(function ($className) {
            return AttributeReader::getDocumentationSections($className);
        }, $annotatedClasses);

        return array_merge(...$attributesByClass);
    }

    protected function registerSubmenu(): void
    {
        $wordPress = WordPress::getInstance();
        $wordPress->addSubmenuPage(
            $this->menuLocation,
            $wordPress->translate($this->menuTitle, $this->i18nNamespace),
            $wordPress->translate($this->menuTitle, $this->i18nNamespace),
            'edit_posts',
            $this->menuSlug,
            [$this, 'renderSubmenu'],
        );
    }
}
