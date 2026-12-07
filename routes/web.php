<?php
use App\Http\Controllers\DisplayMonitoringController;
use App\Models\source;
use GuzzleHttp\RetryMiddleware;
use Illuminate\Support\Facades\Route;
use PhpParser\Node\Stmt\Return_;
use App\Http\Controllers\UploadfileController;
use App\Http\Controllers\UploadgroupController;
use App\Http\Controllers\UploadtextController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\RecycleBinController;
use App\Http\Controllers\DisplayPlaylistController;
use App\Models\group;
use App\Models\text;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use App\Http\Controllers\ShutdownController;
use App\Http\Controllers\HomeController;
use Carbon\Carbon;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return redirect('/login');
});

Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified'])
    ->group(function () {
        Route::get('/dashboard', [HomeController::class, 'index'])->name('dashboard');
    });


Route::get('/show/{group}', [UploadfileController::class, 'show'])->name('showGroup');

Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified'])
    ->get('/display-playlist/{group}', [DisplayPlaylistController::class, 'index'])
    ->name('displayPlaylist');

Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified'])
    ->post('/display-playlist/{group}/save', [DisplayPlaylistController::class, 'save'])
    ->name('displayPlaylist.save');

Route::post('/getContent', function (Request $request) {
    // 1. Cari Group berdasarkan nama
    $idGroup = group::where('name', $request->group)->first();

    // Kalau group tidak ditemukan
    if(!$idGroup) return response()->json([[], [], csrf_token()]);

    // 2. Waktu sekarang
    $now = Carbon::now('Asia/Jakarta');
    $todayday = $now->dayOfWeekIso;

    // 3. Ambil media berdasarkan playlist jika tersedia
    $playlist = \App\Models\DisplayPlaylist::with('items')
        ->where('group_id', $idGroup->id)
        ->first();

    if ($playlist && $playlist->items->isNotEmpty()) {

        // Ambil source yang masih aktif sesuai jadwal
        $activeSources = source::where('group', $idGroup->id)
            ->where('ed_date', '>=', $now)
            ->whereRaw("JSON_CONTAINS(selected_days, '\"$todayday\"')")
            ->get()
            ->keyBy('id');

        // Ikuti urutan playlist, termasuk source yang muncul lebih dari sekali
        $data = $playlist->items
            ->sortBy('position')
            ->map(function ($item) use ($activeSources) {
                return $activeSources->get($item->source_id);
            })
            ->filter()
            ->values();

    } else {

        // Tidak ada playlist → gunakan perilaku lama
        $data = source::where('group', $idGroup->id)
            ->where('ed_date', '>=', $now)
            ->whereRaw("JSON_CONTAINS(selected_days, '\"$todayday\"')")
            ->get();
    }

    $token = csrf_token();
    $texts = Text::where('status', 1)
    ->whereHas('groups', function ($query) use ($idGroup) {
        $query->where('groups.id', $idGroup->id);
    })->get();

    // Kembalikan Data
    return response()->json([$data, $texts, $token]);
});

Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified'])->post('/download', function (Request $request) {
    $filePath = public_path($request->konten);
    return response()->download($filePath);
})->name('download');

