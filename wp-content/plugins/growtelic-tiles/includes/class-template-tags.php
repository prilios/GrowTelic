<?php
class GrowTelic_Template_Tags
{
    public static function get_property_data($post)
    {
        return GrowTelic_Tiles_Data::for_property($post);
    }

    public static function get_tile_translated(array $tile, $lang)
    {
        $title = self::get_translation($tile, 'title', $lang);
        $body = self::get_translation($tile, 'body', $lang);
        return [$title, $body];
    }

    public static function get_translation(array $tile, $field, $lang)
    {
        $key = $field . '_' . $lang;
        if (! empty($tile[$key])) {
            return $tile[$key];
        }

        $fallback = $field . '_en';
        if ($lang === 'en') {
            $fallback = $field . '_el';
        }

        return $tile[$fallback] ?? '';
    }

    public static function preferred_language()
    {
        $header = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? strtolower($_SERVER['HTTP_ACCEPT_LANGUAGE']) : 'en';
        if (strpos($header, 'el') === 0) {
            return 'el';
        }

        return 'en';
    }

    public static function sanitize_html($content)
    {
        return wp_kses_post($content);
    }
}
