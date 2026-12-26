<?php require_once __DIR__ . '/includes/header.php'; ?>

<section class="auth-screen" id="authScreen" aria-live="polite">
  <div class="auth-layout">
    <aside class="auth-visual" aria-label="Agro-processing management">
      <div class="auth-visual-copy">
        <p class="auth-visual-kicker"><span aria-hidden="true"></span> AGRI-TECH OPERATIONS</p>
        <h2>Every harvest.<br><span>Handled with care.</span></h2>
        <p class="auth-visual-description">Bring procurement, processing, quality, inventory, and sales together in one clear view.</p>
      </div>
      <div class="auth-artwork" aria-hidden="true">
        <svg viewBox="0 0 560 300" role="presentation">
          <circle cx="427" cy="73" r="37" fill="#F9A825"/>
          <path d="M0 193C93 159 154 166 232 193s147 22 328-28v135H0Z" fill="#2F8C55"/>
          <path d="M0 226c104-35 178-15 263 14s170 5 297-35v95H0Z" fill="#1D7048"/>
          <path d="M0 258c100-22 187 4 282 23s177 0 278-28v47H0Z" fill="#145A3D"/>
          <path d="M350 205V134h69v71m-82-71 48-38 48 38" fill="#FFF8E7" stroke="#D7E9D7" stroke-width="5" stroke-linejoin="round"/>
          <path d="M369 157h13v17h-13zm25 0h13v17h-13zM377 183h16v22h-16z" fill="#43A047"/>
          <path d="M80 236c10-46 9-91 2-130m0 62c-18-8-30-18-39-33m43 52c16-12 26-25 34-42m-38-3c-15-9-24-20-30-34m32 9c13-9 22-20 27-32" fill="none" stroke="#F7C85C" stroke-width="5" stroke-linecap="round"/>
          <ellipse cx="57" cy="158" rx="7" ry="15" transform="rotate(-42 57 158)" fill="#F7C85C"/>
          <ellipse cx="109" cy="148" rx="7" ry="15" transform="rotate(35 109 148)" fill="#F7C85C"/>
          <ellipse cx="65" cy="123" rx="7" ry="15" transform="rotate(-42 65 123)" fill="#F7C85C"/>
          <ellipse cx="111" cy="111" rx="7" ry="15" transform="rotate(35 111 111)" fill="#F7C85C"/>
          <ellipse cx="83" cy="94" rx="7" ry="15" fill="#F7C85C"/>
          <path d="M164 252c9-36 8-69 2-99m1 50c-14-6-23-14-30-25m33 39c12-9 19-18 25-31m-28-3c-11-7-17-15-22-25m24 7c10-7 16-14 20-23" fill="none" stroke="#8ED39B" stroke-width="4" stroke-linecap="round"/>
          <ellipse cx="143" cy="177" rx="6" ry="11" transform="rotate(-42 143 177)" fill="#8ED39B"/>
          <ellipse cx="182" cy="169" rx="6" ry="11" transform="rotate(35 182 169)" fill="#8ED39B"/>
          <ellipse cx="149" cy="151" rx="6" ry="11" transform="rotate(-42 149 151)" fill="#8ED39B"/>
          <ellipse cx="185" cy="142" rx="6" ry="11" transform="rotate(35 185 142)" fill="#8ED39B"/>
          <ellipse cx="166" cy="130" rx="6" ry="11" fill="#8ED39B"/>
          <path d="M464 188v-39m0 21c-11-3-18-9-23-17m24 26c9-6 14-13 18-21" fill="none" stroke="#F7C85C" stroke-width="4" stroke-linecap="round"/>
          <ellipse cx="446" cy="153" rx="5" ry="10" transform="rotate(-42 446 153)" fill="#F7C85C"/>
          <ellipse cx="482" cy="150" rx="5" ry="10" transform="rotate(35 482 150)" fill="#F7C85C"/>
        </svg>
      </div>
      <div class="auth-flow" aria-label="From sourcing to delivery">
        <div><span>01</span><strong>Source</strong><small>Raw materials</small></div>
        <i aria-hidden="true"></i>
        <div><span>02</span><strong>Process</strong><small>Quality first</small></div>
        <i aria-hidden="true"></i>
        <div><span>03</span><strong>Deliver</strong><small>Ready for market</small></div>
      </div>
      <p class="auth-visual-footer">A brighter way to manage every step.</p>
    </aside>
    <div class="auth-card">
      <div class="brand-lockup auth-brand">
        <div class="brand-mark" aria-hidden="true">U</div>
        <div>
          <p class="eyebrow">SECURE POINT OF SALE</p>
          <h1>USMAN AGRO PROCESSING</h1>
        </div>
      </div>
      <div class="utility-bar auth-utilities">
        <button type="button" class="utility-pill theme-toggle" id="authThemeToggle" aria-label="Toggle dark mode">
          <span class="theme-icon" aria-hidden="true">🌙</span>
          <span data-i18n="theme_dark">Dark mode</span>
        </button>
        <select class="utility-select lang-select" id="authLangSelect" aria-label="Language">
          <option value="en">English</option>
          <option value="sd">سنڌي (Sindhi)</option>
          <option value="ur">اردو (Urdu)</option>
        </select>
      </div>
      <div id="authMessage" class="auth-message" role="status"></div>
      <form id="setupForm" hidden>
        <h2 data-i18n="setup_admin_title">Set up administrator</h2>
        <p class="form-help" data-i18n="setup_admin_help">Create the first administrator account. This setup closes automatically after the first account is created.</p>
        <label>Administrator name<input name="display_name" maxlength="150" required autocomplete="name"></label>
        <label><span data-i18n="username">Username</span><input name="username" minlength="3" maxlength="80" required autocomplete="username"></label>
        <label><span data-i18n="password">Password</span><input name="password" type="password" minlength="12" maxlength="72" required autocomplete="new-password"></label>
        <button class="button checkout" type="submit"><span data-i18n="create_admin">Create administrator</span> <span aria-hidden="true">→</span></button>
      </form>
      <form id="loginForm" hidden>
        <h2 data-i18n="welcome_back">Welcome back</h2>
        <p class="form-help" data-i18n="login_help">Sign in with your staff account to access the sales terminal.</p>
        <label><span data-i18n="username">Username</span><input name="username" maxlength="80" required autocomplete="username"></label>
        <label><span data-i18n="password">Password</span><input name="password" type="password" required autocomplete="current-password"></label>
        <button class="button checkout" type="submit"><span data-i18n="sign_in">Sign in</span> <span aria-hidden="true">→</span></button>
        <div class="auth-links-row">
          <button type="button" class="text-button small-link" id="openRecoveryBtn" data-i18n="forgot_password_link">Forgot administrator password? Use recovery code</button>
        </div>
      </form>
      <form id="recoveryForm" hidden>
        <h2 data-i18n="recovery_title">Recover administrator access</h2>
        <p class="form-help" data-i18n="recovery_help">Enter your administrator username, one-time emergency recovery code, and a new password.</p>
        <label><span data-i18n="username">Username</span><input name="username" maxlength="80" required autocomplete="username"></label>
        <label><span data-i18n="recovery_code">Emergency recovery code</span><input name="recovery_code" maxlength="32" required placeholder="XXXX-XXXX-XXXX-XXXX" autocomplete="off"></label>
        <label><span data-i18n="new_password">New password</span><input name="new_password" type="password" minlength="12" maxlength="72" required autocomplete="new-password"></label>
        <button class="button checkout" type="submit"><span data-i18n="reset_admin_btn">Reset password &amp; sign in</span> <span aria-hidden="true">→</span></button>
        <div class="auth-links-row">
          <button type="button" class="text-button small-link" id="backToLoginBtn" data-i18n="back_to_login">← Back to sign in</button>
        </div>
      </form>
      <div id="databaseHelp" class="database-help" hidden>
        Configure the MySQL credentials in <code>config/db.php</code>, then import the POS database schema.
      </div>
      <p class="auth-security-note"><span aria-hidden="true">●</span> Secure access for your authorized team</p>
    </div>
  </div>
