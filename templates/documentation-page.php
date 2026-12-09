<?php
// GHWP "Help Center" – Basic In-Site Documentation
/** @var array{0: Gebruederheitz\Wordpress\AdminPage\AdminPage} $args */
[$page] = $args; ?>
<style>
    html, body {
        scroll-behavior: smooth;
    }

    h1.ghwp-docs-title {
        font-size: 1.8rem;
        margin-bottom: 3rem;
        padding-top: 1rem;
    }

    .ghwp-docs-section {
        position: relative;
        padding: 0 1vw;
        overflow-x: auto;
    }

    h2.ghwp-docs-section,
    h3.ghwp-docs-section {
        margin: 5rem 0 2rem 0;
    }

    h2.ghwp-docs-section {
        border-bottom: 1px solid #15a;
        color: #15a;
        font-size: 1.5rem;
        padding-bottom: 1rem;
        padding-left: 1rem;
        scroll-margin-block-start: 5rem;
    }

    .back-to-top {
        position: absolute;
        right: 1rem;
        text-decoration: none;
        top: 0;
    }

    #top {
        scroll-margin-block-start: 5rem;
    }

    .ghwp-invisible-anchor:active,
    .ghwp-invisible-anchor:focus-visible,
    .ghwp-invisible-anchor:focus {
        outline: none;
    }

    #wpbody-content {
        padding-bottom: 15vh;
    }
    <?php
        $styles = apply_filters('ghwp_filter_documentation_page_styles', '', $page);
        // Only "</style" can end the element early. Written as "<\/style", it
        // means the same inside a CSS string, and all other CSS stays intact.
        echo is_string($styles) ? str_ireplace('</style', '<\/style', $styles) : '';
    ?>
</style>
<h1 class="ghwp-docs-title"><?= esc_html($page->getTitle()) ?></h1>

<ul id="top">
<?php foreach ($page->getSections() as $i => $section): ?>
    <li>
        <a href="#section-<?= esc_attr((string) $i) ?>"><?= esc_html($section->getTitle()) ?></a>
    </li>
<?php endforeach; ?>
</ul>

<?php foreach ($page->getSections() as $i => $section): ?>
    <div class="ghwp-docs-section">
        <h2 id="section-<?= esc_attr((string) $i) ?>" class="ghwp-docs-section"><?= esc_html($section->getTitle()) ?></h2>
        <a href="#top" class="back-to-top">^ back to top</a>
        <?php $section->render($page); ?>
    </div>
<?php endforeach; ?>
