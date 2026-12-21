(() => {
  const today = new Date();
  const todayISO = dateKey(today);
  const inventory = [
    { id: 'MAT-101', name: 'Maize grain', sku: 'RM-MZ-001', type: 'Raw material', kind: 'raw', location: 'Warehouse A', onHand: 4800, reorder: 6000, unit: 'kg' },
    { id: 'MAT-102', name: 'Wheat grain', sku: 'RM-WH-002', type: 'Raw material', kind: 'raw', location: 'Warehouse A', onHand: 7200, reorder: 4000, unit: 'kg' },
    { id: 'MAT-103', name: 'Paddy rice', sku: 'RM-RC-003', type: 'Raw material', kind: 'raw', location: 'Warehouse B', onHand: 1100, reorder: 2000, unit: 'kg' },
    { id: 'MAT-104', name: 'Millet grain', sku: 'RM-ML-004', type: 'Raw material', kind: 'raw', location: 'Warehouse B', onHand: 5300, reorder: 2000, unit: 'kg' },
    { id: 'FG-201', name: 'Maize flour', sku: 'FG-MF-101', type: 'Finished good', kind: 'finished', location: 'Finished Goods', onHand: 9400, reorder: 2500, unit: 'kg' },
    { id: 'FG-202', name: 'Wheat flour', sku: 'FG-WF-102', type: 'Finished good', kind: 'finished', location: 'Finished Goods', onHand: 6700, reorder: 2500, unit: 'kg' },
    { id: 'FG-203', name: 'Rice bran', sku: 'FG-RB-103', type: 'Finished good', kind: 'finished', location: 'Finished Goods', onHand: 1450, reorder: 1800, unit: 'kg' },
  ];

  const purchaseOrders = [
    { id: 'PO-1047', supplier: 'GreenFields Grain Co.', material: 'Maize grain', quantity: 12000, unit: 'kg', expected: addDays(0), status: 'In transit' },
    { id: 'PO-1046', supplier: 'Sun Valley Commodities', material: 'Paddy rice', quantity: 8000, unit: 'kg', expected: addDays(1), status: 'Ordered' },
    { id: 'PO-1045', supplier: 'HarvestBridge Farms', material: 'Wheat grain', quantity: 6500, unit: 'kg', expected: addDays(-1), status: 'Received' },
  ];

  const batches = [
    { id: 'MB-023', material: 'Maize grain', quantity: 8000, line: 'Mill line 01', progress: 65, yield: 82, status: 'In progress' },
    { id: 'MB-022', material: 'Wheat grain', quantity: 5400, line: 'Mill line 02', progress: 100, yield: 84, status: 'Completed' },
    { id: 'MB-021', material: 'Maize grain', quantity: 6200, line: 'Mill line 01', progress: 100, yield: 81, status: 'Completed' },
  ];

  const inspections = [
    { id: 'QC-091', batch: 'MB-023', item: 'Maize grain', moisture: 12.4, grade: 'Grade A', inspector: 'A. Rahman', result: 'Passed', date: todayISO },
    { id: 'QC-090', batch: 'MB-022', item: 'Wheat flour', moisture: 11.8, grade: 'Grade A', inspector: 'S. Iqbal', result: 'Passed', date: addDays(-1) },
    { id: 'QC-089', batch: 'LOT-804', item: 'Paddy rice', moisture: 15.7, grade: 'Grade B', inspector: 'A. Rahman', result: 'On hold', date: addDays(-1) },
    { id: 'QC-088', batch: 'MB-021', item: 'Maize flour', moisture: 12.1, grade: 'Grade A', inspector: 'S. Iqbal', result: 'Passed', date: addDays(-2) },
  ];

  const packages = [
    { sku: 'PK-MF-01', product: 'Maize flour', size: '1 kg bag', line: 'Pack line A', available: 1840, today: 620 },
    { sku: 'PK-MF-05', product: 'Maize flour', size: '5 kg bag', line: 'Pack line B', available: 420, today: 150 },
    { sku: 'PK-WF-01', product: 'Wheat flour', size: '1 kg bag', line: 'Pack line A', available: 1620, today: 480 },
    { sku: 'PK-RB-25', product: 'Rice bran', size: '25 kg sack', line: 'Pack line C', available: 38, today: 24 },
  ];

  const packagingRuns = [
    { id: 'PR-318', product: 'Maize flour', batch: 'MB-023', size: '1 kg bag', quantity: 620, operator: 'N. Khan', status: 'Complete' },
    { id: 'PR-317', product: 'Wheat flour', batch: 'MB-022', size: '1 kg bag', quantity: 480, operator: 'F. Ali', status: 'Complete' },
    { id: 'PR-316', product: 'Maize flour', batch: 'MB-021', size: '5 kg bag', quantity: 150, operator: 'N. Khan', status: 'Complete' },
  ];

  const dispatches = [
    { id: 'DSP-204', customer: 'Citywide Grocers', route: 'North district', orders: 2, departure: '11:30', status: 'Ready' },
    { id: 'DSP-203', customer: 'Meadow Market', route: 'Central district', orders: 3, departure: '09:15', status: 'In transit' },
    { id: 'DSP-202', customer: 'Fresh Basket Co.', route: 'East district', orders: 1, departure: 'Yesterday', status: 'Delivered' },
  ];

  const $ = (selector) => document.querySelector(selector);
  const dialog = $('#operationDialog');
  const form = $('#operationForm');
  const fields = $('#operationDialogFields');
  let inventoryFilter = 'all';
  let activeOperation = '';

  function dateKey(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
  }

  function addDays(offset) {
    const date = new Date();
    date.setDate(date.getDate() + offset);
    return dateKey(date);
  }

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (character) => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;',
    })[character]);
  }

  function formatNumber(value, decimals = 0) {
    return new Intl.NumberFormat(undefined, {
      minimumFractionDigits: decimals,
      maximumFractionDigits: decimals,
    }).format(Number(value) || 0);
  }

  function formatDate(value) {
    const date = new Date(`${value}T12:00:00`);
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
      'Ready to dispatch': 'status-running',
      Ready: 'status-ordered',
      Delivered: 'status-received',
      'In use': 'status-transit',
      Complete: 'status-received',
    };
    return `<span class="status-badge ${classes[status] || ''}">${escapeHtml(status)}</span>`;
  }

  function toast(message, type = 'success') {
    const node = $('#toast');
    node.textContent = message;
    node.className = `toast show ${type}`;
    window.clearTimeout(toast.timeout);
    toast.timeout = window.setTimeout(() => {
      node.className = 'toast';
    }, 4200);
  }

  function renderDashboard() {
    const rawStock = inventory.filter((item) => item.kind === 'raw').reduce((total, item) => total + item.onHand, 0);
    const lowStock = inventory.filter((item) => item.onHand < item.reorder);
    $('#dashboardStock').textContent = formatNumber(rawStock / 1000, 1);
    $('#dashboardDispatchCount').innerHTML = `${dispatches.filter((item) => item.status !== 'Delivered').length + 6} <small>orders</small>`;
    $('#dashboardBatchRows').innerHTML = batches.filter((batch) => batch.status !== 'Completed').map((batch) => `
      <tr><td><strong>${escapeHtml(batch.id)}</strong></td><td>${escapeHtml(batch.material)}</td><td>${escapeHtml(batch.line)}</td>
      <td><span class="table-progress"><i style="width:${batch.progress}%"></i></span><small>${batch.progress}%</small></td><td>${badge(batch.status)}</td></tr>
    `).join('') || '<tr><td colspan="5" class="empty-cart">No active production batches.</td></tr>';
    $('#dashboardLowStock').innerHTML = lowStock.map((item) => `
      <div class="stock-watch-item"><span class="stock-watch-dot"></span><span><strong>${escapeHtml(item.name)}</strong><small>${escapeHtml(item.location)} · Reorder at ${formatNumber(item.reorder)} ${escapeHtml(item.unit)}</small></span><b>${formatNumber(item.onHand)} ${escapeHtml(item.unit)}</b></div>
    `).join('') || '<p class="form-help">All stock levels are healthy.</p>';
  }

  function renderProcurement() {
    const search = $('#procurementSearch').value.trim().toLowerCase();
    const status = $('#procurementStatus').value;
    const openOrders = purchaseOrders.filter((order) => order.status !== 'Received');
    const filtered = purchaseOrders.filter((order) => {
      const matchesSearch = `${order.id} ${order.supplier} ${order.material}`.toLowerCase().includes(search);
      return matchesSearch && (status === 'all' || order.status === status);
    });
    const incomingKg = openOrders.reduce((total, order) => total + order.quantity * (order.unit === 'tons' ? 1000 : 1), 0);
    $('#procurementOpenCount').textContent = openOrders.length;
    $('#procurementIncomingWeight').textContent = formatNumber(incomingKg / 1000, 1);
    $('#procurementSupplierCount').textContent = new Set(openOrders.map((order) => order.supplier)).size;
    $('#procurementRows').innerHTML = filtered.map((order) => `
      <tr><td><strong>${escapeHtml(order.id)}</strong></td><td>${escapeHtml(order.supplier)}</td><td>${escapeHtml(order.material)}</td>
      <td class="tabular-nums">${formatNumber(order.quantity)} ${escapeHtml(order.unit)}</td><td>${formatDate(order.expected)}</td><td>${badge(order.status)}</td>
      <td>${order.status === 'In transit'
        ? `<button type="button" class="small-action" data-receive="${escapeHtml(order.id)}">Receive stock</button>`
        : order.status === 'Ordered'
          ? `<button type="button" class="small-action" data-send="${escapeHtml(order.id)}">Mark in transit</button>`
          : '<span class="table-muted">—</span>'}</td></tr>
    `).join('') || '<tr><td colspan="7" class="empty-cart">No purchase orders match this filter.</td></tr>';
  }

  function renderProcessing() {
    const active = batches.filter((batch) => batch.status !== 'Completed');
    $('#processingActiveCount').textContent = active.length;
    $('#processingRows').innerHTML = batches.map((batch) => `
      <tr><td><strong>${escapeHtml(batch.id)}</strong></td><td>${escapeHtml(batch.material)}</td><td class="tabular-nums">${formatNumber(batch.quantity)} kg</td>
      <td>${escapeHtml(batch.line)}</td><td class="tabular-nums">${formatNumber(batch.yield, 1)}%</td>
      <td><span class="table-progress"><i style="width:${batch.progress}%"></i></span><small>${batch.progress}%</small></td><td>${badge(batch.status)}</td>
      <td>${batch.status === 'Completed' ? '<span class="table-muted">—</span>' : `<button type="button" class="small-action" data-progress="${escapeHtml(batch.id)}">Advance stage</button>`}</td></tr>
    `).join('');
  }

  function renderQuality() {
    const filter = $('#qualityFilter').value;
    const filtered = inspections.filter((inspection) => filter === 'all' || inspection.result === filter);
    $('#qualityTodayCount').textContent = inspections.filter((inspection) => inspection.date === todayISO).length;
    $('#qualityHoldCount').textContent = inspections.filter((inspection) => inspection.result === 'On hold').length;
    $('#qualityRows').innerHTML = filtered.map((inspection) => `
      <tr><td><strong>${escapeHtml(inspection.id)}</strong><small class="table-secondary">${formatDate(inspection.date)}</small></td>
      <td>${escapeHtml(inspection.batch)}</td><td>${escapeHtml(inspection.item)}</td><td class="tabular-nums">${formatNumber(inspection.moisture, 1)}%</td>
      <td>${escapeHtml(inspection.grade)}</td><td>${escapeHtml(inspection.inspector)}</td><td>${badge(inspection.result)}</td></tr>
    `).join('') || '<tr><td colspan="7" class="empty-cart">No inspections match this filter.</td></tr>';
  }

  function renderPackaging() {
    $('#packagingTodayCount').textContent = formatNumber(packagingRuns.reduce((total, run) => total + run.quantity, 0));
    const finishedStock = inventory
      .filter((item) => item.kind === 'finished')
      .reduce((total, item) => total + item.onHand, 0);
    $('#packagingFinishedStock').textContent = formatNumber(finishedStock / 1000, 1);
    $('#packagingRows').innerHTML = packages.map((item) => {
      const status = item.available < 100 ? 'Low' : 'In stock';
      return `<tr><td><strong>${escapeHtml(item.product)}</strong><small class="table-secondary">${escapeHtml(item.sku)}</small></td>
        <td>${escapeHtml(item.size)}</td><td>${escapeHtml(item.line)}</td><td class="tabular-nums">${formatNumber(item.available)} packs</td>
        <td class="tabular-nums">${formatNumber(item.today)} packs</td><td>${badge(status)}</td></tr>`;
    }).join('');
    $('#packagingRunRows').innerHTML = packagingRuns.map((run) => `
      <tr><td><strong>${escapeHtml(run.id)}</strong></td><td>${escapeHtml(run.product)}</td><td>${escapeHtml(run.batch)}</td>
      <td>${escapeHtml(run.size)}</td><td class="tabular-nums">${formatNumber(run.quantity)} packs</td><td>${escapeHtml(run.operator)}</td><td>${badge(run.status)}</td></tr>
    `).join('');
  }

  function renderInventory() {
    const search = $('#inventorySearch').value.trim().toLowerCase();
    const location = $('#inventoryLocation').value;
    const lowCount = inventory.filter((item) => item.onHand < item.reorder).length;
    $('#inventoryAllCount').textContent = inventory.length;
    $('#inventoryLowCount').textContent = lowCount;
    $('#inventoryRawCount').textContent = inventory.filter((item) => item.kind === 'raw').length;
    $('#inventoryFinishedCount').textContent = inventory.filter((item) => item.kind === 'finished').length;
    const filtered = inventory.filter((item) => {
      const matchesSearch = `${item.name} ${item.sku} ${item.location}`.toLowerCase().includes(search);
      const matchesLocation = location === 'all' || item.location === location;
      const matchesKind = inventoryFilter === 'all'
        || (inventoryFilter === 'low' && item.onHand < item.reorder)
        || item.kind === inventoryFilter;
      return matchesSearch && matchesLocation && matchesKind;
    });
    $('#inventoryRows').innerHTML = filtered.map((item) => {
      const percent = Math.min(100, Math.round(item.onHand / item.reorder * 100));
      const status = item.onHand < item.reorder ? 'Low' : 'In stock';
      return `<tr><td><strong>${escapeHtml(item.name)}</strong><small class="table-secondary">${escapeHtml(item.sku)}</small></td>
        <td>${escapeHtml(item.type)}</td><td>${escapeHtml(item.location)}</td><td class="tabular-nums">${formatNumber(item.onHand)} ${escapeHtml(item.unit)}</td>
        <td class="tabular-nums">${formatNumber(item.reorder)} ${escapeHtml(item.unit)}</td>
        <td><span class="table-progress ${status === 'Low' ? 'progress-low' : ''}"><i style="width:${percent}%"></i></span><small>${percent}%</small></td><td>${badge(status)}</td></tr>`;
    }).join('') || '<tr><td colspan="7" class="empty-cart">No inventory items match this filter.</td></tr>';
  }

  function renderDistribution() {
    $('#distributionRows').innerHTML = dispatches.map((dispatch) => {
      const action = dispatch.status === 'Ready'
        ? `<button type="button" class="small-action" data-dispatch="${escapeHtml(dispatch.id)}">Dispatch</button>`
        : dispatch.status === 'In transit'
          ? `<button type="button" class="small-action" data-dispatch="${escapeHtml(dispatch.id)}">Mark delivered</button>`
          : '<span class="table-muted">Complete</span>';
      return `<tr><td><strong>${escapeHtml(dispatch.id)}</strong></td><td>${escapeHtml(dispatch.customer)}</td><td>${escapeHtml(dispatch.route)}</td>
        <td class="tabular-nums">${dispatch.orders}</td><td>${escapeHtml(dispatch.departure)}</td><td>${badge(dispatch.status)}</td><td>${action}</td></tr>`;
    }).join('');
  }

  function renderAll() {
    renderDashboard();
    renderProcurement();
    renderProcessing();
    renderQuality();
    renderPackaging();
    renderInventory();
    renderDistribution();
  }

  function fieldLabel(text) {
    const label = document.createElement('label');
    const caption = document.createElement('span');
    caption.textContent = text;
    label.append(caption);
    return label;
  }

  function selectField(key, options, required) {
    const select = document.createElement('select');
    select.name = key;
    select.required = required;
    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = 'Select an option';
    select.append(placeholder);
    options.forEach((option) => {
      const element = document.createElement('option');
      element.value = option.value;
      element.textContent = option.label;
      select.append(element);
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
    if (field.value) input.value = field.value;
    return input;
  }

  function optionList(items, valueKey, labelFn) {
    return items.map((item) => ({ value: item[valueKey], label: labelFn(item) }));
  }

  function operationConfig(action) {
    const rawMaterials = inventory.filter((item) => item.kind === 'raw');
    const configs = {
      newPurchaseOrder: {
        title: 'Create purchase order',
        description: 'Add a sample order to preview the supplier and receiving workflow.',
        submit: 'Create preview order',
        fields: [
          { key: 'supplier', label: 'Supplier', required: true, placeholder: 'Supplier name' },
          { key: 'material', label: 'Raw material', required: true, placeholder: 'e.g. Maize grain' },
          { key: 'quantity', label: 'Quantity', type: 'number', min: '0.01', step: '0.01', required: true },
          { key: 'unit', label: 'Unit', type: 'select', required: true, options: ['kg', 'tons'].map((value) => ({ value, label: value })) },
          { key: 'expected', label: 'Expected delivery', type: 'date', required: true, value: addDays(3) },
        ],
      },
      newBatch: {
        title: 'Start processing batch',
        description: 'Allocate raw stock to a sample milling batch.',
        submit: 'Start preview batch',
        fields: [
          { key: 'materialId', label: 'Raw material', type: 'select', required: true, options: optionList(rawMaterials, 'id', (item) => `${item.name} · ${formatNumber(item.onHand)} ${item.unit}`) },
          { key: 'quantity', label: 'Input quantity (kg)', type: 'number', min: '0.01', step: '0.01', required: true },
          { key: 'line', label: 'Processing line', type: 'select', required: true, options: [{ value: 'Mill line 01', label: 'Mill line 01 · Roller mill' }, { value: 'Mill line 02', label: 'Mill line 02 · Stone mill' }] },
        ],
      },
      newInspection: {
        title: 'Record quality inspection',
        description: 'Record sample results for a raw lot or processing batch.',
        submit: 'Save inspection',
        fields: [
          { key: 'batch', label: 'Batch or lot', type: 'select', required: true, options: optionList(batches, 'id', (batch) => `${batch.id} · ${batch.material}`) },
          { key: 'moisture', label: 'Moisture content (%)', type: 'number', min: '0', max: '30', step: '0.1', required: true, value: '12.0' },
          { key: 'grade', label: 'Quality grade', type: 'select', required: true, options: ['Grade A', 'Grade B', 'Grade C'].map((value) => ({ value, label: value })) },
          { key: 'result', label: 'Inspection result', type: 'select', required: true, options: ['Passed', 'On hold', 'Rejected'].map((value) => ({ value, label: value })) },
          { key: 'inspector', label: 'Inspector', required: true, placeholder: 'Inspector name' },
        ],
      },
      newPackagingRun: {
        title: 'Record packaging run',
        description: 'Add a sample packaging run to the finished-goods log.',
        submit: 'Save packaging run',
        fields: [
          { key: 'sku', label: 'Product / pack format', type: 'select', required: true, options: optionList(packages, 'sku', (item) => `${item.product} · ${item.size}`) },
          { key: 'quantity', label: 'Number of packs', type: 'number', min: '1', step: '1', required: true },
          { key: 'batch', label: 'Source batch', type: 'select', required: true, options: optionList(batches, 'id', (batch) => `${batch.id} · ${batch.material}`) },
          { key: 'operator', label: 'Operator', required: true, placeholder: 'Operator name' },
        ],
      },
      adjustStock: {
        title: 'Adjust inventory',
        description: 'Apply a sample adjustment. Negative adjustments cannot exceed available stock.',
        submit: 'Apply preview adjustment',
        fields: [
          { key: 'itemId', label: 'Inventory item', type: 'select', required: true, options: optionList(inventory, 'id', (item) => `${item.name} · ${formatNumber(item.onHand)} ${item.unit}`) },
          { key: 'quantity', label: 'Adjustment (+/- quantity)', type: 'number', step: '0.01', required: true, value: '0' },
          { key: 'reason', label: 'Reason', required: true, placeholder: 'e.g. Cycle count correction' },
        ],
      },
    };
    return configs[action] || null;
  }

  function openDialog(action) {
    const config = operationConfig(action);
    if (!config) return;
    $('#operationDialogTitle').textContent = config.title;
    $('#operationDialogDescription').textContent = config.description;
    $('#operationSubmitButton').textContent = config.submit;
    activeOperation = action;
    fields.replaceChildren();
    config.fields.forEach((field) => {
      const label = fieldLabel(field.label);
      const input = field.type === 'select'
        ? selectField(field.key, field.options, field.required)
        : inputField(field);
      label.append(input);
      fields.append(label);
    });
    dialog.showModal();
    fields.querySelector('input, select')?.focus();
  }

  function nextId(items, prefix, key = 'id') {
    const highest = items.reduce((max, item) => {
      const number = Number(item[key].match(/\d+$/)?.[0] || 0);
      return Math.max(max, number);
    }, 0);
    return `${prefix}${String(highest + 1).padStart(3, '0')}`;
  }

  function completeOperation(action, values) {
    if (action === 'newPurchaseOrder') {
      purchaseOrders.unshift({
        id: nextId(purchaseOrders, 'PO-'),
        supplier: values.supplier.trim(),
        material: values.material.trim(),
        quantity: Number(values.quantity),
        unit: values.unit,
        expected: values.expected,
        status: 'Ordered',
      });
      return 'Purchase order added to the preview.';
    }

    if (action === 'newBatch') {
      const item = inventory.find((entry) => entry.id === values.materialId);
      const quantity = Number(values.quantity);
      if (!item || quantity > item.onHand) {
        throw new Error('Batch input cannot exceed available raw material stock.');
      }
      item.onHand -= quantity;
      batches.unshift({
        id: nextId(batches, 'MB-'),
        material: item.name,
        quantity,
        line: values.line,
        progress: 10,
        yield: 0,
        status: 'In progress',
      });
      return 'Processing batch started in the preview.';
    }

    if (action === 'newInspection') {
      inspections.unshift({
        id: nextId(inspections, 'QC-'),
        batch: values.batch,
        item: batches.find((batch) => batch.id === values.batch)?.material || 'Production lot',
        moisture: Number(values.moisture),
        grade: values.grade,
        result: values.result,
        inspector: values.inspector.trim(),
        date: todayISO,
      });
      return 'Quality inspection added to the preview.';
    }

    if (action === 'newPackagingRun') {
      const item = packages.find((entry) => entry.sku === values.sku);
      const quantity = Number(values.quantity);
      if (!item || quantity < 1) throw new Error('Enter a valid packaging quantity.');
      const packWeight = Number(item.size.match(/\d+(?:\.\d+)?/)?.[0] || 1);
      const finishedStock = inventory.find((entry) => entry.kind === 'finished' && entry.name.toLowerCase() === item.product.toLowerCase());
      if (!finishedStock || quantity * packWeight > finishedStock.onHand) {
        throw new Error('Packaging quantity cannot exceed available finished-goods stock.');
      }
      finishedStock.onHand -= quantity * packWeight;
      item.available += quantity;
      item.today += quantity;
      packagingRuns.unshift({
        id: nextId(packagingRuns, 'PR-'),
        product: item.product,
        batch: values.batch,
        size: item.size,
        quantity,
        operator: values.operator.trim(),
        status: 'Complete',
      });
      return 'Packaging run added to the preview.';
    }

    if (action === 'adjustStock') {
      const item = inventory.find((entry) => entry.id === values.itemId);
      const quantity = Number(values.quantity);
      if (!item || !Number.isFinite(quantity) || quantity === 0) {
        throw new Error('Enter a non-zero stock adjustment.');
      }
      if (item.onHand + quantity < 0) {
        throw new Error('Adjustment cannot reduce stock below zero.');
      }
      item.onHand += quantity;
      return `Stock adjustment applied: ${values.reason.trim()}.`;
    }

    return '';
  }

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    try {
      const values = Object.fromEntries(new FormData(form).entries());
      const message = completeOperation(activeOperation, values);
      dialog.close();
      form.reset();
      activeOperation = '';
      renderAll();
      toast(message);
    } catch (error) {
      toast(error.message, 'error');
    }
  });

  document.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) return;
    const closeButton = target.closest('[data-close-dialog]');
    if (closeButton) {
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
      openDialog(operation.dataset.operation);
      return;
    }
    const receive = target.closest('[data-receive]');
    if (receive) {
      const order = purchaseOrders.find((item) => item.id === receive.dataset.receive);
      if (!order || order.status !== 'In transit') return;
      let item = inventory.find((entry) => entry.kind === 'raw' && entry.name.toLowerCase().includes(order.material.toLowerCase()));
      if (!item) {
        const id = nextId(inventory.filter((entry) => entry.kind === 'raw'), 'MAT-');
        item = {
          id,
          name: order.material,
          sku: `RM-${id}`,
          type: 'Raw material',
          kind: 'raw',
          location: 'Warehouse B',
          onHand: 0,
          reorder: 1000,
          unit: 'kg',
        };
        inventory.push(item);
      }
      item.onHand += order.unit === 'tons' ? order.quantity * 1000 : order.quantity;
      order.status = 'Received';
      renderAll();
      toast(`${formatNumber(order.quantity)} ${order.unit} received into ${item.location}.`);
      return;
    }
    const send = target.closest('[data-send]');
    if (send) {
      const order = purchaseOrders.find((item) => item.id === send.dataset.send);
      if (!order || order.status !== 'Ordered') return;
      order.status = 'In transit';
      renderAll();
      toast(`${order.id} marked in transit.`);
      return;
    }
    const advance = target.closest('[data-progress]');
    if (advance) {
      const batch = batches.find((item) => item.id === advance.dataset.progress);
      if (!batch || batch.status === 'Completed') return;
      batch.progress = Math.min(100, batch.progress + 25);
      if (batch.progress === 100) {
        batch.status = 'Completed';
        batch.yield = 82;
        const outputName = batch.material.toLowerCase().includes('wheat') ? 'Wheat flour' : 'Maize flour';
        const output = inventory.find((item) => item.name.toLowerCase() === outputName.toLowerCase());
        if (output) output.onHand += Math.round(batch.quantity * batch.yield / 100);
      }
      renderAll();
      toast(batch.status === 'Completed' ? `${batch.id} completed; finished stock was updated.` : `${batch.id} advanced to ${batch.progress}%.`);
      return;
    }
    const dispatchButton = target.closest('[data-dispatch]');
    if (dispatchButton) {
      const dispatch = dispatches.find((item) => item.id === dispatchButton.dataset.dispatch);
      if (!dispatch) return;
      dispatch.status = dispatch.status === 'Ready' ? 'In transit' : 'Delivered';
      renderAll();
      toast(`${dispatch.id} marked ${dispatch.status.toLowerCase()}.`);
      return;
    }
    const filter = target.closest('[data-inventory-filter]');
    if (filter) {
      inventoryFilter = filter.dataset.inventoryFilter;
      document.querySelectorAll('.inventory-filter').forEach((button) => {
        button.classList.toggle('active', button === filter);
      });
      renderInventory();
    }
  });

  $('#procurementSearch').addEventListener('input', renderProcurement);
  $('#procurementStatus').addEventListener('change', renderProcurement);
  $('#qualityFilter').addEventListener('change', renderQuality);
  $('#inventorySearch').addEventListener('input', renderInventory);
  $('#inventoryLocation').addEventListener('change', renderInventory);
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });

  $('#dashboardUser').textContent = ($('#currentUser').textContent.split('·')[0] || 'team').trim();
  $('#dashboardDate').textContent = new Intl.DateTimeFormat(undefined, {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  }).format(today);
  renderAll();
})();
