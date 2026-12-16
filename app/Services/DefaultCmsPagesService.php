<?php

namespace App\Services;

class DefaultCmsPagesService
{
    /**
     * Common, Bangladesh-ready storefront custom pages usable across all themes and business types.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            [
                'slug' => 'about-us',
                'title' => 'About Us',
                'sort_order' => 1,
                'is_published' => true,
                'content' => <<<'HTML'
<h2>Who We Are</h2>
<p>Welcome to our store. We are a customer-first retail and online shopping destination in Bangladesh, committed to bringing you authentic, high-quality products at fair and transparent prices.</p>

<h3>Our Mission</h3>
<p>Our goal is to make everyday shopping simple, reliable, and enjoyable. Every product in our catalog is carefully sourced, quality-checked, and packed with care before it reaches your doorstep.</p>

<h3>Why Shop With Us</h3>
<ul>
  <li><strong>100% Authentic Products:</strong> Sourced directly from verified brands and authorized distributors.</li>
  <li><strong>Nationwide Delivery:</strong> Fast delivery inside Dhaka and reliable courier coverage across all 64 districts of Bangladesh.</li>
  <li><strong>Flexible Payments:</strong> Pay conveniently via Cash on Delivery (COD), bKash, Nagad, Rocket, or Debit/Credit Cards.</li>
  <li><strong>Dedicated Support:</strong> Friendly customer care ready to assist you before and after every purchase.</li>
</ul>
HTML,
            ],
            [
                'slug' => 'privacy-policy',
                'title' => 'Privacy Policy',
                'sort_order' => 2,
                'is_published' => true,
                'content' => <<<'HTML'
<p>We respect your privacy and are committed to protecting the personal information you share with us when browsing or placing an order on our website.</p>

<h3>1. Information We Collect</h3>
<ul>
  <li><strong>Contact &amp; Delivery Details:</strong> Your name, phone number, email address, and shipping/billing address required to process and deliver your orders.</li>
  <li><strong>Order &amp; Transaction History:</strong> Details of products purchased, payment method selected, and delivery status.</li>
  <li><strong>Technical Information:</strong> Browser type, device information, and cookies used to keep your shopping cart and session working smoothly.</li>
</ul>

<h3>2. How We Use Your Information</h3>
<ul>
  <li>To process, confirm, and deliver your orders accurately.</li>
  <li>To send order updates, invoices, and customer support responses.</li>
  <li>To improve our store experience, product availability, and service quality.</li>
</ul>

<h3>3. Data Security &amp; Third Parties</h3>
<p>We never sell or rent your personal data to third parties. Your delivery details are shared only with our trusted courier partners and payment gateways solely for completing your order.</p>

<h3>4. Your Rights</h3>
<p>You may request to update or delete your account information at any time by contacting our customer support team.</p>
HTML,
            ],
            [
                'slug' => 'payment-policy',
                'title' => 'Payment Policy',
                'sort_order' => 3,
                'is_published' => true,
                'content' => <<<'HTML'
<p>We offer safe, convenient, and transparent payment options so you can shop with complete confidence from anywhere in Bangladesh.</p>

<h3>Available Payment Methods</h3>
<ol>
  <li><strong>Cash on Delivery (COD):</strong> Pay in cash directly to the delivery rider when you receive your parcel at your doorstep.</li>
  <li><strong>Online / Digital Payment:</strong> Pay securely using bKash, Nagad, Rocket, Visa, MasterCard, American Express, or local bank cards through our verified payment gateway.</li>
</ol>

<h3>Are There Any Hidden Charges?</h3>
<p>No. The total payable amount—including product price, applicable discounts, and delivery charge—is clearly displayed on the checkout page before you confirm your order.</p>

<h3>Payment Security</h3>
<p>All online transactions are encrypted and processed securely through authorized payment partners. We do not store your card PIN, OTP, or mobile banking credentials on our servers.</p>
HTML,
            ],
            [
                'slug' => 'shipping-policy',
                'title' => 'Shipping Policy',
                'sort_order' => 4,
                'is_published' => true,
                'content' => <<<'HTML'
<p>We deliver across all 64 districts of Bangladesh through our in-house delivery team and trusted nationwide courier partners.</p>

<h3>Estimated Delivery Time</h3>
<ul>
  <li><strong>Inside Dhaka Metro:</strong> Within 24 to 48 hours after order confirmation.</li>
  <li><strong>Outside Dhaka:</strong> Within 2 to 5 business days depending on your district and courier hub.</li>
</ul>

<h3>Order Processing &amp; Tracking</h3>
<p>Orders placed before 4:00 PM on business days are generally dispatched the same day. Once shipped, you will receive an SMS or call from our delivery partner prior to arrival.</p>

<h3>Checking Your Parcel</h3>
<p>We encourage customers to check the parcel condition and item count in front of the delivery rider. If you notice any physical damage or wrong item, please contact our support team immediately.</p>
HTML,
            ],
            [
                'slug' => 'refund-policy',
                'title' => 'Refund & Return Policy',
                'sort_order' => 5,
                'is_published' => true,
                'content' => <<<'HTML'
<p>Your satisfaction matters to us. If you receive a defective, damaged, or incorrect item, you may request an exchange or refund under the following guidelines.</p>

<h3>Eligibility for Return or Exchange</h3>
<ul>
  <li>Return or exchange requests must be submitted within <strong>7 days</strong> of receiving the delivery.</li>
  <li>The product must be unused, unwashed, and in its original packaging with all tags, seals, and invoice intact.</li>
  <li>Items damaged due to customer misuse, or opened consumable/hygiene products, are not eligible for return unless received defective.</li>
</ul>

<h3>Refund Process &amp; Timeline</h3>
<ul>
  <li><strong>Cash on Delivery Orders:</strong> Refunds are issued via bKash, Nagad, or bank transfer within 3 to 5 business days after the returned item passes inspection.</li>
  <li><strong>Online / Card Payments:</strong> Refunds are credited back to the original payment method within 5 to 7 business days (subject to bank/gateway processing).</li>
</ul>

<h3>How to Request a Return</h3>
<p>Please contact our customer service with your Order ID, phone number, and a photo or short video showing the issue. Our team will arrange pickup or replacement promptly.</p>
HTML,
            ],
            [
                'slug' => 'terms',
                'title' => 'Terms & Conditions',
                'sort_order' => 6,
                'is_published' => true,
                'content' => <<<'HTML'
<p>By accessing or placing an order on this website, you agree to the following terms and conditions.</p>

<h3>1. Account &amp; Order Accuracy</h3>
<p>Customers are responsible for providing accurate contact numbers, delivery addresses, and order details. Orders with incomplete or unreachable phone numbers may be delayed or canceled.</p>

<h3>2. Pricing &amp; Product Availability</h3>
<p>All prices are listed in Bangladeshi Taka (BDT / ৳). While we strive to keep stock and pricing accurate in real time, in rare cases of stockout or pricing error, we reserve the right to contact you before dispatch or cancel the order with a full refund.</p>

<h3>3. Order Cancellation</h3>
<p>You may cancel an order before it has been dispatched by contacting our support team. Once a parcel is handed over to the courier, cancellation may not be possible.</p>

<h3>4. Intellectual Property</h3>
<p>All logos, product images, descriptions, and website content belong to the store owner and may not be copied or reused without written permission.</p>
HTML,
            ],
            [
                'slug' => 'faq',
                'title' => 'Frequently Asked Questions',
                'sort_order' => 7,
                'is_published' => true,
                'content' => <<<'HTML'
<h3>1. How do I place an order?</h3>
<p>Browse our products, select your preferred item/variant, click <strong>Add to Cart</strong> or <strong>Buy Now</strong>, enter your delivery details, and confirm your order.</p>

<h3>2. Do you offer Cash on Delivery (COD)?</h3>
<p>Yes, Cash on Delivery is available both inside Dhaka and across Bangladesh.</p>

<h3>3. How long does delivery take?</h3>
<p>Inside Dhaka deliveries typically take 24–48 hours, and outside Dhaka deliveries take 2–5 business days.</p>

<h3>4. Can I exchange or return a product?</h3>
<p>Yes, unused items in original packaging can be returned or exchanged within 7 days of delivery if there is a defect, damage, or size/item mismatch.</p>

<h3>5. How can I contact customer support?</h3>
<p>You can reach us anytime through our <a href="/contact">Contact Us</a> page or via the phone/WhatsApp support numbers listed in the header and footer.</p>
HTML,
            ],
        ];
    }

    public static function findBySlug(string $slug): ?array
    {
        $aliases = [
            'about' => 'about-us',
            'about-us' => 'about-us',
            'privacy' => 'privacy-policy',
            'privacy-policy' => 'privacy-policy',
            'terms-and-conditions' => 'terms',
            'terms' => 'terms',
            'refund' => 'refund-policy',
            'refund-policy' => 'refund-policy',
            'shipping' => 'shipping-policy',
            'shipping-policy' => 'shipping-policy',
            'payment' => 'payment-policy',
            'payment-policy' => 'payment-policy',
            'faq' => 'faq',
        ];

        $normalized = $aliases[strtolower(trim($slug))] ?? strtolower(trim($slug));

        foreach (self::all() as $page) {
            if ($page['slug'] === $normalized) {
                return $page;
            }
        }

        return null;
    }
}
