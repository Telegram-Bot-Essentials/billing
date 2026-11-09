<?php

namespace TelegramBotEssentials\Billing\Web\Manage;

use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use TelegramBotEssentials\Billing\Models\Offer;
use TelegramBotEssentials\Billing\Models\OfferRedemption;
use TelegramBotEssentials\Billing\Services\OfferService;
use TelegramBotEssentials\Essence\Web\Filament\Concerns\GuardsResourcePage;

/** One offer code: its terms, how it has been used, and the bot's edit, toggle and delete. */
class ViewOffer extends Page
{
    use GuardsResourcePage;
    use InteractsWithRecord;

    protected static string $resource = OfferResource::class;

    protected string $view = 'tbe-billing::web.offer';

    /** The fields an edit may clear by leaving them empty. */
    private const CLEARABLE = ['max_discount', 'min_price', 'max_price', 'usage_limit', 'usage_limit_per_user'];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function offer(): Offer
    {
        return Offer::query()->whereKey($this->getRecord()->getKey())->firstOrFail();
    }

    public function getTitle(): string
    {
        return $this->offer()->code;
    }

    public function redeemedCount(): int
    {
        return $this->offer()->redemptions()->count();
    }

    public function totalDiscount(): string
    {
        return InvoiceResource::money($this->offer()->redemptions()->sum('amount_applied'));
    }

    /** @return Collection<int, OfferRedemption> */
    public function recent(): Collection
    {
        return $this->offer()->redemptions()->with('botUser.telegramUser')->latest('id')->limit(20)->get();
    }

    /** @return array<Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit')
                ->label((string) __('tbe-billing::web.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->fillForm(fn (): array => [
                    'type' => $this->offer()->type,
                    'amount' => $this->offer()->amount,
                    ...collect(self::CLEARABLE)->mapWithKeys(fn (string $field): array => [$field => $this->offer()->getAttribute($field)])->all(),
                ])
                ->schema([
                    TextInput::make('type')->hidden(),
                    TextInput::make('amount')->label((string) __('tbe-billing::web.fields.amount'))->required()->numeric(),
                    ...OfferResource::limitFields(),
                    TextInput::make('expires_at')->label((string) __('tbe-billing::web.fields.expires_in_days'))->integer()
                        ->helperText(fn (): string => (string) __('tbe-billing::web.expiry_keep', ['date' => $this->offer()->expires_at?->format('Y-m-d') ?? '—'])),
                    Checkbox::make('no_expiry')->label((string) __('tbe-billing::web.no_expiry')),
                ])
                ->action(function (array $data, Action $action, OfferService $offers): void {
                    $offer = $this->offer();
                    $text = fn (string $field): string => is_scalar($data[$field] ?? null) ? trim((string) $data[$field]) : '';

                    try {
                        $offers->assignAmount($offer, $text('amount'));
                        foreach (self::CLEARABLE as $field) {
                            $text($field) === ''
                                ? $offers->clearField($offer, $field)
                                : $offers->assignField($offer, $field, $text($field));
                        }
                        if (($data['no_expiry'] ?? false) === true) {
                            $offers->clearField($offer, 'expires_at');
                        } elseif ($text('expires_at') !== '') {
                            $offers->assignField($offer, 'expires_at', $text('expires_at'));
                        }
                    } catch (ValidationException $e) {
                        Notification::make()->title(collect($e->errors())->flatten()->implode(' '))->danger()->send();
                        $action->halt();

                        return;
                    }

                    $offer->save();
                    Notification::make()->title((string) __('tbe-billing::offers.main.answers.updated'))->success()->send();
                }),
            Action::make('toggle')
                ->label(fn (): string => (string) __($this->offer()->is_enabled ? 'tbe-billing::web.disable' : 'tbe-billing::web.enable'))
                ->color(fn (): string => $this->offer()->is_enabled ? 'gray' : 'success')
                ->action(function (): void {
                    $offer = $this->offer();
                    $offer->update(['is_enabled' => ! $offer->is_enabled]);
                }),
            Action::make('delete')
                ->label((string) __('tbe-billing::web.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                // Redeemed codes stay: invoices point at them.
                ->visible(fn (): bool => $this->redeemedCount() === 0)
                ->action(function (): void {
                    $this->offer()->delete();
                    $this->redirect(OfferResource::getUrl());
                }),
        ];
    }
}
