<?php
declare(strict_types=1);

/** Read a config value (dot notation supported). */
function config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['config'] ?? [];
    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

/** Escape output for HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an application URL. */
function url(string $path = ''): string
{
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    $base = config('base_url', '');
    if ($path === '') {
        return $base !== '' ? $base : '/';
    }
    return $base . '/' . ltrim($path, '/');
}

/** Build an asset URL. */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/** Redirect and terminate. */
function redirect(string $path, int $status = 302): never
{
    header('Location: ' . url($path), true, $status);
    exit;
}

/** Current request path (without query string). */
function current_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = parse_url(config('base_url', ''), PHP_URL_PATH) ?: '';
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    return $path === '' ? '/' : $path;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Fetch a trimmed POST value. */
function post(string $key, mixed $default = ''): mixed
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $value;
}

/** Fetch a trimmed GET value. */
function query(string $key, mixed $default = ''): mixed
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $value;
}

/** Flash a message for the next request. */
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

/** Consume flash messages. */
function flashes(): array
{
    $items = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $items;
}

/** CSRF token for the current session. */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    $token ??= (string) ($_POST['_token'] ?? '');
    return $token !== '' && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $token);
}

/** Abort the request when the CSRF token is missing/invalid. */
function require_csrf(): void
{
    if (!verify_csrf()) {
        http_response_code(419);
        view('errors/419', ['pageTitle' => 'Session expired'], 'public');
        exit;
    }
}

/** Render a view inside a layout. */
function view(string $name, array $data = [], ?string $layout = 'public'): void
{
    $file = BASE_PATH . '/app/views/' . $name . '.php';
    if (!is_file($file)) {
        throw new RuntimeException('View not found: ' . $name);
    }

    extract($data, EXTR_SKIP);

    ob_start();
    require $file;
    $content = ob_get_clean();

    if ($layout === null) {
        echo $content;
        return;
    }

    $layoutFile = BASE_PATH . '/app/views/layouts/' . $layout . '.php';
    if (!is_file($layoutFile)) {
        throw new RuntimeException('Layout not found: ' . $layout);
    }
    require $layoutFile;
}

/** Render a friendly error page and stop. */
function is_api_request(): bool
{
    $path = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    return str_starts_with($path, '/api/');
}

function api_error_code(int $status): string
{
    return match ($status) {
        400 => 'bad_request',
        401 => 'unauthorized',
        403 => 'forbidden',
        404 => 'not_found',
        405 => 'method_not_allowed',
        419 => 'session_expired',
        422 => 'validation_failed',
        429 => 'rate_limited',
        500 => 'internal_error',
        default => 'error',
    };
}

function abort(int $code, string $message = ''): never
{
    if (is_api_request()) {
        $messages = [
            400 => 'The request could not be processed.',
            401 => 'Authentication is required.',
            403 => 'You do not have permission to perform this action.',
            404 => 'The requested resource was not found.',
            405 => 'The requested method is not allowed for this endpoint.',
            419 => 'The session or CSRF token has expired.',
            422 => 'The submitted data could not be validated.',
            429 => 'Too many requests. Please try again later.',
            500 => 'An unexpected error occurred.',
        ];
        \App\Api\ApiResponse::error($code, api_error_code($code), $message !== '' ? $message : ($messages[$code] ?? 'An error occurred.'));
    }

    http_response_code($code);
    $titles = [
        403 => 'Access denied',
        404 => 'Page not found',
        405 => 'Method not allowed',
        419 => 'Session expired',
        500 => 'Something went wrong',
    ];
    view('errors/error', [
        'pageTitle' => $titles[$code] ?? 'Error',
        'code'      => $code,
        'message'   => $message,
    ], 'public');
    exit;
}

/** Return a JSON response. */
function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function now_utc(): string
{
    return gmdate('Y-m-d H:i:s');
}

/** Format a stored UTC timestamp in Philippine time. */
function format_datetime(?string $value, string $format = 'M j, Y g:i A'): string
{
    if (!$value) {
        return '—';
    }
    try {
        $date = new DateTimeImmutable($value, new DateTimeZone('UTC'));
        return $date->setTimezone(new DateTimeZone(config('timezone')))->format($format);
    } catch (Throwable) {
        return $value;
    }
}

