<?php

namespace Gebruederheitz\Wordpress\AdminPage\Documentation;

use Gebruederheitz\Wordpress\AdminPage\AdminPage;
use Gebruederheitz\Wordpress\AdminPage\AdminPageSectionInterface;
use Gebruederheitz\Wordpress\AdminPage\Helper\WordPress;

class DocumentationMenu extends AdminPage
{
    public const MENU_SLUG = 'ghwp-help';

    protected const MENU_LOCATION = 'themes.php';

    protected const MENU_TITLE = 'Theme-Help';

    protected const MENU_TITLE_NAMESPACE = 'ghwp';

    /**
     * @param array<AdminPageSectionInterface>|null $sections
     */
    public function __construct(
        ?array $sections = [],
        ?string $title = null,
        ?string $overridePath = null,
        ?bool $processGenericSections = false,
    ) {
        parent::__construct(
            static::MENU_SLUG,
            $title ?: 'Help for the /ghWP theme',
            static::MENU_LOCATION,
            static::MENU_TITLE,
            $overridePath,
            static::MENU_TITLE_NAMESPACE,
        );

        WordPress::getInstance()->addAction('admin_menu', [
            $this,
            'onAdminMenu',
        ]);

        if (!empty($sections)) {
            $this->addSections($sections);
        }

        if ($processGenericSections) {
            $this->processGenericSections();
        }
    }
}
