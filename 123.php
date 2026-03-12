<?php
/**
 * Plugin Name: WooCommerce 再行銷 - 自動化追蹤與主動出擊
 * Description: 自動化追蹤郵件、主動出擊行銷、郵件模板管理
 * Version: 6.3
 * Author: Your Name
 */

if (!defined('ABSPATH')) exit;

// ===== 1. 建立資料表 =====
if (!function_exists('remarketing_automation_create_tables')) {
function remarketing_automation_create_tables() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();

    $table_email_log = $wpdb->prefix . 'remarketing_email_log';
    $sql_email_log = "CREATE TABLE IF NOT EXISTS $table_email_log (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        email varchar(255) NOT NULL,
        campaign_type varchar(50) NOT NULL,
        campaign_id varchar(100) DEFAULT NULL,
        subject varchar(255) NOT NULL,
        sent_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY email (email),
        KEY campaign_type (campaign_type),
        KEY campaign_id (campaign_id)
    ) $charset_collate;";

    $table_automation = $wpdb->prefix . 'remarketing_automation';
    $sql_automation = "CREATE TABLE IF NOT EXISTS $table_automation (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        enabled tinyint(1) DEFAULT 0,
        date_start date NOT NULL,
        date_end date NOT NULL,
        category_id varchar(20) DEFAULT NULL,
        product_ids text DEFAULT NULL,
        day1_enabled tinyint(1) DEFAULT 0,
        day1_email varchar(100) DEFAULT NULL,
        day3_enabled tinyint(1) DEFAULT 0,
        day3_email varchar(100) DEFAULT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    $table_scheduled = $wpdb->prefix . 'remarketing_scheduled';
    $sql_scheduled = "CREATE TABLE IF NOT EXISTS $table_scheduled (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        status varchar(20) DEFAULT 'pending',
        scheduled_at datetime NOT NULL,
        sent_at datetime DEFAULT NULL,
        date_start date NOT NULL,
        date_end date NOT NULL,
        category_id varchar(20) DEFAULT NULL,
        product_ids text DEFAULT NULL,
        template_id varchar(100) DEFAULT NULL,
        from_name varchar(255) DEFAULT NULL,
        subject varchar(255) DEFAULT NULL,
        content longtext DEFAULT NULL,
        sent_count int(11) DEFAULT 0,
        created_by bigint(20) DEFAULT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        note text DEFAULT NULL,
        PRIMARY KEY  (id),
        KEY status (status),
        KEY scheduled_at (scheduled_at)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql_email_log);
    dbDelta($sql_automation);
    dbDelta($sql_scheduled);
}
}
add_action('after_setup_theme', 'remarketing_automation_create_tables');

// ===== 2. 輔助函數 =====
if (!function_exists('log_email_sent')) {
function log_email_sent($email, $campaign_type, $subject, $campaign_id = null) {
    global $wpdb;
    $wpdb->insert(
        $wpdb->prefix . 'remarketing_email_log',
        array(
            'email'         => $email,
            'campaign_type' => $campaign_type,
            'campaign_id'   => $campaign_id,
            'subject'       => $subject,
            'sent_at'       => current_time('mysql')
        )
    );
}
}

if (!function_exists('log_scheduled_action')) {
function log_scheduled_action($message, $scheduled_id = null) {
    $logs   = get_option('remarketing_scheduled_logs', array());
    $logs[] = array(
        'time'         => current_time('mysql'),
        'user'         => wp_get_current_user()->user_login ?: 'system',
        'message'      => $message,
        'scheduled_id' => $scheduled_id
    );
    if (count($logs) > 200) {
        $logs = array_slice($logs, -200);
    }
    update_option('remarketing_scheduled_logs', $logs);
}
}

if (!function_exists('get_products_by_category')) {
function get_products_by_category($category_id) {
    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'orderby'        => 'title',
        'order'          => 'ASC'
    );
    if (!empty($category_id) && $category_id !== 'all') {
        $args['tax_query'] = array(array(
            'taxonomy' => 'product_cat',
            'field'    => 'term_id',
            'terms'    => intval($category_id)
        ));
    }
    return get_posts($args);
}
}