function format_date(?string $value, string $format = 'M j, Y'): string
{
    return format_datetime($value, $format);
}

/** Human relative time, e.g. "2 days ago". */
function time_ago(?string $value): string
{
    if (!$value) {
        return '—';
    }
    try {
        $then = new DateTimeImmutable($value, new DateTimeZone('UTC'));
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $diff = $now->getTimestamp() - $then->getTimestamp();

        if ($diff < 60) {
            return 'just now';
        }
        if ($diff < 3600) {
            $m = (int) floor($diff / 60);
            return $m . ' minute' . ($m === 1 ? '' : 's') . ' ago';
        }
        if ($diff < 86400) {
            $h = (int) floor($diff / 3600);
            return $h . ' hour' . ($h === 1 ? '' : 's') . ' ago';
        }
        if ($diff < 86400 * 30) {
            $d = (int) floor($diff / 86400);
            return $d . ' day' . ($d === 1 ? '' : 's') . ' ago';
        }
        return format_date($value, 'M j, Y');
    } catch (Throwable) {
        return format_date($value, 'M j, Y');
    }
}

/** Format a peso amount. */
function format_price(float|int|string|null $amount): string
{
    $amount = (float) $amount;
    $formatted = fmod($amount, 1.0) === 0.0
        ? number_format($amount, 0)
        : number_format($amount, 2);
    return '₱' . $formatted;
}

function star_rating(?float $rating): string
{
    $rating = max(0, min(5, (float) $rating));
    $width = ($rating / 5) * 100;
    return '<span class="stars" role="img" aria-label="' . e(number_format($rating, 1)) . ' out of 5">'
        . '<span class="stars-base" aria-hidden="true">★★★★★</span>'
        . '<span class="stars-fill" aria-hidden="true" style="width:' . $width . '%">★★★★★</span>'
        . '</span>';
}

function rating_text(?float $rating, int $count): string
{
    if ($count === 0) {
        return '<span class="rating-empty">No reviews yet</span>';
    }
    return '<span class="rating-value">' . e(number_format((float) $rating, 1)) . '</span> '
        . star_rating($rating)
        . ' <span class="rating-count">(' . $count . ')</span>';
}

function shop_url(array $shop): string
{
    return url('/shop/' . (int) $shop['id']);
}

/** Resolve a stored photo path (uploads/... or assets/...) to a public URL. */
function photo_url(?string $path): string
{
    if (!$path) {
        return asset('img/shop-placeholder.svg');
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return url('/' . ltrim($path, '/'));
}

function shop_cover(?string $path): string
{
    return photo_url($path);
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        if ($part !== '') {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }
    }
    return $letters !== '' ? $letters : '?';
}

function truncate(string $text, int $limit = 120): string
{
    $text = trim(strip_tags($text));
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $limit - 1)) . '…';
}

function slugify(string $value): string
{
    $value = mb_strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/u', '-', $value) ?? '';
    return trim($value, '-') ?: 'shop';
}

