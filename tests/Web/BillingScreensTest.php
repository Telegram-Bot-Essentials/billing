<?php

declare(strict_types=1);

use Filament\Livewire\GlobalSearch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use TelegramBotEssentials\Billing\Models\Invoice;
use TelegramBotEssentials\Billing\Models\Offer;
use TelegramBotEssentials\Billing\Models\OfferRedemption;
use TelegramBotEssentials\Billing\Web\Manage\InvoiceResource;
use TelegramBotEssentials\Billing\Web\Manage\ListOffers;
use TelegramBotEssentials\Billing\Web\Manage\ViewInvoice;
use TelegramBotEssentials\Billing\Web\Manage\ViewOffer;
use TelegramBotEssentials\Billing\Web\Widgets\RevenueByTypeChart;
use TelegramBotEssentials\Billing\Web\Widgets\RevenueChart;
use TelegramBotEssentials\Billing\Web\Widgets\RevenueStats;
use TelegramBotEssentials\Essence\Models\BotUser;
use TelegramBotEssentials\Essence\Web\WebAccounts;

class WebTestOrder extends Model
{
    protected $table = 'web_test_orders';

    public $timestamps = false;

    protected $guarded = [];

    public static bool $fails = false;

    public static int $delivered = 0;

    public function invoicePaidHook(): void
    {
        if (self::$fails) {
            throw new RuntimeException('panel is down');
        }
        self::$delivered++;
    }
}

function invoiceFor(BotUser $user, string $status = 'pending', string $price = '5000'): Invoice
{
    $order = WebTestOrder::query()->create();

    $invoice = Invoice::query()->create([
        'bot_id' => $user->bot_id, 'bot_user_id' => $user->id,
        'payable_type' => WebTestOrder::class, 'payable_id' => $order->id,
        'price' => $price,
    ]);
    // status is guarded: only the invoice's own transitions set it.
    $invoice->forceFill(['status' => $status, 'fulfilled_at' => $status === 'paid' ? now() : null])->saveQuietly();

    return $invoice;
}

beforeEach(function () {
    Schema::create('web_test_orders', fn ($table) => $table->id());
    WebTestOrder::$fails = false;
    WebTestOrder::$delivered = 0;
    config(['queue.default' => 'sync']);

    $this->bot = $this->makeBot(['bot_owner_peer_id' => 9801]);
    $this->admin = $this->grant($this->makeBotUser($this->bot, 9801), 'billing.invoices.manage', 'billing.offers.manage', 'web.manage');
    $this->member = $this->makeBotUser($this->bot, 9802);
    $this->member->telegramUser->update(['username' => 'buyer']);
    $this->account = $this->panelAccount($this->admin);
    Auth::guard(WebAccounts::guard())->login($this->account);
    $this->base = '/manage/'.$this->bot->unique_id;
});

describe('invoices', function () {
    it('lists this bot\'s invoices only', function () {
        invoiceFor($this->member, 'paid', '7700');
        $otherBot = $this->makeBot(['unique_id' => 'other-bot']);
        invoiceFor($this->makeBotUser($otherBot, 9900), 'paid', '1234567');

        $this->get($this->base.'/invoices')
            ->assertOk()
            ->assertSee('@buyer')
            ->assertSee(currency()->priceFormat('7700'))
            ->assertDontSee(currency()->priceFormat('1234567'));
    });

    it('keeps them from anyone without billing.invoices.manage', function () {
        $limited = $this->grant($this->makeBotUser($this->bot, 9803), 'web.manage');
        Auth::guard(WebAccounts::guard())->login($this->panelAccount($limited));

        $this->get($this->base.'/invoices')->assertForbidden();
    });

    it('marks paid, which delivers the order', function () {
        $invoice = invoiceFor($this->member);
        $this->enterPanel('manage', $this->bot, $this->account);

        Livewire::test(ViewInvoice::class, ['record' => $invoice->id])->callAction('mark_paid');

        expect($invoice->fresh()->status)->toBe('paid')->and(WebTestOrder::$delivered)->toBe(1);
    });

    it('retries a delivery that failed', function () {
        $this->enterPanel('manage', $this->bot, $this->account);
        WebTestOrder::$fails = true;
        $invoice = invoiceFor($this->member);
        $invoice->markAsPaid();
        expect($invoice->fresh()->needsFulfillment())->toBeTrue();

        WebTestOrder::$fails = false;
        Livewire::test(ViewInvoice::class, ['record' => $invoice->id])->assertSee('panel is down')->callAction('retry');

        expect($invoice->fresh()->needsFulfillment())->toBeFalse();
    });

    it('narrows to one member from their profile', function () {
        invoiceFor($this->member, 'pending', '1111');
        invoiceFor($this->admin, 'pending', '2222');
        $this->enterPanel('manage', $this->bot, $this->account);

        $url = InvoiceResource::urlForMember($this->member);

        $this->get($url)->assertOk()->assertSee(currency()->priceFormat('1111'))->assertDontSee(currency()->priceFormat('2222'));
    });

    it('does not open another bot\'s invoice', function () {
        $otherBot = $this->makeBot(['unique_id' => 'other-bot']);

        $this->get($this->base.'/invoices/'.invoiceFor($this->makeBotUser($otherBot, 9901))->id)->assertNotFound();
    });

    // One Livewire update per test: Livewire skips persistent middleware it already ran for the route.
    it('marks over a real request', function () {
        $invoice = invoiceFor($this->member);

        $this->livewireRequest($this->base.'/invoices/'.$invoice->id, 'ViewInvoice', 'mountAction', ['mark_failed'])->assertOk();
    });

    it('refuses invoice updates once signed out', function () {
        $invoice = invoiceFor($this->member);

        $this->livewireRequest($this->base.'/invoices/'.$invoice->id, 'ViewInvoice', 'mountAction', ['mark_paid'],
            fn () => Auth::guard(WebAccounts::guard())->logout())->assertUnauthorized();
        expect($invoice->fresh()->status)->toBe('pending');
    });
});

