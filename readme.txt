=== ElevateStore for WooCommerce ===
Contributors: westerndeal, abdullah17
Tags: woocommerce, product code, barcode, bulk edit, product badges
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.0.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WooCommerce toolkit with product codes, barcodes, badges, delivery dates, invoices, cost and profit, bulk editing and WhatsApp chat.

== Description ==

ElevateStore for WooCommerce is a WooCommerce store management toolkit. Enable only the modules you need from WooCommerce > ElevateStore. Every module can be turned on or off on its own.

= Product Codes =

A product identifier separate from the WooCommerce SKU, for Simple, Variable, Grouped and External products and for variations.

* Add codes by hand or auto-generate them with product-type prefixes, including variations.
* Bulk generate, bulk delete and bulk edit codes from the Products list (prefix and number per product, or fill all variations in sequence).
* Search and filter products with or without a code. Duplicate codes are prevented and codes are validated.
* Show codes on product pages, cart, checkout, order details, order emails, invoices and packing slips, and in a Products admin column. Field and column labels can be customized.

= Barcode Generator =

* Barcodes from Product Codes for products and variations: Code 128, Code 39, EAN-13, EAN-8, UPC-A, UPC-E and QR Code.
* Preview on product and variation edit screens. Show on product pages, admin orders, invoices and packing slips.
* Bulk print barcode labels. Choose label text, type, human-readable text, product name and display locations.

= Product Badges =

* Manual badges (Sale, New, Featured, Bestseller, Low Stock, Out of Stock, Trending, Recently Added, custom text) and automatic badges based on product data, stock and sales. Each source can be switched on or off.
* Text or image badges, built-in or uploaded images, custom designs chosen in the Product and Variation editor.
* Control text and background color, design, size, position, animation and shadow.
* Show on shop pages, category pages, single product pages and related products.
* Schedule start and end date and time, following the WordPress timezone.

= Order Duplicator =

* Duplicate one or many orders from the Order Actions dropdown, the orders list or bulk actions.
* Copy items and order data. Optionally copy notes, coupons, fees and shipping.
* Choose the status of the copy: Draft, Pending payment or Processing.

= Delivery & Pickup Scheduling =

* Processing days, shipping days and automatic delivery date calculation. Disable weekdays.
* Interactive delivery date calendar. Let customers change the date and set how many previous days are allowed.
* Pickup date scheduling, switched on separately. Customers choose Delivery or Pickup at checkout.
* Quick Delivery options with charges.
* Show dates in the product page, cart, checkout, My Account, order details, admin order, emails and invoice or packing slip.

= WhatsApp Support =

* Floating WhatsApp button with number, label, tooltip and left or right position.
* Optional chat window with custom message and button text, customer opt-in and approval, and automatic opening after a delay or a number of pages.
* Notification bubble with custom text and delay.
* Pre-filled message with the placeholders {SITE}, {TITLE}, {HOME}, {URL} and {HREF}.
* Choose pages (product, shop, cart, checkout, general) and devices (mobile, desktop). Live preview in settings.

= PDF Invoices & Delivery Notes =

* Invoice and Delivery Note are enabled separately, each with its own title, number format and next number.
* Choose which order, customer, address, payment, shipping and product table fields appear, including Product Code, Barcode and delivery date and time.
* Store information, logo, color, footer, terms, return information, paper size and orientation, with live preview.
* Download from the order screen, bulk generate from the orders list, and customer access in My Account.
* Optional PDF email attachments: customer emails only, filter by order status, and download links in the email body.
* PDFs for emails are temporary files and are cleaned up automatically.

= Product Cost Price & Profit =

* Cost Price field (excluding tax) for products and variations, with a custom label and decimals. One cost can be set for all variations.
* Live profit, margin and markup on the product screen, with a custom profit template and tax inclusion setting.
* Edit cost in Quick Edit and Bulk Edit: set a value, or change by an amount or a percentage.
* The cost is saved on each order item, so later cost changes never alter old orders. Show item cost, total cost and gross profit in orders and in the orders list.
* WooCommerce Analytics: Cost, Profit and Margin in the Products, Categories, Orders and Revenue reports, summary cards and graph, with refunds included. Each report can be turned on or off, and Recalculate rebuilds the data.
* Add stock box with a weighted-average cost formula you can customize and validate, a live preview, restock history with delete and CSV download, and support for variations.

