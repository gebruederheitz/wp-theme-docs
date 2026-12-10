<?php
/** @var array{0: \Gebruederheitz\Wordpress\AdminPage\AdminPage, 1: \Gebruederheitz\Wordpress\AdminPage\AdminPageSectionInterface} $args Passed by load_template(). */
[$page, $section] = $args; ?>
<p class="parent-override"><?= $section->getTitle() ?> on <?= $page->getTitle() ?></p>
