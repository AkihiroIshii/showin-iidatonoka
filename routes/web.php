<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use App\Events\ChatEvent;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AishowinController;
use App\Http\Controllers\CampusController;
use App\Http\Controllers\CoinController;
use App\Http\Controllers\CommonController;
use App\Http\Controllers\CompletedUnitController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EntranceExamDataHighschoolController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamresultController;
// use App\Http\Controllers\ExamratioController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\GiftController;
use App\Http\Controllers\InformationController;
use App\Http\Controllers\KakugenController;
use App\Http\Controllers\KenteiController;
use App\Http\Controllers\LinkController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecordController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\TargetController;
use App\Http\Controllers\TestController;
use App\Http\Controllers\TopChoiceController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\UsualtargetController;
use App\Http\Controllers\WorkbookController;
use App\Http\Controllers\WorkrecordController;

/* ログイン */
Route::get('/', function () {
    return redirect()->route('login');
});
// Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
/* はじめに */
Route::get('readme', function() {
    return view('readme');
})->name('readme');

// ファイルへのアクセス
Route::get('/secure-file/{folder}/{filename}', function ($folder, $filename) {
    $decodedFolder = urldecode($folder);
    $folderPath = str_replace('/', DIRECTORY_SEPARATOR, $decodedFolder);
    $filePath = "{$folderPath}/{$filename}";

    $disk = Storage::disk('local');

    if (!$disk->exists($filePath)) {
        abort(404);
    }

    // MP3の場合
    if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'mp3') {
        return response()->file(
            $disk->path($filePath),
            [
                'Content-Type' => 'audio/mpeg',
                'Content-Disposition' =>
                    'inline; filename="' . basename($filename) . '"',
            ]
        );
    }

    // MP3以外は従来どおり
    return Response::make($disk->get($filePath), 200, [
        'Content-Type' => $disk->mimeType($filePath),
        'Content-Disposition' =>
            'inline; filename="' . basename($filePath) . '"',
    ]);
})->middleware('auth')
  ->where('filename', '.*')
  ->name('secure.file');
// Route::get('/secure-file/{folder}/{filename}', function ($folder, $filename) {
//     // URL デコード
//     $decodedFolder = urldecode($folder);

//     // スラッシュを区切り文字に変換（必要な場合）
//     $folderPath = str_replace('/', DIRECTORY_SEPARATOR, $decodedFolder);

//     // ファイルパスを組み立て
//     $filePath = "{$folderPath}/{$filename}";
//     // $filePath = "private/{$folderPath}/{$filename}";
// // dd($filePath);
//     if (!Storage::disk('local')->exists($filePath)) {
//         session()->flash('error_type', 'pdf_not_found');
//         abort(404); // ファイルが存在しない場合は 404 エラー
//     }

//     return Response::make(Storage::get($filePath), 200, [
//         'Content-Type' => Storage::mimeType($filePath),
//         'Content-Disposition' => 'inline; filename="' . basename($filePath) . '"'
//     ]);
// })->middleware('auth')->where('filename', '.*')->name('secure.file');

// jitsiのビデオ通話
Route::get('/meeting/video', [RoomController::class, 'video'])
->middleware(['auth', 'verified'])->name('meeting.video');

//チャット
// Route::get('/message/test', [MessageController::class, 'test']);
// Route::get('/message', [MessageController::class, 'index'])
// ->middleware(['auth', 'verified'])->name('message');
// Route::post('/messages', [MessageController::class, 'store']);
// Route::post('/message/send', [MessageController::class, 'sendMessage'])
// ->middleware(['auth', 'verified'])->name('message.send');
// Route::post('/message/send', function (Request $request) {
//     return response()->json(['message' => 'Received: ' . $request->message]);
// });

//管理者ページ
// Route::get('/admin', function() {
//     return view('admin');
// })->middleware(['auth', 'admin'])->name('admin');
Route::middleware(['auth', 'admin'])->group(function (){
    Route::get('/admin', [AdminController::class, 'index'])->name('admin.dashboard');
});
Route::get('/admin/students', [AdminController::class, 'students'])
->middleware(['auth', 'verified'])->name('admin.students');
Route::get('/admin/setStudent/{user}', [AdminController::class, 'setStudent'])
->middleware(['auth', 'verified'])->name('admin.setStudent');

/**　校舎（キャンパス） */
Route::get('campus/edit', [CampusController::class, 'edit'])
->middleware(['auth', 'verified'])->name('campus.edit');
Route::patch('campus/{campus}/update', [CampusController::class, 'update'])
->middleware(['auth', 'verified'])->name('campus.update');


/** 管理者＞ワーク演習 */
Route::get('admin/wordrecord/{user}', [AdminController::class, 'workrecord'])
->middleware(['auth', 'verified'])->name('admin.workrecord');
Route::get('admin/workrecord/create/{user}', [AdminController::class, 'create_workrecord'])
->middleware(['auth', 'verified'])->name('admin.workrecord.create');
Route::post('admin/workrecord/store/{user}', [AdminController::class, 'store_workrecord'])
->middleware(['auth', 'verified'])->name('admin.workrecord.store');
Route::get('admin/workrecord/{workrecord}/edit', [AdminController::class, 'edit_workrecord'])
->middleware(['auth', 'verified'])->name('admin.workrecord.edit');
Route::patch('admin/workrecord/{workrecord}/update', [AdminController::class, 'update_workrecord'])
->middleware(['auth', 'verified'])->name('admin.workrecord.update');


Route::get('/admin/maintain', [AdminController::class, 'maintain'])
->middleware(['auth', 'verified'])->name('admin.maintain');

/** 管理者＞問題集 */
// Route::get('/admin/workbook', [AdminController::class, 'workbook'])
// ->middleware(['auth', 'verified'])->name('admin.workbook');
// Route::get('/admin/workbook/create', [AdminController::class, 'create_workbook'])
// ->middleware(['auth', 'verified'])->name('admin.workbook.create');
// Route::post('/admin/workbook/store', [AdminController::class, 'store_workbook'])
// ->middleware(['auth', 'verified'])->name('admin.workbook.store');
// Route::get('/admin/workbook/{workbook}/edit', [AdminController::class, 'edit_workbook'])
// ->middleware(['auth', 'verified'])->name('admin.workbook.edit');
// Route::patch('workbook/{workbook}', [AdminController::class, 'update_workbook'])
// ->middleware(['auth', 'verified'])->name('admin.workbook.update');

/* 管理者＞ユーザ */
Route::get('/admin/user/create', [AdminController::class, 'create_user'])
->middleware(['auth', 'verified'])->name('admin.user.create');
Route::post('/admin/user/store', [AdminController::class, 'store_user'])
->middleware(['auth', 'verified'])->name('admin.user.store');
Route::get('/admin/user/{user}/edit', [AdminController::class, 'edit_user'])
->middleware(['auth', 'verified'])->name('admin.user.edit');
Route::patch('user/{user}', [AdminController::class, 'update_user'])
->middleware(['auth', 'verified'])->name('admin.user.update');

