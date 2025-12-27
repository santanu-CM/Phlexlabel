# Phlex Theme - Hello Elementor Child

A comprehensive WordPress child theme built on Hello Elementor, featuring WooCommerce, Dokan marketplace, and auction functionality integration.

## Theme Information

- **Theme Name:** Hello Elementor Child (Phlex)
- **Version:** 2.0.0
- **Author:** Phlex Label
- **Template:** hello-elementor
- **Requires PHP:** 8.4
- **Requires WordPress:** 6.0+
- **Text Domain:** phlex-theme
- **License:** GPL-2.0-or-later

## Overview

This child theme extends Hello Elementor with extensive customizations for:
- WooCommerce e-commerce functionality
- Dokan multi-vendor marketplace features
- Auction bidding system
- Vendor/reseller verification workflow
- Reseller product management
- Order management for vendors
- Payment and withdrawal management
- User messaging system

## Plugin Dependencies

### Required Plugins

1. **WooCommerce** (v10.4.3+)
   - Core e-commerce functionality
   - Order management
   - Product catalog

2. **Dokan Lite** (v4.2.4+)
   - Multi-vendor marketplace functionality
   - Vendor dashboard
   - Commission management
   - Withdrawal system

3. **Dokan Pro** (v4.2.1+)
   - Advanced vendor features
   - Additional payment methods
   - Enhanced reporting

### Optional Plugins

1. **WooCommerce Simple Auctions**
   - Auction bidding functionality
   - Bid management
   - Auction product type support

2. **Advanced Shipment Tracking for WooCommerce** (v3.8.9+)
   - Shipment tracking integration
   - Order tracking functionality

## Folder Structure

```
hello-elementor-child-1/
├── inc/                              # Core theme classes
│   ├── class-admin-handler.php       # Admin panel customizations
│   ├── class-ajax-handler.php        # AJAX request handlers
│   ├── class-auction-handler.php     # Auction functionality
│   ├── class-autoloader.php          # PSR-4 autoloader
│   ├── class-dokan-handler.php       # Dokan marketplace customizations
│   ├── class-email-handler.php       # Email notifications
│   ├── class-incoming-orders-handler.php  # Vendor order management
│   ├── class-media-handler.php       # Media upload handling
│   ├── class-messages-handler.php    # User messaging system
│   ├── class-payment-handler.php     # Payment settings management
│   ├── class-resell-items-handler.php     # Reseller product management
│   ├── class-resell-payment-handler.php   # Reseller withdrawal management
│   ├── class-scripts-handler.php     # Script and style enqueuing
│   ├── class-shortcodes.php          # Custom shortcodes
│   ├── class-theme-setup.php         # Theme initialization
│   ├── class-user-handler.php        # User management and authentication
│   └── class-woocommerce-handler.php # WooCommerce customizations
│
├── woocommerce/                      # WooCommerce template overrides
│   ├── checkout/
│   │   └── thankyou.php              # Thank you page customization
│   ├── dokan/
│   │   └── dokan-product-listing-published.php
│   ├── myaccount/                    # My Account page templates
│   │   ├── dashboard.php             # Account dashboard
│   │   ├── incoming-orders.php       # Vendor incoming orders list
│   │   ├── incoming-order-details.php # Order details page
│   │   ├── my-auctions.php           # User auctions list
│   │   ├── my-messages.php           # User messages
│   │   ├── navigation.php            # Custom navigation menu
│   │   ├── payment-settings.php      # Payment configuration
│   │   ├── resell-items.php          # Reseller products list
│   │   ├── resell-items-edit.php     # Edit reseller product
│   │   ├── resell-payment.php        # Withdrawal dashboard
│   │   ├── resell-payment-dashboard.php # Payment dashboard template
│   │   ├── resell-payment-requests.php  # Withdrawal requests listing
│   │   ├── resell-payment-status-listing.php # Status filter template
│   │   └── view-order.php            # Single order view
│   ├── orders.php                    # Orders listing
│   └── single-product/
│       └── tabs/
│           └── auction-history.php   # Auction bid history
│
├── woocommerce-simple-auctions/      # Auction plugin templates
│   └── single-product/
│       └── auction-bid-form.php      # Auction bidding form
│
├── dokan/                            # Dokan template overrides
│   ├── account/
│   │   ├── become-a-vendor-section.php
│   │   └── update-customer-to-vendor.php
│   ├── dashboard/
│   │   └── edit-account.php          # Vendor account edit
│   ├── global/
│   │   ├── dashboard-nav.php         # Dashboard navigation
│   │   └── seller-registration-form.php
│   ├── orders/
│   │   ├── date-export.php           # Order export
│   │   └── listing.php               # Orders listing
│   ├── products/
│   │   ├── edit-product-single.php   # Product editor
│   │   ├── listing-filter.php        # Product filters
│   │   ├── products-listing.php      # Products list
│   │   └── products-listing-row.php  # Product row template
│   ├── settings/
│   │   ├── social.php                # Social profiles
│   │   └── store-form.php            # Store settings
│   ├── store-header.php              # Store header
│   ├── store-header-times.php        # Store hours
│   ├── store-lists-filter.php        # Store filters
│   ├── store-lists-loop.php          # Store listing loop
│   └── vendor-verification/
│       └── verification.php          # Verification form
│
├── css/                              # Stylesheets
│   └── frontend.css                  # Frontend custom styles
│
├── js/                               # JavaScript files
│   ├── admin.js                      # Admin scripts
│   └── frontend.js                   # Frontend scripts
│
├── partials/                         # Reusable template parts
│   ├── js/                           # JavaScript partials
│   │   ├── check-verification-form.js
│   │   ├── custom-dokan-stores.js
│   │   ├── custom-script.js
│   │   └── dashboard-ajax.js
│   ├── latest-auction-item.php
│   ├── no-auction-items.php
│   ├── no-recent-products.php
│   └── recent-products.php
│
├── assets/                           # Additional assets
│   └── js/                           # Asset JavaScript files
│
├── functions.php                     # Main theme file
├── style.css                         # Theme stylesheet
├── admin-style.css                   # Admin panel styles
└── README.md                         # This file
```

