/**
 * WP Store Dashboard — dashboard.js v2.0
 * Premium UI: staggered loads, fixed charts, clean data rendering
 */
(function () {
    'use strict';
    if (typeof WSD === 'undefined') return;

    var state = { period: '7d', loading: false, charts: {} };

    /* ── Boot ──────────────────────────────────────────────────────────────── */
    document.addEventListener('DOMContentLoaded', function () {
        bindPeriodButtons();
        document.getElementById('wsd-refresh').addEventListener('click', function () {
            if (!state.loading) loadAll();
        });
        loadAll();
    });

    /* ── Period buttons ────────────────────────────────────────────────────── */
    function bindPeriodButtons() {
        document.querySelectorAll('.wsd-period-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (state.loading) return;
                document.querySelectorAll('.wsd-period-btn').forEach(function (b) { b.classList.remove('active'); });
                this.classList.add('active');
                state.period = this.dataset.period;
                loadAll();
            });
        });
    }

    /* ── Master load ───────────────────────────────────────────────────────── */
    function loadAll() {
        setLoading(true);
        hideError();
        var p = state.period;

        Promise.all([
            api('overview?period=' + p),
            api('orders/chart?period=' + p),
            api('traffic/chart?period=' + p),
            api('orders/recent?limit=10'),
            api('abandoned/recent?limit=10'),
        ]).then(function (res) {
            renderKpis(res[0]);
            renderRevenueChart(res[1].chart || []);
            renderStatusDonut(res[0].orders || {});
            renderTrafficChart(res[2].chart || []);
            renderVisitors(res[0].traffic || {});
            renderOrdersTable(res[3].orders || []);
            renderAbandonedTable(res[4].carts || [], res[0].abandoned || {});
            setUpdated();
        }).catch(function (e) {
            showError('Could not load dashboard data. ' + (e.message || ''));
        }).finally(function () {
            setLoading(false);
        });
    }

    /* ── API ───────────────────────────────────────────────────────────────── */
    function api(path) {
        return fetch(WSD.restUrl + path, {
            headers: { 'X-WP-Nonce': WSD.nonce }
        }).then(function (r) {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        });
    }

    /* ── KPI Cards ─────────────────────────────────────────────────────────── */
    function renderKpis(data) {
        var o = data.orders   || {};
        var t = data.traffic  || {};
        var a = data.abandoned|| {};

        setText('revenue',      fmtCurrency(o.total_revenue || 0));
        setText('revenue-sub',  (o.total_items_sold || 0) + ' items sold · AOV ' + fmtCurrency(o.avg_order_value || 0));
        setText('orders',       fmt(o.total_orders || 0));
        setText('orders-sub',   buildStatusSub(o.by_status || {}));
        setText('visitors',     fmt(t.total_sessions || 0));
        setText('visitors-sub', fmt(t.new_visitors || 0) + ' new · ' + fmt(t.returning_visitors || 0) + ' returning');
        setText('abandoned',    fmt(a.abandoned_count || 0));
        setText('abandoned-sub','Recovery rate: ' + (a.recovery_rate || 0) + '%');
    }

    function buildStatusSub(s) {
        var parts = [];
        if (s.completed)  parts.push(s.completed  + ' completed');
        if (s.processing) parts.push(s.processing + ' processing');
        if (s.pending)    parts.push(s.pending    + ' pending');
        return parts.length ? parts.join(' · ') : 'No orders yet';
    }

    /* ── Revenue + Orders Chart ────────────────────────────────────────────── */
    function renderRevenueChart(data) {
        var ctx = document.getElementById('wsd-revenue-chart');
        if (!ctx) return;

        var labels   = data.map(function (d) { return d.label; });
        var revenues = data.map(function (d) { return Math.max(0, d.revenue || 0); });
        var orders   = data.map(function (d) { return Math.max(0, d.orders  || 0); });

        var maxRev  = Math.max.apply(null, revenues) || 10;
        var maxOrd  = Math.max.apply(null, orders)   || 5;

        if (state.charts.revenue) {
            state.charts.revenue.data.labels            = labels;
            state.charts.revenue.data.datasets[0].data  = revenues;
            state.charts.revenue.data.datasets[1].data  = orders;
            state.charts.revenue.options.scales.y.max   = maxRev * 1.15;
            state.charts.revenue.options.scales.y1.max  = maxOrd * 1.15;
            state.charts.revenue.update('none');
            return;
        }

        state.charts.revenue = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Revenue', data: revenues, yAxisID: 'y',
                        borderColor: '#059669', borderWidth: 2.5,
                        backgroundColor: function(ctx2) {
                            var g = ctx2.chart.ctx.createLinearGradient(0,0,0,200);
                            g.addColorStop(0,'rgba(5,150,105,.15)');
                            g.addColorStop(1,'rgba(5,150,105,.01)');
                            return g;
                        },
                        fill: true, tension: .4,
                        pointBackgroundColor: '#059669',
                        pointRadius: 3, pointHoverRadius: 6,
                    },
                    {
                        label: 'Orders', data: orders, yAxisID: 'y1',
                        borderColor: '#2563EB', borderWidth: 2,
                        backgroundColor: 'transparent',
                        fill: false, tension: .4,
                        borderDash: [4,3],
                        pointBackgroundColor: '#2563EB',
                        pointRadius: 3, pointHoverRadius: 6,
                    },
                ],
            },
            options: lineOpts({
                scales: {
                    y:  { position:'left',  min:0, max: maxRev*1.15, grid:{color:'#F0F2F7'}, ticks:{color:'#9CA3AF',font:{size:11},callback:function(v){return WSD.currency+fmtK(v);}}},
                    y1: { position:'right', min:0, max: maxOrd*1.15, grid:{display:false},   ticks:{color:'#9CA3AF',font:{size:11},stepSize:1}},
                },
            }),
        });
    }

    /* ── Status Donut ──────────────────────────────────────────────────────── */
    function renderStatusDonut(orders) {
        var ctx = document.getElementById('wsd-status-chart');
        if (!ctx) return;

        var map = {
            completed:  {label:'Completed',  color:'#059669'},
            processing: {label:'Processing', color:'#2563EB'},
            pending:    {label:'Pending',     color:'#D97706'},
            cancelled:  {label:'Cancelled',   color:'#E11D48'},
            refunded:   {label:'Refunded',    color:'#94A3B8'},
            on_hold:    {label:'On Hold',     color:'#7C3AED'},
        };

        var s = orders.by_status || {};
        var labels=[], vals=[], colors=[];
        Object.keys(map).forEach(function(k){
            if((s[k]||0)>0){ labels.push(map[k].label); vals.push(s[k]); colors.push(map[k].color); }
        });

        var el = document.getElementById('wsd-donut-total');
        if (el) el.textContent = fmt(orders.total_orders||0);

        var legend = document.getElementById('wsd-status-legend');
        if (legend) {
            if (!labels.length) {
                legend.innerHTML = '<p class="wsd-no-data-msg">No orders yet</p>';
            } else {
                legend.innerHTML = labels.map(function(l,i){
                    return '<div class="wsd-status-item"><span class="wsd-status-item-left"><span class="wsd-status-dot" style="background:'+colors[i]+'"></span>'+l+'</span><span class="wsd-status-count">'+vals[i]+'</span></div>';
                }).join('');
            }
        }

        if (!vals.length) vals=[1], labels=['No data'], colors=['#E4E7EE'];

        if (state.charts.status) {
            state.charts.status.data.labels=labels;
            state.charts.status.data.datasets[0].data=vals;
            state.charts.status.data.datasets[0].backgroundColor=colors;
            state.charts.status.update('none');
            return;
        }

        state.charts.status = new Chart(ctx, {
            type: 'doughnut',
            data: { labels:labels, datasets:[{data:vals, backgroundColor:colors, borderWidth:2, borderColor:'#fff', hoverBorderWidth:3}] },
            options: {
                responsive:true, maintainAspectRatio:true, cutout:'74%',
                plugins:{
                    legend:{display:false},
                    tooltip:{callbacks:{label:function(c){return ' '+c.label+': '+c.raw;}},
                        backgroundColor:'#0D1B2A',padding:10,cornerRadius:8,
                        titleColor:'#F9FAFB',bodyColor:'#D1D5DB',boxPadding:4}
                },
                animation:{animateRotate:true,duration:600}
            }
        });
    }

    /* ── Traffic Chart ─────────────────────────────────────────────────────── */
    function renderTrafficChart(data) {
        var ctx = document.getElementById('wsd-traffic-chart');
        if (!ctx) return;

        var labels = data.map(function(d){return d.label||d.dimension||'';});
        var vals   = data.map(function(d){return Math.max(0,d.value||d.sessions||0);});
        var maxVal = Math.max.apply(null,vals)||5;

        if (state.charts.traffic) {
            state.charts.traffic.data.labels=labels;
            state.charts.traffic.data.datasets[0].data=vals;
            state.charts.traffic.options.scales.y.max=maxVal*1.15;
            state.charts.traffic.update('none');
            return;
        }

        state.charts.traffic = new Chart(ctx, {
            type: 'bar',
            data: {
                labels:labels,
                datasets:[{
                    label:'Sessions', data:vals,
                    backgroundColor:'rgba(124,58,237,.15)',
                    borderColor:'#7C3AED', borderWidth:1.5,
                    borderRadius:4, borderSkipped:false,
                    hoverBackgroundColor:'rgba(124,58,237,.25)',
                }]
            },
            options: lineOpts({
                scales:{
                    y:{min:0, max:maxVal*1.15, grid:{color:'#F0F2F7'}, ticks:{color:'#9CA3AF',font:{size:11},stepSize:1}},
                },
            }),
        });
    }

    /* ── Visitors panel ────────────────────────────────────────────────────── */
    function renderVisitors(t) {
        var el = document.getElementById('wsd-visitor-stats');
        if (el) {
            el.innerHTML =
                '<div class="wsd-visitor-stat new"><div class="wsd-visitor-stat-value">'+fmt(t.new_visitors||0)+'</div><div class="wsd-visitor-stat-label">New</div></div>' +
                '<div class="wsd-visitor-stat return"><div class="wsd-visitor-stat-value">'+fmt(t.returning_visitors||0)+'</div><div class="wsd-visitor-stat-label">Returning</div></div>';
        }
        var d = t.devices || {desktop:0,mobile:0,tablet:0};
        var tot = (d.desktop+d.mobile+d.tablet)||1;
        ['desktop','mobile','tablet'].forEach(function(type){
            var pct = Math.round((d[type]||0)/tot*100);
            var bar = document.querySelector('.wsd-device-bar-fill.'+type);
            var lbl = bar && bar.closest('.wsd-device-bar').querySelector('.wsd-device-bar-pct');
            if (bar) bar.style.width = pct+'%';
            if (lbl) lbl.textContent = pct+'%';
        });
    }

    /* ── Orders table ──────────────────────────────────────────────────────── */
    function renderOrdersTable(orders) {
        var tb = document.getElementById('wsd-orders-tbody');
        if (!tb) return;
        if (!orders.length) {
            tb.innerHTML = '<tr><td colspan="6" class="wsd-table-empty">No orders in this period</td></tr>';
            return;
        }
        tb.innerHTML = orders.map(function(o){
            var link = o.edit_url
                ? '<a href="'+esc(o.edit_url)+'" class="wsd-order-id">#'+esc(o.number)+'</a>'
                : '<span class="wsd-order-id">#'+esc(o.number)+'</span>';
            return '<tr>'+
                '<td>'+link+'</td>'+
                '<td class="wsd-customer">'+esc(o.customer)+'</td>'+
                '<td>'+esc(o.items)+'</td>'+
                '<td class="wsd-amount">'+fmtCurrency(o.total)+'</td>'+
                '<td><span class="wsd-badge wsd-badge-'+esc(o.status)+'">'+esc(o.status)+'</span></td>'+
                '<td class="wsd-date-cell">'+esc((o.date||'').split(' ')[0])+'</td>'+
                '</tr>';
        }).join('');
    }

    /* ── Abandoned table ───────────────────────────────────────────────────── */
    function renderAbandonedTable(carts, stats) {
        var tb = document.getElementById('wsd-abandoned-tbody');
        if (tb) {
            tb.innerHTML = !carts.length
                ? '<tr><td colspan="4" class="wsd-table-empty">No abandoned carts</td></tr>'
                : carts.map(function(c){
                    return '<tr>'+
                        '<td class="wsd-customer">'+esc(c.email)+'</td>'+
                        '<td class="wsd-amount">'+fmtCurrency(c.cart_total)+'</td>'+
                        '<td><span class="wsd-badge wsd-badge-'+esc(c.status)+'">'+esc(c.status)+'</span></td>'+
                        '<td class="wsd-date-cell">'+esc((c.updated_at||'').split(' ')[0])+'</td>'+
                        '</tr>';
                }).join('');
        }
        var rr = document.getElementById('wsd-recovery-rate');
        if (rr) rr.innerHTML = 'Recovery rate: <strong>'+(stats.recovery_rate||0)+'%</strong>';
    }

    /* ── Chart shared options ──────────────────────────────────────────────── */
    function lineOpts(extra) {
        var base = {
            responsive:true, maintainAspectRatio:false,
            interaction:{intersect:false,mode:'index'},
            plugins:{
                legend:{display:false},
                tooltip:{
                    backgroundColor:'#0D1B2A', padding:12, cornerRadius:8,
                    titleColor:'#F9FAFB', bodyColor:'#D1D5DB', boxPadding:5,
                    titleFont:{size:12,weight:'600'},bodyFont:{size:12},
                }
            },
            scales:{
                x:{grid:{display:false}, ticks:{color:'#9CA3AF',font:{size:11},maxTicksLimit:8}},
                y:{grid:{color:'#F0F2F7'}, ticks:{color:'#9CA3AF',font:{size:11}}},
            },
            animation:{duration:600},
        };
        if (extra && extra.scales) {
            Object.assign(base.scales, extra.scales);
        }
        return base;
    }

    /* ── Utilities ─────────────────────────────────────────────────────────── */
    function fmt(n) {
        n = parseInt(n)||0;
        if(n>=1e6) return (n/1e6).toFixed(1)+'M';
        if(n>=1e3) return (n/1e3).toFixed(1)+'K';
        return n.toString();
    }
    function fmtK(n) {
        n = parseFloat(n)||0;
        if(n>=1e6) return (n/1e6).toFixed(1)+'M';
        if(n>=1e3) return (n/1e3).toFixed(1)+'K';
        return n.toFixed(0);
    }
    function fmtCurrency(v) {
        return WSD.currency + parseFloat(v||0).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2});
    }
    function setText(field, html) {
        var el = document.querySelector('[data-field="'+field+'"]');
        if (el) el.textContent = html;
    }
    function esc(s) {
        return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
    function setLoading(b) {
        state.loading = b;
        var btn = document.getElementById('wsd-refresh');
        if (btn) btn.classList.toggle('spinning', b);
    }
    function showError(msg) {
        var el = document.getElementById('wsd-global-error');
        if (el) { el.textContent = msg; el.style.display = 'block'; }
    }
    function hideError() {
        var el = document.getElementById('wsd-global-error');
        if (el) el.style.display = 'none';
    }
    function setUpdated() {
        var el = document.getElementById('wsd-updated-text');
        if (el) el.textContent = 'Updated ' + new Date().toLocaleTimeString();
    }
})();
