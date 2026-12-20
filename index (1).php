<?php
if (!file_exists(__DIR__ . '/config.php')) {
header('Location: install.php');
exit;
}
require_once __DIR__ . '/config.php';
$settings = [];
try {
$pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (
skey VARCHAR(64) PRIMARY KEY,
svalue TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
foreach ($pdo->query("SELECT skey, svalue FROM site_settings")->fetchAll() as $row) {
$settings[$row['skey']] = $row['svalue'];
}
} catch (Throwable $e) {}
if (!empty($settings['site_title'])) { $siteTitle = $settings['site_title']; }
if (!empty($settings['site_tagline'])) { $siteTagline = $settings['site_tagline']; }
if (!empty($settings['site_desc'])) { $siteDesc = $settings['site_desc']; }
if (!empty($settings['site_url'])) { $canonicalUrl = $settings['site_url']; }
if (!empty($settings['theme_color'])) { $themeColor = $settings['theme_color']; }
$tickerText = $settings['ticker_text'] ?? '24 Jam • Promo Pulsa & Game • QRIS Barcode • DANA, OVO, GoPay, ShopeePay, LinkAja • COD & PayPal • ROYSTHEA77';
$cssUrl = $settings['css_url'] ?? 'https://cdn.jsdelivr.net/gh/roysthea/Blogspot@main/roysthea-skin.css?v=20261220-cms';
$shipRateIdr = (int)($settings['shipping_rate_idr'] ?? 15000);
$shipRateUsd = (float)($settings['shipping_rate_usd'] ?? 1.00);
$codEnabled = ($settings['cod_enabled'] ?? '1') === '1';
$rpage = isset($_GET['rpage']) ? strtolower(trim($_GET['rpage'])) : 'home';
if ($rpage === 'logout') {
session_destroy();
header('Location: index.php?rpage=home');
exit;
}
$stmtCat = $pdo->query("SELECT id, slug, name, is_physical, status, sort_order FROM categories WHERE status = 1 ORDER BY sort_order ASC, id ASC");
$categories = $stmtCat->fetchAll();
$stmt = $pdo->query("SELECT id, code, category, name, is_physical, weight_gram, stock, price_idr, price_usd, status FROM products WHERE status = 1 ORDER BY price_idr ASC");
$products = $stmt->fetchAll();
$recent_orders = [];
$user_paid_count = 0;
if (isset($_SESSION['user_id'])) {
$stmtTrx = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC LIMIT 5");
$stmtTrx->execute([$_SESSION['user_id']]);
$recent_orders = $stmtTrx->fetchAll();
$stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE user_id = ? AND payment_status IN ('PAID','COD_PENDING')");
$stmtCnt->execute([$_SESSION['user_id']]);
$user_paid_count = (int)$stmtCnt->fetchColumn();
}
$catIcons = [
'all' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M4 8h4V4H4v4zm6 12h4v-4h-4v4zm-6 0h4v-4H4v4zm0-6h4v-4H4v4zm6 0h4v-4h-4v4zm6-10v4h4V4h-4zm-6 4h4V4h-4v4zm6 6h4v-4h-4v4zm0 6h4v-4h-4v4z"/></svg>',
'pulsa' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M17 1.01L7 1c-1.1 0-2 .9-2 2v18c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V3c0-1.1-.9-1.99-2-1.99zM17 19H7V5h10v14zm-4.2-5.78v1.75l3.2-2.99L12.8 9v1.7c-3.11.43-4.35 2.56-4.8 4.7 1.11-1.5 2.58-2.18 4.8-2.18z"/></svg>',
'data' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M1 9l2 2c4.97-4.97 13.03-4.97 18 0l2-2C16.93 2.93 7.08 2.93 1 9zm8 8l3 3 3-3c-1.65-1.66-4.34-1.66-6 0zm-4-4l2 2c2.76-2.76 7.24-2.76 10 0l2-2C15.14 9.14 8.87 9.14 5 13z"/></svg>',
'ewallet' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M21 18v1c0 1.1-.9 2-2 2H5c-1.11 0-2-.9-2-2V5c0-1.1.89-2 2-2h14c1.1 0 2 .9 2 2v1h-9c-1.11 0-2 .9-2 2v8c0 1.1.89 2 2 2h9zm-9-2h10V8H12v8zm4-2.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/></svg>',
'pln' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M11 21h-1l1-7H7.5c-.58 0-.57-.32-.38-.66.19-.34.05-.08.07-.12C8.48 10.94 10.42 7.54 13 3h1l-1 7h3.5c.49 0 .56.33.47.51l-.07.15C12.96 17.55 11 21 11 21z"/></svg>',
'game' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M21 6H3c-1.1 0-2 .9-2 2v8c0 1.1.9 2 2 2h18c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-10 7H8v3H6v-3H3v-2h3V8h2v3h3v2zm4.5 2c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm4-3c-.83 0-1.5-.67-1.5-1.5S18.67 9 19.5 9s1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/></svg>',
'aksesoris' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1c-4.97 0-9 4.03-9 9v7c0 1.66 1.34 3 3 3h3v-8H5v-2c0-3.87 3.13-7 7-7s7 3.13 7 7v2h-4v8h3c1.66 0 3-1.34 3-3v-7c0-4.97-4.03-9-9-9z"/></svg>',
'merchandise' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M18 6h-2c0-2.21-1.79-4-4-4S8 3.79 8 6H6c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-6-2c1.1 0 2 .9 2 2h-4c0-1.1.9-2 2-2zm6 16H6V8h2v2c0 .55.45 1 1 1s1-.45 1-1V8h4v2c0 .55.45 1 1 1s1-.45 1-1V8h2v12z"/></svg>'
];
?>
</head><?php
// roysthea-skin.php — Konversi penuh dari Blogger XML ROYSTHEA DIGITAL ke HTML + PHP
$roystheaVars = [
// ROYSTHEA - VARIABLE
'tagline'          => 'Roysthea',
'separator'        => ' - ',
'description'      => '',
'cover'            => 'Cover',
'logo'             => 'ROYSTHEA DIGITAL',
'favicon'          => 'Favicon ico',
'analyticId'       => 'XY4WV3LY4P',
'caPubAdsense'     => 'pub-8095215920624768',
'autoTOC'          => 'true',
'positionTOC'      => 'noscript',
'maxLabel'         => '3',
'firebaseUrl'      => '',
'safeAds'          => 'false',
'limitAdsClick'    => '3',
'safeLinkUrl'      => '/p/safelink.html',
'safeLinkGenerate' => '.safelink',
'ignoreSafeLink'   => '',
// ROYSTHEA SKIN VARIABEL
'body.background.color' => '#ededed',
'body.text.color'       => '#333333',
'body.text.font'        => "normal normal 14px system-ui,-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif",
'body.text.family'      => "system-ui,-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif",
'header' => "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1920 1080'%3E%3Cdefs%3E%3CradialGradient id='bgGrad' cx='50%25' cy='50%25' r='75%25' fx='30%25' fy='30%25'%3E%3Cstop offset='0%25' stop-color='%23FFD700'/%3E%3Cstop offset='35%25' stop-color='%23FF8C00'/%3E%3Cstop offset='70%25' stop-color='%23E65100'/%3E%3Cstop offset='100%25' stop-color='%238B2500'/%3E%3C/radialGradient%3E%3ClinearGradient id='waveGrad1' x1='0%25' y1='0%25' x2='100%25' y2='100%25'%3E%3Cstop offset='0%25' stop-color='%23FFE082' stop-opacity='0.8'/%3E%3Cstop offset='50%25' stop-color='%23FF6F00' stop-opacity='0.6'/%3E%3Cstop offset='100%25' stop-color='%23BF360C' stop-opacity='0.9'/%3E%3C/linearGradient%3E%3ClinearGradient id='waveGrad2' x1='100%25' y1='0%25' x2='0%25' y2='100%25'%3E%3Cstop offset='0%25' stop-color='%23FFB300' stop-opacity='0.7'/%3E%3Cstop offset='60%25' stop-color='%23D84315' stop-opacity='0.8'/%3E%3Cstop offset='100%25' stop-color='%234E0D00' stop-opacity='0.95'/%3E%3C/linearGradient%3E%3CradialGradient id='glow' cx='50%25' cy='50%25' r='50%25'%3E%3Cstop offset='0%25' stop-color='%23FFFFFF' stop-opacity='0.9'/%3E%3Cstop offset='40%25' stop-color='%23FFE082' stop-opacity='0.5'/%3E%3Cstop offset='100%25' stop-color='%23FF6F00' stop-opacity='0'/%3E%3C/radialGradient%3E%3Cfilter id='blurSoft' x='-20%25' y='-20%25' width='140%25' height='140%25'%3E%3CfeGaussianBlur stdDeviation='15'/%3E%3C/filter%3E%3Cfilter id='blurStrong' x='-50%25' y='-50%25' width='200%25' height='200%25'%3E%3CfeGaussianBlur stdDeviation='40'/%3E%3C/filter%3E%3C/defs%3E%3Crect width='1920' height='1080' fill='url(%23bgGrad)'/%3E%3Ccircle cx='450' cy='450' r='350' fill='url(%23glow)' filter='url(%23blurStrong)'/%3E%3Ccircle cx='1100' cy='850' r='250' fill='url(%23glow)' opacity='0.6' filter='url(%23blurStrong)'/%3E%3Cpath d='M 1200 -50 C 1500 200, 1800 100, 1970 450 L 1970 -50 Z' fill='url(%23waveGrad2)' opacity='0.8'/%3E%3Cpath d='M -50 700 C 400 450, 900 300, 1970 150 L 1970 400 C 1200 650, 600 500, -50 900 Z' fill='url(%23waveGrad1)'/%3E%3Cpath d='M -50 950 C 500 650, 1100 800, 1970 400 L 1970 900 C 1300 1100, 500 1100, -50 1150 Z' fill='url(%23waveGrad2)'/%3E%3Cpath d='M -50 1000 C 600 700, 1200 650, 1970 1000 L 1970 1150 L -50 1150 Z' fill='%23FFA000' opacity='0.6' filter='url(%23blurSoft)'/%3E%3Cg fill='%23FFFFFF' opacity='0.25'%3E%3Ccircle cx='200' cy='150' r='60' filter='url(%23blurSoft)'/%3E%3Ccircle cx='100' cy='730' r='80' filter='url(%23blurSoft)'/%3E%3Ccircle cx='700' cy='480' r='45' filter='url(%23blurSoft)' opacity='0.35'/%3E%3Ccircle cx='980' cy='270' r='70' filter='url(%23blurSoft)'/%3E%3Ccircle cx='1040' cy='450' r='60' filter='url(%23blurSoft)'/%3E%3Ccircle cx='1070' cy='580' r='75' filter='url(%23blurSoft)' opacity='0.4'/%3E%3Ccircle cx='1650' cy='250' r='50' filter='url(%23blurSoft)'/%3E%3C/g%3E%3Cg fill='%23FFFFFF'%3E%3Ccircle cx='300' cy='200' r='3' opacity='0.8'/%3E%3Ccircle cx='480' cy='320' r='2' opacity='0.6'/%3E%3Ccircle cx='550' cy='180' r='4' opacity='0.9'/%3E%3Ccircle cx='750' cy='350' r='2.5' opacity='0.7'/%3E%3Ccircle cx='850' cy='600' r='3' opacity='0.8'/%3E%3Ccircle cx='920' cy='780' r='2' opacity='0.5'/%3E%3Ccircle cx='1150' cy='300' r='4' opacity='0.9'/%3E%3Ccircle cx='1380' cy='480' r='3' opacity='0.7'/%3E%3Ccircle cx='1450' cy='220' r='2' opacity='0.6'/%3E%3Ccircle cx='1600' cy='620' r='3.5' opacity='0.8'/%3E%3Ccircle cx='1750' cy='310' r='2' opacity='0.9'/%3E%3Ccircle cx='1320' cy='920' r='3' opacity='0.8'/%3E%3Ccircle cx='980' cy='950' r='4' opacity='0.7'/%3E%3Ccircle cx='680' cy='880' r='2' opacity='0.6'/%3E%3C/g%3E%3C/svg%3E",
'header.dasi' => "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='60' height='52' viewBox='0 0 60 52'%3E%3Crect width='60' height='52' fill='%232A0845'/%3E%3Cpath d='M30 0 L55 15 L55 45 L30 60 L5 45 L5 15 Z' fill='none' stroke='%23C77DFF' stroke-width='2' opacity='0.4'/%3E%3Cpath d='M0 -26 L25 -11 L25 19 L0 34 L-25 19 L-25 -11 Z' fill='none' stroke='%23C77DFF' stroke-width='2' opacity='0.4'/%3E%3Cpath d='M60 -26 L85 -11 L85 19 L60 34 L35 19 L35 -11 Z' fill='none' stroke='%23C77DFF' stroke-width='2' opacity='0.4'/%3E%3Cpolygon points='30,12 45,21 45,39 30,48 15,39 15,21' fill='%239D4EDD' opacity='0.25'/%3E%3C/svg%3E",
'fill'   => 'ededed',
'stroke' => 'ffffff',
// Main Color
'keycolor'          => '#f67938',
'body.background'   => '#ffffff',
'body_background'   => '#ffffff',
'posts.title.color' => '#000000',
'body.link.color'   => '#f67938',
'body.hover.color'  => '#f46013',
'border.color'      => '#efefef',
'posts.text.color'  => '#f67938',
// Typography
'body.text' => "normal normal 16px system-ui,-apple-system,Segoe UI,Helvetica Neue,Arial,Noto Sans,Liberation Sans,sans-serif,Apple Color Emoji,Segoe UI Emoji,Segoe UI Symbol,Noto Color Emoji",
'posts.title' => 'normal bold 40px var(--bs-font-sans-serif)',
'title.h2' => '26px',
'title.h3' => '22px',
'title.h4' => '20px',
'title.h5' => '18px',
'title.h6' => '16px',
// Logo
'logo.width'        => '200px',
'logo.width.mobile' => '150px',
// Header Color
'header.bg'     => '#ffffff',
'header.color'  => '#686868',
'header.border' => '#efefef',
// Menu
'tabs.font'           => 'normal bold 16px var(--bs-font-sans-serif)',
'tabs.color'          => '#686868',
'tabs.hover'          => '#f67938',
'tabs.selected.color' => '#f67938',
// Dropdown Menu
'dropdown.font'     => '15px',
'dropdown.bg'       => '#ffffff',
'dropdown.color'    => '#686868',
'dropdown.hover'    => '#f67938',
'dropdown.selected' => '#f67938',
// Footer Color
'footer.bg'     => '#212529',
'footer.color'  => '#9fa6ad',
'footer.link'   => '#9fa6ad',
'footer.border' => '#323539',
// Socket Color
'socket.bg'    => '#09080c',
'socket.color' => '#9fa6ad',
// Button
'posts.icons.color'     => '#f67938',
'labels.background.color' => '#f46013',
// Comment Form
'posts.background.color' => 'rgba(0,0,0,0)',
];
// Jika sudah ada $settings dari DB/config.php, timpa nilai yang sesuai
if (isset($settings) && is_array($settings)) {
foreach (['site_tagline' => 'tagline', 'site_desc' => 'description', 'theme_color' => 'keycolor'] as $dbKey => $varKey) {
if (!empty($settings[$dbKey])) {
$roystheaVars[$varKey] = $settings[$dbKey];
}
}
}
$blogTitle        = $siteTitle ?? 'ROYSTHEA77';
$blogEncoding     = 'UTF-8';
$blogLocale       = 'id';
$blogLangDir      = 'ltr';
$isHomepage       = ($rpage ?? 'home') === 'home';
$isError          = false;
$isPreview        = isset($_GET['preview']);
$isLayoutMode     = isset($_GET['layout']);
$adultContent     = false;
$pageName         = $pageTitle ?? '';
$viewTitle        = $pageName ?: $blogTitle;
$viewDescription  = $siteDesc ?? $roystheaVars['description'];
$viewFeaturedImg  = $roystheaVars['cover'];
$scheme           = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host             = $_SERVER['HTTP_HOST'] ?? 'localhost';
$reqUri           = $_SERVER['REQUEST_URI'] ?? '/';
$canonicalUrl     = $canonicalUrl ?? ($scheme . '://' . $host . $reqUri);
$homepageUrl      = rtrim($canonicalUrl, '/') . '/';
$bodyClass        = $bodyClass ?? 'roysthea-page';
$h = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$resizeImg = static function (string $url, int $size = 32): string {
return $url;
};
$metaTitle = $isHomepage
? $blogTitle . ($roystheaVars['tagline'] !== '' ? $roystheaVars['separator'] . $roystheaVars['tagline'] : '')
: ($isError
? '404 (Error) Not Found' . $roystheaVars['separator'] . $blogTitle
: ($pageName !== ''
? $pageName . $roystheaVars['separator'] . $blogTitle
: 'Latest Posts' . $roystheaVars['separator'] . $blogTitle));
$metaImage = $viewFeaturedImg !== '' ? $viewFeaturedImg : $roystheaVars['cover'];
$metaDesc  = $viewDescription !== '' ? $viewDescription : $roystheaVars['description'];
$favicon   = $roystheaVars['favicon'];
$hasFavicon = ($favicon !== '' && $favicon !== 'Favicon ico');
?>
<!DOCTYPE html>
<html dir="<?= $h($blogLangDir) ?>" lang="<?= $h($blogLocale) ?>" data-template-url="roysthea-skin.xml" data-template-version="0.0.1">
<head>
<script>/*<![CDATA[*/function rmurl(e,t){var r=new RegExp(/\?m=0|&m=0|\?m=1|&m=1/g);return r.test(e)&&(e=e.replace(r,""),t&&window.history.replaceState({},document.title,e)),e}const currentUrl=rmurl(location.toString(),!0);null!==localStorage&&"dark"==localStorage.getItem("theme")&&(document.querySelector("html").className="dark-mode");/*]]>*/</script>
<meta content="text/html; charset=<?= $h($blogEncoding) ?>" http-equiv="Content-Type"/>
<meta content="width=device-width,initial-scale=1" name="viewport"/>
<!-- Primary Meta Tags -->
<link href="<?= $h($canonicalUrl) ?>" rel="canonical"/>
<meta content="<?= $h($canonicalUrl) ?>" property="og:url"/>
<meta content="<?= $h($blogTitle . ' Team') ?>" name="author"/>
<meta content="<?= $h($blogTitle) ?>" name="application-name"/>
<meta content="<?= $adultContent ? 'adult' : 'general' ?>" name="rating"/>
<!-- Favicon -->
<?php if ($hasFavicon): ?>
<link href="<?= $h($resizeImg($favicon, 32)) ?>" rel="icon" sizes="32x32" type="image/png"/>
<link href="<?= $h($resizeImg($favicon, 96)) ?>" rel="icon" sizes="96x96" type="image/png"/>
<link href="<?= $h($resizeImg($favicon, 144)) ?>" rel="icon" sizes="144x144" type="image/png"/>
<link href="<?= $h($resizeImg($favicon, 180)) ?>" rel="apple-touch-icon" sizes="180x180" type="image/png"/>
<link href="<?= $h($resizeImg($favicon, 152)) ?>" rel="apple-touch-icon-precomposed" sizes="152x152" type="image/png"/>
<meta content="<?= $h($resizeImg($favicon, 150)) ?>" name="msapplication-TileImage"/>
<?php else: ?>
<link href="/favicon.ico" rel="icon" type="image/x-icon"/>
<?php endif; ?>
<!-- Theme Color -->
<meta content="<?= $h($roystheaVars['body_background']) ?>" name="theme-color"/>
<meta content="<?= $h($roystheaVars['body_background']) ?>" name="msapplication-TileColor"/>
<meta content="<?= $h($roystheaVars['body_background']) ?>" name="msapplication-navbutton-color"/>
<meta content="<?= $h($roystheaVars['body_background']) ?>" name="apple-mobile-web-app-status-bar-style"/>
<meta content="yes" name="apple-mobile-web-app-capable"/>
<!-- Title -->
<title><?= $h($metaTitle) ?></title>
<meta content="<?= $h($metaTitle) ?>" name="title"/>
<meta content="<?= $h($metaTitle) ?>" property="og:title"/>
<meta content="<?= $h($metaTitle) ?>" name="twitter:title"/>
<!-- Image -->
<meta content="<?= $h($metaImage) ?>" property="og:image"/>
<meta content="<?= $h($metaImage) ?>" name="twitter:image"/>
<!-- Description -->
<meta content="<?= $h($metaDesc) ?>" name="description"/>
<meta content="<?= $h($metaDesc) ?>" property="og:description"/>
<meta content="<?= $h($metaDesc) ?>" name="twitter:description"/>
<!-- Open Graph / Facebook -->
<meta content="" property="fb:app_id"/>
<meta content="" property="article:author"/>
<meta content="website" property="og:type"/>
<meta content="<?= $h($blogLocale) ?>" property="og:locale"/>
<meta content="<?= $h($blogTitle) ?>" property="og:site_name"/>
<meta content="<?= $h($canonicalUrl) ?>" property="og:url"/>
<meta content="<?= $h($viewTitle) ?>" property="og:image:alt"/>
<!-- Twitter -->
<meta content="" name="twitter:site"/>
<meta content="" name="twitter:creator"/>
<meta content="summary_large_image" name="twitter:card"/>
<meta content="<?= $h($canonicalUrl) ?>" name="twitter:url"/>
<meta content="<?= $h($viewTitle) ?>" name="twitter:image:alt"/>
<!-- Feed -->
<link href="<?= $h($homepageUrl) ?>feeds/posts/default?alt=rss" rel="alternate" title="<?= $h($blogTitle) ?> - RSS" type="application/rss+xml"/>
<link href="<?= $h($homepageUrl) ?>feeds/posts/default?alt=atom" rel="alternate" title="<?= $h($blogTitle) ?> - Atom" type="application/atom+xml"/>
<?php if ($isHomepage): ?>
<script type="application/ld+json"><?= json_encode([
'@context'        => 'https://schema.org',
'@type'           => 'WebSite',
'url'             => $homepageUrl,
'name'            => $blogTitle,
'potentialAction' => [
'@type'        => 'SearchAction',
'target'       => $homepageUrl . 'search?q={search_term_string}&max-results=10',
'query-input'  => 'required name=search_term_string',
],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
<?php endif; ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" media="print" onload="if(media!='all')media='all'" rel="stylesheet"/>
<script src="https://cdn.jsdelivr.net/gh/fontawesome-icon/icon@main/new.js"></script>
<noscript><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet"/></noscript>
<script src="https://cdn.jsdelivr.net/gh/fontawesome-icon/icon@main/new.js"></script>
<?php if (!$isLayoutMode): ?>
<style>
/*
-----------------------------------------------
ROYSTHEA DIGITAL Blogger Template
Name                : ROYSTHEA DIGITAL
Version                : 0.1
Designer        : Sobri
Provider    : ALLAH
-----------------------------------------------
*/
:root {
--rd-body: <?= $roystheaVars['body.background.color'] ?>;
--rd-body-color: <?= $roystheaVars['body.text.color'] ?>;
--rd-body-font: <?= $roystheaVars['body.text.font'] ?>;
--rd-header-svg: url("<?= $roystheaVars['header'] ?>");
--rd-header-dasi: url("<?= $roystheaVars['header.dasi'] ?>");
--rd-header-jass-fill: %23<?= $roystheaVars['fill'] ?>;
--rd-header-jass-stroke: %23<?= $roystheaVars['stroke'] ?>;
--rd-header-jass-bg: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1000 100' preserveAspectRatio='none'%3E%3Cpath d='M0,5 C400,60 600,60 1000,5 L1000,100 L0,100 Z' fill='%23<?= $roystheaVars['fill'] ?>'/%3E%3Cpath d='M0,5 C400,60 600,60 1000,5' fill='none' stroke='%23<?= $roystheaVars['stroke'] ?>' stroke-width='4'/%3E%3C/svg%3E");
--rd-font-sans-serif:<?= $roystheaVars['body.text.family'] ?>;
--rd-body-bg:<?= $roystheaVars['body.background'] ?>;
--rd-body-color:<?= $roystheaVars['body.text.color'] ?>;
--rd-primary:<?= $roystheaVars['keycolor'] ?>;
--rd-heading-color:<?= $roystheaVars['posts.title.color'] ?>;
--rd-heading-link:<?= $roystheaVars['posts.title.color'] ?>;
--rd-heading-hover:<?= $roystheaVars['keycolor'] ?>;
--rd-link-color:<?= $roystheaVars['body.link.color'] ?>;
--rd-link-hover:<?= $roystheaVars['body.hover.color'] ?>;
--rd-blockquote:<?= $roystheaVars['posts.text.color'] ?>;
--rd-btn-primary:<?= $roystheaVars['posts.icons.color'] ?>;
--rd-btn-primary-hover:<?= $roystheaVars['labels.background.color'] ?>;
--rd-btn-light-hover:<?= $roystheaVars['posts.title.color'] ?>;
--rd-border-light:<?= $roystheaVars['border.color'] ?>;
--rd-bg-light:#f3f7f9;
--rd-archive-bg:#fff;
--rd-nav-color:<?= $roystheaVars['tabs.color'] ?>;
--rd-nav-hover:<?= $roystheaVars['tabs.hover'] ?>;
--rd-nav-selected:<?= $roystheaVars['tabs.selected.color'] ?>;
--rd-dropdown-bg:<?= $roystheaVars['dropdown.bg'] ?>;
--rd-dropdown-color:<?= $roystheaVars['dropdown.color'] ?>;
--rd-dropdown-hover:<?= $roystheaVars['dropdown.hover'] ?>;
--rd-dropdown-selected:<?= $roystheaVars['dropdown.selected'] ?>;
--rd-header-bg:<?= $roystheaVars['header.bg'] ?>;
--rd-header-color:<?= $roystheaVars['header.color'] ?>;
--rd-header-border:<?= $roystheaVars['header.border'] ?>;
--rd-footer-bg:<?= $roystheaVars['footer.bg'] ?>;
--rd-footer-color:<?= $roystheaVars['footer.color'] ?>;
--rd-footer-link:<?= $roystheaVars['footer.link'] ?>;
--rd-footer-border:<?= $roystheaVars['footer.border'] ?>;
--rd-socket-bg:<?= $roystheaVars['socket.bg'] ?>;
--rd-socket-color:<?= $roystheaVars['socket.color'] ?>;
--rd-popup-bg:#fff;
}
.dark-mode {
--rd-body: #121212;
--rd-body-bg: #121212;
--rd-bg-light: #1e1e1e;
--rd-archive-bg: #1a1a1a;
--rd-popup-bg: #1a1a1a;
--rd-body-color: #e0e0e0;
--rd-heading-color: #ffffff;
--rd-heading-link: #ffffff;
--rd-blockquote: #b0b0b0;
--rd-header-bg: #1a1a1a;
--rd-header-color: #ffffff;
--rd-nav-color: #e0e0e0;
--rd-nav-hover: #bb86fc;
--rd-nav-selected: #bb86fc;
--rd-dropdown-bg: #242424;
--rd-dropdown-color: #ffffff;
--rd-dropdown-hover: #333333;
--rd-dropdown-selected: #bb86fc;
--rd-footer-bg: #1a1a1a;
--rd-footer-color: #b0b0b0;
--rd-footer-link: #ffffff;
--rd-socket-bg: #111111;
--rd-socket-color: #888888;
--rd-border-light: #2d2d2d;
--rd-header-border: #2d2d2d;
--rd-footer-border: #2d2d2d;
--rd-btn-primary: #bb86fc;
--rd-btn-primary-hover: #3700b3;
--rd-btn-light-hover: #ffffff;
--rd-primary: #bb86fc;
--rd-heading-hover: #bb86fc;
--rd-link-color: #bb86fc;
--rd-link-hover: #ffffff;
--rd-header-jass-fill: %231a1a1a;
--rd-header-jass-stroke: %232d2d2d;
--rd-header-jass-bg: url("data:image/svg+xml,%3Csvg xmlns='http://w3.org' viewBox='0 0 1000 100' preserveAspectRatio='none'%3E%3Cpath d='M0,5 C400,60 600,60 1000,5 L1000,100 L0,100 Z' fill='%231a1a1a'/%3E%3Cpath d='M0,5 C400,60 600,60 1000,5' fill='none' stroke='%232d2d2d' stroke-width='4'/%3E%3C/svg%3E");
}
#header-main, 
.header-navigation, 
#LinkList1 {
display: flex !important;
flex-wrap: wrap !important;
justify-content: center !important;
width: 100% !important;
margin: 5px 0 !important;
color: #ffffff !important;
fill: currentColor !important;
}
</style>
<!-- PANGGILAN FILE CSS UTAMA ROYSTHEA DARI GITHUB -->
<link href="https://cdn.jsdelivr.et/gh/roysthea/Blogspot@main/roysthea-skin.css" rel="stylesheet" type="text/css"/>
<link rel="stylesheet" href="assets/style.css"/>
<link href="assets/topbar.css?v=20261220-capsule1px" rel="stylesheet" type="text/css"/>
<?php endif; ?>
<?php if ($isLayoutMode): ?>
<style>
/* CSS khusus untuk tampilan Layout Mode di Admin Blogger */
body#layout { max-width: 1140px; margin: 0 auto; }
</style>
<?php endif; ?>
<!-- Your Style and Script before </head> is here -->
</head>
<body class="d-block <?= $h($bodyClass) ?>">
<?php if (!$isPreview): ?>
<textarea disabled readonly id="element-h" style="display:none"><style>/*</textarea>
<textarea disabled readonly id="element-h-end" style="display:none">*/</style></textarea>
<?php endif; ?>
<script>
window.ROYSTHEA_CONFIG = <?= json_encode([
'tagline'          => $roystheaVars['tagline'],
'separator'        => $roystheaVars['separator'],
'description'      => $roystheaVars['description'],
'cover'            => $roystheaVars['cover'],
'logo'             => $roystheaVars['logo'],
'favicon'          => $roystheaVars['favicon'],
'analyticId'       => $roystheaVars['analyticId'],
'caPubAdsense'     => $roystheaVars['caPubAdsense'],
'autoTOC'          => $roystheaVars['autoTOC'],
'positionTOC'      => $roystheaVars['positionTOC'],
'maxLabel'         => $roystheaVars['maxLabel'],
'firebaseUrl'      => $roystheaVars['firebaseUrl'],
'safeAds'          => $roystheaVars['safeAds'],
'limitAdsClick'    => $roystheaVars['limitAdsClick'],
'safeLinkUrl'      => $roystheaVars['safeLinkUrl'],
'safeLinkGenerate' => $roystheaVars['safeLinkGenerate'],
'ignoreSafeLink'   => $roystheaVars['ignoreSafeLink'],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
</script>
<body>
<?php include __DIR__ . '/includes/topbar.php'; ?>
<?php
// header-roysthea.php — Konversi penuh dari blok Blogger XML ke HTML + PHP (.header-dasi hanya div kosong)
$siteTitle   = $siteTitle ?? 'ROYSTHEA77';
$siteTagline = $siteTagline ?? 'Menembus Malam, Menjemput Siang';
$homeUrl     = $homeUrl ?? (function_exists('rpage_url') ? rpage_url('home') : 'index.php?rpage=home');
$h = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$headerLogoSvg = <<<SVG
<svg width="270" height="67" viewBox="0 0 270 67" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="{$h($siteTitle)}">
<rect width="270" height="67" fill="none"/>
<g stroke="#ffffff" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
<path d="M10 55 H35 L45 40 H25 Z"/>
<path d="M30 40 L45 20 L60 35"/>
<path d="M60 35 L55 45"/>
</g>
<text x="75" y="35" font-family="Arial, Helvetica, sans-serif" font-weight="bold" font-size="22" fill="#333333">
ROYSTHEA<tspan fill="#007700">77</tspan>
</text>
<text x="75" y="55" font-family="Arial, Helvetica, sans-serif" font-style="italic" font-size="10" fill="#444444">
{$h($siteTagline)}
</text>
</svg>
SVG;
$headerWidgets = [
[
'id'      => 'HTML1',
'locked'  => true,
'title'   => 'ROYSTHEA DIGITAL',
'type'    => 'HTML',
'version' => '2',
'visible' => true,
'content' => $headerLogoSvg,
],
];
?>
<header class="header-navigation" content="itemid" id="header" itemid="#header" itemscope="itemscope" itemtype="https://schema.org/WPHeader">
<section class="container" id="header-logo" data-maxwidgets="1" data-showaddelement="yes">
<?php foreach ($headerWidgets as $widget): ?>
<?php if ($widget['visible']): ?>
<div class="widget HTML" id="<?= $h($widget['id']) ?>" data-locked="<?= $widget['locked'] ? 'true' : 'false' ?>" data-version="<?= $h($widget['version']) ?>">
<h2 class="title visually-hidden"><?= $h($widget['title']) ?></h2>
<div class="widget-content">
<a class="rd-brand-link" href="<?= $h($homeUrl) ?>" title="<?= $h($siteTitle) ?>">
<?= $widget['content'] ?>
</a>
</div>
</div>
<?php endif; ?>
<?php endforeach; ?>
</section>
</header>
<?php
$dasiItems = [
    ['text' => 'Promo Pulsa & Data 24 Jam', 'url' => function_exists('rpage_url') ? rpage_url('shop') : 'index.php?rpage=shop'],
    ['text' => 'Top Up Game Instan • QRIS', 'url' => function_exists('rpage_url') ? rpage_url('shop') : 'index.php?rpage=shop'],
    ['text' => 'Cek SN & Token Otomatis', 'url' => function_exists('rpage_url') ? rpage_url('dashboard') : 'index.php?rpage=dashboard'],
    ['text' => 'DANA, OVO, GoPay & COD', 'url' => function_exists('rpage_url') ? rpage_url('shop') : 'index.php?rpage=shop'],
];
$picked   = $dasiItems[array_rand($dasiItems)];
$dasiText = $picked['text'];
$dasiUrl  = $picked['url'];
?>
<div class="header-dasi" role="region" aria-label="Info Promo">
  <span style="display:inline-flex;align-items:center;justify-content:center;gap:6px;max-width:100%;">
    <svg width="13" height="13" viewBox="0 0 24 24" fill="#ffd700" style="flex:0 0 auto;display:block;" aria-hidden="true"><path d="M11 21h-1l1-7H7.5c-.58 0-.57-.32-.38-.66.19-.34.05-.08.07-.12C8.48 10.94 10.42 7.54 13 3h1l-1 7h3.5c.49 0 .56.33.47.51l-.07.15C12.96 17.55 11 21 11 21z"/></svg>
    <a href="<?= htmlspecialchars($dasiUrl, ENT_QUOTES, 'UTF-8') ?>" style="color:#ffffff;text-decoration:none;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($dasiText, ENT_QUOTES, 'UTF-8') ?></a>
    <a href="<?= htmlspecialchars($dasiUrl, ENT_QUOTES, 'UTF-8') ?>" style="color:#ffd700;text-decoration:none;font-weight:700;flex:0 0 auto;white-space:nowrap;" aria-label="Selengkapnya" title="Selengkapnya">&rarr;</a>
  </span>
</div>
<div class="header-jass"></div>
<div class="rd-below-search-logo">
<div class="rd-below-search-inner">
<div class="rd-brand-badge">
<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
<div>
<div class="rd-brand-title"><?= htmlspecialchars($siteTitle) ?></div>
<div class="rd-brand-tag"><?= htmlspecialchars($siteTagline) ?></div>
</div>
</div>
<div class="rd-brand-actions">
<a href="<?= rpage_url('home') ?>" class="rd-pill-link">Home</a>
<a href="<?= rpage_url('shop') ?>" class="rd-pill-link">Shop</a>
<a href="<?= rpage_url('blog') ?>" class="rd-pill-link">Blog</a>
<a href="<?= rpage_url('admin') ?>" class="rd-pill-link">Admin</a>
</div>
</div>
</div>

<main class="mp-container">
<?php
switch ($rpage) {
case 'shop': include __DIR__ . '/store/index.php'; break;
case 'blog': include __DIR__ . '/blog/index.php'; break;
case 'login': include __DIR__ . '/user/login.php'; break;
case 'dashboard': include __DIR__ . '/user/dashboard.php'; break;
case 'admin': include __DIR__ . '/admin/index.php'; break;
case 'home':
default:
?>
<section class="mp-hero-card">
<div class="mp-hero-top">
<div class="mp-hero-brand">
<svg width="42" height="42" viewBox="0 0 60 52" fill="none"><g stroke="#18181b" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M8 42 H32 L42 27 H22 Z"/><path d="M27 27 L42 9 L56 23"/><path d="M56 23 L51 32"/></g></svg>
<div>
<h1>ROYSTHEA<span>77</span></h1>
<div class="mp-tagline"><?= htmlspecialchars($siteTagline) ?></div>
</div>
</div>
<a class="mp-hero-pill" href="<?= rpage_url('blog') ?>" title="Buka Blog"><span>Blog</span></a>
</div>
<div style="margin:10px 0;">
<?php if (isset($_SESSION['user_id'])): ?>
<div style="font-size:12px;">Member &bull; <?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
<div style="font-weight:800; font-size:16px;"><?php echo $user_paid_count; ?> Transaksi Aktif</div>
<?php else: ?>
<div style="font-size:12px;">QRIS Barcode &bull; Dompet Digital ID &bull; PayPal &amp; COD</div>
<div style="font-weight:800; font-size:16px;">Digital &amp; Produk Fisik</div>
<?php endif; ?>
</div>
<div class="mp-hero-bottom-bar">
<?php if (!isset($_SESSION['user_id'])): ?>
<span style="font-size:12px;">Masuk dengan akun member untuk SN, Token &amp; Resi</span>
<a class="mp-pill-action" href="<?= rpage_url('login') ?>">Masuk &rarr;</a>
<?php else: ?>
<span style="font-size:12px;">Cek SN, Token PLN &amp; Nomor Resi di Dashboard</span>
<a class="mp-pill-action" href="<?= rpage_url('dashboard') ?>">Dashboard &rarr;</a>
<?php endif; ?>
</div>
</section>
<section class="mp-app-card">
<div class="mp-card-head">
<div>
<h2 style="margin:0; font-size:16px;">Tujuan / Penerima</h2>
<p style="margin:2px 0 0; font-size:12px; opacity:0.7;">Nomor HP / ID Tujuan / Nama &amp; Alamat Penerima</p>
</div>
<button class="mp-pill-action" onclick="document.getElementById('custTarget').focus()" type="button">Isi &rarr;</button>
</div>
<input class="mp-input" id="custTarget" placeholder="Nomor HP / ID Tujuan / Nama Penerima Barang" type="text"/>
<div id="physicalAddressBox" style="display:none;">
<textarea class="mp-textarea" id="shippingAddress" rows="3" placeholder="Alamat Lengkap Pengiriman Barang (wajib untuk Ongkir & COD)"></textarea>
</div>
</section>
<section class="mp-app-card">
<div class="mp-card-head">
<h2 style="margin:0; font-size:16px;">Kategori &amp; Produk</h2>
<button class="mp-pill-action" onclick="filterCat('all', document.querySelector('.mp-cat-tile[data-slug=all]'))" type="button">Semua</button>
</div>
<div class="mp-cat-grid" id="categoryTabs">
<button class="mp-cat-tile active" data-slug="all" onclick="filterCat('all', this)" type="button"><?php echo $catIcons['all']; ?><span>Semua</span></button>
<?php foreach ($categories as $cat): $slug = $cat['slug']; $icon = $catIcons[$slug] ?? $catIcons['all']; ?>
<button class="mp-cat-tile" data-slug="<?php echo htmlspecialchars($slug); ?>" onclick="filterCat('<?php echo htmlspecialchars($slug); ?>', this)" type="button"><?php echo $icon; ?><span><?php echo htmlspecialchars($cat['name']); ?></span></button>
<?php endforeach; ?>
</div>
<div class="mp-prod-grid" id="productContainer"></div>
</section>
<section class="mp-app-card">
<div class="mp-card-head">
<h2 style="margin:0; font-size:16px;">Metode Pembayaran &amp; Ongkir</h2>
<span style="font-size:12px; font-weight:700; color:#f67938;">Tarif/kg: Rp <?= number_format($shipRateIdr, 0, ',', '.') ?></span>
</div>
<div style="font-size:11px;font-weight:700;opacity:0.7;margin-top:8px;">Dompet Digital Indonesia &amp; Barcode</div>
<div class="pay-opt-row">
<button type="button" class="pay-opt-btn active" data-method="QRIS" onclick="setPaymentMethod('QRIS')">QRIS (Barcode)</button>
<button type="button" class="pay-opt-btn" data-method="DANA" onclick="setPaymentMethod('DANA')">DANA</button>
<button type="button" class="pay-opt-btn" data-method="OVO" onclick="setPaymentMethod('OVO')">OVO</button>
<button type="button" class="pay-opt-btn" data-method="GOPAY" onclick="setPaymentMethod('GOPAY')">GoPay</button>
<button type="button" class="pay-opt-btn" data-method="SHOPEEPAY" onclick="setPaymentMethod('SHOPEEPAY')">ShopeePay</button>
<button type="button" class="pay-opt-btn" data-method="LINKAJA" onclick="setPaymentMethod('LINKAJA')">LinkAja</button>
</div>
<div style="font-size:11px;font-weight:700;opacity:0.7;margin-top:8px;">Internasional &amp; Tunai</div>
<div class="pay-opt-row">
<button type="button" class="pay-opt-btn" data-method="PAYPAL_USD" onclick="setPaymentMethod('PAYPAL_USD')">PayPal (USD)</button>
<?php if ($codEnabled): ?>
<button type="button" id="payCodBtn" class="pay-opt-btn" data-method="COD" onclick="setPaymentMethod('COD')" style="display:none;">COD (Bayar di Tempat)</button>
<?php endif; ?>
</div>
<div style="margin-top:10px; font-size:13px; line-height:1.8;">
<div style="display:flex; justify-content:space-between;"><span>Produk:</span><strong id="sumProd">-</strong></div>
<div style="display:flex; justify-content:space-between;"><span>Tipe:</span><strong id="sumType">Digital</strong></div>
<div style="display:flex; justify-content:space-between;"><span>Tujuan:</span><strong id="sumTarget">-</strong></div>
<div style="display:flex; justify-content:space-between;"><span>Ongkir:</span><strong id="sumShip">Gratis / Digital</strong></div>
<div style="display:flex; justify-content:space-between;"><span>Metode:</span><strong id="sumMethod">QRIS (Barcode)</strong></div>
<div style="display:flex; justify-content:space-between; font-size:15px; border-top:1px dashed #d4d4d8; padding-top:6px; margin-top:4px;"><span>Total Bayar:</span><strong id="sumTotal">Rp 0</strong></div>
</div>
</section>
<?php include __DIR__ . '/blog/widget_home.php'; ?>
<?php break; } ?>
</main>
<?php if ($rpage === 'home'): ?>
<div class="mp-bottom-dock" id="checkoutSection">
<button class="mp-dock-btn" id="btnSubmit" onclick="submitOrder()" type="button">
<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M11 21h-1l1-7H7.5c-.58 0-.57-.32-.38-.66.19-.34.05-.08.07-.12C8.48 10.94 10.42 7.54 13 3h1l-1 7h3.5c.49 0 .56.33.47.51l-.07.15C12.96 17.55 11 21 11 21z"/></svg>
<span>CHECKOUT SEKARANG</span>
</button>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
<script>
window.STORE_CFG = {
shipRateIdr: <?= (int)$shipRateIdr ?>,
shipRateUsd: <?= json_encode((float)$shipRateUsd) ?>,
codEnabled: <?= $codEnabled ? 'true' : 'false' ?>
};
const CATEGORIES = <?php echo json_encode($categories, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
const CATALOG = <?php echo json_encode($products, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
let currentCategory = 'all';
let searchKeyword = '';
let selectedProduct = CATALOG[0] || null;
let selectedPayment = 'QRIS';
</script>
<script src="assets/app.js?v=20261220-cms5"></script>
</body>
</html>
