(() => {
  const THEME_KEY = 'uap-pos-theme';
  const LANG_KEY = 'uap-pos-lang';

  const TRANSLATIONS = {
    en: {
      dir: 'ltr',
      theme_dark: 'Dark mode',
      theme_light: 'Normal mode',
      nav_overview: 'Overview',
      nav_procurement: 'Purchase',
      nav_processing: 'Processing',
      nav_quality: 'Quality control',
      nav_packaging: 'Packaging',
      nav_inventory: 'Inventory',
      nav_pos: 'Point of sale',
      nav_sales: 'Sales & distribution',
      nav_admin: 'Administration',
      nav_bank: 'Bank reconciliation',
      sign_in: 'Sign in',
      sign_out: 'Sign out',
      username: 'Username',
      password: 'Password',
      welcome_back: 'Welcome back',
      login_help: 'Sign in with your staff account to access the sales terminal.',
      setup_admin_title: 'Set up administrator',
      setup_admin_help: 'Create the first administrator account. This setup closes automatically after the first account is created.',
      create_admin: 'Create administrator',
      sales_terminal: 'Sales terminal',
      complete_sale: 'Complete sale',
      save_quote: 'Save as quotation',
      clear_cart: 'Clear cart',
      refresh: 'Refresh',
      back_to_pos: 'Back to POS',
      license_portal: 'License portal',
      license_title: 'Software license & plan',
      license_activate: 'Activate key',
      license_key_label: 'License key',
      portal_eyebrow: 'COMPANY LICENSE PORTAL',
      portal_heading: 'Installations & License Control',
      portal_overview: 'LICENSE REGISTRY',
      portal_all_installs: 'All installations & licenses',
      portal_setup_title: 'Set up company portal admin',
      portal_setup_help: 'Create the master company account used to activate, disable, and manage all installation licenses.',
      portal_create_admin: 'Create portal account',
      portal_login_title: 'Company portal sign in',
      portal_login_help: 'Manage Standard, Pro, and Enterprise licenses in PKR across all installations.',
      issue_license: 'Issue license',
      kpi_total_installs: 'Total installations',
      kpi_active_licenses: 'Active licenses',
      kpi_disabled_expired: 'Disabled / Expired',
      kpi_active_pkr: 'Active PKR value',
      installations: 'INSTALLATIONS',
      registered_sites: 'Registered sites',
      all_statuses: 'All statuses',
      status_active: 'Active',
      status_disabled: 'Disabled',
      status_expired: 'Expired',
      recent_events: 'Recent license activity',
      locked_title: 'Module locked on your current plan',
      locked_desc: 'Upgrade your license to unlock this module.',
      manage_license: 'Manage license',
      whatsapp_support: 'WhatsApp support',
      plan_standard: 'Standard',
      plan_pro: 'Pro',
      plan_enterprise: 'Enterprise',
      cycle_monthly: 'Monthly',
      cycle_yearly: 'Yearly',
      cart: 'Cart',
      subtotal: 'Subtotal',
      discount: 'Discount',
      total_due: 'Total due',
      balance_due: 'Balance due',
      change: 'Change',
      customer: 'Customer',
      find_product: 'Find a product',
      sale_details: 'Sale details',
    },
    ur: {
      dir: 'rtl',
      theme_dark: 'ڈارک موڈ',
      theme_light: 'نارمل موڈ',
      nav_overview: 'جائزہ',
      nav_procurement: 'خریداری',
      nav_processing: 'پروسیسنگ',
      nav_quality: 'کوالٹی کنٹرول',
      nav_packaging: 'پیکجنگ',
      nav_inventory: 'اسٹاک / انوینٹری',
      nav_pos: 'پوائنٹ آف سیل',
      nav_sales: 'سیلز اور تقسیم',
      nav_admin: 'انتظامیہ',
      nav_bank: 'بینک مطابقت',
      sign_in: 'لاگ ان کریں',
      sign_out: 'لاگ آؤٹ',
      username: 'یوزر نیم',
      password: 'پاس ورڈ',
      welcome_back: 'خوش آمدید',
      login_help: 'سیلز ٹرمینل استعمال کرنے کے لیے اپنے اسٹاف اکاؤنٹ سے لاگ ان کریں۔',
      setup_admin_title: 'ایڈمنسٹریٹر سیٹ اپ کریں',
      setup_admin_help: 'پہلا ایڈمن اکاؤنٹ بنائیں۔ اکاؤنٹ بننے کے بعد یہ سیٹ اپ خودکار طور پر بند ہو جائے گا۔',
      create_admin: 'ایڈمن بنائیں',
      sales_terminal: 'سیلز ٹرمینل',
      complete_sale: 'فروخت مکمل کریں',
      save_quote: 'کوٹیشن محفوظ کریں',
      clear_cart: 'کارٹ خالی کریں',
      refresh: 'ریفریش',
      back_to_pos: 'POS پر واپس جائیں',
      license_portal: 'لائسنس پورٹل',
      license_title: 'سافٹ ویئر لائسنس اور پلان',
      license_activate: 'لائسنس فعال کریں',
      license_key_label: 'لائسنس کی',
      portal_eyebrow: 'کمپنی لائسنس پورٹل',
      portal_heading: 'انسٹالیشنز اور لائسنس کنٹرول',
      portal_overview: 'لائسنس رجسٹری',
      portal_all_installs: 'تمام انسٹالیشنز اور لائسنس',
      portal_setup_title: 'کمپنی پورٹل ایڈمن بنائیں',
      portal_setup_help: 'تمام لائسنس فعال اور معطل کرنے کے لیے مرکزی اکاؤنٹ بنائیں۔',
      portal_create_admin: 'پورٹل اکاؤنٹ بنائیں',
      portal_login_title: 'کمپنی پورٹل لاگ ان',
      portal_login_help: 'تمام انسٹالیشنز کے لیے اسٹینڈرڈ، پرو اور انٹرپرائز لائسنس PKR میں مینج کریں۔',
      issue_license: 'نیا لائسنس جاری کریں',
      kpi_total_installs: 'کل انسٹالیشنز',
      kpi_active_licenses: 'فعال لائسنس',
      kpi_disabled_expired: 'معطل / ختم شدہ',
      kpi_active_pkr: 'فعال PKR مالیت',
      installations: 'انسٹالیشنز',
      registered_sites: 'رجسٹرڈ سائٹس',
      all_statuses: 'تمام حیثیتیں',
      status_active: 'فعال',
      status_disabled: 'معطل',
      status_expired: 'ختم شدہ',
      recent_events: 'حالیہ لائسنس سرگرمی',
      locked_title: 'یہ ماڈیول آپ کے موجودہ پلان میں بند ہے',
      locked_desc: 'یہ فیچر استعمال کرنے کے لیے اپنا لائسنس اپ گریڈ کریں۔',
      manage_license: 'لائسنس مینج کریں',
      whatsapp_support: 'واٹس ایپ سپورٹ',
      plan_standard: 'اسٹینڈرڈ',
      plan_pro: 'پرو',
      plan_enterprise: 'انٹرپرائز',
      cycle_monthly: 'ماہانہ',
      cycle_yearly: 'سالانہ',
      cart: 'کارٹ',
      subtotal: 'ذیلی کل',
      discount: 'رعایت',
      total_due: 'کل رقم',
      balance_due: 'بقایا رقم',
      change: 'واپسی رقم',
      customer: 'کسٹمر',
      find_product: 'پروڈکٹ تلاش کریں',
      sale_details: 'فروخت کی تفصیل',
    },
    sd: {
      dir: 'rtl',
      theme_dark: 'ڊارڪ موڊ',
      theme_light: 'عام موڊ',
      nav_overview: 'جائزو',
      nav_procurement: 'خريداري',
      nav_processing: 'پروسيسنگ',
      nav_quality: 'معيار جو ڪنٽرول',
      nav_packaging: 'پيڪنگ',
      nav_inventory: 'اسٽاڪ / انوينٽري',
      nav_pos: 'پوائنٽ آف سيل',
      nav_sales: 'وڪرو ۽ ورهاست',
      nav_admin: 'انتظاميه',
      nav_bank: 'بئنڪ مطابقت',
      sign_in: 'لاگ ان ڪريو',
      sign_out: 'لاگ آئوٽ',
      username: 'يوزر نالو',
      password: 'پاسورڊ',
      welcome_back: 'ڀلي ڪري آيا',
      login_help: 'سيلز ٽرمينل استعمال ڪرڻ لاءِ پنهنجي اسٽاف اڪائونٽ سان لاگ ان ڪريو.',
      setup_admin_title: 'ايڊمنسٽريٽر سيٽ اپ ڪريو',
      setup_admin_help: 'پهريون ايڊمن اڪائونٽ ٺاهيو. اڪائونٽ ٺهڻ بعد هي سيٽ اپ پاڻمرادو بند ٿي ويندو.',
      create_admin: 'ايڊمن ٺاهيو',
      sales_terminal: 'سيلز ٽرمينل',
      complete_sale: 'وڪرو مڪمل ڪريو',
      save_quote: 'ڪوٽيشن محفوظ ڪريو',
      clear_cart: 'ڪارٽ خالي ڪريو',
      refresh: 'ريفريش',
      back_to_pos: 'POS ڏانهن واپس',
      license_portal: 'لائسنس پورٽل',
      license_title: 'سافٽ ويئر لائسنس ۽ پلان',
      license_activate: 'لائسنس فعال ڪريو',
      license_key_label: 'لائسنس ڪي',
      portal_eyebrow: 'ڪمپني لائسنس پورٽل',
      portal_heading: 'انسٽاليشنز ۽ لائسنس ڪنٽرول',
      portal_overview: 'لائسنس رجسٽري',
      portal_all_installs: 'سڀ انسٽاليشنز ۽ لائسنس',
      portal_setup_title: 'ڪمپني پورٽل ايڊمن ٺاهيو',
      portal_setup_help: 'سڀني لائسنسن کي فعال يا بند ڪرڻ لاءِ مرڪزي اڪائونٽ ٺاهيو.',
      portal_create_admin: 'پورٽل اڪائونٽ ٺاهيو',
      portal_login_title: 'ڪمپني پورٽل لاگ ان',
      portal_login_help: 'اسٽينڊرڊ، پرو ۽ انٽرپرائز لائسنس PKR ۾ منظم ڪريو.',
      issue_license: 'نئون لائسنس جاري ڪريو',
      kpi_total_installs: 'ڪل انسٽاليشنز',
      kpi_active_licenses: 'فعال لائسنس',
      kpi_disabled_expired: 'بند / مدو پورو',
      kpi_active_pkr: 'فعال PKR قدر',
      installations: 'انسٽاليشنز',
      registered_sites: 'رجسٽرڊ سائيٽون',
      all_statuses: 'سڀ حالتون',
      status_active: 'فعال',
      status_disabled: 'بند',
      status_expired: 'مدو پورو',
      recent_events: 'تازي لائسنس سرگرمي',
      locked_title: 'هي ماڊيول توهان جي موجوده پلان ۾ بند آهي',
      locked_desc: 'هي سهولت استعمال ڪرڻ لاءِ لائسنس اپگريڊ ڪريو.',
      manage_license: 'لائسنس منظم ڪريو',
      whatsapp_support: 'واٽس ايپ سپورٽ',
      plan_standard: 'اسٽينڊرڊ',
      plan_pro: 'پرو',
      plan_enterprise: 'انٽرپرائز',
      cycle_monthly: 'مهيني وار',
      cycle_yearly: 'ساليانو',
      cart: 'ڪارٽ',
      subtotal: 'ذيلي ڪل',
      discount: 'رعايت',
      total_due: 'ڪل رقم',
      balance_due: 'باقي رقم',
      change: 'واپسي رقم',
      customer: 'گراهڪ',
      find_product: 'پراڊڪٽ ڳوليو',
      sale_details: 'وڪري جو تفصيل',
    },
  };

  function getTheme() {
    return localStorage.getItem(THEME_KEY) === 'dark' ? 'dark' : 'light';
  }

  function applyTheme(theme) {
    const mode = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', mode);
    localStorage.setItem(THEME_KEY, mode);
    const dict = TRANSLATIONS[getLang()] || TRANSLATIONS.en;
    document.querySelectorAll('.theme-toggle').forEach((btn) => {
      const icon = btn.querySelector('.theme-icon');
      const label = btn.querySelector('[data-i18n], .theme-label');
      if (icon) icon.textContent = mode === 'dark' ? '☀️' : '🌙';
      if (label) {
        label.textContent = mode === 'dark' ? dict.theme_light : dict.theme_dark;
      }
      btn.setAttribute('aria-pressed', mode === 'dark' ? 'true' : 'false');
    });
  }

  function getLang() {
    const saved = localStorage.getItem(LANG_KEY) || 'en';
    return TRANSLATIONS[saved] ? saved : 'en';
  }

  function t(key) {
    const lang = getLang();
    return (TRANSLATIONS[lang] && TRANSLATIONS[lang][key]) || TRANSLATIONS.en[key] || key;
  }

  function applyLang(lang) {
    const code = TRANSLATIONS[lang] ? lang : 'en';
    const dict = TRANSLATIONS[code];
    localStorage.setItem(LANG_KEY, code);
    document.documentElement.lang = code;
    document.documentElement.dir = dict.dir || 'ltr';

    document.querySelectorAll('.lang-select').forEach((sel) => {
      if (sel.value !== code) sel.value = code;
    });
    document.querySelectorAll('[data-i18n]').forEach((el) => {
      const key = el.getAttribute('data-i18n');
      if (key && dict[key]) {
        el.textContent = dict[key];
      }
    });
    // Re-sync theme button label in the new language
    applyTheme(getTheme());
    window.dispatchEvent(new CustomEvent('uap:lang-changed', { detail: { lang: code } }));
  }

  function init() {
    applyTheme(getTheme());
    applyLang(getLang());

    document.addEventListener('click', (event) => {
      const btn = event.target.closest('.theme-toggle');
      if (!btn) return;
      applyTheme(getTheme() === 'dark' ? 'light' : 'dark');
    });

    document.addEventListener('change', (event) => {
      const sel = event.target.closest('.lang-select');
      if (!sel) return;
      applyLang(sel.value);
    });
  }

  window.UAP_I18N = { t, getLang, applyLang, getTheme, applyTheme, translations: TRANSLATIONS };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