if (!function_exists('get_campaign_customer_list')) {
function get_campaign_customer_list($date_start, $date_end, $category, $product_ids = array()) {
    // ✅ 只抓「處理中」與「已完成」的訂單
    $order_ids = wc_get_orders(array(
        'limit'        => -1,
        'date_created' => $date_start . '...' . $date_end,
        'status'       => array('wc-processing', 'wc-completed'),
        'return'       => 'ids',
        'type'         => 'shop_order',
    ));

    if (empty($order_ids)) return array();

    $customers = array();
    foreach ($order_ids as $order_id) {
        $order = wc_get_order($order_id);
        if (!$order || $order->get_type() !== 'shop_order') continue;

        $customer_email = $order->get_billing_email();
        if (empty($customer_email) || isset($customers[$customer_email])) continue;

        $has_match = false;
        foreach ($order->get_items() as $item) {
            $product_id = $item->get_product_id();
            if (!empty($product_ids)) {
                if (in_array($product_id, array_map('intval', $product_ids))) {
                    $has_match = true; break;
                }
            } elseif ($category === 'all') {
                $has_match = true; break;
            }以下是完整程式碼，訂單狀態篩選為「處理中」或「完成」：

```php
<?php
/**
 * Plugin Name: WooCommerce 再行銷 - 自動化追蹤與主動出擊
 * Description: 自動化追蹤郵件、主動出擊行銷、郵件模板管理
 * Version: 6.3
 * Author: Your Name
 */

if (!defined('ABSPATH')) exit;

// ===== 1. 建立資料表 =====
if (!function_exists('remarketing_automation_create_tables')) {
function remarketing_automation_create_tables() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();

    $table_email_log = $wpdb->prefix . 'remarketing_email_log';
    $sql_email_log = "CREATE TABLE IF NOT EXISTS $table_email_log (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        email varchar(255) NOT NULL,
        campaign_type varchar(50) NOT NULL,
        campaign_id varchar(100) DEFAULT NULL,
        subject varchar(255) NOT NULL,
        sent_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY email (email),
        KEY campaign_type (campaign_type),
        KEY campaign_id (campaign_id)
    ) $charset_collate;";

    $table_automation = $wpdb->prefix . 'remarketing_automation';
    $sql_automation = "CREATE TABLE IF NOT EXISTS $table_automation (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        enabled tinyint(1) DEFAULT 0,
        date_start date NOT NULL,
        date_end date NOT NULL,
        category_id varchar(20) DEFAULT NULL,
        product_ids text DEFAULT NULL,
        day1_enabled tinyint(1) DEFAULT 0,
        day1_email varchar(100) DEFAULT NULL,
        day3_enabled tinyint(1) DEFAULT 0,
        day3_email varchar(100) DEFAULT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    $table_scheduled = $wpdb->prefix . 'remarketing_scheduled';
    $sql_scheduled = "CREATE TABLE IF NOT EXISTS $table_scheduled (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        status varchar(20) DEFAULT 'pending',
        scheduled_at datetime NOT NULL,
        sent_at datetime DEFAULT NULL,
        date_start date NOT NULL,
        date_end date NOT NULL,
        category_id varchar(20) DEFAULT NULL,
        product_ids text DEFAULT NULL,
        template_id varchar(100) DEFAULT NULL,
        from_name varchar(255) DEFAULT NULL,
        subject varchar(255) DEFAULT NULL,
        content longtext DEFAULT NULL,
        sent_count int(11) DEFAULT 0,
        created_by bigint(20) DEFAULT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        note text DEFAULT NULL,
        PRIMARY KEY  (id),
        KEY status (status),
        KEY scheduled_at (scheduled_at)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql_email_log);
    dbDelta($sql_automation);
    dbDelta($sql_scheduled);
}
}
add_action('after_setup_theme', 'remarketing_automation_create_tables');

// ===== 2. 輔助函數 =====
if (!function_exists('log_email_sent')) {
function log_email_sent($email, $campaign_type, $subject, $campaign_id = null) {
    global $wpdb;
    $wpdb->insert(
        $wpdb->prefix . 'remarketing_email_log',
        array(
            'email'         => $email,
            'campaign_type' => $campaign_type,
            'campaign_id'   => $campaign_id,
            'subject'       => $subject,
            'sent_at'       => current_time('mysql')
        )
    );
}
}

if (!function_exists('log_scheduled_action')) {
function log_scheduled_action($message, $scheduled_id = null) {
    $logs   = get_option('remarketing_scheduled_logs', array());
    $logs[] = array(
        'time'         => current_time('mysql'),
        'user'         => wp_get_current_user()->user_login ?: 'system',
        'message'      => $message,
        'scheduled_id' => $scheduled_id
    );
    if (count($logs) > 200) {
        $logs = array_slice($logs, -200);
    }
    update_option('remarketing_scheduled_logs', $logs);
}
}

if (!function_exists('get_products_by_category')) {
function get_products_by_category($category_id) {
    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'orderby'        => 'title',
        'order'          => 'ASC'
    );
    if (!empty($category_id) && $category_id !== 'all') {
        $args['tax_query'] = array(array(
            'taxonomy' => 'product_cat',
            'field'    => 'term_id',
            'terms'    => intval($category_id)
        ));
    }
    return get_posts($args);
}
}

if (!function_exists('get_campaign_customer_list')) {
function get_campaign_customer_list($date_start, $date_end, $category, $product_ids = array()) {
    // ✅ 只篩選「處理中」或「完成」的訂單
    $order_ids = wc_get_orders(array(
        'limit'        => -1,
        'date_created' => $date_start . '...' . $date_end,
        'status'       => array('wc-processing', 'wc-completed'),
        'return'       => 'ids',
        'type'         => 'shop_order',
    ));

    if (empty($order_ids)) return array();

    $customers = array();
    foreach ($order_ids as $order_id) {
        $order = wc_get_order($order_id);
        if (!$order || $order->get_type() !== 'shop_order') continue;

        $customer_email = $order->get_billing_email();
        if (empty($customer_email) || isset($customers[$customer_email])) continue;

        $has_match = false;
        foreach ($order->get_items() as $item) {
            $product_id = $item->get_product_id();
            if (!empty($product_ids)) {
                if (in_array($product_id, array_map('intval', $product_ids))) {
                    $has_match = true; break;
                }
            } elseif ($category === 'all') {
                $has_match = true; break;
            } else {
                $terms = wp_get_post_terms($product_id, 'product_cat', array('fields' => 'ids'));
                if (in_array(intval($category), $terms)) {
                    $has_match = true; break;
                }
            }
        }
        if (!$has_match) continue;

        $customer_name = trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name());
        $customers[$customer_email] = array(
            'name'         => $customer_name ?: '客戶',
            'email'        => $customer_email,
            'order_id'     => $order_id,
            'order_date'   => $order->get_date_created()->format('Y-m-d H:i:s'),
            'order_status' => wc_get_order_status_name($order->get_status()),
        );
    }
    return array_values($customers);
}
}

if (!function_exists('send_remarketing_campaign')) {
function send_remarketing_campaign($customers, $subject, $from_name, $content, $template_id = null) {
    $campaign_id = 'campaign_' . time();
    $sent_count  = 0;

    if ($template_id) {
        $emails = get_option('custom_emails_list', array());
        if (isset($emails[$template_id])) {
            $subject   = $emails[$template_id]['subject'];
            $content   = $emails[$template_id]['content'];
            $from_name = !empty($emails[$template_id]['from_name']) ? $emails[$template_id]['from_name'] : $from_name;
        }
    }

    foreach ($customers as $customer) {
        $email_content = str_replace(
            array('{customer_name}', '{customer_email}'),
            array($customer['name'], $customer['email']),
            $content
        );
        update_option('_temp_custom_email_from_name', $from_name, false);
        add_filter('wp_mail_from_name', 'custom_email_set_from_name');
        add_filter('wp_mail_content_type', 'custom_email_set_content_type');
        if (wp_mail($customer['email'], $subject, $email_content)) {
            log_email_sent($customer['email'], 'campaign', $subject, $campaign_id);
            $sent_count++;
        }
        remove_filter('wp_mail_from_name', 'custom_email_set_from_name');
        remove_filter('wp_mail_content_type', 'custom_email_set_content_type');
        delete_option('_temp_custom_email_from_name');
    }

    return array('success' => true, 'count' => $sent_count, 'campaign_id' => $campaign_id);
}
}

if (!function_exists('custom_email_set_from_name')) {
function custom_email_set_from_name($from_name) {
    $custom_name = get_option('_temp_custom_email_from_name', '');
    return $custom_name ? $custom_name : $from_name;
}
}

if (!function_exists('custom_email_set_content_type')) {
function custom_email_set_content_type() { return 'text/html'; }
}

// ===== 3. 後台選單 =====
if (!function_exists('remarketing_automation_menu')) {
function remarketing_automation_menu() {
    add_menu_page(
        '再行銷-自動化', '再行銷-自動化', 'manage_options',
        'remarketing-automation', 'remarketing_automation_page',
        'dashicons-email-alt', 57
    );
}
}
add_action('admin_menu', 'remarketing_automation_menu');

// ===== 4. 主頁面 =====
if (!function_exists('remarketing_automation_page')) {
function remarketing_automation_page() {

    // 儲存自動化設定
    if (isset($_POST['save_automation'])) {
        check_admin_referer('save_automation_settings');
        global $wpdb;
        $automation_id = !empty($_POST['automation_id']) ? intval($_POST['automation_id']) : 0;
        $product_id    = !empty($_POST['automation_products']) ? intval($_POST['automation_products']) : 0;
        $data = array(
            'name'         => sanitize_text_field($_POST['automation_name']),
            'enabled'      => isset($_POST['automation_enabled']) ? 1 : 0,
            'date_start'   => sanitize_text_field($_POST['automation_date_start']),
            'date_end'     => sanitize_text_field($_POST['automation_date_end']),
            'category_id'  => sanitize_text_field($_POST['automation_category']),
            'product_ids'  => $product_id > 0 ? json_encode(array($product_id)) : null,
            'day1_enabled' => isset($_POST['day1_enabled']) ? 1 : 0,
            'day1_email'   => sanitize_text_field($_POST['day1_email']),
            'day3_enabled' => isset($_POST['day3_enabled']) ? 1 : 0,
            'day3_email'   => sanitize_text_field($_POST['day3_email'])
        );
        if ($automation_id > 0) {
            $wpdb->update("{$wpdb->prefix}remarketing_automation", $data, array('id' => $automation_id));
            echo '<div class="notice notice-success"><p>✓ 自動化設定已更新！</p></div>';
        } else {
            $wpdb->insert("{$wpdb->prefix}remarketing_automation", $data);
            echo '<div class="notice notice-success"><p>✓ 自動化設定已新增！</p></div>';
        }
    }

    // 刪除自動化設定
    if (isset($_POST['delete_automation'])) {
        check_admin_referer('delete_automation_settings');
        global $wpdb;
        $wpdb->delete("{$wpdb->prefix}remarketing_automation", array('id' => intval($_POST['automation_id'])));
        echo '<div class="notice notice-success"><p>✓ 自動化設定已刪除！</p></div>';
    }

    // 儲存預排任務
    if (isset($_POST['save_scheduled'])) {
        check_admin_referer('save_scheduled_settings');
        global $wpdb;
        $scheduled_id   = !empty($_POST['scheduled_id']) ? intval($_POST['scheduled_id']) : 0;
        $product_id     = !empty($_POST['scheduled_products']) ? intval($_POST['scheduled_products']) : 0;
        $use_template   = !empty($_POST['scheduled_use_template']);
        $template_id    = $use_template ? sanitize_text_field($_POST['scheduled_template']) : null;
        $scheduled_date = sanitize_text_field($_POST['scheduled_date']);
        $scheduled_time = sanitize_text_field($_POST['scheduled_time']) ?: '09:00';
        $scheduled_at   = $scheduled_date . ' ' . $scheduled_time . ':00';

        $data = array(
            'name'         => sanitize_text_field($_POST['scheduled_name']),
            'status'       => 'pending',
            'scheduled_at' => $scheduled_at,
            'date_start'   => sanitize_text_field($_POST['scheduled_date_start']),
            'date_end'     => sanitize_text_field($_POST['scheduled_date_end']),
            'category_id'  => sanitize_text_field($_POST['scheduled_category']),
            'product_ids'  => $product_id > 0 ? json_encode(array($product_id)) : null,
            'template_id'  => $template_id,
            'from_name'    => sanitize_text_field($_POST['scheduled_from_name']),
            'subject'      => sanitize_text_field($_POST['scheduled_subject']),
            'content'      => wp_kses_post($_POST['scheduled_content'] ?? ''),
            'created_by'   => get_current_user_id(),
            'note'         => sanitize_textarea_field($_POST['scheduled_note'] ?? '')
        );

        if ($scheduled_id > 0) {
            $existing = $wpdb->get_row($wpdb->prepare(
                "SELECT status FROM {$wpdb->prefix}remarketing_scheduled WHERE id = %d", $scheduled_id
            ));
            if ($existing && $existing->status !== 'pending') {
                echo '<div class="notice notice-error"><p>✗ 此預排任務已發送，無法修改</p></div>';
            } else {
                $wpdb->update("{$wpdb->prefix}remarketing_scheduled", $data, array('id' => $scheduled_id));
                log_scheduled_action("編輯預排任務「{$data['name']}」，預排時間：{$scheduled_at}", $scheduled_id);
                echo '<div class="notice notice-success"><p>✓ 預排設定已更新！</p></div>';
            }
        } else {
            $wpdb->insert("{$wpdb->prefix}remarketing_scheduled", $data);
            $new_id = $wpdb->insert_id;
            log_scheduled_action("新增預排任務「{$data['name']}」，預排時間：{$scheduled_at}", $new_id);
            echo '<div class="notice notice-success"><p>✓ 預排任務已建立！系統將於 ' . esc_html($scheduled_at) . ' 自動發送</p></div>';
        }
    }

    // 刪除預排任務（所有狀態均可刪除）
    if (isset($_POST['delete_scheduled'])) {
        check_admin_referer('delete_scheduled_settings');
        global $wpdb;
        $scheduled_id = intval($_POST['scheduled_id']);
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT name, status FROM {$wpdb->prefix}remarketing_scheduled WHERE id = %d", $scheduled_id
        ));
        if ($row) {
            $wpdb->delete("{$wpdb->prefix}remarketing_scheduled", array('id' => $scheduled_id));
            $status_label = $row->status === 'sent' ? '（已發送記錄）' : '';
            log_scheduled_action("刪除預排任務「{$row->name}」{$status_label}", $scheduled_id);
            echo '<div class="notice notice-success"><p>✓ 預排任務已刪除！</p></div>';
        }
    }

    // 刪除單筆操作記錄
    if (isset($_POST['delete_log'])) {
        check_admin_referer('delete_scheduled_log');
        $log_index = intval($_POST['log_index']);
        $logs = get_option('remarketing_scheduled_logs', array());
        $reversed_index = count($logs) - 1 - $log_index;
        if (isset($logs[$reversed_index])) {
            array_splice($logs, $reversed_index, 1);
            update_option('remarketing_scheduled_logs', $logs);
            echo '<div class="notice notice-success"><p>✓ 記錄已刪除</p></div>';
        }
    }

    // 清空所有操作記錄
    if (isset($_POST['clear_all_logs'])) {
        check_admin_referer('clear_all_logs');
        update_option('remarketing_scheduled_logs', array());
        echo '<div class="notice notice-success"><p>✓ 所有操作記錄已清空</p></div>';
    }

    // 立即執行預排任務
    if (isset($_POST['run_scheduled_now'])) {
        check_admin_referer('run_scheduled_now');
        $result = remarketing_execute_scheduled(intval($_POST['scheduled_id']), true);
        if ($result['success']) {
            echo '<div class="notice notice-success"><p>✓ 已立即發送！共 ' . $result['count'] . ' 封</p></div>';
        } else {
            echo '<div class="notice notice-error"><p>✗ ' . esc_html($result['message']) . '</p></div>';
        }
    }

    // 立即發送主動出擊
    if (isset($_POST['send_campaign'])) {
        check_admin_referer('send_campaign_email');
        $date_start  = sanitize_text_field($_POST['campaign_date_start']);
        $date_end    = sanitize_text_field($_POST['campaign_date_end']);
        $category    = sanitize_text_field($_POST['campaign_category']);
        $product_id  = !empty($_POST['campaign_products']) ? intval($_POST['campaign_products']) : 0;
        $product_ids = $product_id > 0 ? array($product_id) : array();
        $use_template= !empty($_POST['campaign_use_template']);
        $template_id = $use_template ? sanitize_text_field($_POST['campaign_template']) : null;
        $subject     = sanitize_text_field($_POST['campaign_subject']);
        $from_name   = sanitize_text_field($_POST['campaign_from_name']);
        $content     = wp_kses_post($_POST['campaign_content']);
        $customers   = get_campaign_customer_list($date_start, $date_end, $category, $product_ids);

        if (empty($customers)) {
            echo '<div class="notice notice-error"><p>✗ 查無符合條件的客戶（僅篩選「處理中」與「已完成」的訂單）</p></div>';
        } else {
            echo '<div style="background:#e7f7fe;padding:15px;margin:20px 0;border-left:4px solid #2271b1;">';
            echo '<h3 style="margin-top:0;">📋 發送名單（共 ' . count($customers) . ' 位）</h3>';
            echo '<table style="width:100%;border-collapse:collapse;font-size:13px;">';
            echo '<thead><tr style="background:#f0f0f0;"><th style="padding:8px;border:1px solid #ddd;">#</th><th style="padding:8px;border:1px solid #ddd;">姓名</th><th style="padding:8px;border:1px solid #ddd;">Email</th><th style="padding:8px;border:1px solid #ddd;">訂單日期</th><th style="padding:8px;border:1px solid #ddd;">狀態</th></tr></thead><tbody>';
            $i = 1;
            foreach ($customers as $c) {
                echo '<tr><td style="padding:8px;border:1px solid #ddd;text-align:center;">' . $i++ . '</td>';
                echo '<td style="padding:8px;border:1px solid #ddd;">' . esc_html($c['name']) . '</td>';
                echo '<td style="padding:8px;border:1px solid #ddd;">' . esc_html($c['email']) . '</td>';
                echo '<td style="padding:8px;border:1px solid #ddd;">' . esc_html($c['order_date']) . '</td>';
                echo '<td style="padding:8px;border:1px solid #ddd;">' . esc_html($c['order_status']) . '</td></tr>';
            }
            echo '</tbody></table></div>';
            $result = send_remarketing_campaign($customers, $subject, $from_name, $content, $template_id);
            if ($result['success']) {
                echo '<div class="notice notice-success"><p>✓ 成功發送 ' . $result['count'] . ' 封郵件！</p></div>';
            }
        }
    }

    // 取得資料
    global $wpdb;
    $automations   = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}remarketing_automation ORDER BY created_at DESC");
    $scheduleds    = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}remarketing_scheduled ORDER BY scheduled_at ASC");
    $custom_emails = get_option('custom_emails_list', array());
    $categories    = get_terms(array('taxonomy' => 'product_cat', 'hide_empty' => false));
    $sched_logs    = array_reverse(get_option('remarketing_scheduled_logs', array()));

    ?>
    <div class="wrap">
        <h1>🤖 再行銷 - 自動化追蹤與主動出擊</h1>

        <!-- 系統說明 -->
        <div style="background:#fff;padding:20px;margin:15px 0;border:1px solid #ccd0d4;border-radius:4px;">
            <h2 style="margin-top:0;color:#2271b1;">📖 系統功能說明</h2>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:15px;">
                <div style="padding:15px;background:#f0f7ff;border-radius:6px;border-left:4px solid #2271b1;">
                    <strong>🤖 自動化追蹤</strong>
                    <p style="margin:8px 0 0;font-size:13px;color:#555;">設定活動日期範圍與商品，系統自動在<br><strong>活動結束後 Day1 / Day3</strong><br>寄出追蹤郵件。<br><em>適合：課程結束後的回饋信</em></p>
                </div>
                <div style="padding:15px;background:#f0fff4;border-radius:6px;border-left:4px solid #00a32a;">
                    <strong>🎯 主動出擊</strong>
                    <p style="margin:8px 0 0;font-size:13px;color:#555;">篩選指定日期、分類、商品的客戶，<br><strong>立即手動發送</strong>行銷郵件。<br><em>適合：臨時公告、特賣通知</em></p>
                </div>
                <div style="padding:15px;background:#fffbf0;border-radius:6px;border-left:4px solid #f0ad4e;">
                    <strong>📅 預排發送</strong>
                    <p style="margin:8px 0 0;font-size:13px;color:#555;">設定<strong>指定日期與時間</strong>自動發送，<br>系統每小時檢查並執行任務。<br><em>適合：講座提醒、活動前通知</em></p>
                </div>
                <div style="padding:15px;background:#fff0f0;border-radius:6px;border-left:4px solid #d63638;">
                    <strong>📋 操作記錄</strong>
                    <p style="margin:8px 0 0;font-size:13px;color:#555;">所有預排任務的操作均會記錄，<br>可逐筆或全部清空。<br><em>適合：追蹤誰做了什麼操作</em></p>
                </div>
            </div>
            <p style="margin:15px 0 0;padding:10px;background:#f8f8f8;border-radius:4px;font-size:13px;color:#666;">
                ℹ️ <strong>收件名單說明：</strong>系統只篩選訂單狀態為「<strong>處理中（processing）</strong>」或「<strong>已完成（completed）</strong>」的客戶。退款、取消、待付款的訂單不列入名單。
            </p>
        </div>

        <h2 class="nav-tab-wrapper" style="margin-bottom:0;">
            <a href="#tab-automation" class="nav-tab nav-tab-active" onclick="switchTab(event,'automation')">🤖 自動化追蹤</a>
            <a href="#tab-campaign"   class="nav-tab" onclick="switchTab(event,'campaign')">🎯 主動出擊</a>
            <a href="#tab-scheduled"  class="nav-tab" onclick="switchTab(event,'scheduled')">📅 預排發送</a>
            <a href="#tab-log"        class="nav-tab" onclick="switchTab(event,'log')">📋 操作記錄</a>
        </h2>

        <!-- ===== Tab 1: 自動化追蹤 ===== -->
        <div id="tab-automation" class="tab-content" style="display:block;">
            <div style="background:#fff;padding:20px;border:1px solid #ccd0d4;border-top:none;">
                <div style="padding:12px 15px;background:#e7f7fe;border-left:4px solid #2271b1;margin-bottom:20px;">
                    <strong>💡 使用說明：</strong>
                    <ol style="margin:8px 0 0;padding-left:20px;font-size:13px;">
                        <li>設定活動的開始與結束日期（例如：講座舉辦期間）</li>
                        <li>選擇商品分類或指定商品（篩選有購買該商品的客戶）</li>
                        <li>分別設定活動結束後 <strong>第1天</strong> 與 <strong>第3天</strong> 要寄出的郵件模板</li>
                        <li>啟用後，系統每天自動執行，到達指定天數就發送</li>
                    </ol>
                </div>
                <h2 style="margin-top:0;">🤖 自動化追蹤設定列表</h2>
                <?php if (!empty($automations)): ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead><tr>
                        <th style="width:30px;">#</th>
                        <th>設定名稱</th>
                        <th style="width:80px;">狀態</th>
                        <th>活動日期</th>
                        <th>商品分類</th>
                        <th style="width:160px;">操作</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($automations as $auto):
                        $cat_name = '所有分類';
                        if (!empty($auto->category_id) && $auto->category_id !== 'all') {
                            $term = get_term($auto->category_id, 'product_cat');
                            if ($term && !is_wp_error($term)) $cat_name = $term->name;
                        }
                    ?>
                        <tr>
                            <td><?php echo $auto->id; ?></td>
                            <td><strong><?php echo esc_html($auto->name); ?></strong></td>
                            <td><?php echo $auto->enabled ? '<span style="color:green;font-weight:bold;">✓ 啟用</span>' : '<span style="color:#999;">○ 停用</span>'; ?></td>
                            <td><?php echo esc_html($auto->date_start); ?> ~ <?php echo esc_html($auto->date_end); ?></td>
                            <td><?php echo esc_html($cat_name); ?></td>
                            <td>
                                <button type="button" class="button button-small" onclick="editAutomation(<?php echo $auto->id; ?>)">✏️ 編輯</button>
                                <form method="post" style="display:inline;">
                                    <?php wp_nonce_field('delete_automation_settings'); ?>
                                    <input type="hidden" name="automation_id" value="<?php echo $auto->id; ?>">
                                    <button type="submit" name="delete_automation" class="button button-small" onclick="return confirm('確定刪除？')">🗑 刪除</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                    <p style="color:#999;padding:20px;text-align:center;border:1px dashed #ddd;">尚無自動化設定，請在下方新增</p>
                <?php endif; ?>

                <div style="margin-top:30px;padding-top:20px;border-top:2px solid #f0f0f0;">
                    <h3 id="automation-form-title">➕ 新增自動化設定</h3>
                    <form method="post" id="automation-form">
                        <?php wp_nonce_field('save_automation_settings'); ?>
                        <input type="hidden" name="automation_id" id="automation_id" value="">
                        <table class="form-table">
                            <tr>
                                <th style="width:180px;"><label>設定名稱 <span style="color:#d63638;">*</span></label></th>
                                <td><input type="text" name="automation_name" id="automation_name" class="regular-text" placeholder="例如：2026春季講座追蹤" required></td>
                            </tr>
                            <tr>
                                <th><label>啟用狀態</label></th>
                                <td>
                                    <label><input type="checkbox" name="automation_enabled" id="automation_enabled" value="1"> 啟用此自動化</label>
                                    <p class="description">停用後系統不會自動發送，可隨時重新啟用</p>
                                </td>
                            </tr>
                            <tr>
                                <th><label>活動日期範圍 <span style="color:#d63638;">*</span></label></th>
                                <td>
                                    <input type="date" name="automation_date_start" id="automation_date_start" class="regular-text" required>
                                    至
                                    <input type="date" name="automation_date_end" id="automation_date_end" class="regular-text" required>
                                    <p class="description">篩選此日期範圍內有購買的客戶</p>
                                </td>
                            </tr>
                            <tr>
                                <th><label>商品分類</label></th>
                                <td>
                                    <select name="automation_category" id="automation_category" class="regular-text" onchange="loadAutomationProducts(this.value)">
                                        <option value="all">所有分類（不限）</option>
                                        <?php if (!is_wp_error($categories)) foreach ($categories as $cat): ?>
                                            <option value="<?php echo esc_attr($cat->term_id); ?>"><?php echo esc_html($cat->name); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                            </tr>
                            <tr id="automation-product-row" style="display:none;">
                                <th><label>指定商品（可選）</label></th>
                                <td>
                                    <select name="automation_products" id="automation_products" class="regular-text">
                                        <option value="">-- 該分類所有商品 --</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th><label>Day 1 郵件</label></th>
                                <td>
                                    <label><input type="checkbox" name="day1_enabled" id="day1_enabled" value="1"> 啟用 Day 1 追蹤郵件</label>
                                    <p class="description">活動結束日期的 <strong>隔天</strong> 自動寄出</p>
                                    <select name="day1_email" id="day1_email" class="regular-text" style="margin-top:8px;">
                                        <option value="">-- 選擇郵件模板 --</option>
                                        <?php foreach ($custom_emails as $eid => $edata): if (!empty($edata['enabled'])): ?>
                                            <option value="<?php echo esc_attr($eid); ?>"><?php echo esc_html($edata['name']); ?></option>
                                        <?php endif; endforeach; ?>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th><label>Day 3 郵件</label></th>
                                <td>
                                    <label><input type="checkbox" name="day3_enabled" id="day3_enabled" value="1"> 啟用 Day 3 追蹤郵件</label>
                                    <p class="description">活動結束日期的 <strong>第3天</strong> 自動寄出</p>
                                    <select name="day3_email" id="day3_email" class="regular-text" style="margin-top:8px;">
                                        <option value="">-- 選擇郵件模板 --</option>
                                        <?php foreach ($custom_emails as $eid => $edata): if (!empty($edata['enabled'])): ?>
                                            <option value="<?php echo esc_attr($eid); ?>"><?php echo esc_html($edata['name']); ?></option>
                                        <?php endif; endforeach; ?>
                                    </select>
                                </td>
                            </tr>
                        </table>
                        <p class="submit">
                            <input type="submit" name="save_automation" class="button button-primary" value="💾 儲存自動化設定">
                            <button type="button" class="button" onclick="resetAutomationForm()" style="margin-left:8px;">✕ 清除表單</button>
                        </p>
                    </form>
                </div>
            </div>
        </div>

        <!-- ===== Tab 2: 主動出擊 ===== -->
        <div id="tab-campaign" class="tab-content" style="display:none;">
            <div style="background:#fff;padding:20px;border:1px solid #ccd0d4;border-top:none;">
                <div style="padding:12px 15px;background:#f0fff4;border-left:4px solid #00a32a;margin-bottom:20px;">
                    <strong>💡 使用說明：</strong>
                    <ol style="margin:8px 0 0;padding-left:20px;font-size:13px;">
                        <li>設定「訂單日期範圍」篩選目標客戶（購買日期在此範圍內，且狀態為<strong>處理中/已完成</strong>）</li>
                        <li>可選擇商品分類或指定商品進一步篩選</li>
                        <li>點「🔍 查看名單」確認收件人後再發送</li>
                        <li>勾選「使用郵件模板」直接套用，或手動填寫主旨與內容</li>
                        <li>按下發送後 <strong>立即寄出</strong>，無法撤回，請確認名單無誤</li>
                    </ol>
                </div>
                <h2 style="margin-top:0;">🎯 立即發送行銷郵件</h2>
                <form method="post">
                    <?php wp_nonce_field('send_campaign_email'); ?>
                    <table class="form-table">
                        <tr>
                            <th style="width:180px;"><label>訂單日期範圍 <span style="color:#d63638;">*</span></label></th>
                            <td>
                                <input type="date" name="campaign_date_start" id="campaign_date_start_field" class="regular-text" required>
                                至
                                <input type="date" name="campaign_date_end" id="campaign_date_end_field" class="regular-text" required>
                                <p class="description">篩選此日期範圍內「處理中」或「已完成」訂單的客戶</p>
                            </td>
                        </tr>
                        <tr>
                            <th><label>商品分類</label></th>
                            <td>
                                <select name="campaign_category" id="campaign_category" class="regular-text" onchange="loadCampaignProducts(this.value)">
                                    <option value="all">所有分類（不限）</option>
                                    <?php if (!is_wp_error($categories)) foreach ($categories as $cat): ?>
                                        <option value="<?php echo esc_attr($cat->term_id); ?>"><?php echo esc_html($cat->name); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        <tr id="campaign-product-row" style="display:none;">
                            <th><label>指定商品（可選）</label></th>
                            <td>
                                <select name="campaign_products" id="campaign_products" class="regular-text">
                                    <option value="">-- 該分類所有商品 --</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th><label>預覽收件名單</label></th>
                            <td>
                                <button type="button" class="button" onclick="previewCampaignCustomers()">🔍 查看符合條件的客戶</button>
                                <div id="campaign-preview-result" style="margin-top:10px;"></div>
                            </td>
                        </tr>
                        <tr>
                            <th><label>使用郵件模板</label></th>
                            <td>
                                <label><input type="checkbox" name="campaign_use_template" id="campaign_use_template" value="1"> 使用已建立的郵件模板</label><br><br>
                                <select name="campaign_template" id="campaign_template" class="regular-text">
                                    <option value="">-- 選擇郵件模板 --</option>
                                    <?php foreach ($custom_emails as $eid => $edata): if (!empty($edata['enabled'])): ?>
                                        <option value="<?php echo esc_attr($eid); ?>"><?php echo esc_html($edata['name']); ?></option>
                                    <?php endif; endforeach; ?>
                                </select>
                                <p class="description">勾選後直接套用模板，不需填寫下方主旨與內容</p>
                            </td>
                        </tr>
                        <tr>
                            <th><label>寄件人名稱 <span style="color:#d63638;">*</span></label></th>
                            <td><input type="text" name="campaign_from_name" class="regular-text" value="<?php echo esc_attr(get_bloginfo('name')); ?>" required></td>
                        </tr>
                        <tr>
                            <th><label>郵件主旨</label></th>
                            <td>
                                <input type="text" name="campaign_subject" class="regular-text">
                                <p class="description">使用模板時此欄位可留空</p>
                            </td>
                        </tr>
                        <tr>
                            <th><label>郵件內容</label></th>
                            <td>
                                <?php wp_editor('', 'campaign_content', array('textarea_rows' => 12, 'media_buttons' => true)); ?>
                                <p class="description">可用變數：<code>{customer_name}</code> 客戶姓名、<code>{customer_email}</code> 客戶信箱</p>
                            </td>
                        </tr>
                    </table>
                    <p class="submit">
                        <input type="submit" name="send_campaign" class="button button-primary" value="📧 立即發送行銷郵件"
                            onclick="return confirm('確定要立即發送嗎？發送後無法撤回，請確認名單與內容無誤。')">
                    </p>
                </form>
            </div>
        </div>

        <!-- ===== Tab 3: 預排發送 ===== -->
        <div id="tab-scheduled" class="tab-content" style="display:none;">
            <div style="background:#fff;padding:20px;border:1px solid #ccd0d4;border-top:none;">
                <div style="padding:12px 15px;background:#fffbf0;border-left:4px solid #f0ad4e;margin-bottom:20px;">
                    <strong>💡 使用說明：</strong>
                    <ol style="margin:8px 0 0;padding-left:20px;font-size:13px;">
                        <li>設定任務名稱、<strong>預排寄出的日期與時間</strong></li>
                        <li>設定訂單日期範圍篩選收件人（狀態為<strong>處理中/已完成</strong>）</li>
                        <li>選擇郵件模板或自訂內容，儲存前可點「🔍 查看名單」確認</li>
                        <li>儲存後系統每小時自動檢查，到時間就發送；也可點「▶ 立即執行」手動觸發</li>
                        <li>已發送或失敗的任務可隨時刪除（操作記錄仍保留）</li>
                    </ol>
                    <p style="margin:8px 0 0;padding:8px;background:#fff;border-radius:4px;font-size:13px;">
                        ⚠️ <strong>時間說明：</strong>系統每整點執行一次，若設 09:30，實際約 10:00 發送，誤差最多 60 分鐘。
                    </p>
                </div>

                <h2 style="margin-top:0;">📅 預排任務列表</h2>

                <?php if (!empty($scheduleds)): ?>
                <table class="wp-list-table widefat fixed striped" style="margin-bottom:30px;">
                    <thead><tr>
                        <th style="width:30px;">#</th>
                        <th style="width:180px;">任務名稱</th>
                        <th style="width:90px;">狀態</th>
                        <th style="width:155px;">預排時間</th>
                        <th style="width:155px;">實際發送</th>
                        <th>郵件模板</th>
                        <th style="width:250px;">操作</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($scheduleds as $sched):
                        $status_map = array(
                            'pending' => '<span style="color:#856404;background:#fff3cd;padding:2px 8px;border-radius:3px;font-size:12px;">⏳ 等待中</span>',
                            'sent'    => '<span style="color:#0a3622;background:#d1e7dd;padding:2px 8px;border-radius:3px;font-size:12px;">✓ 已發送</span>',
                            'failed'  => '<span style="color:#842029;background:#f8d7da;padding:2px 8px;border-radius:3px;font-size:12px;">✗ 失敗</span>'
                        );
                        $status_html   = $status_map[$sched->status] ?? $sched->status;
                        $template_name = '（自訂內容）';
                        if (!empty($sched->template_id) && isset($custom_emails[$sched->template_id])) {
                            $template_name = $custom_emails[$sched->template_id]['name'];
                        }
                        $preview_product_id = '';
                        if (!empty($sched->product_ids)) {
                            $pids = json_decode($sched->product_ids, true);
                            if (!empty($pids)) $preview_product_id = $pids[0];
                        }
                    ?>
                        <tr>
                            <td><?php echo $sched->id; ?></td>
                            <td>
                                <strong><?php echo esc_html($sched->name); ?></strong>
                                <?php if (!empty($sched->note)): ?>
                                    <br><small style="color:#999;"><?php echo esc_html($sched->note); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $status_html; ?></td>
                            <td style="font-size:13px;"><?php echo esc_html($sched->scheduled_at); ?></td>
                            <td style="font-size:13px;">
                                <?php if ($sched->status === 'sent'): ?>
                                    <?php echo esc_html($sched->sent_at); ?><br>
                                    <small style="color:#00a32a;font-weight:bold;">共 <?php echo $sched->sent_count; ?> 封</small>
                                <?php elseif ($sched->status === 'failed'): ?>
                                    <span style="color:#d63638;font-size:12px;">查無客戶</span>
                                <?php else: ?>
                                    <span style="color:#999;">—</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:13px;"><?php echo esc_html($template_name); ?></td>
                            <td>
                                <button type="button" class="button button-small"
                                    onclick="previewScheduledCustomers('<?php echo esc_js($sched->date_start); ?>','<?php echo esc_js($sched->date_end); ?>','<?php echo esc_js($sched->category_id ?: 'all'); ?>','<?php echo esc_js($preview_product_id); ?>')">
                                    👥 名單
                                </button>
                                <?php if ($sched->status === 'pending'): ?>
                                    <button type="button" class="button button-small" onclick="editScheduled(<?php echo $sched->id; ?>)">✏️ 編輯</button>
                                    <form method="post" style="display:inline;">
                                        <?php wp_nonce_field('run_scheduled_now'); ?>
                                        <input type="hidden" name="scheduled_id" value="<?php echo $sched->id; ?>">
                                        <button type="submit" name="run_scheduled_now" class="button button-small button-primary"
                                            onclick="return confirm('確定立即執行任務「<?php echo esc_js($sched->name); ?>」？')">▶ 立即執行</button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" style="display:inline;">
                                    <?php wp_nonce_field('delete_scheduled_settings'); ?>
                                    <input type="hidden" name="scheduled_id" value="<?php echo $sched->id; ?>">
                                    <?php if ($sched->status === 'sent'): ?>
                                        <button type="submit" name="delete_scheduled" class="button button-small"
                                            onclick="return confirm('確定刪除已發送的記錄「<?php echo esc_js($sched->name); ?>」？\n（操作記錄仍會保留）')">🗑 刪除記錄</button>
                                    <?php else: ?>
                                        <button type="submit" name="delete_scheduled" class="button button-small"
                                            onclick="return confirm('確定刪除任務「<?php echo esc_js($sched->name); ?>」？')">🗑 刪除</button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- 名單預覽彈窗 -->
                <div id="customer-preview-modal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.6);z-index:99999;overflow-y:auto;">
                    <div style="background:#fff;width:750px;max-width:95%;margin:50px auto;border-radius:8px;padding:25px;position:relative;">
                        <button onclick="closePreviewModal()" style="position:absolute;top:15px;right:15px;background:none;border:none;font-size:22px;cursor:pointer;color:#666;">✕</button>
                        <h3 style="margin-top:0;">👥 預排任務收件名單</h3>
                        <p style="font-size:13px;color:#666;">僅顯示訂單狀態為「處理中」或「已完成」的客戶</p>
                        <div id="customer-preview-content"><p style="color:#999;">載入中...</p></div>
                    </div>
                </div>

                <?php else: ?>
                    <p style="color:#999;padding:20px;text-align:center;border:1px dashed #ddd;margin-bottom:30px;">尚無預排任務，請在下方新增</p>
                <?php endif; ?>

                <!-- 新增/編輯表單 -->
                <div style="padding-top:20px;border-top:2px solid #f0f0f0;">
                    <h3 id="scheduled-form-title">➕ 新增預排發送任務</h3>
                    <form method="post" id="scheduled-form">
                        <?php wp_nonce_field('save_scheduled_settings'); ?>
                        <input type="hidden" name="scheduled_id" id="scheduled_id" value="">
                        <table class="form-table">
                            <tr>
                                <th style="width:180px;"><label>任務名稱 <span style="color:#d63638;">*</span></label></th>
                                <td>
                                    <input type="text" name="scheduled_name" id="scheduled_name" class="regular-text"
                                        placeholder="例如：講座前1天提醒信、活動當天注意事項" required>
                                </td>
                            </tr>
                            <tr>
                                <th><label>備註說明</label></th>
                                <td>
                                    <input type="text" name="scheduled_note" id="scheduled_note" class="regular-text"
                                        placeholder="選填，顯示在任務列表中，方便識別">
                                </td>
                            </tr>
                            <tr>
                                <th><label>📅 預排寄出時間 <span style="color:#d63638;">*</span></label></th>
                                <td>
                                    <input type="date" name="scheduled_date" id="scheduled_date" required style="width:160px;">
                                    <input type="time" name="scheduled_time" id="scheduled_time" value="09:00" required style="width:120px;">
                                    <p class="description" style="color:#856404;">
                                        ⚠️ 系統每整點檢查一次，若設 09:30，實際約 10:00 發送，誤差最多 60 分鐘
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th><label>訂單日期範圍 <span style="color:#d63638;">*</span></label></th>
                                <td>
                                    <input type="date" name="scheduled_date_start" id="scheduled_date_start" class="regular-text" required>
                                    至
                                    <input type="date" name="scheduled_date_end" id="scheduled_date_end" class="regular-text" required>
                                    <p class="description">篩選此期間內「處理中」或「已完成」訂單的客戶為收件人</p>
                                </td>
                            </tr>
                            <tr>
                                <th><label>商品分類</label></th>
                                <td>
                                    <select name="scheduled_category" id="scheduled_category" class="regular-text" onchange="loadScheduledProducts(this.value)">
                                        <option value="all">所有分類（不限）</option>
                                        <?php if (!is_wp_error($categories)) foreach ($categories as $cat): ?>
                                            <option value="<?php echo esc_attr($cat->term_id); ?>"><?php echo esc_html($cat->name); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                            </tr>
                            <tr id="scheduled-product-row" style="display:none;">
                                <th><label>指定商品（可選）</label></th>
                                <td>
                                    <select name="scheduled_products" id="scheduled_products" class="regular-text">
                                        <option value="">-- 該分類所有商品 --</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th><label>預覽收件名單</label></th>
                                <td>
                                    <button type="button" class="button" onclick="previewFormCustomers()">🔍 查看符合條件的客戶</button>
                                    <p class="description">儲存前可先確認名單是否正確</p>
                                    <div id="scheduled-preview-result" style="margin-top:10px;"></div>
                                </td>
                            </tr>
                            <tr>
                                <th><label>使用郵件模板</label></th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="scheduled_use_template" id="scheduled_use_template" value="1"
                                            onchange="toggleScheduledContent(this.checked)">
                                        使用已建立的郵件模板（不需填寫下方主旨與內容）
                                    </label><br><br>
                                    <select name="scheduled_template" id="scheduled_template" class="regular-text">
                                        <option value="">-- 選擇郵件模板 --</option>
                                        <?php foreach ($custom_emails as $eid => $edata): if (!empty($edata['enabled'])): ?>
                                            <option value="<?php echo esc_attr($eid); ?>"><?php echo esc_html($edata['name']); ?></option>
                                        <?php endif; endforeach; ?>
                                    </select>
                                </td>
                            </tr>
                            <tr id="scheduled-custom-content">
                                <th><label>寄件人名稱</label></th>
                                <td>
                                    <input type="text" name="scheduled_from_name" id="scheduled_from_name" class="regular-text"
                                        value="<?php echo esc_attr(get_bloginfo('name')); ?>">
                                </td>
                            </tr>
                            <tr id="scheduled-subject-row">
                                <th><label>郵件主旨</label></th>
                                <td><input type="text" name="scheduled_subject" id="scheduled_subject" class="regular-text"></td>
                            </tr>
                            <tr id="scheduled-content-row">
                                <th><label>郵件內容</label></th>
                                <td>
                                    <?php wp_editor('', 'scheduled_content', array('textarea_rows' => 12, 'media_buttons' => false)); ?>
                                    <p class="description">可用變數：<code>{customer_name}</code> 客戶姓名、<code>{customer_email}</code> 客戶信箱</p>
                                </td>
                            </tr>
                        </table>
                        <p class="submit">
                            <input type="submit" name="save_scheduled" class="button button-primary" value="💾 儲存預排任務">
                            <button type="button" class="button" onclick="resetScheduledForm()" style="margin-left:8px;">✕ 清除表單</button>
                        </p>
                    </form>
                </div>
            </div>
        </div>

        <!-- ===== Tab 4: 操作記錄 ===== -->
        <div id="tab-log" class="tab-content" style="display:none;">
            <div style="background:#fff;padding:20px;border:1px solid #ccd0d4;border-top:none;">
                <div style="padding:12px 15px;background:#fff0f0;border-left:4px solid #d63638;margin-bottom:20px;">
                    <strong>💡 說明：</strong>此頁記錄所有預排任務的操作歷史（新增、編輯、刪除、執行等），最多保留 200 筆。
                    可個別刪除單筆記錄，或一次清空所有記錄。
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
                    <h2 style="margin:0;">📋 操作記錄
                        <span style="font-size:14px;color:#666;font-weight:normal;">（共 <?php echo count($sched_logs); ?> 筆）</span>
                    </h2>
                    <?php if (!empty($sched_logs)): ?>
                    <form method="post" style="margin:0;">
                        <?php wp_nonce_field('clear_all_logs'); ?>
                        <button type="submit" name="clear_all_logs" class="button"
                            style="color:#d63638;border-color:#d63638;"
                            onclick="return confirm('確定要清空所有操作記錄嗎？此動作無法復原。')">
                            🗑 清空所有記錄
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
                <?php if (empty($sched_logs)): ?>
                    <p style="color:#999;padding:20px;text-align:center;border:1px dashed #ddd;">尚無操作記錄</p>
                <?php else: ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead><tr>
                        <th style="width:160px;">時間</th>
                        <th style="width:100px;">操作者</th>
                        <th>操作內容</th>
                        <th style="width:70px;">任務ID</th>
                        <th style="width:80px;">操作</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($sched_logs as $idx => $log): ?>
                        <tr>
                            <td style="font-size:12px;"><?php echo esc_html($log['time']); ?></td>
                            <td><?php echo esc_html($log['user']); ?></td>
                            <td><?php echo esc_html($log['message']); ?></td>
                            <td style="text-align:center;"><?php echo $log['scheduled_id'] ? '#' . $log['scheduled_id'] : '—'; ?></td>
                            <td>
                                <form method="post" style="margin:0;">
                                    <?php wp_nonce_field('delete_scheduled_log'); ?>
                                    <input type="hidden" name="log_index" value="<?php echo $idx; ?>">
                                    <button type="submit" name="delete_log" class="button button-small"
                                        onclick="return confirm('確定刪除此筆記錄？')">刪除</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

    </div><!-- .wrap -->

    <script>
    var _previewNonce  = '<?php echo wp_create_nonce('preview_customers'); ?>';
    var _productsNonce = '<?php echo wp_create_nonce('get_products_by_category'); ?>';
    var _ajaxUrl       = '<?php echo admin_url('admin-ajax.php'); ?>';

    function switchTab(evt, tabName) {
        evt.preventDefault();
        document.querySelectorAll('.tab-content').forEach(function(el) { el.style.display = 'none'; });
        document.querySelectorAll('.nav-tab').forEach(function(el) { el.classList.remove('nav-tab-active'); });
        document.getElementById('tab-' + tabName).style.display = 'block';
        evt.currentTarget.classList.add('nav-tab-active');
    }

    function _loadProducts(categoryId, productRowId, productSelectId, emptyLabel) {
        var productRow    = document.getElementById(productRowId);
        var productSelect = document.getElementById(productSelectId);
        if (categoryId === 'all') { productRow.style.display = 'none'; return; }
        productRow.style.display = 'table-row';
        productSelect.innerHTML  = '<option value="">⏳ 載入中...</option>';
        var fd = new FormData();
        fd.append('action',      'remarketing_get_products');
        fd.append('category_id', categoryId);
        fd.append('_wpnonce',    _productsNonce);
        fetch(_ajaxUrl, { method: 'POST', body: fd })
            .then(r => r.text())
            .then(html => { productSelect.innerHTML = '<option value="">' + emptyLabel + '</option>' + html; });
    }
    function loadCampaignProducts(v)   { _loadProducts(v, 'campaign-product-row',   'campaign_products',  '-- 該分類所有商品 --'); }
    function loadAutomationProducts(v) { _loadProducts(v, 'automation-product-row', 'automation_products','-- 該分類所有商品 --'); }
    function loadScheduledProducts(v)  { _loadProducts(v, 'scheduled-product-row',  'scheduled_products', '-- 該分類所有商品 --'); }

    function _doPreview(dateStart, dateEnd, category, productId, targetDiv, useModal) {
        if (!dateStart || !dateEnd) {
            if (targetDiv) document.getElementById(targetDiv).innerHTML =
                '<p style="color:#d63638;">⚠️ 請先填寫訂單日期範圍</p>';
            return;
        }
        if (targetDiv) document.getElementById(targetDiv).innerHTML = '<p style="color:#999;">⏳ 查詢中...</p>';
        if (useModal) {
            document.getElementById('customer-preview-modal').style.display = 'block';
            document.getElementById('customer-preview-content').innerHTML = '<p style="color:#999;">⏳ 查詢中...</p>';
        }
        var fd = new FormData();
        fd.append('action',     'remarketing_preview_customers');
        fd.append('date_start',  dateStart);
        fd.append('date_end',    dateEnd);
        fd.append('category',    category || 'all');
        fd.append('product_id',  productId || '');
        fd.append('_wpnonce',    _previewNonce);

        fetch(_ajaxUrl, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                var html = '';
                if (data.count === 0) {
                    html = '<p style="color:#d63638;font-weight:bold;">⚠️ 查無符合條件的客戶</p>' +
                           '<p style="font-size:13px;color:#666;">請確認日期範圍內是否有「處理中」或「已完成」的訂單</p>';
                } else {
                    html = '<p style="color:#00a32a;font-weight:bold;">✓ 共 ' + data.count + ' 位客戶符合條件</p>';
                    html += '<div style="max-height:400px;overflow-y:auto;">';
                    html += '<table style="width:100%;border-collapse:collapse;font-size:13px;">';
                    html += '<thead><tr style="background:#f0f0f0;position:sticky;top:0;">';
                    html += '<th style="padding:6px 10px;border:1px solid #ddd;">#</th>';
                    html += '<th style="padding:6px 10px;border:1px solid #ddd;">姓名</th>';
                    html += '<th style="padding:6px 10px;border:1px solid #ddd;">Email</th>';
                    html += '<th style="padding:6px 10px;border:1px solid #ddd;">訂單日期</th>';
                    html += '<th style="padding:6px 10px;border:1px solid #ddd;">訂單狀態</th>';
                    html += '</tr></thead><tbody>';
                    data.customers.forEach(function(c, i) {
                        var statusColor = c.order_status === '完成' || c.order_status === 'Completed' ? '#00a32a' : '#856404';
                        html += '<tr' + (i%2===1 ? ' style="background:#f9f9f9;"' : '') + '>';
                        html += '<td style="padding:6px 10px;border:1px solid #ddd;text-align:center;">' + (i+1) + '</td>';
                        html += '<td style="padding:6px 10px;border:1px solid #ddd;">' + escHtml(c.name) + '</td>';
                        html += '<td style="padding:6px 10px;border:1px solid #ddd;">' + escHtml(c.email) + '</td>';
                        html += '<td style="padding:6px 10px;border:1px solid #ddd;">' + escHtml(c.order_date) + '</td>';
                        html += '<td style="padding:6px 10px;border:1px solid #ddd;color:' + statusColor + ';font-weight:bold;">' + escHtml(c.order_status) + '</td>';
                        html += '</tr>';
                    });
                    html += '</tbody></table></div>';
                }
                if (targetDiv) document.getElementById(targetDiv).innerHTML = html;
                if (useModal)  document.getElementById('customer-preview-content').innerHTML = html;
            })
            .catch(function(err) {
                console.error('Preview error:', err);
                var msg = '<p style="color:#d63638;">⚠️ 查詢失敗，請重試</p>';
                if (targetDiv) document.getElementById(targetDiv).innerHTML = msg;
                if (useModal)  document.getElementById('customer-preview-content').innerHTML = msg;
            });
    }

    function escHtml(str) {
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
    function closePreviewModal() {
        document.getElementById('customer-preview-modal').style.display = 'none';
    }
    function previewCampaignCustomers() {
        _doPreview(
            document.getElementById('campaign_date_start_field').value,
            document.getElementById('campaign_date_end_field').value,
            document.getElementById('campaign_category').value,
            document.getElementById('campaign_products') ? document.getElementById('campaign_products').value : '',
            'campaign-preview-result', false
        );
    }
    function previewFormCustomers() {
        _doPreview(
            document.getElementById('scheduled_date_start').value,
            document.getElementById('scheduled_date_end').value,
            document.getElementById('scheduled_category').value,
            document.getElementById('scheduled_products') ? document.getElementById('scheduled_products').value : '',
            'scheduled-preview-result', false
        );
    }
    function previewScheduledCustomers(dateStart, dateEnd, category, productId) {
        _doPreview(dateStart, dateEnd, category, productId, null, true);
    }

    document.addEventListener('DOMContentLoaded', function() {
        var modal = document.getElementById('customer-preview-modal');
        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === this) closePreviewModal();
            });
        }
    });

    function editAutomation(id) {
        var fd = new FormData();
        fd.append('action',        'remarketing_load_automation');
        fd.append('automation_id', id);
        fd.append('_wpnonce',      '<?php echo wp_create_nonce('load_automation_data'); ?>');
        fetch(_ajaxUrl, { method: 'POST', body: fd })
            .then(r => r.json()).then(data => {
                if (data.error) { alert('載入失敗'); return; }
                document.getElementById('automation_id').value         = data.id;
                document.getElementById('automation_name').value       = data.name;
                document.getElementById('automation_enabled').checked  = data.enabled == 1;
                document.getElementById('automation_date_start').value = data.date_start;
                document.getElementById('automation_date_end').value   = data.date_end;
                document.getElementById('automation_category').value   = data.category_id || 'all';
                if (data.category_id && data.category_id !== 'all') {
                    loadAutomationProducts(data.category_id);
                    setTimeout(function() {
                        if (data.product_ids) {
                            var p = JSON.parse(data.product_ids);
                            if (p.length > 0) document.getElementById('automation_products').value = p[0];
                        }
                    }, 500);
                }
                document.getElementById('day1_enabled').checked = data.day1_enabled == 1;
                document.getElementById('day1_email').value     = data.day1_email || '';
                document.getElementById('day3_enabled').checked = data.day3_enabled == 1;
                document.getElementById('day3_email').value     = data.day3_email || '';
                document.getElementById('automation-form-title').textContent = '✏️ 編輯自動化設定';
                document.getElementById('automation-form').scrollIntoView({ behavior: 'smooth' });
            }).catch(() => alert('載入失敗'));
    }
    function resetAutomationForm() {
        document.getElementById('automation-form').reset();
        document.getElementById('automation_id').value = '';
        document.getElementById('automation-form-title').textContent = '➕ 新增自動化設定';
        document.getElementById('automation-product-row').style.display = 'none';
    }

    function editScheduled(id) {
        var fd = new FormData();
        fd.append('action',       'remarketing_load_scheduled');
        fd.append('scheduled_id', id);
        fd.append('_wpnonce',     '<?php echo wp_create_nonce('load_scheduled_data'); ?>');
        fetch(_ajaxUrl, { method: 'POST', body: fd })
            .then(r => r.json()).then(data => {
                if (data.error) { alert('載入失敗'); return; }
                document.getElementById('scheduled_id').value         = data.id;
                document.getElementById('scheduled_name').value       = data.name;
                document.getElementById('scheduled_note').value       = data.note || '';
                var dtParts = (data.scheduled_at || '').split(' ');
                document.getElementById('scheduled_date').value       = dtParts[0] || '';
                document.getElementById('scheduled_time').value       = dtParts[1] ? dtParts[1].substring(0,5) : '09:00';
                document.getElementById('scheduled_date_start').value = data.date_start;
                document.getElementById('scheduled_date_end').value   = data.date_end;
                document.getElementById('scheduled_category').value   = data.category_id || 'all';
                document.getElementById('scheduled_from_name').value  = data.from_name || '';
                document.getElementById('scheduled_subject').value    = data.subject || '';
                var useTemplate = !!data.template_id;
                document.getElementById('scheduled_use_template').checked = useTemplate;
                if (useTemplate) document.getElementById('scheduled_template').value = data.template_id;
                toggleScheduledContent(useTemplate);
                if (data.category_id && data.category_id !== 'all') {
                    loadScheduledProducts(data.category_id);
                    setTimeout(function() {
                        if (data.product_ids) {
                            var p = JSON.parse(data.product_ids);
                            if (p.length > 0) document.getElementById('scheduled_products').value = p[0];
                        }
                    }, 500);
                }
                if (typeof tinymce !== 'undefined') {
                    var ed = tinymce.get('scheduled_content');
                    if (ed) ed.setContent(data.content || '');
                } else {
                    var ta = document.getElementById('scheduled_content');
                    if (ta) ta.value = data.content || '';
                }
                document.getElementById('scheduled-form-title').textContent = '✏️ 編輯預排任務';
                document.getElementById('scheduled-form').scrollIntoView({ behavior: 'smooth' });
            }).catch(() => alert('載入失敗'));
    }
    function resetScheduledForm() {
        document.getElementById('scheduled-form').reset();
        document.getElementById('scheduled_id').value = '';
        document.getElementById('scheduled-form-title').textContent = '➕ 新增預排發送任務';
        document.getElementById('scheduled-product-row').style.display = 'none';
        toggleScheduledContent(false);
        if (typeof tinymce !== 'undefined') {
            var ed = tinymce.get('scheduled_content');
            if (ed) ed.setContent('');
        }
    }
    function toggleScheduledContent(useTemplate) {
        ['scheduled-subject-row','scheduled-content-row'].forEach(function(id) {
            var el = document.getElementById(id);
            if (el) el.style.display = useTemplate ? 'none' : 'table-row';
        });
    }
    </script>
    <?php
}
}

// ===== 5. 執行預排任務核心函數 =====
if (!function_exists('remarketing_execute_scheduled')) {
function remarketing_execute_scheduled($scheduled_id, $force = false) {
    global $wpdb;
    $table = $wpdb->prefix . 'remarketing_scheduled';

    $task = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $scheduled_id));
    if (!$task) return array('success' => false, 'message' => '找不到任務');
    if (!$force && $task->status !== 'pending') return array('success' => false, 'message' => '任務狀態非 pending');

    $product_ids = !empty($task->product_ids) ? json_decode($task->product_ids, true) : array();
    $customers   = get_campaign_customer_list($task->date_start, $task->date_end, $task->category_id ?: 'all', $product_ids);

    if (empty($customers)) {
        $wpdb->update($table, array(
            'status'     => 'failed',
            'sent_at'    => current_time('mysql'),
            'sent_count' => 0
        ), array('id' => $scheduled_id));
        log_scheduled_action("預排任務「{$task->name}」執行完畢，查無符合客戶（處理中/已完成），標記為失敗", $scheduled_id);
        return array('success' => false, 'message' => '查無符合條件的客戶（僅篩選處理中/已完成訂單）');
    }

    $subject   = $task->subject;
    $content   = $task->content;
    $from_name = $task->from_name ?: get_bloginfo('name');

    if (!empty($task->template_id)) {
        $emails = get_option('custom_emails_list', array());
        if (isset($emails[$task->template_id])) {
            $ed        = $emails[$task->template_id];
            $subject   = $ed['subject'];
            $content   = $ed['content'];
            $from_name = !empty($ed['from_name']) ? $ed['from_name'] : $from_name;
        }
    }

    $campaign_id = 'scheduled_' . $scheduled_id . '_' . time();
    $sent_count  = 0;

    foreach ($customers as $customer) {
        $email_content = str_replace(
            array('{customer_name}', '{customer_email}'),
            array($customer['name'], $customer['email']),
            $content
        );
        update_option('_temp_custom_email_from_name', $from_name, false);
        add_filter('wp_mail_from_name', 'custom_email_set_from_name');
        add_filter('wp_mail_content_type', 'custom_email_set_content_type');
        if (wp_mail($customer['email'], $subject, $email_content)) {
            log_email_sent($customer['email'], 'scheduled', $subject, $campaign_id);
            $sent_count++;
        }
        remove_filter('wp_mail_from_name', 'custom_email_set_from_name');
        remove_filter('wp_mail_content_type', 'custom_email_set_content_type');
        delete_option('_temp_custom_email_from_name');
    }

    $wpdb->update($table, array(
        'status'     => 'sent',
        'sent_at'    => current_time('mysql'),
        'sent_count' => $sent_count
    ), array('id' => $scheduled_id));

    $actor = $force ? (wp_get_current_user()->user_login ?: 'admin') : 'system (cron)';
    log_scheduled_action(
        "預排任務「{$task->name}」由「{$actor}」執行，成功發送 {$sent_count} 封（共 " . count($customers) . " 位客戶）",
        $scheduled_id
    );

    return array('success' => true, 'count' => $sent_count);
}
}

// ===== 6. Cron：每小時檢查預排任務 =====
add_action('remarketing_scheduled_check', 'remarketing_check_scheduled_tasks');
if (!function_exists('remarketing_check_scheduled_tasks')) {
function remarketing_check_scheduled_tasks() {
    global $wpdb;
    $tasks = $wpdb->get_results($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}remarketing_scheduled WHERE status = 'pending' AND scheduled_at <= %s",
        current_time('mysql')
    ));
    foreach ($tasks as $task) {
        remarketing_execute_scheduled($task->id, false);
    }
}
}

// ===== 7. 自動化 Cron（Day1/Day3）=====
add_action('remarketing_automation_daily', 'remarketing_automation_cron');
if (!function_exists('remarketing_automation_cron')) {
function remarketing_automation_cron() {
    global $wpdb;
    $automations = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}remarketing_automation WHERE enabled = 1");
    if (empty($automations)) return;

    foreach ($automations as $automation) {
        $today       = date('Y-m-d');
        $product_ids = !empty($automation->product_ids) ? json_decode($automation->product_ids, true) : array();

        if ($automation->day1_enabled && !empty($automation->day1_email)) {
            if ($today === date('Y-m-d', strtotime($automation->date_end . ' +1 day'))) {
                $customers = get_campaign_customer_list($automation->date_start, $automation->date_end, $automation->category_id ?: 'all', $product_ids);
                if (!empty($customers)) {
                    $emails = get_option('custom_emails_list', array());
                    if (isset($emails[$automation->day1_email])) {
                        $ed = $emails[$automation->day1_email];
                        send_remarketing_campaign($customers, $ed['subject'], $ed['from_name'] ?: get_bloginfo('name'), $ed['content']);
                    }
                }
            }
        }

        if ($automation->day3_enabled && !empty($automation->day3_email)) {
            if ($today === date('Y-m-d', strtotime($automation->date_end . ' +3 days'))) {
                $customers = get_campaign_customer_list($automation->date_start, $automation->date_end, $automation->category_id ?: 'all', $product_ids);
                if (!empty($customers)) {
                    $emails = get_option('custom_emails_list', array());
                    if (isset($emails[$automation->day3_email])) {
                        $ed = $emails[$automation->day3_email];
                        send_remarketing_campaign($customers, $ed['subject'], $ed['from_name'] ?: get_bloginfo('name'), $ed['content']);
                    }
                }
            }
        }
    }
}
}

// ===== 8. 排程註冊 =====
add_filter('cron_schedules', 'remarketing_add_hourly_schedule');
if (!function_exists('remarketing_add_hourly_schedule')) {
function remarketing_add_hourly_schedule($schedules) {
    if (!isset($schedules['hourly'])) {
        $schedules['hourly'] = array('interval' => 3600, 'display' => '每小時');
    }
    return $schedules;
}
}

if (!wp_next_scheduled('remarketing_scheduled_check')) {
    wp_schedule_event(time(), 'hourly', 'remarketing_scheduled_check');
}
if (!wp_next_scheduled('remarketing_automation_daily')) {
    wp_schedule_event(time(), 'daily', 'remarketing_automation_daily');
}

// ===== 9. AJAX 處理（標準 wp_ajax_ 方式）=====
add_action('wp_ajax_remarketing_get_products',      'remarketing_ajax_get_products');
add_action('wp_ajax_remarketing_preview_customers', 'remarketing_ajax_preview_customers');
add_action('wp_ajax_remarketing_load_automation',   'remarketing_ajax_load_automation');
add_action('wp_ajax_remarketing_load_scheduled',    'remarketing_ajax_load_scheduled');

if (!function_exists('remarketing_ajax_get_products')) {
function remarketing_ajax_get_products() {
    check_ajax_referer('get_products_by_category', '_wpnonce');
    $products = get_products_by_category(sanitize_text_field($_POST['category_id']));
    foreach ($products as $p) {
        echo '<option value="' . $p->ID . '">' . esc_html($p->post_title) . '</option>';
    }
    wp_die();
}
}

if (!function_exists('remarketing_ajax_preview_customers')) {
function remarketing_ajax_preview_customers() {
    check_ajax_referer('preview_customers', '_wpnonce');

    $date_start  = sanitize_text_field($_POST['date_start']);
    $date_end    = sanitize_text_field($_POST['date_end']);
    $category    = sanitize_text_field($_POST['category']) ?: 'all';
    $product_id  = !empty($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $product_ids = $product_id > 0 ? array($product_id) : array();

    $customers = get_campaign_customer_list($date_start, $date_end, $category, $product_ids);

    wp_send_json(array(
        'count'     => count($customers),
        'customers' => $customers
    ));
}
}

if (!function_exists('remarketing_ajax_load_automation')) {
function remarketing_ajax_load_automation() {
    check_ajax_referer('load_automation_data', '_wpnonce');
    global $wpdb;
    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}remarketing_automation WHERE id = %d",
        intval($_POST['automation_id'])
    ));
    wp_send_json($row ?: array('error' => 'Not found'));
}
}

if (!function_exists('remarketing_ajax_load_scheduled')) {
function remarketing_ajax_load_scheduled() {
    check_ajax_referer('load_scheduled_data', '_wpnonce');
    global $wpdb;
    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}remarketing_scheduled WHERE id = %d",
        intval($_POST['scheduled_id'])
    ));
    wp_send_json($row ?: array('error' => 'Not found'));
}
}
