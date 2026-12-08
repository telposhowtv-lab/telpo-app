<?php
// Contact form: sends each message to the team inbox and keeps a copy on the server.
const TEAM_EMAIL = 'info@telposhow.com';
const FROM_EMAIL = 'info@telposhow.com';
const SITE_WA    = '601163510182';   // the site's WhatsApp, offered if sending fails
const LOGO_URL   = 'https://telposhow.com/podcast/logo.png';

date_default_timezone_set('Asia/Kuala_Lumpur');
mb_internal_encoding('UTF-8');

$types = [
    'tourism'  => 'السياحة',
    'study'    => 'الدراسة',
    'invest'   => 'الاستثمار',
    'relocate' => 'الانتقال والاستقرار',
    'idea'     => 'اقتراح',
    'other'    => 'أخرى',
];

// Gulf first (most of the site's visitors), then Malaysia and the rest of the Arab world, then others.
$codes = [
    ['SA', 'السعودية', '966'], ['AE', 'الإمارات', '971'], ['KW', 'الكويت', '965'], ['QA', 'قطر', '974'],
    ['BH', 'البحرين', '973'], ['OM', 'عُمان', '968'], ['MY', 'ماليزيا', '60'], ['EG', 'مصر', '20'],
    ['JO', 'الأردن', '962'], ['IQ', 'العراق', '964'], ['YE', 'اليمن', '967'], ['PS', 'فلسطين', '970'],
    ['LB', 'لبنان', '961'], ['SY', 'سوريا', '963'], ['SD', 'السودان', '249'], ['LY', 'ليبيا', '218'],
    ['TN', 'تونس', '216'], ['DZ', 'الجزائر', '213'], ['MA', 'المغرب', '212'], ['MR', 'موريتانيا', '222'],
    ['SO', 'الصومال', '252'], ['DJ', 'جيبوتي', '253'], ['KM', 'جزر القمر', '269'], ['TR', 'تركيا', '90'],
    ['ID', 'إندونيسيا', '62'], ['SG', 'سنغافورة', '65'], ['BN', 'بروناي', '673'], ['PK', 'باكستان', '92'],
    ['GB', 'المملكة المتحدة', '44'], ['DE', 'ألمانيا', '49'], ['FR', 'فرنسا', '33'], ['US', 'الولايات المتحدة / كندا', '1'],
    ['AU', 'أستراليا', '61'],
];
$codeMap = [];
foreach ($codes as [$iso, $country, $dial]) $codeMap[$iso] = [$country, $dial];

function h($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function field($key, $max) {
    $v = $_POST[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}

// Stops a cell from running as a formula if the file is opened in Excel.
function cell($s) { return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s; }

// Sends HTML with a plain-text fallback part.
function send_mail($to, $subject, $text, $html, $replyTo = '') {
    $b = 'tp' . bin2hex(random_bytes(12));
    $headers = [
        'From: Telposhow <' . FROM_EMAIL . '>',
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $b . '"',
    ];
    if ($replyTo !== '') $headers[] = 'Reply-To: ' . $replyTo;
    $part = function ($type, $body) use ($b) {
        return "--$b\r\nContent-Type: $type; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($body)) . "\r\n";
    };
    $body = $part('text/plain', $text) . $part('text/html', $html) . "--$b--\r\n";
    return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers));
}

