export const salesPosManual = {
  id: 'sales_pos',
  title: 'Sales & POS',
  icon: 'shopping-cart',
  description:
    'Operate fast retail POS billing, manage invoices, process sales returns, track shipments, create customer quotations, and manage bookings and staff commissions.',
  subMenus: [
    {
      id: 'pos_screen',
      title: 'POS Screen (Retail Billing)',
      menuDirection: 'Top Bar > POS Button (or Left Sidebar > Sales > POS)',
      route: '/app/pos',
      overview:
        'Fast barcode/touch billing screen for walk-in customers with instant stock deduction, discount/tax calculation, split payments, and thermal receipt printing.',
      steps: [
        'Click the POS button on the top bar to open the POS billing screen.',
        'Select the Warehouse and Customer (default Walk-in Customer or search by phone/name).',
        'Scan a product barcode or click products from Category/Brand filters to add them to the cart.',
        'Adjust quantity, apply discount/tax if needed, and click "Pay Now".',
        'Choose Payment Method (Cash/Card/bKash), enter received amount, and print the receipt.',
      ],
      examples: [
        {
          title: 'Example 1: Quick Cash Checkout for Walk-in Customer',
          scenario: 'A customer buys 2 items totaling 1,450 and pays 1,500 in cash.',
          input: 'Customer: Walk-in | Items: 2x Baby Lotion | Payment: Cash | Received: 1500.',
          result: 'Invoice is saved, 50 change is shown, stock is deducted from warehouse, and thermal receipt prints.',
        },
        {
          title: 'Example 2: Registered Customer Buying with Partial Due',
          scenario: 'A regular customer buys 5,000 worth of goods and pays 3,000 now, 2,000 due.',
          input: 'Customer: Rahim Traders | Total: 5000 | Paying Amount: 3000 | Method: bKash.',
          result: 'Sale status becomes Partial, 3,000 is added to Account, and 2,000 is recorded as customer due.',
        },
      ],
    },
    {
      id: 'sales_list',
      title: 'Sales List & Invoices',
      menuDirection: 'Left Sidebar > Sales > All Sales',
      route: '/app/sales/list',
      overview:
        'View all POS and back-office sales invoices, filter by payment/shipping status, record due payments, and print A4 or POS invoices.',
      steps: [
        'Open Left Sidebar > Sales > All Sales.',
        'Search by invoice reference (SL_xxxx) or filter by Date, Customer, Warehouse, or Payment Status.',
        'Click Actions on any sale row to View Details, Edit, Add Payment, Print Invoice, or Create Return.',
      ],
      examples: [
        {
          title: 'Example 1: Collecting Due Payment on an Existing Invoice',
          scenario: 'Rahim Traders comes back to pay the remaining 2,000 due on SL_1024.',
          input: 'Find SL_1024 > Actions > Create Payment > Amount: 2000 | Method: Cash > Submit.',
          result: 'SL_1024 status updates from Partial to Paid, and customer total due drops by 2,000.',
        },
        {
          title: 'Example 2: Downloading an A4 Invoice PDF for a Corporate Client',
          scenario: 'A corporate buyer requests a formal PDF copy of their invoice.',
          input: 'Locate the invoice in All Sales > Actions > Download PDF.',
          result: 'Generates a formatted A4 invoice PDF with company logo, items, tax, and payment summary.',
        },
      ],
    },
    {
      id: 'create_sale',
      title: 'Create Sale (Back-Office Invoice)',
      menuDirection: 'Left Sidebar > Sales > Create Sale',
      route: '/app/sales/store',
      overview:
        'Create wholesale or B2B sales orders with custom per-line pricing, order tax, shipping charges, and payment terms.',
      steps: [
        'Open Left Sidebar > Sales > Create Sale.',
        'Choose Date, Customer, and Warehouse.',
        'Search and add products, then adjust unit price, discount, or tax as needed.',
        'Set Sale Status (Completed/Pending/Ordered) and Payment Status, then click Submit.',
      ],
      examples: [
        {
          title: 'Example 1: Wholesale Order with Shipping Fee',
          scenario: 'A dealer orders 50 cartons with 5% order discount and 500 delivery fee.',
          input: 'Customer: Dhaka Distributors | Discount: 5% | Shipping: 500 | Status: Completed.',
          result: 'Invoice is created, stock decreases by 50 cartons, and total includes shipping minus 5% discount.',
        },
        {
          title: 'Example 2: Draft / Pending Quotation-to-Sale Order',
          scenario: 'A client confirms an order over phone and will pay upon delivery.',
          input: 'Status: Pending | Payment Status: Unpaid | Save.',
          result: 'Order is tracked in All Sales as Pending/Unpaid until delivery and payment are completed.',
        },
      ],
    },
    {
      id: 'sale_returns',
      title: 'Sale Returns',
      menuDirection: 'Left Sidebar > Sales > Sale Returns (or All Sales > Actions > Sell Return)',
      route: '/app/sale_return/list',
      overview:
        'Process customer product returns against an invoice, restock returned items automatically, and record refund payments.',
      steps: [
        'Open Left Sidebar > Sales > All Sales, click Actions on the invoice, and choose Sell Return.',
        'Enter the Return Quantity for the returned item(s) and reason/notes.',
        'Click Submit to create the return record and restock inventory.',
        'Record the refund payment from Sale Returns list if cash/bank refund is issued.',
      ],
      examples: [
        {
          title: 'Example 1: Returning 1 Defective Unit from an Invoice',
          scenario: 'A customer returns 1 out of 3 units bought on SL_1045.',
          input: 'Open SL_1045 > Sell Return > Qty: 1 > Submit.',
          result: '1 unit is added back to warehouse stock and a return credit of 1 unit is recorded.',
        },
        {
          title: 'Example 2: Issuing Cash Refund for Returned Item',
          scenario: 'You refund 800 cash to the customer for the returned unit.',
          input: 'Open Sale Returns > Actions > Create Payment > Amount: 800 | Method: Cash.',
          result: 'Return status becomes Paid and Cash account balance decreases by 800.',
        },
      ],
    },
    {
      id: 'shipments',
      title: 'Shipments Tracking',
      menuDirection: 'Left Sidebar > Sales > Shipments',
      route: '/app/sales/shipments',
      overview:
        'Track delivery status (Ordered, Packed, Shipped, Delivered, Cancelled) and courier tracking details for sales orders.',
      steps: [
        'Open Left Sidebar > Sales > Shipments.',
        'Click Edit on any shipment row to update Shipping Status, Delivered To, and Notes.',
        'Save changes to keep customers and staff updated on delivery progress.',
      ],
      examples: [
        {
          title: 'Example 1: Marking an Order as Shipped with Courier Info',
          scenario: 'An order is handed over to Steadfast/Pathao courier.',
          input: 'Edit Shipment > Status: Shipped | Details: "Steadfast Tracking #SF-88219".',
          result: 'Order shipment status updates to Shipped for easy tracking by support staff.',
        },
        {
          title: 'Example 2: Confirming Final Delivery',
          scenario: 'The courier confirms the customer received the parcel.',
          input: 'Edit Shipment > Status: Delivered | Delivered To: "Mr. Karim".',
          result: 'Shipment is marked Delivered in both Shipments and Sales List.',
        },
      ],
    },
    {
      id: 'quotations',
      title: 'Quotations',
      menuDirection: 'Left Sidebar > Quotations > All Quotations / Create Quotation',
      route: '/app/quotations/list',
      overview:
        'Prepare price estimates/quotations for prospective buyers without deducting stock, and convert approved quotations directly into Sales.',
      steps: [
        'Open Left Sidebar > Quotations > Create Quotation.',
        'Select Customer, Warehouse, and add quoted items with prices and validity notes.',
        'Send/Download the Quotation PDF for customer approval.',
        'Once approved, click Actions > Create Sale to convert it into a live invoice.',
      ],
      examples: [
        {
          title: 'Example 1: Sending a Corporate Price Quote',
          scenario: 'An office asks for a quote on 10 printers before issuing a PO.',
          input: 'Customer: ABC Corp | Product: 10x Laser Printer | Status: Sent.',
          result: 'Quotation QT_1005 PDF is generated without reducing warehouse stock.',
        },
        {
          title: 'Example 2: Converting Approved Quotation to Sale',
          scenario: 'ABC Corp approves QT_1005 and asks for delivery.',
          input: 'Open All Quotations > QT_1005 > Actions > Create Sale.',
          result: 'All items and customer details pre-fill into Create Sale; saving deducts stock and creates the invoice.',
        },
      ],
    },
    {
      id: 'bookings_commissions',
      title: 'Bookings & Sales Commissions',
      menuDirection: 'Left Sidebar > Bookings / Commissions',
      route: '/app/bookings/list',
      overview:
        'Schedule service/product bookings with customers and track sales agent/staff commissions automatically.',
      steps: [
        'Open Left Sidebar > Bookings to create or manage scheduled customer bookings.',
        'Open Left Sidebar > Commissions to configure commission rules or view earned commissions.',
        'Filter commissions by staff member or date range before payroll settlement.',
      ],
      examples: [
        {
          title: 'Example 1: Scheduling a Customer Product Demo Booking',
          scenario: 'A customer books a store visit for tomorrow at 3:00 PM.',
          input: 'Bookings > Create > Customer: Nadia | Date/Time: Tomorrow 15:00 | Status: Confirmed.',
          result: 'Booking appears on the team schedule for follow-up.',
        },
        {
          title: 'Example 2: Reviewing Monthly Salesman Commission',
          scenario: 'You want to see total commission earned by Salesman A this month.',
          input: 'Commissions > Filter by Staff: Salesman A | Month: December.',
          result: 'Displays qualifying sales and total commission payable.',
        },
      ],
    },
  ],
};
