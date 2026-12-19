<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use App\Models\Upazila;
use App\Models\Country;
use App\Models\City;
use App\Models\Product;
use App\Models\Offer;
use App\Services\MenuService;



class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */


    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // Load shared page data only when a view is rendered, not during Artisan/test bootstrap.
        View::composer('*', function () {
            static $shared = false;

            if ($shared) {
                return;
            }

            $shared = true;
            $request = request();

            $userAgent = (string) $request->header('User-Agent');
            $device = preg_match('/(android|iphone|ipad|ipod|blackberry|mobile|opera mini|windows phone)/i', $userAgent)
                ? 'Mobile'
                : 'PC';

            View::share('device', $device);
            View::share('menuItems', app(MenuService::class)->getMenuItems());

            if (!$request->is('api/*')) {
                View::share('countries', Country::all());
                View::share('cities', City::all());
                View::share('upazilas', Upazila::all());
                View::share('productTypes', Product::distinct()->pluck('product_type'));

                $topOffer = cache()->remember('topOffer', 30, function () {
                    return Offer::query()
                        ->where('is_active', true)
                        ->where('start_date', '<=', now())
                        ->where('end_date', '>', now())
                        ->orderByDesc('created_at')
                        ->first();
                });

                View::share('topOffer', $topOffer);
                View::share('showOfferAnnouncement', (bool) ($topOffer?->isAnnouncementVisibleNow()));
            }
        });
    }

}
