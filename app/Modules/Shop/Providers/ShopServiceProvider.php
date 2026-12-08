<?php

namespace App\Modules\Shop\Providers;

use App\Modules\Analytics\Infrastructure\ViewComposers\AnalyticsComposer;
use App\Modules\Catalog\Infrastructure\Models\Brand;
use App\Modules\Catalog\Infrastructure\Models\Category;
use App\Modules\Catalog\Infrastructure\Models\Group;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Catalog\Infrastructure\Models\Room;
use App\Modules\Content\Entity\Menu;
use App\Modules\Content\Entity\MenuItem;
use App\Modules\Content\Infrastructure\Models\Contact;
use App\Modules\Content\Infrastructure\Models\Page;
use App\Modules\Content\Infrastructure\Models\Post;
use App\Modules\Discount\Infrastructure\Models\Promotion;
use App\Modules\Output\Infrastructure\Models\Feed;
use App\Modules\Shop\Application\Interfaces\BreadcrumbProviderInterface;
use App\Modules\Shop\Console\Commands\ForgetShopCacheCommand;
use App\Modules\Shop\Console\Commands\WarmShopCacheCommand;
use App\Modules\Shop\Infrastructure\Observers\BrandCacheObserver;
use App\Modules\Shop\Infrastructure\Observers\CategoryCacheObserver;
use App\Modules\Shop\Infrastructure\Observers\ContactCacheObserver;
use App\Modules\Shop\Infrastructure\Observers\FeedCacheObserver;
use App\Modules\Shop\Infrastructure\Observers\GroupProductCacheObserver;
use App\Modules\Shop\Infrastructure\Observers\MenuCacheObserver;
use App\Modules\Shop\Infrastructure\Observers\MenuItemCacheObserver;
use App\Modules\Shop\Infrastructure\Observers\PageCacheObserver;
use App\Modules\Shop\Infrastructure\Observers\PostCacheObserver;
use App\Modules\Shop\Infrastructure\Observers\ProductCacheObserver;
use App\Modules\Shop\Infrastructure\Observers\PromotionProductCacheObserver;
use App\Modules\Shop\Infrastructure\Observers\RoomCacheObserver;
use App\Modules\Shop\Infrastructure\Services\BreadcrumbService;
use App\Modules\Shop\Presentation\Console\Commands\YandexIndexNowCommand;
use App\Modules\Shop\Presentation\Http\ViewComposers\BrandComposer;
use App\Modules\Shop\Presentation\Http\ViewComposers\CategoryComposer;
use App\Modules\Shop\Presentation\Http\ViewComposers\ClientComposer;
use App\Modules\Shop\Presentation\Http\ViewComposers\MenuComposer;
use App\Modules\Shop\Presentation\Http\ViewComposers\RoomComposer;
use App\Modules\Shop\Presentation\Http\ViewComposers\WebComposer;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Service Provider for Shop module
 *
 * This provider handles automatic registration of all module components:
 * commands, translations, configuration, events, routes, views, migrations,
 * factories and seeders.
 *
 * @package App\Modules\Shop\Providers
 * @author Easy Module Generator
 * @version 1.0.0
 */
class ShopServiceProvider extends ServiceProvider
{
    /**
     * Module name
     */
    protected string $name = 'Shop';

    /**
     * Module base path within app/
     */
    protected string $basePath = 'Modules/Shop';

    /**
     * Module base namespace
     */
    protected string $baseNamespace = 'App\Modules\Shop';

    /**
     * Namespace used for views and translations
     */
    protected string $scopeNamespace = 'shop';

    /**
     * Default middlewares for web routes
     */
    protected array $webMiddlewares = [
        'storefront',
    ];

    /**
     * Default middlewares for API routes
     */
    protected array $apiMiddlewares = ['api'];

    /**
     * Default middlewares for console routes
     */
    protected array $consoleMiddlewares = [];

    /**
     * Boot the service provider - Register all module components
     *
     * CORRECTION: Signature sans type de retour (classe parente n'en a pas)
     */
    public function boot()
    {
        $this->registerCommands();
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerEvents();
        $this->registerRoutes();
        $this->registerViews();
        $this->registerBreadcrumbs();
        $this->registerMigrations();
        $this->registerFactories();
        $this->registerSeeders();


        $storefront = ['shop.*', 'cart.*', 'cabinet.*', 'errors.*', 'errors::*', 'user.*'];

        View::composer($storefront, CategoryComposer::class);
        View::composer($storefront, ClientComposer::class); //shop.*
        View::composer($storefront, BrandComposer::class);
        View::composer($storefront, RoomComposer::class);
        View::composer($storefront, WebComposer::class);
        View::composer($storefront, MenuComposer::class);
        View::composer($storefront, AnalyticsComposer::class);

        Brand::observe(BrandCacheObserver::class);
        Category::observe(CategoryCacheObserver::class);
        Room::observe(RoomCacheObserver::class);
       // ParserCategory::observe(IkeaCategoryCacheObserver::class);
        Menu::observe(MenuCacheObserver::class);
        MenuItem::observe(MenuItemCacheObserver::class);
        Contact::observe(ContactCacheObserver::class);
        Promotion::observe(PromotionProductCacheObserver::class);
        Group::observe(GroupProductCacheObserver::class);
        Feed::observe(FeedCacheObserver::class);
        Product::observe(ProductCacheObserver::class);
        Page::observe(PageCacheObserver::class);
        Post::observe(PostCacheObserver::class);
    }

