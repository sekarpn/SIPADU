@extends('layouts.panel')

@section('panel')
<style>
.aud-page {
    --ap-ink: #163626;
    --ap-muted: #4c6456;
    --ap-subtle: #64786c;
    --ap-line: rgba(22, 54, 38, .09);
    --ap-green: #1f7a49;
    --ap-green-hover: #176139;
    --ap-glass-bg: linear-gradient(
        145deg,
        rgba(255, 255, 255, .72) 0%,
        rgba(255, 255, 255, .45) 100%
    );
    --ap-glass-border: 1px solid rgba(255, 255, 255, .58);
    --ap-glass-shadow: 0 8px 28px rgba(22, 54, 38, .06);
    color: var(--ap-ink);
    width: 100%;
    box-sizing: border-box;
    font-family: 'Plus Jakarta Sans', 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
}

/* PAGE HEADER */
.aud-page .ap-heading {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 18px;
    margin: 0 0 20px;
}

.aud-page .ap-heading h1 {
    font-size: 25px;
    font-weight: 800;
    letter-spacing: -.03em;
    margin: 0;
    color: var(--ap-ink);
}

.aud-page .ap-heading p {
    margin: 6px 0 0;
    color: var(--ap-muted);
    font-size: 13px;
    line-height: 1.55;
}

/* FILTER BAR */
.aud-page .ap-toolbar {
    background: var(--ap-glass-bg);
    backdrop-filter: blur(18px) saturate(150%);
    -webkit-backdrop-filter: blur(18px) saturate(150%);
    border: var(--ap-glass-border);
    box-shadow: var(--ap-glass-shadow);
    border-radius: 16px;
    padding: 14px 16px;
    margin-bottom: 20px;
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}

.aud-page .ap-search {
    position: relative;
    flex: 1 1 260px;
}

.aud-page .ap-search input {
    width: 100%;
    height: 40px;
    padding: 0 14px 0 38px;
    border: 1px solid rgba(22, 54, 38, .12);
    border-radius: 12px;
    background: rgba(255, 255, 255, .82);
    color: var(--ap-ink);
    font-size: 12.5px;
    font-weight: 500;
    outline: none;
    box-sizing: border-box;
    transition: border-color .2s ease, box-shadow .2s ease;
}

.aud-page .ap-search input:focus,
.aud-page .ap-filter:focus {
    background: #ffffff;
    border-color: var(--ap-green);
    box-shadow: 0 0 0 3px rgba(31, 122, 73, .14);
    outline: none;
}

.aud-page .ap-search-icon {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--ap-subtle);
    display: inline-flex;
    pointer-events: none;
}

.aud-page .ap-search-icon svg {
    width: 16px;
    height: 16px;
}

.aud-page .ap-filter {
    height: 40px;
    padding: 0 12px;
    border: 1px solid rgba(22, 54, 38, .12);
    border-radius: 12px;
    background: rgba(255, 255, 255, .82);
    color: var(--ap-ink);
    font-size: 12.5px;
    font-weight: 600;
    min-width: 175px;
}

/* GRID KARTU AUDITORIUM (2 KOLOM SEPERTI ADMIN) */
.aud-page .ap-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.aud-page .ap-card {
    background: #ffffff;
    border: 1px solid rgba(22, 54, 38, .09);
    border-radius: 20px;
    padding: 16px;
    box-shadow: 0 6px 24px rgba(22, 54, 38, .05);
    display: flex;
    flex-direction: column;
    transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
}

.aud-page .ap-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 14px 32px rgba(22, 54, 38, .09);
    border-color: rgba(31, 122, 73, .24);
}

/* THUMBNAIL FOTO / PLACEHOLDER GEDUNG */
.aud-page .ap-thumb {
    position: relative;
    width: 100%;
    height: 220px;
    border-radius: 14px;
    background: #e1eee7;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #2c7a52;
    margin-bottom: 16px;
}

.aud-page .ap-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.aud-page .ap-thumb-placeholder {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    color: #2c7a52;
    text-align: center;
    padding: 12px;
}

.aud-page .ap-thumb-placeholder svg {
    width: 28px;
    height: 28px;
    stroke-width: 1.8;
}

.aud-page .ap-thumb-placeholder span {
    font-size: 11.5px;
    font-weight: 600;
    color: #3d7d5b;
}

/* HEADER JUDUL + BADGE AKTIF */
.aud-page .ap-card-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 12px;
}

.aud-page .ap-card-head h3 {
    margin: 0;
    font-size: 16px;
    font-weight: 800;
    color: var(--ap-ink);
    line-height: 1.35;
}

.aud-page .ap-badge {
    display: inline-flex;
    align-items: center;
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
    flex-shrink: 0;
}

.aud-page .ap-badge.is-active {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid rgba(22, 163, 74, .2);
}

.aud-page .ap-badge.is-inactive {
    background: #fee2e2;
    color: #b91c1c;
    border: 1px solid rgba(220, 38, 38, .2);
}

