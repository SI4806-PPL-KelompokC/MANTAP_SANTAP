<?php

namespace Tests\Browser;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverKeys;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DuskTestCase;

class ProfessionalUiTest extends DuskTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate')->assertSuccessful();
    }

    public static function viewports(): array
    {
        return [[360], [390], [768], [1280], [1440]];
    }

    #[DataProvider('viewports')]
    public function test_role_pages_fit_viewport_and_account_menu_supports_keyboard(int $width): void
    {
        $accounts = [];
        foreach (['admin', 'vendor', 'customer', 'relawan'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $accounts[$role] = $user;
            $this->beforeApplicationDestroyed(fn () => $user->delete());
        }
        $vendor = $accounts['vendor'];
        $vendor->vendorProfile()->create(['vendor_name' => 'Dapur Santap', 'vendor_address' => 'Jalan Pangan 12, Bandung']);
        $pending = FoodListing::factory()->create(['user_id' => $vendor->id, 'name' => 'Pengajuan pangan bergizi']);
        $discount = FoodListing::factory()->approved()->specialDiscount()->create(['user_id' => $vendor->id,
            'name' => 'Paket makanan pilihan', 'photo' => 'food-listings/ui-missing.jpg']);
        $donation = FoodListing::factory()->approved()->create(['user_id' => $vendor->id, 'mechanism' => 'donation']);
        $claim = DonationClaim::factory()->create(['user_id' => $accounts['relawan']->id, 'food_listing_id' => $donation->id]);
        $order = Order::factory()->create(['user_id' => $accounts['customer']->id, 'vendor_id' => $vendor->id]);
        $order->items()->create(['food_listing_id' => $discount->id, 'quantity' => 2, 'price' => 10000, 'subtotal' => 20000]);

        $pages = [
            'admin' => ['/dashboard', '/admin/food-submissions'],
            'vendor' => ['/dashboard', '/food-listings', '/vendor/donations', '/food-listings/create',
                '/food-listings/'.$pending->id.'/edit', '/vendor/special-discounts',
                '/vendor/special-discounts/create', '/vendor/special-discounts/'.$discount->id.'/edit', '/profile', '/profile/edit'],
            'customer' => ['/dashboard', '/special-discounts', '/special-discounts/'.$discount->id,
                '/orders/catalog', '/orders/create/'.$discount->id, '/orders/'.$order->id],
            'relawan' => ['/dashboard', '/donations', '/donations/'.$donation->id, '/donation-claims', '/donation-claims/'.$claim->id],
        ];
        foreach ($accounts as $role => $account) {
            try {
                $this->browse(function (Browser $browser) use ($account, $role, $pages, $width) {
                    $browser->resize(max(1000, $width), 1100);
                    $browser->driver->executeCustomCommand('/session/:sessionId/goog/cdp/execute', 'POST', [
                        'cmd' => 'Emulation.setDeviceMetricsOverride',
                        'params' => ['width' => $width, 'height' => 1000, 'deviceScaleFactor' => 1, 'mobile' => false],
                    ]);
                    if ($role === 'admin') {
                        foreach (['/login', '/register'] as $path) {
                            $browser->visit($path)->assertPresent('h1');
                            $this->assertFits($browser, $path, $width);
                        }
                    }
                    $browser->visit('/login')->type('email', $account->email)->type('password', 'password')
                        ->click('@login-submit')->waitForLocation('/dashboard')
                        ->waitFor('@authenticated-heading')
                        ->waitUntil("document.documentElement.dataset.santapUiReady === 'true'");
                    if ($width < 992) {
                        $this->openMobileNavigation($browser);
                    }
                    $toggle = $browser->driver->findElement(WebDriverBy::id('account-menu-toggle'));
                    $this->receiveKey($browser, $toggle, WebDriverKeys::ARROW_DOWN, 'ArrowDown');
                    $browser->waitFor('[dusk="account-menu-toggle"][aria-expanded="true"]')->assertVisible('@profile-link');
                    $this->assertFits($browser, 'account menu '.$role, $width);
                    $this->receiveKey($browser, $browser->driver->switchTo()->activeElement(), WebDriverKeys::ESCAPE, 'Escape');
                    $browser->waitFor('[dusk="account-menu-toggle"][aria-expanded="false"]')->assertFocused('@account-menu-toggle');
                    foreach ($pages[$role] as $path) {
                        $browser->visit($path)->assertPresent('h1')->assertDontSee('Server Error');
                        $this->assertFits($browser, $path, $width);
                        if (in_array($width, [360, 768, 1440], true) && in_array($path, ['/dashboard', '/food-listings', '/admin/food-submissions', '/special-discounts', '/donation-claims'], true)) {
                            $browser->screenshot('ui-'.$role.'-'.str_replace('/', '-', trim($path, '/')).'-'.$width);
                        }
                    }
                    $browser->visit('/dashboard')->waitUntil("document.documentElement.dataset.santapUiReady === 'true'");
                    if ($width < 992) {
                        $this->openMobileNavigation($browser);
                    }
                    $this->receiveClick($browser, 'account-menu-toggle');
                    $browser->waitFor('[dusk="account-menu-toggle"][aria-expanded="true"]')
                        ->click('@logout')->waitForLocation('/login');
                });
            } finally {
                static::closeAll();
            }
        }
    }

    private function openMobileNavigation(Browser $browser): void
    {
        $this->receiveClick($browser, 'navbar-toggle');
        $browser->waitFor('#account-navigation.show');
    }

    // This Windows driver occasionally acknowledges input without dispatching a DOM event.
    // Retry only undelivered input; never retry after the component has received an event.
    private function receiveClick(Browser $browser, string $dusk): void
    {
        $browser->script("window.uiInputReceived = false; document.querySelector('[dusk=\"".$dusk."\"]').addEventListener('click', () => window.uiInputReceived = true, {once:true});");
        $browser->waitUsing(3, 100, function () use ($browser, $dusk) {
            $browser->click('@'.$dusk);

            return $browser->script('return window.uiInputReceived;')[0] === true;
        }, 'ChromeDriver did not deliver the native click.');
    }

    private function receiveKey(Browser $browser, $element, string $key, string $eventKey): void
    {
        $browser->script("window.uiInputReceived = false; document.addEventListener('keydown', e => { if (e.key === '".$eventKey."') window.uiInputReceived = true; }, {once:true,capture:true});");
        $browser->waitUsing(3, 100, function () use ($browser, $element, $key) {
            $element->sendKeys($key);

            return $browser->script('return window.uiInputReceived;')[0] === true;
        }, 'ChromeDriver did not deliver the native keyboard input.');
    }

    private function assertFits(Browser $browser, string $page, int $width): void
    {
        $dimensions = $browser->script('return {page: document.documentElement.scrollWidth, viewport: window.innerWidth};')[0];
        $this->assertSame($width, (int) $dimensions['viewport'], 'Browser viewport must match requested CSS width');
        $this->assertLessThanOrEqual($dimensions['viewport'] + 1, $dimensions['page'], $page.' overflows at '.$width.'px');
    }
}