/* ダッシュボード */
Route::get('dashboard', [DashboardController::class, 'index'])
->middleware(['auth', 'verified'])->name('dashboard');
// Route::get('/dashboard', function () {
//     return view('dashboard');
//     dd(Auth::user()->user_id,Auth::user()->name);
// })->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/* レコード管理 */
Route::get('record', [RecordController::class, 'index'])
->middleware(['auth', 'verified'])->name('record');
Route::get('record/spreadsheet/', [RecordController::class, 'spreadsheet'])
->middleware(['auth', 'verified'])->name('record.spreadsheet');
Route::get('record/spreadsheet3/', [RecordController::class, 'spreadsheet3'])
->middleware(['auth', 'verified'])->name('record.spreadsheet3');
Route::get('record/answersheet/', [RecordController::class, 'answersheet'])
->middleware(['auth', 'verified'])->name('record.answersheet');
Route::get('record/create', [RecordController::class, 'create'])
->middleware(['auth', 'verified'])->name('record.create');
// Route::get('record/create', [RecordController::class, 'create'])
// ->middleware('admin');
Route::post('record', [RecordController::class, 'store'])
->middleware(['auth', 'verified'])->name('record.store');
// Route::get('record/show/{record}', [RecordController::class, 'show'])
// ->name('record.show');
Route::get('record/{record}/edit', [RecordController::class, 'edit'])
->middleware(['auth', 'verified'])->name('record.edit');
Route::patch('record/{record}', [RecordController::class, 'update'])
->middleware(['auth', 'verified'])->name('record.update');

/* 目標管理 */
Route::get('target', [TargetController::class, 'index'])
->middleware(['auth', 'verified'])->name('target');
// Route::get('target/show/{target}', [TargetController::class, 'show'])
// ->name('target.show');
Route::get('target/{target}/edit', [TargetController::class, 'edit'])
->middleware(['auth', 'verified'])->name('target.edit');
Route::patch('target/{target}', [TargetController::class, 'update'])
->middleware(['auth', 'verified'])->name('target.update');

/* イベント */
Route::get('event', [EventController::class, 'index'])
->middleware(['auth', 'verified'])->name('event');

/* リンク */
Route::get('link', [LinkController::class, 'index'])
->middleware(['auth', 'verified'])->name('link');

/* 景品 */
Route::get('gift', [GiftController::class, 'index'])
->middleware(['auth', 'verified'])->name('gift');
Route::get('gift/howtoget', [GiftController::class, 'howtoget'])
->middleware(['auth', 'verified'])->name('gift.howtoget');

/* 普段の目標 */
Route::get('usualtarget', [UsualtargetController::class, 'index'])
->middleware(['auth', 'verified'])->name('usualtarget');
Route::get('usualtarget/create/{user}', [UsualtargetController::class, 'create'])
->middleware(['auth', 'verified'])->name('usualtarget.create');
Route::post('usualtarget/store', [UsualtargetController::class, 'store'])
->middleware(['auth', 'verified'])->name('usualtarget.store');
Route::get('usualtarget/{usualtarget}/edit', [UsualtargetController::class, 'edit'])
->middleware(['auth', 'verified'])->name('usualtarget.edit');
Route::patch('usualtarget/{usualtarget}/update', [UsualtargetController::class, 'update'])
->middleware(['auth', 'verified'])->name('usualtarget.update');

/* クリアした単元 */
Route::get('completedunit', [CompletedUnitController::class, 'index'])
->middleware(['auth', 'verified'])->name('completedunit');
Route::get('completedunit/create', [CompletedUnitController::class, 'create'])
->middleware(['auth', 'verified'])->name('completedunit.create');
Route::post('completedunit/store', [CompletedUnitController::class, 'store'])
->middleware(['auth', 'verified'])->name('completedunit.store');
Route::get('completedunit/{completedunit}/edit', [CompletedUnitController::class, 'edit'])
->middleware(['auth', 'verified'])->name('completedunit.edit');
Route::patch('completedunit/{completedunit}/update', [CompletedUnitController::class, 'update'])
->middleware(['auth', 'verified'])->name('completedunit.update');

/* 試験 */
// Route::get('exam', [ExamController::class, 'index'])
// ->middleware(['auth', 'verified'])->name('exam');
Route::get('/exam/list', [ExamController::class, 'getAllExams'])
->middleware(['auth', 'verified'])->name('exam.list');
// Route::get('/exam/show/{exam_id}', [ExamController::class, 'show'])
// ->middleware(['auth', 'verified'])->name('exam.show');
Route::get('/exam/show/{exam_id}/{folder}', [ExamController::class, 'show'])
->middleware(['auth', 'verified'])->name('exam.show');
Route::get('/exam/create', [ExamController::class, 'create'])
->middleware(['auth', 'verified'])->name('exam.create');
Route::post('/exam', [ExamController::class, 'store'])
->middleware(['auth', 'verified'])->name('exam.store');
Route::get('/exam/{exam}/edit', [ExamController::class, 'edit'])
->middleware(['auth', 'verified'])->name('exam.edit');
Route::patch('/exam/{exam}', [ExamController::class, 'update'])
->middleware(['auth', 'verified'])->name('exam.update');

/* 試験結果 */
Route::get('examresult', [ExamresultController::class, 'index'])
->middleware(['auth', 'verified'])->name('examresult');
// Route::get('examresult/show/{exam_id}', [ExamresultController::class, 'show'])
// ->middleware(['auth', 'verified'])->name('examresult.show');
Route::get('/examresult/create', [ExamresultController::class, 'create'])
->middleware(['auth', 'verified'])->name('examresult.create');
Route::post('/examresult', [ExamresultController::class, 'store'])
->middleware(['auth', 'verified'])->name('examresult.store');
Route::get('/examresult/{examresult}/edit', [ExamresultController::class, 'edit'])
->middleware(['auth', 'verified'])->name('examresult.edit');
Route::patch('/examresult/{examresult}', [ExamresultController::class, 'update'])
->middleware(['auth', 'verified'])->name('examresult.update');


/* 問題集 */
Route::get('workbook', [WorkbookController::class, 'index'])
->middleware(['auth', 'verified'])->name('workbook');
Route::get('workbook/summary_list', [WorkbookController::class, 'summary_list'])
->middleware(['auth', 'verified'])->name('workbook.summary_list');
Route::get('/workbook/create', [WorkbookController::class, 'create'])
->middleware(['auth', 'verified'])->name('workbook.create');
Route::post('/workbook/store', [WorkbookController::class, 'store'])
->middleware(['auth', 'verified'])->name('workbook.store');
Route::get('/workbook/{workbook}/edit', [WorkbookController::class, 'edit'])
->middleware(['auth', 'verified'])->name('workbook.edit');
Route::patch('workbook/{workbook}', [WorkbookController::class, 'update'])
->middleware(['auth', 'verified'])->name('workbook.update');

