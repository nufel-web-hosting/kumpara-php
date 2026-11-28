<?php

declare(strict_types=1);

namespace Kumpara\Resource;

/**
 * Segments: /segments. The account's own lists (up to 2, e.g. Prosjekt and Avdeling), set up in Kumpara under
 * Innstillinger. Use the codes in `segments` on invoices and customers: ['prosjekt' => '1001'].
 */
final class Segments extends Resource
{
    /** The types with their values (archived ones too, marked): ['types' => [['slot', 'key', 'name', 'ehfProject', 'values']]] */
    public function list(): array
    {
        return $this->client->request('GET', '/segments');
    }

    /**
     * A new value of the type $key, or a new name for the value with that code.
     *
     * @param array{code: string, name: string, archived?: bool} $value archived: not offered for new picks
     */
    public function saveValue(string $key, array $value): array
    {
        return $this->client->request('POST', '/segments/' . rawurlencode($key) . '/values', [], $value);
    }
}
