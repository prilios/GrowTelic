<?php
/** @var WP_Post $post */
$data = GrowTelic_Template_Tags::get_property_data($post);
$lang = GrowTelic_Template_Tags::preferred_language();
$brand_color = $data['brand']['primary'] ?: '#0F766E';
$slug = $data['slug'];
$mapTile = null;
$weatherTile = null;
foreach ($data['tiles'] as $tile) {
    if ($tile['type'] === 'map') {
        $mapTile = $tile;
    }
    if ($tile['type'] === 'weather') {
        $weatherTile = $tile;
    }
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> lang="<?php echo esc_attr($lang); ?>">
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo esc_html($data['brand']['name'] ?: get_the_title($post)); ?></title>
    <meta name="theme-color" content="<?php echo esc_attr($brand_color); ?>">
    <style>
        :root { --brand-primary: <?php echo esc_html($brand_color); ?>; }
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f5f5f5;
            color: #222;
        }
        header {
            padding: 2rem 1.5rem 1rem;
            background: var(--brand-primary);
            color: #fff;
            text-align: center;
        }
        header img { max-width: 120px; height: auto; display: block; margin: 0 auto 1rem; }
        h1 { margin: 0; font-size: 1.8rem; }
        .lang-toggle { margin-top: 1rem; }
        .lang-toggle button {
            background: rgba(255,255,255,0.2);
            border: 1px solid rgba(255,255,255,0.4);
            border-radius: 999px;
            padding: 0.3rem 0.75rem;
            margin: 0 0.25rem;
            color: #fff;
            cursor: pointer;
        }
        .tiles {
            padding: 1.5rem;
            display: grid;
            gap: 1rem;
        }
        .tile {
            background: #fff;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(15, 118, 110, 0.08);
        }
        .tile h2 {
            margin-top: 0;
            margin-bottom: 0.5rem;
            font-size: 1.2rem;
        }
        .tile .body { font-size: 0.95rem; line-height: 1.5; }
        .tile .tag { display: inline-block; font-size: 0.75rem; letter-spacing: 0.08em; text-transform: uppercase; color: var(--brand-primary); margin-bottom: 0.5rem; }
        .tile a { color: var(--brand-primary); font-weight: 600; }
        .qr-download { text-align: center; padding: 2rem 1rem; }
        .qr-download a {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: var(--brand-primary);
            color: #fff;
            border-radius: 999px;
            text-decoration: none;
            font-weight: 600;
        }
        footer { text-align: center; padding: 2rem 1rem 3rem; color: #666; font-size: 0.8rem; }
        #map { width: 100%; height: 280px; border-radius: 12px; }
        .faq-item + .faq-item { margin-top: 0.75rem; }
        .upsell-item { display: flex; justify-content: space-between; align-items: baseline; gap: 1rem; }
        @media (min-width: 768px) {
            .tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            header { border-bottom-left-radius: 48px; border-bottom-right-radius: 48px; }
        }
    </style>
    <?php if ($mapTile) : ?>
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-o4QM6U2nGr0C01xPvvrL1jAUx0ewsG32KppNPg+Jb+0=" crossorigin="" />
    <?php endif; ?>
</head>
<body data-lang="<?php echo esc_attr($lang); ?>">
<header>
    <?php if (! empty($data['brand']['logo'])) : ?>
        <img src="<?php echo esc_url($data['brand']['logo']); ?>" alt="<?php echo esc_attr($data['brand']['name']); ?>">
    <?php endif; ?>
    <h1><?php echo esc_html($data['brand']['name'] ?: get_the_title($post)); ?></h1>
    <div class="lang-toggle" data-toggle>
        <button type="button" data-lang="el">Ελληνικά</button>
        <button type="button" data-lang="en">English</button>
    </div>
</header>
<main>
    <div class="tiles">
        <?php foreach ($data['tiles'] as $tile) :
            list($title, $body) = GrowTelic_Template_Tags::get_tile_translated($tile, $lang);
        ?>
        <article class="tile" data-tile="<?php echo esc_attr($tile['type']); ?>">
            <div class="tag"><?php echo esc_html(strtoupper($tile['type'])); ?></div>
            <h2 class="tile-title"><?php echo esc_html($title); ?></h2>
            <div class="body tile-body"><?php echo GrowTelic_Template_Tags::sanitize_html($body); ?></div>
            <?php if ($tile['type'] === 'checkin' && ! empty($tile['data'])) : ?>
                <dl>
                    <dt><?php esc_html_e('Check-in', 'growtelic'); ?></dt>
                    <dd><?php echo esc_html($tile['data']['checkin_time']); ?></dd>
                    <dt><?php esc_html_e('Check-out', 'growtelic'); ?></dt>
                    <dd><?php echo esc_html($tile['data']['checkout_time']); ?></dd>
                </dl>
            <?php elseif ($tile['type'] === 'policies' && ! empty($tile['data']['url'])) : ?>
                <p><a href="<?php echo esc_url($tile['data']['url']); ?>" target="_blank" rel="noopener">View policies</a></p>
            <?php elseif ($tile['type'] === 'breakfast') : ?>
                <?php if (! empty($tile['data']['hours'])) : ?><p><?php echo esc_html($tile['data']['hours']); ?></p><?php endif; ?>
                <?php if (! empty($tile['data']['menu_pdf'])) : ?><p><a href="<?php echo esc_url($tile['data']['menu_pdf']); ?>" target="_blank" rel="noopener">Download breakfast menu</a></p><?php endif; ?>
            <?php elseif ($tile['type'] === 'wifi') : ?>
                <p><strong>SSID:</strong> <?php echo esc_html($tile['data']['ssid']); ?><br><strong>Password:</strong> <?php echo esc_html($tile['data']['password']); ?></p>
            <?php elseif ($tile['type'] === 'menu' && ! empty($tile['data']['menu_pdf'])) : ?>
                <p><a href="<?php echo esc_url($tile['data']['menu_pdf']); ?>" target="_blank" rel="noopener">Open menu</a></p>
            <?php elseif ($tile['type'] === 'map' && ! empty($tile['data']['lat']) && ! empty($tile['data']['lng'])) : ?>
                <div id="map" data-lat="<?php echo esc_attr($tile['data']['lat']); ?>" data-lng="<?php echo esc_attr($tile['data']['lng']); ?>" data-zoom="<?php echo esc_attr($tile['data']['zoom']); ?>" data-poi="<?php echo esc_attr($tile['data']['poi_json_url']); ?>"></div>
            <?php elseif ($tile['type'] === 'weather' && (! empty($tile['data']['lat']) && ! empty($tile['data']['lng'])) ) : ?>
                <div id="weather" data-slug="<?php echo esc_attr($slug); ?>" data-city="<?php echo esc_attr($tile['data']['city']); ?>"></div>
            <?php elseif ($tile['type'] === 'contact') : ?>
                <ul>
                    <?php if (! empty($tile['data']['phone'])) : ?><li><a href="tel:<?php echo esc_attr($tile['data']['phone']); ?>"><?php echo esc_html($tile['data']['phone']); ?></a></li><?php endif; ?>
                    <?php if (! empty($tile['data']['whatsapp'])) : ?><li><a href="<?php echo esc_url($tile['data']['whatsapp']); ?>" target="_blank" rel="noopener">WhatsApp</a></li><?php endif; ?>
                    <?php if (! empty($tile['data']['email'])) : ?><li><a href="mailto:<?php echo esc_attr($tile['data']['email']); ?>"><?php echo esc_html($tile['data']['email']); ?></a></li><?php endif; ?>
                    <?php if (! empty($tile['data']['address'])) : ?><li><?php echo esc_html($tile['data']['address']); ?></li><?php endif; ?>
                </ul>
            <?php elseif ($tile['type'] === 'faq' && ! empty($tile['data']['items'])) : ?>
                <div class="faq">
                    <?php foreach ($tile['data']['items'] as $faq) :
                        $question = $lang === 'el' ? ($faq['q_el'] ?? $faq['q_en'] ?? '') : ($faq['q_en'] ?? $faq['q_el'] ?? '');
                        $answer = $lang === 'el' ? ($faq['a_el'] ?? $faq['a_en'] ?? '') : ($faq['a_en'] ?? $faq['a_el'] ?? '');
                    ?>
                        <div class="faq-item">
                            <strong class="faq-question"><?php echo esc_html($question); ?></strong>
                            <div class="faq-answer"><?php echo GrowTelic_Template_Tags::sanitize_html($answer); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php elseif ($tile['type'] === 'upsells' && ! empty($tile['data']['items'])) : ?>
                <div class="upsells">
                    <?php foreach ($tile['data']['items'] as $upsell) :
                        $title_lang = $lang === 'el' ? ($upsell['title_el'] ?? $upsell['title_en'] ?? '') : ($upsell['title_en'] ?? $upsell['title_el'] ?? '');
                        $price_lang = $lang === 'el' ? ($upsell['price_text_el'] ?? $upsell['price_text_en'] ?? '') : ($upsell['price_text_en'] ?? $upsell['price_text_el'] ?? '');
                    ?>
                        <div class="upsell-item">
                            <div class="upsell-title"><?php echo esc_html($title_lang); ?></div>
                            <div class="upsell-price"><?php echo esc_html($price_lang); ?></div>
                            <?php if (! empty($upsell['request_url'])) : ?>
                                <a href="<?php echo esc_url($upsell['request_url']); ?>" target="_blank" rel="noopener">Request</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </article>
        <?php endforeach; ?>
    </div>
    <div class="qr-download">
        <a href="<?php echo esc_url(home_url('/qr/' . $slug . '.png')); ?>" download>
            <span>⬇</span> Download QR
        </a>
    </div>
</main>
<footer>
    &copy; <?php echo esc_html(date('Y')); ?> <?php echo esc_html($data['brand']['name']); ?>. Powered by GrowTelic.
</footer>
<script>
window.growtelicTiles = <?php echo wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
(function(){
    const body = document.body;
    let currentLang = body.dataset.lang || 'en';
    const toggle = document.querySelector('[data-toggle]');

    const applyLang = (lang) => {
        currentLang = lang;
        body.dataset.lang = lang;
        document.cookie = 'growtelic_lang=' + lang + ';path=/;max-age=' + (60*60*24*30);
        const tiles = window.growtelicTiles.tiles || [];
        const tileElements = Array.from(document.querySelectorAll('[data-tile]'));
        tiles.forEach((tileData, index) => {
            const tileEl = tileElements[index];
            if (!tileEl) return;
            const title = tileData['title_' + lang] || tileData['title_en'] || tileData['title_el'] || '';
            const bodyHtml = tileData['body_' + lang] || tileData['body_en'] || tileData['body_el'] || '';
            const titleEl = tileEl.querySelector('.tile-title');
            const bodyEl = tileEl.querySelector('.tile-body');
            if (titleEl) { titleEl.textContent = title; }
            if (bodyEl) { bodyEl.innerHTML = bodyHtml; }

            if (tileData.type === 'faq' && tileData.data && Array.isArray(tileData.data.items)) {
                const faqItems = tileEl.querySelectorAll('.faq-item');
                tileData.data.items.forEach((faq, idx) => {
                    const faqEl = faqItems[idx];
                    if (!faqEl) return;
                    const q = faq['q_' + lang] || faq.q_en || faq.q_el || '';
                    const a = faq['a_' + lang] || faq.a_en || faq.a_el || '';
                    const qEl = faqEl.querySelector('.faq-question');
                    const aEl = faqEl.querySelector('.faq-answer');
                    if (qEl) qEl.textContent = q;
                    if (aEl) aEl.innerHTML = a;
                });
            }

            if (tileData.type === 'upsells' && tileData.data && Array.isArray(tileData.data.items)) {
                const upItems = tileEl.querySelectorAll('.upsell-item');
                tileData.data.items.forEach((item, idx) => {
                    const upEl = upItems[idx];
                    if (!upEl) return;
                    const t = item['title_' + lang] || item.title_en || item.title_el || '';
                    const p = item['price_text_' + lang] || item.price_text_en || item.price_text_el || '';
                    const tEl = upEl.querySelector('.upsell-title');
                    const pEl = upEl.querySelector('.upsell-price');
                    if (tEl) tEl.textContent = t;
                    if (pEl) pEl.textContent = p;
                });
            }
        });
    };

    const cookieLang = document.cookie.split('; ').find(row => row.startsWith('growtelic_lang='));
    if (cookieLang) {
        applyLang(cookieLang.split('=')[1]);
    } else {
        applyLang(currentLang);
    }

    toggle?.querySelectorAll('button').forEach(btn => {
        btn.addEventListener('click', () => applyLang(btn.dataset.lang));
    });

    const mapEl = document.getElementById('map');
    if (mapEl) {
        const loadMap = () => {
            const lat = parseFloat(mapEl.dataset.lat);
            const lng = parseFloat(mapEl.dataset.lng);
            const zoom = parseInt(mapEl.dataset.zoom, 10) || 14;
            const script = document.createElement('script');
            script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
            script.defer = true;
            script.onload = () => {
                const map = L.map(mapEl).setView([lat, lng], zoom);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors',
                    maxZoom: 19
                }).addTo(map);
                L.marker([lat, lng]).addTo(map);
                if (mapEl.dataset.poi) {
                    fetch(mapEl.dataset.poi)
                        .then(r => r.json())
                        .then(points => {
                            points.forEach(p => L.marker([p.lat, p.lng]).addTo(map).bindPopup(p.label));
                        })
                        .catch(() => {});
                }
            };
            document.body.appendChild(script);
        };
        if ('IntersectionObserver' in window) {
            const io = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        loadMap();
                        io.disconnect();
                    }
                });
            });
            io.observe(mapEl);
        } else {
            loadMap();
        }
    }

    const weatherEl = document.getElementById('weather');
    if (weatherEl) {
        const slug = weatherEl.dataset.slug;
        fetch('<?php echo esc_url_raw(rest_url('growtelic/v1/weather/')); ?>' + slug + '/')
            .then(r => r.json())
            .then(data => {
                if (!data || data.error) return;
                const current = data.current_weather;
                if (current) {
                    weatherEl.innerHTML = '<strong>' + (weatherEl.dataset.city || '') + '</strong>' +
                        '<div>' + Math.round(current.temperature) + '°C</div>' +
                        '<div>' + current.weathercode + '</div>';
                }
            })
            .catch(() => {
                weatherEl.textContent = 'Weather unavailable';
            });
    }
})();
</script>
</body>
</html>
