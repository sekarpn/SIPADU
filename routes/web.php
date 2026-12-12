<?php

use App\Http\Controllers\{
    AdminController,
    AuthController,
    BookingController,
    ChatbotController,
    ChunkUploadController,
    MediaController,
    DashboardController,
    PublicController
};
use App\Models\Auditorium;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'landing'])->name('landing');
Route::get('/media/{path}', [MediaController::class, 'show'])->where('path', '.*')->name('media.show');
Route::post('/chatbot/reply', [ChatbotController::class, 'reply'])->name('chatbot.reply');

// AUTH
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

// Dipanggil otomatis oleh browser saat sesi mahasiswa/pegawai habis karena tidak aktif
Route::get('/session/expired', function (Request $request) {
    if (Auth::check()) {
        return \App\Http\Middleware\SessionIdleTimeout::expire($request);
    }

    return redirect()->route('login')
        ->with('warning', 'Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan login kembali.');
})->name('session.expired');

// Menjaga sesi tetap aktif selama pengguna masih beraktivitas di halaman
Route::post('/session/ping', fn() => response()->json(['ok' => true]))
    ->middleware('auth')
    ->name('session.ping');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// UPLOAD BERTAHAP (file sampai 5 MB)
Route::post('/uploads/chunk', [ChunkUploadController::class, 'store'])
    ->middleware(['auth', 'throttle:200,1'])
    ->name('uploads.chunk');

// NOTIFIKASI TOPBAR (SEMUA ROLE TERAUTENTIKASI)
Route::middleware('auth')->group(function () {
    Route::post('/notifications/mark-read', function (Request $request) {
        $userId = Auth::id();
        $ids = array_values(array_unique(array_filter(array_map('strval', (array) $request->input('ids', [])))));

        foreach ($ids as $id) {
            DB::table('user_notification_states')->updateOrInsert(
                ['user_id' => $userId, 'notification_id' => $id],
                ['read_at' => now(), 'updated_at' => now(), 'created_at' => now()]
            );
        }

        return response()->json(['ok' => true]);
    })->name('notifications.mark-read');

    Route::post('/notifications/delete', function (Request $request) {
        $userId = Auth::id();
        $ids = array_values(array_unique(array_filter(array_map('strval', (array) $request->input('ids', [])))));

        foreach ($ids as $id) {
            DB::table('user_notification_states')->updateOrInsert(
                ['user_id' => $userId, 'notification_id' => $id],
                ['deleted_at' => now(), 'updated_at' => now(), 'created_at' => now()]
            );
        }

        if ($request->boolean('all')) {
            DB::table('user_notification_states')->updateOrInsert(
                ['user_id' => $userId, 'notification_id' => '__all__'],
                ['deleted_at' => now(), 'updated_at' => now(), 'created_at' => now()]
            );
        }

        return response()->json(['ok' => true]);
    })->name('notifications.delete');
});

