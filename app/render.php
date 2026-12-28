<?php
/** Server-side rendering helpers for static templates, cards, team and stories. */

function logo_mark(bool $light = false): string {
    $fill = $light ? '#1d574f' : '#174C45';
    return '<svg class="brand__mark" viewBox="0 0 64 64" aria-hidden="true" focusable="false">'
        . '<rect width="64" height="64" rx="20" fill="' . $fill . '"/>'
        . '<path d="M43.5 19.5a17.5 17.5 0 1 0 0 25" fill="none" stroke="#FBF8F3" stroke-width="5.2" stroke-linecap="round"/>'
        . '<path d="M34.2 41.8c-6.1-4.4-9.8-7.8-9.8-12.2a5.7 5.7 0 0 1 9.8-3.7 5.7 5.7 0 0 1 9.8 3.7c0 4.4-3.7 7.8-9.8 12.2Z" fill="#DE9278"/>'
        . '<path d="M34.2 30.8v5.6M31.4 33.6h5.6" fill="none" stroke="#FFF9F2" stroke-width="2" stroke-linecap="round"/>'
        . '</svg>';
}

function brand_html(bool $light = false, string $href = '/'): string {
    return '<a class="brand' . ($light ? ' brand--light' : '') . '" href="' . e($href) . '">' . logo_mark($light)
        . '<span class="brand__text"><span class="brand__name">caring doc</span><span class="brand__tag">Women\'s Health</span></span>'
        . '<span class="visually-hidden">— home</span></a>';
}

function service_card_html(array $s, int $index = 0): string {
    $delay = number_format(0.04 * ($index % 3), 2);
    $tone = in_array($s['tint'], ['sage', 'clay', 'gold'], true) ? $s['tint'] : 'sage';
    $href = '/services/' . rawurlencode($s['slug']);
    return '<article class="service-card reveal" style="--delay:' . $delay . 's">'
        . '<div class="service-card__top"><span class="icon-chip icon-chip--' . $tone . '">' . icon($s['icon'] ?: 'heart') . '</span><span class="service-card__tag">' . e($s['catLabel']) . '</span></div>'
        . '<h3 class="service-card__title"><a href="' . e($href) . '">' . e($s['title']) . '</a></h3>'
        . '<p class="service-card__text">' . e($s['summary']) . '</p>'
        . '<div class="service-card__foot"><span class="service-card__meta">' . icon('clock') . e(format_duration($s['durationMin'])) . '</span><span class="service-card__link">Learn more ' . arrow() . '</span></div>'
        . '</article>';
}

function service_detail_card_html(array $s, int $index = 0): string {
    $delay = number_format(0.05 * ($index % 2), 2);
    $tone = in_array($s['tint'], ['sage', 'clay', 'gold'], true) ? $s['tint'] : 'sage';
    $href = '/services/' . rawurlencode($s['slug']);
    $includes = '';
    foreach ($s['includes'] as $item) $includes .= '<li>' . tick() . '<span>' . e($item) . '</span></li>';
    $note = !empty($s['note']) ? '<div class="service-note">' . icon('info') . '<span>' . e($s['note']) . '</span></div>' : '';
    return '<article class="service-detail-card js-service-card reveal" id="' . e($s['slug']) . '" data-category="' . e($s['category']) . '" style="--delay:' . $delay . 's">'
        . '<div class="service-detail-card__head"><span class="icon-chip icon-chip--' . $tone . '">' . icon($s['icon'] ?: 'heart') . '</span><div class="service-detail-card__meta"><span class="service-detail-card__cat">' . e($s['catLabel']) . '</span><span class="service-detail-card__time">' . icon('clock') . e(format_duration($s['durationMin'])) . '</span></div></div>'
        . '<h2 class="service-detail-card__title"><a href="' . e($href) . '">' . e($s['title']) . '</a></h2>'
        . '<p class="service-detail-card__text">' . e($s['summary']) . '</p>' . $note
        . '<ul class="check-list">' . $includes . '</ul>'
        . '<div class="service-detail-card__foot"><a class="btn btn--primary btn--sm" href="/booking.html?service=' . rawurlencode($s['slug']) . '">Book this service ' . arrow() . '</a><a class="text-link" href="' . e($href) . '">Learn more ' . arrow() . '</a></div>'
        . '</article>';
}

