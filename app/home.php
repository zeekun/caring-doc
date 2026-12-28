<?php
/**
 * Homepage section layout + content CMS.
 *
 * The ordered list of homepage sections (including editable copy/images) is
 * stored as JSON in the `meta` table (`home_sections`). Built-in sections live
 * in views/home/{type}.php and read their values from $section['fields'].
 */

function cd_home_section_types(): array {
    return [
        'hero' => [
            'label' => 'Hero banner',
            'description' => 'Large opening banner with headline, buttons and hero image.',
        ],
        'trust' => [
            'label' => 'Trust bar',
            'description' => 'Four short trust highlights in a strip under the hero.',
        ],
        'services' => [
            'label' => 'Featured services',
            'description' => 'Grid of featured services from Admin → Services.',
            'note' => 'Service cards, icons, durations and which services are featured come from Admin → Services. The fields below edit this section\'s heading, buttons and footer line.',
        ],
        'difference' => [
            'label' => 'The Caring Doc difference',
            'description' => 'Split image + feature list explaining what makes the clinic different.',
        ],
        'promise' => [
            'label' => 'Our promise & stats',
            'description' => 'Dark green band with promise cards and clinic statistics.',
        ],
        'team' => [
            'label' => 'Meet the team',
            'description' => 'First three active doctors from Doctors & availability.',
            'note' => 'Doctor names, roles, bios and photos come from Admin → Doctors & availability. The fields below edit this section\'s heading and button. This section is skipped while “Show doctors on the website” is off.',
        ],
        'stories' => [
            'label' => 'Patient stories',
            'description' => 'Consent-verified patient stories; shows a placeholder until verified stories exist.',
            'note' => 'Published stories, patient labels and quotes come from Admin → Patient stories. The placeholder fields below show only while no stories are verified.',
        ],
        'faq' => [
            'label' => 'Homepage FAQs',
            'description' => 'FAQ accordion with the most common patient questions.',
        ],
        'cta' => [
            'label' => 'Closing call-to-action',
            'description' => 'Appointment and WhatsApp panel at the end of the page.',
        ],
        'custom' => [
            'label' => 'Text & button section',
            'description' => 'A custom heading, paragraphs, optional image and button you write yourself.',
            'custom' => true,
        ],
    ];
}

function cd_home_section_library(): array {
    $library = [];
    foreach (cd_home_section_types() as $type => $meta) {
        $library[] = [
            'type' => $type,
            'label' => $meta['label'],
            'description' => $meta['description'],
            'custom' => !empty($meta['custom']),
            'note' => $meta['note'] ?? '',
        ];
    }
    return $library;
}

function cd_home_is_safe_url(string $url): bool {
    if ($url === '') return true;
    if (preg_match('#^/(?!/)\S*$#', $url)) return true;
    if (preg_match('/^#[A-Za-z0-9_-]+$/', $url)) return true;
    if (preg_match('#^(https?://[^\s]+)$#i', $url)) {
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        return filter_var($url, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true);
    }
    if (preg_match('/^(mailto:[^\s]+|tel:[+0-9()\-.\s]+)$/i', $url)) return true;
    // Safe relative links such as booking.html or about.html#team.
    if (preg_match('~^[A-Za-z0-9._/?&=%#\-]+$~', $url) && !preg_match('#^//#', $url) && !preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)) return true;
    return false;
}

function cd_home_is_safe_image(string $path): bool {
    if ($path === '') return true;
    if (preg_match('#^https?://#i', $path)) return filter_var($path, FILTER_VALIDATE_URL) !== false;
    if (preg_match('#^/(?!/)[A-Za-z0-9._~/%\-]+$#', $path)) return true;
    if (preg_match('#^(?!/)[A-Za-z0-9._~/\-]+$#', $path) && strpos($path, '..') === false) return true;
    return false;
}

