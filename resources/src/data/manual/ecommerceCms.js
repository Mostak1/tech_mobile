export const ecommerceCmsManual = {
  id: 'ecommerce_cms',
  title: 'E-Commerce & Storefront CMS',
  icon: 'shopping-bag',
  description:
    'Manage your public online storefront settings, delivery charges, Meta Pixel/CAPI & GA4 tracking, CMS pages, blogs, coupons, reviews, online orders, collections, banners, and customer registration.',
  subMenus: [
    {
      id: 'store_settings',
      title: 'Store Settings (General, Theme Config, Hero, Menu, Footer & Delivery)',
      menuDirection: 'Left Sidebar > Online Store > Settings',
      route: '/app/Store/Settings',
      overview:
        'Configure your Store Name, Currency, Default Warehouse, 12-color Theme Palette, Theme Logo/Favicon, Theme E Hero Layout (Bento Grid vs Slider + Side Banner), Homepage Category Carousels, Navbar Menu Links, Footer Columns, Payment Badges, Copyright Text, Delivery Charges, Analytics Tracking, and WhatsApp.',
      steps: [
        'Open Left Sidebar > Online Store > Settings.',
        'General & Branding Tab: Set Store Name, Currency, and Default Warehouse for online stock and orders.',
        'Theme Config Tab: Customize Theme Logo, Favicon, Font Family, 12-color Palette, and Page Layouts.',
        'Hero & Homepage Tab: Choose Theme E Hero Layout Style (Option 1: 4-Tile Bento Grid or Option 2: Slider + Side Banner), toggle Hero/Categories/Brands sections, pick Homepage Category Carousels, and edit Our Brands copy & tagline.',
        'Header, Footer & Social Tab: Configure Topbar announcements, Social Links, Navbar Menu Links Builder, Footer Link Columns, Payment Badges, and Custom Copyright Text.',
        'Checkout & Delivery / Analytics & Tracking / Contact & WhatsApp Tabs: Set default & district-wise delivery charges, Meta Pixel / CAPI / GTM / GA4, and WhatsApp/Contact details, then click Save.',
      ],
      examples: [
        {
          title: 'Example 1: Switching Theme E Hero Layout (Bento Grid vs Slider)',
          scenario: 'You want to switch the homepage hero from the 4-image Bento Grid to the 2-column Slider + Side Banner.',
          input: 'Hero & Homepage > Hero Section Layout Style > Select "Option 2: Slider + Side Banner" > Save.',
          result: 'The storefront immediately switches to a wide left carousel slider with dots and a right promo banner.',
        },
        {
          title: 'Example 2: Customizing Navbar Menu, Footer Columns & Payment Badges',
          scenario: 'You want custom top navigation links and custom footer links/payment badges.',
          input: 'Header, Footer & Social > Add Navbar Menu Links + Add Footer Columns + Set Payment Badges (Cash on Delivery, bKash, Nagad) > Save.',
          result: 'Storefront header and footer update dynamically without touching any code.',
        },
        {
          title: 'Example 3: Setting Dhaka vs Outside-Dhaka Delivery Charges',
          scenario: 'You want 60 delivery charge inside Dhaka and 120 for all other districts.',
          input: 'Checkout & Delivery > Default Delivery Charge: 120 | Add District Override: Dhaka = 60 > Save.',
          result: 'Storefront checkout automatically charges 60 when Dhaka is selected and 120 elsewhere.',
        },
      ],
    },
    {
      id: 'cms_dashboard_pages',
      title: 'CMS Dashboard & Custom Pages',
      menuDirection: 'Left Sidebar > Store > CMS Dashboard / CMS Pages',
      route: '/app/Store/CmsDashboard',
      overview:
        'View CMS summary counts (Pages, Blogs, Coupons, Reviews), seed default demo content, and manage About Us, Privacy Policy, Refund Policy, or custom landing pages.',
      steps: [
        'Open Left Sidebar > Store > CMS Dashboard to see content totals and Quick Actions.',
        'Open CMS Pages to create or edit custom pages inside a popup modal.',
        'Click View on any page to preview full HTML content in the right sidebar.',
      ],
      examples: [
        {
          title: 'Example 1: Creating a Return & Refund Policy Page',
          scenario: 'Customers need a clear return policy linked in the storefront footer.',
          input: 'CMS Pages > Create > Title: "Return Policy" | Slug: "return-policy" | Status: Published.',
          result: 'Page becomes accessible at /pages/return-policy on the public storefront.',
        },
        {
          title: 'Example 2: Seeding Initial Demo CMS Pages',
          scenario: 'A brand new store has no About/FAQ pages yet.',
          input: 'CMS Dashboard > Click "Seed Default CMS Demo".',
          result: 'Creates starter About Us, Contact, FAQ, Terms, and sample blog posts in one click.',
        },
      ],
    },
    {
      id: 'cms_blogs',
      title: 'Blogs & Blog Categories',
      menuDirection: 'Left Sidebar > Store > CMS Blogs',
      route: '/app/Store/CmsBlogs',
      overview:
        'Publish SEO-friendly blog articles and organize them by blog categories to drive organic traffic to your online store.',
      steps: [
        'Open Left Sidebar > Store > CMS Blogs.',
        'Create Blog Categories first under the Categories tab.',
        'Switch to Blog Posts tab, click Create, upload featured image, write content, and publish.',
      ],
      examples: [
        {
          title: 'Example 1: Publishing a Product Buying Guide',
          scenario: 'You want an article explaining how to choose organic baby diapers.',
          input: 'CMS Blogs > Create > Title: "How to Choose Baby Diapers" | Category: Parenting Tips | Publish.',
          result: 'Article appears on /blogs and can be shared on social media for SEO traffic.',
        },
        {
          title: 'Example 2: Previewing a Draft Blog Before Publishing',
          scenario: 'You want to check formatting before making a post public.',
          input: 'Save blog with Status: Draft > Click View to inspect in the right sidebar > Edit to Publish.',
          result: 'Draft stays hidden from customers until switched to Published.',
        },
      ],
    },
    {
      id: 'cms_marketing',
      title: 'Coupons, Product Reviews & Meta CAPI Logs',
      menuDirection: 'Left Sidebar > Store > CMS Marketing',
      route: '/app/Store/CmsMarketing',
      overview:
        'Create promotional discount coupons, moderate/approve customer product reviews, and inspect server-side Meta CAPI event logs.',
      steps: [
        'Open Left Sidebar > Store > CMS Marketing.',
        'Coupons Tab: Create percentage or fixed discount codes with minimum spend and expiry date.',
        'Product Reviews Tab: Review submitted ratings and toggle Approve/Unapprove.',
        'Meta CAPI Logs Tab: Click View on any event row to inspect the JSON payload in the right sidebar.',
      ],
      examples: [
        {
          title: 'Example 1: Creating a 10% Welcome Coupon',
          scenario: 'New shoppers get 10% off on orders above 1,000.',
          input: 'Coupons > Create > Code: WELCOME10 | Type: Percent | Value: 10 | Min Order: 1000.',
          result: 'Customers applying WELCOME10 at checkout receive an instant 10% discount.',
        },
        {
          title: 'Example 2: Approving Verified Customer Reviews',
          scenario: 'A customer submitted a 5-star review on a product.',
          input: 'Product Reviews > Click Approve on the pending review.',
          result: 'The 5-star review immediately appears on the public product page.',
        },
      ],
    },
    {
      id: 'online_orders_collections',
      title: 'Online Orders, Collections, Banners & Shoppers',
      menuDirection: 'Left Sidebar > Online Store > Online Orders / Collections / Banners',
      route: '/app/Store/Orders',
      overview:
        'Process incoming website orders, curate product collections, upload ordered Hero/Slider/Side banners with Title, Subtitle, Badge, and Link URL, and manage Subscribers, Contact Messages, Invite Codes, and Pending Customers.',
      steps: [
        'Open Left Sidebar > Online Store > Online Orders to view, confirm, pack, and ship customer website orders.',
        'Open Collections to group products (e.g., Featured, Flash Sale) for storefront pages.',
        'Open Banners > Create/Edit: Enter Title, Subtitle, Badge, Link URL (e.g. /offers or /shop), Sort Order (0, 1, 2, 3), select Position ("Hero / Main Slider (Top — Left)" or "Side Promo Banner (Top — Right)"), upload a JPG/PNG/WebP image, ensure Active is ON, and Save.',
        'Open Subscribers, Messages, Invite Codes, or Pending Customers to manage newsletter signups, customer inquiries, and shopper accounts.',
      ],
      examples: [
        {
          title: 'Example 1: Updating All 4 Bento Hero Banners (Option 1) or Slider Slides (Option 2)',
          scenario: 'You want your own product photos in the Theme E Hero section instead of demo images.',
          input: 'Banners > Upload 2-3 images with Position "Hero / Main Slider (Top — Left)" (Order 0, 1, 2) and 1-2 images with "Side Promo Banner (Top — Right)" (Order 2, 3) > Save.',
          result: 'In Option 1 (Bento), all 4 hero tiles display your uploaded images in Sort Order. In Option 2 (Slider), Hero / Main Slider banners rotate as slides and Side Promo appears on the right.',
        },
        {
          title: 'Example 2: Confirming a Website Cash-on-Delivery Order',
          scenario: 'A shopper places an order on the public store.',
          input: 'Online Orders > Open Order > Verify phone/address > Change status to Confirmed / Shipped.',
          result: 'Order moves through fulfillment and syncs inventory with your POS warehouse.',
        },
      ],
    },
  ],
};
