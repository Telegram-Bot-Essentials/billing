<?php

namespace TelegramBotEssentials\Billing\Telegram\CallbackQueries\Admin;

use Illuminate\Contracts\Container\BindingResolutionException;
use Telegram\Bot\Exceptions\TelegramSDKException;
use TelegramBotEssentials\Billing\Models\Invoice;
use TelegramBotEssentials\Billing\Services\InvoiceAdmin;
use TelegramBotEssentials\Billing\Telegram\Features\Admin\ManageInvoicesFeature;
use TelegramBotEssentials\Essence\Exceptions\LogicException;
use TelegramBotEssentials\Essence\Models\BotUser;
use TelegramBotEssentials\Essence\Models\MessageMeta;
use TelegramBotEssentials\Essence\Telegram\CallbackQueries\CallbackQuery;

class ManageInvoicesQuery extends CallbackQuery
{
    protected string $type = 'MANAGEINVOICES';

    protected ?string $ability = 'billing.invoices.manage';

    public function start(int $page = 1, int $currentPage = 0, string $sortBy = 'id', string $sortDir = 'desc', int $userId = 0): void
    {
        ManageInvoicesFeature::menu($page, $currentPage, $sortBy, $sortDir, $userId)->update();
    }

    /**
     * The "invoices" section of a member's profile in user management.
     */
    public function user(BotUser $botUser): void
    {
        ManageInvoicesFeature::menu(userId: $botUser->id)->update();
    }

    /**
     * @throws TelegramSDKException
     */
    public function show(Invoice $invoice, int $lastPage = 1, string $sortBy = 'id', string $sortDir = 'desc', int $userId = 0): void
    {
        ManageInvoicesFeature::show($invoice, $lastPage, $sortBy, $sortDir, $userId)->update();
    }

    /**
     * @throws TelegramSDKException
     */
    public function markAsPaid(Invoice $invoice, int $lastPage = 1, string $sortBy = 'id', string $sortDir = 'desc', int $userId = 0): void
    {
        if (! app(InvoiceAdmin::class)->setStatus($invoice, 'paid')) {
            $this->alert(__('tbe-billing::manage_invoices.alerts.already_paid'));

            return;
        }
        ManageInvoicesFeature::show($invoice, $lastPage, $sortBy, $sortDir, $userId)->update();
    }

    /**
     * Try again to deliver what a paid invoice paid for.
     *
     * @throws TelegramSDKException
     */
    public function retryFulfillment(Invoice $invoice, int $lastPage = 1, string $sortBy = 'id', string $sortDir = 'desc', int $userId = 0): void
    {
        $done = app(InvoiceAdmin::class)->retryFulfillment($invoice);

        $this->alert(__(match ($done) {
            null => 'tbe-billing::manage_invoices.alerts.already_fulfilled',
            true => 'tbe-billing::manage_invoices.alerts.fulfilled',
            false => 'tbe-billing::manage_invoices.alerts.still_not_fulfilled',
        }));

        if ($done !== null) {
            ManageInvoicesFeature::show($invoice, $lastPage, $sortBy, $sortDir, $userId)->update();
        }
    }

    /**
     * @throws TelegramSDKException
     */
    public function markAsPending(Invoice $invoice, int $lastPage = 1, string $sortBy = 'id', string $sortDir = 'desc', int $userId = 0): void
    {
        if (! app(InvoiceAdmin::class)->setStatus($invoice, 'pending')) {
            $this->alert(__('tbe-billing::manage_invoices.alerts.already_pending'));

            return;
        }
        ManageInvoicesFeature::show($invoice, $lastPage, $sortBy, $sortDir, $userId)->update();
    }

    /**
     * @throws TelegramSDKException
     */
    public function markAsFailed(Invoice $invoice, int $lastPage = 1, string $sortBy = 'id', string $sortDir = 'desc', int $userId = 0): void
    {
        if (! app(InvoiceAdmin::class)->setStatus($invoice, 'failed')) {
            $this->alert(__('tbe-billing::manage_invoices.alerts.already_failed'));

            return;
        }
        ManageInvoicesFeature::show($invoice, $lastPage, $sortBy, $sortDir, $userId)->update();
    }

    /**
     * @throws LogicException
     * @throws BindingResolutionException
     * @throws TelegramSDKException
     */
    public function setStartPage(string $sortBy = 'id', string $sortDir = 'desc', int $userId = 0): void
    {
        $messageMeta = MessageMeta::makeWithCurrentMessage();
        $messageMeta->lockAction(__('tbe-billing::manage_invoices.main.text.waiting_page'));
        wHook()->conversation()->changeState(encodeAnswerState($this->type, 'setStartPage', [
            'message_meta_id' => $messageMeta->id,
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
            'userId' => $userId,
        ]));
        wHook()->api()->sendMessage([
            'chat_id' => wHook()->user()->telegramUser->peer_id,
            'text' => __('tbe-billing::manage_invoices.main.text.enter_page'),
            'reply_markup' => replyKeyboard(),
        ]);
    }

    /**
     * @throws TelegramSDKException
     */
    private function alert(string $text): void
    {
        wHook()->api()->answerCallbackQuery([
            'callback_query_id' => wHook()->update()->callbackQuery->id,
            'text' => $text,
            'show_alert' => true,
        ]);
    }
}
