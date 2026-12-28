<?php
/** Server-rendered pages: static templates, services, journal, articles, sitemap, errors. */

function cd_nav(): array {
    return [
        ['id' => 'home', 'label' => 'Home', 'href' => '/index.html', 'num' => '01'],
        ['id' => 'services', 'label' => 'Services', 'href' => '/services.html', 'num' => '02'],
        ['id' => 'about', 'label' => 'About Us', 'href' => '/about.html', 'num' => '03'],
        ['id' => 'journal', 'label' => 'Health Journal', 'href' => '/journal', 'num' => '04'],
        ['id' => 'faq', 'label' => 'FAQs', 'href' => '/faq.html', 'num' => '05'],
        ['id' => 'contact', 'label' => 'Contact', 'href' => '/contact.html', 'num' => '06'],
    ];
}

function cd_abs_url(array $config, string $pathOrUrl): string {
    if (preg_match('#^https?://#i', $pathOrUrl)) return $pathOrUrl;
    return $config['public_base_url'] . '/' . ltrim($pathOrUrl, '/');
}

function cd_json_ld($data): string {
    return str_replace('<', '\u003c', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function clinic_schema_php(array $config): array {
    $base = $config['public_base_url'];
    $clinic = $config['clinic'];
    $name = (string)($clinic['name'] ?? 'Caring Doc');
    $location = cd_clinic_location($clinic);
    return [
        '@type' => 'MedicalClinic', '@id' => $base . '/#clinic', 'name' => $name, 'url' => $base . '/',
        'logo' => $base . '/assets/img/logo.png', 'image' => $base . '/assets/img/hero-consultation.jpg',
        'description' => $name . " is a private women's health clinic" . ($location !== '' ? ' in ' . $location : '') . " offering confidential gynaecology, contraception, menopause care, fertility support, pregnancy options counselling, STI screening, aftercare and telehealth.",
        'telephone' => $clinic['phone'], 'email' => $clinic['email'],
        'address' => cd_clinic_postal_address($clinic),
        'areaServed' => [
            ['@type' => 'City', 'name' => ($clinic['city'] ?? '') !== '' ? $clinic['city'] : 'Dubai'],
            ['@type' => 'Country', 'name' => ($clinic['country'] ?? '') !== '' ? $clinic['country'] : 'United Arab Emirates'],
        ],
        'openingHoursSpecification' => cd_clinic_opening_hours_schema($clinic['hours_detail'] ?? []),
    ];
}

function cd_index_json_ld(array $config, array $services): string {
    $base = $config['public_base_url'];
    $clinic = $config['clinic'];
    $name = (string)($clinic['name'] ?? 'Caring Doc');
    $schema = clinic_schema_php($config);
    $schema['alternateName'] = $name . " Women's Health";
    $schema['priceRange'] = '$';
    $schema['knowsAbout'] = ["Women's health", 'Gynaecology', 'Contraception', 'Menopause', 'Fertility', 'Pregnancy options counselling', 'Sexual health', 'Telehealth'];
    $offers = [];
    foreach ($services as $s) {
        $offers[] = [
            '@type' => 'Offer',
            'itemOffered' => ['@type' => 'Service', 'name' => $s['title'], 'url' => $base . '/services/' . rawurlencode($s['slug'])],
        ];
    }
    $schema['hasOfferCatalog'] = ['@type' => 'OfferCatalog', 'name' => "Women's health services", 'itemListElement' => $offers];
    return cd_json_ld([
        '@context' => 'https://schema.org',
        '@graph' => [
            $schema,
            ['@type' => 'WebSite', '@id' => $base . '/#website', 'url' => $base . '/', 'name' => $name, 'publisher' => ['@id' => $base . '/#clinic'], 'inLanguage' => 'en'],
        ],
    ]);
}

function cd_render_view(PDO $pdo, array $config, string $template, array $vars = []): string {
    $nav = cd_nav();
    $whatsappUrl = build_whatsapp_url($config['clinic']);
    $telHref = tel_href($config['clinic']);
    $footerServices = footer_services_html(list_services($pdo));
    $active = $vars['active'] ?? '';
    $pageClass = $vars['pageClass'] ?? '';
    $title = $vars['title'] ?? 'Caring Doc';
    $description = $vars['description'] ?? '';
    $canonical = $vars['canonical'] ?? null;
    $ogType = $vars['ogType'] ?? 'website';
    $ogImage = $vars['ogImage'] ?? null;
    $jsonLd = $vars['jsonLd'] ?? null;
    $GLOBALS['cd_view_config'] = $config;
    extract($vars, EXTR_SKIP);
    ob_start();
    include $config['root'] . '/views/' . $template . '.php';
    $html = (string)ob_get_clean();
    return cd_apply_clinic_replacements(cd_inject_clinic_meta($html, $config), $config);
}

function cd_static_page(PDO $pdo, array $config, string $file): string {
    return render_static_page($pdo, $config, $file);
}

function cd_error_page(PDO $pdo, array $config, int $status, string $heading, string $message): string {
    return cd_render_view($pdo, $config, 'error', [
        'active' => '', 'pageClass' => 'page-error', 'title' => ($status === 404 ? 'Page not found' : 'Something went wrong') . ' | Caring Doc',
        'description' => 'Caring Doc — private women\'s health care in Jumeirah, Dubai.',
        'canonical' => null, 'ogType' => 'website', 'ogImage' => $config['public_base_url'] . '/assets/img/logo.png', 'jsonLd' => null,
        'status' => $status, 'heading' => $heading, 'message' => $message,
    ]);
}

/* -------------------------------------------------------------------------- */
/* Service detail                                                             */
/* -------------------------------------------------------------------------- */

function cd_service_page(PDO $pdo, array $config, string $slug): ?string {
    $service = get_service_by_slug($pdo, $slug);
    if (!$service) return null;
    $stmt = $pdo->prepare('SELECT d.*, ds.in_clinic, ds.telehealth FROM doctors d JOIN doctor_services ds ON ds.doctor_id = d.id WHERE ds.service_id = ? AND d.is_active = 1 ORDER BY d.sort_order ASC, d.id ASC');
    $stmt->execute([$service['id']]);
    $doctors = [];
    foreach ($stmt->fetchAll() as $row) {
        $d = map_doctor($row);
        $d['inClinic'] = (bool)$row['in_clinic'];
        $d['telehealth'] = (bool)$row['telehealth'];
        $d['credentialLine'] = implode(' · ', array_filter([$d['credentials'], !empty($d['languages']) ? 'Languages: ' . $d['languages'] : '']));
        $doctors[] = $d;
    }
    $hasInClinic = (bool)array_filter($doctors, static fn($d) => $d['inClinic']);
    $hasTelehealth = (bool)array_filter($doctors, static fn($d) => $d['telehealth']);
    if (!$doctors) {
        // No doctor is assigned yet: the clinic fallback supports both visit types.
        $hasInClinic = true;
        $hasTelehealth = true;
    }
    $modesLabel = ($hasInClinic && $hasTelehealth) ? 'In-clinic & telehealth' : ($hasTelehealth ? 'Telehealth' : 'In-clinic');
    $modeSummary = ($hasInClinic && $hasTelehealth) ? 'In-clinic or telehealth' : ($hasTelehealth ? 'Telehealth only' : 'In-clinic only');
    // Doctor names/profiles are hidden when the clinic turns off doctor visibility.
    if (empty($config['clinic']['show_doctors'])) $doctors = [];

    $others = array_values(array_filter(list_services($pdo), static fn($s) => $s['id'] !== $service['id']));
    $same = array_values(array_filter($others, static fn($s) => $s['category'] === $service['category']));
    $diff = array_values(array_filter($others, static fn($s) => $s['category'] !== $service['category']));
    $related = array_slice(array_merge($same, $diff), 0, 3);
    $relatedHtml = implode('', array_map('service_card_html', $related, array_keys($related)));

    $base = $config['public_base_url'];
    $canonical = $base . '/services/' . $service['slug'];
    $metaTitle = cd_clinic_localize_text($service['seoTitle'] ?: ($service['title'] . ' in Jumeirah, Dubai | Caring Doc'), $config);
    $metaDescription = cd_clinic_localize_text($service['seoDescription'] ?: $service['summary'], $config);
    $locationName = trim(($config['clinic']['name'] ?? 'Caring Doc') . (($config['clinic']['location'] ?? '') !== '' ? ', ' . $config['clinic']['location'] : ''), ', ');
    $jsonLd = cd_json_ld([
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Service', 'name' => $service['title'], 'serviceType' => $service['title'], 'description' => $metaDescription, 'url' => $canonical,
                'provider' => clinic_schema_php($config),
                'areaServed' => [
                    ['@type' => 'City', 'name' => ($config['clinic']['city'] ?? '') !== '' ? $config['clinic']['city'] : 'Dubai'],
                    ['@type' => 'Country', 'name' => ($config['clinic']['country'] ?? '') !== '' ? $config['clinic']['country'] : 'United Arab Emirates'],
                ],
                'availableChannel' => [
                    '@type' => 'ServiceChannel',
                    'serviceLocation' => ['@type' => 'Place', 'name' => $locationName],
                    'servicePhone' => $config['clinic']['phone'],
                ],
            ],
            [
                '@type' => 'MedicalWebPage', 'name' => $metaTitle, 'description' => $metaDescription, 'url' => $canonical,
                'about' => ['@type' => 'MedicalProcedure', 'name' => $service['title']],
                'provider' => ['@type' => 'MedicalClinic', 'name' => 'Caring Doc', 'url' => $base . '/'],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $base . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Services', 'item' => $base . '/services.html'],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $service['title'], 'item' => $canonical],
                ],
            ],
        ],
    ]);

    return cd_render_view($pdo, $config, 'service', [
        'active' => 'services', 'pageClass' => 'page-service-detail', 'title' => $metaTitle, 'description' => $metaDescription,
        'canonical' => $canonical, 'ogType' => 'website', 'ogImage' => $base . '/assets/img/hero-consultation.jpg', 'jsonLd' => $jsonLd,
        'service' => $service, 'doctors' => $doctors, 'modesLabel' => $modesLabel, 'modeSummary' => $modeSummary,
        'relatedHtml' => $relatedHtml, 'durationLabel' => format_duration($service['durationMin']),
    ]);
}

