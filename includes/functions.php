<?php
// Turns "Water Resource Assessment" into "water-resource-assessment"
function slugify(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text !== '' ? $text : 'item';
}

// Makes sure the slug is unique in the table (adds -2, -3 if needed).
// $table must always be a fixed name written by us, never user input.
function unique_slug(PDO $pdo, string $table, string $base, int $ignoreId = 0): string {
    $slug = $base;
    $i = 2;
    while (true) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `$table` WHERE slug = ? AND id <> ?");
        $stmt->execute([$slug, $ignoreId]);
        if ((int) $stmt->fetchColumn() === 0) {
            return $slug;
        }
        $slug = $base . '-' . $i++;
    }
}

// One-time messages ("Service added.") shown after a redirect
function flash_set(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $message];
}

function flash_show(): void {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show">'
           . e($f['msg'])
           . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

// Secure image upload. Returns [savedPath|null, errorMessage|null]
function upload_image(array $file, string $subfolder, int $maxBytes = 2097152): array {
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null]; // no file chosen, that is fine
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Upload failed. Please try again.'];
    }
    if ($file['size'] > $maxBytes) {
        return [null, 'The image is too large (maximum 2 MB).'];
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);

    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        return [null, 'Only valid JPG, PNG or WEBP images are allowed.'];
    }

    $dir = __DIR__ . '/../uploads/' . $subfolder;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return [null, 'Could not save the image.'];
    }
    return ['uploads/' . $subfolder . '/' . $name, null];
}

// Deletes an uploaded file, only if it is really inside /uploads
function delete_upload(?string $path): void {
    if (!$path) {
        return;
    }
    $full = realpath(__DIR__ . '/../' . $path);
    $base = realpath(__DIR__ . '/../uploads');
    if ($full && $base && strpos($full, $base) === 0 && is_file($full)) {
        unlink($full);
    }
}

// Fixed list of project categories (used by the admin form and the public filter)
function project_categories(): array {
    return [
        'EIA & Assessments',
        'Monitoring',
        'Water Resources',
        'ESG & Carbon',
        'Environmental Management',
        'Risk & Disaster Management',
        'Green Business',
        'Other',
    ];
}

// Coloured Completed / Ongoing label
function status_badge(string $status): string {
    $label = $status === 'completed' ? 'Completed' : 'Ongoing';
    $class = $status === 'completed' ? 'status-completed' : 'status-ongoing';
    return '<span class="badge status-badge ' . $class . '">' . $label . '</span>';
}

// Accepts only http:// or https:// links (blocks things like javascript:)
function is_valid_url(string $url): bool {
    return filter_var($url, FILTER_VALIDATE_URL) !== false
        && preg_match('#^https?://#i', $url) === 1;
}

function partner_types(): array {
    return [
        'partner'       => 'Partner',
        'certification' => 'Certification',
        'affiliation'   => 'Affiliation',
    ];
}

// Keeps only safe formatting tags from the editor.
// Removes scripts, event handlers (onclick...) and unsafe links.
function sanitize_html(string $html): string {
    if (trim($html) === '') {
        return '';
    }
    // The editor can send non-breaking spaces between words. Browsers cannot wrap such text,
// so long paragraphs would create a sideways scrollbar. Use normal spaces instead.
$html = str_replace(['&nbsp;', "\xC2\xA0"], ' ', $html);

    $allowed = ['p', 'br', 'strong', 'em', 'u', 's', 'h2', 'h3', 'ul', 'ol', 'li', 'blockquote', 'a'];
    $remove  = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math'];

    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8"><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();

    $root = $dom->getElementsByTagName('div')->item(0);
    if (!$root) {
        return '';
    }

    $clean = function (DOMNode $node) use (&$clean, $allowed, $remove) {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                continue;
            }
            if ($child->nodeType !== XML_ELEMENT_NODE) {
                $node->removeChild($child); // comments and other odd nodes
                continue;
            }

            $tag = strtolower($child->nodeName);

            if (in_array($tag, $remove, true)) {
                $node->removeChild($child);
                continue;
            }

            if (!in_array($tag, $allowed, true)) {
                // Unknown tag: keep its text, drop the tag itself
                $clean($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->nodeName);
                if ($tag === 'a' && $name === 'href') {
                    if (!preg_match('#^(https?://|mailto:|/|\#)#i', trim($attr->nodeValue))) {
                        $child->removeAttribute('href');
                    }
                    continue;
                }
                $child->removeAttribute($attr->nodeName);
            }
            if ($tag === 'a') {
                $child->setAttribute('rel', 'noopener noreferrer');
            }

            $clean($child);
        }
    };
    $clean($root);

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $dom->saveHTML($child);
    }
    return trim($out);
}