Route::get('workbook/reference', [WorkbookController::class, 'reference'])
->middleware(['auth', 'verified'])->name('workbook.reference');
Route::get('workbook/grammar', [WorkbookController::class, 'grammar'])
->middleware(['auth', 'verified'])->name('workbook.grammar');
Route::get('workbook/reading', [WorkbookController::class, 'reading'])
->middleware(['auth', 'verified'])->name('workbook.reading');
Route::get('workbook/randomsetting', [WorkbookController::class, 'randomsetting'])
->middleware(['auth', 'verified'])->name('workbook.randomsetting');
Route::get('workbook/unitbasedlist', [WorkbookController::class, 'unitbasedlist'])
->middleware(['auth', 'verified'])->name('workbook.unitbasedlist');
/*************** 単元別学習　ここから *************************/
//小学生国語
Route::get('workbook/kanjiP1', [WorkbookController::class, 'kanjiP1'])
->middleware(['auth', 'verified'])->name('workbook.kanjiP1');
Route::get('workbook/kanjiP2', [WorkbookController::class, 'kanjiP2'])
->middleware(['auth', 'verified'])->name('workbook.unit.kanjiP2');
Route::get('workbook/kanjiP3', [WorkbookController::class, 'kanjiP3'])
->middleware(['auth', 'verified'])->name('workbook.unit.kanjiP3');
Route::get('workbook/kanjiP4', [WorkbookController::class, 'kanjiP4'])
->middleware(['auth', 'verified'])->name('workbook.unit.kanjiP4');
//算数
Route::get('workbook/make_ten', [WorkbookController::class, 'make_ten'])
->middleware(['auth', 'verified'])->name('workbook.make_ten');
Route::get('workbook/sub_P1', [WorkbookController::class, 'sub_P1'])
->middleware(['auth', 'verified'])->name('workbook.sub_P1');
Route::get('workbook/make_hundred', [WorkbookController::class, 'make_hundred'])
->middleware(['auth', 'verified'])->name('workbook.make_hundred');
Route::get('workbook/add_sub_per10', [WorkbookController::class, 'add_sub_per10'])
->middleware(['auth', 'verified'])->name('workbook.add_sub_per10');
Route::get('workbook/mul5_10', [WorkbookController::class, 'mul5_10'])
->middleware(['auth', 'verified'])->name('workbook.mul5_10');
Route::get('workbook/cm_to_mm', [WorkbookController::class, 'cm_to_mm'])
->middleware(['auth', 'verified'])->name('workbook.cm_to_mm');
Route::get('workbook/multiplication_table', [WorkbookController::class, 'multiplication_table'])
->middleware(['auth', 'verified'])->name('workbook.multiplication_table');
Route::get('workbook/day_to_hour', [WorkbookController::class, 'day_to_hour'])
->middleware(['auth', 'verified'])->name('workbook.day_to_hour');
Route::get('workbook/mul100', [WorkbookController::class, 'mul100'])
->middleware(['auth', 'verified'])->name('workbook.unit.mul100');
Route::get('workbook/mixed_number', [WorkbookController::class, 'mixed_number'])
->middleware(['auth', 'verified'])->name('workbook.mixed_number');
Route::get('workbook/common_multiple', [WorkbookController::class, 'common_multiple'])
->middleware(['auth', 'verified'])->name('workbook.common_multiple');
Route::get('workbook/math_unit_conversion', [WorkbookController::class, 'math_unit_conversion'])
->middleware(['auth', 'verified'])->name('workbook.math_unit_conversion');
Route::get('workbook/ratio1', [WorkbookController::class, 'ratio1'])
->middleware(['auth', 'verified'])->name('workbook.unit.ratio1');
Route::get('workbook/ratio2', [WorkbookController::class, 'ratio2'])
->middleware(['auth', 'verified'])->name('workbook.ratio2');
Route::get('workbook/reduction_of_fraction', [WorkbookController::class, 'reduction_of_fraction'])
->middleware(['auth', 'verified'])->name('workbook.reduction_of_fraction');
Route::get('workbook/fraction_add_sub', [WorkbookController::class, 'fraction_add_sub'])
->middleware(['auth', 'verified'])->name('workbook.fraction_add_sub');
Route::get('workbook/select_eq_decimal', [WorkbookController::class, 'select_eq_decimal'])
->middleware(['auth', 'verified'])->name('workbook.select_eq_decimal');
Route::get('workbook/mul314plus', [WorkbookController::class, 'mul314plus'])
->middleware(['auth', 'verified'])->name('workbook.mul314plus');
Route::get('workbook/velocity', [WorkbookController::class, 'velocity'])
->middleware(['auth', 'verified'])->name('workbook.velocity');
Route::get('workbook/fraction_multiple', [WorkbookController::class, 'fraction_multiple'])
->middleware(['auth', 'verified'])->name('workbook.fraction_multiple');
Route::get('workbook/fraction_muldiv', [WorkbookController::class, 'fraction_muldiv'])
->middleware(['auth', 'verified'])->name('workbook.unit.fraction_muldiv');
//数学
Route::get('workbook/positive_negative', [WorkbookController::class, 'positive_negative'])
->middleware(['auth', 'verified'])->name('workbook.positive_negative');
Route::get('workbook/distributive_law1', [WorkbookController::class, 'distributive_law1'])
->middleware(['auth', 'verified'])->name('workbook.unit.distributive_law1');
Route::get('workbook/distributive_law2', [WorkbookController::class, 'distributive_law2'])
->middleware(['auth', 'verified'])->name('workbook.unit.distributive_law2');
Route::get('workbook/fractional_expression', [WorkbookController::class, 'fractional_expression'])
->middleware(['auth', 'verified'])->name('workbook.unit.fractional_expression');
Route::get('workbook/manipulation_equation', [WorkbookController::class, 'manipulation_equation'])
->middleware(['auth', 'verified'])->name('workbook.manipulation_equation');
Route::get('workbook/linear_equation1', [WorkbookController::class, 'linear_equation1'])
->middleware(['auth', 'verified'])->name('workbook.unit.linear_equation1');
Route::get('workbook/linear_equation2', [WorkbookController::class, 'linear_equation2'])
->middleware(['auth', 'verified'])->name('workbook.unit.linear_equation2');
Route::get('workbook/linear_equation3', [WorkbookController::class, 'linear_equation3'])
->middleware(['auth', 'verified'])->name('workbook.unit.linear_equation3');
Route::get('workbook/linear_equation4', [WorkbookController::class, 'linear_equation4'])
->middleware(['auth', 'verified'])->name('workbook.unit.linear_equation4');
Route::get('workbook/linear_equation_summary', [WorkbookController::class, 'linear_equation_summary'])
->middleware(['auth', 'verified'])->name('workbook.linear_equation_summary');
Route::get('workbook/algebraic_expression', [WorkbookController::class, 'algebraic_expression'])
->middleware(['auth', 'verified'])->name('workbook.algebraic_expression');
Route::get('workbook/setup_equation', [WorkbookController::class, 'setup_equation'])
->middleware(['auth', 'verified'])->name('workbook.setup_equation');
Route::get('workbook/reading_coordinates', [WorkbookController::class, 'reading_coordinates'])
->middleware(['auth', 'verified'])->name('workbook.reading_coordinates');
Route::get('workbook/plot_proportional_function', [WorkbookController::class, 'plot_proportional_function'])
->middleware(['auth', 'verified'])->name('workbook.plot_proportional_function');
Route::get('workbook/read_proportional_function', [WorkbookController::class, 'read_proportional_function'])
->middleware(['auth', 'verified'])->name('workbook.read_proportional_function');
Route::get('workbook/table_proportional_function', [WorkbookController::class, 'table_proportional_function'])
->middleware(['auth', 'verified'])->name('workbook.table_proportional_function');
Route::get('workbook/domain_proportional_function', [WorkbookController::class, 'domain_proportional_function'])
->middleware(['auth', 'verified'])->name('workbook.domain_proportional_function');
Route::get('workbook/read_inverse_proportion_function', [WorkbookController::class, 'read_inverse_proportion_function'])
->middleware(['auth', 'verified'])->name('workbook.read_inverse_proportion_function');
// Route::get('workbook/plot_proportional_function', [WorkbookController::class, 'plot_proportional_function'])
// ->middleware(['auth', 'verified'])->name('workbook.unit.plot_proportional_function');
// Route::get('workbook/plane_figure', [WorkbookController::class, 'plane_figure'])
// ->middleware(['auth', 'verified'])->name('workbook.unit.plane_figure');
// Route::get('workbook/spacial_figure', [WorkbookController::class, 'spacial_figure'])
// ->middleware(['auth', 'verified'])->name('workbook.unit.spacial_figure');
Route::get('workbook/formulas_basic_shapes', [WorkbookController::class, 'formulas_basic_shapes'])
->middleware(['auth', 'verified'])->name('workbook.formulas_basic_shapes');
Route::get('workbook/fan_figure', [WorkbookController::class, 'fan_figure'])
->middleware(['auth', 'verified'])->name('workbook.fan_figure');
Route::get('workbook/corn_surface', [WorkbookController::class, 'corn_surface'])
->middleware(['auth', 'verified'])->name('workbook.corn_surface');
Route::get('workbook/angle_calc_div', [WorkbookController::class, 'angle_calc_div'])
->middleware(['auth', 'verified'])->name('workbook.angle_calc_div');
Route::get('workbook/part_volume', [WorkbookController::class, 'part_volume'])
->middleware(['auth', 'verified'])->name('workbook.part_volume');
Route::get('workbook/spacial_figure_summary', [WorkbookController::class, 'spacial_figure_summary'])
->middleware(['auth', 'verified'])->name('workbook.spacial_figure_summary');
Route::get('workbook/data_analysisJ1', [WorkbookController::class, 'data_analysisJ1'])
->middleware(['auth', 'verified'])->name('workbook.data_analysisJ1');
Route::get('workbook/coordinates_triangle', [WorkbookController::class, 'coordinates_triangle'])
->middleware(['auth', 'verified'])->name('workbook.coordinates_triangle');
// 数学（中2）
Route::get('workbook/add_sub_polynomials', [WorkbookController::class, 'add_sub_polynomials'])
->middleware(['auth', 'verified'])->name('workbook.add_sub_polynomials');
Route::get('workbook/mul_div_monomials', [WorkbookController::class, 'mul_div_monomials'])
->middleware(['auth', 'verified'])->name('workbook.mul_div_monomials');
Route::get('workbook/regularity', [WorkbookController::class, 'regularity'])
->middleware(['auth', 'verified'])->name('workbook.regularity');
Route::get('workbook/regularity_figure', [WorkbookController::class, 'regularity_figure'])
->middleware(['auth', 'verified'])->name('workbook.regularity_figure');
Route::get('workbook/simultaneous_equation', [WorkbookController::class, 'simultaneous_equation'])
->middleware(['auth', 'verified'])->name('workbook.simultaneous_equation');
Route::get('workbook/simultaneous_equation2', [WorkbookController::class, 'simultaneous_equation2'])
->middleware(['auth', 'verified'])->name('workbook.simultaneous_equation2');
Route::get('workbook/plot_linear_function', [WorkbookController::class, 'plot_linear_function'])
->middleware(['auth', 'verified'])->name('workbook.plot_linear_function');
Route::get('workbook/read_linear_function', [WorkbookController::class, 'read_linear_function'])
->middleware(['auth', 'verified'])->name('workbook.read_linear_function');
Route::get('workbook/domain_linear_function', [WorkbookController::class, 'domain_linear_function'])
->middleware(['auth', 'verified'])->name('workbook.domain_linear_function');
Route::get('workbook/table_linear_function', [WorkbookController::class, 'table_linear_function'])
->middleware(['auth', 'verified'])->name('workbook.table_linear_function');
// Route::get('workbook/plot_linear_function', [WorkbookController::class, 'plot_linear_function'])
// ->middleware(['auth', 'verified'])->name('workbook.unit.plot_linear_function');
Route::get('workbook/plot_linear_function2', [WorkbookController::class, 'plot_linear_function2'])
->middleware(['auth', 'verified'])->name('workbook.unit.plot_linear_function2');
Route::get('workbook/linear_function3', [WorkbookController::class, 'linear_function3'])
->middleware(['auth', 'verified'])->name('workbook.unit.linear_function3');
Route::get('workbook/find_angle', [WorkbookController::class, 'find_angle'])
->middleware(['auth', 'verified'])->name('workbook.find_angle');
Route::get('workbook/regular_polygon', [WorkbookController::class, 'regular_polygon'])
->middleware(['auth', 'verified'])->name('workbook.unit.regular_polygon');
// Route::get('workbook/proof_congruence1', [WorkbookController::class, 'proof_congruence1'])
// ->middleware(['auth', 'verified'])->name('workbook.proof_congruence1');
Route::get('workbook/proof_of_congruence', [WorkbookController::class, 'proof_of_congruence'])
->middleware(['auth', 'verified'])->name('workbook.proof_of_congruence');
Route::get('workbook/area_ratio_J2', [WorkbookController::class, 'area_ratio_J2'])
->middleware(['auth', 'verified'])->name('workbook.area_ratio_J2');
Route::get('workbook/num_of_cases', [WorkbookController::class, 'num_of_cases'])
->middleware(['auth', 'verified'])->name('workbook.num_of_cases');
Route::get('workbook/probability_J2', [WorkbookController::class, 'probability_J2'])
->middleware(['auth', 'verified'])->name('workbook.probability_J2');
Route::get('workbook/data_analysisJ2', [WorkbookController::class, 'data_analysisJ2'])
->middleware(['auth', 'verified'])->name('workbook.data_analysisJ2');
Route::get('workbook/box_plot', [WorkbookController::class, 'box_plot'])
->middleware(['auth', 'verified'])->name('workbook.box_plot');
Route::get('workbook/moving_p', [WorkbookController::class, 'moving_p'])
->middleware(['auth', 'verified'])->name('workbook.moving_p');
// 数学（中3）
Route::get('workbook/expansion', [WorkbookController::class, 'expansion'])
->middleware(['auth', 'verified'])->name('workbook.expansion');
Route::get('workbook/factorization', [WorkbookController::class, 'factorization'])
->middleware(['auth', 'verified'])->name('workbook.factorization');
Route::get('workbook/sqrt_calc', [WorkbookController::class, 'sqrt_calc'])
->middleware(['auth', 'verified'])->name('workbook.sqrt_calc');
Route::get('workbook/value_of_expression', [WorkbookController::class, 'value_of_expression'])
->middleware(['auth', 'verified'])->name('workbook.value_of_expression');
Route::get('workbook/sqrt_natural', [WorkbookController::class, 'sqrt_natural'])
->middleware(['auth', 'verified'])->name('workbook.sqrt_natural');
Route::get('workbook/expansion', [WorkbookController::class, 'expansion'])
->middleware(['auth', 'verified'])->name('workbook.expansion');
Route::get('workbook/quadratic_equation', [WorkbookController::class, 'quadratic_equation'])
->middleware(['auth', 'verified'])->name('workbook.quadratic_equation');
Route::get('workbook/plot_quadratic_function', [WorkbookController::class, 'plot_quadratic_function'])
->middleware(['auth', 'verified'])->name('workbook.plot_quadratic_function');
Route::get('workbook/read_quadratic_function', [WorkbookController::class, 'read_quadratic_function'])
->middleware(['auth', 'verified'])->name('workbook.read_quadratic_function');
Route::get('workbook/domain_quadratic_function', [WorkbookController::class, 'domain_quadratic_function'])
->middleware(['auth', 'verified'])->name('workbook.domain_quadratic_function');
Route::get('workbook/coordinate_on_graph', [WorkbookController::class, 'coordinate_on_graph'])
->middleware(['auth', 'verified'])->name('workbook.coordinate_on_graph');
Route::get('workbook/quadratic_function_application01', [WorkbookController::class, 'quadratic_function_application01'])
->middleware(['auth', 'verified'])->name('workbook.quadratic_function_application01');
Route::get('workbook/invpro_and_linear_function', [WorkbookController::class, 'invpro_and_linear_function'])
->middleware(['auth', 'verified'])->name('workbook.invpro_and_linear_function');
Route::get('workbook/similarity', [WorkbookController::class, 'similarity'])
->middleware(['auth', 'verified'])->name('workbook.similarity');
Route::get('workbook/circle_angle', [WorkbookController::class, 'circle_angle'])
->middleware(['auth', 'verified'])->name('workbook.circle_angle');
// 入試対策
Route::get('workbook/math_entrance_exam_1', [WorkbookController::class, 'math_entrance_exam_1'])
->middleware(['auth', 'verified'])->name('workbook.math_entrance_exam_1');
Route::get('workbook/math_entrance_exam_2', [WorkbookController::class, 'math_entrance_exam_2'])
->middleware(['auth', 'verified'])->name('workbook.math_entrance_exam_2');
Route::get('workbook/math_entrance_exam_3', [WorkbookController::class, 'math_entrance_exam_3'])
->middleware(['auth', 'verified'])->name('workbook.math_entrance_exam_3');
Route::get('workbook/math_entrance_exam_4', [WorkbookController::class, 'math_entrance_exam_4'])
->middleware(['auth', 'verified'])->name('workbook.math_entrance_exam_4');
// 英語
Route::get('workbook/be_verb', [WorkbookController::class, 'be_verb'])
->middleware(['auth', 'verified'])->name('workbook.be_verb');
Route::get('workbook/general_verb', [WorkbookController::class, 'general_verb'])
->middleware(['auth', 'verified'])->name('workbook.general_verb');
Route::get('workbook/interrogative', [WorkbookController::class, 'interrogative'])
->middleware(['auth', 'verified'])->name('workbook.interrogative');
Route::get('workbook/personal_pronoun', [WorkbookController::class, 'personal_pronoun'])
->middleware(['auth', 'verified'])->name('workbook.personal_pronoun');
Route::get('workbook/past_verb', [WorkbookController::class, 'past_verb'])
->middleware(['auth', 'verified'])->name('workbook.past_verb');
Route::get('workbook/progressive_tense', [WorkbookController::class, 'progressive_tense'])
->middleware(['auth', 'verified'])->name('workbook.progressive_tense');
Route::get('workbook/eng_summaryJ1', [WorkbookController::class, 'eng_summaryJ1'])
->middleware(['auth', 'verified'])->name('workbook.eng_summaryJ1');
Route::get('workbook/eng_reading_J1_1', [WorkbookController::class, 'eng_reading_J1_1'])
->middleware(['auth', 'verified'])->name('workbook.eng_reading_J1_1');