function cd_home_section_schema(): array {
    static $schema = null;
    if ($schema !== null) return $schema;

    $field = static function (string $key, string $label, string $type, string $group, $default = '', array $extra = []): array {
        return array_merge([
            'key' => $key, 'label' => $label, 'type' => $type, 'group' => $group,
            'default' => (string)$default, 'max' => $type === 'textarea' ? 1000 : 160,
            'required' => false, 'full' => in_array($type, ['textarea', 'title'], true),
            'hint' => '', 'placeholder' => '',
        ], $extra);
    };
    $sections = [];

    /* ------------------------------- Hero ------------------------------- */
    $hero = [
        $field('badge', 'Small badge text', 'text', 'Badge & heading', "Private women's health · Jumeirah, Dubai", ['max' => 120, 'full' => true]),
        $field('title', 'Main heading', 'title', 'Badge & heading', 'Thoughtful care, for *every chapter* of your life.', ['max' => 180, 'required' => true, 'full' => true, 'hint' => 'Wrap words in *asterisks* to italicise, e.g. every *chapter*.']),
        $field('lead', 'Intro paragraph', 'textarea', 'Badge & heading', "Caring Doc is a private women's health clinic in Jumeirah, Dubai. We take time to listen, explain things clearly and care for you with complete confidentiality — at every stage of life.", ['max' => 700]),
        $field('primary_label', 'Primary button label', 'text', 'Buttons', 'Book an appointment', ['max' => 50]),
        $field('primary_url', 'Primary button link', 'url', 'Buttons', 'booking.html', ['max' => 300, 'placeholder' => 'booking.html or /booking.html']),
        $field('secondary_label', 'Secondary button label', 'text', 'Buttons', 'Explore our care', ['max' => 50]),
        $field('secondary_url', 'Secondary button link', 'url', 'Buttons', 'services.html', ['max' => 300, 'placeholder' => 'services.html or /services.html']),
        $field('proof_1', 'Proof point 1', 'text', 'Proof points', 'No referral needed', ['max' => 80, 'full' => true]),
        $field('proof_2', 'Proof point 2', 'text', 'Proof points', 'Same-day appointments', ['max' => 80, 'full' => true]),
        $field('proof_3', 'Proof point 3', 'text', 'Proof points', 'Strictly confidential', ['max' => 80, 'full' => true]),
        $field('image', 'Hero image', 'image', 'Photo & floating cards', 'assets/img/hero-consultation.jpg', ['max' => 420, 'full' => true]),
        $field('image_alt', 'Hero image description (alt text)', 'text', 'Photo & floating cards', 'A Caring Doc doctor and patient talking together during a calm, private consultation', ['max' => 240, 'full' => true]),
        $field('float_1_title', 'Floating card 1 — title', 'text', 'Photo & floating cards', 'Your privacy, protected', ['max' => 60]),
        $field('float_1_text', 'Floating card 1 — text', 'text', 'Photo & floating cards', 'Confidential care, start to finish', ['max' => 100]),
        $field('float_2_title', 'Floating card 2 — title', 'text', 'Photo & floating cards', 'Same-day care', ['max' => 60]),
        $field('float_2_text', 'Floating card 2 — text', 'text', 'Photo & floating cards', 'When you need us sooner', ['max' => 100]),
    ];
    $sections['hero'] = $hero;

    /* ------------------------------- Trust ------------------------------ */
    $trustDefaults = [
        ['Licensed UAE physicians', 'Care that meets UAE standards'],
        ['Same-day appointments', 'For urgent concerns, when available'],
        ['Strictly confidential', 'Private rooms & discreet billing'],
        ['Telehealth across the UAE', 'Secure video consultations'],
    ];
    $trust = [];
    foreach ($trustDefaults as $i => [$title, $text]) {
        $n = $i + 1;
        $trust[] = $field('item_' . $n . '_title', 'Highlight ' . $n . ' — title', 'text', 'Trust highlights', $title, ['max' => 70]);
        $trust[] = $field('item_' . $n . '_text', 'Highlight ' . $n . ' — text', 'text', 'Trust highlights', $text, ['max' => 120]);
    }
    $sections['trust'] = $trust;

    /* ------------------------------ Services ---------------------------- */
    $sections['services'] = [
        $field('eyebrow', 'Small label above heading', 'text', 'Heading', 'What we do', ['max' => 80, 'full' => true]),
        $field('title', 'Heading', 'title', 'Heading', 'Care that meets you *where you are*.', ['max' => 180, 'required' => true, 'full' => true, 'hint' => 'Wrap words in *asterisks* to italicise.']),
        $field('subtitle', 'Intro paragraph', 'textarea', 'Heading', 'From routine check-ups to confidential pregnancy support, every visit is doctor-led, unhurried and shaped around your needs.', ['max' => 600]),
        $field('button_label', 'Top button label', 'text', 'Buttons & footer', 'View all 10 services', ['max' => 60]),
        $field('button_url', 'Top button link', 'url', 'Buttons & footer', 'services.html', ['max' => 300]),
        $field('foot_prompt', 'Footer prompt text', 'text', 'Buttons & footer', 'Not sure where to start?', ['max' => 120]),
        $field('foot_link_label', 'Footer link label', 'text', 'Buttons & footer', 'Book a confidential consultation', ['max' => 80]),
        $field('foot_link_url', 'Footer link', 'url', 'Buttons & footer', 'booking.html', ['max' => 300]),
    ];

    /* ----------------------------- Difference --------------------------- */
    $features = [
        ['Time to be heard', 'Longer appointments and a doctor who listens before recommending.'],
        ['Privacy, without exception', 'Discreet spaces, confidential records and billing that never gives anything away.'],
        ['Clear, written plans', 'You leave knowing what happens next, why, and when to call us.'],
        ['Support that stays', 'Follow-up check-ins and an aftercare line for existing patients.'],
    ];
    $difference = [
        $field('image', 'Main image', 'image', 'Image & badge', 'assets/img/approach-doctor.jpg', ['max' => 420, 'full' => true]),
        $field('image_alt', 'Image description (alt text)', 'text', 'Image & badge', 'A Caring Doc doctor writing notes at a sunlit desk in a calm consultation room', ['max' => 240, 'full' => true]),
        $field('badge_title', 'Image badge — title', 'text', 'Image & badge', 'Time to be heard', ['max' => 60]),
        $field('badge_text', 'Image badge — text', 'text', 'Image & badge', 'Longer consultations, as standard', ['max' => 100]),
        $field('eyebrow', 'Small label above heading', 'text', 'Heading', 'The Caring Doc difference', ['max' => 80, 'full' => true]),
        $field('title', 'Heading', 'title', 'Heading', 'Unhurried care, built around *you*.', ['max' => 180, 'required' => true, 'full' => true, 'hint' => 'Wrap words in *asterisks* to italicise.']),
        $field('paragraph', 'Intro paragraph', 'textarea', 'Heading', "We believe good medicine starts with a proper conversation. That's why our appointments are longer, our explanations are clear and your preferences are central to every plan we make together.", ['max' => 700]),
    ];
    foreach ($features as $i => [$title, $text]) {
        $n = $i + 1;
        $difference[] = $field('feature_' . $n . '_title', 'Feature ' . $n . ' — title', 'text', 'Feature list', $title, ['max' => 70]);
        $difference[] = $field('feature_' . $n . '_text', 'Feature ' . $n . ' — text', 'textarea', 'Feature list', $text, ['max' => 240, 'full' => true]);
    }
    $difference[] = $field('signature_name', 'Signature — name', 'text', 'Signature (hidden when doctors are off)', 'Dr. Emma Hartley', ['max' => 80]);
    $difference[] = $field('signature_role', 'Signature — role', 'text', 'Signature (hidden when doctors are off)', 'Medical Director, Caring Doc', ['max' => 100]);
    $difference[] = $field('signature_avatar', 'Signature — photo', 'image', 'Signature (hidden when doctors are off)', 'assets/img/team-emma.jpg', ['max' => 420, 'full' => true]);
    $difference[] = $field('signature_link_label', 'Signature — link label', 'text', 'Signature (hidden when doctors are off)', 'Meet our team', ['max' => 60]);
    $difference[] = $field('signature_link_url', 'Signature — link', 'url', 'Signature (hidden when doctors are off)', 'about.html#team', ['max' => 300]);
    $sections['difference'] = $difference;

    /* ------------------------------ Promise ----------------------------- */
    $promiseCards = [
        ['Confidential by design', 'From discreet check-in and private rooms to encrypted records and neutral billing, your privacy is built into every step.'],
        ['Doctor-led, always', "Every assessment, prescription and follow-up plan is reviewed by a licensed physician. You'll know who is caring for you and why."],
        ['Support beyond the visit', 'Clear written next steps, a follow-up check-in after procedures and an aftercare line for existing patients when you need reassurance.'],
    ];
    $stats = [
        ['10', '+', "Women's health services"],
        ['6', '', 'Days open each week'],
        ['<24', 'h', 'Typical reply time'],
        ['100', '%', 'Strictly confidential'],
    ];
    $promise = [
        $field('eyebrow', 'Small label above heading', 'text', 'Heading', 'Our promise', ['max' => 80, 'full' => true]),
        $field('title', 'Heading', 'title', 'Heading', 'Private by design. *Personal* by nature.', ['max' => 180, 'required' => true, 'full' => true, 'hint' => 'Wrap words in *asterisks* to italicise.']),
        $field('subtitle', 'Intro paragraph', 'textarea', 'Heading', 'Good healthcare should feel safe in every sense. Here is what you can expect from the moment you get in touch.', ['max' => 600]),
    ];
    foreach ($promiseCards as $i => [$title, $text]) {
        $n = $i + 1;
        $promise[] = $field('card_' . $n . '_title', 'Card ' . $n . ' — title', 'text', 'Promise cards', $title, ['max' => 70]);
        $promise[] = $field('card_' . $n . '_text', 'Card ' . $n . ' — text', 'textarea', 'Promise cards', $text, ['max' => 300, 'full' => true]);
    }
    foreach ($stats as $i => [$value, $suffix, $label]) {
        $n = $i + 1;
        $promise[] = $field('stat_' . $n . '_value', 'Stat ' . $n . ' — number', 'text', 'Statistics', $value, ['max' => 12]);
        $promise[] = $field('stat_' . $n . '_suffix', 'Stat ' . $n . ' — suffix', 'text', 'Statistics', $suffix, ['max' => 6, 'placeholder' => 'e.g. +, %, h']);
        $promise[] = $field('stat_' . $n . '_label', 'Stat ' . $n . ' — label', 'text', 'Statistics', $label, ['max' => 80]);
    }
    $sections['promise'] = $promise;

    /* -------------------------------- Team ------------------------------ */
    $sections['team'] = [
        $field('eyebrow', 'Small label above heading', 'text', 'Heading', 'Our team', ['max' => 80, 'full' => true]),
        $field('title', 'Heading', 'title', 'Heading', 'Specialists who *listen* first.', ['max' => 180, 'required' => true, 'full' => true, 'hint' => 'Wrap words in *asterisks* to italicise.']),
        $field('subtitle', 'Intro paragraph', 'textarea', 'Heading', "A small, experienced team of women's health doctors — bringing together gynaecology, menopause care, fertility and sexual health under one roof.", ['max' => 600]),
        $field('button_label', 'Button label', 'text', 'Button', 'Meet the full team', ['max' => 60]),
        $field('button_url', 'Button link', 'url', 'Button', 'about.html#team', ['max' => 300]),
    ];

    /* ------------------------------- Stories ---------------------------- */
    $sections['stories'] = [
        $field('eyebrow', 'Small label above heading', 'text', 'Heading', 'Patient stories', ['max' => 80, 'full' => true]),
        $field('title', 'Heading', 'title', 'Heading', 'Care you can *feel*.', ['max' => 180, 'required' => true, 'full' => true, 'hint' => 'Wrap words in *asterisks* to italicise.']),
        $field('intro', 'Intro paragraph', 'textarea', 'Heading', 'The moments that matter most to us are the ones where patients tell us they feel heard, safe and respected.', ['max' => 600]),
        $field('placeholder_quote', 'Placeholder quote (until stories are verified)', 'textarea', 'Placeholder card', 'We share patient stories only with written consent.', ['max' => 400]),
        $field('placeholder_initial', 'Placeholder initials', 'text', 'Placeholder card', 'CD', ['max' => 4]),
        $field('placeholder_title', 'Placeholder title', 'text', 'Placeholder card', 'Verified patient stories', ['max' => 80]),
        $field('placeholder_text', 'Placeholder text', 'text', 'Placeholder card', 'Consent-confirmed stories are published here by our care team.', ['max' => 160, 'full' => true]),
        $field('note', 'Small note below stories', 'text', 'Placeholder card', 'Shared with written consent. Names and locations are shortened to protect privacy.', ['max' => 200, 'full' => true]),
    ];

    /* -------------------------------- FAQ ------------------------------- */
    $faqs = [
        ['Do I need a referral to book an appointment?', "No referral is needed for most of our services. You can request an appointment online or by WhatsApp, and our care coordinators will help you choose the right doctor. If your insurer requires a referral for reimbursement, bring it with you and we'll include it in your invoice."],
        ['How do you protect my privacy?', "Everything you share with us is treated as confidential. We use private consultation rooms, discreet check-in and neutral billing, and access to your records is limited to the people involved in your care. We will not leave clinical details in voicemails or messages, or contact you at home, unless you agree. You can read more in our [Privacy Policy](privacy.html)."],
        ['Is abortion available at Caring Doc?', "In the UAE, abortion is not available on request. The law permits it only in specific circumstances — including a risk to the woman's life, a proven fetal malformation, pregnancy resulting from rape or incest, or a request by both spouses — subject to approval by a health authority committee and a pregnancy limit of 120 days. We provide confidential, non-directive counselling. Where a termination is permitted, we provide doctor-led care and aftercare. If it is not an option for you, we will help you understand every choice available and refer you appropriately."],
        ['How much will my visit cost?', "Consultation fees depend on the service and doctor. After your consultation you will receive a written estimate before any treatment or procedure, and every care package clearly lists what is included. To ask about fees privately, [contact our care team](contact.html?subject=billing) or message us on WhatsApp."],
        ['Can I book a telehealth consultation from outside Dubai?', "Yes, for concerns that are suitable for virtual care you can book a private video appointment from anywhere. Some services need an in-person examination, scan or procedure; if that applies to you, we will explain before you book. Telehealth is not suitable for medical emergencies."],
    ];
    $faq = [
        $field('eyebrow', 'Small label above heading', 'text', 'Heading', 'Good to know', ['max' => 80, 'full' => true]),
        $field('title', 'Heading', 'title', 'Heading', 'Questions, answered *with care*.', ['max' => 180, 'required' => true, 'full' => true, 'hint' => 'Wrap words in *asterisks* to italicise.']),
        $field('intro', 'Intro paragraph', 'textarea', 'Heading', "It's natural to have questions before a women's health appointment. Here are a few things patients ask us most.", ['max' => 500]),
        $field('help_title', 'Help box — title', 'text', 'Help box & button', 'Prefer to ask us directly?', ['max' => 80]),
        $field('help_link_label', 'Help box — link label', 'text', 'Help box & button', 'Message our care team on WhatsApp', ['max' => 80]),
        $field('help_link_url', 'Help box — link (leave blank for clinic WhatsApp)', 'url', 'Help box & button', '', ['max' => 500, 'hint' => 'Leave blank to use the clinic WhatsApp number from Clinic settings.']),
        $field('button_label', 'Button label', 'text', 'Help box & button', 'View all FAQs', ['max' => 60]),
        $field('button_url', 'Button link', 'url', 'Help box & button', 'faq.html', ['max' => 300]),
    ];
    foreach ($faqs as $i => [$q, $a]) {
        $n = $i + 1;
        $faq[] = $field('faq_' . $n . '_q', 'Question ' . $n, 'text', 'Questions & answers', $q, ['max' => 180, 'required' => ($n === 1), 'full' => true]);
        $faq[] = $field('faq_' . $n . '_a', 'Answer ' . $n, 'textarea', 'Questions & answers', $a, ['max' => 1600, 'hint' => 'Use [link text](page.html) for links; separate paragraphs with a blank line.']);
    }
    $sections['faq'] = $faq;

    /* -------------------------------- CTA ------------------------------- */
    $sections['cta'] = [
        $field('eyebrow', 'Small label above heading', 'text', 'Heading', 'Ready when you are', ['max' => 80, 'full' => true]),
        $field('title', 'Heading', 'title', 'Heading', "You don't have to figure it out *alone*.", ['max' => 180, 'required' => true, 'full' => true, 'hint' => 'Wrap words in *asterisks* to italicise.']),
        $field('text', 'Paragraph', 'textarea', 'Heading', 'Book a private appointment or send us a message. Our care team will help you find the right next step — without pressure.', ['max' => 500]),
        $field('primary_label', 'Primary button label', 'text', 'Buttons & art', 'Book an appointment', ['max' => 60]),
        $field('primary_url', 'Primary button link', 'url', 'Buttons & art', 'booking.html', ['max' => 300]),
        $field('whatsapp_label', 'WhatsApp button label', 'text', 'Buttons & art', 'WhatsApp our care team', ['max' => 60]),
        $field('art_image', 'Corner image / logo', 'image', 'Buttons & art', 'assets/img/logo-mark.svg', ['max' => 420, 'full' => true]),
    ];

    /* ------------------------------- Custom ----------------------------- */
    $toneOptions = [
        ['value' => 'default', 'label' => 'Cream (default)'],
        ['value' => 'white', 'label' => 'White'],
        ['value' => 'sand', 'label' => 'Warm sand'],
        ['value' => 'dark', 'label' => 'Dark green'],
    ];
    $sections['custom'] = [
        $field('eyebrow', 'Small label above heading', 'text', 'Content', '', ['max' => 80, 'full' => true, 'placeholder' => 'e.g. Announcement or New service']),
        $field('title', 'Heading', 'title', 'Content', '', ['max' => 120, 'required' => true, 'full' => true, 'placeholder' => 'e.g. Now offering Saturday appointments']),
        $field('text', 'Text', 'textarea', 'Content', '', ['max' => 1000, 'hint' => 'Blank line starts a new paragraph. Use [link text](page.html) for links.']),
        $field('buttonLabel', 'Button label', 'text', 'Button', '', ['max' => 50, 'placeholder' => 'e.g. Book an appointment']),
        $field('buttonUrl', 'Button link', 'url', 'Button', '', ['max' => 500, 'placeholder' => '/booking.html or https://...']),
        $field('tone', 'Background style', 'select', 'Style & image', 'default', ['options' => $toneOptions, 'full' => true]),
        $field('image', 'Image (optional)', 'image', 'Style & image', '', ['max' => 420, 'full' => true, 'hint' => 'Adding an image turns this into a two-column section. Use /assets/img/... or https://...']),
        $field('imageAlt', 'Image description (alt text)', 'text', 'Style & image', '', ['max' => 160, 'full' => true]),
    ];

    $schema = $sections;
    return $schema;
}