// "12 Mar 2026"
function post_date(?string $datetime): string {
    return $datetime ? date('d M Y', strtotime($datetime)) : '';
}

// Estimated reading time in minutes (about 200 words per minute)
function reading_time(string $html): int {
    $text  = trim(strip_tags($html));
    $words = $text === '' ? 0 : count(preg_split('/\s+/u', $text));
    return max(1, (int) ceil($words / 200));
}

// Link to one article
function post_url(string $slug): string {
    return BASE_URL . '/blog-post.php?slug=' . urlencode($slug);
}

function resource_types(): array {
    return [
        'guide'       => 'Guide',
        'report'      => 'Report',
        'article'     => 'Article',
        'educational' => 'Educational Material',
        'other'       => 'Other',
    ];
}

// 2516582 -> "2.4 MB"
function format_bytes(?int $bytes): string {
    if (!$bytes) {
        return '';
    }
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    return max(1, (int) round($bytes / 1024)) . ' KB';
}

// Secure PDF upload into the private /storage folder.
// Returns [savedPath|null, errorMessage|null, sizeInBytes|null]
function upload_pdf(array $file, string $subfolder, int $maxBytes = 10485760): array {
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null, null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Upload failed. The file may be too large for the server.', null];
    }
    if ($file['size'] > $maxBytes) {
        return [null, 'The PDF is too large (maximum 10 MB).', null];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $head  = file_get_contents($file['tmp_name'], false, null, 0, 5);

    if ($mime !== 'application/pdf' || $head !== '%PDF-') {
        return [null, 'Only valid PDF files are allowed.', null];
    }

    $dir = __DIR__ . '/../storage/' . $subfolder;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $name = bin2hex(random_bytes(16)) . '.pdf';
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return [null, 'Could not save the PDF.', null];
    }
    return ['storage/' . $subfolder . '/' . $name, null, (int) $file['size']];
}

// Deletes a file from /storage, only if it is really inside it
function delete_storage_file(?string $path): void {
    if (!$path) {
        return;
    }
    $full = realpath(__DIR__ . '/../' . $path);
    $base = realpath(__DIR__ . '/../storage');
    if ($full && $base && strpos($full, $base) === 0 && is_file($full)) {
        unlink($full);
    }
}

