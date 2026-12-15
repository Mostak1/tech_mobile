/**
 * Modular Customer User Manual Registry
 *
 * Add new Main Menus and Sub Menus here incrementally.
 * Each Sub Menu includes:
 * - id, title, menuDirection, route
 * - overview, steps[], examples[] (2 practical customer examples)
 */
export const USER_MANUAL_SECTIONS = [
  {
    id: 'expenses',
    title: 'Expenses',
    icon: 'dollar-sign',
    description:
      'Manage office and operational expenses, organize expense categories, deduct amounts automatically from selected Cash/Bank accounts, attach bill vouchers, and view profit-accurate expense reports.',
    subMenus: [
      {
        id: 'expense_category',
        title: 'Expense Category',
        menuDirection: 'Left Sidebar > Accounting / Expenses > Expense Category',
        route: '/app/expenses/category',
        overview:
          'Before recording any office or store expense, create categories so every expense is grouped properly in reports and Profit & Loss calculations.',
        steps: [
          'Open Left Sidebar > Expenses > Expense Category.',
          'Click the "Create" button to open the category popup modal.',
          'Enter the Category Name (e.g., Office Rent, Utility Bill) and optional Description.',
          'Click Submit to save. You can edit or delete categories anytime from the table actions.',
        ],
        examples: [
          {
            title: 'Example 1: Monthly Office Rent Category',
            scenario: 'You want to track monthly office and showroom rent separately from daily petty cash.',
            input: 'Name: "Office Rent" | Description: "Monthly rent for head office and main showroom"',
            result: 'Category "Office Rent" appears in the Create Expense dropdown and groups all rent entries in Expenses Report.',
          },
          {
            title: 'Example 2: Utility & Internet Bills Category',
            scenario: 'You want to track electricity, water, and broadband bills under one category.',
            input: 'Name: "Utilities & Internet" | Description: "Electricity, WASA, and office broadband bills"',
            result: 'All utility bills can be filtered together at month-end to compare monthly overhead costs.',
          },
        ],
      },
      {
        id: 'create_expense',
        title: 'Create Expense',
        menuDirection: 'Left Sidebar > Accounting / Expenses > Create Expense',
        route: '/app/expenses/store',
        overview:
          'Record any office or business expense. Selecting an Account automatically deducts the expense amount from that account balance and updates Profit & Loss.',
        steps: [
          'Open Left Sidebar > Expenses > Create Expense.',
          'Select the Date and Warehouse (branch/office location).',
          'Select Payment Method (e.g., Cash, Bank Transfer, bKash) and the Account (e.g., Main Cash).',
          'Choose the Expense Category, enter the Amount, and write clear Details.',
          'Click Submit. A unique reference number (EXP_xxxx) is generated automatically.',
        ],
        examples: [
          {
            title: 'Example 1: Paying Office Electricity Bill from Cash',
            scenario: 'Office electricity bill of 4,500 is paid in cash from the Main Cash account.',
            input: 'Date: 2026-12-15 | Warehouse: Main Office | Payment: Cash | Account: Main Cash | Category: Utilities & Internet | Amount: 4500 | Details: "December electricity bill DESCO"',
            result: 'Expense EXP_1001 is saved, Main Cash balance decreases by 4,500, and Profit & Loss deducts 4,500 from net profit.',
          },
          {
            title: 'Example 2: Paying Office Rent via Bank Transfer',
            scenario: 'Monthly office rent of 25,000 is transferred from City Bank account.',
            input: 'Date: 2026-12-01 | Warehouse: Main Office | Payment: Bank Transfer | Account: City Bank | Category: Office Rent | Amount: 25000 | Details: "December 2026 office rent"',
            result: 'City Bank balance decreases by 25,000 immediately and appears under Office Rent in the Expenses Report.',
          },
        ],
      },
      {
        id: 'expenses_list',
        title: 'Expenses List & Voucher Documents',
        menuDirection: 'Left Sidebar > Accounting / Expenses > Expenses List',
        route: '/app/expenses/list',
        overview:
          'View, search, filter, edit, or delete recorded expenses, and upload scanned receipts or PDF vouchers for audit records.',
        steps: [
          'Open Left Sidebar > Expenses > Expenses List.',
          'Use Search or Filter (Date, Reference, Warehouse, Category) to locate an expense.',
          'Click the Documents icon on a row to upload/download receipt images or PDFs.',
          'Editing or deleting an expense automatically adjusts the linked Account balance back.',
        ],
        examples: [
          {
            title: 'Example 1: Attaching a Scanned Utility Bill Receipt',
            scenario: 'After paying the electricity bill, you want to store the paid receipt copy with EXP_1001.',
            input: 'Open Expenses List > Click Documents on EXP_1001 > Upload "desco-dec-2026.pdf".',
            result: 'The PDF voucher is permanently attached to EXP_1001 and can be downloaded anytime by authorized staff.',
          },
          {
            title: 'Example 2: Correcting a Wrong Expense Amount',
            scenario: 'Stationery expense was entered as 1,500 instead of 1,200.',
            input: 'Click Edit on the expense row > Change Amount from 1500 to 1200 > Save.',
            result: 'The system refunds 1,500 to the Account and deducts 1,200, keeping the Account balance 100% accurate.',
          },
        ],
      },
      {
        id: 'expenses_report',
        title: 'Expenses Report',
        menuDirection: 'Left Sidebar > Reports > Expenses Report',
        route: '/app/reports/expenses_report',
        overview:
          'Analyze total expenses grouped by category, warehouse, and date range—even if you do not use double-entry Journal Entries or Balance Sheet.',
        steps: [
          'Open Left Sidebar > Reports > Expenses Report.',
          'Select the Date Range (e.g., This Month) and optional Warehouse filter.',
          'Review category-wise totals and export or print the report for management review.',
        ],
        examples: [
          {
            title: 'Example 1: Checking Monthly Office Overhead',
            scenario: 'At month-end, the owner wants to see total office expenses across all categories.',
            input: 'Date Range: 2026-12-01 to 2026-12-31 | Warehouse: All Warehouses.',
            result: 'Displays category-wise totals (Office Rent: 25,000, Utilities: 4,500, etc.) matching Profit & Loss.',
          },
          {
            title: 'Example 2: Branch-Specific Expense Audit',
            scenario: 'You want to check how much only Branch-2 spent this week.',
            input: 'Date Range: Last 7 Days | Warehouse: Branch-2.',
            result: 'Filters and sums only Branch-2 expenses so branch-level profitability is clear.',
          },
        ],
      },
    ],
  },
];