Route::get('workbook/eng_irregular_verb', [WorkbookController::class, 'eng_irregular_verb'])
->middleware(['auth', 'verified'])->name('workbook.eng_irregular_verb');
Route::get('workbook/conjection', [WorkbookController::class, 'conjection'])
->middleware(['auth', 'verified'])->name('workbook.conjection');
Route::get('workbook/infinitive', [WorkbookController::class, 'infinitive'])
->middleware(['auth', 'verified'])->name('workbook.infinitive');
Route::get('workbook/gerund', [WorkbookController::class, 'gerund'])
->middleware(['auth', 'verified'])->name('workbook.gerund');
Route::get('workbook/auxiliary_verb', [WorkbookController::class, 'auxiliary_verb'])
->middleware(['auth', 'verified'])->name('workbook.auxiliary_verb');
Route::get('workbook/comparative', [WorkbookController::class, 'comparative'])
->middleware(['auth', 'verified'])->name('workbook.comparative');
Route::get('workbook/passive_voice', [WorkbookController::class, 'passive_voice'])
->middleware(['auth', 'verified'])->name('workbook.passive_voice');
Route::get('workbook/eng_summaryJ2', [WorkbookController::class, 'eng_summaryJ2'])
->middleware(['auth', 'verified'])->name('workbook.eng_summaryJ2');
Route::get('workbook/eng_reading_J2_1', [WorkbookController::class, 'eng_reading_J2_1'])
->middleware(['auth', 'verified'])->name('workbook.eng_reading_J2_1');
Route::get('workbook/eng_reading_J2_2', [WorkbookController::class, 'eng_reading_J2_2'])
->middleware(['auth', 'verified'])->name('workbook.eng_reading_J2_2');

