<?php

namespace App\Console\Commands;

use App\Services\InvoiceGenerator;
use App\Services\InvoiceMailer;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateMonthlyInvoices extends Command
{
    protected $signature = 'invoices:generate {period? : Periode tagihan format YYYY-MM, default bulan depan}';

    protected $description = 'Terbitkan tagihan periode berikutnya untuk sewa bulanan dan layanan yang masih aktif';

    public function handle(InvoiceGenerator $generator, InvoiceMailer $mailer): int
    {
        $period = $this->argument('period');

        if ($period === null) {
            $start = now()->addMonthNoOverflow()->startOfMonth();
        } else {
            if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $period)) {
                $this->error('Periode harus berformat YYYY-MM, contoh 2026-12.');

                return self::FAILURE;
            }

            $start = Carbon::createFromFormat('Y-m', (string) $period)->startOfMonth();
        }

        $invoices = $generator->generateForPeriod($start);

        $sent = 0;

        foreach ($invoices as $invoice) {
            try {
                $mailer->send($invoice);
                $sent++;
            } catch (\Throwable $exception) {
                report($exception);
                $this->warn('Email tagihan #'.$invoice->id.' gagal dikirim.');
            }
        }

        $this->info(sprintf(
            '%d tagihan dibuat untuk periode %s, %d email terkirim.',
            $invoices->count(),
            $start->format('Y-m'),
            $sent,
        ));

        return self::SUCCESS;
    }
}
