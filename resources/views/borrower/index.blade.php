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
    min-width: 165px;
}

/* GRID KARTU AUDITORIUM */
.aud-page .ap-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}

.aud-page .ap-card {
    background: #ffffff;
    border: 1px solid rgba(22, 54, 38, .09);
    border-radius: 18px;
    padding: 14px;
    box-shadow: 0 6px 22px rgba(22, 54, 38, .05);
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
    height: 155px;
    border-radius: 13px;
    background: #e1eee7;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #2c7a52;
    margin-bottom: 14px;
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
    gap: 6px;
    color: #28754d;
}

.aud-page .ap-thumb-placeholder svg {
    width: 30px;
    height: 30px;
    stroke-width: 1.8;
}

/* HEADER JUDUL + BADGE AKTIF */
.aud-page .ap-card-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
}

.aud-page .ap-card-head h3 {
    margin: 0;
    font-size: 14.5px;
    font-weight: 800;
    color: var(--ap-ink);
    line-height: 1.35;
}

.aud-page .ap-badge {
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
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

.aud-page .ap-desc {
    margin: 5px 0 12px;
    font-size: 11.5px;
    color: var(--ap-subtle);
    line-height: 1.45;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* INFO LOKASI, JAM OPERASIONAL, KAPASITAS */
.aud-page .ap-meta {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-bottom: 16px;
    padding-top: 2px;
}

.aud-page .ap-meta-item {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 11.5px;
    font-weight: 500;
    color: var(--ap-muted);
}

.aud-page .ap-meta-item svg {
    width: 14px;
    height: 14px;
    color: var(--ap-subtle);
    flex-shrink: 0;
}

/* TOMBOL AJUKAN PEMINJAMAN */
.aud-page .ap-cta {
    margin-top: auto;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    width: 100%;
    height: 40px;
    border-radius: 11px;
    background: var(--ap-green);
    color: #ffffff !important;
    font-size: 12.5px;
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
    width: 15px;
    height: 15px;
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

@media (max-width: 1120px) {
    .aud-page .ap-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 680px) {
    .aud-page .ap-grid {
        grid-template-columns: minmax(0, 1fr);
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
            <p>Daftar ruangan auditorium yang tersedia beserta informasi lokasi, jam operasional, dan kapasitas.</p>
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
                placeholder="Cari nama auditorium, lokasi, atau fasilitas..."
                autocomplete="off"
            >
        </div>

        <select class="ap-filter" id="auditoriumStatusFilter" aria-label="Filter status">
            <option value="">Semua Status</option>
            <option value="aktif">Aktif (Tersedia)</option>
            <option value="nonaktif">Tidak Tersedia</option>
        </select>
    </div>

    {{-- DAFTAR KARTU AUDITORIUM --}}
    <div class="ap-grid" id="auditoriumGrid">
        @forelse($auditoriums as $aud)
            @php
                $isActive = isset($aud->is_active)
                    ? (bool) $aud->is_active
                    : (!isset($aud->status) || in_array(strtolower((string) $aud->status), ['aktif', 'active', 'tersedia', '1'], true));

                $photoPath = $aud->image ?? $aud->photo ?? $aud->foto ?? null;
                $photoUrl  = $photoPath
                    ? (\Illuminate\Support\Str::startsWith($photoPath, ['http://', 'https://', '/storage/'])
                        ? $photoPath
                        : asset('storage/' . ltrim($photoPath, '/')))
                    : null;

                $locationText = $aud->location ?? $aud->lokasi ?? 'UPN Veteran Jakarta';
                $hoursText    = $aud->operational_hours ?? $aud->jam_operasional ?? '07:00 - 17:00';
                $capacityVal  = $aud->capacity ?? $aud->kapasitas ?? null;
                $descText     = $aud->description ?? $aud->facilities ?? $aud->deskripsi ?? 'Informasi kapasitas dan fasilitas menunggu konfirmasi pengelola.';

                $searchBlob = strtolower(implode(' ', [
                    $aud->name ?? '',
                    $locationText,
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
                        </div>
                    @else
                        <div class="ap-thumb-placeholder">
                            <i data-lucide="building-2"></i>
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

                <p class="ap-desc">{{ $descText }}</p>

                {{-- DETAIL METADATA --}}
                <div class="ap-meta">
                    <div class="ap-meta-item">
                        <i data-lucide="map-pin"></i>
                        <span>{{ $locationText }}</span>
                    </div>
                    <div class="ap-meta-item">
                        <i data-lucide="clock"></i>
                        <span>Jam Operasional: {{ $hoursText }}</span>
                    </div>
                    <div class="ap-meta-item">
                        <i data-lucide="users"></i>
                        <span>Kapasitas: {{ $capacityVal ? $capacityVal . ' orang' : '-' }}</span>
                    </div>
                </div>

                {{-- TOMBOL AJUKAN PEMINJAMAN --}}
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