<?php
// ====== عدّل السطرين دول قبل الرفع ======
const TEAM_EMAIL = 'info@telposhow.com';   // الإيميل اللي يستقبل الردود
const FROM_EMAIL = 'info@telposhow.com';   // إيميل على دومين الموقع نفسه، مثل no-reply@yourdomain.com
// ==========================================

date_default_timezone_set('Asia/Kuala_Lumpur');
mb_internal_encoding('UTF-8');

$slots = [
    'sat1' => 'Sabtu 12/12, 1:00-3:00 petang | السبت 12 ديسمبر، 1-3 مساءً',
    'sat2' => 'Sabtu 12/12, 3:00-5:00 petang | السبت 12 ديسمبر، 3-5 مساءً',
    'sat3' => 'Sabtu 12/12, 5:00-7:00 petang | السبت 12 ديسمبر، 5-7 مساءً',
    'sun1' => 'Ahad 13/12, 1:00-3:00 petang | الأحد 13 ديسمبر، 1-3 مساءً',
    'sun2' => 'Ahad 13/12, 3:00-5:00 petang | الأحد 13 ديسمبر، 3-5 مساءً',
    'sun3' => 'Ahad 13/12, 5:00-7:00 petang | الأحد 13 ديسمبر، 5-7 مساءً',
];

