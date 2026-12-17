<?php

namespace App\Actions\Clients;

use App\Models\Client;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SaveClient
{
    /**
     * Create or update a client and sync its contacts: rows sent with an id are updated,
     * new rows are created and contacts left out of the list are removed.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, ?Client $client = null): Client
    {
        return DB::transaction(function () use ($data, $client) {
            $client ??= new Client;
            $client->fill(Arr::except($data, ['contacts']))->save();

            /** @var list<array{id?: int|null, name: string, position?: string|null, phone?: string|null, email?: string|null}> $contacts */
            $contacts = $data['contacts'] ?? [];

            $keptIds = [];

            foreach ($contacts as $contactData) {
                $attributes = Arr::only($contactData, ['name', 'position', 'phone', 'email']);
                $existing = isset($contactData['id']) ? $client->contacts()->find($contactData['id']) : null;

                $contact = $existing
                    ? tap($existing)->update($attributes)
                    : $client->contacts()->create($attributes);

                $keptIds[] = $contact->id;
            }

            $client->contacts()->whereNotIn('id', $keptIds)->delete();

            return $client;
        });
    }
}
