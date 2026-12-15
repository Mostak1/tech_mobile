export const accountingPeopleSettingsManual = {
  id: 'accounting_people_settings',
  title: 'Accounts, People, Users, Settings & Reports',
  icon: 'sliders',
  description:
    'Manage Cash/Bank accounts & deposits, Customers & Suppliers, Staff Users & Roles, System/POS Settings, and Business Profit & Stock Reports.',
  subMenus: [
    {
      id: 'accounts_deposits',
      title: 'Accounts, Deposits & Money Transfers',
      menuDirection: 'Left Sidebar > Accounting > Accounts / Deposits / Transfer Money',
      route: '/app/accounting/accounts',
      overview:
        'Maintain Cash, Bank, and Mobile Banking accounts, record incoming capital deposits, and transfer funds between accounts.',
      steps: [
        'Open Left Sidebar > Accounting > Accounts to create Cash/Bank accounts with initial balances.',
        'Use Deposits to record extra cash injections or non-sale income into an account.',
        'Use Transfer Money to move funds from one account to another (e.g., Cash Counter to Bank).',
      ],
      examples: [
        {
          title: 'Example 1: Depositing Daily Cash Register to Bank',
          scenario: 'At day-end, you transfer 50,000 from Main Cash to City Bank.',
          input: 'Transfer Money > From: Main Cash > To: City Bank > Amount: 50000.',
          result: 'Main Cash decreases by 50,000 and City Bank increases by 50,000.',
        },
        {
          title: 'Example 2: Adding Owner Capital Deposit',
          scenario: 'Owner injects 100,000 starting capital into Main Cash.',
          input: 'Deposits > Create > Account: Main Cash | Amount: 100000 | Category: Capital.',
          result: 'Main Cash balance increases by 100,000.',
        },
      ],
    },
    {
      id: 'people_customers_suppliers',
      title: 'Customers, Customer Ledger & Suppliers',
      menuDirection: 'Left Sidebar > People > Customers / Suppliers',
      route: '/app/People/Customers',
      overview:
        'Manage customer and supplier profiles, track total due/return balances, and view or download full Customer Ledger statements.',
      steps: [
        'Open Left Sidebar > People > Customers (or Suppliers) to add or edit contacts.',
        'Click Actions > Customer Ledger on any customer to view all invoices, payments, and running balance.',
        'Note: Data-table PDF/Excel exports on Contacts and Sales are restricted to Admin/Owner accounts for data security.',
      ],
      examples: [
        {
          title: 'Example 1: Checking a Customer Due Statement',
          scenario: 'A wholesale buyer asks for their complete invoice & payment history.',
          input: 'Customers > Find Buyer > Actions > Customer Ledger > Download PDF.',
          result: 'Generates a complete chronological statement showing invoices, payments, and net balance.',
        },
        {
          title: 'Example 2: Bulk Importing Suppliers from Excel',
          scenario: 'Adding 30 new vendors during store setup.',
          input: 'People > Import Suppliers > Download Sample > Upload CSV > Submit.',
          result: 'All 30 suppliers are added cleanly into the system.',
        },
      ],
    },
    {
      id: 'users_roles_permissions',
      title: 'Users & Role Permissions',
      menuDirection: 'Left Sidebar > User Management > Users / Permissions',
      route: '/app/UserManagement/Users',
      overview:
        'Create staff login accounts and assign predefined or custom roles (Salesman, Cashier, Manager, Ecommerce Manager) to control exact module access.',
      steps: [
        'Open Left Sidebar > User Management > Roles & Permissions to review or customize role permissions.',
        'Open Users > Create to add staff Name, Email, Password, Role, and Assigned Warehouse(s).',
        'Toggle "View All Records" if the user should see other staff members records.',
      ],
      examples: [
        {
          title: 'Example 1: Creating a Salesman Account',
          scenario: 'A showroom salesman needs POS & Product access without deleting sales.',
          input: 'Users > Create > Role: Salesman | Warehouse: Main Showroom > Save.',
          result: 'Staff can bill in POS and manage products, while Sales/E-commerce deletion stays blocked.',
        },
        {
          title: 'Example 2: Creating an E-commerce-Only Staff Account',
          scenario: 'An online manager only handles website orders, products, and CMS.',
          input: 'Users > Create > Role: Ecommerce Manager > Save.',
          result: 'User sees Storefront, Orders, CMS, and Products without POS billing or Accounting access.',
        },
      ],
    },
    {
      id: 'system_pos_settings',
      title: 'System Settings, POS Settings & Warehouses',
      menuDirection: 'Left Sidebar > Settings > System Settings / POS Settings / Warehouses',
      route: '/app/settings/System_settings',
      overview:
        'Configure business name, logo, default currency, timezone, invoice receipt layout, warehouses/branches, and payment methods.',
      steps: [
        'Open Left Sidebar > Settings > System Settings to update Company Name, Logo, Currency, and Date Format.',
        'Open POS Settings to toggle thermal receipt options (Show Phone, Address, Barcode, Customer, Tax).',
        'Open Warehouses to add branches or storage locations.',
      ],
      examples: [
        {
          title: 'Example 1: Customizing Thermal Receipt Footer',
          scenario: 'You want your return policy printed at the bottom of every POS receipt.',
          input: 'POS Settings > Note to Customer: "Exchange within 7 days with receipt" > Save.',
          result: 'Every POS receipt prints the custom return note at the bottom.',
        },
        {
          title: 'Example 2: Adding a Second Branch Warehouse',
          scenario: 'Opening a new retail branch in Uttara.',
          input: 'Settings > Warehouses > Create > Name: "Uttara Branch" | Phone & Address > Save.',
          result: 'Uttara Branch becomes available for stock transfers, POS billing, and user assignment.',
        },
      ],
    },
    {
      id: 'key_reports',
      title: 'Profit & Loss, Stock & Sales Reports',
      menuDirection: 'Left Sidebar > Reports > Profit & Loss / Stock Report / Sales Report',
      route: '/app/reports/profit_and_loss',
      overview:
        'Monitor real-time business health including FIFO & Average-Cost Profit & Loss, Stock Valuation, Low-Stock Alerts, Cash Flow, and Batch Expiry reports.',
      steps: [
        'Open Left Sidebar > Reports > Profit and Loss.',
        'Select Date Range and Warehouse to compare Sales, COGS, Expenses, and Net Profit.',
        'Use Stock Report, Product Sales Report, and Cash Flow Report for deeper operational audits.',
      ],
      examples: [
        {
          title: 'Example 1: Checking Monthly Net Profit',
          scenario: 'Reviewing true profit after subtracting Cost of Goods Sold and Office Expenses.',
          input: 'Profit and Loss > Date Range: Dec 1 - Dec 31 > All Warehouses.',
          result: 'Displays Total Sales, COGS, Total Expenses, and Net Profit (FIFO & Average Cost).',
        },
        {
          title: 'Example 2: Identifying Dead Stock & Low Stock Items',
          scenario: 'Planning next week supplier reorder.',
          input: 'Reports > Quantity Alerts / Dead Stock Report.',
          result: 'Highlights items below alert threshold for immediate restocking and slow-moving items for discounts.',
        },
      ],
    },
  ],
};