/** Generate a unique slug in the given table. */
function unique_slug(string $table, string $value, ?int $ignoreId = null): string
{
    $base = slugify($value);
    $slug = $base;
    $i = 2;
    while (true) {
        $sql = "SELECT COUNT(*) FROM {$table} WHERE slug = :slug";
        $params = [':slug' => $slug];
        if ($ignoreId !== null) {
            $sql .= ' AND id != :id';
            $params[':id'] = $ignoreId;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        if ((int) $stmt->fetchColumn() === 0) {
            return $slug;
        }
        $slug = $base . '-' . $i++;
    }
}

/** Haversine distance in kilometres. */
function distance_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $r = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2
        + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function format_distance(float $km): string
{
    if ($km < 1) {
        return number_format($km * 1000, 0) . ' m';
    }
    return number_format($km, 1) . ' km';
}

/** Weekday keys used by operating-hours JSON. */
function week_days(): array
{
    return [
        'monday' => 'Monday',
        'tuesday' => 'Tuesday',
        'wednesday' => 'Wednesday',
        'thursday' => 'Thursday',
        'friday' => 'Friday',
        'saturday' => 'Saturday',
        'sunday' => 'Sunday',
    ];
}

function default_hours(): array
{
    $hours = [];
    foreach (week_days() as $key => $label) {
        $hours[$key] = [
            'closed' => $key === 'sunday',
            'open'   => '09:00',
            'close'  => '19:00',
        ];
    }
    return $hours;
}

function decode_hours(?string $json): array
{
    $decoded = [];
    if ($json) {
        $decoded = json_decode($json, true) ?: [];
    }
    $hours = [];
    foreach (week_days() as $key => $label) {
        $row = $decoded[$key] ?? [];
        $hours[$key] = [
            'closed' => (bool) ($row['closed'] ?? false),
            'open'   => $row['open'] ?? '09:00',
            'close'  => $row['close'] ?? '19:00',
        ];
    }
    return $hours;
}

/** 24h time to a readable 12h time. */
function time_12h(?string $time): string
{
    if (!$time || !preg_match('/^\d{1,2}:\d{2}/', $time)) {
        return '—';
    }
    [$h, $m] = array_map('intval', explode(':', substr($time, 0, 5)));
    $suffix = $h >= 12 ? 'PM' : 'AM';
    $h12 = $h % 12;
    if ($h12 === 0) {
        $h12 = 12;
    }
    return $h12 . ':' . str_pad((string) $m, 2, '0', STR_PAD_LEFT) . ' ' . $suffix;
}

/**
 * Live open/closed state based on operating-hours JSON.
 * Supports overnight closing times.
 */
function shop_open_state(?string $json): array
{
    $hours = decode_hours($json);
    $now = new DateTimeImmutable('now', new DateTimeZone(config('timezone')));
    $dayKeys = array_keys(week_days());
    $todayIndex = (int) $now->format('N') - 1; // 0 = Monday
    $nowMinutes = ((int) $now->format('G')) * 60 + (int) $now->format('i');

    // Check today (including a previous-day overnight shift).
    for ($offset = 0; $offset <= 1; $offset++) {
        $index = ($todayIndex - $offset + 7) % 7;
        $key = $dayKeys[$index];
        $row = $hours[$key];
        if ($row['closed']) {
            continue;
        }
        $start = minutes_from_time($row['open']);
        $end = minutes_from_time($row['close']);
        if ($end <= $start) {
            $end += 1440;
        }
        $checkMinutes = $nowMinutes + ($offset * 1440);
        if ($checkMinutes >= $start && $checkMinutes < $end) {
            return [
                'open'   => true,
                'label'  => 'Open now',
                'detail' => 'Closes at ' . time_12h($row['close']),
            ];
        }
    }

    // Find the next opening within the next week.
    for ($i = 0; $i < 8; $i++) {
        $index = ($todayIndex + $i) % 7;
        $key = $dayKeys[$index];
        $row = $hours[$key];
        if ($row['closed']) {
            continue;
        }
        $start = minutes_from_time($row['open']);
        if ($i === 0 && $nowMinutes >= $start) {
            continue;
        }
        $dayLabel = $i === 0 ? 'today' : ($i === 1 ? 'tomorrow' : week_days()[$key]);
        return [
            'open'   => false,
            'label'  => 'Closed',
            'detail' => 'Opens ' . $dayLabel . ' at ' . time_12h($row['open']),
        ];
    }

    return ['open' => false, 'label' => 'Closed', 'detail' => 'Hours not available'];
}

function minutes_from_time(string $time): int
{
    [$h, $m] = array_map('intval', explode(':', substr($time . ':00', 0, 5)));
    return $h * 60 + $m;
}

/** Pagination metadata. */
function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int) ceil($total / max(1, $perPage)));
    $page = max(1, min($page, $pages));
    $offset = ($page - 1) * $perPage;

    return [
        'total'    => $total,
        'per_page' => $perPage,
        'page'     => $page,
        'pages'    => $pages,
        'offset'   => $offset,
        'from'     => $total === 0 ? 0 : $offset + 1,
        'to'       => min($offset + $perPage, $total),
    ];
}

/** Build a URL preserving the current query string and replacing given keys. */
function query_url(array $params, ?string $path = null): string
{
    $path ??= current_path();
    $query = $_GET;
    foreach ($params as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        } else {
            $query[$key] = $value;
        }
    }
    $qs = http_build_query($query);
    return url($path) . ($qs !== '' ? '?' . $qs : '');
}