</section>

<main class="pos-app" id="appShell" hidden>
  <header class="app-header">
    <div class="header-top">
      <div class="brand-lockup">
        <div class="brand-mark" aria-hidden="true">U</div>
        <div>
          <p class="eyebrow">AGRO PROCESSING · POINT OF SALE</p>
          <h1>USMAN AGRO PROCESSING</h1>
        </div>
      </div>
      <div class="header-meta">
        <span class="plan-pill-header" id="activePlanBadge">STANDARD</span>
        <button type="button" class="utility-pill theme-toggle" id="headerThemeToggle" aria-label="Toggle dark mode">
          <span class="theme-icon" aria-hidden="true">🌙</span>
          <span class="theme-label" data-i18n="theme_dark">Dark mode</span>
        </button>
        <select class="utility-select lang-select" id="headerLangSelect" aria-label="Language">
          <option value="en">English</option>
          <option value="sd">سنڌي (Sindhi)</option>
          <option value="ur">اردو (Urdu)</option>
        </select>
        <time id="todayDate"></time>
        <a class="support-link" href="https://wa.me/923712566540" target="_blank" rel="noopener noreferrer">
          <span class="support-icon" aria-hidden="true">✆</span>
          <span><small data-i18n="whatsapp_support">WhatsApp support</small><strong>+92 371 256 6540</strong></span>
        </a>
        <span class="user-badge" id="currentUser"></span>
        <button class="text-button" id="logoutButton" type="button" data-i18n="sign_out">Sign out</button>
      </div>
    </div>
    <nav class="main-nav" id="mainNav" aria-label="Main navigation">
      <button type="button" class="nav-tab active" data-view="overview" data-i18n="nav_overview">Overview</button>
      <button type="button" class="nav-tab" data-view="procurement" data-i18n="nav_procurement">Purchase</button>
      <button type="button" class="nav-tab" data-view="processing" data-i18n="nav_processing">Processing</button>
      <button type="button" class="nav-tab" data-view="quality" data-i18n="nav_quality">Quality control</button>
      <button type="button" class="nav-tab" data-view="packaging" data-i18n="nav_packaging">Packaging</button>
      <button type="button" class="nav-tab" data-view="inventory" data-i18n="nav_inventory">Inventory</button>
      <button type="button" class="nav-tab" data-view="pos" data-i18n="nav_pos">Point of sale</button>
      <button type="button" class="nav-tab" data-view="sales" data-i18n="nav_sales">Sales & distribution</button>
      <button type="button" class="nav-tab admin-only" data-view="admin" hidden data-i18n="nav_admin">Administration</button>
      <button type="button" class="nav-tab admin-only" data-view="bank" hidden data-i18n="nav_bank">Bank reconciliation</button>
    </nav>
  </header>

  <div id="planLockedBanner" class="plan-locked-banner" hidden>
    <div>
      <strong id="planLockedTitle" data-i18n="locked_title">Module locked on your current plan</strong>
      <div id="planLockedDesc" data-i18n="locked_desc">Upgrade your license to unlock this module.</div>
    </div>
    <div class="action-buttons">
      <button type="button" class="button secondary admin-only" id="planLockedManageBtn" hidden data-i18n="manage_license">Manage license</button>
      <a href="license-portal.php" class="button checkout compact-button admin-only" hidden data-i18n="license_portal">License portal</a>
    </div>
  </div>

  <section class="workspace-panel view-panel dashboard-view" id="viewOverview" data-view-panel="overview">
    <div class="workspace-heading dashboard-heading">
      <div><p class="eyebrow">BUSINESS OVERVIEW</p><h2>Good morning, <span id="dashboardUser">team</span></h2><p class="dashboard-subtitle">Live operational and financial metrics from your database.</p></div>
      <div class="dashboard-actions"><span class="date-pill"><span aria-hidden="true">◷</span> <time id="dashboardDate"></time></span><button class="button checkout compact-button" type="button" data-operation="newPurchaseOrder">+ New purchase order</button></div>
    </div>
    <div class="dashboard-metrics">
      <article class="metric-card metric-revenue"><div class="metric-top"><span class="metric-icon" aria-hidden="true">↗</span><span class="metric-label">Sales revenue <small>this month</small></span><span class="metric-trend positive" id="overviewRevTrend">0%</span></div><strong class="metric-value tabular-nums" id="overviewMonthRev">PKR 0</strong><div class="metric-foot"><span>Today: <strong id="overviewTodaySales">PKR 0</strong></span><span>Est. gross profit: <strong id="overviewGrossProfit">PKR 0</strong></span></div></article>
      <article class="metric-card metric-production"><div class="metric-top"><span class="metric-icon" aria-hidden="true">◉</span><span class="metric-label">Processing output <small>this month</small></span><span class="metric-trend positive" id="overviewProcStatus">Live</span></div><strong class="metric-value tabular-nums"><span id="overviewMonthProc">0.0</span> <small>tons</small></strong><div class="metric-foot"><span>Receivables due: <strong id="overviewReceivables">PKR 0</strong></span></div></article>
      <article class="metric-card metric-stock"><div class="metric-top"><span class="metric-icon" aria-hidden="true">▤</span><span class="metric-label">Raw material stock <small>available now</small></span><span class="metric-trend warning" id="overviewLowCountBadge">0 low</span></div><strong class="metric-value tabular-nums"><span id="dashboardStock">0.0</span> <small>tons</small></strong><div class="metric-foot"><span>Finished stock: <strong id="overviewFinishedStock">0.0 t</strong></span><span class="metric-tag">Inventory</span></div></article>
      <article class="metric-card metric-orders"><div class="metric-top"><span class="metric-icon" aria-hidden="true">▣</span><span class="metric-label">Orders to dispatch <small>active</small></span><span class="metric-trend neutral" id="overviewPoBadge">0 open POs</span></div><strong class="metric-value tabular-nums" id="dashboardDispatchCount">0 <small>orders</small></strong><div class="metric-foot"><span>Open quotations: <strong id="overviewOpenQuotes">0</strong></span><span class="metric-tag">Logistics</span></div></article>
    </div>
    <div class="dashboard-content-grid">
      <section class="admin-card performance-card">
        <div class="section-heading"><div><p class="eyebrow">PERFORMANCE (7 DAYS)</p><h3>Production &amp; revenue</h3></div><span class="count-label">Live database trend</span></div>
        <div class="chart-legend"><span><i class="legend-revenue"></i> Revenue</span><span><i class="legend-production"></i> Production output</span></div>
        <div class="chart-wrap">
          <div class="chart-y-labels" id="overviewChartYLabels" aria-hidden="true"><span>100%</span><span>80%</span><span>60%</span><span>40%</span><span>20%</span><span>0</span></div>
          <svg class="performance-chart" id="overviewChartSvg" viewBox="0 0 720 220" role="img" aria-label="7-day revenue and production trend">
            <defs><linearGradient id="revenueFill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#43A047" stop-opacity=".2"/><stop offset="100%" stop-color="#43A047" stop-opacity="0"/></linearGradient></defs>
            <path class="chart-gridline" d="M0 15H720 M0 55H720 M0 95H720 M0 135H720 M0 175H720 M0 215H720"/>
            <path class="chart-area" id="overviewRevArea" d="M0 215 H720 V215 H0 Z"/>
            <path class="chart-line revenue-line" id="overviewRevLine" d="M0 215 L720 215"/>
            <path class="chart-line production-line" id="overviewProdLine" d="M0 215 L720 215"/>
          </svg>
          <div class="chart-x-labels" id="overviewChartXLabels" aria-hidden="true"></div>
        </div>
      </section>
      <section class="admin-card activity-card">
        <div class="section-heading"><div><p class="eyebrow">TODAY</p><h3>Operations pulse</h3></div><span class="live-pill"><i></i> Live feed</span></div>
        <div class="pulse-list" id="overviewPulseList"></div>
        <button class="link-button" type="button" data-view-jump="processing">Open production floor <span aria-hidden="true">→</span></button>
      </section>
    </div>
    <div class="dashboard-content-grid lower-dashboard-grid">
      <section class="admin-card">
        <div class="section-heading"><div><p class="eyebrow">PRODUCTION FLOOR</p><h3>Active milling batches</h3></div><button class="link-button" type="button" data-view-jump="processing">View all <span aria-hidden="true">→</span></button></div>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Batch</th><th>Raw material</th><th>Line</th><th>Progress</th><th>Status</th></tr></thead><tbody id="dashboardBatchRows"></tbody></table></div>
      </section>
      <section class="admin-card">
        <div class="section-heading"><div><p class="eyebrow">NEEDS ATTENTION</p><h3>Stock watch</h3></div><button class="link-button" type="button" data-view-jump="inventory">Inventory <span aria-hidden="true">→</span></button></div>
        <div id="dashboardLowStock" class="stock-watch-list"></div>
      </section>
    </div>
  </section>

  <section class="workspace-panel view-panel operations-view" id="viewProcurement" data-view-panel="procurement" hidden>
    <div class="workspace-heading"><div><p class="eyebrow">SUPPLY CHAIN</p><h2>Raw material procurement</h2><p class="dashboard-subtitle">Manage sourcing, purchase orders, weighbridge receipts, and supplier payables.</p></div><div class="action-buttons"><button class="button secondary" type="button" data-operation="newSupplier">+ Add supplier</button><button class="button checkout compact-button" type="button" data-operation="newPurchaseOrder">+ New purchase order</button></div></div>
    <div class="module-kpis">
      <article><span>Open purchase orders</span><strong id="procurementOpenCount" class="tabular-nums">0</strong><small><span id="procurementIncomingWeight">0.0</span> t incoming · <span id="procurementSupplierCount">0</span> suppliers</small></article>
      <article><span>Received spend (this month)</span><strong id="procurementMonthSpend" class="tabular-nums">PKR 0</strong><small>Value of received GRNs</small></article>
      <article><span>Supplier payables due</span><strong id="procurementPayablesDue" class="tabular-nums">PKR 0</strong><small class="warning-text">Unpaid received balances</small></article>
    </div>
    <section class="admin-card">
      <div class="section-heading"><div><p class="eyebrow">MATERIAL INTAKE</p><h3>Purchase orders</h3></div><div class="table-tools"><input id="procurementSearch" class="table-search" type="search" placeholder="Search supplier or PO…" aria-label="Search purchase orders"><select id="procurementStatus" class="period-select" aria-label="Filter purchase orders"><option value="all">All statuses</option><option>Ordered</option><option>In transit</option><option>Received</option><option>Cancelled</option></select></div></div>
      <div class="table-wrap"><table class="data-table"><thead><tr><th>Purchase order</th><th>Supplier</th><th>Material</th><th>Qty (Ord / Rec)</th><th>Total</th><th>Paid</th><th>Balance</th><th>Expected</th><th>Status</th><th>Action</th></tr></thead><tbody id="procurementRows"></tbody></table></div>
    </section>
    <section class="admin-card">
      <div class="section-heading"><div><p class="eyebrow">SUPPLIER NETWORK</p><h3>Approved suppliers</h3></div><span class="count-label" id="supplierCountLabel">0 partners</span></div>
      <div class="supplier-grid" id="supplierGrid"></div>
    </section>
  </section>

  <section class="workspace-panel view-panel operations-view" id="viewProcessing" data-view-panel="processing" hidden>
    <div class="workspace-heading"><div><p class="eyebrow">MILL OPERATIONS</p><h2>Processing &amp; milling</h2><p class="dashboard-subtitle">Track production batches, line utilization, and finished yield.</p></div><button class="button checkout compact-button" type="button" data-operation="newBatch">+ Start processing batch</button></div>
    <div class="module-kpis"><article><span>Active batches</span><strong id="processingActiveCount" class="tabular-nums">0</strong><small>Across processing lines</small></article><article><span>Input processed today</span><strong class="tabular-nums"><span id="processingTodayInput">0.0</span> <small>t</small></strong><small>Recorded in MySQL</small></article><article><span>Average recovery yield</span><strong class="tabular-nums"><span id="processingAvgYield">82.0</span><small>%</small></strong><small class="positive-text">Completed batch average</small></article></div>
    <section class="admin-card">
      <div class="section-heading"><div><p class="eyebrow">BATCH CONTROL</p><h3>Production batches</h3></div><span class="count-label">Updates raw and finished inventory</span></div>
      <div class="table-wrap"><table class="data-table"><thead><tr><th>Batch ID</th><th>Raw material</th><th>Input</th><th>Line</th><th>Yield</th><th>Progress</th><th>Status</th><th>Action</th></tr></thead><tbody id="processingRows"></tbody></table></div>
    </section>
  </section>

  <section class="workspace-panel view-panel operations-view" id="viewQuality" data-view-panel="quality" hidden>
    <div class="workspace-heading"><div><p class="eyebrow">QUALITY ASSURANCE</p><h2>Quality control</h2><p class="dashboard-subtitle">Monitor incoming materials, in-process checks, and finished product results.</p></div><button class="button checkout compact-button" type="button" data-operation="newInspection">+ Record inspection</button></div>
    <div class="module-kpis"><article><span>Inspections today</span><strong id="qualityTodayCount" class="tabular-nums">0</strong><small>Across raw and finished goods</small></article><article><span>First-pass rate</span><strong class="tabular-nums"><span id="qualityFirstPass">100.0</span><small>%</small></strong><small class="positive-text">Passed inspections</small></article><article><span>Awaiting review</span><strong id="qualityHoldCount" class="tabular-nums">0</strong><small class="warning-text">Material on quality hold</small></article></div>
    <div class="quality-guides"><article><span class="guide-icon moisture-icon">◌</span><span><strong>Moisture content</strong><small>Standard range: 10–14%</small></span><b>Target range</b></article><article><span class="guide-icon grade-icon">✳</span><span><strong>Grain quality grade</strong><small>Visual inspection &amp; foreign matter</small></span><b>Grade A–C</b></article><article><span class="guide-icon safety-icon">✓</span><span><strong>Food safety checks</strong><small>On-hold batches block packaging</small></span><b>HACCP workflow</b></article></div>
    <section class="admin-card">
      <div class="section-heading"><div><p class="eyebrow">INSPECTION LOG</p><h3>Recent quality checks</h3></div><select id="qualityFilter" class="period-select" aria-label="Filter inspections"><option value="all">All results</option><option>Passed</option><option>On hold</option><option>Rejected</option></select></div>
      <div class="table-wrap"><table class="data-table"><thead><tr><th>Inspection</th><th>Batch / lot</th><th>Material / product</th><th>Moisture</th><th>Grade</th><th>Inspector</th><th>Result</th></tr></thead><tbody id="qualityRows"></tbody></table></div>
    </section>
  </section>

  <section class="workspace-panel view-panel operations-view" id="viewPackaging" data-view-panel="packaging" hidden>
    <div class="workspace-heading"><div><p class="eyebrow">FINISHED GOODS</p><h2>Packaging &amp; labeling</h2><p class="dashboard-subtitle">Record packaging runs into sellable POS stock.</p></div><button class="button checkout compact-button" type="button" data-operation="newPackagingRun">+ Record packaging run</button></div>
    <div class="module-kpis"><article><span>Packages produced today</span><strong id="packagingTodayCount" class="tabular-nums">0</strong><small>Recorded runs today</small></article><article><span>Finished goods ready</span><strong class="tabular-nums"><span id="packagingFinishedStock">0.0</span> <small>t</small></strong><small>Total finished inventory</small></article><article><span>Packaging status</span><strong class="tabular-nums" id="packagingRunCount">0</strong><small class="positive-text">Completed runs logged</small></article></div>
    <section class="admin-card">
      <div class="section-heading"><div><p class="eyebrow">PACK FORMATS</p><h3>Finished product inventory</h3></div><span class="count-label">Live stock</span></div>
      <div class="table-wrap"><table class="data-table"><thead><tr><th>Product / SKU</th><th>Unit</th><th>On hand</th><th>Reorder point</th><th>Sale price</th><th>Status</th></tr></thead><tbody id="packagingRows"></tbody></table></div>
    </section>
    <section class="admin-card">
      <div class="section-heading"><div><p class="eyebrow">SHIFT LOG</p><h3>Recent packaging runs</h3></div><span class="count-label">Traceable to batch</span></div>
      <div class="table-wrap"><table class="data-table"><thead><tr><th>Run ID</th><th>Finished product</th><th>Source batch</th><th>Pack format</th><th>Quantity</th><th>Operator</th><th>Status</th></tr></thead><tbody id="packagingRunRows"></tbody></table></div>
    </section>
  </section>

  <section class="workspace-panel view-panel operations-view" id="viewInventory" data-view-panel="inventory" hidden>
    <div class="workspace-heading"><div><p class="eyebrow">STOCK CONTROL</p><h2>Inventory &amp; storage</h2><p class="dashboard-subtitle">Unified ledger of raw materials, packaging supplies, and finished stock.</p></div><button class="button secondary" type="button" data-operation="adjustStock">Adjust stock</button></div>
    <div class="inventory-summary"><button class="inventory-filter active" type="button" data-inventory-filter="all">All stock <strong id="inventoryAllCount">0</strong></button><button class="inventory-filter" type="button" data-inventory-filter="low">Low stock <strong id="inventoryLowCount">0</strong></button><button class="inventory-filter" type="button" data-inventory-filter="raw">Raw materials <strong id="inventoryRawCount">0</strong></button><button class="inventory-filter" type="button" data-inventory-filter="finished">Finished goods <strong id="inventoryFinishedCount">0</strong></button></div>
    <section class="admin-card">
      <div class="section-heading"><div><p class="eyebrow">STOCK LEDGER</p><h3>Current inventory</h3></div><div class="table-tools"><input id="inventorySearch" class="table-search" type="search" placeholder="Search material, SKU, or location…" aria-label="Search inventory"><select id="inventoryLocation" class="period-select" aria-label="Filter by storage location"><option value="all">All locations</option><option>Warehouse A</option><option>Warehouse B</option><option>Finished Goods</option></select></div></div>
      <div class="table-wrap"><table class="data-table"><thead><tr><th>Item / SKU</th><th>Type</th><th>Location</th><th>On hand</th><th>Reorder point</th><th>Stock level</th><th>Status</th></tr></thead><tbody id="inventoryRows"></tbody></table></div>
    </section>
  </section>

  <section class="pos-layout view-panel" id="viewPos" data-view-panel="pos">
    <section class="products-panel" aria-label="Product catalogue">
      <div class="panel-heading">
        <div>
          <p class="eyebrow">PRODUCT CATALOGUE</p>
          <h2 data-i18n="find_product">Find a product</h2>
        </div>
        <span class="catalog-count" id="catalogCount">Loading…</span>
      </div>

      <div class="search-wrap">
        <span class="search-icon" aria-hidden="true">⌕</span>
        <label class="sr-only" for="productSearch">Search by product, SKU or batch</label>
        <input id="productSearch" type="search" autocomplete="off"
          placeholder="Search product, SKU or batch number…">
        <kbd>Enter</kbd>
      </div>

      <nav class="category-list" id="categoryList" aria-label="Product categories"></nav>

      <div id="productGrid" class="product-grid" aria-live="polite">
        <div class="catalog-message">Loading product catalogue…</div>
      </div>

      <section class="cart-section">
        <div class="cart-heading">
          <div>
            <p class="eyebrow">CURRENT SALE</p>
            <h2>Cart <span class="cart-badge" id="cartCount">0</span></h2>
          </div>
          <button class="text-button" id="clearCart" type="button" data-i18n="clear_cart">Clear cart</button>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>Product / batch</th><th>Price</th><th>Quantity</th><th>Amount</th><th><span class="sr-only">Remove product</span></th></tr>
            </thead>
            <tbody id="cartRows">
              <tr><td class="empty-cart" colspan="5">Add products from the catalogue to begin.</td></tr>
            </tbody>
          </table>
        </div>
      </section>
    </section>

    <aside class="checkout-panel" aria-label="Sale checkout">
      <div class="checkout-heading">
        <div><p class="eyebrow">CHECKOUT</p><h2 data-i18n="sale_details">Sale details</h2></div>
        <span class="invoice-label">New invoice</span>
      </div>

      <section class="checkout-section">
        <div class="customer-label-row">
          <label for="customerSelect" data-i18n="customer">Customer</label>
          <button type="button" class="text-button small-link" id="viewCustomerLedgerBtn" hidden data-i18n="view_khata">View Khata</button>
        </div>
        <select id="customerSelect">
          <option value="1">Walk-in Customer</option>
          <option value="new" id="newCustomerOption">+ Add customer details</option>
        </select>
        <small id="customerBalanceBadge" class="form-help" hidden></small>
        <div class="customer-fields" id="customerFields" hidden>
          <input id="customerName" type="text" maxlength="150" placeholder="Customer name">
          <input id="customerPhone" type="tel" maxlength="20" placeholder="Phone (optional)">
          <input id="customerEmail" type="email" maxlength="100" placeholder="Email (optional)">
          <input id="customerAddress" type="text" placeholder="Address (optional)">
        </div>
      </section>

      <section class="checkout-section">
        <div class="discount-row">
          <label for="discountVal">Discount</label>
          <div class="discount-control">
            <input id="discountVal" type="number" min="0" step="0.01" value="0">
            <select id="discountType" aria-label="Discount type">
              <option value="percentage">%</option><option value="fixed">Fixed</option>
            </select>
          </div>
        </div>
        <label for="additionalCharges">Additional charges</label>
        <input id="additionalCharges" type="number" min="0" step="0.01" value="0" placeholder="0.00">
      </section>

      <section class="checkout-section">
        <label for="paymentMethod">Payment method</label>
        <select id="paymentMethod">
          <option value="Cash">Cash</option><option value="Card">Card</option>
          <option value="Mobile Money">Mobile Money</option><option value="Bank Transfer">Bank Transfer</option>
        </select>
        <label for="cashAccount">Deposit to account</label>
        <select id="cashAccount"></select>
        <label for="paymentReference">Payment reference <span class="optional">(optional)</span></label>
        <input id="paymentReference" maxlength="120" placeholder="Receipt or transfer reference">
        <label for="paidAmount">Amount received <span class="optional">(partial payment allowed)</span></label>
        <input id="paidAmount" type="number" min="0" step="0.01" value="0">
        <small class="form-help">Cash may exceed the balance; change will be recorded. Non-cash payments must match the amount due.</small>
        <label for="saleNotes">Sale notes <span class="optional">(optional)</span></label>
        <textarea id="saleNotes" rows="2" maxlength="5000" placeholder="Add a note to this invoice"></textarea>
      </section>

      <div class="totals">
        <div><span data-i18n="subtotal">Subtotal</span><strong id="subtotal">0.00</strong></div>
        <div><span data-i18n="discount">Discount</span><strong id="discountAmount">− 0.00</strong></div>
        <div><span data-i18n="additional_charges">Additional charges</span><strong id="chargesTotal">0.00</strong></div>
        <div class="grand-total"><span data-i18n="total_due">Total due</span><strong id="totalAmount">0.00</strong></div>
        <div><span data-i18n="applied_to_sale">Applied to sale</span><strong id="paidTotal">0.00</strong></div>
        <div><span data-i18n="balance_due">Balance due</span><strong id="balanceDue">0.00</strong></div>
        <div><span data-i18n="change">Change</span><strong id="changeAmount">0.00</strong></div>
      </div>

      <button class="button checkout" id="checkout" type="button" disabled>
        <span data-i18n="complete_sale">Complete sale</span> <span aria-hidden="true">→</span>
      </button>
      <button class="button secondary full-width" id="saveQuote" type="button" disabled data-i18n="save_quote">Save as quotation</button>
      <p class="checkout-hint">Cart is saved on this device. Quotations do not reserve stock; payment balances remain due until collected.</p>
    </aside>
  </section>

  <section class="workspace-panel view-panel" id="viewSales" data-view-panel="sales" hidden>
    <div class="workspace-heading">
      <div><p class="eyebrow">TRANSACTION REGISTER</p><h2>Sales & quotations</h2></div>
      <div class="table-tools">
        <input id="salesSearch" class="table-search" type="search" placeholder="Search invoice or customer…" aria-label="Search sales">
        <select id="salesStatusFilter" class="period-select" aria-label="Filter sales status">
          <option value="all">All statuses</option>
          <option value="Completed">Completed</option>
          <option value="Pending">Pending</option>
          <option value="Quotation">Quotation</option>
          <option value="Returned">Returned</option>
        </select>
        <button class="button secondary" id="refreshSales" type="button">Refresh</button>
      </div>
    </div>
    <section class="admin-card" id="paymentEntry" hidden>
      <h3 id="paymentEntryTitle">Collect payment</h3>
      <div class="form-grid">
        <label>Amount received<input id="registerPaymentAmount" type="number" min="0" step="0.01"><small class="form-help">Cash may exceed the balance; change will be recorded.</small></label>
        <label>Payment method<select id="registerPaymentMethod"><option>Cash</option><option>Card</option><option>Mobile Money</option><option>Bank Transfer</option></select></label>
        <label>Deposit account<select id="registerPaymentAccount"></select></label>
        <label>Reference<input id="registerPaymentReference" maxlength="120"></label>
      </div>
      <div class="form-actions"><button class="button checkout" id="saveRegisterPayment" type="button">Record payment</button><button class="button secondary" id="cancelRegisterPayment" type="button">Cancel</button></div>
    </section>
    <div class="table-wrap register-table-wrap">
      <table class="data-table">
        <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Status</th><th>Total</th><th>Paid</th><th>Balance</th><th>Actions</th></tr></thead>
        <tbody id="salesRows"><tr><td colspan="8" class="empty-cart">Loading sales…</td></tr></tbody>
      </table>
    </div>
    <section class="admin-card distribution-card">
      <div class="section-heading"><div><p class="eyebrow">LAST-MILE LOGISTICS</p><h3>Distribution schedule</h3></div><button type="button" class="button secondary" data-operation="newDispatch">+ Schedule dispatch</button></div>
      <div class="table-wrap"><table class="data-table"><thead><tr><th>Dispatch</th><th>Customer</th><th>Route</th><th>Orders</th><th>Departure</th><th>Status</th><th>Action</th></tr></thead><tbody id="distributionRows"></tbody></table></div>
    </section>
  </section>

  <section class="workspace-panel view-panel" id="viewAdmin" data-view-panel="admin" hidden>
    <div class="workspace-heading">
      <div><p class="eyebrow">ADMINISTRATION</p><h2 data-i18n="store_setup">Store setup &amp; staff access</h2></div>
      <button class="button secondary" id="refreshAdmin" type="button" data-i18n="refresh">Refresh</button>
    </div>

    <div class="admin-subnav" role="tablist" aria-label="Administration sections">
      <button type="button" class="admin-subtab active" data-admin-tab="catalog" role="tab" aria-selected="true">Catalog</button>
      <button type="button" class="admin-subtab" data-admin-tab="staff" role="tab" aria-selected="false">Staff &amp; Security</button>
      <button type="button" class="admin-subtab" data-admin-tab="accounts" role="tab" aria-selected="false">Accounts &amp; Printer</button>
      <button type="button" class="admin-subtab" data-admin-tab="license" role="tab" aria-selected="false">License &amp; Plan</button>
    </div>

    <div class="admin-grid admin-subpanel" data-admin-panel="catalog">
      <section class="admin-card">
        <h3>Product categories</h3>
        <form id="categoryForm" class="stack-form">
          <input id="categoryId" type="hidden">
          <label>Category name<input id="categoryName" maxlength="100" required placeholder="e.g. Grains & seeds"></label>
          <label>Color marker<input id="categoryColor" type="color" value="#3b82f6"></label>
          <div class="form-actions"><button class="button checkout" type="submit">Save category</button><button class="button secondary" id="cancelCategoryEdit" type="button" hidden>Cancel edit</button></div>
        </form>
        <div id="categoryRows" class="admin-list"></div>
      </section>

      <section class="admin-card">
        <h3>Add or edit product</h3>
        <form id="productForm" class="stack-form">
          <input id="productId" type="hidden">
          <label>Product name<input id="adminProductName" maxlength="150" required></label>
          <label>SKU / barcode<input id="adminProductSku" maxlength="50" required></label>
          <label>Category<select id="adminProductCategory"></select></label>
          <div class="form-grid">
            <label>Product type<select id="adminProductKind"><option value="finished">Finished good (POS)</option><option value="raw">Raw material</option><option value="packaging">Packaging supply</option></select></label>
            <label>Unit<input id="adminProductUnit" maxlength="50" value="KG" required></label>
            <label>Purchase price / unit<input id="adminProductPurchasePrice" type="number" min="0" step="0.01" value="0" required></label>
            <label>Sale price / unit<input id="adminProductPrice" type="number" min="0" step="0.01" value="0" required></label>
            <label>Batch number<input id="adminProductBatch" maxlength="50"></label>
            <label>Stock quantity<input id="adminProductStock" type="number" min="0" step="0.01" required></label>
            <label>Storage location<input id="adminProductLocation" maxlength="80" value="Finished Goods"></label>
            <label>Reorder level<input id="adminProductReorder" type="number" min="0" step="0.01" value="0"></label>
          </div>
          <div class="form-actions"><button class="button checkout" type="submit">Save product</button><button class="button secondary" id="cancelProductEdit" type="button" hidden>Cancel edit</button></div>
        </form>
        <div class="admin-list-toolbar">
          <input id="adminProductSearch" class="table-search" type="search" placeholder="Filter products by name or SKU…" aria-label="Filter admin products">
          <select id="adminProductFilter" class="period-select" aria-label="Filter product type">
            <option value="all">All types</option>
            <option value="finished">Finished</option>
            <option value="raw">Raw material</option>
            <option value="packaging">Packaging</option>
            <option value="unpriced">Unpriced</option>
          </select>
          <select id="adminProductStatusFilter" class="period-select" aria-label="Filter active status">
            <option value="active">Active only</option>
            <option value="archived">Archived</option>
            <option value="all">All statuses</option>
          </select>
        </div>
        <div id="productRows" class="admin-list admin-list-tall"></div>
      </section>
    </div>

    <div class="admin-grid admin-subpanel" data-admin-panel="staff" hidden>
      <section class="admin-card">
        <h3>Sales staff &amp; permissions</h3>
        <form id="staffForm" class="stack-form">
          <input id="staffId" type="hidden">
          <label>Staff name<input id="staffName" maxlength="150" required></label>
          <label>Username<input id="staffUsername" maxlength="80" required></label>
          <label>Password <span class="optional">(12+ characters; leave blank when editing)</span><input id="staffPassword" type="password" minlength="12" maxlength="72"></label>
          <fieldset class="permission-set"><legend>Allow this sales user to:</legend><div id="staffPermissionList"></div></fieldset>
          <div class="form-actions"><button class="button checkout" type="submit">Save staff access</button><button class="button secondary" id="cancelStaffEdit" type="button" hidden>Cancel edit</button></div>
        </form>
        <div id="staffRows" class="admin-list"></div>
      </section>

      <section class="admin-card" id="adminSecurityCard">
        <h3>Administrator security &amp; backup</h3>
        <details class="security-section" open>
          <summary>Change my password</summary>
          <form id="adminPasswordForm" class="stack-form">
            <label>Current password<input id="adminCurrPassForPwd" type="password" required autocomplete="current-password"></label>
            <label>New password <span class="optional">(12+ characters)</span><input id="adminNewPass" type="password" minlength="12" maxlength="72" required autocomplete="new-password"></label>
            <button class="button secondary" type="submit">Change my password</button>
          </form>
        </details>
        <details class="security-section">
          <summary>Rotate my emergency recovery code</summary>
          <form id="adminRegenRecoveryForm" class="stack-form">
            <label>Confirm current password<input id="adminCurrPassForRec" type="password" required autocomplete="current-password"></label>
            <button class="button secondary" type="submit">Generate new recovery code</button>
          </form>
        </details>
        <details class="security-section">
          <summary>Add backup administrator</summary>
          <form id="backupAdminForm" class="stack-form">
            <label>Backup admin name<input id="backupAdminName" maxlength="150" required></label>
            <label>Username<input id="backupAdminUser" minlength="3" maxlength="80" required></label>
            <label>Password <span class="optional">(12+ characters)</span><input id="backupAdminPass" type="password" minlength="12" maxlength="72" required autocomplete="new-password"></label>
            <label>Your current password<input id="backupAdminConfirmPass" type="password" required autocomplete="current-password"></label>
            <button class="button checkout" type="submit">Add backup administrator</button>
          </form>
        </details>
        <div id="adminAccountRows" class="admin-list"></div>
      </section>
    </div>

    <div class="admin-grid admin-subpanel" data-admin-panel="accounts" hidden>
      <section class="admin-card">
        <h3>Payment &amp; bank accounts</h3>
        <form id="accountForm" class="stack-form">
          <input id="accountId" type="hidden">
          <label>Account name<input id="accountName" maxlength="120" required placeholder="e.g. Main bank account"></label>
          <label>Account type<select id="accountType"><option>Cash</option><option>Bank</option><option>Card</option><option>Mobile Money</option></select></label>
          <label>Account number / identifier<input id="accountNumber" maxlength="80"></label>
          <label>Opening balance<input id="accountOpening" type="number" step="0.01" value="0"></label>
          <div class="form-actions">
            <button class="button checkout" id="accountSubmitBtn" type="submit">Add account</button>
            <button class="button secondary" id="cancelAccountEdit" type="button" hidden>Cancel edit</button>
          </div>
        </form>
        <div id="accountRows" class="admin-list admin-list-tall"></div>
      </section>

      <section class="admin-card">
        <div class="section-heading">
          <h3>Receipt, printer &amp; store defaults</h3>
          <button type="button" class="button secondary" id="testReceiptPrintBtn">Test print</button>
        </div>
        <form id="settingsForm" class="stack-form">
          <label>Receipt business name<input id="settingCompany" maxlength="150" required></label>
          <div class="form-grid">
            <label>Phone<input id="settingPhone" maxlength="60"></label>
            <label>Paper width<select id="settingWidth"><option value="58">58 mm thermal paper</option><option value="80">80 mm thermal paper</option></select></label>
          </div>
          <label>Address<input id="settingAddress" maxlength="250"></label>
          <label>Receipt footer<input id="settingFooter" maxlength="250"></label>
          <div class="form-grid">
            <label>Default language<select id="settingDefaultLang"><option value="en">English</option><option value="sd">سنڌي (Sindhi)</option><option value="ur">اردو (Urdu)</option></select></label>
            <label>Default theme<select id="settingDefaultTheme"><option value="light">Normal mode</option><option value="dark">Dark mode</option></select></label>
          </div>
          <button class="button checkout" type="submit">Save settings</button>
        </form>
        <div class="receipt-preview-wrap">
          <p class="eyebrow">LIVE RECEIPT PREVIEW</p>
          <div class="receipt-preview-paper width-80" id="receiptPreviewPaper">
            <strong id="previewCompany">USMAN AGRO PROCESSING</strong>
            <div id="previewSubtitle">Sales receipt</div>
            <div id="previewAddress" class="muted"></div>
            <div id="previewPhone" class="muted"></div>
            <hr>
            <div class="preview-line"><span>Maize Flour × 2 KG</span><span>250.00</span></div>
            <div class="preview-line preview-total"><span>Total due</span><span>250.00</span></div>
            <hr>
            <div id="previewFooter">Thank you for your business.</div>
          </div>
        </div>
      </section>
    </div>

    <div class="admin-grid admin-subpanel" data-admin-panel="license" hidden>
      <section class="admin-card admin-card-wide" id="licenseAdminCard">
        <div class="section-heading">
          <div>
            <p class="eyebrow">SUBSCRIPTION &amp; EDITIONS (PKR)</p>
            <h3 data-i18n="license_title">Software license &amp; plan</h3>
          </div>
          <a href="license-portal.php" class="button secondary" data-i18n="license_portal">License portal</a>
        </div>
        <div class="license-summary-box" id="licenseSummaryBox">
          <div><small>Current plan</small><strong id="licPlanName">—</strong></div>
          <div><small>Status</small><strong id="licStatus">—</strong></div>
          <div><small>Billing (PKR)</small><strong id="licBilling">—</strong></div>
          <div><small>Expires</small><strong id="licExpires">—</strong></div>
          <div>
            <small>Installation ID</small>
            <div class="install-uid-row">
              <strong id="licInstallUid">—</strong>
              <button type="button" class="small-action" id="copyInstallUidBtn">Copy</button>
            </div>
          </div>
        </div>
        <form id="licenseActivateForm" class="form-grid">
          <label class="wide-field">
            <span data-i18n="license_key_label">License key</span>
            <input id="licenseKeyInput" maxlength="64" placeholder="Enter a new license key (e.g. UAP-PRO-XXXX-XXXX-XXXX)" required>
          </label>
          <button class="button checkout" type="submit" data-i18n="license_activate">Activate key</button>
        </form>
        <div class="plan-cards-grid" id="adminPlanCards"></div>
      </section>
    </div>
  </section>

  <section class="workspace-panel view-panel" id="viewBank" data-view-panel="bank" hidden>
    <div class="workspace-heading">
      <div><p class="eyebrow">FINANCE</p><h2>Bank reconciliation</h2></div>
      <button class="button secondary" id="refreshBank" type="button">Refresh</button>
    </div>
    <section class="admin-card">
      <div class="form-grid bank-filters">
        <label>Bank account<select id="bankAccountSelect"></select></label>
        <label>Period start<input id="bankStart" type="date"></label>
        <label>Period end<input id="bankEnd" type="date"></label>
        <div class="bank-balance">POS ledger balance<strong id="ledgerBalance">0.00</strong></div>
      </div>
    </section>
    <div class="admin-grid bank-input-grid">
      <section class="admin-card">
        <h3>Import bank statement CSV</h3>
        <p class="form-help">CSV headers: <code>date,description,reference,amount</code>. Use signed amounts: deposits positive, withdrawals/fees negative. Dates: YYYY-MM-DD or DD/MM/YYYY.</p>
        <form id="csvStatementForm" class="stack-form">
          <label>CSV file<input id="statementFile" type="file" accept=".csv,text/csv" required></label>
          <button class="button checkout" type="submit">Import statement</button>
        </form>
      </section>
      <section class="admin-card">
        <h3>Enter statement transaction</h3>
        <form id="manualStatementForm" class="stack-form">
          <label>Date<input id="manualStatementDate" type="date" required></label>
          <label>Description<input id="manualStatementDescription" maxlength="255" required></label>
          <label>Reference<input id="manualStatementReference" maxlength="120"></label>
          <label>Signed amount<input id="manualStatementAmount" type="number" step="0.01" required></label>
          <button class="button checkout" type="submit">Add transaction</button>
        </form>
      </section>
    </div>
    <section class="admin-card">
      <div class="section-title-row"><h3>Statement transactions</h3><span id="bankMatchSummary"></span></div>
      <div class="table-wrap"><table class="data-table"><thead><tr><th>Date</th><th>Description</th><th>Reference</th><th>Statement amount</th><th>Status / action</th></tr></thead><tbody id="statementRows"></tbody></table></div>
    </section>
    <section class="admin-card reconcile-card">
      <h3>Finalize reconciliation</h3>
      <form id="reconcileForm" class="form-grid">
        <label>Statement closing balance<input id="statementClosingBalance" type="number" step="0.01" required></label>
        <label class="wide-field">Variance note <span class="optional">(required if balances differ)</span><input id="reconcileNotes" maxlength="1000"></label>
        <button class="button checkout" type="submit">Finalize period</button>
      </form>
    </section>
    <section class="admin-card">
      <h3>Recent reconciliations</h3>
      <div class="table-wrap"><table class="data-table"><thead><tr><th>Period</th><th>Statement</th><th>POS ledger</th><th>Difference</th><th>Result</th></tr></thead><tbody id="reconciliationRows"></tbody></table></div>
    </section>
  </section>

  <footer class="powered-by">Powered by <strong>DATAPOIINT Technologies AI Automation</strong></footer>