Route::get('workbook/present_perfect', [WorkbookController::class, 'present_perfect'])
->middleware(['auth', 'verified'])->name('workbook.present_perfect');
Route::get('workbook/svo_infinitive', [WorkbookController::class, 'svo_infinitive'])
->middleware(['auth', 'verified'])->name('workbook.svo_infinitive');
Route::get('workbook/postfix_modification', [WorkbookController::class, 'postfix_modification'])
->middleware(['auth', 'verified'])->name('workbook.postfix_modification');
Route::get('workbook/eng_adjective_usage', [WorkbookController::class, 'eng_adjective_usage'])
->middleware(['auth', 'verified'])->name('workbook.eng_adjective_usage');
Route::get('workbook/eng_find_noun', [WorkbookController::class, 'eng_find_noun'])
->middleware(['auth', 'verified'])->name('workbook.eng_find_noun');

Route::get('workbook/e_word_verb1', [WorkbookController::class, 'e_word_verb1'])
->middleware(['auth', 'verified'])->name('workbook.unit.e_word_verb1');
/*
Route::get('workbook/be_verb1', [WorkbookController::class, 'be_verb1'])
->middleware(['auth', 'verified'])->name('workbook.unit.be_verb1');
Route::get('workbook/be_verb2', [WorkbookController::class, 'be_verb2'])
->middleware(['auth', 'verified'])->name('workbook.unit.be_verb2');
Route::get('workbook/be_verb3', [WorkbookController::class, 'be_verb3'])
->middleware(['auth', 'verified'])->name('workbook.unit.be_verb3');
Route::get('workbook/general_verb1', [WorkbookController::class, 'general_verb1'])
->middleware(['auth', 'verified'])->name('workbook.unit.general_verb1');
Route::get('workbook/general_verb2', [WorkbookController::class, 'general_verb2'])
->middleware(['auth', 'verified'])->name('workbook.unit.general_verb2');
Route::get('workbook/general_verb3', [WorkbookController::class, 'general_verb3'])
->middleware(['auth', 'verified'])->name('workbook.unit.general_verb3');
Route::get('workbook/general_verb4', [WorkbookController::class, 'general_verb4'])
->middleware(['auth', 'verified'])->name('workbook.unit.general_verb4');
*/
Route::get('workbook/preposition', [WorkbookController::class, 'preposition'])
->middleware(['auth', 'verified'])->name('workbook.unit.preposition');
Route::get('workbook/sentence_structure1', [WorkbookController::class, 'sentence_structure1'])
->middleware(['auth', 'verified'])->name('workbook.sentence_structure1');
// 理科
Route::get('workbook/plant_classification', [WorkbookController::class, 'plant_classification'])
->middleware(['auth', 'verified'])->name('workbook.plant_classification');
Route::get('workbook/density', [WorkbookController::class, 'density'])
->middleware(['auth', 'verified'])->name('workbook.unit.density');
Route::get('workbook/sci_mass_percent_concentration', [WorkbookController::class, 'sci_mass_percent_concentration'])
->middleware(['auth', 'verified'])->name('workbook.sci_mass_percent_concentration');
Route::get('workbook/solubility', [WorkbookController::class, 'solubility'])
->middleware(['auth', 'verified'])->name('workbook.solubility');
Route::get('workbook/sci_earth', [WorkbookController::class, 'sci_earth'])
->middleware(['auth', 'verified'])->name('workbook.sci_earth');
Route::get('workbook/sci_rocks', [WorkbookController::class, 'sci_rocks'])
->middleware(['auth', 'verified'])->name('workbook.sci_rocks');
Route::get('workbook/sci_fossils', [WorkbookController::class, 'sci_fossils'])
->middleware(['auth', 'verified'])->name('workbook.sci_fossils');
Route::get('workbook/sci_strata', [WorkbookController::class, 'sci_strata'])
->middleware(['auth', 'verified'])->name('workbook.sci_strata');
Route::get('workbook/image_formed_lens', [WorkbookController::class, 'image_formed_lens'])
->middleware(['auth', 'verified'])->name('workbook.image_formed_lens');
Route::get('workbook/sci_unit_dimension', [WorkbookController::class, 'sci_unit_dimension'])
->middleware(['auth', 'verified'])->name('workbook.sci_unit_dimension');
Route::get('workbook/chemical_reaction_equation', [WorkbookController::class, 'chemical_reaction_equation'])
->middleware(['auth', 'verified'])->name('workbook.chemical_reaction_equation');
Route::get('workbook/mass_change', [WorkbookController::class, 'mass_change'])
->middleware(['auth', 'verified'])->name('workbook.mass_change');
Route::get('workbook/mass_change_NAHCO3', [WorkbookController::class, 'mass_change_NAHCO3'])
->middleware(['auth', 'verified'])->name('workbook.mass_change_NAHCO3');
Route::get('workbook/animal_function', [WorkbookController::class, 'animal_function'])
->middleware(['auth', 'verified'])->name('workbook.animal_function');
Route::get('workbook/humidity', [WorkbookController::class, 'humidity'])
->middleware(['auth', 'verified'])->name('workbook.humidity');
Route::get('workbook/electric_circuit', [WorkbookController::class, 'electric_circuit'])
->middleware(['auth', 'verified'])->name('workbook.electric_circuit');
Route::get('workbook/heat_to_water', [WorkbookController::class, 'heat_to_water'])
->middleware(['auth', 'verified'])->name('workbook.heat_to_water');
Route::get('workbook/sci_proportional_quantity', [WorkbookController::class, 'sci_proportional_quantity'])
->middleware(['auth', 'verified'])->name('workbook.sci_proportional_quantity');
Route::get('workbook/heredity', [WorkbookController::class, 'heredity'])
->middleware(['auth', 'verified'])->name('workbook.heredity');
Route::get('workbook/reagent', [WorkbookController::class, 'reagent'])
->middleware(['auth', 'verified'])->name('workbook.reagent');
Route::get('workbook/work_energy', [WorkbookController::class, 'work_energy'])
->middleware(['auth', 'verified'])->name('workbook.work_energy');
Route::get('workbook/buoyancy', [WorkbookController::class, 'buoyancy'])
->middleware(['auth', 'verified'])->name('workbook.buoyancy');
Route::get('workbook/science_terms_all', [WorkbookController::class, 'science_terms_all'])
->middleware(['auth', 'verified'])->name('workbook.science_terms_all');
// 社会
Route::get('workbook/map_scale', [WorkbookController::class, 'map_scale'])
->middleware(['auth', 'verified'])->name('workbook.map_scale');
Route::get('workbook/time_difference', [WorkbookController::class, 'time_difference'])
->middleware(['auth', 'verified'])->name('workbook.time_difference');
// Route::get('workbook/soc_kyushu', [WorkbookController::class, 'soc_kyushu'])
// ->middleware(['auth', 'verified'])->name('workbook.soc_kyushu');
// Route::get('workbook/soc_shikoku', [WorkbookController::class, 'soc_shikoku'])
// ->middleware(['auth', 'verified'])->name('workbook.soc_shikoku');
// Route::get('workbook/soc_kinki', [WorkbookController::class, 'soc_kinki'])
// ->middleware(['auth', 'verified'])->name('workbook.soc_kinki');
// Route::get('workbook/soc_kodai', [WorkbookController::class, 'soc_kodai'])
// ->middleware(['auth', 'verified'])->name('workbook.soc_kodai');
// Route::get('workbook/soc_asuka_nara', [WorkbookController::class, 'soc_asuka_nara'])
// ->middleware(['auth', 'verified'])->name('workbook.soc_asuka_nara');
Route::get('workbook/soc_modern_economy', [WorkbookController::class, 'soc_modern_economy'])
->middleware(['auth', 'verified'])->name('workbook.soc_modern_economy');
// Route::get('workbook/soc_meiji', [WorkbookController::class, 'soc_meiji'])
// ->middleware(['auth', 'verified'])->name('workbook.soc_meiji');
// Route::get('workbook/soc_meiji2', [WorkbookController::class, 'soc_meiji2'])
// ->middleware(['auth', 'verified'])->name('workbook.soc_meiji2');
Route::get('workbook/DHondt_method', [WorkbookController::class, 'DHondt_method'])
->middleware(['auth', 'verified'])->name('workbook.DHondt_method');
// 国語
Route::get('workbook/jp_yougen', [WorkbookController::class, 'jp_yougen'])
->middleware(['auth', 'verified'])->name('workbook.jp_yougen');