/** Render pagination controls. */
function pagination_html(array $pagination): string
{
    if (($pagination['pages'] ?? 1) <= 1) {
        return '';
    }
    $page = (int) $pagination['page'];
    $pages = (int) $pagination['pages'];
    $html = '<nav class="pagination" aria-label="Pagination">';
    $html .= '<a class="page-btn" href="' . e(query_url(['page' => max(1, $page - 1)])) . '"' . ($page <= 1 ? ' aria-disabled="true" tabindex="-1"' : '') . ' aria-label="Previous page">‹</a>';

    $start = max(1, $page - 2);
    $end = min($pages, $page + 2);
    if ($start > 1) {
        $html .= '<a class="page-btn" href="' . e(query_url(['page' => 1])) . '">1</a>';
        if ($start > 2) {
            $html .= '<span class="page-gap">…</span>';
        }
    }
    for ($i = $start; $i <= $end; $i++) {
        $html .= '<a class="page-btn' . ($i === $page ? ' is-active' : '') . '" href="' . e(query_url(['page' => $i])) . '">' . $i . '</a>';
    }
    if ($end < $pages) {
        if ($end < $pages - 1) {
            $html .= '<span class="page-gap">…</span>';
        }
        $html .= '<a class="page-btn" href="' . e(query_url(['page' => $pages])) . '">' . $pages . '</a>';
    }

    $html .= '<a class="page-btn" href="' . e(query_url(['page' => min($pages, $page + 1)])) . '"' . ($page >= $pages ? ' aria-disabled="true" tabindex="-1"' : '') . ' aria-label="Next page">›</a>';
    return $html . '</nav>';
}

/**
 * Validate input. Rules: required, nullable, email, integer, numeric,
 * min:n, max:n, between:a,b, in:a,b, same:field, accepted, url, regex:...
 */
function validate(array $data, array $rules): array
{
    $errors = [];

    foreach ($rules as $field => $ruleString) {
        $value = $data[$field] ?? '';
        $value = is_string($value) ? trim($value) : $value;
        $parts = explode('|', $ruleString);
        $isRequired = in_array('required', $parts, true);

        if ($value === '' || $value === null) {
            if ($isRequired) {
                $errors[$field] = 'This field is required.';
            }
            continue;
        }

        foreach ($parts as $rule) {
            if ($rule === '' || $rule === 'required' || $rule === 'nullable') {
                continue;
            }
            [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);

            switch ($name) {
                case 'email':
                    if (!filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
                        $errors[$field] = 'Enter a valid email address.';
                    }
                    break;
                case 'integer':
                    if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                        $errors[$field] = 'Enter a whole number.';
                    }
                    break;
                case 'numeric':
                    if (!is_numeric($value)) {
                        $errors[$field] = 'Enter a valid number.';
                    }
                    break;
                case 'min':
                    $min = (int) $param;
                    if (mb_strlen((string) $value) < $min) {
                        $errors[$field] = 'Must be at least ' . $min . ' characters.';
                    }
                    break;
                case 'max':
                    $max = (int) $param;
                    if (mb_strlen((string) $value) > $max) {
                        $errors[$field] = 'Must be no more than ' . $max . ' characters.';
                    }
                    break;
                case 'between':
                    [$low, $high] = array_map('floatval', explode(',', (string) $param));
                    if ((float) $value < $low || (float) $value > $high) {
                        $errors[$field] = "Must be between {$low} and {$high}.";
                    }
                    break;
                case 'in':
                    $allowed = explode(',', (string) $param);
                    if (!in_array((string) $value, $allowed, true)) {
                        $errors[$field] = 'Select a valid option.';
                    }
                    break;
                case 'same':
                    if ((string) $value !== (string) ($data[$param] ?? '')) {
                        $errors[$field] = 'The values do not match.';
                    }
                    break;
                case 'accepted':
                    if (!in_array((string) $value, ['1', 'on', 'yes', 'true'], true)) {
                        $errors[$field] = 'Please accept to continue.';
                    }
                    break;
                case 'url':
                    if (!filter_var((string) $value, FILTER_VALIDATE_URL)) {
                        $errors[$field] = 'Enter a valid URL.';
                    }
                    break;
                case 'regex':
                    if (@preg_match($param ?? '', (string) $value) !== 1) {
                        $errors[$field] = 'The format is invalid.';
                    }
                    break;
            }
        }
    }

    return $errors;
}