function h($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function field($key, $max) {
    $v = $_POST[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}

// Sends a designed HTML email with the plain text as a fallback part, so mail apps
// that block HTML still show the full message.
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

// ---- Email design. Inline styles and tables only: that is what Gmail and Outlook render.
const LOGO_URL = 'https://telposhow.com/podcast/logo.png';
const C_BLUE = '#3E6FD9', C_GREEN = '#5E7A00', C_GREEN_SOFT = '#F3F8E4', C_BLUE_SOFT = '#EEF3FD', C_INK = '#3A3A3A', C_MUTED = '#7A8599';

// Splits a slot label into [ms day, ms time, ar day, ar time].
function slot_parts($label) {
    [$ms, $ar] = explode(' | ', $label);
    [$msD, $msT] = array_pad(explode(', ', $ms, 2), 2, '');
    [$arD, $arT] = array_pad(explode('، ', $ar, 2), 2, '');
    return [$msD, $msT, $arD, $arT];
}

// The highlighted box that shows the chosen day and time.
function email_slot_box($label, $lang) {
    [$msD, $msT, $arD, $arT] = slot_parts($label);
    $ar = '<div dir="rtl" style="font-size:20px;font-weight:700;color:' . C_GREEN . ';">' . h($arD) . '</div>'
        . '<div dir="rtl" style="font-size:17px;color:' . C_INK . ';margin-top:2px;">' . h($arT) . ' · بتوقيت ماليزيا</div>';
    $ms = '<div dir="ltr" style="font-size:16px;font-weight:700;color:' . C_GREEN . ';">' . h($msD) . '</div>'
        . '<div dir="ltr" style="font-size:15px;color:' . C_INK . ';margin-top:2px;">' . h($msT) . ' (waktu Malaysia)</div>';
    $inner = $lang === 'ar' ? $ar : $ms . '<div style="height:12px;line-height:12px;">&nbsp;</div>' . $ar;
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0;"><tr>'
        . '<td style="background:' . C_GREEN_SOFT . ';border:1px solid #D9E7AE;border-radius:12px;padding:18px 20px;text-align:center;">'
        . $inner . '</td></tr></table>';
}

function email_button($href, $label, $bg) {
    return '<a href="' . h($href) . '" style="display:inline-block;background:' . $bg . ';color:#ffffff;text-decoration:none;'
        . 'font-weight:700;font-size:15px;padding:12px 22px;border-radius:10px;margin:4px;">' . h($label) . '</a>';
}

// The frame every email shares: logo, brand stripe, white card, footer.
function email_shell($title, $subtitle, $content, $dir) {
    $font = "font-family:Tahoma,'Segoe UI',Arial,sans-serif;";
    return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
        . '<body style="margin:0;padding:0;background:#F3F6FC;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F3F6FC;"><tr><td align="center" style="padding:28px 12px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;' . $font . '">'
        . '<tr><td style="height:6px;line-height:6px;font-size:0;background:#789EEE;background-image:linear-gradient(90deg,#789EEE,#90B100);">&nbsp;</td></tr>'
        . '<tr><td align="center" style="padding:28px 24px 6px;"><img src="' . LOGO_URL . '" width="76" height="96" alt="Telposhow تلبو شو" style="display:block;border:0;width:76px;height:96px;"></td></tr>'
        . '<tr><td align="center" style="padding:10px 28px 0;">'
        . '<div style="font-size:22px;font-weight:700;color:' . C_BLUE . ';line-height:1.4;">' . $title . '</div>'
        . ($subtitle !== '' ? '<div dir="rtl" style="font-size:19px;font-weight:700;color:' . C_GREEN . ';line-height:1.5;margin-top:2px;">' . $subtitle . '</div>' : '')
        . '</td></tr>'
        . '<tr><td dir="' . $dir . '" style="padding:8px 32px 30px;font-size:15px;line-height:1.8;color:' . C_INK . ';text-align:' . ($dir === 'rtl' ? 'right' : 'left') . ';">' . $content . '</td></tr>'
        . '<tr><td align="center" style="background:' . C_BLUE_SOFT . ';padding:16px 24px;font-size:13px;color:' . C_MUTED . ';">'
        . 'Telposhow · تلبو شو<br><a href="https://telposhow.com" style="color:' . C_BLUE . ';text-decoration:none;">telposhow.com</a></td></tr>'
        . '</table></td></tr></table></body></html>';
}

// Email to the team: who booked, the slot, and one-tap buttons to reply.
function team_email_html($name, $email, $wa, $slotLabel, $notes) {
    $row = function ($k, $v) {
        return '<tr><td style="padding:10px 0;border-bottom:1px solid #E6ECF7;color:' . C_MUTED . ';width:90px;vertical-align:top;">' . $k . '</td>'
            . '<td style="padding:10px 0;border-bottom:1px solid #E6ECF7;font-weight:700;color:' . C_INK . ';">' . $v . '</td></tr>';
    };
    $rows = $row('الاسم', '<span dir="auto">' . h($name) . '</span>')
        . $row('الإيميل', '<a dir="ltr" href="mailto:' . h($email) . '" style="color:' . C_BLUE . ';text-decoration:none;">' . h($email) . '</a>')
        . $row('واتساب', '<span dir="ltr">' . h($wa) . '</span>')
        . ($notes !== '' ? $row('ملاحظات', '<span dir="auto" style="font-weight:400;">' . nl2br(h($notes)) . '</span>') : '');
    $content = '<p style="margin:12px 0 0;text-align:center;">وصل حجز جديد من استمارة مواعيد التصوير.</p>'
        . email_slot_box($slotLabel, 'ar')
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:15px;">' . $rows . '</table>'
        . '<div style="text-align:center;margin-top:26px;">'
        . email_button('https://wa.me/' . ltrim($wa, '+'), 'راسله على واتساب', C_GREEN)
        . email_button('mailto:' . $email, 'رد بالإيميل', C_BLUE)
        . '</div>';
    return email_shell('حجز جديد للبودكاست', '', $content, 'rtl');
}

// Confirmation to the guest. Only fixed text plus the slot, never what they typed,
// so the form can't be used to send someone else a message.
function guest_email_html($slotLabel) {
    $content = '<div dir="ltr" style="text-align:left;">'
        . '<p style="margin:14px 0 0;">Assalamualaikum,</p>'
        . '<p style="margin:8px 0 0;">Terima kasih. Kami telah menerima masa rakaman yang anda pilih. Kami akan menghubungi anda melalui WhatsApp.</p></div>'
        . email_slot_box($slotLabel, 'both')
        . '<div dir="rtl" style="text-align:right;">'
        . '<p style="margin:0;">السلام عليكم،</p>'
        . '<p style="margin:8px 0 0;">شكرًا لك. وصلنا الموعد المناسب لك، وسنقوم بالتواصل معك عبر الواتساب.</p></div>';
    return email_shell('Terima kasih', 'شكرًا لك', $content, 'ltr');
}

// يمنع إن الخلية تتنفذ كمعادلة لو الملف اتفتح في Excel
function cell($s) { return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s; }

$error = '';
$done = false;
$mailed = false;
$name = $email = $notes = $wa = '';
$picked = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = preg_replace('/[\r\n]+/', ' ', field('name', 80));
    $email = field('email', 120);
    // واتساب: نحتفظ بالأرقام و + بس، عشان الرابط wa.me يشتغل
    $wa    = preg_replace('/[^\d+]/', '', field('whatsapp', 30));
    $notes = field('notes', 500);
    // One day, one time: the form sends a single slot key.
    $raw = $_POST['slot'] ?? '';
    $picked = (is_string($raw) && isset($slots[$raw])) ? [$raw] : [];

    if (field('website', 50) !== '') {            // فخ للبوتات
        $done = true;
    } elseif (TEAM_EMAIL === '' || FROM_EMAIL === '') {
        $error = 'Borang belum diaktifkan. | الاستمارة لسه متفعّلتش.';
    } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Sila isi nama dan e-mel yang betul. | من فضلك اكتب الاسم وإيميل صحيح.';
    } elseif (!preg_match('/^\+?\d{8,15}$/', $wa)) {
        $error = 'Sila isi nombor WhatsApp yang betul, dengan kod negara. | من فضلك اكتب رقم واتساب صحيح بكود الدولة.';
    } elseif (!$picked) {
        $error = 'Sila pilih hari dan masa. | اختار اليوم والموعد.';
    } else {
        $list = '';
        foreach ($picked as $k) $list .= '- ' . $slots[$k] . "\n";

        // نحفظ الرد أولًا. سطر الحماية يمنع قراءة الملف من المتصفح
        $file = __DIR__ . '/submissions.php';
        $new = !file_exists($file);
        $fp = @fopen($file, 'a');
        if ($fp && flock($fp, LOCK_EX)) {
            if ($new) fwrite($fp, "<?php exit; ?>\n");
            fputcsv($fp, [date('Y-m-d H:i'), cell($name), cell($email), cell($wa), implode(' ', $picked), cell($notes)], ',', '"', '');
            flock($fp, LOCK_UN);
            fclose($fp);
            $saved = true;
        } else {
            $saved = false;
        }

        $teamOk = send_mail(TEAM_EMAIL, 'رد جديد على مواعيد التصوير',
            "الاسم: $name\nالإيميل: $email\nواتساب: $wa\nhttps://wa.me/" . ltrim($wa, '+') . "\n\nالموعد:\n$list\nملاحظات:\n$notes\n",
            team_email_html($name, $email, $wa, $slots[$picked[0]], $notes), $email);

        if (!$saved && !$teamOk) {
            $error = 'Maaf, ada masalah. Cuba lagi. | حصلت مشكلة، حاول تاني.';
        } else {
            // رسالة التأكيد من غير أي نص حر، عشان محدش يستغلها في إرسال سبام
            $mailed = send_mail($email, 'Pengesahan masa rakaman | تأكيد موعد التصوير',
                "Assalamualaikum,\nTerima kasih. Kami telah menerima pilihan masa anda (waktu Malaysia). Kami akan menghubungi anda melalui WhatsApp.\n\n"
                . "السلام عليكم،\nشكرًا لك. وصلنا الموعد المناسب لك (بتوقيت ماليزيا)، وسنقوم بالتواصل معك عبر الواتساب.\n\n$list\nTelposhow",
                guest_email_html($slots[$picked[0]]));
            $done = true;
        }
    }
}
?><!doctype html>
<html lang="ms">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Masa Rakaman Podcast | مواعيد التصوير</title>
<style>
  /* Logo colours: blue #789EEE, green #90B100. Text and the button use deeper
     shades of the same two hues so they stay readable on white. */
  :root{--blue:#789EEE;--blue-ink:#3E6FD9;--blue-soft:#EEF3FD;--green:#90B100;--green-ink:#5E7A00;--green-soft:#F3F8E4;--ink:#3A3A3A}
  body{margin:0;background:#fff;color:var(--ink);font-family:system-ui,'Segoe UI',Tahoma,sans-serif;line-height:1.7}
  main{max-width:560px;margin:0 auto;padding:40px 20px 64px}
  .logo{display:block;width:auto;height:120px;margin:0 auto 24px}
  h1{color:var(--blue-ink);font-size:28px;line-height:1.4;margin:0}
  h1 span{display:block;color:var(--green-ink);font-size:23px}
  .ar{display:block;direction:rtl;text-align:right}
  label.t{display:block;margin:24px 0 6px;font-weight:700;color:var(--blue-ink)}
  input[type=text],input[type=email],input[type=tel],textarea{width:100%;box-sizing:border-box;padding:12px;font:inherit;border:1px solid #C5D5F7;border-radius:10px}
  input[type=text]:focus,input[type=email]:focus,input[type=tel]:focus,textarea:focus{outline:2px solid var(--blue);outline-offset:1px;border-color:var(--blue)}
  fieldset{border:0;padding:0;margin:24px 0 0}
  legend{font-weight:700;color:var(--blue-ink);padding:0}
  .slot{display:flex;gap:12px;align-items:flex-start;padding:12px 14px;margin-top:10px;border-radius:12px;background:var(--green-soft);border:1px solid transparent;cursor:pointer}
  .slot:has(input:checked){border-color:var(--green)}
  .slot input{width:20px;height:20px;margin-top:4px;accent-color:var(--green);flex:none}
  [hidden]{display:none!important}
  .change{margin-top:10px;padding:4px 0;border:0;background:none;color:var(--blue-ink);font:inherit;font-size:15px;font-weight:700;text-decoration:underline;cursor:pointer}
  button[type=submit]{margin-top:28px;width:100%;padding:14px;border:0;border-radius:12px;background:linear-gradient(45deg,var(--blue-ink),#5585E6);color:#fff;font:inherit;font-weight:700;cursor:pointer}
  .box{margin-top:24px;padding:18px;border-radius:12px;background:var(--blue-soft)}
  .err{background:#fdeeee;color:#8a1f1f}
  .hp{position:absolute;left:-9999px}
</style>
</head>
<body>
<main>
  <img class="logo" src="logo.png" width="360" height="454" alt="Telposhow تلبو شو">
  <h1>Masa Rakaman Podcast<span class="ar" lang="ar">مواعيد تصوير البودكاست</span></h1>

<?php if ($done): ?>
  <div class="box" role="status">
    <p>Terima kasih. Kami akan menghubungi anda melalui WhatsApp.</p>
    <p class="ar" lang="ar">شكرًا لك، وسنقوم بالتواصل معك عبر الواتساب.</p>
  </div>
<?php else: ?>
  <p>Sabtu 12 dan Ahad 13 Disember 2026, 1:00 - 7:00 petang (waktu Malaysia). Setiap sesi 2 jam.
    <span class="ar" lang="ar">السبت 12 والأحد 13 ديسمبر 2026، من 1 إلى 7 مساءً بتوقيت ماليزيا. كل جلسة مدتها ساعتان.</span></p>

  <?php if ($error): ?><div class="box err" role="alert"><?= h($error) ?></div><?php endif; ?>

  <form method="post" action="">
    <label class="t" for="name">Nama | الاسم</label>
    <input type="text" id="name" name="name" maxlength="80" required dir="auto" value="<?= h($name) ?>">

    <label class="t" for="email">E-mel | الإيميل</label>
    <input type="email" id="email" name="email" maxlength="120" required value="<?= h($email) ?>">

    <label class="t" for="whatsapp">No. WhatsApp | رقم الواتساب</label>
    <input type="tel" id="whatsapp" name="whatsapp" maxlength="30" required inputmode="tel" autocomplete="tel" dir="ltr" placeholder="+60 12 345 6789" pattern="[+0-9 \(\)\-]{8,30}" value="<?= h($wa) ?>">

    <?php
      // Step 1 picks one day; step 2 shows that day's times and picks one. The time
      // radios share one name across both days, so only one slot can ever be sent.
      $days = ['sat' => ['Sabtu, 12 Disember', 'السبت 12 ديسمبر'], 'sun' => ['Ahad, 13 Disember', 'الأحد 13 ديسمبر']];
      $dayPicked = function ($d) use ($picked) { foreach ($picked as $k) if (strpos($k, $d) === 0) return true; return false; };
    ?>
    <fieldset>
      <legend>1. Pilih hari | اختار اليوم</legend>
      <?php foreach ($days as $d => [$ms, $ar]): ?>
        <label class="slot">
          <input type="radio" name="day" class="day" value="<?= h($d) ?>" data-day="<?= h($d) ?>" <?= $dayPicked($d) ? 'checked' : '' ?>>
          <span><?= h($ms) ?><span class="ar" lang="ar"><?= h($ar) ?></span></span>
        </label>
      <?php endforeach; ?>
      <button type="button" class="change" hidden>&#8634; Tukar hari | غيّر اليوم</button>
    </fieldset>

    <?php foreach ($days as $d => [$dms, $dar]): ?>
      <fieldset class="times" data-day="<?= h($d) ?>">
        <legend>2. Pilih masa: <?= h($dms) ?> | اختار الموعد: <?= h($dar) ?></legend>
        <?php foreach ($slots as $k => $label): if (strpos($k, $d) !== 0) continue;
          [$ms, $ar] = explode(' | ', $label);
          $msT = explode(', ', $ms, 2)[1] ?? $ms; $arT = explode('، ', $ar, 2)[1] ?? $ar; ?>
          <label class="slot">
            <input type="radio" name="slot" value="<?= h($k) ?>" <?= in_array($k, $picked, true) ? 'checked' : '' ?>>
            <span><?= h($msT) ?><span class="ar" lang="ar"><?= h($arT) ?></span></span>
          </label>
        <?php endforeach; ?>
      </fieldset>
    <?php endforeach; ?>

    <label class="t" for="notes">Catatan (pilihan) | ملاحظات (اختياري)</label>
    <textarea id="notes" name="notes" rows="3" maxlength="500" dir="auto"><?= h($notes) ?></textarea>

    <div class="hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

    <button type="submit">Hantar | إرسال</button>
  </form>
  <script>
  // Without JS every day's times stay visible, so the form still works.
  (function () {
    var form = document.querySelector('form');
    var days = Array.prototype.slice.call(document.querySelectorAll('input.day'));
    var change = document.querySelector('.change');
    var still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function group(d) { return document.querySelector('.times[data-day="' + d.dataset.day + '"]'); }
    function row(d) { return d.closest('label'); }

    // Small height + fade animations. Skipped on the first paint and for reduced motion.
    // A quick second click must not let an old animation finish and undo it.
    function stop(el) { if (el.getAnimations) el.getAnimations().forEach(function (a) { a.cancel(); }); el.style.overflow = ''; }
    function hide(el, animate) {
      stop(el);
      if (el.hidden) return;
      if (!animate || still || !el.animate) { el.hidden = true; return; }
      var s = getComputedStyle(el);
      el.style.overflow = 'hidden';
      el.animate([
        { height: el.offsetHeight + 'px', opacity: 1, marginTop: s.marginTop, paddingTop: s.paddingTop, paddingBottom: s.paddingBottom },
        { height: '0px', opacity: 0, marginTop: '0px', paddingTop: '0px', paddingBottom: '0px' }
      ], { duration: 220, easing: 'ease-in' }).onfinish = function () { el.hidden = true; el.style.overflow = ''; };
    }
    function show(el, animate) {
      stop(el);
      if (!el.hidden) return;
      el.hidden = false;
      if (!animate || still || !el.animate) return;
      el.animate([{ opacity: 0, transform: 'translateY(10px)' }, { opacity: 1, transform: 'none' }],
        { duration: 320, easing: 'ease-out' });
    }

    // One day chosen: hide the other day, reveal its times. None chosen: show both days.
    function sync(animate) {
      var picked = days.filter(function (d) { return d.checked; })[0];
      days.forEach(function (d) {
        var g = group(d);
        if (picked && d !== picked) hide(row(d), animate); else show(row(d), animate);
        if (d === picked) { show(g, animate); }
        else { g.hidden = true; g.querySelectorAll('input').forEach(function (i) { i.checked = false; }); }
      });
      if (picked) show(change, animate); else change.hidden = true;
    }
    change.addEventListener('click', function () {
      days.forEach(function (d) { d.checked = false; d.setCustomValidity(''); });
      sync(true);
      days[0].focus();
    });
    // A leftover message would block the next submit, so any change clears it.
    form.addEventListener('change', function () { days.forEach(function (d) { d.setCustomValidity(''); }); });
    days.forEach(function (d) { d.addEventListener('change', function () { sync(true); }); });
    form.addEventListener('submit', function (e) {
      for (var i = 0; i < days.length; i++) {
        var d = days[i];
        if (d.checked && !group(d).querySelector('input:checked')) {
          d.setCustomValidity('Pilih masa untuk hari ini | اختار موعد لليوم ده');
          d.reportValidity(); e.preventDefault(); return;
        }
      }
      if (!days.some(function (d) { return d.checked; })) {
        days[0].setCustomValidity('Pilih hari | اختار يوم');
        days[0].reportValidity(); e.preventDefault();
      }
    });
    sync(false);
  })();
  </script>
<?php endif; ?>
</main>
</body>
</html>
