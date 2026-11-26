<?php

namespace Tests;

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\BeforeClass;
use RuntimeException;

abstract class DuskTestCase extends BaseTestCase
{
       public function createApplication()
    {
        $app = parent::createApplication();

        // DatabaseMigrations clears tables: refuse any target other than the dedicated DB.
        if ($app->configurationIsCached()
            || ! $app->environment('dusk')
            || config('database.default') !== 'mysql'
            || config('database.connections.mysql.database') !== 'santap_dusk'
            || filled(config('database.connections.mysql.url'))) {
            throw new RuntimeException('Dusk requires uncached configuration, APP_ENV=dusk, DB_CONNECTION=mysql, DB_DATABASE=santap_dusk and no DB_URL. Use a dedicated local test database.');
        }

        return $app;
    }

    protected function tearDown(): void
    {
        try {
            if (getenv('SANTAP_DUSK_VISIBLE') === '1') {
                // Keep the final browser state readable during demonstrations only.
                foreach (static::$browsers as $browser) {
                    $browser->pause(3000);
                }
            }

            // A fresh browser per test isolates cookies, DOM state and viewport.
            static::closeAll();
        } finally {
            parent::tearDown();
        }
    }

    #[BeforeClass]
    public static function prepare(): void
    {
        static::startChromeDriver(['--port=9515']);
    }

    protected function driver(): RemoteWebDriver
    {
        $options = (new ChromeOptions)->addArguments([
            '--window-size=1440,1000',
            '--force-device-scale-factor=1',
            '--disable-search-engine-choice-screen',
            '--disable-smooth-scrolling',
        ]);

        if (! $this->hasHeadlessDisabled()) {
            $options->addArguments(['--headless=new', '--disable-gpu']);
        }

        if (getenv('SANTAP_DUSK_VISIBLE') === '1') {
            // Suppress Chrome password dialogs only in opt-in demonstration sessions.
            $options->setExperimentalOption('prefs', [
                'credentials_enable_service' => false,
                'profile.password_manager_enabled' => false,
                'profile.password_manager_leak_detection' => false,
            ]);
        }

        if ($binary = env('DUSK_CHROME_BINARY')) {
            $options->setBinary($binary);
        }

        return RemoteWebDriver::create('http://127.0.0.1:9515',
            DesiredCapabilities::chrome()->setCapability(ChromeOptions::CAPABILITY, $options));
    }
}