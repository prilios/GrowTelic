<?php
if (! defined('ABSPATH')) {
    exit;
}

define('GROWTELIC_TILES_VERSION', '0.1.0');

add_action('after_setup_theme', 'growtelic_tiles_setup');

function growtelic_tiles_setup()
{
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
}