= Bulk Product Editor =

* One spreadsheet-style table for products and variations: edit name, image, status, categories, tags, brand, SKU, Product Code, prices, cost, tax class, stock, weight, dimensions, shipping class and descriptions.
* Search by name, SKU or Product Code. Filter by category, type, status and stock level. Sort and choose columns (each user keeps their own).
* Save all rows at once. Errors such as a duplicate SKU or a sale price above the regular price are highlighted, and unsaved changes are warned about.
* Bulk Edit selected products or all filtered results: set a value, change by an amount or percentage, find and replace, add a prefix or suffix, copy one field to another, or clear Product Codes. Preview first, confirm, and large edits run in batches.
* History tab with old and new value, reason, user and date, filters and a choice of date format. Undo a whole batch. Stock changes from orders, cancellations and refunds are recorded.
* Low stock, Out of stock and In stock badges, low stock and out of stock email alerts, a dashboard widget and usage statistics.
* Settings for columns, editable fields, page size, default sorting, batch size and who can edit (administrators, or administrators and shop managers).

Quick start: activate the plugin, open WooCommerce > ElevateStore, turn on a module, configure it and save. Test a feature on a product, order or checkout before using it on live customer orders.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/elevatestore-for-woocommerce/` directory, or install through the WordPress plugin installer.
2. Activate the plugin through the Plugins screen in WordPress.
3. Go to WooCommerce > ElevateStore.
4. Enable the required ElevateStore modules.
5. Configure your settings.

== Frequently Asked Questions ==

Before using a feature, enable it in WooCommerce > ElevateStore and save its settings. If a feature does not appear where expected, check both its main toggle and its display-location settings.

= Does this replace WooCommerce SKU? =

No. Product Code works separately from SKU.

= Does it support variable products? =

Yes. It supports variable products and variation-level product codes.

= Can I auto-generate product codes? =

Yes. Auto-generation can be enabled from plugin settings.

= Can I bulk generate product codes? =

Yes. Bulk actions are available in the WooCommerce products list.

= Can I bulk edit product codes, including variations? =

Yes. Select products in the WooCommerce Products list, choose Bulk actions > Edit, and enter a prefix and number for each product. For a variable product you can edit its own code and the code of each variation, or fill all variations in sequence from one starting number.

= Can I search products by product code? =

Yes. Product code search is supported in the admin products screen.

= Can I duplicate an order? =

Yes. Enable Order Duplicator in settings, then duplicate an order from the Order Actions dropdown, the orders list row action, or the bulk actions menu.

= Does the plugin generate barcodes? =

Yes. Enable Product Barcode in settings to generate barcodes from Product Codes. The plugin supports Code 128, Code 39, EAN-13, EAN-8, UPC-A, UPC-E, and QR Code. Barcodes can be displayed on supported product and admin locations and printed using the barcode label functionality.

= Is Product Badge available? =

Yes. Enable Product Badge in settings to add manual or automatic badges to products, choose supported display locations, customize badge text, designs, sizes, positions, animations, and shadows, use text or image badges, select custom badge designs, and schedule badge visibility.

= Does ElevateStore support Delivery Date & Time Scheduling? =

Yes. Enable Delivery Date & Time Scheduling to calculate available delivery dates and allow customers to select their preferred delivery date.

= Can I configure processing and shipping days? =

Yes. Processing days and shipping days can be configured from the Delivery Date & Time settings.

= Can I disable specific weekdays? =

Yes. Store administrators can disable specific weekdays so they are not available for delivery or pickup selection.

= Can customers change their delivery date? =

Yes. When the delivery date change option is enabled, customers can select another available delivery date from the date calendar.

= Does ElevateStore support pickup dates? =

Yes. Pickup Date & Time Scheduling can be enabled separately from delivery scheduling.

= Can customers choose Delivery or Pickup during checkout? =

Yes. Customers can select the available Delivery or Pickup option during checkout and select the corresponding date.

= Does ElevateStore support Quick Delivery? =

Yes. Quick Delivery options can be configured from the Delivery Date & Time settings.

= Does ElevateStore include WhatsApp chat for WooCommerce? =

Yes. Enable WhatsApp Support in WooCommerce > ElevateStore to add a floating WhatsApp button and optional chat window. You can configure your WhatsApp number, pre-filled message, button label, tooltip, position, notification bubble, and chat-window behavior.

= Can I choose where the WhatsApp button appears? =

Yes. You can configure visibility on product pages, the shop page, cart, checkout, and general pages. Separate controls are available for mobile and desktop devices.

= Can I customize the WhatsApp message? =

Yes. Set a default message that is pre-filled when customers open WhatsApp. Supported placeholders can insert your site name, current page title, home page address, or current page URL.

= Can the WhatsApp chat window open automatically? =

Yes. You can enable automatic opening and configure its delay and the minimum number of pages a visitor must view. This behavior is optional.

= Does ElevateStore generate invoice and delivery note PDFs? =

Yes. Enable the Invoice & Delivery Note module, then enable Invoice and/or Delivery Note separately. Supported WooCommerce orders can then use the configured PDF documents.

= Why is a barcode or Product Code missing from an invoice? =

For fields supported by the invoice template, check that the Invoice & Delivery Note module and Invoice document are enabled. Then enable the Product Code or Product Barcode module, turn on its Invoice / Packing Slip display location, and enable the field in the invoice settings. The fields available on the Delivery Note can differ from those available on the Invoice.

= Why is the delivery date or time missing from an invoice or delivery note? =

Enable Delivery Date & Time Scheduling and delivery-date scheduling, turn on its Invoice / Packing Slip display location, and enable the delivery date/time option in the document settings. The document itself must also be enabled.

= Can I attach invoice and delivery note PDFs to WooCommerce emails? =

Yes. Go to WooCommerce > ElevateStore > Invoice & Delivery Note, enable the Invoice PDF and/or Delivery Note PDF option in Email Attachments, and save the settings. The main module and the corresponding document must also be enabled. Temporary email PDF files are stored in `wp-content/uploads/esfw-email-pdfs/` when writable and old files are cleaned when the PDF generation cleanup next runs.

= Are generated PDF files permanently saved? =

No. The plugin stores document details in a custom database table, but email attachment PDFs are temporary files. Normal invoice and delivery note viewing does not mean a permanent PDF archive is created. Keep separate backups if permanent document retention is required.

= Can PDF attachments be sent only to customers? =

Yes. Enable Customer emails only to exclude admin and other internal emails.

= Can PDF attachments depend on order status? =

Yes. Select one or more order statuses in Email Attachments. If no status is selected, attachments are not restricted by status.

= Are email download links the same as PDF attachments? =

No. Download links appear in the email body. PDF attachment settings control the actual PDF files attached to the email.


== Screenshots ==

1. Plugin settings page
2. Product code field in product editor
3. Product code shown on frontend
4. Bulk actions
5. Product filters
6. Order Duplicator settings and order actions
7. Product Barcode preview and printable labels
8. Product Badge settings
9. Delivery Date & Time settings
10. Delivery date calendar
11. Pickup Date & Time settings
12. Delivery and Pickup selector during checkout
13. Quick Delivery settings
14. Delivery and Pickup information in order summary
15. WhatsApp Support settings and floating button
16. WhatsApp Chat Window and live preview

== Changelog ==

= 1.0.6 = 12 December 2026

* Added: Invoice and Delivery Note PDF generation with separate document settings.
* Added: Invoice and Delivery Note number formats, display options, live preview, and PDF download support.
* Added: Optional PDF email attachments with customer-email-only control, order-status filtering, and email download links.
* Added: Multiple language translation support for improved plugin accessibility.
* Improved: Delivery note Product Code display now respects its own document setting and the Product Code module/display-location settings.
* Updated: Documentation for Invoice & Delivery Note display requirements and PDF email attachment behavior.
* Added: Product Cost Price module with a Cost Price field, live profit overview, variation cost, and Quick Edit and Bulk Edit support.
* Added: Order item cost and profit information in WooCommerce orders.
* Added: Cost, Profit and Margin columns, summary cards and totals in WooCommerce Analytics (Products, Categories, Orders and Revenue).
* Added: Stock Management with an Add stock box, automatic cost recalculation, and a customizable cost formula.
* Added: Cost formula validation. A wrong formula is not saved.
* Added: Live Cost Price preview and formula tooltip while adding stock.
* Added: Restock history with scroll, delete and CSV download.
* Added: Bulk Edit for Product Codes in the WooCommerce Products list.
* Added: Bulk Edit support for Simple, Variable, Grouped and External products.
* Added: Bulk Edit of variation codes for Variable products, with a helper row to fill all variations in sequence.
* Added: Live preview and duplicate code warning in the Bulk Edit panel.
* Improved: Plugin data is removed on uninstall.
* Added: Bulk Product Editor module to edit many products in one table, with search, filters, sorting and a choice of columns.
* Added: Inline editing of products and variations with Save all changes, and highlighted rows for errors such as a duplicate SKU.
* Added: Bulk Edit with preview and confirmation: set a value, increase or decrease by an amount or percentage, find and replace, prefix or suffix, copy a field, and clear Product Codes.
* Added: History tab that records every change with old value, new value, reason, user and date, with a choice of date format.
* Added: Undo batch to restore the old values of a whole bulk edit or save.
* Added: Stock changes from orders, cancellations and refunds are recorded in History.
* Added: Low stock and out of stock email alerts, and a dashboard widget for low and out of stock products.
* Added: Settings for columns, editable fields, products per page, default sorting and who can edit.

= 1.0.5 = 26 September 2026

* Added: Product Code generation now automatically detects the selected product type when creating a new product.
* Improved: New Product Codes now use the configured prefix for the selected product type, including Simple, Variable, Grouped, and External/Affiliate products.
* Improved: Updated the Automatic Product Code setting name to make its purpose clearer.
* Added: Delivery Date & Time Scheduling functionality.
* Added: Configurable processing and shipping days for delivery date calculation.
* Added: Delivery date calendar with configurable available and disabled weekdays.
* Added: Delivery date change functionality.
* Added: Pickup Date & Time Scheduling.
* Added: Delivery and Pickup selection during checkout.
* Added: Quick Delivery options with configurable delivery charges.
* Added: Delivery and Pickup display locations.
* Improved: Delivery and pickup dates are synchronized with the checkout order summary.
* Improved: Delivery and pickup date selections are saved with the order.
* Added: WhatsApp Support module with customizable floating button and Chat Window.
* Added: WhatsApp contact number, button text, tooltip text, and button position settings.
* Added: WhatsApp Chat Window with customizable chat message and Chat Button text.
* Added: Customer opt-in and approval settings for WhatsApp conversations.
* Added: Auto Open with configurable delay and minimum pages visited.
* Added: WhatsApp Notification Bubble with customizable text and display delay.
* Added: WhatsApp page visibility settings for product, shop, cart, checkout, and general pages.
* Added: Mobile and desktop visibility controls for WhatsApp.
* Added: WhatsApp live preview for Floating Button and Chat Window.
* Added: Real-time live preview updates for WhatsApp settings.

= 1.0.4 = 22 August 2026

* Added: Custom Badge Design selection to the Product and Variation edit screens.
* Added: Badge Design grid for selecting and configuring custom badge designs directly from the product editor.
* Added: Saved custom badge design selections for products and variations.
* Added: Settings link to the active plugin row on the WordPress Plugins page, allowing quick access to the ElevateStore settings page.
* Improved: Frontend badges now use the selected custom badge design correctly.
* Improved: Custom badge text, badge size, appearance, and selected design work together correctly.
* Improved: Badge Design settings and frontend rendering for consistent badge appearance.
* Improved: Barcode generation, preview, and document display reliability.
* Added: Additional Product Code management controls for efficient bulk administration.
* Fixed: Badge Scheduling now evaluates the complete Start Date + Start Time and End Date + End Time for precise badge activation and expiration.
* Fixed: Badge Scheduling now follows the WordPress site timezone configured under Settings > General > Timezone.
* Changed: Badge Scheduling status now uses Enable and Disable options.
* Added: A timezone notice showing the configured WordPress timezone and current time.
* Removed: Search Results, Upsells, and Cross-sells from the supported Product Badge display locations.
* Changed: Badge preview images are no longer displayed on Product or Variation edit screens; badges are rendered on the frontend.

= 1.0.3 = 1 August 2026

* Initial release.
* Added Advanced Product Code functionality with bulk generation, deletion, filtering, search, and variation support.
* Added Order Duplicator with individual and bulk order duplication and configurable duplication options.
* Added Product Barcode Generator with multiple barcode formats, product and variation previews, frontend display, and printable barcode labels.
* Added Product Badge functionality with text badges, image badges, built-in badge designs, custom badge images, and live customization options.
* Improved module settings and overall plugin usability.
* Updated plugin branding and metadata.
* Fixed various initial bugs and compatibility issues.