// The email the team receives. Inline styles and tables only, for Gmail and Outlook.
function team_email_html($m) {
    $font = "font-family:Tahoma,'Segoe UI',Arial,sans-serif;";
    $row = function ($k, $v) {
        return '<tr><td style="padding:10px 0;border-bottom:1px solid #E3E9F4;color:#5A6480;width:110px;vertical-align:top;">' . $k . '</td>'
            . '<td style="padding:10px 0;border-bottom:1px solid #E3E9F4;font-weight:700;color:#0E1B3D;">' . $v . '</td></tr>';
    };
    $contact = $m['method'] === 'wa'
        ? $row('واتساب', '<span dir="ltr">+' . h($m['wa']) . '</span> <span style="font-weight:400;color:#5A6480;">(' . h($m['country']) . ')</span>')
        : $row('الإيميل', '<a dir="ltr" href="mailto:' . h($m['email']) . '" style="color:#0072FF;text-decoration:none;">' . h($m['email']) . '</a>');
    $button = $m['method'] === 'wa'
        ? ['https://wa.me/' . $m['wa'], 'رد على واتساب', '#1FA855']
        : ['mailto:' . $m['email'] . '?subject=' . rawurlencode('رد: ' . $m['title']), 'رد بالإيميل', '#0072FF'];
    return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
        . '<body style="margin:0;padding:0;background:#F2F6FC;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F2F6FC;"><tr><td align="center" style="padding:28px 12px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" dir="rtl" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;' . $font . '">'
        . '<tr><td style="height:6px;line-height:6px;font-size:0;background:#0072FF;background-image:linear-gradient(90deg,#0072FF,#22B5D8);">&nbsp;</td></tr>'
        . '<tr><td align="center" style="padding:26px 24px 4px;"><img src="' . LOGO_URL . '" width="68" height="86" alt="تلبو شو" style="display:block;border:0;width:68px;height:86px;"></td></tr>'
        . '<tr><td align="center" style="padding:8px 28px 0;">'
        . '<div style="display:inline-block;background:#E5F1FF;color:#0072FF;font-size:13px;font-weight:700;padding:5px 14px;border-radius:999px;">' . h($m['type']) . '</div>'
        . '<div dir="auto" style="font-size:21px;font-weight:700;color:#0E1B3D;line-height:1.5;margin-top:10px;">' . h($m['title']) . '</div>'
        . '</td></tr>'
        . '<tr><td style="padding:14px 32px 28px;font-size:15px;line-height:1.8;color:#0E1B3D;text-align:right;">'
        . '<div dir="auto" style="background:#F6F9FE;border-right:4px solid #22B5D8;border-radius:10px;padding:16px 18px;white-space:normal;">' . nl2br(h($m['message'])) . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:15px;margin-top:18px;">'
        . $row('الاسم', $m['name'] !== '' ? '<span dir="auto">' . h($m['name']) . '</span>' : '<span style="font-weight:400;color:#5A6480;">لم يكتب اسمه</span>')
        . $contact
        . $row('وقت الإرسال', '<span style="font-weight:400;">' . h($m['date']) . ' (بتوقيت ماليزيا)</span>')
        . '</table>'
        . '<div style="text-align:center;margin-top:24px;"><a href="' . h($button[0]) . '" style="display:inline-block;background:' . $button[2] . ';color:#ffffff;text-decoration:none;font-weight:700;font-size:15px;padding:12px 26px;border-radius:10px;">' . $button[1] . '</a></div>'
        . '</td></tr>'
        . '<tr><td align="center" style="background:#E5F1FF;padding:14px 24px;font-size:13px;color:#5A6480;">رسالة من نموذج التواصل في <a href="https://telposhow.com" style="color:#0072FF;text-decoration:none;">telposhow.com</a></td></tr>'
        . '</table></td></tr></table></body></html>';
}