function cd_home_section_fields(string $type): array {
    $schema = cd_home_section_schema();
    return $schema[$type] ?? [];
}

function cd_home_section_defaults(string $type): array {
    $fields = [];
    foreach (cd_home_section_fields($type) as $field) {
        $fields[$field['key']] = (string)($field['default'] ?? '');
    }
    return $fields;
}

function cd_default_home_sections(): array {
    return [
        ['id' => 'hero', 'type' => 'hero'],
        ['id' => 'trust', 'type' => 'trust'],
        ['id' => 'services', 'type' => 'services'],
        ['id' => 'difference', 'type' => 'difference'],
        ['id' => 'promise', 'type' => 'promise'],
        ['id' => 'team', 'type' => 'team'],
        ['id' => 'stories', 'type' => 'stories'],
        ['id' => 'faq', 'type' => 'faq'],
        ['id' => 'cta', 'type' => 'cta'],
    ];
}

function cd_normalize_home_sections($items): array {
    if (!is_array($items)) return cd_default_home_sections();
    $types = cd_home_section_types();
    $out = [];
    $seen = [];
    foreach (array_values($items) as $item) {
        if (!is_array($item)) continue;
        $type = trim((string)($item['type'] ?? ''));
        if (!isset($types[$type])) continue;
        $id = trim((string)($item['id'] ?? ''));
        if (!preg_match('/^[a-z0-9][a-z0-9-]{0,48}$/', $id)) $id = $type;
        $base = $id;
        $n = 2;
        while (isset($seen[$id])) $id = $base . '-' . $n++;
        $seen[$id] = true;

        $provided = (isset($item['fields']) && is_array($item['fields'])) ? $item['fields'] : [];
        // Migrate older custom sections that stored fields at the top level.
        if ($type === 'custom' && empty($provided)) {
            foreach (['eyebrow', 'title', 'text', 'buttonLabel', 'buttonUrl', 'tone'] as $legacyKey) {
                if (array_key_exists($legacyKey, $item)) $provided[$legacyKey] = $item[$legacyKey];
            }
        }
        $fields = cd_home_section_defaults($type);
        foreach ($fields as $key => $default) {
            if (array_key_exists($key, $provided) && (is_string($provided[$key]) || is_numeric($provided[$key]))) {
                $fields[$key] = trim((string)$provided[$key]);
            }
        }
        $out[] = ['id' => $id, 'type' => $type, 'fields' => $fields];
        if (count($out) >= 40) break;
    }
    return $out;
}

