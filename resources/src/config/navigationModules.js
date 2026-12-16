export const NAVIGATION_MODULES = [
  {
    id: 'dashboard',
    name: 'Dashboard',
    icon: 'layout-dashboard',
    description: 'Overview & KPIs',
    routePrefixes: ['/app/dashboard'],
  },
  {
    id: 'sales',
    name: 'Sales & POS',
    icon: 'shopping-cart',
    description: 'POS, Sales, Quotes & Returns',
    routePrefixes: ['/app/sales', '/app/pos', '/app/sale_return', '/app/quotations', '/app/subscription_product', '/app/customer/display'],
  },
  {
    id: 'inventory',
    name: 'Products & Stock',
    icon: 'package',
    description: 'Products, Purchases & Stock Ops',
    routePrefixes: ['/app/products', '/app/purchases', '/app/purchase_return', '/app/adjustments', '/app/transfers', '/app/damages'],
  },
  {
    id: 'store',
    name: 'Online Store',
    icon: 'store',
    description: 'Storefront, Orders, CMS & Woo',
    routePrefixes: ['/app/Store', '/app/woocommerce'],
  },
  {
    id: 'people',
    name: 'People & Access',
    icon: 'users',
    description: 'Customers, Suppliers & Users',
    routePrefixes: ['/app/People', '/app/User_Management'],
  },
  {
    id: 'accounting',
    name: 'Accounting',
    icon: 'calculator',
    description: 'Accounts, Ledger, Expense & Deposit',
    routePrefixes: ['/app/accounting', '/app/accounts', '/app/expenses', '/app/deposits'],
  },
  {
    id: 'hrm',
    name: 'HRM & Commission',
    icon: 'briefcase',
    description: 'Employees, Payroll & Commissions',
    routePrefixes: ['/app/hrm', '/app/commissions'],
  },
  {
    id: 'operations',
    name: 'Services & Work',
    icon: 'wrench',
    description: 'Service Jobs, Assets, Projects & Tasks',
    routePrefixes: ['/app/service', '/app/assets', '/app/projects', '/app/contracts', '/app/tasks', '/app/bookings', '/app/knowledge_base'],
  },
  {
    id: 'reports',
    name: 'Reports & AI',
    icon: 'bar-chart-3',
    description: 'Analytics, Stock & AI Reports',
    routePrefixes: ['/app/reports', '/app/ai-reports'],
  },
  {
    id: 'settings',
    name: 'Settings',
    icon: 'settings',
    description: 'System, Warehouses & Tenant Setup',
    routePrefixes: ['/app/settings'],
  },
];

export const ACTIVE_MODULE_STORAGE_KEY = 'techseba_active_nav_module';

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
