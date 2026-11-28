<?php

declare(strict_types=1);

namespace Kumpara\Resource;

/**
 * Invoices and credit notes: /invoices. An issued invoice has the next number in the series and can never be
 * deleted; a mistake is fixed with credit(). Amounts in øre.
 */
final class Invoices extends Resource
{
    /**
     * @param array{filter?: ''|'open'|'overdue'|'paid'|'credited'|'credit', q?: string, page?: int,
     *     orderReference?: string, projectReference?: string, segments?: array<string, string>} $params
     *     orderReference/projectReference/segments (['prosjekt' => '1001']): exact matches
     */
    public function list(array $params = []): array
    {
        return $this->client->request('GET', '/invoices', $params);
    }

    public function get(int $id): array
    {
        return $this->client->request('GET', '/invoices/' . $id);
    }

    /**
     * The list as a CSV file for Excel (same filters as list()): ['filename', 'contentType', 'size', 'base64', 'count'].
     * from/to: issue date YYYY-MM-DD; lines: one row per invoice line.
     *
     * @param array{filter?: string, q?: string, from?: string, to?: string, customerId?: int,
     *     segments?: array<string, string>, lines?: bool} $params
     */
    public function export(array $params = []): array
    {
        if (isset($params['lines'])) {
            $params['lines'] = $params['lines'] ? 1 : null;
        }

        return $this->client->request('GET', '/invoices/export', $params);
    }

    /**
     * The export as CSV text, ready to save as a .csv file (UTF-8 with BOM, semicolons: Excel opens it as it is)
     *
     * @param array{filter?: string, q?: string, from?: string, to?: string, customerId?: int,
     *     segments?: array<string, string>, lines?: bool} $params
     */
    public function exportCsv(array $params = []): string
    {
        $file = $this->export($params);
        $bytes = base64_decode((string)($file['base64'] ?? ''), true);
        if ($bytes === false) {
            throw new \UnexpectedValueException('The export from Kumpara was not valid base64.');
        }

        return $bytes;
    }

    /** Invoiced, credited, paid and outstanding per value of the segment $by, for a period (default: this year). */
    public function sums(string $by, ?string $from = null, ?string $to = null): array
    {
        return $this->client->request('GET', '/invoices/sums', ['by' => $by, 'from' => $from, 'to' => $to]);
    }

    /**
     * Issues an invoice. Use externalRef (your order id): the same externalRef again gives the same invoice back,
     * never a new one and never a second e-mail, so a retry after a timeout is safe.
     *
     * References, delivery and period (all optional, printed on the PDF where set): orderReference (the buyer's PO
     * number, also in the e-mail subject), projectReference, contractReference, accountingCost, delivery
     * {name, address, postalCode, city, country}, period {start, end} (the delivery date becomes its last day),
     * headerText (above the lines) and internalNote (never printed or sent). Lines may have period, buyerItemRef and
     * orderLineRef.
     *
     * @param array{customerId: int, lines: list<array<string, mixed>>, externalRef?: string, send?: bool,
     *     paid?: bool, dueDays?: int, yourRef?: string, ourRef?: string, note?: string, deliveryDate?: string,
     *     orderReference?: string, projectReference?: string, contractReference?: string, accountingCost?: string,
     *     delivery?: array{name?: string, address?: string, postalCode?: string, city?: string, country?: string},
     *     period?: array{start: string, end: string}, headerText?: string, internalNote?: string,
     *     segments?: array<string, string>, customFields?: array<string, string>, customerDefaults?: bool} $invoice
     *     segments: codes by segment key (['prosjekt' => '1001']). customerDefaults (default true): the customer's
     *     defaults fill the fields left empty.
     */
    public function create(array $invoice): array
    {
        return $this->client->request('POST', '/invoices', [], $invoice);
    }

    /** E-mails the invoice as PDF, to the customer or to $email. */
    public function send(int $id, ?string $email = null): array
    {
        return $this->client->request('POST', '/invoices/' . $id . '/send', [], $email === null ? [] : ['email' => $email]);
    }

    /**
     * Marks it as paid. Kumpara never moves money: this is your own record that the money came.
     *
     * @param array{paidDate?: string, paidRef?: string} $details
     */
    public function markPaid(int $id, array $details = []): array
    {
        return $this->client->request('POST', '/invoices/' . $id . '/paid', [], $details);
    }

    public function markUnpaid(int $id): array
    {
        return $this->client->request('POST', '/invoices/' . $id . '/unpaid', [], []);
    }

    /** Makes a credit note for the whole invoice. */
    public function credit(int $id, ?string $reason = null): array
    {
        return $this->client->request('POST', '/invoices/' . $id . '/credit', [], $reason === null ? [] : ['reason' => $reason]);
    }

    /**
     * The PDF as the API gives it.
     *
     * @return array{filename: string, contentType: string, size: int, base64: string}
     */
    public function pdf(int $id): array
    {
        return $this->client->request('GET', '/invoices/' . $id . '/pdf');
    }

    /** The PDF file itself, ready to save or send. */
    public function pdfContents(int $id): string
    {
        $pdf = $this->pdf($id);
        $bytes = base64_decode((string)($pdf['base64'] ?? ''), true);
        if ($bytes === false) {
            throw new \UnexpectedValueException('The PDF from Kumpara was not valid base64.');
        }

        return $bytes;
    }
}