/** Saved homepage layout; an empty saved list stays empty (not replaced by defaults). */
function cd_home_sections(PDO $pdo): array {
    $raw = meta_get($pdo, 'home_sections');
    if ($raw === null || $raw === '') return cd_normalize_home_sections(cd_default_home_sections());
    $stored = json_decode($raw, true);
    if (!is_array($stored)) return cd_normalize_home_sections(cd_default_home_sections());
    return cd_normalize_home_sections($stored);
}

function cd_home_sections_meta(PDO $pdo): array {
    return [
        'updatedAt' => meta_get($pdo, 'home_sections_updated_at'),
        'updatedBy' => meta_get($pdo, 'home_sections_updated_by'),
    ];
}

function cd_save_home_sections(PDO $pdo, array $sections, string $updatedBy = ''): void {
    meta_set($pdo, 'home_sections', (string)json_encode(array_values($sections), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    meta_set($pdo, 'home_sections_updated_at', now_iso());
    meta_set($pdo, 'home_sections_updated_by', $updatedBy);
}

/* -------------------------------------------------------------------------- */
/* Admin-authored text formatting                                             */
/* -------------------------------------------------------------------------- */

/** Escape text and convert *word* spans to <em>word</em>. */
function cd_home_inline(string $text): string {
    $safe = e($text);
    return (string)preg_replace('/\*([^*\n]+)\*/', '<em>$1</em>', $safe);
}

/** Escape text, allow simple [label](url) links and *emphasis*, optionally nl2br. */
function cd_home_rich(string $text, bool $newlines = true): string {
    $safe = e($text);
    $safe = (string)preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', static function ($m): string {
        $url = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
        if (!cd_home_is_safe_url($url)) return $m[1];
        return '<a href="' . e($url) . '">' . $m[1] . '</a>';
    }, $safe);
    $safe = (string)preg_replace('/\*([^*\n]+)\*/', '<em>$1</em>', $safe);
    return $newlines ? nl2br($safe) : $safe;
}