/** First error message for a field, or null. */
function field_error(array $errors, string $field): ?string
{
    return $errors[$field] ?? null;
}

/** Add an "is-invalid" class when a field has an error. */
function invalid_class(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' is-invalid' : '';
}

/** Store an uploaded image safely and return its relative path. */
function store_photo(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The upload failed. Please try again.');
    }

    $max = (int) config('max_upload');
    if (($file['size'] ?? 0) <= 0) {
        throw new RuntimeException('The selected file is empty.');
    }
    if (($file['size'] ?? 0) > $max) {
        throw new RuntimeException('Images must be 5 MB or smaller.');
    }
    if (!is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new RuntimeException('Invalid upload.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: '';
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Only JPG, PNG or WebP images are allowed.');
    }
    if (@getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('The file is not a valid image.');
    }

    $dir = (string) config('upload_dir');
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
        throw new RuntimeException('Upload directory is not writable.');
    }

    $filename = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
        throw new RuntimeException('Unable to save the uploaded image.');
    }
    @chmod($dir . '/' . $filename, 0644);

    return 'uploads/' . $filename;
}

/** Delete an uploaded file (never touches seeded assets). */
function delete_photo_file(?string $path): void
{
    if (!$path || !str_starts_with($path, 'uploads/')) {
        return;
    }
    $filename = basename($path);
    $full = (string) config('upload_dir') . '/' . $filename;
    if (is_file($full)) {
        @unlink($full);
    }
}

function selected(mixed $value, mixed $expected, string $output = 'selected'): string
{
    return (string) $value === (string) $expected ? $output : '';
}

function checked(mixed $value, string $output = 'checked'): string
{
    return $value ? $output : '';
}

function status_label(string $status): string
{
    return ucfirst(str_replace('_', ' ', $status));
}

function status_badge(string $status): string
{
    $status = strtolower($status);
    return '<span class="badge badge-' . e($status) . '">' . e(status_label($status)) . '</span>';
}

function safe_next(?string $next): string
{
    if (!$next) {
        return '';
    }
    if (str_starts_with($next, '/') && !str_starts_with($next, '//')) {
        return $next;
    }
    return '';
}

/** Mati City barangays (partial list of the city's 26 barangays). */
function mati_barangays(): array
{
    return [
        'Central (Poblacion)',
        'Badas',
        'Bobon',
        'Cabuaya',
        'Culian',
        'Dahican',
        'Dawan',
        'Don Enrique Lopez',
        'Don Martin Marundan',
        'Don Salvador Lopez Sr.',
        'Lanca',
        'Lawigan',
        'Libudon',
        'Limot',
        'Luban',
        'Macambol',
        'Mamali',
        'Matiao',
        'Mayo',
        'Sainz',
        'Sanghay',
        'Tagabakid',
        'Tagbinonga',
        'Taguibo',
        'Tamisan',
    ];
}

