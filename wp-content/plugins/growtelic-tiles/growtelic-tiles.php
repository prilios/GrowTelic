<?php
/**
 * Plugin Name: GrowTelic Tiles
 * Description: Multi-tenant hospitality tiles micro-app with QR, weather proxy, and custom roles.
 * Version: 0.1.0
 * Author: GrowTelic
 */

if (! defined('ABSPATH')) {
    exit;
}

if (! defined('GROWTELIC_TILES_PATH')) {
    define('GROWTELIC_TILES_PATH', plugin_dir_path(__FILE__));
    define('GROWTELIC_TILES_URL', plugin_dir_url(__FILE__));
}

class GrowTelic_Tiles_Plugin
{
    const POST_TYPE = 'property';
    const QR_ROUTE = 'growtelic-qr';
    const WEATHER_ROUTE = 'growtelic-weather';
    const REST_NAMESPACE = 'growtelic/v1';

    public function __construct()
    {
        add_action('init', [$this, 'register_post_type']);
        add_action('init', [$this, 'add_rewrite_rules']);
        add_filter('query_vars', [$this, 'register_query_vars']);
        add_filter('template_include', [$this, 'load_public_template']);
        add_action('template_redirect', [$this, 'handle_qr_route']);
        add_action('rest_api_init', [$this, 'register_rest_routes']);
        add_action('init', [$this, 'register_roles']);
        add_filter('acf/location/rule_types', [$this, 'acf_location_rule_types']);
        add_filter('acf/location/rule_values/growtelic_property_editor', [$this, 'acf_location_rule_values']);
        add_filter('acf/location/rule_match/growtelic_property_editor', [$this, 'acf_location_rule_match'], 10, 3);

        add_action('acf/save_post', [$this, 'assign_property_to_editor']);
        add_action('pre_get_posts', [$this, 'restrict_property_editor_query']);
        add_filter('user_has_cap', [$this, 'filter_property_editor_caps'], 10, 4);
    }

    public function register_post_type()
    {
        $labels = [
            'name' => __('Properties', 'growtelic'),
            'singular_name' => __('Property', 'growtelic'),
        ];

        $capabilities = [
            'edit_post' => 'edit_property',
            'read_post' => 'read_property',
            'delete_post' => 'delete_property',
            'edit_posts' => 'edit_properties',
            'edit_others_posts' => 'edit_others_properties',
            'publish_posts' => 'publish_properties',
            'read_private_posts' => 'read_private_properties',
            'delete_posts' => 'delete_properties',
            'delete_private_posts' => 'delete_private_properties',
            'delete_published_posts' => 'delete_published_properties',
            'delete_others_posts' => 'delete_others_properties',
            'edit_private_posts' => 'edit_private_properties',
            'edit_published_posts' => 'edit_published_properties',
        ];

        $args = [
            'labels' => $labels,
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'supports' => ['title', 'thumbnail'],
            'capability_type' => ['property', 'properties'],
            'capabilities' => $capabilities,
            'map_meta_cap' => true,
            'rewrite' => ['slug' => 'property'],
            'show_in_rest' => true,
        ];

        register_post_type(self::POST_TYPE, $args);
    }

    public function add_rewrite_rules()
    {
        add_rewrite_rule('^go/([^/]+)/?$', 'index.php?growtelic_property=$matches[1]', 'top');
        add_rewrite_rule('^qr/([^/]+)\\.png$', 'index.php?growtelic_qr=$matches[1]', 'top');
    }

    public function register_query_vars($vars)
    {
        $vars[] = 'growtelic_property';
        $vars[] = 'growtelic_qr';
        return $vars;
    }

    public function load_public_template($template)
    {
        $slug = get_query_var('growtelic_property');
        if (! $slug) {
            return $template;
        }

        $property = $this->get_property_by_slug($slug);
        if (! $property) {
            return $this->render_404();
        }

        $theme_template = locate_template(['go-property.php', 'growtelic-go.php']);
        if ($theme_template) {
            $template_path = $theme_template;
        } else {
            $plugin_template = plugin_dir_path(__FILE__) . 'templates/public-tiles.php';
            if (! file_exists($plugin_template)) {
                return $template;
            }
            $template_path = $plugin_template;
        }

        global $post;
        $post = $property;
        setup_postdata($post);

        include $template_path;
        wp_reset_postdata();
        exit;
    }

