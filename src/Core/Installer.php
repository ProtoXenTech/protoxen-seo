<?php

namespace ProtoXen\SEO\Core;

defined('ABSPATH') || exit;

/**
 * Database table installer and schema version manager.
 */
final class Installer
{
    public const DB_VERSION = '1.2.0';

    public static function maybe_upgrade(): void
    {
        $installed = (string) get_option('protoxen_seo_db_version', '');
        if ($installed === self::DB_VERSION) {
            return;
        }
        self::install_tables();
        Options::ensure_defaults();
        update_option('protoxen_seo_db_version', self::DB_VERSION, true);
    }

    public static function install_tables(): void
    {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();
        $redirects_table = $wpdb->prefix . 'protoxen_seo_redirects';
        $logs_table      = $wpdb->prefix . 'protoxen_seo_404_logs';
        $links_table     = $wpdb->prefix . 'protoxen_seo_links';

        $sql_redirects = "CREATE TABLE {$redirects_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            source_url varchar(500) NOT NULL,
            target_url varchar(500) NOT NULL DEFAULT '',
            match_type varchar(20) NOT NULL DEFAULT 'exact',
            status_code smallint(4) unsigned NOT NULL DEFAULT 301,
            hits bigint(20) unsigned NOT NULL DEFAULT 0,
            last_accessed datetime NULL DEFAULT NULL,
            status varchar(20) NOT NULL DEFAULT 'active',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY source_url (source_url(191)),
            KEY status (status)
        ) {$charset_collate};";

        $sql_logs = "CREATE TABLE {$logs_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            uri varchar(500) NOT NULL,
            referrer varchar(500) NOT NULL DEFAULT '',
            user_agent varchar(300) NOT NULL DEFAULT '',
            hits bigint(20) unsigned NOT NULL DEFAULT 1,
            last_accessed datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY uri (uri(191)),
            KEY last_accessed (last_accessed)
        ) {$charset_collate};";

        $sql_links = "CREATE TABLE {$links_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            post_id bigint(20) unsigned NOT NULL,
            target_post_id bigint(20) unsigned NOT NULL DEFAULT 0,
            url varchar(500) NOT NULL,
            type varchar(20) NOT NULL DEFAULT 'internal',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY post_id (post_id),
            KEY target_post_id (target_post_id),
            KEY type (type)
        ) {$charset_collate};";

        dbDelta($sql_redirects);
        dbDelta($sql_logs);
        dbDelta($sql_links);
    }
}
