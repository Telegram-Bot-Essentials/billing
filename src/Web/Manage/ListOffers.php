<?php

namespace TelegramBotEssentials\Billing\Web\Manage;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use TelegramBotEssentials\Billing\Services\OfferService;
use TelegramBotEssentials\Essence\Web\Filament\Concerns\GuardsResourcePage;

class ListOffers extends ListRecords
{
    use GuardsResourcePage;

    protected static string $resource = OfferResource::class;

    /** @return array<Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label((string) __('tbe-billing::web.create_offer'))
                ->icon(Heroicon::OutlinedPlus)
                ->schema([
                    TextInput::make('code')->label((string) __('tbe-billing::web.code'))->required()->maxLength(255),
                    OfferResource::typeSelect(),
                    TextInput::make('amount')->label((string) __('tbe-billing::web.fields.amount'))->required()->numeric(),
                    ...OfferResource::limitFields(),
                    TextInput::make('expires_at')->label((string) __('tbe-billing::web.fields.expires_in_days'))->integer()->helperText((string) __('tbe-billing::web.optional')),
                ])
                ->action(function (array $data, Action $action, OfferService $offers): void {
                    $botId = (int) wHook()->bot()->id;
                    $code = $data['code'] ?? null;
                    if ($offers->isCodeTaken($botId, is_string($code) ? $code : '')) {
                        Notification::make()->title((string) __('tbe-billing::offers.wizard.errors.codeTaken'))->danger()->send();
                        $action->halt();
                    }

                    try {
                        /** Only what was filled in: the bot asks for the rest as optional. */
                        $answers = [];
                        foreach ($data as $field => $value) {
                            if (is_string($field) && $value !== null && $value !== '') {
                                $answers[$field] = $value;
                            }
                        }
                        $offer = $offers->createFromAnswers($botId, $answers);
                    } catch (ValidationException $e) {
                        Notification::make()->title(collect($e->errors())->flatten()->implode(' '))->danger()->send();
                        $action->halt();

                        return;
                    }

                    $this->redirect(ViewOffer::getUrl(['record' => $offer]));
                }),
        ];
    }
}