function doctor_card_html(array $d, int $index = 0): string {
    $credentials = implode(' · ', array_filter([$d['credentials'] ?? '', !empty($d['languages']) ? 'Languages: ' . $d['languages'] : '']));
    $focus = !empty($d['focus']) ? '<span class="team-card__focus">' . e($d['focus']) . '</span>' : '';
    $cred = $credentials !== '' ? '<p class="team-card__credentials">' . e($credentials) . '</p>' : '';
    return '<article class="team-card reveal" style="--delay:' . number_format(0.06 * $index, 2) . 's">'
        . '<div class="team-card__photo"><img src="' . e($d['img'] ?: '/assets/img/team-emma.jpg') . '" alt="Portrait of ' . e($d['name']) . ', ' . e($d['role']) . ' at Caring Doc" loading="lazy" width="600" height="750">' . $focus . '</div>'
        . '<div class="team-card__body"><h3 class="team-card__name">' . e($d['name']) . '</h3><p class="team-card__role">' . e($d['role']) . '</p>' . $cred . '<p class="team-card__bio">' . e($d['bio']) . '</p></div>'
        . '</article>';
}

function stories_section_html(PDO $pdo, ?array $copy = null): string {
    $copy = array_merge(cd_home_section_defaults('stories'), $copy ?: []);
    $eyebrow = e($copy['eyebrow']);
    $title = cd_home_inline((string)$copy['title']);
    $intro = cd_home_rich((string)$copy['intro'], false);
    $note = e($copy['note']);
    $stmt = $pdo->query('SELECT * FROM testimonials WHERE is_verified = 1 ORDER BY sort_order ASC, id ASC');
    $verified = $stmt->fetchAll();
    if (!$verified) {
        $noteHtml = $note !== '' ? '<p class="stories__note">' . $note . '</p>' : '';
        return '<div class="stories__grid">'
            . '<div class="stories__intro reveal"><p class="eyebrow">' . $eyebrow . '</p><h2 class="section-title">' . $title . '</h2><p>' . $intro . '</p></div>'
            . '<div class="stories__slider reveal" style="--delay:.1s"><div class="story-card"><blockquote class="story__quote">“' . e($copy['placeholder_quote']) . '”</blockquote><div class="story__person"><span class="story__avatar" aria-hidden="true">' . e($copy['placeholder_initial']) . '</span><div><strong>' . e($copy['placeholder_title']) . '</strong><span>' . e($copy['placeholder_text']) . '</span></div></div></div>' . $noteHtml . '</div>'
            . '</div>';
    }
    $multi = count($verified) > 1;
    $controls = '';
    if ($multi) {
        $dots = '';
        foreach ($verified as $i => $t) {
            $dots .= '<button class="slider-dot' . ($i === 0 ? ' is-active' : '') . '" type="button" aria-label="Show story ' . ($i + 1) . ': ' . e($t['patient_label']) . '"></button>';
        }
        $controls = '<div class="slider-controls">'
            . '<button class="slider-btn js-story-prev" type="button" aria-label="Previous story">' . icon('arrowLeft') . '</button>'
            . '<button class="slider-btn js-story-next" type="button" aria-label="Next story">' . arrow() . '</button>'
            . '<button class="slider-btn js-story-pause" type="button" aria-label="Pause automatic story rotation" aria-pressed="false"><span class="icon-pause">' . icon('pause') . '</span><span class="icon-play">' . icon('play') . '</span></button>'
            . '<div class="slider-dots" role="group" aria-label="Choose a story">' . $dots . '</div>'
            . '</div>';
    }
    $slides = '';
    foreach ($verified as $i => $t) {
        $slides .= '<div class="story' . ($i === 0 ? ' is-active' : '') . '" aria-hidden="' . ($i === 0 ? 'false' : 'true') . '">'
            . '<blockquote class="story__quote">“' . e($t['quote']) . '”</blockquote>'
            . '<div class="story__person"><span class="story__avatar" aria-hidden="true">' . e($t['initial']) . '</span><div><strong>' . e($t['patient_label']) . '</strong><span>' . e($t['service_label'] ?: 'Caring Doc patient') . '</span></div></div>'
            . '</div>';
    }
    return '<div class="stories__grid js-stories">'
        . '<div class="stories__intro reveal"><p class="eyebrow">' . $eyebrow . '</p><h2 class="section-title">' . $title . '</h2><p>' . $intro . '</p>' . $controls . '</div>'
        . '<div class="stories__slider reveal" style="--delay:.1s"><div class="story-card">' . $slides . '</div><p class="stories__note">' . $note . '</p></div>'
        . '</div>';
}

function footer_services_html(array $services): string {
    $preferred = ['well-woman-exams', 'contraception-family-planning', 'menopause-hormone-health', 'pregnancy-options-counselling', 'telehealth-consultations'];
    usort($services, static function ($a, $b) use ($preferred) {
        $ai = array_search($a['slug'], $preferred, true);
        $bi = array_search($b['slug'], $preferred, true);
        $ai = $ai === false ? 99 : $ai;
        $bi = $bi === false ? 99 : $bi;
        return $ai === $bi ? $a['sortOrder'] <=> $b['sortOrder'] : $ai <=> $bi;
    });
    $html = '';
    foreach (array_slice($services, 0, 5) as $s) $html .= '<a href="/services/' . rawurlencode($s['slug']) . '">' . e($s['title']) . '</a>' . "\n            ";
    return $html . '<a href="/services.html">All services →</a>';
}