## Functional Overview

### Core Classes

#### Theme_Setup (`class-theme-setup.php`)
- Theme initialization and setup
- Theme support registration
- Image size definitions
- Navigation menu registration

#### Autoloader (`class-autoloader.php`)
- PSR-4 autoloader implementation
- Automatic class file loading
- Namespace-based file discovery

### WooCommerce Integration

#### Woocommerce_Handler (`class-woocommerce-handler.php`)
- Product display customizations
- Add to cart button modifications
- Pricing display adjustments
- Product meta field handling
- Order status management
- Resold product handling
- Conditional tracking information display
- Custom My Account navigation structure

#### Incoming_Orders_Handler (`class-incoming-orders-handler.php`)
- Vendor incoming orders management
- Order status updates
- Order details display
- Shipment tracking integration
- Reseller earnings calculation
- Order item meta filtering

#### Payment_Handler (`class-payment-handler.php`)
- Payment settings management
- Payment method configuration
- Payment setup notifications

### Dokan Marketplace Integration

#### Dokan_Handler (`class-dokan-handler.php`)
- Vendor verification workflow
- Product field customizations
- Store management features
- Vendor product quantity management
- Social profile customizations
- Text translations
- Profile completeness modifications
- Store sorting functionality
- Product creation restrictions for unverified vendors

#### Resell_Items_Handler (`class-resell-items-handler.php`)
- Reseller product management
- Product listing and editing
- Image upload handling
- Product meta management
- Purchasable product validation

#### Resell_Payment_Handler (`class-resell-payment-handler.php`)
- Withdrawal dashboard
- Withdrawal requests listing
- Payment balance display
- Payment methods management
- Status filtering (pending, approved, cancelled)
- Access control (verified resellers only)

### Auction Functionality

#### Auction_Handler (`class-auction-handler.php`)
- User auction listings
- Auction bid management
- Auction status tracking
- Payment workflow for won auctions
- Product creation from auctions
- Auction product conversion

