<?php

namespace App\Enums;

/**
 * What each kind of admin may open. The mapping lives in config/admin-permissions.php
 * (route patterns → areas, pages open to every admin, the areas of each role).
 */
enum AdminRole: string
{
    case Owner = 'owner';       // everything, including settings and other admins
    case Manager = 'manager';   // runs the shop day to day, but no settings or admin accounts
    case Orders = 'orders';     // orders, customers and stock
    case Content = 'content';   // products, pages, banners, menus and reviews

    /** Route name patterns → area: config/admin-permissions.php → areas. */
    public static function areaMap(): array
    {
        return (array) config('admin-permissions.areas', []);
    }

    /** Pages every signed-in admin may open: config/admin-permissions.php → open_to_all. */
    public static function openToAll(): array
    {
        return (array) config('admin-permissions.open_to_all', []);
    }

    /** True when the route is one every admin may open. */
    public static function isOpenToAll(?string $route): bool
    {
        if ($route === null) {
            return false;
        }

        foreach (self::openToAll() as $pattern) {
            if (\Illuminate\Support\Str::is($pattern, $route)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    public function areas(): array
    {
        $areas = config('admin-permissions.roles.'.$this->value, []);

        return $areas === '*' ? array_values(array_unique(self::areaMap())) : array_values((array) $areas);
    }

    public function allows(string $area): bool
    {
        return in_array($area, $this->areas(), true);
    }

    /** The area a route belongs to, or null if every admin may open it. */
    public static function areaForRoute(?string $routeName): ?string
    {
        foreach (self::areaMap() as $pattern => $area) {
            if ($routeName !== null && \Illuminate\Support\Str::is($pattern, $routeName)) {
                return $area;
            }
        }

        return null;
    }

    public function label(): string
    {
        return __("admin.admins.roles.{$this->value}");
    }

    public function description(): string
    {
        return __("admin.admins.role_help.{$this->value}");
    }
}
