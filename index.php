<?php
/* LOGS ERREUR */
function custom_error_handler($errno, $errstr, $errfile, $errline) { $error_message = "[" . date("Y-m-d H:i:s") . "] "; $error_message .= "Erreur : [$errno] $errstr - Fichier : $errfile - Ligne : $errline\n"; $log_file = __DIR__ . '/error_log.txt'; error_log($error_message, 3, $log_file); if (ini_get("display_errors")) { echo $error_message; } return false; } set_error_handler("custom_error_handler"); register_shutdown_function(function () { $error = error_get_last(); if ($error !== null && ($error['type'] === E_ERROR || $error['type'] === E_PARSE)) { custom_error_handler($error['type'], $error['message'], $error['file'], $error['line']); } }); error_reporting(E_ALL);
/* SLUG FONCTION */
function slugify(String $string){ $string = trim($string); $string = iconv( 'UTF-8', 'ASCII//TRANSLIT', $string ); $string = strtolower($string); $string = preg_replace( '/[^a-z0-9]+/', '-', $string ); $string = trim($string, '-'); return $string; }
/* FIXED CONTENT */
function fixedContent(String $name) { global $data, $lang; $component = explode('_', $name)[0]; if( empty ( $data['fixedContent'][$name . "_" . $lang] ) ) { return; } require_once "Components/".$component."/index.php"; $function = 'render' . $component; $function( $data['fixedContent'][$name . "_" . $lang] ); }
/* SWitCH data.json - API WORDPRESS */
define('WP_API', false);
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
if (true === WP_API) {
    $jsonFile = $protocol . '://' . $host . '/perso/Severin/wordpress/wp-json/severin/v1/severin';
    $response = file_get_contents($jsonFile);
    if ($response === false) : http_response_code(500); exit('API Severin inaccessible'); endif;
} else {
    $jsonFile = 'admin/data.json';
    $response = file_get_contents($jsonFile);
    if ($response === false) {
        http_response_code(500);
        exit('Fichier admin/data.json inaccessible');
    }
}
/* READ DATA JSON */
$data = json_decode($response, true);
if (!is_array($data)) : http_response_code(500); exit('invalid response Severin'); endif;
$config = $data['config'];
$locale = $data['locale'];
$meta = $data['meta'];
/* ROUTING */
$requested = $_GET['lang'] ?? '';
$hasLang = in_array($requested, $locale['languages'], true);
$lang = $hasLang ? $requested : $locale['langDefault'];
$slug = $_GET['page'] ?? '';
$slug = is_string($slug) ? trim($slug, '/') : '';
if (in_array($slug, ['robots.txt', 'sitemap.xml'], true)) {
    $route = $slug;
} elseif ($slug === '' || $slug === 'index.php') {
    $home = $lang === $locale['langDefault'] ? $config['defaultPage'] : ($config['homePages'][$lang] ?? null);
    $route = ($requested === '' || $hasLang) ? $home : null;
} else {
    $route = $hasLang ? $lang . '/' . $slug : null;
}
$page = $route !== null ? ($data['routes'][$route] ?? null) : null;
if (!$page || $slug === '404') {
    http_response_code(404);
    $page = $data['routes'][$lang . '/404'] ?? $data['routes'][$locale['langDefault'] . '/404'] ?? null;
}
/* ARTICLE DE BLOG */
if (isset($_GET['id']) && http_response_code() !== 404) {
    $post = null;
    foreach ($page['components'] as $component) {
        if ($component['component'] !== 'Blog') continue;
        foreach ($component['data']['items'] as $item) {
            if ((string) $item['id'] === $_GET['id']) $post = $item;
        }
    }
    if ($post) {
        $page['seo']['title'] = $post['title'];
        $page['seo']['description'] = strip_tags($post['description'] ?? '');
        $page['seo']['canonical'] = $route . '/' . $post['id'] . '/' . slugify($post['title']);
    } else {
        http_response_code(404);
        $page = $data['routes'][$lang . '/404'] ?? $data['routes'][$locale['langDefault'] . '/404'] ?? null;
    }
}
/* SEO */
$siteUrl  = ($_SERVER['SERVER_NAME'] !== 'localhost') ? htmlspecialchars($config['siteUrlOnline']) : htmlspecialchars($config['siteUrl']);
$titleSeo = htmlspecialchars($meta['siteName']) . ' - ' . htmlspecialchars($page['seo']['title'] ?? '');
$canonical = !empty($page['seo']['canonical']) ? $siteUrl . $page['seo']['canonical'] : $siteUrl . $route;
/* ROBOTS.TXT */
if ($route === 'robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    $disallow = !empty($page['hideFolder']) ? $page['hideFolder'] : '';
    echo implode("\n", [
        "User-agent: *",
        "Disallow: $disallow",
        "",
        "Sitemap: {$siteUrl}sitemap.xml",
    ]);
    exit;
}
/* SITEMAP.XML */
if ($route === 'sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    $lastmod = date('Y-m-d', filemtime('admin/data.json'));
    $items = '';
    foreach ($data['routes'] as $slug => $routeData) {
        if (in_array($slug, ['robots.txt', 'sitemap.xml'], true) || str_ends_with($slug, '/404') || ($routeData['seo']['sitemap'] ?? true) === false) continue;
        $priority = $routeData['seo']['priority'] ?? 0.5;
        $items .= "  <url>\n";
        $items .= "    <loc>" . $siteUrl . htmlspecialchars($slug) . "</loc>\n";
        $items .= "    <lastmod>{$lastmod}</lastmod>\n";
        $items .= "    <priority>{$priority}</priority>\n";
        $items .= "  </url>\n";
    }
    echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    echo $items;
    echo "</urlset>";
    exit;
}
/* ASSETS */
$assets = [ 'scripts' => [], 'styles' => [] ];
foreach ($page['components'] as $component) {
    $dependenciesPath = __DIR__ . '/Components/' . $component['component'] . '/dependencies.php';
    if (!file_exists($dependenciesPath)) {
        continue;
    }
    $dependencies = require $dependenciesPath;
    $assets['scripts'] = array_merge($assets['scripts'], $dependencies['scripts'] ?? []);
    $assets['styles'] = array_merge($assets['styles'], $dependencies['styles'] ?? []);
}
$assets['scripts'] = array_unique($assets['scripts']);
$assets['styles'] = array_unique($assets['styles']);
?>
<!DOCTYPE html>
<html lang="<?= $locale['langCode'][$lang] ?? $lang ?>">
<head>
    <?php
    $description = htmlspecialchars(($page['seo']['description'] ?? '') ?: $meta['description']);
    $image = ($page['seo']['siteImageShare'] ?? '') ?: $meta['siteImageShare'];
    if (!preg_match('#^https?://#', $image)) $image = $siteUrl . ltrim($image, '/');
    $image = htmlspecialchars($image);
    $ogLocale = str_replace('-', '_', $locale['langCode'][$lang] ?? $lang);
    ?>
    <meta charset="<?= $meta['charset'] ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titleSeo ?></title>
    <meta name="description" content="<?= $description; ?>">
    <meta name="author" content="<?= htmlspecialchars($meta['author']) ?>">
    <base href="<?= $siteUrl ?>">
    <!-- Open Graph -->
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="<?= $titleSeo ?>">
    <meta property="og:title" content="<?= $titleSeo ?>">
    <meta property="og:description" content="<?= $description ?>">
    <meta property="og:image" content="<?= $image ?>">
    <meta property="og:url" content="<?= htmlspecialchars($canonical) ?>">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="<?= htmlspecialchars($ogLocale) ?>">
    <meta name="twitter:title" content="<?= $titleSeo ?>">
    <meta name="twitter:description" content="<?= $description ?>">
    <meta name="twitter:image" content="<?= $image ?>">
    <meta name="twitter:url" content="<?= htmlspecialchars($canonical) ?>">
    <link rel="canonical" href="<?= htmlspecialchars($canonical) ?>">
    <!-- favicons | generate by https://realfavicongenerator.net/  -->
    <link rel="icon" type="image/png" href="assets/images/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="assets/images/favicon.svg" />
    <link rel="shortcut icon" href="assets/images/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="assets/images/apple-touch-icon.png" />
    <link rel="manifest" href="assets/images/site.webmanifest" />
    <link rel="icon" href="assets/images/favicon.ico">
    <!-- Styles -->
    <?php foreach ($assets['styles'] as $style) : ?>
    <link rel="stylesheet" href="<?= $style ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime('assets/style.css') ?>">
    <!-- theme -->
    <style>
:root {
<?php foreach ($config['theme'] as $key => $value) : ?>
    --<?= $key ?>: <?= htmlspecialchars($value) ?>;
<?php endforeach; ?>
}
</style>
</head>
<body data-baseurl="<?= $siteUrl ?? "" ?>" class="severin" data-lang="<?= htmlspecialchars($lang) ?>" data-route="<?= htmlspecialchars($route ?? ''); ?>">
    <?php fixedContent("Menu") ?>
    <main>
        <?php
        foreach ($page['components'] as $section) {
            $componentName = $section['component'];
            $componentPath = "Components/$componentName/index.php";
            if (file_exists($componentPath)) {
                require_once $componentPath;
                $function = 'render' . $componentName;
                if (is_callable($function)) {
                    $function($section['data']);
                }
            }
        }
        ?>
    </main>
    <aside>
        <?php fixedContent("Newsletter"); ?>
    </aside>
    <?php fixedContent("Footer"); ?>
    <?php foreach ($assets['scripts'] as $script) : ?>
    <script src="<?= $script ?>"></script>
    <?php endforeach; ?>
    <script type="module" src="assets/app.js?v=<?= filemtime('assets/app.js') ?>"></script>
</body>

</html>