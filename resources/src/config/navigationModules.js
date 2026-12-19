export const NAVIGATION_MODULES = [
  {
    id: 'dashboard',
    name: 'Dashboard',
    icon: 'layout-dashboard',
    description: 'Overview & KPIs',
    routePrefixes: ['/app/dashboard'],
    allowAll: true,
    requiredPermissions: [],
  },
  {
    id: 'sales',
    name: 'Sales & POS',
    icon: 'shopping-cart',
    description: 'POS, Sales, Quotes & Returns',
    routePrefixes: ['/app/sales', '/app/pos', '/app/sale_return', '/app/quotations', '/app/subscription_product', '/app/customer/display', '/app/customer-display', '/app/real-time-sales-counter'],
    requiredPermissions: [
      'Pos_view', 'Sales_view', 'Sales_add', 'Quotations_view', 'Quotations_add',
      'Sale_Returns_view', 'shipment', 'customer_display_screen_setup',
      'real_time_sales_counter', 'subscription_product',
    ],
  },
  {
    id: 'inventory',
    name: 'Products & Stock',
    icon: 'package',
    description: 'Products, Purchases & Stock Ops',
    routePrefixes: ['/app/products', '/app/purchases', '/app/purchase_return', '/app/adjustments', '/app/transfers', '/app/damages'],
    requiredPermissions: [
      'products_view', 'products_add', 'product_import', 'opening_stock_import',
      'barcode_view', 'count_stock', 'category', 'subcategory', 'brand', 'unit',
      'view_batches', 'batch_view', 'Purchases_view', 'Purchases_add',
      'Purchase_Returns_view', 'adjustment_view', 'adjustment_add',
      'transfer_view', 'transfer_add', 'damage_view',
    ],
  },
  {
    id: 'store',
    name: 'Online Store',
    icon: 'store',
    description: 'Storefront, Orders, CMS & Woo',
    routePrefixes: ['/app/Store', '/app/woocommerce'],
    requiredPermissions: [
      'Store_settings_view', 'Orders_view', 'Collections_view', 'Banners_view',
      'Subscribers_view', 'Messages_view', 'ecommerce_cms_manage', 'woocommerce_settings',
    ],
  },
  {
    id: 'people',
    name: 'People & Access',
    icon: 'users',
    description: 'Customers, Suppliers & Users',
    routePrefixes: ['/app/People', '/app/User_Management'],
    requiredPermissions: [
      'Customers_view', 'Customers_add', 'customers_import',
      'Suppliers_view', 'Suppliers_add', 'Suppliers_import',
      'users_view', 'permissions_view',
    ],
  },
  {
    id: 'accounting',
    name: 'Accounting',
    icon: 'calculator',
    description: 'Accounts, Ledger, Expense & Deposit',
    routePrefixes: ['/app/accounting', '/app/accounts', '/app/transfer_money', '/app/expenses', '/app/deposits'],
    requiredPermissions: [
      'accounting_dashboard', 'chart_of_accounts', 'journal_entries', 'accounting_tax_report',
      'account', 'transfer_money', 'expense_view', 'expense_add', 'deposit_view', 'deposit_add',
    ],
  },
  {
    id: 'hrm',
    name: 'HRM & Commission',
    icon: 'briefcase',
    description: 'Employees, Payroll & Commissions',
    routePrefixes: ['/app/hrm', '/app/commissions'],
    requiredPermissions: [
      'company', 'department', 'designation', 'office_shift', 'view_employee',
      'attendance', 'leave', 'holiday', 'payroll',
    ],
  },
  {
    id: 'operations',
    name: 'Services & Work',
    icon: 'wrench',
    description: 'Service Jobs, Assets, Projects & Tasks',
    routePrefixes: ['/app/service', '/app/assets', '/app/projects', '/app/contracts', '/app/tasks', '/app/bookings', '/app/knowledge_base', '/app/knowledge-base'],
    requiredPermissions: [
      'service_jobs', 'assets', 'projects', 'contracts', 'tasks', 'bookings', 'knowledge_base',
    ],
    allowIfNoExplicitGate: true,
  },
  {
    id: 'reports',
    name: 'Reports & AI',
    icon: 'bar-chart-3',
    description: 'Analytics, Stock & AI Reports',
    routePrefixes: ['/app/reports', '/app/ai-reports'],
    requiredPermissions: [
      'Reports_payments_Sales', 'Reports_payments_Purchases', 'Reports_payments_Sale_Returns',
      'Reports_payments_purchase_Return', 'Warehouse_report', 'Reports_profit', 'inventory_valuation',
      'expenses_report', 'deposits_report', 'Reports_purchase', 'Reports_quantity_alerts',
      'Reports_sales', 'product_sales_report', 'product_purchases_report', 'Reports_suppliers',
      'Top_Suppliers_Report', 'Reports_customers', 'Top_products', 'inactive_customers_report',
      'Top_customers', 'users_report', 'product_report', 'zeroSalesProducts', 'Dead_Stock_Report',
      'Stock_Aging_Report', 'Stock_Transfer_Report', 'discount_summary_report', 'Stock_Adjustment_Report',
      'tax_summary_report', 'draft_invoices_report', 'report_transactions', 'seller_report',
      'report_sales_by_category', 'report_sales_by_brand', 'report_error_logs', 'cash_register_report',
      'report_warranty', 'stock_report', 'negative_stock_report', 'customer_loyalty_points_report',
      'cash_flow_report', 'report_attendance_summary', 'return_ratio_report', 'service_jobs',
      'service_jobs_report', 'checklist_completion_report', 'customer_maintenance_history_report',
      'report_device_management', 'analytics_report', 'Stock_Inventory_Valuation',
      'internal_location_report', 'sales_3d_dashboard', 'expiry_report', 'Batch_Register_Report',
    ],
  },
  {
    id: 'settings',
    name: 'Settings',
    icon: 'settings',
    description: 'System, Warehouses & Tenant Setup',
    routePrefixes: ['/app/settings'],
    allowSuperAdmin: true,
    requiredPermissions: [
      'setting_system', 'quickbooks_settings', 'appearance_settings', 'translations_settings',
      'payment_methods', 'sms_settings', 'notification_template', 'mail_settings',
      'pos_settings', 'module_settings', 'update_settings', 'payment_gateway',
      'warehouse', 'warehouse_locations', 'currency', 'backup', 'system_health_view',
      'webhooks_view', 'login_device_management',
    ],
  },
];

