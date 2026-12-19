<?php

namespace App\Http\Controllers;

use App\Exports\BcfUndianRekapExport;
use App\Models\HadiahUndi;
use App\Models\PesertaUndi;
use App\Models\Pemenang;
use App\Models\ManualUndian;
use App\Models\UndianCategoryMode;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use RealRashid\SweetAlert\Facades\Alert;

class BcfUndianController extends Controller
{
    public function index(Request $request)
    {
        [$dashboard, $hadiahTersedia, $pesertaTersedia, $recentWinner] = $this->buildUndianSummary();

        $search = trim((string) $request->string('peserta_search')->limit(150, ''));
        $perPage = $request->integer('peserta_per_page', 10);
        $peserta = PesertaUndi::query()
            ->withExists('pemenang')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $jabatan = $this->pesertaUndiJabatanColumnName();
                $query->where(function ($filter) use ($like, $jabatan) {
                    $filter->where('nama', 'like', $like)
                        ->orWhere('pn', 'like', $like)
                        ->orWhere('unit_kerja', 'like', $like);
                    if ($jabatan) {
                        $filter->orWhere($jabatan, 'like', $like);
                    }
                });
            })
            ->latest('id')
            ->paginate(in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10, ['*'], 'peserta_page')
            ->withQueryString();

        if ($peserta->currentPage() > $peserta->lastPage()) {
            $request->session()->keep('peserta_deleted');
            return redirect()->to($peserta->fragment('peserta')->url($peserta->lastPage()));
        }

        $hadiah = HadiahUndi::query()
            ->when($this->hadiahUndiHasNoUrutColumn(), fn ($query) => $query->orderByRaw('CASE WHEN no_urut IS NULL THEN 1 ELSE 0 END')->orderBy('no_urut'))
            ->latest('id')
            ->paginate(10, ['*'], 'hadiah_page')
            ->withQueryString();

        $winnerSearch = trim((string) $request->string('pemenang_search')->limit(150, ''));
        $winnerSize = $request->integer('pemenang_per_page', 10);
        $pemenang = Pemenang::query()
            ->with(['peserta', 'hadiah'])
            ->when($winnerSearch !== '', function ($query) use ($winnerSearch) {
                $like = '%'.$winnerSearch.'%';
                $query->where(function ($filter) use ($like, $winnerSearch) {
                    $filter->whereHas('peserta', fn ($q) => $q->where('nama', 'like', $like)
                        ->orWhere('pn', 'like', $like)->orWhere('unit_kerja', 'like', $like))
                        ->orWhereHas('hadiah', fn ($q) => $q->where('nama_hadiah', 'like', $like)
                            ->orWhere('kategori', 'like', $like));
                    if (preg_match('/^#?([0-9]+)$/', $winnerSearch, $matches)) {
                        $filter->orWhere('undian_ke', $matches[1]);
                    }
                });
            })
            ->latest('won_at')
            ->latest('id')
            ->paginate(in_array($winnerSize, [10, 25, 50, 100], true) ? $winnerSize : 10, ['*'], 'pemenang_page')
            ->withQueryString();

        if ($pemenang->currentPage() > $pemenang->lastPage()) {
            return redirect()->to($pemenang->fragment('pemenang')->url($pemenang->lastPage()));
        }

        $manualUndianList = ManualUndian::get(['peserta_undi_id']);

        return view('bcf.undian', compact(
            'peserta',
            'hadiah',
            'pemenang',
            'dashboard',
            'hadiahTersedia',
            'pesertaTersedia',
            'recentWinner',
            'manualUndianList'
        ));
    }

    public function manual()
    {
        $manualUndianList = ManualUndian::with(['peserta', 'hadiah'])->latest('id')->get();

        $pesertaEligible = $this->eligibleParticipants()
            ->orderBy('nama')
            ->get();

        $pesertaEligible = $this->randomDrawPool($pesertaEligible, $manualUndianList);

        $hadiahEligible = HadiahUndi::query()
            ->where('status', true)
            ->where('stock_sisa', '>', 0)
            ->where(function ($query) {
                $query->whereRaw('LOWER(kategori) = ?', ['hadiah besar'])
                    ->orWhereRaw('LOWER(kategori) = ?', ['grand prize'])
                    ->orWhereRaw('LOWER(kategori) = ?', ['grandprize']);
            })
            ->when($this->hadiahUndiHasNoUrutColumn(), fn ($query) => $query->orderByRaw('CASE WHEN no_urut IS NULL THEN 1 ELSE 0 END')->orderBy('no_urut'))
            ->orderBy('nama_hadiah')
            ->get();

        return view('bcf.undian-manual', compact('manualUndianList', 'pesertaEligible', 'hadiahEligible'));
    }

    private function eligibleParticipants()
    {
        $winningPn = PesertaUndi::whereHas('pemenang')
            ->whereRaw("TRIM(pn) NOT IN ('', '-')")
            ->selectRaw('UPPER(TRIM(pn))');

        return PesertaUndi::query()
            ->where('status', 'Belum Menang')
            ->whereDoesntHave('pemenang')
            ->where(fn ($query) => $query->whereNull('pn')
                ->orWhereNotIn(DB::raw('UPPER(TRIM(pn))'), $winningPn));
    }

    private function randomDrawPool(Collection $participants, Collection $presets): Collection
    {
        // Exclude duplicate registrations of a reserved participant, but never match on name alone.
        $reserved = $presets->keyBy('peserta_undi_id');
        $reservedPn = $participants->filter(fn ($person) => $reserved->has($person->id))
            ->map(fn ($person) => Str::upper(trim((string) $person->pn)))
            ->reject(fn ($pn) => in_array($pn, ['', '-'], true))->flip();

        return $participants->reject(fn ($person) => $reserved->has($person->id)
            || $reservedPn->has(Str::upper(trim((string) $person->pn))))->values();
    }

    public function live()
    {
        [$dashboard, $hadiahTersedia, $pesertaTersedia, $recentWinner] = $this->buildUndianSummary();

        $pemenangTerbaru = Pemenang::query()
            ->with(['peserta', 'hadiah'])
            ->latest('won_at')
            ->latest('id')
            ->get();

        $pesertaPool = $this->eligibleParticipants()
            ->inRandomOrder()
            ->get($this->pesertaUndiSelectColumns(['id', 'nama', 'pn', 'unit_kerja', 'jabatan']));

        $presetWinners = ManualUndian::with(['peserta', 'hadiah'])->orderBy('id')->get();
        $eligibleIds = $pesertaPool->keyBy('id');
        $pesertaPool = $this->randomDrawPool($pesertaPool, $presetWinners);
        $presetWinners = $presetWinners->filter(fn ($preset) => $eligibleIds->has($preset->peserta_undi_id));

        $categoryModes = UndianCategoryMode::categories($hadiahTersedia);

        return view('bcf.undian-live', compact(
            'categoryModes',
            'dashboard',
            'hadiahTersedia',
            'pesertaTersedia',
            'recentWinner',
            'pemenangTerbaru',
            'pesertaPool',
            'presetWinners'
        ));
    }

    public function destroyPeserta(Request $request, int $peserta)
    {
        $request->validate(['confirmed' => 'accepted']);
        $name = DB::transaction(function () use ($peserta) {
            $participant = PesertaUndi::lockForUpdate()->findOrFail($peserta);
            if ($participant->pemenang()->exists()) {
                throw ValidationException::withMessages(['peserta' => 'Peserta memiliki riwayat kemenangan dan tidak dapat dihapus.']);
            }
            if (ManualUndian::where('peserta_undi_id', $participant->id)->exists()) {
                throw ValidationException::withMessages(['peserta' => 'Batalkan preset di Undian manual sebelum menghapus peserta ini.']);
            }

            $participant->delete();

            return $participant->nama;
        });

        $filters = $request->only(['peserta_search', 'peserta_per_page', 'peserta_page', 'hadiah_page', 'pemenang_page']);

        return redirect()->to(route('bcf.undian.index', $filters).'#peserta')
            ->with('peserta_deleted', $name);
    }

    public function storePeserta(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'pn' => 'nullable|string|max:100',
            'unit_kerja' => 'nullable|string|max:255',
            'jabatan' => 'required|string|max:155',
            'status' => 'nullable|string|max:255',
        ]);

        PesertaUndi::create($this->pesertaUndiPayload([
            'nama' => $validated['nama'],
            'pn' => $validated['pn'] ?? null,
            'unit_kerja' => $validated['unit_kerja'] ?? null,
            'jabatan' => $this->normalizePesertaJabatan($validated['jabatan'] ?? null),
            'status' => $this->normalizePesertaStatus($validated['status'] ?? null),
        ]));

        Alert::success('Peserta Ditambahkan', 'Peserta undian berhasil disimpan.');

        return redirect()->route('bcf.undian.index', ['tab' => 'peserta']);
    }

    public function downloadTemplate(string $jenis)
    {
        return response()->download(resource_path("templates/template-{$jenis}.xlsx"));
    }

    public function importPeserta(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv',
        ]);

        $rows = $this->readImportRows($request->file('file'));
        [$headers, $records] = $this->extractSheetRecords($rows);

        $created = 0;
        foreach ($records as $row) {
            $nama = trim((string) $this->cellValue($row, $headers, ['nama', 'name']));
            if ($nama === '') {
                continue;
            }

            PesertaUndi::create($this->pesertaUndiPayload([
                'nama' => $nama,
                'pn' => $this->nullableString($this->cellValue($row, $headers, ['pn', 'nip'])),
                'unit_kerja' => $this->nullableString($this->cellValue($row, $headers, ['unit kerja', 'unit_kerja', 'uker'])),
                'jabatan' => $this->normalizePesertaJabatan($this->cellValue($row, $headers, ['jabatan', 'job title', 'posisi'])),
                'status' => $this->normalizePesertaStatus($this->nullableString($this->cellValue($row, $headers, ['status']))),
            ]));
            $created++;
        }

        if ($created === 0) {
            throw ValidationException::withMessages([
                'file' => 'Tidak ada data peserta yang berhasil dibaca dari file import.',
            ]);
        }

        Alert::success('Import Peserta Selesai', $created . ' peserta berhasil diimport.');

        return redirect()->route('bcf.undian.index', ['tab' => 'peserta']);
    }

    public function storeHadiah(Request $request)
    {
        $validated = $request->validate([
            'no_urut' => 'nullable|integer|min:1|max:1000000',
            'nama_hadiah' => 'required|string|max:255',
            'kategori' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string|max:1000',
            'stock_total' => 'required|integer|min:1|max:100000',
            'harga' => 'required|integer|min:0|max:999999999999',
        ]);

        HadiahUndi::create($this->hadiahUndiPayload([
            'no_urut' => $validated['no_urut'] ?? null,
            'nama_hadiah' => $validated['nama_hadiah'],
            'kategori' => $validated['kategori'] ?? null,
            'deskripsi' => $validated['deskripsi'] ?? null,
            'stock_total' => $validated['stock_total'],
            'stock_sisa' => $validated['stock_total'],
            'harga' => $validated['harga'],
            'status' => true,
        ]));

        Alert::success('Hadiah Ditambahkan', 'Hadiah undian berhasil disimpan.');

        return redirect()->route('bcf.undian.index', ['tab' => 'hadiah']);
    }

    public function importHadiah(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv',
        ]);

        $rows = $this->readImportRows($request->file('file'));
        [$headers, $records, $hasHeader] = $this->extractSheetRecordsWithDetection($rows, [
            'nama hadiah',
            'nama_hadiah',
            'hadiah',
            'nama barang',
            'nama bararang',
            'stok total',
            'stock_total',
            'status',
            'harga',
        ]);

        $created = 0;
        foreach ($records as $row) {
            $payload = $hasHeader
                ? $this->mapHadiahRowWithHeaders($row, $headers)
                : $this->mapHadiahRowByPosition($row);

            if ($payload === null) {
                continue;
            }

            HadiahUndi::create($this->hadiahUndiPayload($payload));
            $created++;
        }

        if ($created === 0) {
            throw ValidationException::withMessages([
                'file' => 'Format file hadiah tidak dikenali atau seluruh baris kosong.',
            ]);
        }

        Alert::success('Import Hadiah Selesai', $created . ' hadiah berhasil diimport.');

        return redirect()->route('bcf.undian.index', ['tab' => 'hadiah']);
    }

    public function settings()
    {
        return view('bcf.settings', [
            'categoryModes' => UndianCategoryMode::categories(HadiahUndi::get(['id', 'kategori', 'status', 'stock_sisa'])),
            'canSaveModes' => UndianCategoryMode::available(),
        ]);
    }

    public function updateCategoryModes(Request $request)
    {
        if (! UndianCategoryMode::available()) {
            throw ValidationException::withMessages(['categories' => 'Jalankan migrasi pengaturan undian terlebih dahulu.']);
        }

        $categories = HadiahUndi::pluck('kategori')->map(fn ($name) => UndianCategoryMode::key($name))
            ->reject(fn ($key) => $key === '')->unique()->values();
        $validated = $request->validate([
            'categories' => ['required', 'array'],
            'categories.*' => ['array:kategori,mode'],
            'categories.*.kategori' => ['required', 'string', 'distinct', Rule::in($categories)],
            'categories.*.mode' => ['required', Rule::in(array_keys(UndianCategoryMode::LABELS))],
        ]);

        UndianCategoryMode::upsert($validated['categories'], ['kategori'], ['mode']);

        $destination = $request->input('source') === 'settings' ? 'bcf.undian.settings' : 'bcf.registrasi.admin';

        return redirect()->route($destination)->with('modes_saved', true);
    }

    public function draw(Request $request)
    {
        $validated = $request->validate([
            'hadiah_undi_id' => 'nullable|integer|exists:hadiah_undi,id',
            'draw_mode' => ['nullable', Rule::in(array_keys(UndianCategoryMode::LABELS))],
            'hadiah_kategori' => 'nullable|string|max:255',
            'peserta_undi_id' => 'nullable|integer|exists:peserta_undi,id',
            'batch_assignments' => 'nullable|string',
            'redirect_to' => 'nullable|string|in:index,live',
            'suppress_result_modal' => 'nullable|boolean',
        ]);

        $batchAssignments = $this->decodeBatchAssignments($validated['batch_assignments'] ?? null);

        $result = DB::transaction(function () use ($validated, $batchAssignments) {
            $pesertaPool = $this->eligibleParticipants()
                ->lockForUpdate()
                ->get();

            if ($pesertaPool->isEmpty()) {
                throw ValidationException::withMessages(['undian' => 'Tidak ada peserta aktif yang bisa diundi.']);
            }

            $hadiahQuery = HadiahUndi::query()
                ->where('status', true)
                ->where('stock_sisa', '>', 0)
                ->lockForUpdate();

            $selectedKategori = $validated['hadiah_kategori'] ?? null;
            $selectedId = $validated['hadiah_undi_id'] ?? null;
            $key = UndianCategoryMode::key($selectedKategori);
            $settings = UndianCategoryMode::available()
                ? UndianCategoryMode::query()->lockForUpdate()->pluck('mode', 'kategori')
                : collect();
            $mode = UndianCategoryMode::modeFor($key, $settings);

            if ($mode === 'category') {
                // Match the same case and whitespace variants grouped in the admin form.
                $hadiahPool = $hadiahQuery->get()->filter(
                    fn ($prize) => UndianCategoryMode::key($prize->kategori) === $key
                );
            } else {
                if (! $selectedId) {
                    throw ValidationException::withMessages(['undian' => 'Pilih hadiah sesuai pengaturan kategori terbaru.']);
                }
                $hadiahPool = $hadiahQuery->whereKey($selectedId)->get();
            }

            $first = $hadiahPool->first();
            if (! $first || ($selectedId && ! $hadiahPool->contains('id', $selectedId))
                || ($key !== '' && UndianCategoryMode::key($first->kategori) !== $key)) {
                throw ValidationException::withMessages(['undian' => 'Hadiah tidak tersedia dalam kategori yang dipilih.']);
            }

            $actualMode = UndianCategoryMode::modeFor($first->kategori, $settings);
            $batch = $mode === 'category' || ($mode === 'item' && $first->stock_sisa > 1);
            if ($actualMode !== $mode || ($validated['draw_mode'] ?? $mode) !== $mode
                || (! $batch && $batchAssignments !== [])
                || ($batch && $batchAssignments === [] && ! empty($validated['peserta_undi_id']))) {
                throw ValidationException::withMessages(['undian' => 'Pengaturan atau stok hadiah berubah. Silakan pilih kategori dan undi ulang.']);
            }

            $presets = ManualUndian::orderBy('id')->lockForUpdate()->get();
            $randomPool = $this->randomDrawPool($pesertaPool, $presets);
            $selectedPresets = $presets->whereIn('hadiah_undi_id', $hadiahPool->modelKeys());
            $eligible = $pesertaPool->keyBy('id');
            $presetError = 'Hasil tidak sesuai dengan preset hadiah. Muat ulang halaman dan undi kembali.';

            if ($batch) {
                $reserved = $selectedPresets->pluck('hadiah_undi_id', 'peserta_undi_id');
                $pesertaById = $randomPool->keyBy('id')->union($eligible->toBase()->only($reserved->keys()->all()));
                if ($reserved->keys()->diff($pesertaById->keys())->isNotEmpty()) {
                    throw ValidationException::withMessages(['undian' => $presetError]);
                }
                $totalSlotHadiah = (int) $hadiahPool->sum('stock_sisa');
                if ($pesertaById->count() < $totalSlotHadiah) {
                    throw ValidationException::withMessages([
                        'undian' => 'Peserta tersedia tidak mencukupi untuk mengundi seluruh hadiah kategori ' . $selectedKategori . ' sekaligus.',
                    ]);
                }

                $nextUndianKe = (Pemenang::max('undian_ke') ?? 0) + 1;
                $createdWinners = collect();
                $wonAt = now();

                if ($batchAssignments === []) {
                    $queue = $randomPool->shuffle();
                    foreach ($hadiahPool as $hadiah) {
                        $ids = $reserved->filter(fn ($id) => (int) $id === (int) $hadiah->id)->keys();
                        for ($slot = 0; $slot < $hadiah->stock_sisa; $slot++) {
                            $batchAssignments[] = [
                                'peserta_undi_id' => $ids->shift() ?? $queue->shift()?->id,
                                'hadiah_undi_id' => $hadiah->id,
                            ];
                        }
                    }
                }

                $hadiahById = $hadiahPool->keyBy('id');
                $assignedPesertaIds = [];
                $assignedHadiahCounts = [];

                if (count($batchAssignments) !== $totalSlotHadiah) {
                    throw ValidationException::withMessages([
                        'undian' => 'Daftar pemenang tidak sesuai dengan jumlah hadiah yang tersedia. Silakan undi ulang.',
                    ]);
                }

                foreach ($batchAssignments as $assignment) {
                    $pesertaId = (int) ($assignment['peserta_undi_id'] ?? 0);
                    $hadiahId = (int) ($assignment['hadiah_undi_id'] ?? 0);

                    if (! $pesertaById->has($pesertaId) || ! $hadiahById->has($hadiahId) || isset($assignedPesertaIds[$pesertaId])) {
                        throw ValidationException::withMessages([
                            'undian' => 'Data pemenang atau hadiah sudah berubah. Silakan undi ulang.',
                        ]);
                    }

                    $assignedPesertaIds[$pesertaId] = $hadiahId;
                    $assignedHadiahCounts[$hadiahId] = ($assignedHadiahCounts[$hadiahId] ?? 0) + 1;
                }

                foreach ($reserved as $participantId => $prizeId) {
                    if (($assignedPesertaIds[$participantId] ?? null) !== (int) $prizeId) {
                        throw ValidationException::withMessages(['undian' => $presetError]);
                    }
                }

                foreach ($hadiahPool as $hadiah) {
                    if (($assignedHadiahCounts[$hadiah->id] ?? 0) !== (int) $hadiah->stock_sisa) {
                        throw ValidationException::withMessages([
                            'undian' => 'Jumlah penerima untuk setiap hadiah tidak sesuai. Silakan undi ulang.',
                        ]);
                    }
                }

                foreach ($batchAssignments as $assignment) {
                    $peserta = $pesertaById->get((int) $assignment['peserta_undi_id']);
                    $hadiah = $hadiahById->get((int) $assignment['hadiah_undi_id']);

                    $pemenang = Pemenang::create([
                        'peserta_undi_id' => $peserta->id,
                        'hadiah_undi_id' => $hadiah->id,
                        'undian_ke' => $nextUndianKe,
                        'won_at' => $wonAt,
                    ]);

                    $peserta->forceFill(['status' => 'Menang'])->save();
                    $createdWinners->push($pemenang->load(['peserta', 'hadiah']));
                    $nextUndianKe++;
                }

                // Every selected preset has been matched and saved in this transaction.
                ManualUndian::whereKey($selectedPresets->modelKeys())->delete();

                foreach ($hadiahPool as $hadiah) {
                    $hadiah->forceFill([
                        'stock_sisa' => 0,
                        'status' => false,
                    ])->save();
                }

                return [
                    'mode' => 'batch',
                    'kategori' => $selectedKategori,
                    'winners' => $createdWinners,
                    'undian_ke_mulai' => $createdWinners->first()?->undian_ke,
                    'undian_ke_selesai' => $createdWinners->last()?->undian_ke,
                ];
            }

            $hadiah = $first;
            $preset = $selectedPresets->first();
            $requestedId = (int) ($validated['peserta_undi_id'] ?? 0);
            if ($preset) {
                if ($requestedId && $requestedId !== (int) $preset->peserta_undi_id) {
                    throw ValidationException::withMessages(['undian' => $presetError]);
                }
                $peserta = $eligible->get($preset->peserta_undi_id);
            } else {
                $peserta = $requestedId ? $randomPool->firstWhere('id', $requestedId) : ($randomPool->isEmpty() ? null : $randomPool->random());
            }

            if (! $peserta) {
                throw ValidationException::withMessages([
                    'undian' => 'Peserta tidak tersedia untuk hadiah ini. Muat ulang halaman dan periksa preset.',
                ]);
            }

            $pemenang = Pemenang::create([
                'peserta_undi_id' => $peserta->id,
                'hadiah_undi_id' => $hadiah->id,
                'undian_ke' => (Pemenang::max('undian_ke') ?? 0) + 1,
                'won_at' => now(),
            ]);

            $peserta->forceFill(['status' => 'Menang'])->save();

            $sisaHadiah = max(0, ((int) $hadiah->stock_sisa) - 1);
            $hadiah->forceFill([
                'stock_sisa' => $sisaHadiah,
                'status' => $sisaHadiah > 0,
            ])->save();

            $preset?->delete();

            return [
                'mode' => 'single',
                'winner' => $pemenang->load(['peserta', 'hadiah']),
            ];
        });

        $redirectRoute = ($validated['redirect_to'] ?? 'index') === 'live'
            ? 'bcf.undian.live'
            : 'bcf.undian.index';

        if ($redirectRoute === 'bcf.undian.live' && ! empty($validated['suppress_result_modal'])) {
            return redirect()->route($redirectRoute);
        }

        $winnerFlash = $result['mode'] === 'batch'
            ? [
                'mode' => 'batch',
                'kategori' => $result['kategori'],
                'undian_ke_mulai' => $result['undian_ke_mulai'],
                'undian_ke_selesai' => $result['undian_ke_selesai'],
                'ids' => $result['winners']->pluck('id')->all(),
                'items' => $result['winners']->map(function ($winner) {
                    return [
                        'id' => $winner->id,
                        'undian_ke' => $winner->undian_ke,
                        'no_hadiah' => $winner->hadiah?->no_urut ?: '-',
                        'peserta' => $winner->peserta?->nama,
                        'pn' => $winner->peserta?->pn,
                        'jabatan' => $winner->peserta?->jabatan,
                        'uker' => $winner->peserta?->unit_kerja,
                        'hadiah' => $winner->hadiah?->nama_hadiah,
                        'kategori' => $winner->hadiah?->kategori,
                    ];
                })->values()->all(),
            ]
            : [
                'mode' => 'single',
                'id' => $result['winner']->id,
                'peserta' => $result['winner']->peserta?->nama,
                'pn' => $result['winner']->peserta?->pn,
                'jabatan' => $result['winner']->peserta?->jabatan,
                'uker' => $result['winner']->peserta?->unit_kerja,
                'hadiah' => $result['winner']->hadiah?->nama_hadiah,
                'kategori' => $result['winner']->hadiah?->kategori,
                'undian_ke' => $result['winner']->undian_ke,
            ];

        return redirect()
            ->route($redirectRoute, ['tab' => 'undian'])
            ->with('undian_winner', $winnerFlash);
    }

    public function reject(Request $request)
    {
        $validated = $request->validate([
            'confirmed' => ['accepted'],
            'password' => ['required', 'string', 'current_password'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct'],
        ], [
            'password.required' => 'Masukkan kata sandi akun Anda.',
            'password.current_password' => 'Kata sandi akun Anda salah.',
            'confirmed.accepted' => 'Konfirmasi pembatalan terlebih dahulu.',
        ]);

        DB::transaction(function () use ($validated) {
            $winners = Pemenang::whereIn('id', $validated['ids'])->orderBy('id')->lockForUpdate()->get();
            if ($winners->count() !== count($validated['ids'])) {
                throw ValidationException::withMessages(['ids' => 'Data pemenang sudah berubah. Muat ulang halaman.']);
            }

            $participants = PesertaUndi::whereIn('id', $winners->pluck('peserta_undi_id'))
                ->orderBy('id')->lockForUpdate()->get();
            $prizes = HadiahUndi::whereIn('id', $winners->pluck('hadiah_undi_id'))
                ->orderBy('id')->lockForUpdate()->get();
            $counts = $winners->countBy('hadiah_undi_id');

            Pemenang::whereKey($winners->modelKeys())->delete();
            foreach ($participants as $participant) {
                if (! $participant->pemenang()->exists()) {
                    $participant->update(['status' => 'Belum Menang']);
                }
            }
            foreach ($prizes as $prize) {
                $prize->update([
                    'stock_sisa' => min($prize->stock_total, $prize->stock_sisa + $counts[$prize->id]),
                    'status' => true,
                ]);
            }
        }, 3);

        return response()->json([
            'success' => true,
            'message' => 'Pemenang berhasil digugurkan.',
        ]);
    }

    public function resetUndianData(Request $request)
    {
        $validated = $request->validate([
            'scope' => 'required|in:all,peserta,pemenang,hadiah',
            'action' => 'required|in:wipe,status',
            'password' => 'required|string',
        ]);

        $allowedActions = [
            'all' => ['wipe'],
            'peserta' => ['wipe', 'status'],
            'pemenang' => ['wipe'],
            'hadiah' => ['wipe', 'status'],
        ];

        if (! in_array($validated['action'], $allowedActions[$validated['scope']], true)) {
            return response()->json([
                'message' => 'Tipe reset yang dipilih tidak valid.',
            ], 422);
        }

        if (! Hash::check($validated['password'], (string) $request->user()->password)) {
            return response()->json([
                'message' => 'Password login tidak sesuai.',
            ], 422);
        }

        $resetTables = [];
        $message = '';

        DB::transaction(function () use ($validated, &$resetTables, &$message) {
            if ($validated['scope'] === 'all') {
                Pemenang::query()->delete();
                HadiahUndi::query()->delete();
                PesertaUndi::query()->delete();
                $resetTables = ['pemenang', 'hadiah_undi', 'peserta_undi'];
                $message = 'Seluruh data undian berhasil dihapus.';

                return;
            }

            if ($validated['scope'] === 'peserta') {
                if ($validated['action'] === 'wipe') {
                    // Pemenang terkait juga dihapus agar tidak ada data referensi yang tersisa.
                    Pemenang::query()->delete();
                    PesertaUndi::query()->delete();
                    $resetTables = ['pemenang', 'peserta_undi'];
                    $message = 'Data peserta dan pemenang terkait berhasil dihapus.';
                } else {
                    PesertaUndi::query()->update(['status' => 'Belum Menang']);
                    $message = 'Status seluruh peserta berhasil dikembalikan menjadi Belum Menang.';
                }

                return;
            }

            if ($validated['scope'] === 'pemenang') {
                Pemenang::query()->delete();
                $resetTables = ['pemenang'];
                $message = 'Seluruh data pemenang berhasil dihapus.';

                return;
            }
            

            if ($validated['action'] === 'wipe') {
                // Pemenang terkait juga dihapus agar relasi hadiah tetap konsisten.
                Pemenang::query()->delete();
                HadiahUndi::query()->delete();
                $resetTables = ['pemenang', 'hadiah_undi'];
                $message = 'Data hadiah dan pemenang terkait berhasil dihapus.';
            } else {
                HadiahUndi::query()->update([
                    'stock_sisa' => DB::raw('stock_total'),
                    'status' => true,
                ]);
                $message = 'Stok seluruh hadiah berhasil dikembalikan ke stok awal.';
            }
        });

        foreach ($resetTables as $table) {
            $this->resetAutoIncrement($table);
        }

        $request->session()->forget('undian_winner');

        return response()->json([
            'success' => true,
            'message' => $message,
        ]);
    }

    public function exportRekap()
    {
        return Excel::download(
            new BcfUndianRekapExport(),
            'hut-bri-131-undian-rekap-' . now()->format('Y-m-d_H-i-s') . '.xlsx'
        );
    }

    private function resetAutoIncrement(string $table): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");

            return;
        }

        if (DB::getDriverName() === 'sqlite' && Schema::hasTable('sqlite_sequence')) {
            DB::table('sqlite_sequence')->where('name', $table)->delete();

            return;
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER SEQUENCE {$table}_id_seq RESTART WITH 1");
        }
    }

    private function buildUndianSummary(): array
    {
        $pesertaTersedia = $this->eligibleParticipants()
            ->count();

        $dashboard = [
            'total_peserta' => PesertaUndi::count(),
            'peserta_aktif' => $pesertaTersedia,
            'total_hadiah' => HadiahUndi::sum('stock_total'),
            'sisa_hadiah' => HadiahUndi::sum('stock_sisa'),
            'total_pemenang' => Pemenang::count(),
        ];

        $hadiahTersedia = HadiahUndi::query()
            ->where('status', true)
            ->where('stock_sisa', '>', 0)
            ->when($this->hadiahUndiHasNoUrutColumn(), fn ($query) => $query->orderByRaw('CASE WHEN no_urut IS NULL THEN 1 ELSE 0 END')->orderBy('no_urut'))
            ->orderBy('kategori')
            ->orderBy('nama_hadiah')
            ->get();

        $recentWinner = Pemenang::query()
            ->with(['peserta', 'hadiah'])
            ->latest('won_at')
            ->latest('id')
            ->first();

        return [$dashboard, $hadiahTersedia, $pesertaTersedia, $recentWinner];
    }

    private function extractSheetRecords(array $rows): array
    {
        $headers = array_map(fn ($value) => $this->normalizeHeading((string) $value), $rows[0] ?? []);
        $records = array_slice($rows, 1);

        return [$headers, $records];
    }

    private function extractSheetRecordsWithDetection(array $rows, array $expectedAliases): array
    {
        $headers = array_map(fn ($value) => $this->normalizeHeading((string) $value), $rows[0] ?? []);
        $hasHeader = false;

        foreach ($expectedAliases as $alias) {
            if (in_array($this->normalizeHeading($alias), $headers, true)) {
                $hasHeader = true;
                break;
            }
        }

        return [$headers, $hasHeader ? array_slice($rows, 1) : $rows, $hasHeader];
    }

    private function headerKey(array $headers, array $aliases): ?int
    {
        foreach ($aliases as $alias) {
            $normalizedAlias = $this->normalizeHeading($alias);
            $index = array_search($normalizedAlias, $headers, true);
            if ($index !== false) {
                return $index;
            }
        }

        return null;
    }

    private function normalizeHeading(string $value): string
    {
        return Str::lower(Str::of($value)->replace(['_', '-'], ' ')->squish()->value());
    }

    private function nullableString(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function readImportRows(UploadedFile $file): array
    {
        $extension = Str::lower($file->getClientOriginalExtension());

        if ($extension === 'csv') {
            return $this->readCsvRows($file->getRealPath());
        }

        return Excel::toArray([], $file)[0] ?? [];
    }

    private function readCsvRows(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return [];
        }

        $firstLine = fgets($handle);
        rewind($handle);

        $delimiter = $this->detectCsvDelimiter((string) $firstLine);
        $rows = [];

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($row === [null] || $row === false) {
                continue;
            }

            if (isset($row[0])) {
                $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]);
            }

            if (count(array_filter($row, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    private function detectCsvDelimiter(string $line): string
    {
        $commaCount = substr_count($line, ',');
        $semicolonCount = substr_count($line, ';');

        return $semicolonCount > $commaCount ? ';' : ',';
    }

    private function pesertaUndiJabatanColumnName(): ?string
    {
        if (Schema::hasColumn('peserta_undi', 'Jabatan')) {
            return 'Jabatan';
        }

        if (Schema::hasColumn('peserta_undi', 'jabatan')) {
            return 'jabatan';
        }

        return null;
    }

    private function pesertaUndiPayload(array $attributes): array
    {
        $jabatanColumn = $this->pesertaUndiJabatanColumnName();

        if (! $jabatanColumn) {
            unset($attributes['jabatan']);
            unset($attributes['Jabatan']);

            return $attributes;
        }

        $jabatanValue = $this->normalizePesertaJabatan($attributes['jabatan'] ?? $attributes['Jabatan'] ?? null);
        unset($attributes['jabatan'], $attributes['Jabatan']);
        $attributes[$jabatanColumn] = $jabatanValue;

        return $attributes;
    }

    private function pesertaUndiSelectColumns(array $columns): array
    {
        $jabatanColumn = $this->pesertaUndiJabatanColumnName();

        if (! $jabatanColumn) {
            return array_values(array_filter($columns, fn (string $column) => $column !== 'jabatan'));
        }

        return array_map(
            fn (string $column) => $column === 'jabatan' ? $jabatanColumn . ' as jabatan' : $column,
            $columns
        );
    }

    private function sanitizeInteger(mixed $value, ?int $default = 0): ?int
    {
        $text = trim((string) $value);
        if ($text === '') {
            return $default;
        }

        $digits = preg_replace('/[^\d-]/', '', $text);
        if ($digits === '' || $digits === '-') {
            return $default;
        }

        return (int) $digits;
    }

    private function isHadiahStatusActive(?string $status, int $stockSisa): bool
    {
        if ($stockSisa <= 0) {
            return false;
        }

        if ($status === null) {
            return true;
        }

        $normalized = Str::lower(Str::of($status)->squish()->value());

        return ! in_array($normalized, ['habis', 'nonaktif', 'tidak tersedia', 'false', '0'], true);
    }

    private function mapHadiahRowWithHeaders(array $row, array $headers): ?array
    {
        $namaHadiah = trim((string) $this->cellValue($row, $headers, [
            'nama hadiah',
            'nama_hadiah',
            'hadiah',
            'nama barang',
            'nama bararang',
        ]));

        if ($namaHadiah === '') {
            return null;
        }

        if ($this->shouldSkipHadiahRow($namaHadiah)) {
            return null;
        }

        $stockTotal = $this->sanitizeInteger($this->cellValue($row, $headers, [
            'qty',
            'jumlah',
            'stock_total',
            'stok total',
        ]), 1);
        $stockTotal = max(1, $stockTotal);

        $stockSisa = $this->sanitizeInteger($this->cellValue($row, $headers, [
            'stock_sisa',
            'stok sisa',
            'sisa stok',
        ]), $stockTotal);
        $stockSisa = max(0, min($stockTotal, $stockSisa));

        $status = $this->nullableString($this->cellValue($row, $headers, ['status']));
        $harga = $this->sanitizeInteger($this->cellValue($row, $headers, ['harga', 'price']), 0);

        return [
            'no_urut' => $this->sanitizeInteger($this->cellValue($row, $headers, [
                'no urut',
                'no_urut',
                'nomor urut',
                'urutan',
            ]), null),
            'nama_hadiah' => $namaHadiah,
            'kategori' => $this->nullableString($this->cellValue($row, $headers, ['kategori'])),
            'deskripsi' => $this->nullableString($this->cellValue($row, $headers, ['deskripsi', 'keterangan'])),
            'stock_total' => $stockTotal,
            'stock_sisa' => $stockSisa,
            'harga' => $harga,
            'status' => $this->isHadiahStatusActive($status, $stockSisa),
        ];
    }

    private function mapHadiahRowByPosition(array $row): ?array
    {
        $row = array_values($row);
        $noUrut = null;

        if (isset($row[0]) && is_numeric(trim((string) $row[0])) && count($row) >= 7) {
            if (count($row) >= 8) {
                $noUrut = $this->sanitizeInteger($row[0] ?? null, null);
            }
            array_shift($row);
        }

        $namaHadiah = trim((string) ($row[0] ?? ''));
        if ($namaHadiah === '') {
            return null;
        }

        if ($this->shouldSkipHadiahRow($namaHadiah)) {
            return null;
        }

        $kategori = $this->nullableString($row[1] ?? null);
        $deskripsi = $this->nullableString($row[2] ?? null);
        $stockTotal = max(1, $this->sanitizeInteger($row[3] ?? null, 1));
        $stockSisa = max(0, min($stockTotal, $this->sanitizeInteger($row[4] ?? null, $stockTotal)));
        $harga = $this->sanitizeInteger($row[5] ?? null, 0);
        $status = $this->nullableString($row[6] ?? null);

        return [
            'no_urut' => $noUrut,
            'nama_hadiah' => $namaHadiah,
            'kategori' => $kategori,
            'deskripsi' => $deskripsi === '_' ? null : $deskripsi,
            'stock_total' => $stockTotal,
            'stock_sisa' => $stockSisa,
            'harga' => $harga,
            'status' => $this->isHadiahStatusActive($status, $stockSisa),
        ];
    }

    private function shouldSkipHadiahRow(string $namaHadiah): bool
    {
        $normalized = Str::upper(Str::of($namaHadiah)->squish()->value());

        return in_array($normalized, ['TOTAL', 'SUBTOTAL', 'JUMLAH'], true);
    }

    private function normalizePesertaStatus(?string $status): string
    {
        $normalized = Str::lower(Str::of((string) ($status ?? ''))->squish()->value());

        if ($normalized === '' || in_array($normalized, ['belum menang', 'belummenang', 'aktif', 'active', '1', 'true'], true)) {
            return 'Belum Menang';
        }

        if (in_array($normalized, ['menang', 'winner', 'won'], true)) {
            return 'Menang';
        }

        if (in_array($normalized, ['nonaktif', 'inactive', '0', 'false'], true)) {
            return 'Belum Menang';
        }

        return trim((string) $status) ?: 'Belum Menang';
    }

    private function normalizePesertaJabatan(mixed $jabatan): string
    {
        $value = trim((string) ($jabatan ?? ''));

        return $value !== '' ? $value : 'Jabatan belum diisi';
    }

    private function decodeBatchAssignments(?string $serializedAssignments): array
    {
        if ($serializedAssignments === null || trim($serializedAssignments) === '') {
            return [];
        }

        $assignments = json_decode($serializedAssignments, true);

        if (! is_array($assignments) || ! array_is_list($assignments)) {
            throw ValidationException::withMessages([
                'undian' => 'Format daftar pemenang tidak valid. Silakan undi ulang.',
            ]);
        }

        foreach ($assignments as $assignment) {
            if (! is_array($assignment)) {
                throw ValidationException::withMessages([
                    'undian' => 'Format daftar pemenang tidak valid. Silakan undi ulang.',
                ]);
            }
        }

        return $assignments;
    }

    private function hadiahUndiHasNoUrutColumn(): bool
    {
        return Schema::hasColumn('hadiah_undi', 'no_urut');
    }

    private function hadiahUndiPayload(array $attributes): array
    {
        if (! $this->hadiahUndiHasNoUrutColumn()) {
            unset($attributes['no_urut']);
        }

        return $attributes;
    }

    private function cellValue(array $row, array $headers, array $aliases): mixed
    {
        $index = $this->headerKey($headers, $aliases);

        return $index === null ? null : ($row[$index] ?? null);
    }

    public function storeManualUndian(Request $request)
    {
        $validated = $request->validate([
            'peserta_undi_id' => 'required|exists:peserta_undi,id',
            'hadiah_undi_id' => 'required|exists:hadiah_undi,id',
        ]);

        return DB::transaction(function () use ($validated) {
            $participants = $this->eligibleParticipants()->lockForUpdate()->get(['id', 'pn']);
            if (! $participants->contains('id', $validated['peserta_undi_id'])) {
                Alert::error('Gagal', 'Peserta ini sudah menang undian.');
                return redirect()->route('bcf.undian.manual');
            }

            $available = $this->randomDrawPool($participants, ManualUndian::get(['peserta_undi_id']));
            if (! $available->contains('id', $validated['peserta_undi_id'])) {
                Alert::error('Gagal', 'Peserta ini sudah di-preset untuk hadiah lain.');
                return redirect()->route('bcf.undian.manual');
            }

            $hadiah = HadiahUndi::lockForUpdate()->findOrFail($validated['hadiah_undi_id']);
            $currentPresets = ManualUndian::where('hadiah_undi_id', $validated['hadiah_undi_id'])->count();
            if ($currentPresets >= $hadiah->stock_sisa) {
                Alert::error('Gagal', 'Preset untuk hadiah ini sudah penuh.');
                return redirect()->route('bcf.undian.manual');
            }

            ManualUndian::create($validated);

            Alert::success('Berhasil', 'Manual undian berhasil disimpan.');
            return redirect()->route('bcf.undian.manual');
        });
    }

    public function destroyManualUndian($id)
    {
        $manual = ManualUndian::findOrFail($id);
        $manual->delete();

        Alert::success('Berhasil', 'Manual undian berhasil dibatalkan.');
        return redirect()->route('bcf.undian.manual');
    }
}