/* -------------------------------------------------------------------------- */
/* Journal + articles                                                         */
/* -------------------------------------------------------------------------- */

function cd_published_articles(PDO $pdo, ?string $category = null): array {
    if ($category) {
        $stmt = $pdo->prepare("SELECT * FROM articles WHERE status = 'published' AND category = ? ORDER BY COALESCE(published_at, created_at) DESC, id DESC");
        $stmt->execute([$category]);
    } else {
        $stmt = $pdo->query("SELECT * FROM articles WHERE status = 'published' ORDER BY COALESCE(published_at, created_at) DESC, id DESC");
    }
    return $stmt->fetchAll();
}

function cd_journal_page(PDO $pdo, array $config, string $category): string {
    $category = substr(trim($category), 0, 60);
    $categories = array_column($pdo->query("SELECT DISTINCT category FROM articles WHERE status = 'published' ORDER BY category ASC")->fetchAll(), 'category');
    $all = cd_published_articles($pdo, $category ?: null);
    $featured = (!$category && $all) ? $all[0] : null;
    $rest = $featured ? array_slice($all, 1) : $all;
    $base = $config['public_base_url'];
    $canonical = $base . '/journal' . ($category ? '?category=' . rawurlencode($category) : '');
    $title = cd_clinic_localize_text($category ? $category . ' articles | Caring Doc Health Journal' : "Health Journal | Women's Health Guides | Caring Doc", $config);
    $description = cd_clinic_localize_text($category ? "Read {$category} articles from the Caring Doc medical team in Jumeirah, Dubai." : 'Practical, doctor-reviewed guides on gynaecology, contraception, menopause, pregnancy options and telehealth from the Caring Doc team in Dubai.', $config);
    $jsonLd = cd_json_ld([
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'CollectionPage', 'name' => $title, 'url' => $canonical, 'description' => $description,
                'isPartOf' => ['@type' => 'WebSite', 'name' => 'Caring Doc', 'url' => $base . '/'],
                'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => array_map(static fn($a, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $base . '/journal/' . $a['slug'], 'name' => $a['title']], array_slice($all, 0, 20), array_keys(array_slice($all, 0, 20)))],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $base . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Health Journal', 'item' => $base . '/journal'],
                ],
            ],
        ],
    ]);
    return cd_render_view($pdo, $config, 'journal', [
        'active' => 'journal', 'pageClass' => 'page-journal', 'title' => $title, 'description' => $description,
        'canonical' => $canonical, 'ogType' => 'website', 'ogImage' => $base . '/assets/img/hero-consultation.jpg', 'jsonLd' => $jsonLd,
        'categories' => $categories, 'category' => $category, 'featured' => $featured, 'rest' => $rest, 'totalCount' => count($all),
    ]);
}