// ROUTE MAHASISWA
Route::middleware(['auth', 'role:mahasiswa'])
    ->prefix('mahasiswa')
    ->name('borrower.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'borrower'])->name('dashboard');

        // DATA AUDITORIUM
        Route::get('/auditorium', function () {
            $auditoriums = Auditorium::orderBy('name')->get();
            return view('borrower.auditoriums', compact('auditoriums'));
        })->name('auditoriums');

        // PENGAJUAN & DRAFT (Route statis di atas {booking})
        Route::get('/pengajuan', [BookingController::class, 'index'])->name('bookings');
        Route::get('/ajukan', [BookingController::class, 'create'])->name('booking.create');
        Route::get('/pengajuan/baru', [BookingController::class, 'create']);
        Route::post('/ajukan', [BookingController::class, 'store'])->name('booking.store');
        Route::post('/ajukan/draft', [BookingController::class, 'saveDraft'])->name('booking.draft');
        Route::post('/ajukan/draft/file', [BookingController::class, 'uploadDraftFile'])->name('booking.draft.file.upload');
        Route::get('/ajukan/draft/{draftKey}/file/{kind}', [BookingController::class, 'showDraftFile'])->name('booking.draft.file.show');
        Route::delete('/ajukan/draft/{draftKey}/file/{kind}', [BookingController::class, 'deleteDraftFileKind'])->name('booking.draft.file.delete');
        Route::delete('/ajukan/draft/{draftKey}', [BookingController::class, 'deleteDraft'])->name('booking.draft.delete');

        Route::get('/pengajuan/{booking}/edit', [BookingController::class, 'edit'])->name('booking.edit');
        Route::match(['put', 'patch'], '/pengajuan/{booking}', [BookingController::class, 'update'])->name('booking.update');
        Route::patch('/pengajuan/{booking}/batal', [BookingController::class, 'cancel'])->name('booking.cancel');
        Route::get('/pengajuan/{booking}/surat', [BookingController::class, 'previewBorrowerLetter'])->name('booking.letter');
        Route::get('/pengajuan/{booking}/proposal', [BookingController::class, 'downloadProposal'])->name('booking.proposal');
        Route::redirect('/template-surat', 'https://docs.google.com/document/d/16iRJXhMFEUNlwXjZ417tB1h7EGl6KCp3GBWgR7t_7Ts/edit?usp=sharing')->name('booking.template');

        Route::get('/panduan', [DashboardController::class, 'guides'])->name('guides');
        Route::get('/profil', [DashboardController::class, 'profile'])->name('profile');
        Route::put('/profil', [DashboardController::class, 'updateProfile'])->name('profile.update');
        Route::put('/profil/notifikasi', [DashboardController::class, 'updateNotificationPreferences'])->name('profile.preferences');
        Route::put('/profil/password', [DashboardController::class, 'updatePassword'])->name('profile.password');
    });

// ROUTE PEGAWAI: fitur sama, halaman dan URL terpisah dari mahasiswa
Route::middleware(['auth', 'role:pegawai'])
    ->prefix('pegawai')
    ->name('pegawai.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'borrower'])->name('dashboard');

        // DATA AUDITORIUM
        Route::get('/auditorium', function () {
            $auditoriums = Auditorium::orderBy('name')->get();
            return view('pegawai.auditoriums', compact('auditoriums'));
        })->name('auditoriums');

        // PENGAJUAN & DRAFT (Route statis di atas {booking})
        Route::get('/pengajuan', [BookingController::class, 'index'])->name('bookings');
        Route::get('/ajukan', [BookingController::class, 'create'])->name('booking.create');
        Route::get('/pengajuan/baru', [BookingController::class, 'create']);
        Route::post('/ajukan', [BookingController::class, 'store'])->name('booking.store');
        Route::post('/ajukan/draft', [BookingController::class, 'saveDraft'])->name('booking.draft');
        Route::post('/ajukan/draft/file', [BookingController::class, 'uploadDraftFile'])->name('booking.draft.file.upload');
        Route::get('/ajukan/draft/{draftKey}/file/{kind}', [BookingController::class, 'showDraftFile'])->name('booking.draft.file.show');
        Route::delete('/ajukan/draft/{draftKey}/file/{kind}', [BookingController::class, 'deleteDraftFileKind'])->name('booking.draft.file.delete');
        Route::delete('/ajukan/draft/{draftKey}', [BookingController::class, 'deleteDraft'])->name('booking.draft.delete');

        Route::get('/pengajuan/{booking}/edit', [BookingController::class, 'edit'])->name('booking.edit');
        Route::match(['put', 'patch'], '/pengajuan/{booking}', [BookingController::class, 'update'])->name('booking.update');
        Route::patch('/pengajuan/{booking}/batal', [BookingController::class, 'cancel'])->name('booking.cancel');
        Route::get('/pengajuan/{booking}/surat', [BookingController::class, 'previewBorrowerLetter'])->name('booking.letter');
        Route::get('/pengajuan/{booking}/proposal', [BookingController::class, 'downloadProposal'])->name('booking.proposal');
        Route::redirect('/template-surat', 'https://docs.google.com/document/d/16iRJXhMFEUNlwXjZ417tB1h7EGl6KCp3GBWgR7t_7Ts/edit?usp=sharing')->name('booking.template');

        Route::get('/panduan', [DashboardController::class, 'guides'])->name('guides');
        Route::get('/profil', [DashboardController::class, 'profile'])->name('profile');
        Route::put('/profil', [DashboardController::class, 'updateProfile'])->name('profile.update');
        Route::put('/profil/notifikasi', [DashboardController::class, 'updateNotificationPreferences'])->name('profile.preferences');
        Route::put('/profil/password', [DashboardController::class, 'updatePassword'])->name('profile.password');
    });

