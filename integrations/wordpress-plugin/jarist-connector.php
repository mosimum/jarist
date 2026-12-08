<?php
/**
 * Plugin Name: Jarist Connector
 * Description: Secure connector between Jarist and your WordPress site for SEO fixes and content publishing.
 * Version: 1.0.0
 * Author: Jarist
 * Requires at least: 6.4
 * Requires PHP: 8.1
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Jarist_Connector
{
    private const OPTION_KEY = 'jarist_connector_secret';
    private const OPTION_SITE_KEY = 'jarist_connector_site_key';

    public static function boot(): void
    {
        add_action('rest_api_init', [self::class, 'routes']);
        add_action('admin_menu', [self::class, 'menu']);
    }

    public static function activate(): void
    {
        if (! get_option(self::OPTION_KEY)) {
            update_option(self::OPTION_KEY, wp_generate_password(48, false, false));
        }
        if (! get_option(self::OPTION_SITE_KEY)) {
            update_option(self::OPTION_SITE_KEY, wp_generate_uuid4());
        }
    }

    public static function routes(): void
    {
        register_rest_route('jarist/v1', '/ping', [
            'methods' => 'GET',
            'callback' => [self::class, 'ping'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('jarist/v1', '/update', [
            'methods' => 'POST',
            'callback' => [self::class, 'update'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('jarist/v1', '/products', [
            'methods' => 'POST',
            'callback' => [self::class, 'products'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('jarist/v1', '/indexnow-key', [
            'methods' => 'GET',
            'callback' => [self::class, 'indexNowKey'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('jarist/v1', '/backup', [
            'methods' => 'POST',
            'callback' => [self::class, 'backup'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('jarist/v1', '/updates', [
            'methods' => 'POST',
            'callback' => [self::class, 'updates'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('jarist/v1', '/page', [
            'methods' => 'POST',
            'callback' => [self::class, 'page'],
            'permission_callback' => '__return_true',
        ]);
    }

    public static function ping(): WP_REST_Response
    {
        return new WP_REST_Response([
            'ok' => true,
            'plugin' => 'jarist-connector',
            'version' => '1.0.0',
            'site' => home_url(),
            'woocommerce' => class_exists('WooCommerce'),
            'site_key' => get_option(self::OPTION_SITE_KEY),
        ], 200);
    }

    public static function update(WP_REST_Request $request): WP_REST_Response
    {
        $raw = $request->get_body();

        if (! self::verify($raw, (string) $request->get_header('x-jarist-signature'))) {
            return new WP_REST_Response(['ok' => false, 'error' => 'invalid_signature'], 401);
        }

        $payload = json_decode($raw, true);

        if (! is_array($payload) || empty($payload['url'])) {
            return new WP_REST_Response(['ok' => false, 'error' => 'invalid_payload'], 422);
        }

        $url = esc_url_raw((string) $payload['url']);
        $postId = url_to_postid($url);

        if (! $postId) {
            return new WP_REST_Response(['ok' => false, 'error' => 'post_not_found'], 404);
        }

        $fields = is_array($payload['fields'] ?? null) ? $payload['fields'] : [];
        $before = [];

        if (isset($fields['title'])) {
            $before['title'] = get_the_title($postId);
            wp_update_post(['ID' => $postId, 'post_title' => sanitize_text_field((string) $fields['title'])]);
        }

        if (isset($fields['meta_title'])) {
            $value = sanitize_text_field((string) $fields['meta_title']);
            $before['meta_title'] = self::readFirstMeta($postId, ['rank_math_title', '_yoast_wpseo_title', '_aioseo_title']);
            self::writeMeta($postId, ['rank_math_title', '_yoast_wpseo_title', '_aioseo_title'], $value);
        }

        if (isset($fields['meta_description'])) {
            $value = sanitize_text_field((string) $fields['meta_description']);
            $before['meta_description'] = self::readFirstMeta($postId, ['rank_math_description', '_yoast_wpseo_metadesc', '_aioseo_description']);
            self::writeMeta($postId, ['rank_math_description', '_yoast_wpseo_metadesc', '_aioseo_description'], $value);
        }

        if (isset($fields['canonical'])) {
            $value = esc_url_raw((string) $fields['canonical']);
            $before['canonical'] = self::readFirstMeta($postId, ['rank_math_canonical_url', '_yoast_wpseo_canonical']);
            self::writeMeta($postId, ['rank_math_canonical_url', '_yoast_wpseo_canonical'], $value);
        }

        if (isset($fields['robots'])) {
            $value = sanitize_text_field((string) $fields['robots']);
            $before['robots'] = self::readFirstMeta($postId, ['rank_math_robots', '_yoast_wpseo_meta-robots-noindex']);
            $noindex = str_contains($value, 'noindex') ? '1' : '0';
            update_post_meta($postId, 'rank_math_robots', $noindex === '1' ? ['noindex'] : ['index']);
            update_post_meta($postId, '_yoast_wpseo_meta-robots-noindex', $noindex);
        }

        if (isset($fields['images_alt'])) {
            $before['images_alt'] = 'updated';
            self::updateImageAlts($postId, sanitize_text_field((string) $fields['images_alt']));
        }

        if (isset($fields['h1'])) {
            $before['h1'] = 'replaced';
            self::replaceFirstH1($postId, sanitize_text_field((string) $fields['h1']));
        }

        return new WP_REST_Response([
            'ok' => true,
            'post_id' => $postId,
            'before' => $before,
            'applied' => array_keys($fields),
        ], 200);
    }

    public static function updates(WP_REST_Request $request): WP_REST_Response
    {
        $raw = $request->get_body();

        if (! self::verify($raw, (string) $request->get_header('x-jarist-signature'))) {
            return new WP_REST_Response(['ok' => false, 'error' => 'invalid_signature'], 401);
        }

        require_once ABSPATH.'wp-admin/includes/update.php';
        require_once ABSPATH.'wp-admin/includes/plugin.php';

        $pluginUpdates = get_plugin_updates();
        $themeUpdates = get_theme_updates();
        $coreUpdates = get_core_updates();

        $plugins = [];
        foreach (get_plugins() as $file => $plugin) {
            $plugins[] = [
                'file' => $file,
                'name' => $plugin['Name'] ?? $file,
                'version' => $plugin['Version'] ?? null,
                'update_available' => isset($pluginUpdates[$file]),
                'new_version' => $pluginUpdates[$file]->update->new_version ?? null,
            ];
        }

        return new WP_REST_Response([
            'ok' => true,
            'core_version' => get_bloginfo('version'),
            'core_update_available' => ! empty($coreUpdates) && ($coreUpdates[0]->response ?? '') === 'upgrade',
            'core_new_version' => $coreUpdates[0]->current ?? null,
            'plugins' => $plugins,
            'plugin_updates' => count($pluginUpdates),
            'theme_updates' => count($themeUpdates),
            'php_version' => PHP_VERSION,
        ], 200);
    }

    public static function page(WP_REST_Request $request): WP_REST_Response
    {
        $raw = $request->get_body();

        if (! self::verify($raw, (string) $request->get_header('x-jarist-signature'))) {
            return new WP_REST_Response(['ok' => false, 'error' => 'invalid_signature'], 401);
        }

        $payload = json_decode($raw, true);
        $title = sanitize_text_field((string) ($payload['title'] ?? ''));
        $slug = sanitize_title((string) ($payload['slug'] ?? ''));
        $content = wp_kses_post((string) ($payload['content'] ?? ''));
        $status = in_array(($payload['status'] ?? 'draft'), ['draft', 'publish', 'private'], true) ? $payload['status'] : 'draft';

        if ($title === '' || $slug === '') {
            return new WP_REST_Response(['ok' => false, 'error' => 'title_or_slug_missing'], 422);
        }

        $existing = get_page_by_path($slug, OBJECT, 'page');

        $postData = [
            'post_title' => $title,
            'post_name' => $slug,
            'post_content' => $content,
            'post_status' => $status,
            'post_type' => 'page',
        ];

        if ($existing) {
            $postData['ID'] = $existing->ID;
            $postId = wp_update_post($postData, true);
        } else {
            $postId = wp_insert_post($postData, true);
        }

        if (is_wp_error($postId)) {
            return new WP_REST_Response(['ok' => false, 'error' => $postId->get_error_message()], 500);
        }

        return new WP_REST_Response([
            'ok' => true,
            'id' => $postId,
            'url' => get_permalink($postId),
            'status' => get_post_status($postId),
        ], 200);
    }

    private static function verify(string $raw, string $signature): bool
    {
        $secret = (string) get_option(self::OPTION_KEY);

        return $secret !== '' && $signature !== '' && hash_equals(hash_hmac('sha256', $raw, $secret), $signature);
    }

    public static function products(WP_REST_Request $request): WP_REST_Response
    {
        $raw = $request->get_body();

        if (! self::verify($raw, (string) $request->get_header('x-jarist-signature'))) {
            return new WP_REST_Response(['ok' => false, 'error' => 'invalid_signature'], 401);
        }

        if (! function_exists('wc_get_products')) {
            return new WP_REST_Response(['ok' => false, 'error' => 'woocommerce_inactive'], 422);
        }

        $products = wc_get_products(['limit' => 200, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC']);
        $rows = [];

        foreach ($products as $product) {
            $imageId = $product->get_image_id();
            $metaTitle = self::readFirstMeta($product->get_id(), ['rank_math_title', '_yoast_wpseo_title', '_aioseo_title']);
            $metaDescription = self::readFirstMeta($product->get_id(), ['rank_math_description', '_yoast_wpseo_metadesc', '_aioseo_description']);

            $rows[] = [
                'id' => (string) $product->get_id(),
                'name' => $product->get_name(),
                'url' => get_permalink($product->get_id()),
                'sku' => $product->get_sku(),
                'short_description' => wp_strip_all_tags($product->get_short_description()),
                'description_length' => mb_strlen(wp_strip_all_tags($product->get_description())),
                'meta_title' => $metaTitle,
                'meta_description' => $metaDescription,
                'image_id' => $imageId ?: null,
                'image_url' => $imageId ? wp_get_attachment_image_url($imageId, 'full') : null,
                'image_alt' => $imageId ? (string) get_post_meta($imageId, '_wp_attachment_image_alt', true) : '',
                'images_count' => count($product->get_gallery_image_ids()) + ($imageId ? 1 : 0),
            ];
        }

        return new WP_REST_Response(['ok' => true, 'products' => $rows, 'count' => count($rows)], 200);
    }

    public static function indexNowKey(): WP_REST_Response
    {
        $key = (string) get_option('jarist_indexnow_key');

        if ($key === '') {
            $key = strtolower(wp_generate_password(32, false, false));
            update_option('jarist_indexnow_key', $key);
        }

        return new WP_REST_Response($key, 200, ['Content-Type' => 'text/plain']);
    }

    public static function backup(WP_REST_Request $request): WP_REST_Response
    {
        $raw = $request->get_body();

        if (! self::verify($raw, (string) $request->get_header('x-jarist-signature'))) {
            return new WP_REST_Response(['ok' => false, 'error' => 'invalid_signature'], 401);
        }

        global $wpdb;

        $tables = $wpdb->get_col('SHOW TABLES');
        $sql = "-- Jarist backup\n-- generated ".gmdate('c')."\n\nSET NAMES utf8mb4;\n\n";

        foreach ($tables as $table) {
            $create = $wpdb->get_row('SHOW CREATE TABLE `'.$table.'`', ARRAY_N);
            if (! $create) {
                continue;
            }
            $sql .= "DROP TABLE IF EXISTS `{$table}`;\n".$create[1].";\n\n";

            $offset = 0;
            $chunk = 500;
            do {
                $rows = $wpdb->get_results('SELECT * FROM `'.$table.'` LIMIT '.$offset.','.$chunk, ARRAY_A);
                foreach ($rows as $row) {
                    $values = array_map(function ($value) use ($wpdb) {
                        if ($value === null) {
                            return 'NULL';
                        }
                        return "'".$wpdb->_real_escape((string) $value)."'";
                    }, array_values($row));
                    $sql .= 'INSERT INTO `'.$table.'` VALUES ('.implode(',', $values).");\n";
                }
                $offset += $chunk;
            } while (count($rows) === $chunk);
            $sql .= "\n";
        }

        $upload = wp_upload_dir();
        $dir = trailingslashit($upload['basedir']).'jarist-backups';
        if (! wp_mkdir_p($dir)) {
            return new WP_REST_Response(['ok' => false, 'error' => 'backup_dir_failed'], 500);
        }

        $file = $dir.'/db-'.gmdate('Ymd-His').'.sql.gz';
        $gz = gzopen($file, 'wb9');
        gzwrite($gz, $sql);
        gzclose($gz);

        $url = trailingslashit($upload['baseurl']).'jarist-backups/'.basename($file);

        return new WP_REST_Response([
            'ok' => true,
            'file' => basename($file),
            'url' => $url,
            'size' => filesize($file),
            'sha256' => hash_file('sha256', $file),
            'created_at' => gmdate('c'),
            'engine' => 'wpdb-sql',
        ], 200);
    }

    private static function readFirstMeta(int $postId, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = get_post_meta($postId, $key, true);
            if ($value !== '' && $value !== false) {
                return is_array($value) ? implode(',', $value) : (string) $value;
            }
        }

        return null;
    }

    private static function writeMeta(int $postId, array $keys, string $value): void
    {
        foreach ($keys as $key) {
            update_post_meta($postId, $key, $value);
        }
    }

    private static function updateImageAlts(int $postId, string $alt): void
    {
        $content = (string) get_post_field('post_content', $postId);

        $content = preg_replace_callback('/<img\b[^>]*>/i', function ($match) use ($alt) {
            $tag = $match[0];
            if (preg_match('/alt\s*=\s*(["\'])(.*?)\1/i', $tag, $altMatch) && trim($altMatch[2]) !== '') {
                return $tag;
            }

            if (preg_match('/alt\s*=\s*(["\'])(.*?)\1/i', $tag)) {
                return preg_replace('/alt\s*=\s*(["\'])(.*?)\1/i', 'alt="'.esc_attr($alt).'"', $tag, 1);
            }

            return preg_replace('/<img\b/i', '<img alt="'.esc_attr($alt).'"', $tag, 1);
        }, $content);

        wp_update_post(['ID' => $postId, 'post_content' => $content]);
    }

    private static function replaceFirstH1(int $postId, string $heading): void
    {
        $content = (string) get_post_field('post_content', $postId);

        if (preg_match('/<h1\b[^>]*>.*?<\/h1>/is', $content)) {
            $content = preg_replace('/<h1\b[^>]*>.*?<\/h1>/is', '<h1>'.esc_html($heading).'</h1>', $content, 1);
        } else {
            $content = '<h1>'.esc_html($heading).'</h1>'."\n".$content;
        }

        wp_update_post(['ID' => $postId, 'post_content' => $content]);
    }

    public static function menu(): void
    {
        add_options_page('Jarist Connector', 'Jarist Connector', 'manage_options', 'jarist-connector', [self::class, 'settingsPage']);
    }

    public static function settingsPage(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }

        if (isset($_POST['jarist_save_secret']) && check_admin_referer('jarist_save_secret')) {
            update_option(self::OPTION_KEY, sanitize_text_field(wp_unslash($_POST['jarist_secret'] ?? '')));
            echo '<div class="notice notice-success"><p>کلید ذخیره شد.</p></div>';
        }

        $secret = esc_attr((string) get_option(self::OPTION_KEY));
        $siteKey = esc_html((string) get_option(self::OPTION_SITE_KEY));
        ?>
        <div class="wrap">
            <h1>Jarist Connector</h1>
            <p>این افزونه تغییرهای تأییدشدهٔ جاریست را روی سایت اعمال می‌کند. کلید را از پنل جاریست (تنظیمات سایت → کلید اتصال) بگیرید.</p>
            <p><strong>Site Key:</strong> <code><?php echo $siteKey; ?></code></p>
            <form method="post">
                <?php wp_nonce_field('jarist_save_secret'); ?>
                <table class="form-table">
                    <tr>
                        <th><label for="jarist_secret">Connector Secret</label></th>
                        <td><input type="text" dir="ltr" class="regular-text" id="jarist_secret" name="jarist_secret" value="<?php echo $secret; ?>"></td>
                    </tr>
                </table>
                <p><button class="button button-primary" name="jarist_save_secret" value="1">ذخیره</button></p>
            </form>
            <p>Endpoint: <code><?php echo esc_html(home_url('/wp-json/jarist/v1/update')); ?></code></p>
        </div>
        <?php
    }
}

register_activation_hook(__FILE__, [Jarist_Connector::class, 'activate']);
Jarist_Connector::boot();
