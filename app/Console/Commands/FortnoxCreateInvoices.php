<?php

namespace App\Console\Commands;

use App\Models\Competition;
use App\Models\Payment;
use App\Models\User;
use App\Services\Fortnox;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\select;

class FortnoxCreateInvoices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fortnox:create-invoices {year? : The year to create invoices for (defaults to current year)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create invoices in Fortnox';

    /**
     * Execute the console command.
     */
    public function handle(Fortnox $fortnox)
    {
        if (! $fortnox->token()) {
            $this->error('Fortnox integration not activated.');

            return;
        }

        $type = select(
            label: 'Välj vilken avgift som ska skapas som fakturor i Fortnox',
            options: ['MEMBERSHIP', 'SSFLICENSE', 'COMPETITION', 'OTHER'],
        );

        $description = match ($type) {
            'MEMBERSHIP' => 'Medlemsavgift',
            'SSFLICENSE' => 'Tävlingslicens',
            'COMPETITION' => 'Tävlingavgift',
            'OTHER' => 'Övrig avgift',
            default => throw new \Exception('Invalid type'),
        };

        $year = $this->argument('year') ?? now()->year;

        $this->ensureArticleExists(
            fortnox: $fortnox,
            articleNumber: "GKK-{$type}-{$year}",
            description: "{$description} {$year}",
        );

        if ($type === 'MEMBERSHIP' || $type === 'SSFLICENSE') {
            $this->ensureArticleExists(
                fortnox: $fortnox,
                articleNumber: "GKK-{$type}-{$year}-DISCOUNT",
                description: "{$description} {$year}, rabatterad",
            );
        }

        $payments = Payment::query()
            ->where('year', $year)
            ->whereNull('fortnox_invoice_document_number')
            ->whereNull('state')
            ->whereType($type)
            ->with('competition')
            ->get();

        $confirmed = confirm(
            label: "{$payments->count()} betalningar kommer att skapas som fakturor i Fortnox. Vill du fortsätta?",
            default: false,
            yes: 'Ja',
            no: 'Nej',
        );

        if (! $confirmed) {
            return;
        }

        $created = 0;
        $failed = 0;

        foreach ($payments as $index => $payment) {
            if ($index > 0 && $index % 5 === 0) {
                \sleep(2);
            }

            $this->createInvoice($fortnox, $payment) ? $created++ : $failed++;
        }

        $this->info("{$created} fakturor skapade, {$failed} misslyckades.");
    }

    private function createInvoice(Fortnox $fortnox, Payment $payment): bool
    {
        /** @var User */
        $user = $payment->user;

        $articleNumber = "GKK-{$payment->type}-{$payment->year}";

        if ($payment->modifier === 'AGE_DISCOUNT' || $payment->modifier === 'STUDENT_DISCOUNT' || $payment->modifier === 'YOUTH') {
            $articleNumber .= '-DISCOUNT';
        }

        $invoiceRow = [
            'ArticleNumber' => $articleNumber,
            'Price' => $payment->sek_amount,
            'Discount' => $payment->sek_discount,
            'DiscountType' => 'AMOUNT',
            'DeliveredQuantity' => 1,
            'VAT' => 0,
        ];

        if ($payment->type === 'COMPETITION') {
            $invoiceRow['AccountNumber'] = 3410;

            /** @var ?Competition $competition */
            $competition = $payment->competition;

            if ($competition) {
                $competitionName = $competition->name;
                $competitionDate = $competition->date ? $competition->date->format('Y-m-d') : null;

                $description = $competitionName;

                if ($competitionDate) {
                    $description .= " ({$competitionDate})";
                }

                $invoiceRow['Description'] = $description;
            }
        }

        $invoiceRows = [$invoiceRow];

        $data = [
            'Invoice' => [
                'DueDate' => now()->addDays(30)->format('Y-m-d'),
                'Comments' => 'Created by GKK integration',
                'CustomerNumber' => $user->fortnox_customer_id,
                'OurReference' => 'GKK Kassör',
                'Country' => 'Sverige',
                'InvoiceRows' => $invoiceRows,
            ],
        ];

        try {
            $response = Http::withToken($fortnox->token())->post('https://api.fortnox.se/3/invoices', $data);
        } catch (ConnectionException) {
            // Fortnox may have created it anyway, and the next run would then create a second one
            $this->error("Fortnox svarade inte när fakturan för {$user->first_name} {$user->last_name} skulle skapas. Kontrollera om den finns i Fortnox innan du kör igen.");

            return false;
        }

        if ($response->failed()) {
            $this->error("Kunde inte skapa faktura för {$user->first_name} {$user->last_name}: ".Fortnox::errorMessage($response));

            return false;
        }

        $invoice = $response->json()['Invoice'];

        $payment->update([
            'fortnox_invoice_document_number' => $invoice['DocumentNumber'],
            'fortnox_invoice_created_at' => now(),
        ]);

        $this->info("Faktura {$invoice['DocumentNumber']} skapad för {$user->first_name} {$user->last_name}.");

        return true;
    }

    // Load existing article or create one. This ensures all invoices use the same article, simplifying bookkeeping.
    private function ensureArticleExists(Fortnox $fortnox, string $articleNumber, string $description)
    {
        $response = Http::withToken($fortnox->token())->get("https://api.fortnox.se/3/articles/{$articleNumber}");

        if ($response->status() === 200) {
            $this->info("Artikeln {$articleNumber} finns i Fortnox.");

            return;
        }

        $confirmed = confirm(
            label: "Artikeln {$articleNumber} finns inte i Fortnox. Vill du skapa den?",
            default: false,
            yes: 'Ja',
            no: 'Nej',
        );

        if (! $confirmed) {
            return;
        }

        $response = Http::withToken($fortnox->token())->post(
            'https://api.fortnox.se/3/articles', [
                'Article' => [
                    'ArticleNumber' => $articleNumber,
                    'Description' => $description,
                ],
            ],
        );

        if ($response->failed()) {
            $this->error("Kunde inte skapa artikeln {$articleNumber}: ".Fortnox::errorMessage($response));
        }
    }
}
