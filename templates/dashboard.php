<?php defined( 'ABSPATH' ) || exit; ?>

<div id="wsd-app">

    <!-- HEADER -->
    <div class="wsd-header">
        <div class="wsd-header-left">
            <div class="wsd-logo-mark">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
            </div>
            <span class="wsd-title">Store Dashboard</span>
            <span class="wsd-site-pill"><?php echo esc_html( get_bloginfo('name') ); ?></span>
        </div>
        <div class="wsd-header-right">
            <div class="wsd-period-selector" role="group">
                <button class="wsd-period-btn" data-period="24h">24h</button>
                <button class="wsd-period-btn active" data-period="7d">7 days</button>
                <button class="wsd-period-btn" data-period="30d">30 days</button>
            </div>
            <button class="wsd-refresh-btn" id="wsd-refresh" title="Refresh">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
            </button>
        </div>
    </div>

    <div id="wsd-global-error" class="wsd-global-error" style="display:none;margin-top:16px"></div>

    <!-- KPI CARDS -->
    <div class="wsd-kpi-grid">
        <div class="wsd-kpi-card wsd-animate" data-type="revenue">
            <div class="wsd-kpi-top">
                <span class="wsd-kpi-label">Revenue</span>
                <div class="wsd-kpi-icon" data-type="revenue">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                </div>
            </div>
            <div class="wsd-kpi-value" data-field="revenue">—</div>
            <div class="wsd-kpi-sub" data-field="revenue-sub">&nbsp;</div>
        </div>

        <div class="wsd-kpi-card wsd-animate" data-type="orders">
            <div class="wsd-kpi-top">
                <span class="wsd-kpi-label">Orders</span>
                <div class="wsd-kpi-icon" data-type="orders">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                </div>
            </div>
            <div class="wsd-kpi-value" data-field="orders">—</div>
            <div class="wsd-kpi-sub" data-field="orders-sub">&nbsp;</div>
        </div>

        <div class="wsd-kpi-card wsd-animate" data-type="visitors">
            <div class="wsd-kpi-top">
                <span class="wsd-kpi-label">Visitors</span>
                <div class="wsd-kpi-icon" data-type="visitors">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
            </div>
            <div class="wsd-kpi-value" data-field="visitors">—</div>
            <div class="wsd-kpi-sub" data-field="visitors-sub">&nbsp;</div>
        </div>

        <div class="wsd-kpi-card wsd-animate" data-type="abandoned">
            <div class="wsd-kpi-top">
                <span class="wsd-kpi-label">Abandoned Carts</span>
                <div class="wsd-kpi-icon" data-type="abandoned">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/><line x1="17" y1="9" x2="11" y2="15"/><line x1="11" y1="9" x2="17" y2="15"/></svg>
                </div>
            </div>
            <div class="wsd-kpi-value" data-field="abandoned">—</div>
            <div class="wsd-kpi-sub" data-field="abandoned-sub">&nbsp;</div>
        </div>
    </div>

    <!-- CHARTS ROW 1 -->
    <div class="wsd-gap"></div>
    <div class="wsd-charts-row wsd-animate" style="animation-delay:.2s">
        <div class="wsd-card wsd-card--chart">
            <div class="wsd-card-header">
                <span class="wsd-card-title">Revenue &amp; Orders</span>
                <div class="wsd-chart-legend">
                    <span><span class="wsd-legend-dot wsd-legend-dot--revenue"></span>Revenue</span>
                    <span><span class="wsd-legend-dot wsd-legend-dot--orders"></span>Orders</span>
                </div>
            </div>
            <div class="wsd-chart-wrap">
                <canvas id="wsd-revenue-chart"></canvas>
            </div>
        </div>
        <div class="wsd-card wsd-card--donut">
            <div class="wsd-card-header">
                <span class="wsd-card-title">Order Status</span>
            </div>
            <div class="wsd-donut-wrap">
                <canvas id="wsd-status-chart"></canvas>
                <div class="wsd-donut-center">
                    <span class="wsd-donut-total" id="wsd-donut-total">—</span>
                    <span class="wsd-donut-label">total</span>
                </div>
            </div>
            <div class="wsd-status-legend" id="wsd-status-legend"></div>
        </div>
    </div>

    <!-- CHARTS ROW 2 -->
    <div class="wsd-gap"></div>
    <div class="wsd-charts-row wsd-animate" style="animation-delay:.3s">
        <div class="wsd-card wsd-card--chart">
            <div class="wsd-card-header">
                <span class="wsd-card-title">Traffic</span>
                <div class="wsd-chart-legend">
                    <span><span class="wsd-legend-dot wsd-legend-dot--visitors"></span>Sessions</span>
                </div>
            </div>
            <div class="wsd-chart-wrap">
                <canvas id="wsd-traffic-chart"></canvas>
            </div>
        </div>
        <div class="wsd-card">
            <div class="wsd-card-header">
                <span class="wsd-card-title">Visitors</span>
            </div>
            <div class="wsd-visitor-stats" id="wsd-visitor-stats">
                <div class="wsd-visitor-stat new">
                    <div class="wsd-visitor-stat-value">—</div>
                    <div class="wsd-visitor-stat-label">New</div>
                </div>
                <div class="wsd-visitor-stat return">
                    <div class="wsd-visitor-stat-value">—</div>
                    <div class="wsd-visitor-stat-label">Returning</div>
                </div>
            </div>
            <div class="wsd-devices-header">Devices</div>
            <div class="wsd-device-bars" id="wsd-device-bars">
                <?php foreach(['Desktop','Mobile','Tablet'] as $d): ?>
                <div class="wsd-device-bar">
                    <span class="wsd-device-bar-label"><?php echo $d; ?></span>
                    <div class="wsd-device-bar-track"><div class="wsd-device-bar-fill <?php echo strtolower($d); ?>" style="width:0%"></div></div>
                    <span class="wsd-device-bar-pct">0%</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- RECENT ORDERS -->
    <div class="wsd-gap"></div>
    <div class="wsd-row wsd-animate" style="animation-delay:.35s">
        <div class="wsd-card wsd-table-card">
            <div class="wsd-card-header">
                <span class="wsd-card-title">Recent Orders</span>
                <a href="<?php echo esc_url( admin_url('edit.php?post_type=shop_order') ); ?>" class="wsd-view-all">
                    View all
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            </div>
            <div class="wsd-table-wrap">
                <table class="wsd-table">
                    <thead><tr>
                        <th>Order</th><th>Customer</th><th>Items</th>
                        <th>Total</th><th>Status</th><th>Date</th>
                    </tr></thead>
                    <tbody id="wsd-orders-tbody">
                        <tr><td colspan="6" class="wsd-table-empty">Loading orders…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ABANDONED CARTS -->
    <div class="wsd-gap"></div>
    <div class="wsd-row wsd-animate" style="animation-delay:.4s">
        <div class="wsd-card wsd-table-card">
            <div class="wsd-card-header">
                <span class="wsd-card-title">Abandoned Carts</span>
                <div class="wsd-recovery-pill" id="wsd-recovery-rate">
                    Recovery rate: <strong>0%</strong>
                </div>
            </div>
            <div class="wsd-table-wrap">
                <table class="wsd-table">
                    <thead><tr>
                        <th>Customer</th><th>Cart Value</th><th>Status</th><th>Last Active</th>
                    </tr></thead>
                    <tbody id="wsd-abandoned-tbody">
                        <tr><td colspan="4" class="wsd-table-empty">Loading…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <div class="wsd-footer">
        <span id="wsd-last-updated" style="display:flex;align-items:center;gap:6px">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            <span id="wsd-updated-text">—</span>
        </span>
        <a href="<?php echo esc_url( admin_url('admin.php?page=wsd-settings') ); ?>" class="wsd-settings-link">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.07 4.93l-1.41 1.41M4.93 4.93l1.41 1.41M19.07 19.07l-1.41-1.41M4.93 19.07l1.41-1.41M12 2v2M12 20v2M2 12h2M20 12h2"/></svg>
            Settings
        </a>
    </div>

</div>