/* LIST DETAIL INFORMASI LENGKAP */
.aud-page .ap-details {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: 12.5px;
    line-height: 1.55;
    color: var(--ap-muted);
    margin-bottom: 16px;
}

.aud-page .ap-detail-row {
    margin: 0;
    color: var(--ap-muted);
}

.aud-page .ap-detail-row strong {
    color: var(--ap-ink);
    font-weight: 700;
}

/* FOOTER TOMBOL AKSI */
.aud-page .ap-card-footer {
    margin-top: auto;
    padding-top: 14px;
    border-top: 1px solid rgba(22, 54, 38, .08);
    display: flex;
    align-items: center;
    justify-content: flex-end;
}

.aud-page .ap-cta {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    height: 42px;
    border-radius: 12px;
    background: var(--ap-green);
    color: #ffffff !important;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none !important;
    border: 0;
    cursor: pointer;
    transition: background .18s ease, transform .18s ease;
}

.aud-page .ap-cta:hover {
    background: var(--ap-green-hover);
    transform: translateY(-1px);
}

.aud-page .ap-cta.is-disabled {
    background: #e2e8f0;
    color: #64748b !important;
    pointer-events: none;
}

.aud-page .ap-cta svg {
    width: 16px;
    height: 16px;
}

/* EMPTY STATE */
.aud-page .ap-empty {
    grid-column: 1 / -1;
    background: var(--ap-glass-bg);
    border: var(--ap-glass-border);
    border-radius: 16px;
    padding: 46px 20px;
    text-align: center;
    color: var(--ap-muted);
    font-size: 13px;
}

@media (max-width: 960px) {
    .aud-page .ap-grid {
        grid-template-columns: minmax(0, 1fr);
    }

    .aud-page .ap-thumb {
        height: 190px;
    }

    .aud-page .ap-heading h1 {
        font-size: 21px;
    }
}
</style>