</main>

<dialog id="operationDialog" class="operation-dialog" aria-labelledby="operationDialogTitle">
  <form id="operationForm">
    <div class="dialog-heading"><div><p class="eyebrow">OPERATIONS</p><h2 id="operationDialogTitle">New record</h2></div><button type="button" class="dialog-close" data-close-dialog aria-label="Close dialog">×</button></div>
    <p id="operationDialogDescription" class="form-help">Enter record details.</p>
    <div id="operationDialogFields" class="dialog-fields"></div>
    <div class="dialog-actions"><button type="button" class="button secondary" data-close-dialog>Cancel</button><button type="submit" class="button checkout compact-button" id="operationSubmitButton">Save record</button></div>
  </form>
</dialog>

<dialog id="saleReturnDialog" class="operation-dialog" aria-labelledby="saleReturnTitle">
  <form id="saleReturnForm">
    <div class="dialog-heading">
      <div><p class="eyebrow">SALES RETURN &amp; REFUND</p><h2 id="saleReturnTitle">Return items</h2></div>
      <button type="button" class="dialog-close" data-close-pos-dialog="saleReturnDialog" aria-label="Close">×</button>
    </div>
    <p id="saleReturnSummary" class="form-help"></p>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>Item</th><th>Sold</th><th>Returned</th><th>Return qty</th></tr></thead><tbody id="saleReturnItems"></tbody></table></div>
    <div class="dialog-fields" style="margin-top:12px;">
      <label>Refund paid out (if overpaid / cash refund)<input id="returnRefundAmount" type="number" min="0" step="0.01" value="0"></label>
      <label>Refund method<select id="returnPaymentMethod"><option>Cash</option><option>Card</option><option>Mobile Money</option><option>Bank Transfer</option></select></label>
      <label>Refund account<select id="returnCashAccount"></select></label>
      <label>Reason<input id="returnReason" maxlength="500" placeholder="e.g. Damaged sack / customer return"></label>
    </div>
    <div class="dialog-actions">
      <button type="button" class="button secondary" data-close-pos-dialog="saleReturnDialog">Cancel</button>
      <button type="submit" class="button checkout compact-button">Confirm return</button>
    </div>
  </form>
