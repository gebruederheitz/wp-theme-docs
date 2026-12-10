<?php
    /**
     * @var array{0: \Gebruederheitz\Wordpress\AdminPage\AdminPage, 1: \Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Shortcodes} $args
     * @var \Gebruederheitz\Wordpress\AdminPage\AdminPage $page
     * @var \Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Shortcodes $shortcodes
     */
    [$page, $shortcodes] = $args;
?>
<table class="wp-list-table widefat striped table-view-list">
    <thead>
    <tr>
        <th><?= esc_html__('Shortcode', $page->getI18nNamespace()) ?></th>
        <th colspan="2"><?= esc_html__('Parameter', $page->getI18nNamespace()) ?></th>
        <th><?= esc_html__('Beschreibung', $page->getI18nNamespace()) ?></th>
        <th><?= esc_html__('Beispiele', $page->getI18nNamespace()) ?></th>
    </tr>
    </thead>
    <tbody>
    <?php
        foreach ($shortcodes->getDocumentedShortcodes() as $doc) {
            $shortcodes->renderRow($doc);
        }
    ?>
    </tbody>
</table>
