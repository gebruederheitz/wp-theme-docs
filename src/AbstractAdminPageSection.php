<?php

namespace Gebruederheitz\Wordpress\AdminPage;

use Gebruederheitz\Wordpress\AdminPage\Helper\WordPress;

abstract class AbstractAdminPageSection implements AdminPageSectionInterface
{
    abstract public function getTitle(): string;
    abstract protected function getDefaultPartial(): string;

    protected function getOverridePath(): string
    {
        return '';
    }

    public function render(AdminPage $page): void
    {
        WordPress::getInstance()->loadTemplate($this->getPartial(), false, [
            $page,
            $this,
        ]);
    }

    protected function getPartial(): string
    {
        $templatePathUsed = $this->getDefaultPartial();

        if (
            $overriddenTemplate = WordPress::getInstance()->locateTemplate(
                $this->getOverridePath(),
            )
        ) {
            $templatePathUsed = $overriddenTemplate;
        }

        return $templatePathUsed;
    }

    public function onPageSections(array $sections): array
    {
        $sections[] = $this;

        return $sections;
    }
}
