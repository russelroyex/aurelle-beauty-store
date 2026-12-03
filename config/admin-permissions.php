<?php

/*
| Admin permissions — the one place that says which admin may open what.
| Read by App\Enums\AdminRole and enforced on every admin request by
| App\Http\Middleware\AuthorizeAdminArea (fails closed: an admin route that is in neither
| "areas" nor "open_to_all" is refused). tests/Feature/Security/AccessControlTest checks that
| every admin route is covered and that each role reaches exactly its areas.
*/

return [

    // Route name patterns → area. The first matching pattern wins.
    'areas' => [
        'admin.orders.*' => 'orders',
        'admin.fulfillments.*' => 'orders',
        'admin.draft-orders.*' => 'orders',
        'admin.customers.*' => 'orders',
        'admin.inventory.*' => 'inventory',
        'admin.products.*' => 'catalog',
        'admin.categories.*' => 'catalog',
        'admin.media.*' => 'catalog',
        'admin.pages.*' => 'content',
        'admin.banners.*' => 'content',
        'admin.menus.*' => 'content',
        'admin.reviews.*' => 'reviews',
        'admin.discounts.*' => 'marketing',
        'admin.promotions.*' => 'marketing',
        'admin.returns.*' => 'orders',
        'admin.analytics' => 'analytics',
        'admin.traffic*' => 'analytics',
        'admin.activity' => 'activity',
        'admin.settings.*' => 'settings',
        // Custom code and the store password: Owner only. Themes: anyone who manages content.
        'admin.online-store.code*' => 'settings',
        'admin.online-store.preferences*' => 'settings',
        'admin.online-store.*' => 'content',
        'admin.admins.*' => 'admins',
        // Screens added after the first release; every admin route must appear here or in
        // OPEN_TO_ALL below, or it is refused (see AuthorizeAdminArea).
        'admin.brands.*' => 'catalog',
        'admin.enquiries.*' => 'orders',
        'admin.subscribers.*' => 'marketing',
        'admin.tax.*' => 'settings',
        'admin.shipping.*' => 'settings',
        'admin.tracking.*' => 'settings',
        'admin.search' => 'catalog',
        // 1.5: concerns and combo packages (catalogue), the journal (content), Glow rewards (marketing).
        'admin.concerns.*' => 'catalog',
        'admin.combos.*' => 'catalog',
        'admin.articles.*' => 'content',
        'admin.article-categories.*' => 'content',
        'admin.rewards.*' => 'marketing',
    ],

    // Pages any signed-in admin may open (their dashboard and account, language, saved views).
    'open_to_all' => [
        'admin.dashboard',
        'admin.account.*',
        'admin.locale',
        'admin.logout',
        'admin.views.*',
        'admin.login',
        'admin.login.store',
        'admin.password.*',
    ],

    // The areas each role may open. The Owner has every area, settings and admin accounts included.
    'roles' => [
        'owner' => '*',
        'manager' => ['orders', 'inventory', 'catalog', 'content', 'reviews', 'marketing', 'analytics', 'activity'],
        'orders' => ['orders', 'inventory'],
        'content' => ['catalog', 'content', 'reviews'],
    ],

];