// Defines every setting once: the admin form and the validation are built from this list.
// key => [label, type, max length, help text]
function settings_fields(): array {
    return [
                'Home page' => [
            'home_hero_title'  => ['Hero headline', 'text', 120, 'The large headline at the top of the Home page.'],
            'home_hero_text'   => ['Hero text', 'textarea', 300, 'One or two sentences under the headline.'],
            'home_intro_title' => ['Introduction heading', 'text', 120, ''],
            'home_intro_text'  => ['Introduction text', 'textarea', 1200, 'Press Enter for a new paragraph.'],
        ],
        'About page' => [
            'about_intro' => ['About us text', 'textarea', 1500, 'Press Enter for a new paragraph.'],
            'mission'     => ['Mission', 'textarea', 600, ''],
            'vision'      => ['Vision', 'textarea', 600, ''],
        ],
        'Company' => [
            'company_name' => ['Company name', 'text', 100, 'Shown in the header, footer and browser title.'],
            'tagline'      => ['Tagline', 'text', 150, 'A short line describing the company (optional).'],
            'footer_about' => ['Footer description', 'textarea', 300, 'Short text shown in the footer.'],
            'secp_number'  => ['SECP registration number', 'text', 50, 'Optional. Shown only if filled in. Enter only a real number.'],
        ],
        'Contact' => [
            'email'             => ['Email', 'email', 120, ''],
            'notify_email'      => ['Inquiry notification email', 'email', 120, 'New website inquiries are emailed here. If empty, the main email above is used.'],
            'phone'             => ['Phone', 'text', 40, 'Example: +92 300 0000000'],
            'whatsapp'          => ['WhatsApp number', 'whatsapp', 20, 'Digits with country code, no + and no 0 at the start. Example for Pakistan: 923001234567'],
            'address'           => ['Office address', 'textarea', 250, ''],
            'working_hours'     => ['Working hours', 'text', 120, 'Example: Mon - Sat, 9:00 AM - 5:00 PM'],
            'google_maps_embed' => ['Google Maps embed link', 'maps', 600, 'In Google Maps: Share, then Embed a map, then copy only the link inside src="..."'],
        ],
        'Social media' => [
            'facebook_url'  => ['Facebook page', 'url', 255, 'https://...'],
            'linkedin_url'  => ['LinkedIn page', 'url', 255, 'https://...'],
            'instagram_url' => ['Instagram page', 'url', 255, 'https://...'],
            'youtube_url'   => ['YouTube channel', 'url', 255, 'https://...'],
        ],
        'SEO' => [
            'meta_description' => ['Default meta description', 'textarea', 300, 'Shown in Google results when a page has no description of its own.'],
        ],
    ];
}

// Social links that the owner has filled in: [icon, label, url]
function social_links(): array {
    $map = [
        'facebook_url'  => ['bi-facebook', 'Facebook'],
        'linkedin_url'  => ['bi-linkedin', 'LinkedIn'],
        'instagram_url' => ['bi-instagram', 'Instagram'],
        'youtube_url'   => ['bi-youtube', 'YouTube'],
    ];
    $out = [];
    foreach ($map as $key => [$icon, $label]) {
        $url = setting($key);
        if ($url !== '') {
            $out[] = [$icon, $label, $url];
        }
    }
    return $out;
}

// "+92 300 1234567" -> "tel:+923001234567"
function tel_href(string $phone): string {
    return 'tel:' . preg_replace('/[^\d+]/', '', $phone);
}

// Turns text with line breaks into safe <p> paragraphs
function paragraphs(string $text): string {
    $out = '';
    foreach (preg_split('/\R+/', trim($text)) as $line) {
        $line = trim($line);
        if ($line !== '') {
            $out .= '<p>' . e($line) . '</p>';
        }
    }
    return $out;
}



function inquiry_statuses(): array {
    return ['new' => 'New', 'read' => 'Read', 'replied' => 'Replied', 'archived' => 'Archived', 'spam' => 'Spam'];
}

function inquiry_badge(string $status): string {
    $classes = [
        'new' => 'bg-danger', 'read' => 'bg-secondary', 'replied' => 'bg-success',
        'archived' => 'bg-dark', 'spam' => 'bg-warning text-dark',
    ];
    $labels = inquiry_statuses();
    return '<span class="badge ' . ($classes[$status] ?? 'bg-secondary') . '">' . e($labels[$status] ?? $status) . '</span>';
}

// Turns a phone number into WhatsApp format (assumes Pakistan when there is no country code)
// 0300 1234567 -> 923001234567
function whatsapp_number(?string $phone): ?string {
    $d = preg_replace('/\D+/', '', (string) $phone);
    if ($d === '') {
        return null;
    }
    if (strpos($d, '00') === 0) {
        $d = substr($d, 2);
    }
    if (strlen($d) === 11 && $d[0] === '0') {
        return '92' . substr($d, 1);
    }
    if (strlen($d) === 10 && $d[0] === '3') {
        return '92' . $d;
    }
    return preg_match('/^[1-9]\d{9,14}$/', $d) ? $d : null;
}


