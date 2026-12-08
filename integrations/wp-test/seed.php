<?php
// Seed a WordPress site with deliberate SEO issues for Jarist tests.

$pages = [
    [
        'title' => 'SEO Test',
        'slug' => 'seo-test',
        'content' => '<h1>خرید چای ساز</h1><p>این صفحه برای تست جاریست ساخته شده است. محتوای کوتاه و بدون لینک داخلی.</p><img src="http://127.0.0.1:9400/wp-content/themes/twentytwentyfive/assets/images/404.png"><p><a href="http://127.0.0.1:9400/broken-link">لینک شکسته</a></p>',
    ],
    [
        'title' => 'راهنمای خرید لوازم خانگی برای خانه‌های کوچک و آپارتمان‌های امروزی',
        'slug' => 'buying-guide',
        'content' => '<h1>راهنمای خرید</h1><h1>عنوان دوم</h1><p>' . str_repeat('متن تست برای بررسی طول محتوا و ساختار صفحه. ', 60) . '</p><p><a href="http://127.0.0.1:9400/seo-test">لینک داخلی</a></p>',
    ],
    [
        'title' => 'درباره ما',
        'slug' => 'about',
        'content' => '<h1>درباره ما</h1><p>یک صفحهٔ معمولی برای تست خزش و لینک داخلی. <a href="http://127.0.0.1:9400/seo-test">صفحه تست</a></p>',
    ],
    [
        'title' => 'تماس',
        'slug' => 'contact',
        'content' => '<h1>تماس</h1><p>برای تست نقشهٔ سایت و خزش.</p>',
    ],
];

foreach ($pages as $page) {
    if (get_page_by_path($page['slug'])) {
        continue;
    }
    wp_insert_post([
        'post_title' => $page['title'],
        'post_name' => $page['slug'],
        'post_content' => $page['content'],
        'post_status' => 'publish',
        'post_type' => 'page',
    ]);
}

if (! get_page_by_path('seo-test')) {
    echo "failed\n";
    exit(1);
}

echo "seeded " . count($pages) . " pages\n";