describe('offer codes', function () {
    it('creates one with the bot\'s rules', function () {
        $this->enterPanel('manage', $this->bot, $this->account);

        Livewire::test(ListOffers::class)
            ->callAction('create', ['code' => 'spring', 'type' => 'percentage', 'amount' => '20', 'max_discount' => '50000', 'usage_limit' => '10', 'expires_at' => '7']);

        $offer = Offer::query()->where('code', 'SPRING')->firstOrFail();
        expect($offer->type)->toBe('percentage')
            ->and((float) $offer->amount)->toBe(20.0)
            ->and($offer->usage_limit)->toBe(10)
            ->and($offer->expires_at?->isFuture())->toBeTrue();
    });

    it('refuses what the bot refuses', function () {
        Offer::query()->create(['bot_id' => $this->bot->id, 'code' => 'TAKEN', 'type' => 'fixed', 'amount' => '100']);
        $this->enterPanel('manage', $this->bot, $this->account);

        Livewire::test(ListOffers::class)->callAction('create', ['code' => 'taken', 'type' => 'fixed', 'amount' => '100'])->assertNotified();
        Livewire::test(ListOffers::class)->callAction('create', ['code' => 'toomuch', 'type' => 'percentage', 'amount' => '150'])->assertNotified();

        expect(Offer::query()->count())->toBe(1);
    });

    it('edits, clearing what is left empty', function () {
        $offer = Offer::query()->create(['bot_id' => $this->bot->id, 'code' => 'EDIT', 'type' => 'fixed', 'amount' => '100', 'usage_limit' => 5]);
        $this->enterPanel('manage', $this->bot, $this->account);

        Livewire::test(ViewOffer::class, ['record' => $offer->id])
            ->callAction('edit', ['amount' => '250', 'usage_limit' => '', 'min_price' => '1000']);

        $offer->refresh();
        expect((float) $offer->amount)->toBe(250.0)->and($offer->usage_limit)->toBeNull()->and((float) $offer->min_price)->toBe(1000.0);
    });

    it('keeps a redeemed code from being deleted', function () {
        $offer = Offer::query()->create(['bot_id' => $this->bot->id, 'code' => 'USED', 'type' => 'fixed', 'amount' => '100']);
        OfferRedemption::query()->create(['offer_id' => $offer->id, 'invoice_id' => invoiceFor($this->member)->id, 'bot_user_id' => $this->member->id, 'amount_applied' => '100']);
        $this->enterPanel('manage', $this->bot, $this->account);

        Livewire::test(ViewOffer::class, ['record' => $offer->id])->assertActionHidden('delete')->callAction('toggle');

        expect($offer->fresh()->is_enabled)->toBeFalse();
    });
});

describe('revenue widgets', function () {
    it('sums what was paid this month, per day and per kind of order', function () {
        invoiceFor($this->member, 'paid', '3000');
        invoiceFor($this->member, 'paid', '2000');
        invoiceFor($this->member, 'pending', '9999');
        $this->enterPanel('manage', $this->bot, $this->account);

        Livewire::test(RevenueStats::class)->assertSee(currency()->priceFormat('5000'));

        $chart = Livewire::test(RevenueChart::class);
        $data = (fn () => $this->getCachedData())->call($chart->instance());
        expect(array_sum($data['datasets'][0]['data']))->toBe(5000.0)
            ->and($data['datasets'])->toHaveCount(1);

        $byType = Livewire::test(RevenueByTypeChart::class);
        expect((fn () => $this->getCachedData())->call($byType->instance())['datasets'][0]['data'])->toBe([5000.0]);
    });

    it('shows the revenue cards above the invoice list', function () {
        invoiceFor($this->member, 'paid', '4321');

        $this->get($this->base.'/invoices')->assertOk()->assertSee(__('tbe-billing::web.charts.revenue_30'));
    });

    it('hides them from who may not manage invoices', function () {
        $limited = $this->grant($this->makeBotUser($this->bot, 9804), 'web.manage');
        $this->enterPanel('manage', $this->bot, $this->panelAccount($limited));

        expect(RevenueStats::canView())->toBeFalse()->and(RevenueChart::canView())->toBeFalse();
    });
});

describe('sidebar search', function () {
    it('finds this bot\'s invoices by member, never another bot\'s', function () {
        $mine = invoiceFor($this->member, 'paid', '7700');
        $otherBot = $this->makeBot(['unique_id' => 'other-bot']);
        $outsider = $this->makeBotUser($otherBot, 9900);
        $outsider->telegramUser->update(['username' => 'buyer_outsider']);
        $theirs = invoiceFor($outsider, 'paid', '1234567');
        $this->enterPanel('manage', $this->bot, $this->account);

        Livewire::test(GlobalSearch::class)->set('search', 'buyer')
            ->assertSee('#'.$mine->id)
            ->assertDontSee('buyer_outsider')
            ->assertDontSee('1,234,567');
    });
});