// ROUTE ADMIN
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'admin'])->name('dashboard');

        // PENGELOLAAN PENGAJUAN
        Route::get('/pengajuan', [BookingController::class, 'adminIndex'])->name('bookings');
        Route::get('/pengajuan/export', [BookingController::class, 'adminPendingExport'])->name('bookings.export');
        Route::get('/laporan', [BookingController::class, 'adminReports'])->name('reports');
        Route::get('/laporan/export', [BookingController::class, 'adminExport'])->name('reports.export');
        Route::get('/laporan/pdf', [BookingController::class, 'adminReportsPdf'])->name('reports.pdf');

        // DOWNLOAD SURAT PEMINJAMAN
        Route::get('/pengajuan/{booking}/surat', [BookingController::class, 'downloadLetter'])
            ->name('booking.letter');
        Route::get('/pengajuan/{booking}/proposal', [BookingController::class, 'downloadProposal'])
            ->name('booking.proposal');

        // KEPUTUSAN PENGAJUAN
        Route::patch('/pengajuan/{booking}/keputusan', [BookingController::class, 'decide'])
            ->name('booking.decide');

        // KONTEN INFORMASI
        Route::get('/konten', [AdminController::class, 'contents'])->name('contents');
        Route::post('/konten', [AdminController::class, 'saveContent'])->name('contents.save');
        Route::delete('/konten/{content}', [AdminController::class, 'deleteContent'])->name('contents.delete');

        // DATA AUDITORIUM
        Route::get('/auditorium', [AdminController::class, 'auditoriums'])->name('auditoriums');
        Route::post('/auditorium', [AdminController::class, 'saveAuditorium'])->name('auditoriums.save');
        Route::put('/auditorium/{auditorium}', [AdminController::class, 'saveAuditorium'])->name('auditoriums.update');
        Route::patch('/auditorium/{auditorium}/status', [AdminController::class, 'toggleAuditoriumStatus'])->name('auditoriums.toggle');
        Route::delete('/auditorium/{auditorium}', [AdminController::class, 'deleteAuditorium'])->name('auditoriums.delete');

        // DATA PENGGUNA
        Route::get('/pengguna', [AdminController::class, 'users'])->name('users');
        Route::post('/pengguna', [AdminController::class, 'storeUser'])->name('users.store');
        Route::get('/pengguna/{user}', [AdminController::class, 'showUser'])->name('users.show');
        Route::get('/pengguna/{user}/edit', [AdminController::class, 'editUser'])->name('users.edit');
        Route::put('/pengguna/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::patch('/pengguna/{user}/status', [AdminController::class, 'toggleUserStatus'])->name('users.toggle');

        // PROFIL ADMIN
        Route::get('/profil', [DashboardController::class, 'profile'])->name('profile');
        Route::put('/profil', [DashboardController::class, 'updateProfile'])->name('profile.update');
        Route::put('/profil/notifikasi', [DashboardController::class, 'updateNotificationPreferences'])->name('profile.preferences');
        Route::put('/profil/password', [DashboardController::class, 'updatePassword'])->name('profile.password');
    });
