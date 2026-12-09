<?php

namespace Plugins\Studio;

use App\Http\Middleware\SiteHostSplit;
use App\Support\BasePlugin;
use Illuminate\Support\Facades\View;

class Plugin extends BasePlugin
{
    protected static bool $booted = false;

    public function id(): string
    {
        return 'studio';
    }

    public function name(): string
    {
        return 'تخصصی طراحی سایت و نرم‌افزار';
    }

    public function description(): string
    {
        return 'صفحه و منوی سبک دامنه اصلی: طراحی سایت، حسابداری وب+تعمیرگاه، حسابداری کامپیوتر SQL2022 و قبض';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function isCore(): bool
    {
        return true;
    }

    public function adminMenu(): array
    {
        return [
            ['label' => 'صفحه‌ساز منوها', 'url' => '/admin/page-builder'],
            ['label' => 'صفحه اول استودیو', 'url' => '/admin/studio-home'],
            ['label' => 'نمایندگان سایت', 'url' => '/admin/studio-agents'],
            ['label' => 'حسابداری و مدیریت', 'url' => '/admin/studio-ops'],
            ['label' => 'پیامک ورود سایت', 'url' => '/admin/studio-sms'],
            ['label' => 'تنظیمات چت آنلاین', 'url' => '/admin/studio-chat'],
        ];
    }

    public function boot(): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;
        static::loadClasses();
        static::registerViews();
        parent::boot();
        try {
            app('router')->pushMiddlewareToGroup('web', SiteHostSplit::class);
            app('router')->pushMiddlewareToGroup('web', \App\Http\Middleware\StudioAccountBridge::class);
            static::runBeforeAuth(SiteHostSplit::class);
        } catch (\Throwable) {
        }
    }

    protected static function runBeforeAuth(string $class): void
    {
        try {
            $kernel = app(\Illuminate\Contracts\Http\Kernel::class);
            $ref = new \ReflectionObject($kernel);
            while ($ref && ! $ref->hasProperty('middleware')) {
                $ref = $ref->getParentClass() ?: null;
            }
            if (! $ref) {
                return;
            }
            $prop = $ref->getProperty('middleware');
            $prop->setAccessible(true);
            $list = $prop->getValue($kernel);
            if (! is_array($list)) {
                return;
            }
            $list = array_values(array_filter($list, fn ($item) => $item !== $class));
            array_unshift($list, $class);
            $prop->setValue($kernel, $list);
        } catch (\Throwable) {
        }
    }

    public static function ensureBooted(): void
    {
        if (self::$booted) {
            static::registerViews();

            return;
        }
        (new self())->boot();
    }

    public static function loadClasses(): void
    {
        $files = [
            base_path('app/Support/SiteHost.php'),
            base_path('app/Support/StudioHomeConfig.php'),
            base_path('app/Support/StudioAgents.php'),
            base_path('app/Support/StudioProductMenus.php'),
            base_path('app/Support/StudioAccountingCopy.php'),
            base_path('app/Support/StudioComputerMenu.php'),
            base_path('app/Support/StudioAccountingEditions.php'),
            base_path('app/Support/StudioDesignCopy.php'),
            base_path('app/Support/StudioSoftwareShots.php'),
            base_path('app/Support/StudioOffers.php'),
            base_path('app/Support/StudioHddCatalog.php'),
            base_path('app/Support/StudioStaffDesk.php'),
            base_path('app/Support/StudioChat.php'),
            base_path('app/Support/StudioPriceList.php'),
            base_path('app/Support/StudioCart.php'),
            base_path('app/Support/StudioPay.php'),
            base_path('app/Support/StudioNotify.php'),
            base_path('app/Support/StudioPlugins.php'),
            base_path('app/Support/StudioCustomerDesk.php'),
            base_path('app/Support/StudioManagerDesk.php'),
            base_path('app/Support/StudioManagerChat.php'),
            base_path('app/Support/StudioWorkflow.php'),
            base_path('app/Http/Middleware/StudioAccountBridge.php'),
            base_path('app/Support/AdminToolbar.php'),
            base_path('app/Http/Middleware/SiteHostSplit.php'),
            base_path('plugins/ThemeBuilder/src/PageBuilder.php'),
            base_path('plugins/ThemeBuilder/src/StudioPageCatalog.php'),
            base_path('plugins/ThemeBuilder/src/Models/BuilderPage.php'),
            __DIR__.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'Support'.DIRECTORY_SEPARATOR.'StudioSms.php',
            __DIR__.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'Http'.DIRECTORY_SEPARATOR.'Controllers'.DIRECTORY_SEPARATOR.'StudioController.php',
            __DIR__.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'Http'.DIRECTORY_SEPARATOR.'Controllers'.DIRECTORY_SEPARATOR.'StudioAuthController.php',
            __DIR__.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'Http'.DIRECTORY_SEPARATOR.'Controllers'.DIRECTORY_SEPARATOR.'StudioStaffDeskController.php',
            __DIR__.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'Http'.DIRECTORY_SEPARATOR.'Controllers'.DIRECTORY_SEPARATOR.'StudioManagerDeskController.php',
            __DIR__.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'Http'.DIRECTORY_SEPARATOR.'Controllers'.DIRECTORY_SEPARATOR.'StudioPayController.php',
            __DIR__.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'Http'.DIRECTORY_SEPARATOR.'Controllers'.DIRECTORY_SEPARATOR.'StudioCartController.php',
            __DIR__.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'Http'.DIRECTORY_SEPARATOR.'Controllers'.DIRECTORY_SEPARATOR.'StudioSupportController.php',
            __DIR__.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'Http'.DIRECTORY_SEPARATOR.'Controllers'.DIRECTORY_SEPARATOR.'StudioCustomerDeskController.php',
            __DIR__.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'Http'.DIRECTORY_SEPARATOR.'Controllers'.DIRECTORY_SEPARATOR.'Admin'.DIRECTORY_SEPARATOR.'StudioHomeController.php',
            __DIR__.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'Http'.DIRECTORY_SEPARATOR.'Controllers'.DIRECTORY_SEPARATOR.'Admin'.DIRECTORY_SEPARATOR.'StudioAgentsController.php',
            __DIR__.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'Http'.DIRECTORY_SEPARATOR.'Controllers'.DIRECTORY_SEPARATOR.'StudioChatController.php',
            __DIR__.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'Http'.DIRECTORY_SEPARATOR.'Controllers'.DIRECTORY_SEPARATOR.'Admin'.DIRECTORY_SEPARATOR.'StudioChatAdminController.php',
            __DIR__.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'Http'.DIRECTORY_SEPARATOR.'Controllers'.DIRECTORY_SEPARATOR.'Admin'.DIRECTORY_SEPARATOR.'StudioSmsController.php',
            __DIR__.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'Http'.DIRECTORY_SEPARATOR.'Controllers'.DIRECTORY_SEPARATOR.'Admin'.DIRECTORY_SEPARATOR.'StudioOpsController.php',
        ];
        foreach ($files as $file) {
            if (is_file($file)) {
                try {
                    require_once $file;
                } catch (\Throwable) {
                }
            }
        }
    }

    public static function registerViews(): void
    {
        $views = __DIR__.DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'views';
        if (! is_dir($views)) {
            $views = base_path('plugins/Studio/resources/views');
        }
        if (is_dir($views)) {
            View::addNamespace('studio', $views);
        }
    }
}
