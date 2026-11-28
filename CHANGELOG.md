# Changelog

All notable changes to this package. Versions follow [Semantic Versioning](https://semver.org).

## [0.2.0] - unreleased

- Order and invoice fields in the docblocks: `orderReference`, `projectReference`, `contractReference`,
  `accountingCost`, `delivery`, `period`, `headerText`, `internalNote`; list filters. Needs the API from 26.11.2026.
- `$client->segments()`: `list()` and `saveValue()`; `segments` on invoices, customers and the invoice list filter.
- Customer defaults and `customerDefaults` on new invoices. Needs the Kumpara API from 28.11.2026.
- Custom fields: `$client->customFields()`, `customFields` on invoices and customers.
- `invoices()->export()` (CSV for Excel, base64) and `invoices()->sums($by)` (sums per segment value).
- EHF: invoices sent to a buyer in ELMA go as EHF (`channel`, `ehf` on invoices, `receivesEhf` on customers).
- `invoices()->exportCsv()` (the export as text), the `KUMPARA_BASE_URL` environment variable (a local or staging
  API), and the examples `project-invoice.php` and `report.php`.
- Fixed: `examples/create-invoice.php` made a customer without an address, which Kumpara refuses to invoice.

## [0.1.0] - 2026-11-26

First release.

- `Kumpara\Client` with customers, products, invoices (send, paid, unpaid, credit, PDF), tenants, `me()` and `registry()`
- `withTenant()` to work in one of your customers' accounts (`X-Tenant-Id`)
- Exceptions by HTTP status, with the API's `code` and `field`
- Safe retries: 429 with `Retry-After`, and network errors and 5xx for GET and for POST with `externalRef` or `ref`
- `Kumpara\Webhook::constructEvent()` checks `Kumpara-Signature`
