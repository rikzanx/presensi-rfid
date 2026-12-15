<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePersonRequest;
use App\Http\Requests\UpdatePersonRequest;
use App\Models\Person;
use App\Models\PersonCard;
use App\Services\RfidConverter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PersonController extends Controller
{
    /**
     * Display a listing of persons with search and TKO/TKNO filter.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $tipe = $request->query('tipe_karyawan', '');

        $query = Person::withCount(['cards', 'cards as active_cards_count' => function ($q) {
            $q->where('is_active', true);
        }]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nomor_id', 'like', "%{$search}%")
                    ->orWhereHas('cards', function ($cardQuery) use ($search) {
                        $cardQuery->where('card_uid', 'like', "%{$search}%");
                    });
            });
        }

        if (in_array($tipe, ['TKO', 'TKNO', 'EXTERNAL'], true)) {
            $query->where('tipe_karyawan', $tipe);
        }

        $persons = $query->orderBy('nama')->paginate(15)->withQueryString();

        return view('persons.index', compact('persons', 'search', 'tipe'));
    }

    /**
     * Show the form for creating a new person.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        $formats = RfidConverter::formats();

        return view('persons.create', compact('formats'));
    }

    /**
     * Store a newly created person (and optional initial RFID card).
     *
     * @param  \App\Http\Requests\StorePersonRequest  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(StorePersonRequest $request)
    {
        $data = $request->validated();
        $rawUid = trim((string) ($data['card_uid'] ?? ''));
        $normalizedUid = null;

        if ($rawUid !== '') {
            try {
                $inputFormat = $data['input_format'] ?? RfidConverter::FORMAT_HIKPERSON;
                $normalizedUid = RfidConverter::toHikPerson($rawUid, $inputFormat);
            } catch (InvalidArgumentException $e) {
                return back()->withInput()->withErrors(['card_uid' => $e->getMessage()]);
            }

            if (PersonCard::where('card_uid', $normalizedUid)->exists()) {
                return back()->withInput()->withErrors([
                    'card_uid' => "Kartu dengan UID {$normalizedUid} sudah terdaftar pada personel lain.",
                ]);
            }
        }

        $person = DB::transaction(function () use ($data, $request, $normalizedUid) {
            $person = Person::create([
                'nomor_id' => $data['nomor_id'],
                'nama' => $data['nama'],
                'tipe_karyawan' => $data['tipe_karyawan'],
                'is_active' => $request->boolean('is_active', true),
            ]);

            if ($normalizedUid !== null) {
                $person->cards()->create([
                    'card_uid' => $normalizedUid,
                    'label' => $data['card_label'] ?? 'Kartu Utama',
                    'is_active' => true,
                ]);
            }

            return $person;
        });

        return redirect()
            ->route('persons.show', $person)
            ->with('success', 'Data personel berhasil ditambahkan.');
    }

    /**
     * Display the specified person and manage their RFID cards.
     *
     * @param  \App\Models\Person  $person
     * @return \Illuminate\View\View
     */
    public function show(Person $person)
    {
        $person->load(['cards' => function ($q) {
            $q->orderByDesc('is_active')->orderByDesc('created_at');
        }]);
        $formats = RfidConverter::formats();

        return view('persons.show', compact('person', 'formats'));
    }

    /**
     * Show the form for editing the specified person.
     *
     * @param  \App\Models\Person  $person
     * @return \Illuminate\View\View
     */
    public function edit(Person $person)
    {
        return view('persons.edit', compact('person'));
    }

    /**
     * Update the specified person in storage.
     *
     * @param  \App\Http\Requests\UpdatePersonRequest  $request
     * @param  \App\Models\Person  $person
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(UpdatePersonRequest $request, Person $person)
    {
        $data = $request->validated();

        $person->update([
            'nomor_id' => $data['nomor_id'],
            'nama' => $data['nama'],
            'tipe_karyawan' => $data['tipe_karyawan'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('persons.show', $person)
            ->with('success', 'Data personel berhasil diperbarui.');
    }

    /**
     * Remove the specified person from storage.
     *
     * @param  \App\Models\Person  $person
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Person $person)
    {
        if ($person->attendances()->exists()) {
            return back()->with('error', 'Personel tidak dapat dihapus karena sudah memiliki riwayat presensi. Nonaktifkan status personel sebagai gantinya.');
        }

        $person->delete();

        return redirect()
            ->route('persons.index')
            ->with('success', 'Data personel berhasil dihapus.');
    }
}
