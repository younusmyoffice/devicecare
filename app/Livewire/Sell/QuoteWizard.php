<?php

namespace App\Livewire\Sell;

use App\Models\Brand;
use App\Models\BuybackBasePrice;
use App\Models\BuybackQuestion;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\TimeSlot;
use App\Services\BuybackPricingService;
use App\Services\BuybackService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.site')]
class QuoteWizard extends Component
{
    #[Url]
    public ?string $category = null;

    #[Url]
    public ?string $brand = null;

    #[Url]
    public ?string $model = null;

    public ?int $categoryId = null;

    public ?int $brandId = null;

    public ?int $modelId = null;

    public int $step = 1;

    public array $answers = [];

    public string $sellerName = '';

    public string $sellerPhone = '';

    public string $sellerEmail = '';

    public string $pincode = '';

    public string $addressLine1 = '';

    public string $slotDate = '';

    public ?int $timeSlotId = null;

    public string $imei = '';

    public ?string $requestCode = null;

    public function mount(): void
    {
        $this->slotDate = now()->addDay()->toDateString();
        $this->sellerName = auth()->user()->name ?? '';
        $this->sellerPhone = auth()->user()->phone ?? '';

        if ($this->category) {
            $this->categoryId = DeviceCategory::where('slug', $this->category)->value('id');
        }
        if ($this->brand && $this->categoryId) {
            $this->brandId = Brand::where('slug', $this->brand)->value('id');
        }
        if ($this->model && $this->brandId) {
            $this->modelId = DeviceModel::where('brand_id', $this->brandId)->where('slug', $this->model)->value('id');
        }

        if ($this->modelId) {
            $this->step = 4;
        } elseif ($this->brandId) {
            $this->step = 3;
        } elseif ($this->categoryId) {
            $this->step = 2;
        }
    }

    public function selectCategory(int $id): void
    {
        $this->categoryId = $id;
        $this->brandId = null;
        $this->modelId = null;
        $this->answers = [];
        $this->step = 2;
    }

    public function selectBrand(int $id): void
    {
        $this->brandId = $id;
        $this->modelId = null;
        $this->step = 3;
    }

    public function selectModel(int $id): void
    {
        $this->modelId = $id;
        $this->step = 4;
    }

    public function continueToDetails(): void
    {
        $this->validate([
            'modelId' => ['required', 'exists:device_models,id'],
            'answers' => ['array'],
        ]);

        $this->step = 5;
    }

    public function submit(BuybackService $buybacks): void
    {
        $this->validate([
            'modelId' => ['required', 'exists:device_models,id'],
            'sellerName' => ['required', 'string', 'max:120'],
            'sellerPhone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'pincode' => ['required', 'digits:6'],
            'addressLine1' => ['required', 'string', 'max:191'],
            'slotDate' => ['required', 'date', 'after_or_equal:today'],
        ], [], ['sellerPhone' => 'mobile number']);

        $answers = array_map(fn ($value) => is_numeric($value) ? (int) $value : $value, $this->answers);

        $request = $buybacks->createRequest([
            'device_model_id' => $this->modelId,
            'answers' => $answers,
            'seller_name' => $this->sellerName,
            'seller_phone' => $this->sellerPhone,
            'seller_email' => $this->sellerEmail ?: null,
            'pincode' => $this->pincode,
            'address_snapshot' => [
                'name' => $this->sellerName,
                'phone' => $this->sellerPhone,
                'line1' => $this->addressLine1,
                'city' => current_city()?->name,
                'pincode' => $this->pincode,
            ],
            'slot_date' => $this->slotDate,
            'time_slot_id' => $this->timeSlotId,
            'imei' => $this->imei ?: null,
        ], auth()->user());

        $this->requestCode = $request->code;
        $this->step = 6;
    }

    public function back(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    public function render(BuybackPricingService $pricing)
    {
        $deviceModel = $this->modelId ? DeviceModel::with('brand')->find($this->modelId) : null;

        $questions = $this->categoryId
            ? BuybackQuestion::where('is_active', true)
                ->where(fn ($q) => $q->where('category_id', $this->categoryId)->orWhereNull('category_id'))
                ->with('options')
                ->orderBy('sort_order')
                ->get()
            : collect();

        $variants = $deviceModel
            ? BuybackBasePrice::where('device_model_id', $deviceModel->id)->where('is_active', true)->get()
            : collect();

        $answers = array_map(fn ($value) => is_numeric($value) ? (int) $value : $value, $this->answers);
        $estimate = $deviceModel ? $pricing->estimate($deviceModel, $answers) : null;
        $hasBasePrice = $deviceModel && $pricing->basePriceFor($deviceModel, (string) ($answers['variant'] ?? 'default')) !== null;

        return view('livewire.sell.quote-wizard', [
            'categories' => DeviceCategory::active()->get(),
            'brands' => $this->categoryId ? Brand::active()->whereHas('models', fn ($q) => $q->where('category_id', $this->categoryId))->get() : collect(),
            'models' => $this->brandId ? DeviceModel::active()->where('brand_id', $this->brandId)->orderBy('name')->get() : collect(),
            'deviceModel' => $deviceModel,
            'questions' => $questions,
            'variants' => $variants,
            'estimate' => $estimate,
            'hasBasePrice' => $hasBasePrice,
            'slots' => TimeSlot::active()->where(fn ($q) => $q->where('service_type', 'pickup')->orWhere('service_type', 'repair'))->get(),
        ]);
    }
}
