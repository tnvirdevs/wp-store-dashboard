<?php
namespace WPStoreDashboard\Core;
defined( 'ABSPATH' ) || exit;

class Database {

    public static function install() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $p = $wpdb->prefix;

        dbDelta( "CREATE TABLE {$p}wsd_sessions (
            id           BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            session_hash CHAR(64)            NOT NULL,
            ip_hash      CHAR(64)            NOT NULL,
            device_type  VARCHAR(20)         NOT NULL DEFAULT 'desktop',
            browser      VARCHAR(50)         NOT NULL DEFAULT '',
            is_returning TINYINT(1)          NOT NULL DEFAULT 0,
            first_visit  DATETIME            NOT NULL,
            last_seen    DATETIME            NOT NULL,
            page_count   SMALLINT UNSIGNED   NOT NULL DEFAULT 1,
            PRIMARY KEY  (id),
            UNIQUE KEY   session_hash (session_hash),
            KEY          first_visit  (first_visit)
        ) $charset;" );

        dbDelta( "CREATE TABLE {$p}wsd_visits (
            id           BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            session_hash CHAR(64)            NOT NULL,
            page_url     VARCHAR(500)        NOT NULL DEFAULT '',
            referrer     VARCHAR(500)        NOT NULL DEFAULT '',
            visited_at   DATETIME            NOT NULL,
            PRIMARY KEY  (id),
            KEY          session_hash (session_hash),
            KEY          visited_at   (visited_at)
        ) $charset;" );

        dbDelta( "CREATE TABLE {$p}wsd_abandoned_carts (
            id             BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            session_id     VARCHAR(255)        NOT NULL DEFAULT '',
            user_id        BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            user_email     VARCHAR(200)        NOT NULL DEFAULT '',
            cart_total     DECIMAL(15,4)       NOT NULL DEFAULT 0,
            cart_contents  LONGTEXT            NOT NULL,
            status         VARCHAR(20)         NOT NULL DEFAULT 'active',
            created_at     DATETIME            NOT NULL,
            updated_at     DATETIME            NOT NULL,
            recovered_at   DATETIME                     DEFAULT NULL,
            PRIMARY KEY    (id),
            UNIQUE KEY     session_id  (session_id(191)),
            KEY            status      (status),
            KEY            updated_at  (updated_at)
        ) $charset;" );

        update_option( 'wsd_db_version', WSD_DB_VERSION );
    }

    public static function table( $name ) {
        global $wpdb;
        return $wpdb->prefix . 'wsd_' . $name;
    }
}