// Emails the owner about a new inquiry. Never stops the visitor's request if sending fails.
function send_inquiry_email(array $i): void {
    $to = setting('notify_email') ?: setting('email');
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return;
    }

    $clean = function ($s) {
        return trim(str_replace(["\r", "\n"], ' ', (string) $s));
    };

    $host     = preg_replace('/^www\./', '', explode(':', $_SERVER['HTTP_HOST'] ?? 'localhost')[0]);
    $siteName = preg_replace('/[^\p{L}\p{N} .&-]/u', '', $clean(SITE_NAME)) ?: 'Website';
    $scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

    $kind    = $i['inquiry_type'] === 'consultation' ? 'consultation request' : 'inquiry';
    $subject = 'New ' . $kind . ' from ' . $clean($i['name']);

    $lines = [
        'A new ' . $kind . ' was sent from your website.',
        '',
        'Name: ' . $clean($i['name']),
        'Email: ' . $i['email'],
        'Phone: ' . ($i['phone'] ?: '-'),
        'Organization: ' . ($i['organization'] ?: '-'),
        'Service: ' . ($i['service_title'] ?: '-'),
        '',
        'Message:',
        $i['message'],
        '',
        'Open it in the admin panel: ' . $scheme . '://' . $host . BASE_URL . '/admin/inquiries.php',
    ];

    $headers = [
        'From: ' . $siteName . ' <noreply@' . $host . '>',
        'Reply-To: ' . $i['email'],   // already validated as an email address
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
    ];

    @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', implode("\r\n", $lines), implode("\r\n", $headers));
}

// Safe reading of URL values: always returns a plain string, never an array.
// (PHP 8 crashes if a visitor sends ?slug[]=x and we call trim() on it.)
function get_str(string $key, string $default = ''): string {
    return (isset($_GET[$key]) && is_string($_GET[$key])) ? trim($_GET[$key]) : $default;
}

// The address of the website: SITE_URL if set, otherwise taken from the request
function site_origin(): string {
    if (SITE_URL !== '') {
        return rtrim(SITE_URL, '/');
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

// The "official" address of the current page (for Google)
function canonical_url(): string {
    $path = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    if (substr($path, -10) === '/index.php') {
        $path = substr($path, 0, -9);
    }
    $q = [];
    foreach (['slug', 'category', 'page'] as $key) {
        $value = get_str($key);
        if ($value !== '' && !($key === 'page' && $value === '1')) {
            $q[$key] = $value;
        }
    }
    return site_origin() . $path . ($q ? '?' . http_build_query($q) : '');
}

// Returns an <img> tag for a file inside assets/images, or '' if the file does not exist
function site_logo(string $file, string $class = '', string $alt = ''): string {
    $path = __DIR__ . '/../assets/images/' . $file;
    if (!is_file($path)) {
        return '';
    }
    $size = @getimagesize($path);
    $dims = $size ? ' width="' . (int) $size[0] . '" height="' . (int) $size[1] . '"' : '';
    $ver  = (int) @filemtime($path);   // a new logo file is picked up automatically

    return '<img src="' . e(BASE_URL . '/assets/images/' . $file . '?v=' . $ver) . '" class="' . e($class) . '" alt="' . e($alt) . '"' . $dims . '>';
}

// Browser tab icon: favicon.png if it exists, otherwise logo.png
function favicon_links(): string {
    foreach (['favicon.png', 'logo.png'] as $file) {
        $path = __DIR__ . '/../assets/images/' . $file;
        if (is_file($path)) {
            $href = e(BASE_URL . '/assets/images/' . $file . '?v=' . (int) @filemtime($path));
            return '<link rel="icon" type="image/png" href="' . $href . '">' . "\n  "
                 . '<link rel="apple-touch-icon" href="' . $href . '">';
        }
    }
    return '';
}