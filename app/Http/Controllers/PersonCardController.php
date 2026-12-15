<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePersonCardRequest;
use App\Models\Person;
use App\Models\PersonCard;
use App\Services\RfidConverter;
use InvalidArgumentException;

class PersonCardController extends Controller
{
    /**
     * Store a new RFID card for the given person.
     *
     * @param  \App\Http\Requests\StorePersonCardRequest  $request
     * @param  \App\Models\Person  $person
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(StorePersonCardRequest $request, Person $person)
    {
        $data = $request->validated();

        try {
            $normalizedUid = RfidConverter::toHikPerson($data['card_uid'], $data['input_format']);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['card_uid' => $e->getMessage()]);
        }

        $existing = PersonCard::with('person')->where('card_uid', $normalizedUid)->first();
        if ($existing) {
            $ownerName = $existing->person ? $existing->person->nama : 'personel lain';

            return back()->withInput()->withErrors([
                'card_uid' => "Kartu dengan UID {$normalizedUid} sudah terdaftar atas nama {$ownerName}.",
            ]);
        }

        $person->cards()->create([
            'card_uid' => $normalizedUid,
            'label' => $data['label'] ?: 'Kartu Tambahan',
            'is_active' => true,
        ]);

        return redirect()
            ->route('persons.show', $person)
            ->with('success', "Kartu RFID ({$normalizedUid}) berhasil ditambahkan.");
    }

    /**
     * Toggle active status of an RFID card.
     *
     * @param  \App\Models\Person  $person
     * @param  \App\Models\PersonCard  $card
     * @return \Illuminate\Http\RedirectResponse
     */
    public function toggle(Person $person, PersonCard $card)
    {
        if ($card->person_id !== $person->id) {
            abort(404);
        }

        $card->update(['is_active' => ! $card->is_active]);
        $statusLabel = $card->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('persons.show', $person)
            ->with('success', "Kartu {$card->card_uid} berhasil {$statusLabel}.");
    }

    /**
     * Remove an RFID card from a person.
     *
     * @param  \App\Models\Person  $person
     * @param  \App\Models\PersonCard  $card
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Person $person, PersonCard $card)
    {
        if ($card->person_id !== $person->id) {
            abort(404);
        }

        $uid = $card->card_uid;
        $card->delete();

        return redirect()
            ->route('persons.show', $person)
            ->with('success', "Kartu {$uid} berhasil dihapus.");
    }
}