function cd_article_page(PDO $pdo, array $config, string $slug): ?string {
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE slug = ? AND status = 'published'");
    $stmt->execute([$slug]);
    $article = $stmt->fetch();
    if (!$article) return null;
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE status = 'published' AND id != ? ORDER BY (category = ?) DESC, COALESCE(published_at, created_at) DESC, id DESC LIMIT 3");
    $stmt->execute([$article['id'], $article['category']]);
    $related = $stmt->fetchAll();
    $base = $config['public_base_url'];
    $canonical = $base . '/journal/' . $article['slug'];
    $metaTitle = cd_clinic_localize_text($article['seo_title'] ?: ($article['title'] . ' | Caring Doc'), $config);
    $metaDescription = cd_clinic_localize_text($article['seo_description'] ?: $article['excerpt'], $config);
    $image = cd_abs_url($config, $article['cover_image'] ?: '/assets/img/hero-consultation.jpg');
    $jsonLd = cd_json_ld([
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Article', 'headline' => $article['title'], 'description' => $metaDescription, 'image' => [$image],
                'datePublished' => $article['published_at'] ?: $article['created_at'], 'dateModified' => $article['updated_at'] ?: ($article['published_at'] ?: $article['created_at']),
                'author' => ['@type' => 'Organization', 'name' => $article['author'] ?: 'Caring Doc Medical Team'],
                'publisher' => ['@type' => 'Organization', 'name' => 'Caring Doc', 'logo' => ['@type' => 'ImageObject', 'url' => $base . '/assets/img/logo.png']],
                'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical], 'articleSection' => $article['category'],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $base . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Health Journal', 'item' => $base . '/journal'],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $article['title'], 'item' => $canonical],
                ],
            ],
        ],
    ]);
    return cd_render_view($pdo, $config, 'article', [
        'active' => 'journal', 'pageClass' => 'page-article', 'title' => $metaTitle, 'description' => $metaDescription,
        'canonical' => $canonical, 'ogType' => 'article', 'ogImage' => $image, 'jsonLd' => $jsonLd, 'article' => $article, 'related' => $related,
    ]);
}