/******** 高校生 **************/
// 数学
Route::get('workbook/trigonometric_ratio', [WorkbookController::class, 'trigonometric_ratio'])
->middleware(['auth', 'verified'])->name('workbook.trigonometric_ratio');
Route::get('workbook/trigonometric_ratio_relation', [WorkbookController::class, 'trigonometric_ratio_relation'])
->middleware(['auth', 'verified'])->name('workbook.trigonometric_ratio_relation');
Route::get('workbook/h_math_triangle_centers', [WorkbookController::class, 'h_math_triangle_centers'])
->middleware(['auth', 'verified'])->name('workbook.h_math_triangle_centers');
Route::get('workbook/h_math_menelaus_ceva', [WorkbookController::class, 'h_math_menelaus_ceva'])
->middleware(['auth', 'verified'])->name('workbook.h_math_menelaus_ceva');
Route::get('workbook/h_math_covariance', [WorkbookController::class, 'h_math_covariance'])
->middleware(['auth', 'verified'])->name('workbook.h_math_covariance');
Route::get('workbook/h_math_log', [WorkbookController::class, 'h_math_log'])
->middleware(['auth', 'verified'])->name('workbook.h_math_log');
Route::get('workbook/h_math_log_plot', [WorkbookController::class, 'h_math_log_plot'])
->middleware(['auth', 'verified'])->name('workbook.h_math_log_plot');
Route::get('workbook/h_math_number_sequence', [WorkbookController::class, 'h_math_number_sequence'])
->middleware(['auth', 'verified'])->name('workbook.h_math_number_sequence');
// 化学
Route::get('workbook/h_sci_significant_figures', [WorkbookController::class, 'h_sci_significant_figures'])
->middleware(['auth', 'verified'])->name('workbook.h_sci_significant_figures');
Route::get('workbook/h_sci_mol', [WorkbookController::class, 'h_sci_mol'])
->middleware(['auth', 'verified'])->name('workbook.h_sci_mol');
Route::get('workbook/h_sci_buffer_solution', [WorkbookController::class, 'h_sci_buffer_solution'])
->middleware(['auth', 'verified'])->name('workbook.h_sci_buffer_solution');
// 英語
Route::get('workbook/h_eng_relative', [WorkbookController::class, 'h_eng_relative'])
->middleware(['auth', 'verified'])->name('workbook.h_eng_relative');

