<?php
/**
 * Template loader for GrowTelic property public page.
 */

if (! defined('ABSPATH')) {
    exit;
}

global $post;

if (! defined('GROWTELIC_TILES_PATH')) {
    wp_die(__('GrowTelic Tiles plugin is required.', 'growtelic'));
}

include GROWTELIC_TILES_PATH . 'templates/public-tiles.php';
