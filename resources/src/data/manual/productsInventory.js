export const productsInventoryManual = {
  id: 'products_inventory',
  title: 'Products & Inventory',
  icon: 'package',
  description:
    'Manage single and variant products, bulk imports, opening stock, barcode labels, stock counts, categories/brands/units, adjustments, transfers, and damages.',
  subMenus: [
    {
      id: 'create_product',
      title: 'Create Product (Single / Variant)',
      menuDirection: 'Left Sidebar > Products > Create Product',
      route: '/app/products/store',
      overview:
        'Add new items with SKU/barcode, cost & selling price, tax, stock alert threshold, product images, and optional variants (Size/Color).',
      steps: [
        'Open Left Sidebar > Products > Create Product.',
        'Enter Product Name, Code/SKU, Category, Brand, and Unit.',
        'Choose Product Type (Standard, Variable for Size/Color variants, or Combo).',
        'Set Cost Price, Retail Price, Stock Alert quantity, and upload Product Images.',
        'Click Submit to save. The product is immediately available in POS and E-commerce.',
      ],
      examples: [
        {
          title: 'Example 1: Adding a Standard Baby Diaper Pack',
          scenario: 'You want to sell a single SKU diaper pack in POS and online store.',
          input: 'Name: "Organic Diaper Pack (M)" | SKU: DP-M-01 | Cost: 650 | Price: 850 | Alert: 10.',
          result: 'Product is saved and triggers low-stock alerts whenever quantity drops to 10 or below.',
        },
        {
          title: 'Example 2: Adding a Variable Product with Sizes',
          scenario: 'A baby romper comes in Small, Medium, and Large sizes.',
          input: 'Type: Variable | Variants: S (Price 500), M (Price 550), L (Price 600).',
          result: 'Each size gets its own SKU and stock count under one parent product.',
        },
      ],
    },
    {
      id: 'products_list',
      title: 'Products List & Stock Overview',
      menuDirection: 'Left Sidebar > Products > Products List',
      route: '/app/products/list',
      overview:
        'Search, filter, edit, or delete products, view warehouse-wise stock quantities, and manage online store visibility.',
      steps: [
        'Open Left Sidebar > Products > Products List.',
        'Filter by Category, Brand, or search by Name/SKU.',
        'Click View to inspect warehouse stock, or Edit to update prices, images, or descriptions.',
      ],
      examples: [
        {
          title: 'Example 1: Updating Selling Price After Supplier Increase',
          scenario: 'Wholesale cost increased, so you raise retail price from 850 to 900.',
          input: 'Find product > Click Edit > Change Price to 900 > Save.',
          result: 'POS and Online Store immediately show the updated price 900.',
        },
        {
          title: 'Example 2: Checking Multi-Branch Stock Levels',
          scenario: 'You want to see how many units remain in Main Store vs Branch-2.',
          input: 'Click View on the product row > Check Warehouse Stock breakdown.',
          result: 'Shows exact available quantity per warehouse.',
        },
      ],
    },
    {
      id: 'import_opening_stock',
      title: 'Import Products & Opening Stock',
      menuDirection: 'Left Sidebar > Products > Import Products / Opening Stock Import',
      route: '/app/products/import',
      overview:
        'Bulk upload hundreds of products or initial warehouse stock balances using CSV/Excel templates.',
      steps: [
        'Open Left Sidebar > Products > Import Products (or Opening Stock Import).',
        'Download the sample CSV/Excel template first so column headers match.',
        'Fill in your product rows or opening quantities and upload the file.',
        'Click Submit to import all valid rows in one batch.',
      ],
      examples: [
        {
          title: 'Example 1: Onboarding 200 New Products via CSV',
          scenario: 'Setting up a new store catalog from an Excel sheet.',
          input: 'Download sample CSV > Fill 200 SKUs > Upload in Import Products > Submit.',
          result: 'All 200 products are created in seconds without manual entry.',
        },
        {
          title: 'Example 2: Setting Initial Stock After Inventory Count',
          scenario: 'Products exist in system and you want to set initial shelf stock.',
          input: 'Open Opening Stock Import > Select Warehouse > Upload SKU & Qty sheet.',
          result: 'Warehouse stock quantities are initialized accurately.',
        },
      ],
    },
    {
      id: 'barcode_count_stock',
      title: 'Print Barcode & Count Stock',
      menuDirection: 'Left Sidebar > Products > Print Barcode / Count Stock',
      route: '/app/products/barcode',
      overview:
        'Generate printable barcode stickers for shelf/product labeling and perform physical stock counts.',
      steps: [
        'Open Left Sidebar > Products > Print Barcode.',
        'Select Warehouse, search products, and set how many sticker copies to print.',
        'Choose paper/label size and click Print.',
        'For physical audits, use Count Stock to record counted quantities per warehouse.',
      ],
      examples: [
        {
          title: 'Example 1: Printing 50 Barcode Labels for New Arrival',
          scenario: '50 shirts arrived without manufacturer barcodes.',
          input: 'Print Barcode > Select Shirt SKU > Quantity: 50 > Paper Size: 30mm x 20mm > Print.',
          result: 'Prints 50 scannable barcode stickers ready to stick on packaging.',
        },
        {
          title: 'Example 2: Monthly Shelf Stock Audit',
          scenario: 'Staff counts physical items in Main Warehouse.',
          input: 'Count Stock > Warehouse: Main > Submit physical count sheet.',
          result: 'Generates stock count report comparing physical vs system stock.',
        },
      ],
    },
    {
      id: 'catalog_setup',
      title: 'Categories, Brands & Units',
      menuDirection: 'Left Sidebar > Products > Category / Brand / Unit',
      route: '/app/products/Categories',
      overview:
        'Define product categories, subcategories, brands, and measurement units (pcs, kg, box, liter) used across POS and Storefront.',
      steps: [
        'Open Left Sidebar > Products > Category (or Brand / Unit).',
        'Click Create to open the popup modal, enter Name/Code, and Save.',
        'For Units, you can define base units and conversion operators (e.g., 1 Box = 12 Pcs).',
      ],
      examples: [
        {
          title: 'Example 1: Creating Box-to-Piece Unit Conversion',
          scenario: 'You buy in Boxes (12 pcs) and sell in single Pieces.',
          input: 'Unit Name: "Box" | Base Unit: "Piece" | Operator: "*" | Value: 12.',
          result: 'Purchasing 1 Box automatically adds 12 Pieces to sellable stock.',
        },
        {
          title: 'Example 2: Adding a New Brand for Storefront Filter',
          scenario: 'You start carrying "Philips Avent" baby products.',
          input: 'Brands > Create > Name: "Philips Avent" > Upload Logo > Save.',
          result: 'Brand becomes selectable on products and appears on the Online Store.',
        },
      ],
    },
    {
      id: 'adjustments_transfers_damages',
      title: 'Stock Adjustments, Transfers & Damages',
      menuDirection: 'Left Sidebar > Adjustments / Transfers / Damages',
      route: '/app/adjustments/list',
      overview:
        'Manually add or subtract stock during audits (Adjustments), move stock between branches (Transfers), and write off broken/expired items (Damages).',
      steps: [
        'To fix stock discrepancies: Open Adjustments > Create > Select Warehouse, Product, Type (Addition/Subtraction), and Quantity.',
        'To move stock between branches: Open Transfers > Create > Select From Warehouse, To Warehouse, and Products.',
        'To record spoiled/broken goods: Open Damages > Create > Select Warehouse, Product, Quantity, and Reason.',
      ],
      examples: [
        {
          title: 'Example 1: Transferring 20 Units from Main Warehouse to Branch-2',
          scenario: 'Branch-2 ran out of a fast-moving item available in Main Warehouse.',
          input: 'Transfers > Create > From: Main > To: Branch-2 > Qty: 20 > Status: Completed.',
          result: 'Main Warehouse decreases by 20 and Branch-2 increases by 20 automatically.',
        },
        {
          title: 'Example 2: Recording 3 Damaged Bottles',
          scenario: '3 glass feeding bottles broke in storage.',
          input: 'Damages > Create > Warehouse: Main > Qty: 3 > Note: "Broken in transit".',
          result: '3 units are deducted from sellable stock and logged in Damage history.',
        },
      ],
    },
  ],
};
