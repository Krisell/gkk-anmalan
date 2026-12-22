<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\Fortnox;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\select;

class FortnoxVerifyPayment extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fortnox:verify-payment {--all : Kontrollera alla betalningar}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verify payments in Fortnox';

    /**
     * Execute the console command.
     */
    public function handle(Fortnox $fortnox)
    {
        if (! $fortnox->token()) {
            $this->error('Fortnox integration not activated.');

            return;
        }

        $target = 'ALL';

        if ($this->option('all')) {
            $this->info('Kontrollerar alla omarkerade betalningar mot Fortnox.');
        } else {
            $target = select(
                label: 'Vill du kontrollera alla betalningar eller enbart senaste 10?',
                options: [
                    'LATEST_10' => 'Senaste 10',
                    'ALL' => 'Alla',
                ],
            );
        }

        $paymentsQuery = Payment::query()
            ->whereNotNull('fortnox_invoice_document_number')
            ->whereNull('state');

        if ($target === 'LATEST_10') {
            $paymentsQuery->latest()->take(10);
        }

        $payments = $paymentsQuery->get();

        if ($this->option('all')) {
            $confirmed = true;
        } else {
            $confirmed = confirm(
                label: "{$payments->count()} fakturor är inte markerade som betalda. Vill du kontrollera dessa mot Fortnox?",
                default: false,
                yes: 'Ja',
                no: 'Nej',
            );
        }

        if (! $confirmed) {
            return;
        }

        $failed = 0;

        foreach ($payments as $index => $payment) {
            if ($index > 0 && $index % 5 === 0) {
                \sleep(2);
            }

            if (! $this->verifyPayment($fortnox, $payment)) {
                $failed++;
            }
        }

        // Nobody sees the output of the scheduled runs, but an exit code other than 0 is logged
        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function verifyPayment(Fortnox $fortnox, Payment $payment): bool
    {
        try {
            $response = Http::withToken($fortnox->token())->get("https://api.fortnox.se/3/invoices/{$payment->fortnox_invoice_document_number}")->throw();
        } catch (RequestException|ConnectionException $e) {
            $this->error("Faktura {$payment->fortnox_invoice_document_number} kunde inte kontrolleras: ".Fortnox::errorMessage($e));

            return false;
        }

        if ($response->json('Invoice.FinalPayDate') !== null) {
            $payment->update(['state' => 'PAID']);

            $this->info("Faktura {$payment->fortnox_invoice_document_number} är markerad som betald.");
        }

        return true;
    }
}