$errors = [];
$done = $failed = false;
$name = $title = $type = $method = $iso = $phone = $email = $message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = preg_replace('/\s+/u', ' ', field('name', 80));
    $title   = preg_replace('/\s+/u', ' ', field('title', 120));
    $type    = field('type', 20);
    $method  = field('method', 10);
    $iso     = field('cc', 4);
    $phone   = field('phone', 30);
    $email   = field('email', 120);
    $message = field('message', 3000);
    $digits  = ltrim(preg_replace('/\D/', '', $phone), '0');   // local numbers often start with 0

    $bot = field('website', 50) !== '' || (time() - (int) field('t', 12)) < 3;   // honeypot or sent too fast

    if ($title === '')               $errors['title']  = 'نسيت تكتب عنوان رسالتك.';
    if (!isset($types[$type]))       $errors['type']   = 'اختر نوع رسالتك، لنوصلها للشخص المناسب.';
    if ($method !== 'wa' && $method !== 'email') {
        $errors['method'] = 'اختر كيف تحب نتواصل معك: واتساب أو إيميل.';
    } elseif ($method === 'wa') {
        if (!isset($codeMap[$iso]))  $errors['cc']     = 'اختر دولتك ليظهر كود الاتصال الصحيح.';
        if (strlen($digits) < 6 || strlen($digits) > 13) $errors['phone'] = 'رقم الواتساب يبدو غير مكتمل، راجعه من فضلك.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = $email === '' ? 'اكتب إيميلك لنرد عليك.' : 'الإيميل يبدو غير صحيح، راجعه من فضلك.';
    }
    if ($message === '')             $errors['message'] = 'اكتب رسالتك، نحن بانتظارها.';

    if ($bot) {
        $done = true;   // bots see success and nothing is sent
    } elseif (!$errors) {
        $m = [
            'date' => date('Y-m-d H:i'), 'name' => $name, 'title' => $title, 'type' => $types[$type],
            'method' => $method, 'message' => $message, 'email' => $method === 'email' ? $email : '',
            'country' => $method === 'wa' ? $codeMap[$iso][0] : '',
            'wa' => $method === 'wa' ? $codeMap[$iso][1] . $digits : '',
        ];
        $contactText = $method === 'wa' ? 'واتساب: +' . $m['wa'] . "\nhttps://wa.me/" . $m['wa'] : 'الإيميل: ' . $m['email'];

        // Keep a copy first. The first line stops the file being read from a browser.
        $file = __DIR__ . '/messages.php';
        $new = !file_exists($file);
        $saved = false;
        $fp = @fopen($file, 'a');
        if ($fp && flock($fp, LOCK_EX)) {
            if ($new) fwrite($fp, "<?php exit; ?>\n");
            fputcsv($fp, [$m['date'], cell($m['type']), cell($name), cell($title), $method,
                cell($m['wa'] !== '' ? '+' . $m['wa'] : $m['email']), cell($message)], ',', '"', '');
            flock($fp, LOCK_UN);
            fclose($fp);
            $saved = true;
        }

        $sent = send_mail(TEAM_EMAIL, '[' . $m['type'] . '] ' . $title,
            "نوع الرسالة: {$m['type']}\nالعنوان: $title\nالاسم: " . ($name !== '' ? $name : '-') . "\n$contactText\n\nالرسالة:\n$message\n",
            team_email_html($m), $method === 'email' ? $email : '');

        if ($saved || $sent) $done = true; else $failed = true;
    }
}

