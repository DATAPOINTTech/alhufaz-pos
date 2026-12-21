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
      <div><p class="eyebrow">BUSINESS OVERVIEW</p><h2>Good morning, <span id="dashboardUser">team</span></h2><p class="dashboard-subtitle">Here’s what’s happening across your operation today.</p></div>
      <div class="dashboard-actions"><span class="date-pill"><span aria-hidden="true">◷</span> <time id="dashboardDate"></time></span><button class="button checkout compact-button" type="button" data-operation="newPurchaseOrder">+ New purchase order</button></div>
    </div>
    <p class="demo-banner"><span class="demo-dot" aria-hidden="true"></span><strong>Workflow preview</strong><span>Sample operations data only; changes are held in this browser session.</span></p>
    <div class="dashboard-metrics">
      <article class="metric-card metric-revenue"><div class="metric-top"><span class="metric-icon" aria-hidden="true">↗</span><span class="metric-label">Sales revenue <small>this month</small></span><span class="metric-trend positive">↑ 12.8%</span></div><strong class="metric-value tabular-nums">PKR 1.84M</strong><div class="metric-foot"><span>vs. last month</span><span class="mini-bars" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span></div></article>
      <article class="metric-card metric-production"><div class="metric-top"><span class="metric-icon" aria-hidden="true">◉</span><span class="metric-label">Processing output <small>this month</small></span><span class="metric-trend positive">↑ 8.4%</span></div><strong class="metric-value tabular-nums">42.6 <small>tons</small></strong><div class="metric-foot"><span>Target: 50 tons</span><span class="metric-progress"><i style="width:85%"></i></span></div></article>
      <article class="metric-card metric-stock"><div class="metric-top"><span class="metric-icon" aria-hidden="true">▤</span><span class="metric-label">Raw material stock <small>available now</small></span><span class="metric-trend warning">3 low</span></div><strong class="metric-value tabular-nums"><span id="dashboardStock">18.4</span> <small>tons</small></strong><div class="metric-foot"><span>Across 2 raw-material warehouses</span><span class="metric-tag">Inventory</span></div></article>
      <article class="metric-card metric-orders"><div class="metric-top"><span class="metric-icon" aria-hidden="true">▣</span><span class="metric-label">Orders to dispatch <small>this week</small></span><span class="metric-trend neutral">On track</span></div><strong class="metric-value tabular-nums" id="dashboardDispatchCount">8 <small>orders</small></strong><div class="metric-foot"><span>2 scheduled for today</span><span class="metric-tag">View route plan</span></div></article>
    </div>
    <div class="dashboard-content-grid">
      <section class="admin-card performance-card">
        <div class="section-heading"><div><p class="eyebrow">PERFORMANCE</p><h3>Production & revenue</h3></div><select class="period-select" aria-label="Performance period"><option>This week</option><option>This month</option><option>This quarter</option></select></div>
        <div class="chart-legend"><span><i class="legend-revenue"></i> Revenue</span><span><i class="legend-production"></i> Production output</span></div>
        <div class="chart-wrap">
          <div class="chart-y-labels" aria-hidden="true"><span>50</span><span>40</span><span>30</span><span>20</span><span>10</span><span>0</span></div>
          <svg class="performance-chart" viewBox="0 0 720 220" role="img" aria-label="Sample weekly revenue and production trend, increasing through the week">
            <defs><linearGradient id="revenueFill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#43A047" stop-opacity=".2"/><stop offset="100%" stop-color="#43A047" stop-opacity="0"/></linearGradient></defs>
            <path class="chart-gridline" d="M0 15H720 M0 55H720 M0 95H720 M0 135H720 M0 175H720 M0 215H720"/>
            <path class="chart-area" d="M0 162 C55 155 66 137 120 144 S198 105 240 120 S320 99 360 109 S445 71 480 83 S560 54 600 69 S675 30 720 39 V215 H0 Z"/>
            <path class="chart-line revenue-line" d="M0 162 C55 155 66 137 120 144 S198 105 240 120 S320 99 360 109 S445 71 480 83 S560 54 600 69 S675 30 720 39"/>
            <path class="chart-line production-line" d="M0 181 C55 176 78 165 120 169 S198 151 240 158 S320 137 360 146 S445 120 480 130 S560 101 600 112 S675 82 720 90"/>
            <circle class="chart-point revenue-point" cx="720" cy="39" r="4"/><circle class="chart-point production-point" cx="720" cy="90" r="4"/>
          </svg>
          <div class="chart-x-labels" aria-hidden="true"><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span></div>
        </div>
      </section>
      <section class="admin-card activity-card">
        <div class="section-heading"><div><p class="eyebrow">TODAY</p><h3>Operations pulse</h3></div><span class="live-pill"><i></i> Current shift</span></div>
        <div class="pulse-list">
          <div class="pulse-item"><span class="pulse-icon pulse-green">↙</span><span><strong>Raw material received</strong><small>Maize · PO-1047 · 2 hours ago</small></span><b>12.0 t</b></div>
          <div class="pulse-item"><span class="pulse-icon pulse-teal">◉</span><span><strong>Milling batch in progress</strong><small>MB-023 · Line 01 · Started 09:20</small></span><b>65%</b></div>
          <div class="pulse-item"><span class="pulse-icon pulse-amber">✓</span><span><strong>Quality check passed</strong><small>Wheat flour · QC-089 · 10:42</small></span><b>Grade A</b></div>
          <div class="pulse-item"><span class="pulse-icon pulse-terra">▣</span><span><strong>Shipment ready</strong><small>North route · 2 customer orders</small><b>Today</b></div>
        </div>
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
    <div class="workspace-heading"><div><p class="eyebrow">SUPPLY CHAIN</p><h2>Raw material procurement</h2><p class="dashboard-subtitle">Manage sourcing, purchase orders, and incoming deliveries.</p></div><button class="button checkout compact-button" type="button" data-operation="newPurchaseOrder">+ New purchase order</button></div>
    <p class="demo-banner"><span class="demo-dot" aria-hidden="true"></span><strong>Workflow preview</strong><span>Sample operations data only; changes are held in this browser session.</span></p>
    <div class="module-kpis"><article><span>Open purchase orders</span><strong id="procurementOpenCount" class="tabular-nums">0</strong><small>Awaiting delivery or receipt</small></article><article><span>Incoming this week</span><strong class="tabular-nums"><span id="procurementIncomingWeight">20.0</span> <small>t</small></strong><small>Across <span id="procurementSupplierCount">2</span> suppliers</small></article><article><span>Supplier quality score</span><strong class="tabular-nums">96.8<small>%</small></strong><small class="positive-text">↑ 1.4% this quarter</small></article></div>
    <section class="admin-card">
      <div class="section-heading"><div><p class="eyebrow">MATERIAL INTAKE</p><h3>Purchase orders</h3></div><div class="table-tools"><input id="procurementSearch" class="table-search" type="search" placeholder="Search supplier or PO…" aria-label="Search purchase orders"><select id="procurementStatus" class="period-select" aria-label="Filter purchase orders"><option value="all">All statuses</option><option>Ordered</option><option>In transit</option><option>Received</option></select></div></div>
      <div class="table-wrap"><table class="data-table"><thead><tr><th>Purchase order</th><th>Supplier</th><th>Material</th><th>Quantity</th><th>Expected</th><th>Status</th><th>Action</th></tr></thead><tbody id="procurementRows"></tbody></table></div>
    </section>
    <section class="admin-card">
      <div class="section-heading"><div><p class="eyebrow">SUPPLIER NETWORK</p><h3>Approved suppliers</h3></div><span class="count-label">3 active partners</span></div>
      <div class="supplier-grid"><article class="supplier-card"><span class="supplier-avatar avatar-green">GF</span><span><strong>GreenFields Grain Co.</strong><small>Maize · Wheat · 98% quality score</small></span><b>Preferred</b></article><article class="supplier-card"><span class="supplier-avatar avatar-amber">SV</span><span><strong>Sun Valley Commodities</strong><small>Rice · Millet · 95% quality score</small></span><b>Approved</b></article><article class="supplier-card"><span class="supplier-avatar avatar-teal">HB</span><span><strong>HarvestBridge Farms</strong><small>Pulses · Oilseeds · 97% quality score</small></span><b>Approved</b></article></div>
    </section>
  </section>

  <section class="workspace-panel view-panel operations-view" id="viewProcessing" data-view-panel="processing" hidden>
    <div class="workspace-heading"><div><p class="eyebrow">MILL OPERATIONS</p><h2>Processing & milling</h2><p class="dashboard-subtitle">Track production batches, line utilization, and finished yield.</p></div><button class="button checkout compact-button" type="button" data-operation="newBatch">+ Start processing batch</button></div>
    <p class="demo-banner"><span class="demo-dot" aria-hidden="true"></span><strong>Workflow preview</strong><span>Sample operations data only; changes are held in this browser session.</span></p>
    <div class="module-kpis"><article><span>Active batches</span><strong id="processingActiveCount" class="tabular-nums">0</strong><small>Across 2 processing lines</small></article><article><span>Input processed today</span><strong class="tabular-nums">8.4 <small>t</small></strong><small>Target: 10.0 tons</small></article><article><span>Average recovery yield</span><strong class="tabular-nums">82.4<small>%</small></strong><small class="positive-text">↑ 2.1% vs. target</small></article></div>
    <div class="line-status-grid"><article class="line-status"><div class="line-title"><span class="line-icon">01</span><span><strong>Mill line 01</strong><small>Maize flour · Roller mill</small></span><span class="status-badge status-running">Running</span></div><div class="line-meter"><span style="width:76%"></span></div><div class="line-foot"><span>76% capacity</span><span>Output 2.8 t / shift</span></div></article><article class="line-status"><div class="line-title"><span class="line-icon teal-line">02</span><span><strong>Mill line 02</strong><small>Wheat flour · Stone mill</small></span><span class="status-badge status-ready">Ready</span></div><div class="line-meter teal-meter"><span style="width:0%"></span></div><div class="line-foot"><span>Idle · clean down complete</span><span>Scheduled 13:30</span></div></article></div>
    <section class="admin-card">
      <div class="section-heading"><div><p class="eyebrow">BATCH CONTROL</p><h3>Production batches</h3></div><span class="count-label">Batch stage advances are preview-only</span></div>
      <div class="table-wrap"><table class="data-table"><thead><tr><th>Batch ID</th><th>Raw material</th><th>Input</th><th>Line</th><th>Yield</th><th>Progress</th><th>Status</th><th>Action</th></tr></thead><tbody id="processingRows"></tbody></table></div>
    </section>
  </section>

  <section class="workspace-panel view-panel operations-view" id="viewQuality" data-view-panel="quality" hidden>
    <div class="workspace-heading"><div><p class="eyebrow">QUALITY ASSURANCE</p><h2>Quality control</h2><p class="dashboard-subtitle">Monitor incoming materials, in-process checks, and finished product results.</p></div><button class="button checkout compact-button" type="button" data-operation="newInspection">+ Record inspection</button></div>
    <p class="demo-banner"><span class="demo-dot" aria-hidden="true"></span><strong>Workflow preview</strong><span>Sample operations data only; changes are held in this browser session.</span></p>
    <div class="module-kpis"><article><span>Inspections today</span><strong id="qualityTodayCount" class="tabular-nums">0</strong><small>Across raw and finished goods</small></article><article><span>First-pass rate</span><strong class="tabular-nums">98.2<small>%</small></strong><small class="positive-text">↑ 0.6% this month</small></article><article><span>Awaiting review</span><strong id="qualityHoldCount" class="tabular-nums">0</strong><small class="warning-text">Material on quality hold</small></article></div>
    <div class="quality-guides"><article><span class="guide-icon moisture-icon">◌</span><span><strong>Moisture content</strong><small>Standard range: 10–14%</small></span><b>Target range</b></article><article><span class="guide-icon grade-icon">✳</span><span><strong>Grain quality grade</strong><small>Visual inspection & foreign matter</small></span><b>Grade A–C</b></article><article><span class="guide-icon safety-icon">✓</span><span><strong>Food safety checks</strong><small>Screening & traceability log</small></span><b>HACCP workflow</b></article></div>
    <section class="admin-card">
      <div class="section-heading"><div><p class="eyebrow">INSPECTION LOG</p><h3>Recent quality checks</h3></div><select id="qualityFilter" class="period-select" aria-label="Filter inspections"><option value="all">All results</option><option>Passed</option><option>On hold</option><option>Rejected</option></select></div>
      <div class="table-wrap"><table class="data-table"><thead><tr><th>Inspection</th><th>Batch / lot</th><th>Material / product</th><th>Moisture</th><th>Grade</th><th>Inspector</th><th>Result</th></tr></thead><tbody id="qualityRows"></tbody></table></div>
    </section>
  </section>

  <section class="workspace-panel view-panel operations-view" id="viewPackaging" data-view-panel="packaging" hidden>
    <div class="workspace-heading"><div><p class="eyebrow">FINISHED GOODS</p><h2>Packaging & labeling</h2><p class="dashboard-subtitle">Plan packaging runs and keep finished goods presentation consistent.</p></div><button class="button checkout compact-button" type="button" data-operation="newPackagingRun">+ Record packaging run</button></div>
    <p class="demo-banner"><span class="demo-dot" aria-hidden="true"></span><strong>Workflow preview</strong><span>Sample operations data only; changes are held in this browser session.</span></p>
    <div class="module-kpis"><article><span>Packages produced today</span><strong id="packagingTodayCount" class="tabular-nums">0</strong><small>Across 3 pack sizes</small></article><article><span>Finished goods ready</span><strong class="tabular-nums"><span id="packagingFinishedStock">14.2</span> <small>t</small></strong><small>Quality approved stock</small></article><article><span>Packaging material stock</span><strong class="tabular-nums">82<small>%</small></strong><small class="positive-text">Supply coverage · 18 days</small></article></div>
    <section class="admin-card">
      <div class="section-heading"><div><p class="eyebrow">PACK FORMATS</p><h3>Packaged product inventory</h3></div><span class="count-label">Updated this shift</span></div>
      <div class="table-wrap"><table class="data-table"><thead><tr><th>Product / SKU</th><th>Pack size</th><th>Packaging line</th><th>Available packs</th><th>Today’s output</th><th>Status</th></tr></thead><tbody id="packagingRows"></tbody></table></div>
    </section>
    <section class="admin-card">
      <div class="section-heading"><div><p class="eyebrow">SHIFT LOG</p><h3>Recent packaging runs</h3></div><span class="count-label">Traceable to batch</span></div>
      <div class="table-wrap"><table class="data-table"><thead><tr><th>Run ID</th><th>Finished product</th><th>Source batch</th><th>Pack format</th><th>Quantity</th><th>Operator</th><th>Status</th></tr></thead><tbody id="packagingRunRows"></tbody></table></div>
    </section>
  </section>

  <section class="workspace-panel view-panel operations-view" id="viewInventory" data-view-panel="inventory" hidden>
    <div class="workspace-heading"><div><p class="eyebrow">STOCK CONTROL</p><h2>Inventory & storage</h2><p class="dashboard-subtitle">A clear view of raw materials, work in progress, and finished stock.</p></div><button class="button secondary" type="button" data-operation="adjustStock">Adjust stock</button></div>
    <p class="demo-banner"><span class="demo-dot" aria-hidden="true"></span><strong>Workflow preview</strong><span>Sample operations data only; changes are held in this browser session.</span></p>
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
          <h2>Find a product</h2>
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
          <button class="text-button" id="clearCart" type="button">Clear cart</button>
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
        <div><p class="eyebrow">CHECKOUT</p><h2>Sale details</h2></div>
        <span class="invoice-label">New invoice</span>
      </div>

      <section class="checkout-section">
        <label for="customerSelect">Customer</label>
        <select id="customerSelect">
          <option value="1">Walk-in Customer</option>
          <option value="new" id="newCustomerOption">+ Add customer details</option>
        </select>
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
        <div><span>Subtotal</span><strong id="subtotal">0.00</strong></div>
        <div><span>Discount</span><strong id="discountAmount">− 0.00</strong></div>
        <div><span>Additional charges</span><strong id="chargesTotal">0.00</strong></div>
        <div class="grand-total"><span>Total due</span><strong id="totalAmount">0.00</strong></div>
        <div><span>Applied to sale</span><strong id="paidTotal">0.00</strong></div>
        <div><span>Balance due</span><strong id="balanceDue">0.00</strong></div>
        <div><span>Change</span><strong id="changeAmount">0.00</strong></div>
      </div>

      <button class="button checkout" id="checkout" type="button" disabled>
        Complete sale <span aria-hidden="true">→</span>
      </button>
      <button class="button secondary full-width" id="saveQuote" type="button" disabled>Save as quotation</button>
      <p class="checkout-hint">Cart is saved on this device. Quotations do not reserve stock; payment balances remain due until collected.</p>
    </aside>
  </section>

  <section class="workspace-panel view-panel" id="viewSales" data-view-panel="sales" hidden>
    <div class="workspace-heading">
      <div><p class="eyebrow">TRANSACTION REGISTER</p><h2>Sales & quotations</h2></div>
      <button class="button secondary" id="refreshSales" type="button">Refresh</button>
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
      <div class="section-heading"><div><p class="eyebrow">LAST-MILE LOGISTICS</p><h3>Distribution schedule</h3></div><span class="count-label">Sample route plan</span></div>
      <div class="table-wrap"><table class="data-table"><thead><tr><th>Dispatch</th><th>Customer</th><th>Route</th><th>Orders</th><th>Departure</th><th>Status</th><th>Action</th></tr></thead><tbody id="distributionRows"></tbody></table></div>
    </section>
  </section>

  <section class="workspace-panel view-panel" id="viewAdmin" data-view-panel="admin" hidden>
    <div class="workspace-heading">
      <div><p class="eyebrow">ADMINISTRATION</p><h2>Store setup & staff access</h2></div>
      <button class="button secondary" id="refreshAdmin" type="button">Refresh</button>
    </div>

    <div class="admin-grid">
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
            <label>Unit<input id="adminProductUnit" maxlength="50" value="KG" required></label>
            <label>Purchase price / unit<input id="adminProductPurchasePrice" type="number" min="0" step="0.01" value="0" required></label>
            <label>Sale price / unit<input id="adminProductPrice" type="number" min="0" step="0.01" value="0" required></label>
            <label>Batch number<input id="adminProductBatch" maxlength="50"></label>
            <label>Stock quantity<input id="adminProductStock" type="number" min="0" step="0.01" required></label>
          </div>
          <div class="form-actions"><button class="button checkout" type="submit">Save product</button><button class="button secondary" id="cancelProductEdit" type="button" hidden>Cancel edit</button></div>
        </form>
        <div id="productRows" class="admin-list"></div>
      </section>

      <section class="admin-card">
        <h3>Sales staff & permissions</h3>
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

      <section class="admin-card">
        <h3>Payment & bank accounts</h3>
        <form id="accountForm" class="stack-form">
          <label>Account name<input id="accountName" maxlength="120" required placeholder="e.g. Main bank account"></label>
          <label>Account type<select id="accountType"><option>Cash</option><option>Bank</option><option>Card</option><option>Mobile Money</option></select></label>
          <label>Account number / identifier<input id="accountNumber" maxlength="80"></label>
          <label>Opening balance<input id="accountOpening" type="number" step="0.01" value="0"></label>
          <button class="button checkout" type="submit">Add account</button>
        </form>
        <div id="accountRows" class="admin-list"></div>
      </section>

      <section class="admin-card">
        <h3>Receipt & thermal printer</h3>
        <form id="settingsForm" class="stack-form">
          <label>Receipt business name<input id="settingCompany" maxlength="150" required></label>
          <label>Phone<input id="settingPhone" maxlength="60"></label>
          <label>Address<input id="settingAddress" maxlength="250"></label>
          <label>Receipt footer<input id="settingFooter" maxlength="250"></label>
          <label>Paper width<select id="settingWidth"><option value="58">58 mm thermal paper</option><option value="80">80 mm thermal paper</option></select></label>
          <button class="button checkout" type="submit">Save receipt settings</button>
        </form>
        <p class="form-help">The browser opens its print dialog for each receipt. Select the installed thermal printer and matching paper size there; websites cannot silently select an OS printer.</p>
      </section>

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
          <div><small>Installation ID</small><strong id="licInstallUid">—</strong></div>
        </div>
        <form id="licenseActivateForm" class="form-grid">
          <label class="wide-field">
            <span data-i18n="license_key_label">License key</span>
            <input id="licenseKeyInput" maxlength="64" placeholder="UAP-PRO-XXXX-XXXX-XXXX" required>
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
    <div class="dialog-heading"><div><p class="eyebrow">OPERATIONS PREVIEW</p><h2 id="operationDialogTitle">New record</h2></div><button type="button" class="dialog-close" data-close-dialog aria-label="Close dialog">×</button></div>
    <p id="operationDialogDescription" class="form-help">This sample record is for interface preview only.</p>
    <div id="operationDialogFields" class="dialog-fields"></div>
    <div class="dialog-actions"><button type="button" class="button secondary" data-close-dialog>Cancel</button><button type="submit" class="button checkout compact-button" id="operationSubmitButton">Save preview</button></div>
  </form>
</dialog>

<div id="toast" class="toast" role="status" aria-live="polite"></div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
