<?php

namespace TelegramBotEssentials\Billing\Web\Manage;

use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use TelegramBotEssentials\Billing\Models\Offer;
use TelegramBotEssentials\Essence\Web\Filament\PanelDates;
use TelegramBotEssentials\Essence\Web\Filament\PanelGroup;
use TelegramBotEssentials\Essence\Web\Filament\PanelResource;
use UnitEnum;

/**
 * Discount codes. Every value goes through OfferService, the bot's own
 * parsing and limits, so a code made here behaves as one made in Telegram.
 */
class OfferResource extends PanelResource
{
    protected static ?string $model = Offer::class;

    protected static ?string $ability = 'billing.offers.manage';

    protected static ?string $slug = 'offers';

    protected static ?string $tenantOwnershipRelationshipName = 'bot';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = PanelGroup::Marketing;

    public static function getNavigationLabel(): string
    {
        return (string) __('tbe-billing::web.nav_offers');
    }

    public static function getModelLabel(): string
    {
        return (string) __('tbe-billing::web.offer');
    }

    public static function getPluralModelLabel(): string
    {
        return (string) __('tbe-billing::web.nav_offers');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('redemptions'))
            ->columns([
                TextColumn::make('code')->label((string) __('tbe-billing::web.code'))->searchable()->copyable()->weight('bold'),
                TextColumn::make('amount')->label((string) __('tbe-billing::web.discount'))->state(fn (Offer $record): string => self::discount($record)),
                TextColumn::make('redemptions_count')->label((string) __('tbe-billing::web.redeemed'))
                    ->state(fn (Offer $record): string => $record->usage_limit ? $record->redemptions_count.' / '.$record->usage_limit : (string) $record->redemptions_count)
                    ->sortable(),
                PanelDates::since(TextColumn::make('expires_at'))->label((string) __('tbe-billing::web.expires'))->placeholder('—')
                    ->color(fn (Offer $record): ?string => $record->isExpired() ? 'danger' : null)->sortable(),
                ToggleColumn::make('is_enabled')->label((string) __('tbe-billing::web.enabled')),
            ])
            ->defaultSort('id', 'desc')
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->emptyStateHeading((string) __('tbe-billing::web.empty.offers'))
            ->recordUrl(fn (Offer $record): string => ViewOffer::getUrl(['record' => $record]));
    }

    public static function discount(Offer $offer): string
    {
        return $offer->type === 'percentage'
            ? rtrim(rtrim($offer->amount, '0'), '.').'%'.($offer->max_discount !== null ? ' · ≤ '.InvoiceResource::money($offer->max_discount) : '')
            : InvoiceResource::money($offer->amount);
    }

    /**
     * The optional fields as the bot asks for them. Expiry is in days from now.
     *
     * @return list<TextInput>
     */
    public static function limitFields(): array
    {
        $field = fn (string $name) => TextInput::make($name)
            ->label((string) __('tbe-billing::web.fields.'.$name))
            ->helperText((string) __('tbe-billing::web.optional'));

        return [
            $field('max_discount')->numeric()->visible(fn (Get $get): bool => $get('type') === 'percentage'),
            $field('min_price')->numeric(),
            $field('max_price')->numeric(),
            $field('usage_limit')->integer(),
            $field('usage_limit_per_user')->integer(),
        ];
    }

    public static function typeSelect(): Select
    {
        return Select::make('type')
            ->label((string) __('tbe-billing::web.type'))
            ->options([
                'percentage' => (string) __('tbe-billing::web.types.percentage'),
                'fixed' => (string) __('tbe-billing::web.types.fixed'),
            ])
            ->required()
            ->live();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOffers::route('/'),
            'view' => ViewOffer::route('/{record}'),
        ];
    }
}
