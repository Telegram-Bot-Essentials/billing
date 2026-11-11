<?php

namespace TelegramBotEssentials\Billing\Web\Manage;

use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use TelegramBotEssentials\Billing\Models\Invoice;
use TelegramBotEssentials\Billing\Services\InvoiceAdmin;
use TelegramBotEssentials\Billing\Services\InvoiceStats;
use TelegramBotEssentials\Billing\Web\Widgets\RevenueStats;
use TelegramBotEssentials\Essence\Models\BotUser;
use TelegramBotEssentials\Essence\Web\Filament\PanelDates;
use TelegramBotEssentials\Essence\Web\Filament\PanelGroup;
use TelegramBotEssentials\Essence\Web\Filament\PanelMembers;
use TelegramBotEssentials\Essence\Web\Filament\PanelResource;
use UnitEnum;

/** Every invoice of the bot: what it was for, whether it was paid and delivered. */
class InvoiceResource extends PanelResource
{
    protected static ?string $model = Invoice::class;

    protected static ?string $ability = 'billing.invoices.manage';

    protected static ?string $slug = 'invoices';

    protected static ?string $tenantOwnershipRelationshipName = 'bot';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = PanelGroup::Sales;

    public static function getNavigationLabel(): string
    {
        return (string) __('tbe-billing::web.nav_invoices');
    }

    public static function getModelLabel(): string
    {
        return (string) __('tbe-billing::web.invoice');
    }

    public static function getPluralModelLabel(): string
    {
        return (string) __('tbe-billing::web.nav_invoices');
    }

    /** Paid but not delivered: the ones an admin has to look at, inside the current bot. */
    public static function waitingCount(): int
    {
        return static::getEloquentQuery()->where('status', 'paid')->whereNull('fulfilled_at')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    /** @return list<string> an invoice by its number, or its member's username */
    public static function getGloballySearchableAttributes(): array
    {
        return ['id', 'botUser.telegramUser.username'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        return $record instanceof Invoice ? '#'.$record->id : '';
    }

    /** @return array<string, string> */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return $record instanceof Invoice ? [
            (string) __('tbe-billing::web.member') => PanelMembers::label($record->botUser),
            (string) __('tbe-billing::web.price') => self::money($record->price),
        ] : [];
    }

    public static function getGlobalSearchResultUrl(Model $record): string
    {
        return ViewInvoice::getUrl(['record' => $record]);
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with('botUser.telegramUser');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['botUser.telegramUser', 'offer']))
            ->columns([
                TextColumn::make('id')->label('#')->sortable()->copyable(),
                TextColumn::make('member')
                    ->label((string) __('tbe-billing::web.member'))
                    ->state(fn (Invoice $record): string => self::memberName($record->botUser)),
                TextColumn::make('payable_type')
                    ->label((string) __('tbe-billing::web.for'))
                    ->formatStateUsing(fn (string $state): string => InvoiceStats::labelFor($state)),
                TextColumn::make('price')
                    ->label((string) __('tbe-billing::web.price'))
                    ->formatStateUsing(fn (mixed $state): string => self::money($state))
                    ->sortable(),
                TextColumn::make('status')
                    ->label((string) __('tbe-billing::web.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::statusLabel($state))
                    ->color(fn (string $state): string => self::statusColor($state)),
                IconColumn::make('undelivered')
                    ->label((string) __('tbe-billing::web.undelivered'))
                    ->state(fn (Invoice $record): bool => $record->needsFulfillment())
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedExclamationTriangle)->trueColor('danger')
                    ->falseIcon('')->toggleable(),
                TextColumn::make('offer.code')->label((string) __('tbe-billing::web.offer'))->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                PanelDates::since(TextColumn::make('created_at'))->label((string) __('tbe-billing::web.created'))->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label((string) __('tbe-billing::web.status'))
                    ->options(fn (): array => array_combine(InvoiceAdmin::STATUSES, array_map(self::statusLabel(...), InvoiceAdmin::STATUSES))),
                SelectFilter::make('payable_type')
                    ->label((string) __('tbe-billing::web.for'))
                    ->options(fn (): array => Invoice::query()->distinct()->pluck('payable_type')
                        ->filter(fn (mixed $type): bool => is_string($type))
                        ->mapWithKeys(fn (string $type): array => [$type => InvoiceStats::labelFor($type)])
                        ->all()),
                Filter::make('undelivered')
                    ->label((string) __('tbe-billing::web.undelivered_only'))
                    ->query(fn (Builder $query): Builder => $query->where('status', 'paid')->whereNull('fulfilled_at')),
                // From a member's profile: their invoices.
                SelectFilter::make('member')
                    ->label((string) __('tbe-billing::web.member'))
                    ->relationship('botUser', 'id')
                    ->getOptionLabelFromRecordUsing(fn (BotUser $record): string => self::memberName($record))
                    ->searchable(false),
            ])
            ->defaultSort('id', 'desc')
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->emptyStateHeading((string) __('tbe-billing::web.empty.invoices'))
            ->recordUrl(fn (Invoice $record): string => ViewInvoice::getUrl(['record' => $record]));
    }

    /** The invoice list narrowed to one member, for their profile. */
    public static function urlForMember(BotUser $member): string
    {
        return static::getUrl('index').'?'.http_build_query(['filters' => ['member' => ['value' => $member->getKey()]]]);
    }

    public static function memberName(mixed $user): string
    {
        return PanelMembers::label($user);
    }

    public static function money(mixed $amount): string
    {
        return currency()->priceFormat(is_numeric($amount) ? (string) $amount : '0');
    }

    public static function statusLabel(string $status): string
    {
        return (string) __('tbe-billing::web.statuses.'.$status);
    }

    public static function statusColor(string $status): string
    {
        return match ($status) {
            'paid' => 'success',
            'failed' => 'danger',
            default => 'warning',
        };
    }

    public static function getWidgets(): array
    {
        return [RevenueStats::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoices::route('/'),
            'view' => ViewInvoice::route('/{record}'),
        ];
    }
}