function cd_home_paragraphs(string $text, string $class = ''): string {
    $html = '';
    foreach (preg_split('/\n{2,}/', trim($text)) ?: [] as $paragraph) {
        $paragraph = trim($paragraph);
        if ($paragraph === '') continue;
        $html .= '<p' . ($class !== '' ? ' class="' . e($class) . '"' : '') . '>' . cd_home_rich($paragraph) . '</p>';
    }
    return $html;
}

function cd_home_image_url(string $path): string {
    $path = trim($path);
    if ($path === '') return '';
    if (preg_match('#^https?://#i', $path) || strpos($path, '/') === 0) return $path;
    return '/' . $path;
}

/* -------------------------------------------------------------------------- */
/* Rendering                                                                  */
/* -------------------------------------------------------------------------- */

function cd_render_home_custom(array $section): string {
    $fields = $section['fields'] ?? cd_home_section_defaults('custom');
    $tone = (string)($fields['tone'] ?? 'default');
    $toneClass = in_array($tone, ['white', 'sand', 'dark'], true) ? ' section--' . $tone : '';
    $eyebrow = trim((string)($fields['eyebrow'] ?? ''));
    $title = trim((string)($fields['title'] ?? ''));
    $text = trim((string)($fields['text'] ?? ''));
    $buttonLabel = trim((string)($fields['buttonLabel'] ?? ''));
    $buttonUrl = trim((string)($fields['buttonUrl'] ?? ''));
    $image = trim((string)($fields['image'] ?? ''));
    $imageAlt = trim((string)($fields['imageAlt'] ?? ''));
    if ($title === '') $title = 'Custom section';

    $copy = '';
    if ($eyebrow !== '') $copy .= '            <p class="eyebrow">' . e($eyebrow) . '</p>' . "\n";
    $copy .= '            <h2 class="section-title">' . cd_home_inline($title) . '</h2>' . "\n";
    $copy .= cd_home_paragraphs($text, 'section-sub');
    if ($copy !== '') $copy = preg_replace('/^/m', '  ', $copy);
    if ($buttonLabel !== '' && $buttonUrl !== '') {
        $copy .= '              <div class="btn-row" style="margin-top:22px"><a class="btn btn--primary btn--lg" href="' . e($buttonUrl) . '">' . e($buttonLabel) . ' ' . arrow() . '</a></div>' . "\n";
    }

    $html = '    <section class="section' . $toneClass . ' home-custom-section" aria-label="' . e($title) . '">' . "\n";
    if ($image !== '') {
        $html .= '      <div class="container split">' . "\n";
        $html .= '        <div class="split__media reveal"><div class="split__frame"><img src="' . e(cd_home_image_url($image)) . '" alt="' . e($imageAlt) . '" loading="lazy" width="1600" height="1200"></div></div>' . "\n";
        $html .= '        <div class="split__content reveal" style="--delay:.1s">' . "\n" . '  ' . $copy . '        </div>' . "\n";
        $html .= '      </div>' . "\n";
    } else {
        $html .= '      <div class="container">' . "\n";
        $html .= '        <div class="section-head reveal">' . "\n";
        $html .= '          <div class="section-head__copy">' . "\n" . '  ' . $copy . '          </div>' . "\n";
        $html .= '        </div>' . "\n";
        $html .= '      </div>' . "\n";
    }
    $html .= '    </section>';
    return $html;
}