$err = function ($k) use ($errors) {
    return isset($errors[$k]) ? '<p class="msg" id="e-' . $k . '">' . h($errors[$k]) . '</p>' : '<p class="msg" id="e-' . $k . '" hidden></p>';
};
$bad = function ($k) use ($errors) { return isset($errors[$k]) ? ' aria-invalid="true"' : ''; };
?><!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>راسلنا | تلبو شو</title>
<meta name="description" content="راسل فريق تلبو شو: أسئلة السياحة والدراسة والاستثمار والانتقال إلى ماليزيا.">
<link rel="icon" href="/favicon.ico" sizes="16x16 32x32 48x48">
<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&amp;display=swap">
<style>
  :root{--blue:#0072FF;--teal:#22B5D8;--ink:#0E1B3D;--muted:#5A6480;--line:#D6E0F0;--soft:#E5F1FF;--bg:#F6F9FE;--red:#C42B3A;--red-soft:#FDEEEF;--green:#13804A;--green-soft:#E8F6EE}
  *{box-sizing:border-box}
  [hidden]{display:none!important}
  body{margin:0;background:var(--bg);color:var(--ink);font-family:'IBM Plex Sans Arabic',system-ui,sans-serif;line-height:1.7;-webkit-font-smoothing:antialiased}
  header{background:#fff;border-bottom:1px solid #E3E9F4}
  .bar{max-width:640px;margin:0 auto;padding:12px 20px;display:flex;align-items:center;justify-content:space-between}
  .logo{display:block;width:40px;height:52px;background:linear-gradient(45deg,var(--blue),var(--teal));-webkit-mask:url(/assets/logo.svg) center/contain no-repeat;mask:url(/assets/logo.svg) center/contain no-repeat}
  .back{color:var(--muted);text-decoration:none;font-size:14px;font-weight:500}
  .back:hover{color:var(--blue)}
  main{max-width:640px;margin:0 auto;padding:32px 20px 64px}
  h1{margin:0;font-size:30px;line-height:1.3;background:linear-gradient(45deg,var(--blue),var(--teal));-webkit-background-clip:text;background-clip:text;color:transparent;width:fit-content}
  .lead{margin:8px 0 0;color:var(--muted);font-size:16px}
  .card{margin-top:24px;background:#fff;border:1px solid #E3E9F4;border-radius:20px;padding:26px 22px;box-shadow:0 10px 30px rgba(14,27,61,.05)}
  .f{margin-top:22px}
  .f:first-child{margin-top:0}
  .lbl{display:block;margin:0 0 8px;font-weight:700;font-size:15px}
  .opt{font-weight:400;color:var(--muted);font-size:13px}
  input[type=text],input[type=email],input[type=tel],select,textarea{width:100%;padding:12px 14px;font:inherit;font-size:16px;color:var(--ink);background:#fff;border:1px solid var(--line);border-radius:12px}
  textarea{resize:vertical;min-height:150px}
  input:focus,select:focus,textarea:focus{outline:2px solid var(--blue);outline-offset:1px;border-color:var(--blue)}
  [aria-invalid=true]{border-color:var(--red)!important;background:#FFFBFB}
  .chips{display:flex;flex-wrap:wrap;gap:8px;border:0;margin:0;padding:0}
  .chip{position:relative}
  .chip input{position:absolute;opacity:0;inset:0;margin:0;cursor:pointer}
  .chip span{display:block;padding:9px 16px;border:1px solid var(--line);border-radius:999px;font-size:15px;background:#fff;cursor:pointer;transition:background .15s,border-color .15s,color .15s}
  .chip input:checked + span{background:var(--soft);border-color:var(--blue);color:var(--blue);font-weight:700}
  .chip input:focus-visible + span{outline:2px solid var(--blue);outline-offset:2px}
  .chips.bad .chip span{border-color:#E9A3AB}
  .ways{display:grid;grid-template-columns:1fr 1fr;gap:10px}
  .way span{display:flex;align-items:center;justify-content:center;gap:8px;padding:12px;border-radius:14px;font-weight:600}
  .way svg{width:20px;height:20px;flex:none}
  .phone{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,1fr);gap:10px}
  .reveal{margin-top:14px;animation:in .28s ease-out}
  @keyframes in{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
  @media (prefers-reduced-motion:reduce){.reveal,.note{animation:none}}
  .msg{margin:6px 0 0;color:var(--red);font-size:14px;font-weight:500}
  .hint{margin:6px 0 0;color:var(--muted);font-size:13px}
  .note{display:flex;gap:12px;align-items:flex-start;margin-top:22px;padding:16px 18px;border-radius:14px;font-size:15px;animation:in .3s ease-out}
  .note svg{width:24px;height:24px;flex:none;margin-top:2px}
  .note.bad{background:var(--red-soft);color:#8A1C27}
  .note b{display:block;font-size:16px}
  .note a{color:inherit;font-weight:700}
  .send{margin-top:26px;width:100%;padding:15px;border:0;border-radius:14px;background:linear-gradient(45deg,var(--blue),var(--teal));color:#fff;font:inherit;font-size:17px;font-weight:700;cursor:pointer;box-shadow:0 10px 24px rgba(0,114,255,.25)}
  .send:hover{filter:brightness(1.05)}
  .send[disabled]{opacity:.7;cursor:default}
  .done{text-align:center;padding:36px 22px}
  .done .ic{width:64px;height:64px;margin:0 auto 12px;border-radius:50%;background:var(--green-soft);color:var(--green);display:grid;place-items:center}
  .done h2{margin:0;font-size:24px}
  .done p{margin:8px 0 0;color:var(--muted);font-size:16px}
  .btns{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin-top:22px}
  .btn{display:inline-block;padding:11px 22px;border-radius:12px;text-decoration:none;font-weight:700}
  .btn.p{background:linear-gradient(45deg,var(--blue),var(--teal));color:#fff}
  .btn.s{background:var(--soft);color:var(--blue)}
  /* Bot trap. Clipped in place, not pushed off-screen: on an RTL page an off-screen box widens the page. */
  .hp{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap}
</style>
</head>
<body>
<header><div class="bar">
  <a href="/" aria-label="تلبو شو - الرئيسية"><span class="logo"></span></a>
  <a class="back" href="/">العودة للموقع &larr;</a>
</div></header>
<main>
<?php if ($done): ?>
  <div class="card done" role="status">
    <div class="ic"><svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></div>
    <h2>وصلتنا رسالتك، شكرًا لك!</h2>
    <p>سعدنا بتواصلك معنا. سنقرأ رسالتك ونرد عليك قريبًا عبر <?= $method === 'email' ? 'الإيميل' : 'الواتساب' ?>.</p>
    <div class="btns">
      <a class="btn p" href="/">العودة للموقع</a>
      <a class="btn s" href="./">إرسال رسالة أخرى</a>
    </div>
  </div>
<?php else: ?>
  <h1>راسلنا</h1>
  <p class="lead">عندك سؤال عن ماليزيا أو اقتراح لنا؟ اكتب لنا هنا، وسنرد عليك بأقرب وقت.</p>

  <?php if ($errors): ?>
    <div class="note bad" role="alert"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9.5"/><path d="M12 7.5v5.5M12 16.5v.01"/></svg>
      <div><b>باقي شيء بسيط قبل الإرسال</b>راجع الخانات المعلّمة بالأحمر، وكل ما كتبته محفوظ كما هو.</div></div>
  <?php elseif ($failed): ?>
    <div class="note bad" role="alert"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9.5"/><path d="M12 7.5v5.5M12 16.5v.01"/></svg>
      <div><b>عذرًا، لم تصل رسالتك</b>حصلت مشكلة من جهتنا أثناء الإرسال. جرّب مرة أخرى بعد قليل، أو <a href="https://wa.me/<?= SITE_WA ?>" target="_blank" rel="noopener">راسلنا على واتساب</a>.</div></div>
  <?php endif; ?>

  <form class="card" method="post" action="" novalidate>
    <div class="f">
      <label class="lbl" for="name">الاسم <span class="opt">(اختياري)</span></label>
      <input type="text" id="name" name="name" maxlength="80" autocomplete="name" dir="auto" value="<?= h($name) ?>">
    </div>

    <div class="f">
      <label class="lbl" for="title">عنوان الرسالة</label>
      <input type="text" id="title" name="title" maxlength="120" required dir="auto" placeholder="مثلًا: أفضل وقت لزيارة لنكاوي" value="<?= h($title) ?>"<?= $bad('title') ?> aria-describedby="e-title">
      <?= $err('title') ?>
    </div>

    <div class="f">
      <span class="lbl" id="l-type">نوع الرسالة</span>
      <div class="chips<?= isset($errors['type']) ? ' bad' : '' ?>" role="radiogroup" aria-labelledby="l-type" aria-describedby="e-type">
        <?php foreach ($types as $k => $label): ?>
          <label class="chip"><input type="radio" name="type" value="<?= h($k) ?>" required<?= $type === $k ? ' checked' : '' ?>><span><?= h($label) ?></span></label>
        <?php endforeach; ?>
      </div>
      <?= $err('type') ?>
    </div>

    <div class="f">
      <span class="lbl" id="l-method">كيف تحب نتواصل معك؟</span>
      <div class="chips ways<?= isset($errors['method']) ? ' bad' : '' ?>" role="radiogroup" aria-labelledby="l-method" aria-describedby="e-method">
        <label class="chip way"><input type="radio" name="method" value="wa" required<?= $method === 'wa' ? ' checked' : '' ?>><span><svg viewBox="0 0 24 24" fill="#1FA855" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2c-1.5 0-3-.4-4.3-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.8-1.4.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.4.1-.7.3-.2.3-.9.9-.9 2.2s.9 2.5 1 2.7c.1.2 1.8 2.8 4.4 3.9 1.6.7 2.3.8 3.1.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3z"/></svg>واتساب</span></label>
        <label class="chip way"><input type="radio" name="method" value="email" required<?= $method === 'email' ? ' checked' : '' ?>><span><svg viewBox="0 0 24 24" fill="none" stroke="#0072FF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3.5 7l8.5 6 8.5-6"/></svg>إيميل</span></label>
      </div>
      <?= $err('method') ?>

      <div class="reveal" id="wa-box"<?= $method === 'wa' ? '' : ' hidden' ?>>
        <div class="phone">
          <div>
            <label class="lbl" for="cc">الدولة</label>
            <select id="cc" name="cc"<?= $bad('cc') ?> aria-describedby="e-cc">
              <option value="">اختر دولتك</option>
              <?php foreach ($codes as [$ciso, $country, $dial]): ?>
                <option value="<?= h($ciso) ?>"<?= $iso === $ciso ? ' selected' : '' ?>><?= h($country) ?> (+<?= h($dial) ?>)</option>
              <?php endforeach; ?>
            </select>
            <?= $err('cc') ?>
          </div>
          <div>
            <label class="lbl" for="phone">رقم الواتساب</label>
            <input type="tel" id="phone" name="phone" maxlength="30" inputmode="tel" autocomplete="tel-national" dir="ltr" placeholder="5X XXX XXXX" value="<?= h($phone) ?>"<?= $bad('phone') ?> aria-describedby="e-phone">
            <?= $err('phone') ?>
          </div>
        </div>
        <p class="hint">اكتب الرقم بدون كود الدولة.</p>
      </div>

      <div class="reveal" id="email-box"<?= $method === 'email' ? '' : ' hidden' ?>>
        <label class="lbl" for="email">إيميلك</label>
        <input type="email" id="email" name="email" maxlength="120" autocomplete="email" dir="ltr" placeholder="name@example.com" value="<?= h($email) ?>"<?= $bad('email') ?> aria-describedby="e-email">
        <?= $err('email') ?>
      </div>
    </div>

    <div class="f">
      <label class="lbl" for="message">رسالتك</label>
      <textarea id="message" name="message" maxlength="3000" required dir="auto" placeholder="اكتب سؤالك أو فكرتك بالتفصيل الذي يناسبك…"<?= $bad('message') ?> aria-describedby="e-message"><?= h($message) ?></textarea>
      <?= $err('message') ?>
    </div>

    <div class="hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
    <input type="hidden" name="t" value="<?= time() ?>">

    <button class="send" type="submit">إرسال</button>
  </form>
  <script>
  // Same checks as the server, shown before sending. Without JS the server still checks everything.
  (function () {
    var form = document.querySelector('form'), boxes = { wa: 'wa-box', email: 'email-box' };
    var MSG = {
      title: 'نسيت تكتب عنوان رسالتك.',
      type: 'اختر نوع رسالتك، لنوصلها للشخص المناسب.',
      method: 'اختر كيف تحب نتواصل معك: واتساب أو إيميل.',
      cc: 'اختر دولتك ليظهر كود الاتصال الصحيح.',
      phone: 'رقم الواتساب يبدو غير مكتمل، راجعه من فضلك.',
      emailEmpty: 'اكتب إيميلك لنرد عليك.',
      email: 'الإيميل يبدو غير صحيح، راجعه من فضلك.',
      message: 'اكتب رسالتك، نحن بانتظارها.'
    };
    function $(id) { return document.getElementById(id); }
    function val(n) { var c = form.querySelector('[name="' + n + '"]:checked'); return c ? c.value : ''; }
    function setErr(k, text) {
      var p = $('e-' + k), input = $(k), group = p && p.previousElementSibling;
      if (!p) return;
      p.textContent = text || ''; p.hidden = !text;
      if (input) { if (text) input.setAttribute('aria-invalid', 'true'); else input.removeAttribute('aria-invalid'); }
      if (group && group.classList.contains('chips')) group.classList.toggle('bad', !!text);
    }
    function showWay() {
      var m = val('method');
      Object.keys(boxes).forEach(function (k) { $(boxes[k]).hidden = k !== m; });
    }
    function check() {
      var e = {}, m = val('method');
      if (!form.elements['title'].value.trim()) e.title = MSG.title;
      if (!val('type')) e.type = MSG.type;
      if (!m) e.method = MSG.method;
      if (m === 'wa') {
        if (!form.elements['cc'].value) e.cc = MSG.cc;
        var d = form.elements['phone'].value.replace(/\D/g, '').replace(/^0+/, '');
        if (d.length < 6 || d.length > 13) e.phone = MSG.phone;
      }
      if (m === 'email') {
        var v = form.elements['email'].value.trim();
        if (!v) e.email = MSG.emailEmpty; else if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) e.email = MSG.email;
      }
      if (!form.elements['message'].value.trim()) e.message = MSG.message;
      return e;
    }
    var tried = false;
    function paint(e) { ['title', 'type', 'method', 'cc', 'phone', 'email', 'message'].forEach(function (k) { setErr(k, e[k]); }); }
    form.addEventListener('change', function (ev) {
      if (ev.target.name === 'method') showWay();
      if (tried) paint(check());
    });
    form.addEventListener('input', function () { if (tried) paint(check()); });
    form.addEventListener('submit', function (ev) {
      tried = true;
      var e = check(); paint(e);
      var first = Object.keys(e)[0];
      if (first) {
        ev.preventDefault();
        var el = $(first) || form.querySelector('[name="' + first + '"]');
        if (el) { el.scrollIntoView({ behavior: 'smooth', block: 'center' }); el.focus({ preventScroll: true }); }
        return;
      }
      form.querySelector('.send').disabled = true;
      form.querySelector('.send').textContent = 'جارٍ الإرسال…';
    });
    if (document.querySelector('[aria-invalid], .chips.bad')) tried = true;
    showWay();
  })();
  </script>
<?php endif; ?>
</main>
</body>
</html>
