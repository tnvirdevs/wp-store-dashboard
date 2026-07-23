<?php defined( 'ABSPATH' ) || exit; ?>

<div class="wrap wsd-settings-wrap">
    <h1 class="wsd-settings-title">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
        <?php esc_html_e( 'WP Store Dashboard — Settings', 'wp-store-dashboard' ); ?>
    </h1>

    <?php settings_errors(); ?>

    <form method="post" action="options.php" class="wsd-settings-form">
        <?php settings_fields( 'wsd_settings_group' ); ?>

        <div class="wsd-settings-section">
            <div class="wsd-settings-section-header">
                <h2><?php esc_html_e( 'Traffic Tracking', 'wp-store-dashboard' ); ?></h2>
                <p><?php esc_html_e( 'Choose how visitor data is collected. You can switch at any time.', 'wp-store-dashboard' ); ?></p>
            </div>
            <?php do_settings_fields( 'wsd-settings', 'wsd_tracking_section' ); ?>
        </div>

        <div class="wsd-settings-section">
            <div class="wsd-settings-section-header">
                <h2><?php esc_html_e( 'Performance & Data', 'wp-store-dashboard' ); ?></h2>
                <p><?php esc_html_e( 'Control caching, data retention, and abandoned cart detection.', 'wp-store-dashboard' ); ?></p>
            </div>
            <?php do_settings_fields( 'wsd-settings', 'wsd_performance_section' ); ?>
        </div>

        <div class="wsd-settings-actions">
            <?php submit_button( __( 'Save Settings', 'wp-store-dashboard' ), 'wsd-save-btn', 'submit', false ); ?>
            <button type="button" id="wsd-flush-cache" class="button wsd-flush-btn">
                <?php esc_html_e( '🗑 Flush Cache', 'wp-store-dashboard' ); ?>
            </button>
        </div>
    </form>

    <!-- Database info -->
    <div class="wsd-settings-section wsd-db-info">
        <div class="wsd-settings-section-header">
            <h2><?php esc_html_e( 'Database Info', 'wp-store-dashboard' ); ?></h2>
        </div>
        <?php
        global $wpdb;
        $tables = [
            $wpdb->prefix . 'wsd_visits'          => __( 'Visit Log', 'wp-store-dashboard' ),
            $wpdb->prefix . 'wsd_sessions'         => __( 'Sessions', 'wp-store-dashboard' ),
            $wpdb->prefix . 'wsd_abandoned_carts'  => __( 'Abandoned Carts', 'wp-store-dashboard' ),
        ];
        echo '<table class="widefat wsd-info-table"><thead><tr><th>' . esc_html__( 'Table', 'wp-store-dashboard' ) . '</th><th>' . esc_html__( 'Rows', 'wp-store-dashboard' ) . '</th></tr></thead><tbody>';
        foreach ( $tables as $table => $label ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}`" );
            echo '<tr><td>' . esc_html( $label ) . ' <code>' . esc_html( $table ) . '</code></td><td>' . esc_html( number_format_i18n( $count ) ) . '</td></tr>';
        }
        echo '</tbody></table>';
        ?>
        <p class="description">
            <?php esc_html_e( 'Plugin version:', 'wp-store-dashboard' ); ?> <strong><?php echo esc_html( WSD_VERSION ); ?></strong> &nbsp;|&nbsp;
            <?php esc_html_e( 'DB schema:', 'wp-store-dashboard' ); ?> <strong><?php echo esc_html( get_option( 'wsd_db_version', '—' ) ); ?></strong>
        </p>
    </div>
</div>

<script>
document.getElementById('wsd-flush-cache').addEventListener('click', function() {
    var btn = this;
    btn.disabled = true;
    btn.textContent = '<?php echo esc_js( __( 'Flushing...', 'wp-store-dashboard' ) ); ?>';
    fetch('<?php echo esc_url( rest_url( 'wsd/v1/cache/flush' ) ); ?>', {
        method: 'POST',
        headers: {
            'X-WP-Nonce': '<?php echo esc_js( wp_create_nonce( 'wp_rest' ) ); ?>',
            'Content-Type': 'application/json'
        }
    })
    .then(r => r.json())
    .then(() => { btn.textContent = '<?php echo esc_js( __( '✅ Cache flushed!', 'wp-store-dashboard' ) ); ?>'; setTimeout(() => { btn.disabled = false; btn.textContent = '<?php echo esc_js( __( '🗑 Flush Cache', 'wp-store-dashboard' ) ); ?>'; }, 2000); })
    .catch(() => { btn.textContent = '<?php echo esc_js( __( '❌ Error', 'wp-store-dashboard' ) ); ?>'; btn.disabled = false; });
});

// Toggle GA4 fields
document.querySelectorAll('[name="wsd_tracker_type"]').forEach(function(radio) {
    radio.addEventListener('change', function() {
        var show = this.value === 'ga4';
        document.querySelectorAll('.wsd-ga4-field').forEach(function(el) {
            el.style.display = show ? '' : 'none';
        });
        document.querySelectorAll('.wsd-radio-option').forEach(function(el) {
            el.classList.toggle('active', el.querySelector('input').checked);
        });
    });
});
</script>