function cd_render_home_sections(PDO $pdo, array $config): string {
    $sections = cd_home_sections($pdo);
    $parts = [];
    $services = null;
    $doctors = null;
    foreach ($sections as $section) {
        $type = (string)($section['type'] ?? '');
        if ($type === 'team' && empty($config['clinic']['show_doctors'])) continue;
        $fields = $section['fields'] ?? cd_home_section_defaults($type);
        if ($type === 'custom') {
            $parts[] = cd_render_home_custom($section);
            continue;
        }
        $file = $config['root'] . '/views/home/' . $type . '.php';
        if (!is_file($file)) continue;
        ob_start();
        include $file;
        $markup = trim((string)ob_get_clean());
        if ($type === 'services') {
            if ($services === null) $services = list_services($pdo);
            $featured = array_slice(array_values(array_filter($services, static fn($s) => $s['featured'])), 0, 6);
            $markup = replace_block($markup, 'featured-services', implode("\n          ", array_map('service_card_html', $featured, array_keys($featured))));
        } elseif ($type === 'team') {
            if ($doctors === null) $doctors = list_doctors($pdo);
            $top = array_slice($doctors, 0, 3);
            $markup = replace_block($markup, 'team-featured', implode("\n          ", array_map('doctor_card_html', $top, array_keys($top))));
        } elseif ($type === 'stories') {
            $markup = replace_block($markup, 'stories', stories_section_html($pdo, $fields));
        }
        if ($markup !== '') $parts[] = $markup;
    }
    return implode("\n\n    ", $parts);
}
