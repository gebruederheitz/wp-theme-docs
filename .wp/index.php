<?php
/**
 * Front controller: the docroot is .wp/, WordPress core lives in ./wordpress.
 */
define('WP_USE_THEMES', true);
require __DIR__ . '/wordpress/wp-blog-header.php';