/** Inline SVG icon set (24x24, stroke-based). */
function icon(string $name, string $class = ''): string
{
    $paths = [
        'scissors'    => '<circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M20 4 8.12 15.88M14.47 14.48 20 20M8.12 8.12 12 12"/>',
        'sparkles'    => '<path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/><path d="M5 3v4M3 5h4M19 17v4M17 19h4"/>',
        'flower'      => '<circle cx="12" cy="12" r="3"/><path d="M12 16.5a4.5 4.5 0 1 1-4.5-4.5"/><path d="M12 7.5a4.5 4.5 0 1 1 4.5 4.5"/><path d="M7.5 12a4.5 4.5 0 1 1 4.5 4.5"/><path d="M16.5 12a4.5 4.5 0 1 1-4.5-4.5"/>',
        'spa'         => '<path d="M12 21c-4.4 0-8-3.6-8-8 4.4 0 8 3.6 8 8Z"/><path d="M12 21c4.4 0 8-3.6 8-8-4.4 0-8 3.6-8 8Z"/><path d="M12 21c0-5 2-9 6-12-1 5-3 9-6 12Z"/><path d="M12 21c0-5-2-9-6-12 1 5 3 9 6 12Z"/>',
        'brush'       => '<path d="m9.06 11.9 8.07-8.06a2.85 2.85 0 1 1 4.03 4.03l-8.06 8.08"/><path d="M7.07 14.94c-1.66 0-3 1.35-3 3.02 0 1.33-2.5 1.52-2 2.02 1.08 1.1 2.49 2.02 4 2.02 2.2 0 4-1.8 4-4.04a3.01 3.01 0 0 0-3-3.02Z"/>',
        'search'      => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'map-pin'     => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'star'        => '<path d="m12 2 3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01Z"/>',
        'phone'       => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92Z"/>',
        'clock'       => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'calendar'    => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'mail'        => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'users'       => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user'        => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'store'       => '<path d="m3 9 1.5-5h15L21 9"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M4 12v8h16v-8"/><path d="M9 20v-5h6v5"/>',
        'shield'      => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>',
        'dashboard'   => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'logout'      => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
        'menu'        => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'close'       => '<path d="M18 6 6 18M6 6l12 12"/>',
        'chevron-down'=> '<path d="m6 9 6 6 6-6"/>',
        'chevron-left'=> '<path d="m15 18-6-6 6-6"/>',
        'chevron-right'=> '<path d="m9 18 6-6-6-6"/>',
        'arrow-right' => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'arrow-up-right' => '<path d="M7 17 17 7M7 7h10v10"/>',
        'check'       => '<path d="M20 6 9 17l-5-5"/>',
        'check-circle'=> '<circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
        'x-circle'    => '<circle cx="12" cy="12" r="9"/><path d="m15 9-6 6M9 9l6 6"/>',
        'alert'       => '<path d="M10.3 3.6 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.6a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
        'info'        => '<circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/>',
        'plus'        => '<path d="M12 5v14M5 12h14"/>',
        'edit'        => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4Z"/>',
        'trash'       => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5"/>',
        'image'       => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-4.6-4.6a2 2 0 0 0-2.8 0L3 21"/>',
        'camera'      => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3Z"/><circle cx="12" cy="13" r="3"/>',
        'navigation'  => '<path d="m3 11 19-9-9 19-2-8-8-2Z"/>',
        'heart'       => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0 0-7.8Z"/>',
        'filter'      => '<path d="M22 3H2l8 9.5V19l4 2v-8.5L22 3Z"/>',
        'eye'         => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off'     => '<path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.9 10.9 0 0 1 12 5c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.2 3.3M6.6 6.6A18 18 0 0 0 2 12s3.5 7 10 7a10.6 10.6 0 0 0 5.4-1.5"/>',
        'settings'    => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/>',
        'tag'         => '<path d="M20.6 13.4 12 22l-9-9V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'external'    => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><path d="M15 3h6v6M10 14 21 3"/>',
        'refresh'     => '<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/>',
        'chair'       => '<path d="M6 11V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v6"/><rect x="4" y="11" width="16" height="4" rx="1"/><path d="M7 15v6M17 15v6"/>',
        'quote'       => '<path d="M10 11H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v7a4 4 0 0 1-4 4"/><path d="M20 11h-4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v7a4 4 0 0 1-4 4"/>',
    ];
    $path = $paths[$name] ?? $paths['info'];
    return '<svg class="icon ' . e($class) . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

/** Category icon key -> visual icon. */
function category_icon(string $icon): string
{
    return icon($icon, 'icon-category');
}

/** Render shop kind label. */
function shop_kind_label(string $kind): string
{
    return match ($kind) {
        'barbershop' => 'Barbershop',
        'salon'      => 'Salon',
        default      => 'Barbershop & Salon',
    };
}

/** Abbreviated price range explanation. */
function price_range_label(string $range): string
{
    return match ($range) {
        '₱'  => 'Budget-friendly',
        '₱₱' => 'Mid-range',
        '₱₱₱' => 'Premium',
        default => 'Price varies',
    };
}
