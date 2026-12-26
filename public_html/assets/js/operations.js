(() => {
  const $ = (selector) => document.querySelector(selector);
  const dialog = $('#operationDialog');
  const form = $('#operationForm');
  const fields = $('#operationDialogFields');

  let auth = null;
  let inventoryFilter = 'all';
  let activeOperation = '';

  const state = {
    dashboard: null,
    procurement: null,
    processing: null,
    quality: null,
    packaging: null,
    inventory: null,
    distribution: null,
    accounts: [],
  };

  function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (ch) => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;',
    })[ch]);
  }

  function formatNumber(value, decimals = 0) {
    return new Intl.NumberFormat(undefined, {
      minimumFractionDigits: decimals,
      maximumFractionDigits: decimals,
    }).format(Number(value) || 0);
  }

  function formatPkr(value) {
    const num = Number(value) || 0;
    if (num >= 1000000) return `PKR ${(num / 1000000).toFixed(2)}M`;
    return `PKR ${new Intl.NumberFormat('en-PK', { maximumFractionDigits: 0 }).format(num)}`;
  }

  function formatDate(value) {
    if (!value) return '—';
    const date = new Date(`${String(value).slice(0, 10)}T12:00:00`);
    if (Number.isNaN(date.getTime())) return String(value);
    return new Intl.DateTimeFormat(undefined, { day: 'numeric', month: 'short' }).format(date);
  }

  function badge(status) {
    const classes = {
      'In transit': 'status-transit',
      Ordered: 'status-ordered',
      Received: 'status-received',
      'In progress': 'status-running',
      Completed: 'status-completed',
      Passed: 'status-passed',
      'On hold': 'status-hold',
      Rejected: 'status-rejected',
      'In stock': 'status-received',
      Low: 'status-hold',
      Ready: 'status-ordered',
      Delivered: 'status-received',
      Complete: 'status-received',
      Cancelled: 'status-rejected',
    };
    return `<span class="status-badge ${classes[status] || ''}">${escapeHtml(status)}</span>`;
  }

  function toast(message, type = 'success') {
    const node = $('#toast');
    if (!node) return;
    node.textContent = message;
    node.className = `toast show ${type}`;
    window.clearTimeout(toast.timeout);
    toast.timeout = window.setTimeout(() => {
      node.className = 'toast';
    }, 4200);
  }

  async function api(url, options = {}) {
    const response = await fetch(url, options);
    let data;
    try {
      data = await response.json();
    } catch {
      throw new Error('Invalid server response');
    }
    if (!response.ok || !data.success) {
      throw new Error(data.error || 'Request failed');
    }
    return data;
  }

  async function postJson(url, payload) {
    const token = auth?.csrfToken || window.__uapAuth?.csrfToken || '';
    return api(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': token,
      },
      body: JSON.stringify(payload),
    });
  }

  function allowed(mod) {
    if (!auth) return false;
    return typeof auth.isModuleAllowed === 'function' ? auth.isModuleAllowed(mod) : true;
  }

  async function loadDashboard() {
    if (!auth) return;
    try {
      const res = await api('api/dashboard_metrics.php');
      state.dashboard = res.data;
      renderDashboard();
    } catch {
      // Keep UI quiet on transient failure
    }
  }

  async function loadProcurement() {
    if (!allowed('procurement')) return;
    try {
      const res = await api('api/procurement.php');
      state.procurement = res.data;
      renderProcurement();
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  async function loadProcessing() {
    if (!allowed('processing')) return;
    try {
      const res = await api('api/processing.php');
      state.processing = res.data;
      renderProcessing();
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  async function loadQuality() {
    if (!allowed('quality')) return;
    try {
      const res = await api('api/quality.php');
      state.quality = res.data;
      renderQuality();
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  async function loadPackaging() {
    if (!allowed('packaging')) return;
    try {
      const res = await api('api/packaging.php');
      state.packaging = res.data;
      renderPackaging();
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  async function loadInventory() {
    if (!allowed('inventory')) return;
    try {
      const params = new URLSearchParams();
      const q = ($('#inventorySearch')?.value || '').trim();
      const loc = $('#inventoryLocation')?.value || 'all';
      if (q) params.set('q', q);
      if (loc && loc !== 'all') params.set('location', loc);
      const res = await api(`api/inventory.php?${params.toString()}`);
      state.inventory = res.data;
      renderInventory();
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  async function loadDistribution() {
    if (!allowed('sales')) return;
    try {
      const res = await api('api/distribution.php');
      state.distribution = res.data;
      renderDistribution();
    } catch {
      // Optional if sales.view permission not granted
    }
  }

  async function loadPaymentAccounts() {
    try {
      const res = await api('api/payment_accounts.php');
      state.accounts = res.data || [];
    } catch {
      state.accounts = [];
    }
  }

  async function refreshAllModules() {
    if (!auth) return;
    await Promise.all([
      loadDashboard(),
      loadProcurement(),
      loadProcessing(),
      loadQuality(),
      loadPackaging(),
      loadInventory(),
      loadDistribution(),
    ]);
  }

  function renderDashboard() {
    const d = state.dashboard;
    if (!d) return;
    if ($('#overviewMonthRev')) $('#overviewMonthRev').textContent = formatPkr(d.month_revenue);
    if ($('#overviewTodaySales')) $('#overviewTodaySales').textContent = formatPkr(d.today_sales);
    if ($('#overviewGrossProfit')) $('#overviewGrossProfit').textContent = formatPkr(d.month_gross_profit);
    if ($('#overviewRevTrend')) {
      const pct = Number(d.revenue_trend_pct) || 0;
      $('#overviewRevTrend').textContent = `${pct >= 0 ? '↑' : '↓'} ${Math.abs(pct).toFixed(1)}%`;
    }
    if ($('#overviewMonthProc')) $('#overviewMonthProc').textContent = formatNumber(d.processing_month_tons, 1);
    if ($('#overviewReceivables')) $('#overviewReceivables').textContent = formatPkr(d.receivables_due);
    if ($('#dashboardStock')) $('#dashboardStock').textContent = formatNumber(d.raw_stock_tons, 1);
    if ($('#overviewFinishedStock')) $('#overviewFinishedStock').textContent = `${formatNumber(d.finished_stock_tons, 1)} t`;
    if ($('#overviewLowCountBadge')) $('#overviewLowCountBadge').textContent = `${d.low_stock_count} low`;
    if ($('#dashboardDispatchCount')) $('#dashboardDispatchCount').innerHTML = `${Number(d.pending_dispatches) || 0} <small>orders</small>`;
    if ($('#overviewPoBadge')) $('#overviewPoBadge').textContent = `${d.open_purchase_orders} open POs`;
    if ($('#overviewOpenQuotes')) $('#overviewOpenQuotes').textContent = String(d.open_quotations || 0);

    // 7-day SVG chart
    const series = Array.isArray(d.chart_series) ? d.chart_series : [];
    if (series.length && $('#overviewRevLine') && $('#overviewProdLine')) {
      const maxRev = Math.max(100, ...series.map((p) => p.revenue));
      const maxProd = Math.max(100, ...series.map((p) => p.production_kg));
      const stepX = series.length > 1 ? 720 / (series.length - 1) : 720;
      const revPts = series.map((p, idx) => `${Math.round(idx * stepX)} ${Math.round(210 - (p.revenue / maxRev) * 180)}`);
      const prodPts = series.map((p, idx) => `${Math.round(idx * stepX)} ${Math.round(210 - (p.production_kg / maxProd) * 160)}`);
      $('#overviewRevLine').setAttribute('d', `M${revPts.join(' L')}`);
      $('#overviewRevArea').setAttribute('d', `M${revPts.join(' L')} V215 H0 Z`);
      $('#overviewProdLine').setAttribute('d', `M${prodPts.join(' L')}`);
      if ($('#overviewChartXLabels')) {
        $('#overviewChartXLabels').innerHTML = series.map((p) => `<span>${escapeHtml(p.label)}</span>`).join('');
      }
    }

    if ($('#overviewPulseList')) {
      const pulse = d.pulse || [];
      $('#overviewPulseList').innerHTML = pulse.length
        ? pulse.map((item) => `
          <div class="pulse-item">
            <span class="pulse-icon pulse-green">↗</span>
            <span><strong>${escapeHtml(item.title)}</strong><small>${escapeHtml(item.detail)}</small></span>
            <b>PKR ${escapeHtml(item.metric)}</b>
          </div>
        `).join('')
        : '<p class="form-help">No recent transactions recorded yet.</p>';
    }

    if ($('#dashboardBatchRows')) {
      const activeBatches = d.active_batches || [];
      $('#dashboardBatchRows').innerHTML = activeBatches.length
        ? activeBatches.map((batch) => `
          <tr>
            <td><strong>${escapeHtml(batch.id)}</strong></td>
            <td>${escapeHtml(batch.material)}</td>
            <td>${escapeHtml(batch.line)}</td>
            <td><span class="table-progress"><i style="width:${Number(batch.progress) || 0}%"></i></span><small>${Number(batch.progress) || 0}%</small></td>
            <td>${badge(batch.status)}</td>
          </tr>
        `).join('')
        : '<tr><td colspan="5" class="empty-cart">No active production batches.</td></tr>';
    }

    if ($('#dashboardLowStock')) {
      const lows = d.low_stock_items || [];
      $('#dashboardLowStock').innerHTML = lows.length
        ? lows.map((item) => `
          <div class="stock-watch-item">
            <span class="stock-watch-dot"></span>
            <span><strong>${escapeHtml(item.name)}</strong><small>${escapeHtml(item.location)} · Reorder at ${formatNumber(item.reorder_level)} ${escapeHtml(item.unit)}</small></span>
            <b>${formatNumber(item.stock_qty)} ${escapeHtml(item.unit)}</b>
          </div>
        `).join('')
        : '<p class="form-help">All stock levels are healthy.</p>';
    }
  }

  function renderProcurement() {
    const p = state.procurement;
    if (!p) return;
    const search = ($('#procurementSearch')?.value || '').trim().toLowerCase();
    const status = $('#procurementStatus')?.value || 'all';
    const filtered = (p.orders || []).filter((o) => {
      const hay = `${o.po_number} ${o.supplier_name} ${o.material_name} ${o.weighbridge_ref || ''}`.toLowerCase();
      return hay.includes(search) && (status === 'all' || o.status === status);
    });
    $('#procurementOpenCount').textContent = String(p.kpis?.open_count ?? 0);
    $('#procurementIncomingWeight').textContent = formatNumber(p.kpis?.incoming_tons ?? 0, 1);
    $('#procurementSupplierCount').textContent = String(p.kpis?.supplier_count ?? 0);
    if ($('#procurementMonthSpend')) $('#procurementMonthSpend').textContent = formatPkr(p.kpis?.month_spend_pkr ?? 0);
    if ($('#procurementPayablesDue')) $('#procurementPayablesDue').textContent = formatPkr(p.kpis?.total_payables_pkr ?? 0);

    $('#procurementRows').innerHTML = filtered.map((o) => {
      const qtyLabel = o.received_qty !== null && o.received_qty !== undefined && Number(o.received_qty) !== Number(o.quantity)
        ? `${formatNumber(o.quantity, 2)} / <strong>${formatNumber(o.received_qty, 2)}</strong> ${escapeHtml(o.unit)}`
        : `${formatNumber(o.received_qty ?? o.quantity, 2)} ${escapeHtml(o.unit)}`;
      const slipMeta = o.weighbridge_ref ? `<small class="table-secondary">Slip: ${escapeHtml(o.weighbridge_ref)}</small>` : '';
      const bal = Number(o.balance_due) || 0;
      let actions = '<span class="table-muted">—</span>';
      if (o.status === 'Ordered') {
        actions = `<button type="button" class="small-action" data-send="${o.id}">Transit</button> <button type="button" class="small-action" data-receive="${o.id}">Receive</button> <button type="button" class="small-action" data-cancel-po="${o.id}">Cancel</button>`;
      } else if (o.status === 'In transit') {
        actions = `<button type="button" class="small-action" data-receive="${o.id}">Receive</button> <button type="button" class="small-action" data-cancel-po="${o.id}">Cancel</button>`;
      } else if (o.status === 'Received' && bal > 0.005) {
        actions = `<button type="button" class="small-action" data-pay-po="${o.id}">Pay supplier</button>`;
      }
      return `
        <tr>
          <td><strong>${escapeHtml(o.po_number)}</strong>${slipMeta}</td>
          <td>${escapeHtml(o.supplier_name)}</td>
          <td>${escapeHtml(o.material_name)}</td>
          <td class="tabular-nums">${qtyLabel}</td>
          <td class="tabular-nums">${formatNumber(o.total_cost, 2)}</td>
          <td class="tabular-nums">${formatNumber(o.paid_amount, 2)}</td>
          <td class="tabular-nums">${bal > 0 ? `<strong>${formatNumber(bal, 2)}</strong>` : '0.00'}</td>
          <td>${formatDate(o.expected_date)}</td>
          <td>${badge(o.status)}</td>
          <td>${actions}</td>
        </tr>
      `;
    }).join('') || '<tr><td colspan="10" class="empty-cart">No purchase orders match this filter.</td></tr>';

    const suppliers = p.suppliers || [];
    const activeCount = suppliers.filter((s) => Number(s.active ?? 1) === 1).length;
    if ($('#supplierCountLabel')) $('#supplierCountLabel').textContent = `${activeCount} active partners`;
    if ($('#supplierGrid')) {
      $('#supplierGrid').innerHTML = suppliers.map((s) => {
        const initials = escapeHtml((s.name || 'S').split(/\s+/).slice(0, 2).map((w) => w[0] || '').join('').toUpperCase());
        const payable = Number(s.payable_balance) || 0;
        const isActive = Number(s.active ?? 1) === 1;
        return `
          <article class="supplier-card ${isActive ? '' : 'supplier-inactive'}">
            <span class="supplier-avatar avatar-green">${initials}</span>
            <span>
              <strong>${escapeHtml(s.name)}${isActive ? '' : ' (Disabled)'}</strong>
              <small>${escapeHtml(s.materials_summary || 'Agro commodities')} · ${formatNumber(s.quality_score, 1)}% · Payable PKR ${formatNumber(payable, 0)}</small>
            </span>
            <div class="action-buttons">
              <button type="button" class="small-action" data-edit-supplier="${s.id}">Edit</button>
              <button type="button" class="small-action" data-toggle-supplier="${s.id}">${isActive ? 'Disable' : 'Enable'}</button>
            </div>
          </article>
        `;
      }).join('');
    }
  }

  function renderProcessing() {
    const data = state.processing;
    if (!data) return;
    $('#processingActiveCount').textContent = String(data.kpis?.active_count ?? 0);
    $('#processingTodayInput').textContent = formatNumber(data.kpis?.today_input_tons ?? 0, 1);
    $('#processingAvgYield').textContent = formatNumber(data.kpis?.avg_yield_pct ?? 82, 1);
    $('#processingRows').innerHTML = (data.batches || []).map((b) => `
      <tr>
        <td><strong>${escapeHtml(b.batch_code)}</strong></td>
        <td>${escapeHtml(b.input_name)} → ${escapeHtml(b.output_name)}</td>
        <td class="tabular-nums">${formatNumber(b.input_qty, 0)} kg</td>
        <td>${escapeHtml(b.line_name)}</td>
        <td class="tabular-nums">${formatNumber(b.yield_pct, 1)}%</td>
        <td><span class="table-progress"><i style="width:${Number(b.progress_pct) || 0}%"></i></span><small>${Number(b.progress_pct) || 0}%</small></td>
        <td>${badge(b.status)}</td>
        <td>${b.status === 'Completed' ? '<span class="table-muted">—</span>' : `<button type="button" class="small-action" data-progress="${b.id}">Advance stage</button>`}</td>
      </tr>
    `).join('') || '<tr><td colspan="8" class="empty-cart">No processing batches started yet.</td></tr>';
  }

  function renderQuality() {
    const q = state.quality;
    if (!q) return;
    const filter = $('#qualityFilter')?.value || 'all';
    const filtered = (q.inspections || []).filter((i) => filter === 'all' || i.result === filter);
    $('#qualityTodayCount').textContent = String(q.kpis?.today_count ?? 0);
    $('#qualityFirstPass').textContent = formatNumber(q.kpis?.first_pass_rate ?? 100, 1);
    $('#qualityHoldCount').textContent = String(q.kpis?.hold_count ?? 0);
    $('#qualityRows').innerHTML = filtered.map((i) => `
      <tr>
        <td><strong>${escapeHtml(i.inspection_code)}</strong><small class="table-secondary">${formatDate(i.inspected_date)}</small></td>
        <td>${escapeHtml(i.batch_code || i.lot_reference)}</td>
        <td>${escapeHtml(i.product_name)}</td>
        <td class="tabular-nums">${formatNumber(i.moisture_pct, 1)}%</td>
        <td>${escapeHtml(i.grade)}</td>
        <td>${escapeHtml(i.inspector_name)}</td>
        <td>${badge(i.result)}</td>
      </tr>
    `).join('') || '<tr><td colspan="7" class="empty-cart">No quality inspections recorded yet.</td></tr>';
  }

  function renderPackaging() {
    const p = state.packaging;
    if (!p) return;
    $('#packagingTodayCount').textContent = formatNumber(p.kpis?.packs_today ?? 0);
    $('#packagingFinishedStock').textContent = formatNumber(p.kpis?.finished_stock_tons ?? 0, 1);
    if ($('#packagingRunCount')) $('#packagingRunCount').textContent = String((p.runs || []).length);

    $('#packagingRows').innerHTML = (p.products || []).map((item) => {
      const reorder = Number(item.reorder_level) || 10;
      const status = Number(item.stock_qty) <= reorder ? 'Low' : 'In stock';
      return `
        <tr>
          <td><strong>${escapeHtml(item.name)}</strong><small class="table-secondary">${escapeHtml(item.sku_barcode)}</small></td>
          <td>${escapeHtml(item.unit)}</td>
          <td class="tabular-nums">${formatNumber(item.stock_qty, 2)} ${escapeHtml(item.unit)}</td>
          <td class="tabular-nums">${formatNumber(reorder, 0)} ${escapeHtml(item.unit)}</td>
          <td class="tabular-nums">${formatNumber(item.price, 2)}</td>
          <td>${badge(status)}</td>
        </tr>
      `;
    }).join('') || '<tr><td colspan="6" class="empty-cart">No finished products configured.</td></tr>';

    $('#packagingRunRows').innerHTML = (p.runs || []).map((run) => `
      <tr>
        <td><strong>${escapeHtml(run.run_code)}</strong></td>
        <td>${escapeHtml(run.target_name)}</td>
        <td>${escapeHtml(run.batch_code || '—')}</td>
        <td>${formatNumber(run.pack_size_kg, 0)} kg (${escapeHtml(run.packaging_line)})</td>
        <td class="tabular-nums">${formatNumber(run.pack_count)} packs</td>
        <td>${escapeHtml(run.operator_name)}</td>
        <td>${badge(run.status)}</td>
      </tr>
    `).join('') || '<tr><td colspan="7" class="empty-cart">No packaging runs recorded yet.</td></tr>';
  }

  function renderInventory() {
    const inv = state.inventory;
    if (!inv) return;
    const allItems = inv.items || [];
    const lowItems = allItems.filter((i) => {
      const r = Number(i.reorder_level) || 10;
      return Number(i.stock_qty) <= r;
    });
    $('#inventoryAllCount').textContent = String(allItems.length);
    $('#inventoryLowCount').textContent = String(lowItems.length);
    $('#inventoryRawCount').textContent = String(allItems.filter((i) => i.product_kind === 'raw').length);
    $('#inventoryFinishedCount').textContent = String(allItems.filter((i) => i.product_kind === 'finished').length);

    const filtered = allItems.filter((i) => {
      const r = Number(i.reorder_level) || 10;
      if (inventoryFilter === 'low') return Number(i.stock_qty) <= r;
      if (inventoryFilter === 'raw') return i.product_kind === 'raw';
      if (inventoryFilter === 'finished') return i.product_kind === 'finished';
      return true;
    });

    $('#inventoryRows').innerHTML = filtered.map((item) => {
      const reorder = Number(item.reorder_level) || 10;
      const onHand = Number(item.stock_qty) || 0;
      const percent = Math.min(100, Math.round((onHand / Math.max(1, reorder)) * 100));
      const status = onHand <= reorder ? 'Low' : 'In stock';
      return `
        <tr>
          <td><strong>${escapeHtml(item.name)}</strong><small class="table-secondary">${escapeHtml(item.sku_barcode)}</small></td>
          <td>${escapeHtml(item.product_kind)}</td>
          <td>${escapeHtml(item.location)}</td>
          <td class="tabular-nums">${formatNumber(onHand, 2)} ${escapeHtml(item.unit)}</td>
          <td class="tabular-nums">${formatNumber(reorder, 0)} ${escapeHtml(item.unit)}</td>
          <td><span class="table-progress ${status === 'Low' ? 'progress-low' : ''}"><i style="width:${percent}%"></i></span><small>${percent}%</small></td>
          <td>${badge(status)}</td>
        </tr>
      `;
    }).join('') || '<tr><td colspan="7" class="empty-cart">No inventory items match this filter.</td></tr>';
  }

  function renderDistribution() {
    const dist = state.distribution;
    if (!dist || !$('#distributionRows')) return;
    $('#distributionRows').innerHTML = (dist.dispatches || []).map((d) => {
      const action = d.status === 'Delivered'
        ? '<span class="table-muted">Complete</span>'
        : `<button type="button" class="small-action" data-dispatch="${d.id}">${d.status === 'Ready' ? 'Dispatch' : 'Mark delivered'}</button>`;
      return `
        <tr>
          <td><strong>${escapeHtml(d.dispatch_code)}</strong></td>
          <td>${escapeHtml(d.customer_name)}</td>
          <td>${escapeHtml(d.route_name)}</td>
          <td class="tabular-nums">${Number(d.order_count) || 1}</td>
          <td>${escapeHtml(d.departure_time)}</td>
          <td>${badge(d.status)}</td>
          <td>${action}</td>
        </tr>
      `;
    }).join('') || '<tr><td colspan="7" class="empty-cart">No dispatches scheduled yet.</td></tr>';
  }

  function fieldLabel(text) {
    const label = document.createElement('label');
    const caption = document.createElement('span');
    caption.textContent = text;
    label.append(caption);
    return label;
  }

  let activeDialogContext = null;

  function selectField(key, options, required, defaultValue = '') {
    const select = document.createElement('select');
    select.name = key;
    select.required = Boolean(required);
    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = 'Select an option';
    select.append(placeholder);
    options.forEach((opt) => {
      const el = document.createElement('option');
      el.value = String(opt.value);
      el.textContent = opt.label;
      if (String(defaultValue) === String(opt.value)) el.selected = true;
      select.append(el);
    });
    return select;
  }

  function inputField(field) {
    const input = document.createElement('input');
    input.name = field.key;
    input.type = field.type || 'text';
    input.required = Boolean(field.required);
    if (field.min !== undefined) input.min = field.min;
    if (field.max !== undefined) input.max = field.max;
    if (field.step !== undefined) input.step = field.step;
    if (field.placeholder) input.placeholder = field.placeholder;
    if (field.value !== undefined) input.value = String(field.value);
    return input;
  }

  function updateProcurementDialogSummary() {
    const desc = $('#operationDialogDescription');
    if (!desc) return;
    if (activeOperation === 'newPurchaseOrder') {
      const qty = Number(fields.querySelector('[name="quantity"]')?.value) || 0;
      const cost = Number(fields.querySelector('[name="unit_cost"]')?.value) || 0;
      const unit = fields.querySelector('[name="unit"]')?.value || 'kg';
      const kg = qty * (unit === 'tons' ? 1000 : unit === 'maund' ? 40 : 1);
      desc.textContent = `Equivalent weight: ${formatNumber(kg, 0)} kg · Estimated total: PKR ${formatNumber(qty * cost, 2)}`;
    } else if (activeOperation === 'receivePO') {
      const qty = Number(fields.querySelector('[name="received_qty"]')?.value) || 0;
      const cost = Number(fields.querySelector('[name="unit_cost"]')?.value) || 0;
      const paid = Number(fields.querySelector('[name="paid_amount"]')?.value) || 0;
      const total = qty * cost;
      const bal = Math.max(0, total - paid);
      desc.textContent = `Received total: PKR ${formatNumber(total, 2)} · Balance payable: PKR ${formatNumber(bal, 2)}`;
    }
  }

  async function openDialog(action, context = null) {
    const todayISO = new Date().toISOString().slice(0, 10);
    if (['newPurchaseOrder', 'receivePO', 'paySupplier', 'editSupplier'].includes(action) && !state.procurement) await loadProcurement();
    if (['receivePO', 'paySupplier'].includes(action) && !state.accounts.length) await loadPaymentAccounts();
    if (action === 'newBatch' && !state.processing) await loadProcessing();
    if (action === 'newInspection' && !state.quality) await loadQuality();
    if (action === 'newPackagingRun' && !state.packaging) await loadPackaging();
    if (action === 'adjustStock' && !state.inventory) await loadInventory();
    if (action === 'newDispatch' && !state.distribution) await loadDistribution();

    const activeSuppliers = (state.procurement?.suppliers || []).filter((s) => Number(s.active ?? 1) === 1);
    const accountOptions = (state.accounts || []).map((a) => ({ value: a.id, label: `${a.name} (${a.account_type})` }));

    const configs = {
      newSupplier: {
        title: 'Add supplier',
        description: 'Register an approved agro-commodity supplier.',
        submit: 'Save supplier',
        fields: [
          { key: 'name', label: 'Supplier name', required: true },
          { key: 'phone', label: 'Phone' },
          { key: 'email', label: 'Email', type: 'email' },
          { key: 'address', label: 'Address / Mandi' },
          { key: 'materials_summary', label: 'Supplied materials', placeholder: 'e.g. Maize · Wheat' },
          { key: 'tier_label', label: 'Tier', type: 'select', required: true, value: 'Approved', options: [{ value: 'Preferred', label: 'Preferred' }, { value: 'Approved', label: 'Approved' }] },
        ],
      },
      editSupplier: context ? {
        title: `Edit supplier · ${context.name}`,
        description: 'Update supplier contact and tier details.',
        submit: 'Update supplier',
        fields: [
          { key: 'name', label: 'Supplier name', required: true, value: context.name },
          { key: 'phone', label: 'Phone', value: context.phone || '' },
          { key: 'email', label: 'Email', type: 'email', value: context.email || '' },
          { key: 'address', label: 'Address / Mandi', value: context.address || '' },
          { key: 'materials_summary', label: 'Supplied materials', value: context.materials_summary || '' },
          { key: 'tier_label', label: 'Tier', type: 'select', required: true, value: context.tier_label || 'Approved', options: [{ value: 'Preferred', label: 'Preferred' }, { value: 'Approved', label: 'Approved' }] },
        ],
      } : null,
      newPurchaseOrder: {
        title: 'Create purchase order',
        description: 'Enter quantity and unit price to calculate estimated PO value.',
        submit: 'Create purchase order',
        fields: [
          { key: 'supplier_id', label: 'Supplier', type: 'select', required: true, options: activeSuppliers.map((s) => ({ value: s.id, label: s.name })) },
          { key: 'raw_product_id', label: 'Raw material', type: 'select', required: true, options: (state.procurement?.raw_materials || []).map((m) => ({ value: m.id, label: `${m.name} (${formatNumber(m.stock_qty)} ${m.unit})` })) },
          { key: 'quantity', label: 'Quantity', type: 'number', min: '0.01', step: '0.01', required: true },
          { key: 'unit', label: 'Unit', type: 'select', required: true, value: 'kg', options: [{ value: 'kg', label: 'kg' }, { value: 'maund', label: 'Maund (40 kg)' }, { value: 'tons', label: 'Tons (1,000 kg)' }] },
          { key: 'unit_cost', label: 'Cost per selected unit (PKR)', type: 'number', min: '0', step: '0.01', value: '0' },
          { key: 'expected_date', label: 'Expected delivery', type: 'date', required: true, value: todayISO },
        ],
      },
      receivePO: context ? {
        title: `Receive GRN · ${context.po_number}`,
        description: 'Confirm actual weighbridge weight and optional payment.',
        submit: 'Confirm receipt',
        fields: [
          { key: 'received_qty', label: `Actual received (${context.unit})`, type: 'number', min: '0.01', step: '0.01', required: true, value: context.quantity },
          { key: 'unit_cost', label: `Final cost per ${context.unit} (PKR)`, type: 'number', min: '0', step: '0.01', required: true, value: context.unit_cost },
          { key: 'weighbridge_ref', label: 'Weighbridge / slip ref', placeholder: 'e.g. WB-4012' },
          { key: 'arrival_moisture', label: 'Arrival moisture (%)', type: 'number', min: '0', max: '100', step: '0.1', placeholder: '12.5' },
          { key: 'paid_amount', label: 'Payment now (PKR)', type: 'number', min: '0', step: '0.01', value: '0' },
          { key: 'cash_account_id', label: 'Pay from account', type: 'select', required: false, value: accountOptions[0]?.value || '', options: accountOptions },
        ],
      } : null,
      paySupplier: context ? {
        title: `Pay supplier · ${context.po_number}`,
        description: `${context.supplier_name} · Remaining payable: PKR ${formatNumber(context.balance_due, 2)}`,
        submit: 'Record supplier payment',
        fields: [
          { key: 'amount', label: 'Payment amount (PKR)', type: 'number', min: '0.01', max: Number(context.balance_due).toFixed(2), step: '0.01', required: true, value: Number(context.balance_due).toFixed(2) },
          { key: 'cash_account_id', label: 'Pay from account', type: 'select', required: true, value: accountOptions[0]?.value || '', options: accountOptions },
          { key: 'reference', label: 'Receipt / bank reference', placeholder: context.po_number },
        ],
      } : null,
      newBatch: {
        title: 'Start processing batch',
        description: 'Allocate raw material stock to a milling batch.',
        submit: 'Start batch',
        fields: [
          { key: 'input_product_id', label: 'Raw material input', type: 'select', required: true, options: (state.processing?.raw_materials || []).map((m) => ({ value: m.id, label: `${m.name} (${formatNumber(m.stock_qty)} ${m.unit})` })) },
          { key: 'output_product_id', label: 'Primary finished output', type: 'select', required: true, options: (state.processing?.finished_goods || []).map((p) => ({ value: p.id, label: p.name })) },
          { key: 'byproduct_product_id', label: 'By-product (optional)', type: 'select', required: false, options: (state.processing?.finished_goods || []).map((p) => ({ value: p.id, label: p.name })) },
          { key: 'input_qty', label: 'Input quantity (kg)', type: 'number', min: '0.01', step: '0.01', required: true },
          { key: 'yield_pct', label: 'Expected recovery yield (%)', type: 'number', min: '1', max: '100', step: '0.1', required: true, value: '82' },
          { key: 'line_name', label: 'Processing line', type: 'select', required: true, options: [{ value: 'Mill line 01', label: 'Mill line 01 · Roller mill' }, { value: 'Mill line 02', label: 'Mill line 02 · Stone mill' }] },
        ],
      },
      newInspection: {
        title: 'Record quality inspection',
        description: 'Log moisture and grade checks for a batch or product lot.',
        submit: 'Save inspection',
        fields: [
          { key: 'batch_id', label: 'Batch (optional)', type: 'select', required: false, options: (state.quality?.batches || []).map((b) => ({ value: b.id, label: `${b.batch_code} · ${b.product_name}` })) },
          { key: 'product_id', label: 'Product / material', type: 'select', required: true, options: (state.quality?.products || []).map((p) => ({ value: p.id, label: p.name })) },
          { key: 'lot_reference', label: 'Lot / batch reference', required: true, placeholder: 'e.g. LOT-2026-01' },
          { key: 'moisture_pct', label: 'Moisture content (%)', type: 'number', min: '0', max: '100', step: '0.1', required: true, value: '12.0' },
          { key: 'grade', label: 'Quality grade', type: 'select', required: true, options: ['Grade A', 'Grade B', 'Grade C'].map((v) => ({ value: v, label: v })) },
          { key: 'result', label: 'Result', type: 'select', required: true, options: ['Passed', 'On hold', 'Rejected'].map((v) => ({ value: v, label: v })) },
          { key: 'inspector_name', label: 'Inspector', required: true, value: auth?.user?.display_name || '' },
        ],
      },
      newPackagingRun: {
        title: 'Record packaging run',
        description: 'Package finished product into POS sellable stock.',
        submit: 'Save packaging run',
        fields: [
          { key: 'target_product_id', label: 'Packaged product', type: 'select', required: true, options: (state.packaging?.products || []).map((p) => ({ value: p.id, label: `${p.name} (${p.sku_barcode})` })) },
          { key: 'batch_id', label: 'Source milling batch (optional)', type: 'select', required: false, options: (state.packaging?.batches || []).map((b) => ({ value: b.id, label: `${b.batch_code} · ${b.output_name}` })) },
          { key: 'pack_size_kg', label: 'Pack size (kg)', type: 'number', min: '0.5', step: '0.5', required: true, value: '40' },
          { key: 'pack_count', label: 'Number of bags/packs', type: 'number', min: '1', step: '1', required: true },
          { key: 'packaging_line', label: 'Packaging line', required: true, value: 'Pack line A' },
          { key: 'operator_name', label: 'Operator', required: true, value: auth?.user?.display_name || '' },
        ],
      },
      adjustStock: {
        title: 'Adjust inventory',
        description: 'Apply an audited stock adjustment (+ or -).',
        submit: 'Apply adjustment',
        fields: [
          { key: 'product_id', label: 'Inventory item', type: 'select', required: true, options: (state.inventory?.items || []).map((i) => ({ value: i.id, label: `${i.name} · ${formatNumber(i.stock_qty, 2)} ${i.unit}` })) },
          { key: 'quantity_delta', label: 'Adjustment (+/- quantity)', type: 'number', step: '0.01', required: true, value: '0' },
          { key: 'reason', label: 'Reason', required: true, placeholder: 'e.g. Physical cycle count adjustment' },
        ],
      },
      newDispatch: {
        title: 'Schedule dispatch',
        description: 'Create a customer delivery schedule.',
        submit: 'Schedule dispatch',
        fields: [
          { key: 'sale_id', label: 'Linked invoice (optional)', type: 'select', required: false, options: (state.distribution?.sales || []).map((s) => ({ value: s.id, label: `${s.invoice_no} · ${s.customer_name}` })) },
          { key: 'customer_name', label: 'Customer name (if unlinked)', required: false },
          { key: 'route_name', label: 'Delivery route', required: true, placeholder: 'e.g. North District' },
          { key: 'order_count', label: 'Order / bag count', type: 'number', min: '1', step: '1', required: true, value: '1' },
          { key: 'departure_time', label: 'Departure time', required: true, value: 'Today 14:00' },
        ],
      },
    };

    const config = configs[action];
    if (!config) return;
    $('#operationDialogTitle').textContent = config.title;
    $('#operationDialogDescription').textContent = config.description;
    $('#operationSubmitButton').textContent = config.submit;
    activeOperation = action;
    activeDialogContext = context;
    fields.replaceChildren();
    config.fields.forEach((field) => {
      const label = fieldLabel(field.label);
      const input = field.type === 'select'
        ? selectField(field.key, field.options, field.required, field.value ?? '')
        : inputField(field);
      label.append(input);
      fields.append(label);
    });
    updateProcurementDialogSummary();
    dialog.showModal();
    fields.querySelector('input, select')?.focus();
  }

  fields?.addEventListener('input', updateProcurementDialogSummary);
  fields?.addEventListener('change', updateProcurementDialogSummary);

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const values = Object.fromEntries(new FormData(form).entries());
    try {
      if (activeOperation === 'newSupplier') {
        await postJson('api/procurement.php', { action: 'create_supplier', ...values });
        await loadProcurement();
        toast('Supplier added');
      } else if (activeOperation === 'editSupplier' && activeDialogContext) {
        await postJson('api/procurement.php', { action: 'update_supplier', id: Number(activeDialogContext.id), ...values });
        await loadProcurement();
        toast('Supplier updated');
      } else if (activeOperation === 'newPurchaseOrder') {
        await postJson('api/procurement.php', { action: 'create_po', ...values });
        await Promise.all([loadProcurement(), loadDashboard()]);
        toast('Purchase order created');
      } else if (activeOperation === 'receivePO' && activeDialogContext) {
        await postJson('api/procurement.php', { action: 'receive', id: Number(activeDialogContext.id), ...values });
        await Promise.all([loadProcurement(), loadInventory(), loadDashboard()]);
        window.dispatchEvent(new CustomEvent('uap:operations-changed'));
        toast('Goods receipt recorded and stock updated');
      } else if (activeOperation === 'paySupplier' && activeDialogContext) {
        await postJson('api/procurement.php', { action: 'pay_supplier', id: Number(activeDialogContext.id), ...values });
        await Promise.all([loadProcurement(), loadDashboard()]);
        toast('Supplier payment recorded');
      } else if (activeOperation === 'newBatch') {
        await postJson('api/processing.php', { action: 'start', ...values });
        await Promise.all([loadProcessing(), loadInventory(), loadDashboard()]);
        window.dispatchEvent(new CustomEvent('uap:operations-changed'));
        toast('Processing batch started');
      } else if (activeOperation === 'newInspection') {
        await postJson('api/quality.php', values);
        await loadQuality();
        toast('Quality inspection saved');
      } else if (activeOperation === 'newPackagingRun') {
        await postJson('api/packaging.php', values);
        await Promise.all([loadPackaging(), loadInventory(), loadDashboard()]);
        window.dispatchEvent(new CustomEvent('uap:operations-changed'));
        toast('Packaging run recorded');
      } else if (activeOperation === 'adjustStock') {
        await postJson('api/inventory.php', values);
        await Promise.all([loadInventory(), loadDashboard()]);
        window.dispatchEvent(new CustomEvent('uap:operations-changed'));
        toast('Inventory adjusted');
      } else if (activeOperation === 'newDispatch') {
        await postJson('api/distribution.php', values);
        await Promise.all([loadDistribution(), loadDashboard()]);
        toast('Dispatch scheduled');
      }
      dialog.close();
      form.reset();
      activeOperation = '';
      activeDialogContext = null;
    } catch (error) {
      toast(error.message, 'error');
    }
  });

  document.addEventListener('click', async (event) => {
    const target = event.target;
    if (!(target instanceof Element)) return;
    if (target.closest('[data-close-dialog]')) {
      dialog.close();
      return;
    }
    const jump = target.closest('[data-view-jump]');
    if (jump) {
      $(`[data-view="${jump.dataset.viewJump}"]`)?.click();
      return;
    }
    const operation = target.closest('button[data-operation]');
    if (operation && !dialog.contains(operation)) {
      await openDialog(operation.dataset.operation);
      return;
    }
    const sendBtn = target.closest('[data-send]');
    if (sendBtn) {
      try {
        await postJson('api/procurement.php', { action: 'mark_in_transit', id: Number(sendBtn.dataset.send) });
        await loadProcurement();
        toast('Purchase order marked in transit');
      } catch (error) {
        toast(error.message, 'error');
      }
      return;
    }
    const receiveBtn = target.closest('[data-receive]');
    if (receiveBtn) {
      const order = (state.procurement?.orders || []).find((o) => Number(o.id) === Number(receiveBtn.dataset.receive));
      if (order) await openDialog('receivePO', order);
      return;
    }
    const payPoBtn = target.closest('[data-pay-po]');
    if (payPoBtn) {
      const order = (state.procurement?.orders || []).find((o) => Number(o.id) === Number(payPoBtn.dataset.payPo));
      if (order) await openDialog('paySupplier', order);
      return;
    }
    const cancelPoBtn = target.closest('[data-cancel-po]');
    if (cancelPoBtn) {
      if (!window.confirm('Cancel this purchase order?')) return;
      try {
        await postJson('api/procurement.php', { action: 'cancel_po', id: Number(cancelPoBtn.dataset.cancelPo) });
        await Promise.all([loadProcurement(), loadDashboard()]);
        toast('Purchase order cancelled');
      } catch (error) {
        toast(error.message, 'error');
      }
      return;
    }
    const editSupBtn = target.closest('[data-edit-supplier]');
    if (editSupBtn) {
      const sup = (state.procurement?.suppliers || []).find((s) => Number(s.id) === Number(editSupBtn.dataset.editSupplier));
      if (sup) await openDialog('editSupplier', sup);
      return;
    }
    const toggleSupBtn = target.closest('[data-toggle-supplier]');
    if (toggleSupBtn) {
      const sup = (state.procurement?.suppliers || []).find((s) => Number(s.id) === Number(toggleSupBtn.dataset.toggleSupplier));
      if (!sup) return;
      const nextActive = Number(sup.active ?? 1) !== 1;
      if (!window.confirm(`${nextActive ? 'Enable' : 'Disable'} supplier "${sup.name}"?`)) return;
      try {
        await postJson('api/procurement.php', { action: 'set_supplier_active', id: Number(sup.id), active: nextActive });
        await loadProcurement();
        toast(`Supplier ${nextActive ? 'enabled' : 'disabled'}`);
      } catch (error) {
        toast(error.message, 'error');
      }
      return;
    }
    const advanceBtn = target.closest('[data-progress]');
    if (advanceBtn) {
      try {
        await postJson('api/processing.php', { action: 'advance', id: Number(advanceBtn.dataset.progress) });
        await Promise.all([loadProcessing(), loadInventory(), loadDashboard()]);
        window.dispatchEvent(new CustomEvent('uap:operations-changed'));
        toast('Processing batch updated');
      } catch (error) {
        toast(error.message, 'error');
      }
      return;
    }
    const dispatchBtn = target.closest('[data-dispatch]');
    if (dispatchBtn) {
      try {
        await postJson('api/distribution.php', { action: 'advance', id: Number(dispatchBtn.dataset.dispatch) });
        await Promise.all([loadDistribution(), loadDashboard()]);
        toast('Dispatch status updated');
      } catch (error) {
        toast(error.message, 'error');
      }
      return;
    }
    const filter = target.closest('[data-inventory-filter]');
    if (filter) {
      inventoryFilter = filter.dataset.inventoryFilter;
      document.querySelectorAll('.inventory-filter').forEach((btn) => {
        btn.classList.toggle('active', btn === filter);
      });
      renderInventory();
    }
  });

  $('#procurementSearch')?.addEventListener('input', renderProcurement);
  $('#procurementStatus')?.addEventListener('change', renderProcurement);
  $('#qualityFilter')?.addEventListener('change', renderQuality);
  $('#inventorySearch')?.addEventListener('input', loadInventory);
  $('#inventoryLocation')?.addEventListener('change', loadInventory);
  dialog?.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });

  window.addEventListener('uap:auth-ready', (event) => {
    auth = event.detail;
    if ($('#dashboardDate')) {
      $('#dashboardDate').textContent = new Intl.DateTimeFormat(undefined, {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
      }).format(new Date());
    }
    loadPaymentAccounts();
    refreshAllModules();
  });

  window.addEventListener('uap:data-changed', () => {
    loadPaymentAccounts();
    loadDashboard();
    loadInventory();
    loadDistribution();
  });

  window.addEventListener('uap:view-changed', (event) => {
    const view = event.detail?.view;
    if (view === 'overview') loadDashboard();
    if (view === 'procurement') loadProcurement();
    if (view === 'processing') loadProcessing();
    if (view === 'quality') loadQuality();
    if (view === 'packaging') loadPackaging();
    if (view === 'inventory') loadInventory();
    if (view === 'sales') loadDistribution();
  });
})();
