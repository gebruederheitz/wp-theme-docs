<?php

$obj = new class {
    use \Gebruederheitz\Wordpress\AdminPage\Documentation\Traits\WithDocumentationSection; // @phpstan-ignore traitUse.deprecatedTrait (keeps the backwards-compatible trait path covered)

    public function __construct()
    {
        $this->addDocumentation();
    }
};

$obj = new class {
    use \Gebruederheitz\Wordpress\AdminPage\Documentation\Traits\WithShortcodeDocumentation; // @phpstan-ignore traitUse.deprecatedTrait (keeps the backwards-compatible trait path covered)

    public function __construct()
    {
        $this->addDocumentation();
    }
};
