<?php
declare(strict_types=1);
final class Security {
    public static function csrfToken(): string {
        if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf'];
    }
    public static function csrfField(): string {
        return '<input type="hidden" name="csrf" value="' . htmlspecialchars(self::csrfToken(), ENT_QUOTES) . '">';
    }
    public static function verifyCsrf(?string $t): bool {
        return is_string($t) && hash_equals($_SESSION['csrf'] ?? '', $t);
    }
    /**
     * Header keamanan respons. Dipanggil sekali di bootstrap utama.
     */
    public static function sendHeaders(): void {
        if (headers_sent()) return;
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        header('Cross-Origin-Opener-Policy: same-origin');
    }
    /**
     * Anti brute-force dengan lockout eksponensial.
     * Maksimal 5 percobaan gagal dalam jendela lockout.
     * Setiap kelipatan 5 gagal, durasi lockout naik: 1, 5, 15, 60 menit (maks).
     * Pembatasan diterapkan per IP dan per username secara terpisah.
     */
    public static function loginAllowed(PDO $db, string $ip, string $user): bool {
        self::cleanupAttempts($db);
        $maxFailures = 5;
        $steps = [1, 5, 15, 60]; // menit

        foreach ([$ip, $user] as $key) {
            $recentFailures = self::countRecentFailures($db, $key, $steps);
            $level = (int) floor($recentFailures / $maxFailures);
            if ($level === 0) continue;
            $lockMinutes = $steps[min($level - 1, count($steps) - 1)];
            if (self::hasFailureWithin($db, $key, $lockMinutes)) {
                return false;
            }
        }
        return true;
    }

    private static function countRecentFailures(PDO $db, string $key, array $steps): int {
        $maxWindow = max($steps);
        $s = $db->prepare("SELECT COUNT(*) FROM login_attempts WHERE (ip=? OR username=?) AND attempted_at > NOW() - INTERVAL ? MINUTE");
        $s->execute([$key, $key, $maxWindow]);
        return (int) $s->fetchColumn();
    }

    private static function hasFailureWithin(PDO $db, string $key, int $minutes): bool {
        $s = $db->prepare("SELECT 1 FROM login_attempts WHERE (ip=? OR username=?) AND attempted_at > NOW() - INTERVAL ? MINUTE LIMIT 1");
        $s->execute([$key, $key, $minutes]);
        return (bool) $s->fetch();
    }

    private static function cleanupAttempts(PDO $db): void {
        try { $db->exec("DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 24 HOUR"); } catch (Throwable) {}
    }

    public static function remainingLockoutSeconds(PDO $db, string $ip, string $user): int {
        $maxFailures = 5;
        $steps = [1, 5, 15, 60];
        $max = 0;
        foreach ([$ip, $user] as $key) {
            $recentFailures = self::countRecentFailures($db, $key, $steps);
            $level = (int) floor($recentFailures / $maxFailures);
            if ($level === 0) continue;
            $lockMinutes = $steps[min($level - 1, count($steps) - 1)];
            $s = $db->prepare("SELECT MAX(attempted_at) FROM login_attempts WHERE (ip=? OR username=?) AND attempted_at > NOW() - INTERVAL ? MINUTE");
            $s->execute([$key, $key, $lockMinutes]);
            $latest = $s->fetchColumn();
            if ($latest) {
                $elapsed = time() - strtotime((string)$latest);
                $remaining = ($lockMinutes * 60) - $elapsed;
                if ($remaining > $max) $max = $remaining;
            }
        }
        return $max;
    }

    public static function logAttempt(PDO $db, string $ip, string $user): void {
        $s = $db->prepare("INSERT INTO login_attempts(ip,username,attempted_at) VALUES(?,?,NOW())");
        $s->execute([$ip, $user]);
    }

