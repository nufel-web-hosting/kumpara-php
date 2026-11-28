<?php
/**
 * An invoice with your account's own setup: a segment (for example Prosjekt), a custom field (for example
 * Bestiller), a customer with defaults, and how it was sent (e-mail or EHF). Runs in your TEST account only.
 *
 *   KUMPARA_API_KEY=kp_test_... php examples/project-invoice.php
 *
 * Segments and custom fields are set up in Kumpara under Innstillinger, Skjema. Without them the example still
 * runs, it just leaves them out.
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Kumpara\Exception\ApiException;

$kumpara = new Kumpara\Client();
if (!$kumpara->isTestMode()) {
    exit("This example only runs with a kp_test_ key.\n");
}

try {
    // The first segment type and its first active value, if the account has any
    $segments = [];
    foreach ($kumpara->segments()->list()['types'] as $type) {
        foreach ($type['values'] as $value) {
            if (!$value['archived']) {
                $segments[$type['key']] = $value['code'];
                printf("Segment %s: %s %s\n", $type['name'], $value['code'], $value['name']);
                break;
            }
        }
        break;
    }

    // A text custom field, if the account has one
    $custom = [];
    foreach ($kumpara->customFields()['fields'] as $field) {
        if ($field['type'] === 'text') {
            $custom[$field['key']] = 'Kari';
            printf("Custom field %s = Kari\n", $field['label']);
            break;
        }
    }

    // A customer whose defaults fill in every new invoice to them
    $customer = $kumpara->customers()->create([
        'type' => 'company',
        'name' => 'Eksempel Bygg AS',
        'email' => 'faktura@example.no',
        'address' => 'Strandgata 1',
        'postalCode' => '5003',
        'city' => 'Bergen',
        'buyerReference' => 'Kari Innkjøp',
        'paymentTermsDays' => 30,
        'segments' => $segments,
        'externalRef' => 'example-customer-2',
    ]);

    $invoice = $kumpara->invoices()->create([
        'customerId' => $customer['id'],
        'orderReference' => 'PO-4500123',
        'customFields' => $custom,
        'lines' => [
            ['name' => 'Rørarbeid', 'quantity' => 3, 'unit' => 'time', 'unitPrice' => 95000],
        ],
        'externalRef' => 'example-order-2',   // run it again: you get the same invoice back
        'send' => true,                       // test account: nothing leaves Kumpara
    ]);

    printf("Invoice %s: Deres ref. %s (from the customer), due %s\n", $invoice['invoiceNumber'], $invoice['yourRef'] ?? '-', $invoice['dueDateText']);
    printf("Segments: %s, custom fields: %s\n", json_encode($invoice['segments']), json_encode($invoice['customFields'], JSON_UNESCAPED_UNICODE));
    printf("Sent as %s%s\n", $invoice['channel'] ?? 'not sent', isset($invoice['ehf']) ? ' (EHF ' . $invoice['ehf']['status'] . ')' : '');
} catch (ApiException $e) {
    fprintf(STDERR, "%s (%s%s)\n", $e->getMessage(), $e->getErrorCode(), $e->getField() ? ', field ' . $e->getField() : '');
    exit(1);
}