/******** javaScript **************/
// 小学生
Route::get('workbook/js_long_multiplication', [WorkbookController::class, 'js_long_multiplication'])
->middleware(['auth', 'verified'])->name('workbook.js_long_multiplication');
Route::get('workbook/js_fraction_division', [WorkbookController::class, 'js_fraction_division'])
->middleware(['auth', 'verified'])->name('workbook.js_fraction_division');
// 高校生
Route::get('workbook/js_euclidean_algorithm', [WorkbookController::class, 'js_euclidean_algorithm'])
->middleware(['auth', 'verified'])->name('workbook.js_euclidean_algorithm');
Route::get('workbook/js_log_graph', [WorkbookController::class, 'js_log_graph'])
->middleware(['auth', 'verified'])->name('workbook.js_log_graph');
Route::get('workbook/js_n_ary_numeral', [WorkbookController::class, 'js_n_ary_numeral'])
->middleware(['auth', 'verified'])->name('workbook.js_n_ary_numeral');
Route::get('workbook/js_plane_map_projection', [WorkbookController::class, 'js_plane_map_projection'])
->middleware(['auth', 'verified'])->name('workbook.js_plane_map_projection');
Route::get('workbook/js_series_sums_vs_integrals', [WorkbookController::class, 'js_series_sums_vs_integrals'])
->middleware(['auth', 'verified'])->name('workbook.js_series_sums_vs_integrals');
Route::get('workbook/js_superposition_sine_waves', [WorkbookController::class, 'js_superposition_sine_waves'])
->middleware(['auth', 'verified'])->name('workbook.js_superposition_sine_waves');
Route::get('workbook/js_make_harmony', [WorkbookController::class, 'js_make_harmony'])
->middleware(['auth', 'verified'])->name('workbook.js_make_harmony');
Route::get('workbook/js_sin_cos_integral', [WorkbookController::class, 'js_sin_cos_integral'])
->middleware(['auth', 'verified'])->name('workbook.js_sin_cos_integral');
// 大学
Route::get('workbook/js_sin_cos_orthogonality', [WorkbookController::class, 'js_sin_cos_orthogonality'])
->middleware(['auth', 'verified'])->name('workbook.js_sin_cos_orthogonality');
Route::get('workbook/js_joukowski', [WorkbookController::class, 'js_joukowski'])
->middleware(['auth', 'verified'])->name('workbook.js_joukowski');
Route::get('workbook/js_matrix_notation', [WorkbookController::class, 'js_matrix_notation'])
->middleware(['auth', 'verified'])->name('workbook.js_matrix_notation');
Route::get('workbook/js_standard_map', [WorkbookController::class, 'js_standard_map'])
->middleware(['auth', 'verified'])->name('workbook.js_standard_map');
Route::get('workbook/js_taylor_series', [WorkbookController::class, 'js_taylor_series'])
->middleware(['auth', 'verified'])->name('workbook.js_taylor_series');
Route::get('workbook/js_weibull_distribution', [WorkbookController::class, 'js_weibull_distribution'])
->middleware(['auth', 'verified'])->name('workbook.js_weibull_distribution');
Route::get('workbook/js_markov_process', [WorkbookController::class, 'js_markov_process'])
->middleware(['auth', 'verified'])->name('workbook.js_markov_process');