### User Management

#### User_Handler (`class-user-handler.php`)
- User registration customizations
- Account settings management
- Profile editing
- Social profiles integration
- Verification form handling
- Password validation

#### Messages_Handler (`class-messages-handler.php`)
- User messaging system
- Message display and management
- Notification handling

### Admin Features

#### Admin_Handler (`class-admin-handler.php`)
- Admin panel customizations
- User verification management
- Verification status columns
- Media library enhancements
- Vendor verification approval/rejection
- Email notifications for verification
- Reseller verification admin interface

### Email System

#### Email_Handler (`class-email-handler.php`)
- Email template customizations
- Vendor error message translations
- Email content modifications

### Media Management

#### Media_Handler (`class-media-handler.php`)
- Media upload handling
- File type restrictions
- Upload context tracking

### Scripts & Styles

#### Scripts_Handler (`class-scripts-handler.php`)
- Script enqueuing
- Style enqueuing
- Conditional script loading
- Vendor-specific scripts

### AJAX Handling

#### Ajax_Handler (`class-ajax-handler.php`)
- AJAX request processing
- Form submissions
- Dynamic content loading

### Shortcodes

#### Shortcodes (`class-shortcodes.php`)
- Custom shortcode definitions
- Content display shortcodes
- Integration with theme features

## Key Features

### 1. Reseller Verification System
- Verification request submission
- Admin approval/rejection workflow
- Automatic vendor conversion upon approval
- Email notifications

### 2. Reseller Product Management
- Product listing and editing
- Image upload and management
- Product meta fields
- Stock management

### 3. Order Management
- Incoming orders for vendors
- Order status updates
- Shipment tracking integration
- Earnings breakdown
- Order details display

### 4. Payment & Withdrawal
- Withdrawal dashboard
- Payment balance tracking
- Withdrawal request management
- Payment method configuration
- Status filtering

### 5. Auction Integration
- User auction listings
- Bid tracking
- Payment processing for won auctions
- Product conversion from auctions

### 6. Custom My Account Structure
- Hierarchical navigation menu
- Resell section with sub-items
- Payment section for verified resellers
- Custom endpoint registration

### 7. Shipment Tracking
- Integration with Advanced Shipment Tracking plugin
- Conditional display based on product meta
- Tracking information for vendors and customers

## Installation

1. **Install Parent Theme**
   - Install and activate "Hello Elementor" theme

2. **Install Child Theme**
   - Upload `hello-elementor-child-1` folder to `/wp-content/themes/`
   - Activate the child theme from Appearance > Themes

3. **Install Required Plugins**
   - WooCommerce
   - Dokan Lite
   - Dokan Pro (recommended)

4. **Install Optional Plugins**
   - WooCommerce Simple Auctions (for auction functionality)
   - Advanced Shipment Tracking for WooCommerce (for tracking features)

5. **Configure Settings**
   - Set up WooCommerce store settings
   - Configure Dokan marketplace settings
   - Set up payment methods
   - Configure withdrawal settings

## Development Notes

### Code Standards
- PHP 8.4 with strict types
- PSR-4 autoloading
- Singleton pattern for handler classes
- Namespace: `Phlex_Theme`

### Template Hierarchy
- WooCommerce templates: `woocommerce/`
- Dokan templates: `dokan/`
- Auction templates: `woocommerce-simple-auctions/`

### Hooks & Filters
- Extensive use of WordPress hooks
- WooCommerce filters and actions
- Dokan hooks for marketplace features
- Custom filters for theme-specific functionality

### JavaScript
- Consolidated frontend scripts in `js/frontend.js`
- jQuery dependencies
- AJAX handlers for dynamic functionality

### CSS
- Frontend styles in `css/frontend.css`
- Admin styles in `admin-style.css`
- Responsive design considerations

## Support

For issues, feature requests, or contributions, please contact the development team.

## License

This theme is licensed under GPL-2.0-or-later, same as WordPress.

