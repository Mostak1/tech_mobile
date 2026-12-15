export const serviceAssetsManual = {
  id: 'service_assets',
  title: 'Service, Maintenance & Assets',
  icon: 'tool',
  description:
    'Manage customer repair/service jobs, technician assignments, inspection checklists, maintenance history, and fixed business assets.',
  subMenus: [
    {
      id: 'service_jobs',
      title: 'Service Jobs & Repairs',
      menuDirection: 'Left Sidebar > Service > Service Jobs',
      route: '/app/service/jobs',
      overview:
        'Track repair, warranty, or maintenance jobs from intake to completion, assign technicians, and record service charges.',
      steps: [
        'Open Left Sidebar > Service > Service Jobs.',
        'Click Create to select Customer, Device/Item details, Issue Description, and Assigned Technician.',
        'Update job status (Pending, In Progress, Completed, Delivered) as work progresses.',
      ],
      examples: [
        {
          title: 'Example 1: Logging a Mobile Screen Repair Job',
          scenario: 'A customer drops off a phone for screen replacement.',
          input: 'Service Jobs > Create > Customer: Hasan | Item: "iPhone 13" | Issue: "Broken display" | Status: In Progress.',
          result: 'Job ticket is created with unique job number for tracking and customer updates.',
        },
        {
          title: 'Example 2: Completing and Delivering a Service Job',
          scenario: 'Technician finishes the repair and customer picks up the device.',
          input: 'Open Job > Update Status: Completed / Delivered > Save.',
          result: 'Job moves to Completed and is archived in customer maintenance history.',
        },
      ],
    },
    {
      id: 'service_checklists_reports',
      title: 'Checklists & Maintenance History Reports',
      menuDirection: 'Left Sidebar > Service > Reports / Checklists',
      route: '/app/reports/service_jobs',
      overview:
        'Standardize quality inspection checklists for technicians and review customer service/maintenance history reports.',
      steps: [
        'Open Left Sidebar > Service > Service Reports or Checklist Completion Report.',
        'Filter by Date, Customer, or Technician.',
        'Review checklist pass/fail items and total jobs completed.',
      ],
      examples: [
        {
          title: 'Example 1: Checking Customer Repeat Warranty History',
          scenario: 'A customer brings an item back and you want to check prior repairs.',
          input: 'Customer Maintenance History Report > Search Customer: Hasan.',
          result: 'Shows all past service jobs, dates, issues, and technicians for Hasan.',
        },
        {
          title: 'Example 2: Auditing Technician Quality Checklists',
          scenario: 'Supervisor verifies all pre-delivery checks were completed.',
          input: 'Checklist Completion Report > Select Date Range.',
          result: 'Displays completion percentage and pending checklist items per job.',
        },
      ],
    },
    {
      id: 'assets_management',
      title: 'Business Assets',
      menuDirection: 'Left Sidebar > Assets > All Assets',
      route: '/app/assets/list',
      overview:
        'Track fixed company assets (computers, POS printers, delivery vans, air conditioners) with purchase value, serial numbers, and status.',
      steps: [
        'Open Left Sidebar > Assets > All Assets.',
        'Click Create to add Asset Name, Tag/Serial Number, Purchase Date, Value, and Assigned Location/Warehouse.',
        'Update status (In Use, Under Repair, Retired) whenever an asset changes state.',
      ],
      examples: [
        {
          title: 'Example 1: Registering a New POS Thermal Printer',
          scenario: 'You bought a new 80mm thermal printer for Counter-2.',
          input: 'Assets > Create > Name: "Epson TM-T82" | Tag: AST-014 | Value: 14500 | Location: Counter-2.',
          result: 'Printer is tracked in the company asset register with full purchase value.',
        },
        {
          title: 'Example 2: Marking a Delivery Bike Under Maintenance',
          scenario: 'Delivery scooter goes to workshop for servicing.',
          input: 'Edit Asset > Change Status to "Under Maintenance" > Save.',
          result: 'Asset register reflects current operational status accurately.',
        },
      ],
    },
  ],
};
