# API and route reference

Aurelle is a server-rendered Laravel application: there is no separate JSON API package. The
routes below are what the storefront, the admin and the payment providers call. Pages answer
with HTML; the bag, search, wishlist and admin helpers answer with JSON when asked
(`Accept: application/json`, as the store's own scripts do).

Generated from `php artisan route:list --json`. Every storefront route also exists under `/ar/…`
for Arabic (route names prefixed `ar.`). The admin lives under `/admin` (`ADMIN_PATH` can change it).

**Who may call it:** *public* = anyone (writes are rate-limited and CSRF-protected),
*customer* = a signed-in customer, and the data is always the customer's own,
*admin* = a signed-in admin, with the role checked per screen (`app/Http/Middleware/AuthorizeAdminArea.php`).

## Storefront

| Method | Path | Name | Who | Rate limit | Controller |
| --- | --- | --- | --- | --- | --- |
| GET | `/` | home | public |  | `Storefront\HomeController` |
| GET | `/account` | account.dashboard | customer |  | `Storefront\Account\DashboardController` |
| GET | `/account/addresses` | account.addresses | customer |  | `Storefront\Account\AddressController@index` |
| POST | `/account/addresses` | account.addresses.store | customer |  | `Storefront\Account\AddressController@store` |
| GET | `/account/addresses/new` | account.addresses.create | customer |  | `Storefront\Account\AddressController@create` |
| PUT | `/account/addresses/{address}` | account.addresses.update | customer |  | `Storefront\Account\AddressController@update` |
| DELETE | `/account/addresses/{address}` | account.addresses.destroy | customer |  | `Storefront\Account\AddressController@destroy` |
| POST | `/account/addresses/{address}/default` | account.addresses.default | customer |  | `Storefront\Account\AddressController@makeDefault` |
| GET | `/account/addresses/{address}/edit` | account.addresses.edit | customer |  | `Storefront\Account\AddressController@edit` |
| GET | `/account/orders` | account.orders | customer |  | `Storefront\OrderController@index` |
| POST | `/account/orders/{order}/reorder` | account.orders.reorder | customer | 20,1,account-orders-reorder | `Storefront\OrderController@reorder` |
| GET | `/account/payment-methods` | account.cards | customer |  | `Storefront\Account\ExtrasController@cards` |
| DELETE | `/account/payment-methods/{card}` | account.cards.destroy | customer | 10,1,cards | `Storefront\Account\ExtrasController@removeCard` |
| GET | `/account/points` | account.points | customer |  | `Storefront\Account\ExtrasController@points` |
| GET | `/account/profile` | account.profile | customer |  | `Storefront\Account\ProfileController@show` |
| PUT | `/account/profile` | account.profile.update | customer | forms | `Storefront\Account\ProfileController@update` |
| GET | `/account/reviews` | account.reviews | customer |  | `Storefront\Account\ExtrasController@reviews` |
| GET | `/account/wishlist` | account.wishlist | customer |  | `Storefront\Account\ExtrasController@wishlist` |
| GET | `/auth/google/callback` | auth.google.callback | public | 20,1,social-login | `Storefront\SocialLoginController@google` |
| GET | `/auth/{provider}` | auth.social | public | 20,1,social-login | `Storefront\SocialLoginController@redirect` |
| GET | `/brands` | brands | public |  | `Storefront\BrandController@index` |
| GET | `/brands/{slug}` | brands.show | public |  | `Storefront\BrandController@show` |
| GET | `/cart` | cart | public |  | `Storefront\CartController@show` |
| POST | `/cart/discount` | cart.discount | public | 60,1,cart | `Storefront\CartController@applyDiscount` |
| DELETE | `/cart/discount` | cart.discount.remove | public | 60,1,cart | `Storefront\CartController@removeDiscount` |
| GET | `/cart/drawer` | cart.drawer | public |  | `Storefront\CartController@drawer` |
| POST | `/cart/gift` | cart.gift | public | 30,1,bag-gift | `Storefront\BagExtrasController@gift` |
| POST | `/cart/items` | cart.add | public | 60,1,cart | `Storefront\CartController@store` |
| POST | `/cart/items/many` | cart.add-many | public | 30,1,bag-many | `Storefront\BagExtrasController@addMany` |
| PATCH | `/cart/items/{item}` | cart.update | public | 60,1,cart | `Storefront\CartController@update` |
| DELETE | `/cart/items/{item}` | cart.remove | public | 60,1,cart | `Storefront\CartController@destroy` |
| POST | `/cart/points` | cart.points | public | 30,1,bag-points | `Storefront\BagExtrasController@points` |
| GET | `/cart/restore/{cart}` | cart.restore | public |  | `Storefront\ReminderController@restore` |
| GET | `/checkout` | checkout | public |  | `Storefront\CheckoutController@show` |
| POST | `/checkout` | checkout.store | public | 10,1,checkout-store | `Storefront\CheckoutController@store` |
| GET | `/checkout/complete/{token}` | checkout.complete | public |  | `Storefront\CheckoutController@complete` |
| POST | `/checkout/email` | checkout.email | public | 20,1,checkout-email | `Storefront\ReminderController@rememberEmail` |
| GET | `/checkout/paypal/{token}` | checkout.paypal | public |  | `PayPalController@back` |
| GET | `/checkout/tabby/{token}` | checkout.tabby | public |  | `TabbyController@back` |
| GET | `/collections/{slug}` | collections.show | public |  | `Storefront\CollectionController@show` |
| GET | `/combos` | combos | public |  | `Storefront\ComboController@index` |
| POST | `/combos/{combo}/add` | combos.add | public | 30,1,combo-add | `Storefront\ComboController@add` |
| POST | `/currency` | currency.switch | public | 30,1,currency-switch | `Storefront\CurrencyController` |
| GET | `/custom-order` | custom-order | public |  | `Storefront\CustomOrderController@show` |
| POST | `/custom-order` | custom-order.store | public | forms | `Storefront\CustomOrderController@store` |
| GET | `/emails/unsubscribe` | emails.unsubscribe | public |  | `Storefront\ReminderController@unsubscribe` |
| GET | `/forgot-password` | password.request | customer |  | `Storefront\Auth\PasswordController@request` |
| POST | `/forgot-password` | password.email | customer | forms | `Storefront\Auth\PasswordController@email` |
| GET | `/journal` | journal | public |  | `Storefront\JournalController@index` |
| GET | `/journal/{slug}` | journal.show | public |  | `Storefront\JournalController@show` |
| GET | `/landing.html` |  | public |  | `Closure` |
| GET | `/landing/{path?}` | landing | public |  | `LandingController` |
| GET | `/login` | login | customer |  | `Storefront\Auth\LoginController@create` |
| POST | `/login` | login.store | customer |  | `Storefront\Auth\LoginController@store` |
| POST | `/logout` | logout | customer |  | `Storefront\Auth\LoginController@destroy` |
| POST | `/newsletter` | newsletter.subscribe | public | 6,1,newsletter-subscribe | `Storefront\NewsletterController@store` |
| GET | `/offers` | offers | public |  | `Closure` |
| GET | `/orders/{token}` | orders.show | public | 60,1,orders-show | `Storefront\OrderController@show` |
| GET | `/orders/{token}/invoice` | orders.invoice | public | 60,1,orders-invoice | `Storefront\OrderController@invoice` |
| POST | `/orders/{token}/pay` | orders.pay | public | 10,1,orders-pay | `Storefront\OrderController@pay` |
| GET | `/orders/{token}/return` | returns.create | public | 60,1,returns-create | `Storefront\ReturnController@create` |
| POST | `/orders/{token}/return` | returns.store | public | forms | `Storefront\ReturnController@store` |
| GET | `/pages/{slug}` | pages.show | public |  | `Storefront\PageController@show` |
| POST | `/pages/{slug}/contact` | pages.contact | public | forms | `Storefront\PageController@contact` |
| GET | `/password` | store.password | public |  | `StorePasswordController@show` |
| POST | `/password` | store.password.unlock | public | 6,1,store-password-unlock | `StorePasswordController@unlock` |
| GET | `/products/{slug}` | products.show | public |  | `Storefront\ProductController@show` |
| GET | `/products/{slug}/quick` | products.quick | public | 60,1,quick-view | `Storefront\ProductController@quick` |
| POST | `/products/{slug}/reviews` | reviews.store | customer | forms | `Storefront\ReviewController@store` |
| GET | `/register` | register | customer |  | `Storefront\Auth\RegisterController@create` |
| POST | `/register` | register.store | customer | forms | `Storefront\Auth\RegisterController@store` |
| POST | `/reset-password` | password.store | customer | forms | `Storefront\Auth\PasswordController@update` |
| GET | `/reset-password/{token}` | password.reset | customer |  | `Storefront\Auth\PasswordController@reset` |
| GET | `/robots.txt` | robots | public |  | `SeoController@robots` |
| GET | `/search` | search | public |  | `Storefront\SearchController` |
| GET | `/search/suggest` | search.suggest | public | 60,1,search-suggest | `Storefront\SearchController@suggest` |
| GET | `/shop` | shop | public |  | `Storefront\CollectionController@all` |
| GET | `/sitemap.xml` | sitemap | public |  | `SeoController@sitemap` |
| POST | `/stock-alerts` | stock-alerts.store | public | 10,1,stock-alerts-store | `Storefront\StockAlertController@store` |
| GET | `/stock-alerts/{token}/cancel` | stock-alerts.cancel | public |  | `Storefront\StockAlertController@destroy` |
| GET | `/track-order` | track-order | public |  | `Storefront\TrackOrderController@show` |
| POST | `/track-order` | track-order.lookup | public | 10,1,track-order-lookup | `Storefront\TrackOrderController@lookup` |
| GET | `/up` |  | public |  | `Closure` |
| POST | `/webhooks/paypal` | webhooks.paypal | public | 120,1,paypal-webhook | `PayPalController@webhook` |
| POST | `/webhooks/sign-in/apple` | auth.apple.callback | public | 20,1,social-login | `Storefront\SocialLoginController@apple` |
| POST | `/webhooks/stripe` | webhooks.stripe | public |  | `StripeWebhookController` |
| POST | `/webhooks/tabby` | webhooks.tabby | public | 120,1,webhooks-tabby | `TabbyController@webhook` |
| GET | `/wishlist` | wishlist | public |  | `Storefront\WishlistController@index` |
| POST | `/wishlist/{product}` | wishlist.toggle | public | 60,1,cart | `Storefront\WishlistController@toggle` |

## Payment webhooks

See **docs/webhooks.md**.

## Admin

All behind `auth:admin`; writes also need the right role. Grouped by area.

### (home)

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin` | admin.dashboard | `Admin\DashboardController` |

### account

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/account` | admin.account.edit | `Admin\AccountController@edit` |
| PUT | `/admin/account` | admin.account.update | `Admin\AccountController@update` |
| PUT | `/admin/account/password` | admin.account.password | `Admin\AccountController@updatePassword` |

### activity

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/activity` | admin.activity | `Admin\Insights\ActivityController` |

### admins

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/admins` | admin.admins.index | `Admin\Team\AdminUserController@index` |
| POST | `/admin/admins` | admin.admins.store | `Admin\Team\AdminUserController@store` |
| GET | `/admin/admins/create` | admin.admins.create | `Admin\Team\AdminUserController@create` |
| PUT|PATCH | `/admin/admins/{admin}` | admin.admins.update | `Admin\Team\AdminUserController@update` |
| DELETE | `/admin/admins/{admin}` | admin.admins.destroy | `Admin\Team\AdminUserController@destroy` |
| GET | `/admin/admins/{admin}/edit` | admin.admins.edit | `Admin\Team\AdminUserController@edit` |
| POST | `/admin/admins/{admin}/invite` | admin.admins.resend | `Admin\Team\AdminUserController@resend` |

### analytics

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/analytics` | admin.analytics | `Admin\Insights\AnalyticsController` |
| GET | `/admin/analytics/traffic` | admin.traffic | `Admin\Insights\TrafficController@index` |
| GET | `/admin/analytics/traffic/live` | admin.traffic.live | `Admin\Insights\TrafficController@live` |

### articles

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/articles` | admin.articles.index | `Admin\Content\ArticleController@index` |
| POST | `/admin/articles` | admin.articles.store | `Admin\Content\ArticleController@store` |
| GET | `/admin/articles/categories` | admin.article-categories.index | `Admin\Content\ArticleCategoryController@index` |
| POST | `/admin/articles/categories` | admin.article-categories.store | `Admin\Content\ArticleCategoryController@store` |
| PUT | `/admin/articles/categories/{category}` | admin.article-categories.update | `Admin\Content\ArticleCategoryController@update` |
| DELETE | `/admin/articles/categories/{category}` | admin.article-categories.destroy | `Admin\Content\ArticleCategoryController@destroy` |
| GET | `/admin/articles/create` | admin.articles.create | `Admin\Content\ArticleController@create` |
| PUT|PATCH | `/admin/articles/{article}` | admin.articles.update | `Admin\Content\ArticleController@update` |
| DELETE | `/admin/articles/{article}` | admin.articles.destroy | `Admin\Content\ArticleController@destroy` |
| GET | `/admin/articles/{article}/edit` | admin.articles.edit | `Admin\Content\ArticleController@edit` |

### banners

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/banners` | admin.banners.index | `Admin\Content\BannerController@index` |
| POST | `/admin/banners` | admin.banners.store | `Admin\Content\BannerController@store` |
| GET | `/admin/banners/create` | admin.banners.create | `Admin\Content\BannerController@create` |
| PUT|PATCH | `/admin/banners/{banner}` | admin.banners.update | `Admin\Content\BannerController@update` |
| DELETE | `/admin/banners/{banner}` | admin.banners.destroy | `Admin\Content\BannerController@destroy` |
| GET | `/admin/banners/{banner}/edit` | admin.banners.edit | `Admin\Content\BannerController@edit` |

### brands

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/brands` | admin.brands.index | `Admin\Catalog\BrandController@index` |
| POST | `/admin/brands` | admin.brands.store | `Admin\Catalog\BrandController@store` |
| GET | `/admin/brands/create` | admin.brands.create | `Admin\Catalog\BrandController@create` |
| PUT|PATCH | `/admin/brands/{brand}` | admin.brands.update | `Admin\Catalog\BrandController@update` |
| DELETE | `/admin/brands/{brand}` | admin.brands.destroy | `Admin\Catalog\BrandController@destroy` |
| GET | `/admin/brands/{brand}/edit` | admin.brands.edit | `Admin\Catalog\BrandController@edit` |

### categories

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/categories` | admin.categories.index | `Admin\Catalog\CategoryController@index` |
| POST | `/admin/categories` | admin.categories.store | `Admin\Catalog\CategoryController@store` |
| GET | `/admin/categories/create` | admin.categories.create | `Admin\Catalog\CategoryController@create` |
| PUT|PATCH | `/admin/categories/{category}` | admin.categories.update | `Admin\Catalog\CategoryController@update` |
| DELETE | `/admin/categories/{category}` | admin.categories.destroy | `Admin\Catalog\CategoryController@destroy` |
| GET | `/admin/categories/{category}/edit` | admin.categories.edit | `Admin\Catalog\CategoryController@edit` |

### combos

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/combos` | admin.combos.index | `Admin\Catalog\ComboController@index` |
| POST | `/admin/combos` | admin.combos.store | `Admin\Catalog\ComboController@store` |
| GET | `/admin/combos/create` | admin.combos.create | `Admin\Catalog\ComboController@create` |
| PUT|PATCH | `/admin/combos/{combo}` | admin.combos.update | `Admin\Catalog\ComboController@update` |
| DELETE | `/admin/combos/{combo}` | admin.combos.destroy | `Admin\Catalog\ComboController@destroy` |
| GET | `/admin/combos/{combo}/edit` | admin.combos.edit | `Admin\Catalog\ComboController@edit` |

### concerns

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/concerns` | admin.concerns.index | `Admin\Catalog\ConcernController@index` |
| POST | `/admin/concerns` | admin.concerns.store | `Admin\Catalog\ConcernController@store` |
| GET | `/admin/concerns/create` | admin.concerns.create | `Admin\Catalog\ConcernController@create` |
| PUT|PATCH | `/admin/concerns/{concern}` | admin.concerns.update | `Admin\Catalog\ConcernController@update` |
| DELETE | `/admin/concerns/{concern}` | admin.concerns.destroy | `Admin\Catalog\ConcernController@destroy` |
| GET | `/admin/concerns/{concern}/edit` | admin.concerns.edit | `Admin\Catalog\ConcernController@edit` |

### customers

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/customers` | admin.customers.index | `Admin\Insights\CustomerController@index` |
| GET | `/admin/customers/{customer}` | admin.customers.show | `Admin\Insights\CustomerController@show` |
| PUT | `/admin/customers/{customer}/note` | admin.customers.note | `Admin\Insights\CustomerController@note` |
| POST | `/admin/customers/{customer}/points` | admin.customers.points | `Admin\Customers\RewardsController@adjust` |
| POST | `/admin/customers/{customer}/toggle` | admin.customers.toggle | `Admin\Insights\CustomerController@toggle` |

### discounts

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/discounts` | admin.discounts.index | `Admin\Marketing\DiscountController@index` |
| POST | `/admin/discounts` | admin.discounts.store | `Admin\Marketing\DiscountController@store` |
| GET | `/admin/discounts/create` | admin.discounts.create | `Admin\Marketing\DiscountController@create` |
| PUT|PATCH | `/admin/discounts/{discount}` | admin.discounts.update | `Admin\Marketing\DiscountController@update` |
| DELETE | `/admin/discounts/{discount}` | admin.discounts.destroy | `Admin\Marketing\DiscountController@destroy` |
| GET | `/admin/discounts/{discount}/edit` | admin.discounts.edit | `Admin\Marketing\DiscountController@edit` |

### enquiries

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/enquiries` | admin.enquiries.index | `Admin\Sales\EnquiryController@index` |
| GET | `/admin/enquiries/{enquiry}` | admin.enquiries.show | `Admin\Sales\EnquiryController@show` |
| PUT | `/admin/enquiries/{enquiry}` | admin.enquiries.update | `Admin\Sales\EnquiryController@update` |

### forgot-password

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/forgot-password` | admin.password.request | `Admin\Auth\PasswordController@request` |
| POST | `/admin/forgot-password` | admin.password.email | `Admin\Auth\PasswordController@email` |

### fulfillments

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| POST | `/admin/fulfillments/{fulfillment}/delivered` | admin.fulfillments.delivered | `Admin\Sales\OrderFlowController@delivered` |
| GET | `/admin/fulfillments/{fulfillment}/label` | admin.fulfillments.label | `Admin\Sales\ShipmentController@label` |

### inventory

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/inventory` | admin.inventory.index | `Admin\Catalog\InventoryController@index` |
| PUT | `/admin/inventory/threshold` | admin.inventory.threshold | `Admin\Catalog\InventoryController@threshold` |
| POST | `/admin/inventory/{variant}/adjust` | admin.inventory.adjust | `Admin\Catalog\InventoryController@adjust` |

### locale

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| POST | `/admin/locale` | admin.locale | `Admin\LocaleController` |

### login

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/login` | admin.login | `Admin\Auth\LoginController@create` |
| POST | `/admin/login` | admin.login.store | `Admin\Auth\LoginController@store` |

### logout

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| POST | `/admin/logout` | admin.logout | `Admin\Auth\LoginController@destroy` |

### media

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/media` | admin.media.index | `Admin\Catalog\MediaController@index` |
| POST | `/admin/media` | admin.media.store | `Admin\Catalog\MediaController@store` |
| PUT | `/admin/media/{media}` | admin.media.update | `Admin\Catalog\MediaController@update` |
| DELETE | `/admin/media/{media}` | admin.media.destroy | `Admin\Catalog\MediaController@destroy` |

### menus

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/menus` | admin.menus.index | `Admin\Content\MenuController@index` |
| GET | `/admin/menus/{menu}` | admin.menus.edit | `Admin\Content\MenuController@edit` |
| POST | `/admin/menus/{menu}/items` | admin.menus.items.store | `Admin\Content\MenuController@storeItem` |
| PUT | `/admin/menus/{menu}/items/{item}` | admin.menus.items.update | `Admin\Content\MenuController@updateItem` |
| DELETE | `/admin/menus/{menu}/items/{item}` | admin.menus.items.destroy | `Admin\Content\MenuController@destroyItem` |

### online-store

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/online-store` | admin.online-store.themes | `Admin\OnlineStore\OnlineStoreController@themes` |
| GET | `/admin/online-store/code` | admin.online-store.code | `Admin\OnlineStore\OnlineStoreController@code` |
| PUT | `/admin/online-store/code` | admin.online-store.code.save | `Admin\OnlineStore\OnlineStoreController@saveCode` |
| POST | `/admin/online-store/code/versions/{version}` | admin.online-store.code.restore | `Admin\OnlineStore\OnlineStoreController@restoreCode` |
| GET | `/admin/online-store/customize` | admin.online-store.customize | `Admin\OnlineStore\OnlineStoreController@customize` |
| PUT | `/admin/online-store/customize` | admin.online-store.customize.save | `Admin\OnlineStore\OnlineStoreController@saveDraft` |
| DELETE | `/admin/online-store/customize` | admin.online-store.customize.discard | `Admin\OnlineStore\OnlineStoreController@discard` |
| POST | `/admin/online-store/customize/publish` | admin.online-store.customize.publish | `Admin\OnlineStore\OnlineStoreController@publish` |
| GET | `/admin/online-store/preferences` | admin.online-store.preferences | `Admin\OnlineStore\OnlineStoreController@preferences` |
| PUT | `/admin/online-store/preferences` | admin.online-store.preferences.save | `Admin\OnlineStore\OnlineStoreController@savePreferences` |
| GET | `/admin/online-store/preview` | admin.online-store.preview.start | `Admin\OnlineStore\OnlineStoreController@previewStart` |
| GET | `/admin/online-store/preview/exit` | admin.online-store.preview.exit | `Admin\OnlineStore\OnlineStoreController@previewExit` |
| GET | `/admin/online-store/theme-content` | admin.online-store.theme-content | `Admin\OnlineStore\ThemeContentController@edit` |
| PUT | `/admin/online-store/theme-content` | admin.online-store.theme-content.save | `Admin\OnlineStore\ThemeContentController@update` |

### orders

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/orders` | admin.orders.index | `Admin\Sales\OrderController@index` |
| POST | `/admin/orders/bulk` | admin.orders.bulk | `Admin\Sales\OrderController@bulk` |
| GET | `/admin/orders/create` | admin.draft-orders.create | `Admin\Sales\DraftOrderController@create` |
| POST | `/admin/orders/create` | admin.draft-orders.store | `Admin\Sales\DraftOrderController@store` |
| GET | `/admin/orders/create/customers` | admin.draft-orders.customers | `Admin\Sales\DraftOrderController@customers` |
| GET | `/admin/orders/create/rates` | admin.draft-orders.rates | `Admin\Sales\DraftOrderController@rates` |
| GET | `/admin/orders/create/variants` | admin.draft-orders.variants | `Admin\Sales\DraftOrderController@variants` |
| GET | `/admin/orders/drafts` | admin.draft-orders.drafts | `Admin\Sales\DraftOrderController@drafts` |
| POST | `/admin/orders/drafts` | admin.draft-orders.save-draft | `Admin\Sales\DraftOrderController@saveDraft` |
| DELETE | `/admin/orders/drafts/{draft}` | admin.draft-orders.destroy-draft | `Admin\Sales\DraftOrderController@destroyDraft` |
| GET | `/admin/orders/{order}` | admin.orders.show | `Admin\Sales\OrderController@show` |
| POST | `/admin/orders/{order}/cancel` | admin.orders.cancel | `Admin\Sales\OrderController@cancel` |
| POST | `/admin/orders/{order}/deliver` | admin.orders.deliver | `Admin\Sales\OrderController@deliver` |
| POST | `/admin/orders/{order}/email` | admin.orders.email | `Admin\Sales\OrderController@email` |
| GET | `/admin/orders/{order}/fulfill` | admin.orders.fulfill | `Admin\Sales\OrderFlowController@fulfillForm` |
| POST | `/admin/orders/{order}/fulfillments` | admin.orders.fulfillments.store | `Admin\Sales\OrderFlowController@fulfill` |
| GET | `/admin/orders/{order}/invoice` | admin.orders.invoice | `Admin\Sales\OrderController@invoice` |
| POST | `/admin/orders/{order}/note` | admin.orders.note | `Admin\Sales\OrderController@note` |
| POST | `/admin/orders/{order}/paid` | admin.orders.paid | `Admin\Sales\OrderController@markPaid` |
| POST | `/admin/orders/{order}/refund` | admin.orders.refund | `Admin\Sales\OrderController@refund` |
| POST | `/admin/orders/{order}/refunds` | admin.orders.refunds.store | `Admin\Sales\OrderFlowController@refund` |
| GET | `/admin/orders/{order}/refunds/new` | admin.orders.refunds.create | `Admin\Sales\OrderFlowController@refundForm` |
| POST | `/admin/orders/{order}/ship` | admin.orders.ship | `Admin\Sales\OrderController@ship` |
| POST | `/admin/orders/{order}/shipment` | admin.orders.shipment | `Admin\Sales\ShipmentController@store` |

### pages

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/pages` | admin.pages.index | `Admin\Content\PageController@index` |
| POST | `/admin/pages` | admin.pages.store | `Admin\Content\PageController@store` |
| GET | `/admin/pages/create` | admin.pages.create | `Admin\Content\PageController@create` |
| PUT|PATCH | `/admin/pages/{page}` | admin.pages.update | `Admin\Content\PageController@update` |
| DELETE | `/admin/pages/{page}` | admin.pages.destroy | `Admin\Content\PageController@destroy` |
| GET | `/admin/pages/{page}/edit` | admin.pages.edit | `Admin\Content\PageController@edit` |

### products

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/products` | admin.products.index | `Admin\Catalog\ProductController@index` |
| POST | `/admin/products` | admin.products.store | `Admin\Catalog\ProductController@store` |
| POST | `/admin/products/bulk` | admin.products.bulk | `Admin\Catalog\ProductController@bulk` |
| GET | `/admin/products/create` | admin.products.create | `Admin\Catalog\ProductController@create` |
| GET | `/admin/products/export` | admin.products.export | `Admin\Catalog\ProductTransferController@export` |
| GET | `/admin/products/import` | admin.products.import | `Admin\Catalog\ProductTransferController@create` |
| POST | `/admin/products/import` | admin.products.import.store | `Admin\Catalog\ProductTransferController@store` |
| POST | `/admin/products/import/check` | admin.products.import.preview | `Admin\Catalog\ProductTransferController@preview` |
| GET | `/admin/products/import/template` | admin.products.import.template | `Admin\Catalog\ProductTransferController@template` |
| PUT|PATCH | `/admin/products/{product}` | admin.products.update | `Admin\Catalog\ProductController@update` |
| DELETE | `/admin/products/{product}` | admin.products.destroy | `Admin\Catalog\ProductController@destroy` |
| GET | `/admin/products/{product}/edit` | admin.products.edit | `Admin\Catalog\ProductController@edit` |

### promotions

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/promotions` | admin.promotions.index | `Admin\Marketing\PromotionController@index` |
| POST | `/admin/promotions` | admin.promotions.store | `Admin\Marketing\PromotionController@store` |
| GET | `/admin/promotions/create` | admin.promotions.create | `Admin\Marketing\PromotionController@create` |
| PUT|PATCH | `/admin/promotions/{promotion}` | admin.promotions.update | `Admin\Marketing\PromotionController@update` |
| DELETE | `/admin/promotions/{promotion}` | admin.promotions.destroy | `Admin\Marketing\PromotionController@destroy` |
| GET | `/admin/promotions/{promotion}/edit` | admin.promotions.edit | `Admin\Marketing\PromotionController@edit` |

### reset-password

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| POST | `/admin/reset-password` | admin.password.store | `Admin\Auth\PasswordController@update` |
| GET | `/admin/reset-password/{token}` | admin.password.reset | `Admin\Auth\PasswordController@reset` |

### returns

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/returns` | admin.returns.index | `Admin\Sales\ReturnController@index` |
| PUT | `/admin/returns/settings` | admin.returns.settings | `Admin\Sales\ReturnController@settings` |
| GET | `/admin/returns/{return}` | admin.returns.show | `Admin\Sales\ReturnController@show` |
| PUT | `/admin/returns/{return}` | admin.returns.update | `Admin\Sales\ReturnController@update` |

### reviews

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/reviews` | admin.reviews.index | `Admin\Marketing\ReviewController@index` |
| PUT | `/admin/reviews/{review}` | admin.reviews.update | `Admin\Marketing\ReviewController@update` |
| DELETE | `/admin/reviews/{review}` | admin.reviews.destroy | `Admin\Marketing\ReviewController@destroy` |

### rewards

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/rewards` | admin.rewards.edit | `Admin\Customers\RewardsController@edit` |
| PUT | `/admin/rewards` | admin.rewards.update | `Admin\Customers\RewardsController@update` |

### search

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/search` | admin.search | `Admin\SearchController` |

### settings

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/settings` | admin.settings.index | `Admin\Settings\SettingsController` |
| GET | `/admin/settings/accounts` | admin.settings.accounts.edit | `Admin\Settings\AccountsSettingsController@edit` |
| PUT | `/admin/settings/accounts` | admin.settings.accounts.update | `Admin\Settings\AccountsSettingsController@update` |
| GET | `/admin/settings/backup` | admin.settings.backup.edit | `Admin\Settings\BackupController@edit` |
| POST | `/admin/settings/backup` | admin.settings.backup.store | `Admin\Settings\BackupController@store` |
| PUT | `/admin/settings/backup` | admin.settings.backup.update | `Admin\Settings\BackupController@update` |
| POST | `/admin/settings/backup/cleanup` | admin.settings.backup.cleanup | `Admin\Settings\BackupController@cleanup` |
| DELETE | `/admin/settings/backup/{file}` | admin.settings.backup.destroy | `Admin\Settings\BackupController@destroy` |
| GET | `/admin/settings/backup/{file}/download` | admin.settings.backup.download | `Admin\Settings\BackupController@download` |
| GET | `/admin/settings/checkout` | admin.settings.checkout.edit | `Admin\Settings\CheckoutSettingsController@edit` |
| PUT | `/admin/settings/checkout` | admin.settings.checkout.update | `Admin\Settings\CheckoutSettingsController@update` |
| PUT | `/admin/settings/credentials/{group}` | admin.settings.credentials.update | `Admin\Settings\CredentialsController@update` |
| DELETE | `/admin/settings/credentials/{group}` | admin.settings.credentials.forget | `Admin\Settings\CredentialsController@forget` |
| POST | `/admin/settings/credentials/{group}/test` | admin.settings.credentials.test | `Admin\Settings\CredentialsController@test` |
| GET | `/admin/settings/currencies` | admin.settings.currencies.index | `Admin\Settings\CurrencyController@index` |
| POST | `/admin/settings/currencies` | admin.settings.currencies.store | `Admin\Settings\CurrencyController@store` |
| GET | `/admin/settings/currencies/create` | admin.settings.currencies.create | `Admin\Settings\CurrencyController@create` |
| PUT|PATCH | `/admin/settings/currencies/{currency}` | admin.settings.currencies.update | `Admin\Settings\CurrencyController@update` |
| DELETE | `/admin/settings/currencies/{currency}` | admin.settings.currencies.destroy | `Admin\Settings\CurrencyController@destroy` |
| GET | `/admin/settings/currencies/{currency}/edit` | admin.settings.currencies.edit | `Admin\Settings\CurrencyController@edit` |
| POST | `/admin/settings/currencies/{currency}/make-base` | admin.settings.currencies.make-base | `Admin\Settings\CurrencyController@makeBase` |
| POST | `/admin/settings/currencies/{currency}/toggle` | admin.settings.currencies.toggle | `Admin\Settings\CurrencyController@toggle` |
| GET | `/admin/settings/demo-data` | admin.settings.demo-data.edit | `Admin\Settings\DemoDataController@edit` |
| POST | `/admin/settings/demo-data/import` | admin.settings.demo-data.import | `Admin\Settings\DemoDataController@import` |
| POST | `/admin/settings/demo-data/remove` | admin.settings.demo-data.remove | `Admin\Settings\DemoDataController@remove` |
| POST | `/admin/settings/demo-data/step` | admin.settings.demo-data.step | `Admin\Settings\DemoDataController@step` |
| GET | `/admin/settings/emails/{event}/preview` | admin.settings.emails.preview | `Admin\Settings\EmailPreviewController@show` |
| POST | `/admin/settings/emails/{event}/send` | admin.settings.emails.send | `Admin\Settings\EmailPreviewController@send` |
| GET | `/admin/settings/general` | admin.settings.general.edit | `Admin\Settings\GeneralSettingsController@edit` |
| PUT | `/admin/settings/general` | admin.settings.general.update | `Admin\Settings\GeneralSettingsController@update` |
| GET | `/admin/settings/mail-server` | admin.settings.mail-server.edit | `Admin\Settings\MailServerController@edit` |
| POST | `/admin/settings/mail-server/run-queue` | admin.settings.mail-server.run-queue | `Admin\Settings\MailServerController@runQueue` |
| GET | `/admin/settings/notifications` | admin.settings.notifications.edit | `Admin\Settings\NotificationSettingsController@edit` |
| PUT | `/admin/settings/notifications` | admin.settings.notifications.update | `Admin\Settings\NotificationSettingsController@update` |
| GET | `/admin/settings/payments` | admin.settings.payments.edit | `Admin\Settings\PaymentSettingsController@edit` |
| PUT | `/admin/settings/payments` | admin.settings.payments.update | `Admin\Settings\PaymentSettingsController@update` |
| POST | `/admin/settings/payments/paypal-webhook` | admin.settings.payments.paypal-webhook | `Admin\Settings\PaymentSettingsController@registerPayPalWebhook` |
| POST | `/admin/settings/payments/tabby-webhook` | admin.settings.payments.tabby-webhook | `Admin\Settings\PaymentSettingsController@registerTabbyWebhook` |
| GET | `/admin/settings/shipping` | admin.settings.shipping.edit | `Admin\Settings\ShippingSettingsController@edit` |
| PUT | `/admin/settings/shipping` | admin.settings.shipping.update | `Admin\Settings\ShippingSettingsController@update` |
| PUT | `/admin/settings/shipping/aramex` | admin.settings.shipping.aramex | `Admin\Settings\CredentialsController@toggleAramex` |
| GET | `/admin/settings/tax` | admin.settings.tax.edit | `Admin\Settings\TaxSettingsController@edit` |
| PUT | `/admin/settings/tax` | admin.settings.tax.update | `Admin\Settings\TaxSettingsController@update` |
| GET | `/admin/settings/tracking` | admin.settings.tracking.edit | `Admin\Settings\TrackingSettingsController@edit` |
| PUT | `/admin/settings/tracking` | admin.settings.tracking.update | `Admin\Settings\TrackingSettingsController@update` |

### subscribers

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| GET | `/admin/subscribers` | admin.subscribers.index | `Admin\Marketing\SubscriberController@index` |
| GET | `/admin/subscribers/export` | admin.subscribers.export | `Admin\Marketing\SubscriberController@export` |
| DELETE | `/admin/subscribers/{subscriber}` | admin.subscribers.destroy | `Admin\Marketing\SubscriberController@destroy` |

### views

| Method | Path | Name | Controller |
| --- | --- | --- | --- |
| POST | `/admin/views` | admin.views.store | `Admin\SavedViewController@store` |
| DELETE | `/admin/views/{view}` | admin.views.destroy | `Admin\SavedViewController@destroy` |

