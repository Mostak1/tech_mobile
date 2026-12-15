export const ecommerceCmsManual = {
  id: 'ecommerce_cms',
  title: 'E-Commerce & Storefront CMS',
  icon: 'shopping-bag',
  description:
    'Manage your public online storefront settings, delivery charges, Meta Pixel/CAPI & GA4 tracking, CMS pages, blogs, coupons, reviews, online orders, collections, banners, and customer registration.',
  subMenus: [
    {
      id: 'store_settings',
      title: 'Store Settings (Branding, Delivery, Analytics & WhatsApp)',
      menuDirection: 'Left Sidebar > Store > Settings',
      route: '/app/Store/Settings',
      overview:
        'Configure your online store name, logo, colors, default & district-wise delivery charges, Meta Pixel / CAPI / GTM / GA4 tracking, and WhatsApp contact details.',
      steps: [
        'Open Left Sidebar > Store > Settings.',
        'Switch between tabs: General & Branding, Hero & Homepage, Header/Footer & Social, Checkout & Delivery, Analytics & Tracking, and Contact & WhatsApp.',
        'Use popup modals to add Social Links or District-Specific Delivery Charges.',
        'Click Save at the bottom bar to publish changes to the live storefront.',
      ],
      examples: [
        {
          title: 'Example 1: Setting Dhaka vs Outside-Dhaka Delivery Charges',
          scenario: 'You want 60 delivery charge inside Dhaka and 120 for all other districts.',
          input: 'Checkout & Delivery > Default Delivery Charge: 120 | Add District Override: Dhaka = 60 > Save.',
          result: 'Storefront checkout automatically charges 60 when Dhaka is selected and 120 elsewhere.',
        },
        {
          title: 'Example 2: Enabling Meta Pixel and Conversions API (CAPI)',
          scenario: 'You want accurate browser + server-side Purchase tracking for Facebook Ads.',
          input: 'Analytics & Tracking > Enter Meta Pixel ID + Enable Meta Pixel + Paste CAPI Token + Enable CAPI > Save.',
          result: 'Storefront sends PageView/AddToCart/Purchase events and server-side CAPI logs each order.',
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
      title: 'Online Orders, Collections & Banners',
      menuDirection: 'Left Sidebar > Store > Online Orders / Collections / Banners',
      route: '/app/Store/Orders',
      overview:
        'Process incoming website orders (confirm, pack, ship, convert to sale), curate homepage product collections, and upload promotional storefront banners.',
      steps: [
        'Open Left Sidebar > Store > Online Orders to view and confirm customer website orders.',
        'Open Collections to group products (e.g., Featured, Flash Sale) shown on the homepage.',
        'Open Banners to upload hero and promotional banners with target links.',
      ],
      examples: [
        {
          title: 'Example 1: Confirming a Website Cash-on-Delivery Order',
          scenario: 'A shopper places an order on the public store.',
          input: 'Online Orders > Open Order > Verify phone/address > Change status to Confirmed / Shipped.',
          result: 'Order moves through fulfillment and syncs inventory with your POS warehouse.',
        },
        {
          title: 'Example 2: Launching a Eid Sale Homepage Banner',
          scenario: 'You want a festive banner at the top of the storefront.',
          input: 'Banners > Create > Upload Banner Image | Position: Hero | Link: /offers > Save.',
          result: 'Banner displays immediately on the storefront homepage.',
        },
      ],
    },
  ],
};
