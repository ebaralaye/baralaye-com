<?php
// Compatible with the remote PHP 5.3 runtime.

// Default share image for home and static pages. Change these two values to update it site-wide.
define('SEO_DEFAULT_OG_IMAGE', '/images/art/portfolio/230/large/230-1.jpg');
define('SEO_DEFAULT_OG_IMAGE_ALT', 'Iris Lamp I');
function seo_text($value) {
    return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string)$value), ENT_QUOTES, 'UTF-8')));
}
function seo_escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function seo_is_live() {
    $host = isset($_SERVER['HTTP_HOST']) ? strtolower($_SERVER['HTTP_HOST']) : '';
    return $host === 'baralaye.com' || $host === 'www.baralaye.com';
}
function seo_url($path) {
    return 'https://baralaye.com/' . ltrim($path, '/');
}
function seo_work_image($work, $type = 'portfolio') {
    if (empty($work['id']) || !isset($work['image']) || $work['image'] === '' || $work['image'] === null) {
        return null;
    }
    return '/images/art/' . $type . '/' . $work['id'] . '/large/' . $work['id'] . '-' . $work['image'] . '.jpg';
}
function seo_work_path($work) {
    $slug = !empty($work['name']) ? $work['name'] : $work['id'];
    return rtrim($work['url'], '/') . '/' . $slug;
}
function seo_work_alt($work, $view = null) {
    $title = !empty($work['title']) ? seo_text($work['title']) : 'Untitled work ' . $work['id'];
    $alt = $title . ' by Ebitenyefa Baralaye';
    if (!empty($work['medium'])) $alt .= ', ' . seo_text($work['medium']);
    if ($view !== null) $alt .= ' — view ' . $view;
    return $alt;
}
function seo_description($value) {
    $text = seo_text($value);
    return mb_strlen($text, 'UTF-8') > 170 ? rtrim(mb_substr($text, 0, 167, 'UTF-8')) . '…' : $text;
}
function seo_person_same_as() {
    return array(
        'https://instagram.com/baralaye',
        'https://facebook.com/baralaye',
        'https://www.youtube.com/channel/UCSSMOL7YiDCuW9TTpoPvZ_Q',
        'https://www.linkedin.com/in/ebaralaye'
    );
}
function seo_json_ld($data) {
    return json_encode($data);
}
function seo_parse_dimension($value) {
    $value = trim((string)$value);
    if ($value === '') {
        return null;
    }
    // Feet and inches, e.g. 6' 11"
    if (preg_match('/^(\d+)\s*\'\s*(\d+(?:\.\d+)?)\s*"$/', $value, $m)) {
        $inches = (float)$m[1] * 12 + (float)$m[2];
        $inches = (floor($inches) == $inches) ? (string)(int)$inches : (string)$inches;
        return array(
            '@type' => 'QuantitativeValue',
            'value' => $inches,
            'unitText' => 'inches',
            'unitCode' => 'INH'
        );
    }
    // Inches mark, e.g. 35.25"
    if (preg_match('/^(\d+(?:\.\d+)?)\s*"$/', $value, $m)) {
        return array(
            '@type' => 'QuantitativeValue',
            'value' => $m[1],
            'unitText' => 'inches',
            'unitCode' => 'INH'
        );
    }
    if (preg_match('/^(\d+(?:\.\d+)?)\s*(in|inch|inches)$/i', $value, $m)) {
        return array(
            '@type' => 'QuantitativeValue',
            'value' => $m[1],
            'unitText' => 'inches',
            'unitCode' => 'INH'
        );
    }
    return null;
}
function seo_person_schema($extra = array()) {
    $data = array(
        '@context' => 'https://schema.org',
        '@type' => 'Person',
        'name' => 'Ebitenyefa Baralaye',
        'url' => seo_url('/'),
        'sameAs' => seo_person_same_as()
    );
    if (!empty($extra)) {
        foreach ($extra as $key => $value) {
            $data[$key] = $value;
        }
    }
    return $data;
}
function seo_profile_page_schema() {
    $person = seo_person_schema(array(
        'jobTitle' => 'ceramicist, sculptor, and educator',
        'homeLocation' => array(
            '@type' => 'Place',
            'name' => 'Detroit, Michigan'
        ),
        'worksFor' => array(
            '@type' => 'EducationalOrganization',
            'name' => 'Stamps School of Art & Design',
            'parentOrganization' => array(
                '@type' => 'EducationalOrganization',
                'name' => 'University of Michigan'
            )
        )
    ));
    // Keep the site URL on the person; the page URL lives on ProfilePage.
    return array(
        '@context' => 'https://schema.org',
        '@type' => 'ProfilePage',
        'name' => 'Biography',
        'url' => seo_url('/biography'),
        'mainEntity' => $person
    );
}
function seo_artwork_schema($work, $type = 'portfolio') {
    $data = array(
        '@context' => 'https://schema.org',
        '@type' => 'VisualArtwork',
        'name' => seo_text($work['title']),
        'url' => seo_url(seo_work_path($work)),
        'creator' => array(
            '@type' => 'Person',
            'name' => 'Ebitenyefa Baralaye',
            'url' => seo_url('/')
        )
    );
    if (!empty($work['date'])) {
        $data['dateCreated'] = date('Y', strtotime($work['date']));
    }
    if (!empty($work['medium'])) {
        $data['artMedium'] = seo_text($work['medium']);
    }
    $image = seo_work_image($work, $type);
    if ($image) {
        $data['image'] = seo_url($image);
    }
    $height = !empty($work['dim_height']) ? seo_parse_dimension($work['dim_height']) : null;
    $width = !empty($work['dim_width']) ? seo_parse_dimension($work['dim_width']) : null;
    $depth = !empty($work['dim_depth']) ? seo_parse_dimension($work['dim_depth']) : null;
    if ($height) {
        $data['height'] = $height;
    }
    if ($width) {
        $data['width'] = $width;
    }
    if ($depth) {
        $data['depth'] = $depth;
    }
    return $data;
}
function seo_normalize_title_part($part) {
    $part = trim($part);
    if (strcasecmp($part, 'Mixed-media') === 0 || strcasecmp($part, 'Mixed-Media') === 0 || strcasecmp($part, 'mixed media') === 0) {
        return 'Mixed Media';
    }
    return $part;
}
function seo_catalog_title($title) {
    $title = seo_text($title);
    if ($title === '') {
        return $title;
    }
    $parts = preg_split('/\s*\/\s*/', $title);
    $normalized = array();
    for ($i = 0; $i < count($parts); $i++) {
        $normalized[] = seo_normalize_title_part($parts[$i]);
    }
    return implode(' / ', array_reverse($normalized));
}
function seo_catalog_title_from_url($url) {
    $url = trim((string)$url, '/');
    if ($url === '') {
        return '';
    }
    $segments = explode('/', $url);
    $parts = array();
    for ($i = 0; $i < count($segments); $i++) {
        $seg = str_replace('-', ' ', $segments[$i]);
        $parts[] = seo_normalize_title_part(ucwords($seg));
    }
    return implode(' / ', $parts);
}
function seo_work_page_title($work_title, $catalog_title) {
    $work_title = seo_text($work_title);
    $crumbs = seo_catalog_title($catalog_title);
    $suffix = ' | Ebitenyefa Baralaye';
    if ($crumbs === '') {
        return $work_title . $suffix;
    }
    $title = $work_title . ' – ' . $crumbs . $suffix;
    if (mb_strlen($title, 'UTF-8') > 60) {
        $parts = explode(' / ', $crumbs);
        if (count($parts) > 1) {
            array_pop($parts);
            $title = $work_title . ' – ' . implode(' / ', $parts) . $suffix;
        }
    }
    return $title;
}
function seo_page_title($parts, $with_name = false) {
    if (!is_array($parts)) {
        $parts = array($parts);
    }
    $clean = array();
    foreach ($parts as $part) {
        $part = seo_normalize_title_part(seo_text($part));
        if ($part !== '') {
            $clean[] = $part;
        }
    }
    if (count($clean) > 1) {
        $title = $clean[0] . ' – ' . implode(' / ', array_slice($clean, 1));
    } else {
        $title = implode(' / ', $clean);
    }
    if ($with_name) {
        $title = ($title === '' ? '' : $title . ' | ') . 'Ebitenyefa Baralaye';
    }
    return $title;
}
// Browser-tab label for a work: pieces with no real title (empty, "Untitled",
// or purely numeric) read "Untitled (YEAR)", or "Untitled" when there is no year.
// Only the <title>/og:title use this; the title shown on the page is unchanged.
function seo_work_title_label($title, $date = null) {
    $text = $title === null ? '' : trim(seo_text($title));
    $untitled = ($text === '' || strcasecmp($text, 'Untitled') === 0 || preg_match('/^\d+$/', $text));
    if (!$untitled) {
        return $text;
    }
    $year = '';
    if (!empty($date) && preg_match('/^(\d{4})/', (string)$date, $m) && $m[1] !== '0000') {
        $year = $m[1];
    }
    return $year === '' ? 'Untitled' : 'Untitled (' . $year . ')';
}
// Full category path for a work's browser title. Older works are stored under
// /vessels and /vessels/pottery, which now sit under Ceramics, so add it.
function seo_work_catalog_crumbs($url, $catalog_title) {
    $crumbs = seo_catalog_title($catalog_title);
    $path = '/' . trim((string)$url, '/');
    if (($path === '/vessels' || strpos($path, '/vessels/') === 0) && stripos($crumbs, 'Ceramics') === false) {
        $crumbs = ($crumbs === '' ? '' : $crumbs . ' / ') . 'Ceramics';
    }
    return $crumbs;
}
