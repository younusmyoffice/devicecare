<?php

namespace App\Filament\Admin\Resources\Payouts\Tables;

use App\Enums\PayoutStatus;
use App\Models\Payout;
use App\Services\Payouts\PayoutService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class PayoutsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')->label('Reference')->searchable()->copyable(),
                TextColumn::make('payable_type')->label('For')->formatStateUsing(fn (?string $state): string => class_basename((string) $state)),
                TextColumn::make('beneficiary_name')->label('Beneficiary')->searchable()->placeholder('—'),
                TextColumn::make('amount')->money('INR', divideBy: 100)->sortable(),
                TextColumn::make('method')->badge(),
                TextColumn::make('gateway')->badge()->placeholder('manual'),
                TextColumn::make('status')->badge()->color(fn (PayoutStatus $state): string => $state->color()),
                TextColumn::make('failure_reason')->label('Failure')->limit(40)->placeholder('—')->toggleable(),
                TextColumn::make('paid_at')->dateTime()->sortable()->placeholder('—'),
            ])
            ->persistFiltersInSession()
            ->headerActions([
                ExportAction::make()
                    ->label('Export payouts')
                    ->formats([ExportFormat::Csv, ExportFormat::Xlsx])
                    ->columns(['reference' => 'Reference', 'status' => 'Status', 'gateway' => 'Gateway', 'amount' => 'Amount (paise)', 'beneficiary_name' => 'Beneficiary', 'paid_at' => 'Paid at'])
                    ->fileName('payouts-'.now()->format('Ymd-His')),
            ])
            ->filters([
                SelectFilter::make('status')->options(collect(PayoutStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()),
                SelectFilter::make('gateway')->options(['manual' => 'Manual', 'cashfree' => 'Cashfree', 'razorpayx' => 'RazorpayX', 'fake' => 'Fake']),
            ])
            ->recordActions([
                Action::make('retry')
                    ->label('Retry')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn (Payout $record): bool => in_array($record->status, [PayoutStatus::Failed, PayoutStatus::Reversed], true))
                    ->requiresConfirmation()
                    ->action(function (Payout $record): void {
                        try {
                            app(PayoutService::class)->retry($record, auth()->user());
                            Notification::make()->title('Payout retried')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Retry failed')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('receipt')
                    ->icon('heroicon-o-document-arrow-down')
                    ->action(function (Payout $record) {
                        $path = 'payout-receipts/'.$record->reference.'.pdf';
                        Storage::disk('local')->put($path, app(PayoutService::class)->receipt($record));

                        return response()->download(storage_path('app/private/'.$path));
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