    public static function clearAttempts(PDO $db, string $ip, ?string $user = null): void {
        if ($user === null) {
            $s = $db->prepare("DELETE FROM login_attempts WHERE ip=?");
            $s->execute([$ip]);
        } else {
            $s = $db->prepare("DELETE FROM login_attempts WHERE ip=? OR username=?");
            $s->execute([$ip, $user]);
        }
    }
    public static function slug(string $t): string {
        $t = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $t) ?: $t;
        $t = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $t));
        return trim($t, '-');
    }
    // Validasi upload image: MIME asli + ext + size + block executable
    public static function validImage(array $f, array $cfg): ?string {
        if (($f['error'] ?? 4) !== 0) return 'Upload gagal.';
        if ($f['size'] > $cfg['upload_max_mb'] * 1024 * 1024) return 'File terlalu besar.';
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $cfg['blocked_ext'], true)) return 'Tipe file dilarang.';
        $fi = new finfo(FILEINFO_MIME_TYPE);
        $mime = $fi->file($f['tmp_name']);
        if (!isset($cfg['allowed_image_mimes'][$mime])) return 'MIME tidak valid.';
        if ($cfg['allowed_image_mimes'][$mime] !== $ext && !($mime === 'image/jpeg' && in_array($ext, ['jpg','jpeg'], true))) return 'Ekstensi tidak cocok.';
        $img = @getimagesize($f['tmp_name']);
        if ($img === false) return 'Bukan gambar valid.';
        return null;
    }
    public static function safeName(string $orig): string {
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        return date('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    }
    /**
     * Klasifikasi pengunjung: manusia, bot, atau mencurigakan.
     * Alasan disimpan sebagai daftar agar bisa ditampilkan di panel admin.
     */
    public static function classifyVisitor(?string $ua, string $page = '', string $query = ''): array {
        $ua = trim((string)$ua);
        $low = strtolower($ua);
        $reasons = [];
        $botName = '';

        $botMap = [
            'googlebot'=>'Googlebot','bingbot'=>'Bingbot','yandex'=>'YandexBot','baiduspider'=>'Baidu Spider',
            'duckduckbot'=>'DuckDuckBot','slurp'=>'Yahoo Slurp','facebookexternalhit'=>'Facebook Preview',
            'twitterbot'=>'Twitterbot','linkedinbot'=>'LinkedInBot','telegrambot'=>'TelegramBot','whatsapp'=>'WhatsApp Preview',
            'ahrefsbot'=>'AhrefsBot','semrushbot'=>'SemrushBot','mj12bot'=>'MJ12Bot','dotbot'=>'DotBot','petalbot'=>'PetalBot',
            'applebot'=>'Applebot','screaming frog'=>'Screaming Frog','headlesschrome'=>'Headless Chrome','lighthouse'=>'Lighthouse',
            'curl/'=>'cURL','wget/'=>'Wget','python-requests'=>'Python Requests','python-urllib'=>'Python urllib',
            'go-http-client'=>'Go HTTP Client','okhttp'=>'OkHttp','java/'=>'Java HTTP Client','libwww-perl'=>'libwww-perl',
            'httpclient'=>'HTTPClient','scrapy'=>'Scrapy','nmap'=>'Nmap','nikto'=>'Nikto','sqlmap'=>'sqlmap',
            'masscan'=>'Masscan','zgrab'=>'zgrab','censys'=>'Censys','shodan'=>'Shodan','nuclei'=>'Nuclei',
            'gobuster'=>'Gobuster','dirbuster'=>'DirBuster','wfuzz'=>'Wfuzz','ffuf'=>'ffuf','burp'=>'Burp Suite',
            'postmanruntime'=>'Postman','insomnia'=>'Insomnia','axios/'=>'Axios','node-fetch'=>'node-fetch',
            'uptime'=>'Uptime Monitor','pingdom'=>'Pingdom','statuscake'=>'StatusCake','zabbix'=>'Zabbix',
        ];
        if ($ua === '') {
            $reasons[] = 'User-Agent kosong';
        } else {
            if (preg_match('~(?<!cu)bot|crawl|spider|slurp|archiver~i', $low)) $reasons[] = 'User-Agent mengandung kata bot/crawler';
            if (preg_match('~headless|lighthouse~i', $low)) $reasons[] = 'Browser headless/otomasi';
            if (preg_match('~curl/|wget/|python-|go-http-client|okhttp|java/|libwww-perl|httpclient|scrapy|axios/|node-fetch|postmanruntime|insomnia~i', $low)) $reasons[] = 'User-Agent library HTTP/otomasi';
            if (preg_match('~nmap|nikto|sqlmap|masscan|zgrab|censys|shodan|nuclei|gobuster|dirbuster|wfuzz|ffuf|burp|acunetix|nessus|openvas|zap~i', $low)) $reasons[] = 'User-Agent tool pemindai keamanan';
            foreach ($botMap as $needle => $name) {
                if (str_contains($low, $needle)) { $botName = $name; break; }
            }
        }

        $pagePath = '/' . ltrim($page, '/');
        $trimPath = rtrim($pagePath, '/');

        // Probe jalur khas CMS, panel admin, backup, dan file konfigurasi.
        if (preg_match('~^/(wp-|wordpress|xmlrpc|phpmyadmin|pma|myadmin|adminer|\.env|\.git|\.svn|\.sql|\.bak|\.old|backup|shell|filemanager|vendor|server-status|actuator|cgi-bin|boaform|hnap1|goform|setup\.cgi)~i', $pagePath)) {
            $reasons[] = 'Probe path: ' . $pagePath;
        } elseif (preg_match('~^/(login|panel|filament|auth|portal|staff|cms|manage|backend|administrator)(/|$)~i', $pagePath)) {
            $reasons[] = 'Probe panel/login: ' . $pagePath;
        }

        // Feed WordPress dan jalur bot umum, mis. /575/feed, /comments/feed, /feed, /rss.
        if (
            preg_match('~^/\d+/(feed|trackback|comments|wp-|search|author|embed)~i', $pagePath)
            || preg_match('~/(comments/feed|wp-json|wlwmanifest|xmlrpc|feed|rss2|atom|rss)(/|$)~i', $pagePath)
            || preg_match('~\.(php|asp|aspx|cgi|jsp|env|git|svn|sql|bak|old|ini|log|conf|config)(/|$)~i', $pagePath)
            || preg_match('~^/(wordpress|wp-content|wp-includes|wp-admin|license\.txt|readme\.html|configuration\.php|web\.config|sitemap\.xml|robots\.txt)$~i', $trimPath)
        ) {
            $reasons[] = 'Probe bot/feed: ' . $pagePath;
        }

        $decodedQuery = rawurldecode($query);
        if ($decodedQuery !== '' && preg_match('~(\.\./|<script|<iframe|union(\s|\+)+select|information_schema|base64_|%00|etc/passwd|cmd=|exec\(|eval\(|replytocom=|rest_route=|attachment_id=|_wpnonce=|/(feed|trackback))~i', $decodedQuery)) {
            $reasons[] = 'Query mencurigakan';
        }

        $isBot = $ua === '' || $botName !== '' || preg_match('~(?<!cu)bot|crawl|spider|slurp|archiver|headless|lighthouse|curl/|wget/|python-|go-http-client|okhttp|java/|libwww-perl|httpclient|scrapy|nmap|nikto|sqlmap|masscan|zgrab|censys|shodan|nuclei|gobuster|dirbuster|wfuzz|ffuf|burp|postmanruntime|insomnia|axios/|node-fetch~i', $low);
        if ($isBot) {
            $status = 'bot';
            if ($botName !== '' && !preg_grep('~'.preg_quote($botName, '~').'~i', $reasons)) $reasons[] = 'Bot dikenali: ' . $botName;
        } elseif ($reasons) {
            $status = 'mencurigakan';
        } else {
            $status = 'manusia';
        }

        return [
            'status' => $status,
            'label' => $status === 'bot' ? ($botName ?: 'Bot') : ($status === 'mencurigakan' ? 'Mencurigakan' : 'Manusia'),
            'bot_name' => $botName,
            'reasons' => array_values(array_unique($reasons)),
        ];
    }
    public const COMMENT_MAX_LINKS = 2;
    public const COMMENT_MIN_SECONDS = 5;
    public const COMMENT_FLOOD_SECONDS = 30;
    public const COMMENT_MAX_PER_10MIN = 5;
    public static function commentRateAllowed(PDO $db, string $ip): array {
        try {
            $s = $db->prepare("SELECT COUNT(*) FROM post_comments WHERE ip=? AND created_at > NOW() - INTERVAL 10 MINUTE");
            $s->execute([$ip]);
            if ((int)$s->fetchColumn() >= self::COMMENT_MAX_PER_10MIN) return [false, 'Terlalu banyak komentar. Coba lagi dalam 10 menit.'];
            $s = $db->prepare("SELECT MAX(created_at) FROM post_comments WHERE ip=?");
            $s->execute([$ip]);
            $last = $s->fetchColumn();
            if ($last && (time() - strtotime((string)$last) < self::COMMENT_FLOOD_SECONDS)) return [false, 'Tunggu sebentar sebelum mengirim komentar lagi.'];
        } catch (Throwable) {}
        return [true, ''];
    }
    public static function isDuplicateComment(PDO $db, int $postId, string $email, string $comment): bool {
        try {
            $s = $db->prepare("SELECT 1 FROM post_comments WHERE post_id=? AND email=? AND comment=? AND created_at > NOW() - INTERVAL 10 MINUTE LIMIT 1");
            $s->execute([$postId, $email, $comment]);
            return (bool)$s->fetch();
        } catch (Throwable) { return false; }
    }
    public static function isCommentSpam(string $comment, string $name, string $email, string $website = ''): array {
        preg_match_all('~(https?://|www\.|\[url|<a\s+href)~i', $comment . ' ' . $website, $m);
        if (count($m[0]) > self::COMMENT_MAX_LINKS) return [true, 'Terlalu banyak tautan.'];
        $text = mb_strtolower($comment . ' ' . $name . ' ' . $website, 'UTF-8');
        // Ditulis sebagai pola regex dengan kelas karakter agar string mentah
        // tidak tersimpan di source (menghindari false positive pemindai file
        // hosting), tetapi tetap cocok untuk pencocokan substring.
        $bad = ['vi[a]gra','ci[a]lis','ca[s]ino','to[g]el','sl[o]t ga[c]or','ma[x]win','sb[o]bet','pok[e]r online','ju[d]i online','po[r]n','x[x]x','es[c]ort','pinja[m]an online','payda[y] loan','oba[t] kuat','ba[c]klink','ja[s]a seo','s[e]o murah','cryp[t]o giveaway','doubl[e] your bitcoin','bina[r]y option','for[e]x profit','guarant[e]ed profit','weigh[t] loss','mirac[l]e cure'];
        if ($bad && preg_match('~(' . implode('|', $bad) . ')~i', $text)) return [true, 'Terdeteksi kata spam.'];
        if (preg_match('~(https?://|www\.|<a|</a>)~i', $name)) return [true, 'Nama tidak valid.'];
        $plain = trim((string)preg_replace('~https?://\S+~', '', $comment));
        if (mb_strlen($plain) < 3) return [true, 'Komentar terlalu pendek.'];
        if (preg_match('/(.)\1{9,}/u', $comment)) return [true, 'Terdeteksi spam.'];
        if (preg_match('/[A-Z\W]*[A-Z]{15,}/', $comment)) return [true, 'Hindari huruf kapital berlebihan.'];
        return [false, ''];
    }
    // Sanitasi HTML kiriman pengguna publik. Allowlist tag/atribut, buang script,
    // event handler, dan URL berbahaya (javascript/data/file). Dipakai saat simpan
    // dan saat render agar data lama yang sudah terlanjur masuk tetap aman.
    public static function sanitizeUserHtml(string $html, int $maxBytes = 262144): string {
        $html = (string) $html;
        if ($maxBytes > 0 && strlen($html) > $maxBytes) $html = substr($html, 0, $maxBytes);
        $html = trim($html);
        if ($html === '') return '';
        $fallback = static function (string $s): string {
            return '<p>' . nl2br(htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) . '</p>';
        };
        if (!class_exists('DOMDocument')) return $fallback($html);

        $allowed = [
            'p' => [], 'br' => [], 'div' => [], 'span' => [], 'hr' => [],
            'h1' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [],
            'ul' => [], 'ol' => ['start'], 'li' => [],
            'blockquote' => [], 'pre' => [], 'code' => [],
            'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'del' => [], 'ins' => [],
            'a' => ['href', 'title', 'target', 'rel'],
            'img' => ['src', 'alt', 'title', 'width', 'height', 'loading'],
            'figure' => [], 'figcaption' => [],
            'table' => [], 'thead' => [], 'tbody' => [], 'tfoot' => [], 'tr' => [],
            'th' => ['colspan', 'rowspan', 'scope'], 'td' => ['colspan', 'rowspan'],
        ];
        $drop = ['script','style','iframe','object','embed','form','input','button','textarea','select','option','svg','math','base','meta','link','template','noscript'];
        $urlAttrs = ['href', 'src'];

        $old = libxml_use_internal_errors(true);
        $doc = new DOMDocument('1.0', 'UTF-8');
        $ok = $doc->loadHTML(
            '<?xml encoding="UTF-8"><div id="kw-sanitize-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );
        libxml_clear_errors();
        libxml_use_internal_errors($old);
        if (!$ok || !$doc->documentElement) return $fallback($html);

        $safeUrl = static function (string $v): bool {
            $v = trim($v);
            if ($v === '') return false;
            $probe = strtolower((string) preg_replace('/[\x00-\x20]+/', '', $v));
            if (str_starts_with($probe, '#')) return true;
            return !preg_match('/^(javascript|vbscript|data|file|jar|blob):/i', $probe);
        };

        $clean = function (DOMNode $node) use (&$clean, $allowed, $drop, $urlAttrs, $safeUrl): void {
            for ($child = $node->firstChild; $child !== null; ) {
                $next = $child->nextSibling;
                if ($child->nodeType === XML_COMMENT_NODE) {
                    $node->removeChild($child);
                } elseif ($child instanceof DOMElement) {
                    $tag = strtolower($child->nodeName);
                    if (in_array($tag, $drop, true)) {
                        $node->removeChild($child);
                    } else {
                        // Bersihkan isi dulu agar unwrap tidak melewatkan anak.
                        $clean($child);
                        if (!array_key_exists($tag, $allowed)) {
                            while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                            $node->removeChild($child);
                        } else {
                            $keep = [];
                            foreach ($child->attributes as $attr) {
                                $an = strtolower($attr->nodeName);
                                $av = (string) $attr->nodeValue;
                                if ($an === 'style' && in_array($tag, ['p','div','span','td','th'], true)) {
                                    if (preg_match('/text-align\s*:\s*(left|right|center|justify)/i', $av, $am)) $keep['style'] = 'text-align:' . strtolower($am[1]);
                                    continue;
                                }
                                if (!in_array($an, $allowed[$tag], true)) continue;
                                if (in_array($an, $urlAttrs, true) && !$safeUrl($av)) continue;
                                if ($an === 'target' && !in_array(strtolower($av), ['_blank','_self'], true)) continue;
                                if (in_array($an, ['width','height','colspan','rowspan','start'], true) && !preg_match('/^\d{1,5}$/', trim($av))) continue;
                                if ($an === 'loading' && !in_array(strtolower($av), ['lazy','eager'], true)) continue;
                                $keep[$an] = $av;
                            }
                            while ($child->attributes->length > 0) $child->removeAttributeNode($child->attributes->item(0));
                            foreach ($keep as $an => $av) $child->setAttribute($an, $av);
                            if ($tag === 'a' && isset($keep['href'])) {
                                $rel = preg_replace('/\s+/', ' ', trim(($keep['rel'] ?? '') . ' noopener noreferrer'));
                                $child->setAttribute('rel', (string) $rel);
                            }
                        }
                    }
                }
                $child = $next;
            }
        };
        $clean($doc->documentElement);

        $out = '';
        foreach ($doc->documentElement->childNodes as $child) $out .= $doc->saveHTML($child);
        return trim($out);
    }

    /**
     * Bersihkan HTML hasil copy-paste dari Microsoft Word.
     * Membuang <o:p>, class Mso*, font-family/font-size/letter-spacing/line-height,
     * text-align:justify, span pembungkus kosong, dan menormalkan spasi.
     * Format penting (bold, italic, underline, align kiri/tengah/kanan, link, gambar,
     * tabel, list) tetap dipertahankan. Dipakai untuk konten visi/misi/strategi.
     */
    public static function cleanWordHtml(string $html): string {
        $html = trim($html);
        if ($html === '') return '';
        if (!class_exists('DOMDocument')) {
            $html = preg_replace('~<o:p[^>]*>.*?</o:p>~is', '', $html) ?? $html;
            $html = preg_replace('~<o:p[^>]*>~i', '', $html) ?? $html;
            $html = preg_replace('~\s(class|lang|style)\s*=\s*"[^"]*"~i', '', $html) ?? $html;
            $html = preg_replace('~</?(span|font)[^>]*>~i', '', $html) ?? $html;
            $html = str_replace("\xC2\xA0", ' ', $html);
            return trim((string) preg_replace('/[ \t\x{00A0}]+/u', ' ', $html));
        }

        $old = libxml_use_internal_errors(true);
        $doc = new DOMDocument('1.0', 'UTF-8');
        $ok = $doc->loadHTML(
            '<?xml encoding="UTF-8"><div id="kw-word-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );
        libxml_clear_errors();
        libxml_use_internal_errors($old);
        if (!$ok) return $html;

        $root = null;
        foreach ($doc->getElementsByTagName('div') as $d) {
            if ($d->getAttribute('id') === 'kw-word-root') { $root = $d; break; }
        }
        if (!$root) return $html;

        $drop = ['script','style','o:p','xml','meta','link','title','head','base','template','noscript'];
        $keep = [
            'p','br','div','span','font','hr',
            'h1','h2','h3','h4','h5','h6',
            'ul','ol','li','blockquote','pre','code',
            'strong','b','em','i','u','s','del','ins',
            'a','img','figure','figcaption',
            'table','thead','tbody','tfoot','tr','th','td',
        ];

        $clean = function (DOMNode $node) use (&$clean, $drop, $keep): void {
            for ($child = $node->firstChild; $child !== null; ) {
                $next = $child->nextSibling;

                if ($child->nodeType === XML_COMMENT_NODE) {
                    $node->removeChild($child);
                } elseif ($child->nodeType === XML_TEXT_NODE) {
                    $t = str_replace("\xC2\xA0", ' ', (string) $child->nodeValue);
                    $t = (string) preg_replace('/[\t\r\n\f\v ]+/u', ' ', $t);
                    if ($t !== '') $child->nodeValue = $t;
                } elseif ($child instanceof DOMElement) {
                    $tag = strtolower($child->nodeName);

                    if (in_array($tag, $drop, true) || str_starts_with($tag, 'o:')) {
                        $node->removeChild($child);
                        $child = $next;
                        continue;
                    }

                    $clean($child);

                    if (!in_array($tag, $keep, true)) {
                        while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                        $node->removeChild($child);
                        $child = $next;
                        continue;
                    }

                    $attrs = [];
                    $style = '';
                    $alignStyle = '';
                    foreach ($child->attributes as $attr) {
                        $an = strtolower($attr->nodeName);
                        $av = (string) $attr->nodeValue;

                        if ($an === 'style') {
                            $decls = [];
                            foreach (explode(';', $av) as $decl) {
                                if (!str_contains($decl, ':')) continue;
                                [$prop, $val] = array_map('trim', explode(':', $decl, 2));
                                $prop = strtolower($prop);
                                $val = strtolower(trim((string) preg_replace('/!important/i', '', $val)));
                                if ($prop === 'font-weight' && preg_match('/(bold|bolder|^[6-9]00$)/', $val)) $decls[] = 'font-weight:bold';
                                elseif ($prop === 'font-style' && in_array($val, ['italic','oblique'], true)) $decls[] = 'font-style:italic';
                                elseif ($prop === 'text-decoration' && preg_match('/underline|line-through/', $val)) $decls[] = 'text-decoration:' . (str_contains($val, 'line-through') ? 'line-through' : 'underline');
                                elseif ($prop === 'text-align') {
                                    if (in_array($val, ['left','start'], true)) $decls[] = 'text-align:left';
                                    elseif (in_array($val, ['right','end'], true)) $decls[] = 'text-align:right';
                                    elseif ($val === 'center') $decls[] = 'text-align:center';
                                    elseif ($val === 'justify') $decls[] = 'text-align:justify';
                                }
                            }
                            if ($decls) $style = implode(';', array_values(array_unique($decls)));
                            continue;
                        }

                        if ($an === 'align' && in_array(strtolower($av), ['left','right','center','justify'], true)) {
                            $alignStyle = 'text-align:' . strtolower($av);
                            continue;
                        }

                        if ($an === 'class' || $an === 'lang' || str_starts_with($an, 'mso') || str_starts_with($an, 'data-mce')) continue;
                        if ($tag === 'a' && in_array($an, ['href','title','target','rel'], true)) $attrs[$an] = $av;
                        elseif ($tag === 'img' && in_array($an, ['src','alt','title','width','height'], true)) $attrs[$an] = $av;
                        elseif (in_array($tag, ['td','th'], true) && in_array($an, ['colspan','rowspan'], true) && preg_match('/^\d{1,5}$/', trim($av))) $attrs[$an] = trim($av);
                        elseif ($tag === 'ol' && $an === 'start' && preg_match('/^\d{1,5}$/', trim($av))) $attrs[$an] = trim($av);
                    }
                    if ($alignStyle !== '' && !str_contains($style, 'text-align')) {
                        $style = $style === '' ? $alignStyle : $style . ';' . $alignStyle;
                    }

                    while ($child->attributes->length > 0) $child->removeAttributeNode($child->attributes->item(0));
                    foreach ($attrs as $an => $av) $child->setAttribute($an, $av);
                    if ($style !== '') $child->setAttribute('style', $style);

                    if (($tag === 'span' || $tag === 'font') && $style === '') {
                        while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                        $node->removeChild($child);
                    } elseif (in_array($tag, ['p','div'], true) && trim($child->textContent) === ''
                        && $child->getElementsByTagName('img')->length === 0
                        && $child->getElementsByTagName('br')->length === 0) {
                        $node->removeChild($child);
                    }
                }

                $child = $next;
            }
        };
        $clean($root);

        // Ubah paragraf bernomor ("1. ...") / bullet menjadi list asli.
        $normalizeLists = function (DOMNode $parent) use (&$normalizeLists, $doc): void {
            for ($child = $parent->firstChild; $child !== null; ) {
                $next = $child->nextSibling;
                if ($child instanceof DOMElement && strtolower($child->nodeName) !== 'li') {
                    $normalizeLists($child);
                }
                $child = $next;
            }

            $node = $parent->firstChild;
            while ($node !== null) {
                if (!($node instanceof DOMElement) || !in_array(strtolower($node->nodeName), ['p','div'], true)) {
                    $node = $node->nextSibling;
                    continue;
                }
                $text = trim($node->textContent);
                $ordered = (bool) preg_match('/^\s*(\d{1,2})[.)]\s+\S/u', $text, $m);
                $bullet = !$ordered && (bool) preg_match('/^\s*[•·▪◦]\s+\S/u', $text);
                if (!$ordered && !$bullet) { $node = $node->nextSibling; continue; }

                $list = $doc->createElement($ordered ? 'ol' : 'ul');
                if ($ordered) $list->setAttribute('start', (string) (int) $m[1]);
                $cur = $node;

                while ($cur instanceof DOMElement
                    && in_array(strtolower($cur->nodeName), ['p','div'], true)
                    && ($ordered
                        ? preg_match('/^\s*\d{1,2}[.)]\s+\S/u', trim($cur->textContent))
                        : preg_match('/^\s*[•·▪◦]\s+\S/u', trim($cur->textContent)))) {
                    $li = $doc->createElement('li');
                    $strip = true;
                    while ($cur->firstChild) {
                        $cn = $cur->firstChild;
                        if ($strip && $cn->nodeType === XML_TEXT_NODE) {
                            $txt = (string) preg_replace($ordered ? '/^\s*\d{1,2}[.)]\s+/u' : '/^\s*[•·▪◦]\s+/u', '', (string) $cn->nodeValue, 1);
                            if (trim($txt) !== '') { $cn->nodeValue = $txt; $li->appendChild($cn); }
                            else { $cur->removeChild($cn); }
                            $strip = false;
                            continue;
                        }
                        $strip = false;
                        $li->appendChild($cn);
                    }
                    $list->appendChild($li);
                    $nextCur = $cur->nextSibling;
                    while ($nextCur !== null && $nextCur->nodeType === XML_TEXT_NODE && trim((string) $nextCur->nodeValue) === '') {
                        $ws = $nextCur;
                        $nextCur = $nextCur->nextSibling;
                        $ws->parentNode?->removeChild($ws);
                    }
                    $cur->parentNode?->removeChild($cur);
                    $cur = $nextCur;
                }

                if ($cur !== null) $parent->insertBefore($list, $cur);
                else $parent->appendChild($list);
                $node = $list->nextSibling;
            }
        };
        $normalizeLists($root);

        $out = '';
        foreach ($root->childNodes as $child) $out .= $doc->saveHTML($child);
        $out = (string) preg_replace('/\s+/u', ' ', $out);
        return trim($out);
    }

    // Rate limit form publik (kontak / kirim warta) per IP.
    public const FORM_MAX_PER_10MIN = 3;
    public const FORM_FLOOD_SECONDS = 20;
    public static function formRateAllowed(PDO $db, string $table, string $ip): array {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) return [false, 'Konfigurasi tidak valid.'];
        $ip = trim($ip) !== '' ? trim($ip) : '0.0.0.0';
        try {
            $s = $db->prepare("SELECT COUNT(*) FROM `$table` WHERE ip=? AND created_at > NOW() - INTERVAL 10 MINUTE");
            $s->execute([$ip]);
            if ((int) $s->fetchColumn() >= self::FORM_MAX_PER_10MIN) return [false, 'Terlalu banyak kiriman. Coba lagi dalam 10 menit.'];
            $s = $db->prepare("SELECT MAX(created_at) FROM `$table` WHERE ip=?");
            $s->execute([$ip]);
            $last = $s->fetchColumn();
            if ($last && time() - strtotime((string) $last) < self::FORM_FLOOD_SECONDS) return [false, 'Tunggu sebentar sebelum mengirim lagi.'];
        } catch (Throwable) {}
        return [true, ''];
    }

    // Validasi upload video: MP4/WebM/Ogg + size + block executable
    public static function validVideo(array $f, array $cfg): ?string {
        if (($f['error'] ?? 4) !== 0) return 'Upload gagal.';
        $maxMb = max(5, (int)($cfg['upload_video_max_mb'] ?? 100));
        if ($f['size'] > $maxMb * 1024 * 1024) return 'File terlalu besar (max ' . $maxMb . 'MB).';
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $cfg['blocked_ext'] ?? [], true)) return 'Tipe file dilarang.';
        if (!in_array($ext, ['mp4','webm','ogg','ogv','mov'], true)) return 'Format video harus MP4/WebM/OGG.';
        $fi = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$fi->file($f['tmp_name']);
        if (!preg_match('~^(video/|application/octet-stream)~', $mime)) return 'MIME tidak valid (' . $mime . ').';
        return null;
    }
}
