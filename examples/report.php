<?php
/**
 * This year's invoices as CSV files for Excel (one row per invoice, and one per line), and the sums per value of
 * your first segment (for example per project). Read-only: a kp_test_ or kp_live_ key with the read right will do.
 *
 *   KUMPARA_API_KEY=kp_test_... php examples/report.php
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Kumpara\Exception\ApiException;

$kumpara = new Kumpara\Client();
$year = date('Y');

try {
    $period = ['from' => $year . '-01-01', 'to' => $year . '-12-31'];

    file_put_contents(__DIR__ . "/fakturaer-$year.csv", $kumpara->invoices()->exportCsv($period));
    file_put_contents(__DIR__ . "/fakturalinjer-$year.csv", $kumpara->invoices()->exportCsv($period + ['lines' => true]));
    echo "Saved examples/fakturaer-$year.csv and examples/fakturalinjer-$year.csv\n";

    $types = $kumpara->segments()->list()['types'];
    if ($types === []) {
        echo "No segments set up (Innstillinger, Skjema in Kumpara): no sums per segment.\n";
        exit(0);
    }
    $sums = $kumpara->invoices()->sums($types[0]['key'], $period['from'], $period['to']);
    printf("\n%s, %s\n", $sums['type'], $year);
    foreach ($sums['rows'] as $row) {
        printf("  %-30s %3d fakturaer  netto %15s  utestående %15s\n", trim(($row['code'] ?? '') . ' ' . $row['name']), $row['invoices'], $row['netIncText'], $row['openText']);
    }
    printf("  %-30s %3d fakturaer  netto %15s  utestående %15s\n", 'Totalt', $sums['total']['invoices'], $sums['total']['netIncText'], $sums['total']['openText']);
} catch (ApiException $e) {
    fprintf(STDERR, "%s (%s%s)\n", $e->getMessage(), $e->getErrorCode(), $e->getField() ? ', field ' . $e->getField() : '');
    exit(1);
}
