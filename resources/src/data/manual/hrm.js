export const hrmManual = {
  id: 'hrm',
  title: 'HRM (Human Resource Management)',
  icon: 'users',
  description:
    'Manage companies, departments, designations, employees, office shifts, daily attendance, leave requests, holidays, and monthly payroll.',
  subMenus: [
    {
      id: 'hrm_org_setup',
      title: 'Company, Departments, Designations & Office Shifts',
      menuDirection: 'Left Sidebar > HRM > Company / Departments / Designations / Office Shifts',
      route: '/app/hrm/company',
      overview:
        'Set up your organizational structure and working shift schedules before onboarding employees.',
      steps: [
        'Open Left Sidebar > HRM > Company to register your company/branch details.',
        'Create Departments (e.g., Sales, Accounts, Warehouse) and Designations (e.g., Cashier, Manager).',
        'Open Office Shifts to define shift start/end times (e.g., Morning Shift 9:00 AM - 6:00 PM).',
      ],
      examples: [
        {
          title: 'Example 1: Setting Up a Retail Store Shift',
          scenario: 'Showroom staff work from 10:00 AM to 8:00 PM.',
          input: 'Office Shifts > Create > Name: "Showroom Shift" | In: 10:00 | Out: 20:00.',
          result: 'Employees assigned to Showroom Shift are tracked against 10:00 AM clock-in.',
        },
        {
          title: 'Example 2: Creating Sales & Accounts Departments',
          scenario: 'You want to group employees by department for payroll.',
          input: 'Departments > Create: "Sales" and "Accounts".',
          result: 'Departments appear in employee profiles and attendance filters.',
        },
      ],
    },
    {
      id: 'hrm_employees',
      title: 'Employees Management',
      menuDirection: 'Left Sidebar > HRM > Employees',
      route: '/app/hrm/employees',
      overview:
        'Maintain complete employee profiles including contact info, department, designation, shift, joining date, and base salary.',
      steps: [
        'Open Left Sidebar > HRM > Employees.',
        'Click Create to add employee Name, Email, Phone, Company, Department, Designation, and Office Shift.',
        'Set Hourly/Monthly salary details and Save.',
      ],
      examples: [
        {
          title: 'Example 1: Onboarding a New Cashier',
          scenario: 'Hiring a new cashier for Branch-1.',
          input: 'Employees > Create > Name: "Karim" | Dept: Sales | Designation: Cashier | Shift: Showroom Shift.',
          result: 'Karim is added to the active employee roster for attendance and payroll.',
        },
        {
          title: 'Example 2: Updating Employee Designation After Promotion',
          scenario: 'Karim is promoted from Cashier to Store Supervisor.',
          input: 'Employees > Edit Karim > Change Designation to "Supervisor" > Save.',
          result: 'Profile and payroll records reflect the updated role.',
        },
      ],
    },
    {
      id: 'hrm_attendance_leave',
      title: 'Attendance, Leaves & Holidays',
      menuDirection: 'Left Sidebar > HRM > Attendance / Leaves / Holidays',
      route: '/app/hrm/attendance',
      overview:
        'Record daily employee clock-in/clock-out times, manage sick/casual leave approvals, and mark official company holidays.',
      steps: [
        'Open Left Sidebar > HRM > Attendance to log or review daily check-in and check-out times.',
        'Open Leaves to submit or approve/reject employee leave requests by Leave Type.',
        'Open Holidays to mark public/company holidays so they are excluded from absence deductions.',
      ],
      examples: [
        {
          title: 'Example 1: Recording Daily Staff Attendance',
          scenario: 'Logging morning check-in for showroom staff.',
          input: 'Attendance > Create > Employee: Karim | Date: Today | Clock In: 09:58 | Clock Out: 20:05.',
          result: 'Attendance is logged as Present with worked hours calculated automatically.',
        },
        {
          title: 'Example 2: Approving a 2-Day Casual Leave',
          scenario: 'An employee requests 2 days of casual leave.',
          input: 'Leaves > Select Request > Change Status to Approved > Save.',
          result: 'Leave days are marked Approved on the attendance calendar.',
        },
      ],
    },
    {
      id: 'hrm_payroll',
      title: 'Payroll Processing',
      menuDirection: 'Left Sidebar > HRM > Payroll',
      route: '/app/hrm/payroll',
      overview:
        'Generate monthly salary payments for employees, select the paying Cash/Bank Account, and keep salary records organized.',
      steps: [
        'Open Left Sidebar > HRM > Payroll.',
        'Click Create, choose the Employee, Month/Date, Amount, Payment Method, and Account.',
        'Click Submit to record salary payment and deduct from the selected Account.',
      ],
      examples: [
        {
          title: 'Example 1: Paying Monthly Salary via Bank Account',
          scenario: 'Paying December salary of 18,000 to Karim from City Bank.',
          input: 'Payroll > Create > Employee: Karim | Amount: 18000 | Account: City Bank | Method: Bank Transfer.',
          result: 'Salary slip is recorded and City Bank balance decreases by 18,000.',
        },
        {
          title: 'Example 2: Auditing Monthly Payroll Total',
          scenario: 'Checking total staff salary paid in December.',
          input: 'Payroll > Filter by Date Range: Dec 1 - Dec 31.',
          result: 'Lists all salary disbursements and total payroll cost for the month.',
        },
      ],
    },
  ],
};