<div class="aud-page">
    {{-- HEADER --}}
    <div class="ap-heading">
        <div>
            <h1>Data Auditorium</h1>
            <p>Informasi lengkap ruangan auditorium yang tersedia dan dapat dipinjam.</p>
        </div>
    </div>

    {{-- FILTER & PENCARIAN --}}
    <div class="ap-toolbar">
        <div class="ap-search">
            <span class="ap-search-icon">
                <i data-lucide="search"></i>
            </span>
            <input
                type="text"
                id="auditoriumSearchInput"
                placeholder="Cari nama auditorium, lokasi kampus, gedung, atau fasilitas..."
                autocomplete="off"
            >
        </div>

        <select class="ap-filter" id="auditoriumStatusFilter" aria-label="Filter status">
            <option value="">Semua Status</option>
            <option value="aktif">Aktif (Dapat Dipinjam)</option>
            <option value="nonaktif">Tidak Tersedia</option>
        </select>
    </div>

    {{-- DAFTAR KARTU AUDITORIUM --}}
    <div class="ap-grid" id="auditoriumGrid">
        @forelse($auditoriums as $aud)
        @php
                $toText = function ($val, $fallback = '') {
                    if (is_array($val)) {
                        $flat = array_filter(array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : '', $val));
                        return count($flat) ? implode(', ', $flat) : $fallback;
                    }
                    $str = trim((string) ($val ?? ''));
                    return $str !== '' ? $str : $fallback;
                };

                $isActive = isset($aud->is_active)
                    ? (bool) $aud->is_active
                    : (!isset($aud->status) || in_array(strtolower((string) $aud->status), ['aktif', 'active', 'tersedia', '1'], true));

                $rawPhoto = $aud->image ?? $aud->photo ?? $aud->foto ?? $aud->image_path ?? null;
                $photoPath = is_array($rawPhoto) ? ($rawPhoto[0] ?? null) : $rawPhoto;
                $photoUrl  = null;
                if (!empty($photoPath) && is_string($photoPath)) {
                    if (\Illuminate\Support\Str::startsWith($photoPath, ['http://', 'https://', 'data:'])) {
                        $photoUrl = $photoPath;
                    } else {
                        $cleanPath = ltrim(preg_replace('#^(public/|storage/)#', '', str_replace('\\', '/', $photoPath)), '/');
                        $photoUrl  = asset('storage/' . $cleanPath);
                    }
                }

                $campusLocation   = $toText($aud->campus_location ?? $aud->lokasi_kampus ?? $aud->location ?? null, 'UPN Veteran Jakarta');
                $buildingLocation = $toText($aud->building_location ?? $aud->lokasi_gedung ?? $aud->building ?? null, 'Belum diisi');
                $hoursText        = $toText($aud->operational_hours ?? $aud->jam_operasional ?? null, '07:00 - 17:00');
                $capacityVal      = is_scalar($aud->capacity ?? $aud->kapasitas ?? null) ? ($aud->capacity ?? $aud->kapasitas) : null;
                $facilitiesText   = $toText($aud->facilities ?? $aud->fasilitas ?? null, 'Informasi menyusul');
                $descText         = $toText($aud->description ?? $aud->deskripsi ?? null, 'Informasi kapasitas dan fasilitas menunggu konfirmasi pengelola.');

                $searchBlob = strtolower(implode(' ', [
                    $toText($aud->name ?? ''),
                    $campusLocation,
                    $buildingLocation,
                    $facilitiesText,
                    $descText,
                    $capacityVal ? $capacityVal . ' orang' : '',
                ]));
            @endphp

            <article
                class="ap-card auditorium-card-item"
                data-status="{{ $isActive ? 'aktif' : 'nonaktif' }}"
                data-search="{{ $searchBlob }}"
            >
                {{-- FOTO / PLACEHOLDER IKON GEDUNG --}}
                <div class="ap-thumb">
                    @if($photoUrl)
                        <img
                            src="{{ $photoUrl }}"
                            alt="Foto {{ $aud->name }}"
                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                        >
                        <div class="ap-thumb-placeholder" style="display: none;">
                            <i data-lucide="building-2"></i>
                            <span>Foto auditorium belum tersedia</span>
                        </div>
                    @else
                        <div class="ap-thumb-placeholder">
                            <i data-lucide="building-2"></i>
                            <span>Foto auditorium belum tersedia</span>
                        </div>
                    @endif
                </div>

                {{-- JUDUL & STATUS --}}
                <div class="ap-card-head">
                    <h3>{{ $aud->name }}</h3>
                    <span class="ap-badge {{ $isActive ? 'is-active' : 'is-inactive' }}">
                        {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>

                {{-- DETAIL INFORMASI LENGKAP --}}
                <div class="ap-details">
                    <p class="ap-detail-row">
                        <strong>Lokasi Kampus:</strong> {{ $campusLocation ?: 'Belum diisi' }}
                    </p>
                    <p class="ap-detail-row">
                        <strong>Lokasi Gedung:</strong> {{ $buildingLocation ?: 'Belum diisi' }}
                    </p>
                    <p class="ap-detail-row">
                        <strong>Jam Operasional:</strong> {{ $hoursText ?: '07:00 - 17:00' }}
                    </p>
                    <p class="ap-detail-row">
                        <strong>Kapasitas:</strong> {{ $capacityVal ? $capacityVal . ' orang' : 'Belum diisi' }}
                    </p>
                    <p class="ap-detail-row">
                        <strong>Fasilitas:</strong> {{ $facilitiesText ?: 'Informasi menyusul' }}
                    </p>
                    <p class="ap-detail-row">
                        <strong>Deskripsi:</strong> {{ $descText ?: 'Informasi kapasitas dan fasilitas menunggu konfirmasi pengelola.' }}
                    </p>
                </div>

                {{-- TOMBOL AJUKAN PEMINJAMAN --}}
                <div class="ap-card-footer">
                    @if($isActive)
                        <a
                            href="{{ route('borrower.booking.create', ['auditorium_id' => $aud->id]) }}"
                            class="ap-cta"
                        >
                            <i data-lucide="calendar-plus"></i>
                            <span>Ajukan Peminjaman</span>
                        </a>
                    @else
                        <span class="ap-cta is-disabled">
                            Tidak Tersedia untuk Dipinjam
                        </span>
                    @endif
                </div>
            </article>
        @empty
            <div class="ap-empty">
                <strong>Belum ada data auditorium</strong>
                <div style="margin-top: 4px;">Data ruangan auditorium akan tampil di sini setelah ditambahkan oleh admin.</div>
            </div>
        @endforelse

        <div class="ap-empty" id="auditoriumEmptySearch" style="display: none;">
            <strong>Auditorium tidak ditemukan</strong>
            <div style="margin-top: 4px;">Coba gunakan kata kunci pencarian atau filter status lainnya.</div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.lucide) {
        window.lucide.createIcons();
    }

    const searchInput  = document.getElementById('auditoriumSearchInput');
    const statusSelect = document.getElementById('auditoriumStatusFilter');
    const cards        = Array.from(document.querySelectorAll('.auditorium-card-item'));
    const emptyNotice  = document.getElementById('auditoriumEmptySearch');

    function filterAuditoriums() {
        const q      = (searchInput?.value || '').trim().toLowerCase();
        const status = (statusSelect?.value || '').trim();
        let visibleCount = 0;

        cards.forEach(card => {
            const matchSearch = !q || (card.dataset.search || '').includes(q);
            const matchStatus = !status || card.dataset.status === status;
            const show = matchSearch && matchStatus;

            card.style.display = show ? 'flex' : 'none';
            if (show) visibleCount++;
        });

        if (emptyNotice && cards.length > 0) {
            emptyNotice.style.display = visibleCount === 0 ? 'block' : 'none';
        }
    }

    searchInput?.addEventListener('input', filterAuditoriums);
    statusSelect?.addEventListener('change', filterAuditoriums);
});
</script>
@endsection