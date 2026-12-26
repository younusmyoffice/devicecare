<?php

namespace App\Livewire\Repair;

use App\Enums\OtpPurpose;
use App\Enums\ServiceMode;
use App\Models\Brand;
use App\Models\City;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\Service;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\CartService;
use App\Services\OtpService;
use App\Services\PickupArea;
use App\Services\PricingService;
use App\Services\RepairService;
use App\Services\ServiceabilityService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class BookingWizard extends Component
{
    public int $step = 1;

    #[Url]
    public ?string $category = null;

    #[Url]
    public ?string $brand = null;

    #[Url]
    public ?string $model = null;

    public ?int $categoryId = null;

    public ?int $brandId = null;

    public ?int $modelId = null;

    public bool $unknownModel = false;

    public string $serial = '';

    public string $deviceColor = '';

    public array $serviceIds = [];

    public string $serviceMode = '';

    public string $pincode = '';

    public bool $serviceable = false;

    public ?string $pickupNotice = null;

    public string $addressLine1 = '';

    public string $addressLine2 = '';

    public string $landmark = '';

    public string $slotDate = '';

    public ?int $timeSlotId = null;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    #[Locked]
    public int $reviewedCharge = 0;

    public string $otp = '';

    public bool $otpSent = false;

    public string $notes = '';

    public ?string $bookingCode = null;

    public function mount(): void
    {
        $this->categorySlug = $this->category;
        if ($this->category) {
            $this->categoryId = DeviceCategory::repairable()->where('slug', $this->category)->value('id');
        }
        if ($this->brand && $this->categoryId) {
            $this->brandId = Brand::where('slug', $this->brand)->value('id');
        }
        if ($this->model && $this->brandId) {
            $this->modelId = DeviceModel::active()->where('category_id', $this->categoryId)->where('brand_id', $this->brandId)->where('slug', $this->model)->value('id');
        }

        $tomorrow = today()->addDay();
        $this->slotDate = ($tomorrow->isSunday() ? $tomorrow->addDay() : $tomorrow)->toDateString();
        $this->serviceMode = ServiceMode::default()->value;
        $this->name = Auth::user()?->name ?? '';
        $this->email = Auth::user()?->email ?? '';
        $this->phone = Auth::user()?->phone ?? '';
    }

    public ?string $categorySlug = null;

    public function selectCategory(int $id): void
    {
        abort_unless(DeviceCategory::repairable()->whereKey($id)->exists(), 404);
        $this->categoryId = $id;
        $this->brandId = null;
        $this->modelId = null;
        $this->serviceIds = [];
        $this->step = 2;
    }

    public function selectBrand(int $id): void
    {
        $this->brandId = $id;
        $this->modelId = null;
        $this->step = 3;
    }

    public function selectModel(?int $id): void
    {
        $this->modelId = $id;
        $this->step = 4;
    }

    public function confirmModel(): void
    {
        $this->validate([
            'categoryId' => ['required', 'exists:device_categories,id'],
            'brandId' => ['required', 'exists:brands,id'],
        ], [], ['categoryId' => 'device type', 'brandId' => 'brand']);

        if (! $this->unknownModel) {
            $this->validate(['modelId' => ['required', 'exists:device_models,id']], [], ['modelId' => 'model']);
        }

        $this->step = 4;
    }

    public function toggleService(int $id): void
    {
        if (in_array($id, $this->serviceIds, true)) {
            $this->serviceIds = array_values(array_diff($this->serviceIds, [$id]));
        } else {
            $this->serviceIds[] = $id;
        }
    }

    public function continueToMode(): void
    {
        $this->validate([
            'serviceIds' => ['required', 'array', 'min:1'],
        ], ['serviceIds.required' => 'Please select at least one problem.']);

        $this->step = 5;
    }

    public function continueToAddress(): void
    {
        $this->validate([
            'serviceMode' => ['required', Rule::in(ServiceMode::values())],
        ]);

        $this->step = 6;
    }

    public function checkPincode(ServiceabilityService $serviceability): void
    {
        $mode = $this->selectedMode();
        $this->pickupNotice = null;

        if (! $mode->requiresAddress()) {
            $this->serviceable = true;

            return;
        }

        $this->validate(['pincode' => ['required', 'digits:6']]);

        if ($mode === ServiceMode::PickupDrop) {
            $this->serviceable = app(PickupArea::class)->covered($this->pincode);

            if (! $this->serviceable) {
                $this->fallBackToShopVisit();
            }

            return;
        }

        $this->serviceable = $serviceability->check($this->pincode, $mode->serviceabilityKey());

        if (! $this->serviceable) {
            $this->addError('pincode', 'We do not serve this pincode yet. Please call us and we will try to help.');
        }
    }

    /**
     * Pickup and drop is offered only where the owner covers it. Everyone can
     * still bring the device to the shop, so switch the booking to a shop visit.
     */
    private function fallBackToShopVisit(): void
    {
        $this->pickupNotice = 'Sorry, we do not offer pickup and drop in this pincode. You can still bring the device to our shop — a shop visit is open to every pincode.';
        $this->serviceMode = ServiceMode::WalkIn->value;
        $this->serviceable = false;
    }

    public function continueToSlot(): void
    {
        $mode = $this->selectedMode();

        if (! $mode->requiresAddress()) {
            $this->step = 7;

            return;
        }

        $this->validate([
            'pincode' => ['required', 'digits:6'],
            'addressLine1' => ['required', 'string', 'max:191'],
        ]);

        $this->pickupNotice = null;

        if ($mode === ServiceMode::PickupDrop) {
            $this->serviceable = app(PickupArea::class)->covered($this->pincode);

            if (! $this->serviceable) {
                $this->fallBackToShopVisit();

                return;
            }

            $this->step = 7;

            return;
        }

        $this->serviceable = app(ServiceabilityService::class)->check($this->pincode, $mode->serviceabilityKey());

        if (! $this->serviceable) {
            $this->addError('pincode', 'We do not serve this pincode yet.');

            return;
        }

        $this->step = 7;
    }

    public function continueToVerify(): void
    {
        $this->validate([
            'slotDate' => ['required', 'date', 'after_or_equal:today', function (string $attribute, mixed $value, \Closure $fail) {
                if (shop_is_closed_on(Carbon::parse($value))) {
                    $fail('We are closed on Sunday. Please pick another day.');
                }
            }],
            'timeSlotId' => ['required', 'exists:time_slots,id'],
        ], [], ['slotDate' => 'date', 'timeSlotId' => 'time slot']);

        $this->reviewedCharge = app(PickupArea::class)->charge();
        $this->step = 8;
    }

    public function sendOtp(OtpService $otp): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
        ], [], ['phone' => 'mobile number']);

        if ($this->usesEmail()) {
            $this->email = Auth::user()?->email ?: $otp->normaliseEmail($this->email);
            $this->validate(['email' => 'required|email|max:190']);
            $otp->sendEmail($this->email, OtpPurpose::Booking);
        } else {
            $otp->send($this->phone, OtpPurpose::Booking);
        }
        $this->otpSent = true;
        session()->flash('otp_sent', __('OTP sent.'));
    }

    private function usesEmail(): bool
    {
        return config('services.otp.driver') === 'email';
    }

    public function book(OtpService $otp, RepairService $repairs, CartService $carts): void
    {
        $mode = $this->selectedMode();

        if (! in_array($this->serviceMode, ServiceMode::values(), true)) {
            $this->addError('serviceMode', 'That service mode is not available. Please choose another.');

            return;
        }

        if ($mode === ServiceMode::PickupDrop && ! app(PickupArea::class)->covered($this->pincode)) {
            $this->addError('serviceMode', 'Pickup and drop is not available in this pincode. Please choose a shop visit.');

            return;
        }

        if ($mode === ServiceMode::PickupDrop && $this->reviewedCharge !== app(PickupArea::class)->charge()) {
            $this->reviewedCharge = app(PickupArea::class)->charge();
            $this->addError('otp', __('The pickup charge changed. Review it before confirming again.'));

            return;
        }

        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'categoryId' => ['required', 'integer'],
            'brandId' => ['required', 'exists:brands,id'],
            'serviceIds' => ['required', 'array', 'min:1'],
            'serviceIds.*' => ['integer', 'distinct'],
            'timeSlotId' => ['required', Rule::exists('time_slots', 'id')->where('is_active', true)->where('service_type', 'repair')],
            'slotDate' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.now()->addDays(14)->toDateString()],
            'addressLine1' => [Rule::requiredIf($mode->requiresAddress()), 'string', 'max:191'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $this->validate([
            'otp' => ['required', 'digits:6'],
        ], [], ['otp' => 'OTP']);

        $email = Auth::user()?->email ?: $otp->normaliseEmail($this->email);
        $valid = $this->usesEmail()
            ? $email !== '' && $otp->verifyEmail($email, $this->otp, OtpPurpose::Booking)
            : $otp->verify($this->phone, $this->otp, OtpPurpose::Booking);
        if (! $valid) {
            $this->addError('otp', 'That OTP is incorrect or expired.');

            return;
        }

        $user = Auth::user();

        if (! $user) {
            $normalised = $otp->normalise($this->phone);
            $identity = $this->usesEmail() ? ['email' => $email] : ['phone' => $normalised];
            $user = User::firstOrCreate($identity, [
                'name' => $this->name, 'type' => 'customer', 'is_active' => true,
                'phone' => $this->usesEmail() && User::where('phone', $normalised)->exists() ? null : $normalised,
                ($this->usesEmail() ? 'email_verified_at' : 'phone_verified_at') => now(),
            ]);
            if (! $user->is_active) {
                $this->addError('otp', __('This account is disabled. Please contact support.'));

                return;
            }
            Auth::login($user);
            $carts->mergeForUser($user);
        }

        $address = $mode->requiresAddress() ? [
            'label' => $mode === ServiceMode::PickupDrop ? 'Pickup address' : 'Service address',
            'name' => $this->name,
            'phone' => $otp->normalise($this->phone),
            'line1' => $this->addressLine1,
            'line2' => $this->addressLine2,
            'landmark' => $this->landmark,
            'city_id' => current_city()?->id ?? City::where('is_active', true)->value('id'),
            'pincode' => $this->pincode,
        ] : null;
        $addressSnapshot = $mode->requiresAddress() ? [
            'name' => $this->name,
            'phone' => $otp->normalise($this->phone),
            'line1' => $this->addressLine1,
            'line2' => $this->addressLine2,
            'landmark' => $this->landmark,
            'city' => current_city()?->name,
            'pincode' => $this->pincode,
        ] : [
            'name' => $this->name,
            'phone' => $otp->normalise($this->phone),
            'mode' => $mode->value,
        ];

        try {
            $job = $repairs->book([
                'device_category_id' => $this->categoryId,
                'brand_id' => $this->brandId,
                'device_model_id' => $this->unknownModel ? null : $this->modelId,
                'device_details' => [
                    'serial' => $this->serial,
                    'color' => $this->deviceColor,
                    'unknown_model' => $this->unknownModel,
                ],
                'service_ids' => $this->serviceIds,
                'service_mode' => $mode->value,
                'address' => $address,
                'address_snapshot' => $addressSnapshot,
                'pincode' => $mode->requiresAddress() ? $this->pincode : null,
                'slot_date' => $this->slotDate,
                'time_slot_id' => $this->timeSlotId,
                'notes' => $this->notes,
            ], $user);

            $this->bookingCode = $job->code;
            $this->step = 9;
        } catch (ValidationException $e) {
            $this->addError('otp', collect($e->errors())->flatten()->first() ?? 'That slot is no longer available.');
        }
    }

    public function back(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    private function selectedMode(): ServiceMode
    {
        return ServiceMode::tryFrom($this->serviceMode) ?? ServiceMode::default();
    }

    public function render()
    {
        $category = $this->categoryId ? DeviceCategory::repairable()->find($this->categoryId) : null;
        $brand = $this->brandId ? Brand::find($this->brandId) : null;
        $deviceModel = $this->modelId ? DeviceModel::active()->where('category_id', $this->categoryId)->where('brand_id', $this->brandId)->find($this->modelId) : null;

        $services = $category
            ? Service::availableForRepair()->where(fn ($q) => $q->where('category_id', $category->id)->orWhereNull('category_id'))->get()
            : collect();

        $pricing = app(PricingService::class);
        $cityId = current_city()?->id;

        $servicePrices = $services->mapWithKeys(fn (Service $service) => [
            $service->id => $pricing->priceFor($service, $deviceModel, $cityId),
        ]);

        $estimate = $pricing->estimateForServices($this->serviceIds, $deviceModel, $cityId);

        return view('livewire.repair.booking-wizard', [
            'categories' => DeviceCategory::repairable()->get(),
            'brands' => $category ? Brand::active()->whereHas('models', fn ($q) => $q->where('category_id', $this->categoryId))->get() : collect(),
            'models' => $category && $this->brandId ? DeviceModel::active()->where('category_id', $this->categoryId)->where('brand_id', $this->brandId)->orderBy('name')->get() : collect(),
            'categoryModel' => $category,
            'brandModel' => $brand,
            'deviceModel' => $deviceModel,
            'services' => $services,
            'servicePrices' => $servicePrices,
            'estimate' => $estimate,
            'slots' => TimeSlot::active()->where('service_type', 'repair')->get(),
            'modes' => ServiceMode::available(),
            'requiresAddress' => $this->selectedMode()->requiresAddress(),
            'pickupCharge' => $this->step === 8 ? $this->reviewedCharge : app(PickupArea::class)->charge(),
            'emailOtp' => $this->usesEmail(),
            'shopHours' => shop_hours(),
            'city' => current_city(),
        ]);
    }
}
