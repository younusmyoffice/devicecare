<?php

namespace App\Filament\Admin\Resources\RepairJobs\Schemas;

use App\Models\RepairJob;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class RepairJobInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('code'),
                TextEntry::make('user.name')
                    ->label('User')
                    ->placeholder('-'),
                TextEntry::make('category.name')->label('Category')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('brand.name')
                    ->label('Brand')
                    ->placeholder('-'),
                TextEntry::make('deviceModel.name')
                    ->label('Device model')
                    ->placeholder('-'),
                TextEntry::make('device_details')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('service_mode')
                    ->badge(),
                TextEntry::make('address.name')
                    ->label('Address')
                    ->placeholder('-'),
                TextEntry::make('address_snapshot')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('pincode')
                    ->placeholder('-'),
                TextEntry::make('slot_date')
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('timeSlot.id')
                    ->label('Time slot')
                    ->placeholder('-'),
                TextEntry::make('technician.name')
                    ->label('Technician')
                    ->placeholder('-'),
                TextEntry::make('status')
                    ->badge(),
                TextEntry::make('diagnosis')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('quote_amount')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('quote_sent_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('approved_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('rejected_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('inspection_fee')
                    ->numeric(),
                TextEntry::make('services_total')
                    ->numeric(),
                TextEntry::make('parts_total')
                    ->numeric(),
                TextEntry::make('total')
                    ->numeric(),
                TextEntry::make('payment_status')
                    ->badge(),
                TextEntry::make('payment_method')
                    ->placeholder('-'),
                TextEntry::make('amount_paid')
                    ->numeric(),
                TextEntry::make('warranty_days')
                    ->numeric(),
                TextEntry::make('warranty_until')
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('rating')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('rating_comment')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('notes')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('photos')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('cancelled_reason')
                    ->placeholder('-'),
                TextEntry::make('assigned_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('completed_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('deleted_at')
                    ->dateTime()
                    ->visible(fn (RepairJob $record): bool => $record->trashed()),
            ]);
    }
}
