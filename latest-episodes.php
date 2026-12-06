<?php
// Latest full episodes (no Shorts) from the Telposhow YouTube channel, as JSON.
// The home page section «من حلقات القناة» reads this, so every new upload shows up on its own.
// The feed is cached for 3 hours to keep the page fast and avoid hitting YouTube on every visit.

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=1800');

$channel = 'UCRyPQTZCn_U2sZCmCLyw5Ow';
$count = 3;
$cacheFile = sys_get_temp_dir() . '/telposhow-latest-episodes.json';
$cacheTtl = 3 * 3600;

if (is_file($cacheFile) && time() - filemtime($cacheFile) < $cacheTtl) {
  readfile($cacheFile);
  exit;
}

$ctx = stream_context_create(['http' => ['timeout' => 8, 'user_agent' => 'Mozilla/5.0 (site feed reader)']]);
$xml = @file_get_contents('https://www.youtube.com/feeds/videos.xml?channel_id=' . $channel, false, $ctx);

$items = [];
if ($xml !== false) {
  $feed = @simplexml_load_string($xml);
  if ($feed !== false) {
    foreach ($feed->entry as $entry) {
      $link = (string) $entry->link['href'];
      if (strpos($link, '/shorts/') !== false) continue; // full episodes only
      $yt = $entry->children('http://www.youtube.com/xml/schemas/2015');
      $items[] = [
        'id' => (string) $yt->videoId,
        'title' => trim((string) $entry->title),
        'published' => (string) $entry->published,
      ];
      if (count($items) >= $count) break;
    }
  }
}

if ($items) {
  $json = json_encode($items, JSON_UNESCAPED_UNICODE);
  @file_put_contents($cacheFile, $json);
  echo $json;
} elseif (is_file($cacheFile)) {
  readfile($cacheFile); // YouTube unreachable: serve the last good copy
} else {
  http_response_code(503);
  echo '[]';
}
