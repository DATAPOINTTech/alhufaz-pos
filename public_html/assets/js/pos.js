(() => {
  const CART_KEY = 'usman-agro-pos-cart-v2';
  const CATALOG_KEY = 'usman-agro-pos-catalog-v2';
  const CATEGORY_KEY = 'usman-agro-pos-categories-v2';
  const cart = new Map();
  const savedCatalog = readStorage(CATALOG_KEY, []);
  const savedCategories = readStorage(CATEGORY_KEY, []);
  let catalog = Array.isArray(savedCatalog) ? savedCatalog : [];
  let categories = Array.isArray(savedCategories) ? savedCategories : [];
  let activeCategory = 'all';
  let permissions = new Set();
  let currentUser = null;
  let csrfToken = '';
  let licenseInfo = null;
  let paymentAccounts = [];
  let adminData = null;
  let selectedSale = null;
  let selectedSaleAction = '';
  let searchTimer;

  const $ = (selector) => document.querySelector(selector);
  const els = {
    authScreen: $('#authScreen'),
    authMessage: $('#authMessage'),
    setupForm: $('#setupForm'),
    loginForm: $('#loginForm'),
    databaseHelp: $('#databaseHelp'),
    appShell: $('#appShell'),
    currentUser: $('#currentUser'),
    todayDate: $('#todayDate'),
    logout: $('#logoutButton'),
    search: $('#productSearch'),
    products: $('#productGrid'),
    categories: $('#categoryList'),
    catalogCount: $('#catalogCount'),
    rows: $('#cartRows'),
    cartCount: $('#cartCount'),
    subtotal: $('#subtotal'),
    discountVal: $('#discountVal'),
    discountType: $('#discountType'),
    discountAmount: $('#discountAmount'),
    charges: $('#additionalCharges'),
    chargesTotal: $('#chargesTotal'),
    totalAmount: $('#totalAmount'),
    paidAmount: $('#paidAmount'),
    paidTotal: $('#paidTotal'),
    balanceDue: $('#balanceDue'),
    changeAmount: $('#changeAmount'),
    paymentMethod: $('#paymentMethod'),
    cashAccount: $('#cashAccount'),
    paymentReference: $('#paymentReference'),
    customerSelect: $('#customerSelect'),
    customerFields: $('#customerFields'),
    customerName: $('#customerName'),
    customerPhone: $('#customerPhone'),
    customerEmail: $('#customerEmail'),
    customerAddress: $('#customerAddress'),
    saleNotes: $('#saleNotes'),
    checkout: $('#checkout'),
    saveQuote: $('#saveQuote'),
    clearCart: $('#clearCart'),
    toast: $('#toast'),
  };

  function readStorage(key, fallback) {
    try {
      const data = JSON.parse(localStorage.getItem(key) || 'null');
      return data === null ? fallback : data;
    } catch {
      return fallback;
    }
  }

  function writeStorage(key, value) {
    try {
      localStorage.setItem(key, JSON.stringify(value));
    } catch {
      toast('This browser cannot save local POS data', 'error');
    }
  }

  function money(value) {
    return (Number(value) || 0).toFixed(2);
  }

  function toast(message, type = '') {
    els.toast.textContent = message;
    els.toast.className = `toast show ${type}`;
    window.clearTimeout(toast.timeout);
    toast.timeout = window.setTimeout(() => {
      els.toast.className = 'toast';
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
    return api(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrfToken,
      },
      body: JSON.stringify(payload),
    });
  }

  async function postForm(url, formData) {
    return api(url, {
      method: 'POST',
      headers: { 'X-CSRF-Token': csrfToken },
      body: formData,
    });
  }

  function setAuthMessage(message, type = '') {
    els.authMessage.textContent = message;
    els.authMessage.className = `auth-message ${type}`;
    els.authMessage.hidden = !message;
  }

  async function checkAuth() {
    els.appShell.hidden = true;
    els.authScreen.hidden = false;
    els.databaseHelp.hidden = true;
    try {
      const result = await api('api/auth_status.php');
      csrfToken = result.data.csrf_token;
      licenseInfo = result.data.license || null;
      if (result.data.user) {
        currentUser = result.data.user;
        permissions = new Set(result.data.permissions || []);
        startApplication();
      } else {
        els.setupForm.hidden = result.data.setup_complete;
        els.loginForm.hidden = !result.data.setup_complete;
        setAuthMessage('');
      }
    } catch (error) {
      els.setupForm.hidden = true;
      els.loginForm.hidden = true;
      els.databaseHelp.hidden = false;
      setAuthMessage(error.message, 'error');
    }
  }

  function can(permission) {
    return permissions.has('*') || permissions.has(permission);
  }

  function startApplication() {
    els.authScreen.hidden = true;
    els.appShell.hidden = false;
    els.currentUser.textContent = `${currentUser.display_name} · ${currentUser.role}`;
    if ($('#dashboardUser')) $('#dashboardUser').textContent = currentUser.display_name;
    els.todayDate.textContent = new Intl.DateTimeFormat(undefined, {
      weekday: 'short',
      year: 'numeric',
      month: 'short',
      day: 'numeric',
    }).format(new Date());
    document.querySelectorAll('.admin-only').forEach((button) => {
      button.hidden = currentUser.role !== 'Admin';
    });
    document.querySelector('[data-view="pos"]').hidden = !can('pos.use');
    document.querySelector('[data-view="sales"]').hidden = !can('sales.view');
    els.checkout.hidden = !can('sales.create') || !can('pos.use');
    els.saveQuote.hidden = !can('quotations.manage') || !can('pos.use');
    $('#newCustomerOption').disabled = !can('customers.manage');
    applyLicenseUI();
    restoreCart();
    renderCart();
    showView('overview');
    loadCatalog();
    loadPaymentAccounts();
    if (can('sales.view')) loadSales();
    bindApplicationEvents();
  }

  function bindApplicationEvents() {
    if (bindApplicationEvents.bound) return;
    bindApplicationEvents.bound = true;

    document.querySelectorAll('.nav-tab').forEach((button) => {
      button.addEventListener('click', async () => {
        const view = button.dataset.view;
        if (view === 'admin' || view === 'bank') await loadAdmin();
        if (view === 'bank') await loadBankData();
        if (view === 'sales') loadSales();
        showView(view);
      });
    });

    els.search.addEventListener('input', () => {
      renderProducts();
      window.clearTimeout(searchTimer);
      searchTimer = window.setTimeout(fetchUncachedSearch, 220);
    });
    els.search.addEventListener('keydown', (event) => {
      if (event.key !== 'Enter') return;
      event.preventDefault();
      const query = els.search.value.trim().toLocaleLowerCase();
      const exact = catalog.find((product) => product.sku_barcode.toLocaleLowerCase() === query);
      if (exact) {
        addProduct(exact);
        els.search.value = '';
        renderProducts();
      }
    });

    els.customerSelect.addEventListener('change', () => {
      els.customerFields.hidden = els.customerSelect.value !== 'new';
    });
    els.clearCart.addEventListener('click', () => {
      cart.clear();
      renderCart();
    });
    [els.discountVal, els.discountType, els.charges, els.paidAmount]
      .forEach((input) => input.addEventListener('input', updateTotals));
    els.paymentMethod.addEventListener('change', () => selectPaymentAccount(els.cashAccount, els.paymentMethod.value));
    $('#registerPaymentMethod').addEventListener('change', () => {
      selectPaymentAccount($('#registerPaymentAccount'), $('#registerPaymentMethod').value);
    });
    els.checkout.addEventListener('click', () => checkout(false));
    els.saveQuote.addEventListener('click', () => checkout(true));
    els.logout.addEventListener('click', logout);

    $('#refreshSales').addEventListener('click', loadSales);
    $('#saveRegisterPayment').addEventListener('click', saveRegisterPayment);
    $('#cancelRegisterPayment').addEventListener('click', closeRegisterPayment);
    $('#refreshAdmin').addEventListener('click', loadAdmin);
    $('#refreshBank').addEventListener('click', loadBankData);
    $('#bankAccountSelect').addEventListener('change', loadBankData);
    $('#bankStart').addEventListener('change', loadBankData);
    $('#bankEnd').addEventListener('change', loadBankData);

    $('#categoryForm').addEventListener('submit', saveCategory);
    $('#cancelCategoryEdit').addEventListener('click', resetCategoryForm);
    $('#productForm').addEventListener('submit', saveProduct);
    $('#cancelProductEdit').addEventListener('click', resetProductForm);
    $('#staffForm').addEventListener('submit', saveStaff);
    $('#cancelStaffEdit').addEventListener('click', resetStaffForm);
    $('#accountForm').addEventListener('submit', saveAccount);
    $('#settingsForm').addEventListener('submit', saveSettings);
    $('#csvStatementForm').addEventListener('submit', importStatement);
    $('#manualStatementForm').addEventListener('submit', addManualStatementLine);
    $('#reconcileForm').addEventListener('submit', finalizeReconciliation);
    $('#licenseActivateForm')?.addEventListener('submit', activateLicenseKey);
    $('#planLockedManageBtn')?.addEventListener('click', () => {
      if (currentUser && currentUser.role === 'Admin') {
        loadAdmin();
        showView('admin');
        $('#licenseAdminCard')?.scrollIntoView({ behavior: 'smooth' });
      }
    });
  }

  function isModuleAllowed(moduleName) {
    if (!licenseInfo) return true;
    if (moduleName === 'admin' || moduleName === 'overview') return true;
    if (!licenseInfo.is_active) return false;
    const mods = Array.isArray(licenseInfo.modules) ? licenseInfo.modules : [];
    return mods.includes(moduleName);
  }

  function formatPkr(amount) {
    return 'PKR ' + new Intl.NumberFormat('en-PK', { maximumFractionDigits: 0 }).format(Number(amount) || 0);
  }

  function applyLicenseUI() {
    if (!licenseInfo) return;
    const badge = $('#activePlanBadge');
    if (badge) {
      const statusSuffix = licenseInfo.is_active ? '' : ` · ${String(licenseInfo.status || '').toUpperCase()}`;
      badge.textContent = `${licenseInfo.plan_name || licenseInfo.plan_tier}${statusSuffix}`;
    }

    document.querySelectorAll('.nav-tab').forEach((btn) => {
      const view = btn.dataset.view;
      btn.classList.toggle('plan-locked', !isModuleAllowed(view));
    });

    const planName = $('#licPlanName');
    const statusEl = $('#licStatus');
    const billingEl = $('#licBilling');
    const expiresEl = $('#licExpires');
    const uidEl = $('#licInstallUid');
    const keyInput = $('#licenseKeyInput');
    if (planName) planName.textContent = `${licenseInfo.plan_name || 'Standard'} (${licenseInfo.billing_cycle || 'monthly'})`;
    if (statusEl) statusEl.textContent = `${String(licenseInfo.status || 'active').toUpperCase()}${licenseInfo.is_active ? ` (${licenseInfo.days_remaining}d left)` : ''}`;
    if (billingEl) billingEl.textContent = formatPkr(licenseInfo.price_pkr);
    if (expiresEl) expiresEl.textContent = licenseInfo.expires_at ? String(licenseInfo.expires_at).slice(0, 10) : '—';
    if (uidEl) uidEl.textContent = licenseInfo.installation_uid || '—';
    if (keyInput && !keyInput.value && licenseInfo.license_key) keyInput.value = licenseInfo.license_key;

    const cards = $('#adminPlanCards');
    if (cards && Array.isArray(licenseInfo.plans)) {
      cards.innerHTML = licenseInfo.plans.map((plan) => {
        const isCurrent = plan.id === licenseInfo.plan_tier;
        return `
          <article class="plan-card ${isCurrent ? 'active-plan' : ''}">
            <div class="plan-card-head">
              <span class="tier-badge tier-${plan.id}">${plan.name}</span>
              <strong class="plan-price">${formatPkr(plan.monthly_pkr)}<small>/mo</small></strong>
            </div>
            <p class="plan-yearly">${formatPkr(plan.yearly_pkr)} / year</p>
            <ul class="plan-features">${(plan.features || []).map((f) => `<li>${f}</li>`).join('')}</ul>
          </article>
        `;
      }).join('');
    }
  }

  async function activateLicenseKey(event) {
    event.preventDefault();
    const key = ($('#licenseKeyInput')?.value || '').trim();
    if (!key) return;
    try {
      const res = await postJson('api/license_activate.php', { license_key: key });
      licenseInfo = res.data;
      applyLicenseUI();
      toast(`License activated: ${licenseInfo.plan_name} (${licenseInfo.billing_cycle})`, 'success');
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  function showView(name) {
    const allowed = isModuleAllowed(name);
    const banner = $('#planLockedBanner');
    if (banner) {
      banner.hidden = allowed;
      if (!allowed && licenseInfo) {
        const desc = $('#planLockedDesc');
        if (desc) {
          desc.textContent = !licenseInfo.is_active
            ? `Your license status is ${String(licenseInfo.status || '').toUpperCase()}. Activate or renew it in the Company License Portal.`
            : `Your ${licenseInfo.plan_name} plan includes POS, Admin, Purchase, and Bank. Upgrade to Pro or Enterprise to unlock this module.`;
        }
      }
    }
    document.querySelectorAll('[data-view-panel]').forEach((panel) => {
      panel.hidden = !allowed || panel.dataset.viewPanel !== name;
    });
    document.querySelectorAll('.nav-tab').forEach((button) => {
      button.classList.toggle('active', button.dataset.view === name);
    });
  }

  async function logout() {
    try {
      await postJson('api/logout.php', {});
      currentUser = null;
      permissions = new Set();
      await checkAuth();
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  els.setupForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = new FormData(els.setupForm);
    try {
      await postJson('api/setup_admin.php', {
        display_name: form.get('display_name'),
        username: form.get('username'),
        password: form.get('password'),
      });
      els.setupForm.reset();
      await checkAuth();
    } catch (error) {
      setAuthMessage(error.message, 'error');
    }
  });

  els.loginForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = new FormData(els.loginForm);
    try {
      await postJson('api/login.php', {
        username: form.get('username'),
        password: form.get('password'),
      });
      els.loginForm.reset();
      await checkAuth();
    } catch (error) {
      setAuthMessage(error.message, 'error');
    }
  });

  function saveCart() {
    writeStorage(CART_KEY, [...cart.values()]);
  }

  function restoreCart() {
    const saved = readStorage(CART_KEY, []);
    if (!Array.isArray(saved)) return;
    saved.forEach((item) => {
      const id = Number(item.id);
      const quantity = Number(item.quantity);
      if (id > 0 && quantity > 0 && Number.isFinite(quantity)) {
        cart.set(id, {
          id,
          name: String(item.name || ''),
          sku: String(item.sku || ''),
          batch: String(item.batch || ''),
          unit: String(item.unit || 'KG'),
          price: Number(item.price) || 0,
          stock: Number(item.stock) || 0,
          quantity,
        });
      }
    });
  }

  function normalizeProduct(row) {
    return {
      id: Number(row.id),
      category_id: row.category_id === null ? null : Number(row.category_id),
      sku_barcode: String(row.sku_barcode || ''),
      name: String(row.name || ''),
      unit: String(row.unit || 'KG'),
      price: Number(row.price) || 0,
      batch_number: String(row.batch_number || ''),
      stock_qty: Number(row.stock_qty) || 0,
      category_name: String(row.category_name || ''),
      category_color: String(row.category_color || '#3b82f6'),
    };
  }

  async function loadCatalog() {
    try {
      const [productResponse, categoryResponse] = await Promise.all([
        api('api/search.php?limit=500'),
        api('api/categories.php'),
      ]);
      catalog = productResponse.data.map(normalizeProduct);
      categories = categoryResponse.data;
      writeStorage(CATALOG_KEY, catalog);
      writeStorage(CATEGORY_KEY, categories);
      refreshCartProducts();
      renderCategories();
      renderProducts();
    } catch (error) {
      if (catalog.length) {
        catalog = catalog.map(normalizeProduct);
        categories = categories.length ? categories : categoriesFromProducts(catalog);
        refreshCartProducts();
        renderCategories();
        renderProducts();
        toast('Offline mode: showing saved products. Sales require a connection.', 'error');
      } else {
        $('#catalogCount').textContent = 'Catalogue unavailable';
        showCatalogMessage('Cannot load products. Check your connection and database setup.');
        toast(error.message, 'error');
      }
    }
  }

  async function loadPaymentAccounts() {
    try {
      const result = await api('api/payment_accounts.php');
      paymentAccounts = result.data;
      setAccountOptions(els.cashAccount, paymentAccounts, true);
      setAccountOptions($('#registerPaymentAccount'), paymentAccounts, true);
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  function setAccountOptions(select, accounts, chooseCash) {
    select.replaceChildren();
    if (!accounts.length) {
      const option = new Option('No active accounts configured', '');
      select.add(option);
      return;
    }

    function selectPaymentAccount(select, method) {
      const accountType = {
        Cash: 'Cash',
        Card: 'Card',
        'Mobile Money': 'Mobile Money',
        'Bank Transfer': 'Bank',
      }[method];
      if (paymentAccounts.some((account) =>
        String(account.id) === select.value && account.account_type === accountType
      )) {
        return;
      }
      const match = paymentAccounts.find((account) => account.account_type === accountType);
      select.value = match ? String(match.id) : '';
    }
    accounts.forEach((account) => {
      const suffix = account.account_number ? ` · ${account.account_number}` : '';
      select.add(new Option(`${account.name} (${account.account_type})${suffix}`, account.id));
    });
    if (chooseCash) {
      const cashAccount = accounts.find((account) => account.account_type === 'Cash');
      select.value = String(cashAccount ? cashAccount.id : accounts[0].id);
    }
  }

  function categoriesFromProducts(products) {
    const known = new Map();
    products.forEach((product) => {
      if (product.category_id && !known.has(product.category_id)) {
        known.set(product.category_id, {
          id: product.category_id,
          name: product.category_name,
          color_code: product.category_color,
        });
      }
    });
    return [...known.values()];
  }

  function refreshCartProducts() {
    const productsById = new Map(catalog.map((product) => [product.id, product]));
    cart.forEach((item, id) => {
      const product = productsById.get(id);
      if (!product) return;
      item.name = product.name;
      item.sku = product.sku_barcode;
      item.batch = product.batch_number;
      item.unit = product.unit;
      item.price = product.price;
      item.stock = product.stock_qty;
    });
    renderCart();
  }

  function renderCategories() {
    els.categories.replaceChildren();
    const allButton = makeCategoryButton('all', 'All products');
    els.categories.appendChild(allButton);
    categories.forEach((category) => {
      els.categories.appendChild(makeCategoryButton(String(category.id), category.name));
    });
  }

  function makeCategoryButton(id, label) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = `category-chip${activeCategory === id ? ' active' : ''}`;
    button.dataset.category = id;
    button.textContent = label;
    button.addEventListener('click', () => {
      activeCategory = id;
      renderCategories();
      renderProducts();
    });
    return button;
  }

  function getVisibleProducts() {
    const query = els.search.value.trim().toLocaleLowerCase();
    return catalog.filter((product) => {
      const matchesCategory = activeCategory === 'all'
        || String(product.category_id) === activeCategory;
      const haystack = [
        product.name,
        product.sku_barcode,
        product.batch_number,
        product.category_name,
      ].join(' ').toLocaleLowerCase();
      return matchesCategory && (!query || haystack.includes(query));
    });
  }

  function showCatalogMessage(message) {
    els.products.replaceChildren();
    const node = document.createElement('div');
    node.className = 'catalog-message';
    node.textContent = message;
    els.products.appendChild(node);
  }

  function renderProducts() {
    const products = getVisibleProducts();
    els.products.replaceChildren();
    $('#catalogCount').textContent = `${products.length} ${products.length === 1 ? 'product' : 'products'}`;
    if (!products.length) {
      showCatalogMessage(els.search.value.trim() ? 'No matching products found.' : 'No products in this category.');
      return;
    }

    products.forEach((product) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'product-card';
      button.disabled = product.stock_qty <= 0;
      button.setAttribute('aria-label', `Add ${product.name} to cart`);
      const category = document.createElement('span');
      category.className = 'product-category';
      category.style.setProperty('--category-color', product.category_color);
      category.textContent = product.category_name || 'Uncategorized';
      const name = document.createElement('strong');
      name.className = 'product-name';
      name.textContent = product.name;
      const details = document.createElement('span');
      details.className = 'product-details';
      details.textContent = `${product.sku_barcode} · Batch ${product.batch_number || '—'}`;
      const footer = document.createElement('span');
      footer.className = 'product-footer';
      const price = document.createElement('strong');
      price.textContent = `${money(product.price)} / ${product.unit}`;
      const stock = document.createElement('small');
      stock.textContent = product.stock_qty <= 0
        ? 'Out of stock'
        : `${money(product.stock_qty)} ${product.unit} in stock`;
      footer.append(price, stock);
      button.append(category, name, details, footer);
      button.addEventListener('click', () => addProduct(product));
      els.products.appendChild(button);
    });
  }

  async function fetchUncachedSearch() {
    const query = els.search.value.trim();
    if (!query || getVisibleProducts().length) return;
    try {
      const result = await api(`api/search.php?q=${encodeURIComponent(query)}&limit=100`);
      const found = result.data.map(normalizeProduct);
      const byId = new Map(catalog.map((product) => [product.id, product]));
      found.forEach((product) => byId.set(product.id, product));
      catalog = [...byId.values()];
      writeStorage(CATALOG_KEY, catalog);
      renderProducts();
    } catch {
      // Cached products remain available while offline.
    }
  }

  function addProduct(product) {
    if (product.stock_qty <= 0) {
      toast('Product is out of stock', 'error');
      return;
    }
    const existing = cart.get(product.id);
    if (existing) {
      if (existing.quantity + 1 > existing.stock) {
        toast('Maximum available stock reached', 'error');
        return;
      }
      existing.quantity = Math.round((existing.quantity + 1) * 100) / 100;
    } else {
      cart.set(product.id, {
        id: product.id,
        name: product.name,
        sku: product.sku_barcode,
        batch: product.batch_number,
        unit: product.unit,
        price: product.price,
        stock: product.stock_qty,
        quantity: 1,
      });
    }
    renderCart();
  }

  function setQuantity(id, value) {
    const item = cart.get(id);
    if (!item) return;
    const quantity = Number(value);
    if (!Number.isFinite(quantity) || quantity <= 0) {
      cart.delete(id);
    } else if (quantity > item.stock) {
      toast('Quantity exceeds the available stock', 'error');
      return;
    } else if (Math.round(quantity * 100) !== quantity * 100) {
      toast('Quantity supports up to 2 decimal places', 'error');
      return;
    } else {
      item.quantity = quantity;
    }
    renderCart();
  }

  function renderCart() {
    els.rows.replaceChildren();
    if (!cart.size) {
      const row = document.createElement('tr');
      const cell = document.createElement('td');
      cell.colSpan = 5;
      cell.className = 'empty-cart';
      cell.textContent = 'Add products from the catalogue to begin.';
      row.appendChild(cell);
      els.rows.appendChild(row);
    } else {
      cart.forEach((item) => {
        const row = document.createElement('tr');
        const name = document.createElement('td');
        name.className = 'cart-product';
        const title = document.createElement('strong');
        title.textContent = item.name;
        const meta = document.createElement('small');
        meta.textContent = `${item.sku} · Batch ${item.batch || '—'}`;
        name.append(title, meta);
        const price = document.createElement('td');
        price.textContent = `${money(item.price)} / ${item.unit}`;
        const qtyCell = document.createElement('td');
        const qty = document.createElement('input');
        qty.type = 'number';
        qty.min = '0.01';
        qty.max = String(item.stock);
        qty.step = '0.01';
        qty.value = item.quantity.toFixed(2);
        qty.className = 'quantity-input';
        qty.setAttribute('aria-label', `Quantity of ${item.name}`);
        qty.addEventListener('change', () => setQuantity(item.id, qty.value));
        qtyCell.appendChild(qty);
        const amount = document.createElement('td');
        amount.textContent = money(item.price * item.quantity);
        const actions = document.createElement('td');
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'remove-item';
        remove.textContent = '×';
        remove.setAttribute('aria-label', `Remove ${item.name}`);
        remove.addEventListener('click', () => {
          cart.delete(item.id);
          renderCart();
        });
        actions.appendChild(remove);
        row.append(name, price, qtyCell, amount, actions);
        els.rows.appendChild(row);
      });
    }
    saveCart();
    updateTotals();
  }

  function updateTotals() {
    let subtotalCents = 0;
    cart.forEach((item) => {
      subtotalCents += Math.round(item.price * item.quantity * 100);
    });
    const discountValue = Math.max(0, Number(els.discountVal.value) || 0);
    const discountCents = els.discountType.value === 'percentage'
      ? Math.round(subtotalCents * Math.min(discountValue, 100) / 100)
      : Math.min(Math.round(discountValue * 100), subtotalCents);
    const chargesCents = Math.max(0, Math.round((Number(els.charges.value) || 0) * 100));
    const totalCents = Math.max(0, subtotalCents - discountCents + chargesCents);
    const paidCents = Math.max(0, Math.round((Number(els.paidAmount.value) || 0) * 100));
    const balanceCents = Math.max(0, totalCents - paidCents);
    const changeCents = Math.max(0, paidCents - totalCents);

    els.cartCount.textContent = `${cart.size}`;
    els.subtotal.textContent = money(subtotalCents / 100);
    els.discountAmount.textContent = `− ${money(discountCents / 100)}`;
    els.chargesTotal.textContent = money(chargesCents / 100);
    els.totalAmount.textContent = money(totalCents / 100);
    els.paidTotal.textContent = money(paidCents / 100);
    els.balanceDue.textContent = money(balanceCents / 100);
    els.changeAmount.textContent = money(changeCents / 100);
    els.checkout.disabled = cart.size === 0;
    els.saveQuote.disabled = cart.size === 0;
  }

  async function getCustomerId() {
    if (els.customerSelect.value !== 'new') return 1;
    if (!can('customers.manage')) throw new Error('You do not have permission to add customers');
    const name = els.customerName.value.trim();
    if (!name) throw new Error('Enter the customer name or choose Walk-in Customer');
    const result = await postJson('api/add_customer.php', {
      name,
      phone: els.customerPhone.value.trim(),
      email: els.customerEmail.value.trim(),
      address: els.customerAddress.value.trim(),
    });
    return Number(result.data.id);
  }

  async function checkout(asQuotation) {
    if (!cart.size) return;
    const received = asQuotation ? 0 : Number(els.paidAmount.value) || 0;
    if (received > 0 && !els.cashAccount.value) {
      toast('Add or select an active payment account before taking payment', 'error');
      return;
    }

    const receiptWindow = window.open('', '_blank');
    els.checkout.disabled = true;
    els.saveQuote.disabled = true;
    try {
      const customerId = await getCustomerId();
      const result = await postJson('api/save_sale.php', {
        items: [...cart.values()].map(({ id, quantity }) => ({
          product_id: id,
          quantity,
        })),
        customer_id: customerId,
        discount_type: els.discountType.value,
        discount_val: Number(els.discountVal.value) || 0,
        additional_charges: Number(els.charges.value) || 0,
        paid_amount: received,
        payment_method: els.paymentMethod.value,
        cash_account_id: received > 0 ? Number(els.cashAccount.value) : null,
        payment_reference: asQuotation ? '' : els.paymentReference.value.trim(),
        notes: els.saleNotes.value.trim(),
        status: asQuotation ? 'Quotation' : 'Completed',
      });

      if (receiptWindow) {
        receiptWindow.location.href = `api/print_receipt.php?sale_id=${result.data.sale_id}`;
      } else {
        window.location.href = `api/print_receipt.php?sale_id=${result.data.sale_id}`;
      }
      if (result.data.status !== 'Quotation') {
        cart.forEach((item, id) => {
          const product = catalog.find((entry) => entry.id === id);
          if (product) product.stock_qty = Math.max(0, product.stock_qty - item.quantity);
        });
        writeStorage(CATALOG_KEY, catalog);
      }
      cart.clear();
      writeStorage(CART_KEY, []);
      resetCheckout();
      renderCart();
      renderProducts();
      toast(
        result.data.status === 'Quotation'
          ? `Quotation saved · ${result.data.invoice_no}`
          : `Sale saved · ${result.data.invoice_no}${result.data.outstanding_amount > 0 ? ` · Balance ${money(result.data.outstanding_amount)}` : ''}${result.data.change_amount > 0 ? ` · Change ${money(result.data.change_amount)}` : ''}`,
        'success'
      );
    } catch (error) {
      if (receiptWindow) receiptWindow.close();
      toast(error.message, 'error');
    } finally {
      updateTotals();
    }
  }

  function resetCheckout() {
    els.discountVal.value = '0';
    els.charges.value = '0';
    els.paidAmount.value = '0';
    els.paymentReference.value = '';
    els.saleNotes.value = '';
    els.customerSelect.value = '1';
    els.customerFields.hidden = true;
    [els.customerName, els.customerPhone, els.customerEmail, els.customerAddress]
      .forEach((input) => { input.value = ''; });
  }

  async function loadSales() {
    if (!can('sales.view')) return;
    const rows = $('#salesRows');
    rows.replaceChildren();
    try {
      const result = await api('api/sales_list.php');
      if (!result.data.length) {
        addEmptyRow(rows, 8, 'No sales or quotations yet.');
        return;
      }
      result.data.forEach((sale) => rows.appendChild(saleRow(sale)));
    } catch (error) {
      addEmptyRow(rows, 8, error.message);
    }
  }

  function saleRow(sale) {
    const row = document.createElement('tr');
    [
      sale.invoice_no,
      sale.sale_date,
      sale.customer_name,
      sale.status,
      money(sale.total_amount),
      money(sale.paid_amount),
      money(Number(sale.total_amount) - Number(sale.paid_amount)),
    ].forEach((text, index) => {
      const cell = document.createElement('td');
      cell.textContent = text;
      if (index === 3) cell.className = `status-${String(sale.status).toLowerCase()}`;
      row.appendChild(cell);
    });
    const actions = document.createElement('td');
    actions.className = 'row-actions';
    const receipt = document.createElement('a');
    receipt.href = `api/print_receipt.php?sale_id=${Number(sale.id)}`;
    receipt.target = '_blank';
    receipt.rel = 'noopener';
    receipt.textContent = 'Print';
    actions.appendChild(receipt);
    if (sale.status === 'Quotation' && can('quotations.manage')) {
      actions.appendChild(actionButton('Convert', () => openRegisterPayment(sale, 'convert')));
    }
    if (sale.status === 'Pending' && can('payments.collect')) {
      actions.appendChild(actionButton('Collect', () => openRegisterPayment(sale, 'collect')));
    }
    row.appendChild(actions);
    return row;
  }

  function actionButton(label, callback) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'small-action';
    button.textContent = label;
    button.addEventListener('click', callback);
    return button;
  }

  function openRegisterPayment(sale, action) {
    selectedSale = sale;
    selectedSaleAction = action;
    $('#paymentEntry').hidden = false;
    $('#paymentEntryTitle').textContent = action === 'convert'
      ? `Convert quotation ${sale.invoice_no} to sale`
      : `Collect payment for ${sale.invoice_no}`;
    const balance = Number(sale.total_amount) - Number(sale.paid_amount);
    $('#registerPaymentAmount').value = action === 'convert' ? '0' : money(balance);
    $('#registerPaymentAmount').max = money(balance);
    $('#registerPaymentAmount').required = action !== 'convert';
    $('#registerPaymentMethod').value = 'Cash';
    $('#registerPaymentReference').value = '';
    $('#paymentEntry').scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  function closeRegisterPayment() {
    selectedSale = null;
    selectedSaleAction = '';
    $('#paymentEntry').hidden = true;
  }

  async function saveRegisterPayment() {
    if (!selectedSale) return;
    const amount = Number($('#registerPaymentAmount').value) || 0;
    const payload = {
      sale_id: Number(selectedSale.id),
      amount,
      paid_amount: amount,
      cash_account_id: amount > 0 ? Number($('#registerPaymentAccount').value) : null,
      payment_method: $('#registerPaymentMethod').value,
      reference: $('#registerPaymentReference').value.trim(),
    };
    try {
      let result;
      if (selectedSaleAction === 'convert') {
        result = await postJson('api/convert_quote.php', payload);
      } else {
        result = await postJson('api/collect_payment.php', payload);
      }
      const changeMessage = result.data.change_amount > 0
        ? ` · Change ${money(result.data.change_amount)}`
        : '';
      toast(
        `${selectedSaleAction === 'convert' ? 'Quotation converted to sale' : 'Payment recorded'}${changeMessage}`,
        'success'
      );
      closeRegisterPayment();
      loadSales();
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  async function loadAdmin() {
    if (currentUser.role !== 'Admin') return;
    try {
      const result = await api('api/admin_data.php');
      adminData = result.data;
      renderAdminData();
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  function renderAdminData() {
    renderCategoryRows();
    renderProductRows();
    renderStaffData();
    renderAccountRows();
    const settings = adminData.settings || {};
    $('#settingCompany').value = settings.company_name || 'USMAN AGRO PROCESSING';
    $('#settingPhone').value = settings.receipt_phone || '';
    $('#settingAddress').value = settings.receipt_address || '';
    $('#settingFooter').value = settings.receipt_footer || 'Thank you for your business.';
    $('#settingWidth').value = settings.printer_width || '80';
  }

  function renderCategoryRows() {
    const categorySelect = $('#adminProductCategory');
    categorySelect.replaceChildren(new Option('No category', ''));
    adminData.categories.forEach((category) => {
      categorySelect.add(new Option(category.name, category.id));
    });
    const list = $('#categoryRows');
    list.replaceChildren();
    adminData.categories.forEach((category) => {
      const row = document.createElement('div');
      row.className = 'admin-list-row';
      const label = document.createElement('span');
      label.className = 'list-label';
      const swatch = document.createElement('i');
      swatch.className = 'color-swatch';
      swatch.style.backgroundColor = category.color_code;
      const name = document.createElement('strong');
      name.textContent = category.name;
      label.append(swatch, name);
      row.append(label, actionButton('Edit', () => editCategory(category)));
      row.appendChild(actionButton('Remove', () => removeCategory(category)));
      list.appendChild(row);
    });
  }

  async function saveCategory(event) {
    event.preventDefault();
    try {
      await postJson('api/admin_category.php', {
        id: $('#categoryId').value || null,
        name: $('#categoryName').value.trim(),
        color_code: $('#categoryColor').value,
      });
      resetCategoryForm();
      await loadAdmin();
      await loadCatalog();
      toast('Category saved', 'success');
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  function editCategory(category) {
    $('#categoryId').value = category.id;
    $('#categoryName').value = category.name;
    $('#categoryColor').value = category.color_code || '#3b82f6';
    $('#cancelCategoryEdit').hidden = false;
    $('#categoryForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  async function removeCategory(category) {
    if (!window.confirm(`Remove "${category.name}"? Products in this category will remain in the catalogue as uncategorized.`)) return;
    try {
      await postJson('api/admin_category.php', { action: 'delete', id: category.id });
      await loadAdmin();
      await loadCatalog();
      toast('Category removed', 'success');
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  function resetCategoryForm() {
    $('#categoryForm').reset();
    $('#categoryId').value = '';
    $('#categoryColor').value = '#3b82f6';
    $('#cancelCategoryEdit').hidden = true;
  }

  function renderProductRows() {
    const list = $('#productRows');
    list.replaceChildren();
    adminData.products.forEach((product) => {
      const row = document.createElement('div');
      row.className = 'admin-list-row';
      const label = document.createElement('span');
      label.className = 'list-label product-admin-label';
      const name = document.createElement('strong');
      name.textContent = product.name;
      const meta = document.createElement('small');
      meta.textContent = `${product.sku_barcode} · ${money(product.stock_qty)} ${product.unit} · Cost ${money(product.purchase_price)} · Sale ${money(product.price)}${Number(product.price) <= 0 ? ' · Set sale price to list' : ''}`;
      label.append(name, meta);
      row.append(label, actionButton('Edit', () => editProduct(product)));
      list.appendChild(row);
    });
  }

  async function saveProduct(event) {
    event.preventDefault();
    try {
      await postJson('api/admin_product.php', {
        id: $('#productId').value || null,
        name: $('#adminProductName').value.trim(),
        sku_barcode: $('#adminProductSku').value.trim(),
        category_id: $('#adminProductCategory').value || null,
        unit: $('#adminProductUnit').value.trim(),
        purchase_price: Number($('#adminProductPurchasePrice').value),
        price: Number($('#adminProductPrice').value),
        batch_number: $('#adminProductBatch').value.trim(),
        stock_qty: Number($('#adminProductStock').value),
      });
      resetProductForm();
      await loadAdmin();
      await loadCatalog();
      toast('Product saved', 'success');
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  function editProduct(product) {
    $('#productId').value = product.id;
    $('#adminProductName').value = product.name;
    $('#adminProductSku').value = product.sku_barcode;
    $('#adminProductCategory').value = product.category_id || '';
    $('#adminProductUnit').value = product.unit;
    $('#adminProductPurchasePrice').value = product.purchase_price;
    $('#adminProductPrice').value = product.price;
    $('#adminProductBatch').value = product.batch_number || '';
    $('#adminProductStock').value = product.stock_qty;
    $('#cancelProductEdit').hidden = false;
    $('#productForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  function resetProductForm() {
    $('#productForm').reset();
    $('#productId').value = '';
    $('#adminProductUnit').value = 'KG';
    $('#cancelProductEdit').hidden = true;
  }

  function renderStaffData() {
    const permissionsList = $('#staffPermissionList');
    permissionsList.replaceChildren();
    Object.entries(adminData.permissions).forEach(([code, label]) => {
      const wrapper = document.createElement('label');
      wrapper.className = 'permission-option';
      const checkbox = document.createElement('input');
      checkbox.type = 'checkbox';
      checkbox.name = 'staffPermission';
      checkbox.value = code;
      checkbox.checked = ['pos.use', 'sales.create', 'sales.view', 'quotations.manage', 'customers.manage', 'payments.collect'].includes(code);
      const text = document.createElement('span');
      text.textContent = label;
      wrapper.append(checkbox, text);
      permissionsList.appendChild(wrapper);
    });

    const list = $('#staffRows');
    list.replaceChildren();
    adminData.staff.forEach((member) => {
      const row = document.createElement('div');
      row.className = 'admin-list-row';
      const label = document.createElement('span');
      label.className = 'list-label product-admin-label';
      const name = document.createElement('strong');
      name.textContent = member.display_name;
      const meta = document.createElement('small');
      meta.textContent = `${member.username} · ${member.active ? 'Active' : 'Disabled'}`;
      label.append(name, meta);
      row.append(label, actionButton('Edit', () => editStaff(member)));
      row.appendChild(actionButton(member.active ? 'Disable' : 'Enable', () => setStaffActive(member, !member.active)));
      list.appendChild(row);
    });
  }

  async function saveStaff(event) {
    event.preventDefault();
    const permissionsSelected = [...document.querySelectorAll('input[name="staffPermission"]:checked')]
      .map((input) => input.value);
    const payload = {
      action: $('#staffId').value ? 'update' : 'create',
      id: $('#staffId').value || null,
      display_name: $('#staffName').value.trim(),
      username: $('#staffUsername').value.trim(),
      password: $('#staffPassword').value,
      permissions: permissionsSelected,
    };
    try {
      await postJson('api/admin_staff.php', payload);
      resetStaffForm();
      await loadAdmin();
      toast('Sales staff access saved', 'success');
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  function editStaff(member) {
    $('#staffId').value = member.id;
    $('#staffName').value = member.display_name;
    $('#staffUsername').value = member.username;
    $('#staffPassword').value = '';
    document.querySelectorAll('input[name="staffPermission"]').forEach((input) => {
      input.checked = member.permissions.includes(input.value);
    });
    $('#cancelStaffEdit').hidden = false;
    $('#staffForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  async function setStaffActive(member, active) {
    const action = active ? 'enable' : 'disable';
    if (!window.confirm(`${action} ${member.display_name}'s sales account?`)) return;
    try {
      await postJson('api/admin_staff.php', { action: 'set_active', id: member.id, active });
      await loadAdmin();
      toast(`Staff account ${active ? 'enabled' : 'disabled'}`, 'success');
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  function resetStaffForm() {
    $('#staffForm').reset();
    $('#staffId').value = '';
    $('#cancelStaffEdit').hidden = true;
    document.querySelectorAll('input[name="staffPermission"]').forEach((input) => {
      input.checked = ['pos.use', 'sales.create', 'sales.view', 'quotations.manage', 'customers.manage', 'payments.collect'].includes(input.value);
    });
  }

  function renderAccountRows() {
    const list = $('#accountRows');
    list.replaceChildren();
    adminData.accounts.forEach((account) => {
      const row = document.createElement('div');
      row.className = 'admin-list-row';
      const label = document.createElement('span');
      label.className = 'list-label product-admin-label';
      const name = document.createElement('strong');
      name.textContent = account.name;
      const meta = document.createElement('small');
      meta.textContent = `${account.account_type} · opening ${money(account.opening_balance)} · ${account.active ? 'Active' : 'Disabled'}`;
      label.append(name, meta);
      row.append(label);
      row.appendChild(actionButton(account.active ? 'Disable' : 'Enable', () => setAccountActive(account, !account.active)));
      list.appendChild(row);
    });
    const bankSelect = $('#bankAccountSelect');
    const selected = bankSelect.value;
    bankSelect.replaceChildren();
    const activeBanks = adminData.accounts.filter((account) => account.account_type === 'Bank' && Number(account.active) === 1);
    if (!activeBanks.length) bankSelect.add(new Option('Add a bank account in Administration', ''));
    activeBanks.forEach((account) => bankSelect.add(new Option(account.name, account.id)));
    if (activeBanks.some((account) => String(account.id) === selected)) bankSelect.value = selected;
    setAccountOptions(els.cashAccount, adminData.accounts.filter((account) => Number(account.active) === 1), true);
    setAccountOptions($('#registerPaymentAccount'), adminData.accounts.filter((account) => Number(account.active) === 1), true);
    selectPaymentAccount(els.cashAccount, els.paymentMethod.value);
    selectPaymentAccount($('#registerPaymentAccount'), $('#registerPaymentMethod').value);
  }

  async function saveAccount(event) {
    event.preventDefault();
    try {
      await postJson('api/admin_account.php', {
        name: $('#accountName').value.trim(),
        account_type: $('#accountType').value,
        account_number: $('#accountNumber').value.trim(),
        opening_balance: Number($('#accountOpening').value) || 0,
      });
      $('#accountForm').reset();
      $('#accountOpening').value = '0';
      await loadAdmin();
      await loadPaymentAccounts();
      toast('Payment account added', 'success');
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  async function setAccountActive(account, active) {
    if (!window.confirm(`${active ? 'Enable' : 'Disable'} ${account.name}?`)) return;
    try {
      await postJson('api/admin_account.php', { action: 'set_active', id: account.id, active });
      await loadAdmin();
      await loadPaymentAccounts();
      toast('Account state updated', 'success');
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  async function saveSettings(event) {
    event.preventDefault();
    try {
      await postJson('api/admin_settings.php', {
        company_name: $('#settingCompany').value.trim(),
        receipt_phone: $('#settingPhone').value.trim(),
        receipt_address: $('#settingAddress').value.trim(),
        receipt_footer: $('#settingFooter').value.trim(),
        printer_width: $('#settingWidth').value,
      });
      toast('Receipt and printer settings saved', 'success');
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  async function loadBankData() {
    if (currentUser?.role !== 'Admin') return;
    const accountId = $('#bankAccountSelect').value;
    if (!accountId) {
      $('#statementRows').replaceChildren();
      $('#ledgerBalance').textContent = '—';
      return;
    }
    const params = new URLSearchParams({
      account_id: accountId,
      start: $('#bankStart').value,
      end: $('#bankEnd').value,
    });
    try {
      const result = await api(`api/bank_data.php?${params}`);
      renderBankData(result.data);
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  function renderBankData(data) {
    $('#ledgerBalance').textContent = money(data.ledger_balance);
    const lines = $('#statementRows');
    lines.replaceChildren();
    const statusCount = { matched: 0, unmatched: 0, ignored: 0 };
    data.lines.forEach((line) => {
      statusCount[line.match_status] = (statusCount[line.match_status] || 0) + 1;
      const row = document.createElement('tr');
      appendCell(row, line.transaction_date);
      appendCell(row, line.description);
      appendCell(row, line.reference || '—');
      const amount = appendCell(row, money(line.amount));
      amount.className = Number(line.amount) < 0 ? 'amount-negative' : 'amount-positive';
      const actionCell = document.createElement('td');
      if (line.match_status === 'unmatched') {
        const select = document.createElement('select');
        select.className = 'match-select';
        select.add(new Option('Select matching ledger item…', ''));
        const signedLine = Math.round(Number(line.amount) * 100);
        data.transactions.forEach((transaction) => {
          const signed = Math.round(Number(transaction.amount) * 100)
            * (transaction.direction === 'credit' ? 1 : -1);
          if (signed === signedLine) {
            select.add(new Option(
              `${transaction.transaction_date} · ${transaction.description} · ${money(signed / 100)}`,
              transaction.id
            ));
          }
        });
        actionCell.appendChild(select);
        actionCell.appendChild(actionButton('Match', () => matchStatementLine(line.id, select.value)));
        actionCell.appendChild(actionButton('Post adj.', () => processStatementLine(line.id, 'post_adjustment')));
        actionCell.appendChild(actionButton('Ignore', () => processStatementLine(line.id, 'ignore')));
      } else {
        actionCell.textContent = line.match_status === 'matched'
          ? `Matched · ledger #${line.matched_transaction_id}`
          : 'Ignored';
      }
      row.appendChild(actionCell);
      lines.appendChild(row);
    });
    if (!data.lines.length) addEmptyRow(lines, 5, 'No statement transactions in this period.');
    $('#bankMatchSummary').textContent =
      `${statusCount.matched || 0} matched · ${statusCount.unmatched || 0} unmatched · ${statusCount.ignored || 0} ignored`;
    renderReconciliationHistory(data.reconciliations);
  }

  function renderReconciliationHistory(items) {
    const rows = $('#reconciliationRows');
    rows.replaceChildren();
    if (!items.length) {
      addEmptyRow(rows, 5, 'No reconciliations finalized yet.');
      return;
    }
    items.forEach((item) => {
      const row = document.createElement('tr');
      appendCell(row, `${item.period_start} – ${item.period_end}`);
      appendCell(row, money(item.statement_closing_balance));
      appendCell(row, money(item.ledger_closing_balance));
      appendCell(row, money(item.difference));
      const status = appendCell(row, item.status);
      status.className = item.status === 'Balanced' ? 'status-completed' : 'status-pending';
      rows.appendChild(row);
    });
  }

  async function matchStatementLine(lineId, transactionId) {
    if (!transactionId) {
      toast('Select a matching ledger transaction', 'error');
      return;
    }
    await processStatementLine(lineId, 'match', Number(transactionId));
  }

  async function processStatementLine(lineId, action, transactionId = null) {
    const message = action === 'post_adjustment'
      ? 'Post this statement line as an account adjustment? This will change the POS ledger balance.'
      : action === 'ignore'
        ? 'Mark this statement line ignored? It will still affect the final statement variance.'
        : '';
    if (message && !window.confirm(message)) return;
    try {
      await postJson('api/bank_match.php', {
        action,
        statement_line_id: Number(lineId),
        transaction_id: transactionId,
      });
      await loadBankData();
      toast(action === 'ignore' ? 'Statement line ignored' : 'Statement line matched', 'success');
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  async function importStatement(event) {
    event.preventDefault();
    const file = $('#statementFile').files[0];
    if (!file) {
      toast('Choose a CSV statement file', 'error');
      return;
    }
    const formData = new FormData();
    formData.append('mode', 'csv');
    formData.append('cash_account_id', $('#bankAccountSelect').value);
    formData.append('statement_file', file);
    try {
      const result = await postForm('api/bank_statement.php', formData);
      $('#csvStatementForm').reset();
      await loadBankData();
      toast(`${result.data.imported} statement rows imported`, 'success');
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  async function addManualStatementLine(event) {
    event.preventDefault();
    const formData = new FormData();
    formData.append('mode', 'manual');
    formData.append('cash_account_id', $('#bankAccountSelect').value);
    formData.append('transaction_date', $('#manualStatementDate').value);
    formData.append('description', $('#manualStatementDescription').value.trim());
    formData.append('reference', $('#manualStatementReference').value.trim());
    formData.append('amount', $('#manualStatementAmount').value);
    try {
      await postForm('api/bank_statement.php', formData);
      $('#manualStatementForm').reset();
      $('#manualStatementDate').value = new Date().toISOString().slice(0, 10);
      await loadBankData();
      toast('Statement transaction added', 'success');
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  async function finalizeReconciliation(event) {
    event.preventDefault();
    try {
      const result = await postJson('api/bank_reconcile.php', {
        cash_account_id: Number($('#bankAccountSelect').value),
        period_start: $('#bankStart').value,
        period_end: $('#bankEnd').value,
        statement_closing_balance: Number($('#statementClosingBalance').value),
        notes: $('#reconcileNotes').value.trim(),
      });
      toast(
        `Reconciliation finalized · ${result.data.status} · Difference ${money(result.data.difference)}`,
        result.data.status === 'Balanced' ? 'success' : 'error'
      );
      await loadBankData();
    } catch (error) {
      toast(error.message, 'error');
    }
  }

  function appendCell(row, value) {
    const cell = document.createElement('td');
    cell.textContent = String(value ?? '');
    row.appendChild(cell);
    return cell;
  }

  function addEmptyRow(parent, columnCount, message) {
    const row = document.createElement('tr');
    const cell = document.createElement('td');
    cell.colSpan = columnCount;
    cell.className = 'empty-cart';
    cell.textContent = message;
    row.appendChild(cell);
    parent.appendChild(row);
  }

  function setDefaultDates() {
    const today = new Date();
    const localDate = new Date(today.getTime() - today.getTimezoneOffset() * 60000)
      .toISOString().slice(0, 10);
    const firstDay = `${localDate.slice(0, 8)}01`;
    $('#bankStart').value = firstDay;
    $('#bankEnd').value = localDate;
    $('#manualStatementDate').value = localDate;
  }

  setDefaultDates();
  checkAuth();
})();