export const ACTIVE_MODULE_STORAGE_KEY = 'techseba_active_nav_module';

export function hasModuleAccess(mod, permissions, currentUser) {
  if (!mod) return false;
  if (mod.allowAll) return true;
  if (mod.allowSuperAdmin && currentUser && currentUser.is_super_admin) return true;
  const perms = Array.isArray(permissions) ? permissions : [];
  if (mod.requiredPermissions && mod.requiredPermissions.length > 0) {
    if (mod.requiredPermissions.some((p) => perms.includes(p))) {
      return true;
    }
  }
  return Boolean(mod.allowIfNoExplicitGate && perms.length > 0);
}

export function getVisibleModules(permissions, currentUser) {
  return NAVIGATION_MODULES.filter((mod) => hasModuleAccess(mod, permissions, currentUser));
}

export function getStoredActiveModule() {
  try {
    const saved = localStorage.getItem(ACTIVE_MODULE_STORAGE_KEY);
    if (saved && NAVIGATION_MODULES.some((m) => m.id === saved)) {
      return saved;
    }
  } catch (e) {}
  return 'dashboard';
}

export function setStoredActiveModule(moduleId) {
  try {
    if (moduleId && NAVIGATION_MODULES.some((m) => m.id === moduleId)) {
      localStorage.setItem(ACTIVE_MODULE_STORAGE_KEY, moduleId);
    }
  } catch (e) {}
}

export function resolveModuleFromPath(path) {
  if (!path) return null;
  const normalized = String(path);
  for (const mod of NAVIGATION_MODULES) {
    if (mod.routePrefixes.some((prefix) => normalized.startsWith(prefix))) {
      return mod.id;
    }
  }
  return null;
}
