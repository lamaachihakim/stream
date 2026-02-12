<?php
// منع الأخطاء من الظهور في الملف لتجنب إفساد البث
error_reporting(0);

$targetUrl = $_GET['url'];

if (!$targetUrl) {
    die("يرجى إضافة الرابط: ?url=http://...");
}

// 1. إعداد cURL لجلب الملف مع التمويه (Spoofing)
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $targetUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) VLC/3.0.18');

$content = curl_exec($ch);
$info = curl_getinfo($ch);
curl_close($ch);

// 2. إرسال ترويسات CORS للسماح للمشغل بالعمل
header("Access-Control-Allow-Origin: *");
header("Content-Type: " . ($info['content_type'] ?: "application/vnd.apple.mpegurl"));

// 3. إذا كان الملف m3u8، يجب تعديل الروابط الداخلية
if (strpos($targetUrl, '.m3u8') !== false) {
    $baseUrl = substr($targetUrl, 0, strrpos($targetUrl, '/') + 1);
    $proxyUrl = (isset($_SERVER['HTTPS']) ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[PHP_SELF]?url=";

    $lines = explode("\n", $content);
    foreach ($lines as &$line) {
        $line = trim($line);
        if (empty($line) || $line[0] === '#') continue;

        // تحويل الروابط النسبية إلى كاملة، ثم تمريرها عبر البروكسي
        if (strpos($line, 'http') !== 0) {
            $line = $baseUrl . $line;
        }
        $line = $proxyUrl . urlencode($line);
    }
    echo implode("\n", $lines);
} else {
    // إذا كان ملف فيديو (.ts)، أرسله كما هو
    echo $content;
}