Route::get('/datafile', [UploadfileController::class, 'index'])->name('datafile'); //new


Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->get('/datafile', [UploadfileController::class, 'index'])->name('datafile');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->get('/createfile', [UploadfileController::class, 'create'])->name('createfile');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->post('/simpanfile', [UploadfileController::class, 'store'])->name('simpanfile');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->get('/editfile/{id}', [UploadfileController::class, 'edit'])->name('editfile');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->post('/updatefile/{id}', [UploadfileController::class, 'update'])->name('updatefile');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->post('/editDuration', [UploadfileController::class, 'updateDuration'])->name('editDuration');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->get('/deletefile/{id}', [UploadfileController::class, 'destroy'])->name('deletefile');

Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->get('/datagroup', [UploadgroupController::class, 'index'])->name('datagroup');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->get('/creategroup', [UploadgroupController::class, 'create'])->name('creategroup');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->post('/simpangroup', [UploadgroupController::class, 'store'])->name('simpangroup');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->get('/editgroup/{id}', [UploadgroupController::class, 'edit'])->name('editgroup');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->post('/updategroup/{id}', [UploadgroupController::class, 'update'])->name('updategroup');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->get('/deletegroup/{id}', [UploadgroupController::class, 'destroy'])->name('deletegroup');

Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->get('/datausers', [UsersController::class, 'index'])->name('datausers');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->post('/simpanuser', [UsersController::class, 'store'])->name('simpanuser');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->post('/edituser', [UsersController::class, 'edit'])->name('edituser');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->post('/updateuser/{id}', [UsersController::class, 'update'])->name('updateuser');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->get('/deleteuser/{id}', [UsersController::class, 'destroy'])->name('deleteuser');

Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->get('/datatext', [UploadtextController::class, 'index'])->name('datatext');
Route::post('/getTexts', [UploadtextController::class, 'getTexts'])->name('getTexts');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->get('/createtext', [UploadtextController::class, 'create'])->name('createtext');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->post('/simpantext', [UploadtextController::class, 'store'])->name('simpantext');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->get('/edittext/{id}', [UploadtextController::class, 'edit'])->name('edittext');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->post('/updatetext/{id}', [UploadtextController::class, 'update'])->name('updatetext');
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified',])->get('/deletetext/{id}', [UploadtextController::class, 'destroy'])->name('deletetext');
Route::delete('/hapus-masal', [UploadfileController::class, 'bulkDelete'])->name('hapusmasal');
Route::match(['get', 'post'], '/shutdown', [ShutdownController::class, 'shutdown']);

Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {

    // Dashboard Admin
    Route::get('/dashboard', function () {
        return redirect()->route('dashboard');
    })->name('dashboard');

    // Kelola User
    Route::resource('users', \App\Http\Controllers\AdminUserController::class);

    // =========================
    // RECYCLE BIN
    // =========================

    // Halaman Recycle Bin
    Route::get('/recycle-bin', [RecycleBinController::class, 'index'])
        ->name('recyclebin');

    // Bulk Restore
    Route::post('/recycle-bin/restore-selected', [RecycleBinController::class, 'restoreSelected'])
        ->name('recyclebin.restoreSelected');

    // Bulk Hapus Permanen
    Route::delete('/recycle-bin/force-delete-selected', [RecycleBinController::class, 'forceDeleteSelected'])
        ->name('recyclebin.forceDeleteSelected');

    // Restore satu konten
    Route::post('/recycle-bin/{id}/restore', [RecycleBinController::class, 'restore'])
        ->name('recyclebin.restore');

    // Hapus permanen satu konten
    Route::delete('/recycle-bin/{id}', [RecycleBinController::class, 'forceDelete'])
        ->name('recyclebin.forceDelete');
});


Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
    'role:admin',
])->prefix('admin')->name('admin.')->group(function () {

    Route::get('/display-monitoring',
        [DisplayMonitoringController::class, 'index']
    )->name('displayMonitoring');

    Route::get('/display-monitoring/status',
        [DisplayMonitoringController::class, 'status']
    )->name('displayMonitoring.status');

    Route::post('/display-monitoring',
        [DisplayMonitoringController::class, 'store']
    )->name('displayMonitoring.store');

    Route::put('/display-monitoring/{display}',
        [DisplayMonitoringController::class, 'update']
    )->name('displayMonitoring.update');

    Route::delete('/display-monitoring/{display}',
        [DisplayMonitoringController::class, 'destroy']
    )->name('displayMonitoring.destroy');

    Route::patch(
        '/display-monitoring/{display}/active-group',
        [DisplayMonitoringController::class, 'changeActiveGroup']
    )->name('displayMonitoring.changeActiveGroup');
    Route::put(
        '/display-monitoring/{display}/groups',
        [DisplayMonitoringController::class, 'updateGroups']
    )->name('displayMonitoring.updateGroups');
});
Route::view('/online-player', 'online-player')->name('online-player');