    private function render_404()
    {
        status_header(404);
        nocache_headers();
        include get_404_template();
        exit;
    }

    public function handle_qr_route()
    {
        $slug = get_query_var('growtelic_qr');
        if (! $slug) {
            return;
        }

        $property = $this->get_property_by_slug($slug);
        if (! $property) {
            status_header(404);
            exit;
        }

        $qr = new GrowTelic_QR_Generator();
        $png = $qr->generate_png($this->get_public_url($slug));

        header('Content-Type: image/png');
        header('Cache-Control: public, max-age=86400');
        echo $png;
        exit;
    }

    public function register_rest_routes()
    {
        register_rest_route(self::REST_NAMESPACE, '/property/(?P<slug>[a-z0-9\-]+)/', [
            'methods' => 'GET',
            'callback' => [$this, 'rest_property'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route(self::REST_NAMESPACE, '/weather/(?P<slug>[a-z0-9\-]+)/', [
            'methods' => 'GET',
            'callback' => [$this, 'rest_weather'],
            'permission_callback' => '__return_true',
        ]);
    }

    public function rest_property($request)
    {
        $slug = $request->get_param('slug');
        $property = $this->get_property_by_slug($slug);
        if (! $property) {
            return new WP_Error('not_found', __('Property not found', 'growtelic'), ['status' => 404]);
        }

        $data = GrowTelic_Tiles_Data::for_property($property);
        return rest_ensure_response($data);
    }

    public function rest_weather($request)
    {
        $slug = $request->get_param('slug');
        $property = $this->get_property_by_slug($slug);
        if (! $property) {
            return new WP_Error('not_found', __('Property not found', 'growtelic'), ['status' => 404]);
        }

        $proxy = new GrowTelic_Weather_Proxy();
        $coords = GrowTelic_Tiles_Data::get_coordinates($property);
        if (! $coords) {
            return new WP_Error('missing_coords', __('Weather coordinates missing', 'growtelic'), ['status' => 422]);
        }

        $forecast = $proxy->fetch($coords['lat'], $coords['lng']);
        return rest_ensure_response($forecast);
    }

    private function get_property_by_slug($slug)
    {
        $args = [
            'name' => sanitize_title($slug),
            'post_type' => self::POST_TYPE,
            'post_status' => 'publish',
            'numberposts' => 1,
        ];

        $posts = get_posts($args);
        if (empty($posts)) {
            return null;
        }

        return $posts[0];
    }

    private function get_public_url($slug)
    {
        return home_url('/go/' . $slug);
    }

    public function register_roles()
    {
        if (! get_role('property_editor')) {
            add_role(
                'property_editor',
                __('Property Editor', 'growtelic'),
                [
                    'read' => true,
                    'edit_property' => true,
                    'edit_properties' => true,
                    'read_property' => true,
                    'upload_files' => true,
                ]
            );
        }

        $admin = get_role('administrator');
        if ($admin) {
            $caps = [
                'edit_property',
                'read_property',
                'delete_property',
                'edit_others_properties',
                'publish_properties',
                'read_private_properties',
                'edit_properties',
            ];
            foreach ($caps as $cap) {
                $admin->add_cap($cap);
            }
        }
    }

    public function assign_property_to_editor($post_id)
    {
        if (get_post_type($post_id) !== self::POST_TYPE) {
            return;
        }

        if (! function_exists('get_field')) {
            return;
        }

        $user = get_field('property_editor_user', $post_id);
        if (! $user) {
            return;
        }

        $current_user_id = is_array($user) ? $user['ID'] : $user;

        $assigned = get_users([
            'role' => 'property_editor',
            'meta_key' => 'growtelic_property_id',
            'meta_value' => $post_id,
            'exclude' => [$current_user_id],
            'fields' => 'ID',
        ]);

        foreach ($assigned as $editor_id) {
            delete_user_meta($editor_id, 'growtelic_property_id');
        }

        update_user_meta($current_user_id, 'growtelic_property_id', $post_id);
    }

    public function restrict_property_editor_query($query)
    {
        if (! is_admin() || ! $query->is_main_query()) {
            return;
        }

        if ($query->get('post_type') !== self::POST_TYPE) {
            return;
        }

        $user = wp_get_current_user();
        if (! in_array('property_editor', (array) $user->roles, true)) {
            return;
        }

        $property_id = intval(get_user_meta($user->ID, 'growtelic_property_id', true));
        if ($property_id) {
            $query->set('p', $property_id);
        } else {
            $query->set('post__in', [0]);
        }
    }

    public function filter_property_editor_caps($allcaps, $caps, $args, $user)
    {
        if (! in_array('property_editor', (array) $user->roles, true)) {
            return $allcaps;
        }

        $property_id = intval(get_user_meta($user->ID, 'growtelic_property_id', true));
        if (! $property_id) {
            return $allcaps;
        }

        if (! isset($args[2])) {
            return $allcaps;
        }

        if (intval($args[2]) === $property_id) {
            if (isset($caps[0]) && in_array($caps[0], ['edit_post', 'edit_property', 'read_post', 'read_property', 'edit_published_properties'], true)) {
                $allcaps['edit_property'] = true;
                $allcaps['edit_published_properties'] = true;
                $allcaps['read_property'] = true;
            }
        } else {
            foreach (['edit_property', 'delete_property', 'publish_properties', 'edit_properties'] as $cap) {
                if (isset($allcaps[$cap])) {
                    $allcaps[$cap] = false;
                }
            }
        }

        return $allcaps;
    }

    public function acf_location_rule_types($choices)
    {
        $choices['GrowTelic']['growtelic_property_editor'] = __('Property Editor (GrowTelic)', 'growtelic');
        return $choices;
    }

    public function acf_location_rule_values($choices)
    {
        $editors = get_users(['role' => 'property_editor']);
        foreach ($editors as $editor) {
            $choices[$editor->ID] = $editor->display_name;
        }
        return $choices;
    }

    public function acf_location_rule_match($result, $rule, $screen)
    {
        if (! isset($screen['user_id'])) {
            return $result;
        }

        if ($rule['value'] == $screen['user_id']) {
            return true;
        }

        return false;
    }
}

class GrowTelic_Tiles_Data
{
    public static function for_property($property)
    {
        $id = is_object($property) ? $property->ID : $property;
        $brand = [
            'name' => self::get_field('brand_name', $id),
            'logo' => self::get_field('brand_logo', $id),
            'primary' => self::get_field('brand_primary_color', $id),
        ];

        $tiles = self::get_tiles($id);
        $map = self::get_coordinates($property);
        $weather = [
            'city' => self::get_field('weather_city', $id),
        ];

        $links = [
            'policies' => self::get_field('policies_url', $id),
            'menu_pdf' => self::get_field('menu_pdf_url', $id),
            'breakfast_menu_pdf' => self::get_field('breakfast_menu_pdf_url', $id),
        ];

        $contact = [
            'phone' => self::get_field('contact_phone', $id),
            'whatsapp' => self::get_field('contact_whatsapp_url', $id),
            'email' => self::get_field('contact_email', $id),
            'address' => self::get_field('contact_address', $id),
        ];

        return [
            'slug' => get_post_field('post_name', $id),
            'brand' => $brand,
            'language' => [
                'default' => 'en',
                'supported' => ['en', 'el'],
            ],
            'tiles' => $tiles,
            'map' => $map,
            'weather' => $weather,
            'links' => $links,
            'contact' => $contact,
        ];
    }

    public static function get_tiles($id)
    {
        $raw_tiles = self::get_field('tiles', $id);
        if (! is_array($raw_tiles)) {
            return [];
        }

        usort($raw_tiles, function ($a, $b) {
            return intval($a['order']) <=> intval($b['order']);
        });

        $tiles = [];
        foreach ($raw_tiles as $tile) {
            if (empty($tile['enabled'])) {
                continue;
            }

            $type = isset($tile['tile_type']) ? $tile['tile_type'] : 'custom';
            $tile_data = [
                'type' => $type,
                'enabled' => (bool) $tile['enabled'],
                'order' => intval($tile['order']),
                'title_el' => $tile['title_el'] ?? '',
                'title_en' => $tile['title_en'] ?? '',
                'body_el' => $tile['body_el'] ?? '',
                'body_en' => $tile['body_en'] ?? '',
            ];

            switch ($type) {
                case 'checkin':
                    $tile_data['data'] = [
                        'checkin_time' => self::get_field('checkin_time', $id),
                        'checkout_time' => self::get_field('checkout_time', $id),
                    ];
                    break;
                case 'policies':
                    $tile_data['data'] = [
                        'url' => self::get_field('policies_url', $id),
                    ];
                    break;
                case 'breakfast':
                    $tile_data['data'] = [
                        'hours' => self::get_field('breakfast_hours', $id),
                        'menu_pdf' => self::get_field('breakfast_menu_pdf_url', $id),
                    ];
                    break;
                case 'wifi':
                    $tile_data['data'] = [
                        'ssid' => self::get_field('wifi_ssid', $id),
                        'password' => self::get_field('wifi_password', $id),
                    ];
                    break;
                case 'menu':
                    $tile_data['data'] = [
                        'menu_pdf' => self::get_field('menu_pdf_url', $id),
                    ];
                    break;
                case 'map':
                    $coords = self::get_coordinates($id);
                    $tile_data['data'] = $coords ? $coords : [];
                    $tile_data['data']['poi_json_url'] = self::get_field('poi_json_url', $id);
                    break;
                case 'weather':
                    $coords = self::get_coordinates($id);
                    $tile_data['data'] = $coords ? $coords : [];
                    $tile_data['data']['city'] = self::get_field('weather_city', $id);
                    break;
                case 'contact':
                    $tile_data['data'] = [
                        'phone' => self::get_field('contact_phone', $id),
                        'whatsapp' => self::get_field('contact_whatsapp_url', $id),
                        'email' => self::get_field('contact_email', $id),
                        'address' => self::get_field('contact_address', $id),
                    ];
                    break;
                case 'faq':
                    $tile_data['data'] = [
                        'items' => self::get_field('faq_items', $id),
                    ];
                    break;
                case 'upsells':
                    $tile_data['data'] = [
                        'items' => self::get_field('upsells', $id),
                    ];
                    break;
                default:
                    $tile_data['data'] = [];
                    break;
            }

            $tiles[] = $tile_data;
        }

        return $tiles;
    }

    public static function get_coordinates($property)
    {
        $id = is_object($property) ? $property->ID : $property;
        $lat = self::get_field('lat', $id);
        $lng = self::get_field('lng', $id);
        if (! $lat || ! $lng) {
            return null;
        }
        return [
            'lat' => floatval($lat),
            'lng' => floatval($lng),
            'zoom' => intval(self::get_field('map_zoom', $id) ?: 14),
        ];
    }

    public static function get_field($key, $post_id)
    {
        if (function_exists('get_field')) {
            $value = get_field($key, $post_id);
            if ($value !== null) {
                return $value;
            }
        }
        return get_post_meta($post_id, $key, true);
    }
}

class GrowTelic_QR_Generator
{
    public function generate_png($url)
    {
        if (! class_exists('Endroid\\QrCode\\QrCode')) {
            require_once __DIR__ . '/includes/class-phpqrcode.php';
            return GrowTelic_PHPQRCode::pngString($url, false, 'L', 6, 1);
        }

        $qrCode = new Endroid\\QrCode\\QrCode($url);
        $qrCode->setSize(512);
        return $qrCode->writeString();
    }
}

class GrowTelic_Weather_Proxy
{
    const CACHE_KEY = 'growtelic_weather_';
    const CACHE_TTL = 10800; // 3 hours

    public function fetch($lat, $lng)
    {
        $cache_key = self::CACHE_KEY . md5($lat . '|' . $lng);
        $cached = get_transient($cache_key);
        if ($cached) {
            return $cached;
        }

        $args = [
            'timeout' => 10,
        ];

        $params = [
            'latitude' => $lat,
            'longitude' => $lng,
            'current_weather' => true,
            'hourly' => 'temperature_2m,weathercode',
        ];

        $url = 'https://api.open-meteo.com/v1/forecast?' . http_build_query($params);
        $response = wp_remote_get($url, $args);
        if (is_wp_error($response)) {
            return $response;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        if (! $data) {
            return new WP_Error('invalid_response', __('Invalid weather response', 'growtelic'));
        }

        set_transient($cache_key, $data, self::CACHE_TTL);
        return $data;
    }
}

require_once __DIR__ . '/includes/class-phpqrcode.php';
require_once __DIR__ . '/includes/class-template-tags.php';

new GrowTelic_Tiles_Plugin();
