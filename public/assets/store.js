/**
 * LedgerFlow — Central Frontend State & Demo Data Store (localStorage backed)
 * Allows all 7 Part A HTML modules + Landing Page to share live interactive state
 * with zero backend or database required.
 */
(function (global) {
  const STORAGE_KEY = 'ledgerflow_demo_v1';

  const DEFAULT_STATE = {
    activeRole: 'Partner / Owner',
    activeUserName: 'Sarah Jenkins',
    users: [
      {
        id: 'u-1',
        name: 'Sarah Jenkins',
        email: 'sarah@hartwellaccountants.co.uk',
        role: 'Partner / Owner',
        status: 'Active',
        initials: 'SJ',
        hourlyRate: 140,
        lastActive: 'Just now'
      },
      {
        id: 'u-2',
        name: 'Elena Vance',
        email: 'elena@hartwellaccountants.co.uk',
        role: 'Manager',
        status: 'Active',
        initials: 'EV',
        hourlyRate: 95,
        lastActive: '12 mins ago'
      },
      {
        id: 'u-3',
        name: 'Priya Patel',
        email: 'priya@hartwellaccountants.co.uk',
        role: 'Accountant',
        status: 'Active',
        initials: 'PP',
        hourlyRate: 60,
        lastActive: '25 mins ago'
      },
      {
        id: 'u-4',
        name: 'Ravi Sharma',
        email: 'ravi@hartwellaccountants.co.uk',
        role: 'Accountant',
        status: 'Active',
        initials: 'RS',
        hourlyRate: 60,
        lastActive: '1 hr ago'
      },
      {
        id: 'u-5',
        name: 'Liam Thorne',
        email: 'liam@hartwellaccountants.co.uk',
        role: 'Junior Accountant',
        status: 'Active',
        initials: 'LT',
        hourlyRate: 40,
        lastActive: '18 mins ago'
      },
      {
        id: 'u-6',
        name: 'Arun Kumar',
        email: 'arun@hartwellaccountants.co.uk',
        role: 'Bookkeeper',
        status: 'Active',
        initials: 'AK',
        hourlyRate: 35,
        lastActive: '2 hrs ago'
      },
      {
        id: 'u-7',
        name: 'Oliver Reed (Sunrise Bakery)',
        email: 'oliver@sunrisebakery.co.uk',
        role: 'Client',
        status: 'Portal Active',
        initials: 'OR',
        hourlyRate: 0,
        lastActive: 'Yesterday'
      }
    ],

    rolePermissions: {
      'Partner / Owner': {
        viewDashboard: true,
        editClients: true,
        deleteClients: true,
        approveHighValue: true,
        cancelInvoices: true,
        approveAML: true,
        manageUsers: true,
        clientPortalOnly: false
      },
      'Manager': {
        viewDashboard: true,
        editClients: true,
        deleteClients: false,
        approveHighValue: true,
        cancelInvoices: true,
        approveAML: true,
        manageUsers: false,
        clientPortalOnly: false
      },
      'Accountant': {
        viewDashboard: true,
        editClients: true,
        deleteClients: false,
        approveHighValue: false,
        cancelInvoices: false,
        approveAML: true,
        manageUsers: false,
        clientPortalOnly: false
      },
      'Junior Accountant': {
        viewDashboard: true,
        editClients: true,
        deleteClients: false,
        approveHighValue: false,
        cancelInvoices: false,
        approveAML: false,
        manageUsers: false,
        clientPortalOnly: false
      },
      'Bookkeeper': {
        viewDashboard: true,
        editClients: false,
        deleteClients: false,
        approveHighValue: false,
        cancelInvoices: false,
        approveAML: false,
        manageUsers: false,
        clientPortalOnly: false
      },
      'Client': {
        viewDashboard: false,
        editClients: false,
        deleteClients: false,
        approveHighValue: false,
        cancelInvoices: false,
        approveAML: false,
        manageUsers: false,
        clientPortalOnly: true
      }
    },

    approvals: [
      {
        id: 'apr-101',
        title: 'Cancel Invoice #INV-2041 (£2,000.00)',
        client: 'Sunrise Bakery Ltd',
        requestedBy: 'Liam Thorne (Junior Accountant)',
        requiredRole: 'Partner / Owner',
        reason: 'Client disputed duplicate March advisory line item',
        amount: '£2,000.00',
        status: 'Pending',
        createdAt: 'Today, 10:15 AM'
      },
      {
        id: 'apr-102',
        title: 'Write off WIP Balance (£480.00)',
        client: 'Apex Freelance Design',
        requestedBy: 'Priya Patel (Accountant)',
        requiredRole: 'Manager',
        reason: 'Fixed-fee cap agreed for FY25 Self Assessment',
        amount: '£480.00',
        status: 'Pending',
        createdAt: 'Yesterday, 4:40 PM'
      },
      {
        id: 'apr-103',
        title: 'Delete Duplicate Prospect Record',
        client: 'Oakwood Dental (Old)',
        requestedBy: 'Arun Kumar (Bookkeeper)',
        requiredRole: 'Partner / Owner',
        reason: 'Duplicate created before Companies House import',
        amount: '—',
        status: 'Approved',
        createdAt: '28 Nov 2026'
      }
    ],

    clientTypes: [
      {
        id: 'ct-solo',
        name: 'Solo Practice',
        subtitle: 'Sole Trader / Self-Employed Individual',
        badge: 'brand',
        requiredFields: [
          'Full Legal Name & Trading Name',
          'Unique Taxpayer Reference (UTR)',
          'National Insurance Number',
          'Home / Business Address',
          'VAT Number (if registered)'
        ],
        autoDeadlines: [
          'Self Assessment Tax Return (31 Jan)',
          'Payment on Account (31 Jan & 31 Jul)',
          'MTD Quarterly VAT Returns (if applicable)'
        ],
        defaultWorkflows: [
          'Annual Self Assessment Recipe (5 steps)',
          'Quarterly Bookkeeping & Receipt Check'
        ],
        onboardingQuestions: [
          'Do you use personal or separate business bank account?',
          'Are you registered for CIS or VAT?',
          'Did you earn over £50,000 gross income (MTD ITSA)?'
        ]
      },
      {
        id: 'ct-company',
        name: 'Limited Company',
        subtitle: 'Private Company Limited by Shares (Ltd)',
        badge: 'purple',
        requiredFields: [
          'Companies House Registration Number',
          'Registered Office Address',
          'Directors & PSC (Persons with Significant Control)',
          'Company UTR & Authentication Code',
          'Accounting Reference Date (Year End)'
        ],
        autoDeadlines: [
          'Annual Statutory Accounts (9 months post year-end)',
          'Corporation Tax CT600 (12 months post year-end)',
          'Companies House Confirmation Statement (Annual)',
          'Quarterly VAT & Monthly PAYE Submissions'
        ],
        defaultWorkflows: [
          'Yearly Accounts & CT600 Recipe (6 steps)',
          'Quarterly VAT Return Recipe',
          'Monthly Payroll & RTI Recipe'
        ],
        onboardingQuestions: [
          'How many active directors and shareholders?',
          'Do directors take salary + dividends?',
          'Currently using Xero, QuickBooks, or FreeAgent?'
        ]
      },
      {
        id: 'ct-partnership',
        name: 'Partnership',
        subtitle: 'General Partnership or LLP',
        badge: 'success',
        requiredFields: [
          'Partnership UTR',
          'Nominated Partner Details',
          'Profit-Sharing Ratio Agreement',
          'Individual Partner UTRs',
          'Registered / Principal Place of Business'
        ],
        autoDeadlines: [
          'Partnership Tax Return SA800 (31 Jan)',
          'Individual Partner SA100 Returns (31 Jan)',
          'LLP Confirmation Statement (if LLP)',
          'VAT / PAYE Filings (if registered)'
        ],
        defaultWorkflows: [
          'Partnership Accounts & SA800 Allocation',
          'Individual Partner Tax Returns'
        ],
        onboardingQuestions: [
          'Is there a formal written Partnership Deed?',
          'Have any partners joined or left in the last 12 months?',
          'Are all partners UK tax residents?'
        ]
      }
    ],

    clients: [
      {
        id: 'cl-1',
        name: 'Sunrise Bakery Ltd',
        type: 'Limited Company',
        companyNumber: '08412934',
        utr: '49201 88312',
        email: 'oliver@sunrisebakery.co.uk',
        phone: '+44 20 7946 0192',
        contactPerson: 'Oliver Reed (Director)',
        address: '42 Flourmill Lane, Camden, London NW1 8AB',
        manager: 'Priya Patel',
        yearEnd: '31 March',
        vatStatus: 'Quarterly (Mar/Jun/Sep/Dec)',
        amlStatus: 'Verified',
        amlRisk: 'Low',
        amlNextReview: '15 Nov 2027',
        hourlyRateOverride: 60,
        monthlyRetainer: 450,
        wipHours: 5.0,
        billedTotal: 5400,
        overdueAmount: 0,
        lastSyncAlert: null,
        onboardingChecklist: [
          { label: 'Send & sign engagement letter', done: true },
          { label: 'Companies House profile synced', done: true },
          { label: 'Verify Director ID & AML risk score', done: true },
          { label: 'Set up Client Portal access', done: true },
          { label: 'Connect Xero accounting feed', done: true }
        ],
        documents: [
          { id: 'doc-1', folder: 'Accounts', name: '2025_Statutory_Accounts_Draft_v2.pdf', version: 'v2.0', uploadedBy: 'Priya Patel', date: '22 Nov 2026', views: 4 },
          { id: 'doc-2', folder: 'Tax', name: 'Q3_VAT_Working_Papers.xlsx', version: 'v1.1', uploadedBy: 'Arun Kumar', date: '18 Nov 2026', views: 2 },
          { id: 'doc-3', folder: 'AML / ID', name: 'Oliver_Reed_UK_Passport_Verified.pdf', version: 'v1.0', uploadedBy: 'Sarah Jenkins', date: '15 Nov 2026', views: 3 },
          { id: 'doc-4', folder: 'Letters', name: 'Signed_Engagement_Letter_2026.pdf', version: 'v1.0', uploadedBy: 'Oliver Reed (Portal)', date: '10 Nov 2026', views: 5 }
        ],
        billing: [
          { invoiceNo: 'INV-2041', date: '28 Nov 2026', desc: 'Monthly Bookkeeping + Q3 VAT (Disputed Line)', amount: 2000, status: 'Overdue' },
          { invoiceNo: 'INV-1988', date: '01 Nov 2026', desc: 'Monthly Retainer & Payroll', amount: 450, status: 'Paid' },
          { invoiceNo: 'INV-1920', date: '01 Oct 2026', desc: 'Monthly Retainer & Advisory', amount: 450, status: 'Paid' }
        ],
        notes: [
          { id: 'n-1', author: 'Priya Patel', date: '29 Nov 2026, 09:40 AM', text: 'Oliver uploaded March bakery supplier receipts via mobile Client Portal at 9 PM.' },
          { id: 'n-2', author: 'Liam Thorne', date: '28 Nov 2026, 03:15 PM', text: 'Requested Partner approval to cancel duplicate £2,000 invoice #INV-2041.' }
        ]
      },
      {
        id: 'cl-2',
        name: 'Oakwood Dental Studio Ltd',
        type: 'Limited Company',
        companyNumber: '11920455',
        utr: '77412 30914',
        email: 'accounts@oakwooddental.co.uk',
        phone: '+44 161 496 0441',
        contactPerson: 'Dr. Maya Lin',
        address: '18 Chorlton Road, Manchester M15 4AN',
        manager: 'Elena Vance',
        yearEnd: '31 December',
        vatStatus: 'Exempt (Medical)',
        amlStatus: 'Verified',
        amlRisk: 'Low',
        amlNextReview: '02 Oct 2027',
        hourlyRateOverride: 85,
        monthlyRetainer: 720,
        wipHours: 9.5,
        billedTotal: 8640,
        overdueAmount: 1440,
        lastSyncAlert: 'Director address updated on Companies House (29 Nov 2026)',
        onboardingChecklist: [
          { label: 'Send & sign engagement letter', done: true },
          { label: 'Companies House profile synced', done: true },
          { label: 'Verify Director ID & AML risk score', done: true },
          { label: 'Set up Client Portal access', done: true },
          { label: 'Connect QuickBooks feed', done: false }
        ],
        documents: [
          { id: 'doc-5', folder: 'Tax', name: 'CT600_Computation_FY25.pdf', version: 'v1.0', uploadedBy: 'Elena Vance', date: '14 Nov 2026', views: 3 },
          { id: 'doc-6', folder: 'AML / ID', name: 'Maya_Lin_Driving_Licence.pdf', version: 'v1.0', uploadedBy: 'Elena Vance', date: '02 Oct 2026', views: 2 }
        ],
        billing: [
          { invoiceNo: 'INV-2025', date: '15 Oct 2026', desc: 'Advisory & Associate Dentist Payroll Setup', amount: 1440, status: 'Overdue' },
          { invoiceNo: 'INV-1970', date: '01 Oct 2026', desc: 'Monthly Practice Retainer', amount: 720, status: 'Paid' }
        ],
        notes: [
          { id: 'n-3', author: 'Elena Vance', date: '25 Nov 2026, 11:20 AM', text: 'Chased Dr. Lin regarding overdue October invoice £1,440.' }
        ]
      },
      {
        id: 'cl-3',
        name: 'Vanguard Plumbing Partnership',
        type: 'Partnership',
        companyNumber: 'N/A (Partnership)',
        utr: '61890 44219',
        email: 'billing@vanguardplumbing.co.uk',
        phone: '+44 113 496 0772',
        contactPerson: 'Mark & Ben Davies',
        address: 'Unit 7, Aire Valley Industrial Estate, Leeds LS10 1AG',
        manager: 'Ravi Sharma',
        yearEnd: '05 April',
        vatStatus: 'Quarterly (CIS Registered)',
        amlStatus: 'Pending Review',
        amlRisk: 'Medium',
        amlNextReview: 'Due Now',
        hourlyRateOverride: null,
        monthlyRetainer: 380,
        wipHours: 6.0,
        billedTotal: 3420,
        overdueAmount: 760,
        lastSyncAlert: null,
        onboardingChecklist: [
          { label: 'Send & sign engagement letter', done: true },
          { label: 'Verify Partner UTRs', done: true },
          { label: 'Complete AML Risk Assessment', done: false },
          { label: 'Set up Client Portal access', done: true }
        ],
        documents: [
          { id: 'doc-7', folder: 'Letters', name: 'Partnership_Deed_2022.pdf', version: 'v1.0', uploadedBy: 'Mark Davies', date: '05 Nov 2026', views: 2 }
        ],
        billing: [
          { invoiceNo: 'INV-2010', date: '01 Nov 2026', desc: 'CIS Monthly Returns & Bookkeeping', amount: 760, status: 'Overdue' }
        ],
        notes: [
          { id: 'n-4', author: 'Ravi Sharma', date: '27 Nov 2026, 02:00 PM', text: 'Waiting on Ben Davies proof of address utility bill for Medium-risk AML sign-off.' }
        ]
      },
      {
        id: 'cl-4',
        name: 'Apex Freelance Design',
        type: 'Solo Practice',
        companyNumber: 'N/A (Sole Trader)',
        utr: '33019 55108',
        email: 'chloe@apexdesign.studio',
        phone: '+44 117 496 0328',
        contactPerson: 'Chloe Bennett',
        address: '14 Stokes Croft, Bristol BS1 3PR',
        manager: 'Priya Patel',
        yearEnd: '05 April',
        vatStatus: 'Not Registered',
        amlStatus: 'Verified',
        amlRisk: 'Low',
        amlNextReview: '01 Sep 2027',
        hourlyRateOverride: null,
        monthlyRetainer: 150,
        wipHours: 2.5,
        billedTotal: 1650,
        overdueAmount: 0,
        lastSyncAlert: null,
        onboardingChecklist: [
          { label: 'Send & sign engagement letter', done: true },
          { label: 'Verify ID & Proof of Address', done: true },
          { label: 'HMRC 64-8 Agent Authorisation', done: true }
        ],
        documents: [
          { id: 'doc-8', folder: 'Tax', name: 'SA100_Draft_2025_26.pdf', version: 'v1.0', uploadedBy: 'Priya Patel', date: '20 Nov 2026', views: 1 }
        ],
        billing: [
          { invoiceNo: 'INV-2002', date: '01 Nov 2026', desc: 'Self Assessment Preparation', amount: 150, status: 'Paid' }
        ],
        notes: []
      },
      {
        id: 'cl-5',
        name: 'Sterling Bullion Imports Ltd',
        type: 'Limited Company',
        companyNumber: '13099214',
        utr: '88210 19403',
        email: 'compliance@sterlingbullion.co.uk',
        phone: '+44 20 7946 0883',
        contactPerson: 'Vikram Mehta',
        address: '88 Hatton Garden, London EC1N 8JR',
        manager: 'Sarah Jenkins',
        yearEnd: '30 June',
        vatStatus: 'Monthly',
        amlStatus: 'Re-check Due',
        amlRisk: 'High',
        amlNextReview: 'Overdue (Every 6 months)',
        hourlyRateOverride: 110,
        monthlyRetainer: 950,
        wipHours: 11.0,
        billedTotal: 11400,
        overdueAmount: 950,
        lastSyncAlert: null,
        onboardingChecklist: [
          { label: 'Send & sign engagement letter', done: true },
          { label: 'Enhanced Due Diligence (EDD)', done: false },
          { label: 'Source of Funds Documentation', done: true }
        ],
        documents: [
          { id: 'doc-9', folder: 'AML / ID', name: 'EDD_Source_Of_Funds_2026.pdf', version: 'v1.0', uploadedBy: 'Sarah Jenkins', date: '10 May 2026', views: 6 }
        ],
        billing: [
          { invoiceNo: 'INV-2039', date: '01 Nov 2026', desc: 'Monthly VAT & Compliance Retainer', amount: 950, status: 'Overdue' }
        ],
        notes: [
          { id: 'n-5', author: 'Sarah Jenkins', date: '26 Nov 2026, 05:10 PM', text: 'High-risk client due to cross-border precious metals trade. 6-month AML re-check due.' }
        ]
      }
    ],

    tasks: [
      { id: 't-1', title: 'Collect March bank statement from Sunrise Bakery', clientId: 'cl-1', clientName: 'Sunrise Bakery Ltd', assignee: 'Priya Patel', status: 'Working', dueDate: '2026-12-04', overdue: false, priority: 'High' },
      { id: 't-2', title: 'Reconcile Q3 VAT input receipts', clientId: 'cl-1', clientName: 'Sunrise Bakery Ltd', assignee: 'Arun Kumar', status: 'Waiting for client', dueDate: '2026-12-06', overdue: false, priority: 'Medium' },
      { id: 't-3', title: 'Prepare CT600 final review notes', clientId: 'cl-2', clientName: 'Oakwood Dental Studio Ltd', assignee: 'Elena Vance', status: 'To do', dueDate: '2026-11-28', overdue: true, priority: 'High' },
      { id: 't-4', title: 'Verify CIS subcontractor statements for November', clientId: 'cl-3', clientName: 'Vanguard Plumbing Partnership', assignee: null, status: 'To do', dueDate: '2026-12-05', overdue: false, priority: 'High' },
      { id: 't-5', title: 'Review Self Assessment dividend vouchers', clientId: 'cl-4', clientName: 'Apex Freelance Design', assignee: null, status: 'To do', dueDate: '2026-12-07', overdue: false, priority: 'Medium' },
      { id: 't-6', title: 'Download Xero payroll journal for November', clientId: 'cl-1', clientName: 'Sunrise Bakery Ltd', assignee: null, status: 'To do', dueDate: '2026-12-03', overdue: false, priority: 'Medium' },
      { id: 't-7', title: 'Complete 6-month Enhanced Due Diligence review', clientId: 'cl-5', clientName: 'Sterling Bullion Imports Ltd', assignee: null, status: 'To do', dueDate: '2026-11-30', overdue: true, priority: 'High' },
      { id: 't-8', title: 'Chase Ben Davies proof of address upload', clientId: 'cl-3', clientName: 'Vanguard Plumbing Partnership', assignee: null, status: 'To do', dueDate: '2026-12-02', overdue: false, priority: 'Medium' },
      { id: 't-9', title: 'File Confirmation Statement CS01', clientId: 'cl-2', clientName: 'Oakwood Dental Studio Ltd', assignee: 'Ravi Sharma', status: 'Done', dueDate: '2026-11-25', overdue: false, priority: 'Low' },
      { id: 't-10', title: 'Submit SA100 Tax Return Draft to Chloe', clientId: 'cl-4', clientName: 'Apex Freelance Design', assignee: 'Priya Patel', status: 'Working', dueDate: '2026-12-10', overdue: false, priority: 'Medium' }
    ],

    upcomingJobs: [
      { id: 'j-1', title: 'Q4 VAT Return', client: 'Sunrise Bakery Ltd', due: '07 Dec 2026', owner: 'Priya Patel', stage: 'Collecting Records' },
      { id: 'j-2', title: 'Monthly PAYE RTI Submission', client: 'Oakwood Dental Studio Ltd', due: '05 Dec 2026', owner: 'Ravi Sharma', stage: 'In Review' },
      { id: 'j-3', title: 'CIS Monthly Return', client: 'Vanguard Plumbing Partnership', due: '19 Dec 2026', owner: 'Unassigned', stage: 'Not Started' },
      { id: 'j-4', title: 'Self Assessment FY25/26', client: 'Apex Freelance Design', due: '31 Jan 2027', owner: 'Priya Patel', stage: 'Draft Prepared' },
      { id: 'j-5', title: 'Monthly VAT Return', client: 'Sterling Bullion Imports Ltd', due: '07 Dec 2026', owner: 'Sarah Jenkins', stage: 'AML Hold' }
    ],

    companiesHouseDirectory: [
      {
        companyNumber: '08412934',
        name: 'SUNRISE BAKERY LTD',
        displayName: 'Sunrise Bakery Ltd',
        status: 'Active',
        type: 'Private limited company',
        incorporated: '14 Mar 2013',
        address: '42 Flourmill Lane, Camden, London, NW1 8AB',
        sic: '10710 - Manufacture of bread; manufacture of fresh pastry goods and cakes',
        directors: ['Oliver Reed (Appointed 14 Mar 2013)', 'Hannah Reed (Appointed 02 Jun 2018)'],
        accountsDue: '31 Dec 2026 (Year End 31 Mar)',
        confirmationDue: '14 Mar 2027'
      },
      {
        companyNumber: '12548790',
        name: 'THAMES ROASTERY COFFEE LTD',
        displayName: 'Thames Roastery Coffee Ltd',
        status: 'Active',
        type: 'Private limited company',
        incorporated: '09 Apr 2020',
        address: '115 Bermondsey Street, London, SE1 3XB',
        sic: '10831 - Tea and coffee processing',
        directors: ['Daniel Brooks (Appointed 09 Apr 2020)'],
        accountsDue: '31 Jan 2027 (Year End 30 Apr)',
        confirmationDue: '09 Apr 2027'
      },
      {
        companyNumber: '09834112',
        name: 'GREENLEAF LOGISTICS UK LTD',
        displayName: 'Greenleaf Logistics UK Ltd',
        status: 'Active',
        type: 'Private limited company',
        incorporated: '21 Oct 2015',
        address: '9 Logistics Way, Trafford Park, Manchester, M17 1AB',
        sic: '49410 - Freight transport by road',
        directors: ['Amina Khan (Appointed 21 Oct 2015)', 'Tom Gallagher (Appointed 12 Jan 2022)'],
        accountsDue: '31 Jul 2027 (Year End 31 Oct)',
        confirmationDue: '21 Oct 2027'
      },
      {
        companyNumber: '14021988',
        name: 'NORTHSTAR AI CONSULTING LTD',
        displayName: 'Northstar AI Consulting Ltd',
        status: 'Active',
        type: 'Private limited company',
        incorporated: '04 Feb 2022',
        address: '20 St Andrew Square, Edinburgh, EH2 1AF',
        sic: '62020 - Information technology consultancy activities',
        directors: ['Callum MacLeod (Appointed 04 Feb 2022)'],
        accountsDue: '30 Nov 2026 (Year End 28 Feb)',
        confirmationDue: '04 Feb 2027'
      }
    ],

    amlAuditLogs: [
      {
        id: 'log-1',
        clientId: 'cl-1',
        clientName: 'Sunrise Bakery Ltd',
        timestamp: '15 Nov 2026 · 14:22:09 UTC',
        actor: 'Sarah Jenkins (Partner)',
        action: 'Verified UK Passport & Utility Bill — Assigned Risk Level: LOW (Next review Nov 2027)',
        ip: '82.132.214.19'
      },
      {
        id: 'log-2',
        clientId: 'cl-2',
        clientName: 'Oakwood Dental Studio Ltd',
        timestamp: '02 Oct 2026 · 11:05:41 UTC',
        actor: 'Elena Vance (Manager)',
        action: 'Completed KYC Questionnaire & Verified Driving Licence — Risk Level: LOW',
        ip: '82.132.214.19'
      },
      {
        id: 'log-3',
        clientId: 'cl-5',
        clientName: 'Sterling Bullion Imports Ltd',
        timestamp: '10 May 2026 · 16:48:33 UTC',
        actor: 'Sarah Jenkins (Partner)',
        action: 'Enhanced Due Diligence Completed — Assigned Risk Level: HIGH (6-month re-check mandatory)',
        ip: '81.149.72.104'
      },
      {
        id: 'log-4',
        clientId: 'cl-3',
        clientName: 'Vanguard Plumbing Partnership',
        timestamp: '27 Nov 2026 · 14:01:12 UTC',
        actor: 'Ravi Sharma (Accountant)',
        action: 'Uploaded Partnership Deed; Proof of Address requested for Partner #2 (Status: Pending Review)',
        ip: '82.132.214.19'
      }
    ]
  };

  function clone(obj) {
    return JSON.parse(JSON.stringify(obj));
  }

  function load() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (!raw) {
        const fresh = clone(DEFAULT_STATE);
        localStorage.setItem(STORAGE_KEY, JSON.stringify(fresh));
        return fresh;
      }
      return JSON.parse(raw);
    } catch (e) {
      return clone(DEFAULT_STATE);
    }
  }

  function save(state) {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    } catch (e) {
      console.warn('Could not persist demo state to localStorage', e);
    }
    return state;
  }

  function reset() {
    const fresh = clone(DEFAULT_STATE);
    save(fresh);
    return fresh;
  }

  function formatGBP(amount) {
    return '£' + Number(amount || 0).toLocaleString('en-GB', {
      minimumFractionDigits: 0,
      maximumFractionDigits: 0
    });
  }

  function nowTimestamp() {
    const d = new Date();
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const pad = (n) => String(n).padStart(2, '0');
    return `${pad(d.getDate())} ${months[d.getMonth()]} ${d.getFullYear()} · ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())} UTC`;
  }

  global.LedgerStore = {
    load,
    save,
    reset,
    formatGBP,
    nowTimestamp,
    getDefaults: () => clone(DEFAULT_STATE)
  };
})(window);