    /**
     * Register services in the IoC container
     *
     * CORRECTION: Signature sans type de retour (classe parente n'en a pas)
     */
    public function register()
    {
        // Register module-specific services
        $this->app->bind(
            BreadcrumbProviderInterface::class,
            BreadcrumbService::class
        );

    }

    // =====================================================================
    // ARTISAN COMMANDS
    // =====================================================================

    /**
     * Register Artisan commands for the module
     *
     * Expected format: [CommandClass::class, AnotherCommand::class]
     */
    protected function registerCommands()
    {
        $this->commands([
            ForgetShopCacheCommand::class,
            WarmShopCacheCommand::class,
            YandexIndexNowCommand::class,
        ]);
    }

    // =====================================================================
    // TRANSLATIONS
    // =====================================================================

    /**
     * Register translation files for the module
     *
     * First searches in resources/lang/modules/{scope}
     * then in the module's lang directory
     */
    public function registerTranslations()
    {
        $langPath = resource_path('lang/modules/' . $this->scopeNamespace);

        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, $this->scopeNamespace);
            $this->loadJsonTranslationsFrom($langPath);
        } else {
            $moduleLangPath = $this->getPath('lang');
            $this->loadTranslationsFrom($moduleLangPath, $this->scopeNamespace);
            $this->loadJsonTranslationsFrom($moduleLangPath);
        }
    }

    // =====================================================================
    // CONFIGURATION
    // =====================================================================

    /**
     * Recursively register all configuration files from the module
     *
     * Scans the config directory and registers each PHP file as configuration
     * Subdirectories are converted to dot notation keys (e.g., auth/providers.php -> auth.providers)
     */
    protected function registerConfig()
    {
        $configPath = $this->getPath('config');

        if (!is_dir($configPath)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($configPath)
        );

        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $this->processConfigFile($file, $configPath);
        }
    }

    /**
     * Process an individual configuration file
     *
     * @param \SplFileInfo $file Configuration file
     * @param string $configPath Root config path
     */
    private function processConfigFile(\SplFileInfo $file, string $configPath)
    {
        $relativePath = str_replace($configPath . '/', '', $file->getPathname());
        $configKey = str_replace(['/', '.php'], ['.', ''], $relativePath);

        $segments = explode('.', $this->scopeNamespace . '.' . $configKey);
        $normalizedSegments = $this->removeAdjacentDuplicates($segments);

        $key = ($relativePath === 'config.php')
            ? $this->scopeNamespace
            : implode('.', $normalizedSegments);

        $this->publishes([$file->getPathname() => config_path($relativePath)], 'config');
        $this->mergeConfigFrom($file->getPathname(), $key);
    }

    /**
     * Remove adjacent duplicate segments from an array
     *
     * @param array<string> $segments
     * @return array<string>
     */
    private function removeAdjacentDuplicates(array $segments): array
    {
        $normalized = [];

        foreach ($segments as $segment) {
            if (end($normalized) !== $segment) {
                $normalized[] = $segment;
            }
        }

        return $normalized;
    }

    /**
     * Recursively merge module configuration with existing configuration
     *
     * CORRECTION: Override de la méthode parente sans changer la signature
     */
    protected function mergeConfigFrom($path, $key)
    {
        $existing = config($key, []);
        $moduleConfig = require $path;

        config([$key => array_replace_recursive($existing, $moduleConfig)]);
    }

    // =====================================================================
    // EVENTS
    // =====================================================================

    /**
     * Register events and listeners for the module
     */
    public function registerEvents()
    {
        // Event::listen(EventClass::class, ListenerClass::class);
        // Event::subscribe(SubscriberClass::class);
    }

    // =====================================================================
    // ROUTES
    // =====================================================================

    /**
     * Register all module routes (web, api, console)
     */
    public function registerRoutes()
    {
        $this->registerWebRoutes();
        $this->registerApiRoutes();
        $this->registerConsoleRoutes();
    }

    /**
     * Register web routes with configurable middlewares
     */
    public function registerWebRoutes()
    {
        $routePath = $this->getPath('routes/web.php');

        if (file_exists($routePath)) {
            Route::middleware($this->getWebMiddlewares())->group($routePath);
        }
    }

    /**
     * Register API routes with configurable middlewares
     */
    public function registerApiRoutes()
    {
        $routePath = $this->getPath('routes/api.php');

        if (file_exists($routePath)) {
            Route::middleware($this->getApiMiddlewares())->group($routePath);
        }
    }

    /**
     * Register console routes (Artisan) with configurable middlewares
     */
    public function registerConsoleRoutes()
    {
        $routePath = $this->getPath('routes/console.php');

        if (file_exists($routePath)) {
            Route::middleware($this->getConsoleMiddlewares())->group($routePath);
        }
    }

    /**
     * Get middlewares for web routes
     */
    protected function getWebMiddlewares(): array
    {
        return $this->webMiddlewares;
    }

    /**
     * Get middlewares for API routes
     */
    protected function getApiMiddlewares(): array
    {
        return $this->apiMiddlewares;
    }

    /**
     * Get middlewares for console routes
     */
    protected function getConsoleMiddlewares(): array
    {
        return $this->consoleMiddlewares;
    }

    // =====================================================================
    // VIEWS AND COMPONENTS
    // =====================================================================

    /**
     * Register views and Blade components for the module
     *
     * Loads views from two possible locations in order of priority:
     * 1. External: resources/views/modules/{scope}/ (Laravel standard structure)
     * 2. Internal: Module's own views directory (clean architecture approach)
     */
    public function registerViews()
    {
        $sourcePath = $this->getPath('Presentation/resources/views');
        $viewPaths = array_merge($this->getExternalModuleViewPaths(), [$sourcePath]);

        $this->loadViewsFrom($viewPaths, $this->scopeNamespace);

        // Register Blade components
        $componentsNamespace = $this->getNamespace('Presentation/Views/Components');
        Blade::componentNamespace($componentsNamespace, $this->scopeNamespace);
    }

    /**
     * Get external module view paths from Laravel's standard view directories
     *
     * Searches for module views in Laravel's configured view paths under /modules/{scope}/
     * This allows views to be organized either within the module structure or
     * in Laravel's standard resources/views/modules/{scope}/ directory
     */
    private function getExternalModuleViewPaths(): array
    {
        $paths = [];

        foreach (config('view.paths') as $path) {
            $modulePath = $path . '/modules/' . $this->scopeNamespace;
            if (is_dir($modulePath)) {
                $paths[] = $modulePath;
            }
        }

        return $paths;
    }

    // =====================================================================
    // DATABASE
    // =====================================================================

    /**
     * Register module migrations
     */
    public function registerMigrations()
    {
        $migrationsPath = $this->getPath('Database/Migrations');

        if (is_dir($migrationsPath)) {
            $this->loadMigrationsFrom($migrationsPath);
        }
    }

    /**
     * Register Eloquent factories for the module
     */
    public function registerFactories()
    {
        $factoriesPath = $this->getPath('Database/Factories');

        if (is_dir($factoriesPath)) {
            $this->loadFactoriesFrom($factoriesPath);
        }
    }

    /**
     * Register module seeders
     */
    public function registerSeeders()
    {
        if (!$this->app->runningInConsole()) {
            return;
        }

        $this->app->afterResolving('seed.handler', function ($handler) {
            $handler->register([
                // Add seeder classes here
            ]);
        });
    }

    // =====================================================================
    // BREADCRUMBS
    // =====================================================================

    /**
     * Register module breadcrumbs
     *
     * If a breadcrumbs.php file exists in Presentation/Http/, it will be
     * automatically loaded to register all breadcrumb definitions for this module.
     */
    protected function registerBreadcrumbs()
    {
        $breadcrumbsPath = $this->getPath('Presentation/Http/breadcrumbs.php');

        if (file_exists($breadcrumbsPath)) {
            require $breadcrumbsPath;
        }
    }

    // =====================================================================
    // UTILITIES
    // =====================================================================

    /**
     * Get the services provided by this provider
     *
     * CORRECTION: Signature doit correspondre à la classe parente
     */
    public function provides()
    {
        return [];
    }

    /**
     * Build full path to a module directory
     */
    private function getPath(string $path): string
    {
        return app_path($this->basePath . '/' . $path);
    }

    /**
     * Build full namespace for a module part
     */
    private function getNamespace(string $namespace): string
    {
        return $this->baseNamespace . '\\' . str_replace('/', '\\', $namespace);
    }
}
