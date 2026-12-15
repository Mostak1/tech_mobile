export const purchasesManual = {
  id: 'purchases',
  title: 'Purchases',
  icon: 'truck',
  description:
    'Record supplier purchases, automatically increase warehouse stock and update average cost/FIFO, manage supplier due payments, and process purchase returns.',
  subMenus: [
    {
      id: 'create_purchase',
      title: 'Create Purchase',
      menuDirection: 'Left Sidebar > Purchases > Create Purchase',
      route: '/app/purchases/store',
      overview:
        'Record incoming stock from suppliers. Saving a Received purchase increases warehouse inventory and tracks supplier payable balances.',
      steps: [
        'Open Left Sidebar > Purchases > Create Purchase.',
        'Select Date, Supplier, and receiving Warehouse.',
        'Search and add purchased products, enter Unit Cost and Quantity.',
        'Set Purchase Status (Received / Pending / Ordered) and Payment Status, then click Submit.',
      ],
      examples: [
        {
          title: 'Example 1: Receiving 100 Units Paid by Bank Transfer',
          scenario: 'You receive 100 diaper packs at 650 each from Apex Supplier and pay 65,000 via bank.',
          input: 'Supplier: Apex | Warehouse: Main | Qty: 100 | Cost: 650 | Status: Received | Paid: 65000.',
          result: 'Warehouse stock increases by 100, Bank Account decreases by 65,000, and purchase is Paid.',
        },
        {
          title: 'Example 2: Credit Purchase (Pay Later)',
          scenario: 'Supplier delivers 40,000 of stock on 15-day credit.',
          input: 'Status: Received | Payment Status: Unpaid | Submit.',
          result: 'Stock is added immediately and 40,000 appears as Supplier Due.',
        },
      ],
    },
    {
      id: 'purchases_list',
      title: 'Purchases List & Supplier Payments',
      menuDirection: 'Left Sidebar > Purchases > All Purchases',
      route: '/app/purchases/list',
      overview:
        'Review all purchase orders, filter unpaid supplier bills, record partial/full payments, and download purchase PDFs.',
      steps: [
        'Open Left Sidebar > Purchases > All Purchases.',
        'Use filters (Supplier, Warehouse, Status, Payment Status) to find a purchase.',
        'Click Actions > Create Payment to pay off remaining supplier due from a selected Account.',
      ],
      examples: [
        {
          title: 'Example 1: Paying Off a Credit Purchase',
          scenario: 'After 15 days, you pay the 40,000 due to Apex Supplier.',
          input: 'Find PO_1012 > Actions > Create Payment > Amount: 40000 | Account: Main Bank.',
          result: 'PO_1012 becomes Paid and Main Bank balance decreases by 40,000.',
        },
        {
          title: 'Example 2: Auditing Last Month Purchases by Supplier',
          scenario: 'You want to check total purchases made from a specific distributor.',
          input: 'All Purchases > Filter > Select Supplier > Apply.',
          result: 'Lists all POs, grand totals, and paid/due amounts for that supplier.',
        },
      ],
    },
    {
      id: 'purchase_returns',
      title: 'Purchase Returns',
      menuDirection: 'Left Sidebar > Purchases > Purchase Returns',
      route: '/app/purchase_return/list',
      overview:
        'Return damaged or excess stock back to suppliers, automatically deducting warehouse stock and tracking supplier refund/credit.',
      steps: [
        'Open Left Sidebar > Purchases > All Purchases, click Actions on the PO, and select Purchase Return.',
        'Enter the Return Quantity and reason.',
        'Click Submit to deduct stock and create the return note.',
        'Record any cash/bank refund received from the supplier under Purchase Returns > Create Payment.',
      ],
      examples: [
        {
          title: 'Example 1: Returning 5 Expired Items to Supplier',
          scenario: '5 items from PO_1015 arrived near expiry and are sent back.',
          input: 'PO_1015 > Purchase Return > Qty: 5 > Submit.',
          result: '5 units are deducted from warehouse stock and supplier payable is reduced.',
        },
        {
          title: 'Example 2: Recording Supplier Cash Refund',
          scenario: 'Supplier refunds 3,250 to your Cash account for the returned goods.',
          input: 'Purchase Returns > Actions > Create Payment > Amount: 3250 | Account: Main Cash.',
          result: 'Main Cash balance increases by 3,250 and return status updates to Paid.',
        },
      ],
    },
  ],
};