</dialog>

<dialog id="customerLedgerDialog" class="operation-dialog" aria-labelledby="customerLedgerTitle">
  <div>
    <div class="dialog-heading">
      <div><p class="eyebrow">CUSTOMER KHATA / LEDGER</p><h2 id="customerLedgerTitle">Customer statement</h2></div>
      <button type="button" class="dialog-close" data-close-pos-dialog="customerLedgerDialog" aria-label="Close">×</button>
    </div>
    <div id="customerLedgerStats" class="license-summary-box"></div>
    <div class="table-wrap" style="max-height:320px;overflow:auto;">
      <table class="data-table">
        <thead><tr><th>Date</th><th>Invoice</th><th>Status</th><th>Billed</th><th>Returned</th><th>Paid</th><th>Balance</th></tr></thead>
        <tbody id="customerLedgerRows"></tbody>
      </table>
    </div>
    <div class="dialog-actions">
      <button type="button" class="button secondary" data-close-pos-dialog="customerLedgerDialog">Close</button>
    </div>
  </div>
</dialog>

<dialog id="recoveryCodeDialog" class="operation-dialog" aria-labelledby="recoveryCodeTitle">
  <div>
    <div class="dialog-heading">
      <div><p class="eyebrow">IMPORTANT — SAVE OFFLINE</p><h2 id="recoveryCodeTitle">Emergency recovery code</h2></div>
    </div>
    <p id="recoveryCodeDesc" class="form-help">Save or print this one-time code in a safe place. It is shown only once and lets you reset your administrator password if you ever forget it.</p>
    <div class="recovery-code-box">
      <code id="recoveryCodeDisplay" class="key-code recovery-code-value"></code>
      <button type="button" class="button secondary" id="copyRecoveryCodeBtn">Copy code</button>
    </div>
    <div class="dialog-actions">
      <button type="button" class="button checkout compact-button" id="recoveryCodeConfirmBtn">I have saved this code</button>
    </div>
  </div>
</dialog>

<div id="toast" class="toast" role="status" aria-live="polite"></div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