/*************** 単元別学習　ここまで *************************/



/* ワーク演習 */
Route::get('workrecord', [WorkrecordController::class, 'index'])
->middleware(['auth', 'verified'])->name('workrecord');
Route::get('workrecord/create', [WorkrecordController::class, 'create'])
->middleware(['auth', 'verified'])->name('workrecord.create');
Route::post('workrecord/store', [WorkrecordController::class, 'store'])
->middleware(['auth', 'verified'])->name('workrecord.store');
Route::get('workrecord/{workrecord}/edit', [WorkrecordController::class, 'edit'])
->middleware(['auth', 'verified'])->name('workrecord.edit');
Route::patch('workrecord/{workrecord}', [WorkrecordController::class, 'update'])
->middleware(['auth', 'verified'])->name('workrecord.update');

/* 志望校 */
Route::get('top_choice', [TopChoiceController::class, 'index'])
->middleware(['auth', 'verified'])->name('top_choice');
Route::get('/top_choice/create', [TopChoiceController::class, 'create'])
->middleware(['auth', 'verified'])->name('top_choice.create');
Route::post('/top_choice', [TopChoiceController::class, 'store'])
->middleware(['auth', 'verified'])->name('top_choice.store');
Route::get('/top_choice/{top_choice}/edit', [TopChoiceController::class, 'edit'])
->middleware(['auth', 'verified'])->name('top_choice.edit');
Route::patch('/top_choice/{top_choice}', [TopChoiceController::class, 'update'])
->middleware(['auth', 'verified'])->name('top_choice.update');

/* 検定試験 */
Route::get('kentei', [KenteiController::class, 'index'])
->middleware(['auth', 'verified'])->name('kentei');
Route::get('/kentei/create', [KenteiController::class, 'create'])
->middleware(['auth', 'verified'])->name('kentei.create');
Route::post('/kentei', [KenteiController::class, 'store'])
->middleware(['auth', 'verified'])->name('kentei.store');
Route::get('/kentei/{kentei}/edit', [KenteiController::class, 'edit'])
->middleware(['auth', 'verified'])->name('kentei.edit');
Route::patch('/kentei/{kentei}', [KenteiController::class, 'update'])
->middleware(['auth', 'verified'])->name('kentei.update');

/* 格言 */
Route::get('kakugen/{kakugen}/show', [KakugenController::class, 'show'])
->middleware(['auth', 'verified'])->name('kakugen.show');
Route::get('kakugen/reshow', [KakugenController::class, 'reshow'])
->middleware(['auth', 'verified'])->name('kakugen.reshow');
Route::get('/kakugen/create', [KakugenController::class, 'create'])
->middleware(['auth', 'verified'])->name('kakugen.create');
Route::post('/kakugen', [KakugenController::class, 'store'])
->middleware(['auth', 'verified'])->name('kakugen.store');
Route::get('/kakugen/{kakugen}/edit', [KakugenController::class, 'edit'])
->middleware(['auth', 'verified'])->name('kakugen.edit');
Route::patch('/kakugen/{kakugen}', [KakugenController::class, 'update'])
->middleware(['auth', 'verified'])->name('kakugen.update');

/* 振替 */
Route::get('transfer', [TransferController::class, 'index'])
->middleware(['auth', 'verified'])->name('transfer');
Route::get('/transfer/create', [TransferController::class, 'create'])
->middleware(['auth', 'verified'])->name('transfer.create');
Route::post('/transfer', [TransferController::class, 'store'])
->middleware(['auth', 'verified'])->name('transfer.store');
Route::get('/transfer/{transfer}/edit', [TransferController::class, 'edit'])
->middleware(['auth', 'verified'])->name('transfer.edit');
Route::patch('/transfer/{transfer}', [TransferController::class, 'update'])
->middleware(['auth', 'verified'])->name('transfer.update');

/* コイン */
Route::get('coin', [CoinController::class, 'index'])
->middleware(['auth', 'verified'])->name('coin');
Route::get('/coin/create', [CoinController::class, 'create'])
->middleware(['auth', 'verified'])->name('coin.create');
Route::post('/coin', [CoinController::class, 'store'])
->middleware(['auth', 'verified'])->name('coin.store');
Route::get('/coin/{coin}/edit', [CoinController::class, 'edit'])
->middleware(['auth', 'verified'])->name('coin.edit');
Route::patch('/coin/{coin}', [CoinController::class, 'update'])
->middleware(['auth', 'verified'])->name('coin.update');

/* お知らせ */
Route::get('information', [InformationController::class, 'index'])
->middleware(['auth', 'verified'])->name('information');
Route::get('/information/create', [InformationController::class, 'create'])
->middleware(['auth', 'verified'])->name('information.create');
Route::post('/information', [InformationController::class, 'store'])
->middleware(['auth', 'verified'])->name('information.store');
Route::get('/information/{information}/edit', [InformationController::class, 'edit'])
->middleware(['auth', 'verified'])->name('information.edit');
Route::patch('/information/{information}', [InformationController::class, 'update'])
->middleware(['auth', 'verified'])->name('information.update');

/* AI-Showin */
Route::get('aishowin', [AishowinController::class, 'index'])
->middleware(['auth', 'verified'])->name('aishowin');


/* 高校入試倍率 */
// Route::get('examratio', [ExamratioController::class, 'index'])
// ->middleware(['auth', 'verified'])->name('examratio');
// Route::get('examratio/school', [ExamratioController::class, 'school'])
// ->middleware(['auth', 'verified'])->name('examratio.school');
Route::get('entrance_exam_data_highschool/years', [EntranceExamDataHighschoolController::class, 'years'])
->middleware(['auth', 'verified'])->name('entrance_exam_data_highschool.years');
Route::get('entrance_exam_data_highschool/schools', [EntranceExamDataHighschoolController::class, 'schools'])
->middleware(['auth', 'verified'])->name('entrance_exam_data_highschool.schools');

/* その他（共通） */
// Route::get('link', [CommonController::class, 'link'])
// ->middleware(['auth', 'verified'])->name('link');
Route::get('audiofile', [CommonController::class, 'audiofile'])
->middleware('auth', 'verified')->name('audiofile');
Route::get('info/plan', [CommonController::class, 'plan'])
->middleware(['auth', 'verified'])->name('plan');

require __DIR__.'/auth.php';
