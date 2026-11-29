<?php
/*
 * Balkar Otomotiv – IndexNow bildirimi (Aşama 71). Site haritasındaki (sitemap.php: sayfalar + güncel araçlar) adresleri
 * Bing'e bildirir; Bing bunları IndexNow kullanan diğer arama motorlarıyla paylaşır. Harita değişmediyse bildirim yapılmaz.
 * guncelle.php her güncellemenin sonunda, yonetim/eklenti_durum.php her sabahki GitHub "Eklenti kontrolu"nda çağırır
 * (eklenti/panelle eklenen ya da satılan araçlar için). Elle: https://balkarotomotiv.com/indexnow.php?k=ANAHTAR
 * Doğrulama dosyası: kökte 3ddc2ec01842d00ba620118be3d12355.txt (olustur.py --yayin yazar; anahtar ayarlar.json indexnow_anahtari).
 */
declare(strict_types=1);
const INDEXNOW_ANAHTAR = '3ddc2ec01842d00ba620118be3d12355';
const INDEXNOW_SITE = 'https://balkarotomotiv.com';

function indexnow_bildir(): string {
    $ch = curl_init(INDEXNOW_SITE . '/sitemap.xml?t=' . time());
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 30, CURLOPT_USERAGENT => 'balkar-indexnow']);
    $harita = (string)curl_exec($ch); $kod = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_close($ch);
    if ($kod !== 200 || !preg_match_all('#<loc>([^<]+)</loc>#', $harita, $m)) { return "IndexNow: site haritası okunamadı ($kod)."; }
    $urls = array_values(array_unique(array_map(fn($u) => html_entity_decode($u, ENT_QUOTES | ENT_XML1, 'UTF-8'), $m[1])));
    sort($urls);
    $iz = sha1(implode("\n", $urls) . (string)@filemtime(__DIR__ . '/veri/araclar.json'));
    $durum = __DIR__ . '/veri/indexnow-son.txt';
    if (is_file($durum) && trim((string)file_get_contents($durum)) === $iz) { return 'IndexNow: site haritası değişmedi, bildirim gerekmedi.'; }
    $ch = curl_init('https://www.bing.com/indexnow');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
        CURLOPT_POSTFIELDS => json_encode(['host' => parse_url(INDEXNOW_SITE, PHP_URL_HOST), 'key' => INDEXNOW_ANAHTAR,
            'keyLocation' => INDEXNOW_SITE . '/' . INDEXNOW_ANAHTAR . '.txt', 'urlList' => $urls], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]);
    curl_exec($ch); $kod = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_close($ch);
    if ($kod === 200 || $kod === 202) { @file_put_contents($durum, $iz); return 'IndexNow: ' . count($urls) . " adres bildirildi ($kod)."; }
    return "IndexNow: bildirim kabul edilmedi ($kod), sonraki çağrıda tekrar denenecek.";
}

// Doğrudan çağrı (sabah kontrolü): guncelle.php ile aynı anahtar; anahtarsız / yanlış anahtarla 404
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
    $ozet_dosya = __DIR__ . '/yonetim/guncelle_anahtar.php';
    $ozet = is_file($ozet_dosya) ? (string)(include $ozet_dosya) : '';
    $k = (string)($_GET['k'] ?? '');
    if ($ozet === '' || $k === '' || !hash_equals($ozet, hash('sha256', $k))) { http_response_code(404); echo '404'; exit; }
    header('Content-Type: text/plain; charset=utf-8');
    echo indexnow_bildir() . "\n";
}