function booking_service_options_html(array $services): string {
    $groups = [['Gynaecology', 'gynaecology'], ['Pregnancy & Options', 'pregnancy'], ['Sexual Health', 'sexual'], ['Virtual & Aftercare', 'aftercare']];
    $parts = [];
    foreach ($groups as [$label, $key]) {
        $items = array_values(array_filter($services, static fn($s) => $s['category'] === $key));
        if (!$items) continue;
        $opts = [];
        foreach ($items as $s) $opts[] = '<option value="' . e($s['slug']) . '">' . e($s['title']) . '</option>';
        $parts[] = '<optgroup label="' . e($label) . '">' . implode('', $opts) . '</optgroup>';
    }
    return implode('', $parts);
}

function replace_block(string $html, string $key, string $replacement): string {
    $pattern = '/<!-- @' . preg_quote($key, '/') . ':start -->[\s\S]*?<!-- @' . preg_quote($key, '/') . ':end -->/';
    return (string)preg_replace_callback($pattern, static fn() => $replacement, $html);
}

function cd_render_partial(array $config, string $template, array $vars = []): string {
    extract($vars, EXTR_SKIP);
    ob_start();
    include $config['root'] . '/views/' . $template . '.php';
    return (string)ob_get_clean();
}

function render_static_page(PDO $pdo, array $config, string $file): string {
    $path = $config['root'] . '/templates/' . $file;
    $html = (string)file_get_contents($path);
    $services = list_services($pdo);
    $doctors = list_doctors($pdo);
    $clinic = $config['clinic'];
    $featured = array_slice(array_values(array_filter($services, static fn($s) => $s['featured'])), 0, 6);

    $nav = cd_nav();
    $activeMap = ['index.html' => 'home', 'services.html' => 'services', 'about.html' => 'about', 'faq.html' => 'faq', 'contact.html' => 'contact'];
    $active = $activeMap[$file] ?? '';
    $whatsappUrl = build_whatsapp_url($clinic);
    $telHref = tel_href($clinic);
    $footerServices = footer_services_html($services);

    $html = replace_block($html, 'site-header', cd_render_partial($config, 'partials/header', [
        'nav' => $nav, 'active' => $active, 'whatsappUrl' => $whatsappUrl, 'telHref' => $telHref,
    ]));
    $html = replace_block($html, 'site-footer', cd_render_partial($config, 'partials/footer-main', [
        'footerServices' => $footerServices, 'whatsappUrl' => $whatsappUrl, 'telHref' => $telHref,
    ]));
    $html = replace_block($html, 'site-wa', cd_render_partial($config, 'partials/whatsapp-float', [
        'whatsappUrl' => $whatsappUrl,
    ]));
    $html = replace_block($html, 'contact-address', '<p>' . implode('<br>', array_map('e', cd_clinic_address_lines($clinic))) . '</p>');
    $html = replace_block($html, 'contact-hours', cd_clinic_hours_dl($clinic['hours_detail'], true, 'hours-list'));

    if ($file === 'index.html') {
        $html = replace_block($html, 'home-sections', cd_render_home_sections($pdo, $config));
    }

    if ($file === 'about.html') {
        if (empty($config['clinic']['show_doctors'])) {
            $html = replace_block($html, 'about-team', '');
            $html = replace_block($html, 'about-signature', '');
        }
        $html = str_replace([
            '<!-- @about-team:start -->', '<!-- @about-team:end -->',
            '<!-- @about-signature:start -->', '<!-- @about-signature:end -->',
        ], '', $html);
    }

    $html = replace_block($html, 'featured-services', implode("\n          ", array_map('service_card_html', $featured, array_keys($featured))));
    $html = replace_block($html, 'all-services', implode("\n          ", array_map('service_detail_card_html', $services, array_keys($services))));
    $html = replace_block($html, 'team-featured', implode("\n          ", array_map('doctor_card_html', array_slice($doctors, 0, 3), array_keys(array_slice($doctors, 0, 3)))));
    $html = replace_block($html, 'team-all', implode("\n          ", array_map('doctor_card_html', $doctors, array_keys($doctors))));
    $html = replace_block($html, 'stories', stories_section_html($pdo));
    $html = replace_block($html, 'service-count', (string)count($services));
    $html = replace_block($html, 'service-total', (string)count($services));
    $html = replace_block($html, 'footer-services', footer_services_html($services));
    $html = replace_block($html, 'booking-services', booking_service_options_html($services));

    if ($file === 'index.html') {
        $html = replace_block($html, 'clinic-json-ld', '<script type="application/ld+json">' . cd_index_json_ld($config, $services) . '</script>');
    }

    $html = cd_inject_clinic_meta($html, $config);
    return cd_apply_clinic_replacements($html, $config);
}
