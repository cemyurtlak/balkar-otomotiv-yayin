<?php
/*
 * Balkar Otomotiv – yapay zekâ araçları için site özeti (Aşama 71). .htaccess: /llms.txt → bu dosya.
 * llms_sabit.txt (olustur.py --yayin yazar: firma bilgisi, sayfalar, rehber) + sunucudaki güncel veri/araclar.json
 * (eklenti/panel değişiklikleri anında yansır; satılanlar çıkar). Bir sorun olursa yalnız sabit kısım gönderilir.
 */
declare(strict_types=1);
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: max-age=3600');
echo (string)@file_get_contents(__DIR__ . '/llms_sabit.txt');
$v = json_decode((string)@file_get_contents(__DIR__ . '/veri/araclar.json'), true);
$liste = array_filter($v['araclar'] ?? [], fn($a) => ($a['durum'] ?? null) !== 'satildi' && preg_replace('/\D/', '', (string)($a['id'] ?? '')) !== '');
if (!$liste) { exit; }
$s = json_decode((string)@file_get_contents(__DIR__ . '/sitemap_sayfalar.json'), true);
$site = rtrim((string)($s['site'] ?? 'https://balkarotomotiv.com'), '/');
$yakit = ['benzin' => 'benzin', 'dizel' => 'dizel', 'lpg' => 'benzin + LPG', 'hibrit' => 'hibrit', 'elektrik' => 'elektrik'];
$vites = ['otomatik' => 'otomatik', 'manuel' => 'manuel', 'yari_otomatik' => 'yarı otomatik'];
echo "\n## Satıştaki araçlar (" . count($liste) . ")\n\n";
foreach ($liste as $a) {
    $ad = trim(implode(' ', array_filter([(string)($a['yil'] ?? ''), (string)($a['marka'] ?? ''), (string)($a['seri'] ?? ''), (string)($a['model'] ?? '')])));
    $ek = array_filter([
        isset($a['km']) ? number_format((float)$a['km'], 0, ',', '.') . ' km' : '',
        $yakit[$a['yakit'] ?? ''] ?? (string)($a['yakit'] ?? ''),
        $vites[$a['vites'] ?? ''] ?? (string)($a['vites'] ?? ''),
        (string)($a['renk'] ?? ''),
        !empty($a['fiyat']) ? number_format((float)$a['fiyat'], 0, ',', '.') . ' TL' : '',
    ]);
    $id = preg_replace('/\D/', '', (string)$a['id']);
    echo "- [$ad]($site/tr/arac.html?id=$id)" . ($ek ? ': ' . implode(' · ', $ek) : '') . "\n";
}