/* -------------------------------------------------------------------------- */
/* Sitemap + robots                                                           */
/* -------------------------------------------------------------------------- */

function cd_sitemap(PDO $pdo, array $config): string {
    $base = $config['public_base_url'];
    $services = list_services($pdo);
    $articles = cd_published_articles($pdo);
    $day = static fn(?string $iso) => $iso ? substr($iso, 0, 10) : null;
    $latestArticle = $articles ? ($articles[0]['updated_at'] ?: $articles[0]['published_at']) : null;
    $serviceDates = array_filter(array_column($services, 'updatedAt'));
    sort($serviceDates);
    $latestService = $serviceDates ? end($serviceDates) : null;
    $urls = [];
    $add = static function (string $loc, ?string $lastmod, string $changefreq, string $priority) use (&$urls) { $urls[] = [$loc, $lastmod, $changefreq, $priority]; };
    $add($base . '/', $day($latestService), 'weekly', '1.0');
    $add($base . '/services.html', $day($latestService), 'weekly', '0.9');
    $add($base . '/booking.html', null, 'weekly', '0.8');
    $add($base . '/about.html', null, 'monthly', '0.7');
    $add($base . '/journal', $day($latestArticle), 'weekly', '0.8');
    $add($base . '/faq.html', null, 'monthly', '0.7');
    $add($base . '/contact.html', null, 'monthly', '0.6');
    $add($base . '/privacy.html', null, 'yearly', '0.2');
    $add($base . '/terms.html', null, 'yearly', '0.2');
    foreach ($services as $s) $add($base . '/services/' . $s['slug'], $day($s['updatedAt']), 'monthly', '0.8');
    foreach ($articles as $a) $add($base . '/journal/' . $a['slug'], $day($a['updated_at'] ?: $a['published_at']), 'monthly', '0.7');
    $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    foreach ($urls as [$loc, $lastmod, $freq, $prio]) {
        $xml .= "  <url>\n    <loc>" . htmlspecialchars($loc, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
        if ($lastmod) $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
        $xml .= "    <changefreq>{$freq}</changefreq>\n    <priority>{$prio}</priority>\n  </url>\n";
    }
    return $xml . "</urlset>\n";
}

function cd_robots(array $config): string {
    return "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /api/\n\nSitemap: " . $config['public_base_url'] . "/sitemap.xml\n";
}
