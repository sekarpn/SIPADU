<?php

namespace App\Http\Controllers;

use App\Rules\UpnvjEmail;
use App\Models\Auditorium;
use App\Models\SiteContent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    private function pushNotificationBroadcast(
        string $type,
        string $icon,
        string $title,
        string $message,
        array $roles = ['mahasiswa', 'pegawai', 'admin'],
        ?int $targetUserId = null,
        string $routeKey = 'dashboard'
    ): void {
        $items = Cache::get('sipadu_admin_broadcasts', []);
        if (!is_array($items)) {
            $items = [];
        }

        array_unshift($items, [
            'id' => 'bc-' . Str::uuid(),
            'type' => $type,
            'icon' => $icon,
            'title' => $title,
            'message' => $message,
            'roles' => $roles,
            'user_id' => $targetUserId,
            'actor_id' => Auth::id(),
            'route_key' => $routeKey,
            'created_at' => now()->toIso8601String(),
        ]);

        Cache::put('sipadu_admin_broadcasts', array_slice($items, 0, 60), now()->addDays(14));
    }

    public function contents()
    {
        $contents = SiteContent::orderBy('sort_order')->get();

        return view('admin.contents', compact('contents'));
    }

    public function saveContent(Request $r)
    {
        $data = $r->validate([
            'key' => 'required|in:alur,sop,faq,contact',
            'title' => 'required|string|max:255',
            'body' => 'required|string',
        ]);

        SiteContent::updateOrCreate(
            ['key' => $data['key']],
            $data
        );

        $sectionLabel = match ($data['key']) {
            'alur' => 'Alur Peminjaman',
            'sop' => 'SOP Peminjaman',
            'faq' => 'FAQ Peminjaman',
            'contact' => 'Kontak Layanan dan Informasi',
            default => $data['title'],
        };

        $this->pushNotificationBroadcast(
            type: 'konten',
            icon: 'megaphone',
            title: 'Pembaruan ' . $sectionLabel,
            message: 'Admin telah memperbarui "' . $data['title'] . '". Silakan cek informasi terbaru sebelum mengajukan peminjaman.',
            roles: ['mahasiswa', 'pegawai', 'admin'],
            routeKey: 'guides'
        );

        return back()->with('success', 'Konten informasi berhasil disimpan.');
    }

    public function deleteContent(SiteContent $content)
    {
        $deletedTitle = $content->title;

        try {
            $content->delete();
        } catch (QueryException $e) {
            report($e);

            return back()->with('error', 'Konten tidak dapat dihapus karena masih digunakan oleh data lain.');
        }

        $this->pushNotificationBroadcast(
            type: 'konten',
            icon: 'megaphone',
            title: 'Perubahan Informasi Panduan',
            message: 'Bagian informasi "' . $deletedTitle . '" telah diperbarui/dihapus oleh Admin.',
            roles: ['mahasiswa', 'pegawai', 'admin'],
            routeKey: 'guides'
        );

        return back()->with('success', 'Konten berhasil dihapus.');
    }

    public function auditoriums()
    {
        $auditoriums = Auditorium::orderBy('name')->paginate(15);

        return view('admin.auditoriums', compact('auditoriums'));
    }

    public function saveAuditorium(Request $r, ?Auditorium $auditorium = null)
    {
        // Normalisasi format waktu ke H:i (antisipasi nilai TIME H:i:s dari database saat edit)
        if ($r->filled('jam_mulai')) {
            $r->merge(['jam_mulai' => substr((string) $r->jam_mulai, 0, 5)]);
        }
        if ($r->filled('jam_selesai')) {
            $r->merge(['jam_selesai' => substr((string) $r->jam_selesai, 0, 5)]);
        }

        $data = $r->validate([
            'name' => 'required|string|max:255',
            'lokasi_kampus' => 'required|in:UPNVJ - Kampus Pondok Labu,UPNVJ - Kampus Limo',
            'lokasi_gedung' => 'nullable|string|max:500',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'location' => 'nullable|string|max:255',
            'capacity' => 'nullable|integer|min:1',
            'description' => 'nullable|string',
            'facilities' => 'nullable|string',
            'images' => 'nullable|array',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
            'remove_images' => 'nullable|array',
            'remove_images.*' => 'string',
        ], [
            'lokasi_kampus.required' => 'Lokasi kampus wajib dipilih.',
            'lokasi_kampus.in' => 'Lokasi kampus harus UPNVJ - Kampus Pondok Labu atau UPNVJ - Kampus Limo.',
            'jam_mulai.required' => 'Jam mulai operasional wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai tidak valid.',
            'jam_selesai.required' => 'Jam selesai operasional wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai tidak valid.',
            'jam_selesai.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
            'images.*.image' => 'Semua file yang diunggah harus berupa gambar.',
            'images.*.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'images.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
        ]);

        // Fallback agar halaman lama yang masih membaca kolom `location` tetap terisi
        if (empty($data['location'])) {
            $data['location'] = trim(
                $data['lokasi_kampus'] . (!empty($data['lokasi_gedung']) ? ' - ' . $data['lokasi_gedung'] : '')
            );
        }

        $data['facilities'] = array_values(array_filter(
            array_map('trim', explode(',', $data['facilities'] ?? ''))
        ));

        $data['is_active'] = $r->has('is_active')
            ? $r->boolean('is_active')
            : ($auditorium?->is_active ?? true);

        if ($data['is_active']) {
            $data['deactivation_reason'] = null;
        }

        // Ambil daftar foto lama jika sedang mengedit auditorium
        $currentImages = [];
        if ($auditorium) {
            $rawImages = $auditorium->images;
            if (is_string($rawImages)) {
                $decoded = json_decode($rawImages, true);
                $rawImages = is_array($decoded) ? $decoded : [];
            }

            $currentImages = array_values(array_filter(
                is_array($rawImages) ? $rawImages : [],
                fn ($p) => is_string($p) && trim($p) !== ''
            ));

            if (empty($currentImages) && is_string($auditorium->image_path) && trim($auditorium->image_path) !== '') {
                $currentImages[] = trim($auditorium->image_path);
            }
        }

        // Hapus foto lama yang ditandai hapus oleh admin saat edit
        $removeImages = $r->input('remove_images', []);
        if (!empty($removeImages) && is_array($removeImages)) {
            foreach ($removeImages as $removedPath) {
                if (in_array($removedPath, $currentImages, true)) {
                    Storage::disk(\App\Support\Media::disk())->delete($removedPath);
                }
            }
            $currentImages = array_values(array_diff($currentImages, $removeImages));
        }

        // Simpan foto-foto baru ke penyimpanan media (bucket S3 bila dikonfigurasi)
        if ($r->hasFile('images')) {
            foreach ($r->file('images') as $file) {
                if ($file && $file->isValid()) {
                    try {
                        $currentImages[] = $file->store('auditoriums', \App\Support\Media::disk());
                    } catch (\Throwable $e) {
                        report($e);

                        return back()->withInput()->withErrors([
                            'images' => 'Foto gagal diunggah ke penyimpanan. Periksa konfigurasi bucket lalu coba lagi.',
                        ]);
                    }
                }
            }
        }

        $data['images'] = array_values($currentImages);
        $data['image_path'] = $currentImages[0] ?? null;

        unset($data['remove_images']);

        $isNewAuditorium = is_null($auditorium);

        $savedAuditorium = Auditorium::updateOrCreate(
            ['id' => $auditorium?->id],
            $data
        );

        $this->pushNotificationBroadcast(
            type: 'auditorium',
            icon: 'building-2',
            title: $isNewAuditorium ? 'Auditorium Baru Tersedia' : 'Pembaruan Data Auditorium',
            message: ($isNewAuditorium
                ? "Auditorium baru \"{$savedAuditorium->name}\" ({$savedAuditorium->lokasi_kampus}) kini dapat dipinjam."
                : "Informasi kapasitas, jam operasional, atau fasilitas \"{$savedAuditorium->name}\" telah diperbarui oleh Admin."),
            roles: ['mahasiswa', 'pegawai', 'admin'],
            routeKey: 'dashboard'
        );

        return back()->with('success', 'Data auditorium berhasil disimpan.');
    }

    public function toggleAuditoriumStatus(Request $request, Auditorium $auditorium)
    {
        if ($auditorium->is_active) {
            // Sesuaikan dengan attribute name="" di input modal nonaktif admin
            $note = trim((string) (
                $request->input('deactivation_reason')
                ?? $request->input('inactive_reason')
                ?? $request->input('keterangan_nonaktif')
                ?? $request->input('alasan_nonaktif')
                ?? $request->input('notes')
                ?? $request->input('note')
                ?? ''
            ));

            $request->merge(['deactivation_reason' => $note]);

            $validated = $request->validate([
                'deactivation_reason' => 'required|string|max:1000',
            ], [
                'deactivation_reason.required' => 'Catatan/alasan penonaktifan wajib diisi.',
            ]);

            $auditorium->update([
                'is_active' => false,
                'deactivation_reason' => $validated['deactivation_reason'],
            ]);

            $this->pushNotificationBroadcast(
                type: 'auditorium',
                icon: 'building-2',
                title: 'Auditorium Dinonaktifkan Sementara',
                message: "{$auditorium->name} dinonaktifkan sementara oleh Admin. Alasan: {$validated['deactivation_reason']}",
                roles: ['mahasiswa', 'pegawai', 'admin'],
                routeKey: 'dashboard'
            );

            return back()->with('success', "Auditorium {$auditorium->name} dinonaktifkan.");
        }

        $auditorium->update([
            'is_active' => true,
            'deactivation_reason' => null,
        ]);

        $this->pushNotificationBroadcast(
            type: 'auditorium',
            icon: 'building-2',
            title: 'Auditorium Aktif Kembali',
            message: "{$auditorium->name} telah diaktifkan kembali oleh Admin dan siap menerima pengajuan peminjaman.",
            roles: ['mahasiswa', 'pegawai', 'admin'],
            routeKey: 'dashboard'
        );

        return back()->with('success', "Auditorium {$auditorium->name} diaktifkan kembali.");
    }

    public function deleteAuditorium(Auditorium $auditorium)
    {
        $auditoriumName = $auditorium->name;

        // Auditorium yang sudah pernah dipakai dalam pengajuan tidak boleh dihapus
        // agar relasi dan riwayat peminjaman tetap utuh.
        if ($auditorium->bookings()->exists()) {
            return back()->with(
                'error',
                "Auditorium {$auditoriumName} tidak dapat dihapus karena masih memiliki riwayat atau pengajuan peminjaman. Nonaktifkan auditorium jika sudah tidak digunakan."
            );
        }

        $paths = $auditorium->all_images;
        if (filled($auditorium->image_path)) {
            $paths[] = $auditorium->image_path;
        }
        $paths = array_values(array_unique(array_filter($paths, 'is_string')));

        try {
            // Hapus record terlebih dahulu. File gambar baru dihapus jika database berhasil.
            $auditorium->delete();
        } catch (QueryException $e) {
            report($e);

            return back()->with(
                'error',
                "Auditorium {$auditoriumName} tidak dapat dihapus karena masih terhubung dengan data lain. Nonaktifkan auditorium jika sudah tidak digunakan."
            );
        }

        foreach ($paths as $path) {
            Storage::disk(\App\Support\Media::disk())->delete($path);
        }

        $this->pushNotificationBroadcast(
            type: 'auditorium',
            icon: 'building-2',
            title: 'Perubahan Daftar Auditorium',
            message: "Data ruangan \"{$auditoriumName}\" telah dihapus dari daftar peminjaman oleh Admin.",
            roles: ['mahasiswa', 'pegawai', 'admin'],
            routeKey: 'dashboard'
        );

        return back()->with('success', 'Auditorium berhasil dihapus.');
    }

    public function users()
    {
        // Seluruh data dimuat satu kali agar pencarian, filter role, dan slider
        // pagination bekerja pada dataset yang sama tanpa pagination ganda.
        $users = User::latest()->get();
        $roleCounts = [
            'all' => $users->count(),
            'mahasiswa' => $users->where('role', 'mahasiswa')->count(),
            'pegawai' => $users->where('role', 'pegawai')->count(),
            'admin' => $users->where('role', 'admin')->count(),
        ];

        return view('admin.users', compact('users', 'roleCounts'));
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', 'unique:users,email', new UpnvjEmail($request->input('role'))],
            'phone' => 'nullable|string|max:30',
            'nim_nip' => 'nullable|string|max:50|unique:users,nim_nip',
            'role' => 'required|in:mahasiswa,pegawai,admin',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $createdUser = User::create($data);

        $this->pushNotificationBroadcast(
            type: 'pengguna',
            icon: 'user-cog',
            title: 'Akun SIPADU Aktif',
            message: "Selamat datang {$createdUser->name}, akun Anda telah didaftarkan oleh Admin.",
            roles: ['mahasiswa', 'pegawai', 'admin'],
            targetUserId: (int) $createdUser->id,
            routeKey: 'profile'
        );

        return redirect()->route('admin.users')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function showUser(User $user)
    {
        $user->loadCount('bookings');

        return view('admin.users-show', compact('user'));
    }

    public function editUser(User $user)
    {
        return view('admin.users-edit', compact('user'));
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id), new UpnvjEmail($request->input('role'))],
            'phone' => 'nullable|string|max:30',
            'nim_nip' => ['nullable', 'string', 'max:50', Rule::unique('users', 'nim_nip')->ignore($user->id)],
            'role' => 'required|in:mahasiswa,pegawai,admin',
            'password' => 'nullable|string|min:8|confirmed',
            'is_active' => 'nullable|boolean',
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        // Status akun (switch aktif/nonaktif di form edit). Akun yang sedang dipakai
        // tidak boleh dinonaktifkan sendiri. Bila field tidak dikirim, status tidak berubah.
        $isSelf = (string) $user->getAuthIdentifier() === (string) Auth::id();
        $wasActive = $user->isActive();
        $newActive = $request->has('is_active') ? $request->boolean('is_active') : $wasActive;
        if ($isSelf) {
            $newActive = true;
        }
        unset($data['is_active']);

        $oldRole = $user->role;
        $user->update($data);

        if ($newActive !== $wasActive) {
            // remember_token diganti agar cookie "Ingat saya" lama tidak berlaku lagi saat dinonaktifkan.
            $user->forceFill(array_filter([
                'is_active' => $newActive,
                'remember_token' => $newActive ? null : Str::random(60),
            ], fn ($v) => $v !== null))->save();
        }

        $roleLabel = match ($user->role) {
            'admin' => 'Administrator',
            'pegawai' => 'Dosen & Tendik',
            default => 'Mahasiswa',
        };

        $detailMsg = $oldRole !== $user->role
            ? "Hak akses akun Anda diperbarui menjadi {$roleLabel} oleh Admin."
            : 'Data profil akun Anda telah diperbarui oleh Admin.';

        $this->pushNotificationBroadcast(
            type: 'pengguna',
            icon: 'user-cog',
            title: 'Pembaruan Data Akun',
            message: $detailMsg,
            roles: ['mahasiswa', 'pegawai', 'admin'],
            targetUserId: (int) $user->id,
            routeKey: 'profile'
        );

        $statusMsg = '';
        if ($newActive !== $wasActive) {
            $statusMsg = $newActive ? ' Akun diaktifkan kembali.' : ' Akun dinonaktifkan.';
        }

        return redirect()->route('admin.users')->with('success', 'Data pengguna berhasil diperbarui.' . $statusMsg);
    }

    /** Aktifkan / nonaktifkan akun. Data pengguna dan riwayat peminjamannya tidak dihapus. */
    public function toggleUserStatus(User $user)
    {
        if ((string) $user->getAuthIdentifier() === (string) Auth::id()) {
            return back()->with('error', 'Akun yang sedang digunakan tidak dapat dinonaktifkan.');
        }

        $active = !$user->isActive();

        // remember_token diganti agar cookie "Ingat saya" lama tidak berlaku lagi.
        $user->forceFill([
            'is_active' => $active,
            'remember_token' => \Illuminate\Support\Str::random(60),
        ])->save();

        return back()->with('success', $active
            ? "Akun {$user->name} berhasil diaktifkan kembali."
            : "Akun {$user->name} berhasil dinonaktifkan. Data peminjamannya tetap tersimpan.");
    }
}
