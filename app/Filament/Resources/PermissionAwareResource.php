<?php

namespace App\Filament\Resources;

use App\Models\AmcContract;
use App\Models\AmcPlan;
use App\Models\Area;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\BusinessQuote;
use App\Models\BuybackBasePrice;
use App\Models\BuybackQuestion;
use App\Models\BuybackQuestionOption;
use App\Models\BuybackRequest;
use App\Models\CannedReply;
use App\Models\Certificate;
use App\Models\City;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\Enquiry;
use App\Models\Faq;
use App\Models\Grievance;
use App\Models\InventoryUnit;
use App\Models\Invoice;
use App\Models\NewsletterSubscriber;
use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use App\Models\Order;
use App\Models\Page as ContentPage;
use App\Models\Part;
use App\Models\PartnerApplication;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Pincode;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PrivacyRequest;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Purchase;
use App\Models\RepairJob;
use App\Models\Review;
use App\Models\RewardTransaction;
use App\Models\ScrapItem;
use App\Models\ScrapPickup;
use App\Models\ScrapRate;
use App\Models\Service;
use App\Models\ServicePrice;
use App\Models\Setting;
use App\Models\SlaPolicy;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Testimonial;
use App\Models\Ticket;
use App\Models\TimeSlot;
use App\Models\User;
use App\Models\WarrantyClaim;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;
use Tests\Feature\Authorization\PermissionMatrixTest;

/**
 * Every admin resource declares the permission a person needs to open it.
 *
 * Anything not listed here falls back to settings.manage, so a new resource is
 * closed by default instead of silently exposing customer and finance data.
 *
 * @see PermissionMatrixTest
 */
abstract class PermissionAwareResource extends Resource
{
    /** @var array<class-string<Model>, string> */
    protected const PERMISSIONS = [
        Ticket::class => 'support.manage',
        CannedReply::class => 'support.configure',
        SlaPolicy::class => 'support.configure',
        // Repairs & service
        RepairJob::class => 'repair.view',
        WarrantyClaim::class => 'repair.view',
        Part::class => 'repair.view',
        Service::class => 'catalog.manage',
        ServicePrice::class => 'catalog.manage',
        Purchase::class => 'catalog.manage',
        StockMovement::class => 'catalog.manage',
        Supplier::class => 'catalog.manage',

        // Shop
        Order::class => 'order.view',
        Invoice::class => 'order.view',
        Payment::class => 'order.view',
        Product::class => 'catalog.manage',
        ProductUnit::class => 'catalog.manage',
        InventoryUnit::class => 'catalog.manage',
        Coupon::class => 'content.manage',
        Review::class => 'content.manage',

        // Buyback & scrap
        BuybackRequest::class => 'buyback.view',
        ScrapPickup::class => 'scrap.view',
        BusinessQuote::class => 'scrap.view',
        Certificate::class => 'scrap.view',
        ScrapItem::class => 'catalog.manage',
        ScrapRate::class => 'catalog.manage',
        BuybackBasePrice::class => 'catalog.manage',
        BuybackQuestion::class => 'catalog.manage',
        BuybackQuestionOption::class => 'catalog.manage',

        // Finance
        AmcContract::class => 'repair.view',
        AmcPlan::class => 'catalog.manage',
        Payout::class => 'finance.manage',
        RewardTransaction::class => 'finance.manage',

        // Content
        ContentPage::class => 'content.manage',
        Post::class => 'content.manage',
        PostCategory::class => 'content.manage',
        Banner::class => 'content.manage',
        Testimonial::class => 'content.manage',
        Faq::class => 'content.manage',

        // Locations and catalog masters
        City::class => 'catalog.manage',
        Area::class => 'catalog.manage',
        Pincode::class => 'catalog.manage',
        TimeSlot::class => 'catalog.manage',
        Brand::class => 'catalog.manage',
        DeviceCategory::class => 'catalog.manage',
        DeviceModel::class => 'catalog.manage',

        // Customers & growth
        User::class => 'users.manage',
        ContactMessage::class => 'content.manage',
        Enquiry::class => 'content.manage',
        NewsletterSubscriber::class => 'content.manage',
        PrivacyRequest::class => 'users.manage',
        Grievance::class => 'support.manage',
        PartnerApplication::class => 'content.manage',

        // Settings
        Setting::class => 'settings.manage',
        NotificationLog::class => 'settings.manage',
        NotificationTemplate::class => 'settings.manage',
    ];

    /** @var array<class-string<Model>, string> */
    protected const FEATURES = [
        Order::class => 'shop',
        Payment::class => 'shop',
        Product::class => 'shop',
        ProductUnit::class => 'shop',
        InventoryUnit::class => 'shop',
        Coupon::class => 'shop',
        Review::class => 'shop',
        BuybackRequest::class => 'buyback',
        BuybackBasePrice::class => 'buyback',
        BuybackQuestion::class => 'buyback',
        BuybackQuestionOption::class => 'buyback',
        ScrapPickup::class => 'scrap',
        BusinessQuote::class => 'scrap',
        Certificate::class => 'scrap',
        ScrapItem::class => 'scrap',
        ScrapRate::class => 'scrap',
        RepairJob::class => 'repairs',
        WarrantyClaim::class => 'repairs',
        Part::class => 'repairs',
        Service::class => 'repairs',
        ServicePrice::class => 'repairs',
        Purchase::class => 'repairs',
        StockMovement::class => 'repairs',
        Supplier::class => 'repairs',
        AmcContract::class => 'amc',
        AmcPlan::class => 'amc',
    ];

    public static function permission(): string
    {
        return static::PERMISSIONS[static::getModel()] ?? 'settings.manage';
    }

    protected static function permits(): bool
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        $feature = static::FEATURES[static::getModel()] ?? null;
        if ($feature !== null && ! feature_enabled($feature)) {
            return false;
        }

        return $user->can(static::permission());
    }

    public static function canViewAny(): bool
    {
        return static::permits();
    }

    protected static function permitsMutation(): bool
    {
        if (in_array(static::getModel(), [Order::class, RepairJob::class], true) && auth()->user()?->hasRole('support_agent')
            && ! auth()->user()->hasAnyRole(['super_admin', 'admin', 'store_manager'])) {
            return false;
        }

        return static::permits();
    }

    public static function canCreate(): bool
    {
        return static::permitsMutation();
    }

    public static function canEdit(Model $record): bool
    {
        return static::permitsMutation();
    }

    public static function canDelete(Model $record): bool
    {
        return static::permitsMutation();
    }

    public static function canDeleteAny(): bool
    {
        return static::permitsMutation();
    }

    public static function canForceDelete(Model $record): bool
    {
        return static::permitsMutation();
    }

    public static function canForceDeleteAny(): bool
    {
        return static::permitsMutation();
    }

    public static function canRestore(Model $record): bool
    {
        return static::permitsMutation();
    }

    public static function canRestoreAny(): bool
    {
        return static::permitsMutation();
    }

    public static function canReorder(): bool
    {
        return static::permitsMutation();
    }
}
