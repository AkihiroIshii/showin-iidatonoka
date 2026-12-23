<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Traits\UserTrait;
use App\Models\Campus;
use App\Models\Grade;
use App\Models\Workbook;
use App\Models\Unit;

class WorkbookController extends Controller
{
    use UserTrait;

    public function reference() {
        return view('workbook.reference');
    }

    public function grammar() {
        return view('workbook.grammar');
    }

    public function reading() {
        return view('workbook.reading');
    }

    public function randomsetting() {
        return view('workbook.randomsetting');
    }

    // public function answersheet() {
    //     return redirect(asset('pdf/answersheet.pdf'));
    // }


    public function index(User $user) {
        $user = $this->targetUser(Auth::user());

        // if ($user->grade == "塾長") {
        //     $campus_id = Campus::query()
        //         ->select('id')
        //         ->where('chief_id', $user->user_id)
        //         ->get();
        // }
        // dd($user->campus_id);
        $setting_code = Campus::query()
            ->where('id', Auth::user()->campus_id)
            ->value('setting_code');

        // setting_codeが0なら自校舎の問題のみ抽出。nullなら殿岡校なので殿岡校のみ表示。
        $workbooks = Workbook::query()
            ->when($setting_code === "0", function($q) use($user) {
                return $q->where('campus_id', $user->campus_id);
            })
            ->when(is_null($setting_code), function($q) use($user) {
                return $q->whereNull('campus_id');
            })
            // ->where('campus_id', $user->campus_id)
            ->orderBy('subject','asc')
            ->orderBy('grade','desc')
            ->get();

        // 問題集に存在する単元、学年のリストを作成
        $wb_units = $workbooks->pluck('unit');
        $wb_grades['eng'] = $workbooks
            ->where('subject', '英語')
            ->pluck('grade');

        // 問題集に存在する英語の単元を、種別(q_type)ごとに取得
        $wb_units_qtype['eng_word'] = $workbooks
            ->where('subject','英語')
            ->where('q_type','単熟語')
            ->unique('unit')
            ->pluck('unit');
        $wb_units_qtype['eng_order'] = $workbooks
            ->where('subject','英語')
            ->where('q_type','並び替え')
            ->unique('unit')
            ->pluck('unit');
        $wb_units_qtype['eng_blank'] = $workbooks
            ->where('subject','英語')
            ->where('q_type','空所補充')
            ->unique('unit')
            ->pluck('unit');
        $wb_units_qtype['eng_translation'] = $workbooks
            ->where('subject','英語')
            ->where('q_type','和訳')
            ->unique('unit')
            ->pluck('unit');
        $wb_units_qtype['eng_composition'] = $workbooks
            ->where('subject','英語')
            ->where('q_type','英作文')
            ->unique('unit')
            ->pluck('unit');
            // dd($wb_units_qtype);
        // 単元テーブル(units)から、問題集に存在する単元のみ、物理名＆論理名を取得
        /***** 英語 *****/
        $units['eng_order'] = Unit::query()
            ->where('subject','英語')
            ->whereIn('logical_name', $wb_units_qtype['eng_order'])
            ->get();
        $units['eng_blank'] = Unit::query()
            ->where('subject','英語')
            ->whereIn('logical_name', $wb_units_qtype['eng_blank'])
            ->get();
        $units['eng_translation'] = Unit::query()
            ->where('subject','英語')
            ->whereIn('logical_name', $wb_units_qtype['eng_translation'])
            ->get();
        $units['eng_composition'] = Unit::query()
            ->where('subject','英語')
            ->whereIn('logical_name', $wb_units_qtype['eng_composition'])
            ->get();
        /***** 社会 *****/
        $units['geo'] = Unit::query()
            ->where('field','地理')
            ->whereIn('logical_name', $wb_units)
            ->get();
        $units['his'] = Unit::query()
            ->where('field','歴史')
            ->whereIn('logical_name', $wb_units)
            ->get();
        $units['civ'] = Unit::query()
            ->where('field','公民')
            ->whereIn('logical_name', $wb_units)
            ->get();
        // /***** 理科 *****/
        // $units['sci'] = Unit::query()
        //     ->where('subject','理科')
        //     ->whereIn('logical_name', $wb_units)
        //     ->get();
        /***** 国語 *****/
        $units['kanji'] = Unit::query()
            ->where('field','漢字')
            ->whereIn('logical_name', $wb_units)
            ->get();
        // $units['goi'] = Unit::query()
        //     ->where('field','語彙')
        //     ->whereIn('logical_name', $wb_units)
        //     ->get();
        // $units['bunpou'] = Unit::query()
        //     ->where('field','国文法')
        //     ->whereIn('logical_name', $wb_units)
        //     ->get();
        $units['gendai'] = Unit::query()
            ->where('field','現代文')
            ->whereIn('logical_name', $wb_units)
            ->get();
        $units['kobun'] = Unit::query()
            ->where('field','古文')
            ->whereIn('logical_name', $wb_units)
            ->get();
        // 単元テーブル(units)から、問題集に存在する学年のみ、物理名＆論理名を取得
        $grades['eng'] = Grade::query()
            ->whereIn('physical_name', $wb_grades['eng'])
            ->get();


        return view('workbook.index', compact('user','units','grades'));
    }

    // backup用
    // public function summary_list(Request $request) {
    //     $user = $this->targetUser(Auth::user());
    //     $grades[] = "";
    //     $units[] = "";

    //     $workbooks = Workbook::query()
    //         ->where('campus_id', $user->campus_id);

    //     // 問題集に存在する単元のリストを作成
    //     $wb_units = $workbooks->pluck('unit');

    //     /******** 英語 *********/
    //     // 単元テーブル(units)から、問題集に存在する単元のみ、物理名＆論理名を取得
    //     $wb_unit_sets['eng'] = Unit::query()
    //         ->where('subject','英語')
    //         ->whereIn('logical_name', $wb_units)
    //         ->get();

    //     // 学年別
    //     if ($request->input('target') == 'eng_grade') {
    //         if ($request->boolean('eng_J1')) {
    //             $grades[] = "J1";
    //         }
    //         if ($request->boolean('eng_J2')) {
    //             $grades[] = "J2";
    //         }
    //         if ($request->boolean('eng_J3')) {
    //             $grades[] = "J3";
    //         }
    //         $workbooks = $workbooks
    //             ->where('subject','英語')
    //             ->where('q_type', $request->input('eng_type'))
    //             ->when(count($grades) > 0, function ($query) use ($grades) {
    //                 $query->whereIn('grade', $grades);
    //             });
    //     } elseif ($request->input('target') == 'eng_unit') {
    //         // 問題集に存在する英語の単元についてのみ、workbook画面で選択された単元を確認。
    //         foreach ($wb_unit_sets['eng'] as $eng_unit) {
    //             if ($request->boolean($eng_unit->physical_name)) {
    //                 // チェックされている単元の論理名（be動詞など）を配列に格納
    //                 $units[] = $eng_unit->logical_name;
    //             }
    //         }
    //         $workbooks = $workbooks
    //             ->where('subject','英語')
    //             ->where('q_type', $request->input('eng_type'))
    //             ->when(count($units) > 0, function ($query) use ($units) {
    //                 $query->whereIn('unit', $units);
    //             });
    //     }

    //     $workbooks = $workbooks
    //         ->inRandomOrder()
    //         ->take(10)
    //         ->get();

    //     return view('workbook.summary_list', compact('workbooks','units'));
    // }

    public function summary_list(Request $request) {
        $user = $this->targetUser(Auth::user());
        $grades[] = "";
        $units[] = "";

        $setting_code = Campus::query()
            ->where('id', Auth::user()->campus_id)
            ->value('setting_code');

        $workbooks = Workbook::query()
            ->when($setting_code === "0" || is_null($setting_code), function($q) use($user) {
                return $q->where('campus_id', $user->campus_id);
            });

        // $workbooks = Workbook::query()
        //     ->where('campus_id', $user->campus_id);

        // 問題集に存在する単元のリストを作成
        $wb_units = $workbooks->pluck('unit');

        /******** 英語 *********/
        // if ($request->input('target') == 'eng_grade' || $request->input('target') == 'eng_unit') {
        if (substr($request->input('target'), 0, 3) == 'eng') {
            // 単元テーブル(units)から、問題集に存在する単元のみ、物理名＆論理名を取得
            $wb_unit_sets['eng'] = Unit::query()
                ->where('subject','英語')
                ->whereIn('logical_name', $wb_units)
                ->get();

            // 学年別
            if ($request->input('target') == 'eng_grade') {
                if ($request->boolean('eng_J1')) {
                    $grades[] = "J1";
                }
                if ($request->boolean('eng_J2')) {
                    $grades[] = "J2";
                }
                if ($request->boolean('eng_J3')) {
                    $grades[] = "J3";
                }
                $workbooks = $workbooks
                    ->where('subject','英語')
                    ->where('q_type', $request->input('eng_type'))
                    ->when(count($grades) > 0, function ($query) use ($grades) {
                        $query->whereIn('grade', $grades);
                    });
            // 単元別
            } else {
                // // 問題集に存在する英語の単元についてのみ、workbook画面で選択された単元を確認。
                // foreach ($wb_unit_sets['eng'] as $eng_unit) {
                //     if ($request->boolean($eng_unit->physical_name)) {
                //         // チェックされている単元の論理名（be動詞など）を配列に格納
                //         $units[] = $eng_unit->logical_name;
                //     }
                // }
                
                // 単熟語
                if ($request->input('target') == 'eng_word_unit') {
                    // 問題集に存在する英語の単元についてのみ、workbook画面で選択された単元を確認。
                    foreach ($wb_unit_sets['eng'] as $eng_unit) {
                        if ($request->boolean('word_' . $eng_unit->physical_name)) {
                            // チェックされている単元の論理名（be動詞など）を配列に格納
                            $units[] = $eng_unit->logical_name;
                        }
                    }
                    $workbooks = $workbooks
                        ->where('subject','英語')
                        ->where('q_type', '単熟語')
                        ->when(count($units) > 0, function ($query) use ($units) {
                            $query->whereIn('unit', $units);
                        });
                // 並び替え
                } elseif ($request->input('target') == 'eng_order_unit') {
                    // 問題集に存在する英語の単元についてのみ、workbook画面で選択された単元を確認。
                    foreach ($wb_unit_sets['eng'] as $eng_unit) {
                        if ($request->boolean('order_' . $eng_unit->physical_name)) {
                            // チェックされている単元の論理名（be動詞など）を配列に格納
                            $units[] = $eng_unit->logical_name;
                        }
                    }
                    $workbooks = $workbooks
                        ->where('subject','英語')
                        ->where('q_type', '並び替え')
                        ->when(count($units) > 0, function ($query) use ($units) {
                            $query->whereIn('unit', $units);
                        });
                // 空所補充
                } elseif ($request->input('target') == 'eng_blank_unit') {
                    // 問題集に存在する英語の単元についてのみ、workbook画面で選択された単元を確認。
                    foreach ($wb_unit_sets['eng'] as $eng_unit) {
                        if ($request->boolean('blank_' . $eng_unit->physical_name)) {
                            // チェックされている単元の論理名（be動詞など）を配列に格納
                            $units[] = $eng_unit->logical_name;
                        }
                    }
                    $workbooks = $workbooks
                        ->where('subject','英語')
                        ->where('q_type', '空所補充')
                        ->when(count($units) > 0, function ($query) use ($units) {
                            $query->whereIn('unit', $units);
                        });
                // 和訳
                } elseif ($request->input('target') == 'eng_translation_unit') {
                    // 問題集に存在する英語の単元についてのみ、workbook画面で選択された単元を確認。
                    foreach ($wb_unit_sets['eng'] as $eng_unit) {
                        if ($request->boolean('translation_' . $eng_unit->physical_name)) {
                            // チェックされている単元の論理名（be動詞など）を配列に格納
                            $units[] = $eng_unit->logical_name;
                        }
                    }
                    $workbooks = $workbooks
                        ->where('subject','英語')
                        ->where('q_type', '和訳')
                        ->when(count($units) > 0, function ($query) use ($units) {
                            $query->whereIn('unit', $units);
                        });
                // 英作文
                } elseif ($request->input('target') == 'eng_composition_unit') {
                    // 問題集に存在する英語の単元についてのみ、workbook画面で選択された単元を確認。
                    foreach ($wb_unit_sets['eng'] as $eng_unit) {
                        if ($request->boolean('composition_' . $eng_unit->physical_name)) {
                            // チェックされている単元の論理名（be動詞など）を配列に格納
                            $units[] = $eng_unit->logical_name;
                        }
                    }
                    $workbooks = $workbooks
                        ->where('subject','英語')
                        ->where('q_type', '英作文')
                        ->when(count($units) > 0, function ($query) use ($units) {
                            $query->whereIn('unit', $units);
                        });
                }
            }

        /******** 地理 *********/
        } elseif ($request->input('target') == 'geo_unit') {
            // 単元テーブル(units)から、問題集に存在する単元のみ、物理名＆論理名を取得
            $wb_unit_sets['geo'] = Unit::query()
                ->where('field','地理')
                ->whereIn('logical_name', $wb_units)
                ->get();

            if ($request->input('target') == 'geo_unit') {
                foreach ($wb_unit_sets['geo'] as $geo_unit) {
                    if ($request->boolean($geo_unit->physical_name)) {
                        $units[] = $geo_unit->logical_name;
                    }
                }
                $workbooks = $workbooks
                    ->where('field','地理')
                    ->where('q_type', $request->input('soc_type'))
                    ->when(count($units) > 0, function ($query) use ($units) {
                        $query->whereIn('unit', $units);
                    });
            }

        /******** 歴史 *********/
        } elseif ($request->input('target') == 'his_unit') {
            // 単元テーブル(units)から、問題集に存在する単元のみ、物理名＆論理名を取得
            $wb_unit_sets['his'] = Unit::query()
                ->where('field','歴史')
                ->whereIn('logical_name', $wb_units)
                ->get();

            if ($request->input('target') == 'his_unit') {
                foreach ($wb_unit_sets['his'] as $his_unit) {
                    if ($request->boolean($his_unit->physical_name)) {
                        $units[] = $his_unit->logical_name;
                    }
                }
                $workbooks = $workbooks
                    ->where('field','歴史')
                    ->where('q_type', $request->input('soc_type'))
                    ->when(count($units) > 0, function ($query) use ($units) {
                        $query->whereIn('unit', $units);
                    });
            }

        /******** 公民 *********/
        } elseif ($request->input('target') == 'civ_unit') {
            // 単元テーブル(units)から、問題集に存在する単元のみ、物理名＆論理名を取得
            $wb_unit_sets['civ'] = Unit::query()
                ->where('field','公民')
                ->whereIn('logical_name', $wb_units)
                ->get();

            if ($request->input('target') == 'civ_unit') {
                foreach ($wb_unit_sets['civ'] as $civ_unit) {
                    if ($request->boolean($civ_unit->physical_name)) {
                        $units[] = $civ_unit->logical_name;
                    }
                }
                $workbooks = $workbooks
                    ->where('field','公民')
                    ->where('q_type', $request->input('soc_type'))
                    ->when(count($units) > 0, function ($query) use ($units) {
                        $query->whereIn('unit', $units);
                    });
            }

        /******** 漢字 *********/
        } elseif ($request->input('target') == 'kanji_unit') {
            // 単元テーブル(units)から、問題集に存在する単元のみ、物理名＆論理名を取得
            $wb_unit_sets['kanji'] = Unit::query()
                ->where('field','漢字')
                ->whereIn('logical_name', $wb_units)
                ->get();

            if ($request->input('target') == 'kanji_unit') {
                foreach ($wb_unit_sets['kanji'] as $kanji_unit) {
                    if ($request->boolean($kanji_unit->physical_name)) {
                        $units[] = $kanji_unit->logical_name;
                    }
                }
                $workbooks = $workbooks
                    ->where('field','漢字')
                    ->where('q_type', $request->input('jap_type'))
                    ->when(count($units) > 0, function ($query) use ($units) {
                        $query->whereIn('unit', $units);
                    });
            }

        // /******** 語彙 *********/
        // } elseif ($request->input('target') == 'goi_unit') {
        //     // 単元テーブル(units)から、問題集に存在する単元のみ、物理名＆論理名を取得
        //     $wb_unit_sets['goi'] = Unit::query()
        //         ->where('field','語彙')
        //         ->whereIn('logical_name', $wb_units)
        //         ->get();

        //     if ($request->input('target') == 'goi_unit') {
        //         foreach ($wb_unit_sets['goi'] as $goi_unit) {
        //             if ($request->boolean($goi_unit->physical_name)) {
        //                 $units[] = $goi_unit->logical_name;
        //             }
        //         }
        //         $workbooks = $workbooks
        //             ->where('field','語彙')
        //             ->where('q_type', $request->input('jap_type'))
        //             ->when(count($units) > 0, function ($query) use ($units) {
        //                 $query->whereIn('unit', $units);
        //             });
        //     }

        // /******** 文法 *********/
        // } elseif ($request->input('target') == 'bunpou_unit') {
        //     // 単元テーブル(units)から、問題集に存在する単元のみ、物理名＆論理名を取得
        //     $wb_unit_sets['bunpou'] = Unit::query()
        //         ->where('field','国文法')
        //         ->whereIn('logical_name', $wb_units)
        //         ->get();

        //     if ($request->input('target') == 'bunpou_unit') {
        //         foreach ($wb_unit_sets['bunpou'] as $bunpou_unit) {
        //             if ($request->boolean($bunpou_unit->physical_name)) {
        //                 $units[] = $bunpou_unit->logical_name;
        //             }
        //         }
        //         $workbooks = $workbooks
        //             ->where('field','国文法')
        //             ->where('q_type', $request->input('jap_type'))
        //             ->when(count($units) > 0, function ($query) use ($units) {
        //                 $query->whereIn('unit', $units);
        //             });
        //     }

        /******** 現代文 *********/
        } elseif ($request->input('target') == 'gendai_unit') {
            // 単元テーブル(units)から、問題集に存在する単元のみ、物理名＆論理名を取得
            $wb_unit_sets['gendai'] = Unit::query()
                ->where('field','現代文')
                ->whereIn('logical_name', $wb_units)
                ->get();

            if ($request->input('target') == 'gendai_unit') {
                foreach ($wb_unit_sets['gendai'] as $gendai_unit) {
                    if ($request->boolean($gendai_unit->physical_name)) {
                        $units[] = $gendai_unit->logical_name;
                    }
                }
                $workbooks = $workbooks
                    ->where('field','現代文')
                    ->where('q_type', $request->input('jap_type'))
                    ->when(count($units) > 0, function ($query) use ($units) {
                        $query->whereIn('unit', $units);
                    });
            }

        /******** 古文 *********/
        } elseif ($request->input('target') == 'kobun_unit') {
            // 単元テーブル(units)から、問題集に存在する単元のみ、物理名＆論理名を取得
            $wb_unit_sets['kobun'] = Unit::query()
                ->where('field','古文')
                ->whereIn('logical_name', $wb_units)
                ->get();

            if ($request->input('target') == 'kobun_unit') {
                foreach ($wb_unit_sets['kobun'] as $kobun_unit) {
                    if ($request->boolean($kobun_unit->physical_name)) {
                        $units[] = $kobun_unit->logical_name;
                    }
                }
                $workbooks = $workbooks
                    ->where('field','古文')
                    ->where('q_type', $request->input('jap_type'))
                    ->when(count($units) > 0, function ($query) use ($units) {
                        $query->whereIn('unit', $units);
                    });
            }

        }

        // 該当件数を取得
        $num_hit = $workbooks->count();

        // ランダムに10問取得
        $workbooks = $workbooks
            ->inRandomOrder()
            ->take(10)
            ->get();
        return view('workbook.summary_list', compact('num_hit','workbooks','units'));
    }

    public function unitbasedlist(User $user) {
        $user = $this->targetUser(Auth::user());

        $workbooks = Workbook::query()
            ->orderBy('subject','asc')
            ->orderBy('grade','desc')
            ->get();

        return view('workbook.unitbasedlist', compact('user','workbooks'));
    }

    public function edit(Workbook $workbook) {
        // 単元テーブル(units)から、単元の物理名＆論理名を取得
        $units = Unit::query()->get();
        return view('workbook.edit', compact('workbook', 'units'));
    }

    public function create() {
        // 単元テーブル(units)から、単元の物理名＆論理名を取得
        $units = Unit::query()->get();
        return view('workbook.create', compact('units'));
    }

    public function store(Request $request) {
        $validated = $request->validate([
            'subject' => 'required',
            'field' => 'nullable',
            'q_type' => 'required',
            'unit' => 'required',
            'grade' => 'nullable',
            'term' => 'nullable',
            'question' => 'required',
            'answer' => 'required',
            'explanation' => 'nullable',
            'reference' => 'nullable',
        ]);

        $user_id = Session::get('target_students');
        $campus_id = User::query()
            ->where('id', $user_id)
            ->value('campus_id');
        $validated['campus_id'] = $campus_id;
        $workbook = Workbook::create($validated);
        $request->session()->flash('message', '登録しました');
        return back();
    }

    public function update(Request $request, Workbook $workbook) {
        $validated = $request->validate([
            'subject' => 'required',
            'field' => 'nullable',
            'q_type' => 'required',
            'unit' => 'required',
            'grade' => 'nullable',
            'term' => 'nullable',
            'question' => 'required',
            'answer' => 'required',
            'explanation' => 'nullable',
            'reference' => 'nullable',
        ]);

        $workbook->update($validated);
        $request->session()->flash('message', '更新しました');
        return back();
    }

    /***************** 単元別問題作成 *****************/
    // 10をつくる
    public function make_ten() {
        $a = rand(1, 9);
        $b = 10 - $a;

        $exp = "";
        for ($i = 0; $i < $a; $i++) {
            $exp .= "○";
        }
        $exp .= " + ";
        for ($i = 0; $i < $b; $i++) {
            $exp .= "○";
        }
        $exp .= " = 10";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>□ に あてはまる かずを こたえましょう。</p>
                        <p class=\"text-xl\">{$a} + □ = 10</p>",
                'a_type' => 2,
                'a' => "{$b}",
                'e_type' => 3,
                'e' => "{$exp}",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "10をつくる";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // ひき算
    public function sub_P1() {
        // a < b, (10 + a) - b
        $a = rand(1, 8);
        do {
            $b = rand(1, 9);
        } while ($a >= $b);
        $n10a = 10 + $a;
        $ans = $n10a - $b;

        $exp = "\({$n10a} =\) <span class=\"bg-blue-200\">";
        for ($i = 0; $i < $b; $i++) {
            $exp .= "○";
        }
        $exp .= "</span> + <span class=\"bg-green-200\">";
        for ($i = 0; $i < $ans; $i++) {
            $exp .= "○";
        }
        $exp .= "</span>";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>つぎの けいさんを しましょう。</p>
                        <p class=\"text-xl\">\({$n10a} - {$b}\)</p>",
                'a_type' => 2,
                'a' => $ans,
                'e_type' => 3,
                'e' => "
                    <p>{$exp}</p>
                    <p>\({$n10a}\) \(=\) <span class=\"bg-blue-200\">\(\,{$b}\,\)</span> \(+\) <span class=\"bg-green-200\">\(\,{$ans}\,\)</span></p>
                    <p>\({$n10a}\) \(-\) <span class=\"bg-blue-200\">\(\,{$b}\,\)</span> \(=\) <span class=\"bg-green-200\">\(\,{$ans}\,\)</span></p>
                ",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "ひきざん";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 100をつくる
    public function make_hundred() {
        $a = 10 * rand(1, 9);
        $b = 100 - $a;

        $exp = "<p>○ = 10 とすると、つぎのようになります。</p><p>";
        for ($i = 0; $i < $a/10; $i++) {
            $exp .= "○";
        }
        $exp .= " + ";
        for ($i = 0; $i < $b/10; $i++) {
            $exp .= "○";
        }
        $exp .= " = 100</p>";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>□ に あてはまる かずを こたえましょう。</p>
                        <p class=\"text-xl\">{$a} + □ = 100</p>",
                'a_type' => 2,
                'a' => "{$b}",
                'e_type' => 3,
                'e' => "{$exp}",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "100をつくる";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 10単位のたし算・ひき算
    public function add_sub_per10() {
        $a = 10 * rand(1, 9);
        $b = 10 * rand(1, 9);
        while ($a == $b) {
            $b = 10 * rand(1, 9);
        }
        $add = $a + $b;
        // a が大きくなるようにする。
        if($a < $b) {
            $temp = $b;
            $b = $a;
            $a = $temp;
        }
        $sub = $a - $b;

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl\">{$a} + {$b} はいくつですか。</p>",
                'a_type' => 2,
                'a' => "{$add}",
                'e_type' => 3,
                'e' => "<p>" . $a/10 . " + " . $b/10 . " = " . $add/10 . " と にてますね。</p>
                        <p>10円玉が " . $a/10 . " まいと" . $b/10 . " まいで " . $add/10 . " まい。</p>
                        <p>これは {$a} 円と {$b} 円で {$add} 円になるのと おなじです。</p>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "10単位のたし算・ひき算";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 5倍、10倍
    public function mul5_10() {
        $a_arr = [2, 3, 4, 6, 7];
        $a_idx = rand(0, count($a_arr)-1);
        $a = $a_arr[$a_idx];
        $a5 = 5 * $a;
        $a10 = 10 * $a;

        $exp10 = "<p>{$a} を 10 回たすのは、つぎのように あらわせます。</p>";
        for ($i = 0; $i < $a; $i++) {
            $exp10 .= "<p class=\"leading-[2]\">☺　　○　　○　　○　　○　　○　　○　　○　　○　　○</p>";
        }
        $exp10 .= "<p>これは つぎのように、10 を {$a} 回たすのと同じです。</p>";
        $exp10 .= "<p class=\"leading-[2]\">☺　　☺　　☺　　☺　　☺　　☺　　☺　　☺　　☺　　☺</p>";
        for ($i = 0; $i < $a - 1; $i++) {
            $exp10 .= "<p class=\"leading-[2]\">○　　○　　○　　○　　○　　○　　○　　○　　○　　○</p>";
        }
        $exp10 .= "<p>よって、";
        for ($i = 0; $i < $a - 1; $i++) {
            $exp10 .= "10 + ";
        }
        $exp10 .= "10 = {$a10}.</p>
            <p>もとのかずの {$a} に、0 をひとつ ふやせば {$a10} になりますね。</p>";

        // 5回足すときの解説
        $exp5 = "<p>{$a} を 5 回たすのは、つぎのように あらわせます。</p>";
        for ($i = 0; $i < $a; $i++) {
            $exp5 .= "<p class=\"leading-[2]\">☺　　○　　○　　○　　○</p>";
        }
        $exp5 .= "<p>これは つぎのように、5 を {$a} 回たすのと同じです。</p>";
        $exp5 .= "<p class=\"leading-[2]\">☺　　☺　　☺　　☺　　☺</p>";
        for ($i = 0; $i < $a - 1; $i++) {
            $exp5 .= "<p class=\"leading-[2]\">○　　○　　○　　○　　○</p>";
        }
        $exp5 .= "<p>よって、";
        for ($i = 0; $i < $a - 1; $i++) {
            $exp5 .= "5 + ";
        }
        $exp5 .= "5 = {$a5}.</p>";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>{$a} を 10 回たすと いくつになりますか。</p>",
                'a_type' => 2,
                'a' => "{$a10}",
                'e_type' => 3,
                'e' => "{$exp10}",
            ],
            [
                'q_type' => 3,
                'q' => "<p>{$a} を 5 回たすと いくつになりますか。</p>",
                'a_type' => 2,
                'a' => "{$a5}",
                'e_type' => 3,
                'e' => "{$exp5}",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "5倍、10倍";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // cm⇔mm
    public function cm_to_mm(Request $request) {
        $max = 50;
        $mm = rand(11, $max - 1);
        if ($mm % 10 == 0) {
            $mm = rand(11, $max - 1);
        }
        $cm = ($mm - $mm % 10) / 10;
        
        // グラフ描画用
        $width = $max * 10;    //viewportの大きさ
        $height = 120;
        $w_margin = 0;
        $w_unit = ($width - $w_margin) / $max;

        $plot_par_e = [
            'width' => $width,
            'height' => $height,
        ];

        // 帯を作る
        // 外枠
        $plot_con_e = "<rect x=\"0\" y=\"0\" width=\"" . $width - $w_margin . "\" height=\"" . $height / 2 . "\" fill=\"transparent\" stroke=\"black\"/>";
        // 区切り線(1mmごと)
        for ($i = 0; $i < $max; $i++ ) {
            $plot_con_e .= "<line x1=\"" . $i*$w_unit . "\" y1=\"0\" x2 =\"" . $i*$w_unit . "\" y2=\"" . $height * (1/4) * (1/2) . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            if ($i % 5 == 0) {
                $plot_con_e .= "<line x1=\"" . $i*$w_unit . "\" y1=\"0\" x2 =\"" . $i*$w_unit . "\" y2=\"" . $height * (1/4) * (3/4) . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            }
            if (($i % 10 == 0) && ($i != 0)) {
                $plot_con_e .= "<line x1=\"" . $i*$w_unit . "\" y1=\"0\" x2 =\"" . $i*$w_unit . "\" y2=\"" . $height * (1/4) . "\" stroke=\"black\" stroke-width=\"0.4\"/>
                                <text x=\"" . $i*$w_unit - 5 . "\" y=\"" . $height * (1/2) * (3/4) . "\" font-weight=\"bold\" font-size=\"16\" >
                                    " . $i / 10 . "
                                </text>";
            }
        }
        // 問題に応じた長さに色付け
        $plot_con_e .= "<rect x=\"0\" y=\"0\" width=\"" . $mm * $w_unit . "\" height=\"" . $height / 2 . "\" fill=\"blue\" fill-opacity=\"0.2\"/>";

        $questions = [
            [
                'q_type' => 3,
                'q' => "<p class=\"text-2xl leading-[3]\">つぎの □ と ○ にはいる数はいくつですか。</p>
                        <p class=\"text-2xl leading-[3]\">{$mm} mm = □ cm ○ mm</p>"
                        ,
                'a_type' => 3,
                'a' => "<p class=\"text-2xl\">{$cm} cm " . $mm % 10 . " mm</p>",
                'e_type' => 7,
                'e' => "<p class=\"text-xl leading-[2]\">1 cm（センチメートル） = 10 mm（ミリメートル）なので、</p>
                        <p class=\"text-xl leading-[2] mb-4\">{$mm} mm = " . $cm * 10 . " mm + " . $mm % 10 . " mm = {$cm} cm " . $mm % 10 . " mm。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"text-2xl leading-[3]\">つぎの △ にはいる数はいくつですか。</p>
                        <p class=\"text-2xl leading-[3] mb-4\">{$cm} cm " . $mm % 10 . " mm = △ mm</p>"
                        ,
                'a_type' => 3,
                'a' => "<p class=\"text-2xl\">{$mm} mm</p>",
                'e_type' => 7,
                'e' => "<p class=\"text-xl leading-[2]\">1 cm（センチメートル） = 10 mm（ミリメートル）なので、</p>
                        <p class=\"text-xl leading-[2] mb-4\">{$cm} cm " . $mm % 10 . " mm = " . $cm * 10 . " mm + " . $mm % 10 . " mm = {$mm} mm。</p>",
            ],
        ];
        $q_idx = rand(0, count($questions)-1);
        $question = $questions[$q_idx];
        $unitname = "cm⇔mm";
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    }

    // 九九
    public function multiplication_table(Request $request) {
        $dan = rand(2, 9);
        $mul = rand(2, 9);

        $mul_table = "
                    <table class=\"border-collapse border border-gray-400 mx-auto table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\"></td>";
                            for($i = 1; $i <= 9; $i++) {
                                $mul_table .= "<td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\">× {$i}</td>";
                            }
                        $mul_table .= "
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\">{$dan}</td>";
                            for($i = 1; $i <= 9; $i++) {
                                if ($i == $mul) {
                                    $mul_table .= "<td class=\"border border-gray-400 bg-lime-200 px-5 py-0 w-24\"></td>";
                                } else {
                                    $mul_table .= "<td class=\"border border-gray-400 px-5 py-0 w-24\">" . $dan * $i . "</td>";
                                }
                            }
                        $mul_table .= "
                        </tr>
                    </table>
                    ";

        // 解説文
        $e_str = "{$dan} × {$mul} は、{$dan}";
        for($i = 0; $i < $mul - 1; $i++) {
            $e_str .= " + {$dan}";
        }
        $e_str .= " と同じ。";

        // グラフ描画用
        $width = 750;    //viewportの大きさ
        $height = 60;
        $w_margin = 50;
        $w_unit = ($width - $w_margin) / 9;

        $plot_par_e = [
            'width' => $width,
            'height' => $height,
        ];

        // 帯を作る
        $plot_con_e = "<rect x=\"0\" y=\"0\" width=\"" . $width - $w_margin . "\" height=\"" . $height / 2 . "\" fill=\"transparent\" stroke=\"black\"/>
                        <rect x=\"0\" y=\"0\" width=\"" . $mul * $w_unit . "\" height=\"" . $height / 2 . "\" fill=\"blue\" fill-opacity=\"0.2\"/>";
        // 区切り線を引く
        for ($i = 0; $i <= $dan * 9; $i++) {
            $plot_con_e .= "<line x1=\"" . $i*($w_unit / $dan). "\" y1=\"0\" x2 =\"" . $i*($w_unit / $dan) . "\" y2=\"" . $height / 2 . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
        }
        // dan ごとの区切り線
        for ($i = 1; $i <= 9; $i++) {
            $plot_con_e .= "<line x1=\"" . $i*$w_unit . "\" y1=\"0\" x2 =\"" . $i*$w_unit . "\" y2=\"" . $height / 2 . "\" stroke=\"black\" stroke-width=\"2\"/>
                            <text x=\"" . $i * $w_unit - 5 . "\" y=\"" . $height * (3/4) . "\" font-weight=\"bold\" font-size=\"16\" >
                                " . $i * $dan . "
                            </text>";
        }
        $question = [
            'q_type' => 3,
            'q' => "<p class=\"text-2xl leading-[3]\">{$dan} × {$mul} はいくつですか。</p>"
                    . $mul_table,
            'a_type' => 3,
            'a' => "<p class=\"text-2xl\"> " . $dan * $mul . " </p>",
            'e_type' => 7,
            'e' => "<p class=\"text-xl leading-[3]\">{$e_str}</p>",
        ];

        $unitname = "九九";
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    }

    // 日⇒時間
    public function day_to_hour(Request $request) {
        $day = rand(2, 10);
        $hour = 24 * $day;

        // 解説文
        $e_str = "<p>1 日は 24 時間なので、{$day} 日は 24";
        for($i = 0; $i < $day - 1; $i++) {
            $e_str .= " + 24";
        }
        $e_str .= " = {$hour} 時間。</p>
            <p>(※)九九をならった人は、かけ算で考えましょう。</p>
            <p>1 日を 20 時間と 4 時間にわけて考えると、{$day} 日は 20 時間と 4 時間が {$day} こずつです。</p>
            <p class=\"text-red-500 leading-[2]\">20 × {$day} = " . 20 * $day . " 時間</p>
            <p class=\"text-blue-600 leading-[2]\">4 × {$day} = " . 4 * $day . " 時間</p>
            <p>よって、{$day} 日は <span class=\"text-red-500\">" . 20 * $day . " 時間</span> + <span class=\"text-blue-500\">" . 4 * $day . " 時間</span> = {$hour} 時間です。</p>";

        // グラフ描画用
        $width = 700;    //viewportの大きさ
        $h_unit = 60;
        $height = $h_unit * $day;
        $w_margin = 0;
        $w_unit = ($width - $w_margin) / 24;

        $plot_par_e = [
            'width' => $width,
            'height' => $height,
        ];

        // 帯を作る
        $plot_con_e = "";
        for ($j = 0; $j < $day; $j++) {
            $plot_con_e .= "<rect x=\"0\" y=\"" . $h_unit * $j . "\" width=\"" . $width - $w_margin . "\" height=\"" . $h_unit / 2 . "\" fill=\"transparent\" stroke=\"black\"/>
                            <rect x=\"0\" y=\"" . $h_unit * $j . "\" width=\"" . 20 * $w_unit . "\" height=\"" . $h_unit / 2 . "\" fill=\"red\" fill-opacity=\"0.2\"/>
                            <rect x=\"" . 20 * $w_unit . "\" y=\"" . $h_unit * $j . "\" width=\"" . 4 * $w_unit . "\" height=\"" . $h_unit / 2 . "\" fill=\"blue\" fill-opacity=\"0.2\"/>";
            // 区切り線を引く
            for ($i = 0; $i <= 24; $i++) {
                $plot_con_e .= "<line x1=\"" . $i*$w_unit . "\" y1=\"" . $h_unit * $j . "\" x2 =\"" . $i*$w_unit . "\" y2=\"" . $h_unit * ($j + 1/2) . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            }
            // 10時間ごとの区切り線
            for ($i = 1; $i <= 2; $i++) {
                $plot_con_e .= "<line x1=\"" . $i*(10*$w_unit) . "\" y1=\"" . $h_unit * $j . "\" x2 =\"" . $i*(10*$w_unit) . "\" y2=\"" . $h_unit * ($j + 1/2) . "\" stroke=\"black\" stroke-width=\"2\"/>
                                <text x=\"" . $i * (10*$w_unit) - 10 . "\" y=\"" . $h_unit * ($j + 3/4) . "\" font-weight=\"bold\" font-size=\"16\" >
                                    " . $i * 10 . "
                                </text>";
            }
        }

        $question = [
            'q_type' => 3,
            'q' => "<p class=\"text-2xl leading-[3]\">{$day} 日は何時間ですか。</p>"
                    ,
            'a_type' => 3,
            'a' => "<p class=\"text-2xl\">{$hour} 時間</p>",
            'e_type' => 7,
            'e' => "<div class=\"text-xl leading-[3]\">{$e_str}</div>",
        ];

        $unitname = "日⇒時間";
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    }

    // ⇗10倍、100倍
    public function mul100() {
        $a = rand(2, 9);
        $m1 = 10 ** rand(0, 2);
        $b = rand(2, 9);
        $m2 = 10 ** rand(1, 2);
        $ans = $a * $m1 * $b * $m2;

        $questions = [
            [
                'q_type' => 3,
                'q' => "<p class=\"leading-[3] mt-4 text-xl\">
                            <p class=\"text-xl\">問．次の計算をしなさい。</p>
                            $$ " . $a * $m1 . " \\times " . $b * $m2 . " $$
                        </p>",
                'a_type' => 2,
                'a' => $ans,
                'e_type' => 3,
                'e' => "<div class=\"text-xl leading-[2] mb-4\">
                            \\[
                                \\begin{aligned}
                                    " . $a * $m1 . " \\times " . $b * $m2 . " &= ({$a} \\times {$m1}) \\times ({$b} \\times {$m2}) \\\\
                                        &= {$a} \\times {$b} \\times " . $m1 * $m2 . " \\\\
                                        &= " . $a * $b . " \\times " . $m1 * $m2 . " \\\\
                                        &= {$ans}
                                \\end{aligned}
                            \\]
                            <p>まず \({$a} \\times {$b}\) を計算し、式に含まれる数と同じだけ \(0\) を付け足せばよいことがわかる。</p>
                        </div>",
            ],
        ];
        $q_idx = rand(0, count($questions)-1);
        $question = $questions[$q_idx];
        $unitname = "⇗10倍、100倍";
        return view('workbook.unit_template', compact('unitname','question'));
    }


    // ⇗公倍数
    public function common_multiple(Request $request) {
        // 互いに素な３つの整数をつくる。
        do {
            $a = rand(2, 3);
            $b = rand(2, 7);
            $c = rand(2, 7);
            $d = rand(2, 9);
        } while (!$this->arePairwiseCoprime4($a, $b, $c, $d));
        $m = rand(2, 3);
        $ma = $m * $a;
        $mb = $m * $b;

        $data = [
            [
                'a' => $a, 'b' => $b, 'c' => $c, 'exp' => "
                    <p>1 以外に公約数がない場合、最小公倍数はそれらの数の積（{$a} × {$b} × {$c} = " . $a * $b * $c . "）である。</p>
                "
            ],
            [
                'a' => $a, 'b' => $ma, 'c' => $c, 'exp' => "
                    <p>{$ma} の倍数はいずれも {$a} の倍数なので、{$ma} と {$c} の最小公倍数を考えればよい。</p>
                "
            ],
            [
                'a' => $d, 'b' => $ma, 'c' => $mb, 'exp' => "
                    <p>{$ma}、{$mb} はいずれも {$m} の倍数であり、これらの最小公倍数は " . $m * $a * $b . " である。</p>
                    <p>よって、{$d} と " . $m * $a * $b . " の最小公倍数を考えればよい。</p>
                "
            ],
        ];

        $idx = rand(0, count($data)-1);
        $a = $data[$idx]['a'];
        $b = $data[$idx]['b'];
        $c = $data[$idx]['c'];

        // 最小公倍数
        $lcm = $this->lcm($this->lcm($a, $b), $c);

        // グラフの最大値取得
        $plot_max = $lcm;

        // グラフ描画用
        $width = 900;    //viewportの大きさ
        $h_unit = 30;   // 帯グラフ１段分の高さ
        $height = $h_unit * 6;
        $w_margin = 50;

        $w_unit_a = ($width - $w_margin) / ($lcm / $a);
        $w_unit_b = ($width - $w_margin) / ($lcm / $b);
        $w_unit_c = ($width - $w_margin) / ($lcm / $c);

        $plot_par_e = [
            'width' => $width,
            'height' => $height,
        ];

        // 帯を作る
        $plot_con_e = "";
        // 外枠、網掛け
        $plot_con_e .= "<rect x=\"0\" y=\"" . 0 . "\" width=\"" . $width - $w_margin . "\" height=\"" . $h_unit . "\" fill=\"transparent\" stroke=\"black\"/>";
        $plot_con_e .= "<rect x=\"0\" y=\"" . 0 . "\" width=\"" . $w_unit_a . "\" height=\"" . $h_unit . "\" fill=\"blue\" fill-opacity=\"0.2\" stroke=\"black\"/>";
        // $aごとの目盛り
        for ($i = 1; $i <= ($lcm / $a); $i++) {
            $plot_con_e .= "
                <line x1=\"" . $w_unit_a * $i . "\" y1=\"" . 0 . "\" x2 =\"" . $w_unit_a * $i . "\" y2=\"" . $h_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
                <text x=\"" . $w_unit_a * $i - 5 . "\" y=\"" . $h_unit * 3/2 . "\" font-weight=\"bold\" font-size=\"16\" >
                    " . $a * $i . "
                </text>
                ";
        }
        // 外枠
        $plot_con_e .= "<rect x=\"0\" y=\"" . $h_unit * 2 . "\" width=\"" . $width - $w_margin . "\" height=\"" . $h_unit . "\" fill=\"transparent\" stroke=\"black\"/>";
        $plot_con_e .= "<rect x=\"0\" y=\"" . $h_unit * 2 . "\" width=\"" . $w_unit_b . "\" height=\"" . $h_unit . "\" fill=\"red\" fill-opacity=\"0.2\" stroke=\"black\"/>";
        // $bごとの目盛り
        for ($i = 1; $i <= ($lcm / $b); $i++) {
            $plot_con_e .= "
                <line x1=\"" . $w_unit_b * $i . "\" y1=\"" . $h_unit * 2 . "\" x2 =\"" . $w_unit_b * $i . "\" y2=\"" . $h_unit * 3 . "\" stroke=\"black\" stroke-width=\"2\"/>
                <text x=\"" . $w_unit_b * $i - 5 . "\" y=\"" . $h_unit * (3 + 1/2) . "\" font-weight=\"bold\" font-size=\"16\" >
                    " . $b * $i . "
                </text>
                ";
        }
        // 外枠
        $plot_con_e .= "<rect x=\"0\" y=\"" . $h_unit * 4 . "\" width=\"" . $width - $w_margin . "\" height=\"" . $h_unit . "\" fill=\"transparent\" stroke=\"black\"/>";
        $plot_con_e .= "<rect x=\"0\" y=\"" . $h_unit * 4 . "\" width=\"" . $w_unit_c . "\" height=\"" . $h_unit . "\" fill=\"green\" fill-opacity=\"0.2\" stroke=\"black\"/>";
        // $cごとの目盛り
        for ($i = 1; $i <= ($lcm / $c); $i++) {
            $plot_con_e .= "
                <line x1=\"" . $w_unit_c * $i . "\" y1=\"" . $h_unit * 4 . "\" x2 =\"" . $w_unit_c * $i . "\" y2=\"" . $h_unit * 5 . "\" stroke=\"black\" stroke-width=\"2\"/>
                <text x=\"" . $w_unit_c * $i - 5 . "\" y=\"" . $h_unit * (5 + 1/2) . "\" font-weight=\"bold\" font-size=\"16\" >
                    " . $c * $i . "
                </text>
                ";
        }

        $questions = [
            [
                'q_type' => 3,
                'q' => "<p class=\"leading-[3] mt-4 text-xl\">
                            {$a}, {$b}, {$c} の最小公倍数を答えなさい。
                        </p>",
                'a_type' => 2,
                'a' => $lcm,
                'e_type' => 7,
                'e' => "<div class=\"text-xl leading-[2] mb-4\">
                            " . $data[$idx]['exp'] . "
                        </div>",
            ],
        ];
        $q_idx = rand(0, count($questions)-1);
        $question = $questions[$q_idx];
        $unitname = "⇗公倍数";
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    }

    // 帯分数⇔仮分数
    public function mixed_number(Request $request) {
        // 帯分数の整数部分
        $integer = rand(1, 9);

        // 帯分数の分数部分
        $deno_seed = rand(2, 9);
        $nume_seed = rand(1, $deno_seed - 1);

        // 帯分数の分数部分を既約分数にする
        $fraction = $this->simplify_fraction($nume_seed, $deno_seed);
        $numerator = $fraction['numerator'];
        $denominator = $fraction['denominator'];

        // 仮分数の分子
        $imp_nume = $integer * $denominator + $numerator;

        // 文字列
        $improper_str = $this->fracnum_to_str($imp_nume, $denominator, "", 1);  // 仮分数
        $mixed_str = $integer . $this->fracnum_to_str($numerator, $denominator, "", 1); // 帯分数

        // グラフの最大値取得
        $plot_max = $integer + 1;
        // $plot_max = ceil($ans_frac['numerator'] / $ans_frac['denominator']);
        $n_split = $plot_max * $denominator;    // グラフの分割数

        // グラフ描画用
        $width = 700;    //viewportの大きさ
        $h_unit = 30;   // 帯グラフ１段分の高さ
        $height = $h_unit * 2;
        $w_margin = 50;

        $w_unit = ($width - $w_margin) / $n_split;

        $plot_par_e = [
            'width' => $width,
            'height' => $height,
        ];

        // 帯を作る
        $plot_con_e = "";
        // 外枠
        $plot_con_e .= "<rect x=\"0\" y=\"" . 0 . "\" width=\"" . $width - $w_margin . "\" height=\"" . $h_unit . "\" fill=\"transparent\" stroke=\"black\"/>";
        // 区切り線を引く
        for ($i = 0; $i <= $n_split; $i++) {
            $plot_con_e .= "<line x1=\"" . $i*$w_unit . "\" y1=\"" . 0 . "\" x2 =\"" . $i*$w_unit . "\" y2=\"" . $h_unit . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
        }
        // 整数値の目盛り
        for ($i = 1; $i <= $plot_max; $i++) {
            $plot_con_e .= "
                <line x1=\"" . (($width - $w_margin) / $plot_max) * $i . "\" y1=\"" . 0 . "\" x2 =\"" . (($width - $w_margin) / $plot_max) * $i . "\" y2=\"" . $h_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
                <text x=\"" . (($width - $w_margin) / $plot_max) * $i - 5 . "\" y=\"" . $h_unit * 3/2 . "\" font-weight=\"bold\" font-size=\"16\" >
                    {$i}
                </text>
                ";
        }
        // 値の幅だけ赤くする。
        $plot_con_e .= "<rect x=\"0\" y=\"" . 0 . "\" width=\"" . $w_unit * $imp_nume . "\" height=\"" . $h_unit . "\" fill=\"red\" fill-opacity=\"0.2\"/>";

        $questions = [
            [
                'q_type' => 3,
                'q' => "<p class=\"leading-[3] mt-4\">
                            \(\displaystyle {$improper_str}\) <span class=\"text-2xl\">を帯分数に直しなさい。
                        </p>",
                'a_type' => 2,
                'a' => $mixed_str,
                'e_type' => 7,
                'e' => "<div class=\"text-xl leading-[3] mb-4\">
                            $$
                                {$improper_str}
                                    = \\frac{\," . $integer * $denominator . " + {$numerator}\,}{{$denominator}}
                                    = \\frac{\," . $integer * $denominator . "\,}{{$denominator}} + \\frac{{$numerator}}{\,{$denominator}\,}
                                    = $integer + \\frac{{$numerator}}{\,{$denominator}\,}
                                    = {$mixed_str}
                            $$
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"leading-[3] mt-4\">
                            \(\displaystyle {$mixed_str}\) <span class=\"text-2xl\">を仮分数に直しなさい。
                        </p>",
                'a_type' => 2,
                'a' => $improper_str,
                'e_type' => 7,
                'e' => "<div class=\"text-xl leading-[3] mb-4\">
                            $$
                                {$mixed_str}
                                    = $integer + \\frac{{$numerator}}{\,{$denominator}\,}
                                    = \\frac{\," . $integer * $denominator . "\,}{{$denominator}} + \\frac{{$numerator}}{\,{$denominator}\,}
                                    = \\frac{\," . $integer * $denominator . " + {$numerator}\,}{{$denominator}}
                                    = {$improper_str}
                            $$
                        </div>",
            ],
        ];
        // $q_idx = rand(0, count($questions)-1);
        // $question = $questions[$q_idx];

        // チェックボックスの値を取得。
        $flag1 = $request->boolean('flag1');    // 基礎
        $flag2 = $request->boolean('flag2');    // 単位変換
        $flags = ['flag1' => '⇒帯', 'flag2' => '⇒仮'];
        if ($flag1 == true && $flag2 == false) {
            $question = $questions[0];
        } else if ($flag1 == false && $flag2 == true) {
            $question = $questions[1];
        } else {
            $q_index = rand(0,count($questions)-1);
            $question = $questions[$q_index];
        }
        $subject = "custom";    // カスタムの選択ができることを blade に伝える。
        $unitname = "帯分数⇔仮分数";
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e','subject','flags'));
    }

    // 単位変換
    public function math_unit_conversion(Request $request) {
        $a = rand(2, 9);
        $a10 = 10 * $a;
        $a100 = 100 * $a;
        $x = 10 * rand(101, 950);
        $y = rand(11, 89);

        /*** 接頭語の表（解説用）***/
        $unit_table = "<p class=\"mt-4 font-bold\">倍率を表す記号（接頭語）の表</p>
                    <table class=\"border-collapse border border-gray-400 mx-auto table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\">読み</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\">ミリ</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\">センチ</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\">デシ</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\"></td>
                            <td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\">デカ</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\">ヘクト</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\">キロ</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\">表記</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\">m</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\">c</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\">d</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\"></td>
                            <td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\">da</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\">h</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-5 py-0 w-24\">k</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 bg-gray-200 px-0 py-0 w-24\">倍率</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-0 py-0 w-24\">× 0.001</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-0 py-0 w-24\">× 0.01</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-0 py-0 w-24\">× 0.1</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-0 py-0 w-24\">× 1</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-0 py-0 w-24\">× 10</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-0 py-0 w-24\">× 100</td>
                            <td class=\"border border-gray-400 bg-gray-200 px-0 py-0 w-24\">× 1000</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 p-5 w-24\">長さ[m]</td>
                            <td class=\"border border-gray-400 p-5 w-24\">1mm</td>
                            <td class=\"border border-gray-400 p-5 w-24\">1cm</td>
                            <td class=\"border border-gray-400 p-5 w-24\"></td>
                            <td class=\"border border-gray-400 p-5 w-24\">1m</td>
                            <td class=\"border border-gray-400 p-5 w-24\"></td>
                            <td class=\"border border-gray-400 p-5 w-24\"></td>
                            <td class=\"border border-gray-400 p-5 w-24\">1km</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 p-5 w-24\">重さ[g]</td>
                            <td class=\"border border-gray-400 p-5 w-24\">1mg</td>
                            <td class=\"border border-gray-400 p-5 w-24\"></td>
                            <td class=\"border border-gray-400 p-5 w-24\"></td>
                            <td class=\"border border-gray-400 p-5 w-24\">1g</td>
                            <td class=\"border border-gray-400 p-5 w-24\"></td>
                            <td class=\"border border-gray-400 p-5 w-24\"></td>
                            <td class=\"border border-gray-400 p-5 w-24\">1kg</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 p-5 w-24\">容積[L]</td>
                            <td class=\"border border-gray-400 p-5 w-24\">1mL</td>
                            <td class=\"border border-gray-400 p-5 w-24\"></td>
                            <td class=\"border border-gray-400 p-5 w-24\">1dL</td>
                            <td class=\"border border-gray-400 p-5 w-24\">1L</td>
                            <td class=\"border border-gray-400 p-5 w-24\"></td>
                            <td class=\"border border-gray-400 p-5 w-24\"></td>
                            <td class=\"border border-gray-400 p-5 w-24\">1kL</td>
                        </tr>
                    </table>
                    <p>その他の接頭語はこちら → <a href=\"https://unit.aist.go.jp/nmij/library/SI_prefixes/\" target=\"_blank\" class=\"font-bold text-blue-600\">計量標準総合センター</a></p>
                    ";


        $questions = [
            [
                'q_type' => 3,
                'q' => "{$a10} cm は何 m か。",
                'a_type' => 3,
                'a' => "0.{$a} m",
                'e_type' => 7,
                'e' => "<p>1 cm = 0.01 m なので、{$a10} cm = {$a10} × (1 cm) = {$a10} × (0.01 m) = 0.{$a} m。</p>",
            ],
            [
                'q_type' => 3,
                'q' => $y * 0.1 . " cm は何 mm か。",
                'a_type' => 3,
                'a' => "{$y} mm",
                'e_type' => 7,
                'e' => "<p>1 cm = 10 mm なので、" . $y * 0.1 . " cm = " . $y * 0.1 . " × (1 cm) = " . $y * 0.1 . " × (10 mm) = {$y} mm。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "{$a} dL は何 L か。",
                'a_type' => 3,
                'a' => "0.{$a} L",
                'e_type' => 7,
                'e' => "<p>1 dL = 0.1 L なので、{$a} dL = {$a} × (1 dL) = {$a} × (0.1 L) = 0.{$a} L。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "{$x} g は何 kg か。",
                'a_type' => 3,
                'a' => $x * 0.001 . " kg",
                'e_type' => 3,
                'e' => "<p>1 g = 0.001 kg なので、{$x} g = {$x} × (1 g) = {$x} × (0.001 kg) = " . $x * 0.001 . " kg。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "1 cm は何 m か。",
                'a_type' => 3,
                'a' => "0.01 m",
                'e_type' => 3,
                'e' => "<p>c（センチ）は 0.01倍を意味する。1 m = 100 cm から考えてもよい。</p>"
                    . $unit_table,
            ],
            [
                'q_type' => 3,
                'q' => "1 mm は何 m か。",
                'a_type' => 3,
                'a' => "0.001 m",
                'e_type' => 3,
                'e' => "<p>m（ミリ）は 0.001倍を意味する。1 m = 1000 mm から考えてもよい。</p>"
                    . $unit_table,
            ],
            [
                'q_type' => 3,
                'q' => "1 kg は何 g か。",
                'a_type' => 3,
                'a' => "1000 g",
                'e_type' => 3,
                'e' => "<p>k（キロ）は 1000倍を意味する。1 km = 1000 m も同様。</p>"
                    . $unit_table,
            ],
            [
                'q_type' => 3,
                'q' => "1 dL は何 L か。",
                'a_type' => 3,
                'a' => "0.1 L",
                'e_type' => 3,
                'e' => "<p>d（デシ）は 0.1倍を意味する。容積の単位は cm\(^3\) も使うので、1 mL = 1 cm\(^3\) も覚えておくこと。</p>
                        <p>200 mL（= 2 dL） の紙パックが 5 つで、1 L（= 10 dL）の牛乳パックの容量に等しくなる。</p>"
                    . $unit_table,
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        // チェックボックスの値を取得。
        $flag1 = $request->boolean('flag1');    // 定義
        $flag2 = $request->boolean('flag2');    // 単位変換
        $flags = ['flag1' => '定義', 'flag2' => '換算'];
        if ($flag1 == true && $flag2 == false) {
            $q_index = rand(4, 7);
            $question = $questions[$q_index];
        } else if ($flag1 == false && $flag2 == true) {
            $q_index = rand(0, 3);
            $question = $questions[$q_index];
        } else {
            $q_index = rand(0,count($questions)-1);
            $question = $questions[$q_index];
        }

        // グラフ描画用
        $width = 550;    //viewportの大きさ
        $height = 30;
        $w_margin = 50;

        $plot_par_e = [
            'width' => $width,
            'height' => $height,
        ];

        $plot_con_e = "";
        // 問１～３なら帯グラフを作成。
        if($q_index < 3) {
            $graph_para = [
                ['div' => 100, 'xunit' => ($width - $w_margin) / 100, 'n' => $a10, 'val' => $a10 . ' cm', 'max' => '1 m'],
                ['div' => 100, 'xunit' => ($width - $w_margin) / 100, 'n' => $y, 'val' => 0.1 * $y . ' cm', 'max' => '10 cm'],
                ['div' => 10, 'xunit' => ($width - $w_margin) / 10, 'n' => $a, 'val' => $a . ' dL', 'max' => '1 L'],
            ];

            // 帯を作る
            $plot_con_e = "<rect x=\"0\" y=\"0\" width=\"" . $width - $w_margin . "\" height=\"{$height}\" fill=\"transparent\" stroke=\"black\"/>
                            <rect x=\"0\" y=\"0\" width=\"" . $graph_para[$q_index]['n'] * $graph_para[$q_index]['xunit'] . "\" height=\"{$height}\" fill=\"blue\" fill-opacity=\"0.2\"/>
                            <text x=\"" . $graph_para[$q_index]['n'] * $graph_para[$q_index]['xunit'] . "\" y=\"" . $height / 2 . "\" font-weight=\"bold\" font-size=\"16\" >
                                {$graph_para[$q_index]['val']}
                            </text>
                            <text x=\"" . ($width - $w_margin) . "\" y=\"" . $height / 2 . "\" font-weight=\"bold\" font-size=\"16\" >
                                {$graph_para[$q_index]['max']}
                            </text>";
            // 区切り線を引く
            for ($i = 0; $i <= $graph_para[$q_index]['div']; $i++) {
                $plot_con_e .= "<line x1=\"" . $i*$graph_para[$q_index]['xunit'] . "\" y1=\"0\" x2 =\"" . $i*$graph_para[$q_index]['xunit'] . "\" y2=\"{$height}\" stroke=\"black\" stroke-width=\"0.4\"/>";
            }
            // 中央（５割）のラインを太く
            $plot_con_e .= "<line x1=\"" . ($width - $w_margin) / 2 . "\" y1=\"0\" x2 =\"" . ($width - $w_margin) / 2 . "\" y2=\"{$height}\" stroke=\"black\" stroke-width=\"2\"/>";
        }

        $subject = "custom";    // カスタムの選択ができることを blade に伝える。
        $unitname = "単位変換";
        return view('workbook.unit_template', compact('unitname','question','subject','flags','plot_par_e','plot_con_e'));
    }

    // 割合
    public function ratio1() {
        $num = 10 * rand(1, 20);
        $wari = rand(1, 9); //割
        $waribiki = 10 - $wari;     //例：6割＝4割引
        $bu = rand(1, 9); //分
        $per_array = [1, 2, 4, 5, 10, 12, 20, 25, 50, 80];  // % の候補
        $per_idx = array_rand($per_array);
        $per = $per_array[$per_idx];
        $val1 = $num * (0.1 * $wari); 
        $val2 = $num * (0.01 * $bu);
        $val_waribiki = $num * (1 - 0.1 * $wari);
        $val_1wari = $num * 0.1;
        $val_1bu = $num * 0.01;
        $val_1per = $num * 0.01;
        $val_per = $num * 0.01 * $per;
        $val_per2 = 0.01 * $per;

        // グラフ描画用
        $width = 550;    //viewportの大きさ
        $height = 30;
        $w_margin = 50;

        $graph_para = [
            ['div' => 10, 'xunit' => ($width - $w_margin) / 10, 'n' => $wari, 'val' => $val1],
            ['div' => 100, 'xunit' => ($width - $w_margin) / 100, 'n' => $bu, 'val' => $val2],
            ['div' => 100, 'xunit' => ($width - $w_margin) / 100, 'n' => $per, 'val' => $val_per],
            ['div' => 10, 'xunit' => ($width - $w_margin) / 10, 'n' => 10 - $wari, 'val' => $val_waribiki],
        ];
        $q_index = rand(0,count($graph_para)-1);

        $plot_par_e = [
            'width' => $width,
            'height' => $height,
        ];

        // 帯を作る
        $plot_con_e = "<rect x=\"0\" y=\"0\" width=\"" . $width - $w_margin . "\" height=\"{$height}\" fill=\"transparent\" stroke=\"black\"/>
                        <rect x=\"0\" y=\"0\" width=\"" . $graph_para[$q_index]['n'] * $graph_para[$q_index]['xunit'] . "\" height=\"{$height}\" fill=\"blue\" fill-opacity=\"0.2\"/>
                        <text x=\"" . $graph_para[$q_index]['n'] * $graph_para[$q_index]['xunit'] . "\" y=\"" . $height / 2 . "\" font-weight=\"bold\" font-size=\"16\" >
                            {$graph_para[$q_index]['val']}
                        </text>
                        <text x=\"" . ($width - $w_margin) . "\" y=\"" . $height / 2 . "\" font-weight=\"bold\" font-size=\"16\" >
                            {$num}
                        </text>";
        // 区切り線を引く
        for ($i = 0; $i <= $graph_para[$q_index]['div']; $i++) {
            $plot_con_e .= "<line x1=\"" . $i*$graph_para[$q_index]['xunit'] . "\" y1=\"0\" x2 =\"" . $i*$graph_para[$q_index]['xunit'] . "\" y2=\"{$height}\" stroke=\"black\" stroke-width=\"0.4\"/>";
        }
        // 中央（５割）のラインを太く
        $plot_con_e .= "<line x1=\"" . ($width - $w_margin) / 2 . "\" y1=\"0\" x2 =\"" . ($width - $w_margin) / 2 . "\" y2=\"{$height}\" stroke=\"black\" stroke-width=\"2\"/>";

        $questions = [
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl m-4\">{$num} の {$wari} 割はいくつか。</p>",
                'a_type' => 1,
                'a' => "{$val1}",
                'e_type' => 7,
                'e' => "<div>
                            <p>\(\displaystyle {$wari}\,割は\,0.{$wari}\\left(=\\frac{{$wari}}{\,10\,} \\right)倍なので、{$num}\,\\times\,0.{$wari} = {$val1}.\)</p>
                            <p>\(\displaystyle {$num}\,の\,1\,割（0.1倍）が\,{$val_1wari}\,なので、{$val_1wari}\,\\times{$wari} = {$val1}\,と計算してもよい.\)</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl m-4\">{$num} の {$bu} 分（ぶ）はいくつか。</p>",
                'a_type' => 1,
                'a' => "{$val2}",
                'e_type' => 7,
                'e' => "<div>
                            <p>\(\displaystyle {$bu}\,分は\,0.0{$bu}\\left(=\\frac{{$bu}}{\,100\,} \\right)倍なので、{$num}\,\\times\,0.0{$bu} = {$val2}.\)</p>
                            <p>\(\displaystyle {$num}\,の\,1\,分（0.01倍）が\,{$val_1bu}\,なので、{$val_1bu}\,\\times{$bu} = {$val2}\,と計算してもよい.\)</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl m-4\">{$num} の {$per} % はいくつか。</p>",
                'a_type' => 1,
                'a' => "{$val_per}",
                'e_type' => 7,
                'e' => "<div>
                            <p>\(\displaystyle {$per}\,\%\,は\,{$val_per2}\\left(=\\frac{{$per}}{\,100\,} \\right)\,倍なので、{$num}\,\\times{$val_per2} = {$val_per}.\)</p>
                            <p>\(\displaystyle {$num}\,の\,1\,\%（0.01倍）が\,{$val_1per}\,なので、{$val_1per}\,\\times{$per} = {$val_per}\,と計算してもよい.\)</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl m-4\">{$num} の {$wari} 割引はいくつか。</p>",
                'a_type' => 1,
                'a' => "{$val_waribiki}",
                'e_type' => 7,
                'e' => "<div>
                            <p>\(\displaystyle {$wari}\,割は\,0.{$wari}\\left(=\\frac{{$wari}}{\,10\,} \\right)倍なので、{$num}\,\\times\,0.{$wari} = {$val1}.\)</p>
                            <p>\(これをもとの値から割り引くと、{$num} - {$val1} = {$val_waribiki}.\)</p>
                            <p>\(また、{$wari}\,割引はもとの値の{$waribiki}\,割と同じなので、{$num} \\times 0.{$waribiki} = {$val_waribiki}\,と計算してもよい.\)</p>
                        </div>",
            ],
        ];
        $question = $questions[$q_index];
        $unitname = "割合";
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    }

    // 約分
    public function reduction_of_fraction(Request $request) {
        // 変数
        $primes = $this->get_primes(2, 9);
        $mul = rand(2, 9);
        $numerator = $primes[0] * $mul;
        $denominator = $primes[1] * $mul;

        // グラフ描画用
        $width = 300;    //viewportの大きさ
        $height = 100;
        $xunit = [
            $width / $denominator,
            $width / $primes[1],
        ];

        $plot_par_e = [
            'width' => $width,
            'height' => $height,
        ];

        $plot_con_e = "";
        // 約分前の帯
        for ($i = 0; $i <= $denominator; $i++) {
            $plot_con_e .= "<line x1=\"" . $i*$xunit[0] . "\" y1=\"0\" x2 =\"" . $i*$xunit[0] . "\" y2=\"" . $height / 3 . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
        }
        $plot_con_e .= "<rect x=\"0\" y=\"0\" width=\"{$width}\" height=\"" . $height / 3 . "\" fill=\"transparent\" stroke=\"black\"/>";
        $plot_con_e .= "<rect x=\"0\" y=\"0\" width=\"" . $numerator * $xunit[0] . "\" height=\"" . $height / 3 . "\" fill=\"blue\" fill-opacity=\"0.2\"/>";
        // 約分後の帯
        for ($i = 0; $i <= $primes[1]; $i++) {
            $plot_con_e .= "<line x1=\"" . $i*$xunit[1] . "\" y1=\"" . 2 * $height / 3 . "\" x2 =\"" . $i*$xunit[1] . "\" y2=\"" . $height . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
        }
        $plot_con_e .= "<rect x=\"0\" y=\"" . 2 * $height / 3 . "\" width=\"{$width}\" height=\"" . $height / 3 . "\" fill=\"transparent\" stroke=\"black\"/>";
        $plot_con_e .= "<rect x=\"0\" y=\"" . 2 * $height / 3 . "\" width=\"" . $numerator * $xunit[0] . "\" height=\"" . $height / 3 . "\" fill=\"blue\" fill-opacity=\"0.2\"/>";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>約分しなさい。</p>
                        $$\\frac{\,{$numerator}\,}{\,{$denominator}\,}$$",
                'a_type' => 2,
                'a' => "\\frac{\,{$primes[0]}\,}{\,{$primes[1]}\,}",
                'e_type' => 7,
                'e' => "<p>{$mul} で約分すると、
                        \(\displaystyle \\frac{\,{$numerator}\,}{\,{$denominator}\,}
                            = \\frac{\,\cancel{{$numerator}}^{$primes[0]}\,}{\,\cancel{{$denominator}}_{$primes[1]}\,}
                            = \\frac{\,{$primes[0]}\,}{\,{$primes[1]}\,} \)</p>
                        <p class=\"mb-4\">下の図のように、
                            \(\displaystyle \\frac{\,{$numerator}\,}{\,{$denominator}\,}
                            = \\frac{\,{$primes[0]}\,}{\,{$primes[1]}\,} \)
                             であり、大きさは変わらない。</p>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "約分";
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    }

    // 分数の和
    public function fraction_add_sub(Request $request) {
        // x1 の生成
        $numerator_samples = [1, 2, 3, 5];
        $denominator_samples = [2, 3, 4, 6];
        $numerator1 = $numerator_samples[rand(0, count($numerator_samples)-1)];
        $denominator1 = $denominator_samples[rand(0, count($denominator_samples)-1)];
        // 約分して整数にならないようにする。
        while ($numerator1 % $denominator1 == 0) {
            $denominator1 = $denominator_samples[rand(0, count($denominator_samples)-1)];
        }
        // x2 の生成
        $numerator2 = $numerator_samples[rand(0, count($numerator_samples)-1)];
        $denominator2 = $denominator_samples[rand(0, count($denominator_samples)-1)];
        // 約分して整数にならないようにする。
        while ($numerator2 % $denominator2 == 0) {
            $denominator2 = $denominator_samples[rand(0, count($denominator_samples)-1)];
        }

        // 既約分数にする
        $x1 = $this->simplify_fraction($numerator1, $denominator1);
        $x2 = $this->simplify_fraction($numerator2, $denominator2);

        // 文字列（分数の形）
        $x1_str = $this->fracnum_to_str($numerator1, $denominator1, "", 1);
        $x2_str = $this->fracnum_to_str($numerator2, $denominator2, "", 1);

        // 最小公倍数の取得
        $lcm = $this->lcm($x1['denominator'], $x2['denominator']);

        // 倍数
        $mul_x1 = $lcm / $x1['denominator'];
        $mul_x2 = $lcm / $x2['denominator'];

        // 解
        $ans_frac = $this->simplify_fraction($x1['numerator'] * $mul_x1 + $x2['numerator'] * $mul_x2, $lcm);
        $ans_str = $this->fracnum_to_str($x1['numerator'] * $mul_x1 + $x2['numerator'] * $mul_x2, $lcm, "", 1);

        // グラフの最大値取得
        $plot_max = ceil($ans_frac['numerator'] / $ans_frac['denominator']);
        $n_split = $plot_max * $lcm;    // グラフの分割数

        // 解説文
        $e_add_str1 = ($x1['denominator'] == $x2['denominator'])
                        ? ""
                        : "\(=\) <span class=\"text-red-500\">\(\displaystyle \\frac{\," . $x1['numerator'] * $mul_x1 . "\,}{\,{$lcm}\,} \)</span>
                            \(+\) <span class=\"text-blue-700\">\(\displaystyle \\frac{\," . $x2['numerator'] * $mul_x2 . "\,}{\,{$lcm}\,} \)</span>";
        $e_add_str2 = ($ans_frac['denominator'] != $lcm) ? " = {$ans_str}" : "";
        $e_str = "<p>分母 {$x1['denominator']}、{$x2['denominator']} の最小公倍数は {$lcm} なので、{$lcm} で通分してから足す。</p>
                <p><span class=\"text-red-500\">\(\displaystyle {$x1_str}\)</span>
                    \(+\) <span class=\"text-blue-700\">\(\displaystyle {$x2_str}\)</span>
                    " . $e_add_str1 . "
                    \(\displaystyle = \\frac{\," . ($x1['numerator'] * $mul_x1) + ($x2['numerator'] * $mul_x2) . "\,}{\,{$lcm}\,}
                    " . $e_add_str2 . "\)
                </p>";

        $day = rand(2, 10);
        $hour = 24 * $day;

        // グラフ描画用
        $width = 700;    //viewportの大きさ
        $h_unit = 30;   // 帯グラフ１段分の高さ
        $height = $h_unit * 12;
        // $height = $h_unit * 11; //３段＋２段（行間）＋３段＋２段（行間）＋１段
        $w_margin = 50;

        $w_unit = ($width - $w_margin) / $n_split;

        $plot_par_e = [
            'width' => $width,
            'height' => $height,
        ];

        // 帯を作る
        $plot_con_e = "";
        // x1とx2の分母が初めから同じなら、細分化するグラフは不要
        if ($x1['denominator'] === $x2['denominator']) {
            $steps_x1 = [1];  // x1のグラフを描く段
            $steps_x2 = [3];  // x2のグラフを描く段
            $steps_sum = [6];  // 合計のグラフを描く段
        } else {
            $steps_x1 = [1, 6];  // x1のグラフを描く段
            $steps_x2 = [3, 8];  // x2のグラフを描く段
            $steps_sum = [11];  // 合計のグラフを描く段
        }
        // dd($x1['denominator'] . "," . $x2['denominator'] . "," . $steps_sum[0]);
        for ($j = 1; $j <= 12; $j++) {
            // グラフを描く段
            if(in_array($j, array_merge($steps_x1, $steps_x2, $steps_sum))) {
                // 外枠
                $plot_con_e .= "<rect x=\"0\" y=\"" . $h_unit * ($j - 1) . "\" width=\"" . $width - $w_margin . "\" height=\"" . $h_unit . "\" fill=\"transparent\" stroke=\"black\"/>";
                // 区切り線を引く
                if ($j === 1) {
                    $n_split_var = $plot_max * $x1['denominator'];
                } elseif ($j === 3) {
                    $n_split_var = $plot_max * $x2['denominator'];
                } else {
                    $n_split_var = $n_split;
                }
                $w_unit_var = ($width - $w_margin) / $n_split_var;
                for ($i = 0; $i <= $n_split_var; $i++) {
                    $plot_con_e .= "<line x1=\"" . $i*$w_unit_var . "\" y1=\"" . $h_unit * ($j - 1) . "\" x2 =\"" . $i*$w_unit_var . "\" y2=\"" . $h_unit * $j . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
                }
                // 整数値の目盛り
                for ($i = 1; $i <= $plot_max; $i++) {
                    $plot_con_e .= "
                        <line x1=\"" . (($width - $w_margin) / $plot_max) * $i . "\" y1=\"" . $h_unit * ($j - 1) . "\" x2 =\"" . (($width - $w_margin) / $plot_max) * $i . "\" y2=\"" . $h_unit * $j . "\" stroke=\"black\" stroke-width=\"2\"/>
                        <text x=\"" . (($width - $w_margin) / $plot_max) * $i - 5 . "\" y=\"" . $h_unit * ($j + 1/2) . "\" font-weight=\"bold\" font-size=\"16\" >
                            {$i}
                        </text>
                        ";
                }
            }
            // x1のグラフを描く段には、x1の値の幅だけ赤くする。
            if(in_array($j, $steps_x1)) {
                $plot_con_e .= "<rect x=\"0\" y=\"" . $h_unit * ($j - 1) . "\" width=\"" . $w_unit * ($x1['numerator'] * $mul_x1) . "\" height=\"" . $h_unit . "\" fill=\"red\" fill-opacity=\"0.2\"/>";
            }
            // x2のグラフを描く段には、x2の値の幅だけ青くする。
            if(in_array($j, $steps_x2)) {
                $plot_con_e .= "<rect x=\"0\" y=\"" . $h_unit * ($j - 1) . "\" width=\"" . $w_unit * ($x2['numerator'] * $mul_x2) . "\" height=\"" . $h_unit . "\" fill=\"blue\" fill-opacity=\"0.2\"/>";
            }
            // 合計のグラフを描く段
            if(in_array($j, $steps_sum)) {
                $plot_con_e .= "<rect x=\"0\" y=\"" . $h_unit * ($j - 1) . "\" width=\"" . $w_unit * ($x1['numerator'] * $mul_x1) . "\" height=\"" . $h_unit . "\" fill=\"red\" fill-opacity=\"0.2\"/>";
                $plot_con_e .= "<rect x=\"" . $w_unit * ($x1['numerator'] * $mul_x1) . "\" y=\"" . $h_unit * ($j - 1) . "\" width=\"" . $w_unit * ($x2['numerator'] * $mul_x2) . "\" height=\"" . $h_unit . "\" fill=\"blue\" fill-opacity=\"0.2\"/>";
            }
        }

        $question = [
            'q_type' => 3,
            'q' => "<p class=\"text-2xl leading-[3]\">次の計算をしなさい。</p>
                    $$ {$x1_str} + {$x2_str} $$"
                    ,
            'a_type' => 2,
            'a' => $ans_str,
            'e_type' => 7,
            'e' => "<div class=\"text-xl leading-[3] mb-4\">{$e_str}</div>",
        ];

        $unitname = "分数の和";
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    }

    // 式の選択（小数）
    public function select_eq_decimal() {
        $a = 0.3 * rand(1, 9);
        $b = 0.3 * rand(1, 9);
        $n = rand(2, 9);
        
        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の値を求めるための<span class=\"underline\">計算式</span>を答えなさい。</p>
                        <p class=\"text-xl\">{$a} の {$b} 倍はいくつか。<p>",
                'a_type' => 1,
                'a' => "{$a} × {$b}",
                'e_type' => 1,
                'e' => "2 の 3 倍はいくつかを考えると、計算式は 2 × 3。小数も同様に考えればよい。",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の値を求めるための<span class=\"underline\">計算式</span>を答えなさい。</p>
                        <p class=\"text-xl\">{$a} は {$b} の何倍か。<p>",
                'a_type' => 1,
                'a' => "{$a} ÷ {$b}",
                'e_type' => 3,
                'e' => "<div class=\"pl-5 text-left\">
                            <ul class=\"list-desc\">
                                <li>6 は 2 の何倍かを考えると、計算式は 6 ÷ 2。小数も同様に考えればよい。</li>
                                <li>小さい数を大きい数でわることもある（2 ÷ 6 など）。慣れておくこと。</li>
                            </ul>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の値を求めるための<span class=\"underline\">計算式</span>を答えなさい。</p>
                        <p class=\"text-xl\">ジュースを {$n} 人に {$a} L ずつ配るためには、何 L 必要か。<p>",
                'a_type' => 1,
                'a' => "{$n} × {$a}",
                'e_type' => 1,
                'e' => "ジュースを 5 人に 2 L ずつ配ることを考えると、必要な量の計算式は 5 × 2。小数も同様に考えればよい。",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の値を求めるための<span class=\"underline\">計算式</span>を答えなさい。</p>
                        <p class=\"text-xl\">{$a} L のジュースを {$n} 人で同じ量ずつ分けると、一人分は何 L か。<p>",
                'a_type' => 1,
                'a' => "{$a} ÷ {$n}",
                'e_type' => 1,
                'e' => "8 L のジュースを 4 人で分けることを考えると、一人分の計算式は 8 ÷ 4。小数も同様に考えればよい。",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "式の選択（小数）";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 3.14倍＋3.14倍
    public function mul314plus() {
        $n_arr = [2, 3, 4, 6, 7];
        $idx = rand(0, count($n_arr)-1);
        $a = $n_arr[$idx];
        $idx = rand(0, count($n_arr)-1);
        $b = $n_arr[$idx];
        while($a == $b) {
            $idx = rand(0, count($n_arr)-1);
            $b = $n_arr[$idx];
        }
        $ans = ($a + $b) * 3.14;

        // 解説
        $exp = "<p>似たような計算例として ({$a} × 5) + ({$b} × 5) を考えると、次のように表せます。</p>
            <p class=\"leading-[2]\">";
        for ($i = 0; $i < $a - 1; $i++) {
            $exp .= "☺　　";
        }
        $exp .= "☺　　　　　　";
        for ($i = 0; $i < $b - 1; $i++) {
            $exp .= "☺　　";
        }
        $exp .= "☺</p>";

        for ($j = 0; $j < 4; $j++) {
            $exp .= "<p class=\"leading-[2]\">";
            for ($i = 0; $i < $a - 1; $i++) {
                $exp .= "○　　";
            }
            $exp .= "○　　　　　　";
            for ($i = 0; $i < $b - 1; $i++) {
                $exp .= "○　　";
            }
            $exp .= "○</p>";
        }
        $exp .= "<p>これは次のように、 5 × ({$a} + {$b}) = 5 × " . $a + $b . " を考えるのと同じです。</p>";
        for ($j = 0; $j < 5; $j++) {
            $exp .= "<p class=\"leading-[2]\">☺　　";
            for ($i = 0; $i < $a - 2; $i++) {
                $exp .= "○　　";
            }
            $exp .= "○　　　　　　";
            for ($i = 0; $i < $b - 1; $i++) {
                $exp .= "○　　";
            }
            $exp .= "○</p>";
        }
        $exp .= "<p>同じように、({$a} × 3.14) + ({$b} × 3.14) = ({$a} + {$b}) × 3.14 が成り立ちます。</p>
                <p>よって、({$a} × 3.14) + ({$b} × 3.14) = " . $a + $b . " × 3.14 = {$ans}。</p>
                <p class=\"underline\">このように計算すると、3.14 を含む計算は 1 回で済みます。</p>";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の計算をしなさい。（目標解答時間：30秒）</p>
                        <p>\(({$a} \\times 3.14) + ({$b} \\times 3.14)\)</p>",
                'a_type' => 2,
                'a' => "{$ans}",
                'e_type' => 3,
                'e' => "{$exp}",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "3.14倍 + 3.14倍";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 速さ
    public function velocity(Request $request) {
        // 基礎
        $v = rand(2, 9);    // m/s
        $t = rand(3, 9);    // s
        $d = $v * $t;   // m

        // 単位変換
        $v_mm = $v * 60; // m/min
        $v_km = $v_mm / 1000; // km/min

        $v_km2 = rand(2, 9);    //km/min
        $v_kh2 = $v_km2 * 60; // km/h

        $v_kh3 = 18 * rand(1, 20);   // km/h
        $v_ms3 = $v_kh3 * 1000 / 3600;   // m/s

        // グラフ描画用
        $width = 400;    //viewportの大きさ
        $height = 100;
        $w_margin = 50;
        $xunit = ($width - $w_margin) * ($v / $d);

        $plot_par_e = [
            'width' => $width,
            'height' => $height,
        ];

        $plot_con_e = "<rect x=\"0\" y=\"0\" width=\"" . $width - $w_margin . "\" height=\"" . $height / 3 . "\" fill=\"transparent\" stroke=\"black\"/>";
        $plot_con_e .= "<rect x=\"0\" y=\"0\" width=\"{$xunit}\" height=\"" . $height / 3 . "\" fill=\"blue\" fill-opacity=\"0.2\"/>";
        for ($i = 0; $i <= $t; $i++) {
            $plot_con_e .= "<line x1=\"" . $i*$xunit . "\" y1=\"0\" x2 =\"" . $i*$xunit . "\" y2=\"" . $height / 3 . "\" stroke=\"black\" stroke-width=\"0.4\"/>
                            <text x=\"" . $i * $xunit . "\" y=\"" . $height * (1/6) . "\" font-weight=\"bold\" font-size=\"16\" >
                                {$i}秒
                            </text>";
        }
        // 座標軸先端の矢印を定義
        $plot_con_e .= "
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"9\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
            </defs>
            <!-- 速さと距離の矢印 -->
            <line x1=\"0\" y1=\"" . $height / 3 . "\" x2 =\"{$xunit}\" y2=\"" . $height / 3 . "\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <text x=\"" . (0.7 * $xunit) / 2 . "\" y=\"" . $height * (3 / 5) . "\" font-weight=\"bold\" font-size=\"16\" >
                {$v} m
            </text>
            <line x1=\"0\" y1=\"" . $height * (5/6) . "\" x2 =\"" . $width - $w_margin . "\" y2=\"" . $height * (5/6) . "\" stroke=\"black\" stroke-width=\"2\" marker-start=\"url(#arrow)\" marker-end=\"url(#arrow)\"/>
            <text x=\"" . 0.9 * ($width - $w_margin) / 2 . "\" y=\"" . $height * (5/7) . "\" font-weight=\"bold\" font-size=\"16\" >
                {$d} m
            </text>
        ";


        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>{$d} m の距離を {$t} 秒で通過する物体の速さ（秒速）を求めなさい。</p>",
                'a_type' => 2,
                'a' => "{$v}\,\mathrm{m/秒}",
                'e_type' => 7,
                'e' => "<p>秒速とは、１秒あたりに進む距離のことである。よって、</p>
                        \[
                            \\begin{aligned}
                                秒速\,[\mathrm{m}/秒] &=& 距離\,[\mathrm{m}] &\\div 時間\,[秒] \\\\
                                        &=& {$d}\,[\mathrm{m}] &\\div {$t}\,[秒] \\\\
                                        &=& {$v}\,[\mathrm{m}/秒]
                            \\end{aligned}
                        \]",
            ],
            [
                'q_type' => 3,
                'q' => "<p>{$d} m の距離を、秒速 {$v} m で通過するのにかかる時間を求めなさい。</p>",
                'a_type' => 2,
                'a' => "{$t}\,秒",
                'e_type' => 7,
                'e' => "<p>秒速とは、１秒あたりに進む距離のことである。よって、</p>
                        \[
                            \\begin{aligned}
                                かかる時間\,[秒] &=& 距離\,[\mathrm{m}] &\\div 速さ\,[\mathrm{m}/秒] \\\\
                                        &=& {$d}\,[\mathrm{m}] &\\div {$v}\,[\mathrm{m}/秒] \\\\
                                        &=& {$t}\,[秒]
                            \\end{aligned}
                        \]",
            ],
            [
                'q_type' => 3,
                'q' => "<p>秒速 {$v} m で {$t} 秒間動き続けると、何 m 進むか。</p>",
                'a_type' => 2,
                'a' => "{$d}\,\mathrm{m}",
                'e_type' => 7,
                'e' => "<p>秒速とは、１秒あたりに進む距離のことである。よって、</p>
                        \[
                            \\begin{aligned}
                                進む距離\,[\mathrm{m}] &=& 速さ\,[\mathrm{m}/秒] &\\times 時間\,[秒] \\\\
                                        &=& {$v}\,[\mathrm{m}/秒] &\\times {$t}\,[秒] \\\\
                                        &=& {$d}\,[\mathrm{m}]
                            \\end{aligned}
                        \]",
            ],
            [
                'q_type' => 3,
                'q' => "<p>秒速 {$v} m を分速 [m/分] に直せ。</p>",
                'a_type' => 2,
                'a' => "{$v_mm}\,\mathrm{m/分}",
                'e_type' => 3,
                'e' => "<p>秒速 {$v} m では 1 秒間に {$v} m 進むので、</p>
                        <p>1 分間（60秒間）では {$v} × 60 = {$v_mm} m 進む。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>分速 {$v_mm} m を秒速 [m/秒] に直せ。</p>",
                'a_type' => 2,
                'a' => "{$v}\,\mathrm{m/秒}",
                'e_type' => 3,
                'e' => "<p>分速 {$v_mm} m では 1 分間（60秒間）に {$v_mm} m 進むので、</p>
                        <p>1 秒間では {$v_mm} ÷ 60 = {$v} m 進む。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>分速 {$v_mm} m を分速 [km/分] に直せ。</p>",
                'a_type' => 2,
                'a' => "{$v_km}\,\mathrm{km/分}",
                'e_type' => 3,
                'e' => "<p>分速であることに変わりはないので、距離の単位の違い（m → km）だけ考えればよい。</p>
                        <p>1 km = 1000 m なので、{$v_mm} m = {$v_km} km。よって、{$v_km} [km/分]。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>分速 {$v_km2} km を時速 [km/時] に直せ。</p>",
                'a_type' => 2,
                'a' => "{$v_kh2}\,\mathrm{km/時}",
                'e_type' => 3,
                'e' => "<p>分速 {$v_km2} km では 1 分間に {$v_km2} km 進むので、</p>
                        <p>1 時間（60分間）では {$v_km2} × 60 = {$v_kh2} km 進む。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>時速 {$v_kh3} km を秒速 [m/秒] に直せ。</p>",
                'a_type' => 2,
                'a' => "{$v_ms3}\,\mathrm{m/秒}",
                'e_type' => 3,
                'e' => "\[
                            \\begin{aligned}
                                {$v_kh3}\,[\mathrm{km}/時]
                                &= \\frac{ \,{{ $v_kh3 }}\,[\mathrm{km}]\, }{ 1\,[時間] } 
                                    = \\frac{ \,{{ $v_kh3 }}\\times 1000\,[\mathrm{m}]\, }{ 60\,[分] } \\\\
                                &= \\frac{ \," . $v_kh3 * 1000 . "\,[\mathrm{m}]\, }{ 60 \\times 60\,[秒] }
                                    = \\frac{ \," . $v_kh3 * 1000 . "\,[\mathrm{m}]\, }{ 3600\,[秒] } \\\\
                                &= \\frac{ \," . $v_kh3 * 10 . "\,[\mathrm{m}]\, }{ 36\,[秒] }
                                    = {$v_ms3}\,[\mathrm{m}/秒]
                            \\end{aligned}
                        \]",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];

        // チェックボックスの値を取得。
        $flag1 = $request->boolean('flag1');    // 基礎
        $flag2 = $request->boolean('flag2');    // 単位変換
        $flags = ['flag1' => '基礎', 'flag2' => '単位変換'];
        if ($flag1 == true && $flag2 == false) {
            $q_index = rand(0, 2);
            $question = $questions[$q_index];
        } else if ($flag1 == false && $flag2 == true) {
            $q_index = rand(3, 7);
            $question = $questions[$q_index];
        } else {
            $q_index = rand(0,count($questions)-1);
            $question = $questions[$q_index];
        }
        $subject = "custom";    // カスタムの選択ができることを blade に伝える。
        $unitname = "速さ";
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e','subject','flags'));
    }

    // 分数の積
    public function fraction_multiple(Request $request) {
        // x1 の生成
        $numerator_samples = [1, 2, 3, 5];
        $denominator_samples = [2, 3, 4, 6];
        $numerator1 = $numerator_samples[rand(0, count($numerator_samples)-1)];
        $denominator1 = $denominator_samples[rand(0, count($denominator_samples)-1)];
        // 約分して整数にならないようにする。
        while ($numerator1 % $denominator1 == 0) {
            $denominator1 = $denominator_samples[rand(0, count($denominator_samples)-1)];
        }
        // x2 の生成
        $numerator2 = $numerator_samples[rand(0, count($numerator_samples)-1)];
        $denominator2 = $denominator_samples[rand(0, count($denominator_samples)-1)];
        // 約分して整数にならないようにする。
        while ($numerator2 % $denominator2 == 0) {
            $denominator2 = $denominator_samples[rand(0, count($denominator_samples)-1)];
        }

        // 値（比較用）
        $x1_val = $numerator1 / $denominator1;
        $x2_val = $numerator2 / $denominator2;        

        // 既約分数にする
        $x1 = $this->simplify_fraction($numerator1, $denominator1);
        $x2 = $this->simplify_fraction($numerator2, $denominator2);

        // 文字列（分数の形）
        $x1_str = $this->fracnum_to_str($numerator1, $denominator1, "", 1);
        $x2_str = $this->fracnum_to_str($numerator2, $denominator2, "", 1);

        // 解
        $ans_frac = $this->simplify_fraction($x1['numerator'] * $x2['numerator'], $x1['denominator'] * $x2['denominator']);
        $ans_str = $this->fracnum_to_str($x1['numerator'] * $x2['numerator'], $x1['denominator'] * $x2['denominator'], "", 1);

        // 解説文
        $e_str = "
                $$ {$x1_str} \\times {$x2_str}  = \\frac{\,{$x1['numerator']} \\times {$x2['numerator']}\,}{\,{$x1['denominator']} \\times {$x2['denominator']}\,} = {$ans_str} $$
                <p>【補足】</p>
                <p>\(\displaystyle \\frac{{$x2['numerator']}}{\,{$x2['denominator']}\,}\) 倍とは、<span class=\"text-red-500\">もとの数</span>の
                        \(\displaystyle \\frac{1}{\,{$x2['denominator']}\,} \)
                        <span class=\"text-blue-700\">\(\displaystyle \\left( = \\frac{\,{$x1['numerator']}\,}{\," . $x1['denominator'] * $x2['denominator'] . "\,} \\right) \)</span>
                        が \({$x2['numerator']}\) つある大きさのことである。</p>
                <p class=\"mt-4\">
                    <span class=\"text-red-500\">\(\displaystyle {$x1_str}\)</span> \(\displaystyle \\times\, {$x2_str} = \)
                    <span class=\"text-red-500\">\(\displaystyle {$x1_str}\)</span> \(\displaystyle \\times\, \\frac{1}{\,{$x2['denominator']}\,} \\times {$x2['numerator']} =\)
                    <span class=\"text-blue-700\">\(\displaystyle \\frac{\,{$x1['numerator']}\,}{\," . $x1['denominator'] * $x2['denominator'] . "\,}\)</span>
                    \(\\times\, {$x2['numerator']} = \) <span class=\"text-green-600\">\(\displaystyle {$ans_str}\)</span>
                </p>";

        // グラフ描画用
        $width = 700;    //viewportの大きさ
        $h_unit = 30;   // 帯グラフ１段分の高さ
        $height = $h_unit * 6;
        $w_margin = 50;

        // グラフの最大値取得
        $plot_max = ceil(max($x1_val, $x1_val * $x2_val));

        $plot_par_e = [
            'width' => $width,
            'height' => $height,
        ];

        // 帯を作る
        $plot_con_e = "";
        $plot_steps = [2, 3, 5, 6];
        for ($j = 1; $j <= 7; $j++) {
            // グラフを描く段
            if(in_array($j, $plot_steps)) {
                if (in_array($j, [2, 5])) {
                    $frame_width = ($width - $w_margin);
                    $stroke_width = "1";
                    $h_color = $h_unit;
                    if ($j === 2) {
                        $n_split = $x1['denominator'];
                        $fill_color = "red";
                        $color_width = ($width - $w_margin) * ($x1_val / $plot_max);
                    } elseif ($j === 5) {
                        $n_split = $x1['denominator'] * $x2['denominator'];
                        $fill_color = "green";
                        $color_width = ($width - $w_margin) * ($x1_val / $plot_max) * $x2_val;
                    }
                    $w_unit = $frame_width / $plot_max / $n_split;
                } elseif (in_array($j, [3, 6])) {
                    $fill_color = "blue";
                    $stroke_width = "0.4";
                    $h_color = $h_unit * (2 / 3);
                    $color_width = ($width - $w_margin) * ($x1_val / $plot_max) / $x2['denominator'];
                    if ($j === 3) {
                        $n_split = $x2['denominator'];
                        $frame_width = ($width - $w_margin) * ($x1_val / $plot_max);
                    } elseif ($j === 6) {
                        $n_split = $x2['numerator'];
                        $frame_width = ($width - $w_margin) * ($x1_val / $plot_max) * $x2_val;
                    }
                    $w_unit = $frame_width / $n_split;
                }
                // 外枠
                $plot_con_e .= "<rect x=\"0\" y=\"" . $h_unit * ($j - 1) . "\" width=\"{$frame_width}\" height=\"{$h_color}\" fill=\"transparent\" stroke=\"black\" stroke-width=\"{$stroke_width}\" />";
                // 区切り線を引く
                for ($i = 0; $i <= $n_split * $plot_max; $i++) {
                    $plot_con_e .= "<line x1=\"" . $i*$w_unit . "\" y1=\"" . $h_unit * ($j - 1) . "\" x2 =\"" . $i*$w_unit . "\" y2=\"" . $h_unit * ($j - 1) + $h_color . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
                }
                // 整数値の目盛り
                if (in_array($j, [2, 5])) {
                    for ($i = 1; $i <= $plot_max; $i++) {
                        $plot_con_e .= "
                            <line x1=\"" . (($width - $w_margin) / $plot_max) * $i . "\" y1=\"" . $h_unit * ($j - 1) . "\" x2 =\"" . (($width - $w_margin) / $plot_max) * $i . "\" y2=\"" . $h_unit * $j . "\" stroke=\"black\" stroke-width=\"2\"/>
                            <text x=\"" . (($width - $w_margin) / $plot_max) * $i - 5 . "\" y=\"" . $h_unit * ($j + 1/2) . "\" font-weight=\"bold\" font-size=\"16\" >
                                {$i}
                            </text>
                            ";
                    }
                }
                // 色塗りつぶし
                $plot_con_e .= "<rect x=\"0\" y=\"" . $h_unit * ($j - 1) . "\" width=\"{$color_width}\" height=\"{$h_color}\" fill=\"{$fill_color}\" fill-opacity=\"0.2\"/>";
            }
        }

        $question = [
            'q_type' => 3,
            'q' => "<p class=\"text-2xl leading-[3]\">次の計算をしなさい。</p>
                    $$ {$x1_str} \\times {$x2_str} $$"
                    ,
            'a_type' => 2,
            'a' => $ans_str,
            'e_type' => 7,
            'e' => "<div class=\"text-xl leading-[3] mb-4\">{$e_str}</div>",
        ];

        $unitname = "分数の積";
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    }

    // 分数の乗除
    public function fraction_muldiv() {
        // 互いに素な４つの整数をつくる。
        do {
            $a = rand(2, 10);
            $b = rand(1, 10);
            $c = rand(2, 10);
            $d = rand(2, 10);
        } while (!$this->arePairwiseCoprime4($a, $b, $c, $d));

        $numerator = $b * $d;
        $denominator = $a * $c;

        do {
            $primes = $this->get_primes(2, 11);
            $m = $primes[0];
            $n = $primes[1];
            
            $ma = $m * $a;
            $nb = $n * $b;
            $md = $m * $d;
            $nc = $n * $c;
        } while ($ma == $nb || $md == $nc);

        $questions = [
            [
                'q_no' => 1,
                'q_type' => 3,
                'q' => "<div class=\"text-xl mt-4\">
                            <p>次の計算をしなさい。（目標解答時間：10秒）</p>
                            $$ \\frac{\,{$b}\,}{\,{$a}\,}\\times\\frac{\,{$d}\,}{\,{$c}\,} $$
                        </div>",
                'a_type' => 2,
                'a' => "\\frac{\,{$numerator}\,}{{$denominator}}",
                'e_type' => 3,
                'e' => "<div>
                            \(\displaystyle
                                \\frac{\,{$b}\,}{\,{$a}\,}\\times\\frac{\,{$d}\,}{\,{$c}\,}\,
                                = \\frac{\,{$b}\\times{$d}\,}{\,{$a}\\times{$c}\,}
                                = \\frac{\,{$numerator}\,}{{$denominator}}
                            \)
                        </div>",
            ],
            [
                'q_no' => 2,
                'q_type' => 3,
                'q' => "<div class=\"text-xl mt-4\">
                            <p>次の計算をしなさい。（目標解答時間：30秒）</p>
                            $$ \\frac{\,{$nb}\,}{\,{$ma}\,}\\times\\frac{\,{$md}\,}{\,{$nc}\,} $$
                        </div>",
                'a_type' => 2,
                'a' => "\\frac{\,{$numerator}\,}{{$denominator}}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2]\">
                            <p>分母同士、分子同士をかける前に、約分ができればした方が計算しやすい。</p>
                            $$
                                \\frac{\,{$nb}\,}{\,{$ma}\,}\\times\\frac{\,{$md}\,}{\,{$nc}\,}
                                = \\frac{\,\cancel{{$nb}}\,}{\,{$ma}\,}^{{$b}}\\times\\frac{\,{$md}\,}{\,\cancel{{$nc}}\,}_{{$c}}
                                = \\frac{\,{$b}\,}{\,\cancel{{$ma}}\,}_{{$a}}\\times\\frac{\,\cancel{{$md}}\,}{\,{$c}\,}^{{$d}}
                                = \\frac{\,{$numerator}\,}{{$denominator}}
                            $$
                            <p>【補足】約分せずに分母同士、分子同士をかけると、次のような計算になる。</p>
                            <p>九九の範囲を超えるため、かなり面倒な計算になることがわかると思う。</p>
                            $$
                                \\frac{\,{$nb}\,}{\,{$ma}\,}\\times\\frac{\,{$md}\,}{\,{$nc}\,}
                                = \\frac{\," . $nb * $md . "\,}{\," . $ma * $nc . "\,}
                                = \\frac{\,\cancel{" . $nb * $md . "}\,}{\,\cancel{" . $ma * $nc . "}\,}_{" . $ma * $c . "}^{" . $b * $md . "}
                                = \\frac{\,\cancel{" . $b * $md . "}\,}{\,\cancel{" . $ma * $c . "}\,}_{" . $a * $c . "}^{" . $b * $d . "}
                                = \\frac{\,{$numerator}\,}{{$denominator}}
                            $$
                        </div>",
            ],
            [
                'q_no' => 3,
                'q_type' => 3,
                'q' => "<div class=\"text-xl mt-4\">
                            <p>次の計算をしなさい。（目標解答時間：10秒）</p>
                            $$ \\frac{\,{$b}\,}{\,{$a}\,}\\div\\frac{\,{$c}\,}{\,{$d}\,} $$
                        </div>",
                'a_type' => 2,
                'a' => "\\frac{\,{$numerator}\,}{{$denominator}}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mt-4\">
                           \(\displaystyle
                                \\frac{\,{$b}\,}{\,{$a}\,}\\div\\frac{\,{$c}\,}{\,{$d}\,}\,
                                =\\frac{\,{$b}\,}{\,{$a}\,}\\times\\frac{\,{$d}\,}{\,{$c}\,}\,
                                = \\frac{\,{$b}\\times{$d}\,}{\,{$a}\\times{$c}\,}
                                = \\frac{\,{$numerator}\,}{{$denominator}}
                            \)
                        </div>",
            ],
            [
                'q_no' => 4,
                'q_type' => 3,
                'q' => "<div class=\"text-xl mt-4\">
                            <p>次の計算をしなさい。（目標解答時間：30秒）</p>
                            $$ \\frac{\,{$nb}\,}{\,{$ma}\,}\\div\\frac{\,{$nc}\,}{\,{$md}\,} $$
                        </div>",
                'a_type' => 2,
                'a' => "\\frac{\,{$numerator}\,}{{$denominator}}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mt-4\">
                            <p>まずわり算をかけ算に直し、そのあと約分ができればした方が計算しやすい。</p>
                            $$
                                \\frac{\,{$nb}\,}{\,{$ma}\,}\\div\\frac{\,{$nc}\,}{\,{$md}\,}
                                = \\frac{\,{$nb}\,}{\,{$ma}\,}\\times\\frac{\,{$md}\,}{\,{$nc}\,}
                                = \\frac{\,\cancel{{$nb}}\,}{\,{$ma}\,}^{{$b}}\\times\\frac{\,{$md}\,}{\,\cancel{{$nc}}\,}_{{$c}}
                                = \\frac{\,{$b}\,}{\,\cancel{{$ma}}\,}_{{$a}}\\times\\frac{\,\cancel{{$md}}\,}{\,{$c}\,}^{{$d}}
                                = \\frac{\,{$numerator}\,}{{$denominator}}
                            $$
                            <p>【補足】約分せずに分母同士、分子同士をかけると、次のような計算になる。</p>
                            <p>九九の範囲を超えるため、かなり面倒な計算になることがわかると思う。</p>
                            $$
                                \\frac{\,{$nb}\,}{\,{$ma}\,}\\div\\frac{\,{$nc}\,}{\,{$md}\,}
                                = \\frac{\,{$nb}\,}{\,{$ma}\,}\\times\\frac{\,{$md}\,}{\,{$nc}\,}
                                = \\frac{\," . $nb * $md . "\,}{\," . $ma * $nc . "\,}
                                = \\frac{\,\cancel{" . $nb * $md . "}\,}{\,\cancel{" . $ma * $nc . "}\,}_{" . $ma * $c . "}^{" . $b * $md . "}
                                = \\frac{\,\cancel{" . $b * $md . "}\,}{\,\cancel{" . $ma * $c . "}\,}_{" . $a * $c . "}^{" . $b * $d . "}
                                = \\frac{\,{$numerator}\,}{{$denominator}}
                            $$
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "分数の乗除";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 比
    public function ratio2() {
        // 互いに素な３つの整数をつくる。
        do {
            $a = rand(2, 9);
            $b = rand(2, 9);
            $c = rand(2, 9);
        } while (!$this->arePairwiseCoprime($a, $b, $c));

        /***** 小数計算 *****/
        $multi = rand(2, 6);    //倍率
        $mul10 = 10 ** rand(1, 2);      //小数用
        $am = $a * $multi;
        $bm = $b * $multi;
        $am_deci = $am / $mul10;
        $bm_deci = $bm / $mul10;
        /***** 問３用 *****/
        do {
            $m = rand(2, 5);
        } while (!$this->arePairwiseCoprime($b, $c, $m * $a));

        $questions = [
            [
                'q_no' => 1,
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">\({$am}:{$bm}\) を簡単な整数比で表しなさい。</p>",
                'a_type' => 2,
                'a' => "{$a}:{$b}",
                'e_type' => 8,
                'e' => "<p class=\"text-xl mb-4\">いずれも {$multi} の倍数である。</p>",
            ],
            [
                'q_no' => 2,
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">\(\displaystyle \\frac{{$b}}{\,{$a}\,}:{$c}\) を簡単な整数比で表しなさい。</p>",
                'a_type' => 2,
                'a' => "{$b}:" . $a * $c,
                'e_type' => 8,
                'e' => "<div class=\"mb-4\">
                            <p>分母を {$a} にそろえると理解しやすい。</p>
                            <p>\(\displaystyle \\frac{{$b}}{\,{$a}\,}:{$c} = \\frac{{$b}}{\,{$a}\,}:\\frac{\," . $a * $c . "\,}{\,{$a}\,} = {$b}:" . $a * $c . "\)</p>
                        </div>",
            ],
            [
                'q_no' => 3,
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">\(\displaystyle \\frac{\,{$b}\,}{\,{$a}\,}:\\frac{\," . $m * $b . "\,}{\,{$c}\,}\) を簡単な整数比で表しなさい。</p>",
                'a_type' => 2,
                'a' => "{$c}:" . $m * $a,
                'e_type' => 8,
                'e' => "<div class=\"mb-4\">
                            <p>まず分子同士を簡単な整数比にすると計算しやすい。</p>
                            <p>\(\displaystyle
                                \\frac{\,{$b}\,}{\,{$a}\,}:\\frac{\," . $m * $b . "\,}{\,{$c}\,}
                                = \\frac{\,1\,}{\,{$a}\,}:\\frac{\,{$m}\,}{\,{$c}\,}
                                = \\frac{\,{$c}\,}{\," . $a * $c . "\,}:\\frac{\," . $m * $a . "\,}{\," . $a * $c . "\,}
                                = {$c}:" . $m * $a . "
                            \)</p>
                            <p>【補足】複雑になるが、先に分母をそろえると意味を理解しやすい。</p>
                            \[
                                \\begin{aligned}
                                    \\frac{\,{$b}\,}{\,{$a}\,}:\\frac{\," . $m * $b . "\,}{\,{$c}\,}
                                        &= \\frac{\,{$b} \\times {$c}\,}{\," . $a * $c . "\,}:\\frac{\," . $m * $b ."\\times {$a}\,}{\," . $a * $c . "\,}
                                            = \\frac{\,{$b} \\times {$c}\,}{\," . $a * $c . "\,}:\\frac{\,({$b} \\times {$m})\\times {$a}\,}{\," . $a * $c . "\,} \\\\
                                        &= \\left(\\frac{\,{$b}\,}{\," . $a * $c . "\,}\\times {$c}\\right)
                                                :\\left(\\frac{\,{$b}\,}{\," . $a * $c . "\,} \\times " . $m * $a . " \\right)
                                            = {$c}:" . $m * $a . "
                                \\end{aligned}
                            \]
                            <p>下図では、\(\displaystyle \\frac{{$b}}{\," . $a * $c . "\,}\) ごとに<span class=\"text-red-500\">赤線</span>で区切っている。</p>
                        </div>",
            ],
            [
                'q_no' => 4,
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">\({$am_deci}:{$bm_deci}\) を簡単な整数比で表しなさい。</p>",
                'a_type' => 2,
                'a' => "{$a}:{$b}",
                'e_type' => 8,
                'e' => "<div class=\"mb-4\">
                            <p>まず {$mul10} 倍して整数比にすると扱いやすい。</p>
                            <p>\({$am_deci}:{$bm_deci} = ({$am_deci}\\times{$mul10}):({$bm_deci}\\times{$mul10}) = {$am}:{$bm} = {$a}:{$b} \)</p>
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];

        /***** グラフ描画用 *****/
        $width = 700;    //viewportの大きさ
        $h_unit = 30;
        $height = $h_unit * 4;
        $margin = 40;
        
        // グラフの最大値取得
        $q_no = $question['q_no'];
        if($q_no == 1) {
            $plot_max = max($am, $bm);  // 帯グラフの最大値（右端）
            $n_split = $plot_max;           // 分割数（目盛りの数）
            $num_of_set = $multi;   // 太線で区切る１セット分の数
            $n_first = $am; // 左側の比に相当する数
            $n_second = $bm;    // 右側の比に相当する数
        } elseif($q_no == 2) {
            $plot_max = ceil(max($b/$a, $c));  // 帯グラフの最大値（右端）
            $n_split = $plot_max * $a;           // 分割数（目盛りの数）
            $num_of_set = $a;   // 太線で区切る１セット分の数
            $n_first = $b; // 左側の比に相当する数
            $n_second = $a * $c;    // 右側の比に相当する数
        } elseif($q_no == 3) {
            $plot_max = ceil(max($b/$a, $m*$b/$c));  // 帯グラフの最大値（右端）
            $n_split = $plot_max * $this->lcm($a, $c);           // 分割数（目盛りの数）
            $num_of_set = $this->lcm($a, $c);   // 太線で区切る１セット分の数
            $n_first = $b * $c; // 左側の比に相当する数
            $n_second = $m*$b * $a;    // 右側の比に相当する数
        } elseif($q_no == 4) {
            $plot_max = max($am_deci, $bm_deci);  // 帯グラフの最大値（右端）
            $n_split = $plot_max * $mul10;           // 分割数（目盛りの数）
            $num_of_set = $multi;   // 太線で区切る１セット分の数
            $n_first = $am; // 左側の比に相当する数
            $n_second = $bm;    // 右側の比に相当する数
        } else {
            $plot_max = max($am, $bm);  // 帯グラフの最大値（右端）
            $n_split = $plot_max;           // 分割数（目盛りの数）
            $num_of_set = $multi;   // 太線で区切る１セット分の数
            $n_first = $am; // 左側の比に相当する数
            $n_second = $bm;    // 右側の比に相当する数
        }

        $xunit = ($width - 2 * $margin) / $n_split; // １目盛りの幅
        $xunit_val = $plot_max / $n_split;  // １目盛りあたりの数

        $plot_par_e = [
            'vb_width' => $width,
            'vb_height' => $height,
            'vb_xfrom' => -$margin,
            'vb_yfrom' => 0,
        ];

        $plot_con_e = "";
        // 帯１
        for ($i = 0; $i <= $n_split; $i++) {
            // 問３は区切り線が多すぎるので省略
            if ($q_no != 3) {
                $plot_con_e .= "<line x1=\"" . $i*$xunit . "\" y1=\"0\" x2 =\"" . $i*$xunit . "\" y2=\"" . $h_unit . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            }
            if ($i % $num_of_set == 0) {
                $plot_con_e .= "
                        <line x1=\"" . $i*$xunit . "\" y1=\"0\" x2 =\"" . $i*$xunit . "\" y2=\"" . $h_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
                        <text x=\"" . $i*$xunit - 5 . "\" y=\"" . $h_unit * (1 + 1/2) . "\" font-weight=\"bold\" font-size=\"16\" >
                            " . $i * $xunit_val . "
                        </text>";
            }
        }
        $plot_con_e .= "<rect x=\"0\" y=\"0\" width=\"" . $width - 2 * $margin . "\" height=\"" . $h_unit . "\" fill=\"none\" stroke=\"black\" stroke-width\"2\"/>
                        <rect x=\"0\" y=\"0\" width=\"" . $n_first * $xunit . "\" height=\"" . $h_unit . "\" fill=\"blue\" fill-opacity=\"0.2\"/>
                        ";
        // 帯２
        for ($i = 0; $i <= $n_split; $i++) {
            // 問３は区切り線が多すぎるので省略
            if ($q_no != 3) {
                $plot_con_e .= "<line x1=\"" . $i*$xunit . "\" y1=\"" . $h_unit * 2 . "\" x2 =\"" . $i*$xunit . "\" y2=\"" . $h_unit * 3 . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            }
            if ($i % $num_of_set == 0) {
                $plot_con_e .= "
                        <line x1=\"" . $i*$xunit . "\" y1=\"" . $h_unit * 2 . "\" x2 =\"" . $i*$xunit . "\" y2=\"" . $h_unit * 3 . "\" stroke=\"black\" stroke-width=\"2\"/>
                        <text x=\"" . $i*$xunit - 5 . "\" y=\"" . $h_unit * (3 + 1/2) . "\" font-weight=\"bold\" font-size=\"16\" >
                            " . $i * $xunit_val . "
                        </text>";
            }
            // 問３のみ
            if (($q_no == 3) && ($i % $b == 0)) {
                $plot_con_e .= "<line x1=\"" . $i*$xunit . "\" y1=\"" . 0 . "\" x2 =\"" . $i*$xunit . "\" y2=\"" . $h_unit * 3 . "\" stroke=\"red\" stroke-width=\"1\"/>";
            }
        }
        $plot_con_e .= "<rect x=\"0\" y=\"" . $h_unit * 2 . "\" width=\"" . $width - 2 * $margin . "\" height=\"" . $h_unit . "\" fill=\"none\" stroke=\"black\" stroke-width\"2\"/>";
        $plot_con_e .= "<rect x=\"0\" y=\"" . $h_unit * 2 . "\" width=\"" . $n_second * $xunit . "\" height=\"" . $h_unit . "\" fill=\"green\" fill-opacity=\"0.2\"/>";

        $unitname = "比";
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    }

    // 正負の数
    public function positive_negative() {
        $unitname = "正負の数";
        $result = $this->get_positive_negative();
        $question = $result['question'];
        $question['q'] = $question['q'] . "<p class=\"leading-[2]\">（目標解答時間：５秒）</p>";
        return view('workbook.unit_template', compact('unitname','question'));
    }
    public function get_positive_negative() {
        $a = (-1)**rand(1,2) * rand(2, 9);
        $b = (-1)**rand(1,2) * rand(2, 9);

        $a_plus_b = $a + $b;
        $a_minus_b = $a - $b;
        $a_mul_b = $a * $b;

        $str_a_plus_b = $a . $this->num_to_str($b, 0, 0);
        $str_a_minus_b = $a . "-(" . $this->num_to_str($b, 0, 0) . ")";
        $str_a_mul_b = $a . " \\times (" . $this->num_to_str($b, 0, 0) . ")";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">次の計算をしなさい。</p>
                        <p>\({$str_a_plus_b}\)</p>",
                'a_type' => 2,
                'a' => "{$a_plus_b}",
                'e_type' => 3,
                'e' => "\[
                            \\begin{aligned}
                                a+(+\,b) = a+b \\\\
                                a+(-\,b) = a-b \\\\
                                a-(+\,b) = a-b \\\\
                                a-(-\,b) = a+b \\\\
                            \\end{aligned}
                        \]",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">次の計算をしなさい。</p>
                        <p>\({$str_a_minus_b}\)</p>",
                'a_type' => 2,
                'a' => "{$a_minus_b}",
                'e_type' => 3,
                'e' => "\[
                            \\begin{aligned}
                                a+(+\,b) = a+b \\\\
                                a+(-\,b) = a-b \\\\
                                a-(+\,b) = a-b \\\\
                                a-(-\,b) = a+b \\\\
                            \\end{aligned}
                        \]",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">次の計算をしなさい。</p>
                        <p>\({$str_a_mul_b}\)</p>",
                'a_type' => 2,
                'a' => "{$a_mul_b}",
                'e_type' => 3,
                'e' => "\[
                            \\begin{aligned}
                                a\\times(+\,b) &= ab \\\\
                                a\\times(-\,b) &= -ab \\\\
                                -a\\times(+\,b) &= -ab \\\\
                                -a\\times(-\,b) &= ab \\\\
                            \\end{aligned}
                        \]",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "正負の数";
        return compact('question');
    }

    // 分配法則１
    public function distributive_law1() {
        $a = (-1)**rand(1,2) * rand(2, 9);
        $b = (-1)**rand(1,2) * rand(2, 9);
        $c = (-1)**rand(1,2) * rand(2, 9);

        $c_str = $this->num_to_str($c, 0, 0);
        $ab_str = $this->fracnum_to_str($a*$b, 1, "x", 1);        
        $ac_str = $this->num_to_str($a*$c, 1, "", 0);        

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl\">次の計算をしなさい。</p>
                        <p>\({$a}({$b}x{$c_str})\)</p>",
                'a_type' => 2,
                'a' => "{$ab_str}{$ac_str}",
                'e_type' => 3,
                'e' => "",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "分配法則１";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 分配法則２
    public function distributive_law2() {
        $a = rand(2, 9);
        $b = (-1)**rand(1,2) * rand(2, 9);
        $c = (-1)**rand(1,2) * rand(2, 9);
        $d = (-1)**rand(1,2) * $a * rand(2, 9);

        return view('workbook.unit.distributive_law2', compact('a','b','c','d'));
    }

    // // 分数の文字式
    // public function fractional_expression() {
    //     $p = rand(2, 9);
    //     $q = (-1)**rand(1,2) * rand(2, 9);

    //     return view('workbook.unit.fractional_expression', compact('p','q'));
    // }

    // 分数の文字式
    public function fractional_expression() {
        $unitname = "分数の文字式";
        $result = $this->get_fractional_expression();
        $question = $result['question'];
        return view('workbook.unit_template', compact('unitname','question'));
    }
    public function get_fractional_expression() {
        $p = rand(2, 9);
        $q = (-1)**rand(1,2) * rand(2, 9);
        $sign = (1 + $p * $q < 0) ? "-" : ""; 

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">次の計算をしなさい。</p>
                        $$ \\frac{ \,a\, }{ {$p} } " . $this->add_plus($q) . "\,a $$",
                'a_type' => 3,
                'a' => "$$ {$sign} \\frac{ \,{ " . abs(1 + $p * $q) . " }\, }{ { $p } }\,a $$",
                'e_type' => 3,
                'e' => "\[
                            \\begin{aligned}
                                与式 &= \\frac{\,a " . $this->add_plus($p * $q) . "\,a\,}{\,{$p}\,} \\\\
                                    &= \\frac{ (1 " . $this->add_plus($p * $q) . ")\,a\,}{\,{$p}\,} \\\\
                                    &= {$sign} \\frac{ \," . abs(1 + $p * $q) . "\, }{ {$p} }\,a 
                            \\end{aligned}
                        \]",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question');
    }

    // 方程式の変形
    public function manipulation_equation() {
        $unitname = "方程式の変形";
        $result = $this->get_manipulation_equation();
        $question = $result['question'];
        return view('workbook.unit_template', compact('unitname','question'));
    }
    public function get_manipulation_equation() {
        $a = rand(2, 9);
        $b = rand(2, 9);
        do {
            $c = rand(2, 9);
        } while ($a == $c);
        $d = rand(2, 9);

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">両辺から {$b} を引きなさい。</p>
                        <p>\({$a}x + {$b} = {$c}x + {$d}\)</p>",
                'a_type' => 2,
                'a' => "{$a}x = {$c}x" . $this->add_plus($d - $b),
                'e_type' => 3,
                'e' => "\[
                            \\begin{aligned}
                                {$a}x + {$b} &= {$c}x + {$d} \\\\
                                {$a}x + {$b} - {$b} &= {$c}x + {$d} - {$b} \\\\
                                {$a}x &= {$c}x" . $this->add_plus($d - $b) . " \\\\
                            \\end{aligned}
                        \]",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">両辺から \({$c}x\) を引きなさい。</p>
                        <p>\({$a}x + {$b} = {$c}x + {$d}\)</p>",
                'a_type' => 2,
                'a' => $this->fracnum_to_str($a - $c, 1, "", 1) . "x + {$b} = {$d}",
                'e_type' => 3,
                'e' => "\[
                            \\begin{aligned}
                                {$a}x + {$b} &= {$c}x + {$d} \\\\
                                {$a}x + {$b} - {$c}x &= {$c}x + {$d} - {$c}x \\\\
                                " . $this->fracnum_to_str($a - $c, 1, "", 1) . "x + {$b} &= {$d} \\\\
                            \\end{aligned}
                        \]",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">両辺に {$b} を足しなさい。</p>
                        <p>\({$a}x - {$b} = {$c}x + {$d}\)</p>",
                'a_type' => 2,
                'a' => "{$a}x = {$c}x" . $this->add_plus($d + $b),
                'e_type' => 3,
                'e' => "\[
                            \\begin{aligned}
                                {$a}x - {$b} &= {$c}x + {$d} \\\\
                                {$a}x - {$b} + {$b} &= {$c}x + {$d} + {$b} \\\\
                                {$a}x &= {$c}x" . $this->add_plus($d + $b) . " \\\\
                            \\end{aligned}
                        \]",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">両辺に \({$c}x\) を足しなさい。</p>
                        <p>\({$a}x - {$b} = -{$c}x + {$d}\)</p>",
                'a_type' => 2,
                'a' => $this->fracnum_to_str($a + $c, 1, "x", 1) . " - {$b} = {$d}",
                'e_type' => 3,
                'e' => "\[
                            \\begin{aligned}
                                {$a}x - {$b} &= -{$c}x + {$d} \\\\
                                {$a}x - {$b} + {$c}x &= -{$c}x + {$d} + {$c}x \\\\
                                " . $this->fracnum_to_str($a + $c, 1, "x", 1) . " - {$b} &= {$d} \\\\
                            \\end{aligned}
                        \]",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">両辺に {$a} を掛けなさい。</p>
                        $$ \\frac{\,{$b}x + {$c}\,}{{$a}} = {$d} $$",
                'a_type' => 2,
                'a' => "{$b}x + {$c} = " . $d * $a,
                'e_type' => 3,
                'e' => "\[
                            \\begin{aligned}
                                \\frac{\,{$b}x + {$c}\,}{{$a}} &= {$d} \\\\
                                \\frac{\,{$b}x + {$c}\,}{{$a}} \\times {$a} &= {$d} \\times {$a} \\\\
                                {$b}x + {$c} &= " . $d * $a . " \\\\
                            \\end{aligned}
                        \]",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">両辺に \({$a}x\) を掛けなさい。</p>
                        $$ \\frac{\,{$b}x + {$c}\,}{{$a}x} = {$d} $$",
                'a_type' => 2,
                'a' => "{$b}x + {$c} = " . $d * $a . "x",
                'e_type' => 3,
                'e' => "\[
                            \\begin{aligned}
                                \\frac{\,{$b}x + {$c}\,}{{$a}x} &= {$d} \\\\
                                \\frac{\,{$b}x + {$c}\,}{{$a}x} \\times {$a}x &= {$d} \\times {$a}x \\\\
                                {$b}x + {$c} &= " . $d * $a . "x \\\\
                            \\end{aligned}
                        \]",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">両辺を {$a} で割りなさい。</p>
                        <p>\({$a}x + {$b} = {$c}x + {$d}\)</p>",
                'a_type' => 2,
                'a' => "x + " . $this->fracnum_to_str($b, $a, "", 1) . " 
                            = " . $this->fracnum_to_str($c, $a, "x", 1) . " + " . $this->fracnum_to_str($d, $a, "", 1),
                'e_type' => 3,
                'e' => "\[
                            \\begin{aligned}
                                {$a}x + {$b} &= {$c}x + {$d} \\\\
                                ({$a}x + {$b}) \\div {$a} &= ({$c}x + {$d}) \\div {$a} \\\\
                                x + " . $this->fracnum_to_str($b, $a, "", 1) . " 
                                    &= " . $this->fracnum_to_str($c, $a, "x", 1) . " + " . $this->fracnum_to_str($d, $a, "", 1) . "\\\\
                            \\end{aligned}
                        \]",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">両辺を {$b} で割りなさい。</p>
                        <p>\({$a}x + {$b} = {$c}x + {$d}\)</p>",
                'a_type' => 2,
                'a' => $this->fracnum_to_str($a, $b, "x", 1) . " + 1  
                            = " . $this->fracnum_to_str($c, $b, "x", 1) . " + " . $this->fracnum_to_str($d, $b, "", 1),
                'e_type' => 3,
                'e' => "\[
                            \\begin{aligned}
                                {$a}x + {$b} &= {$c}x + {$d} \\\\
                                ({$a}x + {$b}) \\div {$b} &= ({$c}x + {$d}) \\div {$b} \\\\
                                " . $this->fracnum_to_str($a, $b, "x", 1) . " + 1  
                                    &= " . $this->fracnum_to_str($c, $b, "x", 1) . " + " . $this->fracnum_to_str($d, $b, "", 1) . "\\\\
                            \\end{aligned}
                        \]",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question');
    }

    // 一次方程式(1)
    public function linear_equation1() {
        $a = (-1)**rand(1,2) * rand(2, 9);
        $x = (-1)**rand(1,2) * rand(2, 9);

        $b = $a * $x;

        return view('workbook.unit.linear_equation1', [
            'a' => $a,
            'b' => $b,
            'answer' => $x,
        ]);
    }

    // 一次方程式(2)
    public function linear_equation2() {
        $unitname = "\(\displaystyle \\frac{b}{\,a\,}x=c\)";
        $result = $this->get_linear_equation2();
        $question = $result['question'];
        return view('workbook.unit_template', compact('unitname','question'));
    }
    public function get_linear_equation2() {
        // a, b, c をランダムに決める
        $primes = $this->get_primes(2, 11);    // 11以下の素数を2つ取得する。
        $a = $primes[0];
        $b = $primes[1];
        $c = rand(1, 9);

        // x = ac / b
        $numerator = $a * $c;
        $denominator = $b;

        $ans_str = $this->fracnum_to_str($numerator, $denominator, "", 1);

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の方程式を解きなさい。</p>
                        <p>\(\displaystyle \\frac{\,$b\,}{\,$a\,}x={$c}\)</p>
                        ",
                'a_type' => 2,
                'a' => "{$ans_str}",
                'e_type' => 3,
                'e' => "<p>\(x\) の係数の逆数を両辺にかけると、</p>
                        <p>\(\displaystyle \\frac{\,$b\,}{\,$a\,}x \\times \\frac{\,$a\,}{\,$b\,} = {$c} \\times \\frac{\,$a\,}{\,$b\,}\)</p>
                        <p>左辺は約分すると \(x\) だけが残るので、右辺を計算すれば、</p>
                        <p>\(\displaystyle x={$ans_str}\)</p>
                        ",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "\(\displaystyle \\frac{b}{\,a\,}x=c\)";
        return compact('question');
        // return view('workbook.unit_template', compact('unitname','question'));
    }

    // 一次方程式(3)
    public function linear_equation3() {
        $a = (-1)**rand(1,2) * rand(2, 9);
        $b = (-1)**rand(1,2) * rand(2, 9);

        // x = a / b
        $numerator = $a;
        $denominator = $b;

        // 最大公約数を求める
        $gcd = $this->gcd($a, $b);

        // 約分
        $numerator /= $gcd;
        $denominator /= $gcd;

        // 答えの符号
        $ans_sign = "";
        if ($numerator * $denominator < 0) {
            $ans_sign = "-";
        }
        // 答えの分母と分子を正の数にする
        $numerator = abs($numerator);
        $denominator = abs($denominator);
        return view('workbook.unit.linear_equation3', compact('a','b','ans_sign','numerator','denominator'));
    }

    // 一次方程式(4)
    public function linear_equation4() {
        $a = (-1)**rand(1,2) * rand(2, 9);
        $b = rand(2, 9);
        $c = (-1)**rand(1,2) * rand(2, 9);
        $d = (-1)**rand(1,2) * rand(2, 9);

        // x = (c - bd) / ad
        $numerator = $c - $b * $d;
        $denominator = $a * $d;

        // 最大公約数を求める
        $gcd = $this->gcd($numerator, $denominator);

        // 約分
        $numerator /= $gcd;
        $denominator /= $gcd;

        // 答えの符号
        $ans_sign = "";
        if ($numerator * $denominator < 0) {
            $ans_sign = "-";
        }
        // 答えの分母と分子を正の数にする
        $numerator = abs($numerator);
        $denominator = abs($denominator);
        return view('workbook.unit.linear_equation4', compact('a','b','c','d','ans_sign','numerator','denominator'));
    }


    // 一次方程式まとめ
    public function linear_equation_summary(Request $request) {
        $a = rand(2, 5);
        $b = rand(1, 5);
        $c = (-1)**rand(1,2) * rand(1, 4);
        $d = $a + rand(2, 4);
        $e = rand(1, 3);

        // 基礎
        $basic01_str = $this->fracnum_to_str($c, $a, "", 1);
        $basic02_str = $this->fracnum_to_str($c - $b, $a, "", 1);
        $basic02_exp = "<p>まず、左辺には \(x\) の項だけを残し、他の定数項は右辺に移項する。</p>
                        \[
                            \\begin{aligned}
                                {$a}x + {$b} &= {$c} \\\\
                                {$a}x &= {$c} - {$b} \\\\
                                {$a}x &= " . $c - $b . " \\\\ ";
        if ($b == $c) {
            $basic02_exp .=     "\\therefore x &= 0
                            \\end{aligned}
                        \]";
            $basic02_a = 0;
        } else {
            $basic02_exp .=     "{$a}x \\times \\frac{1}{\,{$a}\,} &= " . $c - $b . " \\times \\frac{1}{\,{$a}\,} \\\\
                                x &= {$basic02_str} \\\\
                            \\end{aligned}
                        \]
                        <p>次のように途中式を省いて処理できるまで繰り返そう。</p>
                        \[
                            \\begin{aligned}
                                {$a}x + {$b} &= {$c} \\\\
                                {$a}x &= " . $c - $b . " \\\\
                                x &= {$basic02_str} \\\\
                            \\end{aligned}
                        \]";
            $basic02_a = $basic02_str;
        }

        // 基礎
        $basic03_d_sub_a_str = $this->num_to_str($d - $a, 1, 1);
        $basic03_ans = $this->fracnum_to_str($e + $b, $d - $a, "", 1);
        $basic04_ans = $this->fracnum_to_str($b, $d - $a, "", 1);

        // 応用
        $no2_ans_numerator = $a*$e + $b;
        $no2_ans_denominator = $d - $a;
        $no2_ans_str = $this->fracnum_to_str($no2_ans_numerator, $no2_ans_denominator, "", 1);

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の方程式を解きなさい。（目標解答時間：5 秒）</p>
                        <p>\({$a}x = {$c}\)</p>
                        ",
                'a_type' => 2,
                'a' => "x = {$basic01_str}",
                'e_type' => 3,
                'e' => "<p>まず、両辺に {$a} の逆数をかけて（両辺を {$a} で割り）、変形すると求まる。</p>
                        \[
                            \\begin{aligned}
                                {$a}x \\times \\frac{1}{\,{$a}\,} &= {$c} \\times \\frac{1}{\,{$a}\,} \\\\
                                \cancel{{$a}}x \\times \\frac{1}{\,\cancel{{$a}}\,} &= {$basic01_str} \\\\
                                x &= {$basic01_str} \\\\
                            \\end{aligned}
                        \]
                        <p>この式変形の理屈が理解できれば、毎回ここまで途中式を書かなくてもよい。</p>
                        <p>\({$a}x = {$c}\) を見た瞬間に、\(\displaystyle x = \\frac{{$c}}{\,{$a}\,}\) と変形できるようになること。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の方程式を解きなさい。（目標解答時間：10 秒）</p>
                        <p>\({$a}x + {$b} = {$c}\)</p>
                        ",
                'a_type' => 2,
                'a' => "x = {$basic02_a}",
                'e_type' => 3,
                'e' => $basic02_exp,
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の方程式を解きなさい。（目標解答時間：10 秒）</p>
                        <p>\({$d}x - {$b} = {$a}x + {$e}\)</p>
                        ",
                'a_type' => 2,
                'a' => "x = {$basic03_ans}",
                'e_type' => 3,
                'e' => "<p>まず、左辺には \(x\) の項だけを残し、他の定数項は右辺に移項する。</p>
                        \[
                            \\begin{aligned}
                                {$d}x - {$b} &= {$a}x + {$e} \\\\
                                {$d}x - {$a}x &= {$e} + {$b} \\\\
                                {$basic03_d_sub_a_str}x &= " . $e + $b . " \\\\
                                {$basic03_d_sub_a_str}x \\times \\frac{1}{\,{$basic03_d_sub_a_str}\,} &= " . $e + $b . " \\times \\frac{1}{\,{$basic03_d_sub_a_str}\,} \\\\
                                \cancel{{$basic03_d_sub_a_str}}x \\times \\frac{1}{\,\cancel{{$basic03_d_sub_a_str}}\,} &= {$basic03_ans} \\\\
                                x &= {$basic03_ans} \\\\
                            \\end{aligned}
                        \]
                        <p>次のように途中式を省いて処理できるまで繰り返そう。</p>
                        \[
                            \\begin{aligned}
                                {$d}x - {$b} &= {$a}x + {$e} \\\\
                                {$basic03_d_sub_a_str}x &= " . $e + $b . " \\\\
                                x &= {$basic03_ans} \\\\
                            \\end{aligned}
                        \]",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の方程式を解きなさい。（目標解答時間：10 秒）</p>
                        $$ \\frac{\,{$b}\,}{x} + {$a} = {$d} $$
                        ",
                'a_type' => 2,
                'a' => "x = {$basic04_ans}",
                'e_type' => 3,
                'e' => "<p>まず、左辺には \(x\) を含む項だけを残し、他の定数項は右辺に移項する。</p>
                        \[
                            \\begin{aligned}
                                \\frac{\,{$b}\,}{x} + {$a} &= {$d} \\\\
                                \\frac{\,{$b}\,}{x} &= {$d} - {$a} \\\\
                                \\frac{\,{$b}\,}{x} &= " . $d - $a . " \\\\
                            \\end{aligned}
                        \]
                        <p>\(x\) は普通の数と同様に扱えるので、両辺を \(x\) 倍すると、</p>
                        \[
                            \\begin{aligned}
                                \\frac{\,{$b}\,}{x} \\times x &= " . $d - $a . " \\times x \\\\
                                \\frac{\,{$b}\,}{\cancel{x}} \\times \cancel{x} &= " . $d - $a . "x \\\\
                                {$b} &= " . $d - $a . "x \\\\
                            \\end{aligned}
                        \]
                        <p>\(x\) の項を左側にするため、両辺を入れ替えて、</p>
                        \[
                            \\begin{aligned}
                                " . $d - $a . "x &= {$b} \\\\
                                \\therefore x &= {$basic04_ans}
                            \\end{aligned}
                        \]
                        <p>次のように途中式を省いて処理できるまで繰り返そう。</p>
                        \[
                            \\begin{aligned}
                                \\frac{\,{$b}\,}{x} + {$a} &= {$d} \\\\
                                \\frac{\,{$b}\,}{x} &= " . $d - $a . " \\\\
                                {$b} &= " . $d - $a . "x \\\\
                                {$basic04_ans} &= x
                            \\end{aligned}
                        \]
                        <p>最後は、\(x = ○○\) 、\( ○○ = x\) どちらの形でも構わない。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の方程式を解きなさい。（目標解答時間：10 秒）</p>
                        $$ {$a} : {$b} = {$e} : x $$
                        ",
                'a_type' => 2,
                'a' => "x = " . $this->fracnum_to_str($b * $e, $a, "", 1),
                'e_type' => 3,
                'e' => "<p>\(a : b = c : d\) のとき、\(ad = bc\) が成り立つ。よって、</p>
                        \[
                            \\begin{aligned}
                                {$a} : {$b} &= {$e} : x \\\\
                                {$a}x &= {$b} \\times {$e} \\\\
                                x &= " . $b * $e . " \\times \\frac{1}{\,{$a}\,} \\\\
                                x &= " . $this->fracnum_to_str($b * $e, $a, "", 1) . "
                            \\end{aligned}
                        \]
                        ",
            ],

            [
                'q_type' => 3,
                'q' => "<p>次の方程式を解きなさい。（目標解答時間：1 分）</p>
                        <p>\(\displaystyle \\frac{\,x+{$a}\,}{2} - \\frac{\,x-{$b}\,}{3} = {$c}\)</p>
                        ",
                'a_type' => 2,
                'a' => "x = " . 6*$c - 3*$a - 2*$b,
                'e_type' => 3,
                'e' => "<p>分母を払うため、2 と 3 の最小公倍数である 6 を両辺にかける。</p>
                        <p>\(\displaystyle \\frac{\,x+{$a}\,}{2} \\times 6 - \\frac{\,x-{$b}\,}{3} \\times 6 = {$c} \\times 6\)</p>
                        <p>すると整数の方程式に変形できるので、以下の通り変形する。</p>
                        \[
                            \\begin{aligned}
                                3(x+{$a}) - 2(x-{$b}) &= " . 6*$c . " \\\\
                                3x + " . 3*$a . " - 2x + " . 2*$b . " &= " . 6*$c . " \\\\
                                3x - 2x &= " . 6*$c . " - " . 3*$a . " - " . 2*$b . " \\\\
                                x &= " . 6*$c - 3*$a - 2*$b . "
                            \\end{aligned}
                        \]
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の方程式を解きなさい。（目標解答時間：30 秒）</p>
                        <p>\(\displaystyle \\frac{\,{$d}x-{$b}\,}{{$a}} = x + {$e}\)</p>
                        ",
                'a_type' => 2,
                'a' => "x = {$no2_ans_str}",
                'e_type' => 3,
                'e' => "<p>分母を払うため、両辺を {$a} 倍してから変形する。</p>
                        \[
                            \\begin{aligned}
                                \\frac{\,{$d}x-{$b}\,}{{$a}} \\times {$a} &= (x + {$e}) \\times {$a} \\\\
                                {$d}x-{$b} &= {$a}x + " . $a*$e . " \\\\
                                {$d}x - {$a}x &= " . $a*$e . " + {$b} \\\\
                                " . ($d - $a) . "x &= " . ($a*$e + $b) . " \\\\ 
                                x &= {$no2_ans_str}
                            \\end{aligned}
                        \]
                        ",
            ],
        ];
        // $q_index = rand(0,count($questions)-1);
        // $question = $questions[$q_index];

        // チェックボックスの値を取得。
        $flag1 = $request->boolean('flag1');    // 定義の確認問題（公式の証明含む）
        $flag2 = $request->boolean('flag2');    // 計算問題
        $flags = ['flag1' => '基礎', 'flag2' => 'まとめ'];
        if ($flag1 == true && $flag2 == false) {
            $q_index = rand(0, 4);
            $question = $questions[$q_index];
        } else if ($flag1 == false && $flag2 == true) {
            $q_index = rand(5, 6);
            $question = $questions[$q_index];
        } else {
            $q_index = rand(0,count($questions)-1);
            $question = $questions[$q_index];
        }
        $subject = "custom";    // カスタムの選択ができることを blade に伝える。
        $unitname = "一次方程式まとめ";
        return view('workbook.unit_template', compact('unitname','question','subject','flags'));
    }

    // 文字式で表す
    public function algebraic_expression() {
        $m = 10 * rand(2, 8);
        $n = rand(2, 9);

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の数量を文字式で表しなさい。</p>
                        <p>時速 {$m} km で a 時間走った時の距離[km]。</p>
                        ",
                'a_type' => 2,
                'a' => "{$m}\,a",
                'e_type' => 3,
                'e' => "<p>距離 ＝ 速さ × 時間。</p>
                        <p>1 時間で {$m} km 走るので、その a 倍の {$m}a km 走る。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の数量を文字式で表しなさい。</p>
                        <p>距離 \(a\) km を時速 {$m} km で走るのにかかる時間。</p>
                        ",
                'a_type' => 1,
                'a' => "\(\\frac{a}{\,{$m}\,}\) 時間",
                'e_type' => 3,
                'e' => "<p>時間 ＝ 距離 ÷ 速さ。</p>
                        <p>時速 {$m} km は、1 時間あたりに {$m} km 進む速さのこと。</p>
                        <p>例えば、a = " . $n*$m . " km なら " . $n . " 時間かかる。</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の数量を文字式で表しなさい。</p>
                        <p>距離 \(a\) km を {$m} 時間で走る速さ。</p>
                        ",
                'a_type' => 1,
                'a' => "時速 \(\\frac{a}{\,{$m}\,}\) km",
                'e_type' => 3,
                'e' => "<p>速さ ＝ 距離 ÷ 時間。</p>
                        <p>速さとは、単位時間あたりに進む距離のこと。</p>
                        <p>例えば a = " . $n*$m . " km なら、時速 " . $n . " km。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の数量を文字式で表しなさい。</p>
                        <p>1 個 {$m} 円のりんごを a 個買う時の金額[円]。</p>
                        ",
                'a_type' => 2,
                'a' => "{$m}\,a",
                'e_type' => 1,
                'e' => "1 個あたりの価格を単価という。",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の数量を文字式で表しなさい。</p>
                        <p>a L のジュースを {$n} 人で等分したときの一人分の量[L]。</p>
                        ",
                'a_type' => 2,
                'a' => "\\frac{a}{\,{$n}\,}",
                'e_type' => 1,
                'e' => "a = " . 6*$n . " L なら、" . 6*$n . " ÷ {$n} = 6 L。",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の数量を文字式で表しなさい。</p>
                        <p>一辺の長さが " . $n . "a cm の正方形の面積[cm\(^2\)]。</p>
                        ",
                'a_type' => 2,
                'a' => $n**2 . "a^2",
                'e_type' => 3,
                'e' => "<p>長方形の面積は 縦 × 横 で求まる。</p>
                        <p>正方形は縦と横が等しいので、(" . $n . "a × " . $n . "a) = " . $n**2 . "a\(^2\) cm\(^2\)。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の数量を文字式で表しなさい。</p>
                        <p> a 円の {$n} 割引きの値段。</p>
                        ",
                'a_type' => 2,
                'a' => "0." . (10-$n) . "a \\left(=\\frac{" . (10 - $n) . "}{10} a \\right)",
                'e_type' => 3,
                'e' => "<p>a 円の {$n} 割が 0.{$n}a 円なので、</p>
                        <p>元の値段からこの分を引けばよい。</p>
                        <p>\(a - 0.{$n}a = 0." . (10-$n) . "a\)</p>
                        ",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "文字式で表す";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 文章からの立式
    public function setup_equation() {
        $l1 = 400 + 200 * rand(0, 10);  // 400～2400m
        $l2 = 400 + 200 * rand(0, 10);
        $L = $l1 + $l2;
        $t1 = rand(2, 10);
        $t2 = rand(2, 10);
        $T = $t1 + $t2;
        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>道のりが \(L\) m の 2 地点 A, B 間を、彦星は分速 \(a\) m で A 地点から B 地点に、</p>
                        <p>織姫は分速 \(b\) m で B 地点から A 地点に向かって同時刻に走り始める。</p>
                        <p>そのあと二人が途中で出会ったのは、出発してから \(t\) 分後であった。</p>
                        <p>\(L\) を \(a,b,t\) を使って表しなさい。</p>
                        ",
                'a_type' => 2,
                'a' => "L=a\,t+b\,t",
                'e_type' => 3,
                'e' => "<p>道のり \(L\) を表すので、他の量も m の単位に合わせる。</p>
                        <p>速さ × 時間 が道のりなので、二人が出会う地点を X とすると、</p>
                        <p>A, X 間の道のりは \(a\,t\)、X, B 間の道のりは \(b\,t\) と表せる。</p>
                        <p>よって、これらを合計すれば A, B 間の道のりになるので、\(L=a\,t + b\,t\)。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>昔あるところに彦星と織姫が暮らしていた。</p>
                        <p>ある日、彦星は分速 \(a\) m で駅に向かって歩いていた。</p>
                        <p>彦星がお弁当を忘れたことに気付いた織姫が、</p>
                        <p>彦星が家を出た \({$t1}\) 分後に家を出て、分速 \(b\) m で走って追いかけた。</p>
                        <p>織姫が彦星に追いついたのは、彦星が出発してから \(t\) 分後であった。</p>
                        <p>\(b\) を \(a,t\) を使って表しなさい。</p>
                        ",
                'a_type' => 2,
                'a' => "b=\\frac{at}{\,t-{$t1}\,}",
                'e_type' => 3,
                'e' => "<p>織姫が追いついたとき、二人が歩いた道のりが等しいことに注目する。</p>
                        <p>彦星は分速 \(a\) m で \(t\) 分歩いたので、その道のりは \((a\,t)\) m と表せる。</p>
                        <p>また、織姫は分速 \(b\) m で \((t-{$t1})\) 分走ったので、その道のりは \(b\,(t-{$t1})\) m と表せる。</p>
                        <p>これらの道のりは一致するので、\(a\,t = b\,(t-{$t1})\)。これを \(b\) について解けば、\(\displaystyle b=\\frac{at}{\,t-{$t1}\,}\)。",
            ],
            [
                'q_type' => 3,
                'q' => "<p>彦星の家から駅までは \(L\) m ある。</p>
                        <p>ある日、彦星は分速 \(a\) m で家から駅に向かって歩いていた。</p>
                        <p>家から {$l1} m 進んだところで織姫と会い、そこからは分速 \(b\) m で一緒に駅まで歩いた。</p>
                        <p>彦星が家をでてから駅に着くまでにかかった時間 \(T\) を、\(L,\,a,\,b\) を使って表しなさい。</p>
                        ",
                'a_type' => 2,
                'a' => "T=\\frac{ \,{$l1}\, }{a} + \\frac{ L - \,{$l1}\, }{b}",
                'e_type' => 3,
                'e' => "<p>彦星が一人で歩いた時間と、織姫と二人で歩いた時間にわけて考える。</p>
                        <p>彦星はまず {$l1} m を分速 \(a\) m で 歩いたので、かかった時間は \(\displaystyle \\frac{\,{$l1}\,}{a}\) 分と表せる。</p>
                        <p>また、織姫と会ってからは、残りの道のり \((L - {$l1})\) m を 分速 \(b\) m で歩いたので、</p>
                        <p>かかった時間は \(\displaystyle \\frac{ L - \,{$l1}\, }{b}\) 分と表せる。これらを合計すれば、\(\displaystyle T=\\frac{ \,{$l1}\, }{a} + \\frac{ L - \,{$l1}\, }{b}\)。</p>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "文章からの立式";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 座標の読み取り
    public function reading_coordinates() {
        $x = (-1)**rand(1,2) * rand(0, 4);
        $y = (-1)**rand(1,2) * rand(0, 4);

        // グラフ描画用
        $size = 300;    //viewportの大きさ
        $val_size = 10; //実際の座標の大きさ
        $scale = $size / $val_size; //縮尺

        // プロット用パラメータ
        $w_full = $size;
        $w_half = $size / 2;

        $plot_para = [
            'w_full' => $size,
            'w_half' => $size / 2,
        ];

        $plot_contents = "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . -$w_half . "\" y1=\"0\" x2 =\"" . $w_half*0.95 . "\" y2=\"0\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . -$w_half*0.95 . "\" x2=\"0\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"3\" marker-start=\"url(#arrow)\"/>
            <circle
                cx=\"" . ( $x * $scale ) . "\"
                cy=\"" . ( -$y * $scale ) . "\"
                r=\"8\"
                fill=\"red\"
            />
        ";
        // 座標軸を追加
        for ($i = -4; $i <= 4; $i++) {
            $plot_contents .= "<line x1=\"" . -$w_half . "\" y1=\"" . $i*$scale . "\" x2 =\"" . $w_half . "\" y2=\"" . $i*$scale . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            $plot_contents .= "<line x1=\"" . $i*$scale . "\" y1=\"" . -$w_half . "\" x2=\"" . $i*$scale . "\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
        }


        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 5,
                'q' => "<p>赤丸の位置の座標を答えなさい。</p>
                        <p>太線は \(x\) 軸と\(y\) 軸で、一目盛の大きさを 1 とする。</p>",
                'a_type' => 2,
                'a' => "({$x},\,{$y})",
                'e_type' => 3,
                'e' => "<div class=\"pl-5 text-left\">
                            <ul class='list-disc'>
                                <li>\(x\) 軸と \(y\) 軸の交点が原点で、その座標は \((0,\,0)\)。</li>
                                <li>\(x\) 軸は数直線と同じで、右が正、左が負。</li>
                                <li>\(y\) 軸も数直線と同じで、上が正、下が負。</li>
                            </ul>
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "座標の読み取り";
        return view('workbook.unit_template', compact('unitname','question','plot_para','plot_contents'));
    }

    // 比例（グラフ描画）
    public function plot_proportional_function() {
        $a_numerator = (-1)**rand(1,2) * rand(1, 4);
        $a_denominator = rand(1, 4);

        // 約分しておく
        $sim_frac = $this->simplify_fraction($a_numerator, $a_denominator);
        $a_numerator = $sim_frac['numerator'];
        $a_denominator = $sim_frac['denominator'];

        $a = $a_numerator / $a_denominator;
        $a_str = $this->fracnum_to_str($a_numerator, $a_denominator, "", 1);
        $ax_str = $this->fracnum_to_str($a_numerator, $a_denominator, "x", 1);
        $zougen_str = $a > 0 ? "増える" : "減る";

        // グラフ描画用
        $size = 300;    //viewportの大きさ
        $val_size = 12; //実際の座標の大きさ
        $scale = $size / $val_size; //縮尺

        // プロット用パラメータ
        $w_full = $size;
        $w_half = $size / 2;
        $from_x = -$size / 2;
        $to_x = $size / 2;
        $from_y = $a * (-$size / 2);
        $to_y = $a * ($size / 2);
        // 座標の表示場所
        if ($a > 0) {
            if ($a >= 1) {
                $posi_text = ['x' => ($a_denominator + 0.5)*$scale, 'y' => -($a_numerator - 0.5) * $scale ];
            // 0 < a < 1
            } else {
                $posi_text = ['x' => ($a_denominator - 2)*$scale, 'y' => -($a_numerator + 0.5) * $scale ];
            }
        // a < 0
        } else {
            if ($a <= -1) {
                $posi_text = ['x' => ($a_denominator + 0.5)*$scale, 'y' => -($a_numerator - 0.5) * $scale ];
            // -1 < a < 0
            } else {
                $posi_text = ['x' => ($a_denominator - 2)*$scale, 'y' => -($a_numerator - 1) * $scale ];
            }
        }

        $plot_par_a = [
            'w_full' => $size,
            'w_half' => $size / 2,
        ];

        $plot_con_a = "";
        // 座標軸を作成
        for ($i = -$val_size/2; $i <= $val_size/2; $i++) {
            $plot_con_a .= "<line x1=\"" . -$w_half . "\" y1=\"" . $i*$scale . "\" x2 =\"" . $w_half . "\" y2=\"" . $i*$scale . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            $plot_con_a .= "<line x1=\"" . $i*$scale . "\" y1=\"" . -$w_half . "\" x2=\"" . $i*$scale . "\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
        }

        $plot_con_a .= "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <marker id=\"arrow2\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"4\" markerHeight=\"4\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"blue\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . -$w_half . "\" y1=\"0\" x2 =\"" . $w_half*0.95 . "\" y2=\"0\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . -$w_half*0.95 . "\" x2=\"0\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"3\" marker-start=\"url(#arrow)\"/>
            <!-- 関数 -->
            <line x1=\"" . $from_x . "\" y1=" . -$from_y . " x2=\"" . $to_x . "\" y2=" . -$to_y . " stroke=\"red\" stroke-width=\"2\" />
            <!-- 解説用の点と補助線 -->
            <line x1=\"0\" y1=\"0\" x2=\"" . $a_denominator*$scale*0.95 . "\" y2=\"0\" stroke=\"blue\" stroke-width=\"3\" marker-end=\"url(#arrow2)\" />
            <line x1=\"" . $a_denominator*$scale . "\" y1=\"0\" x2=\"" . $a_denominator*$scale . 
                    "\" y2=" . -$a_numerator*$scale*0.9 . " stroke=\"blue\" stroke-width=\"3\" marker-end=\"url(#arrow2)\" />
            <circle cx=\"" . ( $a_denominator * $scale ) . "\" cy=\"" . ( -$a_numerator * $scale ) . "\" r=\"5\" fill=\"red\" />
            <text x=\"" . $posi_text['x'] . "\" y=\"" . $posi_text['y'] . "\" font-weight=\"bold\" font-size=\"22\" fill=\"red\" >
                ({$a_denominator},{$a_numerator})
            </text>
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の関数のグラフを描画しなさい。</p>
                         $$ y = {$ax_str} $$",
                'a_type' => 6,
                'a' => "<p>下図の赤線</p>",
                'e_type' => 3,
                'e' => "<div class=\"pl-5 text-left\">
                            <ul class='list-disc'>
                                <li>\(x = 0\) のとき \(y = 0\) なので、原点 \((0,\,0)\) を通る。</li>
                                <li>比例定数（\(x\) の係数）が正なら右上がり、負なら右下がり。</li>
                                <li>比例定数（\(x\) の係数）が \(\displaystyle {$a_str}\) なので、
                                    <span class=\"text-blue-600\">\(x\) が \({$a_denominator}\) 増えると \(y\) は \(" . abs($a_numerator) . "\) {$zougen_str}。</span></li>
                                    </ul>
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "比例（グラフ描画）";
        return view('workbook.unit_template', compact('unitname','question','plot_par_a','plot_con_a'));
    }

    // 比例（グラフの読み取り）
    public function read_proportional_function() {
        $a_numerator = (-1)**rand(1,2) * rand(1, 4);
        $a_denominator = rand(1, 4);

        // 約分しておく
        $sim_frac = $this->simplify_fraction($a_numerator, $a_denominator);
        $a_numerator = $sim_frac['numerator'];
        $a_denominator = $sim_frac['denominator'];

        $a = $a_numerator / $a_denominator;
        $a_str = $this->fracnum_to_str($a_numerator, $a_denominator, "", 1);
        $ax_str = $this->fracnum_to_str($a_numerator, $a_denominator, "x", 1);
        $zougen_str = $a > 0 ? "増える" : "減る";

        // グラフ描画用
        $size = 300;    //viewportの大きさ
        $val_size = 12; //実際の座標の大きさ
        $scale = $size / $val_size; //縮尺

        // プロット用パラメータ
        $w_full = $size;
        $w_half = $size / 2;
        $from_x = -$size / 2;
        $to_x = $size / 2;
        $from_y = $a * (-$size / 2);
        $to_y = $a * ($size / 2);
        // 座標の表示場所
        if ($a > 0) {
            if ($a >= 1) {
                $posi_text = ['x' => ($a_denominator + 0.5)*$scale, 'y' => -($a_numerator - 0.5) * $scale ];
            // 0 < a < 1
            } else {
                $posi_text = ['x' => ($a_denominator - 2)*$scale, 'y' => -($a_numerator + 0.5) * $scale ];
            }
        // a < 0
        } else {
            if ($a <= -1) {
                $posi_text = ['x' => ($a_denominator + 0.5)*$scale, 'y' => -($a_numerator - 0.5) * $scale ];
            // -1 < a < 0
            } else {
                $posi_text = ['x' => ($a_denominator - 2)*$scale, 'y' => -($a_numerator - 1) * $scale ];
            }
        }

        $plot_par_q = [
            'w_full' => $size,
            'w_half' => $size / 2,
        ];

        $plot_con_q = "";
        // 座標軸を作成
        for ($i = -$val_size/2; $i <= $val_size/2; $i++) {
            $plot_con_q .= "<line x1=\"" . -$w_half . "\" y1=\"" . $i*$scale . "\" x2 =\"" . $w_half . "\" y2=\"" . $i*$scale . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            $plot_con_q .= "<line x1=\"" . $i*$scale . "\" y1=\"" . -$w_half . "\" x2=\"" . $i*$scale . "\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
        }

        $plot_con_q .= "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <marker id=\"arrow2\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"4\" markerHeight=\"4\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"blue\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . -$w_half . "\" y1=\"0\" x2 =\"" . $w_half*0.95 . "\" y2=\"0\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . -$w_half*0.95 . "\" x2=\"0\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"3\" marker-start=\"url(#arrow)\"/>
            <!-- 関数 -->
            <line x1=\"" . $from_x . "\" y1=" . -$from_y . " x2=\"" . $to_x . "\" y2=" . -$to_y . " stroke=\"red\" stroke-width=\"2\" />
        ";
        $plot_par_e = $plot_par_q;
        $plot_con_e = $plot_con_q . "
            <!-- 解説用の点と補助線 -->
            <line x1=\"0\" y1=\"0\" x2=\"" . $a_denominator*$scale*0.95 . "\" y2=\"0\" stroke=\"blue\" stroke-width=\"3\" marker-end=\"url(#arrow2)\" />
            <line x1=\"" . $a_denominator*$scale . "\" y1=\"0\" x2=\"" . $a_denominator*$scale . 
                    "\" y2=" . -$a_numerator*$scale*0.9 . " stroke=\"blue\" stroke-width=\"3\" marker-end=\"url(#arrow2)\" />
            <circle cx=\"" . ( $a_denominator * $scale ) . "\" cy=\"" . ( -$a_numerator * $scale ) . "\" r=\"5\" fill=\"red\" />
            <text x=\"" . $posi_text['x'] . "\" y=\"" . $posi_text['y'] . "\" font-weight=\"bold\" font-size=\"22\" fill=\"red\" >
                ({$a_denominator},{$a_numerator})
            </text>
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 6,
                'q' => "次のグラフを関数の式で表しなさい。",
                'a_type' => 2,
                'a' => "y = {$ax_str}",
                'e_type' => 6,
                'e' => "<div class=\"pl-5 text-left\">
                            <ul class='list-disc'>
                                <li>原点 \((0,\,0)\) を通る直線なので、比例の式（\(y=ax\)）で表せる。</li>
                                <li><span class=\"text-blue-600\">\(x\) が \({$a_denominator}\) 増えると \(y\) は \(" . abs($a_numerator) . "\) {$zougen_str}ので、</span>
                                    比例定数 \(a\) は \(\displaystyle {$a_str}\)。
                                </li>
                            </ul>
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "比例（グラフの読み取り）";
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_e','plot_con_e'));
    }

    // 比例（表）
    public function table_proportional_function() {
        // 変数
        $a = (-1)**rand(1, 2) * rand(1, 4);
        $diff = rand(1, 4); // xの値の差
        $x1 = (-1)**rand(1, 2) * rand(1, 5);

        $x2 = $x1 + $diff;
        $x3 = $x2 + $diff;
        $x4 = $x3 + $diff;
        $y1 = $a * $x1;
        $y2 = $a * $x2;
        $y3 = $a * $x3;
        $y4 = $a * $x4;

        $a_str = $this->num_to_str($a, 1, 1);

        $xy_table = "<table class=\"border-collapse border border-gray-400 m-auto table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 w-20\">\(x\)</td>
                            <td class=\"border border-gray-400 w-20\">\({$x1}\)</td>
                            <td class=\"border border-gray-400 w-20\">\({$x2}\)</td>
                            <td class=\"border border-gray-400 w-20\">\({$x3}\)</td>
                            <td class=\"border border-gray-400 w-20\">\({$x4}\)</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 w-20\">\(y\)</td>
                            <td class=\"border border-gray-400 w-20\">\({$y1}\)</td>
                            <td class=\"border border-gray-400 w-20\"></td>
                            <td class=\"border border-gray-400 w-20\">（　　）</td>
                            <td class=\"border border-gray-400 w-20\">\({$y4}\)</td>
                        </tr>
                    </table>
                    ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>\(y\) は \(x\) に比例する。表中の（　　）に入る数を答えなさい。</p>
                        {$xy_table}",
                'a_type' => 2,
                'a' => "{$y3}",
                'e_type' => 3,
                'e' => "<p>\(y\) が \(x\) に比例するので、\(y = ax\) の関係が成り立つ。</p>
                        <p>表の一列目の値（\(x={$x1},\,y={$y1}\)）を代入すると、\({$y1} = a \\times " . $this->add_braket($x1) . "\)。</p>
                        <p>これより、\(a = {$a}\)。よって、表の三列目の \(y\) の値を \(y_3\) とすれば、</p>
                        <p>\(y_3 = ax_3 = {$a} \\times " . $this->add_braket($x3) . " = {$y3}\).</p>
                        <p>【補足】</p>
                        <p>表の四列目の値（\(x={$x4},\,y={$y4}\)）を \(y=ax\) に代入すると、\({$y4} = a \\times " . $this->add_braket($x4) . "\)。</p>
                        <p>これより、\(a = {$a}\)。このように、表の四列目 \(x,\,y\) を使って \(a\) を求めても構わない。</p>
                        ",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "比例（表）";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 比例（変域）
    public function domain_proportional_function() {
        // |a| = 1/2, 1, 2, 3 のいずれか
        $a_numerators = [1, 2, 4, 6];
        $a_idx = rand(0, 3);
        $a_numerator = (-1)**rand(1, 2) * $a_numerators[$a_idx];
        $a_denominator = 2;

        // 約分しておく
        $sim_frac = $this->simplify_fraction($a_numerator, $a_denominator);
        $a_numerator = $sim_frac['numerator'];
        $a_denominator = $sim_frac['denominator'];

        $a = $a_numerator / $a_denominator;
        $a_str = $this->fracnum_to_str($a_numerator, $a_denominator, "", 1);
        $ax_str = $this->fracnum_to_str($a_numerator, $a_denominator, "x", 1);

        // 変域
        $x1 = -rand(1, 4);
        $x2 = rand(1, 4);
        // a=1/2 のときは、解説の表記を簡単にする（yを整数値にする）ためにx1,x2を偶数にする。
        if (abs($a) < 1) {
            $x1 *= 2;
            $x2 *= 2;
        }
        $y1 = $a * $x1;
        $y2 = $a * $x2;

        // グラフ描画用
        $size = 300;    //viewportの大きさ
        $val_size = max([abs($x1), abs($x2), abs($y1), abs($y2)]) * 4; //実際の座標の大きさ
        $scale = $size / $val_size; //縮尺
        // $py = $a * $a_denominator + $b;    // プロットする点Pでの y の値

        // プロット用パラメータ
        $w_full = $size;
        $w_half = $size / 2;
        $from_x = $x1 * $scale;
        $to_x = $x2 * $scale;
        $from_y = ($a * $x1) * $scale;
        $to_y = ($a * $x2) * $scale;

        $plot_par_e = [
            'w_full' => $size,
            'w_half' => $size / 2,
        ];

        $plot_con_e = "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <marker id=\"arrow2\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"4\" markerHeight=\"4\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"blue\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . -$w_half . "\" y1=\"0\" x2 =\"" . $w_half*0.95 . "\" y2=\"0\" stroke=\"black\" stroke-width=\"1\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . -$w_half*0.95 . "\" x2=\"0\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"1\" marker-start=\"url(#arrow)\"/>
            <!-- 関数 -->
            <line x1=\"" . $from_x . "\" y1=" . -$from_y . " x2=\"" . $to_x . "\" y2=" . -$to_y . " stroke=\"red\" stroke-width=\"2\" />
            <!-- 変域 -->
            <line x1=\"" . $from_x . "\" y1=\"0\" x2=\"" . $to_x . "\" y2=\"0\" stroke=\"blue\" stroke-width=\"2\" />
            <circle cx=\"" . ( $x1 * $scale ) . "\" cy=\"0\" r=\"4\" fill=\"blue\" stroke=\"blue\" stroke-width=\"1\" />
            <circle cx=\"" . ( $x2 * $scale ) . "\" cy=\"0\" r=\"4\" fill=\"none\" stroke=\"blue\" stroke-width=\"1\" />
            <line x1=\"0\" y1=\"" . -$from_y . "\" x2=\"0\" y2=\"" . -$to_y . "\" stroke=\"green\" stroke-width=\"2\" />
            <circle cx=\"0\" cy=\"" . ( -$y1 * $scale ) . "\" r=\"4\" fill=\"green\" stroke=\"green\" stroke-width=\"1\" />
            <circle cx=\"0\" cy=\"" . ( -$y2 * $scale ) . "\" r=\"4\" fill=\"none\" stroke=\"green\" stroke-width=\"1\" />
            <!-- 端点 -->
            <circle cx=\"" . ( $x1 * $scale ) . "\" cy=\"" . ( -$y1 * $scale) . "\" r=\"5\" fill=\"red\" />
            <text x=\"" . ($x1 + 1) * $scale . "\" y=\"" . -$y1 * $scale . "\" font-weight=\"bold\" font-size=\"22\" fill=\"red\" >
                ({$x1},{$y1})
            </text>
            <circle cx=\"" . ( $x2 * $scale ) . "\" cy=\"" . ( -$y2 * $scale) . "\" r=\"5\" fill=\"none\" stroke=\"red\" stroke-width=\"2\" />
            <text x=\"" . ($x2 + 1) * $scale . "\" y=\"" . -$y2 * $scale . "\" font-weight=\"bold\" font-size=\"22\" fill=\"red\" >
                ({$x2},{$y2})
            </text>
            <!-- 軸から端点の補助線 -->
            <line x1=\"" . $from_x . "\" y1=\"" . -$from_y . "\" x2=\"0\" y2=\"" . -$from_y . "\" stroke=\"green\" stroke-width=\"1\" stroke-dasharray=\"2\" />
            <line x1=\"" . $to_x . "\" y1=\"" . -$to_y . "\" x2=\"0\" y2=\"" . -$to_y . "\" stroke=\"green\" stroke-width=\"1\" stroke-dasharray=\"2\" />
            <line x1=\"" . $from_x . "\" y1=\"" . -$from_y . "\" x2=\"" . $from_x . "\" y2=\"0\" stroke=\"blue\" stroke-width=\"1\" stroke-dasharray=\"2\" />
            <line x1=\"" . $to_x . "\" y1=\"" . -$to_y . "\" x2=\"" . $to_x . "\" y2=\"0\" stroke=\"blue\" stroke-width=\"1\" stroke-dasharray=\"2\" />
        ";

        $exp_x2y_str_common = "<p>変域の両端（\(x={$x1},\,x={$x2}\)）での \(y\) の値をそれぞれ求める。\(\displaystyle y = {$ax_str}\) より、</p>
                    <div class=\"pl-5 text-center\">
                        <p>\(x = {$x1}\) のとき、\(\displaystyle y = {$a_str} \\times ({$x1}) = {$y1}.\)</p>
                        <p>\(x = {$x2}\) のとき、\(\displaystyle y = {$a_str} \\times {$x2} = {$y2}.\)</p>
                    </div>";

        if ($a > 0) {
            $a_x2y_str = "{$y1}\leqq y <{$y2}";
            $exp_x2y_str = "{$exp_x2y_str_common}
                        <p>よって、\(({$x1},\,{$y1}),\,({$x2},\,{$y2})\) の二点間が変域になるので、\(y\) の変域は <span class=\"text-green-600\">\({$y1}\leqq y <{$y2}\)</span>.</p>
                        <p>(※)<span class=\"text-blue-600\">\({$x1}\leqq x <{$x2}\)</span> より \(x={$x2}\) の点は含まないため、対応する \(y={$y2}\) も変域に含めてはならない。</p>
                        <p>つまり、\(y\leqq {$y2}\) としてはならない。下のグラフのイメージをしっかり描けるようにしておくこと。</p>";
            $q_y2x_str = $a_x2y_str;
            $exp_y2x_str = "<p>変域の両端（\(y={$y1},\,y={$y2}\)）での \(x\) の値をそれぞれ求める。\(\displaystyle y = {$ax_str}\) より、</p>
                        <div class=\"pl-5 text-center\">
                            <p>\(y = {$y1}\) のとき、\(\displaystyle {$y1} = {$ax_str}\)。これを解いて、\(x = {$x1}\).</p>
                            <p>\(y = {$y2}\) のとき、\(\displaystyle {$y2} = {$ax_str}\)。これを解いて、\(x = {$x2}\).</p>
                        </div>
                        <p>よって、\(({$x1},\,{$y1}),\,({$x2},\,{$y2})\) の二点間が変域になるので、\(x\) の変域は <span class=\"text-blue-600\">\({$x1}\leqq x <{$x2}\)</span>.</p>
                        <p>(※)<span class=\"text-green-600\">\({$q_y2x_str}\)</span> より \(y={$y2}\) の点は含まないため、対応する \(x={$x2}\) も変域に含めてはならない。</p>
                        <p>つまり、\({$x2}\leqq x\) としてはならない。下のグラフのイメージをしっかり描けるようにしておくこと。</p>";
        } else {
            $a_x2y_str = "{$y2}< y \leqq{$y1}";
            $exp_x2y_str = "{$exp_x2y_str_common}
                        <p>よって、\(({$x1},\,{$y1}),\,({$x2},\,{$y2})\) の二点間が変域になるので、\(y\) の変域は <span class=\"text-green-600\">\({$y2}< y \leqq{$y1}\)</span>.・・・(※)</p>
                        <p>傾きが負の場合は \(x\) と \(y\) の大小関係が逆転するので注意すること。\(y={$y1}\) は最大値であり、最小値ではない。</p> 
                        <p>(※)<span class=\"text-blue-600\">\({$x1}\leqq x <{$x2}\)</span> より \(x={$x2}\) の点は含まないため、対応する \(y={$y2}\) も変域に含めてはならない。</p>
                        <p>つまり、\({$y2}\leqq y\) としてはならない。下のグラフのイメージをしっかり描けるようにしておくこと。</p>";
            $q_y2x_str = $a_x2y_str;
            $exp_y2x_str = "<p>変域の両端（\(y={$y2},\,y={$y1}\)）での \(x\) の値をそれぞれ求める。\(\displaystyle y = {$ax_str}\) より、</p>
                        <div class=\"pl-5 text-center\">
                            <p>\(y = {$y2}\) のとき、\(\displaystyle {$y2} = {$ax_str}\)。これを解いて、\(x = {$x2}\).</p>
                            <p>\(y = {$y1}\) のとき、\(\displaystyle {$y1} = {$ax_str}\)。これを解いて、\(x = {$x1}\).</p>
                        </div>
                        <p>よって、\(({$x2},\,{$y2}),\,({$x1},\,{$y1})\) の二点間が変域になるので、\(x\) の変域は <span class=\"text-blue-600\">\({$x1}\leqq x <{$x2}\)</span>.・・・(※)</p>
                        <p>傾きが負の場合は \(x\) と \(y\) の大小関係が逆転するので注意すること。\(x={$x1}\) は最小値であり、最大値ではない。</p> 
                        <p>(※)<span class=\"text-green-600\">\({$q_y2x_str}\)</span> より \(y={$y2}\) の点は含まないため、対応する \(x={$x2}\) も変域に含めてはならない。</p>
                        <p>つまり、\({$x2}\leqq x\) としてはならない。下のグラフのイメージをしっかり描けるようにしておくこと。</p>";
        }

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の関数について、\(y\) の変域を求めなさい。</p>
                         $$ y = {$ax_str}$$
                         $$ ({$x1}\leqq x <{$x2})$$",
                'a_type' => 2,
                'a' => $a_x2y_str,
                'e_type' => 6,
                'e' => "{$exp_x2y_str}",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の関数について、\(x\) の変域を求めなさい。</p>
                         $$ y = {$ax_str}$$
                         $$ ({$q_y2x_str})$$",
                'a_type' => 2,
                'a' => "{$x1}\leqq x <{$x2}",
                'e_type' => 6,
                'e' => "{$exp_y2x_str}",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "比例（変域）";
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    }

    // 反比例（グラフ読取）
    public function read_inverse_proportion_function() {
        $unitname = "反比例（グラフ読取）";
        $result = $this->get_read_inverse_proportion_function();
        $question = $result['question'];
        $plot_par_q = $result['plot_par_q'];
        $plot_con_q = $result['plot_con_q'];
        $plot_par_e = $result['plot_par_e'];
        $plot_con_e = $result['plot_con_e'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_e','plot_con_e'));
    }
    public function get_read_inverse_proportion_function() {
        // グラフ描画用パラメータ
        $size = 400;    //viewportの大きさ
        $margin = 0;   // 余白の大きさ
        $x_range = 12; //実際のx座標の範囲（-6<x<6 なら12）
        $y_range = 12; //実際のy座標の範囲（-6<y<6 なら12）
        $x_unit = ($size - 2 * $margin) / $x_range;    // SVGでの x 1つ分の大きさ
        $y_unit = ($size - 2 * $margin) / $y_range;    // SVGでの y 1つ分の大きさ
        $x_delimiter_size = 5;  // 目盛りの値を表示する単位
        $y_delimiter_size = 5;

        $x_min = - $x_range / 2;
        $x_max = $x_range / 2;
        $y_min = - $y_range / 2;
        $y_max = $y_range / 2;

        $plot_par_q = $plot_par_e = [
            'vb_width' => $size,
            'vb_height' => $size,
            'vb_xfrom' => $x_min * $x_unit,
            'vb_yfrom' => $y_min * $y_unit,
        ];

        /***** 関数生成 ******/
        $a_abs_seed =  [1, 2, 3, 6, 8, 9, 12];
        $a_abs = $a_abs_seed[rand(0, count($a_abs_seed) - 1)];
        $a_sign = (-1)**rand(1, 2);
        $a = $a_sign * $a_abs;  // 比例定数
        $func_str = ($a_sign == 1) ? "\\frac{{$a_abs}}{\,x\,}" : "-\\frac{{$a_abs}}{\,x\,}";  // 関数形（表示用）

        // 座標を計算して配列に格納
        $points_p = $points_n = []; //座標を格納する配列（p:x>0、n:x<0）
        $dx = 0.1;
        for ($x = $dx; $x <= $x_max; $x += $dx) {
            $y = $a / $x;

            // 数学座標をSVG座標に変換する
            $svgXp = $x * $x_unit;
            $svgYp = -$y * $y_unit;   // y はSVGでは下方向が正
            $svgXn = -$x * $x_unit;
            $svgYn = $y * $y_unit;   // y はSVGでは下方向が正

            $points_p[] = "$svgXp,$svgYp";
            $points_n[] = "$svgXn,$svgYn";
        }
        $path_p = implode(' ', $points_p);
        $path_n = implode(' ', $points_n);

        // 座標軸を作成
        $plot_axis_main = "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"9\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . $x_min * $x_unit . "\" y1=\"0\" x2 =\"" . $x_max * $x_unit . "\" y2=\"0\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . $y_min * $y_unit . "\" x2=\"0\" y2=\"" . $y_max * $y_unit . "\" stroke=\"black\" stroke-width=\"3\" marker-start=\"url(#arrow)\"/>
        ";

        // 座標軸（補助線）と区切りの目盛りを作成
        $plot_axis_sub = $plot_axis_delimiter = "";
        for ($x = $x_min; $x <= $x_max; $x++) {
            $plot_axis_sub .= "<line x1=\"" . $x * $x_unit . "\" y1=\"" . $y_min * $y_unit . "\" x2=\"" . $x * $x_unit . "\" y2=\"" . $y_max * $y_unit . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            if (($x != 0) && ($x % $x_delimiter_size == 0)) {
                $plot_axis_delimiter .= "
                    <line x1=\"" . $x * $x_unit . "\" y1=\"" . -0.2 * $y_unit . "\" x2=\"" . $x * $x_unit . "\" y2=\"" . 0.2 * $y_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
                    <text x=\"" . $x * $x_unit . "\" y=\"" . -0.4 * $y_unit . "\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"20\" fill=\"black\" >
                        {$x}
                    </text>
                ";
            }
        }
        for ($y = $y_min; $y <= $y_max; $y++) {
            $plot_axis_sub .= "<line x1=\"" . $x_min * $x_unit . "\" y1=\"" . $y * $y_unit . "\" x2 =\"" . $x_max * $x_unit . "\" y2=\"" . $y * $y_unit . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            if (($y != 0) && ($y % $x_delimiter_size == 0)) {
                $plot_axis_delimiter .= "
                    <line x1=\"" . -0.2 * $x_unit . "\" y1=\"" . $y * $y_unit . "\" x2=\"" . 0.2 * $x_unit . "\" y2=\"" . $y * $y_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
                    <text x=\"" . -0.6 * $x_unit . "\" y=\"" . $y * $y_unit . "\" text-anchor=\"middle\" dominant-baseline=\"middle\" font-weight=\"bold\" font-size=\"20\" fill=\"black\" >
                        " . -$y . "
                    </text>
                ";
            }
        }

        // 問題用のグラフ作成
        $plot_con_q = $plot_axis_main . $plot_axis_sub . $plot_axis_delimiter . "
            <!-- 関数 -->
            <polyline points=\"{$path_p}\" fill=\"none\" stroke=\"blue\" stroke-width=\"2\"/>
            <polyline points=\"{$path_n}\" fill=\"none\" stroke=\"blue\" stroke-width=\"2\"/>
        ";

        // 解説用のグラフ作成
        if ($a_abs % 3 == 0) {
            $sample_x = $a_abs / 3;
        } elseif ($a_abs % 2 == 0) {
            $sample_x = $a_abs / 2;
        } else {
            $sample_x = $a_abs;
        }
        $sample_y = $a / $sample_x;
        $plot_con_e = $plot_con_q . "
            <!-- 解説用の座標 -->
            <circle cx=\"" . $sample_x * $x_unit . "\" cy=\"" . -$sample_y * $y_unit . "\" r=\"5\" fill=\"red\" />
            <text x=\"" . $sample_x * $x_unit + 5 . "\" y=\"" . -$sample_y * $y_unit . "\" font-weight=\"bold\" font-size=\"22\" fill=\"red\" >
                ({$sample_x},{$sample_y})
            </text>
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 8,
                'q' => "次の反比例のグラフを関数の式で表しなさい。",
                'a_type' => 2,
                'a' => "y = {$func_str}",
                'e_type' => 8,
                'e' => "<div class=\"leading-[3]\">
                            <p>
                                反比例の式は、\(\displaystyle y=\\frac{a}{\,x\,}\) で表せる。グラフを見ると 
                                <span class=\"text-red-500\">\(({$sample_x},\,{$sample_y})\)</span> 
                                を通っているので、これを
                            </p>
                            <p>
                                代入すると \(\displaystyle {$sample_y}=\\frac{a}{\,{$sample_x}\,}\)。これを \(a\) について解けば、\(a = {$a}\)。
                                よって、反比例の式は \(\displaystyle y = {$func_str}\)。
                            </p>
                        </div>
                        <div class=\"leading-[2] mb-4\">
                            <p>【補足：比例定数 \(a\) を簡単に求める方法】</p>
                            <p>
                                反比例の式を変形すると \(a = xy\) になるので、これに 
                                <span class=\"text-red-500\">\(({$sample_x},\,{$sample_y})\)</span> 
                                を代入して
                            </p>
                            <p>\(a = {$sample_x} \\times " . $this->add_braket($sample_y) . " = {$a}\) としても \(a\) は求まる。こちらの方が簡単に求まるのでお勧めだ。</p>
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question','plot_par_q','plot_con_q','plot_par_e','plot_con_e');
    }


    // 基本図形の公式
    public function formulas_basic_shapes(Request $request) {
        $r = rand(1, 6);    // 円の半径
        $theta = 60 * rand(1, 5);   // おうぎ形の中心角
        $h = rand(2, 5);
        $r2_str = $this->fracnum_to_str($r**2, 1, "\,\pi", 1);
        $V_sphere_str = $this->fracnum_to_str(4 * $r**3, 3, "\,\pi", 1);
        $S_sphere_str = $this->fracnum_to_str(4 * $r**2, 1, "\,\pi", 1);
        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>半径が {$r} cm の円について、円周の長さを求めなさい。",
                'a_type' => 2,
                'a' => 2 * $r . "\,\pi\,\mathrm{cm}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2]\">
                            <p>半径 \(r\) の円について、円周の長さは \(2 \,\pi r\) なので、\(2\,\pi \\times {$r} = " . 2 * $r . "\,\pi\,\mathrm{cm}\).</p>
                            <p>【補足】</p>
                            <p>そもそも<span class=\"underline\">円周率とは、直径に対する円周の長さの比率と定義される</span>。</p>
                            <p>そのため、円周の長さを \(l\) とすると、\(\displaystyle \pi = \\frac{l}{\,2r\,}\) が円周率の定義式である。</p>
                            <p>これを \(l\) について解けば、\(l = 2\,\pi r\) となる。</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>半径が {$r} cm の円について、面積を求めなさい。",
                'a_type' => 2,
                'a' => "{$r2_str}\,\mathrm{cm}^2",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2]\">
                            <p>半径 \(r\) の円について、面積は \(\pi r^2\) なので、\(\pi \\times {$r}^2 = {$r2_str}\,\mathrm{cm}^2\).</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>底面の半径が {$r} cm、高さが {$h} cm の円錐の体積を求めなさい。",
                'a_type' => 2,
                'a' => $this->fracnum_to_str($r**2 * $h, 3, "\,\pi", 1) . "\,\mathrm{cm}^3",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2]\">
                            <p>底面積 \(S\)、高さ \(h\) の円錐の体積は、\(\displaystyle \\frac{1}{\,3\,} Sh \) である。</p>
                            <p>底面は半径 {$r} cm の円なので、\(S = \pi r^2 = \pi \\times {$r}^2 = {$r2_str}\,\mathrm{cm}^2\)。</p>
                            <p>よって円錐の体積は、\(\displaystyle \\frac{1}{\,3\,} \\times {$r2_str}\,\mathrm{cm}^2 \\times {$h}\,\mathrm{cm} = "
                                . $this->fracnum_to_str($r**2 * $h, 3, "\,\pi", 1) . "\,\mathrm{cm}^3\).</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>底面の半径が {$r} cm、高さが {$h} cm の円柱の体積を求めなさい。",
                'a_type' => 2,
                'a' => $r**2 * $h . "\,\pi\,\mathrm{cm}^3",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2]\">
                            <p>底面積 \(S\)、高さ \(h\) の円柱の体積は、\( Sh \) である。</p>
                            <p>底面は半径 {$r} cm の円なので、\(S = \pi r^2 = \pi \\times {$r}^2 = {$r2_str}\,\mathrm{cm}^2\)。</p>
                            <p>よって円柱の体積は、\({$r2_str}\,\mathrm{cm}^2 \\times {$h}\,\mathrm{cm} = "
                                . $r**2 * $h . "\,\pi\,\mathrm{cm}^3\).</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>半径が {$r} cm の球の体積を求めなさい。",
                'a_type' => 2,
                'a' => "{$V_sphere_str}\,\mathrm{cm}^3",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2]\">
                            <p>半径 \(r\) の球の体積は \(\displaystyle \\frac{4}{\,3\,} \pi r^3 \) なので、</p>
                            $$ \\frac{4}{\,3\,} \pi \\times {$r}^3 = {$V_sphere_str}\,\mathrm{cm}^3.$$
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>半径が {$r} cm の球の表面積を求めなさい。",
                'a_type' => 2,
                'a' => "{$S_sphere_str}\,\mathrm{cm}^2",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2]\">
                            <p>半径 \(r\) の球の表面積は \(4 \pi r^2 \) なので、</p>
                            $$ 4 \pi \\times {$r}^2 = {$S_sphere_str}\,\mathrm{cm}^2.$$
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "基本図形の公式";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // おうぎ形
    public function fan_figure(Request $request) {
        // グラフ描画用
        $size = 300;    //viewportの大きさ
        $val_size = 12; //実際の座標の大きさ
        $scale = $size / $val_size; //縮尺
        
        // 変数
        $a = 30 * rand(1, 6);  // 中心角：15～180°
        $r = rand(1, 9);
        $l = $this->simplify_fraction(2*$a*$r, 360);    //孤の長さ/pi
        $l_str = $this->fracnum_to_str($l['numerator'], $l['denominator'], "\,\pi", 1);
        $l_coeff_str = $this->fracnum_to_str($l['numerator'], $l['denominator'], "", 1);
        $theta = 2 * M_PI * $a / 360;   // 中心角（ラジアン）
        $ratio = $this->simplify_fraction($a, 360);
        $Sf = $this->simplify_fraction($a * $r**2, 360);
        $Sf_str = $this->fracnum_to_str($Sf['numerator'], $Sf['denominator'], "\,\pi", 1);
        $S_circ_str = $this->fracnum_to_str($r**2, 1, "\,\pi", 1);
        // $Sfl = $this->simplify_fraction($a * $r**2, 360);
        // $Sfl_str = $this->fracnum_to_str($Sf['numerator'], $Sf['denominator'], "\,\pi", 1);
        // $S_f = $a * $r**2 / 360;    // 扇形の面積/pi

        // プロット用
        $pr = 0.8 * $size / 2;
        $end_x = $pr * cos($theta);
        $end_y = $pr * sin($theta);

        // 角度表示用
        $ur = 0.2 * $size / 2;
        $ux = $ur * cos($theta);
        $uy = -$ur * sin($theta);   // svg の y 座標は下が正なので、-1 をかけておく。
        // $theta_unit = 2 * M_PI * $a / 360;
        $ur_end_x = $ur * cos($theta);
        $ur_end_y = $ur * sin($theta);

        // プロット用パラメータ
        $w_full = $size;
        $w_half = $size / 2;
        
        $plot_par_e = [
            'w_full' => $w_full,
            'w_half' => $w_half,
        ];

        $plot_con_e = "";
        // 座標軸を作成
        for ($i = -$val_size/2; $i <= $val_size/2; $i++) {
            $plot_con_e .= "<line x1=\"" . -$w_half . "\" y1=\"" . $i*$scale . "\" x2 =\"" . $w_half . "\" y2=\"" . $i*$scale . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            $plot_con_e .= "<line x1=\"" . $i*$scale . "\" y1=\"" . -$w_half . "\" x2=\"" . $i*$scale . "\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
        }

        $plot_con_e .= "   
            <circle cx=\"0\" cy=\"0\" r=\"{$pr}\" fill-opacity=\"0.1\"/>
            <!-- M 始点(x y) L 孤の描き始めの点(x y) A (半径 半径), x軸回転度数, 0, 0, 孤の終点(x y) Z -->
            <path d=\"M 0 0 L {$pr} 0 A {$pr} {$pr}, 0, 0, 0, {$end_x} -{$end_y} Z\" fill=\"#00FF00A0\" stroke=\"black\" stroke-width=\"2\" />
            <path d=\"M 0 0 L {$ur} 0 A {$ur} {$ur}, 0, 0, 0, {$ur_end_x} -{$ur_end_y} Z\" fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />   
            <text x=\"35\" y=\"-5\" font-weight=\"bold\" font-size=\"18\" >
                {$a}°
            </text>
            ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            // [
            //     'q_type' => 6,
            //     'q' => "<p>半径が等しい円とおうぎ形を考える。</p>
            //             <p>円の面積をS、おうぎ形の中心角を{$a}\(^{\circ}\)とする。</p>
            //             <p>おうぎ形の面積を、Sを使って表しなさい。",
            //     'a_type' => 2,
            //     'a' => "\\frac{{$ratio['numerator']}}{\,{$ratio['denominator']}\,}S",
            //     'e_type' => 3,
            //     'e' => "<p>半径が等しい 2 つのおうぎ形の面積比は、中心角の比に等しい。</p>
            //             <p>円は中心角 360° のおうぎ形と考えられるので、おうぎ形の面積を \(S_f\) とすると、</p>
            //             <p class=\"text-center\">\(S_f : S = {$a}^{\circ} : 360^{\circ}\)</p>
            //             <p>よって、\(\displaystyle S_f = \\frac{{$a}}{\,360\,}S = \\frac{{$ratio['numerator']}}{\,{$ratio['denominator']}\,}S 。\)</p>
            //             ",
            // ],
            // [
            //     'q_type' => 6,
            //     'q' => "<p>半径 \(r\) が等しい円とおうぎ形を考える。</p>
            //             <p>円の面積を \(S\)、おうぎ形の孤の長さを \(l\) とする。</p>
            //             <p>おうぎ形の面積を、\(r,\,S\) を使って表しなさい。",
            //     'a_type' => 2,
            //     'a' => "\\frac{l}{\,2\pi r\,}\,S",
            //     'e_type' => 3,
            //     'e' => "<p>半径が等しい 2 つのおうぎ形の面積比は、孤の長さの比に等しい。</p>
            //             <p>円は、孤の長さが \(2\pi r\) （＝円周）のおうぎ形と考えられるので、</p>
            //             <p>おうぎ形の面積を \(S_f\) とすると、\(S_f : S = l : 2\pi r\)</p>
            //             <p>よって、\(\displaystyle S_f = \\frac{l}{\,2\pi r\,}S\).</p>
            //             ",
            // ],
            [
                'q_type' => 3,
                'q' => "<p>半径 {$r} cm、中心角 {$a}\(^{\circ}\) のおうぎ形の面積を求めなさい。",
                'a_type' => 2,
                'a' => "{$Sf_str} \,\mathrm{cm}^2",
                'e_type' => 6,
                'e' => "<p>まず、半径が同じく {$r} cm の円の面積を \(S_c\) として考えると、\(S_c = \pi r^2 = \pi \\times {$r}^2 = {$S_circ_str} \,\mathrm{cm}^2\).</p>
                        <p>半径が同じおうぎ形と円を比べると、その面積比は中心角の比に等しい。よって、おうぎ形の面積を</p>
                        <p class=\"mb-4\">\(S_f\) とすると、\(S_f : {$S_circ_str} = {$a}^{\circ} : 360^{\circ}\) が成り立つので、
                            \(\displaystyle S_f = {$S_circ_str} \\times \\frac{{$a}}{\,360\,} = {$Sf_str}\,\mathrm{cm}^2\).</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>半径 \({$r}\) cm、孤の長さが \(\displaystyle {$l_str}\) cm のおうぎ形の面積を求めなさい。",
                'a_type' => 2,
                'a' => "{$Sf_str} \,\mathrm{cm}^2",
                'e_type' => 3,
                'e' => "<p>まず、半径が同じく \({$r}\) cm の円の面積を \(S\) として考えると、\(S = \pi r^2 = \pi \\times {$r}^2 = {$S_circ_str} \,\mathrm{cm}^2\).</p>
                        <p>半径が同じおうぎ形と円を比べると、その面積比は（孤の長さ：円周）の比に等しい。</p>
                        <p>円周は \(2\pi r = 2\pi \\times {$r} = " . 2*$r . "\pi\,\mathrm{cm}\)なので、おうぎ形の面積を\(S_f\) とすると、</p>
                        <p>\(\displaystyle S_f : {$S_circ_str} = {$l_str} : " . 2*$r . "\pi \) が成り立つ。これを解いて、
                            \(\displaystyle S_f = {$Sf_str}\,\mathrm{cm}^2 \).</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>半径 \({$r}\) cm、面積 \(\displaystyle {$Sf_str}\) cm\(^2\) のおうぎ形の中心角を求めなさい。",
                'a_type' => 2,
                'a' => "{$a}^{\circ}",
                'e_type' => 3,
                'e' => "<p>まず、半径が同じく \({$r}\) cm の円の面積を \(S\) として考えると、\(S = \pi r^2 = \pi \\times {$r}^2 = {$S_circ_str} \,\mathrm{cm}^2\).</p>
                        <p>半径が同じおうぎ形と円を比べると、その面積比は中心角の比に等しい。よって、おうぎ形の中心角を</p>
                        <p>\(a^{\circ}\) とすると、\(\displaystyle {$Sf_str} : {$S_circ_str} = a^{\circ} : 360^{\circ}\) が成り立つ。
                            これを解いて、\(\displaystyle a = {$a}^{\circ} \).</p>
                        ",
            ],
        ];
        // $q_index = rand(0,count($questions)-1);
        // $question = $questions[$q_index];

        // チェックボックスの値を取得。
        $flag1 = $request->boolean('flag1');    // 面積
        $flag2 = $request->boolean('flag2');    // 中心角
        $flags = ['flag1' => '面積', 'flag2' => '中心角'];
        if ($flag1 == true && $flag2 == false) {
            $q_index = rand(0, 1);
            $question = $questions[$q_index];
        } else if ($flag1 == false && $flag2 == true) {
            $q_index = rand(2, 2);
            $question = $questions[$q_index];
        } else {
            $q_index = rand(0,count($questions)-1);
            $question = $questions[$q_index];
        }
        $subject = "custom";    // カスタムの選択ができることを blade に伝える。
        $unitname = "おうぎ形";
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e','subject','flags'));
    }


    // 円錐の表面積
    public function corn_surface(Request $request) {
        $r = rand(1, 6);
        $R = $r * rand(2, 5);   //R:母線（大円の半径）> r:底面の半径
        $a = 360 * $r / $R;   //展開した側面（おうぎ形）の中心角
        $Sf_str = ($r * $R) . "\pi";
        $r2 = $r**2;
        $R2 = $R**2;
        $S_str = (($r*$R) + $r2) . "\pi";
        $r2_str = $this->fracnum_to_str($r2, 1, "\pi", 1);

        // グラフ描画用
        $p_size = 300;    //描画領域の大きさ（仮）
        $margin = 40;       // 余白の幅
        $vb_width = $p_size + 2 * $margin;
        $val_size = 2 * ($r + $R); //実際の座標の大きさ
        $scale = ($p_size + 2 * $margin) / $val_size; //縮尺

        $plot_par_q = [
            'vb_width' => ($r * $scale + $margin) * 2.2,
            'vb_height' => $R * $scale + 2 * $margin,
            'vb_xfrom' => -($margin + $r * $scale) * 1.1,
            'vb_yfrom' => -($margin + $R * $scale),
        ];

        $plot_par_e = [
            'vb_width' => ($margin + $R * $scale) * 2,
            'vb_height' => 2 * ($r + $R) * $scale + 2 * $margin,
            'vb_xfrom' => -($margin + $R * $scale),
            'vb_yfrom' => -($margin + $R * $scale),
        ];

        // 各頂点の座標（立体図）
        $q_R = 0.9 * $R * $scale;    // 問題用に上から見て縮めた母線R
        $Aqx = -$r * $scale;
        $Aqy = 0;
        $Bqx = $r * $scale;
        $Bqy = $Aqy;
        $Tq_x = $Bqx / 2;   // 表示場所（x）
        $Tq_y = -$q_R / 2;   // 表示場所（y）
        $Qq_x = $Tq_x + 20;  // 変曲点x
        $Qq_y = $Tq_y - 20;  // 変曲点y

        // 各頂点の座標（展開図）
        $Osx = 0;
        $Osy = ($r + $R) * $scale;
        $Ax = (-$R * sin(2 * M_PI * ($a/2) / 360)) * $scale;
        $Ay = ($R * cos(2 * M_PI * ($a/2) / 360)) * $scale;
        $Bx = ($R * sin(2 * M_PI * ($a/2) / 360)) * $scale;
        $By = $Ay;

        // 半径表示用（大円）
        $d = 30;    // 半径の線分OBからの距離
        $beta = 2 * M_PI * (90 - $a/2) / 360;   // (90 - a/2)°　のラジアン表示
        $Tl_x = ($Bx/2 + $d * sin($beta));   // 表示場所（x）
        $Tl_y = ($By/2 - $d * cos($beta));   // 表示場所（y）
        $Ql_x = ($Bx/2 + 2 * $d * sin($beta));  // 変曲点x
        $Ql_y = ($By/2 - 2 * $d * cos($beta));  // 変曲点y
        // 半径表示用（底面）
        $Ts_x = ($r/2) * $scale;   // 表示場所（x）
        $Ts_y = ($R + $r/2) * $scale;   // 表示場所（y）
        $Qs_x = $Ts_x;
        $Qs_y = $Ts_y - $d/10;

        // 描画用
        $p_R = $R * $scale;
        $p_r = $r * $scale;
        $p_R_add_r = ($r + $R) * $scale;

        $plot_con_q = "
            <!-- おうぎ形 M 始点(x y) L 孤の描き始めの点(x y) A (x軸半径 y軸半径), x軸からの傾き, 0, 0, 孤の終点(x y) Z -->
            <path d=\"M 0 " . -$q_R . " L {$Aqx} {$Aqy} A {$q_R} {$q_R}, 0, 0, 0, {$Bqx} {$Bqy} Z\" fill=\"none\" stroke=\"black\" stroke-width=\"2\" />
            <!-- 半径の長さ（大円） -->
            <path d=\"M0," . -$q_R . " Q" . $Qq_x . "," . $Qq_y . " " . $r * $scale . ",0\" stroke=\"black\" stroke-width=\"1\" fill=\"none\" stroke-dasharray=\"4\"/>
            <circle cx=\"" . $Tq_x + 20 . "\" cy=\"" . $Tq_y . "\" r=\"14\" fill=\"white\" />
            <text x=\"" . $Tq_x + 10 . "\" y=\"" . $Tq_y + 5 . "\" font-weight=\"bold\" font-size=\"18\">{$R} cm</text>
            <!-- 半径の長さ（底面） -->
            <line x1=\"0\" y1=\"0\" x2=\"" . $r * $scale . "\" y2=\"0\" stroke=\"black\" stroke-width=\"1\" />
            <path d=\"M" . -$r * $scale . ",0 Q0," . -$q_R * ($r/$R) / 2 . " " . $r * $scale . ",0\" stroke=\"black\" stroke-width=\"1\" fill=\"none\" stroke-dasharray=\"4\"/>
            <text x=\"" . ($r / 2) * $scale - 5 . "\" y=\"20\" font-weight=\"bold\" font-size=\"18\">{$r} cm</text>
        ";

        $plot_con_e = "
            <!-- 大円 -->
            <circle cx=\"0\" cy=\"0\" r=\"{$p_R}\" fill=\"none\" stroke=\"red\" stroke-width=\"2\" stroke-dasharray=\"4\"/>
            <!-- おうぎ形 M 始点(x y) L 孤の描き始めの点(x y) A (半径 半径), x軸回転度数, 0, 0, 孤の終点(x y) Z -->
            <path d=\"M 0 0 L {$Ax} {$Ay} A {$p_R} {$p_R}, 0, 0, 0, {$Bx} {$By} Z\" fill=\"blue\" fill-opacity=\"0.3\" stroke=\"black\" stroke-width=\"2\" />
            <!-- 円弧のみ -->
            <path d=\"M {$Ax} {$Ay} A {$p_R} {$p_R}, 0, 0, 0, {$Bx} {$By}\" fill=\"none\" stroke=\"blue\" stroke-width=\"4\" />
            <!-- 底面の円 -->
            <circle cx=\"0\" cy=\"" . ($r + $R) * $scale . "\" r=\"" . $r * $scale . "\" fill=\"green\" fill-opacity=\"0.2\" stroke=\"blue\" stroke-width=\"4\"/>
            <!-- 座標 -->
            <!--
            <text x=\"" . $Ax - 20 . "\" y=\"" . $Ay + 10 . "\" font-weight=\"bold\" font-size=\"20\" >
                A
            </text>
            <text x=\"" . $Bx + 5 . "\" y=\"" . $By + 10 . "\" font-weight=\"bold\" font-size=\"20\" >
                B
            </text>
            -->
            <!-- 半径の長さ（大円） -->
            <path d=\"M0,0 Q" . $Ql_x . "," . $Ql_y . " {$Bx},{$By}\" stroke=\"black\" stroke-width=\"1\" fill=\"none\" stroke-dasharray=\"4\"/>
            <circle cx=\"" . $Tl_x . "\" cy=\"" . $Tl_y . "\" r=\"14\" fill=\"white\" />
            <text x=\"" . $Tl_x - 10 . "\" y=\"" . $Tl_y + 5 . "\" font-weight=\"bold\" font-size=\"18\">{$R} cm</text>
            <!-- 半径の長さ（底面） -->
            <line x1=\"{$Osx}\" y1=\"{$Osy}\" x2=\"" . $r * $scale . "\" y2=\"" . ($r + $R) * $scale . "\" stroke=\"black\" stroke-width=\"1\" />
            <path d=\"M{$Osx},{$Osy} Q" . $Qs_x . "," . $Qs_y . " " . $r * $scale . "," . ($r + $R) * $scale . "\" stroke=\"black\" stroke-width=\"1\" fill=\"none\" stroke-dasharray=\"2\"/>
            <circle cx=\"" . $Ts_x . "\" cy=\"" . $Ts_y + 5 . "\" r=\"14\" fill=\"none\" />
            <text x=\"" . $Ts_x - 5 . "\" y=\"" . $Ts_y + 12 . "\" font-weight=\"bold\" font-size=\"18\">{$r} cm</text>
        ";


        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_no' => 1,
                'q_type' => 8,
                'q' => "<p>底面の半径が {$r} cm、母線が {$R} cm の円錐の表面積を求めなさい。",
                'a_type' => 2,
                'a' => "{$S_str}\,\mathrm{cm}^2",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2]\">
                            <p>円錐を展開すると、底面は半径 \({$r}\,\mathrm{cm}\) の円、側面は半径 \({$R}\,\mathrm{cm}\) のおうぎ形になる。</p>
                            <p>
                                <span class=\"text-blue-700 font-bold\">おうぎ形の孤の長さ</span>は、もともと重なっていた
                                <span class=\"text-blue-700 font-bold\">底面の円周の長さ</span>と一致するので、
                            </p>
                            <p>
                                その長さは \(2\pi \\times {$r} =\) <span class=\"text-blue-700\">\(" . 2 * $r . "\pi \,\mathrm{cm}\)</span>。
                                ところで、おうぎ形と同じ半径の<span class=\"text-red-500 font-bold\">大円</span>を考えると、
                            </p>
                            <p>
                                その<span class=\"text-red-500 font-bold\">円周の長さ</span>は \(2\pi \\times {$R} =\,\)
                                <span class=\"text-red-500\">\(" . 2 * $R . "\pi \,\mathrm{cm}\)</span>
                                で、<span class=\"text-red-500 font-bold\">面積</span>は 
                                \(\pi \\times {$R}^2 =\) <span class=\"text-red-500\">\(" . $R**2 . "\pi \,\mathrm{cm}^2\)</span> である。
                            </p>
                            <p>同じ半径のおうぎ形と円を比べたとき、<span class=\"underline\">孤と円周の長さの比は、面積の比に等しい</span>ので、</p>
                            <p>おうぎ形の面積を <span class=\"text-blue-700\">\(S\,\mathrm{cm}^2\)</span> とすると、 
                                <span class=\"text-blue-700\">\(" . 2 * $r . "\pi \,\mathrm{cm}\)</span> \(:\) 
                                <span class=\"text-red-500\">\(" . 2 * $R . "\pi \,\mathrm{cm}\)</span> \(=\)
                                <span class=\"text-blue-700\">\(S\,\mathrm{cm}^2\)</span> \(:\)
                                <span class=\"text-red-500\">\(" . $R**2 . "\pi \,\mathrm{cm}^2\)</span>
                                 が成り立つ。
                            </p>
                            <p>
                                これを解けば、<span class=\"text-blue-700\">\(S = {$Sf_str}\,\mathrm{cm}^2\)</span>。
                                さて、底面の面積は \(\pi \\times {$r}^2 =\,\)<span class=\"text-green-700\">\({$r2_str} \,\mathrm{cm}^2\) なので、
                            </p>
                            <p>
                                円錐の表面積は、
                                <span class=\"text-blue-700\">\({$Sf_str}\,\mathrm{cm}^2\)</span> \(+\)
                                <span class=\"text-green-700\">\({$r2_str}\,\mathrm{cm}^2\)</span>
                                \(= {$S_str}\,\mathrm{cm}^2\)。</p>
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "円錐の表面積";
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_e','plot_con_e'));
    }

    // 角度の計算テク（約分）
    public function angle_calc_div(Request $request) {
        // グラフ描画用
        $size = 300;    //viewportの大きさ
        $val_size = 10; //実際の座標の大きさ
        $scale = $size / $val_size; //縮尺

        $angles = [30, 45, 60, 90, 120, 135, 150, 180];  // 180°までの角度
        $ang_idx = rand(0, count($angles)-1);
        $angle = $angles[$ang_idx];

        $yakubun_str = $this->fracnum_to_str($angle, 360, "", 1);
        $gcd = $this->gcd($angle, 360);

        $theta = 2 * M_PI * $angle / 360;   // 中心角（ラジアン）
        $theta_unit = 2 * M_PI * $gcd / 360;

        $rs = [9, 10, 12, 18, 36];  // 半径
        $r_idx = rand(0, count($rs)-1);
        $r = $rs[$r_idx];
        $yakubun_str2_1 = $this->fracnum_to_str($angle*$r, 360, "", 1);
        $yakubun_str2_2 = $this->fracnum_to_str($angle*$r*$r, 360, "\,\pi", 1);

        // プロット用
        $pr = 0.8 * $size / 2;
        $end_x = $pr * cos($theta);
        $end_y = $pr * sin($theta);
        // 共通単位となる角度($gcd)
        $ur = 0.2 * $size / 2;
        $ux = $ur * cos($theta);
        $uy = -$ur * sin($theta);   // svg の y 座標は下が正なので、-1 をかけておく。
        $uR_end_x = $pr * cos($theta_unit);
        $uR_end_y = $pr * sin($theta_unit);
        $ur_end_x = $ur * cos($theta_unit);
        $ur_end_y = $ur * sin($theta_unit);
        
        // プロット用パラメータ
        $w_full = $size;
        $w_half = $size / 2;

        $plot_par_e = [
            'w_full' => $w_full,
            'w_half' => $w_half,
        ];

        $plot_con_e = "
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . -$w_half . "\" y1=\"0\" x2 =\"" . $w_half*0.95 . "\" y2=\"0\" stroke=\"black\" stroke-width=\"2\" />
            <line x1=\"0\" y1=\"" . -$w_half*0.95 . "\" x2=\"0\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"2\" />
            <!-- 背景の単位円 -->
            <circle cx=\"0\" cy=\"0\" r=\"{$pr}\" fill-opacity=\"0.1\"/> 
            <!-- M 始点(x y) L 孤の描き始めの点(x y) A (半径 半径), x軸回転度数, 0, 0, 孤の終点(x y) Z -->
            <path d=\"M 0 0 L {$pr} 0 A {$pr} {$pr}, 0, 0, 0, {$end_x} -{$end_y} Z\" fill=\"#00FF00A0\" stroke=\"black\" stroke-width=\"2\" />     
            <path d=\"M 0 0 L {$pr} 0 A {$pr} {$pr}, 0, 0, 0, {$uR_end_x} -{$uR_end_y} Z\" fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />     
            <path d=\"M 0 0 L {$ur} 0 A {$ur} {$ur}, 0, 0, 0, {$ur_end_x} -{$ur_end_y} Z\" fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />   
            <text x=\"35\" y=\"-5\" font-weight=\"bold\" font-size=\"18\" >
                {$gcd}°
            </text>  
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>約分しなさい。（目標解答時間：10秒）</p>
                        <p>$$\\frac{{$angle}}{\,360\,}$$</p>",
                'a_type' => 2,
                'a' => "{$yakubun_str}",
                'e_type' => 6,
                'e' => "<p>円に対するおうぎ形の面積比を、中心角の比率で表したもの。</p>
                        <p>{$angle} と 360 は {$gcd} で約分できる。下図のイメージを持つこと。</p>
                        <p>\({$angle}^{\circ} = {$gcd}^{\circ} \\times " . $angle/$gcd . "\)</p>
                        <p>\(360^{\circ} = {$gcd}^{\circ} \\times " . 360/$gcd . "\)</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の計算をしなさい。（目標解答時間：30秒）</p>
                        <p>$$\pi \\times {$r}^2 \\times \\frac{{$angle}}{\,360\,}$$</p>",
                'a_type' => 2,
                'a' => "{$yakubun_str2_2}",
                'e_type' => 6,
                'e' => "<p>半径 {$r}、中心角 {$angle}° のおうぎ形の面積を求めるときの計算式。<p>
                        <p>{$r}\(^2\) = " . $r**2 . " を先に計算すると扱いづらくなるため、その前に約分すること。</p>
                        \[
                            \\begin{aligned}
                                \pi \\times {$r}^2 \\times \\frac{{$angle}}{\,360\,}
                                    &= \pi \\times {$r}^2 \\times {$yakubun_str} \\\\
                                    &= \pi \\times {$r} \\times {$yakubun_str2_1} \\\\
                                    &= {$yakubun_str2_2}
                            \\end{aligned}
                        \]
                        <p>なお、{$angle} と 360 は {$gcd} で約分した。下図のイメージを持つこと。</p>
                        <p>\({$angle}^{\circ} = {$gcd}^{\circ} \\times " . $angle/$gcd . "\)</p>
                        <p>\(360^{\circ} = {$gcd}^{\circ} \\times " . 360/$gcd . "\)</p>",
            ],
        ];
        // $q_index = rand(0,count($questions)-1);
        // $question = $questions[$q_index];

        // チェックボックスの値を取得。
        $flag1 = $request->boolean('flag1');    // 比率
        $flag2 = $request->boolean('flag2');    // 面積
        $flags = ['flag1' => '比率', 'flag2' => '面積'];
        if ($flag1 == true && $flag2 == false) {
            $question = $questions[0];
        } else if ($flag1 == false && $flag2 == true) {
            $question = $questions[1];
        } else {
            $q_index = rand(0,count($questions)-1);
            $question = $questions[$q_index];
        }
        $subject = "custom";    // カスタムの選択ができることを blade に伝える。
        $unitname = "角度の計算テク";
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e','flags','subject'));
    }

    // 空間図形まとめ
    public function spacial_figure_summary() {
        $r = rand(1, 6);
        $R = $r * rand(2, 6);   //R:母線（大円の半径）> r:底面の半径
        $a = 360 * $r / $R;   //展開した側面（おうぎ形）の中心角
        $Sf_str = ($r * $R) . "\pi";
        $r2 = $r**2;
        $r2_str = $this->num_to_str($r2, 1, 1);
        $R2 = $R**2;
        $S_str = (($r*$R) + $r2) . "\pi";
        $h = rand(2, 6);
        $V_cone_str = $this->fracnum_to_str($r2*$h, 3, "\pi", 1);
        $V_cylinder_str = $this->num_to_str($r2*$h, 1, 1);    
        $tate = rand(2, 6);
        $yoko = rand(2, 6);
        $V_sphere_str = $this->fracnum_to_str(4*pow($r, 3), 3*2, "\pi", 1);
        
        $imageUrl_q = route('secure.file', ['folder' => 'workbook', 'filename' => 'corn_q.png']);
        $imageUrl_e1 = route('secure.file', ['folder' => 'workbook', 'filename' => 'corn_e1.png']);
        $imageUrl_e2 = route('secure.file', ['folder' => 'workbook', 'filename' => 'corn_e2.png']);
        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>\(底面の半径が\,{$r}\,\mathrm{cm}、母線が\,{$R}\,\mathrm{cm}\,の円錐の表面積を求めよ。\)</p>
                        ",
                'a_type' => 2,
                'a' => "{$S_str}\,\mathrm{cm}^2",
                'e_type' => 3,
                'e' => "<p>円錐を展開すると、底面は半径 \(r\) = {$r} cm の円、側面は半径 \(R\) = {$R} cm の扇形になる。</p>
                        <p>(※)必ず円錐の展開図を描き、\(r\) や \(R\) などを書き込みながら考えること。</p>
                        <p>【底面】</p>
                        <p>底面の面積を \(S_c\) とする。\(S_c = \pi r^2 = \pi \\times {$r}^2 = {$r2_str}\pi\, \mathrm{cm}^2 .\) ・・・①</p>
                        <p>【側面（扇形）】</p>
                        <p>側面を展開した扇形の半径は、円錐の母線の長さに等しいので \(R（={$R}）\mathrm{cm}\)。</p>
                        <p>半径が同じ扇形の面積は、中心角や孤の長さに比例する。そこで、この扇形と同じ半径の大円</p>
                        <p>（中心角360\(^{\circ}\)の扇形）を比較する。扇形の中心角の大きさはわからないので、孤の長さの比を考える。</p>
                        <p>扇形の孤の長さは底面の円周と一致するので \(2\pi r \,\mathrm{cm}\)。また、大円の孤（つまり円周）は \(2\pi R \,\mathrm{cm}\)。</p>
                        <p>よって、半径 \(R\) の円に対する扇形の面積の比率は \(2\pi r / 2\pi R = r/R\)。これより、扇形の面積 \(S_f\) は、</p>
                        <p>\(\displaystyle S_f = \pi R^2 \\times \\frac{r}{\,R\,} = \pi r R = \pi \\times {$r} \\times {$R} = " . $r*$R . "\pi\,\mathrm{cm}^2.\)・・・②</p>
                        <p>【全体】</p>
                        <p>①、②より、円錐の表面積は、\(S_f + S_c = {$Sf_str} + {$r2_str}\pi = {$S_str}\,\mathrm{cm}^2\)。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>\(底面の半径が\,{$r}\,\mathrm{cm}、高さが\,{$h}\,\mathrm{cm}\,の円錐の体積を求めよ。\)</p>
                        ",
                'a_type' => 2,
                'a' => "{$V_cone_str}\,\mathrm{cm}^3",
                'e_type' => 3,
                'e' => "<p>底面積を \(S\)、円錐の高さを \(h\) とすると、円錐の体積 \(V\) は \(\displaystyle \\frac{1}{\,3\,}Sh\) である。</p>
                        <p>底面の半径を \(r\) とすると、\(S = \pi r^2 = \pi \\times {$r}^2 = {$r2_str}\pi \,\mathrm{cm}^2\)なので、</p>
                        <p>\(\displaystyle V = \\frac{1}{\,3\,}Sh = \\frac{1}{\,3\,}\\times {$r2_str}\pi \\times {$h} = {$V_cone_str} \,\mathrm{cm}^3\).</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>\(底面の半径が\,{$r}\,\mathrm{cm}、高さが\,{$h}\,\mathrm{cm}\,の円柱の表面積を求めよ。\)</p>
                        ",
                'a_type' => 2,
                'a' => ($r2*2 + 2*$r*$h) . "\pi\,\mathrm{cm}^3",
                'e_type' => 3,
                'e' => "<p>底面積を \(S\)、円錐の高さを \(h\) とする。また、底面の半径を \(r\) とする。</p>
                        <p>【底面】</p>
                        <p>底面積は、\(\pi r^2 = \pi \\times {$r}^2 = {$r2_str}\pi\,\mathrm{cm}^2\).</p>
                        <p>円柱は底面積が上と下の二面あるので、合計すると \({$r2_str}\pi \\times 2 = " . $r2*2 . "\pi \mathrm{cm}^2\).・・・①</p>        
                        <p>【側面】
                        <p>円柱の側面を展開すると長方形になる。縦の長さは円柱の高さと等しく、横の長さは底面の円周の長さと等しい。</p>
                        <p>よって、この長方形（側面）の面積は、\(h \\times 2\pi r = {$h} \\times (2\pi \\times {$r}) = " . 2*$r*$h . "\pi \,\mathrm{cm}^2\).・・・②</p>
                        <p>【全体】</p>
                        <p>①、②より、全体の表面積は、\(S = " . $r2*2 . "\pi + " . 2*$r*$h . "\pi = " . ($r2*2 + 2*$r*$h) . "\pi \,\mathrm{cm}^2\).</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>\(底面の半径が\,{$r}\,\mathrm{cm}、高さが\,{$h}\,\mathrm{cm}\,の円柱の体積を求めよ。\)</p>
                        ",
                'a_type' => 2,
                'a' => "{$V_cylinder_str}\pi\,\mathrm{cm}^3",
                'e_type' => 3,
                'e' => "<p>底面積を \(S\)、円錐の高さを \(h\) とすると、円柱の体積 \(V\) は \(Sh\) である。</p>
                        <p>底面の半径を \(r\) とすると、\(S = \pi r^2 = \pi \\times {$r}^2 = {$r2_str}\pi \,\mathrm{cm}^2\)なので、</p>
                        <p>\(\displaystyle V = Sh = {$r2_str}\pi \\times {$h} = {$V_cylinder_str}\pi \,\mathrm{cm}^3\).</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>\(たて\,{$tate}\,\mathrm{cm}、よこ\,{$yoko}\,\mathrm{cm}、高さ\,{$h}\,\mathrm{cm}\,の直方体の表面積を求めよ。\)</p>
                        ",
                'a_type' => 2,
                'a' => $tate*$yoko*2 + $h*($tate*2 + $yoko*2) . "\,\mathrm{cm}^2",
                'e_type' => 3,
                'e' => "<p>【底面】</p>
                        <p>底面積は、\({$tate} \\times {$yoko} = " . $tate*$yoko . "\,\mathrm{cm}^2\).</p>
                        <p>底面積は上と下の二面あるので、合計すると \(" . $tate*$yoko . " \\times 2 = " . $tate*$yoko*2 . "\,\mathrm{cm}^2\).・・・①</p>        
                        <p>【側面】
                        <p>側面を展開すると、縦 \({$h}\,\mathrm{cm}\)、横 \(({$tate}+{$yoko}+{$tate}+{$yoko})\mathrm{cm}\) の長方形になる。</p>
                        <p>よって、この長方形（側面）の面積は、\({$h} ({$tate}+{$yoko}+{$tate}+{$yoko}) = " . $h*($tate*2 + $yoko*2) . "\,\mathrm{cm}^2\).・・・②</p>
                        <p>【全体】</p>
                        <p>①、②より、全体の表面積は、\(S = " . $tate*$yoko*2 . " + " . $h*($tate*2 + $yoko*2) . " = " . ($tate*$yoko*2 + $h*($tate*2 + $yoko*2)) . " \,\mathrm{cm}^2\).</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>\(たて\,{$tate}\,\mathrm{cm}、よこ\,{$yoko}\,\mathrm{cm}、高さ\,{$h}\,\mathrm{cm}\,の直方体の体積を求めよ。\)</p>
                        ",
                'a_type' => 2,
                'a' => $tate*$yoko*$h . "\,\mathrm{cm}^3",
                'e_type' => 3,
                'e' => "<p>\({$tate} \\times {$yoko} \\times {$h} = " . $tate*$yoko*$h . "\,\mathrm{cm}^3\).</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>\(半径が\,{$r}\,\mathrm{cm}\,の半球の表面積を求めよ。\)</p>
                        ",
                'a_type' => 2,
                'a' => ($r2 + 2*$r2) . "\pi\,\mathrm{cm}^2",
                'e_type' => 3,
                'e' => "<p>底面と球面にわけて考える。</p>
                        <p>【底面】</p>
                        <p>底面積は、\(\pi r^2 = \pi \\times {$r}^2 = {$r2_str}\pi\,\mathrm{cm}^2\).・・・①</p>
                        <p>【側面】
                        <p>半径 \(r\) の全球の表面積は \(4\pi r^2\) なので、半球の側面の表面積はその半分である。</p>
                        <p>よって、半球の球面の表面積は、\(\displaystyle 4\pi r^2 \\times \\frac{1}{\,2\,} = 2\pi \\times {$r}^2 = " . 2*$r2 . "\pi\,\mathrm{cm}^2\).・・・②</p>
                        <p>【全体】</p>
                        <p>①、②より、全体の表面積は、\({$r2_str}\pi + " . 2*$r2 . "\pi = " . ($r2 + 2*$r2) . "\pi \,\mathrm{cm}^2\).</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>\(半径が\,{$r}\,\mathrm{cm}\,の半球の体積を求めよ。\)</p>
                        ",
                'a_type' => 2,
                'a' => "{$V_sphere_str}\,\mathrm{cm}^3",
                'e_type' => 3,
                'e' => "<p>半径 \(r\) の球の体積は \(\displaystyle \\frac{4}{\,3\,}\pi r^3\) であり、半球の体積はその半分である。</p>
                        <p>よって半球の体積は、\(\displaystyle \\left( \\frac{4}{\,3\,}\pi \\times {$r}^3 \\right) \\times \\frac{1}{\,2\,} = {$V_sphere_str}\,\mathrm{cm}^3\).</p>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "空間図形まとめ";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 部分の体積
    public function part_volume() {
        $unitname = "☆部分の体積";
        $result = $this->get_part_volume();
        $question = $result['question'];
        $plot_par_q = $result['plot_par_q'];
        $plot_con_q = $result['plot_con_q'];
        $plot_par_e = $result['plot_par_e'];
        $plot_con_e = $result['plot_con_e'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_e','plot_con_e'));
    }
    public function get_part_volume() {
        // 変数
        $l = rand(3, 10);   // 一辺の長さ（cm）
        $base = 200;  // 辺ABの長さ

        // AP:PD = m:n
        $m_seed = rand(1, 2);
        $n_seed = rand(1, 3);
        $mn_frac = $this->simplify_fraction($m_seed, $n_seed);
        $m = $mn_frac['numerator'];
        $n = $mn_frac['denominator'];
        $m_add_n = $m + $n;

        // DQ:QC = s:t
        $s_seed = rand(1, 3);
        $t_seed = rand(1, 3);
        $st_frac = $this->simplify_fraction($s_seed, $t_seed);
        $s = $st_frac['numerator'];
        $t = $st_frac['denominator'];
        $DQ_frac = $this->fracnum_to_str($s, $s + $t, "", 1);
        $S_DGQ = $this->fracnum_to_str($s * $l**2, 2 * ($s + $t), "", 1);
        $V_frac = $this->fracnum_to_str($s * pow($l, 3), 6 * ($s + $t), "", 1);

        /****** 問１ *****/
        $alpha = 2 * M_PI * (15/360);    // 水平線とBAがなす角（ラジアン）
        $gamma = 2 * M_PI * (30/360);    // 水平線とBCがなす角（ラジアン）
        // 各頂点の座標
        $Bx = 0;    // B を原点にとる
        $By = 0;
        $Cx = $base * (3/4) * cos($gamma);
        $Cy = -$base * (3/4) * sin($gamma);
        $Ax = -$base * cos($alpha);
        $Ay = -$base * sin($alpha);
        $Dx = $Ax + $base * (3/4) * cos($gamma);
        $Dy = $Ay - $base * (3/4) * sin($gamma);
        $Ex = $Ax;
        $Ey = $Ay + $base;
        $Fx = $Bx;
        $Fy = $By + $base;
        $Gx = $Cx;
        $Gy = $Cy + $base;
        $Hx = $Dx;
        $Hy = $Dy + $base;
        $Px = $Ax + $Cx * $m / ($m + $n);
        $Py = $Ay + $Cy * $m / ($m + $n);
        $Qx = $Cx + $Ax * $t / ($s + $t);
        $Qy = $Cy + $Ay * $t / ($s + $t);

        /***** 描画用 *****/
        $margin = 40;
        $vb_xfrom = $Ax - $margin;
        $vb_width = ($Cx - $Ax) + 2 * $margin;
        $vb_yfrom = $Dy - $margin;
        $vb_height = ($Fy - $Dy) + 2 * $margin;

        /***** 解説　右図 （すべて x 方向に vb_width だけ移動）*****/
        $B2x = $Bx + $vb_width;
        $B2y = $By;
        $C2x = $Cx + $vb_width;
        $C2y = $Cy;
        $A2x = $Ax + $vb_width;
        $A2y = $Ay;
        $D2x = $Dx + $vb_width;
        $D2y = $Dy;
        $E2x = $Ex + $vb_width;
        $E2y = $Ey;
        $F2x = $Fx + $vb_width;
        $F2y = $Fy;
        $G2x = $Gx + $vb_width;
        $G2y = $Gy;
        $H2x = $Hx + $vb_width;
        $H2y = $Hy;
        $P2x = $Px + $vb_width;
        $P2y = $Py;
        $Q2x = $Qx + $vb_width;
        $Q2y = $Qy;
        
        $plot_par_q = [
            'vb_width' => $vb_width,
            'vb_height' => $vb_height,
            'vb_xfrom' => $vb_xfrom,
            'vb_yfrom' => $vb_yfrom,
        ];
        $plot_par_e = [
            'vb_width' => $vb_width * 2,
            'vb_height' => $vb_height,
            'vb_xfrom' => $vb_xfrom,
            'vb_yfrom' => $vb_yfrom,
        ];

        $plot_q1_base = "
            <!-- 手前から見える辺 -->
            <path d=\"M{$Ax} {$Ay} L {$Bx} {$By} L {$Cx} {$Cy} L {$Dx} {$Dy} Z\" fill=\"none\" stroke=\"black\" stroke-width=\"2\" />
            <path d=\"M{$Ax} {$Ay} L {$Ex} {$Ey} L {$Fx} {$Fy} L {$Gx} {$Gy} L {$Cx} {$Cy} \" fill=\"none\" stroke=\"black\" stroke-width=\"2\" />
            <line x1=\"{$Bx}\" y1=\"{$By}\" x2=\"{$Fx}\" y2=\"{$Fy}\" stroke=\"black\" stroke-width=\"2\" />
            <!-- 手前から見えない辺 -->
            <path d=\"M{$Ex} {$Ey} L {$Hx} {$Hy} L {$Gx} {$Gy}\" fill=\"none\" stroke-dasharray=\"4\" stroke=\"black\" stroke-width=\"2\" />
            <line x1=\"{$Dx}\" y1=\"{$Dy}\" x2=\"{$Hx}\" y2=\"{$Hy}\" stroke-dasharray=\"4\" stroke=\"black\" stroke-width=\"2\" />
            <!-- 補助線 -->
            <line x1=\"{$Px}\" y1=\"{$Py}\" x2=\"{$Fx}\" y2=\"{$Fy}\" stroke=\"black\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
            <line x1=\"{$Qx}\" y1=\"{$Qy}\" x2=\"{$Gx}\" y2=\"{$Gy}\" stroke=\"black\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
            <line x1=\"{$Qx}\" y1=\"{$Qy}\" x2=\"{$Fx}\" y2=\"{$Fy}\" stroke=\"black\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
            <!-- 頂点 -->
            <text x=\"" . $Ax - 15 . "\" y=\"" . $Ay + 5 . "\" font-weight=\"bold\" font-size=\"18\">A</text>
            <text x=\"" . $Bx - 15 . "\" y=\"" . $By + 20 . "\" font-weight=\"bold\" font-size=\"18\">B</text>
            <text x=\"" . $Cx + 5 . "\" y=\"" . $Cy + 5 . "\" font-weight=\"bold\" font-size=\"18\">C</text>
            <text x=\"" . $Dx - 5 . "\" y=\"" . $Dy - 5 . "\" font-weight=\"bold\" font-size=\"18\">D</text>
            <text x=\"" . $Ex - 15 . "\" y=\"" . $Ey + 5 . "\" font-weight=\"bold\" font-size=\"18\">E</text>
            <text x=\"" . $Fx - 5 . "\" y=\"" . $Fy + 20 . "\" font-weight=\"bold\" font-size=\"18\">F</text>
            <text x=\"" . $Gx + 5 . "\" y=\"" . $Gy + 5 . "\" font-weight=\"bold\" font-size=\"18\">G</text>
            <text x=\"" . $Hx + 5 . "\" y=\"" . $Hy - 5 . "\" font-weight=\"bold\" font-size=\"18\">H</text>
            <text x=\"" . $Px - 5 . "\" y=\"" . $Py - 5 . "\" font-weight=\"bold\" font-size=\"18\">P</text>
            <text x=\"" . $Qx - 5 . "\" y=\"" . $Qy - 5 . "\" font-weight=\"bold\" font-size=\"18\">Q</text>
            ";

        $plot_q1 = $plot_q1_base;
        $plot_q1 .= "
            <!-- 四面体の辺 -->
            <path d=\"M{$Qx} {$Qy} L {$Px} {$Py} L {$Fx} {$Fy} Z\" fill=\"none\" stroke=\"blue\" stroke-width=\"1.5\" />
            <line x1=\"{$Qx}\" y1=\"{$Qy}\" x2=\"{$Gx}\" y2=\"{$Gy}\" stroke=\"blue\" stroke-width=\"1.5\" />
            <line x1=\"{$Fx}\" y1=\"{$Fy}\" x2=\"{$Gx}\" y2=\"{$Gy}\" stroke=\"blue\" stroke-width=\"1.5\" />
            <line x1=\"{$Dx}\" y1=\"{$Dy}\" x2=\"{$Hx}\" y2=\"{$Hy}\" stroke-dasharray=\"4\" stroke=\"black\" stroke-width=\"2\" />
            <line x1=\"{$Px}\" y1=\"{$Py}\" x2=\"{$Gx}\" y2=\"{$Gy}\" stroke=\"blue\" stroke-width=\"1\" stroke-dasharray=\"4\"/>        
            <!-- 三角形 -->
            <path d=\"M {$Px} {$Py} L {$Fx} {$Fy} L {$Gx} {$Gy} Z\" fill=\"blue\" fill-opacity=\"0.2\"/>
        ";

        $plot_e1 = $plot_q1_base .= "
            <!-- ******************** 左図補完 ******************** -->
            <!-- 四面体の辺 -->
            <path d=\"M{$Qx} {$Qy} L {$Dx} {$Dy} L {$Fx} {$Fy} Z\" fill=\"none\" stroke=\"blue\" stroke-width=\"1.5\" />
            <line x1=\"{$Qx}\" y1=\"{$Qy}\" x2=\"{$Gx}\" y2=\"{$Gy}\" stroke=\"blue\" stroke-width=\"1.5\" />
            <line x1=\"{$Fx}\" y1=\"{$Fy}\" x2=\"{$Gx}\" y2=\"{$Gy}\" stroke=\"blue\" stroke-width=\"1.5\" />
            <line x1=\"{$Dx}\" y1=\"{$Dy}\" x2=\"{$Gx}\" y2=\"{$Gy}\" stroke=\"blue\" stroke-width=\"1\" stroke-dasharray=\"4\"/>       
            <line x1=\"{$Px}\" y1=\"{$Py}\" x2=\"{$Gx}\" y2=\"{$Gy}\" stroke=\"black\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
            <!-- 三角形 -->
            <path d=\"M {$Dx} {$Dy} L {$Fx} {$Fy} L {$Gx} {$Gy} Z\" fill=\"blue\" fill-opacity=\"0.2\"/>

            <!-- ******************** 右図 ******************** -->
            <!-- 手前から見える辺 -->
            <path d=\"M{$A2x} {$A2y} L {$B2x} {$B2y} L {$C2x} {$C2y} L {$D2x} {$D2y} Z\" fill=\"none\" stroke=\"black\" stroke-width=\"2\" />
            <path d=\"M{$A2x} {$A2y} L {$E2x} {$E2y} L {$F2x} {$F2y} L {$G2x} {$G2y} L {$C2x} {$C2y} \" fill=\"none\" stroke=\"black\" stroke-width=\"2\" />
            <line x1=\"{$B2x}\" y1=\"{$B2y}\" x2=\"{$F2x}\" y2=\"{$F2y}\" stroke=\"black\" stroke-width=\"2\" />
            <!-- 手前から見えない辺 -->
            <path d=\"M{$E2x} {$E2y} L {$H2x} {$H2y} L {$G2x} {$G2y}\" fill=\"none\" stroke-dasharray=\"4\" stroke=\"black\" stroke-width=\"2\" />
            <line x1=\"{$D2x}\" y1=\"{$D2y}\" x2=\"{$H2x}\" y2=\"{$H2y}\" stroke-dasharray=\"4\" stroke=\"black\" stroke-width=\"2\" />
            <!-- 補助線 -->
            <line x1=\"{$D2x}\" y1=\"{$D2y}\" x2=\"{$F2x}\" y2=\"{$F2y}\" stroke=\"black\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
            <line x1=\"{$Q2x}\" y1=\"{$Q2y}\" x2=\"{$G2x}\" y2=\"{$G2y}\" stroke=\"black\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
            <line x1=\"{$Q2x}\" y1=\"{$Q2y}\" x2=\"{$F2x}\" y2=\"{$F2y}\" stroke=\"black\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
            <!-- 頂点 -->
            <text x=\"" . $A2x - 15 . "\" y=\"" . $A2y + 5 . "\" font-weight=\"bold\" font-size=\"18\">A</text>
            <text x=\"" . $B2x - 15 . "\" y=\"" . $B2y + 20 . "\" font-weight=\"bold\" font-size=\"18\">B</text>
            <text x=\"" . $C2x + 5 . "\" y=\"" . $C2y + 5 . "\" font-weight=\"bold\" font-size=\"18\">C</text>
            <text x=\"" . $D2x - 5 . "\" y=\"" . $D2y - 5 . "\" font-weight=\"bold\" font-size=\"18\">D</text>
            <text x=\"" . $E2x - 15 . "\" y=\"" . $E2y + 5 . "\" font-weight=\"bold\" font-size=\"18\">E</text>
            <text x=\"" . $F2x - 5 . "\" y=\"" . $F2y + 20 . "\" font-weight=\"bold\" font-size=\"18\">F</text>
            <text x=\"" . $G2x + 5 . "\" y=\"" . $G2y + 5 . "\" font-weight=\"bold\" font-size=\"18\">G</text>
            <text x=\"" . $H2x + 5 . "\" y=\"" . $H2y - 5 . "\" font-weight=\"bold\" font-size=\"18\">H</text>
            <text x=\"" . $Q2x - 5 . "\" y=\"" . $Q2y - 5 . "\" font-weight=\"bold\" font-size=\"18\">Q</text>
            <!-- 四面体の辺 -->
            <path d=\"M{$Q2x} {$Q2y} L {$D2x} {$D2y} L {$F2x} {$F2y} Z\" fill=\"none\" stroke=\"red\" stroke-width=\"1.5\" />
            <line x1=\"{$Q2x}\" y1=\"{$Q2y}\" x2=\"{$G2x}\" y2=\"{$G2y}\" stroke=\"red\" stroke-width=\"1.5\" />
            <line x1=\"{$F2x}\" y1=\"{$F2y}\" x2=\"{$G2x}\" y2=\"{$G2y}\" stroke=\"red\" stroke-width=\"4\" />
            <line x1=\"{$D2x}\" y1=\"{$D2y}\" x2=\"{$G2x}\" y2=\"{$G2y}\" stroke=\"blue\" stroke-width=\"1\" stroke-dasharray=\"4\"/>       
            <!-- 三角形 -->
            <path d=\"M {$D2x} {$D2y} L {$Q2x} {$Q2y} L {$G2x} {$G2y} Z\" fill=\"red\" fill-opacity=\"0.2\"/>
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $q_common = "
            <p>一辺の長さが {$l} cm の立方体 ABCD－EFGH がある。AD 上と DC 上にそれぞれ点 P、Q があり、</p>
            <p>AP : PD = {$m} : {$n}、DQ : QC = {$s} : {$t} とする。
        ";
        $questions = [
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2] mb-4\">
                            {$q_common}
                            四面体 Q－PFG の体積を求めよ。</p>
                        </div>",
                'a_type' => 2,
                'a' => "{$V_frac} \,\mathrm{cm}^3",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>
                                <span class=\"bg-blue-200\">△PFG</span> を
                                <span class=\"text-blue-700 font-bold\">四面体 Q－PFG</span> の
                                底面とすると、高さがわからない。他の面を底面にしても同様である。
                            </p>
                            <p>
                                そこで、点 P を点 D に移した
                                <span class=\"text-blue-700 font-bold\">四面体 Q－DFG</span> 
                                を考える（下図左）。
                                <span class=\"bg-blue-200\">△PFG</span> も <span class=\"bg-blue-200\">△DFG</span> 
                                も同じ平面
                            </p>
                            <p>
                                （断面 ADGF）上にあるので、
                                <span class=\"underline\">それらの面から点 Q までの高さは同じ</span>
                                である。また、底辺を FG とすれば、
                            </p>
                            <p>
                                <span class=\"bg-blue-200\">△PFG</span> と <span class=\"bg-blue-200\">△DFG</span> 
                                は高さも等しいので、
                                <span class=\"underline\">その面積も変わらない</span>。
                                よって、
                                <span class=\"text-blue-700 font-bold\">四面体 Q－PFG</span> と 
                            </p>
                            <p>
                                <span class=\"text-blue-700 font-bold\">四面体 Q－DFG</span> は
                                底面積と高さが同じなので、体積も変わらない。さらに、この
                                <span class=\"text-blue-700 font-bold\">四面体 Q－DFG</span> は
                            </p>
                            <p>
                                頂点を F、底面を 
                                <span class=\"bg-red-200\">△DGQ</span> とする
                                <span class=\"text-red-500 font-bold\">四面体 F－DGQ</span> 
                                とみることができる。このとき
                                <span class=\"bg-red-200\">△DGQ</span> に垂直な 
                                <span class=\"text-red-500\">FG</span> は
                            </p>
                            <p>
                                高さとして考えられる。よって、
                                <span class=\"text-blue-700 font-bold\">四面体 Q－PFG</span> の代わりに
                                <span class=\"text-red-500 font-bold\">四面体 F－DGQ</span> の体積を \(V\) として考えれば、
                            </p>
                            \[
                                \\begin{aligned}
                                    V 
                                    &= \\frac{1}{\,3\,} \\triangle \mathrm{DGQ} \\times \mathrm{FG}
                                        = \\frac{1}{\,3\,} \\times \\left( \\frac{1}{\,2\,} \mathrm{DQ} \\times \mathrm{CG} \\right) \\times {$l} \\\\
                                    &= \\frac{1}{\,3\,} \\times \\left( \\frac{1}{\,2\,} \\times {$DQ_frac}\mathrm{DC} \\times {$l} \\right) \\times {$l} \\\\
                                    &= \\frac{1}{\,3\,} \\times \\left( \\frac{1}{\,2\,} \\times {$DQ_frac} \\times {$l}^2 \\right) \\times {$l} \\\\
                                    &= \\frac{1}{\,3\,} \\times {$S_DGQ} \\times {$l} = {$V_frac}\,\mathrm{cm}^3
                                \\end{aligned}
                            \]
                        </div>
                        ",
                'pq' => $plot_q1,
                'pe' => $plot_e1,
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];

        $plot_con_q = $question['pq'];
        $plot_con_e = $question['pe'];
        return compact('question','plot_par_q','plot_con_q','plot_par_e','plot_con_e');
    }

    // 度数分布と代表値
    public function data_analysisJ1() {
        $unitname = "度数分布と代表値";
        $result = $this->get_data_analysisJ1();
        $question = $result['question'];
        return view('workbook.unit_template', compact('unitname','question'));
    }
    public function get_data_analysisJ1() {
        /***** 読書冊数データ *****/
        $data1_num = rand(6, 9);  // データ数６～９の数値群を作る
        for ($i = 0; $i < $data1_num; $i++) {
            $data1[$i] = rand(1, 10);
        }
        sort($data1);   // 小さい順に並び替え
        $data1_str = "";
        for ($i = 0; $i < $data1_num; $i++) {
            $data1_str .= $data1[$i] . ", ";
        }
        $data1_str = substr($data1_str, 0, mb_strlen($data1_str) - 2);
        
        // 中央値
        if ($data1_num % 2 == 0) {
            $median = ($data1[$data1_num / 2 - 1] + $data1[$data1_num / 2]) / 2;
            $e1 = "<p>小さい順に並べたとき、真ん中にある値が中央値である。ただし、</p>
                    <p>データが偶数個の場合は中央の２つの値（ここでは " . $data1[$data1_num / 2 - 1] . " と " . $data1[$data1_num / 2] . "）の平均値をとる。</p>
                    $$\\frac{\," . $data1[$data1_num / 2 - 1] . " + " . $data1[$data1_num / 2] . "\,}{2} = {$median} $$";
        } else {
            $median = $data1[floor($data1_num / 2)];
            $e1 = "<p>小さい順に並べたとき、真ん中にある値が中央値である。</p>
                    <p>ここでは {$data1_num} 人分のデータのうち、" . ($data1_num + 1) / 2 . " 番目が中央値である。</p>";
        }

        // 最頻値
        $counts = array_count_values($data1);
        $maxCount = max($counts);
        $modes = array_keys(
            array_filter($counts, fn($count) => $count === $maxCount)
        );
        if (count($counts) == count($data1)) {
            $a2 = "なし";
            $e2 = "<p>すべての要素が１回ずつしかでてこないため、最頻値は存在しない。</p>";
        } elseif (count($modes) == 1) {
            $a2 = "{$modes[0]}";
            $e2 = "<p>もっとも多く含まれる値が最頻値である。</p>";
        } else {
            $a2 = "{$modes[0]}";
            for ($i = 1; $i < count($modes); $i++) {
                $a2 .= ", " . $modes[$i];
            }
            $e2 = "<p>もっとも多く含まれる値が最頻値である。複数存在する場合もあり、</p>
                    <p>ここでは冊数が {$a2} の生徒がそれぞれ {$maxCount} 人ずついる。</p>";
        }
        // // 確認用
        // $e2 .= "<p>count(data1) = " . count($data1) . ", count(counts) = " . count($counts) . ", count(modes) = " . count($modes) . "</p>";
        // foreach ($counts as $key => $value) {
        //     $e2 .= "<p>counts[" . $key . "] = " . $value . "</p>";
        // }

        /***** 通学時間データ *****/
        $w_rank = 5 * rand(1, 4);   // １階級あたりの幅
        $data2_num = rand(3, 5);
        $data2[0] = rand(1, 3);
        for ($i = 1; $i < $data2_num; $i++) {
            $data2[$i] = $data2[$i-1] + rand(1, 3);
        }
        shuffle($data2);
        $sum_d2 = array_sum($data2);


        // テスト用データ
        // $w_rank = 20;   // １階級あたりの幅
        // $data2_num = 3;
        // $data2 = [1, 3, 4];
        // $sum_d2 = array_sum($data2);



        // $cumulative = [];
        $d2_median_flg = 0;
        $d2_mode_num = max($data2); //　最頻値の階級の度数
        $k = rand(1, $data2_num - 2); // 累積度数などの問題用にする階級を決める
        for ($i = 0; $i < $data2_num; $i++) {
            $cumulative[$i] = ($i==0) ? $data2[$i] : $cumulative[$i-1] + $data2[$i]; // 累積度数
            /***** 中央値 *****/
            // データ数が偶数かつ中央の二つの値が別の階級にある場合
            if ($sum_d2 / 2 == $cumulative[$i]) {
                // $d2_median_val = $w_rank * ($i + 1);
                $d2_median_rank = $w_rank * $i . " 分以上 " . $w_rank * ($i + 1) . " 分未満の階級 または " . $w_rank * ($i + 1) . " 分以上 " . $w_rank * ($i + 2) . " 分未満の階級";
                $d2_median_exp = "<p class=\"leading-[2]\">生徒数が {$sum_d2} 人なので、通学時間が短い順で " . $sum_d2 / 2 . " 番目と " . $sum_d2 / 2 + 1 . " 番目の生徒の二人が</p>
                                    <p class=\"leading-[2]\">中央に位置する。それぞれ別の階級にいるため、そのいずれかということになる。</p>
                                    <p class=\"leading-[2]\">(※)このような状況はおそらく出題されないが、一般的には起こりうる。</p>";
                $d2_median_flg = 1;
            } elseif ($sum_d2 / 2 < $cumulative[$i] && $d2_median_flg == 0) {
                // データ数が偶数（同階級）
                if ($sum_d2 % 2 == 0) {
                    $temp = "hey<, i=" . $i . ", data2=" . $data2[$i] . ", sum_d2=" . $sum_d2 . ", cumulative=" . $cumulative[$i];
                    $d2_median_rank = $w_rank * $i . " 分以上 " . $w_rank * ($i + 1) . " 分未満の階級";
                    $d2_median_exp = "<p class=\"leading-[2]\">生徒数が {$sum_d2} 人なので、通学時間が短い順で " . $sum_d2 / 2 . " 番目と " . $sum_d2 / 2 + 1 . " 番目の生徒に着目する。</p>
                                        <p class=\"leading-[2]\">いずれも、" . $w_rank * $i . " 分以上 " . $w_rank * ($i + 1) . " 分未満の階級にいる。</p>";
                    $d2_median_flg = 1;
                // データ数が奇数
                } else {
                    $d2_median_rank = $w_rank * $i . " 分以上 " . $w_rank * ($i + 1) . " 分未満の階級";
                    $d2_median_exp = "<p class=\"leading-[2]\">生徒数が {$sum_d2} 人なので、通学時間が短い順で " . ($sum_d2 + 1) / 2 . " 番目の生徒の通学時間が中央値である。</p>
                                        <p class=\"leading-[2]\">この生徒は " . $w_rank * $i . " 分以上 " . $w_rank * ($i + 1) . " 分未満の階級にいる。</p>";
                    $d2_median_flg = 1;
                }
            }
            /***** 最頻値 *****/
            if ($data2[$i] == $d2_mode_num) {
                $d2_mode_rank = $w_rank * $i . " 分以上 " . $w_rank * ($i + 1) . " 分未満の階級";
                $d2_mode_val = $w_rank * ($i + 1/2);
                $d2_mode_exp = "<p>もっとも度数が多いのは、生徒 {$d2_mode_num} 人を含む <span class=\"underline\">{$d2_mode_rank}</span>である。</p>
                                <p>最頻値はこの階級の階級値なので、\(\displaystyle \\frac{\," . $w_rank * $i . " + " . $w_rank * ($i + 1) . "\,}{2} = {$d2_mode_val}\)</p>";
            }
            /***** 相対度数、累積度数 *****/
            if ($i == $k) {
                $target_rank = $w_rank * $i . " 分以上 " . $w_rank * ($i + 1) . " 分未満の階級";
                $freq = $data2[$i]; // 度数
                $cumu = $cumulative[$i];    // 累積度数
                $rel = round($freq / $sum_d2, 2);   // 相対度数
                // 相対度数が四捨五入した値なら≒で解説に示す。
                if (abs($freq / $sum_d2 - $rel) < 1e-9) {
                    $rel_eq = "=";
                } else {
                    $rel_eq = "\\fallingdotseq";
                }
            }
        }

        $d2_table = "<table class=\"border-collapse border border-gray-400 mx-auto my-4 table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 px-5 py-0 w-40\">階級（分）</td>
                            <td class=\"border border-gray-400 px-5 py-0 w-30\">度数（人）</td>
                        </tr>
                        <tr>
                            <td class=\"border border-gray-400 px-5 py-0 w-40 text-sm\">以上　　未満</td>
                            <td class=\"border border-gray-400 px-5 py-0 w-30\"></td>
                        </tr>";
                        for ($i = 0; $i < $data2_num; $i++) {
                            $d2_table .= "
                                <tr class=\"bg-gray-100\">
                                    <td class=\"border border-gray-400 px-5 py-0 w-40\">" . $w_rank * $i . " ～ " . $w_rank * ($i + 1) . "</td>
                                    <td class=\"border border-gray-400 px-5 py-0 w-30\">" . $data2[$i] . "</td>
                                </tr>";
                        }
                    $d2_table .= "</table>
                    ";

        $d2_table_exp = "<table class=\"border-collapse border border-gray-400 mx-auto my-4 table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 px-5 py-0 w-40\">階級(分)</td>
                            <td class=\"border border-gray-400 px-5 py-0 w-30\">度数(人)</td>
                            <td class=\"border border-gray-400 px-5 py-0 w-30\">累積度数(人)</td>
                        </tr>
                        <tr>
                            <td class=\"border border-gray-400 px-5 py-0 w-40 text-sm\">以上　　未満</td>
                            <td class=\"border border-gray-400 px-5 py-0 w-30\"></td>
                            <td class=\"border border-gray-400 px-5 py-0 w-30\"></td>
                        </tr>";
                        for ($i = 0; $i < $data2_num; $i++) {
                            $d2_table_exp .= "
                                <tr class=\"bg-gray-100\">
                                    <td class=\"border border-gray-400 px-5 py-0 w-40\">" . $w_rank * $i . " ～ " . $w_rank * ($i + 1) . "</td>
                                    <td class=\"border border-gray-400 px-5 py-0 w-30\">" . $data2[$i] . "</td>
                                    <td class=\"border border-gray-400 px-5 py-0 w-30\">" . $cumulative[$i] . "</td>
                                </tr>";
                        }
                    $d2_table_exp .= "</table>
                    ";

        $questions = [
            [
                'q_no' => 1,
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">以下のデータは、{$data1_num} 人の生徒が先月読んだ本の冊数である。中央値を答えなさい。</p>
                        <p class=\"text-2xl mt-4\">{$data1_str}</p>",
                'a_type' => 2,
                'a' => "{$median}",
                'e_type' => 3,
                'e' => "<div class=\"text-xl leading-[2]\">{$e1}</div>",
            ],
            [
                'q_no' => 2,
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">以下のデータは、{$data1_num} 人の生徒が先月読んだ本の冊数である。最頻値があれば答えなさい。</p>
                        <p class=\"text-2xl mt-4\">{$data1_str}</p>",
                'a_type' => 2,
                'a' => "{$a2}",
                'e_type' => 3,
                'e' => "<div class=\"text-xl leading-[2]\">{$e2}</div>",
            ],
            [
                'q_no' => 3,
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">下表は、生徒 {$sum_d2} 人の通学時間を階級ごとにまとめたものである。</p>
                        {$d2_table}
                        <p class=\"text-xl mt-4\">最頻値を答えなさい。</p>",
                'a_type' => 2,
                'a' => "{$d2_mode_val}\,分",
                'e_type' => 3,
                'e' => "<div class=\"text-xl leading-[3]\">{$d2_mode_exp}</div>",
            ],
            [
                'q_no' => 4,
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">下表は、生徒 {$sum_d2} 人の通学時間を階級ごとにまとめたものである。</p>
                        {$d2_table}
                        <p class=\"text-xl mt-4\">中央値を含む階級を答えなさい。</p>",
                'a_type' => 3,
                'a' => "{$d2_median_rank}",
                'e_type' => 3,
                'e' => "<div class=\"text-xl leading-[3]\">{$d2_median_exp}</div>
                        {$d2_table_exp}",
            ],
            [
                'q_no' => 5,
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">下表は、生徒 {$sum_d2} 人の通学時間を階級ごとにまとめたものである。</p>
                        {$d2_table}
                        <p class=\"text-xl mt-4\">{$target_rank} の累積度数を答えなさい。</p>",
                'a_type' => 2,
                'a' => "{$cumu}",
                'e_type' => 3,
                'e' => "<div class=\"text-xl leading-[3]\">その階級までの度数をすべて足したものが累積度数である。</div>
                        {$d2_table_exp}",
            ],
            [
                'q_no' => 6,
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">下表は、生徒 {$sum_d2} 人の通学時間を階級ごとにまとめたものである。</p>
                        {$d2_table}
                        <p class=\"text-xl mt-4\">{$target_rank} の相対度数を、小数点以下第２位まで答えなさい。</p>",
                'a_type' => 2,
                'a' => "{$rel}",
                'e_type' => 3,
                'e' => "<div class=\"text-xl leading-[3]\">データ総数に対する、その階級の度数の割合が、相対度数である。</div>
                        $$ \\frac{\,{$freq}\,}{\,{$sum_d2}\,} {$rel_eq} {$rel} $$",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question');
    }

    // 座標と三角形の面積
    public function coordinates_triangle() {
        // ３点を定義（P1はy>0, P2はx2=x1でy<0）
        $x1 = (-1)**rand(1,2) * rand(0, 4);
        $y1 = rand(1, 4);
        $x2 = $x1;
        $y2 = -rand(1, 4);
        $x3 = rand(-4, 4);
        while($x3 == $x1) {
            $x3 = rand(-4, 4);
        }
        $y3 = rand(-4, 4);

        // 説明用
        $y2abs = abs($y2);
        $AB = $y1 - $y2;
        $CH = abs($x3 - $x1);
        $S = $this->fracnum_to_str($AB * $CH, 2, "", 1);
        // $S = $this->fracnum_to_str(2, 2, "", 1);

        // グラフ描画用
        $size = 300;    //viewportの大きさ
        $val_size = 10; //実際の座標の大きさ
        $scale = $size / $val_size; //縮尺

        // プロット用パラメータ
        $w_full = $size;
        $w_half = $size / 2;

        $plot_par_q = [
            'w_full' => $size,
            'w_half' => $size / 2,
        ];

        $plot_con_q = "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . -$w_half . "\" y1=\"0\" x2 =\"" . $w_half*0.95 . "\" y2=\"0\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . -$w_half*0.95 . "\" x2=\"0\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"3\" marker-start=\"url(#arrow)\"/>
            <!-- ３点を描画 -->
            <circle cx=\"" . ( $x1 * $scale ) . "\" cy=\"" . ( -$y1 * $scale ) . "\" r=\"5\" fill=\"red\" />
            <text x=\"" . ( $x1 * $scale + 10 ) . "\" y=\"" . ( -$y1 * $scale ) . "\" font-size=\"20\">A</text>
            <circle cx=\"" . ( $x2 * $scale ) . "\" cy=\"" . ( -$y2 * $scale ) . "\" r=\"5\" fill=\"red\" />
            <text x=\"" . ( $x2 * $scale + 10 ) . "\" y=\"" . ( -$y2 * $scale ) . "\" font-size=\"20\">B</text>
            <circle cx=\"" . ( $x3 * $scale ) . "\" cy=\"" . ( -$y3 * $scale ) . "\" r=\"5\" fill=\"red\" />
            <text x=\"" . ( $x3 * $scale + 10 ) . "\" y=\"" . ( -$y3 * $scale ) . "\" font-size=\"20\">C</text>
            ";
        // 座標軸を追加
        for ($i = -4; $i <= 4; $i++) {
            $plot_con_q .= "<line x1=\"" . -$w_half . "\" y1=\"" . $i*$scale . "\" x2 =\"" . $w_half . "\" y2=\"" . $i*$scale . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            $plot_con_q .= "<line x1=\"" . $i*$scale . "\" y1=\"" . -$w_half . "\" x2=\"" . $i*$scale . "\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
        }

        // 解説用グラフ
        $plot_par_e = $plot_par_q;
        $plot_con_e = $plot_con_q . 
            "<polygon points=\"" . $x1*$scale . " " . -$y1*$scale . ", "
                                . $x2*$scale . " " . -$y2*$scale . ", "
                                . $x3*$scale . " " . -$y3*$scale . "\" fill=\"red\" fill-opacity=\"0.3\" />
            <line x1=\"" . ($x1 * $scale) . "\" y1=\"" . -($y1 * $scale) . "\" x2=\"" . ($x2 * $scale) . "\" y2=\"" . -($y2 * $scale) . "\" stroke=\"red\" stroke-width=\"2\" /> 
            <circle cx=\"" . ( $x3 * $scale ) . "\" cy=\"" . ( -$y3 * $scale ) . "\" r=\"5\" fill=\"blue\" />
            <text x=\"" . ( $x3 * $scale + 10 ) . "\" y=\"" . ( -$y3 * $scale ) . "\" font-size=\"20\">C</text>
            <circle cx=\"" . ( $x1 * $scale ) . "\" cy=\"" . ( -$y3 * $scale ) . "\" r=\"5\" fill=\"blue\" />
            <text x=\"" . ( $x1 * $scale + 10 ) . "\" y=\"" . ( -$y3 * $scale ) . "\" font-size=\"20\">H</text>
            <line x1=\"" . ($x1 * $scale) . "\" y1=\"" . -($y3 * $scale) . "\" x2=\"" . ($x3 * $scale) . "\" y2=\"" . -($y3 * $scale) . "\" stroke=\"blue\" stroke-width=\"2\" />
            ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:廃止、6:グラフ描画
        $questions = [
            [
                'q_type' => 6,
                'q' => "<p>\(\\triangle \mathrm{ABC}\) の面積を求めなさい。</p>
                        <p>ただし、一目盛の長さを 1 とする。</p>",
                'a_type' => 2,
                'a' => "{$S}",
                'e_type' => 6,
                'e' => "<p>下図のように H を取ると、AB は底辺、CH は高さと考えられる。</p>
                        <p>よって、\(\displaystyle \\triangle \mathrm{ABC}
                                        = \\frac{1}{\,2\,}\mathrm{AB} \\times \mathrm{CH}
                                        = \\frac{1}{\,2\,}\\times {$AB} \\times {$CH}
                                        = {$S}。\)</p>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "座標と三角形の面積";
        return view('workbook.unit_template', compact('unitname','question', 'plot_par_q','plot_con_q', 'plot_par_e','plot_con_e'));
    }

    // 多項式の加減
    public function add_sub_polynomials() {
        $unitname = "多項式の加減";
        $result = $this->get_add_sub_polynomials();
        $question = $result['question'];
        return view('workbook.unit_template', compact('unitname','question'));
    }
    public function get_add_sub_polynomials() {
        $a = rand(1, 9);
        $b = (-1)**rand(1, 2) * rand(1, 9);
        do {
            $c = rand(1, 9);
        } while ($a == $c);
        do {
            $d = (-1)**rand(1, 2) * rand(1, 9);
        } while (abs($b) == abs($d));
        
        $f1 = $this->fracnum_to_str($a, 1, "x", 1) . $this->add_plus($this->fracnum_to_str($b, 1, "y", 1));
        $f2 = $this->fracnum_to_str($c, 1, "x", 1) . $this->add_plus($this->fracnum_to_str($d, 1, "y", 1));

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の計算をしなさい。</p>
                        $$ ({$f1}) + ({$f2}) $$
                        ",
                'a_type' => 2,
                'a' => $this->fracnum_to_str($a + $c, 1, "x", 1) . $this->add_plus($this->fracnum_to_str($b + $d, 1, "y", 1)),
                'e_type' => 3,
                'e' => "\[
                            \\begin{aligned}
                                &({$f1}) + ({$f2}) \\\\
                                &= {$f1} + {$f2} \\\\
                                &= " . $this->fracnum_to_str($a + $c, 1, "x", 1) . $this->add_plus($this->fracnum_to_str($b + $d, 1, "y", 1)) . " \\\\
                            \\end{aligned}
                        \]",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の計算をしなさい。</p>
                        $$ ({$f1}) - ({$f2}) $$
                        ",
                'a_type' => 2,
                'a' => $this->fracnum_to_str($a - $c, 1, "x", 1) . $this->add_plus($this->fracnum_to_str($b - $d, 1, "y", 1)),
                'e_type' => 3,
                'e' => "\[
                            \\begin{aligned}
                                &({$f1}) - ({$f2}) \\\\
                                &= {$f1} - " . $this->fracnum_to_str($c, 1, "x", 1) . $this->add_plus($this->fracnum_to_str(-$d, 1, "y", 1)) . " \\\\
                                &= " . $this->fracnum_to_str($a - $c, 1, "x", 1) . $this->add_plus($this->fracnum_to_str($b - $d, 1, "y", 1)) . " \\\\
                            \\end{aligned}
                        \]",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question');
    }

    // 単項式の乗除
    public function mul_div_monomials() {
        $unitname = "単項式の乗除";
        $result = $this->get_mul_div_monomials();
        $question = $result['question'];
        return view('workbook.unit_template', compact('unitname','question'));
    }
    public function get_mul_div_monomials() {
        // a x^m y^s ÷ (b x^n y^t)
        // a > b, m > n, s > t
        $b = rand(2, 4);
        $a = $b + rand(1, 4);
        $n = rand(1, 2);
        $m = $n + rand(1, 2);
        $t = rand(1, 2);
        $s = $t + rand(1, 2);

        $q1_str = "{$a}x^{$m}y^{$s} \\div {$b}x^{" . $this->num_to_str($n, 1, 1) . "}y^{" . $this->num_to_str($t, 1, 1) . "}";
        $a1_str = $this->fracnum_to_str($a, $b, "x", 1) . "^{" . $this->num_to_str($m - $n, 1, 1) . "}y^{" . $this->num_to_str($s - $t, 1, 1) . "}";

        $q2_str = "{$a}x^{$m}y^{" . $this->num_to_str($t, 1, 1) . "} \\div {$b}x^{" . $this->num_to_str($n, 1, 1) . "}y^{$s}";
        $a_div_b = $this->simplify_fraction($a, $b);
        $a_dived = $this->num_to_str($a_div_b['numerator'], 1, 1);
        $b_dived = $this->num_to_str($a_div_b['denominator'], 1, 1);
        $a2_str = "\\frac{\,{$a_dived}x^{" . $this->num_to_str($m - $n, 1, 1) . "}\,}{{$b_dived}y^{" . $this->num_to_str($s - $t, 1, 1) . "}}";

        $q3_str = "{$a}x^{$m}y^{$s} \\times {$b}x^{" . $this->num_to_str($n, 1, 1) . "}y^{" . $this->num_to_str($t, 1, 1) . "}";
        $a3_str = $a * $b . "x^{" . $m + $n . "}y^{" . $s + $t . "}";

        $q4_str = "{$a}x^{$m}y^{$s} \\div x^{" . $this->num_to_str($n, 1, 1) . "} \\div {$b}y^{" . $this->num_to_str($t, 1, 1) . "}";
        $a4_str = $a1_str;

        $q5_str = "x^{$m} \\div {$b}x^{" . $this->num_to_str($n, 1, 1) . "}y^{$s} \\times {$a}y^{" . $this->num_to_str($t, 1, 1) . "}";
        $a5_str = $a2_str;

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の計算をしなさい。</p>
                        $$ {$q1_str} $$
                        ",
                'a_type' => 2,
                'a' => $a1_str,
                'e_type' => 3,
                'e' => "<p>係数、\(x\) の次数、\(y\) の次数を、それぞれ処理すると整理しやすい。</p>
                        <ul>
                            <li>係数 ・・・・・ \(\displaystyle {$a} \\div {$b} = " . $this->fracnum_to_str($a, $b, "", 1) . "\)</li>
                            <li>\(x\) の次数 ・・・ \(x^{$m} \\div x^{" . $this->num_to_str($n, 1, 1) . "} = x^{" . $this->num_to_str($m - $n, 1, 1) . "}\)</li>
                            <li>\(y\) の次数 ・・・ \(y^{$s} \\div y^{" . $this->num_to_str($t, 1, 1) . "} = y^{" . $this->num_to_str($s - $t, 1, 1) . "}\)</li>
                        </ul>
                        <p>途中式は分けて書かなくてもよいが、頭の中では次のように順番に処理をするとよい。</p>
                        $$
                            {$q1_str}
                                = \\frac{\,{$a}x^{$m}y^{$s}\,}{{$b}x^{" . $this->num_to_str($n, 1, 1) . "}y^{" . $this->num_to_str($t, 1, 1) . "}} 
                                = " . $this->fracnum_to_str($a, $b, "", 1) . "\\times \\frac{\,x^{\cancel{$m}" . $this->num_to_str($m - $n, 1, 1) . "}y^{$s}\,}{\cancel{x^{$n}}y^{" . $this->num_to_str($t, 1, 1) . "}} 
                                = " . $this->fracnum_to_str($a, $b, "", 1) . "x^{" . $this->num_to_str($m - $n, 1, 1) . "} \\times \\frac{\,y^{\cancel{$s}" . $this->num_to_str($s - $t, 1, 1) . "}\,}{\cancel{y^{" . $this->num_to_str($t, 1, 1) . "}}}
                                = {$a1_str}
                        $$
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の計算をしなさい。</p>
                        $$ {$q2_str} $$
                        ",
                'a_type' => 2,
                'a' => $a2_str,
                'e_type' => 3,
                'e' => "<p>係数、\(x\) の次数、\(y\) の次数を、それぞれ処理すると整理しやすい。</p>
                        <ul>
                            <li>係数 ・・・・・ \(\displaystyle {$a} \\div {$b} = " . $this->fracnum_to_str($a, $b, "", 1) . "\)</li>
                            <li>\(x\) の次数 ・・・ \(x^{$m} \\div x^{" . $this->num_to_str($n, 1, 1) . "} = x^{" . $this->num_to_str($m - $n, 1, 1) . "}\)</li>
                            <li>\(y\) の次数 ・・・ \(\displaystyle y^{" . $this->num_to_str($t, 1, 1) . "} \\div y^{$s} = \\frac{1}{\,y^{" . $this->num_to_str($s - $t, 1, 1) . "}\,}\)</li>
                        </ul>
                        <p>途中式は分けて書かなくてもよいが、頭の中では次のように順番に処理をするとよい。</p>
                        $$
                            {$q2_str}
                            = \\frac{\,{$a}x^{$m}y^{" . $this->num_to_str($t, 1, 1) . "}\,}{{$b}x^{" . $this->num_to_str($n, 1, 1) . "}y^{$s}}
                            = \\frac{\,{$a_dived}x^{\cancel{$m}" . $this->num_to_str($m - $n, 1, 1) . "}y^{" . $this->num_to_str($t, 1, 1) . "}\,}{{$b_dived}\cancel{x^{" . $this->num_to_str($n, 1, 1) . "}}y^{$s}} 
                            = \\frac{\,{$a_dived}x^{" . $this->num_to_str($m - $n, 1, 1) . "}\cancel{y^{" . $this->num_to_str($t, 1, 1) . "}}\,}{{$b_dived}y^{\cancel{$s}" . $this->num_to_str($s - $t, 1, 1) . "}} 
                            = {$a2_str}
                        $$
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の計算をしなさい。</p>
                        $$ {$q3_str} $$
                        ",
                'a_type' => 2,
                'a' => $a3_str,
                'e_type' => 3,
                'e' => "<p>係数、\(x\) の次数、\(y\) の次数を、それぞれ処理すると整理しやすい。</p>
                        <ul>
                            <li>係数 ・・・・・ \( {$a} \\times {$b} = " . $a * $b . "\)</li>
                            <li>\(x\) の次数 ・・・ \(x^{$m} \\times x^{" . $this->num_to_str($n, 1, 1) . "} = x^{" . $m + $n . "}\)</li>
                            <li>\(y\) の次数 ・・・ \(y^{$s} \\times y^{" . $this->num_to_str($t, 1, 1) . "} = y^{" . $s + $t . "}\)</li>
                        </ul>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の計算をしなさい。</p>
                        $$ {$q4_str} $$
                        ",
                'a_type' => 2,
                'a' => $a4_str,
                'e_type' => 3,
                'e' => "<p>割り算はかけ算に変換してから計算する。</p>
                        \[
                            \\begin{aligned}
                                {$q4_str} &= {$a}x^{$m}y^{$s} \\times \\frac{1}{\,x^{" . $this->num_to_str($n, 1, 1) . "}\,} \\times \\frac{1}{\,{$b}y^{" . $this->num_to_str($t, 1, 1) . "}\,} \\\\
                                    &= \\frac{\,{$a}x^{$m}y^{$s}\,}{\,{$b}x^{" . $this->num_to_str($n, 1, 1) . "}y^{" . $this->num_to_str($t, 1, 1) . "}\,}
                                    = {$a4_str}
                            \\end{aligned}
                        \]
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の計算をしなさい。</p>
                        $$ {$q5_str} $$
                        ",
                'a_type' => 2,
                'a' => $a5_str,
                'e_type' => 3,
                'e' => "<p>割り算はかけ算に変換してから計算する。</p>
                        \[
                            \\begin{aligned}
                                {$q5_str} &= x^{$m} \\times \\frac{1}{\,{$b}x^{" . $this->num_to_str($n, 1, 1) . "}y^{$s}\,} \\times {$a}y^{" . $this->num_to_str($t, 1, 1) . "} \\\\
                                    &= \\frac{\,{$a}x^{$m}y^{" . $this->num_to_str($t, 1, 1) . "}\,}{\,{$b}x^{" . $this->num_to_str($n, 1, 1) . "}y^{" . $this->num_to_str($s, 1, 1) . "}\,}
                                    = {$a5_str}
                            \\end{aligned}
                        \]
                        ",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question');
    }

    // 規則性（証明）
    public function regularity() {
        $unitname = "規則性（証明）";
        $result = $this->get_regularity();
        $question = $result['question'];
        return view('workbook.unit_template', compact('unitname','question'));
    }
    public function get_regularity() {
        $n = rand(10, 30);
        $a = rand(1, 5);
        $d = rand(2, 7);
        while ($a == $d) {
            $d = rand(2, 7);
        }

        $q1_str = "<ul class=\"pl-5 text-left\">";
        for($i = 1; $i <= 4; $i++) {
            $ad_arr[$i] = $a + ($i - 1) * $d;
            $q1_str .= "<li>{$i} 列目：";
            for($j = 1; $j <= $ad_arr[$i]; $j++) {
                $q1_str .= "☺";
            }
            $q1_str .= "</li>";
        }
        $q1_str .= "</ul>";
        $ad_n = $a + ($n - 1) * $d;

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            // [
            //     'q_type' => 3,
            //     'q' => "<p>次のように、1列目から順に {$ad_arr[1]}人, {$ad_arr[2]}人, {$ad_arr[3]}人, {$ad_arr[4]}人,... と人が並んでいる。</p>
            //             {$q1_str}
            //             <p>この列と人数には規則性がある。{$n} 列目には何人が並んでいると考えられるか。</p>
            //             ",
            //     'a_type' => 2,
            //     'a' => "{$ad_n}人",
            //     'e_type' => 3,
            //     'e' => "<p>1列目が {$a}人で、その後は {$d}人ずつ増えているので、</p>
            //             <p>\(n\) 列目の人数を \(a_n\) とすると、\(a_n = {$a} + (n - 1) \\times {$d} = {$d}n" . $this->add_plus($a - $d) . "\)。</p>
            //             <p>よって、{$n} 列目の人数は、\(a_{{$n}} = {$d} \\times {$n}" . $this->add_plus($a - $d) . " = " . $d * $n . $this->add_plus($a - $d) . " = {$ad_n} 人\)。</p>
            //             ",
            // ],
            [
                'q_type' => 3,
                'q' => "<p>二つの奇数の和は偶数になることを示せ。</p>",
                'a_type' => 3,
                'a' => "<p>偶数は \(2\) の倍数なので、整数 \(m\) を用いて \(2m\) と表せる。</p>
                        <p>偶数に \(1\) を足すと奇数になるので、奇数は \(2m + 1\)と表せる。</p>
                        <p>二つの奇数をそれぞれ \(2m+1,\,2n+1\) と表すと、これらの和は、</p>
                        \[
                            \\begin{aligned}
                                (2m+1)+(2n+1) &= 2m+2n+2 \\\\
                                    &= 2(m+n+1)
                            \\end{aligned}
                        \]
                        <p>すると、\((m+n+1)\) は整数なので、</p>
                        <p>\(2(m+n+1)\) は \(2\) の倍数、すなわち偶数である。</p>
                        <p>よって、二つの奇数の和は偶数になる。</p>
                        ",
                'e_type' => 3,
                'e' => "",
            ],
            [
                'q_type' => 3,
                'q' => "<p>３桁の整数を考える。各位の数の和が３の倍数になるとき、</p>
                        <p>もとの３桁の整数も３の倍数であることを示せ。</p>",
                'a_type' => 3,
                'a' => "<p>３桁の整数について、百の位を \(a\), 十の位を \(b\), 一の位を \(c\) とおく。</p>
                        <p>すると、３桁の整数は、\(100a + 10b + c\) と表せる。さて、前提より</p>
                        <p>各位の和は３の倍数なので、\(a+b+c = 3m\) と表せる。このことを考慮して変形すると、</p>
                        \[
                            \\begin{aligned}
                                100a + 10b + c &= (99 + 1)a + (9 + 1)b + c \\\\
                                    &= (99a + 9b) + (a + b + c) \\\\
                                    &= 3(33a + 3b) + 3m \\\\
                                    &= 3(33a + 3b + m)
                            \\end{aligned}
                        \]
                        <p>\((33a + 3b + m)\) は整数なので、\(3(33a + 3b + m)\) は \(3\) の倍数である。</p>
                        <p>すなわち、各位の和が３の倍数であれば、もとの３桁の整数も３の倍数である。</p>
                        ",
                'e_type' => 3,
                'e' => "",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question');
    }

    // 規則性（図）
    public function regularity_figure() {
        $unitname = "規則性（図）";
        $result = $this->get_regularity_figure();
        $question = $result['question'];
        $plot_par_q = $result['plot_par_q'];
        $plot_con_q = $result['plot_con_q'];
        $plot_par_e = $result['plot_par_e'];
        $plot_con_e = $result['plot_con_e'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_e','plot_con_e'));
    }
    public function get_regularity_figure() {
        // グラフ描画用
        // $size = 400;    //viewportの大きさ（仮）
        $margin = 40;
        $vb_width = 400;
        $vb_height = 220;        

        $vb_xfrom = 0 - $margin;
        $vb_yfrom = 0 - $margin;
        
        $plot_par_q = $plot_par_e = [
            'vb_width' => $vb_width,
            'vb_height' => $vb_height,
            'vb_xfrom' => $vb_xfrom,
            'vb_yfrom' => $vb_yfrom,
        ];

        $m = 4; //行数
        $n = rand(4, 7); //列数

        $x = rand(7, 14); // 行番号
        $y = rand(2, $n-1); // 列番号
        $val = ($x - 1) * $n + $y; // m段目n列目のカードの番号

        $sq_w = 30;
        $sq_h = 60;
        $space_w = 20;
        $space_h = 20;

        $plot_q_common = "
            <defs>
                <!-- 長方形のパーツ w:60,h:30-->
                <g id=\"resistor\"
                fill=\"white\"
                stroke=\"black\"
                stroke-width=\"2\">
                    <rect x=\"0\" y=\"5\" width=\"{$sq_w}\" height=\"{$sq_h}\"/>
                </g>
            </defs>
            ";

        // 単純な回路
        $plot_q1 = $plot_q_common;
        for ($i = 0; $i < $m; $i++) {
            for ($j = 0; $j < $n; $j++) {
                $plot_q1 .= "
                    <use href=\"#resistor\" x=\"" . $j * ($sq_w + $space_w) . "\" y=\"" . $i * ($sq_h + $space_h) . "\"/>
                    <text x=\"" . $j * ($sq_w + $space_w) + $sq_w / 2 . "\" y=\"" . $i * ($sq_h + $space_h) + $sq_h / 2 . "\" text-anchor=\"middle\" dominant-baseline=\"middle\" font-weight=\"bold\" font-size=\"18\">
                        " . $i * $n + $j + 1 . "
                    </text>";
            }
        }

        $plot_e1 = $plot_q1;

        // // 問１
        // $plot_q1 = "
        //     <!-- 三角形 -->
        //     <path d=\"M{$Ax} {$Ay} L {$Bx} {$By} L {$Cx} {$Cy} Z\" fill=\"none\" stroke=\"black\" stroke-width=\"2\" />
        //     <!-- 頂点 -->
        //     <text x=\"" . $Ax - 5 . "\" y=\"" . $Ay - 5 . "\" font-weight=\"bold\" font-size=\"18\">A</text>
        //     <text x=\"" . $Bx - 5 . "\" y=\"" . $By + 20 . "\" font-weight=\"bold\" font-size=\"18\">B</text>
        //     <text x=\"" . $Cx - 5 . "\" y=\"" . $Cy + 20 . "\" font-weight=\"bold\" font-size=\"18\">C</text>
        //     <text x=\"" . $Mx - 5 . "\" y=\"" . $My + 20 . "\" font-weight=\"bold\" font-size=\"18\">M</text>
        //     <text x=\"" . $Nx + 5 . "\" y=\"" . $Ny . "\" font-weight=\"bold\" font-size=\"18\">N</text>
        //     <!-- 補助線 -->
        //     <line x1=\"{$Mx}\" y1=\"{$My}\" x2=\"{$Nx}\" y2=\"{$Ny}\" stroke=\"black\" stroke-width=\"1\" />
        //     <!-- ∠ABC -->
        //     <path d=\"M " . $Bx + $ur . " " . $By . " 
        //         A {$ur} {$ur}, 0, 0, 0, " . $Bx + $ur * cos(2 * M_PI * $angle_ABC / 360) . " " . $By - $ur * sin(2 * M_PI * $angle_ABC / 360) . "\" 
        //         fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />
        //     <text x=\"" . $Bx + $ur . "\" y=\"" . $By - 5 . "\" font-weight=\"bold\" font-size=\"18\">{$angle_ABC}°</text>
        //     <!-- ∠ACB -->
        //     <path d=\"M {$Cx} {$Cy} L " . $Cx -$ur * cos(2 * M_PI * $angle_ACB / 360) . " " . -$ur * sin(2 * M_PI * $angle_ACB / 360) . " 
        //         A {$ur} {$ur}, 0, 0, 0, " . $Cx - $ur . " 0 Z\"    
        //         fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />   
        //     <text x=\"" . $Cx - 3 * $ur . "\" y=\"" . $Cy - 5 . "\" font-weight=\"bold\" font-size=\"18\">{$angle_ACB}°</text>
        //     <!-- ∠ANM -->
        //     <path d=\"M {$Nx} {$Ny} L " . $Nx - $ur * cos(2 * M_PI * $angle_ACB / 360) . " " . $Ny - $ur * sin(2 * M_PI * $angle_ACB / 360) . " 
        //         A {$ur} {$ur}, 0, 0, 0, " . $Nx - $ur * cos(2 * M_PI * $angle_ABC / 360) . " " . $Ny + $ur * sin(2 * M_PI * $angle_ABC / 360) . " Z\" 
        //         fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />   
        // ";
        // $plot_e1 = $plot_q1 . "
        //     <!-- ∠NMC -->
        //     <path d=\"M " . $Mx + $ur . " " . $My . " 
        //         A {$ur} {$ur}, 0, 0, 0, " . $Mx + $ur * cos(2 * M_PI * $angle_ABC / 360) . " " . $My - $ur * sin(2 * M_PI * $angle_ABC / 360) . "\" 
        //         fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />
        //     <text x=\"" . $Mx + $ur . "\" y=\"" . $My - 10 . "\" font-weight=\"bold\" font-size=\"18\">{$angle_ABC}°</text>
        // ";




        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2]\">
                            <p>図のように、１段につき {$n} 枚のカードが並んでいる。</p>
                            <p>それぞれのカードには 1 から順番に自然数が書かれている。</p>
                            <p>上から {$x} 段目、左から {$y} 列目のカードに書かれている数を答えよ。</p>
                        </div>",
                'a_type' => 2,
                'a' => "{$val}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>上から " . $x - 1 . " 段目までには、" . $x - 1 . " × {$n} = " . ($x - 1) * $n . " 枚のカードが置かれている。</p>
                            <p>これに {$x} 段目の {$y} 枚分を足せば、上から {$x} 段目、左から {$y} 列目のカードに書かれている数になる。</p>
                        </div>
                        ",
                'pq' => $plot_q1,
                'pe' => "",
            ],
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2]\">
                            <p>図のように、１段につき {$n} 枚のカードが並んでいる。</p>
                            <p>それぞれのカードには 1 から順番に自然数が書かれている。</p>
                            <p>上から \(x\) 段目、左から \(y\) 列目のカードの番号を \(n\) とするとき、\(n\) を \(x,\,y\) の式で表せ。</p>
                        </div>",
                'a_type' => 2,
                'a' => "n = {$n}(x - 1) + y",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>上から \(x\) 段目、左から \(y\) 列目のカードの番号を \(n\) とする。</p>
                            <p>\(x-1\) 段目までには、\((x - 1) \\times {$n}\) 枚のカードが置かれている。</p>
                            <p>これに \(x\) 段目の \(y\) 枚分を足せば、上から \(x\) 段目、左から \(y\) 列目のカードに</p>
                            <p>書かれている数になる。よって、\( {$n}(x - 1) + y = n\) の関係が成り立つ。</p>
                        </div>
                        ",
                'pq' => $plot_q1,
                'pe' => "",
            ],
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2]\">
                            <p>図のように、１段につき {$n} 枚のカードが並んでいる。</p>
                            <p>それぞれのカードには 1 から順番に自然数が書かれている。</p>
                            <p>{$val} が書かれたカードは、上から何段目、左から何列目に置かれているか。</p>
                        </div>",
                'a_type' => 2,
                'a' => "{$x}\,段目の\,{$y}\,列目",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>上から \(x\) 段目、左から \(y\) 列目のカードの番号を \(n\) とする。</p>
                            <p>\(x-1\) 段目までには、\((x - 1) \\times {$n}\) 枚のカードが置かれている。</p>
                            <p>これに \(x\) 段目の \(y\) 枚分を足せば、上から \(x\) 段目、左から \(y\) 列目のカードに</p>
                            <p>書かれている数になる。よって、\( {$n}(x - 1) + y = n\) の関係が成り立つ。</p>
                            <p>いまは \(n={$val}\) のときを考えるので、<span class=\"bg-blue-200\"> \({$n}(x - 1) + y = {$val}\) ・・・①</span></p>
                            <p>また、１段あたりのカード数は {$n} 枚なので、\({$n}(x-1) < {$val} \leqq {$n}x\) が成り立つ。</p>
                            <p>各辺を {$n} で割ると、\((x-1) < " . round($val / $n, 2) . " \leqq x\)。これを満たす自然数は \(x = {$x}\)。</p>
                            <p>これを<span class=\"bg-blue-200\"> ①式 </span>に代入すれば、\({$n} \\times " . $x - 1 . " + y = {$val}\)。よって、\(y = {$y}\)。</p>
                        </div>
                        ",
                'pq' => $plot_q1,
                'pe' => "",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];

        $plot_con_q = $question['pq'];
        $plot_con_e = $question['pe'];
        return compact('question','plot_par_q','plot_con_q','plot_par_e','plot_con_e');
    }

    // 連立方程式
    public function simultaneous_equation() {
        $unitname = "連立方程式";
        $result = $this->get_simultaneous_equation();
        $question = $result['question'];
        return view('workbook.unit_template', compact('unitname','question'));
    }
    public function get_simultaneous_equation() {
        // ax + by = p, cx + dy = q
        $a = rand(1, 5);
        $b = (-1)**rand(1,2)*rand(1, 5);
        $c = (-1)**rand(1,2)*rand(1, 5);
        while ($a == $c) {
        $c = (-1)**rand(1,2)*rand(1, 5);
        }
        $d = (-1)**rand(1,2)*rand(1, 5);
        $x = (-1)**rand(1,2)*rand(1, 9);
        $y = (-1)**rand(1,2)*rand(1, 9);
        $p = $a * $x + $b * $y;
        $q = $c * $x + $d * $y;

        //係数の比を簡単にできたらしておく
        $gcd_abp = $this->gcd($this->gcd($a, $b), $p);
        // dd($gcd_abp);
        $a = $a / $gcd_abp;
        $b = $b / $gcd_abp;
        $p = $p / $gcd_abp;
        $gcd_cdq = $this->gcd($this->gcd($c, $d), $q);
        $c = $c / $gcd_cdq;
        $d = $d / $gcd_cdq;
        $q = $q / $gcd_cdq;

        // 表示する数式用
        $ax_str = $this->num_to_str($a, 1, 1) . "x";
        $by_str = $this->num_to_str($b, 0, 1) . "y";
        $cx_str = $this->num_to_str($c, 1, 1) . "x";
        $dy_str = $this->num_to_str($d, 0, 1) . "y";

        // x,yどちらの項を揃えるか決める
        $lcm_ac = $this->lcm(abs($a), abs($c));
        $lcm_bd = $this->lcm(abs($b), abs($d));
        // a2x + b2y = p2, c2x + d2y = q2
        if($lcm_ac < $lcm_bd) {
            // xの項を揃える
            $target = "x";
            $m1 = $lcm_ac / abs($a); //第一式の倍率
            $m2 = $lcm_ac / abs($c); //第二式の倍率
            $which_pm = $a * $c > 0 ? "m" : "p";    //係数の符号が同じならひき算(minus)、違うならたし算(plus)
            $eq_after_pm = ($which_pm == "m") ? 
                            $this->num_to_str($b*$m1 - $d*$m2, 1, 1)."y":
                            $this->num_to_str($b*$m1 + $d*$m2, 1, 1)."y";
        } else {
            // yの項を揃える
            $target = "y";
            $m1 = $lcm_bd / abs($b); //第一式の倍率
            $m2 = $lcm_bd / abs($d); //第二式の倍率
            $which_pm = $b * $d > 0 ? "m" : "p";    //係数の符号が同じならひき算(minus)、違うならたし算(plus)
            $eq_after_pm = ($which_pm == "m") ? 
                            $this->num_to_str($a*$m1 - $c*$m2, 1, 1)."x":
                            $this->num_to_str($a*$m1 + $c*$m2, 1, 1)."x";
        }
        // 解説用文字列
        $a2_str = $this->num_to_str($a * $m1, 1, 1);
        $b2_str = $this->num_to_str($b * $m1, 0, 1);
        $p2 = $p * $m1;
        
        $c2_str = $this->num_to_str($c * $m2, 1, 1);
        $d2_str = $this->num_to_str($d * $m2, 0, 1);
        $q2 = $q * $m2;

        $eq_after_pm .= ($which_pm == "m") ? "=".($p2 - $q2) : "=".($p2 + $q2);

        $e_str = "";
        if ($m1 > 1 || $m2 > 1) {
            $e_str .= "<p>" .
                ($m1 > 1 ? "<p>一つ目の式を\(\,{$m1}\,\)倍" : "") .
                ($m1 > 1 && $m2 > 1 ? "、" : "") .
                ($m2 > 1 ? "二つ目の式を\(\,{$m2}\,\)倍" : "") .
                "して、\({$target}\,\)の項の係数を揃える。</p>";
        }
        $e_str .= "<p class=\"text-center\">
                \(
                    \,
                    \\left\{
                    \\begin{aligned}
                        {$a2_str}x & {$b2_str}y = {$p2}\\\\
                        {$c2_str}x & {$d2_str}y = {$q2}
                        \\end{aligned}
                    \\right.
                \)</p>
                <p>一つ目の式";
        $e_str .= ($which_pm == "p") ? "に二つ目の式を足して、" : "から二つ目の式を引いて、";
        $e_str .= "\({$eq_after_pm}\)。";
        // 係数が１でなければ続きの文を追加。
        if (!($eq_after_pm[0] == "x" || $eq_after_pm[0] == "y")) {
            $e_str .= "よって、\(" . ($target == "x" ? "y={$y}" : "x={$x}") . "\)。</p>";
        } else {
            $e_str .= "</p>";
        }
        $e_str .= "<p>これをいずれかの式に代入すれば、\(";
        $e_str .= ($target == "x" ? "x={$x}" : "y={$y}") . "\,\)も求まる。</p>";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の連立方程式を解きなさい。</p>
                        \(
                            \,
                            \\left\{
                            \\begin{aligned}
                                {$ax_str} & {$by_str} = {$p} \\\\
                                {$cx_str} & {$dy_str} = {$q}
                                \\end{aligned}
                            \\right.
                        \)
                        ",
                'a_type' => 2,
                'a' => "x={$x},\,y={$y}",
                'e_type' => 3,
                'e' => "{$e_str}",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question');
    }

    // 連立方程式（文章題）
    public function simultaneous_equation2() {
        $unitname = "☆連立方程式（文章題）";
        $result = $this->get_simultaneous_equation2();
        $question = $result['question'];
        return view('workbook.unit_template', compact('unitname','question'));
    }
    public function get_simultaneous_equation2() {
        // a:大人人数、b:子供人数、da:大人割引率（割）、db:子供割引率、x:大人料金、y:子供料金
        $a = rand(1, 5);
        $b = rand(1, 8);
        $da = rand(1, 2);
        $db = rand(2, 5);
        $x = 10 * rand(50, 100);
        $y = 10 * rand(20, 40);
        $x = 50 * rand(10, 20); //500～1000円
        $y = 20 * rand(10, 20); //200～400円

        $da_bar = 10 - $da; //2割引(da=2)なら8割(da_bar=8)
        $db_bar = 10 - $db;

        // ax + by = p, a(1-0.1da)x + b(1-0.1db)y
        $p = $a * $x + $b * $y;
        $dp = $a * (1-0.1*$da) * $x + $b * (1-0.1*$db) * $y;

        // 表示する数式用
        $ax_str = $this->num_to_str($a, 1, 1) . "x";
        $by_str = $this->num_to_str($b, 0, 1) . "y"; 
        $dax_str = $this->num_to_str($a, 1, 1) . "x \\times 0.{$da_bar}";
        $dby_str = "{$this->num_to_str($b, 0, 1)}y \\times 0.{$db_bar}"; 

        $e_str = "<p>大人料金を\(\,x\,\)、子供料金を\(\,y\,\)とすると、昼間の料金について次式が成り立つ。</p>";
        $e_str .= "<p class=\"text-center\">\({$ax_str} {$by_str} = {$p}\)</p>";
        $e_str .= "<p>また、{$da} 割引は元の {$da_bar} 割、{$db} 割引は元の {$db_bar} 割なので、夜間の料金について次式が成り立つ。</p>";
        $e_str .= "<p class=\"text-center\">\({$dax_str} {$dby_str} = {$dp}\)</p>";
        $e_str .= "<p>これらの連立方程式を解くと、\(x={$x}、y={$y}\) が求まる。</p>";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>大人 {$a} 人、子供 {$b} 人で動物園に行く。昼間の入園料は、合計{$p}円である。</p>
                        <p>また、夜間は大人が {$da} 割引、子どもは {$db} 割引になり、同じ人数でも{$dp}円で入れる。</p>
                        <p>大人と子供の入園料をそれぞれ求めなさい。</p>
                        ",
                'a_type' => 3,
                'a' => "<p class=\"text-center\">大人：\({$x}\) 円、子供：\({$y}\) 円   </p>",
                'e_type' => 3,
                'e' => "{$e_str}",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question');
    }

    // 一次関数（グラフ描画）
    public function plot_linear_function() {
        $a_numerator = (-1)**rand(1, 2) * rand(1, 4);
        $a_denominator = rand(1, 3);
        $b = (-1)**rand(1, 2) * rand(1, 3);

        // 約分しておく
        $sim_frac = $this->simplify_fraction($a_numerator, $a_denominator);
        $a_numerator = $sim_frac['numerator'];
        $a_denominator = $sim_frac['denominator'];

        $a = $a_numerator / $a_denominator;
        $a_str = $this->fracnum_to_str($a_numerator, $a_denominator, "", 1);
        $ax_str = $this->fracnum_to_str($a_numerator, $a_denominator, "x", 1);
        $b_str = $b > 0 ? ("+" . $b) : $b;
        $zougen_str = $a > 0 ? "増える" : "減る";

        // グラフ描画用
        $size = 300;    //viewportの大きさ
        $val_size = 16; //実際の座標の大きさ
        $scale = $size / $val_size; //縮尺
        $py = $a * $a_denominator + $b;    // プロットする点Pでの y の値

        // プロット用パラメータ
        $w_full = $size;
        $w_half = $size / 2;
        $from_x = -$size / 2;
        $to_x = $size / 2;
        $from_y = $a * (-$size / 2) + $b * $scale;
        // dd($from_y);
        $to_y = $a * ($size / 2) + $b * $scale;
        // $to_y = 0;
        // 座標の表示場所
        if ($a > 0) {
            if ($a >= 1) {
                $posi_text = ['x' => ($a_denominator + 0.5)*$scale, 'y' => -($py - 0.5) * $scale ];
            // 0 < a < 1
            } else {
                $posi_text = ['x' => ($a_denominator - 2)*$scale, 'y' => -($py + 0.5) * $scale ];
            }
        // a < 0
        } else {
            if ($a <= -1) {
                $posi_text = ['x' => ($a_denominator + 0.5)*$scale, 'y' => -($py - 0.5) * $scale ];
            // -1 < a < 0
            } else {
                $posi_text = ['x' => ($a_denominator - 2)*$scale, 'y' => -($py - 1.5) * $scale ];
            }
        }

        $plot_par_a = [
            'w_full' => $size,
            'w_half' => $size / 2,
        ];

        $plot_con_a = "";
        // 座標軸を作成
        for ($i = -$val_size/2; $i <= $val_size/2; $i++) {
            $plot_con_a .= "<line x1=\"" . -$w_half . "\" y1=\"" . $i*$scale . "\" x2 =\"" . $w_half . "\" y2=\"" . $i*$scale . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            $plot_con_a .= "<line x1=\"" . $i*$scale . "\" y1=\"" . -$w_half . "\" x2=\"" . $i*$scale . "\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
        }

        $plot_con_a .= "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <marker id=\"arrow2\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"4\" markerHeight=\"4\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"blue\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . -$w_half . "\" y1=\"0\" x2 =\"" . $w_half*0.95 . "\" y2=\"0\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . -$w_half*0.95 . "\" x2=\"0\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"3\" marker-start=\"url(#arrow)\"/>
            <!-- 関数 -->
            <line x1=\"" . $from_x . "\" y1=" . -$from_y . " x2=\"" . $to_x . "\" y2=" . -$to_y . " stroke=\"red\" stroke-width=\"2\" />
            <!-- 解説用の点と補助線 -->
            <line x1=\"0\" y1=\"" . -$b*$scale . "\" x2=\"" . $a_denominator*$scale*0.95 . "\" y2=\"" . -$b*$scale . "\" stroke=\"blue\" stroke-width=\"3\" marker-end=\"url(#arrow2)\" />
            <line x1=\"" . $a_denominator*$scale . "\" y1=\"" . -$b*$scale . "\" x2=\"" . $a_denominator*$scale . 
                    "\" y2=" . (-$a_numerator*$scale*0.9 -$b*$scale) . " stroke=\"blue\" stroke-width=\"3\" marker-end=\"url(#arrow2)\" />
            <circle cx=\"" . ( $a_denominator * $scale ) . "\" cy=\"" . ( -$a_numerator * $scale -$b*$scale) . "\" r=\"5\" fill=\"red\" />
            <text x=\"" . $posi_text['x'] . "\" y=\"" . $posi_text['y'] . "\" font-weight=\"bold\" font-size=\"22\" fill=\"red\" >
                ({$a_denominator},{$py})
            </text>
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の関数のグラフを描画しなさい。</p>
                         $$ y = {$ax_str} {$b_str} $$",
                'a_type' => 6,
                'a' => "<p>下図の赤線</p>",
                'e_type' => 3,
                'e' => "<div class=\"pl-5 text-left\">
                            <ul class='list-disc'>
                                <li>切片が \({$b}\) なので、\((0,\,{$b})\) を通る。</li>
                                <li>傾き（\(x\) の係数）が正なら右上がり、負なら右下がり。</li>
                                <li>傾き（\(x\) の係数）が \(\displaystyle {$a_str}\) なので、
                                    <span class=\"text-blue-600\">\(x\) が \({$a_denominator}\) 増えると \(y\) は \(" . abs($a_numerator) . "\) {$zougen_str}。</span></li>
                            </ul>
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "一次関数（グラフ描画）";
        return view('workbook.unit_template', compact('unitname','question','plot_par_a','plot_con_a'));
    }

    // 一次関数（グラフ読取）
    public function read_linear_function() {
        $unitname = "一次関数（グラフ読取）";
        $result = $this->get_read_linear_function();
        $question = $result['question'];
        $plot_par_q = $result['plot_par_q'];
        $plot_con_q = $result['plot_con_q'];
        $plot_par_e = $result['plot_par_e'];
        $plot_con_e = $result['plot_con_e'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_e','plot_con_e'));
    }
    public function get_read_linear_function() {
        /***** 関数生成 ******/
        $a_numerator = (-1)**rand(1, 2) * rand(1, 4);
        $a_denominator = rand(1, 4);
        $b = (-1)**rand(1, 2) * rand(1, 2);

        // 約分しておく
        $sim_frac = $this->simplify_fraction($a_numerator, $a_denominator);
        $a_numerator = $sim_frac['numerator'];
        $a_denominator = $sim_frac['denominator'];

        $a = $a_numerator / $a_denominator;
        $a_str = $this->fracnum_to_str($a_numerator, $a_denominator, "", 1);
        $ax_str = $this->fracnum_to_str($a_numerator, $a_denominator, "x", 1);
        $b_str = $b > 0 ? ("+" . $b) : $b;
        $zougen_str = $a > 0 ? "増える" : "減る";

        /***** グラフ描画用パラメータ *****/
        $size = 400;    //viewportの大きさ
        $margin = 0;   // 余白の大きさ
        // $x_range = max(12, max(abs($a_numerator), $a_denominator)); //実際のx座標の範囲（-6<x<6 なら12）。a によって変える。
        // $y_range = $a * $x_range + $b; //実際のy座標の範囲（-6<y<6 なら12）
        $x_range = 14; //実際のx座標の範囲（-6<x<6 なら12）。a によって変える。
        $y_range = 14; //実際のy座標の範囲（-6<y<6 なら12）
        $x_unit = ($size - 2 * $margin) / $x_range;    // SVGでの x 1つ分の大きさ
        $y_unit = ($size - 2 * $margin) / $y_range;    // SVGでの y 1つ分の大きさ
        $x_delimiter_size = 5;  // 目盛りの値を表示する単位
        $y_delimiter_size = 5;

        $x_min = - $x_range / 2;
        $x_max = $x_range / 2;
        $y_min = - $y_range / 2;
        $y_max = $y_range / 2;

        $plot_par_q = $plot_par_e = [
            'vb_width' => $size,
            'vb_height' => $size,
            'vb_xfrom' => $x_min * $x_unit,
            'vb_yfrom' => $y_min * $y_unit,
        ];

        // 座標を計算して配列に格納
        $points_p = $points_n = []; //座標を格納する配列（p:x>0、n:x<0）
        $dx = 0.1;
        for ($x = $x_min; $x <= $x_max; $x += $dx) {
            $y = $a * $x + $b;

            // 数学座標をSVG座標に変換する
            $svgX = $x * $x_unit;
            $svgY = -$y * $y_unit;   // y はSVGでは下方向が正

            $points[] = "$svgX,$svgY";
        }
        $path = implode(' ', $points);

        // 座標軸を作成
        $plot_axis_main = "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"9\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <marker id=\"arrow2\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"4\" markerHeight=\"4\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"red\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . $x_min * $x_unit . "\" y1=\"0\" x2 =\"" . $x_max * $x_unit . "\" y2=\"0\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . $y_min * $y_unit . "\" x2=\"0\" y2=\"" . $y_max * $y_unit . "\" stroke=\"black\" stroke-width=\"3\" marker-start=\"url(#arrow)\"/>
        ";

        // 座標軸（補助線）と区切りの目盛りを作成
        $plot_axis_sub = $plot_axis_delimiter = "";
        for ($x = $x_min; $x <= $x_max; $x++) {
            $plot_axis_sub .= "<line x1=\"" . $x * $x_unit . "\" y1=\"" . $y_min * $y_unit . "\" x2=\"" . $x * $x_unit . "\" y2=\"" . $y_max * $y_unit . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            if (($x != 0) && ($x % $x_delimiter_size == 0)) {
                $plot_axis_delimiter .= "
                    <line x1=\"" . $x * $x_unit . "\" y1=\"" . -0.2 * $y_unit . "\" x2=\"" . $x * $x_unit . "\" y2=\"" . 0.2 * $y_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
                    <text x=\"" . $x * $x_unit . "\" y=\"" . -0.4 * $y_unit . "\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"20\" fill=\"black\" >
                        {$x}
                    </text>
                ";
            }
        }
        for ($y = $y_min; $y <= $y_max; $y++) {
            $plot_axis_sub .= "<line x1=\"" . $x_min * $x_unit . "\" y1=\"" . $y * $y_unit . "\" x2 =\"" . $x_max * $x_unit . "\" y2=\"" . $y * $y_unit . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            if (($y != 0) && ($y % $x_delimiter_size == 0)) {
                $plot_axis_delimiter .= "
                    <line x1=\"" . -0.2 * $x_unit . "\" y1=\"" . $y * $y_unit . "\" x2=\"" . 0.2 * $x_unit . "\" y2=\"" . $y * $y_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
                    <text x=\"" . -0.6 * $x_unit . "\" y=\"" . $y * $y_unit . "\" text-anchor=\"middle\" dominant-baseline=\"middle\" font-weight=\"bold\" font-size=\"20\" fill=\"black\" >
                        " . -$y . "
                    </text>
                ";
            }
        }

        // 問題用のグラフ作成
        $plot_con_q = $plot_axis_main . $plot_axis_sub . $plot_axis_delimiter . "
            <!-- 関数 -->
            <polyline points=\"{$path}\" fill=\"none\" stroke=\"blue\" stroke-width=\"2\"/>
        ";

        // 解説用のグラフ作成
        if ($a_denominator == 1) {
            $sample_x = 1;
        } else {
            $sample_x = $a_denominator;
        }
        $sample_y = $a * $sample_x + $b;
        $plot_con_e = $plot_con_q . "
            <!-- 解説用の座標 -->
            <circle cx=\"" . $sample_x * $x_unit . "\" cy=\"" . -$sample_y * $y_unit . "\" r=\"5\" fill=\"red\" />
            <text x=\"" . $sample_x * $x_unit + 5 . "\" y=\"" . -$sample_y * $y_unit . "\" font-weight=\"bold\" font-size=\"22\" fill=\"red\" >
                ({$sample_x},{$sample_y})
            </text>
            <!-- 切片 -->
            <line x1=\"" . -0.2 * $x_unit . "\" y1=\"" . -$b * $y_unit . "\" x2=\"" . 0.2 * $x_unit . "\" y2=\"" . -$b * $y_unit . "\" stroke=\"red\" stroke-width=\"4\"/>
            <text x=\"" . -0.6 * $x_unit . "\" y=\"" . -$b * $y_unit . "\" text-anchor=\"middle\" dominant-baseline=\"middle\" font-weight=\"bold\" font-size=\"24\" fill=\"red\" >
                " . $b . "
            </text>
            <!-- 増分 -->
            <line x1=\"0\" y1=\"" . -$b * $y_unit . "\" x2=\"" . $a_denominator * $x_unit*0.95 . "\" y2=\"" . -$b * $y_unit . "\" 
                stroke=\"red\" stroke-width=\"3\" marker-end=\"url(#arrow2)\" />
            <line x1=\"" . $a_denominator*$y_unit . "\" y1=\"" . -$b*$y_unit . "\" x2=\"" . $a_denominator*$y_unit . 
                "\" y2=" . (-$a_numerator * $y_unit*0.9 -$b*$y_unit) . " stroke=\"red\" stroke-width=\"3\" marker-end=\"url(#arrow2)\" />
        ";

        $e_add_part = ($a > 0 && $a_denominator != 1) ? "" : " = {$a_str}";
        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 8,
                'q' => "次のグラフを関数の式で表しなさい。",
                'a_type' => 2,
                'a' => "y = {$ax_str} {$b_str}",
                'e_type' => 8,
                'e' => "<div class=\"pl-5 text-left\">
                            <ul class='list-disc'>
                                <li>直線なので、一次関数の式（\(y=ax+b\)）で表せる。</li>
                                <li><span class=\"text-red-500\">\((0,\,{$b})\)</span> を通るので、切片は \(b={$b}\) 。</li>
                                <li><span class=\"text-red-500\">\(x\) が \({$a_denominator}\) 増えると \(y\) は \(" . abs($a_numerator) . "\) {$zougen_str}ので、</span>
                                    傾きは \(\displaystyle a = \\frac{\,{$a_numerator}\,}{\,{$a_denominator}\,} {$e_add_part}\)。
                                </li>
                            </ul>
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question','plot_par_q','plot_con_q','plot_par_e','plot_con_e');
    }

    // 一次関数（変域）
    public function domain_linear_function() {
        // |a| = 1/2, 1, 2, 3 のいずれか
        $a_numerators = [1, 2, 4, 6];
        $a_idx = rand(0, 3);
        $a_numerator = (-1)**rand(1, 2) * $a_numerators[$a_idx];
        $a_denominator = 2;
        $b = (-1)**rand(1, 2) * rand(1, 3);

        // 約分しておく
        $sim_frac = $this->simplify_fraction($a_numerator, $a_denominator);
        $a_numerator = $sim_frac['numerator'];
        $a_denominator = $sim_frac['denominator'];

        $a = $a_numerator / $a_denominator;
        $a_str = $this->fracnum_to_str($a_numerator, $a_denominator, "", 1);
        $ax_str = $this->fracnum_to_str($a_numerator, $a_denominator, "x", 1);
        $b_str = $b > 0 ? ("+" . $b) : $b;

        // 変域
        $x1 = -rand(1, 4);
        $x2 = rand(1, 4);
        // a=1/2 のときは、解説の表記を簡単にする（yを整数値にする）ためにx1,x2を偶数にする。
        if (abs($a) < 1) {
            $x1 *= 2;
            $x2 *= 2;
        }
        $y1 = $a * $x1 + $b;
        $y2 = $a * $x2 + $b;

        // グラフ描画用
        $size = 300;    //viewportの大きさ
        $val_size = max([abs($x1), abs($x2), abs($y1), abs($y2)]) * 4; //実際の座標の大きさ
        $scale = $size / $val_size; //縮尺
        $py = $a * $a_denominator + $b;    // プロットする点Pでの y の値

        // プロット用パラメータ
        $w_full = $size;
        $w_half = $size / 2;
        $from_x = $x1 * $scale;
        $to_x = $x2 * $scale;
        $from_y = ($a * $x1 + $b) * $scale;
        $to_y = ($a * $x2 + $b) * $scale;

        $plot_par_e = [
            'w_full' => $size,
            'w_half' => $size / 2,
        ];

        $plot_con_e = "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <marker id=\"arrow2\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"4\" markerHeight=\"4\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"blue\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . -$w_half . "\" y1=\"0\" x2 =\"" . $w_half*0.95 . "\" y2=\"0\" stroke=\"black\" stroke-width=\"1\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . -$w_half*0.95 . "\" x2=\"0\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"1\" marker-start=\"url(#arrow)\"/>
            <!-- 関数 -->
            <line x1=\"" . $from_x . "\" y1=" . -$from_y . " x2=\"" . $to_x . "\" y2=" . -$to_y . " stroke=\"red\" stroke-width=\"2\" />
            <!-- 変域 -->
            <line x1=\"" . $from_x . "\" y1=\"0\" x2=\"" . $to_x . "\" y2=\"0\" stroke=\"blue\" stroke-width=\"2\" />
            <circle cx=\"" . ( $x1 * $scale ) . "\" cy=\"0\" r=\"4\" fill=\"blue\" stroke=\"blue\" stroke-width=\"1\" />
            <circle cx=\"" . ( $x2 * $scale ) . "\" cy=\"0\" r=\"4\" fill=\"none\" stroke=\"blue\" stroke-width=\"1\" />
            <line x1=\"0\" y1=\"" . -$from_y . "\" x2=\"0\" y2=\"" . -$to_y . "\" stroke=\"green\" stroke-width=\"2\" />
            <circle cx=\"0\" cy=\"" . ( -$y1 * $scale ) . "\" r=\"4\" fill=\"green\" stroke=\"green\" stroke-width=\"1\" />
            <circle cx=\"0\" cy=\"" . ( -$y2 * $scale ) . "\" r=\"4\" fill=\"none\" stroke=\"green\" stroke-width=\"1\" />
            <!-- 端点 -->
            <circle cx=\"" . ( $x1 * $scale ) . "\" cy=\"" . ( -$y1 * $scale) . "\" r=\"5\" fill=\"red\" />
            <text x=\"" . ($x1 + 1) * $scale . "\" y=\"" . -$y1 * $scale . "\" font-weight=\"bold\" font-size=\"22\" fill=\"red\" >
                ({$x1},{$y1})
            </text>
            <circle cx=\"" . ( $x2 * $scale ) . "\" cy=\"" . ( -$y2 * $scale) . "\" r=\"5\" fill=\"none\" stroke=\"red\" stroke-width=\"2\" />
            <text x=\"" . ($x2 + 1) * $scale . "\" y=\"" . -$y2 * $scale . "\" font-weight=\"bold\" font-size=\"22\" fill=\"red\" >
                ({$x2},{$y2})
            </text>
            <!-- 軸から端点の補助線 -->
            <line x1=\"" . $from_x . "\" y1=\"" . -$from_y . "\" x2=\"0\" y2=\"" . -$from_y . "\" stroke=\"green\" stroke-width=\"1\" stroke-dasharray=\"2\" />
            <line x1=\"" . $to_x . "\" y1=\"" . -$to_y . "\" x2=\"0\" y2=\"" . -$to_y . "\" stroke=\"green\" stroke-width=\"1\" stroke-dasharray=\"2\" />
            <line x1=\"" . $from_x . "\" y1=\"" . -$from_y . "\" x2=\"" . $from_x . "\" y2=\"0\" stroke=\"blue\" stroke-width=\"1\" stroke-dasharray=\"2\" />
            <line x1=\"" . $to_x . "\" y1=\"" . -$to_y . "\" x2=\"" . $to_x . "\" y2=\"0\" stroke=\"blue\" stroke-width=\"1\" stroke-dasharray=\"2\" />
        ";

        $exp_x2y_str_common = "<p>変域の両端（\(x={$x1},\,x={$x2}\)）での \(y\) の値をそれぞれ求める。\(\displaystyle y = {$ax_str} {$b_str}\) より、</p>
                    <div class=\"pl-5 text-center\">
                        <p>\(x = {$x1}\) のとき、\(\displaystyle y = {$a_str} \\times ({$x1}) {$b_str} = " . $a*$x1 . " {$b_str} = {$y1}.\)</p>
                        <p>\(x = {$x2}\) のとき、\(\displaystyle y = {$a_str} \\times {$x2} {$b_str} = " . $a*$x2 . " {$b_str} = {$y2}.\)</p>
                    </div>";

        if ($a > 0) {
            $a_x2y_str = "{$y1}\leqq y <{$y2}";
            $exp_x2y_str = "{$exp_x2y_str_common}
                        <p>よって、\(({$x1},\,{$y1}),\,({$x2},\,{$y2})\) の二点間が変域になるので、\(y\) の変域は <span class=\"text-green-600\">\({$y1}\leqq y <{$y2}\)</span>.</p>
                        <p>(※)<span class=\"text-blue-600\">\({$x1}\leqq x <{$x2}\)</span> より \(x={$x2}\) の点は含まないため、対応する \(y={$y2}\) も変域に含めてはならない。</p>
                        <p>つまり、\(y\leqq {$y2}\) としてはならない。下のグラフのイメージをしっかり描けるようにしておくこと。</p>";
            $q_y2x_str = $a_x2y_str;
            $exp_y2x_str = "<p>変域の両端（\(y={$y1},\,y={$y2}\)）での \(x\) の値をそれぞれ求める。\(\displaystyle y = {$ax_str} {$b_str}\) より、</p>
                        <div class=\"pl-5 text-center\">
                            <p>\(y = {$y1}\) のとき、\(\displaystyle {$y1} = {$ax_str} {$b_str}\)。これを解いて、\(x = {$x1}\).</p>
                            <p>\(y = {$y2}\) のとき、\(\displaystyle {$y2} = {$ax_str} {$b_str}\)。これを解いて、\(x = {$x2}\).</p>
                        </div>
                        <p>よって、\(({$x1},\,{$y1}),\,({$x2},\,{$y2})\) の二点間が変域になるので、\(x\) の変域は <span class=\"text-blue-600\">\({$x1}\leqq x <{$x2}\)</span>.</p>
                        <p>(※)<span class=\"text-green-600\">\({$q_y2x_str}\)</span> より \(y={$y2}\) の点は含まないため、対応する \(x={$x2}\) も変域に含めてはならない。</p>
                        <p>つまり、\({$x2}\leqq x\) としてはならない。下のグラフのイメージをしっかり描けるようにしておくこと。</p>";
        } else {
            $a_x2y_str = "{$y2}< y \leqq{$y1}";
            $exp_x2y_str = "{$exp_x2y_str_common}
                        <p>よって、\(({$x1},\,{$y1}),\,({$x2},\,{$y2})\) の二点間が変域になるので、\(y\) の変域は <span class=\"text-green-600\">\({$y2}< y \leqq{$y1}\)</span>.・・・(※)</p>
                        <p>傾きが負の場合は \(x\) と \(y\) の大小関係が逆転するので注意すること。\(y={$y1}\) は最大値であり、最小値ではない。</p> 
                        <p>(※)<span class=\"text-blue-600\">\({$x1}\leqq x <{$x2}\)</span> より \(x={$x2}\) の点は含まないため、対応する \(y={$y2}\) も変域に含めてはならない。</p>
                        <p>つまり、\({$y2}\leqq y\) としてはならない。下のグラフのイメージをしっかり描けるようにしておくこと。</p>";
            $q_y2x_str = $a_x2y_str;
            $exp_y2x_str = "<p>変域の両端（\(y={$y2},\,y={$y1}\)）での \(x\) の値をそれぞれ求める。\(\displaystyle y = {$ax_str} {$b_str}\) より、</p>
                        <div class=\"pl-5 text-center\">
                            <p>\(y = {$y2}\) のとき、\(\displaystyle {$y2} = {$ax_str} {$b_str}\)。これを解いて、\(x = {$x2}\).</p>
                            <p>\(y = {$y1}\) のとき、\(\displaystyle {$y1} = {$ax_str} {$b_str}\)。これを解いて、\(x = {$x1}\).</p>
                        </div>
                        <p>よって、\(({$x2},\,{$y2}),\,({$x1},\,{$y1})\) の二点間が変域になるので、\(x\) の変域は <span class=\"text-blue-600\">\({$x1}\leqq x <{$x2}\)</span>.・・・(※)</p>
                        <p>傾きが負の場合は \(x\) と \(y\) の大小関係が逆転するので注意すること。\(x={$x1}\) は最小値であり、最大値ではない。</p> 
                        <p>(※)<span class=\"text-green-600\">\({$q_y2x_str}\)</span> より \(y={$y2}\) の点は含まないため、対応する \(x={$x2}\) も変域に含めてはならない。</p>
                        <p>つまり、\({$x2}\leqq x\) としてはならない。下のグラフのイメージをしっかり描けるようにしておくこと。</p>";
        }

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の関数について、\(y\) の変域を求めなさい。</p>
                         $$ y = {$ax_str} {$b_str} $$
                         $$ ({$x1}\leqq x <{$x2})$$",
                'a_type' => 2,
                'a' => $a_x2y_str,
                'e_type' => 6,
                'e' => "{$exp_x2y_str}",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の関数について、\(x\) の変域を求めなさい。</p>
                         $$ y = {$ax_str} {$b_str} $$
                         $$ ({$q_y2x_str})$$",
                'a_type' => 2,
                'a' => "{$x1}\leqq x <{$x2}",
                'e_type' => 6,
                'e' => "{$exp_y2x_str}",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "一次関数（変域）";
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    }

    // ２点を通る直線
    public function linear_function3() {
        $unitname = "２点を通る直線";
        $result = $this->get_linear_function3();
        $question = $result['question'];
        $plot_par_e = $result['plot_par_e'];
        $plot_con_e = $result['plot_con_e'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    }
    public function get_linear_function3() {
        /***** 関数生成 ******/
        // y=ax+b
        $a = (-1)**rand(1,2) * rand(1,4);
        $b = (-1)**rand(1,2) * rand(1,4);
        // 点P、Qの座標を決める。
        $p_x = (-1)**rand(1,2) * rand(1,4);
        $p_y = $a * $p_x + $b;
        $q_x = (-1)**rand(1,2) * rand(1,4);
        while ($p_x == $q_x) {
            $q_x= (-1)**rand(1,2) * rand(1,4);
        }
        $q_y = $a * $q_x + $b;

        // 文字列変数
        $str_px = $this->add_braket($p_x);
        $str_subx = "{$q_x} - " . $this->add_braket($p_x);
        $str_suby = "{$q_y} - " . $this->add_braket($p_y);
        $subx = $q_x - $p_x;
        $suby = $q_y - $p_y;
        $str_equation = $b < 0 ? "y={$this->sign($a)}x {$b}" : "y={$this->sign($a)}x + {$b}";

        /***** グラフ描画用パラメータ *****/
        $x_min = $y_min = min(-6, min($p_x, $q_x, $p_y, $q_y) - 2);
        $x_max = $y_max = max(6, max($p_x, $q_x, $p_y, $q_y) + 2);

        $size = 400;    //viewportの大きさ
        $margin = 0;   // 余白の大きさ
        $x_range = ($x_max - $x_min); //実際のx座標の範囲（-6<x<6 なら12）。a によって変える。
        $y_range = ($y_max - $y_min); //実際のy座標の範囲（-6<y<6 なら12）
        $x_unit = ($size - 2 * $margin) / $x_range;    // SVGでの x 1つ分の大きさ
        $y_unit = ($size - 2 * $margin) / $y_range;    // SVGでの y 1つ分の大きさ
        $x_delimiter_size = (($x_min % 5 == 0) || ($x_max % 5 == 0)) ? 6 : 5;  // 目盛りの値を表示する単位
        $y_delimiter_size = (($y_min % 5 == 0) || ($y_max % 5 == 0)) ? 6 : 5;  // 目盛りの値を表示する単位

        $plot_par_e = [
            'vb_width' => $size,
            'vb_height' => $size,
            'vb_xfrom' => $x_min * $x_unit,
            'vb_yfrom' => -$y_max * $y_unit,
        ];

        // 座標を計算して配列に格納
        $points_p = $points_n = []; //座標を格納する配列（p:x>0、n:x<0）
        $dx = 0.1;
        for ($x = $x_min; $x <= $x_max; $x += $dx) {
            $y = $a * $x + $b;

            // 数学座標をSVG座標に変換する
            $svgX = $x * $x_unit;
            $svgY = -$y * $y_unit;   // y はSVGでは下方向が正

            $points[] = "$svgX,$svgY";
        }
        $path = implode(' ', $points);

        // 座標軸を作成
        $plot_axis_main = "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"9\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <marker id=\"arrow2\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"4\" markerHeight=\"4\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"red\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . $x_min * $x_unit . "\" y1=\"0\" x2 =\"" . $x_max * $x_unit . "\" y2=\"0\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . -$y_min * $y_unit . "\" x2=\"0\" y2=\"" . -$y_max * $y_unit . "\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
        ";

        // 座標軸（補助線）と区切りの目盛りを作成
        $plot_axis_sub = $plot_axis_delimiter = "";
        for ($x = $x_min; $x <= $x_max; $x++) {
            $plot_axis_sub .= "<line x1=\"" . $x * $x_unit . "\" y1=\"" . -$y_max * $y_unit . "\" x2=\"" . $x * $x_unit . "\" y2=\"" . -$y_min * $y_unit . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            if (($x != 0) && ($x % $x_delimiter_size == 0)) {
                $plot_axis_delimiter .= "
                    <line x1=\"" . $x * $x_unit . "\" y1=\"" . -0.2 * $y_unit . "\" x2=\"" . $x * $x_unit . "\" y2=\"" . 0.2 * $y_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
                    <text x=\"" . $x * $x_unit . "\" y=\"" . -0.4 * $y_unit . "\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"20\" fill=\"black\" >
                        {$x}
                    </text>
                ";
            }
        }
        for ($y = -$y_max; $y <= -$y_min; $y++) {
            $plot_axis_sub .= "<line x1=\"" . $x_min * $x_unit . "\" y1=\"" . $y * $y_unit . "\" x2 =\"" . $x_max * $x_unit . "\" y2=\"" . $y * $y_unit . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            if (($y != 0) && ($y % $x_delimiter_size == 0)) {
                $plot_axis_delimiter .= "
                    <line x1=\"" . -0.2 * $x_unit . "\" y1=\"" . $y * $y_unit . "\" x2=\"" . 0.2 * $x_unit . "\" y2=\"" . $y * $y_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
                    <text x=\"" . -0.6 * $x_unit . "\" y=\"" . $y * $y_unit . "\" text-anchor=\"middle\" dominant-baseline=\"middle\" font-weight=\"bold\" font-size=\"20\" fill=\"black\" >
                        " . -$y . "
                    </text>
                ";
            }
        }

        // 解説用のグラフ作成
        $plot_con_e = $plot_axis_main . $plot_axis_sub . $plot_axis_delimiter . "
            <!-- 関数 -->
            <polyline points=\"{$path}\" fill=\"none\" stroke=\"blue\" stroke-width=\"2\"/>
            <!-- 解説用の座標 -->
            <circle cx=\"" . $p_x * $x_unit . "\" cy=\"" . -$p_y * $y_unit . "\" r=\"5\" fill=\"red\" />
            <text x=\"" . $p_x * $x_unit + 5 . "\" y=\"" . -$p_y * $y_unit . "\" font-weight=\"bold\" font-size=\"22\" fill=\"red\" >
                P({$p_x},{$p_y})
            </text>
            <circle cx=\"" . $q_x * $x_unit . "\" cy=\"" . -$q_y * $y_unit . "\" r=\"5\" fill=\"red\" />
            <text x=\"" . $q_x * $x_unit + 5 . "\" y=\"" . -$q_y * $y_unit . "\" font-weight=\"bold\" font-size=\"22\" fill=\"red\" >
                Q({$q_x},{$q_y})
            </text>
            <!-- 増分 -->
            <line x1=\"" . $p_x * $x_unit . "\" y1=\"" . -$p_y * $y_unit . "\" x2=\"" . $q_x * $x_unit*0.95 . "\" y2=\"" . -$p_y * $y_unit . "\" 
                stroke=\"red\" stroke-width=\"3\" marker-end=\"url(#arrow2)\" />
            <line x1=\"" . $q_x*$x_unit . "\" y1=\"" . -$p_y*$y_unit . "\" x2=\"" . $q_x*$x_unit . 
                "\" y2=" . -$q_y*$y_unit . " stroke=\"red\" stroke-width=\"3\" marker-end=\"url(#arrow2)\" />
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p class=\"mt-4\">\(\mathrm{P({$p_x},{$p_y}),Q({$q_x},{$q_y})}\) を通る直線の式を求めなさい。</p>",
                'a_type' => 2,
                'a' => "{$str_equation}",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>求める直線の式を \(y=ax+b\) とおく。\(\mathrm{P,\,Q}\) の座標より、</p>
                            <p class=\"leading-[4]\">
                                \(\displaystyle
                                    a=\\frac{\,y\,座標の変化量\,}{\,x\,座標の変化量\,}
                                        = \\frac{\,{$str_suby}\,}{\,{$str_subx}\,} 
                                        = \\frac{\,{$suby}\,}{\,{$subx}\,} = {$a}.
                                \)
                            </p>
                            <p>よって、\(y={$this->sign($a)}x+b\) と表せる。ここに \(\mathrm{P}\) の座標を代入すると、\({$p_y}={$a}\\times{$str_px}+b.\)</p>
                            <p>これを \(b\) について解くと、\(b={$b}\)。よって、直線の式は、<span class=\"text-blue-700\">\({$str_equation}\)</span> である。</p>
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question','plot_par_e','plot_con_e');
    }

    // 一次関数（表）
    public function table_linear_function() {
        // 変数
        $a = (-1)**rand(1, 2) * rand(1, 4);
        $b = (-1)**rand(1, 2) * rand(1, 4);
        $diff = rand(1, 4); // xの値の差
        $x1 = (-1)**rand(1, 2) * rand(1, 5);

        $x2 = $x1 + $diff;
        $x3 = $x2 + $diff;
        $x4 = $x3 + $diff;
        $y1 = $a * $x1 + $b;
        $y2 = $a * $x2 + $b;
        $y3 = $a * $x3 + $b;
        $y4 = $a * $x4 + $b;

        $a_str = $this->num_to_str($a, 1, 1);
        $b_str = $this->add_plus($b);

        $xy_table = "<table class=\"border-collapse border border-gray-400 m-auto table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 w-20\">\(x\)</td>
                            <td class=\"border border-gray-400 w-20\">\({$x1}\)</td>
                            <td class=\"border border-gray-400 w-20\">\({$x2}\)</td>
                            <td class=\"border border-gray-400 w-20\">\({$x3}\)</td>
                            <td class=\"border border-gray-400 w-20\">\({$x4}\)</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 w-20\">\(y\)</td>
                            <td class=\"border border-gray-400 w-20\">\({$y1}\)</td>
                            <td class=\"border border-gray-400 w-20\"></td>
                            <td class=\"border border-gray-400 w-20\">（　　）</td>
                            <td class=\"border border-gray-400 w-20\">\({$y4}\)</td>
                        </tr>
                    </table>
                    ";

        if($y1 == 0) {
            $exp_part = "これより、\(y_3 = {$y3}\)</p>";
        } else {
            $exp_part = "この方程式を解くには、まず両辺を " . $x3 - $x1 . " 倍して、</p>
                        \[
                            \\begin{aligned}
                                \\frac{ y_3 " . $this->add_plus_vanish_zero(-$y1) . "}{\," . $x3 - $x1 . "\,} \\times " . $x3 - $x1 . " &= $a \\times " . $x3 - $x1 . " \\\\
                                y_3 " . $this->add_plus_vanish_zero(-$y1) . " &= " . $a * ($x3 - $x1) . " \\\\
                                y_3 &= " . $a * ($x3 - $x1) . $this->add_plus_vanish_zero($y1) . " \\\\
                                \\therefore y_3 &= {$y3}
                            \\end{aligned}
                        \]";
        }

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>\(y\) は \(x\) の一次関数である。表中の（　　）に入る数を答えなさい。</p>
                        {$xy_table}",
                'a_type' => 2,
                'a' => "{$y3}",
                'e_type' => 3,
                'e' => "<p>\(y\) が \(x\) の一次関数ということは、変化の割合（\(y\) の変化量 / \(x\) の変化量）は一定である。</p>
                        <p>表から、\(x = {$x1}\) では \(y = {$y1}\)、\(x = {$x4}\) では \(y = {$y4}\) だとわかるので、変化の割合 \(a\) は、</p>
                        $$ a = \\frac{ y_4 - y_1 }{\,x_4 - x_1 } = \\frac{ {$y4} - " . $this->add_braket($y1) . "}{\,{$x4} - " . $this->add_braket($x1) . "\,} 
                            = \\frac{" . $y4 - $y1 . "}{\," . $x4 - $x1 . "\,} = {$a}.$$
                        <p>よって、\(a = {$a}\)。ここから解法が３つに分かれる。</p>
                        <p>【解法１】</p>{$xy_table}
                        <p>変化の割合は一定なので、他のペアで考えても同じ値になる。表一列目（\(x={$x1}\)）と</p>
                        <p>三列目（\(x={$x3}\)）の値で同様に考えよう。\(x={$x3}\) のときの \(y\) の値を \(y_3\) とすれば、</p>
                        $$ a = \\frac{ y_3 - y_1 }{\,x_3 - x_1 } = \\frac{ y_3 - " . $this->add_braket($y1) . "}{\,{$x3} - " . $this->add_braket($x1) . "\,} 
                            = \\frac{ y_3 " . $this->add_plus_vanish_zero(-$y1) . "}{\," . $x3 - $x1 . "\,}$$
                        <p>しつこいが、変化の割合は一定なので、この値は先ほど求めた \(a = {$a}\) に一致するはずである。</p>
                        <p>よって、\(\displaystyle  \\frac{ y_3 " . $this->add_plus_vanish_zero(-$y1) . "}{\," . $x3 - $x1 . "\,} = $a\) が成り立つ。
                        {$exp_part}
                        <p>【解法２】</p>{$xy_table}
                        <p>\(a = {$a}\) がわかったので、一次関数は \(y = {$a_str}x + b\) と表せる。これに、表一列目の</p>
                        <p>\(x,\,y\) を代入すれば、\({$y1} = {$a} \\times " . $this->add_braket($x1) . " + b\)。これを \(b\) について解けば、\(b = {$b}\) が求まる。</p>
                        <p>よって、\(y = {$a_str}x {$b_str}\) と表せる。これに、表三列目の \(x={$x3}\) を代入すれば、\(y_3 = {$y3}\) が求まる。</p>
                        <p>【解法３】</p>
                        <p class=\"underline\">変化の割合とは、\(x\) が \(1\) 増えたときに \(y\) がどれだけ変化するかを表した量である。</p>
                        <p>\(a = {$a}\) なので、\(x\) が \(1\) 増えたときに \(y\) は \({$a}\) 変化することがわかる。</p>
                        <p>表の一列目と三列目を比べると、\(x\) は \(". $x3 - $x1 . "\) 増えているので、\(y\) は \(" . $x3 - $x1 . "a = " . ($x3 - $x1) * $a . "\) 変化する。</p>
                        <p>よって、\(y_3 = y_1 " . $this->add_plus(($x3 - $x1) * $a) . " 
                            = {$y1} " . $this->add_plus(($x3 - $x1) * $a) . " = {$y3}\).</p>
                        ",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "一次関数（表）";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 交点の座標
    public function plot_linear_function2() {
        $unitname = "交点の座標";
        $result = $this->get_plot_linear_function2();
        $question = $result['question'];
        $plot_par_e = $result['plot_par_e'];
        $plot_con_e = $result['plot_con_e'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    }
    public function get_plot_linear_function2() {
        /***** 関数生成 ******/
        // f1=ax+b, f2=cx+d, 交点の座標を(p_x, p_y)とする。
        $a = (-1)**rand(1,2) * rand(1,4);
        $b = (-1)**rand(1,2) * rand(1,4);
        $c = (-1)**rand(1,2) * rand(1,4);
        
        // a = c になっていたら c を変更
        while ($a == $c) {
            $c = (-1)**rand(1,2) * rand(1,4);
        }

        // 先に交点のx座標を決める。
        $p_x = (-1)**rand(1,2) * rand(1,4);
        $p_y = $a * $p_x + $b;

        // y2の切片dが決まる。
        $d = ($a - $c) * $p_x + $b;

        $f1_str = "y = " . $this->fracnum_to_str($a, 1, "x", 1) . $this->add_plus($b);
        $f2_str = "y = " . $this->fracnum_to_str($c, 1, "x", 1) . $this->add_plus($d);

        /***** グラフ描画用パラメータ *****/
        $x_min = $y_min = min(min(-2, $p_x - 6), $p_y - 6);
        $x_max = $y_max = max(max(2, $p_x + 6), $p_y + 6);

        $size = 400;    //viewportの大きさ
        $margin = 0;   // 余白の大きさ
        $x_range = ($x_max - $x_min); //実際のx座標の範囲（-6<x<6 なら12）。a によって変える。
        $y_range = ($y_max - $y_min); //実際のy座標の範囲（-6<y<6 なら12）
        $x_unit = ($size - 2 * $margin) / $x_range;    // SVGでの x 1つ分の大きさ
        $y_unit = ($size - 2 * $margin) / $y_range;    // SVGでの y 1つ分の大きさ
        $x_delimiter_size = (($x_min % 5 == 0) || ($x_max % 5 == 0)) ? 6 : 5;  // 目盛りの値を表示する単位
        $y_delimiter_size = (($y_min % 5 == 0) || ($y_max % 5 == 0)) ? 6 : 5;  // 目盛りの値を表示する単位

        $plot_par_e = [
            'vb_width' => $size,
            'vb_height' => $size,
            'vb_xfrom' => $x_min * $x_unit,
            'vb_yfrom' => -$y_max * $y_unit,
        ];

        // 座標を計算して配列に格納
        $points_p = $points_n = []; //座標を格納する配列（p:x>0、n:x<0）
        $dx = 0.1;
        for ($x = $x_min; $x <= $x_max; $x += $dx) {
            $f1 = $a * $x + $b;
            $f2 = $c * $x + $d;

            // 数学座標をSVG座標に変換する
            $svgX = $x * $x_unit;
            $svgY1 = -$f1 * $y_unit;   // y はSVGでは下方向が正
            $svgY2 = -$f2 * $y_unit;   // y はSVGでは下方向が正

            $points1[] = "$svgX,$svgY1";
            $points2[] = "$svgX,$svgY2";
        }
        $path1 = implode(' ', $points1);
        $path2 = implode(' ', $points2);

        // 座標軸を作成
        $plot_axis_main = "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"9\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <marker id=\"arrow2\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"4\" markerHeight=\"4\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"red\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . $x_min * $x_unit . "\" y1=\"0\" x2 =\"" . $x_max * $x_unit . "\" y2=\"0\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . -$y_min * $y_unit . "\" x2=\"0\" y2=\"" . -$y_max * $y_unit . "\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
        ";

        // 座標軸（補助線）と区切りの目盛りを作成
        $plot_axis_sub = $plot_axis_delimiter = "";
        for ($x = $x_min; $x <= $x_max; $x++) {
            $plot_axis_sub .= "<line x1=\"" . $x * $x_unit . "\" y1=\"" . -$y_max * $y_unit . "\" x2=\"" . $x * $x_unit . "\" y2=\"" . -$y_min * $y_unit . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            if (($x != 0) && ($x % $x_delimiter_size == 0)) {
                $plot_axis_delimiter .= "
                    <line x1=\"" . $x * $x_unit . "\" y1=\"" . -0.2 * $y_unit . "\" x2=\"" . $x * $x_unit . "\" y2=\"" . 0.2 * $y_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
                    <text x=\"" . $x * $x_unit . "\" y=\"" . -0.4 * $y_unit . "\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"20\" fill=\"black\" >
                        {$x}
                    </text>
                ";
            }
        }
        for ($y = -$y_max; $y <= -$y_min; $y++) {
            $plot_axis_sub .= "<line x1=\"" . $x_min * $x_unit . "\" y1=\"" . $y * $y_unit . "\" x2 =\"" . $x_max * $x_unit . "\" y2=\"" . $y * $y_unit . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            if (($y != 0) && ($y % $x_delimiter_size == 0)) {
                $plot_axis_delimiter .= "
                    <line x1=\"" . -0.2 * $x_unit . "\" y1=\"" . $y * $y_unit . "\" x2=\"" . 0.2 * $x_unit . "\" y2=\"" . $y * $y_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
                    <text x=\"" . -0.6 * $x_unit . "\" y=\"" . $y * $y_unit . "\" text-anchor=\"middle\" dominant-baseline=\"middle\" font-weight=\"bold\" font-size=\"20\" fill=\"black\" >
                        " . -$y . "
                    </text>
                ";
            }
        }

        // 解説用のグラフ作成
        $plot_con_e = $plot_axis_main . $plot_axis_sub . $plot_axis_delimiter . "
            <!-- 関数 -->
            <polyline points=\"{$path1}\" fill=\"none\" stroke=\"blue\" stroke-width=\"2\"/>
            <polyline points=\"{$path2}\" fill=\"none\" stroke=\"green\" stroke-width=\"2\"/>
            <!-- 解説用の座標 -->
            <circle cx=\"" . $p_x * $x_unit . "\" cy=\"" . -$p_y * $y_unit . "\" r=\"5\" fill=\"red\" />
            <text x=\"" . $p_x * $x_unit + 5 . "\" y=\"" . -$p_y * $y_unit . "\" font-weight=\"bold\" font-size=\"22\" fill=\"red\" >
                P({$p_x},{$p_y})
            </text>
        ";


        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "
                    <p>次の２つの関数について、交点の座標を求めなさい。</p>
                    $$ {$f1_str},\,\,{$f2_str} $$
                ",
                'a_type' => 2,
                'a' => "({$p_x},\,{$p_y})",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>２つの関数の交点では \( (x,y) \) がともに一致するので、連立方程式の解を求めればよい。</p>
                            <p>
                                なお、<span class=\"text-blue-700\">\({$f1_str}\)</span>
                                 と <span class=\"text-green-700\">\({$f2_str}\)</span>
                                 のグラフは下図のようになる。</p>
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question','plot_par_e','plot_con_e');
    }

    // 正多角形の角
    public function regular_polygon() {
        $unitname = "正多角形の角";
        $result = $this->get_regular_polygon();
        $question = $result['question'];
        return view('workbook.unit_template', compact('unitname','question'));
    }
    public function get_regular_polygon() {
        $ns = [
            5 => "五",
            6 => "六",
            8 => "八",
            9 => "九",
            10 => "十",
            12 => "十二",
        ];
        $n = array_rand($ns);
        $n_str = $ns[$n];
        $n_2 = $n - 2;
        $angle_in_total = 180 * ($n - 2);
        $angle_in = $angle_in_total / $n;  //内角
        $angle_out = 360 / $n;   //外角

        $questions = [
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">正{$n_str}角形の内角の和は何度か。</p>",
                'a_type' => 2,
                'a' => "{$angle_in_total}^{\circ}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2]\">
                            <p>正 \(n\) 角形は \((n-2)\) 個の三角形に分割できる（四角形や五角形で確かめてみるとよい）。</p>
                            <p>三角形の内角の和は \(180^{\circ}\) なので、それが \((n-2)\) 個ある正 \(n\) 角形の内角の和は \(180(n-2).\)</p>
                            <p>よって、正{$n_str}角形（\(n={$n}\)）の内角の和は、\(180({$n}-2) = {$angle_in_total}^{\circ}.\)</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">正{$n_str}角形の内角ひとつは何度か。</p>",
                'a_type' => 2,
                'a' => "{$angle_in}^{\circ}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[3]\">
                            <p>正 \(n\) 角形は \((n-2)\) 個の三角形に分割できる（四角形や五角形で確かめてみるとよい）。</p>
                            <p>三角形の内角の和は \(180^{\circ}\) なので、それが \((n-2)\) 個ある正 \(n\) 角形の内角の和は \(180(n-2).\)</p>
                            <p>これより、これを \(n\) 等分すれば、内角ひとつの角度 \(\displaystyle \\frac{ \,180(n-2)\, }{ n } \) が求まる。</p>
                            <p>よって、正{$n_str}角形（\(n={$n}\)）の内角ひとつの角度は、\(\displaystyle \\frac{ \,180({$n}-2)\, }{ {$n} } = {$angle_in}^{\circ}.\)</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">内角の和が \({$angle_in_total}^{\circ}\) の正多角形がある。角の数を答えなさい。</p>",
                'a_type' => 2,
                'a' => "{$n}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2]\">
                            <p>正 \(n\) 角形は \((n-2)\) 個の三角形に分割できる（四角形や五角形で確かめてみるとよい）。</p>
                            <p>三角形の内角の和は \(180^{\circ}\) なので、それが \((n-2)\) 個ある正 \(n\) 角形の内角の和は \(180(n-2).\)</p>
                            <p>よって、\(\displaystyle 180(n-2) = {$angle_in_total}\) を解いて、\(n={$n}.\)</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">ひとつの外角が \({$angle_out}^{\circ}\) の正多角形がある。角の数を答えなさい。</p>",
                'a_type' => 2,
                'a' => "{$n}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[3]\">
                            <p>多角形の外角の和は \(360^{\circ}\) である。</p>
                            <p>正 \(n\) 角形の外角はこれを \(n\) 等分した値になるので、\(\displaystyle \\frac{\,360\,}{n}.\)</p>
                            <p>よって、\(\displaystyle \\frac{\,360\,}{n} = {$angle_out}\) を解いて、\(n={$n}.\)</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">正{$n_str}角形の外角ひとつの角度を求めなさい。</p>",
                'a_type' => 2,
                'a' => "{$angle_out}^{\circ}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[3]\">
                            <p>多角形の外角の和は \(360^{\circ}\) である。</p>
                            <p>正 \(n\) 角形の外角はこれを \(n\) 等分した値になるので、\(\displaystyle \\frac{\,360\,}{n}.\)</p>
                            <p>よって、正{$n_str}角形（\(n={$n}\)）の外角は、\(\displaystyle \\frac{\,360\,}{ {$n} } = {$angle_out}^{\circ}.\)</p>
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question');
    }

    // 角の大きさ
    public function find_angle() {
        $unitname = "角の大きさ";
        $result = $this->get_find_angle();
        $question = $result['question'];
        $plot_par_q = $result['plot_par_q'];
        $plot_con_q = $result['plot_con_q'];
        $plot_par_e = $result['plot_par_e'];
        $plot_con_e = $result['plot_con_e'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_e','plot_con_e'));
    }
    public function get_find_angle() {
        // グラフ描画用
        $size = 400;    //viewportの大きさ（仮）
        $margin = 40;
        $vb_width = $size;
        $vb_height = $size;
        
        // 変数
        $R = rand(1, 10);   // 外接円の半径
        $a1 = 10 + 2 * rand(0, 20);    // BOとBCのなす角（10～40°⇒ラジアン）
        $a2 = $a1 + 2 * rand(10, 40);    // x軸とOAのなす角（$a1 + 20～80°⇒ラジアン）
        $theta1 = 2 * M_PI * $a1/360;    // BOとBCのなす角（20～60°⇒ラジアン）
        $theta2 = 2 * M_PI * $a2/360;    // x軸とOAのなす角（20～60°⇒ラジアン）
        $scale = ($size - 2 * $margin) / (2 * $R); // x=1 に相当する描画エリアでの単位長
        $S_ABC = 2 * rand(1, 10);   // △ABCの面積

        // 導出される値
        $S_BGM_str = $this->fracnum_to_str($S_ABC, 6, "", 1);
        $angle_ABC = ($a1 + $a2) / 2;
        $angle_ACB = 90 + ($a1 - $a2) / 2;
        $angle_BAC = 90 - $a1;
        $angle_BOC = 180 - 2 * $a1;
        $angle_AOC = $a1 + $a2;
        $angle_OAC = 90 - $angle_AOC / 2;
        $angle_AOB = 180 - ($angle_AOC + $angle_BOC);
        $angle_OAB = 90 - $angle_AOB / 2; 
        $angle_ANM = $angle_ABC + $angle_ACB;
        $angle_AlAN = $angle_ABC + $angle_BAC;

        $angle_IAB = $angle_BAC / 2;
        $angle_ICB = $angle_ACB / 2;
        $angle_AIC = $angle_ABC + $angle_IAB + $angle_ICB;

        /****** 各頂点の座標 *****/
        $Ox = $R * cos($theta1) * $scale;   // 外接円の中心
        $Oy = -$R * sin($theta1) * $scale;
        $Ax = $Ox + $R * cos($theta2) * $scale;
        $Ay = $Oy -$R * sin($theta2) * $scale;
        $Bx = 0;
        $By = 0;
        $Cx = $Ox * 2;
        $Cy = 0;

        $Lx = $Ax / 2;  // ABの中点
        $Ly = $Ay / 2;
        $Mx = $Cx / 2;  // BCの中点
        $My = 0;
        $Nx = ($Ax + $Cx) / 2;  // ACの中点
        $Ny = $Ay / 2;

        $Alx = $Ax - $Mx / 2;
        $Aly = $Ay;
        $Arx = $Ax + $Mx / 2;
        $Ary = $Ay;
        $BNx = $Bx;
        $BNy = $Ny;
        $CNx = $Cx;
        $CNy = $Ny;

        // 各辺の長さ
        $a = $Cx;   // プロット用
        $b = sqrt(pow($Cx - $Ax, 2) + pow($Ay, 2));
        $c = sqrt($Ax**2 + $Ay**2);

        // 内心
        $Ix = ($a * $Ax + $b * $Bx + $c * $Cx)/($a + $b + $c);
        $Iy = ($a * $Ay + $b * $By + $c * $Cy)/($a + $b + $c);

        // 直線AIとBCの交点の座標
        $IAx = $a * $c / ($b + $c);
        $IAy = $By;

        // 角度の記号用
        $ur = $Cx / 14; // 記号の半径

        $vb_xfrom = $Ox - $R * $scale - $margin;
        $vb_width = 2 * ($R * $scale + $margin);
        $vb_yfrom = ($Oy - $R * $scale) - $margin;
        $vb_height = 2 * ($R * $scale + $margin);
        
        $plot_par_q = $plot_par_e = [
            'vb_width' => $vb_width,
            'vb_height' => $vb_height,
            'vb_xfrom' => $vb_xfrom,
            'vb_yfrom' => $vb_yfrom,
        ];

        // 問１
        $plot_q1 = "
            <!-- 三角形 -->
            <path d=\"M{$Ax} {$Ay} L {$Bx} {$By} L {$Cx} {$Cy} Z\" fill=\"none\" stroke=\"black\" stroke-width=\"2\" />
            <!-- 頂点 -->
            <text x=\"" . $Ax - 5 . "\" y=\"" . $Ay - 5 . "\" font-weight=\"bold\" font-size=\"18\">A</text>
            <text x=\"" . $Bx - 5 . "\" y=\"" . $By + 20 . "\" font-weight=\"bold\" font-size=\"18\">B</text>
            <text x=\"" . $Cx - 5 . "\" y=\"" . $Cy + 20 . "\" font-weight=\"bold\" font-size=\"18\">C</text>
            <text x=\"" . $Mx - 5 . "\" y=\"" . $My + 20 . "\" font-weight=\"bold\" font-size=\"18\">M</text>
            <text x=\"" . $Nx + 5 . "\" y=\"" . $Ny . "\" font-weight=\"bold\" font-size=\"18\">N</text>
            <!-- 補助線 -->
            <line x1=\"{$Mx}\" y1=\"{$My}\" x2=\"{$Nx}\" y2=\"{$Ny}\" stroke=\"black\" stroke-width=\"1\" />
            <!-- ∠ABC -->
            <path d=\"M " . $Bx + $ur . " " . $By . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Bx + $ur * cos(2 * M_PI * $angle_ABC / 360) . " " . $By - $ur * sin(2 * M_PI * $angle_ABC / 360) . "\" 
                fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />
            <text x=\"" . $Bx + $ur . "\" y=\"" . $By - 5 . "\" font-weight=\"bold\" font-size=\"18\">{$angle_ABC}°</text>
            <!-- ∠ACB -->
            <path d=\"M {$Cx} {$Cy} L " . $Cx -$ur * cos(2 * M_PI * $angle_ACB / 360) . " " . -$ur * sin(2 * M_PI * $angle_ACB / 360) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Cx - $ur . " 0 Z\"    
                fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />   
            <text x=\"" . $Cx - 3 * $ur . "\" y=\"" . $Cy - 5 . "\" font-weight=\"bold\" font-size=\"18\">{$angle_ACB}°</text>
            <!-- ∠ANM -->
            <path d=\"M {$Nx} {$Ny} L " . $Nx - $ur * cos(2 * M_PI * $angle_ACB / 360) . " " . $Ny - $ur * sin(2 * M_PI * $angle_ACB / 360) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Nx - $ur * cos(2 * M_PI * $angle_ABC / 360) . " " . $Ny + $ur * sin(2 * M_PI * $angle_ABC / 360) . " Z\" 
                fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />   
        ";
        $plot_e1 = $plot_q1 . "
            <!-- ∠NMC -->
            <path d=\"M " . $Mx + $ur . " " . $My . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Mx + $ur * cos(2 * M_PI * $angle_ABC / 360) . " " . $My - $ur * sin(2 * M_PI * $angle_ABC / 360) . "\" 
                fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />
            <text x=\"" . $Mx + $ur . "\" y=\"" . $My - 10 . "\" font-weight=\"bold\" font-size=\"18\">{$angle_ABC}°</text>
        ";

        // 問２
        $plot_q2 =  "
            <!-- 頂点 -->
            <text x=\"" . $Nx - 2.5 * $ur . "\" y=\"" . $Ny - 5 . "\"  font-family=\"Latin Modern Math, Latin Modern Roman, serif\" font-style=\"italic\" font-size=\"18\">α</text>
            <text x=\"" . $Ax + $Mx / 2 + 5 . "\" y=\"" . $Ay . "\"  font-family=\"Latin Modern Math, Latin Modern Roman, serif\" font-style=\"italic\" font-size=\"18\">m</text>
            <text x=\"" . $Cx + 5 . "\" y=\"" . $Cy . "\"  font-family=\"Latin Modern Math, Latin Modern Roman, serif\" font-style=\"italic\" font-size=\"18\">n</text>
            <!-- 補助線 -->
            <line x1=\"{$Bx}\" y1=\"{$By}\" x2=\"{$Cx}\" y2=\"{$Cy}\" stroke=\"black\" stroke-width=\"1\" />
            <line x1=\"{$Alx}\" y1=\"{$Aly}\" x2=\"{$Arx}\" y2=\"{$Ary}\" stroke=\"black\" stroke-width=\"1\" />
            <line x1=\"{$Ax}\" y1=\"{$Ay}\" x2=\"{$Nx}\" y2=\"{$Ny}\" stroke=\"black\" stroke-width=\"1\" />
            <line x1=\"{$Mx}\" y1=\"{$My}\" x2=\"{$Nx}\" y2=\"{$Ny}\" stroke=\"black\" stroke-width=\"1\" />
            <!-- ∠B'AN -->
            <path d=\"M " . $Ax - $ur . " " . $Ay . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Ax - $ur * cos(2 * M_PI * $angle_AlAN / 360) . " " . $Ay + $ur * sin(2 * M_PI * $angle_AlAN / 360) . "\" 
                fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />
            <text x=\"" . $Ax - 3 * $ur . "\" y=\"" . $Ay + 35 . "\" font-weight=\"bold\" font-size=\"18\">{$angle_AlAN}°</text>
            <!-- ∠NMC -->
            <path d=\"M " . $Mx + $ur . " " . $My . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Mx + $ur * cos(2 * M_PI * $angle_ABC / 360) . " " . $My - $ur * sin(2 * M_PI * $angle_ABC / 360) . "\" 
                fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />
            <text x=\"" . $Mx + $ur . "\" y=\"" . $My - 5 . "\" font-weight=\"bold\" font-size=\"18\">{$angle_ABC}°</text>
            <!-- ∠α -->
            <path d=\"M {$Nx} {$Ny} L " . $Nx - $ur * cos(2 * M_PI * $angle_ACB / 360) . " " . $Ny - $ur * sin(2 * M_PI * $angle_ACB / 360) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Nx - $ur * cos(2 * M_PI * $angle_ABC / 360) . " " . $Ny + $ur * sin(2 * M_PI * $angle_ABC / 360) . " Z\" 
                fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />
        ";
        $plot_e2 = $plot_q2 . "
            <!-- 補助線 -->
            <line x1=\"{$BNx}\" y1=\"{$BNy}\" x2=\"{$CNx}\" y2=\"{$CNy}\" stroke=\"black\" stroke-width=\"1\" />
            <text x=\"" . $CNx + 5 . "\" y=\"" . $CNy . "\"  font-family=\"Latin Modern Math, Latin Modern Roman, serif\" font-style=\"italic\" font-size=\"18\">l</text>
            <!-- ∠赤 -->
            <path d=\"M {$Ax} {$Ay} L " . $Ax - $ur * cos(2 * M_PI * $angle_AlAN / 360) . " " . $Ay + $ur * sin(2 * M_PI * $angle_AlAN / 360) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Ax + $ur . " " . $Ay . " Z\" 
                fill=\"red\" fill-opacity=\"0.4\"/>   
            <text x=\"" . $Ax + $ur . "\" y=\"" . $Ay + 35 . "\" font-weight=\"bold\" font-size=\"18\">{$angle_ACB}°</text>
            <!-- ∠緑 -->
            <path d=\"M {$Mx} {$My} L " . $Mx + $ur . " " . $My . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Mx + $ur * cos(2 * M_PI * $angle_ABC / 360) . " " . $My - $ur * sin(2 * M_PI * $angle_ABC / 360) . " Z\" 
                fill=\"green\" fill-opacity=\"0.4\"/>   
            <!-- ∠α -->
            <path d=\"M {$Nx} {$Ny} L " . $Nx - $ur * cos(2 * M_PI * $angle_ACB / 360) . " " . $Ny - $ur * sin(2 * M_PI * $angle_ACB / 360) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Nx - $ur . " " . $Ny . " Z\" 
                fill=\"red\" fill-opacity=\"0.4\"/>   
            <path d=\"M {$Nx} {$Ny} L " . $Nx - $ur . " " . $Ny . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Nx - $ur * cos(2 * M_PI * $angle_ABC / 360) . " " . $Ny + $ur * sin(2 * M_PI * $angle_ABC / 360) . " Z\" 
                fill=\"green\" fill-opacity=\"0.4\"/>   
        ";

        // 問３
        $plot_q3 =  "
            <!-- 三角形 -->
            <path d=\"M{$Ax} {$Ay} L {$Bx} {$By} L {$Cx} {$Cy} L {$Ix} {$Iy} Z\" fill=\"none\" stroke=\"black\" stroke-width=\"2\" />
            <!-- ∠ABC -->
            <path d=\"M " . $Bx + $ur . " " . $By . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Bx + $ur * cos(2 * M_PI * $angle_ABC / 360) . " " . $By - $ur * sin(2 * M_PI * $angle_ABC / 360) . "\" 
                fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />
            <text x=\"" . $Bx . "\" y=\"" . $By + 20 . "\" font-weight=\"bold\" font-size=\"18\">{$angle_ABC}°</text>
            <!-- ∠ICB -->
            <path d=\"M {$Cx} {$Cy} L " . $Cx -$ur * cos(M_PI * $angle_ACB / 360) . " " . -$ur * sin(M_PI * $angle_ACB / 360) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Cx - $ur . " 0 Z\"    
                fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />   
            <text x=\"" . $Cx . "\" y=\"" . $Cy + 20 . "\" font-weight=\"bold\" font-size=\"18\">" . $angle_ACB / 2 . "°</text>
            <!-- ∠IAB -->
            <path d=\"M {$Ax} {$Ay} L " . $Ax -$ur * cos(2 * M_PI * $angle_ABC / 360) . " " . $Ay + $ur * sin(2 * M_PI * $angle_ABC / 360) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Ax -$ur * cos(2 * M_PI * ($angle_ABC + $angle_BAC / 2) / 360) . " " . $Ay + $ur * sin(2 * M_PI * ($angle_ABC + $angle_BAC / 2) / 360) . " Z\"    
                fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />   
            <text x=\"" . $Ax + 10 . "\" y=\"" . $Ay . "\"  font-weight=\"bold\" font-size=\"18\">" . $angle_BAC / 2 . "°</text>
            <!-- ∠α -->
            <path d=\"M {$Ix} {$Iy} L " . $Ix + $ur * cos(2 * M_PI * $angle_ICB / 360) . " " . $Iy + $ur * sin(2 * M_PI * $angle_ICB / 360) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Ix + $ur * cos(2 * M_PI * ($angle_AIC - $angle_ICB) / 360) . " " . $Iy - $ur * sin(2 * M_PI * ($angle_AIC - $angle_ICB) / 360) . " Z\"    
                fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />   
            <text x=\"" . $Ix + 30 . "\" y=\"" . $Iy . "\"  font-family=\"Latin Modern Math, Latin Modern Roman, serif\" font-style=\"italic\" font-size=\"18\">α</text>
        ";
        $plot_e3 = $plot_q3 . "
            <!-- 補助線 -->
            <line x1=\"{$Ix}\" y1=\"{$Iy}\" x2=\"{$IAx}\" y2=\"{$IAy}\" stroke=\"black\" stroke-width=\"1\" />
            <!-- ∠緑 -->
            <path d=\"M {$IAx} {$IAy} L " . $IAx + $ur . " " . $IAy . " 
                A {$ur} {$ur}, 0, 0, 0, " . $IAx + $ur * cos(2 * M_PI * ($angle_ABC + $angle_IAB) / 360) . " " . $My - $ur * sin(2 * M_PI * ($angle_ABC + $angle_IAB) / 360) . " Z\" 
                fill=\"red\" fill-opacity=\"0.4\"/>   
            <text x=\"" . $IAx . "\" y=\"" . $IAy + 20 . "\"  font-weight=\"bold\" font-size=\"18\">" . $angle_ABC + $angle_IAB . "°</text>
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2]\">
                            <p>AB // NM のとき、∠ANM の角度を求めよ。</p>
                        </div>",
                'a_type' => 2,
                'a' => "{$angle_ANM}^{\circ}",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>AB // NM より、平行線の同位角は等しいので、∠NMC = ∠ABC = {$angle_ABC}°.</p>
                            <p>△NMC について、外角はそれと隣り合わない２つの内角の和に等しいので、</p>
                            <p>∠ANM = ∠NMC + ∠NCM = {$angle_ABC}° + {$angle_ACB}° = {$angle_ANM}°.</p>
                        </div>
                        ",
                'pq' => $plot_q1,
                'pe' => $plot_e1,
            ],
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2]\">
                            <p>m // n のとき、∠a の大きさを求めよ。</p>
                        </div>",
                'a_type' => 2,
                'a' => "{$angle_ANM}^{\circ}",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>まず、下図のように \(m,\,n\) に平行で N を通る補助線 \(l\) を引く。平行線の錯角は</p>
                            <p>
                                等しいので、∠a の大きさは、下図の
                                <span class=\"bg-red-200\">赤い部分</span>と
                                <span class=\"bg-green-200\">緑の部分</span>
                                の角度の合計に等しい。
                            </p>
                            <p>
                                ∠a 
                                = <span class=\"bg-red-200\">(180°－{$angle_AlAN}°)</span>
                                + <span class=\"bg-green-200\">{$angle_ABC}°</span>
                                = <span class=\"bg-red-200\">" . 180 - $angle_AlAN . "°</span>
                                + <span class=\"bg-green-200\">{$angle_ABC}°</span>
                                = {$angle_ANM}°.</p>
                        </div>
                        ",
                'pq' => $plot_q2,
                'pe' => $plot_e2,
            ],
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2]\">
                            <p>∠a の大きさを求めよ。</p>
                        </div>",
                'a_type' => 2,
                'a' => "{$angle_AIC}^{\circ}",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>まず、下図のように二つの三角形に分ける。左側の三角形について、</p>
                            <p><span class=\"bg-red-200\">外角</span>はそれと隣り合わない２つの内角の和に等しいので、</p>
                            <p>
                                <span class=\"bg-red-200\">∠赤</span> 
                                = {$angle_ABC}° + {$angle_IAB}° = " . $angle_ABC + $angle_IAB . "°.
                            </p>
                            <p>すると、∠a は右側の三角形の外角になっているので、同様に考えれば、</p>
                            <p>∠a = " . $angle_ABC + $angle_IAB . "° + {$angle_ICB}° = {$angle_AIC}°.</p>
                        </div>
                        ",
                'pq' => $plot_q3,
                'pe' => $plot_e3,
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];

        $plot_con_q = $question['pq'];
        $plot_con_e = $question['pe'];
        return compact('question','plot_par_q','plot_con_q','plot_par_e','plot_con_e');
    }

    // 合同の証明
    public function proof_of_congruence() {
        $unitname = "合同の証明";
        $result = $this->get_proof_of_congruence();
        $question = $result['question'];
        $plot_par_q = $result['plot_par_q'];
        $plot_con_q = $result['plot_con_q'];
        $plot_par_e = $result['plot_par_e'];
        $plot_con_e = $result['plot_con_e'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_e','plot_con_e'));
    }
    public function get_proof_of_congruence() {
        // グラフ描画用
        $size = 400;    //viewportの大きさ（仮）
        $vb_width = $size;
        $vb_height = $size;
        // $val_size = 12; //実際の座標の大きさ
        // $scale = $size / $val_size; //縮尺
        

        /****** 問１ *****/
        // 変数
        $b = $size * 0.4;  // 大きい正方形の一辺
        $a = $b * 0.1 * rand(4, 8);    // 小さい正方形の一辺
        $alpha = 2 * M_PI * (5 * rand(0, 6)) / 360;    // 小さい正方形を時計回りに何度回転させるか（点Oが軸）　0~30°をラジアンで取得
        $beta = 2 * M_PI * (5 * rand(0, 3)) / 360;    // 大きい正方形を反時計回りに何度回転させるか（点Oが軸）　0~15°をラジアンで取得
        $beta = 2 * M_PI * (5 * 3) / 360;    // 大きい正方形を反時計回りに何度回転させるか（点Oが軸）　0~15°をラジアンで取得

        // 各頂点の座標
        $Ax = -$b * sin($beta);
        $Ay = -$b * cos($beta);
        $Bx = -sqrt(2)*$b * sin($beta + M_PI / 4);
        $By = -sqrt(2)*$b * cos($beta + M_PI / 4);        
        $Cx = -$b * cos($beta);
        $Cy = $b * sin($beta);
        $Dx = $a * cos($alpha);
        $Dy = $a * sin($alpha);
        $Ex = sqrt(2)*$a * cos(M_PI / 4 - $alpha);
        $Ey = -sqrt(2)*$a * sin(M_PI / 4 - $alpha);
        $Fx = $a * sin($alpha);
        $Fy = -$a * cos($alpha);
        
        $plot_q1 = "
            <!-- 正方形 -->
            <path d=\"M 0 0 L {$Ax} {$Ay} L {$Bx} {$By} L {$Cx} {$Cy} Z\" fill=\"none\" stroke=\"black\" stroke-width=\"2\" />
            <path d=\"M 0 0 L {$Dx} {$Dy} L {$Ex} {$Ey} L {$Fx} {$Fy} Z\" fill=\"none\" stroke=\"black\" stroke-width=\"2\" />
            <!-- 補助線 -->
            <line x1=\"{$Ax}\" y1=\"{$Ay}\" x2=\"{$Dx}\" y2=\"{$Dy}\" stroke=\"black\" stroke-width=\"1\" />
            <line x1=\"{$Cx}\" y1=\"{$Cy}\" x2=\"{$Fx}\" y2=\"{$Fy}\" stroke=\"black\" stroke-width=\"1\" />
            <!-- 頂点 -->
            <text x=\"-5\" y=\"20\" font-weight=\"bold\" font-size=\"18\">O</text>
            <text x=\"" . $Ax - 5 . "\" y=\"" . $Ay - 5 . "\" font-weight=\"bold\" font-size=\"18\">A</text>
            <text x=\"" . $Bx - 5 . "\" y=\"" . $By - 5 . "\" font-weight=\"bold\" font-size=\"18\">B</text>
            <text x=\"" . $Cx - 5 . "\" y=\"" . $Cy + 20 . "\" font-weight=\"bold\" font-size=\"18\">C</text>
            <text x=\"" . $Dx - 5 . "\" y=\"" . $Dy + 20 . "\" font-weight=\"bold\" font-size=\"18\">D</text>
            <text x=\"" . $Ex - 5 . "\" y=\"" . $Ey - 5 . "\" font-weight=\"bold\" font-size=\"18\">E</text>
            <text x=\"" . $Fx - 5 . "\" y=\"" . $Fy - 5 . "\" font-weight=\"bold\" font-size=\"18\">F</text>
            ";

        /****** 問２ *****/
        $c = 200;   // 正方形の一辺
        $m = rand(3, 5); // AE * $m = AB
        // 各頂点の座標
        $A2x = 0;
        $A2y = 0;
        $B2x = 0;
        $B2y = $c;
        $C2x = $c;
        $C2y = $c;
        $D2x = $c;
        $D2y = 0;
        $E2x = 0;
        $E2y = $c / $m;
        $F2x = $c;
        $F2y = $c - $c / $m;
        $G2x = $c / ($m + 1);
        $G2y = $G2x;
        $H2x = $c - $c / ($m + 1);
        $H2y = $H2x;

        // // 角度表示用
        // $ur = 0.1 * $c;
        // $ux = $ur * cos();
        // $uy = -$ur * sin($theta);   // svg の y 座標は下が正なので、-1 をかけておく。
        // // $theta_unit = 2 * M_PI * $a / 360;
        // $ur_end_x = $ur * cos($theta);
        // $ur_end_y = $ur * sin($theta);

        $plot_q2_common = "
            <!-- 四角形 -->
            <path d=\"M {$A2x} {$A2y} L {$B2x} {$B2y} L {$C2x} {$C2y} L {$D2x} {$D2y} Z\" fill=\"none\" stroke=\"black\" stroke-width=\"2\" />
            <!-- 補助線 -->
            <line x1=\"{$A2x}\" y1=\"{$A2y}\" x2=\"{$C2x}\" y2=\"{$C2y}\" stroke=\"black\" stroke-width=\"1\" />
            <line x1=\"{$B2x}\" y1=\"{$B2y}\" x2=\"{$F2x}\" y2=\"{$F2y}\" stroke=\"black\" stroke-width=\"1\" />
            <line x1=\"{$D2x}\" y1=\"{$D2y}\" x2=\"{$E2x}\" y2=\"{$E2y}\" stroke=\"black\" stroke-width=\"1\" />
            <!-- 頂点 -->
            <text x=\"" . $A2x - 5 . "\" y=\"" . $A2y - 5 . "\" font-weight=\"bold\" font-size=\"18\">A</text>
            <text x=\"" . $B2x - 5 . "\" y=\"" . $B2y + 20 . "\" font-weight=\"bold\" font-size=\"18\">B</text>
            <text x=\"" . $C2x - 5 . "\" y=\"" . $C2y + 20 . "\" font-weight=\"bold\" font-size=\"18\">C</text>
            <text x=\"" . $D2x - 5 . "\" y=\"" . $D2y - 5 . "\" font-weight=\"bold\" font-size=\"18\">D</text>
            <text x=\"" . $E2x - 20 . "\" y=\"" . $E2y . "\" font-weight=\"bold\" font-size=\"18\">E</text>
            <text x=\"" . $F2x + 5 . "\" y=\"" . $F2y + 5 . "\" font-weight=\"bold\" font-size=\"18\">F</text>
            <text x=\"" . $G2x - 5 . "\" y=\"" . $G2y + 20 . "\" font-weight=\"bold\" font-size=\"18\">G</text>
            <text x=\"" . $H2x - 5 . "\" y=\"" . $H2y - 5 . "\" font-weight=\"bold\" font-size=\"18\">H</text>
            ";

        $plot_q2 = $plot_q2_common;
        $plot_e2 = $plot_q2_common .= "
            <!-- 三角形 -->
            <path d=\"M {$A2x} {$A2y} L {$E2x} {$E2y} L {$G2x} {$G2y} Z\" fill=\"yellow\" fill-opacity=\"0.2\" />
            <path d=\"M {$C2x} {$C2y} L {$F2x} {$F2y} L {$H2x} {$H2y} Z\" fill=\"yellow\" fill-opacity=\"0.2\" />
            <path d=\"M {$A2x} {$A2y} L {$E2x} {$E2y} L {$D2x} {$D2y} Z\" fill=\"none\" stroke=\"blue\" stroke-width=\"2\" />
            <path d=\"M {$B2x} {$B2y} L {$C2x} {$C2y} L {$F2x} {$F2y} Z\" fill=\"none\" stroke=\"blue\" stroke-width=\"2\" />
            <!-- 同じ角度の印 -->
            <circle cx=\"" . $A2x + 7 . "\" cy=\"" . $A2x + 16 . "\" r=\"3\" fill=\"none\" stroke=\"black\" stroke-width=\"1.5\" />
            <circle cx=\"" . $C2x - 7 . "\" cy=\"" . $C2x - 16 . "\" r=\"3\" fill=\"none\" stroke=\"black\" stroke-width=\"1.5\" />
            <circle cx=\"" . $E2x + 7 . "\" cy=\"" . $E2y - 10 . "\" r=\"3\" fill=\"black\" stroke=\"black\" stroke-width=\"1.5\" />
            <circle cx=\"" . $B2x + 7 . "\" cy=\"" . $B2y - 10 . "\" r=\"3\" fill=\"black\" stroke=\"black\" stroke-width=\"1.5\" />
            <circle cx=\"" . $F2x - 7 . "\" cy=\"" . $F2y + 10 . "\" r=\"3\" fill=\"black\" stroke=\"black\" stroke-width=\"1.5\" />
        ";


        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_no' => 1,
                'q_type' => 8,
                'q' => "<p>下図の正方形 OABC と正方形 ODEF について、△AOD ≡ △COF を証明しなさい。",
                'a_type' => 3,
                'a' => "<div class=\"leading-[2] text-left pl-5\">
                            <p>同じ正方形の辺は等しいので、</p>
                            <p>　AO = CO ・・・①</p>
                            <p>　OD = OF ・・・②</p>
                            <p>また、正方形の内角はすべて 90° なので、</p>
                            <p>　∠AOD = ∠COF = 90° ・・・③</p>
                            <p>①、②、③ より、２組の辺とその間の角がそれぞれ等しいので、</p>
                            <p>△AOD ≡ △COF</p>
                        </div>",
                'e_type' => 3,
                'e' => "<p></p>
                        ",
                'pq' => $plot_q1,
                'pe' => "",
            ],
            [
                'q_no' => 2,
                'q_type' => 8,
                'q' => "<div class=\"leading-[2]\">
                            <p>下図の四角形 ABCD は正方形で、AE = CF である。</p>
                            <p>このとき、AG = CH であることを証明せよ。</p>
                        </div>",
                'a_type' => 3,
                'a' => "<div class=\"leading-[2] text-left px-5\">
                            <p>仮定より、AE = CF ・・・①</p>
                            <p>正方形の向かい合う辺は平行で、その錯角は等しいので、∠EAG = ∠FCH ・・・②</p>
                            <div class=\"bg-blue-200\">
                                <p>さて、△AED と △CFB について、AE = CF、AD = CB、∠EAD = ∠FCB = 90° である。</p>
                                <p>２組の辺とその間の角がそれぞれ等しいので、△AED ≡ △CFB。</p>
                                <p>合同な図形の対応する角の大きさは等しいので、∠AEG = ∠CFH ・・・③</p>
                            </div>
                            <p>①、②、<span class=\"bg-blue-200\">③</span> より、１組の辺とその両端の角がそれぞれ等しいので、△AEG ≡ △CFH。</p>
                            <p>合同な図形の対応する辺の長さは等しいので、AG = CH。</p>
                        </div>",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2] text-left px-5\">
                            <p>直接示すのが難しい時は、先にその辺を含む三角形が合同であることを示す。下図も参照すること。</p>
                            <p><span class=\"bg-blue-200\">青色の部分</span>は、次の別解<span class=\"bg-green-200\">（緑色の部分）</span>も示しておく。記述は長くなるが、結論だけが必要な時は</p>
                            <p>こちらの方がわかりやすいかもしれない。</p>
                            <p>　↓</p>
                            <p>仮定より、AE = CF ・・・①</p>
                            <p>正方形の向かい合う辺は平行で、その錯角は等しいので、∠EAG = ∠FCH ・・・②</p>
                            <div class=\"bg-green-200\">
                                <div class=\"text-red-500\">
                                    <p>さて、図より次の関係が成り立つ。</p>
                                    <p>　EB = AB - AE ・・・③</p>
                                    <p>　DF = DC - CF ・・・④</p>
                                    <p>また、正方形の向かい合う辺は等しいので、</p>
                                    <p>　AB = DC ・・・⑤</p>
                                    <p>①、⑤ より、③ と ④ の右辺は等しいから、左辺も等しく、EB = DF。</p>
                                </div>
                                <p>また、正方形の向かい合う辺は平行なので、EB//DF。</p>
                                <p>すると、１組の向かい合う辺が等しくて平行であることから、四角形 EBFD は平行四辺形である。</p>
                                <p>これより ED//BFで、平行線の同位角は等しいから、</p>
                                <p>　∠AEG = ∠ABF ・・・⑥</p>
                                <p>また、平行線の錯角は等しいから、</p>
                                <p>　∠ABF = ∠CFH ・・・⑦</p>
                                <p>⑥、⑦ より、∠AEG = ∠CFH ・・・⑧</p>
                            </div>
                            <p>①、②、<span class=\"bg-green-200\">⑧</span> より、１組の辺とその両端の角がそれぞれ等しいので、△AEG ≡ △CFH</p>
                            <p>合同な図形の対応する辺の長さは等しいので、AG = CH。</p>
                        </div>
                        <p>【別解の補足】</p>
                        <div class=\"leading-[2] text-left pl-5\">
                            <p>EB = DF の示し方は詳細に書くと<span class=\"text-red-500\">赤字</span>のようになる。ただ、図から明らかにわかる場合は、</p>
                            <p>次のように簡単に書いても構わない。</p>
                            <p>　↓</p>
                            <p>仮定より、AE = CF ・・・①</p>
                            <p>正方形の向かい合う辺は平行で、その錯角は等しいので、∠EAG = ∠FCH ・・・②</p>
                            <div class=\"bg-green-200\">
                                <p class=\"text-red-500\">AB = DC、AE = CF なので、図より EB = DF。</p>
                                <p>また、正方形の向かい合う辺は平行なので、EB//DF。</p>
                                <p>すると、１組の向かい合う辺が等しくて平行であることから、四角形 EBFD は平行四辺形である。</p>
                                <p>これより ED//BFで、平行線の同位角は等しいから、</p>
                                <p>　∠AEG = ∠ABF ・・・③</p>
                                <p>また、平行線の錯角は等しいから、</p>
                                <p>　∠ABF = ∠CFH ・・・④</p>
                                <p>③、④ より、∠AEG = ∠CFH ・・・⑤</p>
                            </div>
                            <p>①、②、<span class=\"bg-green-200\">⑤</span> より、１組の辺とその両端の角がそれぞれ等しいので、△AEG ≡ △CFH</p>
                            <p>合同な図形の対応する辺の長さは等しいので、AG = CH。</p>
                        </div>",
                'pq' => $plot_q2,
                'pe' => $plot_e2,
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];

        if ($question['q_no'] == 1) {
            // $vb_xfrom = max(abs($Bx), abs($Ex)) * (-1.2);
            // $vb_width = -$vb_xfrom * 2;
            $vb_xfrom = min($Bx, $Cx) - 20;
            $vb_width = ($Ex - $vb_xfrom) + 20;
            $vb_yfrom = $Ay - 20;
            $vb_height = (max($Cy, $Dy) - $Ay) * 1.4;
        } else {
            $margin = $c * 0.2;
            $vb_xfrom = -$margin;
            $vb_width = $c + 2 * $margin;
            $vb_yfrom = $vb_xfrom;
            $vb_height = $vb_width;
        }

        $plot_par_q = $plot_par_e = [
            'vb_width' => $vb_width,
            'vb_height' => $vb_height,
            'vb_xfrom' => $vb_xfrom,
            'vb_yfrom' => $vb_yfrom,
        ];


        $plot_con_q = $question['pq'];
        $plot_con_e = $question['pe'];
        return compact('question','plot_par_q','plot_con_q','plot_par_e','plot_con_e');
    }

    // 面積比（中２）
    public function area_ratio_J2() {
        $unitname = "面積比";
        $result = $this->get_area_ratio_J2();
        $question = $result['question'];
        $plot_par_q = $result['plot_par_q'];
        $plot_con_q = $result['plot_con_q'];
        $plot_par_e = $result['plot_par_e'];
        $plot_con_e = $result['plot_con_e'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_e','plot_con_e'));
    }
    public function get_area_ratio_J2() {
        // グラフ描画用
        $size = 400;    //viewportの大きさ（仮）
        $vb_width = $size;
        $vb_height = $size;
        
        // 変数
        $base = $size;

        /****** 問１ *****/
        // 各頂点の座標
        $Ax = 0;
        $Ay = 0;
        $Bx = $base;
        $By = 0;
        $Cx = $base * rand(7, 9) / 10;
        $Cy = $Bx * rand(4, 7) / 10;
        $Dx = $base * rand(1, 3) / 10;
        $Dy = $Cy;
        $Ex = $Cx - $Dx;
        $Ey = 0;
        $Fx = $Dx + $Ex - ($Dx * $Ex / $Bx);
        $Fy = ($Dy / $Dx) * ($Fx - $Ex);
        $Hx = $Dx**2 * $Ex / ($Dx**2 + $Dy**2);
        $Hy = $Dx * $Dy * $Ex / ($Dx**2 + $Dy**2);
        $Ix = $Cx;
        $Iy = 0;

        $vb_xfrom = -$Bx * 0.2;
        $vb_width = $Bx * 1.4;
        $vb_yfrom = -$Dy * 0.2;
        $vb_height = $Dy * 1.4;

        $r_CD_AB = $this->simplify_fraction($Cx - $Dx, $Bx);
        $m = $r_CD_AB['denominator'];   // AB:CD = m:n
        $n = $r_CD_AB['numerator'];
        $S_ABD_str = $this->fracnum_to_str($m, $m + $n, "S", 1);
        $S_ADE_str = $this->fracnum_to_str($n, $m + $n, "S", 1);
        $S_ADE_eff_str = $this->fracnum_to_str($n, $m + $n, "", 1);
        $S_ABCD = 4 * rand(3, 10); // 台形の面積
        $S_ans = $this->fracnum_to_str($n * $S_ABCD, $m + $n, "", 1);
        
        
        $plot_par_q = $plot_par_e = [
            'vb_width' => $vb_width,
            'vb_height' => $vb_height,
            'vb_xfrom' => $vb_xfrom,
            'vb_yfrom' => $vb_yfrom,
        ];

        $plot_q1_base = "
            <!-- 台形 -->
            <path d=\"M 0 0 L {$Ax} {$Ay} L {$Bx} {$By} L {$Cx} {$Cy} L {$Dx} {$Dy} Z\" fill=\"none\" stroke=\"black\" stroke-width=\"2\" />
            <!-- 補助線 -->
            <line x1=\"{$Ax}\" y1=\"{$Ay}\" x2=\"{$Fx}\" y2=\"{$Fy}\" stroke=\"black\" stroke-width=\"1\" />
            <line x1=\"{$Cx}\" y1=\"{$Cy}\" x2=\"{$Ex}\" y2=\"{$Ey}\" stroke=\"black\" stroke-width=\"1\" />
            <line x1=\"{$Dx}\" y1=\"{$Dy}\" x2=\"{$Bx}\" y2=\"{$By}\" stroke=\"black\" stroke-width=\"1\" />
            <!-- 頂点 -->
            <text x=\"" . $Ax - 5 . "\" y=\"" . $Ay - 5 . "\" font-weight=\"bold\" font-size=\"18\">A</text>
            <text x=\"" . $Bx - 5 . "\" y=\"" . $By - 5 . "\" font-weight=\"bold\" font-size=\"18\">B</text>
            <text x=\"" . $Cx - 5 . "\" y=\"" . $Cy + 20 . "\" font-weight=\"bold\" font-size=\"18\">C</text>
            <text x=\"" . $Dx - 5 . "\" y=\"" . $Dy + 20 . "\" font-weight=\"bold\" font-size=\"18\">D</text>
            <text x=\"" . $Ex - 15 . "\" y=\"" . $Ey + 20 . "\" font-weight=\"bold\" font-size=\"18\">E</text>
            <text x=\"" . $Fx + 10 . "\" y=\"" . $Fy + 15 . "\" font-weight=\"bold\" font-size=\"18\">F</text>
            ";

        $plot_q1 = $plot_q1_base;
        $plot_e1 = $plot_q1_base .= "
            <!-- 三角形 -->
            <path d=\"M 0 0 L {$Ax} {$Ay} L {$Fx} {$Fy} L {$Dx} {$Dy} Z\" fill=\"blue\" fill-opacity=\"0.2\"/>
            <path d=\"M 0 0 L {$Ax} {$Ay} L {$Ex} {$Ey} L {$Dx} {$Dy} Z\" fill=\"blue\" fill-opacity=\"0.2\"/>
            <path d=\"M 0 0 L {$Ax} {$Ay} L {$Bx} {$By} L {$Dx} {$Dy} Z\" fill=\"none\" stroke=\"red\" stroke-width=\"2\" />
            <!-- 補助線追加 -->
            <line x1=\"{$Hx}\" y1=\"{$Hy}\" x2=\"{$Ex}\" y2=\"{$Ey}\" stroke=\"blue\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
            <line x1=\"{$Cx}\" y1=\"{$Cy}\" x2=\"{$Ix}\" y2=\"{$Iy}\" stroke=\"red\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
            <!-- 頂点追加 -->
            <text x=\"" . $Hx - 15 . "\" y=\"" . $Hy + 20 . "\" font-weight=\"bold\" font-size=\"18\">H</text>
            <text x=\"" . $Ix - 5 . "\" y=\"" . $Iy - 5 . "\" font-weight=\"bold\" font-size=\"18\">I</text>
            <!-- 比率 -->
            <path d=\"M{$Ax},{$Ay} Q" . ($Ax + $Bx) / 2 . ",-40 {$Bx},{$By}\" stroke=\"black\" stroke-width=\"1\" fill=\"none\" stroke-dasharray=\"4\"/>
            <circle cx=\"" . ($Ax + $Bx) / 2 . "\" cy=\"-20\" r=\"14\" fill=\"white\" stroke=\"black\" stroke-width=\"1\" />
            <text x=\"" . ($Ax + $Bx) / 2 - 7 . "\" y=\"" . -15 . "\" font-weight=\"bold\" font-size=\"18\">{$m}</text>
            <path d=\"M{$Cx},{$Cy} Q" . ($Cx + $Dx) / 2 . "," . $Cy + 40 . " {$Dx},{$Dy}\" stroke=\"black\" stroke-width=\"1\" fill=\"none\" stroke-dasharray=\"4\"/>
            <circle cx=\"" . ($Cx + $Dx) / 2 . "\" cy=\"" . $Cy + 20 . "\" r=\"14\" fill=\"white\" stroke=\"black\" stroke-width=\"1\" />
            <text x=\"" . ($Cx + $Dx) / 2 - 7 . "\" y=\"" . $Cy + 24 . "\" font-weight=\"bold\" font-size=\"18\">{$n}</text>
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[3]\">
                            <p>下図にて、AB//DC、AD//EC であり、DB と CE の交点を F とする。</p>
                            <p>AB : CD = {$m} : {$n} で、台形 ABCD の面積が {$S_ABCD} のとき、△ADF の面積を求めよ。</p>
                        </div>",
                'a_type' => 2,
                'a' => $S_ans,
                'e_type' => 8,
                'e' => "<div class=\"leading-[3]\">
                            <p>台形 ABCD の面積を \(S\) とおく。△CDB と <span class=\"text-red-500\">△ABD</span> は高さが CI で同じなので、</p>
                            <p>底辺の比と面積比は同じく {$m} : {$n} である。よって、
                                <span class=\"text-red-500\">
                                    \(\\triangle \mathrm{ABD}\)
                                </span>
                                \(\displaystyle = S \\times \\frac{{$m}}{\,{$m} + {$n}\,} = \)
                                <span class=\"text-red-500\">
                                    \(\displaystyle {$S_ABD_str}\)
                                </span>.
                            </p>
                            <p>また、<span class=\"text-blue-700\">△ADF</span> と
                                 <span class=\"text-blue-700\">△ADE</span> は
                                 いずれも底辺が AD で、AD//ECより高さ EH も共通なので、その面積も等しい。</p>
                            <p>そこで △ADF の代わりに <span class=\"text-blue-700\">△ADE</span> に着目する。
                                <span class=\"text-blue-700\">△ADE</span> : △ADB = AE : AB = {$n} : {$m} なので、</p>
                            <p>
                                <span class=\"text-blue-700\">
                                    \(\\triangle \mathrm{ADE}\)
                                </span>
                                \(\displaystyle = \\triangle \mathrm{ADB} \\times \\frac{\mathrm{AE}}{\,\mathrm{AB}\,} = \)
                                <span class=\"text-red-500\">
                                    \(\displaystyle {$S_ABD_str}\)
                                </span>
                                \(\displaystyle \\times \\frac{{$n}}{\,{$m}\,} =\)
                                <span class=\"text-blue-700\">
                                    \(\displaystyle {$S_ADE_str} = {$S_ADE_eff_str} \\times {$S_ABCD} = {$S_ans}\)
                                </span>.
                            </p>
                            <p>よって、
                                <span class=\"text-blue-700\">
                                    \(\displaystyle \\triangle \mathrm{ADF} = \\triangle \mathrm{ADE} = {$S_ans}\)
                                </span>.
                            </p>
                        </div>
                        ",
                'pq' => $plot_q1,
                'pe' => $plot_e1,
            ],
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[3]\">
                            <p>下図にて、AB//DC、AD//EC であり、DB と CE の交点を F とする。</p>
                            <p>AB : CD = {$m} : {$n} で、△ADF の面積が \(\displaystyle {$S_ans}\) のとき、台形 ABCD の面積を求めよ。</p>
                        </div>",
                'a_type' => 2,
                'a' => $S_ABCD,
                'e_type' => 8,
                'e' => "<div class=\"leading-[3]\">
                            <p>AD//ECより、<span class=\"text-blue-700\">△ADF</span> と
                                    <span class=\"text-blue-700\">△ADE</span> は
                                    いずれも底辺が AD、高さが EH の三角形なので、その面積は等しい。</p>
                            <p>また、<span class=\"text-blue-700\">△ADE</span> と <span class=\"text-red-500\">△ABD</span> は
                                いずれも底辺が AB 上にあり、高さは CI で共通の三角形なので、</p>
                            <p>底辺の比 AE : AB = CD : AB = {$n} : {$m} は面積比に等しい。よって、
                                <span class=\"text-red-500\">
                                    \(\\triangle \mathrm{ABD}\)
                                </span>
                                \(\displaystyle = \\frac{{$m}}{\,{$n}\,} \\times\)
                                <span class=\"text-blue-700\">
                                    \(\displaystyle \\triangle \mathrm{ADE}\)
                                </span>.
                            </p>
                            <p>次に、<span class=\"text-red-500\">△ABD</span> と △BCD は、いずれも高さを CI とすると、底辺はそれぞれ AB、CD である。</p>
                            <p>高さが同じなので、その面積比は底辺の比と同じく {$m} : {$n} であるから、
                                \(\\triangle \mathrm{BCD} = \)
                                <span class=\"text-red-500\">
                                    \(\\triangle \mathrm{ABD}\)
                                </span>
                                \(\displaystyle \\times \\frac{{$n}}{\,{$m}\,}\)。
                            </p>
                            <p>よって、台形 ABCD の面積を \(S\) とすると、</p>
                            <p>
                                \(\displaystyle S = \\triangle \mathrm{BCD} \,+ \)
                                <span class=\"text-red-500\">
                                    \(\\triangle \mathrm{ABD}\)
                                </span>

                                \(\displaystyle = \\left( \\frac{{$n}}{\,{$m}\,} + 1 \\right) \)
                                <span class=\"text-red-500\">
                                    \(\\triangle \mathrm{ABD}\)
                                </span>

                                \(\displaystyle = " . $this->fracnum_to_str($n + $m, $m, "", 1) . " \\times \)
                                <span class=\"text-red-500\">
                                    \(\\triangle \mathrm{ABD}\)
                                </span>
                            </p>
                            <p>
                                \(\displaystyle = " . $this->fracnum_to_str($n + $m, $m, "", 1) . " \\times \\frac{{$m}}{\,{$n}\,} \\times\)
                                <span class=\"text-blue-700\">
                                    \(\displaystyle \\triangle \mathrm{ADE}\)
                                </span>

                                \(\displaystyle = " . $this->fracnum_to_str($n + $m, $n, "", 1) . " \,\\times \)
                                <span class=\"text-blue-700\">
                                    \(\displaystyle \\triangle \mathrm{ADF}\)
                                </span>

                                \(\displaystyle = " . $this->fracnum_to_str($n + $m, $n, "", 1) . " \,\\times \)
                                <span class=\"text-blue-700\">
                                    \(\displaystyle {$S_ans} \)
                                </span>
                                
                                \(\displaystyle = {$S_ABCD}.\)
                            </p>
                        </div>
                        ",
                'pq' => $plot_q1,
                'pe' => $plot_e1,
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];

        $plot_con_q = $question['pq'];
        $plot_con_e = $question['pe'];
        return compact('question','plot_par_q','plot_con_q','plot_par_e','plot_con_e');
    }

    // 場合の数
    public function num_of_cases() {
        $m = rand(2, 9);
        $n = rand(2, 9);
        $l = rand(4, 9);    // 少し大きめの値
        $k = rand(4, 9);    // 少し大きめの値

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 1,
                'q' => "種類の違うコインを \(n\) 枚投げるとき、裏表の組み合わせは何通り考えられるか。",
                'a_type' => 1,
                'a' => "\(2^n\) 通り",
                'e_type' => 3,
                'e' => "<p>まず、一枚目のコインの裏表の出方が 2 通りある。</p>
                        <p>それぞれについて、一枚目のコインの裏表の出方が 2 通りある。</p>
                        <p>三枚目以降も同様に考えると、2 × 2 × ...  × 2 = 2\(^n\) と表せる。</p>
                        <p>三枚なら、2\(^3\) = 8 通りである。具体的には次の通り（○:表、×:裏）。</p>
                        <p>(○,○,○),(○,○, ×),(○, × ,○),(○, × , ×),</p>
                        <p>(× ,○,○),(× ,○, ×),(× , × ,○),(× , × , ×) </p>
                        ",
            ],
            [
                'q_type' => 1,
                'q' => "大きさの違うサイコロを \(n\) 個転がすとき、出る目の組み合わせは何通り考えられるか。",
                'a_type' => 1,
                'a' => "\(6^n\) 通り",
                'e_type' => 3,
                'e' => "<p>まず、一つ目のサイコロの目の出方が 6 通りある。</p>
                        <p>それぞれについて、二つ目のサイコロの目の出方が 6 通りある。</p>
                        <p>三つ目以降も同様に考えると、6 × 6 × ...  × 6 = 6\(^n\) と表せる。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>1 から \(n\) までの自然数が 1 つずつ書かれたカード（\(n\) 枚）がある。</p>
                        <p>3 枚続けて引き、引いた順に百の位、十の位、一の位となる</p>
                        <p>3 桁の自然数を作る。ただし、引いたカードはもとに戻さないとする。</p>
                        <p>作られる自然数は何通り考えられるか。</p>",
                'a_type' => 1,
                'a' => "\(n(n-1)(n-2)\) 通り",
                'e_type' => 3,
                'e' => "<p>まず、一枚目（百の位）が \(n\) 通りある。</p>
                        <p>二枚目（十の位）は、残りの \((n-1)\) 枚から選ばれる。</p>
                        <p>三枚目（一の位）は、残りの \((n-2)\) 枚から選ばれる。</p>
                        <p>イメージしにくければ、\(n=3\) のときなどを具体的に考えてみる。</p>
                        <p>このとき、百の位は 3 通り、十の位は 2通り、一の位は 1 通りであるので、</p>
                        <p>3 × 2 × 1 = 6 通りになる（123, 132, 213, 231, 312, 321）。</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>1 から {$l} までの自然数が 1 つずつ書かれたカード（{$l} 枚）がある。</p>
                        <p>2 枚続けて引き、引いた順に十の位、一の位となる</p>
                        <p>2 桁の自然数を作る。ただし、引いたカードはもとに戻さないとする。</p>
                        <p>作られる自然数は何通り考えられるか。</p>",
                'a_type' => 1,
                'a' => $l*($l-1) . " 通り",
                'e_type' => 3,
                'e' => "<p>まず、一枚目（十の位）が {$l} 通りある。</p>
                        <p>二枚目（一の位）は、残りの " . ($l-1) . " 枚から選ばれる。</p>
                        <p>よって、{$l} × " . ($l-1) . " = " . $l*($l-1) ." 通り。</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>1 から {$l} までの自然数が 1 つずつ書かれたカード（{$l} 枚）がある。</p>
                        <p>一枚選んで数を確認し、それを戻してシャッフルしてからもう一度選ぶ。</p>
                        <p>一枚目を十の位、二枚目を一の位とする 2 桁の自然数を作る。</p>
                        <p>作られる自然数は何通り考えられるか。</p>",
                'a_type' => 1,
                'a' => $l**2 . " 通り",
                'e_type' => 3,
                'e' => "<p>カードを戻すので、一枚目（十の位）も二枚目（一の位）も {$l} 通りある。</p>
                        <p>よって、{$l} × {$l} = " . $l**2 ." 通り。</p>
                        ",
            ],
            [
                'q_type' => 1,
                'q' => "{$l} 人の中から、班長と副班長を選ぶ。組み合わせは何通り考えられるか。",
                'a_type' => 1,
                'a' => $l*($l-1) . " 通り",
                'e_type' => 3,
                'e' => "<p>まず班長を決めると、{$l} 人から選ぶので {$l} 通り。</p>
                        <p>副班長は残りのメンバーから選ぶので、" . ($l-1) . " 通り。</p>
                        <p>よって、{$l} × " . ($l-1) . " = " . $l*($l-1) ." 通り。先に副班長を決める場合も同様である。</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>男子 {$k} 人、女子 {$l} 人から、それぞれ一人ずつ代表者を選ぶ。</p>
                        <p>組み合わせは何通り考えられるか。</p>",
                'a_type' => 1,
                'a' => $k*$l . " 通り",
                'e_type' => 1,
                'e' => "男子が {$k} 通り、女子が {$l} 通りなので、{$k} × {$l} = " . $k*$l . " 通り。",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "場合の数";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 確率（中２）
    public function probability_J2() {
        $unitname = "確率";
        $result = $this->get_probability_J2();
        $question = $result['question'];
        return view('workbook.unit_template', compact('unitname','question'));
    }
    public function get_probability_J2() {
        // 問１
        $a = rand(2, 4);
        $b = rand(2, 4);
        $sum = $a + $b;
        $ans1_str = $this->fracnum_to_str($a * ($a - 1), $sum * ($sum - 1), "", 1);

        $e1_table = "
            <table class=\"text-base border-collapse border border-gray-400 m-auto table-fixed\" cellpadding=\"5\">
                <tr class=\"bg-gray-100\">
                    <td class=\"border border-gray-400 p-5 w-24\"></td>";
                    for ($j = 1; $j <= $sum; $j++) {
                        if ($j <= $a) {
                            $bg_color = " bg-blue-200";
                        } else {
                            $bg_color = " bg-pink-200";
                        }
                        $e1_table .= "<td class=\"border border-gray-400 p-5 w-24 {$bg_color}\">{$j}</td>";
                    }
                $e1_table .= "</tr>";
                for ($i = 1; $i <= $sum; $i++) {
                    if ($i <= $a) {
                        $bg_color = " bg-blue-200";
                    } else {
                        $bg_color = " bg-pink-200";
                    }
                    $e1_table .= "
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 p-5 w-24 {$bg_color}\">{$i}</td>";
                            for ($j = 1; $j <= $sum; $j++) {
                                $td_class = "border border-gray-400 p-5 w-24";
                                if ($i == $j) {
                                    $e1_table .= "<td class=\"{$td_class}\"></td>";
                                } else {
                                    if ($i > $j) {
                                        $td_class .= " bg-gray-300";
                                    }
                                    $e1_table .= "<td class=\"{$td_class}\">({$i}, {$j})</td>";
                                }
                            }
                    $e1_table .= "</tr>";
                }
        $e1_table .= "</table>";

        // 問２
        $e2_mul4s = "12";
        $e2_mul4oks = "12";
        $e2_mul4_count = 1;
        $e2_mul4ok_count = 1;
        for ($i = 13; $i <= 10 * $sum + ($sum - 1); $i++) {
            if ($i % 4 == 0) {
                $e2_mul4s .= ", {$i}";
                $e2_mul4_count += 1;
                // 11の倍数は同じカードを使っているため除外、下一桁がカードにない場合も除外
                if (($i % 11 != 0) && ($i % 10 <= $sum ) && ($i % 10 != 0)) {
                    $e2_mul4oks .= ", {$i}";
                    $e2_mul4ok_count += 1;
                }
            }
        }
        $ans2_str = $this->fracnum_to_str($e2_mul4ok_count, $sum * ($sum - 1), "", 1);

        $e2_table = "
            <table class=\"border-collapse border border-gray-400 m-auto table-fixed\" cellpadding=\"5\">";
                for ($i = 1; $i <= $sum; $i++) {
                    $e2_table .= "
                        <tr class=\"bg-gray-100\">";
                            for ($j = 2; $j <= $sum; $j+=2) {
                                $td_class = "border border-gray-400 px-5 w-20";
                                if ($i == $j) {
                                    $e2_table .= "<td class=\"{$td_class}\"></td>";
                                } else {
                                    $e2_table .= "<td class=\"{$td_class}\">{$i}{$j}</td>";
                                }
                            }
                    $e2_table .= "</tr>";
                }
        $e2_table .= "</table>";

        $e2_table2 = "
            <table class=\"border-collapse border border-gray-400 m-auto table-fixed\" cellpadding=\"5\">";
                for ($i = 1; $i <= $sum; $i++) {
                    $e2_table2 .= "
                        <tr class=\"bg-gray-100\">";
                            for ($j = 2; $j <= $sum; $j+=2) {
                                $num = $i * 10 + $j;
                                if (($num % 4 == 0) && ($num % 11 != 0)) {
                                    $bg_color = " bg-blue-200";
                                } else {
                                    $bg_color = "";
                                }
                                $td_class = "border border-gray-400 px-5 w-20 {$bg_color}";
                                if ($i == $j) {
                                    $e2_table2 .= "<td class=\"{$td_class}\"></td>";
                                } else {
                                    $e2_table2 .= "<td class=\"{$td_class}\">{$i}{$j}</td>";
                                }
                            }
                    $e2_table2 .= "</tr>";
                }
        $e2_table2 .= "</table>";

        // 問３
        $dice_sum = rand(3, 12);
        $n3s = [3 => 35, 4 => 33, 5 => 30, 6 => 26, 7 => 21, 8 => 15, 9 => 10, 10 => 6, 11 => 3, 12 => 1];
        $n3 = $n3s[$dice_sum];
        $comp = 36 - $n3;
        $ans3_frac = $this->simplify_fraction($n3, 36);
        $ans3_str = $this->fracnum_to_str($n3, 36, "", 1);
        $e3_table = "
            <table class=\"border-collapse border border-gray-400 m-auto table-fixed\" cellpadding=\"5\">
                <tr class=\"bg-gray-100\">
                    <td class=\"border border-gray-400 p-5 w-20 bg-gray-300\">\(+\)</td>";
                    for ($j = 1; $j <= 6; $j++) {
                        $e3_table .= "<td class=\"border border-gray-400 px-5 w-20 bg-gray-300\">{$j}</td>";
                    }
                $e3_table .= "</tr>";
                for ($i = 1; $i <= 6; $i++) {
                    $e3_table .= "
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 px-5 w-20 bg-gray-300\">{$i}</td>";
                            for ($j = 1; $j <= 6; $j++) {
                                if (($i + $j) >= $dice_sum) {
                                    $bg_color = " bg-blue-200";
                                } else {
                                    $bg_color = "";
                                }
                                $td_class = "border border-gray-400 px-5 w-20 {$bg_color}";
                                $e3_table .= "
                                    <td class=\"{$td_class}\">
                                        <div class=\"p-0\">" . $i + $j . "</div>
                                        <div class=\"p-0 text-sm\">({$i}, {$j})</div>
                                    </td>";
                            }
                    $e3_table .= "</tr>";
                }
        $e3_table .= "</table>";

        $e3_part = ($ans3_frac['denominator'] == 36) ? "" : " = {$ans3_str}"; 
        if ($dice_sum >= 7) {
            $e3_str = "<p>出た目の数の和が {$dice_sum} 以上になるのは、下表の青い欄の組み合わせ（{$n3} 通り）。よって、</p>
                    $$ \\frac{\,{$n3}\,}{\,36\,} {$e3_part} $$";
        } else {
            $e3_str = "<p>出た目の数の和が {$dice_sum} 以上になるのは、下表の青い欄の組み合わせ（{$n3} 通り）。よって、</p>
                    $$ \\frac{\,{$n3}\,}{\,36\,} {$e3_part}. $$
                    <p>【別解】</p>
                    <p>出た目の和が {$dice_sum} 以上にならない（{$dice_sum} 未満になる）のは、下表で青くない欄の組み合わせ</p>
                    <p>（{$comp} 通り）。よって、1 からこの確率を引けば、出た目の数の和が {$dice_sum} 以上になる確率になる。</p>
                    $$ 1 - \\frac{\,{$comp}\,}{\,36\,} = {$ans3_str}. $$
                    ";
        }

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[3] mt-4\">
                            <p>男子 {$a} 人、女子 {$b} 人から、二人を無作為に選ぶ。</p>
                            <p>このとき、二人とも男子になる確率は何通りか。</p>
                        </div>",
                'a_type' => 2,
                'a' => $ans1_str,
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>男女合わせると {$sum} 人である。まず、条件を気にせずに二人選ぶ場合、</p>
                            <p>一人目が {$sum} 通り、二人目は残りの " . $sum - 1 . " 通りなので、<span class=\"underline\">{$sum} × " . $sum - 1 . " 通り</span>ある。</p>
                            <p>次に、二人とも男子になる場合、一人目は {$a} 通り、二人目は残りの男子で</p>
                            <p>" . $a - 1 . " 通りで、<span class=\"underline\">{$a} × " . $a - 1 . " 通り</span>ある。よって、二人とも男子になる確率は、</p>
                            $$ \\frac{\,{$a} \\times " . $a - 1 . "\,}{\,{$sum} \\times " . $sum - 1 . "\,}
                                = {$ans1_str}. $$
                            <p>【補足】</p>
                            <p>全員に 1 ～ {$sum} の番号をつけると、二人の選び方は下表のように考えられる。</p>
                            <p>ただし、(1, 2) と (2, 1) は組み合わせとしては同じであり、同様に表の半分は</p>
                            <p>重複している（グレーの箇所）。そのため、すべての組み合わせは " . $sum * ($sum - 1) / 2 . " 通り、</p>
                            <p>二人とも男子の組み合わせは " . $a * ($a - 1) / 2 . " 通りなので、確率は 
                                " . $a * ($a - 1) / 2 . " / " . $sum * ($sum - 1) / 2 . " である。</p>
                            <p>とはいえ、確率は一種の割合であるから、上述の解説のように<span class=\"underline\">分母も分子も同様に</p>
                            <p>２倍カウントするのは問題ないのである。下表のように三角状にならんだ場合の数を</p>
                            <p>数えるよりも、先ほどのように考えた方が立式しやすい。原理が理解できていれば OK だ。</p>
                        </div>
                        {$e1_table}",
            ],
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[3] mt-4\">
                            <p>1 ～ {$sum} のカードが 1 枚ずつある。これらから無作為に 2 枚選び、</p>
                            <p>選んだ順に十の位、一の位となる 2 桁の整数を作る。</p>
                            <p>このとき、2 桁の整数が 4 の倍数になる確率を求めなさい。</p>
                        </div>",
                'a_type' => 2,
                'a' => $ans2_str,
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>作られる 2 桁の数のうち、最小値は 12、最大値は " . $sum . $sum - 1 . " である。</p>
                            <p>この範囲で 4 の倍数であるのは、次の {$e2_mul4_count} 通りである。</p>
                            <p class=\"my-3\">{$e2_mul4s}</p>
                            <p>ただし、カードにない 0 を含んだ数や、44 のように同じカードを</p>
                            <p>使った数は作れないので除外する。すると、次の <span class=\"underline\">{$e2_mul4ok_count} 通り</span>に絞られる。</p>
                            <p class=\"my-3\">{$e2_mul4oks}</p>
                            <p>さて、すべての組み合わせを考えると、十の位が {$sum} 通り、一の位は残りの</p>
                            <p>" . $sum - 1 . " 通りなので、<span class=\"underline\">{$sum} × " . $sum - 1 . " 通り</span>。よって、2 桁の整数が 4 の倍数になる確率は、</p>
                            $$ \\frac{\,{$e2_mul4ok_count}\,}{\,{$sum} \\times " . $sum - 1 . "\,} = {$ans2_str} $$
                            <p>【別解】</p>
                            <p>先述の解法では、4 の約数を洗い出すのが大変だった。そこで、まずカードから</p>
                            <p>作ることのできる数を考えて、そこから 4 の約数を絞り込む方法を考えてみる。</p>
                            <p>4 の倍数なら一の位は偶数なので、一の位が奇数の数は初めから除外する。</p>
                            <p>また、一の位も十の位も使えるのは 1 ～ {$sum} なので、候補は次の数に絞られる。</p>
                            <p class=\"mt-4 mb-4\">{$e2_table}</p>
                            <p>ここから 4 の倍数を抽出すると、</p>
                            <p class=\"mt-4 mb-4\">{$e2_table2}</p>
                            <p>の <span class=\"underline\">{$e2_mul4ok_count} 通り</span>に絞られる。あとは先述の解法と同様に、
                                \(\displaystyle \\frac{\,{$e2_mul4ok_count}\,}{\,{$sum} \\times " . $sum - 1 . "\,} = {$ans2_str}.\)</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[3] mt-4\">
                            <p>サイコロを２つ投げたとき、出た目の和が {$dice_sum} 以上になる確率はいくつか。 </p>
                        </div>",
                'a_type' => 2,
                'a' => $ans3_str,
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mb-4\">
                            {$e3_str}
                            <p class=\"mt-4 mb-4\">{$e3_table}</p>
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question');
    }

    // 動く点P
    public function moving_p() {
        $unitname = "動く点P";
        $result = $this->get_moving_p();
        $question = $result['question'];
        $plot_par_q = $result['plot_par_q'];
        $plot_con_q = $result['plot_con_q'];
        $plot_par_a = $result['plot_par_a'];
        $plot_con_a = $result['plot_con_a'];
        $plot_par_e = $result['plot_par_e'];
        $plot_con_e = $result['plot_con_e'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_a','plot_con_a','plot_par_e','plot_con_e'));
    }
    public function get_moving_p() {
        // 変数
        $vp = rand(2, 3);   // 点Pの速さ。
        $AB = rand(4, 5);  //ABの長さ。
        $AD = rand(6, 8); //ADの長さ。

        // グラフ描画用
        $vb_width = 400;    //viewportの大きさ
        $vb_margin = 80;    //余白
        $scale = $vb_width / $AD; //縮尺
        $vb_height = $AB * $scale;

        $Ax = 0;
        $Ay = 0;
        $Bx = $Ax;
        $By = $AB * $scale;
        $Cx = $AD * $scale;
        $Cy = $By;
        $Dx = $Cx;
        $Dy = $Ay;
        $Mx = $Cx;
        $My = $By / 2;
        $sample_Px = $Ax;
        $sample_Py = $By * (2/3); 
        $sample_Px2 = $AD * $scale * (2/3);
        $sample_Py2 = $By; 
        $sample_Px3 = $AD * $scale;
        $sample_Py3 = $AB * $scale * (2/3); 

        //△APD
        $S1_str = $this->fracnum_to_str($vp*$AD, 2, "\,x", 1);   //AB上にPがあるときの面積
        $AP1_str = $this->num_to_str($vp, 1, 1);    //AB上にPがあるときのAP
        $S2_str = $this->fracnum_to_str($AB * $AD, 2, "", 1);   //BC上にPがあるときの面積
        $S3_str = $this->fracnum_to_str($AD * ($AB*2 + $AD), 2, "", 1) . "-" . $this->fracnum_to_str($AD * $vp, 2, "\,x", 1);   //CD上にPがあるときの面積
        $x_max = ($AB*2 + $AD) / $vp;
        $x_max_str =  $this->fracnum_to_str($AB*2 + $AD, $vp, "", 1);   // x の最大値（点Dに着く時間）
        //□APMD
        $SS1_str = $this->fracnum_to_str($AD * $vp, 2, "\,x", 1) . "+" . $this->fracnum_to_str($AD * $AB, 4, "", 1);   //AB上にPがあるときの面積
        $BP_str = "{$vp}\,x - {$AB}";
        $PC_str = ($AB + $AD) . " - {$vp}\,x";
        $CM_str = $this->fracnum_to_str($AB, 2, "", 1);
        $SS2_str = $this->fracnum_to_str($AB * ($AB + 3*$AD), 4, "", 1) . "-" . $this->fracnum_to_str($AB * $vp, 4, "\,x", 1);   //BC上にPがあるときの面積
        $x_max2 = ($AB + $AD) / $vp;
        $x_max_str2 =  $this->fracnum_to_str($AB + $AD, $vp, "", 1);   // x の最大値（点Cに着く時間）
        $S_ABMD_str = $this->fracnum_to_str(3 * $AB * $AD, 4, "", 1);
        $S_ACD_str = $this->fracnum_to_str($AB * $AD, 2, "", 1);

        // プロット用パラメータ
        $plot_par_q = [
            'vb_width' => $vb_width + 2 * $vb_margin,
            'vb_height' => $vb_height + 2 * $vb_margin,
            'vb_xfrom' => -$vb_margin,
            'vb_yfrom' => -$vb_margin,
        ];

        $plot_con_q_common = "   
            <rect x=\"{$Ax}\" y=\"{$Ay}\" width=\"" . $AD * $scale . "\" height=\"" . $AB * $scale . "\" stroke=\"black\" fill=\"transparent\"/>
            <text x=\"" . ($Ax - 20) . "\" y=\"" . ($Ay + 10) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                A
            </text>
            <text x=\"" . ($Bx - 20) . "\" y=\"" . ($By + 10) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                B
            </text>
            <text x=\"" . ($Cx + 10) . "\" y=\"" . ($Cy + 10) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                C
            </text>
            <text x=\"" . ($Dx + 10) . "\" y=\"" . ($Dy + 10) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                D
            </text>
        ";
        $plot_con_q = $plot_con_q_common . "
            <circle cx=\"{$sample_Px}\" cy=\"{$sample_Py}\" r=\"5\" fill=\"blue\" />
            <text x=\"" . ($sample_Px - 30) . "\" y=\"" . ($sample_Py + 10) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"blue\" >
                P
            </text>
            <text x=\"" . ($sample_Px + 10) . "\" y=\"" . ($sample_Py + 10) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"blue\" >
                ↓{$vp} cm/s
            </text>
        ";


        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $q_common = "
            <p>下図の長方形 ABCD で、点 P が A → B → C → D の順に、秒速 {$vp} cm で進む。</p>
            <p>また、P が A を出発してから \(x\) 秒後の \(\\triangle\)APD の面積を \(y\) cm\(^2\) とする。</p>
        ";
        $q_common2 = "
            <p>下図の長方形 ABCD で、点 P が A → B → C の順に、秒速 {$vp} cm で進む。</p>
            <p>CD の中点を M とし、P が A を出発してから \(x\) 秒後の □APMD の面積を \(y\) cm\(^2\) とする。</p>
        ";
        $DM_str = $this->fracnum_to_str($AB, 2, "", 1);
 
        // 座標軸を作成（グラフ描画問題用）
        $plot_axis_main = "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"9\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <marker id=\"arrow2\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"4\" markerHeight=\"4\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"red\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"0\" y1=\"" . $vb_height . "\" x2 =\"" . $vb_width . "\" y2=\"" . $vb_height . "\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . $vb_height . "\" x2=\"0\" y2=\"" . 0 . "\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <text x=\"" . $vb_width - 10 . "\" y=\"" . ($vb_height + 30) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                x[秒]
            </text>
            <text x=\"" . -20 . "\" y=\"" . -10 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                y[cm<tspan font-size=\"16\" baseline-shift=\"super\">2</tspan>]
            </text>";

        $questions = [
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2] mb-4\">
                            {$q_common}
                            <p>AB = {$AB} cm、AD = {$AD} cm で、P が AB 上にいるとき、\(y\) を \(x\) の式で表せ。</p>
                        </div>",
                'a_type' => 2,
                'a' => "y={$S1_str}",
                'e_type' => 8,
                'e' => "<p>
                            \(\mathrm{AP} = {$AP1_str}x \,\mathrm{cm}\) なので、
                            \(\displaystyle y = \\frac{1}{\,2\,}\mathrm{AD} \\times \mathrm{AP} 
                                = \\frac{1}{\,2\,} \\times {$AD} \\times {$AP1_str}x = {$S1_str} \,\mathrm{cm^2}\).
                        </p>
                        ",
            ],
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2] mb-4\">
                            {$q_common}
                            <p>AB = {$AB} cm、AD = {$AD} cm で、P が BC 上にいるとき、\(y\) を \(x\) の式で表せ。</p>
                        </div>",
                'a_type' => 2,
                'a' => "y={$S2_str}",
                'e_type' => 8,
                'e' => "
                    <div class=\"leading-[2] mb-4\">
                        <p>点 P が BC 上にいるとき、底辺 AD および高さ AB は一定である。</p>
                        <p>
                            \(\displaystyle y = \\frac{1}{\,2\,}\mathrm{AD} \\times \mathrm{AB} 
                                = \\frac{1}{\,2\,} \\times {$AD} \\times {$AB} = {$S2_str} \,\mathrm{cm^2}\).
                        </p>
                    </div>",
            ],
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2] mb-4\">
                            {$q_common}
                            <p>AB = {$AB} cm、AD = {$AD} cm で、P が CD 上にいるとき、\(y\) を \(x\) の式で表せ。</p>
                        </div>",
                'a_type' => 2,
                'a' => "y={$S3_str}",
                'e_type' => 8,
                'e' => "
                    <div class=\"leading-[2] mb-4\">
                        <p>\(\mathrm{DP = (AB + BC + CD)} - {$vp}\,x = (" . ($AB * 2 + $AD) . " - {$vp}\,x) \,\mathrm{cm}\) なので、</p>
                        $$
                            y = \\frac{1}{\,2\,}\mathrm{AD} \\times \mathrm{DP} 
                                = \\frac{1}{\,2\,} \\times {$AD} \\times (" . ($AB * 2 + $AD) . " - {$vp}\,x) =  \\left({$S3_str} \\right) \,\mathrm{cm^2}.
                        $$
                    </div>",
            ],
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2] mb-4\">
                            {$q_common}
                            <p>AB = {$AB} cm、AD = {$AD} cm のとき、\(x\) の変域を求めよ。</p>
                        </div>",
                'a_type' => 2,
                'a' => "0 \leqq x \leqq {$x_max_str}",
                'e_type' => 3,
                'e' => "
                    <div class=\"leading-[3] mb-4\">
                        <p>点 P が動ける道のり（A → B → C → D）は AB + BC + CD = " . $AB*2 + $AD . " cm なので、</p>
                        <p>
                            点 P が点 D に着くまでにかかる時間は、\(\displaystyle " . $AB*2 + $AD . " \\div {$vp} = {$x_max_str}\) 秒。
                            よって、変域は \(\displaystyle 0 \leqq x \leqq {$x_max_str}\).
                        </p>
                    </div>",
            ],
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2] mb-4\">
                            {$q_common}
                            <p>AB = {$AB} cm、AD = {$AD} cm のとき、\(x,\,y\) の関係をグラフに描きなさい。</p>
                        </div>",
                'a_type' => 8,
                'a' => "",
                'e_type' => 3,
                'e' => "
                    <div class=\"leading-[3] mb-4\">
                        <p>点 P が点 B に到着する時間は、\(\displaystyle " . $AB . " \,\mathrm{[cm]} \\div {$vp} \,\mathrm{[cm/s]} = " . $this->fracnum_to_str($AB, $vp, "", 1) . "\) 秒。</p>
                        <p>点 P が点 C に到着する時間は、\(\displaystyle ({$AB} + {$AD}) \,\mathrm{[cm]} \\div {$vp} \,\mathrm{[cm/s]} = " . $this->fracnum_to_str($AB + $AD, $vp, "", 1) . "\) 秒。</p>
                        <p>点 P が点 D に到着する時間は、\(\displaystyle ({$AB} + {$AD} + {$AB}) \,\mathrm{[cm]} \\div {$vp} \,\mathrm{[cm/s]} = " . $this->fracnum_to_str($AB * 2 + $AD, $vp, "", 1) . "\) 秒。</p>
                        <p>点 P が点 A, D にいるとき \(y=0\) であり、点 B, C の間にいるときは \(\displaystyle y={$S2_str}\) で一定である。</p>
                    </div>",
            ],

            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2] mb-4\">
                            {$q_common2}
                            <p>AB = {$AB} cm、AD = {$AD} cm で、P が AB 上にいるとき、\(y\) を \(x\) の式で表せ。</p>
                        </div>",
                'a_type' => 2,
                'a' => "y={$SS1_str}",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2]\">
                    <p>\(\mathrm{AP} = {$AP1_str}x \,\mathrm{cm}\) であり、台形の面積は（上底＋下底）× 高さ ÷ 2 で求まるので、</p>
                    <p>
                        \(\displaystyle y = \\frac{1}{\,2\,} (\mathrm{AP + DM}) \\times \mathrm{AD} 
                            = \\frac{1}{\,2\,} \\times \\left( {$AP1_str}x + {$DM_str} \\right) \\times {$AD} 
                            = \\left( {$SS1_str}\\right) \,\mathrm{cm^2} \).
                    </p>
                </div>",
            ],
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2] mb-4\">
                            {$q_common2}
                            <p>AB = {$AB} cm、AD = {$AD} cm で、P が BC 上にいるとき、\(y\) を \(x\) の式で表せ。</p>
                        </div>",
                'a_type' => 2,
                'a' => "y={$SS2_str}",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2]\">
                    <p><span class=\"bg-green-200\">□APMD</span> = □ABCD － <span class=\"bg-blue-200\">△ABP</span> － <span class=\"bg-yellow-200\">△PCM</span> と表せる。</p>
                    <p>\(\mathrm{BP} = ({$BP_str}) \,\mathrm{cm},\,\mathrm{PC} = ({$PC_str}) \,\mathrm{cm}\) であるから、</p>
                    \\[
                        \\begin{aligned}
                            y &= (\mathrm{AB \\times AD}) - \\left( \\frac{1}{\,2\,} \mathrm{AB \\times BP} \\right) - \\left( \\frac{1}{\,2\,} \mathrm{PC \\times CM} \\right) \\\\
                                &= ({$AB} \\times {$AD}) - \\left\{ \\frac{1}{\,2\,} \\times {$AB} ({$BP_str}) \\right\} - \\left\{ \\frac{1}{\,2\,} \\times ({$PC_str}) \\times {$CM_str} \\right\} \\\\
                                &= {$SS2_str}
                        \\end{aligned}
                    \\]
                </div>",
            ],
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2] mb-4\">
                            {$q_common2}
                            <p>AB = {$AB} cm、AD = {$AD} cm のとき、\(x\) の変域を求めよ。</p>
                        </div>",
                'a_type' => 2,
                'a' => "0 \leqq x \leqq {$x_max_str2}",
                'e_type' => 3,
                'e' => "
                    <div class=\"leading-[3] mb-4\">
                        <p>点 P が動ける道のり（A → B → C）は AB + BC = " . $AB + $AD . " cm なので、</p>
                        <p>
                            点 P が点 C に着くまでにかかる時間は、\(\displaystyle " . $AB + $AD . " \\div {$vp} = {$x_max_str2}\) 秒。
                            よって、変域は \(\displaystyle 0 \leqq x \leqq {$x_max_str2}\).
                        </p>
                    </div>",
            ],
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2] mb-4\">
                            {$q_common2}
                            <p>AB = {$AB} cm、AD = {$AD} cm のとき、\(x,\,y\) の関係をグラフに描きなさい。</p>
                        </div>",
                'a_type' => 8,
                'a' => "",
                'e_type' => 3,
                'e' => "
                    <div class=\"leading-[3] mb-4\">
                        <p>点 P が点 B に到着する時間は、\(\displaystyle " . $AB . " \,\mathrm{[cm]} \\div {$vp} \,\mathrm{[cm/s]} = " . $this->fracnum_to_str($AB, $vp, "", 1) . "\) 秒。</p>
                        <p>点 P が点 C に到着する時間は、\(\displaystyle ({$AB} + {$AD}) \,\mathrm{[cm]} \\div {$vp} \,\mathrm{[cm/s]} = " . $this->fracnum_to_str($AB + $AD, $vp, "", 1) . "\) 秒。</p>
                        <p>
                            点 P が点 B と一致するとき、
                            \(\displaystyle y = \\frac{1}{\,2\,}(\mathrm{AB + DM}) \\times \mathrm{AD}
                                = \\frac{1}{\,2\,} \\left({$AB} + {$CM_str} \\right) \\times {$AD}
                                = {$S_ABMD_str} \mathrm{[cm^2]}.\)
                        </p>
                        <p>
                            また、点 P が点 C と一致するときは、□APMD = △ACD = □ABCD ÷ 2 であるから、</p>
                            \(\displaystyle y = \\frac{\,\mathrm{AB \\times AD}\,}{2}
                                = \\frac{\,\mathrm{{$AB} \\times {$AD}}\,}{2}
                                = {$S_ACD_str} \mathrm{[cm^2]}.\)
                            よって、点 P が点 B に着くときは
                        </p>
                        <p>
                            \(\displaystyle (x,\,y) = \\left( " . $this->fracnum_to_str($AB, $vp, "", 1) . " ,\, {$S_ABMD_str} \\right) \).
                            点 P が点 C に着くときは
                            \(\displaystyle (x,\,y) = \\left( " . $this->fracnum_to_str($AB + $AD, $vp, "", 1) . " ,\, {$S_ACD_str} \\right) \).                            
                        </p>
                        <p>AB 間、BC 間ではそれぞれ \(y\) は \(x\) の一次関数的に変化するので(※)、</p>
                        <p>点 A での \( (0,\,0) \) と先述の座標を直線で結べばよい。</p>
                        <p>【(※)補足】</p>
                        <p>AB 間では、□APMD = △AMD + △APM と分割できる。ここで、△AMD は時間によらず一定である。</p>
                        <p>一方、△APM は高さ(AD)が一定で、底辺(AP)が時間に比例して増加するので、全体の変化の割合も一定である。</p>
                        <p>BC 間では、□APMD = △APD + △PMD と分割できる。ここで、△APD は時間によらず一定である。</p>
                        <p>一方、△PMD は底辺(DM)が一定で、高さ(PC)が時間に比例して現象するので、全体の変化の割合も一定である。</p>
                    </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        // $q_index = 4;
        $question = $questions[$q_index];

        // 問題によって解説図を変える。
        $plot_par_e = $plot_par_a = $plot_par_q;
        $plot_con_a = $plot_con_e = "";
        //△APD：PがAB上にいるとき
        if ($q_index == 0) {
            $plot_con_e = $plot_con_q_common . "
                <circle cx=\"{$sample_Px}\" cy=\"{$sample_Py}\" r=\"5\" fill=\"blue\" />
                <text x=\"" . ($sample_Px - 30) . "\" y=\"" . ($sample_Py + 10) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"blue\" >
                    P
                </text>
                <path d=\"M {$Ax} {$Ay} L {$sample_Px} {$sample_Py} L {$Dx} {$Dy} Z\" fill=\"#00FF00A0\" fill-opacity=\"0.3\" stroke=\"black\" stroke-width=\"1\" />  
            ";
        //△APD：PがBC上にいるとき
        } elseif ($q_index == 1) {
            $plot_con_e = $plot_con_q_common . "
                <circle cx=\"{$sample_Px2}\" cy=\"{$sample_Py2}\" r=\"5\" fill=\"blue\" />
                <text x=\"" . ($sample_Px2 - 10) . "\" y=\"" . ($sample_Py2 + 30) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"blue\" >
                    P
                </text>
                <path d=\"M {$Ax} {$Ay} L {$sample_Px2} {$sample_Py2} L {$Dx} {$Dy} Z\" fill=\"#00FF00A0\" fill-opacity=\"0.3\" stroke=\"black\" stroke-width=\"1\" />  
            ";
        //△APD：PがCD上にいるとき
        } elseif ($q_index == 2) {
            $plot_con_e = $plot_con_q_common . "
                <circle cx=\"{$sample_Px3}\" cy=\"{$sample_Py3}\" r=\"5\" fill=\"blue\" />
                <text x=\"" . ($sample_Px3 + 10) . "\" y=\"" . ($sample_Py3 + 10) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"blue\" >
                    P
                </text>
                <path d=\"M {$Ax} {$Ay} L {$sample_Px3} {$sample_Py3} L {$Dx} {$Dy} Z\" fill=\"#00FF00A0\" fill-opacity=\"0.3\" stroke=\"black\" stroke-width=\"1\" />  
            ";
        //△APD：グラフ
        } elseif ($q_index == 4) {
            // 解説用のグラフ作成
            $x_block = $AB * 2 + $AD;
            $x_unit = $vb_width / ($x_block + 4);
            $xA = 0;
            $xB = $x_unit * $AB;
            $xC = $x_unit * ($AB + $AD);
            $xD = $x_unit * ($AB * 2 + $AD);
            $yA = $yD = $vb_height;
            $yB = $yC = $vb_height / 2;
            $xB_val_frac = $this->simplify_fraction($AB, $vp);
            $xB_val_text = ($xB_val_frac['denominator'] == 1)
                ? $xB_val_frac['numerator']
                : $xB_val_frac['numerator'] . "/" . $xB_val_frac['denominator'];
            $xC_val_frac = $this->simplify_fraction($AB + $AD, $vp);
            $xC_val_text = ($xC_val_frac['denominator'] == 1)
                ? $xC_val_frac['numerator']
                : $xC_val_frac['numerator'] . "/" . $xC_val_frac['denominator'];
            $xD_val_frac = $this->simplify_fraction(2*$AB + $AD, $vp);
            $xD_val_text = ($xD_val_frac['denominator'] == 1)
                ? $xD_val_frac['numerator']
                : $xD_val_frac['numerator'] . "/" . $xD_val_frac['denominator'];
            $yB_val_frac = $this->simplify_fraction($AB * $AD, 2);
            $yB_val_text = ($yB_val_frac['denominator'] == 1)
                ? $yB_val_frac['numerator']
                : $yB_val_frac['numerator'] . "/" . $yB_val_frac['denominator'];
            $plot_con_a = $plot_axis_main . "
                <!-- 関数 -->
                <path d=\"M{$xA},{$yA} L{$xB},{$yB} L{$xC},{$yC} L{$xD},{$yD} \" stroke=\"black\" stroke-width=\"2\" fill=\"none\"/>
                <line x1=\"{$xB}\" y1=\"{$yB}\" x2=\"{$xB}\" y2=\"{$yA}\" stroke=\"black\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
                <line x1=\"{$xC}\" y1=\"{$yC}\" x2=\"{$xC}\" y2=\"{$yA}\" stroke=\"black\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
                <line x1=\"{$xB}\" y1=\"{$yB}\" x2=\"{$xA}\" y2=\"{$yB}\" stroke=\"black\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
                <line x1=\"{$xC}\" y1=\"{$yC}\" x2=\"{$xA}\" y2=\"{$yC}\" stroke=\"black\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
                <text x=\"{$xB}\" y=\"" . ($vb_height + 30) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" text-anchor=\"middle\">
                    {$xB_val_text}
                </text>
                <text x=\"{$xC}\" y=\"" . ($vb_height + 30) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" text-anchor=\"middle\">
                    {$xC_val_text}
                </text>
                <text x=\"{$xD}\" y=\"" . ($vb_height + 30) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" text-anchor=\"middle\">
                    {$xD_val_text}
                </text>
                <text x=\"" . -$vb_margin / 2 . "\" y=\"{$yB}\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" text-anchor=\"middle\" dominant-baseline=\"middle\">
                    {$yB_val_text}
                </text>
            ";
        //□APMD：PがAB上にいるとき
        } elseif ($q_index == 5) {
            $plot_con_e = $plot_con_q_common . "
                <circle cx=\"{$sample_Px}\" cy=\"{$sample_Py}\" r=\"5\" fill=\"blue\" />
                <text x=\"" . ($sample_Px - 30) . "\" y=\"" . ($sample_Py + 10) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"blue\" >
                    P
                </text>
                <circle cx=\"{$Mx}\" cy=\"{$My}\" r=\"5\" fill=\"black\" />
                <text x=\"" . ($Mx - 30) . "\" y=\"" . ($My + 10) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                    M
                </text>
                <path d=\"M {$Ax} {$Ay} L {$sample_Px} {$sample_Py} L {$Mx} {$My} L{$Dx} {$Dy} Z\" fill=\"#00FF00A0\" fill-opacity=\"0.3\" stroke=\"black\" stroke-width=\"1\" />  
            ";
        //□APMD：PがBC上にいるとき
        } elseif ($q_index == 6) {
            $plot_con_e = $plot_con_q_common . "
                <circle cx=\"{$sample_Px2}\" cy=\"{$sample_Py2}\" r=\"5\" fill=\"blue\" />
                <text x=\"" . ($sample_Px2 - 10) . "\" y=\"" . ($sample_Py2 + 30) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"blue\" >
                    P
                </text>
                <circle cx=\"{$Mx}\" cy=\"{$My}\" r=\"5\" fill=\"black\" />
                <text x=\"" . ($Mx - 30) . "\" y=\"" . ($My + 10) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                    M
                </text>
                <path d=\"M {$Ax} {$Ay} L {$sample_Px2} {$sample_Py2} L {$Mx} {$My} L{$Dx} {$Dy} Z\" fill=\"#00FF00A0\" fill-opacity=\"0.5\" stroke=\"black\" stroke-width=\"1\" />  
                <path d=\"M {$Ax} {$Ay} L {$Bx} {$By} L {$sample_Px2} {$sample_Py2} Z\" fill=\"blue\" fill-opacity=\"0.1\" stroke=\"black\" stroke-width=\"1\" />  
                <path d=\"M {$Cx} {$Cy} L {$Mx} {$My} L {$sample_Px2} {$sample_Py2} Z\" fill=\"yellow\" fill-opacity=\"0.1\" stroke=\"black\" stroke-width=\"1\" />  
            ";
        //□APMD：グラフ
        } elseif ($q_index == 8) {
            // 解説用のグラフ作成
            $x_block = $AB * 2 + $AD;
            $x_unit = $vb_width / ($x_block + 4);
            $xA = 0;
            $xB = $x_unit * $AB;
            $xC = $x_unit * ($AB + $AD);
            $xD = $x_unit * ($AB * 2 + $AD);
            $yA = $yD = $vb_height;
            $yB = $vb_height * (1/3);
            $yC = $vb_height * (2/3);
            $xB_val_frac = $this->simplify_fraction($AB, $vp);
            $xB_val_text = ($xB_val_frac['denominator'] == 1)
                ? $xB_val_frac['numerator']
                : $xB_val_frac['numerator'] . "/" . $xB_val_frac['denominator'];
            $xC_val_frac = $this->simplify_fraction($AB + $AD, $vp);
            $xC_val_text = ($xC_val_frac['denominator'] == 1)
                ? $xC_val_frac['numerator']
                : $xC_val_frac['numerator'] . "/" . $xC_val_frac['denominator'];
            $yB_val_frac = $this->simplify_fraction(3 * $AB * $AD, 4);
            $yB_val_text = ($yB_val_frac['denominator'] == 1)
                ? $yB_val_frac['numerator']
                : $yB_val_frac['numerator'] . "/" . $yB_val_frac['denominator'];
            $yC_val_frac = $this->simplify_fraction($AB * $AD, 2);
            $yC_val_text = ($yC_val_frac['denominator'] == 1)
                ? $yC_val_frac['numerator']
                : $yC_val_frac['numerator'] . "/" . $yC_val_frac['denominator'];
            $plot_con_a = $plot_axis_main . "
                <!-- 関数 -->
                <path d=\"M{$xA},{$yA} L{$xB},{$yB} L{$xC},{$yC} \" stroke=\"black\" stroke-width=\"2\" fill=\"none\"/>
                <line x1=\"{$xB}\" y1=\"{$yB}\" x2=\"{$xB}\" y2=\"{$yA}\" stroke=\"black\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
                <line x1=\"{$xC}\" y1=\"{$yC}\" x2=\"{$xC}\" y2=\"{$yA}\" stroke=\"black\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
                <line x1=\"{$xB}\" y1=\"{$yB}\" x2=\"{$xA}\" y2=\"{$yB}\" stroke=\"black\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
                <line x1=\"{$xC}\" y1=\"{$yC}\" x2=\"{$xA}\" y2=\"{$yC}\" stroke=\"black\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
                <text x=\"{$xB}\" y=\"" . ($vb_height + 30) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" text-anchor=\"middle\">
                    {$xB_val_text}
                </text>
                <text x=\"{$xC}\" y=\"" . ($vb_height + 30) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" text-anchor=\"middle\">
                    {$xC_val_text}
                </text>
                <text x=\"" . -$vb_margin / 2 . "\" y=\"{$yB}\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" text-anchor=\"middle\" dominant-baseline=\"middle\">
                    {$yB_val_text}
                </text>
                <text x=\"" . -$vb_margin / 2 . "\" y=\"{$yC}\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" text-anchor=\"middle\" dominant-baseline=\"middle\">
                    {$yC_val_text}
                </text>
            ";
        } else {
        }
        return compact('question','plot_par_q','plot_con_q','plot_par_a','plot_con_a','plot_par_e','plot_con_e');
    }
    // backup
    // public function get_moving_p() {
    //     // 変数
    //     $vp = rand(1, 2);   // 点Pの速さ。
    //     $AB = $vp * rand(4, 6);  //ABの長さ。
    //     $AD = rand(2, 4); //ADの長さ。

    //     // グラフ描画用
    //     $size = 300;    //viewportの大きさ
    //     $val_size = $AB * 1.4; //実際の座標の大きさ
    //     $scale = $size / $val_size; //縮尺

    //     $p_AB = $AB*$scale;
    //     $p_AD = $AD*$scale;
    //     $Ax = -$p_AB / 2;
    //     $Ay = -$p_AD / 2;
    //     $sample_Px = $Ax + (2/3)*$p_AB;
    //     $sample_Py = $Ay; 
    //     $sample_Px2 = $Ax + (2/3)*$p_AB;
    //     $sample_Py2 = -$Ay; 
    //     $Bx = -$Ax;
    //     $By = $Ay;
    //     $Cx = $Bx;
    //     $Cy = -$By;
    //     $Dx = $Ax;
    //     $Dy = $Cy;
    //     $Mx = $Ax;
    //     $My = 0;

    //     $AM_str = $this->fracnum_to_str($AD, 2, "", 1);  //AMの長さ（解説用文字列）
    //     $AP1_str = $this->num_to_str($vp, 1, 1);    //AB上にPがあるときのAP
    //     $S1_str = $this->fracnum_to_str($vp*$AD, 4, "x", 1);   //AB上にPがあるときの面積
    //     $vp2_str = $this->num_to_str($vp, 1, 1);
    //     $S2_1_str = $this->fracnum_to_str($AD*(2*$AB + $AD), 4, "", 1);   //AC上にPがあるときの面積（１項目）
    //     $S2_2_str = $this->fracnum_to_str($AD*$vp, 4, "x", 1);   //AC上にPがあるときの面積（２項目）

    //     // プロット用パラメータ
    //     $w_full = $size;
    //     $w_half = $size / 2;

    //     $plot_par_q = [
    //         'w_full' => $w_full,
    //         'w_half' => $w_half,
    //     ];

    //     $plot_con_common = "   
    //         <rect x=\"{$Ax}\" y=\"{$Ay}\" width=\"{$p_AB}\" height=\"{$p_AD}\" stroke=\"black\" fill=\"transparent\"/>
    //         <text x=\"" . ($Ax - 20) . "\" y=\"{$Ay}\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
    //             A
    //         </text>
    //         <text x=\"" . ($Bx + 10) . "\" y=\"{$By}\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
    //             B
    //         </text>
    //         <text x=\"" . ($Cx + 10) . "\" y=\"" . ($Cy + 10) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
    //             C
    //         </text>
    //         <text x=\"" . ($Dx - 20) . "\" y=\"" . ($Dy + 10) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
    //             D
    //         </text>
    //     ";
    //     $plot_con_q = $plot_con_common . "
    //         <circle cx=\"{$sample_Px}\" cy=\"{$sample_Py}\" r=\"5\" fill=\"blue\" />
    //         <text x=\"" . ($sample_Px - 10) . "\" y=\"" . ($sample_Py + 30) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"blue\" >
    //             P
    //         </text>
    //         <text x=\"" . ($sample_Px - 30) . "\" y=\"" . ($sample_Py - 10) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"blue\" >
    //             {$vp} cm/s →
    //         </text>        
    //     ";


    //     // q：問、a：答、e：解説
    //     // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
    //     $q_common = "<p>下図の長方形 ABCD で、点 P が A → B → C → D の順に、秒速 {$vp} cm で進む。</p>
    //                     <p>また、AD の中点を M とし、P が A を出発してから \(x\) 秒後の \(\\triangle\)APM の面積を \(y\) cm\(^2\) とする。</p>";
    //     $questions = [
    //         [
    //             'q_type' => 6,
    //             'q' => "{$q_common}
    //                     <p>AB = {$AB} cm、AD = {$AD} cm で、点 P が AB 上にいるとき、\(y\) を \(x\) の式で表しなさい。</p>
    //                     ",
    //             'a_type' => 2,
    //             'a' => "y={$S1_str}",
    //             'e_type' => 6,
    //             'e' => "<p>\(\displaystyle \mathrm{AP} = {$AP1_str}x \,\mathrm{cm、AM = \\frac{\,AD\,}{2} } = {$AM_str}\,\mathrm{cm}\,なので、\)</p>
    //                     <p>\(\displaystyle y = \\frac{1}{\,2\,}\mathrm{AP} \\times \mathrm{AM} 
    //                             = \\frac{1}{\,2\,} \\times {$AP1_str}x \\times {$AM_str} = {$S1_str} \).</p>
    //                     ",
    //         ],
    //         [
    //             'q_type' => 6,
    //             'q' => "{$q_common}
    //                     <p>AB = {$AB} cm、AD = {$AD} cm で、点 P が CD 上にいるとき、\(y\) を \(x\) の式で表しなさい。</p>
    //                     ",
    //             'a_type' => 2,
    //             'a' => "y={$S2_1_str} - {$S2_2_str}",
    //             'e_type' => 6,
    //             'e' => "<p>\(\mathrm{DP = (AB + BC + CD)} - {$vp2_str}x = " . 2*$AB + $AD . " - {$vp2_str}x\,と表せる。\)</p>
    //                     <p>\(\displaystyle \mathrm{AM = \\frac{\,AD\,}{2} } = {$AM_str}\,\mathrm{cm}\,なので、\)</p>
    //                     <p>\(\displaystyle y = \\frac{1}{\,2\,}\mathrm{AM} \\times \mathrm{DP} 
    //                             = \\frac{1}{\,2\,} \\times {$AM_str} \\times (" . (2*$AB + $AD) . " - {$vp2_str}x) = {$S2_1_str} - {$S2_2_str} \).</p>
    //                     ",
    //         ],
    //     ];
    //     $q_index = rand(0,count($questions)-1);
    //     $question = $questions[$q_index];

    //     // 問題によって解説図を変える。
    //     $plot_par_e = $plot_par_q;
    //     $plot_con_e = $plot_con_common . "
    //         <text x=\"" . ($Mx - 25) . "\" y=\"" . ($My + 10) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
    //             M
    //         </text>
    //     ";
    //     //PがAB上にいるとき
    //     if ($q_index == 0) {
    //         $plot_con_e .= "
    //             <circle cx=\"{$sample_Px}\" cy=\"{$sample_Py}\" r=\"5\" fill=\"blue\" />
    //             <text x=\"" . ($sample_Px - 10) . "\" y=\"" . ($sample_Py - 10) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"blue\" >
    //                 P
    //             </text>
    //             <path d=\"M {$Ax} {$Ay} L {$sample_Px} {$sample_Py} L {$Mx} {$My} Z\" fill=\"#00FF00A0\" stroke=\"black\" stroke-width=\"1\" />  
    //         ";
    //     //PがCD上にいるとき
    //     } else {
    //         $plot_con_e .= "
    //             <circle cx=\"{$sample_Px2}\" cy=\"{$sample_Py2}\" r=\"5\" fill=\"blue\" />
    //             <text x=\"" . ($sample_Px2 - 10) . "\" y=\"" . ($sample_Py2 - 10) . "\" font-weight=\"bold\" font-size=\"22\" fill=\"blue\" >
    //                 P
    //             </text>
    //             <path d=\"M {$Ax} {$Ay} L {$sample_Px2} {$sample_Py2} L {$Mx} {$My} Z\" fill=\"#00FF00A0\" stroke=\"black\" stroke-width=\"1\" />  
    //         ";
    //     }

    //     return compact('question','plot_par_q','plot_con_q','plot_par_e','plot_con_e');
    // }

    // 四分位数と箱ひげ図
    public function data_analysisJ2() {
        $unitname = "四分位数と箱ひげ図";
        $result = $this->get_data_analysisJ2();
        $question = $result['question'];
        $plot_par_q = $result['plot_par_q'];
        $plot_con_q = $result['plot_con_q'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q'));
    }
    public function get_data_analysisJ2() {
        /***** 理科の点数データ *****/
        $data1_num = rand(6, 9);  // データ数６～９の数値群を作る
        // $data1_num = 8;
        for ($i = 0; $i < $data1_num; $i++) {
            $data1[$i] = rand(10, 99);
        }
        sort($data1);   // 小さい順に並び替え
        $data1_str = "";
        for ($i = 0; $i < $data1_num; $i++) {
            $data1_str .= $data1[$i] . ", ";
        }
        $data1_str = substr($data1_str, 0, mb_strlen($data1_str) - 2);
        $d1_min = min($data1);
        $d1_max = max($data1);

        /***** 中央値と四分位数 *****/
        $data1_str_e = "";
        // データ数が偶数
        if ($data1_num % 2 == 0) {
            $num_half = $data1_num / 2;   // 中央値を除いたデータの半数
            $median = ($data1[$num_half - 1] + $data1[$num_half]) / 2;    // 中央値
            // 中央値を除いた半数のデータ数が偶数
            if($num_half % 2 == 0) {
                $q1_fst_idx = $data1_num * (1/4) - 1;
                $q3_fst_idx = $data1_num * (3/4) - 1;
                $q1 = ($data1[$q1_fst_idx] + $data1[$q1_fst_idx + 1]) / 2;    // 第１四分位数
                $q3 = ($data1[$q3_fst_idx] + $data1[$q3_fst_idx + 1]) / 2;    // 第３四分位数
                // 解説用文字列
                $data1_str_e .= "<p class=\"flex items-center justify-center gap-2 text-2xl my-4\">";
                for($i = 0; $i < $data1_num; $i++) {
                    $data1_str_e .= $data1[$i];
                    if (($i == $num_half - 1) || ($i == $q1_fst_idx) || ($i == $q3_fst_idx)) {
                        $data1_str_e .= "<span class=\"h-8 border-l-2 border-black\"></span>";
                    } else {
                        $data1_str_e .= ", ";
                    }
                }
                $data1_str_e = substr($data1_str_e, 0, mb_strlen($data1_str_e) - 2) . "</p>";
                $e1 = "<p class=\"mb-4\">第１四分位数は、前半部分の中央値なので、\(\displaystyle \\frac{\," . $data1[$q1_fst_idx] . " + " . $data1[$q1_fst_idx + 1] . "\,}{2} = {$q1}\)</p>";
                $e3 = "<p class=\"mb-4\">第３四分位数は、後半部分の中央値なので、\(\displaystyle \\frac{\," . $data1[$q3_fst_idx] . " + " . $data1[$q3_fst_idx + 1] . "\,}{2} = {$q3}\)</p>";
            // 中央値を除いた半数のデータ数が奇数
            } else {
                $q1_idx = ($data1_num * (1/2) - 1) / 2;
                $q3_idx = ($data1_num * (3/2) - 1) / 2;
                $q1 = $data1[$q1_idx];
                $q3 = $data1[$q3_idx];
                // 解説用文字列
                $data1_str_e .= "<p class=\"flex items-center justify-center gap-2 text-2xl my-4\">";
                for($i = 0; $i < $data1_num; $i++) {
                    // 第１，第３四分位数は○で囲む
                    if (($i == $q1_idx) || ($i == $q3_idx)) {
                        $data1_str_e .= "<span class=\"inline-flex items-center justify-center w-8 h-8 rounded-full border border-black\">" . $data1[$i] . ",</span>";
                    // 中央値のところに縦線を引く
                    } elseif ($i == ($num_half - 1)) {
                        $data1_str_e .= $data1[$i] . "<span class=\"h-8 border-l-2 border-black\"></span>";
                    } else {
                        $data1_str_e .= $data1[$i] . ", ";
                    }
                }
                $data1_str_e = substr($data1_str_e, 0, mb_strlen($data1_str_e) - 2) . "</p>";
                $e1 = "<p>第１四分位数は、前半部分の中央値である {$q1} である。</p>";
                $e3 = "<p>第３四分位数は、後半部分の中央値である {$q3} である。</p>";
            }
        // データ数が奇数
        } else {
            $num_half = ($data1_num - 1) / 2;   // 中央値を除いたデータの半数
            $median = $data1[$num_half];    // 中央値
            // 中央値を除いた半数のデータ数が偶数
            if(($num_half) % 2 == 0) {
                $q1_fst_idx = ($data1_num - 1) * (1/4) - 1;
                $q3_fst_idx = ($data1_num - 1) * (3/4);
                $q1 = ($data1[$q1_fst_idx] + $data1[$q1_fst_idx + 1]) / 2;    // 第１四分位数
                $q3 = ($data1[$q3_fst_idx] + $data1[$q3_fst_idx + 1]) / 2;    // 第３四分位数
                // 解説用文字列
                $data1_str_e .= "<p class=\"flex items-center justify-center gap-2 text-2xl my-4\">";
                for($i = 0; $i < $data1_num; $i++) {
                    // 中央値は○で囲む
                    if ($i == ($data1_num - 1) / 2) {
                        $data1_str_e .= "<span class=\"inline-flex items-center justify-center w-8 h-8 rounded-full border border-black\">" . $data1[$i] . ",</span>";
                    // 第１，第３四分位数は縦線を引く
                    } elseif (($i == $q1_fst_idx) || ($i == $q3_fst_idx)) {
                        $data1_str_e .= $data1[$i] . "<span class=\"h-8 border-l-2 border-black\"></span>";
                    } else {
                        $data1_str_e .= $data1[$i] . ", ";
                    }
                }
                $data1_str_e = substr($data1_str_e, 0, mb_strlen($data1_str_e) - 2) . "</p>";
                $e1 = "<p class=\"mb-4\">第１四分位数は、前半部分の中央値なので、\(\displaystyle \\frac{\," . $data1[$q1_fst_idx] . " + " . $data1[$q1_fst_idx + 1] . "\,}{2} = {$q1}\)</p>";
                $e3 = "<p class=\"mb-4\">第３四分位数は、後半部分の中央値なので、\(\displaystyle \\frac{\," . $data1[$q3_fst_idx] . " + " . $data1[$q3_fst_idx + 1] . "\,}{2} = {$q3}\)</p>";
            // 中央値を除いた半数のデータ数が奇数
            } else {
                $q1_idx = ($num_half - 1) / 2;
                $q1 = $data1[$q1_idx];
                $q3_idx = $num_half + ($num_half + 1) / 2;
                $q3 = $data1[$q3_idx];
                // 解説用文字列
                $data1_str_e .= "<p class=\"flex items-center justify-center gap-2 text-2xl my-4\">";
                for($i = 0; $i < $data1_num; $i++) {
                    // 中央値、第１，第３四分位数は○で囲む
                    if (($i == $num_half) || ($i == $q1_idx) || ($i == $q3_idx)) {
                        $data1_str_e .= "<span class=\"inline-flex items-center justify-center w-8 h-8 rounded-full border border-black\">" . $data1[$i] . ",</span>";
                    } else {
                        $data1_str_e .= $data1[$i] . ", ";
                    }
                }
                $data1_str_e = substr($data1_str_e, 0, mb_strlen($data1_str_e) - 2) . "</p>";
                $e1 = "<p>第１四分位数は、前半部分の中央値である {$q1} である。</p>";
                $e3 = "<p>第３四分位数は、後半部分の中央値である {$q3} である。</p>";
            }
        }

        // 問６．点数が中央値の生徒の存在について
        $e6 = "<p>箱ひげ図より、{$median} 点は中央値である。データ数が奇数の場合は、ちょうど真ん中の生徒の点数が中央値になる。</p>";
        if ($data1_num % 2 == 0) {
            $e6 .= "<p>しかし、ここではデータ数が偶数なので、{$num_half} 番目と " . $num_half + 1 . " 番目の生徒の点数の平均値が中央値になる。</p>
                    <p>この平均値が {$median} になる場合も考えられるが、この箱ひげ図からでは必ず存在するとは言えない。</p>";
            $a6 = "いえない";
        } else {
            $e6 .= "<p>ここではデータ数が奇数であり、" . $num_half + 1 . " 番目の生徒の点数が中央値（{$median} 点）になる。</p>";
            $a6 = "いえる";
        }


        /***** 箱ひげ図 *****/
        // グラフの最大値取得
        $plot_max = 100;
        $n_split = $plot_max;    // グラフの分割数

        // グラフ描画用
        $width = 700;    //viewportの大きさ
        $h_unit = 30;   // 帯グラフ１段分の高さ
        $height = $h_unit * 4;
        $w_margin = 50;

        $w_unit = ($width - 2 * $w_margin) / $n_split;

        $plot_par_q = [
            'vb_width' => $width,
            'vb_height' => $height,
            'vb_xfrom' => -$w_margin,
            'vb_yfrom' => -$h_unit,
        ];

        // 帯を作る
        $plot_con_q = "";
        // 外枠
        $plot_con_q .= "<rect x=\"0\" y=\"" . 0 . "\" width=\"" . $width - 2 * $w_margin . "\" height=\"" . $h_unit * 2 . "\" fill=\"transparent\" stroke=\"black\" stroke-width=\"0.2\"/>";
        // 区切り線を引く（背景）
        for ($i = 0; $i <= $n_split; $i++) {
            $plot_con_q .= "<line x1=\"" . $i*$w_unit . "\" y1=\"" . 0 . "\" x2 =\"" . $i*$w_unit . "\" y2=\"" . $h_unit * 2 . "\" stroke=\"black\" stroke-width=\"0.2\"/>";
        }
        // 箱ひげ図
        $px_min = $w_unit * $d1_min;
        $px_q1 = $w_unit * $q1;
        $px_median = $w_unit * $median;
        $px_q3 = $w_unit * $q3;
        $px_max = $w_unit * $d1_max;
        $plot_con_q .= "
            <!-- ひげ -->
            <line x1=\"{$px_min}\" y1=\"" . $h_unit * (3/4) . "\" x2 =\"{$px_min}\" y2=\"" . $h_unit * (5/4) . "\" stroke=\"black\" stroke-width=\"2\"/>
            <text x=\"" . $px_min - 10 . "\" y=\"" . $h_unit * (4/2) . "\" font-weight=\"bold\" font-size=\"16\" >{$d1_min}</text>
            <line x1=\"{$px_max}\" y1=\"" . $h_unit * (3/4) . "\" x2 =\"{$px_max}\" y2=\"" . $h_unit * (5/4) . "\" stroke=\"black\" stroke-width=\"2\"/>
            <text x=\"" . $px_max - 10 . "\" y=\"" . $h_unit * (4/2) . "\" font-weight=\"bold\" font-size=\"16\" >{$d1_max}</text>
            <line x1=\"{$px_min}\" y1=\"" . $h_unit . "\" x2 =\"{$px_max}\" y2=\"" . $h_unit . "\" stroke=\"black\" stroke-width=\"2\"/>

            <!-- 箱 -->
            <rect x=\"{$px_q1}\" y=\"" . $h_unit * (1/2) . "\" width=\"" . $px_q3 - $px_q1 . "\" height=\"" . $h_unit . "\" fill=\"white\" stroke=\"black\" stroke-width=\"2\"/>
            <line x1=\"{$px_median}\" y1=\"" . $h_unit * (1/2) . "\" x2 =\"{$px_median}\" y2=\"" . $h_unit * (3/2) . "\" stroke=\"black\" stroke-width=\"2\"/>
            <text x=\"" . $px_q1 - 10 . "\" y=\"" . $h_unit * (1/4) . "\" font-weight=\"bold\" font-size=\"16\" >{$q1}</text>
            <text x=\"" . $px_median - 10 . "\" y=\"" . $h_unit * (4/2) . "\" font-weight=\"bold\" font-size=\"16\" >{$median}</text>
            <text x=\"" . $px_q3 - 10 . "\" y=\"" . $h_unit * (1/4) . "\" font-weight=\"bold\" font-size=\"16\" >{$q3}</text>
        ";

        $questions = [
            [
                'q_no' => 1,
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">以下のデータは、{$data1_num} 人の生徒が受けた理科のテストの点数である。</p>
                        <p class=\"text-2xl mt-4\">{$data1_str}</p>
                        <p class=\"text-xl mt-4\">第１四分位数を答えなさい。</p>",
                'a_type' => 2,
                'a' => "{$q1}",
                'e_type' => 3,
                'e' => "<div class=\"text-xl leading-[2]\">{$data1_str_e}{$e1}</div>",
            ],
            [
                'q_no' => 2,
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">以下のデータは、{$data1_num} 人の生徒が受けた理科のテストの点数である。</p>
                        <p class=\"text-2xl mt-4\">{$data1_str}</p>
                        <p class=\"text-xl mt-4\">第３四分位数を答えなさい。</p>",
                'a_type' => 2,
                'a' => "{$q3}",
                'e_type' => 3,
                'e' => "<div class=\"text-xl leading-[2]\">{$data1_str_e}{$e3}</div>",
            ],
            [
                'q_no' => 3,
                'q_type' => 3,
                'q' => "<p class=\"text-xl mt-4\">以下のデータは、{$data1_num} 人の生徒が受けた理科のテストの点数である。</p>
                        <p class=\"text-2xl mt-4\">{$data1_str}</p>
                        <p class=\"text-xl mt-4\">四分位範囲を求めなさい。</p>",
                'a_type' => 2,
                'a' => $q3 - $q1,
                'e_type' => 3,
                'e' => "<div class=\"text-xl leading-[2]\">
                        {$data1_str_e}{$e1}{$e3}
                        <p>よって四分位範囲は、\({$q3} - {$q1} = " . $q3 - $q1 . "\)</p>
                    </div>",
            ],
            [
                'q_no' => 4,
                'q_type' => 8,
                'q' => "
                    <div class=\"text-xl leading-[2]\">
                        <p>以下の箱ひげ図は、{$data1_num} 人の生徒が受けた理科のテストの</p>
                        <p>点数をまとめたものです。四分位範囲を求めなさい。</p>",
                'a_type' => 2,
                'a' => $q3 - $q1,
                'e_type' => 3,
                'e' => "
                    <div class=\"text-xl leading-[2]\">
                        <p>図より、第１四分位数は {$q1}、第３四分位数は {$q3} である。
                        <p>よって四分位範囲は、\({$q3} - {$q1} = " . $q3 - $q1 . "\)</p>
                    </div>",
            ],
            [
                'q_no' => 5,
                'q_type' => 8,
                'q' => "
                    <div class=\"text-xl leading-[2]\">
                        <p>以下の箱ひげ図は、{$data1_num} 人の生徒が受けた理科のテストの</p>
                        <p>点数をまとめたものです。これらの点数の範囲を求めなさい。</p>",
                'a_type' => 2,
                'a' => $d1_max - $d1_min,
                'e_type' => 3,
                'e' => "
                    <div class=\"text-xl leading-[2]\">
                        <p>箱ひげ図より、最大値は {$d1_max}、最小値は {$d1_min} である。</p>
                        <p>よって範囲は、\({$d1_max} - {$d1_min} = " . $d1_max - $d1_min . "\)</p>
                    </div>",
            ],
            [
                'q_no' => 6,
                'q_type' => 8,
                'q' => "
                    <div class=\"text-xl leading-[2]\">
                        <p>以下の箱ひげ図は、{$data1_num} 人の生徒が受けた理科のテストの</p>
                        <p>点数をまとめたものです。{$median} 点の生徒は必ず存在すると言えるか。</p>
                        <p>なお、点数は整数値とは限らないものとする。</p>",
                'a_type' => 2,
                'a' => $a6,
                'e_type' => 3,
                'e' => "
                    <div class=\"text-xl leading-[2]\">
                        {$e6}
                    </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question','plot_par_q','plot_con_q');
    }

    // 箱ひげ図の解釈
    public function box_plot() {
        $unitname = "☆箱ひげ図の解釈";
        $result = $this->get_box_plot();
        $question = $result['question'];
        $plot_par_q = $result['plot_par_q'];
        $plot_con_q = $result['plot_con_q'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q'));
    }
    public function get_box_plot() {
        /***** 理科の点数データ *****/
        $data1_num = 8 + 2 * rand(0, 1);  // データ数8または10の数値群を作る
        for ($i = 0; $i < $data1_num; $i++) {
            $data1[$i] = rand(10, 99);
        }
        sort($data1);   // 小さい順に並び替え
        $d1_min = min($data1);
        $d1_max = max($data1);

        /***** 中央値と四分位数 *****/
        // $data1_str_e = $data1_str_e_m_to_q3 = $x_str_e = "";
        // 列挙する数値や文字列の準備
        $data1_str_e = $x_str_e
            = $data1_str_e2
            = "<p class=\"flex items-center justify-center gap-6 text-2xl my-4\">";

        $num_half = $data1_num / 2;   // 中央値を除いたデータの半数
        $median = ($data1[$num_half - 1] + $data1[$num_half]) / 2;    // 中央値

        // データ数が8
        if ($data1_num == 8) {
            $separate_idx = [1, 3, 5];  // 区切り線を入れる直前の位置
            $q1_fst_idx = $data1_num * (1/4) - 1;
            $q3_fst_idx = $data1_num * (3/4) - 1;
            $q1 = ($data1[$q1_fst_idx] + $data1[$q1_fst_idx + 1]) / 2;    // 第１四分位数
            $q3 = ($data1[$q3_fst_idx] + $data1[$q3_fst_idx + 1]) / 2;    // 第３四分位数

            /***** 列挙する数値や文字列の設定 *****/
            $val_idx = [0, 7];  // 値をそのまま表示する位置
            // x5～x7 = q3 としたとき、q1 <= x4 を満たすかで分岐
            $flg_q1x4 = $q1 <= (2 * $median - $q3);
            if ($flg_q1x4) {
                $q3_idx = [4, 5, 6];    // q3 の値を表示する位置
            } else {
                $q3_idx = [5, 6];
            }

            // 列挙する数値や文字列を付け足す
            for($i = 0; $i < $data1_num; $i++) {
                $x_str_e .= "\(x_{" . $i + 1 . "}\)";
                /***** 箱ひげ図から読み取れる値は具体的に表示 *****/
                // 値をそのまま表示
                if (in_array($i, $val_idx)) {
                    $data1_str_e .= $data1[$i];
                    $data1_str_e2 .= $data1[$i];
                } elseif (in_array($i, $q3_idx)) {
                    $data1_str_e .= "\(x_{" . $i + 1 . "}\)";
                    $data1_str_e2 .= $q3;
                } elseif ($flg_q1x4 && $i == 3) {
                    $data1_str_e .= "\(x_{{" . $i + 1 . "}}\)";
                    $data1_str_e2 .= 2 * $median - $q3;
                } else {
                    $data1_str_e .= "\(x_{" . $i + 1 . "}\)";
                    $data1_str_e2 .= "\(x_{" . $i + 1 . "}\)";
                }
                /***** 区切り線 *****/
                if (in_array($i, $separate_idx)) {
                    $x_str_e .= "<span class=\"h-8 border-l-2 border-black\"></span>";
                    $data1_str_e .= "<span class=\"h-8 border-l-2 border-black\"></span>";
                    $data1_str_e2 .= "<span class=\"h-8 border-l-2 border-black\"></span>";
                } else {
                    $x_str_e .= " ";
                    $data1_str_e .= " ";
                    $data1_str_e2 .= " ";
                }
            }
            $each_exp = "
                <p>中央値は {$num_half} 番目の生徒と " . $num_half + 1 . " 番目の生徒の点数の平均値であり、</p>
                <p>第３四分位数は " . $q3_fst_idx + 1 . " 番目の生徒と " . $q3_fst_idx + 2 . " 番目の生徒の点数の平均値であるから、</p>
                $$
                    \\frac{\,x_{" . $num_half . "} + x_{" . $num_half + 1 . "}\,}{2} = {$median},\,\,\,
                    \\frac{\,x_{" . $q3_fst_idx + 1 . "} + x_{" . $q3_fst_idx + 2 . "}\,}{2} = {$q3}
                $$
                <p>が成り立つ。２つ目の式を満たす例として、\(x_{" . $q3_fst_idx + 1 . "} = x_{" . $q3_fst_idx + 2 . "} = {$q3}\) が考えられる。</p>
                <p>また、１つ目の式に \(x_{" . $num_half + 1 . "} = {$q3}\) を代入すると \(x_{{$num_half}} = " . 2 * $median - $q3 . "\) が求まるが、これは</p>
                <p>つまり \(x_{{$num_half}} = " . 2 * $median - $q3 . "\) ならば、\(x_{" . $num_half + 1 . "}\) も第３四分位数と同値になることを意味する。</p>
            ";
            if ($flg_q1x4) {
                $a5 = $data1_num - ($q3_fst_idx - 1);
                $each_exp .= "
                    <p>箱ひげ図より、第１四分位数は \({$q1}\) であり、\({$q1} \leqq x_{{$num_half}}\) という前提とも矛盾しない。</p>
                    <p>よって、\(x_{" . $num_half + 1 . "}\,～\,x_{" . $q3_fst_idx + 2 . "}\) がすべて {$q3} 点である可能性があり、次のようになる。</p>
                    {$data1_str_e2}
                    <p>この場合は {$q3} 点以上の生徒が {$a5} 人いる。</p>
                ";
            } else {
                $a5 = $data1_num - $q3_fst_idx;
                $each_exp .= "
                    <p>しかし、箱ひげ図より第１四分位数は \({$q1}\) であり、\({$q1} \leqq x_{{$num_half}}\) という前提と矛盾する。</p>
                    <p>よって、\(x_{" . $num_half + 1 . "} \\neq {$q3} \)。ただし、次のように \(x_{" . $q3_fst_idx + 1 . "} = x_{" . $q3_fst_idx + 2 . "} = {$q3}\) は考えられる。</p>
                    {$data1_str_e2}
                    <p>この場合は {$q3} 点以上の生徒が {$a5} 人いる。</p>
                ";
            }
        // データ数が10
        } elseif ($data1_num == 10) {
            $separate_idx = [4];  // 区切り線を入れる直前の位置
            $q1_idx = ($data1_num * (1/2) - 1) / 2;
            $q3_idx = ($data1_num * (3/2) - 1) / 2;
            $q1 = $data1[$q1_idx];
            $q3 = $data1[$q3_idx];
            $q1_fst_idx = $data1_num * (1/4) - 1;
            $q3_fst_idx = $data1_num * (3/4) - 1;

            /***** 列挙する数値や文字列の設定 *****/
            $val_idx = [0, 2, 7, 9];  // 値をそのまま表示する位置
            // x6～x9 = q3 としたとき、q1 < x5 を満たすかで分岐
            $flg_x6x9 = $q1 <= (2 * $median - $q3);
            if ($flg_x6x9) {
                $q3_idx = [5, 6, 7];    // q3 の値を表示する位置
            } else {
                $q3_idx = [6, 7];
            }

            // 列挙する数値や文字列を付け足す
            for($i = 0; $i < $data1_num; $i++) {
                $x_str_e .= "\(x_{{" . $i + 1 . "}}\)";
                /***** 箱ひげ図から読み取れる値は具体的に表示 *****/
                // 値をそのまま表示
                if (in_array($i, $val_idx)) {
                    $data1_str_e .= $data1[$i];
                    $data1_str_e2 .= $data1[$i];
                } elseif (in_array($i, $q3_idx)) {
                    $data1_str_e .= "\(x_{{" . $i + 1 . "}}\)";
                    $data1_str_e2 .= $q3;
                } elseif ($flg_x6x9 && $i == 4) {
                    $data1_str_e .= "\(x_{{" . $i + 1 . "}}\)";
                    $data1_str_e2 .= 2 * $median - $q3;
                } else {
                    $data1_str_e .= "\(x_{{" . $i + 1 . "}}\)";
                    $data1_str_e2 .= "\(x_{{" . $i + 1 . "}}\)";
                }
                /***** 区切り線 *****/
                if (in_array($i, $separate_idx)) {
                    $x_str_e .= "<span class=\"h-8 border-l-2 border-black\"></span>";
                    $data1_str_e .= "<span class=\"h-8 border-l-2 border-black\"></span>";
                    $data1_str_e2 .= "<span class=\"h-8 border-l-2 border-black\"></span>";
                } else {
                    $x_str_e .= " ";
                    $data1_str_e .= " ";
                    $data1_str_e2 .= " ";
                }
            }
            $each_exp = "
                <p>中央値は {$num_half} 番目の生徒と " . $num_half + 1 . " 番目の生徒の点数の平均値であるから、</p>
                $$
                    \\frac{\,x_{" . $num_half . "} + x_{" . $num_half + 1 . "}\,}{2} = {$median}
                $$
                <p>さて、この式に \(x_{" . $num_half + 1 . "} = {$q3}\) を代入すると \(x_{{$num_half}} = " . 2 * $median - $q3 . "\) が求まるが、これは</p>
                <p>つまり \(x_{{$num_half}} = " . 2 * $median - $q3 . "\) ならば、\(x_{" . $num_half + 1 . "}\) も第３四分位数と同値になることを意味する。</p>
            ";
            if ($flg_x6x9) {
                $a5 = $data1_num - ($num_half + 1) + 1;
                $each_exp .= "
                    <p>箱ひげ図より、第１四分位数は \({$q1}\) であり、\({$q1} \leqq x_{{$num_half}}\) という前提とも矛盾しない。</p>
                    <p>よって、\(x_{" . $num_half + 1 . "}\,～\,x_{" . $data1_num - 2 . "}\) がすべて {$q3} 点である可能性があり、次のようになる。</p>
                    {$data1_str_e2}
                    <p>\({$q3} \leqq x_9\) なので、この場合は {$q3} 点以上の生徒が {$a5} 人いる。</p>
                ";
            } else {
                $a5 = $data1_num - ($num_half + 1);
                $each_exp .= "
                    <p>しかし、箱ひげ図より第１四分位数は \({$q1}\) であり、\({$q1} \leqq x_{{$num_half}}\) という前提と矛盾する。</p>
                    <p>よって、\(x_{" . $num_half + 1 . "} \\neq {$q3} \)。ただし、次のように \(x_{" . $num_half + 2 . "} = {$q3}\) は考えられる。</p>
                    {$data1_str_e2}
                    <p>\({$q3} \leqq x_9\) なので、この場合は {$q3} 点以上の生徒が {$a5} 人いる。</p>
                ";
            }
        }
        /***** 箱ひげ図 *****/
        // グラフの最大値取得
        $plot_max = 100;
        $n_split = $plot_max;    // グラフの分割数

        // グラフ描画用
        $width = 700;    //viewportの大きさ
        $h_unit = 30;   // 帯グラフ１段分の高さ
        $height = $h_unit * 4;
        $w_margin = 50;

        $w_unit = ($width - 2 * $w_margin) / $n_split;

        $plot_par_q = [
            'vb_width' => $width,
            'vb_height' => $height,
            'vb_xfrom' => -$w_margin,
            'vb_yfrom' => -$h_unit,
        ];

        // 帯を作る
        $plot_con_q = "";
        // 外枠
        $plot_con_q .= "<rect x=\"0\" y=\"" . 0 . "\" width=\"" . $width - 2 * $w_margin . "\" height=\"" . $h_unit * 2 . "\" fill=\"transparent\" stroke=\"black\" stroke-width=\"0.2\"/>";
        // 区切り線を引く（背景）
        for ($i = 0; $i <= $n_split; $i++) {
            $plot_con_q .= "<line x1=\"" . $i*$w_unit . "\" y1=\"" . 0 . "\" x2 =\"" . $i*$w_unit . "\" y2=\"" . $h_unit * 2 . "\" stroke=\"black\" stroke-width=\"0.2\"/>";
        }
        // 箱ひげ図
        $px_min = $w_unit * $d1_min;
        $px_q1 = $w_unit * $q1;
        $px_median = $w_unit * $median;
        $px_q3 = $w_unit * $q3;
        $px_max = $w_unit * $d1_max;
        $plot_con_q .= "
            <!-- ひげ -->
            <line x1=\"{$px_min}\" y1=\"" . $h_unit * (3/4) . "\" x2 =\"{$px_min}\" y2=\"" . $h_unit * (5/4) . "\" stroke=\"black\" stroke-width=\"2\"/>
            <text x=\"" . $px_min - 10 . "\" y=\"" . $h_unit * (4/2) . "\" font-weight=\"bold\" font-size=\"16\" >{$d1_min}</text>
            <line x1=\"{$px_max}\" y1=\"" . $h_unit * (3/4) . "\" x2 =\"{$px_max}\" y2=\"" . $h_unit * (5/4) . "\" stroke=\"black\" stroke-width=\"2\"/>
            <text x=\"" . $px_max - 10 . "\" y=\"" . $h_unit * (4/2) . "\" font-weight=\"bold\" font-size=\"16\" >{$d1_max}</text>
            <line x1=\"{$px_min}\" y1=\"" . $h_unit . "\" x2 =\"{$px_max}\" y2=\"" . $h_unit . "\" stroke=\"black\" stroke-width=\"2\"/>

            <!-- 箱 -->
            <rect x=\"{$px_q1}\" y=\"" . $h_unit * (1/2) . "\" width=\"" . $px_q3 - $px_q1 . "\" height=\"" . $h_unit . "\" fill=\"white\" stroke=\"black\" stroke-width=\"2\"/>
            <line x1=\"{$px_median}\" y1=\"" . $h_unit * (1/2) . "\" x2 =\"{$px_median}\" y2=\"" . $h_unit * (3/2) . "\" stroke=\"black\" stroke-width=\"2\"/>
            <text x=\"" . $px_q1 - 10 . "\" y=\"" . $h_unit * (1/4) . "\" font-weight=\"bold\" font-size=\"16\" >{$q1}</text>
            <text x=\"" . $px_median - 10 . "\" y=\"" . $h_unit * (4/2) . "\" font-weight=\"bold\" font-size=\"16\" >{$median}</text>
            <text x=\"" . $px_q3 - 10 . "\" y=\"" . $h_unit * (1/4) . "\" font-weight=\"bold\" font-size=\"16\" >{$q3}</text>
        ";

        $question = [
                'q_type' => 8,
                'q' => "
                    <div class=\"text-xl leading-[2]\">
                        <p>以下の箱ひげ図は、{$data1_num} 人の生徒が受けた理科のテストの</p>
                        <p>点数をまとめたものである。{$q3} 点以上の生徒は最大で何人いる</p>
                        <p>可能性があるか。なお、点数は整数値とは限らないものとする。</p>",
                'a_type' => 2,
                'a' => "{$a5}\,人",
                'e_type' => 3,
                'e' => "
                    <div class=\"text-xl leading-[2]\">
                        <p>箱ひげ図より、{$q3} 点は第３四分位数である。生徒 {$data1_num} 人の点数を</p>
                        <p>低い順に \(x_1, x_2,..., x_{{$data1_num}}\) として並べると次のようになる。</p>
                        {$x_str_e}
                        <p>さらに、箱ひげ図から読み取れる値を代入すると次のようになる。</p>
                        {$data1_str_e}
                        {$each_exp}
                    </div>",
        ];
        return compact('question','plot_par_q','plot_con_q');
        // return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q'));
    }

    // 式の展開
    public function expansion() {
        $a = (-1)**rand(1, 2) * rand(1, 13);
        $b = (-1)**rand(1, 2) * rand(1, 13);
        while (abs($a) == abs($b)) {
            $b = rand(1, 9);
        }
        $ab_add_str = $this->sign2($a + $b);
        $ab_mul_str = $this->sign_num($a * $b);
        $a_str = $this->sign_num($a);
        $b_str = $this->sign_num($b);

        // (x+a)^2, (x-a)^2, (x+a)(x-a) 用
        $a_abs = abs($a);
        // $anega = -abs($a);
        $a2_str = 2 * $a_abs;
        $apow_str = $a**2;

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の計算をしなさい。</p>
                        <p>\( (x{$a_str})(x{$b_str}) \)",
                'a_type' => 2,
                'a' => "x^2 {$ab_add_str}x {$ab_mul_str}",
                'e_type' => 3,
                'e' => "<p>\(展開の公式より、\)</p>
                        <p class='text-center'>\( (x+a)(x+b)=x^2+(a+b)x+ab\,\)</p>
                        <p>\( ここでは、a={$a},\,b={$b}\,なので、 \)</p>
                        \\[
                            \\begin{aligned}
                                (x {$a_str})(x {$b_str}) &= x^2+\{({$a_str})+({$b_str})\}x+\{({$a_str})\\times({$b_str})\} \\\\
                                                &= x^2 {$ab_add_str}x {$ab_mul_str}. \\\\
                            \\end{aligned}
                        \\]
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の計算をしなさい。</p>
                        <p>\( (x+{$a_abs})^2 \)",
                'a_type' => 2,
                'a' => "x^2 + {$a2_str}x + {$apow_str}",
                'e_type' => 3,
                'e' => "<p>\(展開の公式より、\)</p>
                        <p class='text-center'>\( (x+a)^2=x^2+2ax+a^2\,\)</p>
                        <p>\( ここでは、a={$a_abs}\,なので、 \)</p>
                        \\[
                            \\begin{aligned}
                                (x + {$a_abs})^2 &= x^2+(2\\times{$a_abs})x+{$a_abs}^2 \\\\
                                                &= x^2 + {$a2_str}x + {$apow_str}. \\\\
                            \\end{aligned}
                        \\]
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の計算をしなさい。</p>
                        <p>\( (x-{$a_abs})^2 \)",
                'a_type' => 2,
                'a' => "x^2 - {$a2_str}x + {$apow_str}",
                'e_type' => 3,
                'e' => "<p>\(展開の公式より、\)</p>
                        <p class='text-center'>\( (x+a)^2=x^2-2ax+a^2\,\)</p>
                        <p>\( ここでは、a={$a_abs}\,なので、 \)</p>
                        \\[
                            \\begin{aligned}
                                (x - {$a_abs})^2 &= x^2-(2\\times{$a_abs})x+{$a_abs}^2 \\\\
                                                &= x^2 - {$a2_str}x + {$apow_str}. \\\\
                            \\end{aligned}
                        \\]
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の計算をしなさい。</p>
                        <p>\( (x+{$a_abs})(x-{$a_abs}) \)",
                'a_type' => 2,
                'a' => "x^2 - {$apow_str}",
                'e_type' => 3,
                'e' => "<p>\(展開の公式より、\)</p>
                        <p class='text-center'>\( (x+a)(x-a)=x^2-a^2\,\)</p>
                        <p>\( ここでは、a={$a_abs}\,なので、 \)</p>
                        \\[
                            \\begin{aligned}
                                (x + {$a_abs})(x - {$a_abs}) &= x^2-{$a_abs}^2 \\\\
                                                &= x^2 - {$apow_str}. \\\\
                            \\end{aligned}
                        \\]
                        ",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "式の展開";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 因数分解
    public function factorization() {
        $a = (-1)**rand(1, 2) * rand(1, 13);
        $b = (-1)**rand(1, 2) * rand(1, 13);
        while (abs($a) == abs($b)) {
            $b = rand(1, 9);
        }
        $ab_add = $a + $b;
        $ab_mul = $a * $b;
        $ab_add_str = $this->num_to_str($ab_add, 0, 1);
        $ab_mul_str = $this->num_to_str($ab_mul, 0, 0);
        $a_str = $this->num_to_str($a, 0, 0);
        $b_str = $this->num_to_str($b, 0, 0);

        // (x+a)^2, (x-a)^2, (x+a)(x-a) 用
        $a_abs = abs($a);
        $a2_str = 2 * $a_abs;
        $apow_str = $a**2;

        //因数分解用
        $ab_add_str2 = $this->num_to_str($a + $b, 1, 2);

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の式を因数分解しなさい。</p>
                        <p>\( x^2 {$ab_add_str}x {$ab_mul_str} \)",
                'a_type' => 2,
                'a' => "(x{$a_str})(x{$b_str})",
                'e_type' => 3,
                'e' => "<p>\(展開の公式より、\)</p>
                        <p class='text-center'>\( (x+a)(x+b)=x^2+(a+b)x+ab\,\)</p>
                        <p>\( ここでは、a+b={$ab_add},\,ab={$ab_mul}\,となる\,a,b\,の組み合わせを考える。 \)</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の式を因数分解しなさい。</p>
                        <p>\( x^2 + {$a2_str}x + {$apow_str} \)",
                'a_type' => 2,
                'a' => "(x+{$a_abs})^2",
                'e_type' => 3,
                'e' => "<p>\(展開の公式より、\)</p>
                        <p class='text-center'>\( (x+a)^2=x^2+2ax+a^2\,\)</p>
                        <p>\( ここでは、{$a2_str}=2\\times{$a_abs},\,{$apow_str}={$a_abs}^2\,になっているので、a={$a_abs}。 \)</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の式を因数分解しなさい。</p>
                        <p>\( x^2 - {$a2_str}x + {$apow_str} \)",
                'a_type' => 2,
                'a' => "(x-{$a_abs})^2",
                'e_type' => 3,
                'e' => "<p>\(展開の公式より、\)</p>
                        <p class='text-center'>\( (x-a)^2=x^2-2ax+a^2\,\)</p>
                        <p>\( ここでは、{$a2_str}=2\\times{$a_abs},\,{$apow_str}={$a_abs}^2\,になっているので、a={$a_abs}。 \)</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の式を因数分解しなさい。</p>
                        <p>\( x^2 - {$apow_str} \)",
                'a_type' => 2,
                'a' => "(x+{$a_abs})(x-{$a_abs})",
                'e_type' => 3,
                'e' => "<p>\(展開の公式より、\)</p>
                        <p class='text-center'>\( (x+a)(x-a)=x^2-a^2\,\)</p>
                        <p>\( ここでは、{$apow_str} = {$a_abs}^2\,なので、a={$a_abs}。 \)</p>
                        ",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "因数分解";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 平方根
    public function sqrt_calc() {
        // √a = p√b
        $b_arr = [2, 3, 5, 7, 11];
        $b_idx = array_rand($b_arr);
        $b = $b_arr[$b_idx];

        $p1 = rand(2, 6);
        $a1 = pow($p1, 2) * $b;
        $p2 = rand(2, 6);
        while($p1 == $p2) {
            $p2 = rand(2, 6);
        }
        $a2 = pow($p2, 2) * $b;
        $add_p1p2 = $p1 + $p2;
        // $sub_p1p2 = ($p1 - $p2 == -1 ? "-" : $p1 - $p2);
        $sub_p1p2 = $this->sign($p1 - $p2);

        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の計算をしなさい。</p>
                        <p>\(\sqrt{{$a1}} + \sqrt{{$a2}}\)",
                'a_type' => 2,
                'a' => "{$add_p1p2}\sqrt{$b}",
                'e_type' => 3,
                'e' => "$$
                            \sqrt{{$a1}} + \sqrt{{$a2}} = \sqrt{{$p1}^2 \\times {$b}} + \sqrt{{$p2}^2 \\times {$b}}
                            = {$p1}\sqrt{{$b}} + {$p2}\sqrt{{$b}} = {$add_p1p2}\sqrt{$b}
                        $$",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の計算をしなさい。</p>
                        <p>\(\sqrt{{$a1}} - \sqrt{{$a2}}\)",
                'a_type' => 2,
                'a' => "{$sub_p1p2}\sqrt{$b}",
                'e_type' => 3,
                'e' => "$$
                            \sqrt{{$a1}} - \sqrt{{$a2}} = \sqrt{{$p1}^2 \\times {$b}} - \sqrt{{$p2}^2 \\times {$b}}
                            = {$p1}\sqrt{{$b}} - {$p2}\sqrt{{$b}} = {$sub_p1p2}\sqrt{$b}
                        $$",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "平方根の和差";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 式の値
    public function value_of_expression() {
        $unitname = "式の値";
        $result = $this->get_value_of_expression();
        $question = $result['question'];
        // $plot_par_q = $result['plot_par_q'];
        // $plot_con_q = $result['plot_con_q'];
        return view('workbook.unit_template', compact('unitname','question'));
    }
    public function get_value_of_expression() {
        $a = rand(31, 59);
        $b = $a - rand(1, 3);

        // 素数
        $primes = $this->get_primes(2, 11);
        $p = $primes[0];
        $q = $primes[1];

        // 大きめの素数
        $primes2 = $this->get_primes(1, 50);
        $p2 = $primes2[0];

        $sqrt_p_int = floor(sqrt($p2));
        $ans_5 = ($sqrt_p_int == 1) ? "{$p2} - \sqrt{{$p2}}" : "{$p2} - {$sqrt_p_int}\sqrt{{$p2}}";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p class=\"mt-4\">\(a = {$a},\,b = " . -$b . "\) のとき、次の式の値を求めなさい。</p>
                        <p>\( a^2 + 2ab + b^2 \)",
                'a_type' => 2,
                'a' => pow($a - $b, 2),
                'e_type' => 3,
                'e' => "$$ a^2 + 2ab + b^2 = (a+b)^2 = ({$a} - {$b})^2 = " . $a - $b . "^2 = " . pow($a - $b, 2) . " $$
                        <p>【補足】</p>
                        <p>次のように代入しても求まるが、面倒なのでお勧めはしない。</p>
                        $$
                            a^2 + 2ab + b^2 = {$a}^2 + \{2 \\times {$a} \\times (-{$b})\} + (-{$b})^2 
                            = " . $a**2 . " - " . 2 * $a * $b . " + " . $b**2 . " = " . pow($a - $b, 2) . " 
                        $$",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"mt-4\">\(a = {$a},\,b = {$b}\) のとき、次の式の値を求めなさい。</p>
                        <p>\( a^2 - 2ab + b^2 \)",
                'a_type' => 2,
                'a' => pow($a - $b, 2),
                'e_type' => 3,
                'e' => "$$ a^2 - 2ab + b^2 = (a-b)^2 = ({$a} - {$b})^2 = " . $a - $b . "^2 = " . pow($a - $b, 2) . " $$
                        <p>【補足】</p>
                        <p>次のように代入しても求まるが、面倒なのでお勧めはしない。</p>
                        $$
                            a^2 - 2ab + b^2 = {$a}^2 - \{2 \\times {$a} \\times {$b}\} + {$b}^2 
                            = " . $a**2 . " - " . 2 * $a * $b . " + " . $b**2 . " = " . pow($a - $b, 2) . " 
                        $$",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"mt-4\">\(x = \sqrt{{$p}} + \sqrt{{$q}},\,y = \sqrt{{$p}} - \sqrt{{$q}}\) のとき、次の式の値を求めなさい。</p>
                        <p>\( x^2y+xy^2 \)",
                'a_type' => 2,
                'a' => 2*($p - $q) . "\sqrt{{$p}}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mt-4\">
                            <p>そのまま代入すると大変そうだが、\(x\) と \(y\) が対称的な形をしていることに注目する。</p>
                            <p>\(x^2y+xy^2 = xy(x+y)\) と変形できて、それぞれの因数を計算すると次のようになる。</p>
                            \[
                                \\begin{aligned}
                                    x + y &= (\sqrt{{$p}} + \sqrt{{$q}}) + (\sqrt{{$p}} - \sqrt{{$q}}) = 2\sqrt{{$p}} \\\\
                                    xy &= (\sqrt{{$p}} + \sqrt{{$q}})(\sqrt{{$p}} - \sqrt{{$q}}) = (\sqrt{{$p}})^2 - (\sqrt{{$q}})^2 = {$p} - {$q} = " . $p - $q . " \\\\
                                \\end{aligned}
                            \]
                            <p>よって、\(x^2y+xy^2 = xy(x+y) = " . $p - $q . " \\times 2\sqrt{{$p}} = " . 2*($p - $q) . "\sqrt{{$p}}.\)</p>
                            <p>(※) \(xy\) の展開では、\((a+b)(a-b) = a^2 - b^2\) を用いた。</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"mt-4\">\(x = \sqrt{{$p}} + \sqrt{{$q}},\,y = \sqrt{{$p}} - \sqrt{{$q}}\) のとき、次の式の値を求めなさい。</p>
                        <p>\( x^3y-xy^3 \)",
                'a_type' => 2,
                'a' => 4*($p - $q) . "\sqrt{" . $p*$q . "}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mt-4\">
                            <p>そのまま代入すると大変そうだが、\(x\) と \(y\) が対照的な形をしていることに注目する。</p>
                            <p>\(x^3y-xy^3 = xy(x^2-y^2) = xy(x+y)(x-y)\) と変形することができて、</p>
                            <p>それぞれの因数を計算すると次のようになる。</p>
                            \[
                                \\begin{aligned}
                                    x + y &= (\sqrt{{$p}} + \sqrt{{$q}}) + (\sqrt{{$p}} - \sqrt{{$q}}) = 2\sqrt{{$p}} \\\\
                                    x - y &= (\sqrt{{$p}} + \sqrt{{$q}}) - (\sqrt{{$p}} - \sqrt{{$q}}) = 2\sqrt{{$q}} \\\\
                                    xy &= (\sqrt{{$p}} + \sqrt{{$q}})(\sqrt{{$p}} - \sqrt{{$q}}) = (\sqrt{{$p}})^2 - (\sqrt{{$q}})^2 = {$p} - {$q} = " . $p - $q . " \\\\
                                \\end{aligned}
                            \]
                            <p>よって、\(x^3y-xy^3 = xy(x+y)(x-y) = " . $p - $q . " \\times 2\sqrt{{$p}} \\times 2\sqrt{{$q}} = " . 4*($p - $q) . "\sqrt{" . $p*$q . "}.\)</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"mt-4\">\(\sqrt{{$p2}}\) の小数部分を \(a\) とするとき、次の式の値を求めなさい。</p>
                        <p>\( a(a + {$sqrt_p_int}) \)",
                'a_type' => 2,
                'a' => $ans_5,
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mt-4\">
                            <p>いきなり小数部分を考えるのではなく、まずは整数部分を考えるとよい。</p>
                            <p>
                                \(\sqrt{" . $sqrt_p_int**2 . "} < \sqrt{{$p2}} < \sqrt{" . ($sqrt_p_int + 1)**2 . "}\) より、
                                \({$sqrt_p_int} < \sqrt{{$p2}} < " . $sqrt_p_int + 1 . "\)
                            </p>
                            <p>よって、\(\sqrt{{$p2}}\) の整数部分は \({$sqrt_p_int}\) である。もとの数から</p>
                            <p>これを引いたものが小数部分なので、\(a = \sqrt{{$p2}} - {$sqrt_p_int}\)。よって、</p>
                            $$
                                a(a + {$sqrt_p_int}) 
                                = (\sqrt{{$p2}} - {$sqrt_p_int})\{(\sqrt{{$p2}} - {$sqrt_p_int}) + {$sqrt_p_int}\}
                                = (\sqrt{{$p2}} - {$sqrt_p_int}) \\times \sqrt{{$p2}}
                                = {$ans_5}.
                            $$
                        </div>",
            ],        
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question');
    }

    // 二次方程式
    public function quadratic_equation() {
        $unitname = "二次方程式";
        $result = $this->get_quadratic_equation();
        $question = $result['question'];
        return view('workbook.unit_template', compact('unitname','question'));
    }
    public function get_quadratic_equation() {
        $a = (-1)**rand(1, 2) * rand(1, 13);
        $b = (-1)**rand(1, 2) * rand(1, 13);
        while (abs($a) == abs($b)) {
            $b = rand(1, 9);
        }
        $ab_add = $a + $b;
        $ab_mul = $a * $b;
        $ab_add_str = $this->num_to_str($ab_add, 0, 1);
        $ab_mul_str = $this->num_to_str($ab_mul, 0, 0);
        $a_str = $this->num_to_str($a, 0, 0);
        $b_str = $this->num_to_str($b, 0, 0);

        // (x+a)^2, (x-a)^2, (x+a)(x-a) 用
        $a_abs = abs($a);
        $a2_str = 2 * $a_abs;
        $apow_str = $a**2;

        //因数分解用
        $ab_add_str2 = $this->num_to_str($a + $b, 1, 2);

        // 解の公式用 x=p±√q ⇒　x^2 -2px + (p^2 - q) = 0
        $a2 = 1;
        $b2 = -2*rand(1, 3);
        $c2 = -rand(1, 3);
        $p = -$b2/2;
        $q = $p**2 - $c2;
        while ($q == 4) {
            $b2 = -2*rand(1, 3);
            $c2 = -rand(1, 3);
            $p = -$b2/2;
            $q = $p**2 - $c2;
        }
        // $c_str = $this->fracnum_to_str($b**2 - $q, 4*$a, "", 1);

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の方程式を解きなさい。</p>
                        <p>\( x^2 {$ab_add_str}x {$ab_mul_str} = 0\)",
                'a_type' => 2,
                'a' => "x = " . -$a . ",\," . -$b,
                'e_type' => 3,
                'e' => "<p class=\"leading-[2]\">左辺が因数分解できるので、</p>
                        \[
                            \\begin{aligned}
                                x^2 {$ab_add_str}x {$ab_mul_str} &= 0 \\\\
                                (x{$a_str})(x{$b_str}) &= 0 \\\\
                            \\end{aligned}
                        \]
                        <p class=\"leading-[2]\">\(ab = 0\) ならば、\(a,\,b\) のどちらかが \(0\) である必要があるので、</p>
                        <p>\(x{$a_str} = 0\) または \(x{$b_str} = 0\)。よって、 \(x = " . -$a . ",\," . -$b . "\)</p> 
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の方程式を解きなさい。</p>
                        <p>\( x^2 + {$a2_str}x + {$apow_str} = 0\)",
                'a_type' => 2,
                'a' => "x = " . -$a_abs,
                'e_type' => 3,
                'e' => "<p class=\"leading-[2]\">左辺が因数分解できるので、</p>
                        \[
                            \\begin{aligned}
                                x^2 + {$a2_str}x + {$apow_str} &= 0 \\\\
                                (x+{$a_abs})^2 &= 0 \\\\
                                \\therefore x &= " . -$a_abs . "
                            \\end{aligned}
                        \]
                        <p class=\"leading-[2]\">(※)このように、二次方程式では解が２つあるとは限らない。</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の方程式を解きなさい。</p>
                        <p>\( x^2 - {$a2_str}x + {$apow_str} = 0\)",
                'a_type' => 2,
                'a' => "x = {$a_abs}",
                'e_type' => 3,
                'e' => "<p class=\"leading-[2]\">左辺が因数分解できるので、</p>
                        \[
                            \\begin{aligned}
                                x^2 - {$a2_str}x + {$apow_str} &= 0 \\\\
                                (x-{$a_abs})^2 &= 0 \\\\
                                \\therefore x &= {$a_abs}
                            \\end{aligned}
                        \]
                        <p class=\"leading-[2]\">(※)このように、二次方程式では解が２つあるとは限らない。</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の方程式を解きなさい。</p>
                        <p>\( x^2 - {$apow_str} = 0\)",
                'a_type' => 2,
                'a' => "x = \pm\,{$a_abs}",
                'e_type' => 3,
                'e' => "<p class=\"leading-[2]\">左辺が因数分解できるので、</p>
                        \[
                            \\begin{aligned}
                                x^2 - {$apow_str} &= 0 \\\\
                                (x+{$a_abs})(x-{$a_abs}) &= 0 \\\\
                            \\end{aligned}
                        \]
                        <p class=\"leading-[2]\">\(ab = 0\) ならば、\(a,\,b\) のどちらかが \(0\) である必要があるので、\(x = \pm\,{$a_abs}\)。</p>
                        <p class=\"leading-[2]\">【別解】</p>
                        <p class=\"leading-[2]\">定数項を右辺に移項して、\(x^2 = {$apow_str}\)。よって、\(x = \pm\,{$a_abs}\)。</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の方程式を解きなさい。</p>
                        $$ x^2 " . $this->add_plus($b2) . "x " . $this->add_plus($c2) . " = 0 $$",
                'a_type' => 2,
                'a' => "x = {$p}\,\pm \sqrt{{$q}}",
                'e_type' => 3,
                'e' => "<p class=\"leading-[2]\">方程式 \(ax^2+bx+c=0\) について、解の公式が成り立つ。</p>
                        $$ x = \\frac{\,-b\,\pm \sqrt{b^2 - 4ac}\,}{2a} $$
                        これに、\(\displaystyle a = {$a2}、b = {$b2}、c = " . $this->add_plus($c2) . "\) を代入すると、</p>
                        \[
                            \\begin{aligned}
                                x &= \\frac{\,-({$b2})\,\pm \sqrt{({$b2})^2 - 4\\times{$a2} \\times " . $this->add_braket($c2) . "}\,}{2\\times{$a2}} \\\\
                                  &= \\frac{\," . -$b2 . "\,\pm \sqrt{" . $b2**2 . $this->add_plus(-4*$a2*$c2) . "}\,}{" . 2*$a2 . "}
                                  = \\frac{\," . -$b2 . "\,\pm \sqrt{" . $b2**2 -4*$a2*$c2 . "}\,}{" . 2*$a2 . "}
                                  = \\frac{\," . -$b2 . "\,\pm 2\sqrt{" . ($b2**2 -4*$a2*$c2)/4 . "}\,}{" . 2*$a2 . "} \\\\
                                  &= \\frac{\,2(" . -$b2/2 . "\,\pm \sqrt{" . ($b2**2 -4*$a2*$c2)/4 . "})\,}{" . 2*$a2 . "}
                                  = {$p}\,\pm \sqrt{{$q}} \\\\
                            \\end{aligned}
                        \]
                        ",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question');
    }

    // 自然数になるような √(an)
    public function sqrt_natural() {
        $unitname = "自然数になるような \(\sqrt{an}\)";
        $result = $this->get_sqrt_natural();
        $question = $result['question'];
        return view('workbook.unit_template', compact('unitname','question'));
    }
    public function get_sqrt_natural() {
        $ns = [2, 3, 5, 7, 11, 13];
        $n_index = rand(0, count($ns)-1);
        $n = $ns[$n_index];   //自然数 n
        // √(an) = p√(qn)
        $q = $n;
        $ps = [2, 3, 5];
        $p_index = rand(0, count($ps)-1);
        $p = $ps[$p_index];
        $a = pow($p, 2) * $q;

        $questions = [
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[2] mt-4\">
                            <p>\(n\) を自然数とする。\(\\sqrt{ {{ $a }} n}\) が自然数となるような</p>
                            <p>\(n\) のうち、最小の値を求めなさい。</p>
                        </div>",
                'a_type' => 2,
                'a' => "{$n}",
                'e_type' => 3,
                'e' => "\(\\sqrt{ {$a}n } = {$p}\\sqrt{ {$q}n }\) なので、\(\\sqrt{ {$q}n }\) が自然数になればよい。",
            ],
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[2] mt-4\">
                            <p>\(n\) を自然数とする。\(\displaystyle \\sqrt{\\frac{\,{$a}\,}{n}}\) が自然数となるような</p>
                            <p>\(n\) のうち、最小の値を求めなさい。</p>
                        </div>",
                'a_type' => 2,
                'a' => "{$n}",
                'e_type' => 3,
                'e' => "\(\displaystyle \\sqrt{\\frac{\,{$a}\,}{n}} = {$p}\\sqrt{\\frac{\,{$q}\,}{n}}\) なので、
                        \(\displaystyle \\sqrt{\\frac{\,{$q}\,}{n}}\) が自然数になればよい。",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question');
    }

    // 二次関数（グラフ描画）
    public function plot_quadratic_function() {
        $a_numerator = (-1)**rand(1,2) * rand(1, 4);
        $a_denominator = rand(1, 4);

        // 約分しておく
        $sim_frac = $this->simplify_fraction($a_numerator, $a_denominator);
        $a_numerator = $sim_frac['numerator'];
        $a_denominator = $sim_frac['denominator'];

        $a = $a_numerator / $a_denominator;
        $a_str = $this->fracnum_to_str($a_numerator, $a_denominator, "", 1);
        $ax_str = $this->fracnum_to_str($a_numerator, $a_denominator, "x^2", 1);
        $zougen_str = $a > 0 ? "増える" : "減る";

        // グラフ描画用
        $size = 600;    //viewportの大きさ
        $val_size = 30; //実際の座標の大きさ
        $scale = $size / $val_size; //縮尺
        $x_unit = $scale;

        // プロット用パラメータ
        $w_full = $size;
        $w_half = $size / 2;
        $from_x = -$size / 2;
        $to_x = $size / 2;
        $from_y = $to_y = ($a * ($val_size/2)**2) * $scale;

        $plot_par_a = [
            'w_full' => $size,
            'w_half' => $size / 2,
        ];

        $plot_con_a = "";
        // 座標軸を作成
        for ($i = -$val_size/2; $i <= $val_size/2; $i++) {
            $stroke_width = ($i % 5 == 0) ? 0.6 : 0.2;
            $plot_con_a .= "<line x1=\"" . -$w_half . "\" y1=\"" . $i*$scale . "\" x2 =\"" . $w_half . "\" y2=\"" . $i*$scale . "\" stroke=\"black\" stroke-width=\"{$stroke_width}\"/>";
            $plot_con_a .= "<line x1=\"" . $i*$scale . "\" y1=\"" . -$w_half . "\" x2=\"" . $i*$scale . "\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"{$stroke_width}\"/>";
        }

        $plot_con_a .= "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"2\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <marker id=\"arrow2\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"4\" markerHeight=\"4\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"blue\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . -$w_half . "\" y1=\"0\" x2 =\"" . $w_half*0.95 . "\" y2=\"0\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . -$w_half*0.95 . "\" x2=\"0\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"3\" marker-start=\"url(#arrow)\"/>
            <!-- 関数 -->
            <path d=\"M" . $from_x . "," . -$from_y . " Q0," . $from_y . " " . $to_x . "," . -$to_y . "\" stroke=\"black\" stroke-width=\"2\" fill=\"none\"/>
            <!-- 解説用の点と補助線 -->
            <circle cx=\"" . ( $a_denominator * $scale ) . "\" cy=\"" . ( -$a_numerator * $a_denominator * $scale ) . "\" r=\"5\" fill=\"red\" />
            <text x=\"" . $a_denominator * $scale + 5 . "\" y=\"" . -$a_numerator * $a_denominator * $scale . "\" font-weight=\"bold\" font-size=\"22\" fill=\"red\" >
                ({$a_denominator}," . $a_numerator * $a_denominator . ")
            </text>

        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の関数のグラフを描画しなさい。</p>
                         $$ y = {$ax_str} $$",
                'a_type' => 6,
                'a' => "<p>下図の放物線</p>",
                'e_type' => 3,
                'e' => "<div class=\"pl-5 text-left\">
                            <ul class='list-disc'>
                                <li>\(x = 0\) のとき \(y = 0\) なので、原点 \((0,\,0)\) を通る。</li>
                                <li>比例定数（\(x^2\) の係数）が正なら常に \(y>0\)、負なら常に \(y<0\)。</li>
                                <li>\(x = {$a_denominator}\) を式に代入すると \(y = " . $a_denominator * $a_numerator . "\) なので、
                                    点 \(({$a_denominator},\," . $a_numerator * $a_denominator . ")\) を通る。</li>
                            </ul>
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "二次関数（グラフ描画）";
        return view('workbook.unit_template', compact('unitname','question','plot_par_a','plot_con_a'));
    }

    // 二次関数（グラフ読取）
    public function read_quadratic_function() {
        $a_numerator = (-1)**rand(1,2) * rand(1, 4);
        $a_denominator = rand(1, 4);

        // 約分しておく
        $sim_frac = $this->simplify_fraction($a_numerator, $a_denominator);
        $a_numerator = $sim_frac['numerator'];
        $a_denominator = $sim_frac['denominator'];

        $a = $a_numerator / $a_denominator;
        $a_str = $this->fracnum_to_str($a_numerator, $a_denominator, "", 1);
        $ax_str = $this->fracnum_to_str($a_numerator, $a_denominator, "x^2", 1);
        $zougen_str = $a > 0 ? "増える" : "減る";

        // グラフ描画用
        $size = 600;    //viewportの大きさ
        $val_size = 30; //実際の座標の大きさ
        $scale = $size / $val_size; //縮尺
        $x_unit = $scale;

        // プロット用パラメータ
        $w_full = $size;
        $w_half = $size / 2;
        $from_x = -$size / 2;
        $to_x = $size / 2;
        $from_y = $to_y = ($a * ($val_size/2)**2) * $scale;

        $plot_par_q = $plot_par_e = [
            'w_full' => $size,
            'w_half' => $size / 2,
        ];

        $plot_con_q = "";
        // 座標軸を作成
        for ($i = -$val_size/2; $i <= $val_size/2; $i++) {
            $stroke_width = ($i % 5 == 0) ? 0.6 : 0.2;
            $plot_con_q .= "<line x1=\"" . -$w_half . "\" y1=\"" . $i*$scale . "\" x2 =\"" . $w_half . "\" y2=\"" . $i*$scale . "\" stroke=\"black\" stroke-width=\"{$stroke_width}\"/>";
            $plot_con_q .= "<line x1=\"" . $i*$scale . "\" y1=\"" . -$w_half . "\" x2=\"" . $i*$scale . "\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"{$stroke_width}\"/>";
        }

        $plot_con_q .= "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"2\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <marker id=\"arrow2\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"4\" markerHeight=\"4\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"blue\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . -$w_half . "\" y1=\"0\" x2 =\"" . $w_half*0.95 . "\" y2=\"0\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . -$w_half*0.95 . "\" x2=\"0\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"3\" marker-start=\"url(#arrow)\"/>
            <!-- 関数 -->
            <path d=\"M" . $from_x . "," . -$from_y . " Q0," . $from_y . " " . $to_x . "," . -$to_y . "\" stroke=\"black\" stroke-width=\"2\" fill=\"none\"/>
            <circle cx=\"" . ( $a_denominator * $scale ) . "\" cy=\"" . ( -$a_numerator * $a_denominator * $scale ) . "\" r=\"5\" fill=\"black\" />
            <text x=\"" . $a_denominator * $scale + 5 . "\" y=\"" . -$a_numerator * $a_denominator * $scale . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                ({$a_denominator}," . $a_numerator * $a_denominator . ")
            </text>
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 6,
                'q' => "<p>次の放物線を式で表しなさい。</p>",
                'a_type' => 2,
                'a' => "y = {$ax_str}",
                'e_type' => 3,
                'e' => "<p>放物線は \(y=ax^2\) の形で表せる。点 \(({$a_denominator},\," . $a_numerator * $a_denominator . ")\) を通っているので、</p>
                        \(x={$a_denominator},\,y=" . $a_numerator * $a_denominator . "\) の値を代入すると、\(" . $a_numerator * $a_denominator . " = a \\times {$a_denominator}^2\)。</p>
                        これを \(a\) について解けば、\(\displaystyle a = {$a_str}\)。よって、\(\displaystyle y = {$ax_str}\)。",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "二次関数（グラフ読取）";
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q'));
    }

    // 二次関数（変域）
    public function domain_quadratic_function() {
        $a_numerator = (-1)**rand(1,2) * rand(1, 4);
        $a_denominator = rand(1, 4);

        // 約分しておく
        $sim_frac = $this->simplify_fraction($a_numerator, $a_denominator);
        $a_numerator = $sim_frac['numerator'];
        $a_denominator = $sim_frac['denominator'];

        $a = $a_numerator / $a_denominator;
        $a_str = $this->fracnum_to_str($a_numerator, $a_denominator, "", 1);
        $ax_str = $this->fracnum_to_str($a_numerator, $a_denominator, "x^2", 1);

        // 変域
        $x1 = -rand(1, 3);
        $x2 = rand(1, 3);
        $y1 = $a * $x1**2;
        $y2 = $a * $x2**2;
        $y1_str = $this->fracnum_to_str($a_numerator * $x1**2, $a_denominator, "", 1);
        $y2_str = $this->fracnum_to_str($a_numerator * $x2**2, $a_denominator, "", 1);

        // グラフ描画用
        $size = 600;    //viewportの大きさ
        $val_size = ceil(max(abs($y1), abs($y2))/10) * 20; //実際の座標の大きさ
        $scale = $size / $val_size; //縮尺
        $x_unit = $scale;

        // 解答用
        $plot_con_e = "";
        $e_str = "<p>まず、下図のようなグラフの概形をイメージすること。</p>
                    <p>\(x\) の変域が原点を含む場合、その両端と原点の３カ所を比較する。</p>
                    <p>\(\displaystyle y={$ax_str}\) に端点の \(x\) 座標を代入すると、
                        <span class=\"text-red-500\">\(x = {$x1}\) では、\(\displaystyle y = {$y1_str}\)</span>、</p>
                    <p><span class=\"text-blue-700\">\(x = {$x2}\) では、\(\displaystyle y = {$y2_str}\)</span> なので、";
        // x1 < x <= x2
        if ($a > 0) {
            // 絶対値が大きい方で最大値をとる
            if(abs($x1) <= abs($x2)) {
                $domain01 = "0 \leqq y \leqq {$y2_str}";
                $y_min = 0;
                $y_max = $y2;
                $e_str .= "最大値は <span class=\"text-blue-700\">\(\displaystyle y = {$y2_str}\)</span>。最小値は原点の \(y=0\)。</p>
                            <p>\(x = 0,\,x = {$x2}\) はいずれも変域に含まれるので、\(y\) の変域は \(\displaystyle {$domain01}\)。";
            } else {
                $domain01 = "0 \leqq y < {$y1_str}";
                $y_min = 0;
                $y_max = $y1;
                $e_str .= "最大値は <span class=\"text-red-500\">\(\displaystyle y = {$y1_str}\)</span>。最小値は原点の \(y=0\)。</p>
                            <p>ただし、\(x = {$x1}\) は変域に含まれないので、\(\displaystyle y = {$y1_str}\) は変域に含まれない。</p>
                            <p>よって \(y\) の変域は \(\displaystyle {$domain01}\)。";
            }
        } else {
            // 絶対値が大きい方で最小値をとる
            if(abs($x1) <= abs($x2)) {
                $domain01 = "{$y2_str} \leqq y \leqq 0";
                $y_min = $y2;
                $y_max = 0;
                $e_str .= "最小値は <span class=\"text-blue-700\">\(\displaystyle y = {$y2_str}\)</span>。最大値は原点の \(y=0\)。</p>
                            <p>\(x = 0,\,x = {$x2}\) はいずれも変域に含まれるので、\(y\) の変域は \(\displaystyle {$domain01}\)。";
            } else {
                $domain01 = "{$y1_str} < y \leqq 0";
                $y_min = $y1;
                $y_max = 0;
                $e_str .= "最小値は <span class=\"text-red-500\">\(\displaystyle y = {$y1_str}\)</span>。最大値は原点の \(y=0\)。</p>
                            <p>ただし、\(x = {$x1}\) は変域に含まれないので、\(\displaystyle y = {$y1_str}\) は変域に含まれない。</p>
                            <p>よって \(y\) の変域は \(\displaystyle {$domain01}\)。";
            }
        }

        // プロット用パラメータ
        $w_full = $size;
        $w_half = $size / 2;
        $from_x = -$size / 2;
        $to_x = $size / 2;
        $from_y = $to_y = ($a * ($val_size/2)**2) * $scale;

        $plot_par_e = [
            'w_full' => $size,
            'w_half' => $size / 2,
        ];

        // 座標軸を作成
        $plot_con_e = "";
        for ($i = -$val_size/2; $i <= $val_size/2; $i++) {
            $stroke_width = ($i % 5 == 0) ? 0.6 : 0.2;
            $plot_con_e .= "<line x1=\"" . -$w_half . "\" y1=\"" . $i*$scale . "\" x2 =\"" . $w_half . "\" y2=\"" . $i*$scale . "\" stroke=\"black\" stroke-width=\"{$stroke_width}\"/>";
            $plot_con_e .= "<line x1=\"" . $i*$scale . "\" y1=\"" . -$w_half . "\" x2=\"" . $i*$scale . "\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"{$stroke_width}\"/>";
        }

        $plot_con_e .= "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"2\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <marker id=\"arrow2\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"4\" markerHeight=\"4\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"blue\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . -$w_half . "\" y1=\"0\" x2 =\"" . $w_half*0.95 . "\" y2=\"0\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . -$w_half*0.95 . "\" x2=\"0\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"3\" marker-start=\"url(#arrow)\"/>
            <!-- 関数 -->
            <path d=\"M" . $from_x . "," . -$from_y . " Q0," . $from_y . " " . $to_x . "," . -$to_y . "\" stroke=\"black\" stroke-width=\"2\" fill=\"none\"/>
            <!-- 変域 -->
            <rect x=\"" . $x1 * $scale . "\" y=\"" . -$y_max * $scale . "\" width=\"" . ($x2 - $x1) * $scale . "\" height=\"" . ($y_max - $y_min) * $scale . "\" fill=\"green\" fill-opacity=\"0.2\"/>
            <circle cx=\"0\" cy=\"0\" r=\"5\" fill=\"black\"/>
            <!-- 端点 -->
            <circle cx=\"" . ( $x1 * $scale ) . "\" cy=\"" . ( -$y1 * $scale ) . "\" r=\"5\" fill=\"none\" stroke=\"red\" stroke-width=\"2\"/>
            <circle cx=\"" . ( $x2 * $scale ) . "\" cy=\"" . ( -$y2 * $scale ) . "\" r=\"5\" fill=\"blue\"/>
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の関数について、\(y\) の変域を答えなさい。</p>
                        $$ y={$ax_str} $$
                        $$ ({$x1} < x \leqq {$x2}) $$",
                'a_type' => 2,
                'a' => $domain01,
                'e_type' => 6,
                'e' => $e_str,
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "二次関数（変域）";
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    }

    // グラフ上の点の座標
    public function coordinate_on_graph() {
        $unitname = "グラフ上の点の座標";
        $result = $this->get_coordinate_on_graph();
        $question = $result['question'];
        $plot_par_e = $result['plot_par_e'];
        $plot_con_e = $result['plot_con_e'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    }
    public function get_coordinate_on_graph() {
        /***** 関数生成 ******/
        // y=ax^2, y=cx+d, x=p
        $a = (-1)**rand(1,2) * rand(1,4);
        $c = (-1)**rand(1,2) * rand(1,4);
        $d = (-1)**rand(1,2) * rand(1,4);
        $p = (-1)**rand(1,2) * rand(1,4);

        // 点A：x=p と y=cx+d の交点
        $Ax = $p;
        $Ay = $c * $p + $d;

        // 点B：x=p と y=ax^2 の交点
        do {
            $Bx = $p;
            $By = $a * $p**2;
        } while ($By == $Ay);

        $m_str = "y = " . $this->fracnum_to_str($c, 1, "x", 1) . $this->add_plus($d);
        $n_str = "y = " . $this->fracnum_to_str($a, 1, "x^2", 1);

        /***** グラフ描画用パラメータ *****/
        $x_min = -8;
        $x_max = 8;
        $y_min = min([0, $By, $c*$x_min + $d, $c*$x_max + $d]) - 3;
        $y_max = max([0, $By, $c*$x_min + $d, $c*$x_max + $d]) + 3;

        $size = 400;    //viewportの大きさ
        $margin = 0;   // 余白の大きさ
        $x_range = ($x_max - $x_min); //実際のx座標の範囲（-6<x<6 なら12）。a によって変える。
        $y_range = ($y_max - $y_min); //実際のy座標の範囲（-6<y<6 なら12）
        $x_unit = ($size - 2 * $margin) / $x_range;    // SVGでの x 1つ分の大きさ
        $y_unit = ($size - 2 * $margin) / $y_range;    // SVGでの y 1つ分の大きさ
        $x_delimiter_size = (($x_min % 5 == 0) || ($x_max % 5 == 0)) ? 6 : 5;  // 目盛りの値を表示する単位
        $y_delimiter_size = (($y_min % 5 == 0) || ($y_max % 5 == 0)) ? 6 : 5;  // 目盛りの値を表示する単位

        $plot_par_e = [
            'vb_width' => $size,
            'vb_height' => $size,
            'vb_xfrom' => $x_min * $x_unit,
            'vb_yfrom' => -$y_max * $y_unit,
        ];

        // 座標を計算して配列に格納
        $points_p = $points_n = []; //座標を格納する配列（p:x>0、n:x<0）
        $dx = 0.1;
        for ($x = $x_min; $x <= $x_max; $x += $dx) {
            $f1 = $c * $x + $d;
            $f2 = $a * $x**2;

            // 数学座標をSVG座標に変換する
            $svgX = $x * $x_unit;
            $svgY1 = -$f1 * $y_unit;   // y はSVGでは下方向が正
            $svgY2 = -$f2 * $y_unit;   // y はSVGでは下方向が正

            $points1[] = "$svgX,$svgY1";
            $points2[] = "$svgX,$svgY2";
        }
        $path1 = implode(' ', $points1);
        $path2 = implode(' ', $points2);

        // 座標軸を作成
        $plot_axis_main = "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"9\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <marker id=\"arrow2\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"4\" markerHeight=\"4\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"red\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . $x_min * $x_unit . "\" y1=\"0\" x2 =\"" . $x_max * $x_unit . "\" y2=\"0\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . -$y_min * $y_unit . "\" x2=\"0\" y2=\"" . -$y_max * $y_unit . "\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
        ";

        // 座標軸（補助線）と区切りの目盛りを作成
        $plot_axis_sub = $plot_axis_delimiter = "";
        for ($x = $x_min; $x <= $x_max; $x++) {
            $plot_axis_sub .= "<line x1=\"" . $x * $x_unit . "\" y1=\"" . -$y_max * $y_unit . "\" x2=\"" . $x * $x_unit . "\" y2=\"" . -$y_min * $y_unit . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            if (($x != 0) && ($x % $x_delimiter_size == 0)) {
                $plot_axis_delimiter .= "
                    <line x1=\"" . $x * $x_unit . "\" y1=\"" . -0.2 * $y_unit . "\" x2=\"" . $x * $x_unit . "\" y2=\"" . 0.2 * $y_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
                    <text x=\"" . $x * $x_unit . "\" y=\"" . -0.4 * $y_unit . "\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"20\" fill=\"black\" >
                        {$x}
                    </text>
                ";
            }
        }
        for ($y = -$y_max; $y <= -$y_min; $y++) {
            $plot_axis_sub .= "<line x1=\"" . $x_min * $x_unit . "\" y1=\"" . $y * $y_unit . "\" x2 =\"" . $x_max * $x_unit . "\" y2=\"" . $y * $y_unit . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            if (($y != 0) && ($y % $x_delimiter_size == 0)) {
                $plot_axis_delimiter .= "
                    <line x1=\"" . -0.2 * $x_unit . "\" y1=\"" . $y * $y_unit . "\" x2=\"" . 0.2 * $x_unit . "\" y2=\"" . $y * $y_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
                    <text x=\"" . -0.6 * $x_unit . "\" y=\"" . $y * $y_unit . "\" text-anchor=\"middle\" dominant-baseline=\"middle\" font-weight=\"bold\" font-size=\"20\" fill=\"black\" >
                        " . -$y . "
                    </text>
                ";
            }
        }

        // 解説用のグラフ作成
        $m_x_posi = ($c > 0) ? (($x_max - 1) * $x_unit) : ($x_min * $x_unit);
        $m_y_posi = ($c > 0) ? -(($c*$x_max + $d) * $y_unit) : -(($c*$x_min + $d) * $y_unit);
        $n_x_posi = -($Bx + 1) * $x_unit;
        $n_y_posi = -$By * $y_unit;
        $plot_con_e = $plot_axis_main . $plot_axis_sub . $plot_axis_delimiter . "
            <!-- 関数 -->
            <line x1=\"" . $p * $x_unit . "\" y1=\"" . -$y_min * $y_unit . "\" x2=\"" . $p * $x_unit . "\" y2=\"" . -$y_max * $y_unit . "\" stroke=\"red\" stroke-width=\"2\"/>
            <polyline points=\"{$path1}\" fill=\"none\" stroke=\"blue\" stroke-width=\"2\"/>
            <polyline points=\"{$path2}\" fill=\"none\" stroke=\"green\" stroke-width=\"2\"/>
            <!-- 解説用の直線と曲線 -->
            <text x=\"" . $p * $x_unit + 5 . "\" y=\"" . -($y_max-2) * $y_unit . "\" font-weight=\"bold\" font-size=\"22\" fill=\"red\" >
                l
            </text>
            <text x=\"{$m_x_posi}\" y=\"{$m_y_posi}\" font-weight=\"bold\" font-size=\"22\" fill=\"blue\" >
                m
            </text>
            <text x=\"{$n_x_posi}\" y=\"{$n_y_posi}\" font-weight=\"bold\" font-size=\"22\" fill=\"green\" >
                n
            </text>
            <!-- 解説用の交点 -->
            <circle cx=\"" . $Ax * $x_unit . "\" cy=\"" . -$Ay * $y_unit . "\" r=\"5\" fill=\"blue\" />
            <text x=\"" . $Ax * $x_unit + 5 . "\" y=\"" . -$Ay * $y_unit . "\" font-weight=\"bold\" font-size=\"22\" fill=\"blue\" >
                A
            </text>
            <circle cx=\"" . $Bx * $x_unit . "\" cy=\"" . -$By * $y_unit . "\" r=\"5\" fill=\"green\" />
            <text x=\"" . $Bx * $x_unit + 5 . "\" y=\"" . -$By * $y_unit . "\" font-weight=\"bold\" font-size=\"22\" fill=\"green\" >
                B
            </text>
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[2] mb-4 mt-4\">
                            <p>\(x={$p}\)（直線 \(l\)）、\({$m_str}\)（直線 \(m\)）、\({$n_str}\)（放物線 \(n\)） を考える。</p>
                            <p>\(l\) と \(m\) の交点を \(\mathrm{A}\)、\(l\) と \(n\) の交点を \(\mathrm{B}\) とするとき、\(\mathrm{A,\,B}\) の座標を求めよ。</p>
                        </div>",
                'a_type' => 2,
                'a' => "\mathrm{A}({$Ax},\,{$Ay}),\,\mathrm{B}({$Bx},\,{$By})",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>\(\mathrm{A,\,B}\) ともに <span class=\"text-red-600\">\(x={$p}\)</span> 上にあるので、\(x\) 座標はいずれも \({$p}\) である。</p>
                            <p>\(\mathrm{A}\) は <span class=\"text-blue-600\">\({$m_str}\)</span> 上にあるので、その \(y\) 座標は \(y={$c} \\times" . $this->add_braket($p) . $this->add_plus($d) . " = {$Ay}\)。</p>
                            <p>\(\mathrm{B}\) は <span class=\"text-green-600\">\({$n_str}\)</span> 上にあるので、その \(y\) 座標は \(y={$a} \\times" . $this->add_braket($p) . "^2 = {$By}\)。</p>
                            <p>要するに \(x={$p}\) のときの \(y\) の値を求めればよいだけなのだが、</p>
                            <p>この問題文から下図のイメージを描けるようにしておくこと。</p>
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question','plot_par_e','plot_con_e');
    }

    // 二次関数（応用：交点と三角形の面積）
    public function quadratic_function_application01() {
        $unitname = "☆交点と三角形の面積";
        $result = $this->get_quadratic_function_application01();
        $question = $result['question'];
        $plot_par_q = $result['plot_par_q'];
        $plot_con_q = $result['plot_con_q'];
        $plot_par_e = $result['plot_par_e'];
        $plot_con_e = $result['plot_con_e'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_e','plot_con_e'));
    }
    public function get_quadratic_function_application01() {
        /***** 先に値を決める *****/
        // 曲線(y=ax^2)と直線(y=cx+d)の交点Pの x 座標を alpha, beta とする（alpha < 0, beta > 0）
        // a(x - alpha)(x - beta) = 0
        // ax^2 = a(alpha + beta)x - a*alpha*beta
        // y = ax^2, y = a(alpha + beta)x - a*alpha*beta = cx + d
        $alpha = -rand(2, 5);
        $beta = rand(2, 5);
        while (abs($alpha) == abs($beta)) {
            $beta = rand(2, 5);
        }

        /***** y = ax^2 *****/
        $a_numerator = rand(1, 3);
        $a_denominator = 1;

        // 約分しておく
        $sim_frac_a = $this->simplify_fraction($a_numerator, $a_denominator);
        $a_numerator = $sim_frac_a['numerator'];
        $a_denominator = $sim_frac_a['denominator'];

        $a = $a_numerator / $a_denominator;
        $a_str = $this->fracnum_to_str($a_numerator, $a_denominator, "", 1);
        $ax_str = $this->fracnum_to_str($a_numerator, $a_denominator, "x^2", 1);
        if ($a == 1) {
            $a_str2 = "";
        } else {
            $a_str2 = $a_str;
        }

        /***** y = cx + d *****/
        $c_numerator = $a_numerator * ($alpha + $beta);
        $c_denominator = $a_denominator;

        $c = $c_numerator / $c_denominator;
        $c_str = $this->fracnum_to_str($c_numerator, $c_denominator, "", 1);
        $cx_str = $this->fracnum_to_str($c_numerator, $c_denominator, "x", 1);

        // 切片
        $d_numerator = -$a_numerator * $alpha * $beta;
        $d_denominator = $a_denominator;
        
        // 約分しておく
        $sim_frac_d = $this->simplify_fraction($d_numerator, $d_denominator);
        $d_numerator = $sim_frac_d['numerator'];
        $d_denominator = $sim_frac_d['denominator'];

        $d = $d_numerator / $d_denominator;
        $d_str = $this->fracnum_to_str($d_numerator, $d_denominator, "", 1);

        // 直線と曲線の交点の y 座標
        $yp = $a_numerator * $beta**2 / $a_denominator;
        $yp_frac = $this->simplify_fraction($a_numerator * $beta**2, $a_denominator, "", 1);
        $yp_str = $this->fracnum_to_str($a_numerator * $beta**2, $a_denominator, "", 1);

        // △AOBの面積S (1/2) × (xp - xs) × yp
        $S_frac = $this->simplify_fraction(
            $d_numerator * ($beta - $alpha),
            2 * $d_denominator,
        );
        $S_str = $this->fracnum_to_str(
            $d_numerator * ($beta - $alpha),
            2 * $d_denominator,
            "",
            1
        );
        // 平行四辺形 OBPA の面積
        $S_OBPA_str = $this->fracnum_to_str(
            2 * $d_numerator * ($beta - $alpha),
            2 * $d_denominator,
            "",
            1
        );
        $S_OBPA = $d_numerator * ($beta - $alpha) / $d_denominator;

        // グラフ描画用
        $vb_width = 300;    //viewportの幅
        $vb_height = 300;   //viewportの高さ
        // 表示対象にする x, y の最小値と最大値（原点と交点は表示する）
        $vx_max = max(abs($alpha), abs($beta))*1.2;
        $vx_min = -$vx_max;
        // $vy_max = $a * max(abs($alpha), abs($beta))**2 * 1.2;
        $vy_max = $a * ($alpha**2 + $beta**2) * 1.2;
        $vy_min = -$vy_max / 10;
        $xscale = $vb_width / ($vx_max - $vx_min); //x縮尺
        $yscale = $vb_height / ($vy_max - $vy_min); //y縮尺

        // プロット用パラメータ
        $from_x = ceil($vx_min * $xscale);
        $from_y = -ceil($vy_min * $yscale);
        $to_x = ceil($vx_max * $xscale);
        $to_y = ceil($vy_max * $yscale);
        $y0 = $vb_height + (2 * $vy_min * $yscale); // y の位置は　y0 - y で表現
        
        /***** 点A, B の座標(viewbox) *****/
        // 問１
        $Ax = $alpha * $xscale;
        $Ay = $y0 - ($a * $alpha**2) * $yscale; 
        $Bx = $beta * $xscale;
        $By = $y0 - ($a * $beta**2) * $yscale; 
        $Dx = 0;    // 切片
        $Dy = $y0 - $d * $yscale; 

        // y = cx + d 
        $from_y1 = ($c * $vx_min + $d) * $yscale;
        $to_y1 = ($c * $vx_max + $d) * $yscale;
        // y = ax^2
        $from_y2 = ($a * $vx_min**2) * $yscale;
        $to_y2 = ($a * $vx_max**2) * $yscale;

        // 問２
        $alpha2 = -min(abs($alpha), $beta);      //alpha の方が原点に近いようにする。
        $beta2 = max(abs($alpha), $beta);
        $A2x = $alpha2 * $xscale;
        $A2y = $y0 - ($a * $alpha2**2) * $yscale; 
        $B2x = $beta2 * $xscale;
        $B2y = $y0 - ($a * $beta2**2) * $yscale; 
        $C2x = $A2x;
        $C2y = $y0;
        $D2x = $B2x;
        $D2y = $y0;
        $P2x = ($beta2 + $alpha2) * $xscale;
        $P2y = $y0 - $a * ($alpha2**2 + $beta2**2) * $yscale;
        $Ox = 0;
        $Oy = $y0;
        if($a == 1) {
            $a_alpha2 = "({$alpha2})^2";
        } {
            $a_alpha2 = "{$a} \\times ({$alpha2})^2";
        }
        if($a == 2) {
            $rev_coef = "";
        } else {
            $rev_coef = "\\times " . $this->fracnum_to_str(2, $a, "", 1);
        }

        // 直線ABの傾き
        // $slope_AB_str = ($a == 1) ? "t - " . abs($alpha2) : "{$a}(t - " . abs($alpha2) . ")";


        $plot_par_q = $plot_par_e = [
            'vb_width' => $vb_width,
            'vb_height' => $vb_height,
            'vb_xfrom' => $from_x,
            'vb_yfrom' => -$from_y,
            'vb_xto' => $to_x,
            'vb_yto' => -$to_y,
        ];

        $plot_con_common = "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"9\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <marker id=\"arrow2\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"4\" markerHeight=\"4\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"blue\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . $from_x . "\" y1=\"{$y0}\" x2 =\"" . $to_x . "\" y2=\"{$y0}\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . $y0 - $vy_min * $yscale . "\" x2=\"0\" y2=\"" . $y0 - $vy_max * $yscale . "\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <!-- 関数 -->
            <path d=\"M" . $from_x . "," . $y0 - $from_y2 . " Q0," . $y0 + $from_y2 . " " . $to_x . "," . $y0 - $to_y2 . "\" stroke=\"black\" stroke-width=\"2\" fill=\"none\"/>
        ";

        $plot_con_e1 = $plot_con_common;
        $plot_con_e1 .= "
            <!-- 関数 -->
            <line x1=\"" . $from_x . "\" y1=\"" . $y0 - $from_y1 . "\" x2=\"" . $to_x . "\" y2=\"" . $y0 - $to_y1 . "\" stroke=\"black\" stroke-width=\"2\" />
            <!-- △AOB -->
            <path d=\"M 0 {$y0} L {$Ax} {$Ay} L {$Dx} {$Dy} Z\" fill=\"blue\" fill-opacity=\"0.2\" stroke=\"black\" stroke-width=\"1\" />
            <path d=\"M 0 {$y0} L {$Dx} {$Dy} L {$Bx} {$By} Z\" fill=\"green\" fill-opacity=\"0.2\" stroke=\"black\" stroke-width=\"1\" />
            <!-- 高さ -->
            <line x1=\"{$Ax}\" y1=\"{$Ay}\" x2=\"0\" y2=\"{$Ay}\" stroke=\"blue\" stroke-width=\"2\" />
            <line x1=\"{$Bx}\" y1=\"{$By}\" x2=\"0\" y2=\"{$By}\" stroke=\"green\" stroke-width=\"2\" />
            <!-- 補助線 -->
            <line x1=\"{$Ax}\" y1=\"{$Ay}\" x2=\"{$Ax}\" y2=\"{$y0}\" stroke=\"blue\" stroke-dasharray=\"4\" />
            <line x1=\"{$Bx}\" y1=\"{$By}\" x2=\"{$Bx}\" y2=\"{$y0}\" stroke=\"green\" stroke-dasharray=\"4\" />
            <!-- 文字の書き込み -->
            <text x=\"5\" y=\"" . $y0 + 20 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                O
            </text>
            <text x=\"" . $Ax . "\" y=\"" . $Ay - 10 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                A
            </text>
            <text x=\"" . $Bx - 10 . "\" y=\"" . $By - 10 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                B
            </text>
            <text x=\"5\" y=\"" . $Dy - 10 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                {$d}
            </text>
            <text x=\"" . $Ax - 10 . "\" y=\"" . $y0 + 20 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                {$alpha}
            </text>
            <text x=\"" . $Bx - 10 . "\" y=\"" . $y0 + 20 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                {$beta}
            </text>
        ";

        $plot_con_q2 = $plot_con_common;
        $plot_con_q2 .= "
            <!-- 平行四辺形 -->
            <path d=\"M 0 {$y0} L {$B2x} {$B2y} L {$P2x} {$P2y} L {$A2x} {$A2y} Z\" fill=\"none\" stroke=\"black\" stroke-width=\"2\" />
            <!-- 文字の書き込み -->
            <text x=\"5\" y=\"" . $y0 + 20 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                O
            </text>
            <text x=\"" . $A2x - 10 . "\" y=\"" . $A2y - 15 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                A
            </text>
            <text x=\"" . $B2x - 10 . "\" y=\"" . $B2y - 10 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                B
            </text>
            <text x=\"" . $P2x . "\" y=\"" . $P2y - 10 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                P
            </text>
        ";

        $plot_con_e2 = $plot_con_q2;
        $plot_con_e2 .= "
            <!-- 台形 -->
            <path d=\"M {$A2x} {$A2y} L {$Ox} {$Oy} L {$B2x} {$B2y} Z\" fill=\"green\" fill-opacity=\"0.2\" />
            <!-- 三角形 -->
            <path d=\"M {$Ox} {$Oy} L {$A2x} {$A2y} L {$C2x} {$C2y} Z\" fill=\"red\" fill-opacity=\"0.2\" />
            <path d=\"M {$Ox} {$Oy} L {$D2x} {$D2y} L {$B2x} {$B2y} Z\" fill=\"blue\" fill-opacity=\"0.2\" />

            <!-- 関数 -->
            <line x1=\"" . $A2x . "\" y1=\"" . $A2y . "\" x2=\"" . $B2x . "\" y2=\"" . $B2y . "\" stroke=\"black\" stroke-width=\"2\" />
            <!-- 補助線 -->
            <line x1=\"{$A2x}\" y1=\"{$A2y}\" x2=\"{$A2x}\" y2=\"{$y0}\" stroke=\"black\" stroke-dasharray=\"4\" />
            <line x1=\"{$B2x}\" y1=\"{$B2y}\" x2=\"{$B2x}\" y2=\"{$y0}\" stroke=\"black\" stroke-dasharray=\"4\" />
            <!-- 文字の書き込み -->
            <text x=\"" . $C2x - 20 . "\" y=\"" . $C2y - 5 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                C
            </text>
            <text x=\"" . $B2x - 20 . "\" y=\"" . $y0 - 5 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                D
            </text>
            <text x=\"" . $A2x - 10 . "\" y=\"" . $y0 + 20 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                {$alpha2}
            </text>
            <text x=\"" . $B2x - 10 . "\" y=\"" . $y0 + 20 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                t
            </text>
        ";

        $c_div_a_abs = $this->fracnum_to_str(abs($c), $a, "x", 1);
        $c_div_a_sign_not = ($c > 0) ? "-" : "+";
        $d_div_a = $this->fracnum_to_str($d, $a, "", 1);
        $e_add_str = "";
        if($a != 1) {
            $e_add_str = "x^2 {$c_div_a_sign_not} {$c_div_a_abs} - {$d_div_a} &= 0 \\\\";
        }
        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "
                    <div class=\"leading-[2] mt-4\">
                        <p>曲線 \(\displaystyle y = {$ax_str}\) と、直線 \(\displaystyle y = {$cx_str} + {$d_str}\) の交点のうち、</p>
                        <p>\(x < 0\) の点を \(\mathrm{A}\)、\(x > 0\) の点を \(\mathrm{B}\) とする。</p>
                        <p>原点を \(\mathrm{O}\) とするとき、\(\\triangle \mathrm{AOB}\) の面積を求めよ。</p>
                    </div>",
                'a_type' => 2,
                'a' => "{$S_str}",
                'e_type' => 8,
                'e' => "
                    <div class=\"leading-[2] mt-4 mb-4\">
                        <p>まず、下図のようにグラフの概形を描き、求める三角形のイメージを掴むこと。</p>
                        <p>さて、交点では曲線と直線の \(y\) 座標が一致するので、\({$ax_str} = {$c}x + {$d}\) が成り立つ。</p>
                        \[
                            \\begin{aligned}
                                {$ax_str} &= {$c}x + {$d} \\\\
                                {$ax_str} " . $this->add_plus(-$c) . "x - {$d} &= 0 \\\\
                                {$e_add_str}
                                (x + " . abs($alpha) . ")(x - {$beta}) &= 0 \\\\
                                \\therefore x &= {$alpha},\,{$beta}
                            \\end{aligned}
                        \]
                        <p>\(x < 0\) の交点が \(\mathrm{A}\) なので、\(\mathrm{A}\) の \(x\) 座標が \({$alpha}\)、\(\mathrm{B}\) の \(x\) 座標が \({$beta}\) である。</p>
                        <p>
                            ところで、\(\\triangle \mathrm{AOB}\) は、下図のように
                            <span class=\"bg-blue-200\">青い部分</span>と
                            <span class=\"bg-green-200\">緑色の部分</span>に分けられる。
                        </p>
                        <p>
                            \(y\) 軸と重なる部分を底辺とすれば、
                            <span class=\"bg-blue-200\">青い部分は底辺が \({$d}\)、高さが \(" . -$alpha . "\) の三角形</span>である。
                        </p>
                        <p>同様に、<span class=\"bg-green-200\">緑色の部分は底辺が \({$d}\)、高さが \({$beta}\) の三角形</span>である。</p>
                        <p>これらの面積を合計すれば \(\\triangle \mathrm{AOB}\) の面積になるので、その面積を \(S\) とすると、</p>
                        \[
                            \\begin{aligned}
                                S &= \\left( \\frac{1}{\,2\,} \\times {$d} \\times " . -$alpha . " \\right)
                                        + \\left( \\frac{1}{\,2\,} \\times {$d} \\times {$beta} \\right) \\\\
                                    &= \\frac{1}{\,2\,} \\times {$d} \\times \\left(" . -$alpha . " + {$beta} \\right) \\\\
                                    &= \\frac{1}{\,2\,} \\times {$d} \\times " . -$alpha + $beta . " \\\\
                                    &= {$S_str}
                            \\end{aligned}
                        \]
                    </div>",
                'pq' => "",
                'pe' => $plot_con_e1,
            ],
            [
                'q_type' => 8,
                'q' => "
                    <div class=\"leading-[2] mt-4 mb-4\">
                        <p>下図のように、曲線 \(\displaystyle y = {$ax_str}\) 上に点 A, B がある。点 A の \(x\) 座標は \({$alpha2}\) である。</p>
                        <p>原点を O とし、平行四辺形 OBPA の面積が \({$S_OBPA_str}\) のとき、点 B の座標を求めよ。</p> 
                    </div>",
                'a_type' => 2,
                'a' => "({$beta2}," . $a * $beta2**2 . ")",
                'e_type' => 8,
                'e' => "
                    <div class=\"leading-[2] mt-4 mb-4\">
                        <p>点 A, B から \(x\) 軸に垂線を下ろし、\(x\) 軸との交点をそれぞれ C, D とする。</p>
                        <p>
                            平行四辺形 OBPA の面積が \({$S_OBPA_str}\) のとき、
                            <span class=\"bg-green-200\">△OAB</span> 
                            の面積はその半分の \({$S_str}\) である。
                        </p>
                        <p>
                            下図より、<span class=\"bg-green-200\">△OAB</span>
                            = □ACDB － <span class=\"bg-red-200\">△OAC</span> 
                            － <span class=\"bg-blue-200\">△ODB</span> なので、</p>
                        \[
                            \\begin{aligned}
                                {$S_str} &= \\left\{ \\frac{1}{\,2\,} (\mathrm{AC} + \mathrm{DB}) \\times \mathrm{CD} \\right\}
                                    - \\frac{1}{\,2\,} \mathrm{OC} \\times \mathrm{AC} - \\frac{1}{\,2\,} \mathrm{OD} \\times \mathrm{BD} \\\\
                                {$S_str} &= \\frac{1}{\,2\,} \\left\{ {$a_alpha2} + {$a_str2}\,t^2 \\right\} (t + " .  abs($alpha2) . ")
                                    - \\frac{1}{\,2\,} \\times " . abs($alpha2) . " \\times {$a_alpha2}
                                    - \\frac{1}{\,2\,} \\times t \\times {$a_str2}\,t^2 \\\\
                                {$S_str} &= \\frac{{$a}}{\,2\,} (" . $alpha2**2 . " + t^2)(t + " .  abs($alpha2) . ")
                                    - \\frac{{$a}}{\,2\,} \\times " . abs($alpha2) . " \\times " . $alpha2**2 . "
                                    - \\frac{{$a}}{\,2\,} \\times t^3 \\\\
                                {$S_str} {$rev_coef} &= (" . $alpha2**2 . " + t^2)(t + " .  abs($alpha2) . ")
                                    - " . abs($alpha2) . " \\times " . $alpha2**2 . " - t^3 \\\\
                                " . $S_OBPA / $a . " &= (t^3 + " . abs($alpha2) . "\,t^2 + " . $alpha2**2 . "\,t + " .  abs($alpha2) . " \\times " . $alpha2**2 . ")
                                    - " . abs($alpha2) . " \\times " . $alpha2**2 . " - t^3 \\\\
                                " . $S_OBPA / $a . " &= " . abs($alpha2) . "\,t^2 + " . $alpha2**2 . "\,t \\\\
                                " . abs($alpha2) . "\,t^2 + " . $alpha2**2 . "\,t - " . $S_OBPA / $a . " &= 0\\\\
                                t^2 + " . abs($alpha2) . "\,t - " . $S_OBPA / ($a * abs($alpha2)) . " &= 0 \\\\
                                (t - {$beta2})(t + " . $S_OBPA / ($a * abs($alpha2) * $beta2) . ") &= 0 \\\\
                            \\end{aligned}
                        \]
                        <p>よって、\(t > 0\) より、\(t = {$beta2}\) である。点 B の \(y\) 座標は、\({$a_str} \\times {$beta2}^2 = " . $a * $beta2**2 . "\)。</p> 
                    </div>",
                'pq' => $plot_con_q2,
                'pe' => $plot_con_e2,
            ],
        ];
                        // <p>点 B の \(x\) 座標を \(t\) とおくと、点 B の座標は \((t,\,{$a_str}\,t^2)\) と表せる。これより、直線 AB の傾きは、</p>
                        // $$
                        //     \\frac{\,{$a_str2}\,t^2 - \{ {$a_str2} \\times (-" . abs($alpha2) . ")^2\} \,}{\,t - (-" . abs($alpha2) . ")\,}
                        //     = \\frac{\,{$a}(t^2 - " . abs($alpha2)**2 . ")\,}{\,t + " . abs($alpha2) . "\,}
                        //     = \\frac{\,{$a}(t + " . abs($alpha2) . ")(t {$alpha2})\,}{\,t + " . abs($alpha2) . "\,}
                        //     = {$slope_AB_str}.
                        // $$
                        // <p>よって、直線 AB は \(y = {$slope_AB_str}x + d\) とおける。点 A の座標 \(({$alpha2}," . $a * $alpha2**2 . ")\) を代入すると、</p>
                        // <p>\(" . $a * $alpha2**2 . " = {$a_str2}(t - " . abs($alpha2) . ") \\times ({$alpha2}) + d\) となるので、これを解くと \(d = {$d}\).</p>
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $plot_con_q = $question['pq'];
        $plot_con_e = $question['pe'];
        return compact('question','plot_par_q','plot_con_q','plot_par_e','plot_con_e');
    }

    // 反比例と一次関数
    public function invpro_and_linear_function() {
        $unitname = "☆反比例と一次関数";
        $result = $this->get_invpro_and_linear_function();
        $question = $result['question'];
        $plot_par_q = $result['plot_par_q'];
        $plot_con_q = $result['plot_con_q'];
        $plot_par_e = $result['plot_par_e'];
        $plot_con_e = $result['plot_con_e'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_e','plot_con_e'));
    }
    public function get_invpro_and_linear_function() {
        /***** 関数生成 ******/
        // 反比例
        $a_seed =  [2, 3, 6, 8, 9, 12];
        $a = $a_seed[rand(0, count($a_seed) - 1)];
        $func_str = "\\frac{{$a}}{\,x\,}";  // 関数形（表示用）
        // 一次関数(y=cx+d) (※)解説では、このcをaと表記する。
        $d = rand(1, 10);
        $c_numerator = 3 * $d**2;   // 反比例の曲線との交点のx座標に平方根が残らないように、d^2 + 4ac = 4d^2 になるようにする（c=3d^2/4a）
        $c_denominator = 4 * $a;
        $c = $c_numerator / $c_denominator;
        $cx_frac = $this->fracnum_to_str($c_numerator, $c_denominator, "x", 1);
        $x_Q = - $d/$c;
        $S_OPQ_frac = [
            'numerator' => 3*$c_denominator*$d**2,
            'denominator' => 4*$c_numerator
        ]; 
        $S_OPQ_str = $this->fracnum_to_str($S_OPQ_frac['numerator'], $S_OPQ_frac['denominator'], "", 1);
        $x_P_frac = [
            'numerator' => $a * $d * $c_denominator * $S_OPQ_frac['denominator'],
            'denominator' => 2 * $c_numerator * $S_OPQ_frac['numerator'],
        ];
        $y_P_frac = [
            'numerator' => $a * $x_P_frac['denominator'],
            'denominator' => $x_P_frac['numerator'],
        ];
        $x_P = $x_P_frac['numerator'] / $x_P_frac['denominator'];
        $y_P = $y_P_frac['numerator'] / $y_P_frac['denominator'];        
        $x_P_str = $this->fracnum_to_str($x_P_frac['numerator'], $x_P_frac['denominator'], "", 1);
        $y_P_str = $this->fracnum_to_str($y_P_frac['numerator'], $y_P_frac['denominator'], "", 1);
        $ax_P_str = $this->fracnum_to_str($d * $a * $S_OPQ_frac['denominator'], 2 * $S_OPQ_frac['numerator'], "", 1);

        $x_max = max(ceil(-$x_Q), $x_P_frac['numerator']/$x_P_frac['denominator']) + 2;
        $x_min = -$x_max;
        $y_max = ceil($y_P_frac['numerator']/$y_P_frac['denominator']) + 2;
        $y_min = -$y_max;

        // グラフ描画用パラメータ
        $size = 400;    //viewportの大きさ
        $margin = 0;   // 余白の大きさ
        $x_range = $x_max - $x_min; //実際のx座標の範囲（-6<x<6 なら12）
        $y_range = $y_max - $y_min; //実際のy座標の範囲（-6<y<6 なら12）
        $x_unit = ($size - 2 * $margin) / $x_range;    // SVGでの x 1つ分の大きさ
        $y_unit = ($size - 2 * $margin) / $y_range;    // SVGでの y 1つ分の大きさ
        $x_delimiter_size = 5;  // 目盛りの値を表示する単位
        $y_delimiter_size = 5;

        // $x_min = - $x_range / 2;
        // $x_max = $x_range / 2;
        // $y_min = - $y_range / 2;
        // $y_max = $y_range / 2;

        $l_min = $c * $x_min + $d;  // 直線 y=cx+d の最小値（グラフの左端）
        $l_max = $c * $x_max + $d;  // 直線 y=cx+d の最大値（グラフの右端）

        // 座標
        $Px = $x_P * $x_unit;
        $Py = -$y_P * $y_unit;
        $Qx = $x_Q * $x_unit;

        $plot_par_q = $plot_par_e = [
            'vb_width' => $size,
            'vb_height' => $size,
            'vb_xfrom' => $x_min * $x_unit,
            'vb_yfrom' => $y_min * $y_unit,
        ];

        // 座標を計算して配列に格納
        $points_p = $points_n = []; //座標を格納する配列（p:x>0、n:x<0）
        $dx = 0.1;
        for ($x = $dx; $x <= $x_max; $x += $dx) {
            $y = $a / $x;

            // 数学座標をSVG座標に変換する
            $svgXp = $x * $x_unit;
            $svgYp = -$y * $y_unit;   // y はSVGでは下方向が正
            $svgXn = -$x * $x_unit;
            $svgYn = $y * $y_unit;   // y はSVGでは下方向が正

            $points_p[] = "$svgXp,$svgYp";
            $points_n[] = "$svgXn,$svgYn";
        }
        $path_p = implode(' ', $points_p);
        $path_n = implode(' ', $points_n);

        // 座標軸を作成
        $plot_axis_main = "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"9\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . $x_min * $x_unit . "\" y1=\"0\" x2 =\"" . $x_max * $x_unit . "\" y2=\"0\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . $y_min * $y_unit . "\" x2=\"0\" y2=\"" . $y_max * $y_unit . "\" stroke=\"black\" stroke-width=\"3\" marker-start=\"url(#arrow)\"/>
        ";

        // // 座標軸（補助線）と区切りの目盛りを作成
        // $plot_axis_sub = $plot_axis_delimiter = "";
        // for ($x = $x_min; $x <= $x_max; $x++) {
        //     $plot_axis_sub .= "<line x1=\"" . $x * $x_unit . "\" y1=\"" . $y_min * $y_unit . "\" x2=\"" . $x * $x_unit . "\" y2=\"" . $y_max * $y_unit . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
        //     if (($x != 0) && ($x % $x_delimiter_size == 0)) {
        //         $plot_axis_delimiter .= "
        //             <line x1=\"" . $x * $x_unit . "\" y1=\"" . -0.2 * $y_unit . "\" x2=\"" . $x * $x_unit . "\" y2=\"" . 0.2 * $y_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
        //             <text x=\"" . $x * $x_unit . "\" y=\"" . -0.4 * $y_unit . "\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"20\" fill=\"black\" >
        //                 {$x}
        //             </text>
        //         ";
        //     }
        // }
        // for ($y = $y_min; $y <= $y_max; $y++) {
        //     $plot_axis_sub .= "<line x1=\"" . $x_min * $x_unit . "\" y1=\"" . $y * $y_unit . "\" x2 =\"" . $x_max * $x_unit . "\" y2=\"" . $y * $y_unit . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
        //     if (($y != 0) && ($y % $x_delimiter_size == 0)) {
        //         $plot_axis_delimiter .= "
        //             <line x1=\"" . -0.2 * $x_unit . "\" y1=\"" . $y * $y_unit . "\" x2=\"" . 0.2 * $x_unit . "\" y2=\"" . $y * $y_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
        //             <text x=\"" . -0.6 * $x_unit . "\" y=\"" . $y * $y_unit . "\" text-anchor=\"middle\" dominant-baseline=\"middle\" font-weight=\"bold\" font-size=\"20\" fill=\"black\" >
        //                 " . -$y . "
        //             </text>
        //         ";
        //     }
        // }

        // 問題用のグラフ作成
        $plot_con_q = $plot_axis_main . "
            <!-- 関数 -->
            <polyline points=\"{$path_p}\" fill=\"none\" stroke=\"black\" stroke-width=\"2\"/>
            <polyline points=\"{$path_n}\" fill=\"none\" stroke=\"black\" stroke-width=\"2\"/>
            <line x1=\"" . $x_min * $x_unit . "\" y1=\"" . -$l_min * $y_unit . "\" x2=\"" . $x_max * $x_unit . "\" y2=\"" . -$l_max * $y_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
            <!-- 座標 -->
            <text x=\"" . $x_P * $x_unit + 5 . "\" y=\"" . -$y_P * $y_unit + 10 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                P
            </text>
            <text x=\"" . $x_Q * $x_unit - 10 . "\" y=\"" . -5 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                Q
            </text>
            <text x=\"" . 0 + 10 . "\" y=\"" . -5 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >
                O
            </text>
            <!-- 三角形 -->
            <path d=\"M 0 0 L {$Px} {$Py} L {$Qx} 0 Z\" fill=\"blue\" fill-opacity=\"0.2\" stroke=\"black\" stroke-width=\"1\" />
        ";

        $plot_con_e = "";
        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 8,
                'q' => "
                    <div class=\"leading-[2] my-4\">
                        <p>\(\displaystyle y = {$func_str}\) の曲線と、傾きが正で切片が \({$d}\) の直線がある。</p>
                        <p>\(x>0\) での曲線と直線の交点を \(\mathrm{P}\)、直線と \(x\) 軸との交点を \(\mathrm{Q}\)、原点を \(\mathrm{O}\) とする。</p>
                        <p><span class=\"bg-blue-200\">\(\\triangle \mathrm{OPQ}\)</span> の面積が \({$S_OPQ_str}\) のとき、点 \(\mathrm{P}\) の座標を求めなさい。</p>
                    </div>",
                'a_type' => 2,
                'a' => "({$x_P_str},\,{$y_P_str})",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2]\">
                            <p>直線の式は、\(y = ax + {$d}\) と表せる。交点では直線と曲線の両式が満たされるので、</p>
                            <p>それらの連立方程式を解くのが定石だが、\(a\) が不定なのでまだ解くことができない。</p>
                            <p>そこでひとまず、与えられている \(\\triangle \mathrm{OPQ} = {$S_OPQ_str}\) の利用を考える。点 \(\mathrm{P},\,\mathrm{Q}\) の座標を</p>
                            <p>それぞれ \((x_P,\,y_P),\,(x_Q,\,0)\) とすると、\(\\triangle \mathrm{OPQ}\) は底辺が \(\mathrm{OQ}\)、高さが \(y_P\) の三角形なので、</p>
                            $$ \\frac{1}{\,2\,} \\times \mathrm{OQ} \\times y_P = {$S_OPQ_str} ・・・①$$
                            <p>これより、\(x_Q\) が求まれば \(\mathrm{OQ}\) もわかり、①式は \(y_P\) について解けそうである。</p>
                            <p>さて、\(\mathrm{Q}\) は直線上にあるので、その式に座標を代入すると、\(0 = ax_Q + {$d}\)。</p>
                            <p>
                                よって、\(\displaystyle x_Q = -\\frac{\,{$d}\,}{a}\)。\(x_Q < 0\) なので、
                                \(\displaystyle \mathrm{OQ} = -x_Q = \\frac{\,{$d}\,}{a}\)。これを①式に代入すると、
                            </p>
                            $$ \\frac{1}{\,2\,} \\times \\frac{\,{$d}\,}{a} \\times y_P = {$S_OPQ_str} $$
                            <p>ここで、点 \(\mathrm{P}\) は曲線上にあるため、\(\displaystyle y_P = \\frac{\,{$a}\,}{x_P}\) であり、これを上式に代入すると、</p>
                            $$ \\frac{1}{\,2\,} \\times \\frac{\,{$d}\,}{a} \\times \\frac{\,{$a}\,}{x_P} = {$S_OPQ_str} $$
                            <p>まだ文字が２つ残っているものの、これを整理すれば次の関係式が得られる。</p>
                            $$ ax_P = {$ax_P_str} ・・・② $$
                            <p>\(a\) についての制約が求まったので、改めて直線と曲線の両式の連立方程式を考えてみよう。</p>
                            <p>
                                点 \(\mathrm{P}\) において、\(\displaystyle ax_P + {$d} = \\frac{\,{$a}\,}{\,x_P\,}\)。
                                これに②式を代入すれば、\(\displaystyle {$ax_P_str} + {$d} = \\frac{\,{$a}\,}{\,x_P\,}\)。
                            </p>
                            <p>すると、これは \(x_P\) だけの方程式になる。これを解いて、\(\displaystyle x_P = {$x_P_str}\)。</p>
                            <p>さらに、これを曲線の式に代入すれば、\(\displaystyle y_P = \\frac{\,{$a}\,}{\,x_P\,} = {$y_P_str}\)。</p>
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question','plot_par_q','plot_con_q','plot_par_e','plot_con_e');
    }

    // 相似と面積比
    public function similarity() {
        $unitname = "相似と面積比";
        $result = $this->get_similarity();
        $question = $result['question'];
        $plot_par_q = $result['plot_par_q'];
        $plot_con_q = $result['plot_con_q'];
        $plot_par_e = $result['plot_par_e'];
        $plot_con_e = $result['plot_con_e'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_e','plot_con_e'));
    }
    public function get_similarity() {
        // グラフ描画用
        $size = 400;    //viewportの大きさ（仮）
        $margin = 40;
        $vb_width = $size;
        $vb_height = $size;
        
        
        // 変数
        $base = $size * 3 / 4;  // 底辺BCの長さ

        // DP:PC = m:n
        $m_seed = rand(1, 5);
        $n_seed = rand(1, 5);
        $mn_frac = $this->simplify_fraction($m_seed, $n_seed);
        $m = $mn_frac['numerator'];
        $n = $mn_frac['denominator'];
        $m_add_n = $m + $n;

        // BA:AH = s:t
        $s_seed = rand(3, 5);
        $t_seed = rand(1, 3);
        $st_frac = $this->simplify_fraction($s_seed, $t_seed);
        $s = $st_frac['numerator'];
        $t = $st_frac['denominator'];

        /****** 問１ *****/
        $theta = M_PI / 3;    // BAとBCのなす角（ラジアン）
        // 各頂点の座標
        $Ax = $base / 3;
        $Ay = -$base * 1.5 * cos($theta);
        // $Ay = -$base * 2 / 3;
        $Bx = 0;
        $By = 0;
        $Cx = $base;
        $Cy = 0;
        $Dx = $Ax + $base;
        $Dy = $Ay;
        $Fx = $Cx * ($m + $n) / ($m + 2 * $n);
        $Fy = 0;
        $Ex = $Fx + $Ax;
        $Ey = $Ay;
        $Px = $Cx + $Ax * $n / ($m + $n);
        $Py = $Cy + $Ay * $n / ($m + $n);
        $Gx = $Px * $Ay * $Cx / ($Py * ($Cx - $Ax) + $Px * $Ay);
        $Gy = $Py / $Px * $Gx;

        $S_CGF = $this->fracnum_to_str($n**2, ($m_add_n + $n)**2 * 2, "", 1);
        /***** 変曲点（比率を示す点線描画用） *****/
        $d = 20;    // 線分からの距離
        
        $T_ABx = ($Ax/2 - $d * sin($theta));   // 表示場所（x）
        $T_ABy = ($Ay/2 - $d * cos($theta));   // 表示場所（y）
        $Q_ABx = ($Ax/2 - 2 * $d * sin($theta));  // 変曲点x
        $Q_ABy = ($Ay/2 - 2 * $d * cos($theta));  // 変曲点y

        $T_DPx = (($Dx+$Px)/2 + $d * sin($theta));   // 表示場所（x）
        $T_DPy = (($Dy+$Py)/2 + $d * cos($theta));   // 表示場所（y）
        $Q_DPx = (($Dx+$Px)/2 + 2 * $d * sin($theta));  // 変曲点x
        $Q_DPy = (($Dy+$Py)/2 + 2 * $d * cos($theta));  // 変曲点y

        $T_PCx = (($Px+$Cx)/2 + $d * sin($theta));   // 表示場所（x）
        $T_PCy = ($Py/2 + $d * cos($theta));   // 表示場所（y）
        $Q_PCx = (($Px+$Cx)/2 + 2 * $d * sin($theta));  // 変曲点x
        $Q_PCy = ($Py/2 + 2 * $d * cos($theta));  // 変曲点y

        // 角度の記号用
        $ur = $base / 14;
        $urx = $ur * cos($theta);
        $ury = $ur * sin($theta);


        $vb_xfrom = -$margin;
        $vb_width = $Dx + 2 * $margin;
        $vb_yfrom = $Ay - $margin;
        $vb_height = abs($Ay) + 2 * $margin;
        
        $plot_par_q = $plot_par_e = [
            'vb_width' => $vb_width,
            'vb_height' => $vb_height,
            'vb_xfrom' => $vb_xfrom,
            'vb_yfrom' => $vb_yfrom,
        ];

        $plot_q1_base = "
            <!-- 平行四辺形 -->
            <path d=\"M{$Ax} {$Ay} L {$Bx} {$By} L {$Cx} {$Cy} L {$Dx} {$Dy} Z\" fill=\"none\" stroke=\"black\" stroke-width=\"2\" />
            <!-- 補助線 -->
            <line x1=\"{$Ax}\" y1=\"{$Ay}\" x2=\"{$Cx}\" y2=\"{$Cy}\" stroke=\"black\" stroke-width=\"1\" />
            <line x1=\"{$Ex}\" y1=\"{$Ey}\" x2=\"{$Fx}\" y2=\"{$Fy}\" stroke=\"black\" stroke-width=\"1\" />
            <line x1=\"{$Bx}\" y1=\"{$By}\" x2=\"{$Px}\" y2=\"{$Py}\" stroke=\"black\" stroke-width=\"1\" />
            <!-- 頂点 -->
            <text x=\"" . $Ax - 5 . "\" y=\"" . $Ay - 5 . "\" font-weight=\"bold\" font-size=\"18\">A</text>
            <text x=\"" . $Bx - 5 . "\" y=\"" . $By + 20 . "\" font-weight=\"bold\" font-size=\"18\">B</text>
            <text x=\"" . $Cx - 5 . "\" y=\"" . $Cy + 20 . "\" font-weight=\"bold\" font-size=\"18\">C</text>
            <text x=\"" . $Dx - 5 . "\" y=\"" . $Dy - 5 . "\" font-weight=\"bold\" font-size=\"18\">D</text>
            <text x=\"" . $Ex - 5 . "\" y=\"" . $Ey - 5 . "\" font-weight=\"bold\" font-size=\"18\">E</text>
            <text x=\"" . $Fx - 5 . "\" y=\"" . $Fy + 20 . "\" font-weight=\"bold\" font-size=\"18\">F</text>
            <text x=\"" . $Gx - 25 . "\" y=\"" . $Gy . "\" font-weight=\"bold\" font-size=\"18\">G</text>
            <text x=\"" . $Px + 10 . "\" y=\"" . $Py + 10 . "\" font-weight=\"bold\" font-size=\"18\">P</text>
            ";

        $plot_q1 = $plot_q1_base;
        $plot_e1 = $plot_q1_base .= "
            <!-- 三角形 -->
            <path d=\"M {$Gx} {$Gy} L {$Ax} {$Ay} L {$Bx} {$By} Z\" fill=\"blue\" fill-opacity=\"0.2\"/>
            <path d=\"M {$Px} {$Py} L {$Gx} {$Gy} L {$Cx} {$Cy} Z\" fill=\"green\" fill-opacity=\"0.2\"/>
            <path d=\"M {$Cx} {$Cy} L {$Gx} {$Gy} L {$Fx} {$Fy} Z\" fill=\"red\" fill-opacity=\"0.2\"/>
            <path d=\"M {$Cx} {$Cy} L {$Ax} {$Ay} L {$Bx} {$By} Z\" fill=\"none\" stroke=\"red\" stroke-width=\"2\" />
            <!-- 比率 -->
            <path d=\"M{$Ax},{$Ay} Q{$Q_ABx},{$Q_ABy} {$Bx},{$By}\" stroke=\"black\" stroke-width=\"1\" fill=\"none\" stroke-dasharray=\"4\"/>
            <circle cx=\"" . $T_ABx . "\" cy=\"" . $T_ABy . "\" r=\"14\" fill=\"white\" stroke=\"black\" stroke-width=\"1\" />
            <text x=\"" . $T_ABx - 7 . "\" y=\"" . $T_ABy + 5 . "\" font-weight=\"bold\" font-size=\"18\">{$m_add_n}</text>
            <path d=\"M{$Dx},{$Dy} Q{$Q_DPx},{$Q_DPy} {$Px},{$Py}\" stroke=\"black\" stroke-width=\"1\" fill=\"none\" stroke-dasharray=\"4\"/>
            <circle cx=\"" . $T_DPx . "\" cy=\"" . $T_DPy . "\" r=\"14\" fill=\"white\" stroke=\"black\" stroke-width=\"1\" />
            <text x=\"" . $T_DPx - 7 . "\" y=\"" . $T_DPy + 5 . "\" font-weight=\"bold\" font-size=\"18\">{$m}</text>
            <path d=\"M{$Px},{$Py} Q{$Q_PCx},{$Q_PCy} {$Cx},{$Cy}\" stroke=\"black\" stroke-width=\"1\" fill=\"none\" stroke-dasharray=\"4\"/>
            <circle cx=\"" . $T_PCx . "\" cy=\"" . $T_PCy . "\" r=\"14\" fill=\"white\" stroke=\"black\" stroke-width=\"1\" />
            <text x=\"" . $T_PCx - 7 . "\" y=\"" . $T_PCy + 5 . "\" font-weight=\"bold\" font-size=\"18\">{$n}</text>
            <!-- 同じ角度の印 -->
            <circle cx=\"" . $Ax + 4 . "\" cy=\"" . $Ay + 16 . "\" r=\"3\" fill=\"none\" stroke=\"black\" stroke-width=\"1.5\" />
            <circle cx=\"" . $Gx + 4 . "\" cy=\"" . $Gy + 16 . "\" r=\"3\" fill=\"none\" stroke=\"black\" stroke-width=\"1.5\" />
            <circle cx=\"" . $Cx . "\" cy=\"" . $Cy - 16 . "\" r=\"3\" fill=\"none\" stroke=\"black\" stroke-width=\"1.5\" />
            <circle cx=\"" . $Bx + 20 . "\" cy=\"" . $By - 20 . "\" r=\"3\" fill=\"black\" stroke=\"black\" stroke-width=\"1.5\" />
            <circle cx=\"" . $Px - 20 . "\" cy=\"" . $Py + 20 . "\" r=\"3\" fill=\"black\" stroke=\"black\" stroke-width=\"1.5\" />
            <path d=\"M {$ur} 0 A {$ur} {$ur}, 0, 0, 0, {$urx} " . -$ury . "\" fill=\"transparent\" stroke=\"red\" stroke-width=\"2\" />   
            <path d=\"M " . $Fx + $ur . " 0 A {$ur} {$ur}, 0, 0, 0, " . $Fx + $urx . " " . -$ury . "\" fill=\"transparent\" stroke=\"red\" stroke-width=\"2\" />   

        ";
            // <!-- 補助線追加 -->
            // <line x1=\"{$Cx}\" y1=\"{$Cy}\" x2=\"{$Ax}\" y2=\"{$Ay}\" stroke=\"red\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
            // <!-- 頂点追加 -->
            // <text x=\"" . $Ax - 5 . "\" y=\"" . $Ay - 5 . "\" font-weight=\"bold\" font-size=\"18\">A</text>

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $q_common = "
            <p>下図の平行四辺形 ABCD について、DP : PC = {$m} : {$n} とする。</p>
            <p>AC と BP の交点を G とし、G を通り AB に平行な線分 EF を引く。</p>
        ";
                            // <p>
                            //     それぞれ等しいので、△GAB ∽ △GCP。相似比は {$m_add_n} : {$n} なので、
                            //     その面積比は {$m_add_n}\(^2\) : {$n}\(^2\) = " . $m_add_n**2 . " : " . $n**2 . "。
                            // </p>
        $questions = [
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2]\">
                            {$q_common}
                            <p>△CGF の面積は、平行四辺形 ABCD の面積の何倍か。</p>
                        </div>",
                'a_type' => 2,
                'a' => "{$S_CGF} 倍",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>
                                平行四辺形 ABCD の面積を \(S\) とする。AB = DP + PC より、DP : PC = {$m} : {$n} なら 
                                <span class=\"underline\">AB : PC = {$m_add_n} : {$n}</span>。
                            </p>
                            <p>AB//PC で平行線の錯角は等しいから、∠GAB = ∠GCP、∠GBA = ∠GPC。</p>
                            <p>
                                よって、２組の角がそれぞれ等しいので、
                                <span class=\"bg-blue-200\">△GAB</span>
                                 ∽ 
                                <span class=\"bg-green-200\">△GCP</span>
                                。相似比は {$m_add_n} : {$n} なので、
                                <span class=\"underline\">AG : CG = {$m_add_n} : {$n}</span>。
                            </p>
                            <p>また、AB//GF より、平行線の同位角は等しいから、∠CAB = ∠CGF、∠CBA = ∠CFG。</p>
                            <p>
                                よって、２組の角がそれぞれ等しいので、
                                <span class=\"text-red-500\">△CAB</span>
                                 ∽ 
                                <span class=\"bg-red-200\">△CGF</span>
                                。相似比は 
                                <span class=\"underline\">CA : CG</span>
                                 = ({$m_add_n} + {$n}) : {$n}
                                <span class=\"underline\"> = " . $m_add_n + $n . " : {$n}</span> なので、</p>
                            <p>
                                その面積比は " . ($m_add_n + $n) . "\(^2\) : {$n}\(^2\) = " . ($m_add_n + $n)**2 . " : " . $n**2 . "。つまり、
                                <span class=\"bg-red-200\">
                                    \(\displaystyle \\triangle \mathrm{CGF}\)
                                </span>
                                \(\displaystyle = \\frac{\," . $n**2 . "\,}{\," . ($m_add_n + $n)**2 . "\,} \\times \)
                                <span class=\"text-red-500\">
                                    \(\\triangle \mathrm{CAB}\)
                                </span>。
                                すると、△CAB は平行四辺形 ABCD の半分なので、
                            </p>
                            <p>
                                <span class=\"bg-red-200\">
                                    \(\displaystyle \\triangle \mathrm{CGF}\)
                                </span>
                                \(\displaystyle = \\frac{\," . $n**2 . "\,}{\," . ($m_add_n + $n)**2 . "\,} \\times \)
                                <span class=\"text-red-500\">
                                    \(\displaystyle \\frac{1}{\,2\,} S \)
                                </span>
                                \(\displaystyle = {$S_CGF}S\)。
                                よって、△CGF は平行四辺形 ABCD の \(\displaystyle {$S_CGF}\) 倍である。
                            </p>
                        </div>
                        ",
                'pq' => $plot_q1,
                'pe' => $plot_e1,
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];

        $plot_con_q = $question['pq'];
        $plot_con_e = $question['pe'];
        return compact('question','plot_par_q','plot_con_q','plot_par_e','plot_con_e');
    }

    // 円周角と中心角
    public function circle_angle() {
        $unitname = "円周角と中心角";
        $result = $this->get_circle_angle();
        $question = $result['question'];
        $plot_par_q = $result['plot_par_q'];
        $plot_con_q = $result['plot_con_q'];
        $plot_par_e = $result['plot_par_e'];
        $plot_con_e = $result['plot_con_e'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_e','plot_con_e'));
    }
    public function get_circle_angle() {
        // グラフ描画用
        $size = 400;    //viewportの大きさ（仮）
        $margin = 40;
        $vb_width = $size;
        $vb_height = $size;
        
        // 変数
        $R = rand(1, 10);   // 外接円の半径
        $a1 = 10 + 2 * rand(0, 25);    // BOとBCのなす角（10～60°⇒ラジアン）
        $a2 = $a1 + 2 * rand(10, 50);    // x軸とOAのなす角（$a1 + 20～100°⇒ラジアン）
        $theta1 = 2 * M_PI * $a1/360;    // BOとBCのなす角（20～60°⇒ラジアン）
        $theta2 = 2 * M_PI * $a2/360;    // x軸とOAのなす角（20～60°⇒ラジアン）
        $scale = ($size - 2 * $margin) / (2 * $R); // x=1 に相当する描画エリアでの単位長

        // 導出される値
        $angle_ACB = 90 - ($a2 - $a1) / 2;

        /****** 各頂点の座標 *****/
        $Ox = $R * cos($theta1) * $scale;   // 外接円の中心
        $Oy = -$R * sin($theta1) * $scale;
        $Ax = $Ox + $R * cos($theta2) * $scale;
        $Ay = $Oy - $R * sin($theta2) * $scale;
        $Bx = 0;
        $By = 0;
        $Cx = $Ox * 2;
        $Cy = 0;
        $Dx = $Ox + $R * cos($theta1) * $scale;
        $Dy = $Oy - $R * sin($theta1) * $scale;

        // B'C' の中点を中心とする円用
        $B2x = $Ox - $R * $scale;
        $B2y = $Oy;
        $C2x = $Ox + $R * $scale;
        $C2y = $Oy;
        $angle_AC2B2 = (180 - $a2) / 2;
        $angle_AB2C2 = $a2 / 2;

        // 角度の記号用
        $ur = $Cx / 14; // 記号の半径

        $vb_xfrom = $Ox - $R * $scale - $margin;
        $vb_width = 2 * ($R * $scale + $margin);
        $vb_yfrom = ($Oy - $R * $scale) - $margin;
        $vb_height = 2 * ($R * $scale + $margin);
        
        $plot_par_q = $plot_par_e = [
            'vb_width' => $vb_width,
            'vb_height' => $vb_height,
            'vb_xfrom' => $vb_xfrom,
            'vb_yfrom' => $vb_yfrom,
        ];

        /***** 一般的な三角形 ******/
        // 共通の三角形
        $plot_base = "
            <!-- 三角形 -->
            <path d=\"M{$Ax} {$Ay} L {$Bx} {$By} L {$Cx} {$Cy} Z\" fill=\"none\" stroke=\"black\" stroke-width=\"1\" />
            <!-- 頂点 -->
            <text x=\"" . $Ax - 5 . "\" y=\"" . $Ay - 5 . "\" font-weight=\"bold\" font-size=\"18\">A</text>
            <text x=\"" . $Bx - 10 . "\" y=\"" . $By + 20 . "\" font-weight=\"bold\" font-size=\"18\">B</text>
            <text x=\"" . $Cx + 5 . "\" y=\"" . $Cy + 20 . "\" font-weight=\"bold\" font-size=\"18\">C</text>
            <text x=\"" . $Ox + 5 . "\" y=\"" . $Oy + 10 . "\" font-weight=\"bold\" font-size=\"18\">O</text>
            <!-- 外接円 -->
            <circle cx=\"{$Ox}\" cy=\"{$Oy}\" r=\"" . $R * $scale . "\" fill=\"none\" stroke=\"black\" stroke-width=\"1\" />                
            <circle cx=\"{$Ox}\" cy=\"{$Oy}\" r=\"3\" fill=\"black\" />                
            <!-- 補助線 -->
            <line x1=\"{$Ox}\" y1=\"{$Oy}\" x2=\"{$Ax}\" y2=\"{$Ay}\" stroke=\"black\" stroke-width=\"1\" />
            <line x1=\"{$Ox}\" y1=\"{$Oy}\" x2=\"{$Bx}\" y2=\"{$By}\" stroke=\"black\" stroke-width=\"1\" />
            ";

        $plot_q1 = $plot_base . "
            <!-- 角度 -->
            <path d=\"M " . $Ox + $ur * cos($theta2) . " " . $Oy - $ur * sin($theta2) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Ox - $ur * cos($theta1) . " " . $Oy + $ur * sin($theta1) . "\" 
                fill=\"transparent\" stroke=\"black\" stroke-width=\"1\" />   
            <text x=\"" . $Ox - 3 * $ur . "\" y=\"" . $Oy - $ur . "\" font-weight=\"bold\" font-size=\"18\">" . $angle_ACB * 2 . "°</text>
            <path d=\"M {$Cx} {$Cy} L " . $Cx -$ur * cos(2 * M_PI * $angle_ACB / 360) . " " . -$ur * sin(2 * M_PI * $angle_ACB / 360) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Cx - $ur . " 0 Z\" 
                fill=\"blue\" fill-opacity=\"0.4\"/>   
        ";
        $plot_q2 = $plot_base . "
            <!-- 角度 -->
            <path d=\"M {$Ox} {$Oy} L " . $Ox + $ur * cos($theta2) . " " . $Oy - $ur * sin($theta2) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Ox - $ur * cos($theta1) . " " . $Oy + $ur * sin($theta1) . " Z\" 
                fill=\"blue\" fill-opacity=\"0.4\"/>   
            <path d=\"M " . $Cx -$ur * cos(2 * M_PI * $angle_ACB / 360) . " " . -$ur * sin(2 * M_PI * $angle_ACB / 360) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Cx - $ur . " 0\" 
                fill=\"none\" stroke=\"black\" stroke-width=\"1\"/>   
            <text x=\"" . $Cx - 2.5 * $ur . "\" y=\"" . $Cy - $ur / 2 . "\" font-weight=\"bold\" font-size=\"18\">{$angle_ACB}°</text>
        ";
        $plot_q3 = $plot_base . "
            <!-- 角度 -->
            <path d=\"M {$Bx} {$By} L " . $ur * cos($theta1) . " " . -$ur * sin($theta1) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $ur * cos(($theta1 + $theta2)/ 2) . " " . $ur * -sin(($theta1 + $theta2)/ 2) . " Z\" 
                fill=\"blue\" fill-opacity=\"0.4\"/>   
            <path d=\"M " . $Cx -$ur * cos(2 * M_PI * $angle_ACB / 360) . " " . -$ur * sin(2 * M_PI * $angle_ACB / 360) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Cx - $ur . " 0\" 
                fill=\"none\" stroke=\"black\" stroke-width=\"1\"/>   
            <text x=\"" . $Cx - 2.5 * $ur . "\" y=\"" . $Cy - $ur / 2 . "\" font-weight=\"bold\" font-size=\"18\">{$angle_ACB}°</text>
        ";

        /***** 直径を B'C' とする円 ******/
        // 共通の三角形
        $plot_base2 = "
            <!-- 三角形 -->
            <path d=\"M{$Ax} {$Ay} L {$B2x} {$B2y} L {$C2x} {$C2y} Z\" fill=\"none\" stroke=\"black\" stroke-width=\"1\" />
            <!-- 頂点 -->
            <text x=\"" . $Ax - 5 . "\" y=\"" . $Ay - 5 . "\" font-weight=\"bold\" font-size=\"18\">A</text>
            <text x=\"" . $B2x - 15 . "\" y=\"" . $B2y + 5 . "\" font-weight=\"bold\" font-size=\"18\">B</text>
            <text x=\"" . $C2x + 5 . "\" y=\"" . $C2y + 5 . "\" font-weight=\"bold\" font-size=\"18\">C</text>
            <text x=\"" . $Ox + 5 . "\" y=\"" . $Oy + 15 . "\" font-weight=\"bold\" font-size=\"18\">O</text>
            <!-- 外接円 -->
            <circle cx=\"{$Ox}\" cy=\"{$Oy}\" r=\"" . $R * $scale . "\" fill=\"none\" stroke=\"black\" stroke-width=\"1\" />                
            <circle cx=\"{$Ox}\" cy=\"{$Oy}\" r=\"3\" fill=\"black\" />                
        ";

        $plot_q4 = $plot_base2 . "
            <!-- ∠ACB -->
            <path d=\"M " . $C2x -$ur * cos(2 * M_PI * $angle_AC2B2 / 360) . " " . $C2y -$ur * sin(2 * M_PI * $angle_AC2B2 / 360) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $C2x - $ur . " {$C2y}\" 
                fill=\"none\" stroke=\"black\" stroke-width=\"1\"/>   
            <text x=\"" . $C2x - 2.5 * $ur . "\" y=\"" . $C2y - $ur / 2 . "\" font-weight=\"bold\" font-size=\"18\">{$angle_AC2B2}°</text>
            <!-- ∠ABC -->
            <path d=\"M {$B2x} {$B2y} L " . $B2x + $ur . " " . $B2y . " 
                A {$ur} {$ur}, 0, 0, 0, " . $B2x + $ur * cos(2 * M_PI * $angle_AB2C2 / 360) . " " . $B2y - $ur * sin(2 * M_PI * $angle_AB2C2 / 360) . " Z\" 
                fill=\"blue\" fill-opacity=\"0.4\"/>   
        ";
        $plot_q5 = "
            <!-- 頂点 -->
            <text x=\"" . $Ax - 5 . "\" y=\"" . $Ay - 5 . "\" font-weight=\"bold\" font-size=\"18\">A</text>
            <text x=\"" . $Bx - 10 . "\" y=\"" . $By + 20 . "\" font-weight=\"bold\" font-size=\"18\">B</text>
            <text x=\"" . $Cx + 5 . "\" y=\"" . $Cy + 20 . "\" font-weight=\"bold\" font-size=\"18\">C</text>
            <text x=\"" . $Dx - 5 . "\" y=\"" . $Dy - 5 . "\" font-weight=\"bold\" font-size=\"18\">D</text>
            <text x=\"" . $Ox + 5 . "\" y=\"" . $Oy + 10 . "\" font-weight=\"bold\" font-size=\"18\">O</text>
            <!-- 外接円 -->
            <circle cx=\"{$Ox}\" cy=\"{$Oy}\" r=\"" . $R * $scale . "\" fill=\"none\" stroke=\"black\" stroke-width=\"1\" />                
            <circle cx=\"{$Ox}\" cy=\"{$Oy}\" r=\"3\" fill=\"black\" />                
            <!-- 四角形 -->
            <path d=\"M{$Ax} {$Ay} L {$Bx} {$By} L {$Cx} {$Cy} L {$Dx} {$Dy} Z\" fill=\"none\" stroke=\"black\" stroke-width=\"1\" />
            <!-- 補助線 -->
            <line x1=\"{$Bx}\" y1=\"{$By}\" x2=\"{$Dx}\" y2=\"{$Dy}\" stroke=\"black\" stroke-width=\"1\" />
            <line x1=\"{$Ax}\" y1=\"{$Ay}\" x2=\"{$Cx}\" y2=\"{$Cy}\" stroke=\"black\" stroke-width=\"1\" />
            <!-- ∠ACB -->
            <path d=\"M " . $Cx -$ur * cos(2 * M_PI * $angle_ACB / 360) . " " . $Cy -$ur * sin(2 * M_PI * $angle_ACB / 360) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Cx - $ur . " {$Cy}\" 
                fill=\"none\" stroke=\"black\" stroke-width=\"1\"/>   
            <text x=\"" . $Cx - 2.5 * $ur . "\" y=\"" . $Cy - $ur / 2 . "\" font-weight=\"bold\" font-size=\"18\">{$angle_ACB}°</text>
            <!-- ∠ABD -->
            <path d=\"M {$Bx} {$By} L " . $Bx + $ur * cos(2 * M_PI * $a1 / 360) . " " . $By - $ur * sin(2 * M_PI * $a1 / 360) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Bx + $ur * cos(2 * M_PI * (($a1 + $a2) / 2) / 360) . " " . $By - $ur * sin(2 * M_PI * (($a1 + $a2) / 2) / 360) . " Z\" 
                fill=\"blue\" fill-opacity=\"0.4\"/>   
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_no' => 1,
                'q_type' => 8,
                'q' => "<div class=\"leading-[2]\">
                            <p>円 O に内接する △ABC がある。∠AOB = " . 2 * $angle_ACB . "° のとき、<span class=\"bg-blue-200\">∠ACB </span>は何度か。</p>
                        </div>",
                'a_type' => 2,
                'a' => "{$angle_ACB}^{\circ}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>孤 AB について、円周角の大きさは中心角の大きさの半分なので、</p>
                            <p>∠ACB = ∠AOB ÷ 2 = " . 2 * $angle_ACB . "° ÷ 2 = {$angle_ACB}°.</p>
                        </div>
                        ",
                'pq' => $plot_q1,
                'pe' => $plot_base,
            ],
            [
                'q_no' => 2,
                'q_type' => 8,
                'q' => "<div class=\"leading-[2]\">
                            <p>円 O に内接する △ABC がある。∠ACB = {$angle_ACB}° のとき、<span class=\"bg-blue-200\">∠AOB </span>は何度か。</p>
                        </div>",
                'a_type' => 2,
                'a' => 2 * $angle_ACB . "°",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>孤 AB について、中心角の大きさは円周角の大きさの２倍なので、</p>
                            <p>∠AOB = ∠ACB × 2 = {$angle_ACB}° × 2 = " . 2 * $angle_ACB . "°.</p>
                        </div>
                        ",
                'pq' => $plot_q2,
                'pe' => $plot_base,
            ],
            [
                'q_no' => 3,
                'q_type' => 8,
                'q' => "<div class=\"leading-[2]\">
                            <p>円 O に内接する △ABC がある。∠ACB = {$angle_ACB}° のとき、<span class=\"bg-blue-200\">∠OBA </span>は何度か。</p>
                        </div>",
                'a_type' => 2,
                'a' => 90 - $angle_ACB . "°",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>孤 AB について、中心角の大きさは円周角の大きさの２倍なので、</p>
                            <p>∠AOB = ∠ACB × 2 = {$angle_ACB}° × 2 = " . 2 * $angle_ACB . "°.</p>
                            <p>また、円の半径は等しいので、OA = OB。</p>
                            <p>よって、△OAB は二等辺三角形であり、∠OAB = ∠OBA。</p>
                            <p>△OAB の内角の和は 180° なので、" . 2 * $angle_ACB . "° + 2∠OBA = 180°.</p>
                            <p>これを解いて、∠OBA = " . 90 - $angle_ACB . "°.</p>
                        </div>
                        ",
                'pq' => $plot_q3,
                'pe' => $plot_base,
            ],
            [
                'q_no' => 4,
                'q_type' => 8,
                'q' => "<div class=\"leading-[2]\">
                            <p>円 O に内接する △ABC があり、BC は円の中心を通っている。</p>
                            <p>∠ACB = {$angle_AC2B2}° のとき、<span class=\"bg-blue-200\">∠ABC </span>は何度か。</p>
                        </div>",
                'a_type' => 2,
                'a' => "{$angle_AB2C2}^{\circ}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>半円の孤 BC の円周角は直角なので、∠BAC = 90°.</p>
                            <p>三角形の内角の和は 180° なので、残り２角の和は 90°.</p>
                            <p>よって、∠ABC + ∠ACB = 90°. ∠ACB = {$angle_AC2B2}° より、∠ABC = {$angle_AB2C2}°.</p>
                        </div>
                        ",
                'pq' => $plot_q4,
                'pe' => $plot_base,
            ],
            [
                'q_no' => 5,
                'q_type' => 8,
                'q' => "<div class=\"leading-[2]\">
                            <p>円 O に内接する四角形 ABCD があり、対角線 BD は円の中心を通っている。</p>
                            <p>∠ACB = {$angle_ACB}° のとき、<span class=\"bg-blue-200\">∠ABD </span>は何度か。</p>
                        </div>",
                'a_type' => 2,
                'a' => 90 - $angle_ACB . "°",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>半円の孤 BD の円周角は直角なので、∠BCD = 90°.</p>
                            <p>よって、∠ACD = ∠BCD － ∠ACB = 90° － {$angle_ACB}° = " . 90 - $angle_ACB . "°.</p>
                            <p>また、∠ACD と ∠ABD はいずれも孤 AD の円周角なので、</p>
                            <p>その大きさは等しい。よって、∠ABD = ∠ACD =  " . 90 - $angle_ACB . "°.</p>
                        </div>
                        ",
                'pq' => $plot_q5,
                'pe' => $plot_base,
            ],
        ];

        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];

        $plot_con_q = $question['pq'];
        $plot_con_e = $question['pe'];
        return compact('question','plot_par_q','plot_con_q','plot_par_e','plot_con_e');
    }

    // 入試　問１
    public function math_entrance_exam_1() {
        $unitname = "問１";
        $idx = rand(0, 13);
        switch ($idx) {
            case 0:
                $result = $this->get_positive_negative();   // 正負の数
                break;
            case 1:
                $result = $this->get_mul_div_monomials();   // 単項式の乗除
                break;
            case 2:
                $result = $this->get_linear_equation2();    // 一次方程式
                break;
            case 3:
                $result = $this->get_quadratic_equation();  // 二次方程式
                break;
            case 4:
                $result = $this->get_data_analysisJ1(); // 度数分布と代表値
                break;
            case 5:
                $result = $this->get_data_analysisJ2(); // 四分位数と箱ひげ図
                break;
            case 6:
                $result = $this->get_regular_polygon(); // 正多角形の角
                break;
            case 7:
                $result = $this->get_simultaneous_equation();   // 連立方程式
                break;
            case 8:
                $result = $this->get_sqrt_natural();   // 自然数になるような√(an)
                break;
            case 9:
                $result = $this->get_circle_angle();   // 円周角と中心角
                break;
            case 10:
                $result = $this->get_value_of_expression();   // 式の値
                break;
            case 11:
                $result = $this->get_manipulation_equation();   // 方程式の変形
                break;
            case 12:
                $result = $this->get_add_sub_polynomials();   // 多項式の加減
                break;
            case 13:
                $result = $this->get_find_angle();   // 角の大きさ（中２）
                break;
        }
        $question = $result['question'];
        $plot_par_q = isset($result['plot_par_q']) ? $result['plot_par_q'] : "";
        $plot_con_q = isset($result['plot_con_q']) ? $result['plot_con_q'] : "";
        $plot_par_a = isset($result['plot_par_a']) ? $result['plot_par_a'] : "";
        $plot_con_a = isset($result['plot_con_a']) ? $result['plot_con_a'] : "";
        $plot_par_e = isset($result['plot_par_e']) ? $result['plot_par_e'] : "";
        $plot_con_e = isset($result['plot_con_e']) ? $result['plot_con_e'] : "";
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_a','plot_con_a','plot_par_e','plot_con_e'));
    }

    // 入試　問２
    public function math_entrance_exam_2() {
        $unitname = "問２";
        $idx = rand(0, 5);
        switch ($idx) {
            case 0:
                $result = $this->get_part_volume(); // 部分の体積
                break;
            case 1:
                $result = $this->get_regularity();  // 規則性（証明）
                break;
            case 2:
                $result = $this->get_simultaneous_equation2();  // 連立方程式（文章題）
                break;
            case 3:
                $result = $this->get_probability_J2();  // 確率
                break;
            case 4:
                $result = $this->get_box_plot();    // 箱ひげ図の解釈
                break;
            case 5:
                $result = $this->get_regularity_figure();  // 規則性（図）
                break;
        }
        $question = $result['question'];
        $plot_par_q = isset($result['plot_par_q']) ? $result['plot_par_q'] : "";
        $plot_con_q = isset($result['plot_con_q']) ? $result['plot_con_q'] : "";
        $plot_par_a = isset($result['plot_par_a']) ? $result['plot_par_a'] : "";
        $plot_con_a = isset($result['plot_con_a']) ? $result['plot_con_a'] : "";
        $plot_par_e = isset($result['plot_par_e']) ? $result['plot_par_e'] : "";
        $plot_con_e = isset($result['plot_con_e']) ? $result['plot_con_e'] : "";
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_a','plot_con_a','plot_par_e','plot_con_e'));
    }

    // 入試　問３
    public function math_entrance_exam_3() {
        $unitname = "問３";
        $idx = rand(0, 3);
        switch ($idx) {
            case 0:
                $result = $this->get_quadratic_function_application01(); // 交点と三角形の面積
                break;
            case 1:
                $result = $this->get_invpro_and_linear_function();  // 反比例と一次関数
                break;
            case 2:
                $result = $this->get_coordinate_on_graph();  // グラフ上の点の座標
                break;
            case 3:
                $result = $this->get_moving_P();  // 動く点P
                break;
        }
        $question = $result['question'];
        $plot_par_q = isset($result['plot_par_q']) ? $result['plot_par_q'] : "";
        $plot_con_q = isset($result['plot_con_q']) ? $result['plot_con_q'] : "";
        $plot_par_a = isset($result['plot_par_a']) ? $result['plot_par_a'] : "";
        $plot_con_a = isset($result['plot_con_a']) ? $result['plot_con_a'] : "";
        $plot_par_e = isset($result['plot_par_e']) ? $result['plot_par_e'] : "";
        $plot_con_e = isset($result['plot_con_e']) ? $result['plot_con_e'] : "";
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_a','plot_con_a','plot_par_e','plot_con_e'));
    }

    // 入試　問４
    public function math_entrance_exam_4() {
        $unitname = "問４";
        $idx = rand(0, 2);
        switch ($idx) {
            case 0:
                $result = $this->get_proof_of_congruence(); // 合同の証明
                break;
            case 1:
                $result = $this->get_area_ratio_J2();   // 面積比（中２）
                break;
            case 2:
                $result = $this->get_similarity();  // 相似と面積比
                break;
        }
        $question = $result['question'];
        $plot_par_q = isset($result['plot_par_q']) ? $result['plot_par_q'] : "";
        $plot_con_q = isset($result['plot_con_q']) ? $result['plot_con_q'] : "";
        $plot_par_a = isset($result['plot_par_a']) ? $result['plot_par_a'] : "";
        $plot_con_a = isset($result['plot_con_a']) ? $result['plot_con_a'] : "";
        $plot_par_e = isset($result['plot_par_e']) ? $result['plot_par_e'] : "";
        $plot_con_e = isset($result['plot_con_e']) ? $result['plot_con_e'] : "";
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_a','plot_con_a','plot_par_e','plot_con_e'));
    }

    /******** 共通関数 **********/
    // 最大公約数
    private function gcd($a, $b)
    {
        while ($b != 0) {
            $temp = $b;
            $b = $a % $b;
            $a = $temp;
        }

        return abs($a);
    }

    // 最小公倍数
    private function lcm($a, $b)
    {
        return abs($a * $b) / $this->gcd($a, $b);
    }

    // 約分
    private function simplify_fraction($numerator, $denominator)
    {
        // 最大公約数を求める
        $gcd = $this->gcd($numerator, $denominator);

        // 約分
        $numerator /= $gcd;
        $denominator /= $gcd;
        return [
            'numerator' => $numerator,
            'denominator' => $denominator,
        ];
    }

    // ３つの整数が互いに素か判定する
    function arePairwiseCoprime($a, $b, $c)
    {
        return $this->gcd($a, $b) === 1
            && $this->gcd($a, $c) === 1
            && $this->gcd($b, $c) === 1;
    }

    // ４つの整数が互いに素か判定する
    function arePairwiseCoprime4($a, $b, $c, $d)
    {
        return $this->gcd($a, $b) === 1
            && $this->gcd($a, $c) === 1
            && $this->gcd($a, $d) === 1
            && $this->gcd($b, $c) === 1
            && $this->gcd($b, $d) === 1
            && $this->gcd($c, $d) === 1;
    }

    // 数字を文字に変換（分数対応版）
    // $numerator:分子、$denominator:分母
    // $moji:文字列(x,yなど。定数なら"")
    // $first:1=>初項、0=>初項ではない（2項目以降）
    private function fracnum_to_str($numerator, $denominator, $moji, $first)
    {
        $out_str = "";

        // 最大公約数を求める
        $gcd = $this->gcd($numerator, $denominator);

        // 約分
        $numerator /= $gcd;
        $denominator /= $gcd;

        // 値を算出
        $val = $numerator / $denominator;

        // 整数フラグ
        // $int_flg = is_int($val) ? 1 : 0;
        $int_flg = $denominator == 1 ? 1 : 0;
        // 整数ならそのまま使う（ただし絶対値）
        if ($int_flg == 1) {
            //係数($mojiあり)で絶対値が 1 なら、係数 1 は出力しない。
            if ($moji != "" && abs($val) == 1) {
                $coeff = "";    // 係数
            } else {
                $coeff = abs($val);
            }
        // 非整数ならTeXでの分数表示の形にする。
        } else {
            $coeff = "\\frac{\," . abs($numerator) ."\,}{\," . abs($denominator) . "\,}";
        }

        // 正の数のとき
        if ($val > 0) {
            // 初項でないなら、係数に＋を付ける。
            if ($first != 1) {
                $coeff = "+" . $coeff;
            }
            $out_str = $coeff . $moji;
        // 負の数のとき
        } else {
            // "-"と文字(x,yなど)を付ける
            $out_str = "-" . $coeff . $moji;
            // 初項でないなら（）で囲む
            if ($first != 1) {
                // 非整数（分数）なら大き目の（）で囲む
                if ($int_flg == 0) {
                    $out_str = "\\left(" . $out_str ." \\right)";
                } else {
                    $out_str = "(" . $out_str . ")";
                }
            }
        }
        return $out_str;
    }

    // 数字を文字に変換
    // $n    :変数
    // $first:1=>初項、0=>初項ではない（2項目以降）
    // $coeff:1=>係数、0=>係数ではない（定数）
    private function num_to_str($n, $first, $coeff)
    {
        // 初項、定数
        if ($first == 1 && $coeff == 0) {
            return $n;
        // 初項、係数
        } else if ($first == 1 && $coeff == 1) {
            if ($n == 1) {
                return "";
            } else if ($n == -1) {
                return "-";
            } else {
                return $n;
            }
        // 2項目以降、係数
        } else if ($first == 0 && $coeff == 1) {
            if ($n == 1) {
                return "+";
            } else if ($n == -1) {
                return "-";
            } else if ($n > 0) {
                return "+".$n;
            } else {
                return $n;
            }
        // 2項目以降、定数
        } else {
            if ($n > 0) {
                return "+".$n;
            } else {
                return $n;
            }
        }
    }
   
    // 負の数のみ（）付きで返す。0もそのまま返す。
    private function add_braket($n)
    {
        if ($n < 0) {
            return "(" . $n . ")";
        } else {
            return $n;
        }
    }

    // 正の数のみ＋付きで返す。
    private function add_plus($n)
    {
        if ($n > 0) {
            return "+" . $n;
        } else {
            return $n;
        }
    }

    // 正の数は＋付きで返す。0の場合は表示しない。
    private function add_plus_vanish_zero($n)
    {
        if ($n == 0) {
            return "";
        } elseif ($n > 0) {
            return "+" . $n;
        } else {
            return $n;
        }
    }

    // 係数（前に項がないとき）
    private function sign($n)
    {
        if ($n == 1) {
            return "";
        } elseif ($n == -1) {
            return "-";
        } else {
            return $n;
        }
    }

    // 係数２（前に項があるとき）
    private function sign2($n)
    {
        if ($n == 1) {
            return "+";
        } elseif ($n == -1) {
            return "-";
        } elseif ($n > 0) {
            return "+".$n;
        } else {
            return $n;
        }
    }

    // 符号付き数（定数項）
    private function sign_num($n)
    {
        if ($n > 0) {
            return "+".$n;
        } else {
            return $n;
        }
    }

    // 素数の取得(取得数、最大値)
    private function get_primes($count, $max)
    {
        $primes = [
            2, 3, 5, 7, 11, 13, 17, 19,
            23, 29, 31, 37, 41, 43, 47,
            53, 59, 61, 67, 71, 73, 79, 83,
            89, 97
        ];

        $primes = array_filter($primes, fn($n) => $n <= $max);

        $keys = array_rand($primes, $count);

        if ($count == 1) {
            $keys = [$keys];
        }

        return array_values(array_map(fn($key) => $primes[$key], $keys));
    }

    // 英単語　前置詞
    public function preposition(Request $request) {
        $sentences = [
            ['e' => "There is a notebook <span class=\"underline\">on the desk</span>.", 'j' => "<span class=\"underline\">机の上に</span>ノートがある。", 'exp' => 'onは接触を意味するので、壁や天井に接しているときも on を使う。'],
            ['e' => "There is a cat <span class=\"underline\">under the desk</span>.", 'j' => "<span class=\"underline\">机の下に</span>猫がいる。", 'exp' => ''],
            ['e' => "There is a cat <span class=\"underline\">by the desk</span>.", 'j' => "<span class=\"underline\">机のそばに</span>猫がいる。", 'exp' => '隣に寄り添うくらいの距離ならby、そこまでではないならnearを使う。'],
            ['e' => "There is a cat <span class=\"underline\">in the box</span>.", 'j' => "<span class=\"underline\">箱の中に</span>猫がいる。", 'exp' => ''],
            ['e' => "A girl is playing <span class=\"underline\">with a cat</span>.", 'j' => "少女が<span class=\"underline\">猫と</span>遊んでいる。", 'exp' => 'withは「～と一緒に」の意味で使われる。'],
            ['e' => "A cat is running <span class=\"underline\">around the desk</span>.", 'j' => "猫が<span class=\"underline\">机の周りを</span>走っている。", 'exp' => ''],
            ['e' => "We came <span class=\"underline\">from Ehime</span>.", 'j' => "私たちは<span class=\"underline\">愛媛から</span>来ました。", 'exp' => 'fromは「～から」の意味で、場所にも時間にも使える。'],
            ['e' => "Let's go <span class=\"underline\">to the park</span>.", 'j' => "<span class=\"underline\">公園に</span>行こう。", 'exp' => '場所に対して「～に、～へ」の意味で使う。他にもいろいろな使い方がある。'],
        ];
        $idx = rand(0, count($sentences)-1);
        $s = $sentences[$idx];

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>下線部を英単語で書きなさい。</p>
                        <p class=\"text-2xl\">{$s['j']}</p>",
                'a_type' => 3,
                'a' => "<p class=\"text-2xl\">{$s['e']}</p>",
                'e_type' => 3,
                'e' => "{$s['exp']}",
            ],
            [
                'q_type' => 3,
                'q' => "<p>下線部の意味を答えなさい。</p>
                        <p class=\"text-2xl\">{$s['e']}</p>",
                'a_type' => 3,
                'a' => "<p class=\"text-2xl\">{$s['j']}</p>",
                'e_type' => 3,
                'e' => "{$s['exp']}",
            ],
        ];
        // チェックボックス「和訳」「英訳」の値を取得。
        $ja = $request->boolean('ja');
        $en = $request->boolean('en');
        if ($en == true && $ja == false) {
            $question = $questions[0];            
        } else if ($en == false && $ja == true) {
            $question = $questions[1];            
        } else {
            $q_index = rand(0,count($questions)-1);
            $question = $questions[$q_index];
        }
        $subject = "eng";   // 英語の単元（和訳、英訳あり）であることをbladeに伝える。
        $unitname = "前置詞";
        return view('workbook.unit_template', compact('unitname','question','subject'));
    }

    // 英文法 ◎形容詞の用法
    public function eng_adjective_usage(Request $request) {
        $sentences = [
            ['e' => "He is bald.", 'j' => "彼はハゲている。", 'exp' => "S is C. で、C が形容詞の時は、S が C の状態にあることを表す。"],
            ['e' => "He went bald two years ago.", 'j' => "彼は２年前にハゲた。", 'exp' => "「go + 形容詞」「get + 形容詞」で、「～の状態になる」ことを表す。go bald の過去形は went bald。"],
            ['e' => "He wasn't bald when he was a student.", 'j' => "彼は学生の頃はハゲていなかった。", 'exp' => "おそらく今はハゲているのだろう。"],
            ['e' => "I don't want to go bald.", 'j' => "私はハゲたくない。", 'exp' => "to go bald が不定詞の名詞的用法（ハゲること）を意味する。直訳すると、「私はハゲることを望まない。」"],
            ['e' => "When did he go bald?", 'j' => "彼はいつハゲたのですか。", 'exp' => "疑問文と過去形の表現を確認しておこう。疑問文なので he goes とはならない。"],
            ['e' => "You are balder than I", 'j' => "君は私よりもハゲている。", 'exp' => "bald に er がついて比較級になっている。"],
            ['e' => "He is the baldest in this group.", 'j' => "彼はこのグループ内で最もハゲている。", 'exp' => "最上級の表現。たぶん彼以外もある程度はハゲている。"],
            ['e' => "You are as bald as we.", 'j' => "君は我々と同じくらいハゲている。", 'exp' => "君、いい加減に認めたまえ(`・ω・´)。"],
            ['e' => "I am going bald.", 'j' => "私はハゲつつある。", 'exp' => "go bald（ハゲる）の進行形。\"I am going to go bald.\"だと「私はハゲる予定です。」になるので注意。"],
            ['e' => "He has been bald since last year.", 'j' => "彼は去年からハゲている。", 'exp' => "<p>現在完了形の継続用法。彼は去年から今に至るまでずっとハゲている。</p>
                                                                                                    <p>He was bald.（過去形）とすると、現在は復活している可能性が出てくる。</p>"],
            ['e' => "He will be bald next year.", 'j' => "彼は来年にはハゲているだろう。", 'exp' => "will は未来を意味する助動詞。なお、shall を使うと予言めいた表現になる。"],
            ['e' => "You don't have to go bald.", 'j' => "君がハゲる必要はない。", 'exp' => "don't have to～ で ～する必要はない、という表現。別にハゲても構わない。</p>"],
            ['e' => "Be bald.", 'j' => "ハゲなさい。", 'exp' => "命令文。だいぶひどいことを言っているので、実際に使っているのは聞いたことがない。"],
        ];
        $idx = rand(0, count($sentences)-1);
        $s = $sentences[$idx];

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 4,
                'q1' => "次の文を英訳しなさい。（bald・・・[形]ハゲた・ハゲの）",
                'q2' => "{$s['j']}",
                'a_type' => 1,
                'a' => "{$s['e']}",
                'e_type' => 3,
                'e' => "{$s['exp']}",
            ],
            [
                'q_type' => 4,
                'q1' => "次の文を和訳しなさい。（bald・・・[形]ハゲた・ハゲの）",
                'q2' => "{$s['e']}",
                'a_type' => 1,
                'a' => "{$s['j']}",
                'e_type' => 3,
                'e' => "{$s['exp']}",
            ],
        ];
        // チェックボックス「和訳」「英訳」の値を取得。
        $ja = $request->boolean('ja');
        $en = $request->boolean('en');
        if ($en == true && $ja == false) {
            $question = $questions[0];            
        } else if ($en == false && $ja == true) {
            $question = $questions[1];            
        } else {
            $q_index = rand(0,count($questions)-1);
            $question = $questions[$q_index];
        }
        $subject = "eng";   // 英語の単元（和訳、英訳あり）であることをbladeに伝える。
        $unitname = "形容詞の用法";
        return view('workbook.unit_template', compact('unitname','question','subject'));
    }

    // 英文法 名詞を見つける
    public function eng_find_noun(Request $request) {
        $sentences = [
            ['e' => "There are giraffes and zebras over there.", 'j' => "向こうに ○○ とシマウマがいます。", 'a' => "giraffes（キリン）",
                'exp' => "There are ～（～がいる。）の構文に気付けば、「向こうに giraffes と zebras がいる」と解釈できる。"],
            ['e' => "This aquarium has whale sharks.", 'j' => "この ○○ にはジンベイザメがいます。", 'a' => "aquarium（水族館）",
                'exp' => "This と has さえわかれば、「この aquarium は whale sharks を持っている」と解釈できる。"],
            ['e' => "He became the emperor after the war.", 'j' => "彼はその戦争の後に ○○ になった。", 'a' => "[the] emperor（皇帝）",
                'exp' => "became と after さえわかれば、「彼はその war の後に the emperor になった。」と解釈できる。"],
            ['e' => "Socrates was a Greek philosopher.", 'j' => "ソクラテスはギリシャの ○○ でした。", 'a' => "philosopher（哲学者）",
                'exp' => "<p>was さえわかれば、「Socrates は a Greek philosopher だった。」と解釈でき、</p>
                        <p>「ギリシャの ○○」が「Greek philosopher」に対応付くとわかる。</p>"],
            ['e' => "Many people witnessed the Phantom of the Opera.", 'j' => "多くの人が ○○ を目撃した。", 'a' => "[the] Phantom of the Opera（オペラ座の怪人）",
                'exp' => "<p>the Phantom of the Opera が文中でも大文字になっていることから、固有名詞であると判断できる。</p>
                        <p>Many people は「多くの人」なので、残る witnessed は動詞だとわかる。</p>
                        <p>語尾が ed なので、「目撃した」という過去形ともつじつまが合う。</p>"],
            ['e' => "Take me with you on your next voyage.", 'j' => "あなたの次の ○○ に連れて行ってください。", 'a' => "voyage（航海）",
                'exp' => "<p>まず、Take me with you が「あなたと一緒に私を連れて行って」と解釈できる。</p>
                        <p>on は様々な訳し方があるが、「あなたの次の voyage に」と捉えれば前半とつながる。</p>"],
            ['e' => "Have you ever eaten Gum-Gum Fruit?", 'j' => "あなたは ○○ を食べたことがありますか。", 'a' => "Gum-Gum Fruit（ゴムゴムの実）",
                'exp' => "<p>Gum-Gum Fruit は文中で大文字になっていることから固有名詞だとわかる。漫画 One piece を読んでいなくても、</p>
                        <p>現在完了形の用法を理解していれば「あなたは Gum-Gum Fruit を食べたことがありますか」と解釈できるはず。"],
            ['e' => "How long will you stay at this village?", 'j' => "どのくらいの間この ○○ に留まるのですか。", 'a' => "village（村）",
                'exp' => "<p>How long（どのくらいの長さ） / will you stay（滞在するのですか） / at this village（この village に）</p>
                        <p>と、分解して考えること。How long は距離にも期間にも使うが、stay があるので期間と捉えるのが適切。</p>"],
            ['e' => "I'm a man who is going to be King of the Pirates.", 'j' => "私は ○○ になる男だ。", 'a' => "King of the Pirates（海賊王）",
                'exp' => "<p>King of the Pirates は文中で大文字になっていることから固有名詞だとわかる。</p>
                        <p>who は主格の関係代名詞で、\"I'm a man.\" + \"I am going to be～\" をつないでいる。</p>
                        <p>be going to～（～の予定だ）の表現と関係代名詞の文法が組み合わさっているので解釈が難しいが、</p>
                        <p>先に固有名詞を見つけることができれば、文法の解釈にも気づきやすくなる。</p>"],
            ['e' => "If you fight the navy with me now, you'll be one of the bad buy.", 'j' => "もし今あなたが私と一緒に ○○ と戦えば、あなたも悪人の一人になります。", 'a' => "[the] navy（海軍）",
                'exp' => "<p>接続詞 if の用法を理解していて、fight が動詞だと気づけば、「もし今あなたが私と一緒に</p>
                        <p>the navy と fight すれば、あなたは one of the bad guy になる」と解釈できるはず。</p>"],
        ];
        $idx = rand(0, count($sentences)-1);
        $s = $sentences[$idx];

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の和文の ○○ は、英文のどの部分に対応するでしょうか。</p>
                        <ul class=\"pl-5 text-left leading-[2]\">
                            <li>和文：{$s['j']}</li>
                            <li>英文：{$s['e']}</li>
                        </ul>",
                'a_type' => 1,
                'a' => "{$s['a']}",
                'e_type' => 3,
                'e' => "{$s['exp']}",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "名詞を見つける";
        return view('workbook.unit_template', compact('unitname','question'));
    }



    /********** 英語まとめ **************/
    // be動詞と一般動詞
    public function sentence_structure1() {
        // 変数

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）
        $questions = [
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Aは三人称単数とする。</p>
                            <p class="text-3xl">AはBである。</p>
                        </div>',
                'a_type' => 1,
                'a' => "A is B.",
                'e_type' => 1,
                'e' => "三人称単数は「彼、彼女、それ、太郎、学校」などである。",
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Aは複数名詞とする。</p>
                            <p class="text-3xl">AはBである。</p>
                        </div>',
                'a_type' => 1,
                'a' => "A are B.",
                'e_type' => 1,
                'e' => "複数名詞は「彼ら、彼女ら、それら、太郎と花子、２冊の本」などである。",
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Aは一人称単数または三人称単数とする。</p>
                            <p class="text-3xl">AはBでした。</p>
                        </div>',
                'a_type' => 1,
                'a' => "A was B.",
                'e_type' => 1,
                'e' => "一人称単数は「自分」、三人称単数は「彼、彼女、それ、太郎、学校」などである。",
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Aは複数名詞とする。</p>
                            <p class="text-3xl">AはBでした。</p>
                        </div>',
                'a_type' => 1,
                'a' => "A were B.",
                'e_type' => 1,
                'e' => "複数名詞は「彼ら、彼女ら、それら、太郎と花子、２冊の本」などである。",
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Aは三人称単数とする。</p>
                            <p class="text-3xl">AはBですか。</p>
                        </div>',
                'a_type' => 1,
                'a' => "Is A B?",
                'e_type' => 1,
                'e' => '"Is she angry?"（彼女は怒っていますか？）、"Is this your pen?"（これはあなたのペンですか。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Aは複数名詞とする。</p>
                            <p class="text-3xl">AはBですか。</p>
                        </div>',
                'a_type' => 1,
                'a' => "Are A B?",
                'e_type' => 1,
                'e' => '"Are you tired?"（あなたは疲れていますか。）、"Are they your friends?"（彼らはあなたの友だちですか。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Aは三人称単数とする。</p>
                            <p class="text-3xl">AはBではない。</p>
                        </div>',
                'a_type' => 1,
                'a' => "A is not B. または A isn't B.",
                'e_type' => 1,
                'e' => '"It isn\'t mine."（これは私のものではない。）、"He is not ready."（彼は準備できていない。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Aは複数名詞とする。</p>
                            <p class="text-3xl">AはBではない。</p>
                        </div>',
                'a_type' => 1,
                'a' => "A are not B. または A aren't B.",
                'e_type' => 1,
                'e' => '"We are not hungry."（私たちはお腹が空いていない。）、"They aren\'t French."（彼らはフランス人ではない。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Aは三人称単数、Bは地名とする。</p>
                            <p class="text-3xl">AはBにいます。</p>
                        </div>',
                'a_type' => 1,
                'a' => "A is in B.",
                'e_type' => 1,
                'e' => '"He is in Tokyo."（彼は東京にいます。）、"She is in Italy."（彼女はイタリアにいます。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Aは複数名詞、Bは地名とする。</p>
                            <p class="text-3xl">AはBにいます。</p>
                        </div>',
                'a_type' => 1,
                'a' => "A are in B.",
                'e_type' => 1,
                'e' => '"They are in Tokyo."（彼らは東京にいます。）、"We are in Italy."（私たちはイタリアにいます。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Aは三人称単数、Bは地名とする。</p>
                            <p class="text-3xl">AはBにいました。</p>
                        </div>',
                'a_type' => 1,
                'a' => "A was in B.",
                'e_type' => 1,
                'e' => '"He was in Tokyo."（彼は東京にいました。）、"She was in Italy."（彼女はイタリアにいました。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Aは複数名詞、Bは地名とする。</p>
                            <p class="text-3xl">AはBにいました。</p>
                        </div>',
                'a_type' => 1,
                'a' => "A were in B.",
                'e_type' => 1,
                'e' => '"They were in Tokyo."（彼らは東京にいました。）、"We were in Italy."（私たちはイタリアにいました。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Aは三人称単数、Bは地名とする。</p>
                            <p class="text-3xl">AはBにいましたか。</p>
                        </div>',
                'a_type' => 1,
                'a' => "Was A in B?",
                'e_type' => 1,
                'e' => '"Was he in Tokyo?"（彼は東京にいましたか。）、"Was she in Italy?"（彼女はイタリアにいましたか。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Aは複数名詞、Bは地名とする。</p>
                            <p class="text-3xl">AはBにいましたか。</p>
                        </div>',
                'a_type' => 1,
                'a' => "Were A in B?",
                'e_type' => 1,
                'e' => '"Were they in Tokyo?"（彼らは東京にいましたか。）、"Were you in Italy?"（あなたたちはイタリアにいましたか。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Sは複数名詞、Vは一般動詞とする。</p>
                            <p class="text-3xl">Sは毎日Vする。</p>
                        </div>',
                'a_type' => 1,
                'a' => "S V every day.",
                'e_type' => 1,
                'e' => '"They study every day."（彼らは毎日勉強する。）、"We run every day."（私たちは毎日走る。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Sは三人称単数、Vは一般動詞とする。</p>
                            <p class="text-3xl">Sは毎日Vする。</p>
                        </div>',
                'a_type' => 1,
                'a' => "S Vs every day.",
                'e_type' => 1,
                'e' => '"He studies every day."（彼は毎日勉強する。）、"She runs every day."（彼女は毎日走る。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Sは複数名詞、Vは一般動詞とする。</p>
                            <p class="text-3xl">Sは毎日Vしますか。</p>
                        </div>',
                'a_type' => 1,
                'a' => "Do S V every day?",
                'e_type' => 1,
                'e' => '"Do They study every day?"（彼らは毎日勉強しますか。）、"Do you run every day?"（あなたたちは毎日走りますか。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Sは三人称単数、Vは一般動詞とする。</p>
                            <p class="text-3xl">Sは毎日Vしますか。</p>
                        </div>',
                'a_type' => 1,
                'a' => "Does S V every day?",
                'e_type' => 1,
                'e' => '"Does he study every day?"（彼は毎日勉強しますか。）、"Does she run every day?"（彼女は毎日走りますか。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Vは一般動詞（規則動詞）とする。</p>
                            <p class="text-3xl">Sは昨日Vした。</p>
                        </div>',
                'a_type' => 1,
                'a' => "S Ved yesterday.",
                'e_type' => 1,
                'e' => '"We walked yesterday."（私たちは昨日歩いた。）、"The event ended yesterday."（そのイベントは昨日終わった。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Vは一般動詞とする。</p>
                            <p class="text-3xl">Sは昨日Vしましたか。</p>
                        </div>',
                'a_type' => 1,
                'a' => "Did S V yesterday?",
                'e_type' => 1,
                'e' => '"Did They study yesterday?"（彼らは昨日勉強しましたか。）、"Did you run yesterday?"（あなたは昨日走りましたか。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Vは一般動詞とする。</p>
                            <p class="text-3xl">Sは昨日Vしなかった。</p>
                        </div>',
                'a_type' => 1,
                'a' => "S did not V yesterday. または S didn't V yesterday.",
                'e_type' => 1,
                'e' => '"They did not study yesterday."（彼らは昨日勉強しなかった。）、"I didn\'t run yesterday."（私は昨日走らなかった。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Sは三人称単数、Vは一般動詞とする。</p>
                            <p class="text-3xl">S は今 V している。</p>
                        </div>',
                'a_type' => 1,
                'a' => "S is Ving now.",
                'e_type' => 1,
                'e' => '"He is studying now."（彼は今勉強している。）、"She is running now."（彼女は今走っている。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Sは複数名詞、Vは一般動詞とする。</p>
                            <p class="text-3xl">S は今 V している。</p>
                        </div>',
                'a_type' => 1,
                'a' => "S are Ving now.",
                'e_type' => 1,
                'e' => '"They are studying now."（彼らは今勉強している。）、"We are running now."（私たちは今走っている。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Sは三人称単数、Vは一般動詞とする。</p>
                            <p class="text-3xl">S はその時 V していた。</p>
                        </div>',
                'a_type' => 1,
                'a' => "S was Ving then.",
                'e_type' => 1,
                'e' => '"He was studying then."（彼はその時勉強していた。）、"She was running now."（彼女はその時走っていた。）、など。',
            ],
            [
                'q_type' => 3,
                'q' => '<div class="text-center">
                            <p>次の文を英訳しなさい。ただし、Sは複数名詞、Vは一般動詞とする。</p>
                            <p class="text-3xl">S はその時 V していた。</p>
                        </div>',
                'a_type' => 1,
                'a' => "S were Ving then.",
                'e_type' => 1,
                'e' => '"They were studying then."（彼らはその時勉強していた。）、"We were running then."（私たちはその時走っていた。）、など。',
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "be動詞と一般動詞";
        return view('workbook.unit_template', compact('unitname','question'));
    }



    /*********** 理科 **************/
    // 植物の分類
    public function plant_classification() {
        $unitname = "植物の分類";
        $result = $this->get_plant_classification();
        $question = $result['question'];
        // $plot_par_e = $result['plot_par_e'];
        // $plot_con_e = $result['plot_con_e'];
        // return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
        return view('workbook.unit_template', compact('unitname','question'));
    }
    public function get_plant_classification() {
        $td_class = "border border-gray-400 px-5 py-0";
        $table = "<table class=\"border-collapse border border-gray-400 mx-auto my-0 table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class} bg-gray-200\" colspan=\"3\"></td>
                            <td class=\"{$td_class} bg-gray-200 w-32\">ふえ方</td>
                            <td class=\"{$td_class} bg-gray-200 w-32\">果実</td>
                            <td class=\"{$td_class} bg-gray-200 w-100\">その他</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class} bg-gray-200 w-30\" rowspan=\"3\">種子植物</td>
                            <td class=\"{$td_class} bg-gray-200 w-30\" rowspan=\"2\">被子植物</td>
                            <td class=\"{$td_class} bg-gray-200 w-30\">双子葉類</td>
                            <td class=\"{$td_class} w-32\" rowspan=\"3\">種子</td>
                            <td class=\"{$td_class} w-32\" rowspan=\"2\">ある</td>
                            <td class=\"{$td_class} w-100\">子葉が２枚、葉脈が網状、主根と側根がある。</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class} bg-gray-200 w-30\">単子葉類</td>
                            <td class=\"{$td_class} w-100\">子葉が１枚、葉脈が平行、ひげ根がある。</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class} bg-gray-200 w-32\" colspan=\"2\">裸子植物</td>
                            <td class=\"{$td_class} w-32\" rowspan=\"3\">ない</td>
                            <td class=\"{$td_class} w-100\">胚珠がむき出し（子房がない）。</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class} bg-gray-200 w-32\" colspan=\"3\">シダ植物</td>
                            <td class=\"{$td_class} w-32\" rowspan=\"2\">胞子</td>
                            <td class=\"{$td_class} w-100\">根・茎・葉の区別がある。</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class} bg-gray-200 w-32\" colspan=\"3\">コケ植物</td>
                            <td class=\"{$td_class} w-100\">根・茎・葉の区別がない。</td>
                        </tr>
                    </table>
                    ";

        $arrays = [
            [
                'class' => '双子葉類',
                'chara' => '種子や果実をつくり、葉脈は網状である。',
                'e' => '植物の分類は次の通り。' . $table
            ],
            [
                'class' => '単子葉類',
                'chara' => '種子や果実をつくり、葉脈は平行である。',
                'e' => '植物の分類は次の通り。' . $table
            ],
            [
                'class' => '被子植物',
                'chara' => '種子があり、果実をつくる。',
                'e' => '植物の分類は次の通り。' . $table
            ],
            [
                'class' => '裸子植物',
                'chara' => '種子があるが、果実はつくらない。',
                'e' => '植物の分類は次の通り。' . $table
            ],
            [
                'class' => 'シダ植物',
                'chara' => '胞子でふえ、根・茎・葉の区別がある。',
                'e' => '植物の分類は次の通り。' . $table
            ],
            [
                'class' => 'コケ植物',
                'chara' => '胞子でふえ、根・茎・葉の区別がない。',
                'e' => '植物の分類は次の通り。' . $table
            ],
        ];
        $arr = $arrays[rand(0, count($arrays)-1)];

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[2] mt-4\">
                            <p>次の特徴にあてはまる植物の分類を答えなさい。</p>
                            <p class=\"text-2xl\">" . $arr['chara'] . "</p>
                        </div>",
                'a_type' => 3,
                'a' => "<p class=\"text-2xl\">" . $arr['class'] . "</p>",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mb-4\">
                            {$arr['e']}
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question');
    }

    // 密度
    public function density() {
        $v = rand(1, 10);   //体積[cm^3]
        $d = 0.1 * rand(1, 20);   //密度
        $m = $d * $v;  //質量[g]

        $questions = [
            [
                'q' => "質量\,{$m}\,\mathrm{g}、体積\,{$v}\,\mathrm{cm}^3\,の物体の密度を求めなさい。",
                'a' => "{$d}\,\mathrm{g/cm}^3",
                'e' => "\mathrm{密度\,d[g/cm^3] = \\frac{質量\,m[g]}{\,体積\,V[cm^3]\,}より、d = \\frac{ {$m} }{ \,{$v}\, } = {$d}\,g/cm^3}。",
            ],
            [
                'q' => "密度\,{$d}\,\mathrm{g/cm^3}、体積\,{$v}\,\mathrm{cm}^3\,の物体の質量を求めなさい。",
                'a' => "{$m}\,\mathrm{g}",
                'e' => "\mathrm{密度\,d[g/cm^3] = \\frac{質量\,m[g]}{\,体積\,V[cm^3]\,}より、m = dV = {$d} \\times {$v} = {$m}\,g}。",
            ],
            [
                'q' => "密度\,{$d}\,\mathrm{g/cm^3}、質量\,{$m}\,\mathrm{g}\,の物体の体積を求めなさい。",
                'a' => "{$v}\,\mathrm{cm^3}",
                'e' => "\mathrm{密度\,d[g/cm^3] = \\frac{質量\,m[g]}{\,体積\,V[cm^3]\,}より、V = \\frac{m}{\,d\,} = \\frac{ {$m} }{ \,{$d}\, } = {$v}\,cm^3}。",
            ],
        ];
        $index = rand(0,count($questions)-1);
        $question = $questions[$index];
        return view('workbook.unit.density', compact('question'));
    }

    // 質量パーセント濃度
    public function sci_mass_percent_concentration(Request $request) {
        // 応用：水を加えた後
        $c2 = 2 * rand(1, 3);

        // c = m/M * 100
        $M = 10 * rand(5, 20);   //溶液の質量[g]
        $c = $c2 * rand(2, 4);   //濃度[%]
        $m = $c * $M / 100;  //溶質の質量[g]

        // 応用：水を加えた後
        $w = ($m * 100) / $c2 - $M;

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>食塩 \(\,{$m}\,\mathrm{g}\) が溶けている、\({$M}\,\mathrm{g}\) の食塩水がある。</p>
                        <p>この水溶液の質量パーセント濃度を求めなさい。</p>",
                'a_type' => 2,
                'a' => "{$c}\,\mathrm{\%}",
                'e_type' => 3,
                'e' => "$$ 質量パーセント濃度[\%] = \\frac{溶質の質量[\mathrm{g}]}{\,溶液の質量[\mathrm{g}]\,}\\times 100 $$
                        <p>上述の定義式にわかっている値を代入すればよいので、</p>
                        <p>質量パーセント濃度 \(\displaystyle =\\frac{ \,{$m}\, }{ \,{$M}\, } \\times 100 = {$c}\,[\%]. \)",
            ],
            [
                'q_type' => 3,
                'q' => "<p>質量パーセント濃度 \({$c}\,\%\) の食塩水 \({$M}\,\mathrm{g}\) には、何 \(\mathrm{g}\) の食塩が溶けているか。</p>",
                'a_type' => 2,
                'a' => "{$m}\,\mathrm{g}",
                'e_type' => 3,
                'e' => "$$ 質量パーセント濃度[\%] = \\frac{溶質の質量[\mathrm{g}]}{\,溶液の質量[\mathrm{g}]\,}\\times 100 $$
                        <p>上述の定義式に分かっている値を代入し、食塩の質量を \(x\) g とすれば、</p>
                        \[
                            \\begin{aligned}
                                {$c} &= \\frac{ \,x\, }{ \,{$M}\, } \\times 100 \\\\
                                \\frac{ \,x\, }{ \,{$M}\, } \\times 100 &= {$c} \\\\
                                x &= {$c} \\times \\frac{\,{$M}\,}{\,100\,} = {$m}\,\mathrm{g}
                            \\end{aligned}
                        \]",
            ],
            [
                'q_type' => 3,
                'q' => "<p>\({$m}\,\mathrm{g}\) の食塩が溶けている、質量パーセント濃度 \({$c}\,\%\) の食塩水の質量を求めなさい。</p>",
                'a_type' => 2,
                'a' => "{$M}\,\mathrm{g}",
                'e_type' => 3,
                'e' => "$$ 質量パーセント濃度[\%] = \\frac{溶質の質量[\mathrm{g}]}{\,溶液の質量[\mathrm{g}]\,}\\times 100 $$
                        <p>上述の定義式に分かっている値を代入し、食塩水の質量を \(x\) g とすれば、</p>
                        \[
                            \\begin{aligned}
                                {$c} &= \\frac{ \,{$m}\, }{ \,x\, } \\times 100 \\\\
                                x &= \\frac{ \,{$m}\, }{ \,{$c}\, } \\times 100 = {$M}\,\mathrm{g}
                            \\end{aligned}
                        \]",
            ],
            [
                'q_type' => 3,
                'q' => "<p>質量パーセント濃度 \({$c}\,\%\) の食塩水 \({$M}\,\mathrm{g}\) に水を加えると、</p>
                        <p>濃度は \({$c2}\,\%\) になった。加えた水の質量を求めなさい。</p>",
                'a_type' => 2,
                'a' => "{$w}\,\mathrm{g}",
                'e_type' => 3,
                'e' => "$$ 質量パーセント濃度[\%] = \\frac{溶質の質量[\mathrm{g}]}{\,溶液の質量[\mathrm{g}]\,}\\times 100 $$
                        <p>まず、水を加える前の状態を考える。上の関係式より、食塩の質量を \(x\) g とすれば、</p>
                        \[
                            \\begin{aligned}
                                {$c} &= \\frac{ \,x\, }{ \,{$M}\, } \\times 100 \\\\
                                \\frac{ \,x\, }{ \,{$M}\, } \\times 100 &= {$c} \\\\
                                x &= {$c} \\times \\frac{\,{$M}\,}{\,100\,} = {$m}\,\mathrm{g}
                            \\end{aligned}
                        \]
                        <p>よって、溶けていた食塩は \({$m}\,\mathrm{g}\)。次に、水を加えた後の状態を考える。</p>
                        <p>水を加えても食塩の量は変わらないので、加えた水の質量を \(w\,\mathrm{g}\) とすれば、</p>
                        \[
                            \\begin{aligned}
                                {$c2} &= \\frac{ \,{$m}\, }{ \,{$M} + w\, } \\times 100 \\\\
                                {$M} + w &= \\frac{ \,{$m}\, }{ \,{$c2}\, } \\times 100 \\\\
                                w &= " . $m * 100 / $c2 . " - {$M} = {$w}\mathrm{g} \\\\
                            \\end{aligned}
                        \]

                        ",
            ],
        ];
        // $q_index = rand(0,count($questions)-1);
        // $question = $questions[$q_index];

        // チェックボックスの値を取得。
        $flag1 = $request->boolean('flag1');    // 基礎
        $flag2 = $request->boolean('flag2');    // 応用
        $flags = ['flag1' => '基礎', 'flag2' => '応用'];
        if ($flag1 == true && $flag2 == false) {
            $q_index = rand(0,2);
            $question = $questions[$q_index];
        } else if ($flag1 == false && $flag2 == true) {
            $q_index = rand(3,count($questions)-1);
            $question = $questions[$q_index];
        } else {
            $q_index = rand(0,count($questions)-1);
            $question = $questions[$q_index];
        }
        $subject = "custom";    // カスタムの選択ができることを blade に伝える。
        $unitname = "質量パーセント濃度";
        return view('workbook.unit_template', compact('unitname','question','subject','flags'));
    }

    // 溶解度と再結晶
    public function solubility() {
        $unitname = "溶解度と再結晶";
        $result = $this->get_solubility();
        $question = $result['question'];
        $plot_par_e = $result['plot_par_e'];
        $plot_con_e = $result['plot_con_e'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    }
    public function get_solubility() {
        /***** データ生成 ******/
        $KNO3s = [0 => 13.3, 10 => 22.0, 20 => 31.6, 40 => 63.9, 60 => 109.2, 80 => 168.8, 100 => 244.8];
        $NaCls = [0 => 37.6, 10 => 37.7, 20 => 37.8, 40 => 38.3, 60 => 39.0, 80 => 40.0, 100 => 41.1];

        /***** 使うデータを決定 ******/
        $T_l = 10 * rand(0, 2); // 低い温度
        $T_h = 20 * rand(2, 5); // 高い温度

        $sol_K_l = number_format($KNO3s[$T_l], 1);    // 低温でのKNO3の溶解度
        $sol_K_h = number_format($KNO3s[$T_h], 1);    // 高温でのKNO3の溶解度
        $sol_N_l = number_format($NaCls[$T_l], 1);    // 低温でのNaClの溶解度
        $sol_N_h = number_format($NaCls[$T_h], 1);    // 高温でのNaClの溶解度

        $w = 100 * rand(1, 4);  // 水の質量(g)
        $m_K_h = rand(ceil($sol_K_l), floor($sol_K_h)) * ($w/100);    // 高温で溶けているKNO3の質量
        $m_K_l = $m_K_h - $sol_K_l * ($w/100);    // 低温で析出するKNO3の質量
        $m_N_h = rand(ceil($sol_N_l), floor($sol_N_h)) * ($w/100);    // 高温で溶けているNaClの質量
        $m_N_l = $m_N_h - $sol_N_l * ($w/100);    // 低温で析出するNaClの質量

        /***** グラフ描画用パラメータ *****/
        $x_min = 0;
        $x_max = 100;
        $y_min = 0;
        $y_max = 260 * ($w/100);

        $size = 400;    //viewportの大きさ
        $margin = 50;   // 余白の大きさ
        $x_range = ($x_max - $x_min); //実際のx座標の範囲（-6<x<6 なら12）。a によって変える。
        $y_range = ($y_max - $y_min); //実際のy座標の範囲（-6<y<6 なら12）
        $x_unit = ($size - 3 * $margin) / $x_range;    // SVGでの x 1つ分の大きさ
        $y_unit = ($size - 2 * $margin) / $y_range;    // SVGでの y 1つ分の大きさ
        $x_delimiter_size = 20;  // 目盛りの値を表示する単位
        $y_delimiter_size = 40 * ($w/100);  // 目盛りの値を表示する単位

        $plot_par_e = [
            'vb_width' => $size,
            'vb_height' => $size,
            'vb_xfrom' => $x_min * $x_unit - (3/2) * $margin,
            'vb_yfrom' => -$y_max * $y_unit - $margin,
        ];

        // 溶解度の表
        $sol_table = "<table class=\"border-collapse border border-gray-400 m-auto table-fixed mt-4\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 px-5 py-0\" rowspan=\"2\">水の温度[℃]</td>
                            <td class=\"border border-gray-400 px-5 py-0\" colspan=\"2\">溶解度（g/水100g）</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 px-5 py-0\">硝酸カリウム</td>
                            <td class=\"border border-gray-400 px-5 py-0\">塩化ナトリウム</td>
                        </tr>";
                        foreach($KNO3s as $t => $sol) {
                            $sol_table .= "
                                <tr class=\"bg-gray-100\">
                                    <td class=\"border border-gray-400 px-5 py-0\">{$t}</td>
                                    <td class=\"border border-gray-400 px-5 py-0\">" . number_format($sol, 1) . "</td>
                                    <td class=\"border border-gray-400 px-5 py-0\">" . number_format($NaCls[$t], 1) . "</td>
                                </tr>";
                        }
                    $sol_table .= "</table>
                    ";

        // 座標を計算して配列に格納
        $points_K = $points_N = []; //座標を格納する配列（K:KNO3、N:NaCl）
        foreach ($KNO3s as $t => $sol) {
            $x = $t;    // 温度
            $y = $sol * ($w/100);  // 溶解度

            // 数学座標をSVG座標に変換する
            $svgX = $x * $x_unit;
            $svgY = -$y * $y_unit;   // y はSVGでは下方向が正

            $points_K[] = "$svgX,$svgY";
        }
        $path_K = implode(' ', $points_K);
        foreach ($NaCls as $t => $sol) {
            $x = $t;    // 温度
            $y = $sol * ($w/100);  // 水 w g に溶ける質量(g)

            // 数学座標をSVG座標に変換する
            $svgX = $x * $x_unit;
            $svgY = -$y * $y_unit;   // y はSVGでは下方向が正

            $points_N[] = "$svgX,$svgY";
        }
        $path_N = implode(' ', $points_N);

        // 凡例を作成
        $plot_axis_main = "
            <!-- x,y の単位 -->
            <text x=\"" . $x_max * $x_unit - $margin . "\" y=\"" . -$y_min * $y_unit + $margin * (3/4) . "\" dominant-baseline=\"middle\" font-weight=\"bold\" font-size=\"16\" fill=\"black\" >
                水の温度[℃]
            </text>
            <text x=\"" . -$margin . "\" y=\"" . -$y_max * $y_unit - $margin / 2 . "\" dominant-baseline=\"middle\" font-weight=\"bold\" font-size=\"16\" fill=\"black\" >
                溶ける質量（g/水{$w}g）
            </text>
        ";

        // 座標軸（補助線）と区切りの目盛りを作成
        $plot_axis_sub = $plot_axis_delimiter = "";
        for ($x = $x_min; $x <= $x_max; $x+=20) {
            $plot_axis_sub .= "<line x1=\"" . $x * $x_unit . "\" y1=\"" . -$y_max * $y_unit . "\" x2=\"" . $x * $x_unit . "\" y2=\"" . -$y_min * $y_unit . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            if (($x != 0) && ($x % $x_delimiter_size == 0)) {
                $plot_axis_delimiter .= "
                    <line x1=\"" . $x * $x_unit . "\" y1=\"" . -5 * $y_unit . "\" x2=\"" . $x * $x_unit . "\" y2=\"" . 5 * $y_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
                    <text x=\"" . $x * $x_unit . "\" y=\"" . + 20*($w/100) * $y_unit . "\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"20\" fill=\"black\" >
                        {$x}
                    </text>
                ";
            }
        }
        for ($y = -$y_max; $y <= -$y_min; $y+=(20*$w/100)) {
            $plot_axis_sub .= "<line x1=\"" . $x_min * $x_unit . "\" y1=\"" . $y * $y_unit . "\" x2 =\"" . $x_max * $x_unit . "\" y2=\"" . $y * $y_unit . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            if (($y != 0) && ($y % $y_delimiter_size == 0)) {
                $plot_axis_delimiter .= "
                    <line x1=\"" . -2 * $x_unit . "\" y1=\"" . $y * $y_unit . "\" x2=\"" . 2 * $x_unit . "\" y2=\"" . $y * $y_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
                    <text x=\"" . -12 * $x_unit . "\" y=\"" . $y * $y_unit . "\" text-anchor=\"middle\" dominant-baseline=\"middle\" font-weight=\"bold\" font-size=\"20\" fill=\"black\" >
                        " . -$y . "
                    </text>
                ";
            }
        }

        // 解説用のグラフ作成
        $w_bar = $x_unit * 6;   // 棒グラフの幅
        $plot_sol_K = "
            <!-- 溶解度曲線 -->
            <polyline points=\"{$path_K}\" fill=\"none\" stroke=\"red\" stroke-width=\"2\"/>
            <!-- 棒グラフ -->
            <rect x=\"" . $x_unit * $T_h - $w_bar/2 . "\" y=\"" . -$y_unit * $m_K_h 
                . "\" width=\"" . $w_bar . "\" height=\"" . $y_unit * $m_K_h 
                . "\" fill=\"red\" fill-opacity=\"0.4\"/>
            <rect x=\"" . $x_unit * $T_l - $w_bar/2 . "\" y=\"" . -$y_unit * $sol_K_l*($w/100) 
                . "\" width=\"" . $w_bar . "\" height=\"" . $y_unit * $sol_K_l*($w/100) 
                . "\" fill=\"blue\" fill-opacity=\"0.4\"/>
            <rect x=\"" . $x_unit * $T_l - $w_bar/2 . "\" y=\"" . -$y_unit * $m_K_h 
                . "\" width=\"" . $w_bar . "\" height=\"" . $y_unit * ($m_K_h - $sol_K_l*($w/100))  
                . "\" fill=\"green\" fill-opacity=\"0.4\"/>
            <!-- 物質名 -->
            <text x=\"" . $size/4 . "\" y=\"" . -max($KNO3s)*($w/100) * $y_unit - $margin / 6 . "\" dominant-baseline=\"middle\" font-weight=\"bold\" font-size=\"16\" fill=\"red\" >
                硝酸カリウムの溶解度曲線
            </text>
        ";
        $plot_sol_N = "
            <!-- 溶解度曲線 -->
            <polyline points=\"{$path_N}\" fill=\"none\" stroke=\"blue\" stroke-width=\"2\"/>
            <!-- 棒グラフ -->
            <rect x=\"" . $x_unit * $T_h - $w_bar/2 . "\" y=\"" . -$y_unit * $m_N_h 
                . "\" width=\"" . $w_bar . "\" height=\"" . $y_unit * $m_N_h 
                . "\" fill=\"red\" fill-opacity=\"0.4\"/>
            <rect x=\"" . $x_unit * $T_l - $w_bar/2 . "\" y=\"" . -$y_unit * $sol_N_l*($w/100) 
                . "\" width=\"" . $w_bar . "\" height=\"" . $y_unit * $sol_N_l*($w/100) 
                . "\" fill=\"blue\" fill-opacity=\"0.4\"/>
            <rect x=\"" . $x_unit * $T_l - $w_bar/2 . "\" y=\"" . -$y_unit * $m_N_h 
                . "\" width=\"" . $w_bar . "\" height=\"" . $y_unit * ($m_N_h - $sol_N_l*($w/100))  
                . "\" fill=\"green\" fill-opacity=\"0.8\"/>
            <!-- 物質名 -->
            <text x=\"" . $size/4 . "\" y=\"" . -max($NaCls)*($w/100) * $y_unit - $margin / 6 . "\" dominant-baseline=\"middle\" font-weight=\"bold\" font-size=\"16\" fill=\"blue\" >
                塩化ナトリウムの溶解度曲線
            </text>
        ";

        $e_add_part_K = ($w == 100) ? "" : "{$sol_K_l} g × ({$w} / 100) = ";
        $e_add_part_N = ($w == 100) ? "" : "{$sol_N_l} g × ({$w} / 100) = ";
        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[2] mt-4\">
                            <p>硝酸カリウムを {$T_h}℃ の水 {$w} g に {$m_K_h} g 溶かした。</p>
                            <p>この水溶液を {$T_l}℃ まで冷やすと、何 g の結晶が出てくるか。</p>
                            <p>なお、溶解度は次の表を参照すること。</p>
                            {$sol_table}
                        </div>",
                'a_type' => 2,
                'a' => $m_K_h - $sol_K_l * $w / 100 . "\,\mathrm{g}",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>表より、硝酸カリウムの溶解度は {$T_l}℃ で {$sol_K_l} である。表にも単位が書かれているが、</p>
                            <p>
                                溶解度とは水 100 g に解ける物質の質量である。そのため、
                                <span class=\"bg-blue-200\">{$T_l} ℃ では 水 {$w} g に対して</span>
                            </p>
                            <p>
                                {$e_add_part_K}
                                <span class=\"bg-blue-200\">" . $sol_K_l * $w / 100 . " g </span>
                                までは溶かすことができる。ただし、それを超える分は
                            </p>
                            <p>
                                結晶として出てくる。
                                <span class=\"bg-red-200\">{$T_h}℃ では水 {$w} g に対して {$m_K_h} g </span>
                                溶けていたので、</p>
                            <p>
                                結晶として出てくるのは、
                                <span class=\"bg-red-200\">{$m_K_h} g</span> － 
                                <span class=\"bg-blue-200\">" . $sol_K_l * $w / 100 . " g</span>
                                 = <span class=\"bg-green-200\">" . $m_K_h - $sol_K_l * $w / 100 . " g</span> である。
                            </p>
                        </div>",
                'ep' => $plot_sol_K,
            ],
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[2] mt-4\">
                            <p>塩化ナトリウムを {$T_h}℃ の水 {$w} g に {$m_N_h} g 溶かした。</p>
                            <p>この水溶液を {$T_l}℃ まで冷やすと、何 g の結晶が出てくるか。</p>
                            <p>なお、溶解度は次の表を参照すること。</p>
                            {$sol_table}
                        </div>",
                'a_type' => 2,
                'a' => round($m_N_h - $sol_N_l * $w / 100, 1) . "\,\mathrm{g}",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>表より、塩化ナトリウムの溶解度は {$T_l}℃ で {$sol_N_l} である。表にも単位が書かれているが、</p>
                            <p>
                                溶解度とは水 100 g に解ける物質の質量である。そのため、
                                <span class=\"bg-blue-200\">{$T_l} ℃ では 水 {$w} g に対して</span>
                            </p>
                            <p>
                                {$e_add_part_N}
                                <span class=\"bg-blue-200\">" . $sol_N_l * $w / 100 . " g </span>
                                までは溶かすことができる。ただし、それを超える分は
                            </p>
                            <p>
                                結晶として出てくる。
                                <span class=\"bg-red-200\">{$T_h}℃ では水 {$w} g に対して {$m_N_h} g </span>
                                溶けていたので、</p>
                            <p>
                                結晶として出てくるのは、
                                <span class=\"bg-red-200\">{$m_N_h} g</span> － 
                                <span class=\"bg-blue-200\">" . $sol_N_l * $w / 100 . " g</span>
                                 = <span class=\"bg-green-200\">" . round($m_N_h - $sol_N_l * $w / 100, 1) . " g</span> である。
                            </p>
                        </div>",
                'ep' => $plot_sol_N,
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $plot_con_e = $plot_axis_main . $plot_axis_sub . $plot_axis_delimiter . $question['ep'];
        return compact('question','plot_par_e','plot_con_e');
    }

    // 地震
    public function sci_earth(Request $request) {
        $terms = [
            ['term' => '震度', 'mean' => '場所ごとにゆれの大きさを表す指標。', 'exp' => '震度 0 から震度 7 まで 10 段階ある（震度 5 と 6 のみ弱・強にわかれる）。'],
            ['term' => 'マグニチュード', 'mean' => '地震そのものの規模を表す指標。', 'exp' => '震度はゆれの大きさを示すが、場所によって異なる。マグニチュードは場所に依らない。'],
            ['term' => 'P波', 'mean' => '初期微動を伝える波。', 'exp' => 'Primary Wave（最初に来る波）の頭文字を取ってP波と呼ぶ。'],
            ['term' => 'S波', 'mean' => '主要動を伝える波。', 'exp' => 'Secondary Wave（2 番目に来る波）の頭文字を取ってS波と呼ぶ。'],
            ['term' => '初期微動', 'mean' => '地震が起きてから最初に感じる小さな揺れ。', 'exp' => 'P波が到達すると初期微動が始まる。'],
            ['term' => '主要動', 'mean' => '小さな揺れの後に伝わる大きな揺れ（本震）。', 'exp' => 'S波が到達すると主要動が始まる。'],
            ['term' => '震央', 'mean' => '震源の真上の地表の地点。', 'exp' => '地震が生じる地点（震源）は地中である。'],
            ['term' => '海溝', 'mean' => 'プレートが沈み込むところ。', 'exp' => '海溝付近は地震が起こりやすい。日本列島の東側には日本海溝がある。'],
        ];
        $idx = rand(0,count($terms)-1);
        $term = $terms[$idx];

        //計算用
        $t0 = rand(10,30);   //地震発生時刻(7:30:{t0})
        $vp = rand(6,8);    //P波の速さ(km/s)
        $vs = $vp / 2;    //S波の速さ(km/s)
        $tAp = rand(3, 10);   //震源からA地点にP波が到達するまでにかかった時間（秒）
        $lA = $vp * $tAp;   //震源からA地点までの距離
        $tAs = $lA / $vs;   //震源からA地点にS波が到達するまでにかかった時間（秒）
        $tBp = $tAp + rand(3, 10);  //震源からA地点にP波が到達するまでにかかった時間（秒）
        $lB = $vp * $tBp;
        $tBs = $lB / $vs;   //60秒以上になり得る。
        $tBs_str = ($t0 + $tBs) >= 60 ? "31分" . ($t0 + $tBs - 60) . "秒" : "30分" . ($t0 + $tBs) . "秒";
        $lAB = $lB - $lA;   //AB間の距離
        $tCp = $tBp + rand(3, 10);  //震源からC地点にP波が到達するまでにかかった時間（秒）
        $lC = $vp * $tCp;

        $quake_table = "<table class=\"border-collapse border border-gray-400 m-auto table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 px-5\">地点</td>
                            <td class=\"border border-gray-400 px-5\">震源からの距離</td>
                            <td class=\"border border-gray-400 px-5\">P波到達時刻</td>
                            <td class=\"border border-gray-400 px-5\">S波到達時刻</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400\">A</td>
                            <td class=\"border border-gray-400\">{$lA} km</td>
                            <td class=\"border border-gray-400\">7時30分" . $t0 + $tAp . "秒</td>
                            <td class=\"border border-gray-400\">7時30分" . $t0 + $tAs . "秒</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400\">B</td>
                            <td class=\"border border-gray-400\">{$lB} km</td>
                            <td class=\"border border-gray-400\">7時30分" . $t0 + $tBp . "秒</td>
                            <td class=\"border border-gray-400\">7時{$tBs_str}</td>
                        </tr>
                    </table>
                    ";

        $calc_qas = [
            [
                'q' => "P波の速さを求めよ。",
                'a' => "{$vp} km/s",
                'e' => "<p>表より、A地点からB地点までの距離は {$lAB} km で、P波はこの 2 地点間を " . $tBp - $tAp . " 秒で伝わっている。</p>
                        <p>よって、P波の速さは、{$lAB} ÷ " . $tBp - $tAp . " = {$vp} km/s.</p>"
            ],
            [
                'q' => "S波の速さを求めよ。",
                'a' => "{$vs} km/s",
                'e' => "<p>表より、A地点からB地点までの距離は {$lAB} km で、S波はこの 2 地点間を " . $tBs - $tAs . " 秒で伝わっている。</p>
                        <p>よって、S波の速さは、{$lAB} ÷ " . $tBs - $tAs . " = {$vs} km/s.</p>"
            ],
            [
                'q' => "B地点での初期微動継続時間を求めよ。",
                'a' => $tBs - $tBp . " 秒",
                'e' => "<p>初期微動継続時間は、初期微動が始まる時刻（P波到達時刻）から主要動が始まる時刻（S波到達時刻）までの</p>
                        <p>時間である。表より、B地点で初期微動が始まる時刻は 7時30分" . $t0 + $tBp . "秒、主要動が始まる時刻は 7時{$tBs_str}。</p>
                        <p>よって、B時点での初期微動継続時間は、" . $tBs - $tBp . " 秒。</p>"
            ],
            [
                'q' => "震源で地震が発生した時刻を求めよ。",
                'a' => "7時30分{$t0}秒",
                'e' => "<p>まずはP波の速さを求める。表より、A地点からB地点までの距離は {$lAB} km で、</p>
                        <p>P波はこの 2 地点間を" . $tBp - $tAp . " 秒で伝わっている。よって、P波の速さは、{$lAB} ÷ " . $tBp - $tAp . " = {$vp} km/s.</p>
                        <p>次に、震源とA地点の 2 地点間について考える。震源からA地点までの距離は {$lA} km なので、</p>
                        <p>P波が震源からA地点まで伝わるのにかかる時間は、{$lA}[km] ÷ {$vp}[km/s] = {$tAp} 秒。</p>
                        <p>よって地震発生時刻は、A地点にP波が到達した時刻（7時30分" . $t0 + $tAp . "秒）より {$tAp} 秒前の、7時30分{$t0}秒。</p>
                        <p>【別解】</p>
                        <p>P波の代わりにS波の速さを求めてもよい。表より、A地点からB地点までの距離は {$lAB} km で、</p>
                        <p>S波はこの 2 地点間を" . $tBs - $tAs . " 秒で伝わっている。よって、S波の速さは、{$lAB} ÷ " . $tBs - $tAs . " = {$vs} km/s.</p>
                        <p>次に、震源とA地点の 2 地点間について考える。震源からA地点までの距離は {$lA} km なので、</p>
                        <p>S波が震源からA地点まで伝わるのにかかる時間は、{$lA}[km] ÷ {$vs}[km/s] = {$tAs} 秒。</p>
                        <p>よって地震発生時刻は、A地点にS波が到達した時刻（7時30分" . $t0 + $tAs . "秒）より {$tAs} 秒前の、7時30分{$t0}秒。</p>"
            ],
            [
                'q' => "震源からの距離 {$lC} km のC地点で初期微動が始まった時刻を求めよ。",
                'a' => "7時30分" . $t0 + $tCp . "秒",
                'e' => "<p>初期微動が始まるのは、その地点にP波が到達する時刻である。</p>
                        <p>まずはP波の速さを求める。表より、A地点からB地点までの距離は {$lAB} km で、</p>
                        <p>P波はこの 2 地点間を" . $tBp - $tAp . " 秒で伝わっている。よって、P波の速さは、{$lAB} ÷ " . $tBp - $tAp . " = {$vp} km/s.</p>
                        <p>次に、B地点とC地点の 2 地点間について考える。B地点からC地点までの距離は " . $lC - $lB . " km なので、</p>
                        <p>P波がB地点からC地点まで伝わるのにかかる時間は、" . $lC - $lB . "[km] ÷ {$vp}[km/s] = " . $tCp - $tBp . " 秒。よってC地点に</p>
                        <p>P波が到達した時刻は、B地点にP波が到達した時刻（7時30分" . $t0 + $tBp . "秒）の " . $tCp - $tBp . " 秒後の 7時30分" . $t0 + $tCp . "秒。</p>"
            ],
        ];
        $idx = rand(0,count($calc_qas)-1);
        $calc_qa = $calc_qas[$idx];

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "「{$term['term']}」の意味を説明しなさい。",
                'a_type' => 3,
                'a' => "<p class=\"text-xl\">{$term['mean']}</p>",
                'e_type' => 3,
                'e' => "{$term['exp']}",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の意味をもつ用語を答えなさい。</p>
                        <p class=\"text-xl\">{$term['mean']}</p>",
                'a_type' => 3,
                'a' => "<p class=\"text-xl\">{$term['term']}</p>",
                'e_type' => 3,
                'e' => "{$term['exp']}",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の表を見て、設問に答えなさい。</p>
                        {$quake_table}
                        <p>問．{$calc_qa['q']}</p>",
                'a_type' => 3,
                'a' => "<p class=\"text-lg\">{$calc_qa['a']}</p>",
                'e_type' => 3,
                'e' => "{$calc_qa['e']}",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];

        // チェックボックスの値を取得。
        $term = $request->boolean('term');    // 用語の確認
        $calc = $request->boolean('calc');    // 計算問題
        if ($term == true && $calc == false) {
            $q_index = rand(0,1);
            $question = $questions[$q_index];
        } else if ($term == false && $calc == true) {
            $q_index = rand(2,count($questions)-1);
            $question = $questions[$q_index];
        } else {
            $q_index = rand(0,count($questions)-1);
            $question = $questions[$q_index];
        }
        $subject = "science";    // カスタムの選択ができることを blade に伝える。
        $unitname = "地震";
        return view('workbook.unit_template', compact('unitname','question','subject'));
    }

    // 岩石の分類
    public function sci_rocks(Request $request) {
        $minerals = [
            ['name' => 'カンラン石', 'color' => '有色'],
            ['name' => '輝石', 'color' => '有色'],
            ['name' => '角セン石', 'color' => '有色'],
            ['name' => '黒雲母', 'color' => '有色'],
            ['name' => '磁鉄鉱', 'color' => '有色'],
            ['name' => '長石', 'color' => '無色'],
            ['name' => '石英', 'color' => '無色'],            
        ];
        $mineral = $minerals[rand(0, count($minerals)-1)];

        $kaseigans = [
            ['no' => 1, 'name' => '玄武岩'],
            ['no' => 2, 'name' => '安山岩'],
            ['no' => 3, 'name' => '流紋岩'],
            ['no' => 4, 'name' => 'はんれい岩'],
            ['no' => 5, 'name' => 'せん緑岩'],
            ['no' => 6, 'name' => '花こう岩'],
        ];
        $kaseigan = $kaseigans[rand(0, count($kaseigans)-1)];

        $taisekigans = [
            ['no' => 1, 'name' => 'れき岩'],
            ['no' => 2, 'name' => '砂岩'],
            ['no' => 3, 'name' => '泥岩'],
            ['no' => 4, 'name' => '石灰岩'],
            ['no' => 5, 'name' => 'チャート'],
            ['no' => 6, 'name' => '凝灰岩'],
        ];
        $taisekigan = $taisekigans[rand(0, count($taisekigans)-1)];

        $td_class = "border border-gray-400 px-5 py-0";
        $table_kasei_q = "<table class=\"border-collapse border border-gray-400 m-auto table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\"></td>
                            <td colspan=\"3\">
                                <div class=\"flex justify-between align-center px-2 text-base\">
                                    <span>弱い</span>
                                    <span>＜　マグマの粘り気　＜</span>
                                    <span>強い</span>
                                </div>
                            </td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class} bg-red-300\">火山岩</td>
                            <td class=\"{$td_class} bg-gray-500 text-white\">(1)</td>
                            <td class=\"{$td_class} bg-gray-300\">(2)</td>
                            <td class=\"{$td_class} bg-gray-100\">(3)</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class} bg-gray-400\">深成岩</td>
                            <td class=\"{$td_class} bg-gray-500 text-white\">(4)</td>
                            <td class=\"{$td_class} bg-gray-300\">(5)</td>
                            <td class=\"{$td_class} bg-gray-100\">(6)</td>
                        </tr>
                    </table>
                    ";
        $table_kasei_a = "<table class=\"border-collapse border border-gray-400 m-auto table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\"></td>
                            <td colspan=\"3\">
                                <div class=\"flex justify-between align-center px-2 text-base\">
                                    <span>弱い</span>
                                    <span>＜　マグマの粘り気　＜</span>
                                    <span>強い</span>
                                </div>
                            </td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class} bg-red-300\">火山岩</td>
                            <td class=\"{$td_class} bg-gray-500 text-white\">玄武岩</td>
                            <td class=\"{$td_class} bg-gray-300\">安山岩</td>
                            <td class=\"{$td_class} bg-gray-100\">流紋岩</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class} bg-gray-400\">深成岩</td>
                            <td class=\"{$td_class} bg-gray-500 text-white\">斑れい岩</td>
                            <td class=\"{$td_class} bg-gray-300\">せん緑岩</td>
                            <td class=\"{$td_class} bg-gray-100\">花こう岩</td>
                        </tr>
                    </table>
                    ";

        $table_taiseki_q = "<table class=\"border-collapse border border-gray-400 m-auto table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100 text-base\">
                            <td class=\"{$td_class}\">岩石の名称</td>
                            <td class=\"{$td_class}\">作られた当時の環境</td>
                            <td class=\"{$td_class}\">その他の特徴</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">(1)</td>
                            <td class=\"{$td_class}\" rowspan=\"3\">陸上、河川、海岸付近</td>
                            <td class=\"{$td_class}\">粒が大きめ（2mm以上）</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">(2)</td>
                            <td class=\"{$td_class}\">粒が（2mm～1/16mm）</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">(3)</td>
                            <td class=\"{$td_class}\">粒が小さめ（1/16mm以下）</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">(4)</td>
                            <td class=\"{$td_class}\">暖かく浅い海</td>
                            <td class=\"{$td_class}\">生物の死骸からできている。塩酸をかけると二酸化炭素が生じる。</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">(5)</td>
                            <td class=\"{$td_class}\">大陸から遠く離れた海</td>
                            <td class=\"{$td_class}\">生物の死骸からできている。くぎでひっかいても傷がつかないほどかたい。</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">(6)</td>
                            <td class=\"{$td_class}\">火山の周辺（広範囲）</td>
                            <td class=\"{$td_class}\">過去の噴火の記録などから、堆積した年代を推定しやすい。</td>
                        </tr>
                    </table>
                    ";
        $table_taiseki_a = "<table class=\"border-collapse border border-gray-400 m-auto table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100 text-base\">
                            <td class=\"{$td_class}\">岩石の名称</td>
                            <td class=\"{$td_class}\">作られた当時の環境</td>
                            <td class=\"{$td_class}\">その他の特徴</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">れき岩</td>
                            <td class=\"{$td_class}\" rowspan=\"3\">陸上、河川、海岸付近</td>
                            <td class=\"{$td_class}\">粒が大きめ（2mm以上）</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">砂岩</td>
                            <td class=\"{$td_class}\">粒が（2mm～1/16mm）</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">泥岩</td>
                            <td class=\"{$td_class}\">粒が小さめ（1/16mm以下）</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">石灰岩</td>
                            <td class=\"{$td_class}\">暖かく浅い海</td>
                            <td class=\"{$td_class}\">生物の死骸からできている。塩酸をかけると二酸化炭素が生じる。</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">チャート</td>
                            <td class=\"{$td_class}\">大陸から遠く離れた海</td>
                            <td class=\"{$td_class}\">生物の死骸からできている。くぎでひっかいても傷がつかないほどかたい。</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">凝灰岩</td>
                            <td class=\"{$td_class}\">火山の周辺（広範囲）</td>
                            <td class=\"{$td_class}\">過去の噴火の記録などから、堆積した年代を推定しやすい。</td>
                        </tr>
                    </table>
                    ";


        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>火山灰に含まれる鉱物のうち、" . $mineral['name'] . "は無色鉱物と有色鉱物のどちらに分類されるか。</p>",
                'a_type' => 3,
                'a' => "<p class=\"text-lg\">" . $mineral['color'] . "鉱物</p>",
                'e_type' => 3,
                'e' => "<p>無色鉱物（白または透明）は石英と長石だけ覚えればよい。他は有色鉱物である。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>火成岩を分類したとき、下表の(" . $kaseigan['no'] . ")に当てはまるのは何か。</p>
                        {$table_kasei_q}",
                'a_type' => 3,
                'a' => "<p class=\"text-lg\">" . $kaseigan['name'] . "</p>",
                'e_type' => 3,
                'e' => "<p>個々に６種類覚えるよりも、表の並び順ごと覚えた方が記憶しやすい。</p>
                        {$table_kasei_a}
                        <div class=\"text-left leading-[2]\">
                            <p>語呂合わせの例</p>
                            <p class=\"pl-5\">火山岩・・・原案（玄武・安山）が流出（流紋）した。</p>
                            <p class=\"pl-5\">深成岩・・・帆船（斑れい・せん緑）が河口（花こう）に停まっている。</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>堆積岩を分類したとき、下表の(" . $taisekigan['no'] . ")に当てはまるのは何か。</p>
                        {$table_taiseki_q}",
                'a_type' => 3,
                'a' => "<p class=\"text-lg\">" . $taisekigan['name'] . "</p>",
                'e_type' => 3,
                'e' => "<p>まずは、火山灰などからできる凝灰岩を覚える。石灰岩とチャートは共通点と違う点を抑えておく。</p>
                        {$table_taiseki_a}",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "岩石の分類";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 化石の分類
    public function sci_fossils(Request $request) {
        $fossils = [
            ['no' => 1, 'name' => 'フズリナ', 'type' => '示準', 'feature' => '古生代に'],
            ['no' => 2, 'name' => '三葉虫', 'type' => '示準', 'feature' => '古生代に'],
            ['no' => 3, 'name' => '恐竜', 'type' => '示準', 'feature' => '中生代に'],
            ['no' => 4, 'name' => 'アンモナイト', 'type' => '示準', 'feature' => '中生代に'],
            ['no' => 5, 'name' => 'ナウマンゾウ', 'type' => '示準', 'feature' => '新生代に'],
            ['no' => 6, 'name' => 'ビカリア', 'type' => '示準', 'feature' => '新生代に'],
            ['no' => 7, 'name' => 'サンゴ', 'type' => '示相', 'feature' => 'あたたかくて浅い海で'],
            ['no' => 8, 'name' => 'ブナの葉', 'type' => '示相', 'feature' => 'やや寒冷な地域で'],
            ['no' => 9, 'name' => 'シジミ', 'type' => '示相', 'feature' => '湖や河口で'],
        ];
        $fossil = $fossils[rand(0, count($fossils)-1)];

        $td_class = "border border-gray-400 px-5 py-0";
        $table_fossil = "<table class=\"border-collapse border border-gray-400 m-auto table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class} text-base\">古生代</td>
                            <td class=\"{$td_class} text-base\">中生代</td>
                            <td class=\"{$td_class} text-base\">新生代</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">フズリナ、三葉虫</td>
                            <td class=\"{$td_class}\">恐竜、アンモナイト</td>
                            <td class=\"{$td_class}\">ナウマンゾウ、ビカリア</td>
                        </tr>
                    </table>
                    ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "
                    <p>つぎの（　　）にあてはまる用語を、番号に応じた下の語群から選びなさい。</p>
                    <p class=\"text-2xl my-2\">" . $fossil['name'] . "の化石は、その地層が（　１　）堆積したことを示す（　２　）化石である。</p>
                    <div class=\"leading-[2] text-left pl-8 mt-4\">
                        <p>語群１：古生代に／中生代に／新生代に／あたたかくて浅い海で／やや寒冷な地域で／湖や河口で</p>
                        <p>語群２：示相／示準</p>
                    </div>",
                'a_type' => 3,
                'a' => "<p class=\"text-lg\">" . $fossil['feature'] . "、" . $fossil['type'] . "</p>",
                'e_type' => 3,
                'e' => "<p class=\"leading-[2]\">示相化石はサンゴ（あたたかくて浅い海）とシジミ（湖や河口）について覚えておこう。</p>
                        <p class=\"leading-[2]\">示準化石は、まず代表的な下表の化石を覚えよう。</p>
                        {$table_fossil}",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "化石の分類";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 地層
    public function sci_strata() {
        $unitname = "地層";
        $result = $this->get_sci_strata();
        $question = $result['question'];
        $plot_par_q = $result['plot_par_q'];
        $plot_con_q = $result['plot_con_q'];
        $plot_par_e = $result['plot_par_e'];
        $plot_con_e = $result['plot_con_e'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_e','plot_con_e'));
    }
    public function get_sci_strata() {
        $h_Aash = 70 + rand(-5, 5);  // 地点Aの凝灰岩の上面の標高(m)
        $A_ash_d = rand(5,6);   // 地点Aの凝灰岩上面の、地表からの深さ(m)
        $hA = $h_Aash + $A_ash_d; // 地点Aの標高
        $hB = $hA - rand(1, 4); // 地点Bの標高
        $B_ash_d = rand(2, 7); // 地点Bの凝灰岩上面の、地表からの深さ(m)
        $h_Bash = $hB - $B_ash_d; // 地点Bの凝灰岩の上面の標高(m)   (※)2 <= B_ash_d <= 7
        // $h_Bash = $hB + rand(-7, 2); // 地点Bの凝灰岩の上面の標高(m)   (※)2 <= B_ash_d <= 7
        // $B_ash_d = $hB - $h_Bash; // 地点Bの凝灰岩上面の、地表からの深さ(m)

        if($h_Aash == $h_Bash) {
            $ans = "A,Bともに同じ標高だった。";
        } elseif ($h_Aash > $h_Bash) {
            $ans = "地点Bの方が" . $h_Aash - $h_Bash . "m低かった。";
        } else {
            $ans = "地点Aの方が" . $h_Bash - $h_Aash . "m低かった。";
        }

        /***** 問題によって図を作成 *****/
        // グラフ描画用
        $vb_width = 400;    //viewportの大きさ
        $vb_height = 400;
        $margin = 50;
        $plot_width = ($vb_width - 2 * $margin);
        $plot_height = ($vb_height - 2 * $margin);
        $y_unit = $plot_height / 10;
        
        $plot_par_q = $plot_par_e =  [
            'vb_width' => $vb_width,
            'vb_height' => $vb_height,
            'vb_xfrom' => -$margin,
            'vb_yfrom' => -$margin,
        ];

        $plot_con_common = "
            <defs>
                <!-- 地層フレーム -->
                <g id=\"frame\" stroke=\"black\" stroke-width=\"2\">
                    <rect x=\"0\" y=\"0\" width=\"60\" height=\"" . $y_unit * 10 . "\" fill=\"none\"/>
                </g>
                <!-- 地層コア w:60,h:30-->
                <g id=\"strata\" stroke=\"black\" stroke-width=\"2\">
                    <rect x=\"0\" y=\"0\" width=\"60\" height=\"" . $y_unit * 2 . "\" fill=\"blue\" fill-opacity=\"0.2\"/>
                    <rect x=\"0\" y=\"" . $y_unit * 2 . "\" width=\"60\" height=\"" . $y_unit * 1 . "\" fill=\"black\" fill-opacity=\"0.2\"/>
                    <rect x=\"0\" y=\"" . $y_unit * 3 . "\" width=\"60\" height=\"" . $y_unit * 2 . "\" fill=\"yellow\" fill-opacity=\"0.2\"/>
                </g>
                <!-- 地表からの深さの目盛り -->
                <g id=\"axis\">
                    <text x=\"-50\" y=\"" . $plot_height / 2 . "\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"20\" fill=\"black\" writing-mode=\"tb\" >地表からの深さ（ｍ）</text>
                    <line x1=\"0\" y1=\"0\" x2 =\"0\" y2=\"{$plot_height}\" stroke=\"black\" stroke-width=\"2\"/>";
                    for ($i = 0; $i <= 10; $i++) {
                        $plot_con_common .= "
                            <line x1=\"-10\" y1=\"" . $i * $y_unit . "\" x2=\"0\" y2=\"" . $i * $y_unit . "\"  stroke=\"black\" stroke-width=\"2\"/>
                            <text x=\"-22\" y=\"" . $i * $y_unit + ($y_unit/5). "\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"18\" fill=\"black\" >{$i}</text>";
                    }
                $plot_con_common .= "</g>
            </defs>";

        $plot_con_q = $plot_con_common . "
            <!-- A地点 -->
            <text x=\"90\" y=\"-20\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >A地点</text>
            <use href=\"#axis\" x=\"50\" y=\"0\"/>
            <use href=\"#frame\" x=\"60\" y=\"0\"/>
            <use href=\"#strata\" x=\"60\" y=\"" . $y_unit * ($A_ash_d - 2) . "\"/>
            <!-- B地点 -->
            <text x=\"280\" y=\"-20\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" >B地点</text>
            <use href=\"#axis\" x=\"240\" y=\"0\"/>
            <use href=\"#frame\" x=\"250\" y=\"0\"/>
            <use href=\"#strata\" x=\"250\" y=\"" . $y_unit * ($B_ash_d - 2) . "\"/>
            ";

        $plot_con_e = $plot_con_q . "
            <!-- A地点 -->
            <text x=\"140\" y=\"" . 0 * $y_unit + ($y_unit/5). "\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"18\" fill=\"red\" >{$hA}m</text>
            <text x=\"140\" y=\"" . $A_ash_d * $y_unit + ($y_unit/5). "\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"18\" fill=\"red\" >{$h_Aash}m</text>
            <!-- B地点 -->
            <text x=\"330\" y=\"" . 0 * $y_unit + ($y_unit/5). "\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"18\" fill=\"red\" >{$hB}m</text>
            <text x=\"330\" y=\"" . $B_ash_d * $y_unit + ($y_unit/5). "\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"18\" fill=\"red\" >{$h_Bash}m</text>
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "
                    <p>つぎの（　　）内にあてはまるものを選びなさい。</p>
                    <div class=\"text-2xl my-2 leading-[2]\">
                        <p>ある地点の地層を見ると、泥岩の層の上に砂岩の層があった。</p>
                        <p>これは、かつて海面が（上昇／下降）したことを示している。</p>
                    </div>
                    ",
                'a_type' => 3,
                'a' => "<p class=\"text-xl\">下降</p>",
                'e_type' => 3,
                'e' => "
                    <div class=\"text-xl leading-[2]\">
                        <p>まずは、海岸線が近づいたのか遠ざかったのかを考える。河口に流れ出た土砂は、</p>
                        <p>粒の大きいもの（れき＞砂＞泥）ほど海岸近くに沈み、粒の小さいものは沖の方まで流れる。</p>
                        <p>本問では下層にある泥岩が先に堆積しており、当時は沖の方にあったと考えられる。</p>
                        <p>一方、上層は砂岩なので、この時代には<span class=\"underline\">以前よりも海岸が近くなっていた</span>と考えられる。</p>
                        <p>海岸が近くなったということは、海面が下降したことを意味する。もし逆に海岸が遠ざかって</p>
                        <p>いたのであれば、泥よりも粒が大きい砂は海岸付近に堆積する（この地点には堆積しない）はずである。</p>
                    </div>",
            ],
            [
                'q_type' => 3,
                'q' => "
                    <p>つぎの（　　）内にあてはまるものを選びなさい。</p>
                    <div class=\"text-2xl my-2 leading-[2]\">
                        <p>ある地点の地層を見ると、れき岩の層の上に砂岩の層があった。</p>
                        <p>これは、かつて海面が（上昇／下降）したことを示している。</p>
                    </div>
                    ",
                'a_type' => 3,
                'a' => "<p class=\"text-xl\">上昇</p>",
                'e_type' => 3,
                'e' => "
                    <div class=\"text-xl leading-[2]\">
                        <p>まずは、海岸線が近づいたのか遠ざかったのかを考える。河口に流れ出た土砂は、</p>
                        <p>粒の大きいもの（れき＞砂＞泥）ほど海岸近くに沈み、粒の小さいものは沖の方まで流れる。</p>
                        <p>本問では下層にあるれき岩が先に堆積しており、当時は海岸が近かったと考えられる。</p>
                        <p>一方、上層は砂岩なので、この時代には<span class=\"underline\">以前よりも海岸から遠ざかっていた</span>と考えられる。</p>
                        <p>海岸が遠くなったということは、海面が上昇したことを意味する。もし逆に海岸が近づいていたのであれば、</p>
                        <p>れきよりも粒の小さい砂はもっと沖の方に堆積する（この地点には堆積しない）はずである。</p>
                    </div>",
            ],
            [
                'q_type' => 8,
                'q' => "
                    <div class=\"text-xl my-2 leading-[2]\">
                        <p>標高{$hA}mの地点Aと、標高{$hB}mの地点Bでの地層の柱状図は下図の通りである。</p>
                        <p>両地点を含む地域の地層は互いに平行に重なり、地層の傾きの割合は一定とする。</p>
                        <p>グレーの層は同時期の噴火によって積もった火山灰であり、この噴火以降は</p>
                        <p>断層のずれやしゅう曲は起きていないことがわかっている。火山が噴火した当時、</p>
                        <p>A,Bのどちらの地点が何m低かったと考えられるか（A,Bが同じ高さの場合もある）。</p>
                    </div>
                    ",
                'a_type' => 3,
                'a' => "<p class=\"text-xl\">{$ans}</p>",
                'e_type' => 8,
                'e' => "
                    <div class=\"text-xl leading-[2]\">
                        <p>柱状図の最上部に地表の標高を書き込む。また、地表からの深さを参考に、</p>
                        <p>火山灰の層（上面）の標高も書き込む。これら（A:{$h_Aash}m、B:{$h_Bash}m）を</p>
                        <p>比較すれば、火山灰が堆積した当時の標高差を算出することができる。</p>
                    </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question','plot_par_q','plot_con_q','plot_par_e','plot_con_e');
    }

    // 凸レンズによる像
    public function image_formed_lens(Request $request) {
        /***** 問題によって図を作成 *****/
        // グラフ描画用
        $vb_width = 600;    //viewportの大きさ
        $vb_height = 200;
        $margin = 70;
        $plot_width = ($vb_width - 2 * $margin);
        $plot_height = ($vb_height - 2 * $margin);
        $plot_forcal_length = $plot_width / 6;
        $lens_x = $vb_width / 2;

        // 焦点距離
        $f = rand(8, 12);    // 焦点距離（cm）
        $r_lfs = [0.55, 0.6, 1.5, 1.6, 2.0, 2.4, 3.0];  // 焦点距離に対する光源の位置の比率の候補
        // $r_lfs = [0.55];  // 焦点距離に対する光源の位置の比率の候補
        $r_idx = rand(0, count($r_lfs)-1);
        $r_lf = $r_lfs[$r_idx];
        $x_l = $lens_x - ($r_lf * $plot_forcal_length); // 光源の位置
        $h_l = ($vb_height / 2) - $margin;  // 光源の高さ

        // 解答
        if ($r_lf > 2) {
            $ans = "光源よりも小さい実像";
        } elseif ($r_lf == 2) {
            $ans = "光源と同じ大きさの実像";
        } elseif ($r_lf > 1) {
            $ans = "光源よりも大きい実像";
        } else {
            $ans = "光源よりも大きい虚像";
        }

        // 実像
        if($r_lf > 1) {
            $h_image = $h_l / ($r_lf - 1);  // 高さ
            $x_image = $lens_x + ($h_l + $h_image) * $plot_forcal_length / $h_l;   // 位置
            $y_image = $vb_height / 2 + $h_image;
            $txt_msg = "実像";
            $txt_y = $y_image + 20;
            $plot_light_part = "
                <!-- 光の進路（上） -->
                <line x1=\"{$x_l}\" y1=\"" . $margin . "\" x2 =\"" . $vb_width / 2 . "\" y2=\"" . $margin . "\" stroke=\"orange\" stroke-width=\"2\"/>
                <line x1=\"" . $vb_width / 2 . "\" y1=\"" . $margin . "\" x2 =\"" . $x_image . "\" y2=\"" . $y_image . "\" stroke=\"orange\" stroke-width=\"2\"/>
                <text x=\"" . $vb_width / 2 - 40 . "\" y=\"" . $margin - 5 . "\" font-weight=\"bold\" font-size=\"15\" >④</text>
                <!-- 光の進路（下） -->
                <line x1=\"{$x_l}\" y1=\"" . $margin . "\" x2 =\"" . $vb_width / 2 . "\" y2=\"" . $vb_height / 2 + $h_image . "\" stroke=\"orange\" stroke-width=\"2\"/>
                <line x1=\"" . $vb_width / 2 . "\" y1=\"" . $vb_height / 2 + $h_image . "\" x2 =\"" . $x_image . "\" y2=\"" . $y_image . "\" stroke=\"orange\" stroke-width=\"2\"/>
                <text x=\"" . $vb_width / 2 + 30 . "\" y=\"" . $vb_height / 2 + $h_image + 20 . "\" font-weight=\"bold\" font-size=\"15\" >⑤(a)</text>
            ";
        // 虚像
        } else {
            $h_image = $h_l / (1 - $r_lf);  // 高さ
            $x_image = $lens_x - ($r_lf * $plot_forcal_length / (1 - $r_lf));   // 位置
            $x_image_sym_lens = $lens_x + ($r_lf * $plot_forcal_length / (1 - $r_lf));   // レンズに対して像と対称な位置
            $x_image_sym_f = $x_image_sym_lens + 2 * $plot_forcal_length;   // 右の焦点に対して像と対称な位置
            $y_image = $vb_height / 2 - $h_image;
            $txt_msg = "虚像";
            $txt_y = $y_image - 5;
            $plot_light_part = "
                <!-- 光の進路（平行） -->
                <line x1=\"{$x_l}\" y1=\"" . $margin . "\" x2 =\"" . $vb_width / 2 . "\" y2=\"" . $margin . "\" stroke=\"orange\" stroke-width=\"2\"/>
                <text x=\"" . $vb_width / 2 + 30 . "\" y=\"" . $margin + 10 . "\" font-weight=\"bold\" font-size=\"15\" >④</text>
                <!-- 光の進路（右の焦点） -->
                <line x1=\"" . $vb_width / 2 . "\" y1=\"" . $margin . "\" x2 =\"" . $x_image_sym_f . "\" y2=\"" . $vb_height / 2 + $h_image . "\" stroke=\"orange\" stroke-width=\"2\"/>
                <!-- 光の進路（中） -->
                <line x1=\"{$x_l}\" y1=\"" . $margin . "\" x2 =\"" . $x_image_sym_lens . "\" y2=\"" . $vb_height / 2 + $h_image . "\" stroke=\"orange\" stroke-width=\"2\"/>
                <text x=\"" . $vb_width / 2 + 30 . "\" y=\"" . $vb_height / 2 + 45 . "\" font-weight=\"bold\" font-size=\"15\" >⑤(b)</text>
                <!-- 光の進路（虚像をつくる点線） -->
                <line x1=\"{$x_image}\" y1=\"" . $y_image . "\" x2 =\"" . $vb_width / 2 . "\" y2=\"" . $margin . "\" stroke=\"orange\" stroke-width=\"2\" stroke-dasharray=\"4\"/>
                <line x1=\"{$x_image}\" y1=\"" . $y_image . "\" x2 =\"" . $x_image_sym_lens . "\" y2=\"" . $vb_height / 2 + $h_image . "\" stroke=\"orange\" stroke-width=\"2\" stroke-dasharray=\"4\"/>
            ";
        }

        $plot_par_q = $plot_par_e = [
            'width' => $vb_width,
            'height' => $vb_height,
        ];

        // 解説図
        $plot_con_common = "
            <defs>
                <!-- 光源、像を示す矢印 -->
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"9\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
            </defs>
            <!-- 補助線 -->
            <line x1=\"{$margin}\" y1=\"" . $margin . "\" x2 =\"" . $vb_width - $margin . "\" y2=\"" . $margin . "\" stroke=\"black\" stroke-width=\"0.5\"/>
            <line x1=\"{$margin}\" y1=\"" . $vb_height / 2 . "\" x2 =\"" . $vb_width - $margin . "\" y2=\"" . $vb_height / 2 . "\" stroke=\"black\" stroke-width=\"1\"/>
            <line x1=\"{$margin}\" y1=\"" . $vb_height - $margin . "\" x2 =\"" . $vb_width - $margin . "\" y2=\"" . $vb_height - $margin . "\" stroke=\"black\" stroke-width=\"0.5\"/>
            <!-- 凸レンズ -->
            <path d=\"M" . $lens_x . "," . $margin / 2 . " Q" . $lens_x - 20 . "," . $vb_height / 2 . " " . $lens_x . "," . $vb_height - ($margin / 2) . "\" stroke=\"black\" stroke-width=\"2\" fill=\"none\"/>
            <path d=\"M" . $lens_x . "," . $margin / 2 . " Q" . $lens_x + 20 . "," . $vb_height / 2 . " " . $lens_x . "," . $vb_height - ($margin / 2) . "\" stroke=\"black\" stroke-width=\"2\" fill=\"none\"/>
            <!-- 焦点 -->
            <circle cx=\"" . $lens_x - $plot_forcal_length . "\" cy=\"" . $vb_height / 2 . "\" r=\"4\" fill=\"black\"/>
            <text x=\"" . $lens_x - $plot_forcal_length - 20 . "\" y=\"" . $vb_height / 2 - 10 . "\" font-weight=\"bold\" font-size=\"16\" >焦点</text>
            <circle cx=\"" . $lens_x + $plot_forcal_length . "\" cy=\"" . $vb_height / 2 . "\" r=\"4\" fill=\"black\"/>
            <text x=\"" . $lens_x + $plot_forcal_length - 20 . "\" y=\"" . $vb_height / 2 - 10 . "\" font-weight=\"bold\" font-size=\"16\" >焦点</text>
            <!-- 光源を示す矢印 -->
            <line x1=\"" . $x_l . "\" y1=\"" . $vb_height / 2 . "\" x2 =\"" . $x_l . "\" y2=\"" . $margin . "\" stroke=\"black\" stroke-width=\"2\" marker-end=\"url(#arrow)\"/>
            <text x=\"" . $x_l - 20 . "\" y=\"" . $margin - 10 . "\" font-weight=\"bold\" font-size=\"20\" >光源</text>
        ";

        $plot_con_q = $plot_con_common;
        $plot_con_e = $plot_con_common .= "
            <!-- 像を示す矢印 -->
            <line x1=\"" . $x_image . "\" y1=\"" . $vb_height / 2 . "\" x2 =\"" . $x_image . "\" y2=\"" . $y_image . "\" stroke=\"black\" stroke-width=\"2\" marker-end=\"url(#arrow)\"/>
            <text x=\"" . $x_image - 20 . "\" y=\"" . $txt_y . "\" font-weight=\"bold\" font-size=\"20\" >{$txt_msg}</text>
            <!-- 光の進路 -->
            {$plot_light_part}
            <!-- 手順を示す番号 -->
            <text x=\"" . $margin - 20 . "\" y=\"" . $vb_height / 2 + 5 . "\" font-weight=\"bold\" font-size=\"15\" >①</text>
            <text x=\"" . $lens_x - 8 . "\" y=\"" . $margin / 2 - 5 . "\" font-weight=\"bold\" font-size=\"15\" >①</text>
            <text x=\"" . $lens_x - $plot_forcal_length - 8 . "\" y=\"" . $vb_height / 2 + 20 . "\" font-weight=\"bold\" font-size=\"15\" >②</text>
            <text x=\"" . $lens_x + $plot_forcal_length - 8 . "\" y=\"" . $vb_height / 2 + 20 . "\" font-weight=\"bold\" font-size=\"15\" >②</text>
            <text x=\"" . $x_l - 8 . "\" y=\"" . $vb_height / 2 + 20 . "\" font-weight=\"bold\" font-size=\"15\" >③</text>
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[2] mt-4\">
                            <p>焦点距離が {$f} cm で、レンズから光源までの距離が " . $f * $r_lf . " cm のとき、</p>
                            <p>実像と虚像のどちらが見えるか。光源に対する像の大きさの大小関係も答えよ。</p>
                        </div>",
                'a_type' => 3,
                'a' => $ans,
                'e_type' => 7,
                'e' => "<div class=\"leading-[2]\">
                            <p>次の手順で図を描いて考える。</p>
                            <ul class=\"list-none pl-5 text-left\">
                                <li>① 中心線を書き、中央にレンズを描く。</li>
                                <li>② レンズに対して対称になるように、焦点を２つ書き込む。</li>
                                <li>③ 焦点距離との関係を踏まえて、光源の矢印を書き込む。</li>
                                <li>④ 光源の上端から中心線に平行な線をレンズに伸ばし、そこから右の焦点を通る直線を引く。</li>
                                <li>⑤ (a) 光源が焦点の外側にある場合</li>
                                <li>　　　光源の上端から左の焦点を通る直線をレンズまで伸ばし、そこから中心線に平行な線を伸ばす。</li>
                                <li>　　　⇒４の線との交点が、「実像」の先端になる。</li>
                                <li>　　(b) 光源が焦点の内側にある場合</li>
                                <li>　　　光源の上端からレンズの中心を通る直線を引く。</li>
                                <li>　　　⇒この直線と、４で書いた右の焦点を通る直線を左に伸ばしたところにできる交点が、「虚像」の先端になる。</li>
                            </ul>
                        </div>
                        ",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];

        // チェックボックスの値を取得。
        $flag1 = $request->boolean('flag1');    // 図有
        $flag2 = $request->boolean('flag2');    // 図無
        $flags = ['flag1' => '図有', 'flag2' => '図無'];
        if ($flag1 == true && $flag2 == false) {
            $question['q_type'] = 7;
        }
        $subject = "custom";    // カスタムの選択ができることを blade に伝える。
        $unitname = "凸レンズによる像";
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_e','plot_con_e','subject','flags'));
    }

    // 単位の次元
    public function sci_unit_dimension() {
        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>両辺の単位の次元が同じになるように、[ ]内に入る単位を答えなさい。</p>
                        <p>2 m × 3[　　] = 6 m\(^2\)</p>",
                'a_type' => 3,
                'a' => "<p>2 m × 3[ m ] = 6 m\(^2\)</p>",
                'e_type' => 1,
                'e' => "たて 2 m、よこ 3 m の長方形の面積は、6 m\(^2\) 。m は長さの単位、m\(^2\) は面積の単位である。",
            ],
            [
                'q_type' => 3,
                'q' => "<p>両辺の単位の次元が同じになるように、[ ]内に入る単位を答えなさい。</p>
                        <p>5 kg + 6[　　] = 11[　　]</p>",
                'a_type' => 3,
                'a' => "<p>5 kg + 6[kg] = 11 [kg]</p>",
                'e_type' => 1,
                'e' => "足し算と引き算は、同じ単位同士でしかできない。5 kg + 6 m は意味を成さないからである。",
            ],
            [
                'q_type' => 3,
                'q' => "<p>両辺の単位の次元が同じになるように、[ ]内に入る単位を答えなさい。</p>
                        <p>12 km ÷ 3[　　] = 4 km/時</p>",
                'a_type' => 3,
                'a' => "<p>12 km ÷ 3[時間] = 4 km/時</p>",
                'e_type' => 1,
                'e' => "距離を時間で割ったものを「時速」と呼ぶ。km/時 の「/」は「÷」と同じ意味である。",
            ],
            [
                'q_type' => 3,
                'q' => "<p>両辺の単位の次元が同じになるように、[ ]内に入る単位を答えなさい。</p>
                        <p>18 人 － 9[　　] = 9[　　]</p>",
                'a_type' => 3,
                'a' => "<p>18 人 － 9[人] = 9[人]</p>",
                'e_type' => 1,
                'e' => "足し算と引き算は、同じ単位同士でしかできない。18人－9班 は意味を成さないからである。",
            ],
            [
                'q_type' => 3,
                'q' => "<p>両辺の単位の次元が同じになるように、[ ]内に入る単位を答えなさい。</p>
                        <p>3 g ÷ 30 cm\(^3\) = 0.1 [　　]</p>",
                'a_type' => 3,
                'a' => "<p>3 g ÷ 30 cm\(^3\) = 0.1 [g/cm\(^3\)]</p>",
                'e_type' => 1,
                'e' => "質量を体積で割ったものを「密度」と呼ぶ。g/cm\(^3\) の「/」は「÷」と同じ意味である。",
            ],
            [
                'q_type' => 3,
                'q' => "<p>両辺の単位の次元が同じになるように、[ ]内に入る単位を答えなさい。</p>
                        <p>3 V ÷ 10 m = 0.3[　　]</p>",
                'a_type' => 3,
                'a' => "<p>3 V ÷ 10 m = 0.3[V/m]</p>",
                'e_type' => 1,
                'e' => "右辺は「電場」の単位である。高校物理の内容だが、左辺を見れば右辺の単位もわかるはずだ。",
            ],
            [
                'q_type' => 3,
                'q' => "<p>両辺の単位の次元が同じになるように、[ ]内に入る単位を答えなさい。</p>
                        <p>3 mol ÷ 5 [　　] = 0.6[mol/L]</p>",
                'a_type' => 3,
                'a' => "<p>3 mol ÷ 5 [ L ] = 0.6[mol/L]</p>",
                'e_type' => 1,
                'e' => "右辺は「モル濃度」の単位である。高校化学の内容だが、左辺を見れば右辺の単位もわかるはずだ。",
            ],
            [
                'q_type' => 3,
                'q' => "<p>両辺の単位の次元が同じになるように、[ ]内に入る単位を答えなさい。</p>
                        <p>8 [　　] ÷ 4 m\(^2\) = 2[N/m\(^2\)]</p>",
                'a_type' => 3,
                'a' => "<p>8 [ N ] ÷ 4 m\(^2\) = 2[N/m\(^2\)]</p>",
                'e_type' => 1,
                'e' => "右辺は「圧力」の単位である。中２で習う内容だが、左辺を見れば右辺の単位もわかるはずだ。",
            ],
            [
                'q_type' => 3,
                'q' => "<p>等号の前後で矛盾が起こらないように、[ ]内に入る単位を答えなさい。</p>
                        <p>2 m\(^2\) = 2 × (100[　　])\(^2\) = 2 × 100\(^2\)[　　] = 20000 cm\(^2\)</p>",
                'a_type' => 3,
                'a' => "<p>2 m\(^2\) = 2 × (100[cm])\(^2\) = 2 × 100\(^2\)[cm\(^2\)] = 20000 cm\(^2\)</p>",
                'e_type' => 1,
                'e' => "1 m = 100 cm の関係を使って単位変換をしている。数値と単位の両方が 2 乗されることに注意。",
            ],
            [
                'q_type' => 3,
                'q' => "<p>等号の前後で矛盾が起こらないように、[ ]内に入る単位を答えなさい。</p>
                        <p>0.5 L = 0.5 × 1000[　　] = 500[　　]</p>",
                'a_type' => 3,
                'a' => "<p>0.5 L = 0.5 × 1000[mL] = 500[mL]</p>",
                'e_type' => 1,
                'e' => "1 L = 1000 mL の関係を使って単位変換をしている。",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "理科 単位の次元";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 化学反応式
    public function chemical_reaction_equation() {
        $QAs = [
            ['q' => '炭素を燃やすと二酸化酸素が生じる。',
                'a' => 'C + O_2 \\to CO_2',
                'e' => "<p>炎を出しながら酸素（O\(_2\)）と化合するのが「燃焼」である。</p>
                        <p>１．すべての物質を化学式で表す。</p>
                        <p class=\"text-center\">炭素：C、酸素：O\(_2\)、二酸化炭素：CO\(_2\)</p>
                        <p>２．[反応前の物質]\(\,\\to\,\)[反応後の物質]の形に化学式を並べる。</p>
                        <p class=\"text-center\">\(\mathrm{ C + O_2 \\to CO_2 }\)</p>
                        <p>３．反応の前後で各元素の原子の数が一致しているので、係数は不要。</p>",
            ],
            ['q' => '水を電気分解すると水素と酸素が生じる。',
                'a' => '2 H_2 O \\to 2 H_2 + O_2',
                'e' => "<p>１．すべての物質を化学式で表す。</p>
                        <p class=\"text-center\">水：H\(_2\)O、水素：H\(_2\)、酸素：O\(_2\)</p>
                        <p>２．[反応前の物質]\(\,\\to\,\)[反応後の物質]の形に化学式を並べる。</p>
                        <p class=\"text-center\">\(\mathrm{ H_2 O \\to H_2 + O_2 }\)</p>
                        <p class=\"text-center\">（H × 2、O × 1 → H × 2、O × 2）</p>
                        <p>３．反応の前後で酸素原子の数が一致していないため、水を増やす。</p>
                        <p class=\"text-center\">\(\mathrm{ 2 H_2 O \\to H_2 + O_2 }\)</p>
                        <p class=\"text-center\">（H × 4、O × 2 → H × 2、O × 2）</p>
                        <p>４．今度は水素原子の数が一致しなくなったため、水素を増やす。</p>
                        <p class=\"text-center\">\(\mathrm{ 2 H_2 O \\to 2 H_2 + O_2 }\)</p>
                        <p class=\"text-center\">（H × 4、O × 2 → H × 4、O × 2）</p>
                        <p>５．すべての元素の原子数が、反応前後で等しくなったらOK。</p>
                        ",
            ],
            ['q' => '鉄と硫黄が反応すると硫化鉄ができる。',
                'a' => 'Fe + S \\to FeS',
                'e' => "<p>鉄も硫黄も分子をつくらないため、代表の原子１つで表す。</p>
                        <p>１．すべての物質を化学式で表す。</p>
                        <p class=\"text-center\">鉄：Fe、硫黄：S</p>
                        <p>２．[反応前の物質]\(\,\\to\,\)[反応後の物質]の形に化学式を並べる。</p>
                        <p class=\"text-center\">\(\mathrm{ Fe + S \\to FeS }\)</p>
                        <p>３．反応の前後で各元素の原子の数が一致しているので、係数は不要。</p>
                        ",
            ],
            ['q' => '酸化銀を加熱すると、銀と酸素に分解される。',
                'a' => '2 Ag_2 O \\to 4Ag + O_2',
                'e' => "<p>酸化銀は、銀と酸素の組成比が 2 : 1 の結晶なので Ag\(_2\)Oと表す。</p>
                        <p>１．すべての物質を化学式で表す。</p>
                        <p class=\"text-center\">酸化銀：Ag\(_2\)O、銀：Ag、酸素：O\(_2\)</p>
                        <p>２．[反応前の物質]\(\,\\to\,\)[反応後の物質]の形に化学式を並べる。</p>
                        <p class=\"text-center\">\(\mathrm{ Ag_2 O \\to Ag + O_2 }\)</p>
                        <p>３．反応の前後で酸素原子の数が一致していないため、酸化銀を増やす。</p>
                        <p class=\"text-center\">\(\mathrm{ 2 Ag_2 O \\to Ag + O_2 }\)</p>
                        <p class=\"text-center\">（Ag × 4、O × 2 → Ag × 1、O × 2）</p>
                        <p>４．今度は銀原子の数が一致しなくなったため、銀を増やす。</p>
                        <p class=\"text-center\">\(\mathrm{ 2 Ag_2 O \\to 4Ag + O_2 }\)</p>
                        <p class=\"text-center\">（Ag × 4、O × 2 → Ag × 4、O × 2）</p>
                        <p>５．すべての元素の原子数が、反応前後で等しくなったらOK。</p>
                        ",
            ],
            ['q' => '銅を空気中で加熱すると酸化銅ができる。',
                'a' => '2 Cu + O_2 \\to 2CuO',
                'e' => "<p>銅を熱すると空気中の酸素と化合する。銅と酸素の組成比は 1 : 1。</p>
                        <p>１．すべての物質を化学式で表す。</p>
                        <p class=\"text-center\">銅：Cu、酸素：O\(_2\)、酸化銅：CuO</p>
                        <p>２．[反応前の物質]\(\,\\to\,\)[反応後の物質]の形に化学式を並べる。</p>
                        <p class=\"text-center\">\(\mathrm{ Cu + O_2 \\to CuO }\)</p>
                        <p>３．反応の前後で酸素原子の数が一致していないため、酸化銅を増やす。</p>
                        <p class=\"text-center\">\(\mathrm{ Cu + O_2 \\to 2CuO }\)</p>
                        <p class=\"text-center\">（Cu × 1、O × 2 → Cu × 2、O × 2）</p>
                        <p>４．今度は銅原子の数が一致しなくなったため、銅を増やす。</p>
                        <p class=\"text-center\">\(\mathrm{ 2 Cu + O_2 \\to 2CuO }\)</p>
                        <p class=\"text-center\">（Cu × 2、O × 2 → Cu × 2、O × 2）</p>
                        <p>５．すべての元素の原子数が、反応前後で等しくなったらOK。</p>
                        ",
            ],
            ['q' => 'マグネシウムを空気中で加熱すると酸化マグネシウムができる。',
                'a' => '2 Mg + O_2 \\to 2MgO',
                'e' => "<p>マグネシウムを熱すると空気中の酸素と化合する。マグネシウムと酸素の組成比は 1 : 1。</p>
                        <p>１．すべての物質を化学式で表す。</p>
                        <p class=\"text-center\">マグネシウム：Mg、酸素：O\(_2\)、酸化マグネシウム：MgO</p>
                        <p>２．[反応前の物質]\(\,\\to\,\)[反応後の物質]の形に化学式を並べる。</p>
                        <p class=\"text-center\">\(\mathrm{ Mg + O_2 \\to MgO }\)</p>
                        <p>３．反応の前後で酸素原子の数が一致していないため、酸化マグネシウムを増やす。</p>
                        <p class=\"text-center\">\(\mathrm{ Mg + O_2 \\to 2MgO }\)</p>
                        <p class=\"text-center\">（Mg × 1、O × 2 → Mg × 2、O × 2）</p>
                        <p>４．今度はマグネシウム原子の数が一致しなくなったため、マグネシウムを増やす。</p>
                        <p class=\"text-center\">\(\mathrm{ 2 Mg + O_2 \\to 2MgO }\)</p>
                        <p class=\"text-center\">（Mg × 2、O × 2 → Mg × 2、O × 2）</p>
                        <p>５．すべての元素の原子数が、反応前後で等しくなったらOK。</p>
                        ",
            ],
            ['q' => '酸化銅と炭素の粉末を混ぜて熱すると銅ができる。',
                'a' => '2CuO + C \\to 2Cu + CO_2',
                'e' => "<p>酸化銅の還元反応。反応前の物質に炭素原子と酸素原子があることから、</p>
                        <p>反応後は銅の他に炭素と酸素の化合物（二酸化炭素）が発生すると考える。</p>
                        <p>１．すべての物質を化学式で表す。</p>
                        <p class=\"text-center\">酸化銅：CuO、炭素：C、銅：Cu、二酸化酸素：CO\(_2\)</p>
                        <p>２．[反応前の物質]\(\,\\to\,\)[反応後の物質]の形に化学式を並べる。</p>
                        <p class=\"text-center\">\(\mathrm{ CuO + C \\to Cu + CO_2 }\)</p>
                        <p>３．反応の前後で酸素原子の数が一致していないため、酸化銅を増やす。</p>
                        <p class=\"text-center\">\(\mathrm{ 2CuO + C \\to Cu + CO_2 }\)</p>
                        <p class=\"text-center\">（Cu × 2、O × 2、C × 1 → Cu × 1、O × 2、C × 1）</p>
                        <p>４．今度は銅原子の数が一致しなくなったため、銅を増やす。</p>
                        <p class=\"text-center\">\(\mathrm{ 2CuO + C \\to 2Cu + CO_2 }\)</p>
                        <p class=\"text-center\">（Cu × 2、O × 2、C × 1 → Cu × 2、O × 2、C × 1）</p>
                        <p>５．すべての元素の原子数が、反応前後で等しくなったらOK。</p>
                        ",
            ],
        ];
        $idx = rand(0,count($QAs)-1);
        $QA = $QAs[$idx];
        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の反応を表す化学反応式を書きなさい。</p>
                        <p class=\"text-2xl\">{$QA['q']}</p>",
                'a_type' => 2,
                'a' => "\mathrm{ {$QA['a']} }",
                'e_type' => 3,
                'e' => "<div class=\"pl-5 text-left\">
                            {$QA['e']}
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "化学反応式";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 化学反応と質量変化（酸化銅）
    public function mass_change() {
        $x = 0.4 * rand(5, 12); //銅
        $o1 = ($x / 4) * (0.2 * rand(1, 4));    //銅より少ない酸素
        $o2 = ($x / 4) * (1 + 0.2 * rand(1, 4));    //銅より過剰な酸素
        $y = 0.5 * rand(5, 12); //酸化銅
        $x3 = 0.3 * rand(10, 20);   //マグネシウム
        $CuO_table = "<table class=\"border-collapse border border-gray-400 mx-auto my-4 table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 px-5\">銅の質量[g]</td>
                            <td class=\"border border-gray-400 px-5\">0.20</td>
                            <td class=\"border border-gray-400 px-5\">0.40</td>
                            <td class=\"border border-gray-400 px-5\">0.60</td>
                            <td class=\"border border-gray-400 px-5\">0.80</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 px-5\">酸化銅の質量[g]</td>
                            <td class=\"border border-gray-400 px-5\">0.25</td>
                            <td class=\"border border-gray-400 px-5\">0.50</td>
                            <td class=\"border border-gray-400 px-5\">0.75</td>
                            <td class=\"border border-gray-400 px-5\">1.00</td>
                        </tr>
                    </table>
                    ";
        $MgO_table = "<table class=\"border-collapse border border-gray-400 mx-auto my-4 table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 px-5\">マグネシウムの質量[g]</td>
                            <td class=\"border border-gray-400 px-5\">0.15</td>
                            <td class=\"border border-gray-400 px-5\">0.30</td>
                            <td class=\"border border-gray-400 px-5\">0.45</td>
                            <td class=\"border border-gray-400 px-5\">0.60</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 px-5\">酸化マグネシウムの質量[g]</td>
                            <td class=\"border border-gray-400 px-5\">0.25</td>
                            <td class=\"border border-gray-400 px-5\">0.50</td>
                            <td class=\"border border-gray-400 px-5\">0.75</td>
                            <td class=\"border border-gray-400 px-5\">1.00</td>
                        </tr>
                    </table>
                    ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => $CuO_table .
                        "<p>銅を酸化させると酸化銅ができる。それぞれの質量は上表のとおり。</p>
                        <p class=\"text-2xl\">銅と酸化銅の質量比を答えなさい。</p>
                        ",
                'a_type' => 3,
                'a' => "4 : 5",
                'e_type' => 3,
                'e' => "<p>表より、銅 0.40 g に対して酸化銅 0.50 g ができているので、</p>
                        <p class=\"text-center\">0.40 : 0.50 = 4 : 5</p>",
            ],
            [
                'q_type' => 3,
                'q' => $CuO_table .
                        "<p>銅を酸化させると酸化銅ができる。それぞれの質量は上表のとおり。</p>
                        <p class=\"text-2xl\">銅 " . number_format($x, 1) . " g には最大で何 g の酸素が結合するか。</p>
                        ",
                'a_type' => 3,
                'a' => number_format(($x / 4), 1) . " g",
                'e_type' => 3,
                'e' => "<p>表より、銅 0.40 g に対して酸化銅 0.50 g ができている。</p>
                        <p>つまり、銅 0.40 g に対して、酸素 0.10 g が結合しているので、</p>
                        <p>銅と酸素の質量比は 4 : 1。よって、結合する酸素の質量を \(x\) g とすると、</p>
                        <p class=\"text-center\"> " . number_format($x, 1) . " : \(x\) = 4 : 1 </p>
                        <p>これを解いて、\(x\) = " . number_format(($x / 4), 1) . " g 。</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => $CuO_table .
                        "<p>銅を酸化させると酸化銅ができる。それぞれの質量は上表のとおり。</p>
                        <p class=\"text-2xl\">酸化銅 " . number_format($y, 1) . " g を還元すると、最大で何 g の銅が得られるか。</p>
                        ",
                'a_type' => 3,
                'a' => number_format((4 * $y / 5), 1) . " g",
                'e_type' => 3,
                'e' => "<p>表より、銅 0.40 g に対して酸化銅 0.50 g ができているので、</p>
                        <p>銅と酸化銅の質量比は 4 : 5。よって、還元して得られる銅の質量を \(x\) g とすると、</p>
                        <p class=\"text-center\"> \(x\) : " . number_format($y, 1) . " = 4 : 5 </p>
                        <p>これを解いて、\(x\) = " . number_format((4 * $y / 5), 1) . " g 。</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => $CuO_table .
                        "<p>銅を酸化させると酸化銅ができる。それぞれの質量は上表のとおり。</p>
                        <p class=\"text-2xl\">銅 " .number_format($x, 1) . " g と酸素 {$o1} g から得られる酸化銅は、最大で何 g か。</p>
                        ",
                'a_type' => 3,
                'a' => number_format(($o1 * 5), 1) . " g",
                'e_type' => 3,
                'e' => "<p>表より、銅 0.40 g に対して酸化銅 0.50 g ができており、結合した酸素は 0.10 g とわかる。</p>
                        <p>よって、銅と酸素の質量比は 4 : 1。これより、銅 " .number_format($x, 1) . " g  に結合する酸素の質量は、
                            " .number_format($x, 1) . " g  ÷ 4 = " . $x / 4 . " g.</p>
                        <p>しかし、酸素は {$o1} g しかないため、<span class=\"underline\">銅のすべてが反応するわけではない</span>。そこで、酸素 {$o1} g を</p>
                        <p>基準に考えると、この酸素と反応する銅の質量は、{$o1} × 4 = " . $o1 * 4 . " g である。よって、得られる酸化銅は、 </p>
                        <p>{$o1} + " . $o1 * 4 . " = " . number_format(($o1 * 5), 1)  . " g である
                        （酸素と酸化銅の質量比は 1 : 5 なので、{$o1} × 5 = " . number_format(($o1 * 5), 1) . " g と考えてもよい）。</p>",
            ],
            [
                'q_type' => 3,
                'q' => $CuO_table .
                        "<p>銅を酸化させると酸化銅ができる。それぞれの質量は上表のとおり。</p>
                        <p class=\"text-2xl\">銅 " .number_format($x, 1) . " g と酸素 {$o2} g から得られる酸化銅は、最大で何 g か。</p>
                        ",
                'a_type' => 3,
                'a' => number_format(($x * 5 / 4), 1) . " g",
                'e_type' => 3,
                'e' => "<p>表より、銅 0.40 g に対して酸化銅 0.50 g ができており、結合した酸素は 0.10 g とわかる。</p>
                        <p>よって、銅と酸素の質量比は 4 : 1。これより、銅 " .number_format($x, 1) . " g に結合する酸素の質量は、最大で 
                            " . number_format($x, 1) . " g  ÷ 4 = " . $x / 4 . " g.</p>
                        <p>酸素は {$o2} g あるので、銅 " .number_format($x, 1) . " g は、すべて酸素と反応する（酸素が余る）。</p>
                        <p>銅と酸化銅の質量比は 4 : 5 なので、得られる酸化銅は、" . number_format($x, 1) . " × (5 / 4) = " . number_format(($x * 5 / 4), 1)  . " g である。</p>",
            ],
            [
                'q_type' => 3,
                'q' => $MgO_table .
                        "<p>マグネシウムを酸化させると酸化マグネシウムができる。</p>
                        <p>それぞれの質量は上表のとおり。</p>
                        <p class=\"text-2xl\">マグネシウムと酸化マグネシウムの質量比を答えなさい。</p>
                        ",
                'a_type' => 3,
                'a' => "3 : 5",
                'e_type' => 3,
                'e' => "<p>表より、マグネシウム 0.30 g に対して酸化マグネシウム 0.50 g ができているので、</p>
                        <p class=\"text-center\">0.30 : 0.50 = 3 : 5</p>",
            ],
            [
                'q_type' => 3,
                'q' => $MgO_table .
                        "<p>マグネシウムを酸化させると酸化マグネシウムができる。</p>
                        <p>それぞれの質量は上表のとおり。</p>
                        <p class=\"text-2xl\">マグネシウム " . number_format($x3, 1) . " g には最大で何 g の酸素が結合するか。</p>
                        ",
                'a_type' => 3,
                'a' => number_format((2 * $x3 / 3), 1) . " g",
                'e_type' => 3,
                'e' => "<p>表より、マグネシウム 0.30 g に対して酸化マグネシウム 0.50 g ができている。</p>
                        <p>つまり、マグネシウム 0.30 g に対して、酸素 0.20 g が結合しているので、</p>
                        <p>マグネシウムと酸素の質量比は 3 : 2。よって、結合する酸素の質量を \(x\) g とすると、</p>
                        <p class=\"text-center\"> " . number_format($x3, 1) . " : \(x\) = 3 : 2 </p>
                        <p>これを解いて、\(x\) = " . number_format((2 * $x3 / 3), 1) . " g 。</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => $MgO_table .
                        "<p>マグネシウムを酸化させると酸化マグネシウムができる。</p>
                        <p>それぞれの質量は上表のとおり。</p>
                        <p class=\"text-2xl\">酸化マグネシウム " . number_format($y, 1) . " g を還元すると、最大で何 g のマグネシウムが得られるか。</p>
                        ",
                'a_type' => 3,
                'a' => number_format((3 * $y / 5), 1) . " g",
                'e_type' => 3,
                'e' => "<p>表より、マグネシウム 0.30 g に対して酸化マグネシウム 0.50 g ができているので、</p>
                        <p>マグネシウムと酸化マグネシウムの質量比は 3 : 5。よって、還元して得られるマグネシウムの質量を \(x\) g とすると、</p>
                        <p class=\"text-center\"> \(x\) : " . number_format($y, 1) . " = 3 : 5 </p>
                        <p>これを解いて、\(x\) = " . number_format((3 * $y / 5), 1) . " g 。</p>
                        ",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "化学反応と質量変化（酸化）";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 気体が生じる化学反応（炭酸水素ナトリウム）
    public function mass_change_NAHCO3() {
        $ratio_HCl_per_NaHCO3 = 31 + rand(1, 2);    // NaHCO3 1g に反応する うすい塩酸の質量[g]
        $max_NaHCO3 = 2 + 0.2 * rand(1, 4); // ビーカーA～Dのうすい塩酸に反応するNaHCO3の最大量[g]
        $mass_HCl = $max_NaHCO3 * $ratio_HCl_per_NaHCO3;    // ビーカーA～Dのうすい塩酸の質量
        $ratio_CO2_per_NaHCO3 = 0.5;     // NaHCO3 1g によって生じるCO2の質量
        $a = rand(6, 9);

        $table_common = "<table class=\"border-collapse border border-gray-400 m-auto table-fixed\" cellpadding=\"5\">
            <tr class=\"bg-gray-100\">
                <td class=\"border border-gray-400 px-5\"></td>
                <td class=\"border border-gray-400 px-5\">ビーカー</td>
                <td class=\"border border-gray-400 px-5\">A</td>
                <td class=\"border border-gray-400 px-5\">B</td>
                <td class=\"border border-gray-400 px-5\">C</td>
                <td class=\"border border-gray-400 px-5\">D</td>
            </tr>
            <tr class=\"bg-gray-100\">
                <td class=\"border border-gray-400 px-5\">反応前</td>
                <td class=\"border border-gray-400 px-5 text-left\">①うすい塩酸[g]</td>
                <td class=\"border border-gray-400 px-5\">" . number_format($mass_HCl, 1) . "</td>
                <td class=\"border border-gray-400 px-5\">" . number_format($mass_HCl, 1) . "</td>
                <td class=\"border border-gray-400 px-5\">" . number_format($mass_HCl, 1) . "</td>
                <td class=\"border border-gray-400 px-5\">" . number_format($mass_HCl, 1) . "</td>
            </tr>
            <tr class=\"bg-gray-100\">
                <td class=\"border border-gray-400 px-5\">追加分</td>
                <td class=\"border border-gray-400 px-5 text-left\">②炭酸水素ナトリウム[g]</td>
                <td class=\"border border-gray-400 px-5\">1.0</td>
                <td class=\"border border-gray-400 px-5\">2.0</td>
                <td class=\"border border-gray-400 px-5\">3.0</td>
                <td class=\"border border-gray-400 px-5\">4.0</td>
            </tr>";

        $q_table = $table_common .
            "<tr class=\"bg-gray-100\">
                <td class=\"border border-gray-400 px-5\">反応後</td>
                <td class=\"border border-gray-400 px-5 text-left\">③溶液の質量[g]</td>
                <td class=\"border border-gray-400 px-5\">" . number_format($mass_HCl + 1 - $ratio_CO2_per_NaHCO3, 1) . "</td>
                <td class=\"border border-gray-400 px-5\">" . number_format($mass_HCl + 2 - (2 * $ratio_CO2_per_NaHCO3), 1) . "</td>
                <td class=\"border border-gray-400 px-5\">" . number_format($mass_HCl + 3 - $max_NaHCO3 * $ratio_CO2_per_NaHCO3, 1) . "</td>
                <td class=\"border border-gray-400 px-5\">" . number_format($mass_HCl + 4 - $max_NaHCO3 * $ratio_CO2_per_NaHCO3, 1) . "</td>
            </tr>
        </table>";

        $exp_table = $table_common .
            "<tr class=\"bg-gray-100\">
                <td class=\"border border-gray-400 px-5\" rowspan=\"2\">反応後</td>
                <td class=\"border border-gray-400 px-5 text-left\">③溶液の質量[g]</td>
                <td class=\"border border-gray-400 px-5\">" . number_format($mass_HCl + 1 - $ratio_CO2_per_NaHCO3, 1) . "</td>
                <td class=\"border border-gray-400 px-5\">" . number_format($mass_HCl + 2 - (2 * $ratio_CO2_per_NaHCO3), 1) . "</td>
                <td class=\"border border-gray-400 px-5\">" . number_format($mass_HCl + 3 - $max_NaHCO3 * $ratio_CO2_per_NaHCO3, 1) . "</td>
                <td class=\"border border-gray-400 px-5\">" . number_format($mass_HCl + 4 - $max_NaHCO3 * $ratio_CO2_per_NaHCO3, 1) . "</td>
            </tr>
            <tr class=\"bg-gray-100 text-red-500 font-bold\">
                <td class=\"border border-gray-400 px-5 text-left\">④生じた気体の質量[g]</td>
                <td class=\"border border-gray-400 px-5\">{$ratio_CO2_per_NaHCO3}</td>
                <td class=\"border border-gray-400 px-5\">" . number_format($ratio_CO2_per_NaHCO3 * 2, 1) . "</td>
                <td class=\"border border-gray-400 px-5\">" . $max_NaHCO3 * $ratio_CO2_per_NaHCO3 . "</td>
                <td class=\"border border-gray-400 px-5\">" . $max_NaHCO3 * $ratio_CO2_per_NaHCO3 . "</td>
            </tr>
        </table>
        ";
        // <p>maxNaHCO3:{$max_NaHCO3}、ratioCO2perNaHCO3:{$ratio_CO2_per_NaHCO3}</p>
        $q_common = "<p class=\"leading-[2]\">濃度が同じうすい塩酸が入ったビーカー 4 つ（A～D）を用意する。</p>
                <p class=\"leading-[2]\">ビーカーごとに異なる量の炭酸水素ナトリウムを加えると、いずれも気体が生じた。</p>
                <p class=\"leading-[2]\">うすい塩酸や加えた炭酸水素ナトリウムの質量は、下表のとおり。</p>
                {$q_table}";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => $q_common .
                        "<p class=\"text-xl leading-[2]\">問．加えた炭酸水素ナトリウムがすべて反応するとき、</p>
                        <p class=\"text-xl leading-[2]\">炭酸水素ナトリウム 1 g につき何 g の気体が生じるか。</p>",
                'a_type' => 3,
                'a' => "{$ratio_CO2_per_NaHCO3} g",
                'e_type' => 3,
                'e' => "<p>まず、生じた気体の質量(④)を表に書き加える。質量保存の法則から、① + ② = ③ + ④ になる。</p>
                        {$exp_table}
                        <p>ビーカー A、B では、②：④ の比が一定（2：1）なので、② がすべて反応していることがわかる。</p>
                        <p>よって、炭酸水素ナトリウム 1 g につき、{$ratio_CO2_per_NaHCO3} g の気体が生じている。</p>",
            ],
            [
                'q_type' => 3,
                'q' => $q_common .
                        "<p class=\"text-xl leading-[2]\">問．この実験と同じ濃度のうすい塩酸 {$mass_HCl} g に炭酸水素</p>
                        <p class=\"text-xl leading-[2]\">ナトリウムを加えると、最大で何 g の気体が生じるか。</p>",
                'a_type' => 3,
                'a' => number_format($max_NaHCO3 * $ratio_CO2_per_NaHCO3, 1) . " g",
                'e_type' => 3,
                'e' => "<p>まず、生じた気体の質量(④)を表に書き加える。質量保存の法則から、① + ② = ③ + ④ になる。</p>
                        {$exp_table}
                        <p>ビーカー C、D を比べると、加えた ② の量が違うのに、生じた気体の質量は同じである。</p>
                        <p>よって、炭酸水素ナトリウムをさらに加えても、気体はこれ以上生じないと考えられる。</p>",
            ],
            [
                'q_type' => 3,
                'q' => $q_common .
                        "<p class=\"text-xl leading-[2]\">問．この実験と同じ濃度のうすい塩酸 500 g に {$a}.0 g の</p>
                        <p class=\"text-xl leading-[2]\">炭酸水素ナトリウムを加えると、何 g の気体が生じるか。</p>",
                'a_type' => 3,
                'a' =>  number_format($a/2, 1) . " g",
                'e_type' => 3,
                'e' => "<p>まず、生じた気体の質量(④)を表に書き加える。質量保存の法則から、① + ② = ③ + ④ になる。</p>
                        {$exp_table}
                        <p>ビーカー A、B では、②：④ の比が一定（2：1）なので、② がすべて反応していることがわかる。</p>
                        <p>一方、ビーカー C、D を比べると、加えた ② の量が違うのに、生じた気体の質量は同じである。</p>
                        <p>つまり、C、D ではうすい塩酸が不足して炭酸水素ナトリウムの一部しか反応していない。</p>
                        <p>ただし、ビーカー B ではうすい塩酸 {$mass_HCl} g に ② 2.0 g がすべて反応しているのだから、</p>
                        <p>その 5 倍以上の量のうすい塩酸に対しては、② も 5 倍（10.0 g）以上は完全に反応するはずである。</p>
                        <p>よって、② {$a}.0 g はすべて反応する。②：④ の比（2：1）より、{$a}.0 ÷ 2 = " . number_format($a/2, 1) . " g の気体が生じる。</p>",
            ],
            [
                'q_type' => 3,
                'q' => $q_common .
                        "<p class=\"text-xl leading-[2]\">問．この実験と同じ濃度のうすい塩酸 500 g に {$a}.0 g の</p>
                        <p class=\"text-xl leading-[2]\">炭酸水素ナトリウムを加えると、反応後の溶液の質量は何 g になるか。</p>",
                'a_type' => 3,
                'a' =>  500 + $a - $a/2 . " g",
                'e_type' => 3,
                'e' => "<p>まず、生じた気体の質量(④)を表に書き加える。質量保存の法則から、① + ② = ③ + ④ になる。</p>
                        {$exp_table}
                        <p>ビーカー A、B では、②：④ の比が一定（2：1）なので、② がすべて反応していることがわかる。</p>
                        <p>一方、ビーカー C、D を比べると、加えた ② の量が違うのに、生じた気体の質量は同じである。</p>
                        <p>つまり、C、D ではうすい塩酸が不足して炭酸水素ナトリウムの一部しか反応していない。</p>
                        <p>ただし、ビーカー B ではうすい塩酸 {$mass_HCl} g に ② 2.0 g がすべて反応しているのだから、</p>
                        <p>その 5 倍以上の量のうすい塩酸に対しては、② も 5 倍（10.0 g）以上は完全に反応するはずである。</p>
                        <p>よって、② {$a}.0 g はすべて反応する。②：④ の比（2：1）より、{$a}.0 ÷ 2 = " . number_format($a/2, 1) . " g の気体が生じる。</p>
                        <p>質量保存の法則より、① + ② = ③ + ④ なので、500 + {$a}.0 = ③ + " . number_format($a/2, 1) . "。よって、③ = " . 500 + $a - $a/2 . " g</p>",
            ],
            [
                'q_type' => 3,
                'q' => $q_common .
                        "<p class=\"text-xl leading-[2]\">問．この実験で気体の発生が止まるのは、</p>
                        <p class=\"text-xl leading-[2]\">炭酸水素ナトリウムを何 g 加えたときか。</p>",
                'a_type' => 3,
                'a' =>  "{$max_NaHCO3} g",
                'e_type' => 3,
                'e' => "<p>まず、生じた気体の質量(④)を表に書き加える。質量保存の法則から、① + ② = ③ + ④ になる。</p>
                        {$exp_table}
                        <p>ビーカー A、B では、②：④ の比が一定（2：1）なので、② がすべて反応していることがわかる。</p>
                        <p>一方、ビーカー C、D を比べると、加えた ② の量が違うのに、生じた気体の質量は同じである。</p>
                        <p>よって、炭酸水素ナトリウムをさらに加えても、気体はこれ以上生じないと考えられる。</p>
                        <p>これより、うすい塩酸 {$mass_HCl} g から生じる気体は、最大で " . $max_NaHCO3 * $ratio_CO2_per_NaHCO3 . " g である。</p>
                        <p>②：④ = 2：1 より、②：" . $max_NaHCO3 * $ratio_CO2_per_NaHCO3 . " = 2：1。これを解くと、② = {$max_NaHCO3} g。</p>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "気体が生じる化学反応";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 動物の仕組みと働き
    public function animal_function() {
        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => '麦芽糖の定義を答えなさい。',
                'a_type' => 1,
                'a' => 'ブドウ糖が 2 つ繋がってできた物質。',
                'e_type' => 3,
                'e' => "<p>ブドウ糖の化学式は\(\mathrm{C_6 H_{12} O_6}\)、麦芽糖の化学式は\(\mathrm{C_{12} H_{22} O_{11}}\).</p>"
            ],
            [
                'q_type' => 3,
                'q' => '体内で食物を分解し、吸収されやすくするタンパク質の総称を答えなさい。',
                'a_type' => 1,
                'a' => '消化酵素',
                'e_type' => 3,
                'e' => "<p>デンプンをブドウ糖に分解するアミラーゼ、タンパク質をアミノ酸に分解するペプシンなどがある。</p>"
            ],
            [
                'q_type' => 3,
                'q' => '米やイモに含まれ、エネルギー源になる栄養素は何か。',
                'a_type' => 1,
                'a' => '炭水化物',
                'e_type' => 3,
                'e' => "<p></p>"
            ],
            [
                'q_type' => 3,
                'q' => '肉、魚、豆などに含まれ、筋肉などをつくる栄養素は何か。',
                'a_type' => 1,
                'a' => 'タンパク質',
                'e_type' => 3,
                'e' => "<p></p>"
            ],
            [
                'q_type' => 3,
                'q' => 'ブドウ糖より長時間貯えられるエネルギー源になる栄養素は何か。',
                'a_type' => 1,
                'a' => '脂肪',
                'e_type' => 3,
                'e' => "<p>ブドウ糖が不足すると、脂肪が分解されてエネルギーとして消費される。</p>"
            ],
            [
                'q_type' => 3,
                'q' => '唾液に含まれ、炭水化物を分解する消化酵素は何か。',
                'a_type' => 1,
                'a' => 'アミラーゼ',
                'e_type' => 3,
                'e' => "<p></p>"
            ],
            [
                'q_type' => 3,
                'q' => '胃液に含まれ、タンパク質を分解する消化酵素は何か。',
                'a_type' => 1,
                'a' => 'ペプシン',
                'e_type' => 3,
                'e' => "<p></p>"
            ],
            [
                'q_type' => 3,
                'q' => 'デンプン、タンパク質、脂肪のすべての分解に関わる臓器は何か。',
                'a_type' => 1,
                'a' => 'すい臓',
                'e_type' => 3,
                'e' => "<p>1 つの酵素がすべてを分解するのではなく、数種類の酵素がすい液に含まれる。</p>"
            ],
            [
                'q_type' => 3,
                'q' => 'デンプンは最終的に何に分解されて小腸から吸収されるか。',
                'a_type' => 1,
                'a' => 'ブドウ糖',
                'e_type' => 3,
                'e' => "<p>ブドウ糖に分解される前に、麦芽糖が生じる。</p>"
            ],
            [
                'q_type' => 3,
                'q' => 'タンパク質は最終的に何に分解されて小腸から吸収されるか。',
                'a_type' => 1,
                'a' => 'アミノ酸',
                'e_type' => 3,
                'e' => ""
            ],
            [
                'q_type' => 3,
                'q' => '脂肪は最終的に何に分解されて小腸から吸収されるか。',
                'a_type' => 1,
                'a' => 'モノグリセリド、脂肪酸',
                'e_type' => 3,
                'e' => ""
            ],
            [
                'q_type' => 3,
                'q' => '小腸で効率よく養分が吸収できるのはなぜか。',
                'a_type' => 1,
                'a' => 'ひだや柔毛があり、養分を吸収する面の表面積が大きいから。',
                'e_type' => 3,
                'e' => "タオルなどの吸水性が求められる製品も、表面積を増やす仕組みが取り入れられている。"
            ],
            [
                'q_type' => 3,
                'q' => '小腸で吸収されてから、毛細血管で運ばれる養分は何か。',
                'a_type' => 1,
                'a' => 'ブドウ糖、アミノ酸',
                'e_type' => 3,
                'e' => "毛細血管に入ったあと、肝臓を通ってから全身に運ばれる。"
            ],
            [
                'q_type' => 3,
                'q' => '小腸で吸収されてから、リンパ管で運ばれる養分は何か。',
                'a_type' => 1,
                'a' => '脂肪（モノグリセリド、脂肪酸）',
                'e_type' => 3,
                'e' => "モノグリセリドや脂肪酸がリンパ管に入るとき、脂肪に合成されてから運ばれる。"
            ],
            [
                'q_type' => 3,
                'q' => 'リンパ管は最終的にどこにつながるか。',
                'a_type' => 1,
                'a' => '心臓近くの静脈',
                'e_type' => 3,
                'e' => "合流してからは、脂肪も血管を通って全身の細胞に運ばれる。"
            ],
            [
                'q_type' => 3,
                'q' => '動脈の定義を述べなさい。',
                'a_type' => 1,
                'a' => '心臓から送り出される血液が流れる血管。',
                'e_type' => 3,
                'e' => "<p>心臓から肺に向かうのが肺動脈、全身に向かうのが大動脈である。</p>
                        <p>逆に、心臓に戻る血液が流れる血管は「静脈」である。</p>"
            ],
            [
                'q_type' => 3,
                'q' => '肺動脈を流れる血液に含まれる酸素は多いか、少ないか。',
                'a_type' => 1,
                'a' => '少ない',
                'e_type' => 3,
                'e' => "<p>酸素が最も多いのは、肺に取り込まれたときである。</p>
                        <p>これは肺静脈を通って心臓に向かい、体循環を経て心臓に戻る。</p>
                        <p>そのあと肺に向かうのが肺動脈なので、酸素の量は最も少なくなっている。</p>
                        <p>ややこしいことに、酸素の少ない血液は静脈血と呼ばれるため、</p>
                        <p>肺動脈を流れる血液は静脈血に分類される。</p>"
            ],
            [
                'q_type' => 3,
                'q' => '組織液とは何かを簡単に述べなさい。',
                'a_type' => 1,
                'a' => '血しょうが血管の外側に染み出たもの。',
                'e_type' => 3,
                'e' => "<p>赤血球は血管の外に出られないため、酸素や養分は最終的に組織液を介して細胞に届く。</p>"
            ],
        ];
        $idx = rand(0, count($questions)-1);
        $question = $questions[$idx];
        $unitname = "動物のつくりと働き";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 湿度・水蒸気量・露点
    public function humidity(Request $request) {
        $terms = [
            ['term' => '露点', 'mean' => '水蒸気が結露し始める気温。',
                'exp' => '<p>露点まで気温が低下すると、水蒸気が水滴になって現れる。これは、気温の低下と</p>
                            <p>ともに飽和水蒸気量も少なくなり、飽和状態（湿度100%）に達したためである。</p>'],
            ['term' => '水蒸気量', 'mean' => '空気 1 m\(^3\) あたりに含まれる水蒸気の質量。', 'exp' => '単位は g/m\(^3\) を用いる。'],
            ['term' => '飽和水蒸気量', 'mean' => '湿度100%のときの水蒸気量。',
                'exp' => '<p>飽和水蒸気量は気温によって異なり、気温が高いほど飽和水蒸気量は多くなる。</p>
                        <p>つまり、高気温ではなかなか飽和状態にならないので、多くの水蒸気を含むことができる。</p>
                        <p>反対に、低気温では飽和状態になりやすく、飽和するとそれ以上水蒸気を含められずに結露する。</p>'],
            ['term' => '湿度', 'mean' => '飽和水蒸気量に対する水蒸気量の割合を百分率で表したもの。', 
                'exp' => '$$ 湿度[\%] = \\frac{水蒸気量[\mathrm{g/m}^3]}{\,飽和水蒸気量[\mathrm{g/m}^3]\,} \\times 100 $$
                            <p>(※)飽和水蒸気量は気温によって異なる。</p>'],
        ];
        $idx = rand(0,count($terms)-1);
        $term = $terms[$idx];

        //表からの読み取り計算用
        $T_diff = rand(2, 4);   // 表中の気温の間隔

        $T0 = rand(2, 10);  // 基準の気温
        for ($i = 1; $i <= 6; $i++) {
            $T[$i] = $T0 + $T_diff * $i;    // 気温は一定間隔にする。
            $M[$i] = number_format(round($T[$i]**2 / 40 + 6, 0) + 0.5 * rand(0, 1), 1); // それっぽい値にするためで、あまり深い意味はない計算。
        }

        //湿度
        $Hl = 4 * rand(12, 24); // 48～96%
        $Hh = 4 * rand(2, 10); // 8～40%

        $T_idx1 = rand(1, 3);    // 表のT1~T5のうち、どれを使うかを決める。
        $T_idx2 = rand(4, 6);    // 表のT1~T5のうち、どれを使うかを決める。
        $Tl = $T[$T_idx1];
        $Th = $T[$T_idx2];
        $Ml = $M[$T_idx1];
        $Mh = $M[$T_idx2];

        //実際の水蒸気量[g/m^3]
        $ml = $Ml * $Hl / 100;
        $mh = $Mh * $Hh / 100;

        $v = 5 * rand(1, 10);   // 空間の体積

        $q_table = "<table class=\"border-collapse border border-gray-400 mx-auto my-4 table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 px-5 w-60\">気温[℃]</td>";
                            for ($i = 1; $i <= 6; $i++) {
                                $q_table .= "<td class=\"border border-gray-400 px-5 w-20\">{$T[$i]}</td>";
                            }
                        $q_table .= "</tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 px-5 w-60\">飽和水蒸気量[g/m\(^3\)]</td>";
                            for ($i = 1; $i <= 6; $i++) {
                                $q_table .= "<td class=\"border border-gray-400 px-5 w-20\">{$M[$i]}</td>";
                            }
                        $q_table .= "</tr>
                    </table>
                    ";

        $calc_qas = [
            [
                'q' => "気温が {$Th}℃ で水蒸気量が {$mh} g/m\(^3\) のとき、湿度は何％か。",
                'a' => "{$Hh}％",
                'e' => "<p>湿度は次のように定義される。</p>
                        $$ 湿度[\%] = \\frac{水蒸気量[\mathrm{g/m}^3]}{\,飽和水蒸気量[\mathrm{g/m}^3]\,} \\times 100.$$
                        <p>表より、気温が {$Th}℃ のときの飽和水蒸気量は {$Mh} g/m\(^3\) であるから、式に代入して、</p>
                        $$ 湿度[\%] = \\frac{\,{$mh}\,}{\,{$Mh}\,} \\times 100 = {$Hh}[\%]. $$
                        ",
            ],
            [
                'q' => "気温が {$Th}℃ では、湿度が{$Hh}％だった。このときの水蒸気量を求めなさい。",
                'a' => "{$mh} g/m\(^3\)",
                'e' => "
                    <div class=\"leading-[2]\">
                        <p>湿度は次のように定義される。</p>
                        $$ \\frac{水蒸気量[\mathrm{g/m}^3]}{\,飽和水蒸気量[\mathrm{g/m}^3]\,} \\times 100 = 湿度[\%].$$
                        <p>表より、気温が {$Th}℃ のときの飽和水蒸気量は {$Mh} g/m\(^3\) であるから、</p>
                        <p>
                            水蒸気量を \(x\) g/m\(^3\) とすると、
                            \(\displaystyle \\frac{\,x\,}{\,{$Mh}\,} \\times 100 = {$Hh}\)
                        </p>
                        $$ \\therefore x = \\frac{\,{$Hh} \\times {$Mh}\,}{100} = {$mh} $$
                    </div>
                        ",
            ],
            [
                'q' => "気温が {$Th}℃ で湿度が {$Hh}％のとき、{$v} m\(^3\) の空気には何 g の水蒸気が含まれるか。",
                'a' => $v * $mh . " g",
                'e' => "
                    <div class=\"leading-[2]\">
                        <p>まず、気温が {$Th}℃ で湿度が {$Hh}％のときでの水蒸気量を求める。水蒸気量は次の関係を満たす。</p>
                        $$ \\frac{水蒸気量[\mathrm{g/m}^3]}{\,飽和水蒸気量[\mathrm{g/m}^3]\,} \\times 100 = 湿度[\%].$$
                        <p>表より、気温が {$Th}℃ のときの飽和水蒸気量は {$Mh} g/m\(^3\) であるから、</p>
                        <p>水蒸気量を \(x\) g/m\(^3\) とすると、\(\displaystyle \\frac{\,x\,}{\,{$Mh}\,} \\times 100 = {$Hh}\)</p>
                        $$ \\therefore x = \\frac{\,{$Hh} \\times {$Mh}\,}{100} = {$mh} $$
                        <p>水蒸気量は 1 m\(^3\) あたりに含まれる水蒸気の質量[g]であるから、</p>
                        <p>{$v} m\(^3\) あたりの水蒸気量は、{$mh}[g/m\(^3\)] × {$v}[m\(^3\)] = " . $v * $mh . " g.</p>
                    </div>",
            ],
            [
                'q' => "露点が {$Tl}℃のとき、同じ空気の気温 {$Th}℃ での湿度は何％か。整数値で答えよ。",
                'a' => round($Ml * 100 / $Mh, 0) . "％",
                'e' => "
                    <div class=\"leading-[2]\">
                        <p>露点とは、水蒸気が水滴になり始める気温であるが、これは空気が飽和状態に達したと考えてよい。</p>
                        <p>つまり、露点とは湿度が 100% になる気温であり、このとき水蒸気量 = 飽和水蒸気量である。</p>
                        <p>表より、 {$Tl}℃での飽和水蒸気量は {$Ml} g/m\(^3\) なので、<span class=\"underline\">この空気の水蒸気量も {$Ml} g/m\(^3\)</span> である。</p>
                        <p>さて、次に気温 {$Th}℃について考える。湿度は次のように定義される。</p>
                        $$ 湿度[\%] = \\frac{水蒸気量[\mathrm{g/m}^3]}{\,飽和水蒸気量[\mathrm{g/m}^3]\,} \\times 100.$$
                        <p>表より、気温が {$Th}℃ のときの飽和水蒸気量は {$Mh} g/m\(^3\) であるから、式に代入して、</p>
                        $$ 湿度[\%] = \\frac{\,{$Ml}\,}{\,{$Mh}\,} \\times 100 \\fallingdotseq " . round($Ml * 100 / $Mh, 0) . "[\%]. $$
                    </div>",
            ],
            [
                'q' => "気温 {$Th}℃ での湿度が約 " . round($Ml * 100 / $Mh, 0) . " ％ のとき、この空気の露点は約何℃か。",
                'a' => "約{$Tl}℃",
                'e' => "
                    <div class=\"leading-[2] mt-4\">
                        <p>露点とは、水蒸気が水滴になり始める気温であるが、これは空気が飽和状態に達したと考えてよい。</p>
                        <p>つまり、<span class=\"underline\">露点とは湿度が 100% になる気温であり、このとき水蒸気量 = 飽和水蒸気量</span>である。</p>
                        <p>そこで、まずは湿度から水蒸気量を求めて、その水蒸気量が飽和水蒸気量に近い気温を表から探せばよい。</p>
                        $$ 湿度[\%] = \\frac{水蒸気量[\mathrm{g/m}^3]}{\,飽和水蒸気量[\mathrm{g/m}^3]\,} \\times 100.$$
                        <p>この湿度の定義式で水蒸気量を \(x[\mathrm{g/m}^3]\) として、気温 {$Th}℃での湿度と飽和水蒸気量を代入すると、</p>
                        $$ " . round($Ml * 100 / $Mh, 0) . "[\%] \\fallingdotseq \\frac{x[\mathrm{g/m}^3]}{\,{$Mh}[\mathrm{g/m}^3]\,} \\times 100.$$
                        <p>
                            これを \(x\) について解くと、
                            \(\displaystyle x
                                \\fallingdotseq \\frac{\," . round($Ml * 100 / $Mh, 0) . " \\times {$Mh}\,}{\,100\,} 
                                = " . round($Ml * 100 / $Mh, 0) * $Mh / 100 . "\,\mathrm{g/m}^3.
                            \)
                        </p>
                        <p>表より、この水蒸気量は {$Tl}℃での飽和水蒸気量（{$Ml} g/m<sup>3</sup>）とほぼ等しい。つまり、{$Tl}℃で</p>
                        <p>湿度はほぼ 100％になる。このとき結露が生じ始めるので、約{$Tl}℃が露点であることを意味する。</p>
                        <p class=\"underline\">もし気温 {$Th}℃ での湿度がすでに 100％（飽和状態）に近ければ、露点は約 {$Th}℃である。気温 {$Th}℃ での</p>
                        <p class=\"underline\">湿度が " . round($Ml * 100 / $Mh, 0) . " ％よりも低ければ（乾燥していれば）、空気中の水蒸気量は少ないので露点は {$Tl}℃よりも低くなる。</p>
                    </div>",
            ],
        ];
        $idx = rand(0,count($calc_qas)-1);
        $calc_qa = $calc_qas[$idx];

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "「{$term['term']}」の意味を説明しなさい。",
                'a_type' => 3,
                'a' => "<p class=\"text-xl\">{$term['mean']}</p>",
                'e_type' => 3,
                'e' => "{$term['exp']}",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の意味をもつ用語を答えなさい。</p>
                        <p class=\"text-xl\">{$term['mean']}</p>",
                'a_type' => 3,
                'a' => "<p class=\"text-xl\">{$term['term']}</p>",
                'e_type' => 3,
                'e' => "{$term['exp']}",
            ],
            [
                'q_type' => 3,
                'q' => "<p>ある場所での気温と飽和水蒸気量が、次表の関係を満たすとする。</p>
                        {$q_table}
                        <p>問．{$calc_qa['q']}</p>",
                'a_type' => 3,
                'a' => "<p class=\"text-lg\">{$calc_qa['a']}</p>",
                'e_type' => 3,
                'e' => "{$calc_qa['e']}",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];

        // チェックボックスの値を取得。
        $term = $request->boolean('term');    // 用語の確認
        $calc = $request->boolean('calc');    // 計算問題
        if ($term == true && $calc == false) {
            $q_index = rand(0,1);
            $question = $questions[$q_index];
        } else if ($term == false && $calc == true) {
            $q_index = rand(2,count($questions)-1);
            $question = $questions[$q_index];
        } else {
            $q_index = rand(0,count($questions)-1);
            $question = $questions[$q_index];
        }
        $subject = "science";    // カスタムの選択ができることを blade に伝える。
        $unitname = "湿度・水蒸気量・露点";
        return view('workbook.unit_template', compact('unitname','question','subject'));
    }

    // 電気回路
    public function electric_circuit(Request $request) {
        $i1 = 0.2 * rand(1, 10);
        $r1 = 0.5 * rand(1, 10);
        if ( is_float($i1) && is_float($r1) ){
            $r1 = rand(1, 5);   // I,R がともに小数だと V が細かくなるため、R だけ整数にする。
        }
        $v1 = $r1 * $i1;
        $w1 = $v1 * $i1;

        $i2 = 0.1 * rand(1, 10);
        $r2 = 0.5 * rand(1, 10);
        if ( is_float($i2) && is_float($r2) ){
            $r2 = rand(1, 5);   // I,R がともに小数だと V が細かくなるため、R だけ整数にする。
        }
        $v2 = $r2 * $i2;

        $w3 = 100 * rand(1, 6); //熱量計算用の電力
        $t3 = rand(1, 5);   // 時間（分）
        $q3 = $w3 * ($t3 * 60);

        $V_series = $v1 + $v2;
        $R_series = $r1 + $r2;
        $I_series = $i1 + $i2;
        // 並列回路の合成抵抗用（整数のみ） 1/R = 1/r3 + 1/r4
        $r3 = rand(1,10);
        $r4 = rand(1,10);
        $R_para_numerator = $r3 + $r4;
        $R_para_denominator = $r3 * $r4;
        // 最大公約数を求める
        $gcd = $this->gcd($R_para_numerator, $R_para_denominator);
        // 約分
        $R_para_numerator /= $gcd;
        $R_para_denominator /= $gcd;
        $R_para_answer_decimal = round($R_para_denominator / $R_para_numerator, 2);
        // 四捨五入が必要な場合（割り切れないとき）は途中式を追加。
        $R_para_sign_eq = ($R_para_answer_decimal * $R_para_numerator ==  $R_para_denominator)
            ? "="
            : "\\fallingdotseq";     

        // 応用01
        $isInteger01 = abs(($v2/$i1 * 10) - round($v2/$i1 * 10)) < 1e-9;
        $app01_part_sign_eq = $isInteger01 ? "=" : "\\fallingdotseq";
        // 応用02
        $isInteger02 = abs(($v1/$i2 * 10) - round($v1/$i2 * 10)) < 1e-9;
        $app02_part_sign_eq = $isInteger02 ? "=" : "\\fallingdotseq";
        // 応用03(i1,v1,r1はそのまま使う)
        $ap3_i2 = 0.1 * rand(1, 10);
        $isIntI2 = abs(($v1/$ap3_i2 * 10) - round($v1/$ap3_i2 * 10)) < 1e-9;
        while (!$isIntI2) {
            $ap3_i2 = 0.1 * rand(1, 10);
            $isIntI2 = abs(($v1/$ap3_i2 * 10) - round($v1/$ap3_i2 * 10)) < 1e-9;
        }
        $ap3_i3 = $ap3_i2;
        $ap3_r2 = ($v1 / $ap3_i2) * 0.1 * rand(1, 9);
        $ap3_r3 = ($v1 / $ap3_i2) - $ap3_r2;
        $ap3_v2 = $ap3_r2 * $ap3_i2;
        $ap3_v3 = $ap3_r3 * $ap3_i3;

        $ap3_I = $i1 + $ap3_i2;
        $ap3_V = $v1;
        $isInteger03 = abs(($ap3_v3/$ap3_i2 * 10) - round($ap3_v3/$ap3_i2 * 10)) < 1e-9;
        $app03_part_sign_eq = $isInteger03 ? "=" : "\\fallingdotseq";
        // 応用04
        $ap4_rev_R_str = $this->fracnum_to_str(($ap3_r2 + $ap3_r3 + $r1)*100, ($r1 * ($ap3_r2 + $ap3_r3))*100, "", 1);
        $ap4_R_str = $this->fracnum_to_str(($r1 * ($ap3_r2 + $ap3_r3))*100, ($ap3_r2 + $ap3_r3 + $r1)*100, "", 1);
        /***** 問題によって図を作成 *****/
        // グラフ描画用
        $vb_width = 400;    //viewportの大きさ
        $vb_height = 300;
        $margin = 50;
        $plot_width = ($vb_width - 2 * $margin);
        $plot_height = ($vb_height - 2 * $margin);

        $plot_par_q = [
            'width' => $vb_width,
            'height' => $vb_height,
        ];

        // $plot_con_q .= "<rect x=\"0\" y=\"0\" width=\"{$xunit}\" height=\"" . $height / 3 . "\" fill=\"blue\" fill-opacity=\"0.2\"/>
        //                 <text x=\"" . $xunit . "\" y=\"" . $height * (1/6) . "\" font-weight=\"bold\" font-size=\"16\" >
        //                     秒
        //                 </text>";
        // 座標軸先端の矢印を定義

        // 回路図共通部品の定義
        $plot_con_q_common = "
            <defs>
                <!-- 電流の矢印 -->
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"9\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <!-- 抵抗のパーツ w:60,h:30-->
                <g id=\"resistor\"
                fill=\"white\"
                stroke=\"black\"
                stroke-width=\"2\">
                    <rect x=\"0\" y=\"5\" width=\"60\" height=\"20\"/>
                </g>
                <!-- 電源のパーツ w:10,h:30-->
                <g id=\"power\" fill=\"white\">
                    <rect x=\"0\" y=\"0\" width=\"10\" height=\"30\" fill=\"white\" />
                    <line x1=\"0\" y1=\"5\" x2=\"0\" y2=\"25\" stroke=\"black\" stroke-width=\"2\"/>
                    <line x1=\"10\" y1=\"0\" x2=\"10\" y2=\"30\" stroke=\"black\" stroke-width=\"2\"/>
                </g>
            </defs>
            <!-- 電流（全体）の矢印 -->
            <line x1=\"" . $vb_width * (3/5) . "\" y1=\"" . $margin - 10 . "\" x2 =\"" . $vb_width * (4/5) . "\" y2=\"" . $margin - 10 . "\" stroke=\"black\" stroke-width=\"2\" marker-end=\"url(#arrow)\"/>
            <text x=\"" . $vb_width * (7/10) - 5 . "\" y=\"" . $margin - 20 . "\" font-weight=\"bold\" font-size=\"20\" >
                I
            </text>
            ";

        // 単純な回路
        $plot_con_q_01 = "
            <!-- 回路図 -->
            <rect x=\"{$margin}\" y=\"{$margin}\" width=\"{$plot_width}\" height=\"{$plot_height}\" stroke=\"black\" stroke-width=\"2\" fill=\"none\"/>
            <use href=\"#power\" x=\"" . ($vb_width / 2) - 5 . "\" y=\"" . $margin - 15 . "\"/>
            <text x=\"" . ($vb_width / 2) - 5 . "\" y=\"" . $margin / 2 . "\" font-weight=\"bold\" font-size=\"20\" >
                V
            </text>
            <use href=\"#resistor\" x=\"" . ($vb_width / 2) - 30 . "\" y=\"" . $vb_height - $margin - 15 . "\"/>
            <text x=\"" . ($vb_width / 2) - 5 . "\" y=\"" . $vb_height - $margin - 20 . "\" font-weight=\"bold\" font-size=\"20\" >
                R
            </text>
        ";

        // 直列回路
        $plot_con_q_02 = "
            <!-- 回路図 -->
            <rect x=\"{$margin}\" y=\"{$margin}\" width=\"{$plot_width}\" height=\"{$plot_height}\" stroke=\"black\" stroke-width=\"2\" fill=\"none\"/>
            <!-- 電源 -->
            <use href=\"#power\" x=\"" . ($vb_width / 2) - 5 . "\" y=\"" . $margin - 15 . "\"/>
            <text x=\"" . ($vb_width / 2) - 5 . "\" y=\"" . $margin / 2 . "\" font-weight=\"bold\" font-size=\"20\" >
                V
            </text>
            <!-- 抵抗１ -->
            <use href=\"#resistor\" x=\"" . $vb_width * (1/3) - 30 . "\" y=\"" . $vb_height - $margin - 15 . "\"/>
            <text x=\"" . $vb_width * (1/3) - 10 . "\" y=\"" . $vb_height - $margin - 20 . "\" font-weight=\"bold\" font-size=\"20\" >
                R<tspan baseline-shift=\"sub\" font-size=\"70%\" dy=\"-8\">1</tspan>
            </text>
            <!-- 抵抗２ -->
            <use href=\"#resistor\" x=\"" . $vb_width * (2/3) - 30 . "\" y=\"" . $vb_height - $margin - 15 . "\"/>
            <text x=\"" . $vb_width * (2/3) - 10 . "\" y=\"" . $vb_height - $margin - 20 . "\" font-weight=\"bold\" font-size=\"20\" >
                R<tspan baseline-shift=\"sub\" font-size=\"70%\" dy=\"-8\">2</tspan>
            </text>
        ";

        // 並列回路
        $plot_con_q_03 = "
            <!-- 回路図 -->
            <rect x=\"{$margin}\" y=\"{$margin}\" width=\"{$plot_width}\" height=\"{$plot_height}\" stroke=\"black\" stroke-width=\"2\" fill=\"none\"/>
            <line x1=\"{$margin}\" y1=\"" . $vb_height / 2 . "\" x2 =\"" . $vb_width - $margin . "\" y2=\"" . $vb_height / 2 . "\" stroke=\"black\" stroke-width=\"2\"/>
            <!-- 電源 -->
            <use href=\"#power\" x=\"" . ($vb_width / 2) - 5 . "\" y=\"" . $margin - 15 . "\"/>
            <text x=\"" . ($vb_width / 2) - 5 . "\" y=\"" . $margin / 2 . "\" font-weight=\"bold\" font-size=\"20\" >
                V
            </text>
            <!-- 抵抗１ -->
            <use href=\"#resistor\" x=\"" . $vb_width / 2 - 30 . "\" y=\"" . $vb_height / 2 - 15 . "\"/>
            <text x=\"" . $vb_width / 2 - 10 . "\" y=\"" . $vb_height / 2 - 20 . "\" font-weight=\"bold\" font-size=\"20\" >
                R<tspan baseline-shift=\"sub\" font-size=\"70%\" dy=\"-8\">1</tspan>
            </text>
            <!-- 抵抗２ -->
            <use href=\"#resistor\" x=\"" . $vb_width / 2 - 30 . "\" y=\"" . $vb_height - $margin - 15 . "\"/>
            <text x=\"" . $vb_width / 2 - 10 . "\" y=\"" . $vb_height - $margin - 20 . "\" font-weight=\"bold\" font-size=\"20\" >
                R<tspan baseline-shift=\"sub\" font-size=\"70%\" dy=\"-8\">2</tspan>
            </text>
        ";

        // 直列＆並列回路
        $plot_con_q_04 = "
            <!-- 回路図 -->
            <rect x=\"{$margin}\" y=\"{$margin}\" width=\"{$plot_width}\" height=\"{$plot_height}\" stroke=\"black\" stroke-width=\"2\" fill=\"none\"/>
            <line x1=\"{$margin}\" y1=\"" . $vb_height / 2 . "\" x2 =\"" . $vb_width - $margin . "\" y2=\"" . $vb_height / 2 . "\" stroke=\"black\" stroke-width=\"2\"/>
            <!-- 電源 -->
            <use href=\"#power\" x=\"" . ($vb_width / 2) - 5 . "\" y=\"" . $margin - 15 . "\"/>
            <text x=\"" . ($vb_width / 2) - 5 . "\" y=\"" . $margin / 2 . "\" font-weight=\"bold\" font-size=\"20\" >
                V
            </text>
            <!-- 抵抗１ -->
            <use href=\"#resistor\" x=\"" . $vb_width / 2 - 30 . "\" y=\"" . $vb_height / 2 - 15 . "\"/>
            <text x=\"" . $vb_width / 2 - 10 . "\" y=\"" . $vb_height / 2 - 20 . "\" font-weight=\"bold\" font-size=\"20\" >
                R<tspan baseline-shift=\"sub\" font-size=\"70%\" dy=\"-8\">1</tspan>
            </text>
            <!-- 抵抗２ -->
            <use href=\"#resistor\" x=\"" . $vb_width * (1/3) - 30 . "\" y=\"" . $vb_height - $margin - 15 . "\"/>
            <text x=\"" . $vb_width * (1/3) - 10 . "\" y=\"" . $vb_height - $margin - 20 . "\" font-weight=\"bold\" font-size=\"20\" >
                R<tspan baseline-shift=\"sub\" font-size=\"70%\" dy=\"-8\">2</tspan>
            </text>
            <!-- 抵抗３ -->
            <use href=\"#resistor\" x=\"" . $vb_width * (2/3) - 30 . "\" y=\"" . $vb_height - $margin - 15 . "\"/>
            <text x=\"" . $vb_width * (2/3) - 10 . "\" y=\"" . $vb_height - $margin - 20 . "\" font-weight=\"bold\" font-size=\"20\" >
                R<tspan baseline-shift=\"sub\" font-size=\"70%\" dy=\"-8\">3</tspan>
            </text>
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 7,
                'q' => "<p>下図の回路で \(V = {$v1}\,\mathrm{V}\) 、\(I = {$i1}\,\mathrm{A}\) のとき、抵抗 \(R\) は何 \(\Omega\) か。</p>",
                'a_type' => 2,
                'a' => "{$r1}\,\mathrm{\Omega}",
                'e_type' => 3,
                'e' => "<p>オームの法則より、\(V=RI\)。よって、\(\displaystyle R = \\frac{V}{\,I\,} = \\frac{\,{$v1}\,}{\,{$i1}\,} = {$r1}\,\Omega\)。",
                'p' => $plot_con_q_common . $plot_con_q_01,
            ],
            [
                'q_type' => 7,
                'q' => "<p>下図の回路で \(V = {$v1}\,\mathrm{V}\) 、\(R = {$r1}\,\mathrm{\Omega}\) のとき、電流 \(I\) は何 \(\mathrm{A}\) か。</p>",
                'a_type' => 2,
                'a' => "{$i1}\,\mathrm{A}",
                'e_type' => 3,
                'e' => "<p>オームの法則より、\(V=RI\)。よって、\(\displaystyle I = \\frac{V}{\,R\,} = \\frac{\,{$v1}\,}{\,{$r1}\,} = {$i1}\,\mathrm{A}\)。",
                'p' => $plot_con_q_common . $plot_con_q_01,
            ],
            [
                'q_type' => 7,
                'q' => "<p>下図の回路で \(I = {$i1}\,\mathrm{A}\) 、\(R = {$r1}\,\mathrm{\Omega}\) のとき、電圧 \(V\) は何 \(\mathrm{V}\) か。</p>",
                'a_type' => 2,
                'a' => "{$v1}\,\mathrm{V}",
                'e_type' => 3,
                'e' => "<p>オームの法則より、\(V=RI\)。よって、\(V = {$r1} \\times {$i1} = {$v1}\,\mathrm{V}\)。",
                'p' => $plot_con_q_common . $plot_con_q_01,
            ],
            [
                'q_type' => 7,
                'q' => "<p>下図の回路で \(R_1 = {$r1}\,\mathrm{\Omega}\) 、\(R_2 = {$r2}\,\mathrm{\Omega}\) のとき、合成抵抗は何 \(\Omega\) か。</p>",
                'a_type' => 2,
                'a' => "{$R_series}\,\mathrm{\Omega}",
                'e_type' => 3,
                'e' => "<p>直列回路の合成抵抗 \(R\) は、各素子の抵抗の和になるので、\(R = {$r1}+{$r2}={$R_series}\,\mathrm{\Omega}\)。",
                'p' => $plot_con_q_common . $plot_con_q_02,
            ],
            [
                'q_type' => 7,
                'q' => "<p>下図の回路で \(R_1\) に \({$v1}\,\mathrm{V}\) 、\(R_2\) に \({$v2}\,\mathrm{V}\) の電圧がかかっている。電源の電圧は何 \(\mathrm{V}\) か。</p>",
                'a_type' => 2,
                'a' => "{$V_series}\,\mathrm{V}",
                'e_type' => 3,
                'e' => "<p>直列回路では、各素子にかかる電圧の和が全体の電圧に等しいので、\(V = {$v1}+{$v2}={$V_series}\,\mathrm{V}\)。",
                'p' => $plot_con_q_common . $plot_con_q_02,
            ],
            [
                'q_type' => 7,
                'q' => "<p>下図の回路で \(R_1\) に \({$i1}\,\mathrm{A}\) 、\(R_2\) に \({$i2}\,\mathrm{A}\) の電流が流れている。電源の電流 \(I\) は何 \(\mathrm{A}\) か。</p>",
                'a_type' => 2,
                'a' => "{$I_series}\,\mathrm{A}",
                'e_type' => 3,
                'e' => "<p>直列回路では、各素子に流れる電流の和が全体の電流に等しいので、\(I = {$i1}+{$i2}={$I_series}\,\mathrm{A}\)。",
                'p' => $plot_con_q_common . $plot_con_q_03,
            ],
            [
                'q_type' => 7,
                'q' => "<p>下図の回路で \(R_1 = {$r3}\,\mathrm{\Omega}\)、\(R_2 = {$r4}\,\mathrm{\Omega}\) のとき、合成抵抗は何 \(\Omega\) か。</p>
                        <p>小数になる場合は、小数点以下第３位を四捨五入して答えなさい。</p>",
                'a_type' => 2,
                'a' => "{$R_para_answer_decimal}\,\Omega",
                'e_type' => 3,
                'e' => "<p>並列回路の合成抵抗 \(R\) の逆数は、各素子の抵抗の逆数の和になるので、</p>
                        $$ \\frac{1}{\,R\,} = \\frac{1}{\,{$r3}\,} + \\frac{1}{\,{$r4}\,} = \\frac{ \,{$R_para_numerator}\, }{ \,{$R_para_denominator}\, } $$
                        $$ \\therefore R = \\frac{{$R_para_denominator}}{\,{$R_para_numerator}\,} {$R_para_sign_eq} {$R_para_answer_decimal}\,\Omega $$
                        ",
                'p' => $plot_con_q_common . $plot_con_q_03,
            ],
            [
                'q_type' => 3,
                'q' => "<p>電熱線に \({$v1}\,\mathrm{V}\) の電圧をかけると、\({$i1}\,\mathrm{A}\) の電流が流れた。</p>
                        <p>この電熱線に生じる電力は何 \(\mathrm{W}\) か。</p>",
                'a_type' => 2,
                'a' => "{$w1}\,\mathrm{W}",
                'e_type' => 3,
                'e' => "<p>電力を \(W[\mathrm{W}]\) とすると、\(W = VI\) が成り立つ。よって、\(W = {$v1} \\times {$i1} = {$w1}\,[\mathrm{W}]\)。",
                'p' => "",
            ],
            [
                'q_type' => 3,
                'q' => "<p>\({$w3}\,\mathrm{W}\) の電化製品を \({$t3}\) 分間使った時、生じる熱量は何 \(\mathrm{J}\) か。</p>",
                'a_type' => 2,
                'a' => "{$q3}\,\mathrm{J}",
                'e_type' => 3,
                'e' => "<p>熱量を \(Q[\mathrm{J}]\) とすると、\(Q = Wt\) が成り立つ（\(t\) は秒数）。</p>
                        <p>よって、\(Q = {$w3} \\times ({$t3} \\times 60) = {$q3} \,\mathrm{J}\)。</p>",
                'p' => "",
            ],
            [
                'q_type' => 7,
                'q' => "<p>下図の回路で、抵抗 \(R_1\) は \({$r1}\,\Omega\) で \({$i1}\,\mathrm{A}\) の電流が流れている。</p>
                        <p>電源 \(V\) にかかる電圧が \({$V_series}\,\mathrm{V}\) のとき、抵抗 \(R_2\) は何 \(\Omega\) か。</p>
                        <p>小数になる場合は、小数点以下第２位を四捨五入して答えなさい。</p>",
                'a_type' => 2,
                'a' => round($v2 / $i1, 1) . "\,\mathrm{\Omega}",
                'e_type' => 3,
                'e' => "<p>抵抗 \(R_1,\,R_2\) のそれぞれにかかる電圧を \(V_1,\,V_2\)、それぞれに流れる電流を \(I_1,\,I_2\) とする。
                        <p>オームの法則は各抵抗に対して成り立つので、\(V_1 = R_1 I_1 = {$r1} \\times {$i1} = {$v1}\,\mathrm{V}\)。</p>
                        <p>直列回路では \(V = V_1 + V_2\) が成り立つので、\(V_2 = V - V_1 = {$V_series} - {$v1} = {$v2}\,\mathrm{V}\)。</p>
                        <p>また、直列回路では各抵抗を流れる電流は等しいので、\(I_2 = I_1 = {$i1}\,\mathrm{A}\)。</p>
                        <p>抵抗 \(R_2\) に対してオームの法則 \(V_2 = R_2 I_2\) が成り立つので、</p>
                        $$ R_2 = \\frac{\,V_2\,}{\,I_2\,} = \\frac{\,{$v2}\,}{\,{$i1}\,} {$app01_part_sign_eq} " . round($v2 / $i1, 1) . "\,\Omega. $$
                        ",
                'p' => $plot_con_q_common . $plot_con_q_02,
            ],
            [
                'q_type' => 7,
                'q' => "<p>下図の回路で \(V = {$v1}\,\mathrm{V},\, I = {$I_series}\,\mathrm{A},\, R_1 = {$r1}\,\Omega\) のとき、抵抗 \(R_2\) は何 \(\Omega\) か。</p>
                        <p>小数になる場合は、小数点以下第２位を四捨五入して答えなさい。</p>",
                'a_type' => 2,
                'a' => round($v1 / $i2, 1) . "\,\mathrm{\Omega}",
                'e_type' => 3,
                'e' => "<p>抵抗 \(R_1,\,R_2\) のそれぞれにかかる電圧を \(V_1,\,V_2\)、それぞれに流れる電流を \(I_1,\,I_2\) とする。
                        <p>並列回路では各抵抗の電圧は全体の電圧に等しいので、\(V_1 = V_2 = {$v1}\,\mathrm{V}\)。</p>
                        <p>オームの法則は各抵抗に対して成り立つので、\(\displaystyle I_1 = \\frac{\,V_1\,}{\,R_1\,} = \\frac{\,{$v1}\,}{\,{$r1}\,} = {$i1}\,\mathrm{A}\)。</p>
                        <p>並列回路では \(I = I_1 + I_2\) が成り立つので、\(I_2 = I - I_1 = {$I_series} - {$i1} = {$i2}\,\mathrm{A}\)。</p>
                        <p>抵抗 \(R_2\) に対してオームの法則 \(V_2 = R_2 I_2\) が成り立つので、</p>
                        $$ R_2 = \\frac{\,V_2\,}{\,I_2\,} = \\frac{\,{$v1}\,}{\,{$i2}\,} {$app02_part_sign_eq} " . round($v1 / $i2, 1) . "\,\Omega. $$
                        ",
                'p' => $plot_con_q_common . $plot_con_q_03,
            ],
            [
                'q_type' => 7,
                'q' => "<p>下図の回路で \(V = {$ap3_V}\,\mathrm{V},\, I = {$ap3_I}\,\mathrm{A},\, R_1 = {$r1}\,\Omega,\, R_2 = {$ap3_r2}\,\Omega\) とする。</p>
                        <p>抵抗 \(R_3\) は何 \(\Omega\) か。小数になる場合は、小数点以下第２位を四捨五入して答えなさい。</p>",
                'a_type' => 2,
                'a' => round($ap3_v3/$ap3_i2, 1) . "\,\mathrm{\Omega}",
                'e_type' => 3,
                'e' => "<p>抵抗 \(R_1,\,R_2,\,R_3\) のそれぞれにかかる電圧を \(V_1,\,V_2,\,V_3\)、流れる電流を \(I_1,\,I_2,\,I_3\) とする。</p>
                        <p>並列回路では各抵抗の電圧は全体の電圧に等しいので、\(V_1 = V = {$ap3_V}\,\mathrm{V}\)。</p>
                        <p>オームの法則は各抵抗に対して成り立つので、\(\displaystyle I_1 = \\frac{\,V_1\,}{\,R_1\,}
                            = \\frac{\,{$ap3_V}\,}{\,{$r1}\,} = {$i1}\,\mathrm{A}\)。</p>
                        <p>次に、直列に繋がる \(R_2,\,R_3\) を流れる電流は等しいので、\(I_2 = I_3\)。一方、並列回路では</p>
                        <p>電流が分かれるので、\(I = I_1 + I_2\)。これより、\(I_2\,(=I_3) = I - I_1 = {$ap3_I} - {$i1} = {$ap3_i2}\,\mathrm{A}\)。</p>
                        <p>抵抗 \(R_2\) に対してオームの法則 \(V_2 = R_2 I_2\) が成り立つので、\(V_2 = {$ap3_r2} \\times {$ap3_i2} = {$ap3_v2}\,\mathrm{V}\)。</p>
                        <p>直列に繋がる \(R_2,\,R_3\) の電圧の和は全体の電圧に等しいので、\(V_2 + V_3 = V\)。</p>
                        <p>よって、\(V_3 = V - V_2 = {$ap3_V} - {$ap3_v2} = {$ap3_v3}\,\mathrm{V}\)。抵抗 \(R_3\) に対してオームの法則 \(V_3 = R_3 I_3\) が成り立つので、</p>
                        $$ R_3 = \\frac{\,V_3\,}{\,I_3\,} = \\frac{\,{$ap3_v3}\,}{\,{$ap3_i2}\,} {$app03_part_sign_eq} " . round($ap3_v3/$ap3_i2, 1) . "\,\Omega. $$
                        ",
                'p' => $plot_con_q_common . $plot_con_q_04,
            ],
            [
                'q_type' => 7,
                'q' => "<p>下図の回路で \(R_1 = {$r1}\,\Omega,\, R_2 = {$ap3_r2}\,\Omega,R_3 = {$ap3_r3}\,\Omega\)</p>
                        <p>\(I = {$ap3_I}\,\mathrm{A}\) とする。電源の電圧 \(V\) は何 \(\mathrm{V}\) か。</p>",
                'a_type' => 2,
                'a' => "{$ap3_V}\,\mathrm{V}",
                'e_type' => 3,
                'e' => "<p>いずれの抵抗についても電流と電圧が特定できないため、</p>
                        <p>合成抵抗を求めてから回路全体にオームの法則を適用する。</p>
                        <p>直列に繋がる \(R_2,\,R_3\) の合成抵抗は \(R_2 + R_3\) である。</p>
                        <p>\(R_1\) はこれと並列に繋がっているので、回路全体の合成抵抗を \(R\) とすれば、</p>
                        \[
                            \\begin{aligned}
                                \\frac{1}{\,R\,}
                                    &= \\frac{1}{\,R_1\,} + \\frac{1}{\,R_2 + R_3\,} \\\\
                                    &= \\frac{1}{\,{$r1}\,} + \\frac{1}{\,{$ap3_r2} + {$ap3_r3}\,}
                                        = \\frac{1}{\,{$r1}\,} + \\frac{1}{\," . $ap3_r2 + $ap3_r3 . "\,}
                                        = {$ap4_rev_R_str} \\\\
                                \\therefore R &= {$ap4_R_str}
                            \\end{aligned}
                        \]
                        <p>よって、\(R_1,\,R_2,\,R_3\) はひとつの抵抗 \(R\) と見なせば、オームの法則より、</p>
                        $$ V = RI = {$ap4_R_str} \\times {$ap3_I} = {$ap3_V}\,\mathrm{V} $$
                        ",
                'p' => $plot_con_q_common . $plot_con_q_04,
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];

        // チェックボックスの値を取得。
        $flag1 = $request->boolean('flag1');    // 基礎
        $flag2 = $request->boolean('flag2');    // 応用
        $flags = ['flag1' => '基礎', 'flag2' => '応用'];
        if ($flag1 == true && $flag2 == false) {
            $q_index = rand(0,8);
            $question = $questions[$q_index];
        } else if ($flag1 == false && $flag2 == true) {
            $q_index = rand(9,count($questions)-1);
            $question = $questions[$q_index];
        } else {
            $q_index = rand(0,count($questions)-1);
            $question = $questions[$q_index];
        }
        $plot_con_q = $question['p'];
        $subject = "custom";    // カスタムの選択ができることを blade に伝える。
        $unitname = "電気回路";
        return view('workbook.unit_template', compact('unitname','question','subject','flags','plot_par_q','plot_con_q'));
    }

    // ☆電熱線と水温上昇
    public function heat_to_water(Request $request) {
        // $i1 = 0.2 * rand(1, 3);
        $i1 = rand(2, 4);
        $r1 = 5 * rand(1, 2);
        $v1 = $r1 * $i1;
        $w1 = $v1 * $i1;
        $tm = rand(1, 3);
        $ts = $tm * 60;
        $m1 = 40 * rand(2, 5);  // 水の体積(cm^3)
        $q1 = $w1 * $ts;
        $dT = round($q1 / (4.2 * $m1), 1); // 水の上昇温度

        // 電気ケトル問題
        $w2 = 900 + 100 * rand(0, 3);
        $m2 = 500 + 50 * rand(0, 2);
        $tm2 = rand(1, 2);
        $ts2 = $tm2 * 60;
        $Q1 = $w2 * $ts2;   // 電気ケトルが消費した熱量Q1
        // $dT2 = 10 + 10 * rand(0, 2); // 水の上昇温度（℃）
        $dT2_80 = $Q1 / (4.2 * $m2) * 0.8; // 水の上昇温度の参考値（℃）：Q2/Q1 が 80% のとき
        $dT2 = floor($dT2_80 * 0.1) * 10; // 水の上昇温度（℃）
        $Q2 = 4.2 * $m2 * $dT2;
        $rate = round(($Q2 / $Q1) * 100, 1); // 電気ケトルが消費した熱量Q1に対する、水が得た熱量Q2の割合（％）
        // $rate = 80 + 10 * rand(0, 1); // 電気ケトルが消費した熱量Q1に対する、水が得た熱量Q2の割合（％）
        // $dT2 = $rate * $w2 * $ts2 / (100 * 4.2 * $m2);   // 水の上昇温度
        $Tl = 5 * rand(2, 5);
        $Th = $Tl + $dT2;

        /***** 問題によって図を作成 *****/
        // グラフ描画用
        $vb_width = 200;    //viewportの大きさ
        $vb_height = 300;
        $margin = 50;
        $plot_width = ($vb_width - 2 * $margin);
        $plot_height = ($vb_height - 2 * $margin);

        $plot_par_q = [
            'width' => $vb_width,
            'height' => $vb_height,
        ];

        // 回路図共通部品の定義
        $plot_con_q_common = "
            <defs>
                <!-- 電流の矢印 -->
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"9\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <!-- 抵抗のパーツ w:60,h:30-->
                <g id=\"resistor\"
                fill=\"white\"
                stroke=\"black\"
                stroke-width=\"2\">
                    <rect x=\"0\" y=\"5\" width=\"60\" height=\"20\"/>
                </g>
                <!-- 電源のパーツ w:10,h:30-->
                <g id=\"power\" fill=\"white\">
                    <rect x=\"0\" y=\"0\" width=\"10\" height=\"30\" fill=\"white\" />
                    <line x1=\"0\" y1=\"5\" x2=\"0\" y2=\"25\" stroke=\"black\" stroke-width=\"2\"/>
                    <line x1=\"10\" y1=\"0\" x2=\"10\" y2=\"30\" stroke=\"black\" stroke-width=\"2\"/>
                </g>
                <!-- 電流計のパーツ w:10,h:30-->
                <g id=\"ammeter\" fill=\"white\">
                    <circle cx=\"0\" cy=\"0\" r=\"10\" fill=\"white\" stroke=\"black\"/>
                    <text x=\"0\" y=\"0\" font-weight=\"bold\" font-size=\"20\" >A</text>
                </g>
                <!-- 電圧計のパーツ w:10,h:30-->
                <g id=\"voltmeter\" fill=\"white\">
                    <text x=\"" . $vb_width * (7/10) - 5 . "\" y=\"" . $margin - 20 . "\" font-weight=\"bold\" font-size=\"20\" >A</text>
                </g>
            </defs>
            ";

        // 回路
        $plot_con_q = $plot_con_q_common . "
            <!-- 回路図 -->
            <rect x=\"{$margin}\" y=\"{$margin}\" width=\"{$plot_width}\" height=\"{$plot_height}\" stroke=\"black\" stroke-width=\"2\" fill=\"none\"/>
            <!-- 電源 -->
            <use href=\"#power\" x=\"" . ($vb_width / 2) - 5 . "\" y=\"" . $margin - 15 . "\"/>
            <!-- 電熱線 -->
            <use href=\"#resistor\" x=\"" . $vb_width * (1/2) - 30 . "\" y=\"" . $vb_height - $margin - 15 . "\"/>
            <text x=\"" . $vb_width * (1/2) - 10 . "\" y=\"" . $vb_height - $margin - 20 . "\" font-weight=\"bold\" font-size=\"20\" text-anchor=\"middle\">
                電熱線
            </text>
            <!-- ビーカー -->
            <path
                d=\"M" . $margin / 2 . " " . $margin + $plot_height / 2 . 
                    " L " . $margin / 2 . " ". $margin * (3/2) + $plot_height . 
                    " L " . $margin * (3/2) + $plot_width . " " . $margin * (3/2) + $plot_height . 
                    " L " . $margin * (3/2) + $plot_width . " " . $margin + $plot_height / 2 . 
                    "\" stroke=\"black\" stroke-width=\"2\" fill=\"none\"/>
            <rect x=\"" . $margin / 2 . "\" y=\"" . $margin * (3/2) + $plot_height / 2 . "\" width=\"" . $margin + $plot_width . "\" height=\"" . $plot_height / 2 . "\" stroke=\"none\" stroke-width=\"2\" fill=\"blue\" fill-opacity=\"0.2\"/>
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 7,
                'q' => "<div class=\"leading-[2]\">
                            <p>下図のようにビーカーに水 {$m1} ㎤ を入れ、そこに電熱線を入れて電流を {$tm} 分間流した。</p>
                            <p>電源の電圧は {$v1} V、電流は {$i1} A で一定であるとき、電熱線で消費される熱量を求めなさい。</p>
                        </div>",
                'a_type' => 2,
                'a' => "{$q1}\,\mathrm{J}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2]\">
                            <p>\(W = VI\) より、電力は {$v1} × {$i1} = {$w1} W。この電力を {$tm} 分間（＝{$ts}秒間）消費したので、</p>
                            <p>電熱線では \(Q = Wt\) = {$w1} × {$ts} = <span class=\"underline\">{$q1} J の熱量が生じる</span>。</p>
                        </div>",
            ],
            [
                'q_type' => 7,
                'q' => "<div class=\"leading-[2]\">
                            <p>下図のようにビーカーに水 {$m1} ㎤ を入れ、そこに電熱線を入れて電流を {$tm} 分間流した。</p>
                            <p>電源の電圧は {$v1} V、電流は {$i1} A で一定であるとき、水温は何度上昇するか。</p>
                            <p>ただし、水の密度は 1 g/㎤、水 1 g を 1 ℃ 上昇させるために必要な熱量を 4.2 J とし、</p>
                            <p>生じた熱はすべて水温上昇に使われるものとする。</p>
                            <p>また、割り切れないときは小数点以下第１位までの値で答えなさい。</p>
                        </div>",
                'a_type' => 2,
                'a' => "{$dT}\,℃",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2]\">
                            <p>\(W = VI\) より、電力は {$v1} × {$i1} = {$w1} W。この電力を {$tm} 分間（＝{$ts}秒間）消費したので、</p>
                            <p>電熱線では \(Q = Wt\) = {$w1} × {$ts} = <span class=\"underline\">{$q1} J の熱量が生じる</span>。さて、水の密度は 1 g/㎤ なので、</p>
                            <p>水 {$m1} ㎤ は {$m1} g である。水 1 g を 1 ℃ 上昇させるために必要な熱量は 4.2 J なので、</p>
                            <p>水 {$m1} g を 1 ℃ 上昇させるためには 4.2 [J/g・℃] × {$m1} [g] = " . 4.2 * $m1 . " [J/℃] の熱量が必要である。</p>
                            <p>よって、水 {$m1} g を T ℃ 上昇させるためには、" . 4.2 * $m1 . " T [J] の熱量が必要である。</p>
                            <p>電熱線から生じた熱量は{$q1} J なので、" . 4.2 * $m1 . " T = {$q1} を解いて、T = {$dT} ℃.</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[2] mt-4\">
                            <p>{$w2} W の電気ケトルで水 {$m2} ㎤ で {$tm2} 分間温めると、水温が {$Tl} ℃ から {$Th} ℃ まで上昇した。</p>
                            <p>このとき、水が得た熱量は、電気ケトルが消費した熱量の何％か。</p>
                            <p>ただし、水の密度は 1 g/㎤、水 1 g を 1 ℃ 上昇させるために必要な熱量を 4.2 J とする。</p>
                            <p>また、割り切れないときは小数点以下第１位までの値で答えなさい。</p>
                        </div>",
                'a_type' => 2,
                'a' => "{$rate}\,\mathrm{\%}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2]\">
                            <p><span class=\"bg-green-200\">電気ケトルが消費した熱量を \(Q_1\,\mathrm{[J]}\)</span> とする。{$w2} W の電気ケトルが {$tm2} 分間（＝{$ts2}秒間）で</p>
                            <p>
                                消費する電力は、<span class=\"bg-green-200\">\(Q_1 = Wt = {$w2} \\times {$ts2} = " . $w2 * $ts2 . "\,\mathrm{J}\)</span>。
                                次に、<span class=\"bg-blue-200\">水が得た熱量を \(Q_2\,\mathrm{[J]}\)</span> とする。
                            </p>
                            <p>水の密度は 1 g/㎤ なので、水 {$m2} ㎤ は {$m2} g である。水 1 g を 1 ℃ 上昇させるために必要な熱量は 4.2 J なので、</p>
                            <p>水 {$m2} g を 1 ℃ 上昇させるためには 4.2 [J/g・℃] × {$m2} [g] = " . 4.2 * $m2 . " [J/℃] の熱量が必要である。</p>
                            <p>よって、水 {$m2} g を {$Tl} ℃ から {$Th} ℃ まで（{$dT2} ℃）上昇させるために必要な熱量は、</p>
                            <p>
                                <span class=\"bg-blue-200\">\(Q_2 = " . 4.2 * $m2 . " \\times {$dT2} = " . 4.2 * $m2 * $dT2 . "\,\mathrm{J}\)</span> である。
                                これより、\(Q_2\) の \(Q_1\) に対する割合（％）は、
                            </p>
                            $$
                                \\frac{\,Q_2\,}{Q_1} \\times 100
                                = \\frac{\,{$Q2}\,}{\,{$Q1}\,} \\times 100
                                = {$rate}\,\mathrm{\%}
                            $$
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "☆電熱線と水温上昇";
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q'));
    }

    // 比例する量（理科）
    public function sci_proportional_quantity() {
        $a_numerator = rand(1,2) * rand(1, 4);
        $a_denominator = rand(1, 4);

        // 約分しておく
        $sim_frac = $this->simplify_fraction($a_numerator, $a_denominator);
        $a_numerator = $sim_frac['numerator'];
        $a_denominator = $sim_frac['denominator'];

        $a = $a_numerator / $a_denominator;
        $a_str = $this->fracnum_to_str($a_numerator, $a_denominator, "", 1);
        $ax_str = $this->fracnum_to_str($a_numerator, $a_denominator, "x", 1);
        $zougen_str = $a > 0 ? "増える" : "減る";

        // グラフ描画用
        $size = 300;    //viewportの大きさ
        $val_size = 12; //実際の座標の大きさ
        $scale = $size / $val_size; //縮尺

        // プロット用パラメータ
        $w_full = $size;
        $w_half = $size / 2;
        $from_x = 0;
        $to_x = $size;
        $from_y = $size;
        $to_y = 0;
        // 座標の表示場所
        if ($a > 0) {
            if ($a >= 1) {
                $posi_text = ['x' => ($a_denominator + 0.5)*$scale, 'y' => -($a_numerator - 0.5) * $scale ];
            // 0 < a < 1
            } else {
                $posi_text = ['x' => ($a_denominator - 2)*$scale, 'y' => -($a_numerator + 0.5) * $scale ];
            }
        // a < 0
        } else {
            if ($a <= -1) {
                $posi_text = ['x' => ($a_denominator + 0.5)*$scale, 'y' => -($a_numerator - 0.5) * $scale ];
            // -1 < a < 0
            } else {
                $posi_text = ['x' => ($a_denominator - 2)*$scale, 'y' => -($a_numerator - 1) * $scale ];
            }
        }

        $plot_par_q = [
            'w_full' => $size,
            'w_half' => $size / 2,
        ];

        $plot_con_q = "";
        // 座標軸を作成
        for ($i = -$val_size/2; $i <= $val_size/2; $i++) {
            $plot_con_q .= "<line x1=\"" . -$w_half . "\" y1=\"" . $i*$scale . "\" x2 =\"" . $w_half . "\" y2=\"" . $i*$scale . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            $plot_con_q .= "<line x1=\"" . $i*$scale . "\" y1=\"" . -$w_half . "\" x2=\"" . $i*$scale . "\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
        }

        $plot_con_q .= "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <marker id=\"arrow2\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"4\" markerHeight=\"4\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"blue\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . -$w_half . "\" y1=\"0\" x2 =\"" . $w_half*0.95 . "\" y2=\"0\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . -$w_half*0.95 . "\" x2=\"0\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"3\" marker-start=\"url(#arrow)\"/>
            <!-- 関数 -->
            <line x1=\"" . $from_x . "\" y1=" . -$from_y . " x2=\"" . $to_x . "\" y2=" . -$to_y . " stroke=\"red\" stroke-width=\"2\" />
        ";
        $plot_par_e = $plot_par_q;
        $plot_con_e = $plot_con_q . "
            <!-- 解説用の点と補助線 -->
            <line x1=\"0\" y1=\"0\" x2=\"" . $a_denominator*$scale*0.95 . "\" y2=\"0\" stroke=\"blue\" stroke-width=\"3\" marker-end=\"url(#arrow2)\" />
            <line x1=\"" . $a_denominator*$scale . "\" y1=\"0\" x2=\"" . $a_denominator*$scale . 
                    "\" y2=" . -$a_numerator*$scale*0.9 . " stroke=\"blue\" stroke-width=\"3\" marker-end=\"url(#arrow2)\" />
            <circle cx=\"" . ( $a_denominator * $scale ) . "\" cy=\"" . ( -$a_numerator * $scale ) . "\" r=\"5\" fill=\"red\" />
            <text x=\"" . $posi_text['x'] . "\" y=\"" . $posi_text['y'] . "\" font-weight=\"bold\" font-size=\"22\" fill=\"red\" >
                ({$a_denominator},{$a_numerator})
            </text>
        ";

        $unit = rand(2, 10);
        $a = rand(2, 10);
        $b = rand(2, 10);
        $c = rand(2, 5);
        while ($a == $b) {
            $b = rand(2, 10);
        }
        $au = $a * $unit;
        $bu = $b * $unit;

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>密度が一定の物質があり、{$a} cm\(^3\) で {$au} g である。</p>
                        <p>この物質が {$b} cm\(^3\) あるとき、その質量を求めなさい。</p>",
                'a_type' => 3,
                'a' => "<p class=\"text-xl\">{$bu} g</p>",
                'e_type' => 3,
                'e' => "<p>密度は単位体積あたりの質量である。</p>
                        <p>よって、密度が一定なら、体積と質量の比も一定である。</p>
                        <p>そこで、求める質量を \(x\) g とすると、</p>
                        <p>\({$a}:{$au} = {$b}:x\)。これを解いて、\(x = {$bu}\) g。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>密度が一定の物質があり、{$a} cm\(^3\) で {$au} g である。</p>
                        <p>この物質が {$bu} g あるとき、その体積を求めなさい。</p>",
                'a_type' => 3,
                'a' => "<p class=\"text-xl\">{$b} cm\(^3\)</p>",
                'e_type' => 3,
                'e' => "<p>密度は単位体積あたりの質量である。</p>
                        <p>よって、密度が一定なら、体積と質量の比も一定である。</p>
                        <p>そこで、求める体積を \(x\) cm\(^3\) とすると、</p>
                        <p>\({$a}:{$au} = x:{$bu}\)。これを解いて、\(x = {$b}\) cm\(^3\)。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>ばねに {$a} g のおもりをつるすと " . $au * 0.1 . " cm 伸びた。</p>
                        <p>このばねに {$b} g のおもりをつるすと何 cm 伸びるか。</p>",
                'a_type' => 3,
                'a' => "<p class=\"text-xl\">" . $bu * 0.1 . " cm</p>",
                'e_type' => 3,
                'e' => "<p>ばねが伸びる長さは、つるしたおもりの重さ（ばねを引く力）に比例する。</p>
                        <p>よって、おもりの重さとばねの伸びの比も一定である。</p>
                        <p>そこで、ばねの伸びる長さを \(x\) cm とすると、</p>
                        <p>\({$a}:" . $au*0.1 . " = {$b}:x\)。これを解いて、\(x = " . $bu*0.1 . "\) cm。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>ばねに {$a} g のおもりをつるすと " . $au * 0.1 . " cm 伸びた。</p>
                        <p>このばねが " . $bu * 0.1 . " cm 伸びたとき、何 g のおもりがつるされているか。</p>",
                'a_type' => 3,
                'a' => "<p class=\"text-xl\">{$b} g</p>",
                'e_type' => 3,
                'e' => "<p>ばねが伸びる長さは、つるしたおもりの重さ（ばねを引く力）に比例する。</p>
                        <p>よって、おもりの重さとばねの伸びの比も一定である。</p>
                        <p>そこで、求めるおもりの重さを \(x\) g とすると、</p>
                        <p>\({$a}:" . $au*0.1 . " = x:" . $bu*0.1 . "\)。これを解いて、\(x = {$b}\) g。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>ある物質 A を {$a} g 用意し、十分に酸化させると " . $a * (1+0.1*$c) ." g の酸化物ができた。</p>
                        <p>この物質 A を {$b} g 用意して酸化させると、最大で何 g の酸化物ができるか。</p>",
                'a_type' => 3,
                'a' => "<p class=\"text-xl\">" . $b * (1+0.1*$c) . " g</p>",
                'e_type' => 3,
                'e' => "<p>同じ化学反応において、反応前と反応後の物質の質量比は一定である。</p>
                        <p>そこで、求める酸化物の質量を \(x\) g とすると、</p>
                        <p>\({$a}:" . $a * (1+0.1*$c) . " = {$b}:x\)。これを解いて、\(x = " . $b * (1+0.1*$c) . "\) g。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>ある物質 A を {$a} g 用意し、十分に酸化させると " . $a * (1+0.1*$c) ." g の酸化物ができた。</p>
                        <p>この物質 A の酸化物が " . $b * (1+0.1*$c) . " g 得られたとき、酸化前の物質 A は何 g あったか。</p>",
                'a_type' => 3,
                'a' => "<p class=\"text-xl\">{$b} g</p>",
                'e_type' => 3,
                'e' => "<p>同じ化学反応において、反応前と反応後の物質の質量比は一定である。</p>
                        <p>そこで、求める酸化物の質量を \(x\) g とすると、</p>
                        <p>\({$a}:" . $a * (1+0.1*$c) . " = x:" . $b * (1+0.1*$c) . "\)。これを解いて、\(x = {$b}\) g。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>ある地震では、震源からの距離 " . $a * $c . " km の地点 A で主要動が始まったのは、地震発生の {$a} 秒後だった。</p>
                        <p>この地震で、震源からの距離 " . $b * $c . " km の地点 B で主要動が始まったのは、地震発生の何秒後か。</p>",
                'a_type' => 3,
                'a' => "<p class=\"text-xl\">{$b} 秒後</p>",
                'e_type' => 3,
                'e' => "<p>同じ地震において、主要動を伝える S 波の速度は一定と考える。</p>
                        <p>このとき、震源からの距離と S 波が伝わるまでの時間は比例する。</p>
                        <p>そこで、地点 B に主要動が伝わるまでの時間を \(t\) 秒とすると、</p>
                        <p>\(" . $a*$c . ":{$a} = " . $b*$c . ":t\)。これを解いて、\(t = {$b}\) 秒後。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>ある地震では、震源からの距離 " . $a * $c . " km の地点 A で主要動が始まったのは、地震発生の {$a} 秒後だった。</p>
                        <p>この地震で、地点 B で主要動が始まったのは、地震発生の {$b} 秒後だった。地点 B の震源からの距離を求めなさい。</p>",
                'a_type' => 3,
                'a' => "<p class=\"text-xl\">" . $b*$c . " km</p>",
                'e_type' => 3,
                'e' => "<p>同じ地震において、主要動を伝える S 波の速度は一定と考える。</p>
                        <p>このとき、震源からの距離と S 波が伝わるまでの時間は比例する。</p>
                        <p>そこで、地点 B の震源からの距離を \(x\) km とすると、</p>
                        <p>\(" . $a*$c . ":{$a} = x:{$b}\)。これを解いて、\(x = " . $b*$c . "\) km。</p>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "比例する量";
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_e','plot_con_e'));
    }

    // 遺伝
    public function heredity(Request $request) {
        $terms = [
            ['term' => '対立形質', 'mean' => 'エンドウの丸型としわ型のように、同時にあらわれない形質', 'exp' => ''],
            ['term' => '純系', 'mean' => '何世代にもわたって形質が変わらない系統', 'exp' => 'エンドウで丸型の遺伝子をA、しわ型の遺伝子をaとすると、AAやaaが純系。Aaは純系ではない。'],
            [
                'term' => '自家受粉',
                'mean' => '花粉が同じ個体のめしべについて受粉すること',
                'exp' => '
                    <p class="leading-[2]">例えば遺伝子が AA, Aa の組み合わせを含む種子を「自家受粉」させる場合、</p>
                    <pclass="leading-[2]">考えられるかけ合わせは AA × AA または Aa × Aa であり、AA × Aa は考えない。</p>
                '],
        ];
        $idx = rand(0,count($terms)-1);
        $term = $terms[$idx];

        $g_all = 40 * rand(20, 50); // 孫の種子の数（4の倍数にする）

        $td_class = "border border-gray-400 px-5 w-30";
        $table1p = "<table class=\"border-collapse border border-gray-400 mx-auto my-0 table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class} diagonal-cell\">
                                <span class=\"diagonal-top text-base\">親(しわ)</span>
                                <span class=\"diagonal-bottom text-base\">親(丸)</span>
                            </td>
                            <td class=\"{$td_class}\">a</td>
                            <td class=\"{$td_class}\">a</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">A</td>
                            <td class=\"{$td_class}\">Aa</td>
                            <td class=\"{$td_class}\">Aa</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">A</td>
                            <td class=\"{$td_class}\">Aa</td>
                            <td class=\"{$td_class}\">Aa</td>
                        </tr>
                    </table>
                    ";
        $table1c = "<table class=\"border-collapse border border-gray-400 mx-auto my-0 table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class} diagonal-cell\">
                                <span class=\"diagonal-top text-base\">子(Aa)</span>
                                <span class=\"diagonal-bottom text-base\">子(Aa)</span>
                            </td>
                            <td class=\"{$td_class}\">A</td>
                            <td class=\"{$td_class}\">a</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">A</td>
                            <td class=\"{$td_class}\">AA</td>
                            <td class=\"{$td_class}\">Aa</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">a</td>
                            <td class=\"{$td_class}\">Aa</td>
                            <td class=\"{$td_class}\">aa</td>
                        </tr>
                    </table>
                    ";
        $table1gAA = "<table class=\"border-collapse border border-gray-400 mx-auto my-0 table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class} diagonal-cell\">
                                <span class=\"diagonal-top text-base\">孫(AA)</span>
                                <span class=\"diagonal-bottom text-base\">孫(AA)</span>
                            </td>
                            <td class=\"{$td_class}\">A</td>
                            <td class=\"{$td_class}\">A</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">A</td>
                            <td class=\"{$td_class}\">AA</td>
                            <td class=\"{$td_class}\">AA</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">A</td>
                            <td class=\"{$td_class}\">AA</td>
                            <td class=\"{$td_class}\">AA</td>
                        </tr>
                    </table>
                    ";
        $table1gAa = "<table class=\"border-collapse border border-gray-400 mx-auto my-0 table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class} diagonal-cell\">
                                <span class=\"diagonal-top text-base\">孫(Aa)</span>
                                <span class=\"diagonal-bottom text-base\">孫(Aa)</span>
                            </td>
                            <td class=\"{$td_class}\">A</td>
                            <td class=\"{$td_class}\">a</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">A</td>
                            <td class=\"{$td_class}\">AA</td>
                            <td class=\"{$td_class}\">Aa</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$td_class}\">a</td>
                            <td class=\"{$td_class}\">Aa</td>
                            <td class=\"{$td_class}\">aa</td>
                        </tr>
                    </table>
                    ";

        $e1 = "
            <div class=\"leading-[2] mt-4\">
                <p>丸い種子をつくる遺伝子を A、しわのある種子をつくる遺伝子を a とし、表に整理すると次のようになる。</p>
            </div>
            <div class=\"flex justify-center\">
                <div class=\"px-8\">
                    <p class=\"pb-0\">子の代</p>
                    {$table1p}
                </div>
                <div class=\"px-8\">
                    <p class=\"pb-0\">孫の代</p>
                    {$table1c}
                </div>
            </div>
            <div class=\"leading-[2] mt-4\">
                <p>子の代の遺伝子は、必ず Aa の組み合わせになる。また、孫の代は</p>
                <p>右の表のように AA, Aa, aa の組み合わせがあり、その比率は 1 : 2 : 1 になる。</p>
                <p>さて、子の代(Aa)がすべて丸い種子になっているので、A は顕性の遺伝子である。</p>
                <p>よって、AA と Aa は丸い種子、aa だけがしわのある種子になるので、</p>
                <p>丸い種子としわの種子の比率は (1 + 2) : 1 = 3 : 1 になる。</p>
            </div>";

        $e2 = "
            <div class=\"leading-[2] mt-4\">
                <p>丸い種子をつくる遺伝子を A、しわのある種子をつくる遺伝子を a とし、表に整理すると次のようになる。</p>
            </div>
            <div class=\"flex justify-center\">
                <div class=\"px-8\">
                    <p class=\"pb-0\">子の代</p>
                    {$table1p}
                </div>
                <div class=\"px-8\">
                    <p class=\"pb-0\">孫の代</p>
                    {$table1c}
                </div>
            </div>
            <div class=\"leading-[2] mt-4\">
                <p>子の代の遺伝子は、必ず Aa の組み合わせになる。また、孫の代は右の表のように AA, Aa, aa の組み合わせがある。</p>
                <p>さて、子の代(Aa)がすべて丸い種子になっているので、A は顕性の遺伝子である。よって、丸い種子は AA と Aa の２通りであり、</p>
                <p>その比率は 1 : 2 である。ひ孫の代は AA または Aa を自家受粉させた組み合わせのみ考えればよい。表にすると次の２通りである。</p>
            </div>
            <div class=\"flex justify-center\">
                <div class=\"px-8\">
                    <p class=\"pb-0\">ひ孫の代(AAの自家受粉)</p>
                    {$table1gAA}
                </div>
                <div class=\"px-8\">
                    <p class=\"pb-0\">ひ孫の代(Aaの自家受粉)</p>
                    {$table1gAa}
                </div>
            </div>
            <p>孫の代の AA と Aa の比率は 1 : 2 だったので、右の表は下のように２つ書いた方が数の比率がイメージしやすいかもしれない。
            <div class=\"flex justify-center\">
                <div class=\"px-8\">
                    <p class=\"pb-0\">ひ孫の代(AAの自家受粉)</p>
                    {$table1gAA}
                </div>
                <div class=\"px-8\">
                    <p class=\"pb-0\">ひ孫の代(Aaの自家受粉)</p>
                    {$table1gAa}
                </div>
                <div class=\"px-8\">
                    <p class=\"pb-0\">ひ孫の代(Aaの自家受粉)</p>
                    {$table1gAa}
                </div>
            </div>
            <div class=\"leading-[2] mt-4\">
                <p>これより、ひ孫の代での遺伝子の組み合わせによる数の比率は、AA : Aa : aa = 6 : 4 : 2 = 3 : 2 : 1。</p>
                <p>AA と Aa が丸い種子になるので、丸い種子としわの種子の数の比率は (3 + 2) : 1 = 5 : 1。</p>
            </div>
            ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の意味をもつ用語を答えなさい。</p>
                        <p class=\"text-xl\">{$term['mean']}</p>",
                'a_type' => 3,
                'a' => "<p class=\"text-xl\">{$term['term']}</p>",
                'e_type' => 3,
                'e' => "{$term['exp']}",
            ],
            [
                'q_type' => 3,
                'q' => "
                    <div class=\"leading-[2] mt-4\">
                        <p>丸い種子をつくる純系のエンドウと、しわのある種子をつくる純系のエンドウがある。</p>
                        <p>これらをかけ合わせると子の代の種子はすべて丸くなった。また、子の代の種子を</p>
                        <p>自家受粉させると、孫の代では丸い種子としわのある種子がどちらも現れた。</p>
                        <p>孫の代での丸い種子としわのある種子の数の割合を、簡単な整数比で表せ。</p>
                    </div>
                    ",
                'a_type' => 3,
                'a' => "<p class=\"text-lg\">3 : 1</p>",
                'e_type' => 3,
                'e' => $e1,
            ],
            [
                'q_type' => 3,
                'q' => "
                    <div class=\"leading-[2] mt-4\">
                        <p>丸い種子をつくる純系のエンドウと、しわのある種子をつくる純系のエンドウがある。</p>
                        <p>これらをかけ合わせると子の代の種子はすべて丸くなった。また、子の代の種子を</p>
                        <p>自家受粉させると、孫の代では丸い種子としわのある種子がどちらも現れた。</p>
                        <p>孫の代の種子が全部で {$g_all} 個あるとき、孫の代の丸い種子の数を答えなさい。</p>
                    </div>
                    ",
                'a_type' => 3,
                'a' => "<p class=\"text-lg\">" . $g_all * 3/4 . " 個</p>",
                'e_type' => 3,
                'e' => $e1 . 
                    "<p class=\"leading-[2]\">孫の代の種子は全部で {$g_all} 個あるので、丸い種子の数は {$g_all} × (3/4) = " . $g_all * 3/4 . " 個。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "
                    <div class=\"leading-[2] mt-4\">
                        <p>丸い種子をつくる純系のエンドウと、しわのある種子をつくる純系のエンドウがある。</p>
                        <p>これらをかけ合わせると子の代の種子はすべて丸くなった。また、子の代の種子を</p>
                        <p>自家受粉させると、孫の代では丸い種子としわのある種子がどちらも現れた。</p>
                        <p>この<span class=\"underline\">孫の代の丸い種子だけを自家受粉させた</span>とき、</p>
                        <p>ひ孫の代について丸い種子としわのある種子の数の割合を、簡単な整数比で表せ。</p>
                    </div>
                    ",
                'a_type' => 3,
                'a' => "<p class=\"text-lg\">5 : 1</p>",
                'e_type' => 3,
                'e' => $e2,
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];

        // チェックボックスの値を取得。
        $term = $request->boolean('term');    // 用語の確認
        $calc = $request->boolean('calc');    // 計算問題
        if ($term == true && $calc == false) {
            $q_index = 0;
            $question = $questions[$q_index];
        } else if ($term == false && $calc == true) {
            $q_index = rand(1,count($questions)-1);
            $question = $questions[$q_index];
        } else {
            $q_index = rand(0,count($questions)-1);
            $question = $questions[$q_index];
        }
        $subject = "science";    // カスタムの選択ができることを blade に伝える。
        $unitname = "遺伝";
        return view('workbook.unit_template', compact('unitname','question','subject'));
    }

    // 試薬・指示薬
    public function reagent() {
        $unitname = "◎試薬・指示薬";
        $result = $this->get_reagent();
        $question = $result['question'];
        // $plot_par_e = $result['plot_par_e'];
        // $plot_con_e = $result['plot_con_e'];
        // return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
        return view('workbook.unit_template', compact('unitname','question'));
    }
    public function get_reagent() {
        $th_class = "border border-gray-400 px-5 py-0 w-80 bg-gray-200";
        $td_class = "border border-gray-400 px-5 py-0 w-40";
        $table_ph = "<table class=\"border-collapse border border-gray-400 mx-auto my-0 table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$th_class}\">試薬</td>
                            <td class=\"{$td_class} bg-gray-200\">酸性</td>
                            <td class=\"{$td_class} bg-gray-200\">中性</td>
                            <td class=\"{$td_class} bg-gray-200\">アルカリ性</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$th_class}\">リトマス紙</td>
                            <td class=\"{$td_class} bg-red-200\">赤くなる</td>
                            <td class=\"{$td_class}\">変化なし</td>
                            <td class=\"{$td_class} bg-blue-200\">青くなる</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$th_class}\">BTB溶液</td>
                            <td class=\"{$td_class} bg-yellow-200\">黄色</td>
                            <td class=\"{$td_class} bg-green-200\">緑色</td>
                            <td class=\"{$td_class} bg-blue-200\">青色</td>
                        </tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"{$th_class}\">フェノールフタレイン溶液</td>
                            <td class=\"{$td_class}\">無色</td>
                            <td class=\"{$td_class}\">無色</td>
                            <td class=\"{$td_class} bg-red-200\">赤色</td>
                        </tr>
                    </table>
                    ";

        $arrays = [
            [
                'reaction' => '水溶液に触れたリトマス紙が青く変色した。',
                'condition' => '水溶液はアルカリ性である。',
                'e' => '酸性・中性・アルカリ性を調べる試薬と反応は次の通り。' . $table_ph
            ],
            [
                'reaction' => '水溶液に触れたリトマス紙が赤く変色した。',
                'condition' => '水溶液は酸性である。',
                'e' => '酸性・中性・アルカリ性を調べる試薬と反応は次の通り。' . $table_ph
            ],
            [
                'reaction' => '水溶液にBTB溶液を加えると黄色くなった。',
                'condition' => '水溶液は酸性である。',
                'e' => '酸性・中性・アルカリ性を調べる試薬と反応は次の通り。' . $table_ph
            ],
            [
                'reaction' => '水溶液にBTB溶液を加えると緑色になった。',
                'condition' => '水溶液は中性である。',
                'e' => '酸性・中性・アルカリ性を調べる試薬と反応は次の通り。' . $table_ph
            ],
            [
                'reaction' => '水溶液にBTB溶液を加えると青色になった。',
                'condition' => '水溶液はアルカリ性である。',
                'e' => '酸性・中性・アルカリ性を調べる試薬と反応は次の通り。' . $table_ph
            ],
            [
                'reaction' => '水溶液にフェノールフタレイン溶液を加えると赤色になった。',
                'condition' => '水溶液はアルカリ性である。',
                'e' => '酸性・中性・アルカリ性を調べる試薬と反応は次の通り。' . $table_ph
            ],
            [
                'reaction' => '水溶液にフェノールフタレイン溶液を加えても変化がなかった。',
                'condition' => '水溶液は酸性または中性である（アルカリ性ではない）。',
                'e' => '酸性・中性・アルカリ性を調べる試薬と反応は次の通り。' . $table_ph
            ],
            [
                'reaction' => '水溶液にヨウ素液を加えると青紫色に変化した。',
                'condition' => '水溶液にはデンプンが含まれている。',
                'e' => 'デンプンの有無を調べたいときはヨウ素液の出番。'
            ],
            [
                'reaction' => '水溶液にヨウ素液を加えても変化がなかった。',
                'condition' => '水溶液にはデンプンが含まれていない。',
                'e' => 'デンプンの有無を調べたいときはヨウ素液の出番。'
            ],
            [
                'reaction' => '水溶液にベネジクト液を加えて加熱すると、赤褐色の沈殿が生じた。',
                'condition' => '水溶液には麦芽糖などが含まれている。',
                'e' => '加熱も必要なので注意すること。麦芽糖はブドウ糖が２つ繋がったもの。'
            ],
            [
                'reaction' => '水溶液にベネジクト液を加えて加熱しても変化がない。',
                'condition' => '水溶液には麦芽糖などが含まれていない。',
                'e' => '加熱も必要なので注意すること。麦芽糖はブドウ糖が２つ繋がったもの。'
            ],
            [
                'reaction' => '気体を石灰水に通すと白く濁った。',
                'condition' => 'その気体は二酸化炭素である。',
                'e' => ''
            ],
            [
                'reaction' => '液体に塩化コバルト紙を触れさせると桃色に変色した。',
                'condition' => 'その液体は水である。',
                'e' => 'エタノールなどの液体では変色しない。'
            ],
        ];
        $arr = $arrays[rand(0, count($arrays)-1)];

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[2] mt-4\">
                            <p>次の反応からわかることを述べなさい。</p>
                            <p class=\"text-2xl\">" . $arr['reaction'] . "</p>
                        </div>",
                'a_type' => 3,
                'a' => "<p class=\"text-2xl\">" . $arr['condition'] . "</p>",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mb-4\">
                            {$arr['e']}
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question');
    }

    // 仕事とエネルギー
    public function work_energy() {
        $unitname = "仕事とエネルギー";
        $result = $this->get_work_energy();
        $question = $result['question'];
        // $plot_par_e = $result['plot_par_e'];
        // $plot_con_e = $result['plot_con_e'];
        // return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
        return view('workbook.unit_template', compact('unitname','question'));
    }
    public function get_work_energy() {
        $m_g = 200 * rand(2, 15); // 質量(g)
        $m = $m_g / 1000;   // 質量(kg)
        $l = rand(2, 9);    // 動かした距離(m)
        $F_mg = $m_g / 100;      // m kg の物体にかかる重力(N)
        $F = rand(2, 8);    // 重力以外で加える力(N)
        $l2cm = 10 * rand(1, 4);   // 動かした距離(cm) (※)$l とは別物
        $t = 2 * rand(4, 10);   // 時間(秒)

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
        $questions = [
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[2] mt-4\">
                            <p>摩擦がない斜面に置かれた物体を、斜面に水平な {$F} N の力で {$l} m 引き上げた。</p>
                            <p>このとき、この物体に対してした仕事は何 J か。</p>
                        </div>",
                'a_type' => 2,
                'a' => $F * $l . "\,\mathrm{J}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>仕事[J] = 力[N] × 動かした距離[m] なので、{$F} × {$l} = " . $F * $l . " J。</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[2] mt-4\">
                            <p>{$m} kg の物体を {$l} m 引き上げるのに必要な仕事は何 J か。</p>
                            <p>なお、100 g の物体にかかる重力は 1 N とする。</p>
                        </div>",
                'a_type' => 2,
                'a' => $F_mg * $l . "\,\mathrm{J}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>100 g の物体にかかる重力が 1 N なので、{$m} kg（{$m_g} g）の物体には {$F_mg} N の重力がかかる。</p> 
                            <p>これを支えたり持ち上げたりするには、重力と同じく {$F_mg} N の力を上向きに加える必要がある。</p>
                            <p>仕事[J] = 力[N] × 動かした距離[m] なので、{$F_mg} × {$l} = " . $F_mg * $l . " J。</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[2] mt-4\">
                            <p>{$m_g} g の物体を {$l2cm} cm 引き上げるのに必要な仕事は何 J か。</p>
                            <p>なお、100 g の物体にかかる重力は 1 N とする。</p>
                        </div>",
                'a_type' => 2,
                'a' => $F_mg * $l2cm / 100 . "\,\mathrm{J}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>100 g の物体にかかる重力が 1 N なので、{$m_g} g の物体には {$F_mg} N の重力がかかる。</p>
                            <p>これを支えたり持ち上げたりするには、重力と同じく {$F_mg} N の力を上向きに加える必要がある。</p>
                            <p>仕事[J] = 力[N] × 動かした距離[m] なので、{$l2cm} cm（" . $l2cm / 100 . " m）引き上げるための仕事は、{$F_mg} × " . $l2cm / 100 . " = " . $F_mg * $l2cm / 100 . " J。</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[2] mt-4\">
                            <p>{$m} kg の物体を持ち上げようと {$F} N の力で上向きに {$t} 秒間引っ張ったが、まったく持ち上がらなかった。</p>
                            <p>このとき物体に対してした仕事は何 J か。なお、100 g の物体にかかる重力は 1 N とする。</p>
                        </div>",
                'a_type' => 2,
                'a' => "0\,\mathrm{J}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>仕事[J] = 力[N] × 動かした距離[m] なので、<span class=\"underline\">動かした距離が 0 m なら物体に対してした仕事も 0 J</span> である。</p>
                            <p>なお、{$m} kg の物体にかかる重力は {$F_mg} N であり、これ以上の力なら引き上げられる（動かせる）はずだが、</p>
                            <p>物体が地面に固定されていたりして他の力も下向きにかかっていれば動かせない場合もある。</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[2] mt-4\">
                            <p>摩擦がない斜面に置かれた物体を、斜面に水平な {$F} N の力で {$l} m 引き上げた。</p>
                            <p>引き上げるのに {$t} 秒かかったとき、この物体に対してした仕事の仕事率を求めなさい。</p>
                            <p>なお、答えが整数にならない場合は小数点以下第１位までの値を答えなさい。</p>
                        </div>",
                'a_type' => 2,
                'a' => round($F * $l / $t, 1) . "\,\mathrm{W}（単位は\,\mathrm{J/s}\,でもよい）",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>仕事[J] = 力[N] × 動かした距離[m] なので、{$F} × {$l} = " . $F * $l . " J。</p>
                            <p>仕事率[W] = 仕事[J] ÷ 時間[s] なので、" . $F * $l . " ÷ {$t} を計算すればよい。</p>
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        return compact('question');
    }

    // ☆浮力
    public function buoyancy(Request $request) {
        $M = 20 * rand(2, 8);  // 船の質量(g)
        $S = 50 * rand(1, 4);   // 船の底面積(cm2)

        $v = 100;   // おもりの体積(cm3)
        $rho_m = 1.5 * rand(1, 4);    // おもりの密度(g/cm3)
        $m = $v * $rho_m;   // おもりの質量(g)

        $rho_w = 1;    // 水の密度(g/cm3)
        $d = round(($M + $m - $v) / $S, 2);   // 水面から船底までの深さ(cm)
        $F_down = ($M + $m)/100;    // 重力（100gあたり1Nとする）
        $F_up = ($rho_w * ($S * $d + $v) / 1000) * 10;

        $f_down = ($M + $m) * 0.01; // 重力


        /***** 問題によって図を作成 *****/
        // グラフ描画用
        $vb_width = 300;    //viewportの大きさ
        $vb_height = 300;
        $margin = 50;
        $plot_width = ($vb_width - 2 * $margin);
        $plot_height = ($vb_height - 2 * $margin);

        $plot_par_q = [
            'width' => $vb_width,
            'height' => $vb_height,
        ];

        // 回路図共通部品の定義
        $plot_con_q_common = "
            <defs>
                <!-- 力の矢印 -->
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"9\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <!-- 船 -->
                <g id=\"ship\" fill=\"white\" stroke=\"black\" stroke-width=\"2\">
                    <path
                        d=\"M0 0 L 0 ". $margin * (3/2). 
                            " L " . $plot_width . " " . $margin * (3/2) . 
                            " L " . $plot_width . " " . 0 . 
                            "\" stroke=\"black\" stroke-width=\"2\" fill=\"white\"/>
                </g>
                <!-- おもり -->
                <g id=\"weight\" fill=\"gray\" stroke=\"black\" stroke-width=\"2\">
                    <rect x=\"-20\" y=\"5\" width=\"40\" height=\"50\"/>
                </g>
            </defs>
            ";

        // 回路
        $plot_con_q = $plot_con_q_common . "
            <!-- 水 -->
            <rect x=\"" . $margin / 2 . "\" y=\"" . $margin * (3/2) . "\" width=\"" . $margin + $plot_width . "\" height=\"" . $plot_height . "\" stroke=\"none\" stroke-width=\"2\" fill=\"blue\" fill-opacity=\"0.2\"/>
            <!-- 垂れ糸 -->
            <line x1=\"" . $vb_width / 2 . "\" y1=\"" . $margin * 2 . "\" x2=\"" . $vb_width / 2 . "\" y2=\"" . $margin * 4 . "\" stroke=\"black\" stroke-width=\"1\" />
            <!-- 船 -->
            <use href=\"#ship\" x=\"" . $margin . "\" y=\"" . $margin . "\"/>
            <!-- おもり -->
            <use href=\"#weight\" x=\"" . $vb_width * (1/2) . "\" y=\"" . $vb_height / 2 . "\"/>
            <!-- 船底から水面までの高さ -->
            <line x1=\"" . $margin * (5/4) . "\" y1=\"" . $margin * (3/2) . "\" x2 =\"" . $margin * (5/4) . "\" y2=\"" . $margin * (5/2) . "\" stroke=\"black\" stroke-width=\"2\" marker-start=\"url(#arrow)\" marker-end=\"url(#arrow)\"/>
            <text x=\"" . $margin * (3/2) . "\" y=\"" . $margin * 2 . "\" font-weight=\"bold\" font-size=\"22\" fill=\"black\" dominant-baseline=\"middle\">
                d [cm]
            </text>
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 7,
                'q' => "<div class=\"leading-[2] mb-4\">
                            <p>直方体の船が水に浮かんで静止しており、底面積は {$S} cm<sup>2</sup> で質量は {$M} g である。</p>
                            <p>また、船底には質量 {$m} g、体積 {$v} cm<sup>3</sup> のおもりが吊るされている。</p>
                            <p><span class=\"underline\">船底から水面までの高さ d [cm] を求めなさい</span>。ただし、おもりを吊るすひもの質量は</p>
                            <p>無視できるものとし、100 g の物体に働く重力を 1 N、水の密度は 1 g/cm<sup>3</sup> とする。</p>
                            <p>また、水面下で水以外の物体が占める体積（物体が押しのけた水の体積）を V cm<sup>3</sup>とするとき、</p>
                            <p>物体に働く浮力は V cm<sup>3</sup> の水に働く重力と等しいと考えてよい（アルキメデスの原理）。</p>
                            <p>(※)答えが割り切れないときは、小数点以下第２位までの値で答えること。</p>
                        </div>",
                'a_type' => 2,
                'a' => "{$d}\,\mathrm{cm}",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2]\">
                            <p>アルキメデスの原理を使った解法は高校レベルであり、中学では表から比例する量を読み取って考えさせることが多い。</p>
                            <p>しかし、表の値だけから推測してよいのか不安になる人もいると思い、原理から考える問題を用意することにした。</p>
                            <p class=\"mt-4\">さて、船が静止しているので、船およびおもり全体に働く<span class=\"underline\">重力 F<sub>↓</sub> と、浮力 F<sub>↑</sub> は釣り合っている</span>。</p>
                            <p>船の質量が {$M} g、おもりの質量が {$m} g なので、全体の質量は " . $M + $m . " g。</p>
                            <p>100 g あたり 1 N の重力がかかる（1 g あたり 0.01 N）ので、<span class=\"underline\">F<sub>↓</sub> = " . $M + $m . " × 0.01 = {$f_down} [N]</span>。</p>
                            <p>次に、アルキメデスの原理に従って浮力を考える。物体が押しのけた水の体積 V は、</p>
                            <p>船体（水面下の部分のみ）とおもりの体積の和である。船体（水面下）の体積は、</p>
                            <p>船底の面積 × 沈んだ深さ = {$S} [cm<sup>2</sup>] × d [cm] = {$S}d [cm<sup>3</sup>] であるから、</p>
                            <p><span class=\"underline\">V = ({$S}d + {$v})[cm<sup>3</sup>]</span>。浮力はこれと同体積の水に働く重力と等しく、</p>
                            <p>水の密度が 1 g/cm<sup>3</sup> であることから V [cm<sup>3</sup>] の水の質量は V [g] なので、</p>
                            <p><span class=\"underline\">F<sub>↑</sub> = V × 0.01 = ({$S}d + {$v}) × 0.01 = (" . $S * 0.01 . "d + " . $v * 0.01 . ") [N]</span>。</p>
                            <p>F<sub>↑</sub> = F<sub>↓</sub> より、" . $S * 0.01 . "d + " . $v * 0.01 . " = {$f_down}。これを解けば、d = {$d} [cm]。</p>
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "☆浮力";
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q'));
    }

    // 理科 用語の理解
    public function science_terms_all() {
        $terms = [
            ['term' => '震度', 'mean' => '場所ごとにゆれの大きさを表す指標。', 'explanation' => '震度\,0\,から震度\,7\,まで\,10\,段階ある（震度\,5\,と\,6\,のみ弱・強にわかれる）。'],
            ['term' => 'マグニチュード', 'mean' => '地震そのものの規模を表す指標。', 'explanation' => '震度はゆれの大きさを示すが、場所によって異なる。マグニチュードは場所に依らない。'],
            ['term' => '溶質', 'mean' => '溶液に解けている物質のこと。', 'explanation' => '例えば、食塩水は水が溶媒で食塩が溶質である。'],

            ['term' => '水蒸気量', 'mean' => '1m^3\,あたりの水蒸気の質量。', 'explanation' => '質量は\,g\,を用いるので、水蒸気量の単位は\,g/m^3\,である。'],
            ['term' => '飽和水蒸気量', 'mean' => '湿度100\%のときの水蒸気量。', 'explanation' => '質量は\,g\,を用いるので、水蒸気量の単位は\,g/m^3\,である。'],

            ['term' => '電解質', 'mean' => '水に溶かすと電流が流れる物質。', 'explanation' => '食塩は電解質だが、砂糖は非電解質である。'],
            ['term' => '電離', 'mean' => '物質が水に溶けて陽イオンと陰イオンにわかれること。', 'explanation' => '例えば、塩化銅(CuCl_2)は銅イオン(Cu^{2+})と塩化物イオン(Cl^-)に電離する。'],
            ['term' => '酸', 'mean' => '電離すると水素イオンを生じる化合物。', 'explanation' => '塩酸(HCl)、硫酸(H_2 SO_4)、酢酸(CH_3 COOH)などがある。'],
            ['term' => 'アルカリ', 'mean' => '電離すると水酸化物イオンを生じる化合物。', 'explanation' => '水酸化ナトリウム(NaOH)、水酸化カルシウム(Ca(OH)_2)などがある。'],
        ];
        $idx = rand(0,count($terms)-1);
        $term = $terms[$idx];
        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 2,
                'q' => "「{$term['term']}」の意味を説明しなさい。",
                'a_type' => 2,
                'a' => "\mathrm{ {$term['mean']} }",
                'e_type' => 2,
                'e' => "\mathrm{ {$term['explanation']} }",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の意味をもつ用語を答えなさい。</p>
                        <p class=\"text-xl\">\(\mathrm{ {$term['mean']} }\)</p>",
                'a_type' => 2,
                'a' => "{$term['term']}",
                'e_type' => 2,
                'e' => "\mathrm{ {$term['explanation']} }",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "理科 用語の理解";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    /*************** 社会 ******************/
    // 地図の縮尺
    public function map_scale() {
        $scale = 25000 * rand(1, 2);    //縮尺
        $d_map_cm = rand(2, 10);  //地図上の距離(cm)
        $d_real_cm = $scale * $d_map_cm;   //実際の距離(cm)
        $d_real_km = $d_real_cm / 100 / 1000;   //実際の距離(km)

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p class=\"mt-4\">ある２地点間の距離は、縮尺 \(1 / {{ $scale }} \) の地図上で \( {{ $d_map_cm }}\, \mathrm{cm} \) である。実際の距離は何 \(\mathrm{km}\) か。</p>",
                'a_type' => 2,
                'a' => "{{ $d_real_km }} \,\mathrm{km}",
                'e_type' => 3,
                'e' => "
                    <div class=\"leading-[2]\">
                        <p>実際の距離は、 \({{ $d_map_cm }} \,\mathrm{cm} \\times {{ $scale }} = {{ $d_real_cm }} \,\mathrm{cm}\)。</p>
                        <p>
                            \(1 \,\mathrm{m} = 100 \,\mathrm{cm}\) より、
                            \(
                                {{ $d_real_cm }} \,\mathrm{cm}
                                = " . $d_real_cm / 100 . " \,\mathrm{m}
                                = {{ $d_real_km}} \,\mathrm{km}
                            \)。
                        </p>
                        <p>(※) \(\mathrm{cm}\) から \(\mathrm{km}\) に直すよりも、まず \(\mathrm{m}\) に直した方がミスしにくい。</p>
                    </div>
                ",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];

        $subject = "science";    // カスタムの選択ができることを blade に伝える。
        $unitname = "地図の縮尺";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 時差
    public function time_difference() {
        // 地点Aの経度
        $A_longitude_val = (-1)**rand(1, 2) * 15*rand(1, 11);
        // 地点Bの経度（地点Aの経度と同じにならないようにする）
        do {
            $B_longitude_val = (-1)**rand(1, 2) * 15*rand(1, 11);
        } while ($A_longitude_val == $B_longitude_val);
        // 地点Aの方が東になるようにする
        if ($A_longitude_val < $B_longitude_val) {
            $temp = $A_longitude_val;
            $A_longitude_val = $B_longitude_val;
            $B_longitude_val = $temp;
        }
        $A_longitude = abs($A_longitude_val);
        $B_longitude = abs($B_longitude_val);
        $A_EW = ($A_longitude_val > 0) ? "東経" : "西経";
        $B_EW = ($B_longitude_val > 0) ? "東経" : "西経";
        $l_diff = $A_longitude_val - $B_longitude_val;  // 経度差
        $t_diff = $l_diff / 15; // 時差
        
        // 時刻計算
        if ($t_diff >= 12) {
            $t2 = "3 月 31 日午後 " . 12 - ($t_diff - 12) . " 時";
            $t3 = "4 月 2 日午前 " . $t_diff - 12 . " 時";
        } else {
            $t2 = "4 月 1 日午前 " . 12 - $t_diff . " 時";
            $t3 = "4 月 1 日午後 " . $t_diff . " 時";
        }

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "
                    <div class=\"leading-[2] mt-4\">
                        <p>地点Aの経度は{$A_EW}{$A_longitude}°、地点Bの経度は{$B_EW}{$B_longitude}°である。</p>
                        <P>この2点間の時差は何時間か。</p>
                    </div>",
                'a_type' => 3,
                'a' => "<p>{$t_diff} 時間</p>",
                'e_type' => 3,
                'e' => "
                    <div class=\"leading-[2]\">
                        <p>
                            東経を正、西経を負とすれば、両地点の経度差は 
                            \({$A_longitude_val} - " . $this->add_braket($B_longitude_val) . " = {$l_diff}^{\circ}\)。
                        </p>
                        <p>
                            経度 15° につき 1 時間の時差があるので、両地点の時差は 
                            \(\displaystyle \\frac{\,{$l_diff}\,}{\,15\,} = {$t_diff}\) 時間。
                        </p>
                        <p>【別解】</p>
                        <p>
                            東経を正、西経を負とすれば、両地点の経度差は 
                            \({$A_longitude_val} - " . $this->add_braket($B_longitude_val) . " = {$l_diff}^{\circ}\)。
                        </p>
                        <p>地球は 1 日（24時間）で 1 回（360°）自転するので、経度差 {$l_diff}°、時差 \(T\) とすれば、</p>
                        $$ 24 : 360 = T : {$l_diff} $$
                        <p>が成り立つ。これを \(T\) について解けば、\(T = {$t_diff}\) 時間。</p>
                    </div>
                ",
            ],
            [
                'q_type' => 3,
                'q' => "
                    <div class=\"leading-[2] mt-4\">
                        <p>地点Aの経度は{$A_EW}{$A_longitude}°、地点Bの経度は{$B_EW}{$B_longitude}°である。</p>
                        <P>地点Aが 4 月 1 日正午のとき、地点Bの日時を求めなさい。</p>
                    </div>",
                'a_type' => 3,
                'a' => "{$t2}",
                'e_type' => 3,
                'e' => "
                    <div class=\"leading-[2]\">
                        <p>
                            東経を正、西経を負とすれば、両地点の経度差は 
                            \({$A_longitude_val} - " . $this->add_braket($B_longitude_val) . " = {$l_diff}^{\circ}\)。
                        </p>
                        <p>
                            経度 15° につき 1 時間の時差があるので、両地点の時差は 
                            \(\displaystyle \\frac{\,{$l_diff}\,}{\,15\,} = {$t_diff}\) 時間。
                        </p>
                        <p class=\"underline\">太陽は東から昇るので、東の地域が先に朝を迎える。よって、西の地域ほど時刻が遅れる。</p>
                        <p>地点Bは地点Aより西にあるので、地点Aが正午のとき、地点Bはまだその {$t_diff} 時間前である。</p>
                    </div>
                ",
            ],
            [
                'q_type' => 3,
                'q' => "
                    <div class=\"leading-[2] mt-4\">
                        <p>地点Aの経度は{$A_EW}{$A_longitude}°、地点Bの経度は{$B_EW}{$B_longitude}°である。</p>
                        <P>地点Bが 4 月 1 日正午のとき、地点Aの日時を求めなさい。</p>
                    </div>",
                'a_type' => 3,
                'a' => "{$t3}",
                'e_type' => 3,
                'e' => "
                    <div class=\"leading-[2]\">
                        <p>
                            東経を正、西経を負とすれば、両地点の経度差は 
                            \({$A_longitude_val} - " . $this->add_braket($B_longitude_val) . " = {$l_diff}^{\circ}\)。
                        </p>
                        <p>
                            経度 15° につき 1 時間の時差があるので、両地点の時差は 
                            \(\displaystyle \\frac{\,{$l_diff}\,}{\,15\,} = {$t_diff}\) 時間。
                        </p>
                        <p class=\"underline\">太陽は東から昇るので、東の地域が先に朝を迎える。よって、東の地域ほど時刻が早まる。</p>
                        <p>地点Aは地点Bより東にあるので、地点Bが正午のとき、地点Aはすでにその {$t_diff} 時間後である。</p>
                    </div>
                ",
            ],        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "時差";
        return view('workbook.unit_template', compact('unitname','question'));
    }


    // ☆近代の経済
    public function soc_modern_economy() {
        $n = 10 * rand(1, 5);   //金銀交換用
        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[2] mt-4\">
                            <p>幕末の金銀交換比率は、質量比で日本では1:5、国際標準は1:15であった。</p>
                            <p>金 {$n} g を外国で銀に交換し、その銀を日本で金に交換すると、何 g の金が得られるか。</p>
                        </div>",
                'a_type' => 3,
                'a' => 3 * $n . " g",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mt-4\">
                            <p>外国では金銀交換比率が 1:15 なので、金 {$n} g は {$n} × 15 = " . 15 * $n . " g の銀に交換できる。</p>
                            <p>日本では金銀交換比率が 1:5 なので、得られる金を \(x\) g とすれば、\(x\):" . 15 * $n . " = 1:5 なので、</p>
                            <p>\(x\) = " . 15 * $n . " ÷ 5 = " . 3 * $n . " g である。このように金を3倍に増やせるため、</p>
                            <p>多くの銀が外国から持ち込まれて金に交換され、日本からは金が流出した。</p>
                            <p>すると日本では金が希少になるため、経済に混乱をもたらした。</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[2] mt-4\">
                            <p>1871年に貨幣制度が改められて「円」が登場した。当時の米1石の価格は約7円である。</p>
                            <p>米1石を150kgとし、現代の米価格を5kgで3500円とすると、米価格は約何倍になっているか。</p>
                        </div>",
                'a_type' => 3,
                'a' => "<p class=\"text-2xl\">約15000倍</p>",
                'e_type' => 3,
                'e' => "<div class=\"leading-[2] mt-4\">
                            <p>江戸時代以降の歴史は経済も絡んでくる。当時の人々の生活感を知っておくことも大切であろう。</p>
                            <p>まず、現代の米価格を1石あたりで換算してみよう。5kgで3500円、1石（150kg）あたりで \(x\) 円とすると、</p>
                            <p>5kg : 3500円 = 150kg : \(x\) 円。これを解くと、\(x\) = 105000円/石（現代の価格）である。</p>
                            <p>円が登場した頃は約7円/石なので、現代の米価格は 105000 ÷ 7 = 15000倍 になっている。単純に考えれば、</p>
                            <p>当時の1円は現代の15000円に相当するということである（当時の米1石は、精米前の重さな気もするが）。</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "<div class=\"leading-[2] mt-4\">
                            <div class=\"mb-4\">
                                <p>【発展学習】1873年の地租改正に関して、以下の方針に従い地価に対する</p>
                                <p>地租の税率（％）を決めなさい。小数点以下は切り捨てること。</p>
                            </div>
                            <ul class=\"text-left\">
                                <li>
                                    ○ 地租改正前の考え方は次の通り。
                                    <ul class=\"pl-5 list-none text-left\">
                                        <li>・収穫量の半分が年貢（国税）で、残り半分を農民の最終利益とする。</li>
                                    </ul>
                                </li>
                                <li>
                                    ○ 地租改正後の考え方は次の通り。
                                    <ul class=\"pl-5 list-none text-left\">
                                        <li>・経費（肥料代など）は、収穫量の15%として見積もる。</li>
                                        <li>・税引前利益 = 収穫量 － 経費</li>
                                        <li>・農民の最終利益 = 税引前利益 － [<span class=\"underline\">地租</span>（国税）+ 村入費（地方税）]</li>
                                        <li>・<span class=\"underline\">地租</span> : 村入費 = 3 : 1 の割合にする。</li>
                                        <li>・<span class=\"underline\">地価</span>は、税引前利益の10倍に設定する。</li>
                                        <li>・農民の最終利益は、地租改正前と同じ金額になるようにする。</li>
                                    </ul>
                                </li>
                                <li>○ 地租改正の前後で、１石あたりの米の価格は同じものとする。</li>
                            </ul>
                        </div>
                        ",
                'a_type' => 3,
                'a' => "<p class=\"text-2xl\">3 %</p>",
                'e_type' => 3,
                'e' => "<p>【発展学習】新政府の立場になって、なぜ地租を地価の 3 % にしたのかを考えてみましょう。</p>
                        <div class=\"pl-10 text-base leading-[2]\">
                            <p class=\"text-red-500\">米の単価を 1 石あたり n 円とする。ある農民の米の収穫量を V 石とする。</p>
                            <ul class=\"text-left\">
                                <li>
                                    ○ 地租改正前の考え方は次の通り。
                                    <ul class=\"pl-5 list-none text-left\">
                                        <li>・収穫量の半分(0.5n 石)が年貢（国税）で、残り半分(0.5n 石)を農民の最終利益とする。</li>
                                        <p class=\"text-red-500\">⇒ 農民の最終利益は 0.5nV 円。・・・①</p>
                                    </ul>
                                </li>
                                <li>
                                    ○ 地租改正後の考え方は次の通り。
                                    <ul class=\"pl-5 list-none text-left\">
                                        <li>・経費（肥料代など）は、収穫量(nV 円)の15%(0.15nV 円)として見積もる。</li>
                                        <li>・税引前利益 = 収穫量 － 経費</li>
                                        <p class=\"text-red-500\">⇒ 税引前利益 = nV － 0.15nV = 0.85nV 円</p>
                                        <li>・農民の最終利益 = 税引前利益(0.85nV 円) － [<span class=\"underline\">地租</span>（国税）+ 村入費（地方税）]</li>
                                        <p class=\"text-red-500\">⇒ 地租を t 円、[地租＋村入費]を T 円とおくと、農民の最終利益 = (0.85nV － T) 円。・・・②</p>
                                        <li>・<span class=\"underline\">地租</span> : 村入費 = 3 : 1 の割合にする。</li>
                                        <p class=\"text-red-500\">⇒ 地租 : [地租＋村入費] = 3 : 4 なので、t : T = 3 : 4。・・・③</p>
                                        <li>・<span class=\"underline\">地価</span>は、税引前利益の10倍に設定する。</li>
                                        <p class=\"text-red-500\">⇒ 地価 = 税引前利益 × 10 = 0.85nV × 10 = 8.5nV 円。・・・④</p>
                                        <li>・農民の最終利益は、地租改正前と同じ金額になるようにする。</li>
                                        <p class=\"text-red-500\">⇒ ①＝②にするので、0.5nV = 0.85nV － T。よって、T = 0.35nV 円。</p>
                                        <p class=\"text-red-500\">これと③より、t : 0.35nV = 3 : 4。よって、t = (3 × 0.35nV)/4 = 0.2625 nV 円。</p>
                                        <p class=\"text-red-500\">これと④より、地価に対する地租の税率は、t / 8.5nV = 0.2625nV / 8.5nV ≒ 0.03。</p>
                                        <p class=\"text-red-500\">よって、地租は地価の 3 % となる。</p>
                                    </ul>
                                </li>
                            </ul>
                        </div>
                        ",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "☆近代の経済";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // ドント方式
    public function DHondt_method() {
        // 政党別得票数
        $vA = 6 * rand(3, 100);
        $vB = 6 * rand(3, 100);
        $vC = 6 * rand(3, 100);
        $votes = [
            'A党' => $vA,
            'B党' => $vB,
            'C党' => $vC,
        ];

        // 3人目の当選者の得票数取得
        $results = [];
        for ($i = 1; $i < 6; $i++) {
            $results[] = $vA / $i;
            $results[] = $vB / $i;
            $results[] = $vC / $i;
        }
        rsort($results);
        $thirdLargest = $results[2];

        // 各党の当選者数
        $A_selected = $B_selected = $C_selected = 0;
        for ($i = 1; $i < 6; $i++) {
            if ($vA / $i >= $thirdLargest) {
                $A_selected += 1;
            };
            if ($vB / $i >= $thirdLargest) {
                $B_selected += 1;
            };
            if ($vC / $i >= $thirdLargest) {
                $C_selected += 1;
            };
        }
        $total_selected = $A_selected + $B_selected + $C_selected;

        $td_class = "border border-gray-400 px-5 w-30";
        $table_base = "
            <table class=\"border-collapse border border-gray-400 mx-auto my-4 table-fixed\">
                <tr class=\"bg-gray-100\">
                    <td class=\"{$td_class}\"></td>
                    <td class=\"{$td_class}\">A党</td>
                    <td class=\"{$td_class}\">B党</td>
                    <td class=\"{$td_class}\">C党</td>
                </tr>
        ";

        $q_table = $table_base . "
            <tr class=\"bg-gray-100\">
                <td class=\"{$td_class}\">得票数</td>";
                foreach($votes as $key => $val) {
                    $q_table .= "<td class=\"{$td_class}\">{$val}</td>";
                }
            $q_table .= "</tr>
        </table>";

        $e_table = $table_base;
            for ($i = 1; $i < 6; $i++) { 
                $e_table .= "
                <tr class=\"bg-gray-100\">
                    <td class=\"{$td_class}\">÷ {$i}</td>";
                    foreach($votes as $key => $val) {
                        $add_class = ($val/$i >= $thirdLargest) ? "bg-green-200" : "";
                        $e_table .= "<td class=\"{$td_class} {$add_class}\">" . $val / $i . "</td>";
                    }
                $e_table .= "</tr>";
            }
            $e_table .= "</table>
        ";
        $e_add = "";
        if ($total_selected > 3) {
            $e_add = "
                <p class=\"underline\">
                    (※)稀ではあるが、本問のように同数になった場合はくじで決める（
                    <a href=\"https://laws.e-gov.go.jp/law/325AC1000000100/20230301_504AC0000000016#Mp-Ch_10-At_95\" target=\"_blank\">公職選挙法　第95条の2</a>
                ）。</p>";
        }

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "
                    <div class=\"leading-[2] mt-4\">
                        <p>衆院選で、ある比例区（定数３人）での得票数が次のようになったとする。</p>
                        <p>ドント方式により選出する場合、各党の当選者はそれぞれ何人か（電卓使用可）。</p>
                        {$q_table}
                    </div>",
                'a_type' => 3,
                'a' => "<p>A党：{$A_selected} 人、B党：{$B_selected} 人、C党：{$C_selected} 人</p>",
                'e_type' => 3,
                'e' => "
                    <div class=\"leading-[2]\">
                        <p>各党の得票数を整数（1,2,3,..）で割った値を算出し、値が大きい順に議席を割り当てる。</p>
                        <p>表で整理すると以下のようになり、<span class=\"bg-green-200\">緑色の値</span>が上位３つに該当する。</p>
                        {$e_add}
                        {$e_table}
                    </div>
                ",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "ドント方式";
        return view('workbook.unit_template', compact('unitname','question'));
    }


    /******* 高校数学 **********/
    // 単位円と三角比（数A）
    public function trigonometric_ratio() {
        // グラフ描画用
        $size = 300;    //viewportの大きさ
        $val_size = 10; //実際の座標の大きさ
        $scale = $size / $val_size; //縮尺

        // 角度（°）、角度（ラジアン）、sin、cos、tan
        $vals = [
            ["deg" => 0, "rad" => 0, "sin" => 0, "cos" => 1, "tan" => 0],
            ["deg" => 30, "rad" => "\\frac{\pi}{6}", "sin" => "\\frac{1}{\,2\,}", "cos" => "\\frac{\,\sqrt{3}\,}{\,2\,}", "tan" => "\\frac{\,1\,}{\,\sqrt{3}\,}", ],
            ["deg" => 45, "rad" => "\\frac{\pi}{4}", "sin" => "\\frac{1}{\,\sqrt{2}\,}", "cos" => "\\frac{\,1\,}{\,\sqrt{2}\,}", "tan" => 1, ],
            ["deg" => 60, "rad" => "\\frac{\pi}{3}", "sin" => "\\frac{\,\sqrt{3}\,}{\,2\,}", "cos" => "\\frac{\,1\,}{\,2\,}", "tan" => "\sqrt{3}", ],
            ["deg" => 90, "rad" => "\\frac{\pi}{2}", "sin" => 1, "cos" => 0, "tan" => "\infty", ],
            ["deg" => 120, "rad" => "\\frac{2\pi}{3}", "sin" => "\\frac{\,\sqrt{3}\,}{\,2\,}", "cos" => "-\\frac{\,1\,}{\,2\,}", "tan" => "-\sqrt{3}", ],
            ["deg" => 135, "rad" => "\\frac{3\pi}{4}", "sin" => "\\frac{1}{\,\sqrt{2}\,}", "cos" => "-\\frac{\,1\,}{\,\sqrt{2}\,}", "tan" => -1, ],
            ["deg" => 150, "rad" => "\\frac{5\pi}{6}", "sin" => "\\frac{1}{\,2\,}", "cos" => "-\\frac{\,\sqrt{3}\,}{\,2\,}", "tan" => "-\\frac{\,1\,}{\,\sqrt{3}\,}", ],
            ["deg" => 180, "rad" => "\pi", "sin" => 0, "cos" => -1, "tan" => 0, ],
            ["deg" => 210, "rad" => "\\frac{7\pi}{6}", "sin" => "-\\frac{1}{\,2\,}", "cos" => "-\\frac{\,\sqrt{3}\,}{\,2\,}", "tan" => "\\frac{\,1\,}{\,\sqrt{3}\,}", ],
            ["deg" => 225, "rad" => "\\frac{5\pi}{4}", "sin" => "-\\frac{1}{\,\sqrt{2}\,}", "cos" => "-\\frac{1}{\,\sqrt{2}\,}", "tan" => 1, ],
            ["deg" => 240, "rad" => "\\frac{4\pi}{3}", "sin" => "-\\frac{\,\sqrt{3}\,}{2}", "cos" => "-\\frac{1}{\,2\,}", "tan" => "\sqrt{3}", ],
            ["deg" => 270, "rad" => "\\frac{3\pi}{2}", "sin" => -1, "cos" => 0, "tan" => "\infty", ],
            ["deg" => 300, "rad" => "\\frac{5\pi}{3}", "sin" => "-\\frac{\,\sqrt{3}\,}{2}", "cos" => "\\frac{1}{\,2\,}", "tan" => "-\sqrt{3}", ],
            ["deg" => 315, "rad" => "\\frac{7\pi}{4}", "sin" => "-\\frac{1}{\,\sqrt{2}\,}", "cos" => "\\frac{1}{\,\sqrt{2}\,}", "tan" => -1, ],
            ["deg" => 330, "rad" => "\\frac{11\pi}{6}", "sin" => "-\\frac{1}{\,2\,}", "cos" => "\\frac{\,\sqrt{3}\,}{\,2\,}", "tan" => "-\\frac{\,1\,}{\,\sqrt{3}\,}", ],
        ];
        $idx = rand(0,count($vals)-1);
        $val = $vals[$idx];
        $a = $val['deg'];

        $theta = 2 * M_PI * $a / 360;   // 中心角（ラジアン）
        // $ratio = $this->simplify_fraction($a, 360);

        // プロット用
        $pr = 0.8 * $size / 2;
        $px = $pr * cos($theta);
        $py = -$pr * sin($theta);   // svg の y 座標は下が正なので、-1 をかけておく。

        // 座標の表示場所
        $posi_text = ['x' => $px, 'y' => $py ];
        // if ($a > 0) {
        //     if ($a >= 1) {
        //         $posi_text = ['x' => ($a_denominator + 0.5)*$scale, 'y' => -($py - 0.5) * $scale ];
        //     // 0 < a < 1
        //     } else {
        //         $posi_text = ['x' => ($a_denominator - 2)*$scale, 'y' => -($py + 0.5) * $scale ];
        //     }
        // // a < 0
        // } else {
        //     if ($a <= -1) {
        //         $posi_text = ['x' => ($a_denominator + 0.5)*$scale, 'y' => -($py - 0.5) * $scale ];
        //     // -1 < a < 0
        //     } else {
        //         $posi_text = ['x' => ($a_denominator - 2)*$scale, 'y' => -($py - 1.5) * $scale ];
        //     }
        // }

        // プロット用パラメータ
        $w_full = $size;
        $w_half = $size / 2;

        $plot_par_e = [
            'w_full' => $w_full,
            'w_half' => $w_half,
        ];

        $plot_con_e = "";
        // 座標軸を作成
        for ($i = -$val_size/2; $i <= $val_size/2; $i++) {
            $plot_con_e .= "<line x1=\"" . -$w_half . "\" y1=\"" . $i*$scale . "\" x2 =\"" . $w_half . "\" y2=\"" . $i*$scale . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
            $plot_con_e .= "<line x1=\"" . $i*$scale . "\" y1=\"" . -$w_half . "\" x2=\"" . $i*$scale . "\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
        }

        $plot_con_e .= "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <marker id=\"arrow2\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"4\" markerHeight=\"4\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"blue\"/>
                </marker>
            </defs>
            <!-- x軸とy軸を作成 -->
            <line x1=\"" . -$w_half . "\" y1=\"0\" x2 =\"" . $w_half*0.95 . "\" y2=\"0\" stroke=\"black\" stroke-width=\"2\" marker-end=\"url(#arrow)\"/>
            <line x1=\"0\" y1=\"" . -$w_half*0.95 . "\" x2=\"0\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"2\" marker-start=\"url(#arrow)\"/>
            <!-- 背景の単位円 -->
            <circle cx=\"0\" cy=\"0\" r=\"{$pr}\" fill-opacity=\"0.1\"/>
            <!-- 点P -->
            <!-- <circle cx=\"{$px}\" cy=\"{$py}\" r=\"3\" fill=\"red\"/> -->
            <!-- M 始点(x y) L 孤の描き始めの点(x y) A (半径 半径), x軸回転度数, 0, 0, 孤の終点(x y) Z -->
            <path d=\"M 0 0 L {$px} 0 L {$px} {$py} Z\" fill=\"#00FF00A0\" stroke=\"black\" stroke-width=\"1\" />
            <path d=\"M {$px} 0 L {$px} {$py}\" stroke=\"blue\" stroke-width=\"4\" />
            <path d=\"M 0 0 L {$px} 0\" stroke=\"red\" stroke-width=\"4\" />
            <!--<text x=\"" . $posi_text['x'] . "\" y=\"" . $posi_text['y'] . "\" font-weight=\"bold\" font-size=\"22\" fill=\"red\" >
                ({$px},{$py})
            </text>-->           
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 2,
                'q' => "\\sin {$val['deg']}^{\\circ}\, の値を答えなさい。",
                'a_type' => 2,
                'a' => "{$val['sin']}",
                'e_type' => 6,
                'e' => "<p>下図の単位円（半径 1 の円）で、青線の長さに該当する。</p>
                        ",
            ],
            [
                'q_type' => 2,
                'q' => "\\cos {$val['deg']}^{\\circ}\, の値を答えなさい。",
                'a_type' => 2,
                'a' => "{$val['cos']}",
                'e_type' => 6,
                'e' => "<p>下図の単位円（半径 1 の円）で、赤線の長さに該当する。</p>
                        ",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "三角比（数A）";
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    }

    // 三角比の公式（数A）
    public function trigonometric_ratio_relation() {
        // グラフ描画用
        $size = 200;    //viewportの大きさ
        $val_size = 10; //実際の座標の大きさ
        $scale = $size / $val_size; //縮尺

        // 角度（°）、角度（ラジアン）、sin、cos、tan
        $vals = [
            ["deg" => 30, "rad" => "\\frac{\pi}{6}", "sin" => "\\frac{1}{\,2\,}", "cos" => "\\frac{\,\sqrt{3}\,}{\,2\,}", "tan" => "\\frac{\,1\,}{\,\sqrt{3}\,}", ],
        ];
        $idx = rand(0,count($vals)-1);
        $val = $vals[$idx];
        $a = $val['deg'];

        $theta = 2 * M_PI * $a / 360;   // 中心角（ラジアン）

        // プロット用
        $ur = 0.2 * $size / 2;
        $ux = $ur * cos($theta);
        $uy = $ur * sin($theta);   // svg の y 座標は下が正なので、-1 をかけておく。
        $pr = 0.8 * $size / 2;
        $px = $pr * cos($theta);
        $py = $pr * sin($theta);
        $qx = $pr * sin($theta);
        $qy = $pr * cos($theta);
        $sx = $pr * -cos($theta);
        $sy = $pr * sin($theta);
        $tx = $pr * -sin($theta);
        $ty = $pr * cos($theta);

        // 座標の表示場所
        $posi_text = ['x' => $px, 'y' => $py ];

        // プロット用パラメータ
        $w_full = $size;
        $w_half = $size / 2;

        $plot_par_e = [
            'vb_width' => $size * 4,
            'vb_height' => $size,
            'vb_xfrom' => -$size / 2,
            'vb_yfrom' => -$size / 2,
        ];

        $plot_con_e = "
            <!-- 座標軸先端の矢印を定義 -->
            <defs>
                <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
                </marker>
                <marker id=\"arrow2\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
                    markerWidth=\"4\" markerHeight=\"4\" orient=\"auto-start-reverse\">
                    <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"blue\"/>
                </marker>
                <!-- 単位円 -->
                <g id=\"unicircle\">
                    <!-- x軸とy軸を作成 -->
                    <line x1=\"" . -$w_half . "\" y1=\"0\" x2 =\"" . $w_half*0.95 . "\" y2=\"0\" stroke=\"black\" stroke-width=\"2\" marker-end=\"url(#arrow)\"/>
                    <line x1=\"0\" y1=\"" . -$w_half*0.95 . "\" x2=\"0\" y2=\"" . $w_half . "\" stroke=\"black\" stroke-width=\"2\" marker-start=\"url(#arrow)\"/>
                    <!-- 背景の単位円 -->
                    <circle cx=\"0\" cy=\"0\" r=\"{$pr}\" fill-opacity=\"0.1\"/>
                </g>
            </defs>
            <!-- 単位円（基準） -->
            <use href=\"#unicircle\" x=\"" . 0 . "\" y=\"" . 0 . "\"/>
            <!-- M 始点(x y) L 孤の描き始めの点(x y) A (半径 半径), x軸回転度数, 0, 0, 孤の終点(x y) Z -->
            <path d=\"M 0 0 L {$px} 0 L {$px} " . -$py . " Z\" fill=\"none\" stroke=\"black\" stroke-width=\"1\" />
            <path d=\"M {$px} 0 L {$px} " . -$py . "\" stroke=\"blue\" stroke-width=\"4\" />
            <path d=\"M 0 0 L {$px} 0\" stroke=\"red\" stroke-width=\"4\" />
            <path d=\"M 0 0 L {$ur} 0 A {$ur} {$ur}, 0, 0, 0, {$ux} " . -$uy . " Z\" fill=\"black\" stroke=\"black\" stroke-width=\"1\" />
            <text x=\"" . $ux * 1.4 . "\" y=\"" . -$uy * (1/3) . "\" font-size=\"16\" fill=\"black\" >θ</text>
            <!-- 単位円（１） -->
            <use href=\"#unicircle\" x=\"" . $size . "\" y=\"" . 0 . "\"/>
            <path d=\"M {$size} 0 L " . $size + $py . " 0 L " . $size + $py . " " . -$px . " Z\" fill=\"none\" stroke=\"black\" stroke-width=\"1\" />
            <path d=\"M " . $size + $py . " 0 L " . $size + $py . " " . -$px . "\" stroke=\"red\" stroke-width=\"4\" />
            <path d=\"M {$size} 0 L " . $size + $py . " 0\" stroke=\"blue\" stroke-width=\"4\" />
            <path d=\"M {$size} 0 L " . $size + $ur . " 0 A {$ur} {$ur}, 0, 0, 0, " . $size + $uy. " " . -$ux . " Z\" fill=\"none\" stroke=\"black\" stroke-width=\"1\" />
            <text x=\"" . $size + $ux . "\" y=\"" . -$uy . "\" font-size=\"16\" fill=\"black\" >90°－θ</text>
            <path d=\"M " . $size + $py . " " . -$px . " L " . $size + $py - $uy . " " . -($px - $ux) . " A {$ur} {$ur}, 0, 0, 0, " . $size + $py . " " . -($px - $ur) . " Z\" fill=\"black\" stroke=\"black\" stroke-width=\"1\" />
            <!-- 単位円（２） -->
            <use href=\"#unicircle\" x=\"" . $size * 2 . "\" y=\"" . 0 . "\"/>
            <path d=\"M " . $size * 2 . " 0 L " . $size * 2 - $py . " 0 L " . $size * 2 - $py . " " . -$px . " Z\" fill=\"none\" stroke=\"black\" stroke-width=\"1\" />
            <path d=\"M " . $size * 2 - $py . " 0 L " . $size * 2 - $py . " " . -$px . "\" stroke=\"red\" stroke-width=\"4\" />
            <path d=\"M " . $size * 2 . " 0 L " . $size * 2 - $py . " 0\" stroke=\"blue\" stroke-width=\"4\" />
            <path d=\"M " . $size * 2 . " 0 L " . $size * 2 + $ur . " 0 A {$ur} {$ur}, 0, 0, 0, " . $size * 2 - $uy. " " . -$ux . " Z\" fill=\"none\" stroke=\"black\" stroke-width=\"1\" />
            <text x=\"" . $size * 2 + $ux . "\" y=\"" . -$uy . "\" font-size=\"16\" fill=\"black\" >90°＋θ</text>
            <path d=\"M " . $size * 2 - $py . " " . -$px . " L " . $size * 2 - $py . " " . -($px - $ur) . " A {$ur} {$ur}, 0, 0, 0, " . $size * 2 - $py + $uy . " " . -($px - $ux) . " Z\" fill=\"black\" stroke=\"black\" stroke-width=\"1\" />
            <!-- 単位円（３） -->
            <use href=\"#unicircle\" x=\"" . $size * 3 . "\" y=\"" . 0 . "\"/>
            <path d=\"M " . $size * 3 . " 0 L " . $size * 3 - $px . " 0 L " . $size * 3 - $px . " " . -$py . " Z\" fill=\"none\" stroke=\"black\" stroke-width=\"1\" />
            <path d=\"M " . $size * 3 - $px . " 0 L " . $size * 3 - $px . " " . -$py . "\" stroke=\"blue\" stroke-width=\"4\" />
            <path d=\"M " . $size * 3 . " 0 L " . $size * 3 - $px . " 0\" stroke=\"red\" stroke-width=\"4\" />
            <path d=\"M " . $size * 3 . " 0 L " . $size * 3 + $ur . " 0 A {$ur} {$ur}, 0, 0, 0, " . $size * 3 - $ux. " " . -$uy . " Z\" fill=\"none\" stroke=\"black\" stroke-width=\"1\" />
            <text x=\"" . $size * 3 + $ux . "\" y=\"" . -$uy . "\" font-size=\"16\" fill=\"black\" >180°－θ</text>
            <path d=\"M " . $size * 3 . " " . 0 . " L " . $size * 3 - $ux . " " . -$uy . " A {$ur} {$ur}, 0, 0, 0, " . $size * 3 - $ur . " " . 0 . " Z\" fill=\"black\" stroke=\"black\" stroke-width=\"1\" />
        ";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "\(\\sin (90^{\\circ} - \\theta)\) を、\(\\sin \\theta,\,\\cos \\theta,\,\\tan \\theta\) のみで表しなさい。",
                'a_type' => 2,
                'a' => "\\cos \\theta",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2]\">
                            <p><span class=\"text-red-500\">\(\\sin (90^{\\circ} - \\theta) = \\cos \\theta\)</span></p>
                            <p>下図の三角形はすべて合同で、同じ色の辺の長さは同じである。</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "\(\\cos (90^{\\circ} - \\theta)\) を、\(\\sin \\theta,\,\\cos \\theta,\,\\tan \\theta\) のみで表しなさい。",
                'a_type' => 2,
                'a' => "\\sin \\theta",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2]\">
                            <p><span class=\"text-blue-600\">\(\\cos (90^{\\circ} - \\theta) = \\sin \\theta\)</span></p>
                            <p>下図の三角形はすべて合同で、同じ色の辺の長さは同じである。</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "\(\\tan (90^{\\circ} - \\theta)\) を、\(\\sin \\theta,\,\\cos \\theta,\,\\tan \\theta\) のみで表しなさい。",
                'a_type' => 2,
                'a' => "\\frac{1}{\,\\tan \\theta \,}",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2]\">
                            <p>\(\displaystyle
                                \\tan (90^{\\circ} - \\theta)
                                = \\frac{\,\\sin (90^{\\circ} - \\theta)\,}{\,\\cos (90^{\\circ} - \\theta)\,}
                                = \\frac{\,\\cos \\theta\,}{\,\\sin \\theta\,}
                                = \\frac{1}{\,\\tan \\theta \,}
                            \)</p>
                            <p>下図の三角形はすべて合同で、同じ色の辺の長さは同じである。</p>
                            <p>\(\\tan \\theta\) は傾きを表すので、単位円で (\(y\) の増分 / \(x\) の増分) を考えてみるとよい。</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "\(\\sin (90^{\\circ} + \\theta)\) を、\(\\sin \\theta,\,\\cos \\theta,\,\\tan \\theta\) のみで表しなさい。",
                'a_type' => 2,
                'a' => "\\cos \\theta",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2]\">
                            <p><span class=\"text-red-500\">\(\\sin (90^{\\circ} + \\theta) = \\cos \\theta\)</span></p>
                            <p>下図の三角形はすべて合同で、同じ色の辺の長さは同じである。</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "\(\\cos (90^{\\circ} + \\theta)\) を、\(\\sin \\theta,\,\\cos \\theta,\,\\tan \\theta\) のみで表しなさい。",
                'a_type' => 2,
                'a' => "-\\sin \\theta",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2]\">
                            <p><span class=\"text-blue-600\">\(\\cos (90^{\\circ} + \\theta) = -\\sin \\theta\)</span></p>
                            <p>下図の三角形はすべて合同で、同じ色の辺の長さは同じである。</p>
                            <p>大きさは同じだが、符号が変わることが図から判断できる。</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "\(\\tan (90^{\\circ} + \\theta)\) を、\(\\sin \\theta,\,\\cos \\theta,\,\\tan \\theta\) のみで表しなさい。",
                'a_type' => 2,
                'a' => "-\\frac{1}{\,\\tan \\theta \,}",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2]\">
                            <p>\(\displaystyle
                                \\tan (90^{\\circ} + \\theta)
                                = \\frac{\,\\sin (90^{\\circ} + \\theta)\,}{\,\\cos (90^{\\circ} + \\theta)\,}
                                = \\frac{\,\\cos \\theta\,}{\,-\\sin \\theta\,}
                                = -\\frac{1}{\,\\tan \\theta \,}
                            \)</p>
                            <p>下図の三角形はすべて合同で、同じ色の辺の長さは同じである。</p>
                            <p>\(\\tan \\theta\) は傾きを表すので、単位円で (\(y\) の増分 / \(x\) の増分) を考えてみるとよい。</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "\(\\sin (180^{\\circ} - \\theta)\) を、\(\\sin \\theta,\,\\cos \\theta,\,\\tan \\theta\) のみで表しなさい。",
                'a_type' => 2,
                'a' => "\\sin \\theta",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2]\">
                            <p><span class=\"text-blue-600\">\(\\sin (180^{\\circ} - \\theta) = \\sin \\theta\)</span></p>
                            <p>下図の三角形はすべて合同で、同じ色の辺の長さは同じである。</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "\(\\cos (180^{\\circ} - \\theta)\) を、\(\\sin \\theta,\,\\cos \\theta,\,\\tan \\theta\) のみで表しなさい。",
                'a_type' => 2,
                'a' => "-\\cos \\theta",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2]\">
                            <p><span class=\"text-red-500\">\(\\cos (180^{\\circ} - \\theta) = -\\cos \\theta\)</span></p>
                            <p>下図の三角形はすべて合同で、同じ色の辺の長さは同じである。</p>
                            <p>大きさは同じだが、符号が変わることが図から判断できる。</p>
                        </div>",
            ],
            [
                'q_type' => 3,
                'q' => "\(\\tan (180^{\\circ} - \\theta)\) を、\(\\sin \\theta,\,\\cos \\theta,\,\\tan \\theta\) のみで表しなさい。",
                'a_type' => 2,
                'a' => "-\\tan \\theta",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2]\">
                            <p>\(\displaystyle
                                \\tan (180^{\\circ} - \\theta)
                                = \\frac{\,\\sin (180^{\\circ} - \\theta)\,}{\,\\cos (180^{\\circ} - \\theta)\,}
                                = \\frac{\,\\sin \\theta\,}{\,-\\cos \\theta\,}
                                = -\\tan \\theta
                            \)</p>
                            <p>下図の三角形はすべて合同で、同じ色の辺の長さは同じである。</p>
                            <p>\(\\tan \\theta\) は傾きを表すので、単位円で (\(y\) の増分 / \(x\) の増分) を考えてみるとよい。</p>
                        </div>",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "三角比の公式（数A）";
        return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    }

    // 三角形の五心
    public function h_math_triangle_centers() {
        $unitname = "三角形の五心";
        $result = $this->get_h_math_triangle_centers();
        $question = $result['question'];
        $plot_par_q = $result['plot_par_q'];
        $plot_con_q = $result['plot_con_q'];
        $plot_par_e = $result['plot_par_e'];
        $plot_con_e = $result['plot_con_e'];
        return view('workbook.unit_template', compact('unitname','question','plot_par_q','plot_con_q','plot_par_e','plot_con_e'));
    }
    public function get_h_math_triangle_centers() {
        // グラフ描画用
        $size = 400;    //viewportの大きさ（仮）
        $margin = 40;
        $vb_width = $size;
        $vb_height = $size;
        
        // 変数
        $R = rand(1, 10);   // 外接円の半径
        $a1 = 10 + 2 * rand(0, 20);    // BOとBCのなす角（10～40°⇒ラジアン）
        $a2 = $a1 + 2 * rand(10, 40);    // x軸とOAのなす角（$a1 + 20～80°⇒ラジアン）
        $theta1 = 2 * M_PI * $a1/360;    // BOとBCのなす角（20～60°⇒ラジアン）
        $theta2 = 2 * M_PI * $a2/360;    // x軸とOAのなす角（20～60°⇒ラジアン）
        $scale = ($size - 2 * $margin) / (2 * $R); // x=1 に相当する描画エリアでの単位長
        $S_ABC = 2 * rand(1, 10);   // △ABCの面積

        // 導出される値
        $S_BGM_str = $this->fracnum_to_str($S_ABC, 6, "", 1);
        $angle_ACB = 90 - ($a2 - $a1) / 2;

        /****** 各頂点の座標 *****/
        $Ox = $R * cos($theta1) * $scale;   // 外接円の中心
        $Oy = -$R * sin($theta1) * $scale;
        $Ax = $Ox + $R * cos($theta2) * $scale;
        $Ay = $Oy -$R * sin($theta2) * $scale;
        $Bx = 0;
        $By = 0;
        $Cx = $Ox * 2;
        $Cy = 0;

        $Lx = $Ax / 2;  // ABの中点
        $Ly = $Ay / 2;
        $Mx = $Cx / 2;  // BCの中点
        $My = 0;
        $Nx = ($Ax + $Cx) / 2;  // ACの中点
        $Ny = $Ay / 2;

        $Gx = $Nx * (2/3);  // 重心
        $Gy = $Ay * (1/3);

        $HAx = $Ax; // Aからの垂線とBCの交点
        $HAy = 0;
        $HGx = $Gx; // Gからの垂線とBCの交点
        $HGy = 0;

        // 各辺の長さ
        $a = $Cx;   // プロット用
        $b = sqrt(pow($Cx - $Ax, 2) + pow($Ay, 2));
        $c = sqrt($Ax**2 + $Ay**2);

        // 内心
        $Ix = ($a * $Ax + $b * $Bx + $c * $Cx)/($a + $b + $c);
        $Iy = ($a * $Ay + $b * $By + $c * $Cy)/($a + $b + $c);
        $r = abs($Iy);   // 内接円の半径
        $Dx = ($Ay**2 * $Cx + $Iy * $Ay * ($Ax - $Cx) + ($Ax - $Cx)**2 * $Ix) / ($Ay**2 + ($Ax - $Cx)**2);    // 内心から各辺への垂線との交点
        $Dy = $Dx * $Ay /($Ax - $Cx) - $Ay * $Cx / ($Ax - $Cx);
        $Ex = $Ax * ($Ay * $Iy + $Ax * $Ix) / ($Ax**2 + $Ay**2);
        $Ey = ($Ay/$Ax) * $Ex;
        $Fx = $Ix;
        $Fy = 0;

        // 内心の計算用（近似値）
        // $a_val = round($a / $scale);
        // $b_val = round($b / $scale);
        // $c_val = round($c / $scale);
        // $r_val = round($r / $scale);
            $a_val = round(2 * $a / $scale);
            $b_val = round(2 * $b / $scale);
            $c_val = round(2 * $c / $scale);
            $r_val = round(2 * $r / $scale);
            $gcd = $this->gcd($this->gcd($this->gcd($a_val, $b_val), $c_val), $r_val);
            $a_val /= $gcd;
            $b_val /= $gcd;
            $c_val /= $gcd;
            $r_val /= $gcd;
            $perimeter_val = round(($a_val + $b_val + $c_val));
        $r_eff_str = $this->fracnum_to_str($perimeter_val, 2, "\,r", 1);
        // $r_val = $this->fracnum_to_str(2 * $S_ABC_I, $a_val + $b_val + $c_val, "", 1);
        $S_ABC_I = $this->fracnum_to_str($r_val * ($perimeter_val), 2, "", 1);
        

        // 角度の記号用
        $ur = $Cx / 14; // 記号の半径
        // $ur = $R * 10;
        // $uAy = $Ay / $scale;
        // $urx = $ur * cos($theta);
        // $ury = $ur * sin($theta);


        $vb_xfrom = $Ox - $R * $scale - $margin;
        $vb_width = 2 * ($R * $scale + $margin);
        $vb_yfrom = ($Oy - $R * $scale) - $margin;
        $vb_height = 2 * ($R * $scale + $margin);
        
        $plot_par_q = $plot_par_e = [
            'vb_width' => $vb_width,
            'vb_height' => $vb_height,
            'vb_xfrom' => $vb_xfrom,
            'vb_yfrom' => $vb_yfrom,
        ];

        // 共通の三角形
        $plot_base = "
            <!-- 三角形 -->
            <path d=\"M{$Ax} {$Ay} L {$Bx} {$By} L {$Cx} {$Cy} Z\" fill=\"none\" stroke=\"black\" stroke-width=\"2\" />
            <!-- 頂点 -->
            <text x=\"" . $Ax - 5 . "\" y=\"" . $Ay - 5 . "\" font-weight=\"bold\" font-size=\"18\">A</text>
            <text x=\"" . $Bx - 5 . "\" y=\"" . $By + 20 . "\" font-weight=\"bold\" font-size=\"18\">B</text>
            <text x=\"" . $Cx - 5 . "\" y=\"" . $Cy + 20 . "\" font-weight=\"bold\" font-size=\"18\">C</text>
            ";

        // 重心を加えた図
        $plot_G = $plot_base;
        $plot_G .= "
            <!-- 頂点 -->
            <text x=\"" . $Mx - 5 . "\" y=\"" . $My + 20 . "\" font-weight=\"bold\" font-size=\"18\">M</text>
            <text x=\"" . $Nx + 5 . "\" y=\"" . $Ny . "\" font-weight=\"bold\" font-size=\"18\">N</text>
            <text x=\"" . $Gx - 15 . "\" y=\"" . $Gy - 5 . "\" font-weight=\"bold\" font-size=\"18\">G</text>
            <!-- 補助線 -->
            <line x1=\"{$Ax}\" y1=\"{$Ay}\" x2=\"{$Mx}\" y2=\"{$My}\" stroke=\"black\" stroke-width=\"1\" />
            <line x1=\"{$Bx}\" y1=\"{$By}\" x2=\"{$Nx}\" y2=\"{$Ny}\" stroke=\"black\" stroke-width=\"1\" />
        ";
        $plot_e1 = $plot_G . "
            <!-- 頂点 -->
            <text x=\"" . $HAx - 5 . "\" y=\"" . $HAy + 20 . "\" font-weight=\"bold\" font-size=\"18\" class=\"fill-blue-500\">
                H<tspan baseline-shift=\"sub\" font-size=\"70%\" dy=\"-3\">A</tspan>
            </text>
            <text x=\"" . $HGx - 5 . "\" y=\"" . $HGy + 20 . "\" font-weight=\"bold\" font-size=\"18\" class=\"fill-blue-500\">
                H<tspan baseline-shift=\"sub\" font-size=\"70%\" dy=\"-3\">G</tspan>
            </text>
            <!-- 補助線 -->
            <line x1=\"{$Ax}\" y1=\"{$Ay}\" x2=\"{$HAx}\" y2=\"{$HAy}\" stroke=\"blue\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
            <line x1=\"{$Gx}\" y1=\"{$Gy}\" x2=\"{$HGx}\" y2=\"{$HGy}\" stroke=\"blue\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
            <line x1=\"{$Cx}\" y1=\"{$Cy}\" x2=\"{$HAx}\" y2=\"{$HAy}\" stroke=\"blue\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
        ";

        // 外心を加えた図
        $plot_O = $plot_base;
        $plot_O .= "
            <!-- 頂点 -->
            <text x=\"" . $Ox + 5 . "\" y=\"" . $Oy + 10 . "\" font-weight=\"bold\" font-size=\"18\">O</text>
            <!-- 補助線 -->
            <line x1=\"{$Ox}\" y1=\"{$Oy}\" x2=\"{$Ax}\" y2=\"{$Ay}\" stroke=\"black\" stroke-width=\"1\" />
            <line x1=\"{$Ox}\" y1=\"{$Oy}\" x2=\"{$Bx}\" y2=\"{$By}\" stroke=\"black\" stroke-width=\"1\" />
            <!-- 角度 -->
            <path d=\"M " . $Cx -$ur * cos(2 * M_PI * $angle_ACB / 360) . " " . -$ur * sin(2 * M_PI * $angle_ACB / 360) . " A {$ur} {$ur}, 0, 0, 0, " . $Cx - $ur . " 0\" fill=\"transparent\" stroke=\"black\" stroke-width=\"2\" />   
            <text x=\"" . $Cx - 2.5 * $ur . "\" y=\"" . -$ur / 2 . "\" font-weight=\"bold\" font-size=\"18\">{$angle_ACB}°</text>
            <path d=\"M {$Bx} {$By} L " . $ur * cos($theta1) . " " . -$ur * sin($theta1) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $ur * cos(($theta1 + $theta2)/ 2) . " " . $ur * -sin(($theta1 + $theta2)/ 2) . " Z\" 
                fill=\"blue\" fill-opacity=\"0.4\"/>   
        ";
        $plot_e2 = $plot_O . "
            <!-- 外接円 -->
            <circle cx=\"{$Ox}\" cy=\"{$Oy}\" r=\"" . $R * $scale . "\" fill=\"none\" stroke=\"black\" stroke-width=\"1\" />                
            <!-- 角度 -->
            <path d=\"M " . $Ox + $ur * cos($theta2) . " " . $Oy - $ur * sin($theta2) . " 
                A {$ur} {$ur}, 0, 0, 0, " . $Ox - $ur * cos($theta1) . " " . $Oy + $ur * sin($theta1) . "\" 
                fill=\"transparent\" stroke=\"black\" stroke-width=\"2\" />   
            <text x=\"" . $Ox - 2.5 * $ur . "\" y=\"" . $Oy - $ur / 2 . "\" font-weight=\"bold\" font-size=\"18\">" . $angle_ACB * 2 . "°</text>
        ";

        // 内心を加えた図
        $plot_I = $plot_base;
        $plot_I .= "
            <!-- 内接円 -->
            <circle cx=\"{$Ix}\" cy=\"{$Iy}\" r=\"" . $r . "\" fill=\"none\" stroke=\"black\" stroke-width=\"1\" />                
            <circle cx=\"{$Ix}\" cy=\"{$Iy}\" r=\"2\" fill=\"black\" stroke=\"black\" stroke-width=\"1\" />                
        ";
        $plot_e3 = $plot_I . "
            <!-- 頂点 -->
            <text x=\"" . $Ix + 5 . "\" y=\"" . $Iy + 10 . "\" font-weight=\"bold\" font-size=\"18\">I</text>
            <text x=\"" . $Dx + 10 . "\" y=\"" . $Dy + 5 . "\" font-weight=\"bold\" font-size=\"18\">D</text>
            <text x=\"" . $Ex - 15 . "\" y=\"" . $Ey - 10 . "\" font-weight=\"bold\" font-size=\"18\">E</text>
            <text x=\"" . $Fx - 5 . "\" y=\"" . $Fy + 20 . "\" font-weight=\"bold\" font-size=\"18\">F</text>
            <!-- 補助線 -->
            <line x1=\"{$Ix}\" y1=\"{$Iy}\" x2=\"{$Ax}\" y2=\"{$Ay}\" stroke=\"black\" stroke-width=\"1\" />
            <line x1=\"{$Ix}\" y1=\"{$Iy}\" x2=\"{$Bx}\" y2=\"{$By}\" stroke=\"black\" stroke-width=\"1\" />
            <line x1=\"{$Ix}\" y1=\"{$Iy}\" x2=\"{$Cx}\" y2=\"{$Cy}\" stroke=\"black\" stroke-width=\"1\" />
            <line x1=\"{$Ix}\" y1=\"{$Iy}\" x2=\"{$Cx}\" y2=\"{$Cy}\" stroke=\"black\" stroke-width=\"1\" />
            <line x1=\"{$Ix}\" y1=\"{$Iy}\" x2=\"{$Dx}\" y2=\"{$Dy}\" stroke=\"blue\" stroke-width=\"2\" />
            <line x1=\"{$Ix}\" y1=\"{$Iy}\" x2=\"{$Ex}\" y2=\"{$Ey}\" stroke=\"red\" stroke-width=\"2\" />
            <line x1=\"{$Ix}\" y1=\"{$Iy}\" x2=\"{$Fx}\" y2=\"{$Fy}\" stroke=\"green\" stroke-width=\"2\" />
            <!-- 三角形 -->
            <path d=\"M{$Ax} {$Ay} L {$Ix} {$Iy} L {$Cx} {$Cy} Z\" fill=\"blue\" fill-opacity=\"0.2\"/>
            <path d=\"M{$Ax} {$Ay} L {$Ix} {$Iy} L {$Bx} {$By} Z\" fill=\"red\" fill-opacity=\"0.2\"/>
            <path d=\"M{$Bx} {$By} L {$Ix} {$Iy} L {$Cx} {$Cy} Z\" fill=\"green\" fill-opacity=\"0.2\"/>
        ";
        // $plot_e = $plot_base .= "
        //     <!-- 頂点 -->
            // <text x=\"" . $Lx - 10 . "\" y=\"" . $Ly - 5 . "\" font-weight=\"bold\" font-size=\"18\">L</text>
        //     <!-- 補助線 -->
        //     <line x1=\"{$Ox}\" y1=\"{$Oy}\" x2=\"{$Cx}\" y2=\"{$Cy}\" stroke=\"black\" stroke-width=\"1\" />
        // ";
            // <!-- 三角形 -->
            // <path d=\"M {$Ox} {$Oy} L {$Ax} {$Ay} L {$Bx} {$By} Z\" fill=\"blue\" fill-opacity=\"0.2\"/>
            // <path d=\"M {$Cx} {$Cy} L {$Ax} {$Ay} L {$Bx} {$By} Z\" fill=\"none\" stroke=\"red\" stroke-width=\"2\" />
            // <!-- 比率 -->
            // <path d=\"M{$Ax},{$Ay} Q{$Q_ABx},{$Q_ABy} {$Bx},{$By}\" stroke=\"black\" stroke-width=\"1\" fill=\"none\" stroke-dasharray=\"4\"/>
            // <circle cx=\"" . $T_ABx . "\" cy=\"" . $T_ABy . "\" r=\"14\" fill=\"white\" stroke=\"black\" stroke-width=\"1\" />
            // <text x=\"" . $T_ABx - 7 . "\" y=\"" . $T_ABy + 5 . "\" font-weight=\"bold\" font-size=\"18\">{$m_add_n}</text>
            // <path d=\"M{$Dx},{$Dy} Q{$Q_DPx},{$Q_DPy} {$Px},{$Py}\" stroke=\"black\" stroke-width=\"1\" fill=\"none\" stroke-dasharray=\"4\"/>
            // <circle cx=\"" . $T_DPx . "\" cy=\"" . $T_DPy . "\" r=\"14\" fill=\"white\" stroke=\"black\" stroke-width=\"1\" />
            // <text x=\"" . $T_DPx - 7 . "\" y=\"" . $T_DPy + 5 . "\" font-weight=\"bold\" font-size=\"18\">{$m}</text>
            // <path d=\"M{$Px},{$Py} Q{$Q_PCx},{$Q_PCy} {$Cx},{$Cy}\" stroke=\"black\" stroke-width=\"1\" fill=\"none\" stroke-dasharray=\"4\"/>
            // <circle cx=\"" . $T_PCx . "\" cy=\"" . $T_PCy . "\" r=\"14\" fill=\"white\" stroke=\"black\" stroke-width=\"1\" />
            // <text x=\"" . $T_PCx - 7 . "\" y=\"" . $T_PCy + 5 . "\" font-weight=\"bold\" font-size=\"18\">{$n}</text>
            // <!-- 同じ角度の印 -->
            // <circle cx=\"" . $Ax + 4 . "\" cy=\"" . $Ay + 16 . "\" r=\"3\" fill=\"none\" stroke=\"black\" stroke-width=\"1.5\" />
            // <circle cx=\"" . $Gx + 4 . "\" cy=\"" . $Gy + 16 . "\" r=\"3\" fill=\"none\" stroke=\"black\" stroke-width=\"1.5\" />
            // <circle cx=\"" . $Cx . "\" cy=\"" . $Cy - 16 . "\" r=\"3\" fill=\"none\" stroke=\"black\" stroke-width=\"1.5\" />
            // <circle cx=\"" . $Bx + 20 . "\" cy=\"" . $By - 20 . "\" r=\"3\" fill=\"black\" stroke=\"black\" stroke-width=\"1.5\" />
            // <circle cx=\"" . $Px - 20 . "\" cy=\"" . $Py + 20 . "\" r=\"3\" fill=\"black\" stroke=\"black\" stroke-width=\"1.5\" />
            // <path d=\"M {$ur} 0 A {$ur} {$ur}, 0, 0, 0, {$urx} " . -$ury . "\" fill=\"transparent\" stroke=\"red\" stroke-width=\"2\" />   
            // <path d=\"M " . $Fx + $ur . " 0 A {$ur} {$ur}, 0, 0, 0, " . $Fx + $urx . " " . -$ury . "\" fill=\"transparent\" stroke=\"red\" stroke-width=\"2\" />   

            // <!-- 補助線追加 -->
            // <line x1=\"{$Cx}\" y1=\"{$Cy}\" x2=\"{$Ax}\" y2=\"{$Ay}\" stroke=\"red\" stroke-width=\"1\" stroke-dasharray=\"4\"/>
            // <!-- 頂点追加 -->
            // <text x=\"" . $Ax - 5 . "\" y=\"" . $Ay - 5 . "\" font-weight=\"bold\" font-size=\"18\">A</text>

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2]\">
                            <p>下図の △ABC の面積が {$S_ABC} cm\(^2\) のとき、△BGM の面積を求めよ。</p>
                            <p>ただし、点 G は △ABC の重心、点 M は直線 AG と BC の交点である。</p>
                        </div>",
                'a_type' => 2,
                'a' => $S_BGM_str . "\,\mathrm{cm}^2",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>各頂点から重心を通るように伸ばした直線は、対辺を２等分する。よって、BM : MC = 1 : 1。</p>
                            <p>また、重心の性質より、AG : GM = 2 : 1 である。すると、△ABC と △BGM を比べたときに</p>
                            <p>底辺の比は BC : BM = 2 : 1、高さの比は AM : GM = 3 : 1(※)。よって、</p>
                            $$ \\triangle \mathrm{BGM}
                                = \\triangle \mathrm{ABC} \\times \\frac{1}{\,2\,} \\times \\frac{1}{\,3\,}
                                = \\frac{\,{$S_ABC}\,}{6} = {$S_BGM_str}\,\mathrm{cm}^2
                            $$
                            <p>【(※)補足】点 A、G から直線 BC に垂線を下ろし、交点をそれぞれ H<sub>A</sub>, H<sub>G</sub> とする（下図参照）。</p>
                            <p>すると △AMH<sub>A</sub> ∽ △GMH<sub>G</sub> で、相似比は AM : GM = 3 : 1。よって、AH<sub>A</sub> : GH<sub>G</sub> = 3 : 1。</p>
                        </div>
                        ",
                'pq' => $plot_G,
                'pe' => $plot_e1,
            ],
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2]\">
                            <p>下図にて、点 O は △ABC の外心である。∠ACB = {$angle_ACB}° のとき、<span class=\"bg-blue-200\">∠OBA </span>は何度か。</p>
                        </div>",
                'a_type' => 2,
                'a' => ($a2 - $a1) / 2 . "^{\circ}",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>外心は外接円の中心である。中心角は円周角の２倍なので、∠AOB = 2 × ∠ACB = " . 2 * $angle_ACB . "°.</p>
                            <p>△AOB について、外接円の半径は等しいから OA = OB。よって △AOB は二等辺三角形であり、</p>
                            <p>∠OAB = ∠OBA。内角の和は 180° なので、2 × ∠OBA + " . 2 * $angle_ACB . "° = 180°. よって、∠OBA = " . ($a2 - $a1) / 2 . "°.</p>
                        </div>
                        ",
                'pq' => $plot_O,
                'pe' => $plot_e2,
            ],
            [
                'q_type' => 8,
                'q' => "<div class=\"leading-[2]\">
                            <p>下図の △ABC の面積が \(\displaystyle {$S_ABC_I} \,\mathrm{cm}^2\) で、AB = {$c_val} cm、</p>
                            <p>BC = {$a_val} cm、CA = {$b_val} cm とする。内接円の半径を求めよ。</p>
                        </div>",
                'a_type' => 2,
                'a' => "{$r_val}\,\mathrm{cm}",
                'e_type' => 8,
                'e' => "<div class=\"leading-[2] mb-4\">
                            <p>内接円の中心（内心）を I とする。下図のように、内心 I から各辺に下ろした垂線との交点を、</p>
                            <p>それぞれ D、E、F とする。これらの垂線は内接円の半径（\(r\) とする）に等しい。よって、</p>
                            <p>
                                下図のように △ABC を分割して考えると、△ABC 
                                = <span class=\"bg-blue-200\">△CIA</span>
                                + <span class=\"bg-red-200\">△AIB</span>
                                + <span class=\"bg-green-200\">△BIC</span>
                                 であるから、
                            </p>
                            \[
                                \\begin{aligned}
                                    \\triangle \mathrm{ABC}
                                        &=  \\left(\\frac{1}{\,2\,} \mathrm{AC} \\times \mathrm{DI} \\right)
                                            + \\left(\\frac{1}{\,2\,} \mathrm{AB} \\times \mathrm{EI} \\right)
                                            + \\left(\\frac{1}{\,2\,} \mathrm{BC} \\times \mathrm{FI} \\right) \\\\
                                        &=  \\left(\\frac{1}{\,2\,} \mathrm{AC} \\times r \\right)
                                            + \\left(\\frac{1}{\,2\,} \mathrm{AB} \\times r \\right)
                                            + \\left(\\frac{1}{\,2\,} \mathrm{BC} \\times r \\right) \\\\
                                        &= \\frac{1}{\,2\,} (\mathrm{AC} + \mathrm{AB} + \mathrm{BC})\,r \\\\
                                        &= \\frac{r}{\,2\,} \\times ({$b_val} + {$c_val} + {$a_val}) 
                                            = \\frac{r}{\,2\,} \\times {$perimeter_val} 
                                            = {$r_eff_str}
                                \\end{aligned}
                            \]
                        </div>
                        <p>
                            問題文より \(\displaystyle \\triangle \mathrm{ABC} = {$S_ABC_I} \,\mathrm{cm}^2\) なので、\(\displaystyle {$r_eff_str} = {$S_ABC_I}\).
                            よって、\(\displaystyle r = {$r_val} \,\mathrm{cm}\).
                        </p>
                        ",
                'pq' => $plot_I,
                'pe' => $plot_e3,
            ],
        ];
                            // <p>gcd:{$gcd},aval:{$a_val},bval:{$b_val},cval:{$c_val},perimeter:{$perimeter_val}</p>
                // 'e' => "<div class=\"leading-[2] mb-4\">
                        //     <p>内接円の中心（内心）を I とする。下図のように、内心 I から各辺に下ろした垂線との交点を、</p>
                        //     <p>それぞれ D、E、F とする。これらの垂線は内接円の半径（\(r\) とする）に等しい。よって、</p>
                        //     <p>
                        //         下図のように △ABC を分割して考えると、△ABC 
                        //         = <span class=\"bg-blue-200\">△CIA</span>
                        //         + <span class=\"bg-red-200\">△AIB</span>
                        //         + <span class=\"bg-green-200\">△BIC</span>
                        //          であるから、
                        //     </p>
                        //     \[
                        //         \\begin{aligned}
                        //             \\triangle \mathrm{ABC}
                        //                 &=  \\left(\\frac{1}{\,2\,} \mathrm{AC} \\times \mathrm{DI} \\right)
                        //                     + \\left(\\frac{1}{\,2\,} \mathrm{AB} \\times \mathrm{EI} \\right)
                        //                     + \\left(\\frac{1}{\,2\,} \mathrm{BC} \\times \mathrm{FI} \\right) \\\\
                        //                 &=  \\left(\\frac{1}{\,2\,} \mathrm{AC} \\times r \\right)
                        //                     + \\left(\\frac{1}{\,2\,} \mathrm{AB} \\times r \\right)
                        //                     + \\left(\\frac{1}{\,2\,} \mathrm{BC} \\times r \\right) \\\\
                        //                 &= \\frac{1}{\,2\,} (\mathrm{AC} + \mathrm{AB} + \mathrm{BC})\,r 
                        //                     = \\frac{r}{\,2\,} \\times {$perimeter_val} 
                        //                     = {$r_eff_str}
                        //         \\end{aligned}
                        //     \]
                        // </div>
                        // <p>
                        //     問題文より \(\displaystyle \\triangle \mathrm{ABC} = {$S_ABC_I} \,\mathrm{cm}^2\) なので、\(\displaystyle {$r_eff_str} = {$S_ABC_I}\).
                        //     よって、\(\displaystyle r = {$r_val} \,\mathrm{cm}\).
                        // </p>
                        // ",
                            // <p>下図の △ABC の面積が \(\displaystyle {$S_ABC_I} \,\mathrm{cm}^2\) で、周りの長さが</p>
                            // <p>\({$perimeter_val} \,\mathrm{cm}\) とする。このとき、内接円の半径を求めよ。</p>
                // 'e' => "<div class=\"leading-[2] mb-4\">
                        //     <p>内接円の中心（内心）を I とする。下図のように、内心 I から各辺に下ろした垂線との交点を、</p>
                        //     <p>それぞれ D、E、F とする。これらの垂線は内接円の半径（\(r\) とする）に等しい。よって、</p>
                        //     <p>
                        //         下図のように △ABC を分割して考えると、△ABC 
                        //         = <span class=\"bg-blue-200\">△CIA</span>
                        //         + <span class=\"bg-red-200\">△AIB</span>
                        //         + <span class=\"bg-green-200\">△BIC</span>
                        //          であるから、
                        //     </p>
                        //     \[
                        //         \\begin{aligned}
                        //             \\triangle \mathrm{ABC}
                        //                 &=  \\left(\\frac{1}{\,2\,} \mathrm{AC} \\times \mathrm{DI} \\right)
                        //                     + \\left(\\frac{1}{\,2\,} \mathrm{AB} \\times \mathrm{EI} \\right)
                        //                     + \\left(\\frac{1}{\,2\,} \mathrm{BC} \\times \mathrm{FI} \\right) \\\\
                        //                 &=  \\left(\\frac{1}{\,2\,} \mathrm{AC} \\times r \\right)
                        //                     + \\left(\\frac{1}{\,2\,} \mathrm{AB} \\times r \\right)
                        //                     + \\left(\\frac{1}{\,2\,} \mathrm{BC} \\times r \\right) \\\\
                        //                 &= \\frac{1}{\,2\,} (\mathrm{AC} + \mathrm{AB} + \mathrm{BC})\,r 
                        //                     = \\frac{r}{\,2\,} \\times {$perimeter_val} 
                        //                     = {$r_eff_str}
                        //         \\end{aligned}
                        //     \]
                        // </div>
                        // <p>
                        //     問題文より \(\displaystyle \\triangle \mathrm{ABC} = {$S_ABC_I} \,\mathrm{cm}^2\) なので、\(\displaystyle {$r_eff_str} = {$S_ABC_I}\).
                        //     よって、\(\displaystyle r = {$r_val} \,\mathrm{cm}\).
                        // </p>
                        // ",
                            // <p>下図の △ABC の面積が \(\displaystyle {$S_ABC_I} \,\mathrm{cm}^2\) で、AB = {$c_val} cm、</p>
                            // <p>BC = {$a_val} cm、CA = {$b_val} cm とする。内接円の半径を求めよ。</p>
                                        // &=  \\left(\\frac{1}{\,2\,} \\times {$b_val} \\times r \\right)
                                        //     + \\left(\\frac{1}{\,2\,} \\times {$c_val} \\times r \\right)
                                        //     + \\left(\\frac{1}{\,2\,} \\times {$a_val} \\times r \\right) \\\\
                                        // &= \\frac{r}{\,2\,}({$b_val} + {$c_val} + {$a_val}) = {$r_eff_str}
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];

        $plot_con_q = $question['pq'];
        $plot_con_e = $question['pe'];
        return compact('question','plot_par_q','plot_con_q','plot_par_e','plot_con_e');
    }

    // 共分散（数ⅠＡ）
    public function h_math_covariance() {
        // 変数
        $data_arr_x = [rand(5, 20), rand(5, 20), rand(5, 20), rand(5, 20),];
        $data_arr_y = [rand(5, 20), rand(5, 20), rand(5, 20), rand(5, 20),];
        $n = count($data_arr_x);
        // 平均値が整数値になるように、最後の値を調整。
        $data_arr_x_modn = array_sum($data_arr_x) % $n;
        $data_arr_y_modn = array_sum($data_arr_y) % $n;
        $data_arr_x[$n-1] = $data_arr_x_modn == 0 ? $data_arr_x[$n-1] : $data_arr_x[$n-1] - $data_arr_x_modn;
        $data_arr_y[$n-1] = $data_arr_y_modn == 0 ? $data_arr_y[$n-1] : $data_arr_y[$n-1] - $data_arr_y_modn;
        // 調整後のデータの合計と平均値
        $data_sum_x = array_sum($data_arr_x);
        $data_sum_y = array_sum($data_arr_y);
        $avg_x = $data_sum_x / $n;
        $avg_y = $data_sum_y / $n;
        // 平均値からの差の二乗
        for ($i = 0; $i < $n; $i++) {
            $diff_arr_x[$i] = pow($data_arr_x[$i] - $avg_x, 2);
            $diff_arr_y[$i] = pow($data_arr_y[$i] - $avg_y, 2);
        }        
        // 分散と標準偏差
        $var_x = array_sum($diff_arr_x) / $n;
        $var_y = array_sum($diff_arr_y) / $n;
        $s_x = sqrt($var_x);
        $s_y = sqrt($var_y);
        $s_x_int = floor($s_x); //小数点以下切り捨て
        $s_y_int = floor($s_y); //小数点以下切り捨て
        // 一人目の国語の偏差値（近似値）
        $hensachi = round(($data_arr_x[0] - $avg_x) * 10 / $s_x_int + 50);
        //共分散
        $covar = 0;
        for ($i = 0; $i < $n; $i++) {
            $covar += ($data_arr_x[$i] - $avg_x) * ($data_arr_y[$i] - $avg_y); 
        }
        $covar = $covar / $n;
        //相関係数
        // $r = round($covar / (floor(sqrt($var_x)) * floor(sqrt($var_y))), 1);

        // データ和の文字列
        $sum_x_str = "";
        for ($i = 0; $i < ($n - 1); $i++) {
            $sum_x_str .= $data_arr_x[$i] . " + ";
        }
        $sum_x_str .= $data_arr_x[$i];
        $sum_y_str = "";
        for ($i = 0; $i < ($n - 1); $i++) {
            $sum_y_str .= $data_arr_y[$i] . " + ";
        }
        $sum_y_str .= $data_arr_y[$i];
        // 二乗和の文字列
        $sum_diff2_x_str1 = "";
        for ($i = 0; $i < ($n - 1); $i++) {
            $sum_diff2_x_str1 .= "(" . $data_arr_x[$i] . " - {$avg_x})^2 + ";
        }
        $sum_diff2_x_str1 .= "(" . $data_arr_x[$i] . " - {$avg_x})^2";
        $sum_diff2_x_str2 = "";
        for ($i = 0; $i < ($n - 1); $i++) {
            $sum_diff2_x_str2 .= ($data_arr_x[$i]- $avg_x)**2 . " + ";
        }
        $sum_diff2_x_str2 .= ($data_arr_x[$i]- $avg_x)**2;
        //共分散の分子の積
        $sum_diff_xy_str1 = "";
        for ($i = 0; $i < ($n - 1); $i++) {
            $sum_diff_xy_str1 .= "(" . $data_arr_x[$i] . " - {$avg_x})(" . $data_arr_y[$i] . " - {$avg_y}) + ";
        }
        $sum_diff_xy_str1 .= "(" . $data_arr_x[$i] . " - {$avg_x})(" . $data_arr_y[$i] . " - {$avg_y})";
        $sum_diff_xy_str2 = "";
        for ($i = 0; $i < ($n - 1); $i++) {
            $diff_mul = ($data_arr_x[$i] - $avg_x) * ($data_arr_y[$i] - $avg_y);
            $sum_diff_xy_str2 .= $this->add_braket($diff_mul) . " + ";
        }
        $diff_mul = ($data_arr_x[$i] - $avg_x) * ($data_arr_y[$i] - $avg_y);
        $sum_diff_xy_str2 .= $this->add_braket($diff_mul);

        $data_table = "<table class=\"border-collapse border border-gray-400 m-auto table-fixed\" cellpadding=\"5\">
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 px-5\">国語</td>";
                            for ($i = 0; $i<$n; $i++) {
                                $data_table .= "<td class=\"border border-gray-400 px-5\">" . $data_arr_x[$i] . "</td>";
                            }
                        $data_table .= "</tr>
                        <tr class=\"bg-gray-100\">
                            <td class=\"border border-gray-400 px-5\">数学</td>";
                            for ($i = 0; $i<$n; $i++) {
                                $data_table .= "<td class=\"border border-gray-400 px-5\">" . $data_arr_y[$i] . "</td>";
                            }
                        $data_table .= "</tr>
                    </table>
                    ";
                    
        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の表は、生徒{$n}人のテストの点数である。以下の問に答えなさい。</p>
                        {$data_table}
                        <p class=\"leading-[2]\">問．国語の点数について、平均値と分散と標準偏差を求めなさい。</p>
                        <p class=\"leading-[2]\">ただし、標準偏差は小数点以下を切り捨てて整数値で答えなさい。</p>",
                'a_type' => 3,
                'a' => "<p>平均値：{$avg_x}点、分散：{$var_x}、標準偏差：{$s_x_int}点</p>",
                'e_type' => 3,
                'e' => "<p>平均値 \(\\overline{x}\) は点数の合計をデータ数(n = {$n})で割ったものなので、</p>
                        <p>\(\displaystyle \\overline{x} = \\frac{1}{\,n\,} \sum_{i=1}^{n} x_i = \\frac{\,{$sum_x_str}\,}{{$n}} = {$avg_x}\)点</p>
                        <p>分散 \(s^2\) は、各データの平均値からの差(\(x_i - \overline{x}\))の</p>
                        <p>二乗和をデータ数で割ったものなので、</p>
                        \[
                            \\begin{aligned}
                                s^2 &= \\frac{1}{\,n\,} \sum_{i=1}^{n} (x_i - \overline{x})^2 \\\\
                                            &= \\frac{\,{$sum_diff2_x_str1}\,}{{$n}} \\\\
                                            &= \\frac{\,{$sum_diff2_x_str2}\,}{{$n}} = {$var_x} \\\\
                            \\end{aligned}
                        \]
                        <p>標準偏差 \(s\) は、分散の平方根を取ったものなので、\(s = \sqrt{{$var_x}}\)。</p>
                        $$ \sqrt{" . $s_x_int**2 . "} \leqq \sqrt{{$var_x}} < \sqrt{" . ($s_x_int + 1)**2 . "} $$
                        $$ {$s_x_int} \leqq s < " . $s_x_int + 1 . " $$
                        <p>よって、標準偏差の小数点以下を切り捨てた値は {$s_x_int} 点である。</p>
                        <p>これは、国語の点数が概ね（{$avg_x} ± {$s_x_int}）点に分布していることを意味する。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の表は、生徒{$n}人のテストの点数である。以下の問に答えなさい。</p>
                        {$data_table}
                        <p class=\"leading-[2]\">問．国語の平均値 \(\overline{x}\) は {$avg_x} 点、分散は {$var_x} である。国語が " . $data_arr_x[0] . " 点の生徒の、国語の偏差値を</p>
                        <p class=\"leading-[2]\">整数値で答えなさい。なお、点数が \(x\) の生徒の偏差値は、\(\displaystyle \\frac{\,x-\overline{x}\,}{s} \\times 10 + 50\) で求まる。</p>
                        <p class=\"leading-[2]\">\(s\) は標準偏差を表すが、本問では小数点以下を切り捨てた整数値の近似値を用いてよい。</p>",
                'a_type' => 3,
                'a' => "<p>{$hensachi}</p>",
                'e_type' => 3,
                'e' => "<p>標準偏差 \(s\) は分散の平方根をとった値なので、\(s = \sqrt{{$var_x}}\) と表せる。</p>
                        $$ \sqrt{" . $s_x_int**2 . "} \leqq \sqrt{{$var_x}} < \sqrt{" . ($s_x_int + 1)**2 . "} $$
                        $$ {$s_x_int} \leqq s < " . $s_x_int + 1 . " $$
                        <p>よって、標準偏差の小数点以下を切り捨てた値は {$s_x_int} 点であるから、この近似値を用いる。</p>
                        <p>これより、国語が " . $data_arr_x[0] . " 点の生徒の偏差値は、
                            \(\displaystyle \\frac{\," . $data_arr_x[0] . "-{$avg_x}\,}{{$s_x_int}} \\times 10 + 50
                            \\fallingdotseq {$hensachi}.\)</p>
                        <p>なお、平均点と同じ点数だった場合、偏差値は50になる。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の表は、生徒{$n}人のテストの点数である。以下の問に答えなさい。</p>
                        {$data_table}
                        <p class=\"leading-[2]\">問．国語の平均点は {$avg_x} 点、数学の平均点は {$avg_y} 点である。共分散を求めなさい。</p>",
                'a_type' => 3,
                'a' => "<p>\({$covar}\)</p>",
                'e_type' => 3,
                'e' => "<p>国語の点数を \(x\)、数学の点数を \(y\) とする。それぞれの平均値を \(\overline{x}, \overline{y}\) で表す。</p>
                        <p>共分散 \(s_{xy}\) は、各教科の得点の平均値からの差の積 \((x_i-\overline{x})(y_i-\overline{y})\) の</p>
                        <p>二乗和をデータ数 n で割ったものであるから、</p>
                        \[
                            \\begin{aligned}
                                s_{xy} &= \\frac{1}{\,n\,} \sum_{i=1}^{n} (x_i-\overline{x})(y_i-\overline{y}) \\\\
                                            &= \\frac{\,{$sum_diff_xy_str1}\,}{{$n}} \\\\
                                            &= \\frac{\,{$sum_diff_xy_str2}\,}{{$n}} = {$covar} \\\\
                            \\end{aligned}
                        \]
                        ",
            ],
            // ↓標準偏差を近似してしまったせいか、相関係数が1を超えてしまうことがあるので非表示にしている。
            // [
            //     'q_type' => 3,
            //     'q' => "<p>次の表は、生徒{$n}人のテストの点数である。以下の問に答えなさい。</p>
            //             {$data_table}
            //             <p class=\"leading-[2]\">問．国語の分散は {$var_x}、数学の分散は {$var_y} 、共分散は {$covar} である。</p>
            //             <p class=\"leading-[2]\">相関係数を、小数点以下第１位までの値で答えなさい。</p>
            //             <p class=\"leading-[2]\">ただし本問では、標準偏差は小数点以下を切り捨てた整数値の近似値を用いてよい。</p>",
            //     'a_type' => 3,
            //     'a' => "<p>\({$r}\)</p>",
            //     'e_type' => 3,
            //     'e' => "<p>標準偏差は分散の平方根をとった値なので、</p>
            //             <p>国語の標準偏差は \(s_x = \sqrt{{$var_x}}\)、数学の標準偏差は \(s_y = \sqrt{{$var_y}}\) と表せる。</p>
            //             $$ \sqrt{" . $s_x_int**2 . "} \leqq \sqrt{{$var_x}} < \sqrt{" . ($s_x_int + 1)**2 . "} $$
            //             $$ {$s_x_int} \leqq s_x < " . $s_x_int + 1 . " $$
            //             <p>よって、国語の標準偏差の小数点以下を切り捨てた値は {$s_x_int} 点である。</p>
            //             $$ \sqrt{" . $s_y_int**2 . "} \leqq \sqrt{{$var_y}} < \sqrt{" . ($s_y_int + 1)**2 . "} $$
            //             $$ {$s_y_int} \leqq s_y < " . $s_y_int + 1 . " $$
            //             <p>よって、数学の標準偏差の小数点以下を切り捨てた値は {$s_y_int} 点である。</p>
            //             <p>これより、\(s_x \\fallingdotseq {$s_x_int},\,s_y \\fallingdotseq {$s_y_int}\)。共分散を \(s_{xy}\) とすると、相関係数 \(r\) は、</p>
            //             $$ r = \\frac{s_{xy}}{\,s_x s_y \,} = \\frac{{$covar}}{\,{$s_x_int} \\times {$s_y_int}\,} \\fallingdotseq {$r}. $$
            //             ",
            // ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "共分散（数IA）";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 対数（数Ⅱ）☆できれば対数方程式、対数不等式、グラフの問題も追加したい。
    public function h_math_log(Request $request) {
        // a^p = q ⇒ log_a q = p
        $a = rand(2, 9);    // 底
        $p = rand(2, 9);    // 指数
        $q = $a**$p;        // 真数
        $a10 = rand(20, 100);     // 大きい数

        $a2 = rand(2, 9);    // 底
        while ($a == $a2) {
            $a2 = rand(2, 9);
        }
        $p2 = rand(2, 9);    // 指数
        $q2 = $a2**$p2;        // 真数

        $primes1 = $this->get_primes(3, 9);
        $p1 = $primes1[0];
        $p2 = $primes1[1];
        $p3 = $primes1[2];

        $ps = rand(2, 3);   // 小さめの指数

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 1,
                'q' => "\({$a}\) の \(P\) 乗が \(Q\) であることを、対数を使って表現せよ。",
                'a_type' => 2,
                'a' => "\log_{$a} Q = P",
                'e_type' => 3,
                'e' => "<p>対数の定義を理解しているかを確認するための問題である。</p>
                        <p>\({$a}\) の \(P\) 乗が \(Q\) であることは、指数を使えば \({$a}^P = Q\) と表せる。</p>
                        <p>対数は、この関係を \(P = ～\) の形で表現するためのものである。</p>
                        <p>なお、ここでの \({$a}\) を「底」、\(Q\) を「真数」と呼ぶ。底 \(a\) が正ならば</p>
                        <p>\(a^P > 0\) なので、真数も常に正である。この \(Q > 0\) を真数条件と呼ぶ。</p>
                        ",
            ],
            [
                'q_type' => 1,
                'q' => "\(\log_a MN = \log_a M + \log_a N\) を証明せよ。",
                'a_type' => 3,
                'a' => "<div class=\"space-y-4\">
                            <p>\(\log_a M = m,\,\log_a N = n\) とおくと、対数の定義より \(a^m = M,\,a^n = N\).</p>
                            <p>これより、\(MN = a^m a^n = a^{m+n}\).</p>
                            <p>\(a^{m+n} = MN\) ならば、対数の定義より \(\log_a MN = m + n\) なので、</p>
                            <p>\(\log_a MN = m + n = \log_a M + \log_a N\).（証明終わり）</p>
                        </div>",
                'e_type' => 3,
                'e' => "<p>対数の定義を理解しているかを確認するための問題である。</p>
                        <p>\(a\) の \(P\) 乗が \(Q\) であることは、指数を使えば \(a^P = Q\) と表せる。</p>
                        <p>この関係を \(P\) について解いた形で表現したものが対数で、\(\log_a Q = P\) と表す。</p>
                        <p>この定義に従って変形すれば、真数が積の形である対数を和に変換する公式が導出できる。</p>
                        <p>なお、ここでの \(a\) を「底」、\(Q\) を「真数」と呼ぶ。底 \(a\) が正ならば</p>
                        <p>\(a^P > 0\) なので、真数も常に正である。この \(Q > 0\) を真数条件と呼ぶ。</p>
                        ",
            ],
            [
                'q_type' => 1,
                'q' => "\(\displaystyle \log_a \\frac{M}{\,N\,} = \log_a M - \log_a N\) を証明せよ。",
                'a_type' => 3,
                'a' => "<div class=\"space-y-4\">
                            <p>\(\log_a M = m,\,\log_a N = n\) とおくと、対数の定義より \(a^m = M,\,a^n = N\).</p>
                            <p>これより、\(\displaystyle \\frac{M}{\,N\,} = \\frac{a^m}{\,a^n\,} = a^m a^{-n} = a^{m-n}\).</p>
                            <p>\(\displaystyle a^{m-n} = \\frac{M}{\,N\,}\) ならば、対数の定義より \(\displaystyle \log_a \\frac{M}{\,N\,} = m - n\) なので、</p>
                            <p>\(\displaystyle \log_a \\frac{M}{\,N\,} = \log_a M - \log_a N\).（証明終わり）</p>
                        </div>",
                'e_type' => 3,
                'e' => "<p>対数の定義を理解しているかを確認するための問題である。</p>
                        <p>\(a\) の \(P\) 乗が \(Q\) であることは、指数を使えば \(a^P = Q\) と表せる。</p>
                        <p>この関係を \(P\) について解いた形で表現したものが対数で、\(\log_a Q = P\) と表す。</p>
                        <p>この定義に従って変形すれば、真数が分数の形である対数を差に変換する公式が導出できる。</p>
                        <p>なお、ここでの \(a\) を「底」、\(Q\) を「真数」と呼ぶ。底 \(a\) が正ならば</p>
                        <p>\(a^P > 0\) なので、真数も常に正である。この \(Q > 0\) を真数条件と呼ぶ。</p>
                        ",
            ],
            [
                'q_type' => 1,
                'q' => "\(\log_a M^p = p\log_a M\) を証明せよ。",
                'a_type' => 3,
                'a' => "<div class=\"space-y-4\">
                            <p>\(\log_a M = m\) とおくと、対数の定義より \(a^m = M\). この両辺を</p>
                            <p>\(p\) 乗すると \(a^{mp} = M^p\) であり、対数の定義より、\(\log_a (M^p) = (mp)\) .</p>
                            <p>よって、\(\log_a M^p = mp = p\log_a M\).（証明終わり）</p>
                        </div>",
                'e_type' => 3,
                'e' => "<p>対数の定義を理解しているかを確認するための問題である。</p>
                        <p>\(a\) の \(P\) 乗が \(Q\) であることは、指数を使えば \(a^P = Q\) と表せる。</p>
                        <p>この関係を \(P\) について解いた形で表現したものが対数で、\(\log_a Q = P\) と表す。</p>
                        <p>上述の証明では、\(mp\)、\(M^p\) をそれぞれひとまとめにして定義に当てはめている。</p>
                        <p>なお、ここでの \(a\) を「底」、\(Q\) を「真数」と呼ぶ。底 \(a\) が正ならば</p>
                        <p>\(a^P > 0\) なので、真数も常に正である。この \(Q > 0\) を真数条件と呼ぶ。</p>
                        ",
            ],
            [
                'q_type' => 1,
                'q' => "\(\displaystyle \log_a M = \\frac{\,\log_b M\,}{\,\log_b \,a\,\,}\) を証明せよ。",
                'a_type' => 3,
                'a' => "<div>
                            <p>\(\log_a M = m\) とおくと、対数の定義より \(a^m = M\). このとき、適当な自然数 \(b\) について、</p>
                            \\[
                                \\begin{aligned}
                                    \log_b a^m &= \log_b M \\\\
                                    m \log_b a &= \log_b M \\\\
                                    m &= \\frac{\,\log_b M\,}{\,\log_b \,a\,\,} \\\\
                                    \log_a M &= \\frac{\,\log_b M\,}{\,\log_b \,a\,\,}
                                \\end{aligned}
                            \\]
                            <p>（証明終わり）</p>
                        </div>",
                'e_type' => 3,
                'e' => "<p>いわゆる底の変換公式の証明。対数の定義を理解しているかを確認するための問題でもある。</p>
                        <p>\(a\) の \(P\) 乗が \(Q\) であることは、指数を使えば \(a^P = Q\) と表せる。</p>
                        <p>この関係を \(P\) について解いた形で表現したものが対数で、\(\log_a Q = P\) と表す。</p>
                        <p>なお、\(\log_b a^m = m \log_b a\) の変形は既知であるとした。</p>
                        ",
            ],

            [
                'q_type' => 1,
                'q' => "\(\log_{0.{$a}} {$p}\) と \(\log_{0.{$a}} {" . ($p + 2) . "}\) はどちらが小さいか。",
                'a_type' => 2,
                'a' => "\log_{0.{$a}} {" . ($p + 2) . "}",
                'e_type' => 3,
                'e' => "<p>底 < 1 のとき、対数関数は減少関数になる（グラフのイメージを確認しておくこと）。</p>
                        <p>よって、関数 \(y = \log_{0.{$a}} x\) は、真数 \(x\) が大きいほど小さくなる。</p>"
            ],
            [
                'q_type' => 1,
                'q' => "\(\log_{{$p1}} {{$p2}} \\times \log_{{$p2}} {{$p3}}\) を計算せよ。",
                'a_type' => 2,
                'a' => "\log_{{$p1}} {{$p3}}",
                'e_type' => 3,
                'e' => "<p>底の変換公式を使って、底を {$p1} にそろえて計算する。</p>
                        <p>\(\displaystyle \log_{{$p1}} {{$p2}} \\times \log_{{$p2}} {{$p3}}
                                = \log_{{$p1}} {{$p2}} \\times \\frac{\,\log_{{$p1}} {{$p3}}\,}{\,\log_{{$p1}} {{$p2}}\,} = \log_{{$p1}} {{$p3}}\).</p>",
            ],
            [
                'q_type' => 1,
                'q' => "\(\log_{{$p1}} {{" . $p2 ** $ps . "}} \\times \log_{{$p2}} {{$p3}}\) を計算せよ。",
                'a_type' => 2,
                'a' => "{$ps}\log_{{$p1}} {{$p3}}",
                'e_type' => 3,
                'e' => "<p>底の変換公式を使って、底を {$p1} にそろえて計算する。</p>
                        <p>\(\displaystyle \log_{{$p1}} {{" . $p2 ** $ps . "}} \\times \log_{{$p2}} {{$p3}}
                                = \log_{{$p1}} {{$p2}}^{{$ps}} \\times \log_{{$p2}} {{$p3}}
                                = {$ps}\log_{{$p1}} {{$p2}} \\times \\frac{\,\log_{{$p1}} {{$p3}}\,}{\,\log_{{$p1}} {{$p2}}\,}
                                = {$ps}\log_{{$p1}} {{$p3}}\).</p>",
            ],
            [
                'q_type' => 1,
                'q' => "\(2^{{$a10}}\) は何桁の整数か。ただし、log\(_{10}\) 2 = 0.301 とする。",
                'a_type' => 2,
                'a' => ceil($a10 * 0.301) . "\,桁",
                'e_type' => 3,
                'e' => "<p>\(\log_{10} 2^{{$a10}} = {$a10}\log_{10} 2 = {$a10} \\times 0.301 = " . $a10 * 0.301 . "\) なので、</p>
                        <p>\(" . floor($a10 * 0.301) . "< \log_{10} 2^{{$a10}} <" . ceil($a10 * 0.301) ."\)</p>
                        <p>\(\log_{10} 10^{" . floor($a10 * 0.301) . "} < \log_{10} 2^{{$a10}} < \log_{10} 10^{" . ceil($a10 * 0.301) ."}\)</p>
                        <p>\(10^{" . floor($a10 * 0.301) . "} < 2^{{$a10}} < 10^{" . ceil($a10 * 0.301) ."}\)</p>
                        <p>\(10^{" . floor($a10 * 0.301) . "}\) は \(" . ceil($a10 * 0.301) . "\) 桁の整数なので、\(2^{{$a10}}\) も \(" . ceil($a10 * 0.301) . "\) 桁の整数である。</p>
                        <p>(※)最後の桁数がわかりにくいときは、小さい数で次のように具体的に考えるとよい。</p>
                        <p>10\(^2\) < X < 10\(^3\) なら、10\(^2\) = 100 は 3 桁、10\(^3\) = 1000 は 4 桁なので、X は 3 桁である。 </p>
                        <p>一般的に言えば、10\(^n\) は 1 に 0 が n 個ついて、（n + 1）桁の数になる。</p>
                        ",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];

        // チェックボックスの値を取得。
        $flag1 = $request->boolean('flag1');    // 定義の確認問題（公式の証明含む）
        $flag2 = $request->boolean('flag2');    // 計算問題
        $flags = ['flag1' => '定義', 'flag2' => '計算'];
        if ($flag1 == true && $flag2 == false) {
            $q_index = rand(0,4);
            $question = $questions[$q_index];
        } else if ($flag1 == false && $flag2 == true) {
            $q_index = rand(5,count($questions)-1);
            $question = $questions[$q_index];
        } else {
            $q_index = rand(0,count($questions)-1);
            $question = $questions[$q_index];
        }
        $subject = "custom";    // カスタムの選択ができることを blade に伝える。
        $unitname = "対数（数Ⅱ）";
        return view('workbook.unit_template', compact('unitname','question','subject','flags'));
    }

    // // 対数グラフ（未完成というか保留）
    // public function h_math_log_plot() {
    //     $unitname = "対数のグラフ";
    //     $result = $this->get_h_math_log_plot();
    //     $question = $result['question'];
    //     $plot_par_e = $result['plot_par_e'];
    //     $plot_con_e = $result['plot_con_e'];
    //     return view('workbook.unit_template', compact('unitname','question','plot_par_e','plot_con_e'));
    // }
    // public function get_h_math_log_plot() {
    //     /***** パラメータの決定 ******/
    //     // a^p = b, b^q = c
    //     $a = rand(2, 3);
    //     $p = rand(2, 3);
    //     $b = pow($a, $p);
    //     $q = rand(2, 3);
    //     $c = pow($b, $q);
    //     $log_ab = $p;
    //     $log_bc = $q;
    //     $log_ac = $p*$q;
        
    //     /***** グラフ描画用パラメータ *****/
    //     $x_min = -1;
    //     $y_min = -1;
    //     // $x_max = $y_max = max(max($a, $b), log($M, min($a, $b)));
    //     $x_max = $c + 10;
    //     $y_max = log($x_max, $a) + 2;

    //     $size = 400;    //viewportの大きさ
    //     $margin = 0;   // 余白の大きさ
    //     $x_range = ($x_max - $x_min); //実際のx座標の範囲（-6<x<6 なら12）。a によって変える。
    //     $y_range = ($y_max - $y_min); //実際のy座標の範囲（-6<y<6 なら12）
    //     $x_unit = ($size - 2 * $margin) / $x_range;    // SVGでの x 1つ分の大きさ
    //     $y_unit = ($size - 2 * $margin) / $y_range;    // SVGでの y 1つ分の大きさ
    //     $x_delimiter_size = (($x_min % 5 == 0) || ($x_max % 5 == 0)) ? 6 : 5;  // 目盛りの値を表示する単位
    //     $y_delimiter_size = (($y_min % 5 == 0) || ($y_max % 5 == 0)) ? 6 : 5;  // 目盛りの値を表示する単位

    //     $plot_par_e = [
    //         'vb_width' => $size,
    //         'vb_height' => $size,
    //         'vb_xfrom' => $x_min * $x_unit,
    //         'vb_yfrom' => -$y_max * $y_unit,
    //     ];

    //     // 座標を計算して配列に格納
    //     $points_p = $points_n = []; //座標を格納する配列（p:x>0、n:x<0）
    //     $dx = 0.1;
    //     for ($x = $dx; $x <= $x_max; $x += $dx) {
    //         $f1 = log($x, $a);
    //         $f2 = log($x, $b);

    //         // 数学座標をSVG座標に変換する
    //         $svgX = $x * $x_unit;
    //         $svgY1 = -$f1 * $y_unit;   // y はSVGでは下方向が正
    //         $svgY2 = -$f2 * $y_unit;   // y はSVGでは下方向が正

    //         $points1[] = "$svgX,$svgY1";
    //         $points2[] = "$svgX,$svgY2";
    //     }
    //     $path1 = implode(' ', $points1);
    //     $path2 = implode(' ', $points2);

    //     // 座標軸を作成
    //     $plot_axis_main = "
    //         <!-- 座標軸先端の矢印を定義 -->
    //         <defs>
    //             <marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"9\" refY=\"5\"
    //                 markerWidth=\"6\" markerHeight=\"6\" orient=\"auto-start-reverse\">
    //                 <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"black\"/>
    //             </marker>
    //             <marker id=\"arrow2\" viewBox=\"0 0 10 10\" refX=\"5\" refY=\"5\"
    //                 markerWidth=\"4\" markerHeight=\"4\" orient=\"auto-start-reverse\">
    //                 <path d=\"M0,0 L10,5 L0,10 Z\" fill=\"red\"/>
    //             </marker>
    //         </defs>
    //         <!-- x軸とy軸を作成 -->
    //         <line x1=\"" . $x_min * $x_unit . "\" y1=\"0\" x2 =\"" . $x_max * $x_unit . "\" y2=\"0\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
    //         <line x1=\"0\" y1=\"" . -$y_min * $y_unit . "\" x2=\"0\" y2=\"" . -$y_max * $y_unit . "\" stroke=\"black\" stroke-width=\"3\" marker-end=\"url(#arrow)\"/>
    //     ";

    //     // 座標軸（補助線）と区切りの目盛りを作成
    //     $plot_axis_sub = $plot_axis_delimiter = "";
    //     // for ($x = $x_min; $x <= $x_max; $x++) {
    //     //     $plot_axis_sub .= "<line x1=\"" . $x * $x_unit . "\" y1=\"" . -$y_max * $y_unit . "\" x2=\"" . $x * $x_unit . "\" y2=\"" . -$y_min * $y_unit . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
    //     //     if (($x != 0) && ($x % $x_delimiter_size == 0)) {
    //     //         $plot_axis_delimiter .= "
    //     //             <line x1=\"" . $x * $x_unit . "\" y1=\"" . -0.2 * $y_unit . "\" x2=\"" . $x * $x_unit . "\" y2=\"" . 0.2 * $y_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
    //     //             <text x=\"" . $x * $x_unit . "\" y=\"" . -0.4 * $y_unit . "\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"20\" fill=\"black\" >
    //     //                 {$x}
    //     //             </text>
    //     //         ";
    //     //     }
    //     // }
    //     // for ($y = -$y_max; $y <= -$y_min; $y++) {
    //     //     $plot_axis_sub .= "<line x1=\"" . $x_min * $x_unit . "\" y1=\"" . $y * $y_unit . "\" x2 =\"" . $x_max * $x_unit . "\" y2=\"" . $y * $y_unit . "\" stroke=\"black\" stroke-width=\"0.4\"/>";
    //     //     if (($y != 0) && ($y % $x_delimiter_size == 0)) {
    //     //         $plot_axis_delimiter .= "
    //     //             <line x1=\"" . -0.2 * $x_unit . "\" y1=\"" . $y * $y_unit . "\" x2=\"" . 0.2 * $x_unit . "\" y2=\"" . $y * $y_unit . "\" stroke=\"black\" stroke-width=\"2\"/>
    //     //             <text x=\"" . -0.6 * $x_unit . "\" y=\"" . $y * $y_unit . "\" text-anchor=\"middle\" dominant-baseline=\"middle\" font-weight=\"bold\" font-size=\"20\" fill=\"black\" >
    //     //                 " . -$y . "
    //     //             </text>
    //     //         ";
    //     //     }
    //     // }

    //     // 解説用のグラフ作成
    //     $plot_con_e = $plot_axis_main . "
    //         <!-- 関数 -->
    //         <polyline points=\"{$path1}\" fill=\"none\" stroke=\"blue\" stroke-width=\"2\"/>
    //         <polyline points=\"{$path2}\" fill=\"none\" stroke=\"green\" stroke-width=\"2\"/>
    //         <!-- log_b c -->
    //         <circle cx=\"" . $c * $x_unit . "\" cy=\"" . -$log_bc * $y_unit . "\" r=\"5\" fill=\"red\" />
    //         <text x=\"" . $c * $x_unit . "\" y=\"" . -$log_bc * $y_unit . "\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"22\" fill=\"red\" >
    //             ({$c}, log<tspan baseline-shift=\"sub\" font-size=\"70%\">{$b}</tspan>{$c})
    //         </text>
    //         <!-- log_a b -->
    //         <circle cx=\"" . $b * $x_unit . "\" cy=\"" . -$log_ab * $y_unit . "\" r=\"5\" fill=\"blue\" />
    //         <text x=\"" . $b * $x_unit . "\" y=\"" . -$log_ab * $y_unit . "\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"22\" fill=\"blue\" >
    //             ({$b}, log<tspan baseline-shift=\"sub\" font-size=\"70%\">{$a}</tspan>{$b})
    //         </text>
    //         <!-- log_a c -->
    //         <circle cx=\"" . $c * $x_unit . "\" cy=\"" . -$log_ac * $y_unit . "\" r=\"5\" fill=\"green\" />
    //         <text x=\"" . $c * $x_unit . "\" y=\"" . -$log_ac * $y_unit . "\" text-anchor=\"middle\" font-weight=\"bold\" font-size=\"22\" fill=\"green\" >
    //             ({$c}, log<tspan baseline-shift=\"sub\" font-size=\"70%\">{$a}</tspan>{$c})
    //         </text>
    //     ";

    //     // q：問、a：答、e：解説
    //     // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ(旧)、6:グラフ(新)
    //     $questions = [
    //         [
    //             'q_type' => 3,
    //             'q' => "
    //                 <p>\(a^p = b, b^q = c\) ならば、\(a^{p \\times q} = b^q = c\)</p>
    //                 <p>\({$a}^{$p} = {$b}, {$b}^{$q} = {$c}\) より、\({$a}^{{$p} \\times {$q}} = {$b}^{$q} = {$c}\)</p>
    //                 <p>\(y=\log_{{$a}} x,\,\, y=\log_{{$b}} x\)</p>
    //             ",
    //             'a_type' => 2,
    //             'a' => "",
    //             'e_type' => 8,
    //             'e' => "<div class=\"leading-[2] mb-4\">
    //                         <p>
    //                             <span class=\"text-red-500\">\(\log_{{$b}} {$c} \\fallingdotseq {$q}\)</span>
    //                             <span class=\"text-blue-700\">\(\log_{{$a}} {$b} \\fallingdotseq {$p}\)</span>
    //                             <span class=\"text-green-700\">\(\log_{{$a}} {$c} \\fallingdotseq " . $p * $q . "\)</span>
    //                         </p>
    //                     </div>",
    //         ],
    //     ];
    //     $q_index = rand(0,count($questions)-1);
    //     $question = $questions[$q_index];
    //     return compact('question','plot_par_e','plot_con_e');
    // }

    // 数列（数Ｂ）
    public function h_math_number_sequence(Request $request) {
        $a = 5 * rand(1, 10);   // 初項
        $a2 = rand(2, 5);       // 初項（小さめ）
        $d = 2 * rand(1, 5);    // 公差

        $r = rand(2, 8);    // 公比
        $r2 = rand(2, 4);   // 公比（小さめ）
        $n50 = 50 + 2 * rand(0, 10);    // n:50～70
        $n20 = 20 + 2 * rand(0, 10);    // n:20～40
        $n5 = 5 + rand(0, 5);          // n:5～10

        // 等差数列
        $ad_q_str = "";
        for ($i = 1; $i < 5; $i++) {
            $ad_q_str .= $this->seq_d_a($a, $d, $i) . ", ";
        }
        $ad_q_str .= "...";
        if ($a > $d) {
            $ad_a_str = "{$d}n +" . $a - $d;
        } else {
            $ad_a_str = "{$d}n" . $a - $d;
        }

        // 等比数列
        $ar_q_str = "";
        for ($i = 1; $i < 5; $i++) {
            $ar_q_str .= $a*$r**($i-1) . ", ";
        }
        $ar_q_str .= "...";
        if ($a % $r == 0) {
            $ar_a_str =  $a / $r . " \\times {$r}^n";
            $ar_exp_str = "{$a} \\times {$r}^{n-1} = {$ar_a_str}";
        } else {
            $ar_a_str = "{$a} \\times {$r}^{n-1}";
            $ar_exp_str = $ar_a_str;
        }

        // a_n = ar^n - d
        $arr_1_q_str = "";
        for ($i = 1; $i < 5; $i++) {
            $arr_1[$i] = $a2*$r2**$i - $i*$d;
            $arr_1_q_str .= "({$a2}\\cdot " . $r2**$i . " - " . $i*$d . "),\,\, ";
        }
        $arr_1_q_str .= "...";
        if($d / 2 == 1) {
            $d_div2_c = ""; 
        } else {
            $d_div2_c = $d/2;
        }

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の数列の一般項を表せ。</p>
                        <p>\({$arr_1_q_str}\)</p>",
                'a_type' => 2,
                'a' => "a_n = {$a2}\cdot {$r2}^n - {$d}n",
                'e_type' => 3,
                'e' => "<p></p>",
            ],
            [
                'q_type' => 1,
                'q' => "等差数列 {$ad_q_str} の一般項を表せ。",
                'a_type' => 2,
                'a' => "a_n = {$ad_a_str}",
                'e_type' => 3,
                'e' => "<p>等差数列の一般項は、\(a_n = a + (n-1)d\) と表せる。初項は {$a}、公差は {$d} とわかるので、</p>
                        <p>\(a_n = {$a} + (n-1) \\times {$d} = {$ad_a_str}\)</p>",
            ],
            [
                'q_type' => 1,
                'q' => "等比数列 {$ar_q_str} の一般項を表せ。",
                'a_type' => 2,
                'a' => "a_n = {$ar_a_str}",
                'e_type' => 3,
                'e' => "<p>等比数列の一般項は、\(a_n = ar^{n-1}\) と表せる。初項は {$a}、公比は {$r} とわかるので、</p>
                        <p>\(a_n = {$ar_exp_str}\)</p>",
            ],
            [
                'q_type' => 1,
                'q' => "初項 \(a\)、公差 \(d\) の等差数列について、一般項を表せ。",
                'a_type' => 2,
                'a' => "a_n = a + (n-1)d",
                'e_type' => 3,
                'e' => "\[
                            \\begin{aligned}
                                a_1 &= a \\\\
                                a_2 &= a + d \\\\
                                a_3 &= a + d + d &= a + 2d \\\\
                                a_4 &= a + d + d + d &= a + 3d \\\\
                            \\end{aligned}
                        \]
                        <p>同様に考えて、\(a_n = a + (n-1)d\).</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>初項 \(a\)、公差 \(d\) の等差数列について、第 \(n\) 項までの和 \(S_n\) を表せ。</p>
                        <p>ただし、最後の項の値を \(a_n\) として使ってもよい。</p>",
                'a_type' => 3,
                'a' => "<p>\(\displaystyle S_n = \\frac{n}{\,2\,} \{2a+(n-1)d\}\) または \(\displaystyle S_n = \\frac{n}{\,2\,} (a+a_n)\)",
                'e_type' => 3,
                'e' => "<p>まず、簡単な具体例として、初項 3、公差 2 の等差数列の第 7 項までの和 \(s\) を考える。</p>
                        $$ s = 3 + 5 + 7 + 9 + 11 + 13 + 15 $$
                        <p>次に、これを逆順に並べて書くと次のようになる。</p>
                        $$ s = 15 + 13 + 11 + 9 + 7 + 5 + 3 $$
                        <p>これらの各項を足すと、</p>
                        $$ 2s = 18 + 18 + 18 + 18 + 18 + 18 + 18 = 7 \\times 18 $$
                        <p>よって、両辺を 2 で割れば、\(\displaystyle s = \\frac{7}{\,2\,} \\times 18 \) と表せる。これを一般化すると、</p>
                        \[
                            \\begin{aligned}
                                S_n &= a + (a+d) + (a+2d) + ... + \{a+(n-2)d\} + \{a+(n-1)d\} \\\\
                                S_n &= \{a+(n-1)d\} + \{a+(n-2)d\} + ... + (a+2d) + (a+d) + a \\\\
                                \\therefore 2S_n &= \{2a+(n-1)d\} + ... + \{2a+(n-1)d\} = n\{2a+(n-1)d\} \\\\
                            \\end{aligned}
                        \]
                        <p>よって、両辺を 2 で割れば、\(\displaystyle S_n = \\frac{n}{\,2\,} \{2a+(n-1)d\} \) と表せる。</p>
                        <p>また、最後の項の値 \(a_n\) がわかっているときは、次の形でも表すことができる。</p>
                        $$ S_n = \\frac{n}{\,2\,} \{2a+(n-1)d\} = \\frac{n}{\,2\,} \big[a + \{a+(n-1)d\}\big] = \\frac{n}{\,2\,} (a+a_n) $$
                        <p>\(a_n\) の値がわかっているときは、こちらで考えた方が計算が楽であることが多い。</p>
                        ",
            ],
            [
                'q_type' => 1,
                'q' => "初項 \(a\)、公比 \(r\) の等比数列について、一般項を表せ。",
                'a_type' => 2,
                'a' => "a_n = ar^{n-1}",
                'e_type' => 3,
                'e' => "\[
                            \\begin{aligned}
                                a_1 &= a \\\\
                                a_2 &= a \\times r &= ar \\\\
                                a_3 &= a \\times r \\times r &= ar^2 \\\\
                                a_4 &= a \\times r \\times r \\times r &= ar^3 \\\\
                            \\end{aligned}
                        \]
                        <p>同様に考えて、\(a_n = ar^{n-1}\).</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>初項 \(a\)、公比 \(r(\\ne 1)\) の等比数列について、第 \(n\) 項までの和 \(S_n\) を表せ。</p>",
                'a_type' => 2,
                'a' => "S_n = \\frac{\,a(1 - r^n)\,}{1-r}",
                'e_type' => 3,
                'e' => "<p>\(S_n\) と \(rS_n\) を書き出して、次のように考える。</p>
                        \[
                            \\begin{aligned}
                                S_n &=& a \,+\, &ar + ar^2 + ... + ar^{n-2} + ar^{n-1} \\\\
                                rS_n &=& &ar +  ar^2 + ... + ar^{n-1} + ar^{n-1} + ar^n \\\\
                            \\end{aligned}
                        \]
                        \[
                            \\begin{aligned}
                                \\therefore S_n - rS_n &= a - ar^n \\\\
                                (1 - r)S_n &= a(1 - r^n) \\\\
                                S_n &= \\frac{\,a(1 - r^n)\,}{1-r} \\\\
                            \\end{aligned}
                        \]
                        <p>なお、\(r=1\) では分母が \(0\) になってしまい定義できないが、\(r=1\) のときは</p>
                        <p>すべての項について \(a_n = ar^n = a \\times 1^n = a\) なので、\(S_n = na\) になる。</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p class=\"mt-4\">\(\displaystyle \sum_{k=1}^n (a_n + b_n) = \sum_{k=1}^n a_n + \sum_{k=1}^n b_n \) が成り立つことを確認しなさい。</p>",
                'a_type' => 3,
                'a' => "\[
                            \\begin{aligned}
                                \sum_{k=1}^n (a_n + b_n) &= (a_1 + b_1) + (a_2 + b_2) + ... + (a_n + b_n) \\\\
                                    &= (a_1 + a_2 + ... + a_n) + (b_1 + b_2 + ... + b_n) \\\\
                                    &= \sum_{k=1}^n a_n + \sum_{k=1}^n b_n.
                            \\end{aligned}
                        \]",
                'e_type' => 3,
                'e' => "<p>些細な変形であっても、ちゃんと納得して使えるようになっておくことが大切です。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>\(n\) までの自然数の和を求めなさい。</p>",
                'a_type' => 3,
                'a' => "<p>\(\displaystyle \\frac{1}{\,2\,}n(n+1) \)",
                'e_type' => 3,
                'e' => "<p>自然数の和を \(\sum\) で表したものが、\(\displaystyle \sum_{k=1}^{n} k = \\frac{1}{\,2\,}n(n+1)\) の公式である。これは</p>
                        <p>公式として覚えた方がよいが、導出方法も知っておくこと。求める和を \(S\) とすると、</p>
                        $$ S = 1 + 2 + 3 + ... + (n-2) + (n-1) + n $$
                        <p>次に、これを逆順に並べて書くと次のようになる。</p>
                        $$ S = n + (n-1) + (n-2) + ... + 3 + 2 + 1 $$
                        <p>これらの各項を足すと、</p>
                        $$ 2S = (n+1) + (n+1) + (n+1) + ... = n \\times (n+1) $$
                        <p>よって、両辺を 2 で割れば、\(\displaystyle S = \\frac{1}{\,2\,}n(n+1) \) と表せる。</p>
                        <p>【別解】
                        <p>自然数の和は、初項 1、公差 1 の等差数列の和である。等差数列の和の公式より、</p>
                        $$ S = \\frac{n}{\,2\,}(a + a_n) = \\frac{n}{\,2\,}(1 + n). $$
                        <p>(※)等差数列の和の公式も、上述の手順と同じ考え方で導出できる。</p>
                        ",
            ],

            [
                'q_type' => 3,
                'q' => "<p>\(\displaystyle \sum_{k=1}^{{$n20}} k^2\) を計算しなさい。</p>",
                'a_type' => 2,
                'a' => ($n20/6)*($n20+1)*(2*$n20+1),
                'e_type' => 3,
                'e' => "<p>公式 \(\displaystyle \sum_{k=1}^n k^2  = \\frac{n}{\,6\,}(n+1)(2n+1) \) に、\(n={$n20}\) を代入すればよい。</p>
                        $$ \sum_{k=1}^{{$n20}} k^2  = \\frac{{$n20}}{\,6\,}({$n20}+1)(2\\times{$n20}+1)
                            = \\frac{{$n20}}{\,6\,} \\times " . $n20 + 1 . " \\times " . 2 * $n20 + 1 . "
                            = " . ($n20/6)*($n20+1)*(2*$n20+1) . ".$$
                        <p>【補足】</p>
                        <p>この公式は導出が面倒なので暗記しておくこと。一応、導出方法も確認しておこう。</p>
                        <p>唐突だが、\( (k+1)^3 = k^3 + 3k^2 + 3k + 1 \) より、\( (k+1)^3 - k^3 = 3k^2 + 3k + 1 \).</p>
                        <p>さて、この左辺の級数和 \(\displaystyle \sum_{k=1}^n \{(k+1)^3 - k^3\} \) は具体的に考えると簡単な形になる。</p>
                        \[
                            \\begin{aligned}
                                \sum_{k=1}^n \{(k+1)^3 - k^3\} &= (2^3 - 1^3) + (3^3 - 2^3) + ... + \{n^3 - (n-1)^3\} + \{(n+1)^3 - n^3\} \\\\
                                    &= (\cancel{2^3} - 1^3) + (\cancel{3^3} - \cancel{2^3}) + ... + \{\cancel{n^3} - \cancel{(n-1)^3}\} + \{(n+1)^3 - \cancel{n^3}\} \\\\
                                    &= (n+1)^3 - 1
                            \\end{aligned}
                        \]
                        <p>これを踏まえて先ほどの方程式 \( (k+1)^3 - k^3 = 3k^2 + 3k + 1 \) の両辺の級数和を考えると、</p>
                        \[
                            \\begin{aligned}
                                \sum_{k=1}^n \{(k+1)^3 - k^3\} &= \sum_{k=1}^n (3k^2 + 3k + 1) \\\\
                                (n+1)^3 - 1 &= 3\sum_{k=1}^n k^2 + 3\sum_{k=1}^n k + \sum_{k=1}^n 1 \\\\
                                (n^3 + 3n^2 + 3n + \cancel{1}) - \cancel{1} &= 3\sum_{k=1}^n k^2 + 3\\times \\frac{1}{\,2\,}n(n+1) + n \\\\
                                3\sum_{k=1}^n k^2 &= (n^3 + 3n^2 + 3n) - \{ 3\\times \\frac{1}{\,2\,}n(n+1) + n \} \\\\
                                    &= n^3 + 3n^2 + 3n - \\frac{3}{\,2\,}n^2 - \\frac{3}{\,2\,}n - n \\\\
                                    &= n^3 + \\frac{3}{\,2\,}n^2 + \\frac{1}{\,2\,}n \\\\
                                    &= \\frac{n}{\,2\,} (2n^2 + 3n + 1) \\\\
                                    &= \\frac{n}{\,2\,} (n+1)(2n+1) \\\\
                                \\therefore \sum_{k=1}^n k^2 &= \\frac{n}{\,6\,} (n+1)(2n+1) \\\\
                            \\end{aligned}
                        \]
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>\(\displaystyle \sum_{k=1}^{{$n5}} k^3\) を計算しなさい。</p>",
                'a_type' => 2,
                'a' => ((1/2)*$n5*($n5+1))**2,
                'e_type' => 3,
                'e' => "<p>公式 \(\displaystyle \sum_{k=1}^n k^3  = \\left\{\\frac{1}{\,2\,}n(n+1) \\right\}^2 \) に、\(n={$n5}\) を代入すればよい。</p>
                        $$ \sum_{k=1}^{{$n5}} k^3  = \\left\{ \\frac{1}{\,2\,} \\times {$n5} \\times ({$n5}+1) \\right\}^2
                            = \\left( \\frac{1}{\,2\,} \\times {$n5} \\times " . $n5 + 1 . " \\right)^2 
                            = " . (1/2)*$n5*($n5+1) . "^2 = " . ((1/2)*$n5*($n5+1))**2 . " .$$
                        <p>【補足】</p>
                        <p>この公式は、\(\displaystyle \sum_{k=1}^n k^2\) と同様に導出が面倒なので暗記しておくこと。</p>
                        <p>\(\displaystyle \sum_{k=1}^n k = \\frac{1}{\,2\,}n(n+1) \) を２乗した形なので覚えやすい。導出は次の通り。</p>
                        <p>唐突だが、\( (k+1)^4 \) を展開する。\(\{(k+1)^2\}^2\) を計算してもよいが、ここでは二項定理を使ってみよう。</p>
                        \[
                            \\begin{aligned}
                                (k+1)^4 &= \sum_{r=0}^4 {}_4 \mathrm{C}_r \, k^{4-r} \, 1^r \\\\
                                    &= {}_4 \mathrm{C}_0 \, k^4 + {}_4 \mathrm{C}_1 \, k^3 + {}_4 \mathrm{C}_2 \, k^2 + {}_4 \mathrm{C}_1 \, k^1 + {}_4 \mathrm{C}_4 \, 1 \\\\
                                    &= k^4 + 4k^3 + 6k^2 + 4k + 1
                            \\end{aligned}
                        \]
                        <p>これより、\(\displaystyle (k+1)^4 - k^4 = 4k^3 + 6k^2 + 4k + 1 \)・・・①.</p>
                        <p>さて、この左辺の級数和は、具体的に考えると簡単な形になる。</p>
                        \[
                            \\begin{aligned}
                                \sum_{k=1}^n \{(k+1)^4 - k^4\} &= (2^4 - 1^4) + (3^4 - 2^4) + ... + \{n^4 - (n-1)^4\} + \{(n+1)^4 - n^4\} \\\\
                                    &= (\cancel{2^4} - 1^4) + (\cancel{3^4} - \cancel{2^4}) + ... + \{\cancel{n^4} - \cancel{(n-1)^4}\} + \{(n+1)^4 - \cancel{n^4}\} \\\\
                                    &= (n+1)^4 - 1
                            \\end{aligned}
                        \]
                        <p>これを踏まえて先ほどの方程式(①)の両辺の級数和を考えると、</p>
                        \[
                            \\begin{aligned}
                                \sum_{k=1}^n \{(k+1)^4 - k^4\} &= \sum_{k=1}^n (4k^3 + 6k^2 + 4k + 1) \\\\
                                (n+1)^4 - 1 &= 4\sum_{k=1}^n k^3 + 6\sum_{k=1}^n k^2 + 4\sum_{k=1}^n k + \sum_{k=1}^n 1 \\\\
                                (n^4 + 4n^3 + 6n^2 + 4n + \cancel{1}) - \cancel{1} &= 4\sum_{k=1}^n k^3 + 6\\times \\frac{n}{\,6\,}(n+1)(2n+1) + 4\\times \\frac{1}{\,2\,}n(n+1) + n \\\\
                                4\sum_{k=1}^n k^3 &= (n^4 + 4n^3 + 6n^2 + 4n) - 6\\times \\frac{n}{\,6\,}(n+1)(2n+1) - 4\\times \\frac{1}{\,2\,}n(n+1) - n \\\\
                                    &= (n^4 + 4n^3 + 6n^2 + 4n) - n(n+1)(2n+1) - 2n(n+1) - n \\\\
                                    &= (n^4 + 4n^3 + 6n^2 + 4n) - n(2n^2+3n+1) - (2n^2+2n) - n \\\\
                                    &= (n^4 + 4n^3 + 6n^2 + 4n) - 2n^3 - 3n^2 -n - 2n^2 -2n - n \\\\
                                    &= n^4 + 2n^3 + n^2 \\\\
                                    &= n^2(n^2 + 2n + 1) \\\\
                                    &= n^2(n+1)^2 \\\\
                                \\therefore \sum_{k=1}^n k^3 &= \\frac{1}{\,4\,}n^2(n+1)^2 = \\left\{\\frac{1}{\,2\,}n(n+1) \\right\}^2. \\\\
                            \\end{aligned}
                        \]
                        ",
            ],
            [
                'q_type' => 1,
                'q' => "初項 {$a}、公差 {$d} の等差数列について、第{$n20}項から第{$n50}項までの和 \(S\) を求めよ。",
                'a_type' => 2,
                'a' => (($n50 - ($n20 - 1)) / 2) * ($this->seq_d_a($a, $d, $n20) + $this->seq_d_a($a, $d, $n50)),
                'e_type' => 3,
                'e' => "<p>初項 \(a\)、公差 \(d\) の等差数列の一般項は、\(a_n = a + (n-1)d\) と表せるので、</p>
                        <p>\(a_{{$n20}} = {$a} + ({$n20}-1)\\times{$d} = " . $this->seq_d_a($a, $d, $n20) . "\).</p>
                        <p>\(a_{{$n50}} = {$a} + ({$n50}-1)\\times{$d} = " . $this->seq_d_a($a, $d, $n50) . "\).</p>
                        <p>すると本問は、\(" . $this->seq_d_a($a, $d, $n20) . ", " . $this->seq_d_a($a, $d, $n20) + $d
                            . ", ... , " . $this->seq_d_a($a, $d, $n50) . "\) という数列の和を求めるのと同じである。</p>
                        <p>この数列の項数は \({$n50} - ({$n20}-1) = " . $n50 - ($n20 - 1) . "\)であり、初項は \(" . $this->seq_d_a($a, $d, $n20) . "\)、公差は \({$d}\) である。</p>
                        <p>等差数列の第 \(n\) 項までの和は、\(\displaystyle S_n = \\frac{n}{\,2\,}(a + a_n)\) と表せるので、</p>
                        $$ S = \\frac{" . $n50 - ($n20 - 1) . "}{\,2\,}(" . $this->seq_d_a($a, $d, $n20) . " + " . $this->seq_d_a($a, $d, $n50) . ")
                            = " . (($n50 - ($n20 - 1)) / 2) * ($this->seq_d_a($a, $d, $n20) + $this->seq_d_a($a, $d, $n50)) . ".$$
                        <p>【補足】</p>
                        <p>等差数列の第 \(n\) 項までの和は、\(\displaystyle S_n = \\frac{n}{\,2\,}\{2a + (n-1)d\}\) とも表せるので、</p>
                        $$ S = \\frac{" . $n50 - ($n20 - 1) . "}{\,2\,}\{2\\times" . $this->seq_d_a($a, $d, $n20) . " + (" . $n50 - ($n20 - 1) . " - 1) \\times{$d}\}
                            = \\frac{" . $n50 - ($n20 - 1) . "}{\,2\,}(" . 2*$this->seq_d_a($a, $d, $n20) . " + " . (($n50 - ($n20 - 1))-1) * $d . ")
                            = " . (($n50 - ($n20 - 1)) / 2) * ($this->seq_d_a($a, $d, $n20) + $this->seq_d_a($a, $d, $n50)) . ".$$
                        <p>と計算しても求まるが、\(\{2a + (n-1)d\}\) の分だけ計算の手間が増える。また、もとの数列に</p>
                        <p>対して \(S = S_{{$n50}} - S_{" . $n20-1 . "}\) でも求まるが、これは級数和の計算が 2 回必要になってしまう。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の数列の初項から第 \(n\) 項までの和を表せ。</p>
                        <p>\({$arr_1_q_str}\)</p>",
                'a_type' => 2,
                'a' => $this->fracnum_to_str($a2*$r2, $r2-1, "", 1) . "({$r2}^n - 1) - {$d_div2_c}n(n+1)",
                'e_type' => 3,
                'e' => "<p>一般項は、\(a_n = {$a2}\cdot {$r2}^n - {$d}n\) と表せるので、</p>
                        \[
                            \\begin{aligned}
                                \sum_{k=1}^n a_k &= \sum_{k=1}^n ({$a2}\cdot {$r2}^k - {$d}k) \\\\
                                    &= " . $a2 * $r2 . "\sum_{k=1}^n {$r2}^{k-1} - {$d}\sum_{k=1}^n k \\\\
                                    &= " . $a2 * $r2 . "\\times \\frac{\,{$r2}^n - 1\,}{{$r2} - 1} - {$d}\\times \\frac{1}{\,2\,}n(n+1) \\\\
                                    &= " . $this->fracnum_to_str($a2*$r2, $r2-1, "", 1) . "({$r2}^n - 1) - {$d_div2_c}n(n+1).                
                            \\end{aligned}
                        \]
                        ",
            ],
        ];
        // $q_index = rand(0,count($questions)-1);
        // $question = $questions[$q_index];

        // チェックボックスの値を取得。
        $flag1 = $request->boolean('flag1');    // 定義の確認問題（公式の証明含む）
        $flag2 = $request->boolean('flag2');    // 計算問題
        $flags = ['flag1' => '基礎', 'flag2' => '計算'];
        if ($flag1 == true && $flag2 == false) {
            $q_index = rand(0,count($questions)-5);
            $question = $questions[$q_index];
        } else if ($flag1 == false && $flag2 == true) {
            $q_index = rand(count($questions)-4, count($questions)-1);
            $question = $questions[$q_index];
        } else {
            $q_index = rand(0,count($questions)-1);
            $question = $questions[$q_index];
        }
        $subject = "custom";    // カスタムの選択ができることを blade に伝える。
        $unitname = "数列（数B）";
        return view('workbook.unit_template', compact('unitname','question','subject','flags'));
    }

    // 等差数列の項（初項、公差、項数）
    private function seq_d_a($a, $d, $n)
    {
        $a_n = $a + ($n - 1) * $d;
        return $a_n;
    }

    // 等差数列の和（初項、公差、項数）
    private function seq_d_s($a, $d, $n)
    {
        $S = $n * (2*$a + ($n-1)*$d) / 2;
        return $S;
    }

    // 等差数列の和（初項、公差、項数、最終項）
    private function seq_d_s2($a, $d, $n, $an)
    {
        $S = $n * ($a + $an) / 2;
        return $S;
    }

    /******* 高校化学 **********/
    // 有効数字
    public function h_sci_significant_figures(Request $request) {
        $e1 = (-1)**rand(1, 2)*rand(1, 10);   // 指数
        $e2 = (-1)**rand(1, 2)*rand(1, 10);   // 指数
        $ep = rand(1, 10);   // 指数

        $a = rand(1, 8);
        $b = rand(1, 8);
        $c = rand(1, 8);
        $d = rand(1, 8);
        $e3 = rand(-6, 2);

        $n = 1000*$a + 100*$b + 10*$c + $d;
        $digit = rand(2, 3);    // 有効数字の桁数
        $n_after = round($n, $digit - 4);   // 四捨五入後の$n
        
        $a_after = substr($n_after, 0, 1);   //四捨五入後の$b
        $b_after = substr($n_after, 1, 1);   //四捨五入後の$b
        $c_after = substr($n_after, 2, 1);   //四捨五入後の$c
        $expo_after = ($e3 + 3) == 1 ? "" : $e3 + 3;    // 最後に 10^1 となったら 10 の指数(0)は非表示

        // 答え（文字列）の生成
        $no2_ans = "{$a_after}.{$b_after}";
        // 有効数字 3 桁のとき
        if ($digit == 3) {
            $no2_ans .= "{$c_after}";
        }

        // 整理後、○○ × 10^0 の場合
        if ($expo_after == 0) {
            $no2_ans .= "";
            $no2_exp_part = "\\fallingdotseq {$no2_ans}";
        // 整理後、○○ × 10^1 の場合
        } elseif ($expo_after == 1) {
            $no2_ans .= "\\times 10";
            $no2_exp_part = "= {$a}.{$b}{$c}{$d} \\times 10^{{$expo_after}} 
                \\fallingdotseq {$no2_ans}";
        } else {
            $no2_ans .= "\\times 10^{{$expo_after}}";
            $no2_exp_part = "= {$a}.{$b}{$c}{$d} \\times 10^{{$expo_after}} 
                \\fallingdotseq {$no2_ans}";
        }

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の値を \(10^n\) の形にまとめなさい。</p>
                        $$ \\frac{\,10^{{$e1}} \\times 10^{{$e2}}\,}{10^{{$ep}}} $$",
                'a_type' => 2,
                'a' => "10^{" . $e1 + $e2 - $ep . "}",
                'e_type' => 3,
                'e' => "$$
                            \\frac{\,10^{{$e1}} \\times 10^{{$e2}}\,}{10^{{$ep}}}
                            = \\frac{\,10^{{$e1}" . $this->add_plus($e2) . "}\,}{10^{{$ep}}}
                            = 10^{" . $e1 + $e2 . "} \\times 10^{{-$ep}}
                            = 10^{" . $e1 + $e2 - $ep . "}
                        $$
                        <p>(※)先に約分してもよい。</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の値を有効数字 {$digit} 桁で表しなさい。</p>
                        $$" . (1000*$a + 100*$b + 10*$c + $d) * 10**$e3 . "$$",
                'a_type' => 2,
                'a' => "{$no2_ans}",
                'e_type' => 3,
                'e' => "$$
                            " . (1000*$a + 100*$b + 10*$c + $d) * 10**$e3 . "
                            {$no2_exp_part}
                        $$",
            ],
 
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];

        $unitname = "有効数字";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    // 物質量
    public function h_sci_mol(Request $request) {
        $n = 0.5 * rand(1, 6);    // モル数（物質量）
        $v = 22.4 * $n; // 体積（L）
        $a = rand(2, 6);
        $ns = 0.1 * rand(1, 8);    // 小さめの n (0.1 ～ 0.8)
        $vl = 250 * rand(1, 2);    // 溶液の体積(mL)
        $MA = 40 + 4 * rand(1, 10);  // 金属 M の原子量
        $Md = 1.2 * rand(1, 4);     // 金属 M の密度(g/cm^3)

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>酸素分子 " . 6 * $n . ".0 × 10\(^{23}\) 個は何 mol か。</p>",
                'a_type' => 2,
                'a' => "{$n} \,\mathrm{mol}",
                'e_type' => 3,
                'e' => "<p>原子や分子 10\(^{23}\) 個のまとまりを、1 mol（モル）という。</p>
                        $$ \\frac{\," . 6 * $n . ".0 \\times 10^{23}\,}{6.0 \\times 10^{23}} = {$n} \,\mathrm{mol}.$$",
            ],
            [
                'q_type' => 3,
                'q' => "<p>標準状態で " . number_format($v, 1) . " L の酸素は何 mol か。</p>",
                'a_type' => 2,
                'a' => "{$n} \,\mathrm{mol}",
                'e_type' => 3,
                'e' => "<p>標準状態での気体は 1 mol で 22.4 L であるから、</p>
                        $$ \\frac{\,"  . number_format($v, 1) . "\,}{\,22.4\,} = {$n} \,\mathrm{mol}.$$",
            ],
            [
                'q_type' => 3,
                'q' => "<p>CO\(_2\) は {$n} mol で何 g か。ただし、原子量は C = 12、O = 16 とする。</p>",
                'a_type' => 2,
                'a' => 44 * $n . "\,\mathrm{g}",
                'e_type' => 3,
                'e' => "<p>CO\(_2\) の分子量は、12 + 16 × 2 = 44。つまり、1 mol につき 44 g なので、</p>
                        <p>{$n} mol の質量は、 44 × {$n} = " . 44 * $n . " g.</p>",
            ],
            [
                'q_type' => 3,
                'q' => "<p>標準状態での窒素 {$n} mol は何 L か。</p>",
                'a_type' => 2,
                'a' => 22.4 * $n . "\,\mathrm{L}",
                'e_type' => 3,
                'e' => "<p>標準状態での気体は 1 mol で 22.4 L であるから、</p>
                        $$ 22.4 \\times {$n} = " . 22.4 * $n . " \,\mathrm{L}.$$",
            ],
            [
                'q_type' => 3,
                'q' => "<p>" . number_format(18 * $n, 1) . " g の水の物質量を求めよ。ただし、原子量は H = 1、O = 16 とする。</p>",
                'a_type' => 2,
                'a' => "{$n}\,\mathrm{mol}",
                'e_type' => 3,
                'e' => "<p>水、つまり H\(_2\)O の分子量は、1 × 2 + 16 = 18。つまり、1 mol につき 18 g なので、</p>
                        $$ \\frac{\," . number_format(18 * $n, 1) . "\,}{\,18\,} = {$n} \,\mathrm{mol}.$$",
            ],
            [
                'q_type' => 3,
                'q' => "<p>炭化水素 C\(_{{$a}}\)H\(_{" . 2 * $a . "}\) の分子量を求めよ。ただし、原子量は H = 1、C = 12 とする。</p>",
                'a_type' => 2,
                'a' => 12*$a + 2*$a,
                'e_type' => 3,
                'e' => "<p>炭化水素 C\(_{{$a}}\)H\(_{" . 2 * $a . "}\) の分子量は、{$a} × 12 + " . 2 * $a . " × 1 = " . 12*$a + 2*$a,
            ],

            [
                'q_type' => 3,
                'q' => "<p>Na\(_2\)CO\(_3\) " . 106 * $ns . " g に含まれるナトリウムイオンは何個か。</p>
                        <p>ただし、原子量は Na = 23、C = 12、O = 16 とする。</p>",
                'a_type' => 2,
                'a' => number_format(12 * $ns, 1) . " × 10^{23} \,個",
                'e_type' => 3,
                'e' => "<p>【①Na\(_2\)CO\(_3\) の分子量を求める】</p>
                        <p>23 × 2 + 12 + 16 × 3 = 46 + 12 + 48 = 106.</p>
                        <p>【②Na\(_2\)CO\(_3\) " . 106 * $ns . " g の物質量を求める】</p>
                        <p>①より、1 mol あたり 106 g なので、" . 106 * $ns . " ÷ 106 = " . $ns . " mol。</p>
                        <p>【③Na\(^+\) の物質量を求める】</p>
                        <p>分子式より、1 mol の Na\(_2\)CO\(_3\) には、2 mol の Na\(^+\) が含まれていることがわかる。</p>
                        <p>よって、Na\(^+\) の物質量は、" . $ns . " × 2 = " . $ns * 2 . " mol。</p>
                        <p>【④Na\(^+\) の個数を求める】</p>
                        <p>1 mol で 6.0 × 10\(^{23}\) 個なので、" . $ns * 2 . " × (6.0 × 10\(^{23}\)) = " . number_format(12 * $ns, 1) . " × 10\(^{23}\) 個。</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>塩化亜鉛（ZnCl\(_2\)）" . 136 * $ns . " g を水に溶かして {$vl} mL にした溶液は何 mol/L か。</p>
                        <p>ただし、原子量は Zn = 65、Cl = 35.5 とする。</p>",
                'a_type' => 2,
                'a' => $ns / ($vl / 1000) . " \,\mathrm{mol/L}",
                'e_type' => 3,
                'e' => "<p>【①ZnCl\(_2\) の分子量を求める】</p>
                        <p>65 + 35.5 × 2 = 65 + 71 = 136.</p>
                        <p>【②ZnCl\(_2\) " . 136 * $ns . " g の物質量を求める】</p>
                        <p>①より、1 mol あたり 136 g なので、" . 136 * $ns . " ÷ 136 = " . $ns . " mol。</p>
                        <p>(※) 1 mol : 136 g = \(x\) mol : " . 136 * $ns . " g を解いて求めてもよい。</p>
                        <p>【③モル濃度を求める】</p>
                        <p>{$vl} mL = " . $vl / 1000 . " L なので、{$ns} mol ÷ " . $vl / 1000 . " L = " . $ns / ($vl / 1000) . " mol/L。</p>
                        ",
            ],
            [
                'q_type' => 3,
                'q' => "<p>ある金属 M の結晶は、その体積 " . $Md * $a . " × 10\(^{-23}\) cm\(^3\) につき 4 個の割合で M の原子が含まれる。 </p>
                        <p>また、金属 M の結晶の密度は {$Md} g/cm\(^3\) である。金属 M の原子量を求めよ。</p>",
                'a_type' => 2,
                'a' =>  ($Md**2 * $a / 4) * 6,
                'e_type' => 3,
                'e' => "<p>体積、個数、密度、原子量と、様々な単位が混在している。わかるものから紐づけしていこう。</p>
                        <p>まず、結晶の体積 " . $Md * $a . " × 10\(^{-23}\) cm\(^3\) につき 4 個の割合で M の原子が含まれるので、</p>
                        <p>1 個あたりの体積は、" . $Md * $a . " × 10\(^{-23}\) ÷ 4 = <span class=\"underline\">" . $Md * $a / 4 . " × 10\(^{-23}\) cm\(^3\)/個</span>である。</p>
                        <p>次に、この " . $Md * $a / 4 . " × 10\(^{-23}\) cm\(^3\) の結晶、つまり M 原子 1 個あたりで何 g に相当するかを考える。</p>
                        <p>M 原子 1 個あたりの質量を m [g] とすると、{$Md} [g] : 1 [cm\(^3\)] = m [g] : " . $Md * $a / 4 . " × 10\(^{-23}\) [cm\(^3\)] が成り立つ。</p>
                        <p>これを解いて、m = {$Md} × (" . $Md * $a / 4 . " × 10\(^{-23}\)) = <span class=\"underline\">" . $Md**2 * $a / 4 . " × 10\(^{-23}\) g/個</span>。すると、原子量とは原子 6.0 × 10\(^{23}\) 個</p>
                        <p>（1 mol）分の質量のことなので、(" . $Md**2 * $a / 4 . " × 10\(^{-23}\))[g/個] × (6.0 × 10\(^{23}\))[個/mol] = " . ($Md**2 * $a / 4) * 6 . "[g/mol].</p>
                        ",
            ],
        ];
        // $q_index = rand(0,count($questions)-1);
        // $question = $questions[$q_index];

        // チェックボックスの値を取得。
        $flag1 = $request->boolean('flag1');    // 定義の確認問題（公式の証明含む）
        $flag2 = $request->boolean('flag2');    // 計算問題
        $flags = ['flag1' => '基礎', 'flag2' => '実践'];
        if ($flag1 == true && $flag2 == false) {
            $q_index = rand(0, 5);
            $question = $questions[$q_index];
        } else if ($flag1 == false && $flag2 == true) {
            $q_index = rand(6, count($questions)-1);
            $question = $questions[$q_index];
        } else {
            $q_index = rand(0,count($questions)-1);
            $question = $questions[$q_index];
        }
        $subject = "custom";    // カスタムの選択ができることを blade に伝える。
        $unitname = "物質量";
        return view('workbook.unit_template', compact('unitname','question','subject','flags'));
    }


    // 緩衝液
    public function h_sci_buffer_solution() {

        /***** パラメータ *****/
        $m_seed = [2, 3];
        $m = $m_seed[rand(0, count($m_seed) - 1)];    // 調整用の定数（(1)で log_2, log_3, log_5 を出すため）
        /***** 変数設定 *****/
        $n_CH3COONa = 0.02 * rand(1, 3);   // はじめの酢酸ナトリウムの物質量(mol)
        $n_CH3COOH = $m * $n_CH3COONa;   // はじめの酢酸の物質量(mol)

        $C_CH3COOH = 10 * $n_CH3COOH / rand(1, 2);   // 酢酸のモル濃度(mol/L)
        $V_CH3COOH = $n_CH3COOH / $C_CH3COOH;   // 酢酸の体積(L)
        $C_CH3COONa = 10 * $n_CH3COONa / rand(1, 2);   // 酢酸ナトリウムのモル濃度(mol/L)
        $V_CH3COONa = $n_CH3COONa / $C_CH3COONa;   // 酢酸ナトリウムの体積(L)
        // $V_CH3COONa = 0.1 * rand(1, 2);   // 酢酸ナトリウムの体積(L)

        do {
            $n_NaOH = 0.01 * rand(1, 4); // 追加するNaOH結晶の物質量(mol)
        } while($n_NaOH == $n_CH3COOH);
        $Ka = 2.7;  // 酢酸の電離定数(×10^-5 mol/L)
        $log10_2 = 0.3;
        $log10_27 = 0.43;

        /***** 途中計算用の値 *****/
        $V_mixed = $V_CH3COOH + $V_CH3COONa;   // 混ぜた後の体積(L)

        $ratio_n = $this->simplify_fraction($n_CH3COOH * 100, $n_CH3COONa * 100);   // モル比（分母と分子を整数で入力するため100倍しておく）
        $ratio_n_str = $this->fracnum_to_str($n_CH3COOH * 100, $n_CH3COONa * 100, "", 1);
        $ratio_n2 = $this->simplify_fraction($n_CH3COOH * 100 - $n_NaOH * 100, ($n_CH3COONa + $n_NaOH) * 100);   // モル比（NaOH結晶投入後）
        $ratio_n2_str = $this->fracnum_to_str($n_CH3COOH * 100 - $n_NaOH * 100, ($n_CH3COONa + $n_NaOH) * 100, "", 1);

        $log10_m = round(log($m, 10), 2);
        $log10_m_str = number_format($log10_m, 2);
        $log10_no2n = round(log($ratio_n2['numerator'], 10), 2);
        $log10_no2n_str = number_format($log10_no2n, 2);
        $log10_no2d = round(log($ratio_n2['denominator'], 10), 2);
        $log10_no2d_str = number_format($log10_no2d, 2);

        $q2_part = "\log_{10} {$m} = {$log10_m_str},\,";
        if (($ratio_n2['numerator'] != 1) && ($ratio_n2['numerator'] != $m)) {
            $q2_part .= "\log_{10} {$ratio_n2['numerator']} = {$log10_no2n_str},\,";
        }
        if (($ratio_n2['denominator'] != 1) && ($ratio_n2['denominator'] != $m) && ($ratio_n2['denominator'] != $ratio_n2['numerator'])) {
            $q2_part .= "\log_{10} {$ratio_n2['denominator']} = {$log10_no2d_str},\,";
        }

        if ($ratio_n2['denominator'] == 1) {
            $ans2 = -$log10_no2n - $log10_27 + 5;
            $e2_part = "
                &= -(\log_{10} " . $ratio_n2['numerator'] . " + \log_{10} {$Ka} + \log_{10} 10^{-5}) \\\\
                &= -\log_{10} " . $ratio_n2['numerator'] . " - \log_{10} {$Ka} - \log_{10} 10^{-5} \\\\
                &= -{$log10_no2n_str} - {$log10_27} + 5  = {$ans2} \\\\
            ";
        } else {
            $ans2 = -$log10_no2n + $log10_no2d - $log10_27 + 5;
            $e2_part = "
                &= -(\log_{10} " . $ratio_n2['numerator'] . " - \log_{10} " . $ratio_n2['denominator'] . " + \log_{10} {$Ka} + \log_{10} 10^{-5}) \\\\
                &= -\log_{10} " . $ratio_n2['numerator'] . " + \log_{10} " . $ratio_n2['denominator'] . " - \log_{10} {$Ka} - \log_{10} 10^{-5}) \\\\
                &= -{$log10_no2n_str} + {$log10_no2d_str} - {$log10_27} + 5  = {$ans2} \\\\
            ";
        }
        $e2_part2 = ($ratio_n2['numerator'] == 4 || $ratio_n2['denominator'] == 4)
            ? "(※)\log_{10} 4 = \log_{10} 2^2 = 2\log_{10} 2 を使って計算してもよい。"
            : ""
        ;

        /***** 各水溶液の物質量の表 *****/
        $td_class_common = "border border-gray-400 px-5 py-0 text-base";
        $td_class_mol = $td_class_common . " w-30";
        $table1 = "
            <table class=\"border-collapse border border-gray-400 m-auto table-fixed mt-4 text-center\" cellpadding=\"5\">
                <tr class=\"bg-gray-100\">
                    <td class=\"{$td_class_common}\" rowspan=\"2\">溶液</td>
                    <td class=\"{$td_class_common}\" rowspan=\"2\">体積</td>
                    <td class=\"{$td_class_common}\" colspan=\"6\">物質量(mol)</td>
                </tr>
                <tr class=\"bg-gray-100\">
                    <td class=\"{$td_class_mol}\">\(\mathrm{CH_3 COOH}\)</td>
                    <td class=\"{$td_class_mol}\">\(\mathrm{CH_3 COO^-}\)</td>
                    <td class=\"{$td_class_mol}\">\(\mathrm{H^+}\)</td>
                    <td class=\"{$td_class_mol}\">\(\mathrm{Na^+}\)</td>
                    <td class=\"{$td_class_mol}\">\(\mathrm{OH^-}\)</td>
                    <td class=\"{$td_class_mol}\">\(\mathrm{H_2 O}\)</td>
                </tr>
                <tr class=\"bg-gray-100\">
                    <td class=\"{$td_class_common}\">
                        <div>①酢酸水溶液</div>
                        <div>(電離平衡)</div>
                    </td>
                    <td class=\"{$td_class_common}\">\({$V_CH3COOH}\,\mathrm{L}\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_CH3COOH}(1-\alpha)\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_CH3COOH}\alpha\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_CH3COOH}\alpha\)</td>
                    <td class=\"{$td_class_mol}\">\(\)</td>
                    <td class=\"{$td_class_mol}\">\(\)</td>
                    <td class=\"{$td_class_mol}\">\(\)</td>
                </tr>
                <tr class=\"bg-gray-100\">
                    <td class=\"{$td_class_common}\">
                        <div>②酢酸ナトリウム</div>
                        <div>水溶液(電離後)</div>
                    </td>
                    <td class=\"{$td_class_common}\">\({$V_CH3COONa}\,\mathrm{L}\)</td>
                    <td class=\"{$td_class_mol}\">\(\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_CH3COONa}\)</td>
                    <td class=\"{$td_class_mol}\">\(\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_CH3COONa}\)</td>
                    <td class=\"{$td_class_mol}\">\(\)</td>
                    <td class=\"{$td_class_mol}\">\(\)</td>
                </tr>
                <tr class=\"bg-gray-100\">
                    <td class=\"{$td_class_common}\">
                        <div>③混ぜた直後</div>
                        <div>(①+②)</div>
                    </td>
                    <td class=\"{$td_class_common}\">\({$V_mixed}\,\mathrm{L}\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_CH3COOH}(1-\alpha)\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_CH3COONa} + {$n_CH3COOH}\alpha\\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_CH3COOH}\alpha\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_CH3COONa}\)</td>
                    <td class=\"{$td_class_mol}\">\(\)</td>
                    <td class=\"{$td_class_mol}\">\(\)</td>
                </tr>
                <tr class=\"bg-gray-100\">
                    <td class=\"{$td_class_common}\">
                        <div>④平衡状態</div>
                        <div>(①＋②)</div>
                    </td>
                    <td class=\"{$td_class_common}\">\({$V_mixed}\,\mathrm{L}\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_CH3COOH}- \Delta\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_CH3COONa} + \Delta\\)</td>
                    <td class=\"{$td_class_mol}\">\(\Delta\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_CH3COONa}\)</td>
                    <td class=\"{$td_class_mol}\">\(\)</td>
                    <td class=\"{$td_class_mol}\">\(\)</td>
                </tr>
            </table>";

        $table2 = "
            <table class=\"border-collapse border border-gray-400 m-auto table-fixed mt-4 text-center\" cellpadding=\"5\">
                <tr class=\"bg-gray-100\">
                    <td class=\"{$td_class_common}\" rowspan=\"2\">溶液</td>
                    <td class=\"{$td_class_common}\" rowspan=\"2\">体積</td>
                    <td class=\"{$td_class_common}\" colspan=\"6\">物質量(mol)</td>
                </tr>
                <tr class=\"bg-gray-100\">
                    <td class=\"{$td_class_mol}\">\(\mathrm{CH_3 COOH}\)</td>
                    <td class=\"{$td_class_mol}\">\(\mathrm{CH_3 COO^-}\)</td>
                    <td class=\"{$td_class_mol}\">\(\mathrm{H^+}\)</td>
                    <td class=\"{$td_class_mol}\">\(\mathrm{Na^+}\)</td>
                    <td class=\"{$td_class_mol}\">\(\mathrm{OH^-}\)</td>
                    <td class=\"{$td_class_mol}\">\(\mathrm{H_2 O}\)</td>
                </tr>
                <tr class=\"bg-gray-100\">
                    <td class=\"{$td_class_common}\">
                        <div>(1)の混合溶液</div>
                        <div>(平衡状態)</div>
                    </td>
                    <td class=\"{$td_class_common}\">\({$V_mixed}\,\mathrm{L}\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_CH3COOH}- \Delta\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_CH3COONa} + \Delta\\)</td>
                    <td class=\"{$td_class_mol}\">\(\Delta\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_CH3COONa}\)</td>
                    <td class=\"{$td_class_mol}\">\(\)</td>
                    <td class=\"{$td_class_mol}\">\(\)</td>
                </tr>
                <tr class=\"bg-gray-100\">
                    <td class=\"{$td_class_common}\">
                        <div>NaOHの結晶を</div>
                        <div>入れた直後</div>
                    </td>
                    <td class=\"{$td_class_common}\">\({$V_mixed}\,\mathrm{L}\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_CH3COOH} - \Delta\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_CH3COONa} + \Delta\\)</td>
                    <td class=\"{$td_class_mol}\">\(\Delta\)</td>
                    <td class=\"{$td_class_mol}\">\(" . $n_CH3COONa + $n_NaOH . "\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_NaOH}\)</td>
                    <td class=\"{$td_class_mol}\">\(\)</td>
                </tr>
                <tr class=\"bg-gray-100\">
                    <td class=\"{$td_class_common}\">
                        <div>(2)の混合溶液</div>
                        <div>(平衡状態)</div>
                    </td>
                    <td class=\"{$td_class_common}\">\({$V_mixed}\,\mathrm{L}\)</td>
                    <td class=\"{$td_class_mol}\">\(" . $n_CH3COOH - $n_NaOH . "- \Delta\)</td>
                    <td class=\"{$td_class_mol}\">\(" . $n_CH3COONa + $n_NaOH . " + \Delta\\)</td>
                    <td class=\"{$td_class_mol}\">\(\Delta\)</td>
                    <td class=\"{$td_class_mol}\">\(" . $n_CH3COONa + $n_NaOH . "\)</td>
                    <td class=\"{$td_class_mol}\">\(0\)</td>
                    <td class=\"{$td_class_mol}\">\({$n_NaOH}\)</td>
                </tr>
            </table>";

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）、5:グラフ描画
        $questions = [
            [
                'q_type' => 3,
                'q' => "
                    <div class=\"leading-[2] mt-4\">
                        <p>
                            (1) {$C_CH3COOH} mol/L 酢酸水溶液 " . $V_CH3COOH * 1000 . " mL と
                            {$C_CH3COONa} mol/L 酢酸ナトリウム水溶液 " . $V_CH3COONa * 1000 . " mL の混合水溶液の pH を求めよ。
                        </p>
                        <p>
                            (2) さらに NaOH の結晶 {$n_NaOH} mol を溶かしたときの pH を求めよ。ただし、溶液の体積変化はないものとする。
                        </p>
                        <p>(※)酢酸の電離定数 
                            <span class=\"text-base\">
                                \(\mathrm{
                                    K_a = {$Ka} \\times 10^{-5},\,
                                    {$q2_part}
                                    \log_{10} 2.7 = {$log10_27}
                                }\)
                            </span> とする。
                        </p>
                    </div>
                ",
                'a_type' => 2,
                'a' => "(1)\," .-$log10_m - $log10_27 + 5 . "\,\,(2)\,{$ans2}",
                'e_type' => 3,
                'e' => "
                    <p class=\"font-bold\">
                        (1) {$C_CH3COOH} mol/L 酢酸水溶液 " . $V_CH3COOH * 1000 . " mL と
                        {$C_CH3COONa} mol/L 酢酸ナトリウム水溶液 " . $V_CH3COONa * 1000 . " mL の混合水溶液の pH を求めよ。
                    </p>
                    <div class=\"leading-[2] text-left pl-5\">
                        <p>酢酸は、水に溶かすと次のように電離する。</p>
                        $$ \mathrm{CH_3 COOH \\rightleftharpoons CH_3 COO^- + H^+} $$
                        <p>酢酸水溶液には、{$C_CH3COOH} mol/L × {$V_CH3COOH} L = {$n_CH3COOH} mol の酢酸が溶けている。電離前後の各物質のモル比は</p>
                        <p>
                            1 : 1 : 1 なので、酢酸の電離度を \(\alpha\) とすると、生じる \(\mathrm{CH_3 COO^-,\,H^+}\) の物質量は
                            \({$n_CH3COOH}\,\alpha\) mol。
                        </p>
                        <p>
                            \(\mathrm{CH_3 COOH}\) の物質量は電離した分だけ減るので、
                            \({$n_CH3COOH} - {$n_CH3COOH}\,\alpha = {$n_CH3COOH}(1 - \alpha)\) mol（下表①）。
                        </p>

                        <p class=\"mt-4\">また、酢酸ナトリウムは水に溶かすと次のように電離する。</p>
                        $$ \mathrm{CH_3 COONa \\to CH_3 COO^- + Na^+} $$
                        <p>酢酸ナトリウム水溶液には、{$C_CH3COONa} mol/L × {$V_CH3COONa} L = {$n_CH3COONa} mol の酢酸ナトリウムが溶けている。</p>
                        <p>塩は完全に電離するため、\(\mathrm{CH_3 COONa}\) は残らない。こちらも電離前後の各物質のモル比は</p>
                        <p>1 : 1 : 1 なので、生じる \(\mathrm{CH_3 COO^-,\,Na^+}\) の物質量は \({$n_CH3COONa}\) mol（下表②）。</p>
                        
                        <p class=\"mt-4\">これらの水溶液を混ぜた直後は下表③の状態に、しばらくすると下表④の平衡状態に落ち着く。</p>
                        <p>①では酢酸が \({$n_CH3COOH}\,\alpha\) mol 電離していたが、②で多量の \(\mathrm{CH_3 COO^-}\) が加わったことで左に平衡が移り、</p>
                        <p>\(\mathrm{CH_3 COOH}\) はほぼ電離していない状態になると考えてよい。下表では \(\Delta \ll 1\) を用いている。</p>
                        
                        {$table1}

                        <p class=\"mt-4\">ここまで整理出来れば、あとは④の状態について pH を求めればよい。まず \(\mathrm{[H^+]}\) を求める。</p>
                        <p>酢酸の電離定数 \(\mathrm{K_a = {$Ka} \\times 10^{-5}}\) がわかっているので、電離定数の定義から、</p>
                        $$ \mathrm{\\frac{\,[CH_3 COO^-][H^+]\,}{[CH_3 COOH]} = {$Ka} \\times 10^{-5}} $$
                        <p>これに表④からわかる濃度を代入していく。\(\Delta \ll 1\) であることを考慮すれば、</p>
                        \[
                            \\begin{aligned}
                                \mathrm{[H^+]}
                                    &= \mathrm{\\frac{\,[CH_3 COOH]\,}{[CH_3 COO^-]}} \\times {$Ka} \\times 10^{-5} 
                                        = \\frac{\,
                                            \\frac{
                                                {$n_CH3COOH} - \Delta
                                            }{
                                                {$V_mixed}
                                            }
                                        \,}{
                                            \\frac{
                                                {$n_CH3COONa} + \Delta
                                            }{
                                                {$V_mixed}
                                            }
                                        } \\times {$Ka} \\times 10^{-5} \\\\
                                    &\\fallingdotseq \\frac{\,{$n_CH3COOH}\,}{\,{$n_CH3COONa}\,} \\times {$Ka} \\times 10^{-5}
                                        = {$ratio_n_str} \\times {$Ka} \\times 10^{-5} \\\\
                            \\end{aligned}
                        \]
                        <p>よって、</p>
                        \[
                            \\begin{aligned}
                                \mathrm{pH}
                                    &= -\log_{10} \mathrm{[H^+]}
                                        = -\log_{10} ({$ratio_n_str} \\times {$Ka} \\times 10^{-5}) \\\\
                                    &= -(\log_{10} {$ratio_n_str} + \log_{10} {$Ka} + \log_{10} 10^{-5}) \\\\
                                    &= -\log_{10} {$ratio_n_str} - \log_{10} {$Ka} - \log_{10} 10^{-5} \\\\
                                    &= -{$log10_m_str} - {$log10_27} + 5  = " . -$log10_m - $log10_27 + 5 . "
                            \\end{aligned}
                        \]
                    </div>            

                    <p class=\"font-bold\">
                        (2) さらに NaOH の結晶 {$n_NaOH} mol を溶かしたときの pH を求めよ。ただし、溶液の体積変化はないものとする。
                    </p>
                    <div class=\"leading-[2] text-left pl-5\">
                        <p>\(\mathrm{NaOH}\) は、水に溶かすと \(\mathrm{Na^+}\) と \(\mathrm{OH^-}\) に電離する。この \(\mathrm{OH^-}\) は、酢酸と中和反応を起こす。</p>
                        $$ \mathrm{CH_3 COOH + OH^- \\to CH_3 COO^- + H_2 O} $$
                        <p>\(\mathrm{NaOH}\) {$n_NaOH} mol からは、\(\mathrm{OH^-}\) も {$n_NaOH} mol 生じる。これが中和することで、\(\mathrm{CH_3 COOH}\) は{$n_NaOH} mol 減り、</p>
                        <p>\(\mathrm{CH_3 COO^-}\) は {$n_NaOH} mol 増える。すると、下表の最下行の状態になる。</p>

                        {$table2}

                        <p class=\"mt-4\">あとは最下行の平衡状態について、(1)の手順と同様に pH を求めればよい。電離定数の定義から、</p>
                        $$ \mathrm{\\frac{\,[CH_3 COO^-][H^+]\,}{[CH_3 COOH]} = {$Ka} \\times 10^{-5}} $$
                        <p>これに表からわかる濃度を代入していく。\(\Delta \ll 1\) であることを考慮すれば、</p>
                        \[
                            \\begin{aligned}
                                \mathrm{[H^+]}
                                    &= \mathrm{\\frac{\,[CH_3 COOH]\,}{[CH_3 COO^-]}} \\times {$Ka} \\times 10^{-5} 
                                        = \\frac{\,
                                            \\frac{
                                                " . ($n_CH3COOH - $n_NaOH) . "- \Delta
                                            }{
                                                {$V_mixed}
                                            }
                                        \,}{
                                            \\frac{
                                                " . ($n_CH3COONa + $n_NaOH) . " + \Delta
                                            }{
                                                {$V_mixed}
                                            }
                                        } \\times {$Ka} \\times 10^{-5} \\\\
                                    &\\fallingdotseq \\frac{\," . $n_CH3COOH - $n_NaOH . "\,}{" . $n_CH3COONa + $n_NaOH . "} \\times {$Ka} \\times 10^{-5}
                                        = {$ratio_n2_str} \\times {$Ka} \\times 10^{-5} \\\\
                            \\end{aligned}
                        \]
                        <p>よって、</p>
                        \[
                            \\begin{aligned}
                                \mathrm{pH}
                                    &= -\log_{10} \mathrm{[H^+]}
                                        = -\log_{10} \\left({$ratio_n2_str} \\times {$Ka} \\times 10^{-5} \\right) \\\\
                                    {$e2_part}
                            \\end{aligned}
                        \]
                        {$e2_part2}
                    </div>
                ",
            ],
        ];
        $q_index = rand(0,count($questions)-1);
        $question = $questions[$q_index];
        $unitname = "緩衝液";
        return view('workbook.unit_template', compact('unitname','question'));
    }

    /******* 高校英語 **********/
    // 関係詞
    public function h_eng_relative(Request $request) {
        // $exp_common = '<p>主語(S)+動詞(V)+目的語(O)のあとに不定詞がつながる用法。</p>
        //                 <p>この形でよく使われる動詞に、want、tell、help、let がある。</p>';
        $sentences = [
            [
                'e1' => 'I know the man.',
                'e2' => 'You saw him yesterday.',
                'e12' => "I know the man <span class=\"underline\">whom</span> you saw yesterday.",
                'j' => '私はあなたが昨日会った男性を知っている。',
                'exp' => "<p>「私はその男性を知っている。」＋「あなたはその男性に昨日会った。」</p>
                        <p>先行詞は the man で、him と同じ人物である。人で目的格なので whom を使う。</p>
                        <p>ただし、whom は文章体であり、口語では who とすることも多い。</p>
                        <p>省略も可能なので、一つの文にまとめるなら次の２つも正解である。</p>
                        <p>I know the man <span class=\"underline\">who</span> you saw yesterday.</p>
                        <p>I know the man you saw yesterday.</p>
                        <p>【参考：「Evergreen（第11版）」p.322】
                        <p>もし穴埋めかつ選択肢に who も whom もある場合、whom を選んでおくとよい。</p>
                        <p>また、先行詞が人のときの関係代名詞（目的格）は whom を使うことが多いが、</p>
                        <p>選択問題で選択肢に whom がなければ that でもよい。よって、次も正解。</p>
                        <p>I know the man <span class=\"underline\">that</span> you saw yesterday.</p>"
            ],
            [
                'e1' => 'I know his house.',
                'e2' => 'Its roof is green.',
                'e12' => "I know his house <span class=\"underline\">whose</span> roof is green.",
                'j' => '私は屋根が緑色である彼の家を知っている。',
                'exp' => "<p>「私は彼の家を知っている。」＋「その家の屋根は緑色だ。」</p>
                        <p>先行詞は his house で、Its roof の It と同じである。所有格は、人でもものでも whose を使う。</p>
                        <p>なお、関係詞を使わずに \"I know his house with green roof.\" と表現することも可能。</p>"
            ],
            [
                'e1' => 'I am not the man.',
                'e2' => 'I was the man.',
                'e12' => "I am not the man <span class=\"underline\">that</span> I was.",
                'j' => '私は以前の私とは違う。',
                'exp' => "<p>「私はその男ではない。」＋「私は（以前は）その男だった。」</p>
                        <p>先行詞が人の性質や状態を表し、関係代名詞が関係代名詞節で補語(C)であるときは that を使う。</p>
                        <p>【参考：Evergreen（第11版）p.325 PLUS60⑤】</p>
                        <p>この例文では関係代名詞節が\"I(S) was(V) the man(C)\"であり、the man は補語である。</p>
                        <p>やや抽象的な文なのでわかりにくいと思うが、よくある表現なので慣れてしまうこと。</p>
                        <p>「その男」というより「そのような男」と解釈したほうがわかりやすいかもしれない。</p>"
            ],
            [
                'e1' => 'Tokyo is a historic city.',
                'e2' => 'I lived there ten years ago.',
                'e12' => "Tokyo is historic city <span class=\"underline\">where</span> I lived ten years ago.",
                'j' => '私が10年前に住んでいた東京は歴史的な都市だ。',
                'exp' => "<p>「東京は歴史的な都市だ。」＋「私は10年前そこに住んでいた。」</p>
                        <p>Tokyo = there なので、これを関係詞にする。there は「そこに（副詞）」なので、関係副詞 where を使う。</p>
                        <p>なお、histricは「歴史上有名な」、histricalは「歴史上実在した」「歴史に関する」の意味で使う。</p>
                        <p>【参考：Anchor Cosmica（第4刷）p.881】</p>"
            ],
            [
                'e1' => 'Tokyo is a historic city.',
                'e2' => 'I want to visit it someday.',
                'e12' => "Tokyo is a historic city <span class=\"underline\">which</span> I want to visit someday.",
                'j' => '東京は、私がいつか訪れたい歴史的な都市だ。',
                'exp' => "<p>「東京は歴史的な都市だ。」＋「私はいつかそこを訪れたい。」</p>
                        <p>Tokyo = it なので、これを関係詞にする。it は「そこ（名詞）」なので、関係代名詞 which を使う。</p>
                        <p>関係詞というよりも、visit が他動詞であることを問う問題といえる。</p>
                        <p>visit の後ろには名詞が来るので、visit there と副詞を置くことはできない。よって、関係副詞 where は使えない。</p>"
            ],
            [
                'e1' => 'You have the thing.',
                'e2' => 'Give me the thing.',
                'e12' => "Give me <span class=\"underline\">what</span> you have.",
                'j' => 'あなたが持っているものを渡しなさい。',
                'exp' => "<p>「あなたはそれを持っている。」＋「私にそれを渡しなさい。」</p>
                        <p>the thing が共通なので関係詞にすると、\"Give me <span class=\"underline\">the thing which</span> you have.\"となる。</p>
                        <p>この the thing which をひとまとめにしたのが what である。ただ繋げるだけなら</p>
                        <p>\"Give me the thing which you have.\"でも正しいが、what の使い方にも慣れておくこと。</p>"
            ],
            [
                'e1' => 'The time will come.',
                'e2' => 'You will feel happy then.',
                'e12' => "The time will come <span class=\"underline\">when</span> you will feel happy.",
                'j' => 'あなたが幸せを感じる時が来るでしょう。',
                'exp' => "<p>「その時は来るだろう。」＋「あなたはその時幸せを感じる。」</p>
                        <p>the time と then が対応する。then は副詞なので、関係副詞 when を使う。</p>
                        <p>then は過去にも未来にも使うことも抑えておこう。</p>
                        <p>なお、then を at that time と表現するときは、that time が関係代名詞 which になる。</p>
                        <p>The time will come. + You will feel happy at that time.</p>
                        <p>= The time will come <span class=\"underline\">at which</span> you will feel happy.
                        <p>また、<span class=\"underline\">The time you will feel happy(S)</span> will come. と表現することも可能だが、</p>
                        <p>英語は主語が大きくなることを好まないので、関係詞を使った表現もできるようにしておこう。</p>
                        "
            ],
            [
                'e1' => 'He changed his job for some reason.',
                'e2' => 'Do you know the reason?',
                'e12' => "Do you know the reason <span class=\"underline\">why</span> he changed his job?",
                'j' => '彼が仕事を変えた理由を知っていますか。',
                'exp' => "<p>「彼は何らかの理由で仕事を変えた。」＋「あなたはその理由を知っていますか。」</p>
                        <p>the reason が共通なので、関係代名詞 which を使って次のように繋げられる。</p>
                        <p>Do you know the reason <span class=\"underline\">which</span> he changed his job for?</p>
                        <p>= Do you know the reason <span class=\"underline\">for which</span> he changed his job?</p>
                        <p>(※)関係代名詞は前置詞ごと前に持ってくることができる。</p>
                        <p>ただし、the reason for which をまとめて the reason why とすることが一般的であるため、</p>
                        <p>解答例は上述のようにした。さらに言えば、the reason も省略されることが多いそうなので、
                        <p>\"Do you know <span class=\"underline\">why</span> he changed his job?\"でもよい。確かに言わんとすることは十分伝わる。</p>
                        <p>【参考：Evergreen（第11刷）p.336】</p>
                        "
            ],
            [
                'e1' => 'This is the way.',
                'e2' => 'She reached her destination in the way.',
                'e12' => "This is the way <span class=\"underline\">that</span> she reached her destination.",
                'j' => 'このようにして彼女は目的地にたどり着いた。',
                'exp' => "<p>「これがその方法である。」＋「彼女はその方法で目的地にたどり着いた。」</p>
                        <p>the way が共通なので、関係代名詞 which を使って次のように繋げられる。</p>
                        <p>This is the way <span class=\"underline\">which</span> she reached her destination in.</p>
                        <p>= This is the way <span class=\"underline\">in which</span> she reached her destination.</p>
                        <p>(※)関係代名詞は前置詞ごと前に持ってくることができる。</p>
                        <p>さて、この in which をまとめて how とできそうであるが、なぜか the way how とは言わないらしい。</p>
                        <p>代わりに the way that が使われるため、解答例は上述の通り that を用いた。</p>
                        <p>まあ言語と言うのは文法（理屈）ありきではなく、実際の使用例ありきなのだから</p>
                        <p>受け入れるしかない。なお、この in which や that は省略することもできる。</p>
                        <p>なお、the way that までまとめて how とすることはできるので以下も正解。</p>
                        <p>This is <span class=\"underline\">how</span> she reached her destination.</p>
                        <p>【参考：Evergreen（第11刷）p.336】</p>
                        "
            ],
        ];
        $idx = rand(0, count($sentences)-1);
        $s = $sentences[$idx];

        // q：問、a：答、e：解説
        // type・・・1:短文（数式なし or 部分的数式）、2:短文（全体的に数式）、3:複数行（htmlタグあり）、4:2行（変数あり）
        $questions = [
            [
                'q_type' => 3,
                'q' => "<p>次の２つの文を、関係詞を使って１つの文にまとめなさい。</p>
                        <p>{$s['e1']} + {$s['e2']}</p>",
                'a_type' => 3,
                'a' => "<p>{$s['e12']}</p>
                        <p>（{$s['j']}）</p>",
                'e_type' => 3,
                'e' => "{$s['exp']}",
            ],
            [
                'q_type' => 3,
                'q' => "<p>次の文を、関係詞を使わずに２つの文にわけなさい。</p>
                        <p>{$s['e12']}</p>",
                'a_type' => 3,
                'a' => "<p>{$s['e1']} + {$s['e2']}</p>",
                'e_type' => 3,
                'e' => "{$s['exp']}",
            ],
        ];
        // チェックボックス「結合」「分解」の値を取得。
        $unite = $request->boolean('unite');
        $separate = $request->boolean('separate');
        if ($unite == true && $separate == false) {
            $question = $questions[0];            
        } else if ($unite == false && $separate == true) {
            $question = $questions[1];            
        } else {
            $q_index = rand(0,count($questions)-1);
            $question = $questions[$q_index];
        }
        $subject = "unite";   // 結合or分解の問題であることをbladeに伝える。
        $unitname = "関係詞";
        return view('workbook.unit_template', compact('unitname','question','subject'));
    }

    /******* javaScript **********/
    // かけ算のひっ算
    public function js_long_multiplication() {
        $sentence = "
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">概要</h3>
            掛け算の筆算でやっていることを、図形で考えてみます。

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">２桁同士の掛け算の例</h3>
            具体例として、\(21 \\times 32\) を考えます。

            <h4 class=\"text-xl font-bold mt-4\">ひっ算</h4>
            <div class=\"pl-4\">
                \\[
                    \\begin{aligned}
                        \Large{
                            \\begin{array}{rr}
                                &amp; 21 \\\\
                                \\times) &amp; 32 \\\\ \hline
                                &amp; 42 \\\\
                                &amp; 63 \hspace{0.65em} \\\\ \hline
                                &amp; 672
                            \\end{array}
                        }
                    \\end{aligned}
                \\]

                これは、次のように計算しているのと同じです。
                <div class=\"mx-auto w-1/3\">
                <div>\(21 × 32 \)</div>
                <div>\(= 21 × (30+2)\)</div>
                <div>\( = \)<span class=\"text-blue-700\">\((21 \\times 30)\)</span> \( + \) <span class=\"text-green-600\">\((21 \\times 2)\)</span>
                \( = \) <span class=\"text-blue-700\">\( 630\)</span> \( + \) <span class=\"text-green-600\">\(42\)</span></div>
                <div>\( = 672\)</div>
                </div>
            </div>

            <h4 class=\"text-xl font-bold mt-4\">長方形の面積で考える</h4>
            <div class=\"pl-4\">
                上記の例は、縦21cm\(\\times\)横32cm の長方形の面積を求める問題に置き換えられます。

                横の長さを<span class=\"text-blue-700\">30cm</span>と<span class=\"text-green-600\">2cm</span>に分割し、それぞれの面積を足せば全体の面積が求まります。

                <!-- 長方形 -->
                <div class=\"w-1/3 mx-auto\">
                    <table>
                        <thead>
                            <tr>
                                <th></th>
                                <th class=\"text-center\">30cm</th>
                                <th>2cm</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th class=\"rotate90\">21cm</th>
                                <td class=\"w-[300px] h-[210px] text-white bg-blue-700 text-center align-middle font-bold\">630㎠</td>
                                <td class=\"w-[20px] h-[210px] text-white bg-green-600 text-center align-middle font-bold\">42㎠</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">好きな数値で試そう</h3>
            好きな自然数を 2 つ入力し、表示ボタンを押してみましょう。筆算の計算と長方形の面積を比べてみましょう。
            <ul>
                <li>自然数は1〜99の範囲で入力してください</li>
            </ul>

            <div class=\"set_parameters\">
                <input id=\"para_a\" class=\"parameter\" max=\"99\" min=\"1\" type=\"number\" value=\"21\" />
                \(\\times\) <input id=\"para_b\" class=\"parameter\" max=\"99\" min=\"1\" type=\"number\" value=\"32\" />
            </div>

        ";

        $disp_con = "
            ———- 表示ここから ———-
            <div id=\"display_equation\">ここに展開式が表示されます</div>
            <div id=\"display_area\">ここに \(a×b\) の長方形を正方形で分割した図が表示されます。</div>
        ";

        $jsAction = "long_multiplication";
        $unitname = "かけ算のひっ算";
        return view('workbook.unit_js_template', compact('unitname','sentence','jsAction','disp_con'));
    }

    // 分数のわり算の意味
    public function js_fraction_division() {
        $sentence = "
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">概要</h3>
            分数の割り算の意味について、図で考えます。

            解釈について考えることを重視し、解き方（逆数をかけるなど）については深く触れません。
            
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">整数のわり算</h3>
            まず、整数の割り算について考えます。

            例えば、\(6÷3=2\) ですが、これは「 \(6\) は \(3\) の塊が \(2\) 組分」ということです。
            <p class=\"text-center my-6\">
                &#x263A; 
                &#x263A; 
                &#x263A; 
                &#x263A; 
                &#x263A; 
                &#x263A; 
                = [
                    &#x263A; 
                    &#x263A; 
                    &#x263A; 
                ] × \(2\) 組
            </p>
            一般化すると、\(a÷b=c\) ならば、「 \(a\) は \(b\) の塊が \(c\) 個分（\(a=b×c\)）」となります。
            
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">分数のわり算</h3>
            <div class=\"mt-4\">
                分数の割り算も、考え方は同じです。例えば、\(\displaystyle \\frac{\\,3\\,}{4} \\div \\frac{\\,3\\,}{8}=2\) ですが、
                これは「 \(\displaystyle \\frac{\\,3\\,}{4}\) は \(\displaystyle \\frac{\\,3\\,}{8}\) の塊が \(2\) 個分 
                \(\displaystyle \\left( \\frac{\\,3\\,}{4}=\\frac{\\,3\\,}{8}×2 \\right) \)」ということです。
            </div>
            <div class=\"flex items-center w-1/2 mx-auto my-4\">
                <div class=\"w-[150px]\"><canvas id=\"canvas1\">meaningless</canvas></div>
                <div class=\"text-5xl mx-4\">=</div>
                <div class=\"w-[150px]\"><canvas id=\"canvas2\">meaningless</canvas></div>
                <div class=\"text-5xl mx-4\">×</div>
                <div class=\"text-5xl\">2</div>
            </div>

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">ほかの分数で試してみよう</h3>
            以下の条件を満たすように整数を入力し、表示ボタンを押してください。
            <ul class=\"pl-5 list-disc\">
                <li>整数は1〜20の範囲で入力</li>
                <li>各項は1以下の分数になるようにする</li>
            </ul>

            <div class=\"set_parameters\">
                (
                    <input id=\"para_1\" class=\"parameter\" max=\"20\" min=\"1\" type=\"number\" value=\"4\" />
                    / <input id=\"para_2\" class=\"parameter\" max=\"20\" min=\"1\" type=\"number\" value=\"9\" />
                ) ÷ (
                    <input id=\"para_3\" class=\"parameter\" max=\"20\" min=\"1\" type=\"number\" value=\"5\" />
                    / <input id=\"para_4\" class=\"parameter\" max=\"20\" min=\"1\" type=\"number\" value=\"18\" />
                ) = ?
            </div>
        ";

        $disp_con = "
            ———- 表示ここから ———-
            <div id=\"display_equation\" class=\"text-xl\"></div>
            <div class=\"flex items-center w-1/3 mx-auto my-4\">
                <div class=\"w-[150px]\"><canvas id=\"canvas3\">meaningless</canvas></div>
                <div id=\"display_mark1\" class=\"text-5xl mx-4\"></div>
                <div class=\"w-[150px]\"><canvas id=\"canvas4\">meaningless</canvas></div>
                <div id=\"display_mark2\" class=\"text-5xl mx-4\"></div>
                <div id=\"ans\" class=\"text-5xl\"></div>
            </div>
            ———- 表示ここまで ———-
        ";

        $jsAction = "fraction_division";
        $unitname = "分数のわり算の意味";
        return view('workbook.unit_js_template', compact('unitname','sentence','jsAction','disp_con'));
    }

    // ユークリッドの互除法
    public function js_euclidean_algorithm() {
        $block2 = "
            <div class=\"flex w-[221px] mx-auto my-4\">
                <div class=\"bg-green-500\">";
                    for ($i = 0; $i < (153/17); $i++) {
                        $block2 .= "
                        <div class=\"w-[221px] h-[17px] flex\">";
                            for ($j = 0; $j < (221/17); $j++) {
                                $block2 .= "<div class=\"box-border w-[17px] h-[17px] border-black border-2\"></div>";
                            }
                        $block2 .= "
                        </div>";
                    }
                $block2 .= "
                </div>
            </div>";

        $sentence = "
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">概要</h3>
            ある2つの自然数の最大公約数を求める方法として、ユークリッドの互除法が知られています。ここでは、図形を利用して互除法の考え方を見てみます。

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">図形を利用した互除法の考え方</h3>
            例として、\(221\) と \(153\) の最大公約数をユークリッドの互除法で求めてみます。
            <div>
                <p class=\"text-center\">\(221 = 1 \,\\times \) <span style=\"color: blue;\">\(153\)</span> \(+\,68\)</p>
                <p class=\"text-center\">\(153 = 2 \,\\times \) <span style=\"color: red;\">\(68\)</span> \(+\,17\)</p>
                <p class=\"text-center\">\(68 = 4 \,\\times \) <span style=\"color: green;\">\(17\)</span></p>
            </div>
            <div>
                上記の式は、\(221\,\mathrm{cm} × 153\,\mathrm{cm}\) の長方形の長辺を短辺で割ったときの、商と余りを示していることがわかります。
                これより、\(221\,\mathrm{cm} × 153\,\mathrm{cm}\) の長方形は、次のように３種類の正方形で分割できることがわかります。
            </div>

            <div class=\"flex w-[221px] mx-auto my-4\">
                <div class=\"box-border w-[153px] h-[153px] border-black border-2 bg-blue-700 \">
                    <p class=\"leading-[1] mt-12 ml-10 text-white\">153cm</p>
                    <p class=\"ml-10 text-white\">×153cm</p>
                </div>
                <div class=\"w-[68px] h-[153px] bg-red-600\">
                    <div class=\"box-border w-[68px] h-[68px] border-black border-2\">
                        <p class=\"leading-[1] mt-2 ml-1 text-white\">68cm</p>
                        <p class=\"ml-1 text-white\">×68cm</p>
                    </div>
                    <div class=\"box-border w-[68px] h-[68px] border-black border-2\">
                        <p class=\"leading-[1] mt-2 ml-1 text-white\">68cm</p>
                        <p class=\"ml-1 text-white\">×68cm</p>
                    </div>
                    <div class=\"bg-green-500 w-[68px] h-[17px] flex\">
                        <div class=\"box-border w-[17px] h-[17px] border-black border-2\"></div>
                        <div class=\"box-border w-[17px] h-[17px] border-black border-2\"></div>
                        <div class=\"box-border w-[17px] h-[17px] border-black border-2\"></div>
                        <div class=\"box-border w-[17px] h-[17px] border-black border-2\"></div>
                    </div>
                </div>
            </div>

            長辺も短辺も \(17\) で割切れるので、\(221\) と \(153\) の最大公約数は \(17\) です。

            {$block2}

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">最大公約数を求めてみよう</h3>
            好きな自然数を2つ選んで、最大公約数を求めてみましょう。
            自然数 \(a,b\) を入力し、表示ボタンを押してください。
            <ul class=\"pl-5 list-disc\">
                <li>自然数は1〜9999の範囲で入力してください</li>
                <li>\(a,b\) と最大公約数の差が大きい場合、図形が崩れることがあります</li>
            </ul>
            <div class=\"set_parameters\">
                \(a=\) <input id=\"para_a\" class=\"parameter\" max=\"9999\" min=\"1\" type=\"number\" value=\"221\" />
                \(b=\) <input id=\"para_b\" class=\"parameter\" max=\"9999\" min=\"1\" type=\"number\" value=\"153\" />
            </div>
        ";

        $disp_con = "
            ———- 表示ここから ———-
            <div id=\"display_equation\">ここに展開式が表示されます</div>
            <div id=\"display_area\">ここに \(a×b\) の長方形を正方形で分割した図が表示されます。</div>
        ";

        $jsAction = "euclidean_algorithm";
        $unitname = "ユークリッドの互除法";
        return view('workbook.unit_js_template', compact('unitname','sentence','jsAction','disp_con'));
    }

    // 十進数からn進数への変換
    public function js_n_ary_numeral() {
        $radix = 2;
        $decimal = 73;
        $buff_equation = $decimal;
        $converted = "";

        // 十進数が0になるまで基数で割り続ける
        for ($i = 0; $decimal > 0; $i++) {
            // 十進数を基数で割る
            $quotient = floor($decimal / $radix);
            $remainder = $decimal % $radix;

            // 余りの羅列を記録
            $converted = $remainder . $converted;
            // 残りの項を作成
            if ($i == 0)
            {
                $remain_terms = '';
            }
            else if ($i == 1)
            {
                $remain_terms = $previous_remainder . ' \\times ' . $radix . '^{' . ($i - 1) . '}';
            }
            else
            {
                $remain_terms = $previous_remainder . ' \\times ' . $radix . '^{' . ($i - 1) . '}+' . $remain_terms;
            }

            // 数式を追加
            // buff_equation += '&=& (' + quotient + '\\times' + radix + '+' + remainder + ')\\times' + radix + '^{' + i + '}';
            $buff_equation .= '&= (' . $quotient . ' \\times ' . $radix . '+' . $remainder . ') \\times ' . $radix . '^{' . $i . '}';
            if ($i > 0)
            {
                $buff_equation .= '+' . $remain_terms;
            }
            $buff_equation .= '\\\\';
            // 値を更新
            $decimal = $quotient;
            $previous_remainder = $remainder;
        }
        $buff_equation .= '&= (' . $converted . ')_{' . $radix . '}';

        $sentence = "
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">概要</h3>
                十進法から二進法に変換する方法はよく知られており、Webで検索すると色々なサイトに載っています。
                ここでは、この変換方法の解釈を考えたいと思います。

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">例</h3>
                例として、\(73\) を十進数から二進数に変換してみます。
                素因数分解の要領で分解していき、余りを下から順に並べると二進数での表記 \((1001001)_2\) が得られます。
                これは、次のように展開しているのと同じです。

                \\[
                    \\begin{aligned}
                        {$buff_equation}
                    \\end{aligned}
                \\]

                最終行の結果を見ると、\(73\) には \(2^6\) が1つ含まれることが分かります。一方で、筆算に現れる過程を縦方向に見ると、\(73\) には「\(2\) で \(6\) 回割り切れる成分が 1 つ含まれる」と捉えることもできます。
                同様に、\(1\\times2^3\)の項は「\(2\) で \(3\) 回までなら割り切れる成分が 1 つ含まれる」ことを意味しています。

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">好きな \(n\) 進数に変換してみよう</h3>
                二進数以外の基数にも、同じように変換できます。好きな基数 \(n\) での表記（\(n\) 進数）に変換してみましょう。
                基数nと変換したい数を入力し、変換ボタンを押してください。
                <ul>
                    <li>基数 \(n\) と変換したい数は、2〜999 の範囲で入力してください</li>
                </ul>
                <div class=\"set_parameters\">
                    基数\(n\)：<input id=\"para_a\" class=\"parameter\" max=\"999\" min=\"1\" type=\"number\" value=\"2\" />
                    \(n\) 進数に変換する数：<input id=\"para_b\" class=\"parameter\" max=\"999\" min=\"1\" type=\"number\" value=\"73\" />
                </div>
        ";
        $disp_con = "
            ———- 表示ここから ———-
            <div id=\"display_equation\"></div>
            ———- 表示ここまで ———-
        ";
        $jsAction = "n_ary_numeral";
        $unitname = "十進数から \(n\) 進数への変換";
        return view('workbook.unit_js_template', compact('unitname','sentence','jsAction','disp_con'));
    }

    // 対数のグラフ
    public function js_log_graph() {
        $td_class_common = "border border-gray-400 px-5 py-0 text-base w-30";
        $table = "
            <table id=\"doremi_table\" class=\"border-collapse border border-gray-400 m-auto table-fixed my-4 text-center\">
                <thead>
                    <tr class=\"bg-gray-100\">
                        <th class=\"{$td_class_common}\"></th>
                        <th class=\"{$td_class_common}\">指数関数</th>
                        <th class=\"{$td_class_common}\">対数関数</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th class=\"{$td_class_common}\">関数形</th>
                        <td class=\"{$td_class_common}\">\(y=a^x\)</td>
                        <td class=\"{$td_class_common}\">\(y=\\log_{a} x\)</td>
                    </tr>
                    <tr>
                        <th class=\"{$td_class_common}\">\(y\) の意味</th>
                        <td class=\"{$td_class_common}\">\(a\) を \(x\) 乗した値</td>
                        <td class=\"{$td_class_common}\">\(a\) を何乗したら \(x\) になるかを示す値</td>
                    </tr>
                    <tr>
                        <th class=\"{$td_class_common}\">具体例（\(a=2\)）</th>
                        <td class=\"{$td_class_common}\">\(x=3\) のとき、\(y=2^3=8\)</td>
                        <td class=\"{$td_class_common}\">\(x=8\) のとき、\(y=\\log_2 8 = 3\)</td>
                    </tr>
                    <tr>
                        <th class=\"{$td_class_common}\">具体例の意味</th>
                        <td class=\"{$td_class_common}\">\(2\) を \(3\) 乗した値は \(8\) である。</td>
                        <td class=\"{$td_class_common}\">\(2\) を \(8\) にするために乗じる数は \(3\) である。</td>
                    </tr>
                </tbody>
            </table>";
        $sentence = "
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">概要</h3>
            対数は初見ではイメージが難しいので、グラフと併せて整理しましょう。

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">定義</h3>
            <div>
                <p>ひき算を理解するにはたし算を理解する必要があるように、対数を理解するには指数の理解が前提となります。</p>
                    {$table}
                <p>なお、\(\\log_{a} x\) の \(x\) のことを「真数」と呼びます。</p>
            </div>

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">グラフを見てみよう</h3>
            <div>
                <p>底 \(a\) と真数 \(x\) を変えながら値に慣れましょう。</p>
                <p>「表示」を押すと、\( f(x) = \\log_a x \) のグラフと、指定した \(x_0\) での対数 \(f(x_0)\) の値が表示されます。</p>
            </div>
            <div class=\"set_parameters\">
            底 \( a = \)<input id=\"para_a\" max=\"1000\" type=\"number\" value=\"2\">
            真数 \( x_0 = \)<input id=\"val_x0\" max=\"1000\" type=\"number\" value=\"8\"></div>
        ";

        $disp_con = "
            ---------- 表示ここから ----------
            <div id=\"result1\" class=\"equation\">&nbsp;</div>
            <div id=\"result2\" class=\"equation\">&nbsp;</div>
            <div id=\"word_expression\"></div>
            <div class=\"canvas\">
                <canvas id=\"chart_line\"></canvas>
            </div>
            ---------- 表示ここまで ----------
        ";

        $jsAction = "log_graph";
        $unitname = "対数のグラフ";
        return view('workbook.unit_js_template', compact('unitname','sentence','jsAction','disp_con'));
    }

    // 地球の陸地を平面地図に投影したときの拡大率を求める
    public function js_plane_map_projection() {
        $imageUrl_q1 = route('secure.file', ['folder' => 'workbook', 'filename' => 'move_land.gif']);
        $imageUrl_q2 = route('secure.file', ['folder' => 'workbook', 'filename' => 'seijikuentouzuhou.jpg']);
        $imageUrl_q3 = route('secure.file', ['folder' => 'workbook', 'filename' => 'latitude_expand.png']);
        $imageUrl_q4 = route('secure.file', ['folder' => 'workbook', 'filename' => 'longitude_expand.png']);
        $sentence = "
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">概要</h3>
            地球儀は球面に分布する陸地を正しい縮尺で示しますが、平面の地図に示すと歪みが生じます。赤道を基準とした地図では緯度が高くなるほど（極に近づくほど）、実際より大きく投影されます。

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">イメージ</h3>
            この現象がよく理解できるWebサイトがあります。同ページで日本を高緯度にずらすと次のようになります。
            
            <p class=\"text-right\">
                <a href=\"https://thetruesize.com/#?borders=1~!MTc0MjAxNzE.MjQ5NDk1OA*MzYwMDAwMDA(MA~!JP*MA.MTgwMDAwMDA)Mw\" target=\"_blank\" rel=\"noreferrer noopener\" aria-label=\" (新しいタブで開く)\">参考：The True Size</a>
            </p>
            <img src=\"{$imageUrl_q1}\" class=\"w-1/2 mx-auto my-4\"  alt=\"日本を地図上で動かしたときの面積変化\">

            高緯度では、日本が縦横ともに大きく示されることがわかります。
            例えばロシアは高緯度に位置するため、赤道付近の国々と比べると大きく引き伸ばされていると考えられます。

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">球面から円筒への投影</h3>
            本記事では、地球を円筒で囲み、地球の中心から見て球面を円筒に投影し、その円筒を展開する方法（正軸円筒図法）を考えます。

            <img src=\"{$imageUrl_q2}\" class=\"w-1/2 mx-auto my-4\"  alt=\"正軸円筒図法のイメージ\">

            円筒に接する赤道は等倍ですが、緯度が高くなるほど平面図では東西および南北方向に引き延ばされます。

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">東西方向の拡大率</h3>
            まず、緯度 \(\\theta\) における東西方向の拡大率について見てみます。

            <img src=\"{$imageUrl_q3}\" class=\"w-1/2 mx-auto my-4\"  alt=\"東西方向の拡大率\">

            地球の半径を \(R\) とすると、緯度 \(\\theta\) の緯線が囲む円の半径は \(R\cos\\theta\) です。よって、緯度 \(\\theta\) の緯線の周長は、赤道の周長の \(\cos\\theta\) 倍です。

            平面図では緯線の両端が赤道と同じ長さに揃えられるため、<strong>緯度 \(\\theta\) 上の陸地は東西方向に \(1/\cos\\theta\) 倍引き延ばされます。</strong>

            例えば、ロシアの西部にある首都モスクワの緯度は、\(55.7558\)度です。\(\cos55.7558^\circ = 0.563\) なので(※1)、<strong>この緯線上にあるロシア領土は、平面地図では東西方向に \(1/0.563 = 1.78\) 倍引き延ばされます</strong>。
            (※1)<a href=\"https://keisan.casio.jp/exec/system/1260261251\" target=\"_blank\" rel=\"noreferrer noopener\" aria-label=\"ke!san (新しいタブで開く)\">ke!san</a>というサイトで計算できます。

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">南北方向の拡大率</h3>
            次に、緯度 \(\\theta\) 付近での南北方向の拡大率について見てみます。

            <img src=\"{$imageUrl_q4}\" class=\"w-1/2 mx-auto my-4\"  alt=\"東西方向の拡大率\">

            球面での南北方向の区間 \(\Delta l\) は、円筒に投影すると上図の \(\Delta z\) に引き延ばされます。緯度 \(\\theta\) が大きいほど、引き延ばされる比率 \(\Delta z/\Delta l\) も大きくなります。

            \(\Delta l = R\Delta \\theta\) なので、
            $$
                \\frac{\Delta z}{\Delta l} 
                = \\frac{R\\tan(\\theta + \Delta \\theta) - R\\tan\\theta}{R\Delta\\theta} 
                = \\frac{\\tan(\\theta + \Delta \\theta) - \\tan\\theta}{\Delta\\theta} 
            $$

            例によって、モスクワ周辺での南北方向の拡大率を考えます。緯度が55度から56度までの南北方向の区間（緯度１度差）にて、球面での距離 \(\Delta l\) に対する円筒に投影される距離 \(\Delta z\) の比率を求めます。

            $$
                \\frac{\Delta z}{\Delta l}
                = \\frac{\\tan(55^\circ + 1^\circ) - \\tan55^\circ}{\pi/180}
                = \\frac{1.483 - 1.428}{0.0175} = 3.14
            $$
            <p>(※)\(\Delta \\theta = 1^\circ = \pi/180 [rad]\)</p>

            モスクワ周辺の緯度では、１度分の距離が3.14倍に引き延ばされて平面地図に投影されることになります。高緯度にいけば、さらに引き延ばされます。

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">緯度を指定して拡大率を求めてみよう</h3>
            <p>緯度 \(\\theta\) から \(\\theta + \Delta\\theta\) までの領域にある陸地が、正軸円筒図法によって平面地図に投影されるときの拡大率を概算してみましょう。</p>
            <p>\(0^\circ \leq \\theta + \Delta\\theta \lt 90^\circ\) の範囲で入力し、「計算」ボタンを押してください</p>
            
            <div class=\"set_parameters\">
                緯度 \(\\theta=\) <input id=\"para_theta\" class=\"parameter\" max=\"90\" min=\"0\" type=\"number\" value=\"55\" />\(^\circ\)
                緯度差 \(\Delta\\theta=\) <input id=\"para_delta_theta\" class=\"parameter\" max=\"90\" min=\"0\" type=\"number\" value=\"1\" />\(^\circ\)
            </div>
        ";

        $disp_con = "
            ———- 表示ここから ———-
            <div>
                <h4>東西方向の拡大率 \(\alpha(\\theta)\)</h4>
                <div id=\"display_eqn_alpha\"></div>
            </div>
            <div>
                <h4>南北方向の拡大率 \(\beta(\\theta, \Delta\\theta)\)</h4>
                <div id=\"display_eqn_beta\"></div>
            </div>
            <div>
                <h4>球面上での大きさ</h4>
                <div style=\"position: relative; height: 100px;\">
                    <div id=\"shape_before\" style=\"position: absolute; left: 20px; width: 300px; height: 100px; background: #e6e6fa; transition: all 1000ms 0s ease;\"></div>
                </div>
                <h4>平面地図に投影される大きさ</h4>
                <div class=\"shape_caption\"></div>
                <div class=\"flex-container\">
                    <div id=\"caption_left\"></div>
                    <div id=\"shape_magnified\"></div>
                </div>
                <div class=\"shape_caption\"></div>
                (※)イメージを重視するため台形に近似して表示しますが、\(\Delta\\theta\) が大きいと不正確になります

            </div>
            ———- 表示ここまで ———-
        ";

        $jsAction = "plane_map_projection";
        $unitname = "地球の陸地を平面地図に投影したときの拡大率を求める";
        return view('workbook.unit_js_template', compact('unitname','sentence','jsAction','disp_con'));
    }
                    // <div id=\"shape_before\"></div>
    // 級数和と積分
    public function js_series_sums_vs_integrals() {
            // <figure><img class=""aligncenter wp-image-1867 size-medium" src="https://life-research.net/wp-content/uploads/2022/07/926d3ced825dad50ad43dadb92e3fbe1-300x291.jpeg" alt="ジューコフスキー変換前の円" width="300" height="291" /><figcaption><a href="https://honto.jp/ebook/pd_26273726.html" target="_blank" rel="noopener noreferrer">図の出典：『高校数学でわかる流体力学　ベルヌーイの定理から翼に働く揚力まで』講談社/竹内淳</a></figcaption></figure>
        $sentence = "
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">概要</h3>
            ある関数の積分を、級数和と比べてみましょう。

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">説明</h3>
            まず、積分の定義は次のようになっています。

            $$ \\int_{a}^{b} f(x)dx = \\lim_{n \\to \\infty} \\sum_{k=1}^n f(x_k) \\Delta ・・・(式1) $$

            ここで \(\displaystyle \\Delta =\\frac{b-a}{n} \) であり、これは積分する範囲を \(n\) 等分したときの 1 区間の幅に相当します。
            このとき、(式1)の右辺の和は、\(n=10\) のとき、

            $$ \\sum_{k=1}^{10} f(x_k)\\Delta = f(x_1)\\Delta + f(x_2)\\Delta + ・・・ + f(x_{10})\\Delta ・・・(式2) $$

            となり、幅 \(\\Delta\)、高さ \(f(x_k)\) の長方形の面積の和になります。


            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">試してみよう</h3>
            ここでは \(f(x)=\sqrt{x}\) として、(式1)の右辺の和を計算してみましょう。
            積分する範囲( \(a\) から \(b\) )と、分割する数 \(n\) を入力し、「表示」を押してください。
            \(n=10,20,…\) と大きくしていくと、和が解析解に近づく様子が見られます。

            <div class=\"set_parameters\">\( a = \)<input id=\"para_a\" class=\"parameter\" type=\"number\" value=\"0\" />
                \( b = \)<input id=\"para_b\" class=\"parameter\" type=\"number\" value=\"10\" />
                \( n = \)<input id=\"para_n\" class=\"parameter\" type=\"number\" max=\"50\" min=\"1\" step=\"1\" value=\"10\" />
            </div>
            ※ \(a\) は \(0\) 以上の値、 \(n\) は50以下の自然数を設定してください
        ";

        $disp_con = "
            ———- 表示ここから ———-
            <h4>解析解</h4>
            <div id=\"genmitsu-kai\"></div>
            <h4>(式1)の右辺の和</h4>
            <div class=\"equation\">
                <div id=\"ans_sum\"></div>
            </div>
            <div class=\"canvas_container m-auto w-1/2\">
                <canvas id=\"myChart\">meaningless</canvas>
            </div>
            ———- 表示ここまで ———-
        ";

        $jsAction = "series_sums_vs_integrals";
        $unitname = "級数和と積分";
        return view('workbook.unit_js_template', compact('unitname','sentence','jsAction','disp_con'));
    }
    
    // ３つの音波を重ねて和音をつくる
    public function js_make_harmony() {
        $td_class_common = "border border-gray-400 px-5 py-0 text-base w-30";
        $table = "
            <table id=\"doremi_table\" class=\"border-collapse border border-gray-400 m-auto table-fixed my-4 text-center\">
                <thead>
                    <tr class=\"bg-gray-100\">
                        <th class=\"{$td_class_common}\"></th>
                        <th class=\"{$td_class_common}\">ド</th>
                        <th class=\"{$td_class_common}\">レ</th>
                        <th class=\"{$td_class_common}\">ミ</th>
                        <th class=\"{$td_class_common}\">ファ</th>
                        <th class=\"{$td_class_common}\">ソ</th>
                        <th class=\"{$td_class_common}\">ラ</th>
                        <th class=\"{$td_class_common}\">シ</th>
                        <th class=\"{$td_class_common}\">ド</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th class=\"{$td_class_common}\">振動数(Hz)</th>
                        <td class=\"{$td_class_common}\">264</td>
                        <td class=\"{$td_class_common}\">297</td>
                        <td class=\"{$td_class_common}\">330</td>
                        <td class=\"{$td_class_common}\">352</td>
                        <td class=\"{$td_class_common}\">396</td>
                        <td class=\"{$td_class_common}\">440</td>
                        <td class=\"{$td_class_common}\">495</td>
                        <td class=\"{$td_class_common}\">528</td>
                    </tr>
                    <tr>
                        <th class=\"{$td_class_common}\">振動数比</th>
                        <td class=\"{$td_class_common}\">1</td>
                        <td class=\"{$td_class_common}\">9/8</td>
                        <td class=\"{$td_class_common}\">5/4</td>
                        <td class=\"{$td_class_common}\">4/3</td>
                        <td class=\"{$td_class_common}\">3/2</td>
                        <td class=\"{$td_class_common}\">5/3</td>
                        <td class=\"{$td_class_common}\">15/8</td>
                        <td class=\"{$td_class_common}\">2</td>
                    </tr>
                </tbody>
            </table>";
        $sentence = "
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">概要</h3>
            <div class=\"pl-4\">
                振動数の異なる３つの波を重ね合わせて、和音を作ってみましょう。
                まず、音階と振動数の関係について表に示します。
                音階にも種類があるようですが、ここでは純正律という音階を考えます。
                後藤さんがまとめていたので、参考にさせていただきました。

                <p class=\"text-right\">
                    <a href=\"https://www.ma.noda.tus.ac.jp/u/tg/html/scale.html\" target=\"_blank\">参考：音階について</a>
                </p>

                {$table}

                重ねる波の振動数比が整数比に近いと、和音として聞こえるようです。
                例えばドミソは、\(264:330:396=4:5:6\)と整数比になっていますね。

                また、振動数が倍になると１オクターブ上がります。
                １オクターブを12の音階に分けることができます。
                詳しくはマスオさんの記事を参照してください。

                <p class=\"text-right\">
                    <a href=\"https://mathtrain.jp/onkai\" target=\"_blank\">参考：高校数学の美しい物語</a>
                </p>

                ブラウザで鍵盤を弾けるアプリを作っている方がいたので、Web Audio APIを使った音を出すやり方を参考にさせていただきました。

                <p class=\"text-right\">
                    <a href=\"https://q-az.net/web-audio-api-piano/\" target=\"_blank\">参考：Web Audio API でピアノを作ってみる</a>
                </p>
            </div>
            
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">和音を作ってみよう</h3>
            <div class=\"pl-4\">
                <p>３つの波 \(u_{i}(t)=\cos(2\pi f_{i} t) (i=1,2,3)\) の振動数 \(f_{i}\) を与えて、重ねた音を聞いてみましょう。それぞれの波と合成波の波形も以下に表示されます。</p>

                <p class=\"mt-4\">＜注意事項＞</p>
                <ul class=\"pl-5 list-disc\">
                    <li><span class=\"font-bold text-red-500\">【!!音量注意!!】表示ボタンを押すと音が出ます（1.5 秒間）。</span></li>
                    <li>1以上の値を入力してください。</li>
                    <li>振動数の差が大きいと、合成波の波形が正確に描かれない場合があります。</li>
                    <li>ブラウザによって音がうまく再生されない場合があります。</li>
                </ul>
                {$table}
                <div class=\"set_parameters\">
                    \(f_1 = \) <input id=\"para_1\" class=\"parameter\" min=\"1\" type=\"number\" value=\"264\" />Hz
                    \(f_2 = \) <input id=\"para_2\" class=\"parameter\" min=\"1\" type=\"number\" value=\"330\" />Hz
                    \(f_3 = \) <input id=\"para_3\" class=\"parameter\" min=\"1\" type=\"number\" value=\"396\" />Hz
                </div>
            </div>
        ";

        $disp_con = "
                    <p>———- 表示ここから ———-</p>
                    <div id=\"equation1\"></div>
                    <div class=\"canvas_container\"><canvas id=\"canvas1\">meaningless</canvas></div>
                    <div id=\"equation2\"></div>
                    <div class=\"canvas_container\"><canvas id=\"canvas2\">meaningless</canvas></div>
                    <div id=\"equation3\"></div>
                    <div class=\"canvas_container\"><canvas id=\"canvas3\">meaningless</canvas></div>
                    <div id=\"equation4\"></div>
                    <div class=\"canvas_container\"><canvas id=\"canvas4\">meaningless</canvas></div>
                    ———- 表示ここまで ———-
        ";

        $jsAction = "make_harmony";
        $unitname = "３つの音波を重ねて和音をつくる";
        return view('workbook.unit_js_template', compact('unitname','sentence','jsAction','disp_con'));
    }

    // 正弦波の重ね合わせ
    public function js_superposition_sine_waves() {
        $sentence = "
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">概要</h3>
            波の性質のひとつに、重ね合わせの原理がありますね。
            原理の説明はさておき、ここでは２つの波が重なった瞬間の形を見てみましょう。

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">重ね合わせる波</h3>
            重ね合わせる波は、２つの正弦波 \(f(x),g(x)\) とします。

            $$ f(x) = c_1 \sin(mx-a) $$
            $$ g(x) = c_2 \sin(nx-b) $$

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">好きなパラメータで試してみよう</h3>
            上式のパラメータ \(a,b,c_1,c_2,m,n\) を色々と変えて試してみましょう。
            整数でなくても大丈夫です。

            下記の条件を満たすように入力し、「表示」ボタンを押してください。

            \(a,b\) は、それぞれ [入力値 × \(\pi\)] となります。
            <ul class=\"pl-5 list-disc\">
                <li>\(-2\pi \leq a \leq 2\pi,-2\pi \leq b \leq 2\pi\)</li>
                <li>\(-2 \leq c_1 \leq 2,-2 \leq c_2 \leq 2\)</li>
                <li>\(-100 \leq m \leq 100,-100 \leq n \leq 100\)</li>
            </ul>

            $$ f(x) = c_1 \sin(mx-a) $$
            $$ g(x) = c_2 \sin(nx-b) $$

            <div class=\"set_parameters\">
                \(a=\) <input id=\"para_a\" class=\"parameter\" max=\"2\" min=\"-2\" type=\"number\" value=\"-1\" /> \(\pi\), 
                \(b=\) <input id=\"para_b\" class=\"parameter\" max=\"2\" min=\"-2\" type=\"number\" value=\"1\" /> \(\pi\), 
                \(c_1=\) <input id=\"para_c1\" class=\"parameter\" max=\"2\" min=\"-2\" type=\"number\" value=\"1\" /> , 
                \(c_2=\) <input id=\"para_c2\" class=\"parameter\" max=\"2\" min=\"-2\" type=\"number\" value=\"1\" /> , 
                \(m=\) <input id=\"para_m\" class=\"parameter\" max=\"100\" min=\"-100\" type=\"number\" value=\"2\" />, 
                \(n=\) <input id=\"para_n\" class=\"parameter\" max=\"100\" min=\"-100\" type=\"number\" value=\"3\" />
            </div>
        ";

        $disp_con = "
            ———- 表示ここから ———-
            <div id=\"equation1\"></div>
            <div class=\"canvas_container\"><canvas id=\"canvas1\">meaningless</canvas></div>
            <div id=\"equation2\"></div>
            <div class=\"canvas_container\"><canvas id=\"canvas2\">meaningless</canvas></div>
            <div id=\"equation3\"></div>
            <div class=\"canvas_container\"><canvas id=\"canvas3\">meaningless</canvas></div>
            ———- 表示ここまで ———-
        ";

        $jsAction = "superposition_sine_waves";
        $unitname = "正弦波の重ね合わせ";
        return view('workbook.unit_js_template', compact('unitname','sentence','jsAction','disp_con'));
    }


    // 三角関数を任意の区間で積分する
    public function js_sin_cos_integral() {
        $sentence = "
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">概要</h3>
            三角関数（sin,cos）の積分をする時、様々な性質を利用することが多いです。
            ここでは、基本的な形の三角関数 \(\sin(mx), \cos(mx)\)を任意の区間で積分し、その特徴を見ることにします。

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">例</h3>
            次の2種類の積分を考えます。
            $$ \\int_a^b \\sin(mx)dx $$
            $$ \\int_a^b \\cos(mx)dx $$

            まず、三角関数の対称性による基本的な特徴を見てみましょう。
            \(m=1\) のとき、\(\sin(x),\cos(x)\) の周期 \(2\pi\) で積分すると、プラス部分とマイナス部分が打ち消しあって \(0\) になることがわかります。

            $$ \\int_{-\pi}^{\pi} \\sin(x)dx = 0 $$
            $$ \\int_{-\pi}^{\pi} \\cos(x)dx = 0 $$

            <div class=\"canvas_container\"><canvas id=\"cv1\">meaningless</canvas></div>
            <div class=\"canvas_container\"><canvas id=\"cv2\">meaningless</canvas></div>

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">好きなパラメータで試してみよう</h3>
            区間\([a,b]\) と \(m\) を色々と変えて積分してみましょう。
            整数でなくても大丈夫です。

            下記の条件を満たす \(a,b,m\) を入力し、「表示」ボタンを押してください。
            \(a,b\) は、それぞれ [入力値 × \(\pi\)] となります。
            <ul class=\"pl-5 list-disc\">
                <li>\(-2\pi \leq a \leq 2\pi\)</li>
                <li>\(-2\pi \leq b \leq 2\pi\)</li>
                <li>\(a \lt b\)</li>
                <li>\(-100 \leq m \leq 100\)</li>
            </ul>
            <div class=\"set_parameters\">
                \(a=\) <input id=\"para_a\" class=\"parameter\" max=\"2\" min=\"-2\" type=\"number\" value=\"-1\" /> \(\pi\), 
                \(b=\) <input id=\"para_b\" class=\"parameter\" max=\"2\" min=\"-2\" type=\"number\" value=\"1\" /> \(\pi\), 
                \(m=\) <input id=\"para_m\" class=\"parameter\" max=\"100\" min=\"-100\" type=\"number\" value=\"1\" />
            </div>
        ";

        $disp_con = "
            ———- 表示ここから ———-
            <div id=\"equation1\"></div>
            <div class=\"canvas_container\"><canvas id=\"canvas1\">meaningless</canvas></div>
            <div id=\"equation2\"></div>
            <div class=\"canvas_container\"><canvas id=\"canvas2\">meaningless</canvas></div>
            ———- 表示ここまで ———-
            <p class=\"mt-4\">色々と試してみると、例えば次の特徴が確認できます。</p>
            <ul class=\"pl-5 list-disc\">
                <li>\(m\) が整数の時は、\(2\pi\)区間の積分が0になる（周期の整数倍が\(2\pi\)になる）</li>
                <li>半周期分の積分(山1つ分の面積)は、\(2/m\) になる</li>
            </ul>
            ここでは \(\sin(mx)\) と \(\cos(mx)\) を別々に積分しましたが、積 \(\sin(mx) \cos(nx)\) を積分すると別の特徴も見えてきます。
        ";

        $jsAction = "sin_cos_integral";
        $unitname = "三角関数を任意の区間で積分する";
        return view('workbook.unit_js_template', compact('unitname','sentence','jsAction','disp_con'));
    }

    // 三角関数の内積と直交性
    public function js_sin_cos_orthogonality() {
        $imageUrl_q1 = route('secure.file', ['folder' => 'workbook', 'filename' => 'sin2x_sin3x.png']);
        $imageUrl_q2 = route('secure.file', ['folder' => 'workbook', 'filename' => 'cos2x_cos3x.png']);
        $imageUrl_q3 = route('secure.file', ['folder' => 'workbook', 'filename' => 'sin2x_cos3x.png']);

        $sentence = "
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">概要</h3>
            フーリエ級数展開を理解する上で欠かせない、三角関数の直交性をみてみましょう。

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">関数の内積</h3>
            ここでは、2つの関数 \(f(x),g(x)\)の区間\([a,b]\)の内積を次のように考えます。

            $$ \\langle f(x),g(x) \\rangle = \int_{a}^{b} f(x)g(x)dx $$

            積分区間が\([-\infty,\infty]\)になっている式も見たことありますが、ここではある区間\([a,b]\)にしか注目しません。あと、左辺に区間の記述が入っていないけど気にしない！

            丁寧な説明を知りたい方は、次のブログ記事などを読むと良さそう。関数の内積の捉え方を、ベクトルの内積の拡張として説明しています。
            <p class=\"text-right\">
                <a href=\"https://blog.physips.com/entry/fourier_orthogonal#%E9%96%A2%E6%95%B0%E3%81%AE%E5%86%85%E7%A9%8D%E7%9B%B4%E4%BA%A4\" target=\"_blank\">参考：Phys and Tips「フーリエ級数展開をベクトルで直観的に理解する」</a>
            </p>
            
            <div class=\"blog-card external-blog-card blog-card-thumbnail-left cf\"></div>

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">三角関数の内積と直交性</h3>
            ここでは三角関数(sin,cos)だけを考えます。
            積の順序は関係ないので、次の３種類の内積を考えることにします。

            $$ \langle \sin(mx),\sin(nx) \\rangle = \int_{a}^{b} \sin(mx) \sin(nx) dx $$
            $$ \langle \cos(mx),\cos(nx) \\rangle = \int_{a}^{b} \cos(mx) \cos(nx) dx $$
            $$ \langle \sin(mx),\cos(nx) \\rangle = \int_{a}^{b} \sin(mx) \cos(nx) dx $$

            試しに、区間を\([-\pi,\pi],m=2,n=3\) として1つずつ見ていきます。それぞれの関数の積分と併せて見てみましょう。

            <h4 class=\"text-xl font-bold mt-4\">sin同士の内積</h4>
            <img src=\"{$imageUrl_q1}\" class=\"w-1/3 mx-auto\" alt=\"sin(2x)sin(3x)の積分\">
            
            <h4 class=\"text-xl font-bold mt-4\">cos同士の内積</h4>
            <img src=\"{$imageUrl_q2}\" class=\"w-1/3 mx-auto\" alt=\"sin(2x)sin(3x)の積分\">

            <h4 class=\"text-xl font-bold mt-4\">sinとcosの内積</h4>            
            <img src=\"{$imageUrl_q3}\" class=\"w-1/3 mx-auto\" alt=\"sin(2x)sin(3x)の積分\">

            <div class=\"pl-4\">
                グラフを見ると、いずれの内積もプラス(\(x\) 軸の上側)の面積とマイナス(\(x\) 軸の下側)の面積が相殺して \(0\) になっている様子がわかりますね。
                上記の例のように、<span class=\"underline\">内積が \(0\) になる2つの関数 \(f(x),g(x)\) は、区間 \([a,b]\) で直交していると言います</span>。
                もともと２つの直交したベクトルの内積が \(0\) であることから、関数にも直交という表現が拡張されたようですね。
            </div>

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">好きなパラメータで試してみよう</h3>
            さて、よく知られている直交性については確認できましたので、ここからは好きなパラメータで内積を調べてみましょう。
            上述の例では三角関数の周期に合わせて区間の長さを \(2\pi\) にしていました。また、三角関数の振幅は \(1\) にしていました。
            これらのパラメータをいろいろと変更して内積を計算し、直交する条件を確認しましょう。

            <h4 class=\"text-xl font-bold mt-4\">関数の選択</h4>            
            <div class=\"pl-4\">
                <p>内積の対象とする関数 \(f(x),g(x)\) を、次の２種類からそれぞれ選んでください。</p>
                <table>
                    <tbody>
                        <tr>
                            <td class=\"w-80\"><label class=\"whitespace-nowrap\"><input id=\"radio1\" checked=\"checked\" name=\"radio_f\" type=\"radio\" value=\"0\" width=\"80\"/>\(f(x) = c_1 \sin(mx)\)</label></td>
                            <td class=\"w-80\"><label class=\"whitespace-nowrap\"><input id=\"radio2\" name=\"radio_f\" type=\"radio\" value=\"1\" />\(f(x) = c_1 \cos(mx)\)</label></td>
                        </tr>
                        <tr>
                            <td class=\"w-80\"><label class=\"whitespace-nowrap\"><input id=\"radio3\" name=\"radio_g\" type=\"radio\" value=\"2\" />\(g(x) = c_2 \sin(nx)\)</label></td>
                            <td class=\"w-80\"><label class=\"whitespace-nowrap\"><input id=\"radio4\" checked=\"checked\" name=\"radio_g\" type=\"radio\" value=\"3\" />\(g(x) = c_2 \cos(nx)\)</label></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <h4 class=\"text-xl font-bold mt-4\">パラメータの設定</h4>            
            <div class=\"pl-4\">
                積分区間\([a,b]\) と \(c_1,c_2,m,n\) を色々と変えて試してみましょう。整数でなくても大丈夫です。

                下記の条件を満たすように入力し、「表示」ボタンを押してください。

                \(a,b\) は、それぞれ [入力値 × \(\pi\)] となります。
                <ul class=\"pl-5 list-disc\">
                    <li>\(-2\pi \leq a \leq 2\pi,-2\pi \leq b \leq 2\pi\)</li>
                    <li>\(a \lt b\)</li>
                    <li>\(-2 \leq c_1 \leq 2,-2 \leq c_2 \leq 2\)</li>
                    <li>\(-100 \leq m \leq 100,-100 \leq n \leq 100\)</li>
                </ul>
            </div>

            <div class=\"set_parameters\">
                \(a=\) <input id=\"para_a\" class=\"parameter\" max=\"2\" min=\"-2\" type=\"number\" value=\"-1\" /> \(\pi\), 
                \(b=\) <input id=\"para_b\" class=\"parameter\" max=\"2\" min=\"-2\" type=\"number\" value=\"1\" /> \(\pi\), 
                \(c_1=\) <input id=\"para_c1\" class=\"parameter\" max=\"2\" min=\"-2\" type=\"number\" value=\"1\" /> \(\pi\), 
                \(c_2=\) <input id=\"para_c2\" class=\"parameter\" max=\"2\" min=\"-2\" type=\"number\" value=\"1\" /> \(\pi\), 
                \(m=\) <input id=\"para_m\" class=\"parameter\" max=\"100\" min=\"-100\" type=\"number\" value=\"1\" />, 
                \(n=\) <input id=\"para_n\" class=\"parameter\" max=\"100\" min=\"-100\" type=\"number\" value=\"1\" />
            </div>
        ";

        $disp_con = "
            ———- 表示ここから ———-
            <div id=\"equation1\"></div>
            <div class=\"canvas_container\"><canvas id=\"canvas1\">meaningless</canvas></div>
            <div id=\"equation2\"></div>
            <div class=\"canvas_container\"><canvas id=\"canvas2\">meaningless</canvas></div>
            <div id=\"equation3\"></div>
            <div class=\"canvas_container\"><canvas id=\"canvas3\">meaningless</canvas></div>
            ———- 表示ここまで ———-
            <p class=\"mt-4\">色々と試してみると、例えば次の特徴が確認できます。</p>
            <ul class=\"pl-5 list-disc\">
                <li>\(m\) が整数の時は、\(2\pi\)区間の積分が0になる（周期の整数倍が\(2\pi\)になる）</li>
                <li>半周期分の積分(山1つ分の面積)は、\(2/m\) になる</li>
            </ul>
            ここでは \(\sin(mx)\) と \(\cos(mx)\) を別々に積分しましたが、積 \(\sin(mx) \cos(nx)\) を積分すると別の特徴も見えてきます。
        ";

        $jsAction = "sin_cos_orthogonality";
        $unitname = "三角関数の内積と直交性";
        return view('workbook.unit_js_template', compact('unitname','sentence','jsAction','disp_con'));
    }

    // 円形を翼形に写す〜ジューコフスキー変換〜
    public function js_joukowski() {
            // <figure><img class=""aligncenter wp-image-1867 size-medium" src="https://life-research.net/wp-content/uploads/2022/07/926d3ced825dad50ad43dadb92e3fbe1-300x291.jpeg" alt="ジューコフスキー変換前の円" width="300" height="291" /><figcaption><a href="https://honto.jp/ebook/pd_26273726.html" target="_blank" rel="noopener noreferrer">図の出典：『高校数学でわかる流体力学　ベルヌーイの定理から翼に働く揚力まで』講談社/竹内淳</a></figcaption></figure>
        $sentence = "
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">概要</h3>
            流体力学の教科書に載っているジューコフスキー変換を試してみます。
            この変換により、円形を翼形に変換できます。

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">準備</h3>
            
            <h4 class=\"text-xl font-bold mt-4\">円形の用意</h4>
            <div class=\"pl-4\">
                翼形に変換できる円形には条件があるようです。次の手順で作成すると、条件を満たせます。
                <ul class=\"pl-5 list-disc\">
                    <li>中心がy軸上にある円（以下、内接円と呼ぶ）を用意する</li>
                    <li>内接円とx軸の交点\((a,0)\)で外接する円（以下、外接円）を用意する\((a&gt;0)\)</li>
                    <li>外接円の中心を\((x_1,y_1)\)、半径を\(R\)とする</li>
                </ul>
            </div>

            <h4 class=\"text-xl font-bold mt-4\">外接円の表現</h4>
            <div class=\"pl-4\">
                <p>外接円周上の点\((x,y)\)は、次のように表せます。</p>

                $$ x = R\\cos\\theta + x_1 \\tag{1} $$
                $$ y = R\\sin\\theta + y_1 \\tag{2} $$

                また、点\((a,0)\)で外接するという条件から、半径\(R\)は次の条件を満たします。
                $$ R = \\sqrt{(a-x_1)^2+y_1^2} \\tag{3} $$
            </div>

            <h4 class=\"text-xl font-bold mt-4\">ジューコフスキー変換の式</h4>
            <div class=\"pl-4\">
                外接円周上の点\((x,y)\)を、次式で\((X,Y)\)に変換します。

                $$ X = x + \\frac{a^2x}{x^2+y^2} \\tag{4} $$
                $$ Y = y - \\frac{a^2y}{x^2+y^2} \\tag{5} $$

                (4,5)式に(1,2)式を代入すると、\(\\theta\)を変数とした形で表現できます。

                $$ X(\\theta) = R\\cos\\theta + x_1 + \\frac{a^2(R\\cos\\theta+x_1)}{R^2+x_1^2+y_1^2+2R(x_1\\cos\\theta+y_1\\sin\\theta)} $$
                $$ Y(\\theta) = R\\sin\\theta + y_1 + \\frac{a^2(R\\sin\\theta+y_1)}{R^2+x_1^2+y_1^2+2R(x_1\\cos\\theta+y_1\\sin\\theta)} $$

                \(R\) は(3)式で表せるので、パラメータは \(a,x_1,y_1\) の３つにまとめられます。
            </div>

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">好きなパラメータで変換してみよう</h3>
            <div class=\"pl-4\">
                <p>パラメータを入力して「表示」を押してください。</p>
                <div class=\"set_parameters\">
                    内接円とx軸の交点のx座標： \(a=\) <input id=\"para_a\" class=\"parameter\" max=\"10\" min=\"0.1\" step=\"0.1\" type=\"number\" value=\"1.0\" />
                    外接円の中心（x座標）： \(x_1=\) <input id=\"para_x1\" class=\"parameter\" max=\"10\" min=\"-10\" step=\"0.1\" type=\"number\" value=\"-0.2\" />
                    外接円の中心（y座標）： \(y_1=\) <input id=\"para_y1\" class=\"parameter\" max=\"10\" min=\"-10\" step=\"0.1\" type=\"number\" value=\"0.3\" />
                </div>
            </div>
        ";

        $disp_con = "
            ———- 表示ここから ———-
            <div class=\"flex-container\">
                <div class=\"canvas-container w-1/2 flex\">
                    <h4>変換前</h4>
                    <canvas id=\"canvas_1\">meaningless</canvas>

                    <h4>変換後</h4>
                    <canvas id=\"canvas_2\">meaningless</canvas>
                </div>
            </div>
            (※)変換前の内接円は、点線に見せるためにプロット数を減らしています。

            ———- 表示ここまで ———-
        ";

        $jsAction = "joukowski";
        $unitname = "ジューコフスキー変換";
        return view('workbook.unit_js_template', compact('unitname','sentence','jsAction','disp_con'));
    }

    // 行列の積と成分表記
    public function js_matrix_notation() {
        $sentence = "
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">概要</h3>
            <div class=\"pl-4\">
                行列表示は次元が大きくなると書くのがしんどい。
                例えば3×3の行列\( A,B,C \)の積などあまり考えたくない。
                このような場合は、行列 \(A \)の \(ij\) 成分を\( a_{ij} \)と表記してシグマ記号を使うとシンプルになり、
                紙面の節約にもなって環境にもやさしい。

                具体的に、3×3の行列の積 \( S = ABC \) の \(ij\) 成分 \( s_{ij} \) は次のように表記できる。
                $$ s_{ij} = \sum_{k,l}^3 a_{ik}b_{kl}c_{lj} $$
            </div>

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">確かめよう</h3>
            <div class=\"pl-4\">
                <p>行列の次元\(n\)に対して3つの行列の積の成分が上記の式のようになっているか、行列形式での展開の過程を確認しましょう。<p>
                <p class=\"mt-4\">次元 \( n = \) <input id=\"para_n\" max=\"5\" min=\"1\" type=\"number\" value=\"3\" />(最大5)</p>
            </div>
        ";
        $disp_con = "";
        $jsAction = "matrix_notation";
        $unitname = "行列の積と成分表記";
        return view('workbook.unit_js_template', compact('unitname','sentence','jsAction','disp_con'));
    }

    // 標準写像
    public function js_standard_map() {
            // <figure><img class=""aligncenter wp-image-1867 size-medium" src="https://life-research.net/wp-content/uploads/2022/07/926d3ced825dad50ad43dadb92e3fbe1-300x291.jpeg" alt="ジューコフスキー変換前の円" width="300" height="291" /><figcaption><a href="https://honto.jp/ebook/pd_26273726.html" target="_blank" rel="noopener noreferrer">図の出典：『高校数学でわかる流体力学　ベルヌーイの定理から翼に働く揚力まで』講談社/竹内淳</a></figcaption></figure>
        $sentence = "
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">概要</h3>
            <div>
                <p>カオスの性質を比較的容易に確認できる写像として、次に示す標準写像が知られています。</p>
                <div>
                    \\[
                        \\begin{aligned}
                            p_{n+1} &= p_n + k\sin\\theta_n \\\\ 
                            \\theta_{n+1} &= \\theta_n + p_{n+1} 
                        \\end{aligned}
                    \\]
                </div>
                <p>ここでは、\( \\theta,\, p \) それぞれについて周期的境界条件を課した \( [0,2\pi] \) の領域内で写像を繰り返すことを考えます。</p>
            </div>            
            <h4 class=\"text-xl font-bold mt-4\">標準写像の性質を理解するヒント</h4>
            <div>
                <ul class=\"pl-6 list-disc\">
                    <li>\( n \) は最大 \( 100,000 \) まで設定できますが、計算に時間がかかります。まず \( n = 10,000 \) 程度で試してください。</li>
                    <li>
                        <p>\( k=1.1 \) のとき、次の３種類の初期値 \( (\\theta_0, p_0) = (2.0, 0.0),(1.4, 2.0),(1.4, 2.5) \) について \(n\) ステップの振る舞いの違いを見てみましょう。</p>
                    </li>
                    <li>計算に時間がかかりますが、\(k=1,1\) で \((\\theta_0, p_0)=(1.4, 2.5)\)を \(n = 40,000 \) ステップ以上計算すると、空間全体の構造が見えてきます。</li>
                    <li>\(n\) を \(40,000\)以上に固定し、\((\\theta_0, p_0)=(1.4, 2.5)\)&nbsp;に対して\(k=1,1, k=1.3, k=1.5, k=2.0...\)&nbsp;と大きくして空間構造の変化を見てみましょう。</li>
                    <li>白くぽっかり空いた空間内に初期値を設定すると、その空間内にとどまることを確認しましょう。</li>
                </ul>
            </div>


            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">初期値 \( \\theta_0, p_0 \) とパラメータの設定</h3>
            <div class=\"pl-4\">
                <p>パラメータを入力して「表示」を押してください。</p>
                <div class=\"set_parameters\">
                    <p>\( \\theta_0 = \) <input id=\"para_theta0\" class=\"parameter\" type=\"number\" min=\"0\" max=\"6.2\" step=\"0.1\" value=\"1.4\"> \(( 0 \leq \\theta_0 \leq 2\pi )\)</p>
                    <p>\( p_0 = \) <input id=\"para_p0\" class=\"parameter\" type=\"number\" min=\"0\" max=\"6.2\" step=\"0.1\" value=\"2.5\"> \(( 0 \leq p_0 \leq 2\pi )\)</p>
                    <p>カオスパラメータ \( k = \) <input id=\"para_k\" class=\"parameter\" type=\"number\" min=\"0\" max=\"30\" step=\"0.1\" value=\"1.1\"></p>
                    <p>ステップ数（写像の回数） \( n = \) <input id=\"para_n\" class=\"parameter\" type=\"number\" min=\"0\" max=\"100000\" value=\"10000\"></p>
                </div>
            </div>
        ";

        $disp_con = "
            ———- 表示ここから ———-
            <p class=\"text-center\">横軸が \(\\theta\)、縦軸が \(p\) です。\((\\theta_0,\,p_0)～(\\theta_n,\,p_n)\) の全データがプロットされます。</p>
            <div class=\"m-auto\" style=\"width: 400px; height: 400px;\">
                <canvas id=\"chart_plot\"></canvas>
            </div>
            ———- 表示ここまで ———-
        ";

        $jsAction = "standard_map";
        $unitname = "標準写像";
        return view('workbook.unit_js_template', compact('unitname','sentence','jsAction','disp_con'));
    }

    // テイラー展開と収束半径
    public function js_taylor_series() {
        $sentence = "
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">概要</h3>
            <p>
                物理学で近似解を求めるためにテイラー展開をよく使っていましたが、
                実際のところ近似できているのかよくわかっていませんでした。
                EMANさんのページを読むと、対象とする関数の収束半径によっては
                注意する必要があるような気がします。
            </p>
            <p class=\"text-right\">
                <a href=\"https://eman-physics.net/math/taylor.html\" target=\"_blank\" rel=\"noreferrer noopener\" aria-label=\" (新しいタブで開く)\">参考：ＥＭＡＮの物理学・物理数学・テイラー展開</a>
            </p>
            <p>
                ということで、収束半径が無限大の場合とそうでない場合で、
                好きな点のまわりでテイラー展開したらどうなるか調べてみます。
            </p>

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">対象とする関数</h3>
            収束半径が無限大の関数の例として \( f(x) = e^x \) を、
            収束半径が \(1\) の関数の例として、\( g(x) = \log(1+x) \) を考えます。
            それぞれの関数を、\( x = x_0 \) まわりでテイラー展開してみましょう。
            \( x - x_0 \) が小さいほど、また\(n\)が大きいほど実際の値に近づくことを確認しましょう。
            また、\( g(x) \) については \( x - x_0 \) と収束半径の関係に注目しながら確認しましょう。

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">パラメータの設定</h3>
            <div class=\"pl-4\">
                <p>パラメータを入力して「表示」を押してください。</p>
                <div class=\"set_parameters\">
                    \( x = \) <input id=\"para_x\" type=\"number\" min=\"0.0\" max=\"100\" step=\"0.1\" value=\"1.0\">
                    \( x_0 = \) <input id=\"para_x0\" type=\"number\" min=\"0.0\" max=\"100\" step=\"0.1\" value=\"0.0\">
                    展開する項数(最大20)\( n = \) <input id=\"para_n\" type=\"number\" min=\"0\" max=\"20\" value=\"2\"></div>
                </div>
            </div>
            <h4 class=\"text-xl font-bold mt-4\">考察</h3>
            <div>
                \( x = 2.0,\, x_0 = 0.0 \) とすると、\( f(x) = e^x \) は \(n\) を大きくすれば近似できますが、
                収束半径が \(1\) である \( g(x) = \log(1+x) \) は大変なことになります。
                ただ、\( x-x_0 \) が十分小さいことを仮定できれば、
                テイラー展開の第2項くらいまでで近似しても大丈夫そうです。
            </div>
        ";

        $disp_con = "
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">\( x=x_0 \) まわりでのテイラー展開の結果</h3>
            ———- 表示ここから ———-
            <div id=\"taylor_series\" style=\"overflow-x: auto;\"></div>
            <p id=\"correctAns\" class=\"text-center\" style=\"overflow-x: auto;\"></p>
            ———- 表示ここまで ———-
        ";

        $jsAction = "taylor_series";
        $unitname = "テイラー展開と収束半径";
        return view('workbook.unit_js_template', compact('unitname','sentence','jsAction','disp_con'));
    }

    // ワイブル分布に従う健全度推移
    public function js_weibull_distribution() {
        $th_class = "border-collapse border border-gray-400 w-28";
        $sentence = "
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">概要</h3>
            下水道管渠の劣化をワイブル分布を用いて予測する場合、具体的にどのように健全度が推移するか調べます。

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">参考</h3>
            下水道維持管理について国土交通省が公開している次のページの下部にある、
            下水道事業のストックマネジメント実施に関するガイドライン-2020年版-
            【付録5】管渠の健全度予測式 に記載されている内容を参考にします。
            <p class=\"text-right\">
                <a href=\"https://www.mlit.go.jp/mizukokudo/sewerage/crd_sewerage_tk_000135.html\" target=\"_blank\" rel=\"noreferrer noopener\" aria-label=\" (新しいタブで開く)\">参考：下水道：計画的な改築・維持管理 - 国土交通省</a>
            </p>

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">説明</h3>
            <div>
                布設から \(t\) 年経過後における健全率 \(R(t)\) が、
                ワイブル分布に従って推移すると仮定します。
                このとき、形状パラメータを \(m\)、尺度パラメータを \( \\eta \) とすると、
                $$ R(t;m,\\eta) = \\exp \left\{ - \\left( \\frac{t}{\\eta} \\right)^m \\right\}. $$
                下水道管渠の劣化状態は、劣化なし、緊急度iii、緊急度ii、緊急度i の4段階で表されますが、
                上記の式で予測するのは、「健全」か「故障」の2択です。
                そのため、どの緊急度までを「健全」とみなすかを決める必要があります。
                考えられるパターンは次の３通りです。
                パターンに応じて調査データを健全データと故障データに分類し、
                予測式にフィッティングして \(m\) および \( \\eta \) を求める必要があります。
                <table class=\"border-collapse border border-gray-400 m-auto table-fixed my-4 text-center\">
                    <thead>
                        <tr>
                            <th class=\"{$th_class}\">パターン</th>
                            <th class=\"{$th_class}\">劣化なし</th>
                            <th class=\"{$th_class}\">緊急度iii</th>
                            <th class=\"{$th_class}\">緊急度ii</th>
                            <th class=\"{$th_class}\">緊急度i</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th class=\"{$th_class}\">1</th>
                            <th class=\"{$th_class} bg-green-200\">健全</th>
                            <th class=\"{$th_class} bg-green-200\">健全</th>
                            <th class=\"{$th_class} bg-green-200\">健全</th>
                            <th class=\"{$th_class} bg-red-200\">故障</th>
                        </tr>
                        <tr>
                            <th class=\"{$th_class}\">2</th>
                            <th class=\"{$th_class} bg-green-200\">健全</th>
                            <th class=\"{$th_class} bg-green-200\">健全</th>
                            <th class=\"{$th_class} bg-red-200\">故障</th>
                            <th class=\"{$th_class} bg-red-200\">故障</th>
                        </tr>
                        <tr>
                            <th class=\"{$th_class}\">3</th>
                            <th class=\"{$th_class} bg-green-200\">健全</th>
                            <th class=\"{$th_class} bg-red-200\">故障</th>
                            <th class=\"{$th_class} bg-red-200\">故障</th>
                            <th class=\"{$th_class} bg-red-200\">故障</th>
                        </tr>
                    </tbody>
                </table>
                ここではパラメータが求められたと仮定して、劣化予測を考えます。
                パターン \(i\) の健全率を \( R_i (t;m_i,\\eta_i) \)とすると、
                布設から \(t\) 年経過後の緊急度の割合は次のように考えることができます。
            </div>
            \\[
                \\begin{aligned}
                    p_o &= R_3 (t;m_3,\\eta_3) \\\\
                    p_{iii} &= R_2 (t;m_2,\\eta_2) - R_3(t;m_3,\\eta_3) \\\\
                    p_{ii} &= R_1 (t;m_1,\\eta_1) - R_2(t;m_2,\\eta_2) \\\\
                    p_i &= 1 - R_1(t;m_1,\\eta_1)
                \\end{aligned}
            \\]
            ここで、 \( p_o, p_{iii}, p_{ii}, p_i \) はそれぞれ、劣化なし、緊急度iii、緊急度ii、緊急度i の割合です。

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">パラメータの設定</h3>
            <div>
                パターン\(1,2,3\) のパラメータ \( m, \\eta \) を設定し、
                布設から \( t \) 年後の緊急度の割合を計算してみましょう。
                \(t\) には100以下の整数を入力してください。
                なお、健全率の推移の曲線が交差する場合は、パラメータが不適切と考えられます。
            </div>
            <div class=\"set_parameters\">
                経過年数 \( t = \)<input id=\"para_t\" type=\"number\" max=\"1000\" value=\"80\">
                <div class=\"m_eta\">
                    <h4>「緊急度ii〜劣化なし」を健全とした場合の予測式</h4>
                    \( m_1 = \) <input id=\"para_m1\" type=\"number\" max=\"1000\" value=\"3.861\">
                    \( \\eta_1 = \) <input id=\"para_eta1\" type=\"number\" max=\"1000\" value=\"78.68\">
                </div>
                <div class=\"m_eta\">
                    <h4>「緊急度iii〜劣化なし」を健全とした場合の予測式</h4>
                    \( m_2 = \) <input id=\"para_m2\" type=\"number\" max=\"1000\" value=\"2.010\">
                    \( \\eta_2 = \) <input id=\"para_eta2\" type=\"number\" max=\"1000\" value=\"60.03\">
                </div>
                <div class=\"m_eta\">
                    <h4>「劣化なし」のみを健全とした場合の予測式</h4>
                    \( m_3 = \) <input id=\"para_m3\" type=\"number\" max=\"1000\" value=\"0.5246\">
                    \( \\eta_3 = \) <input id=\"para_eta3\" type=\"number\" max=\"1000\" value=\"17.13\">
                </div>
            </div>
        ";


        $disp_con = "
            ———- 表示ここから ———-
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">\(t\) 年後の緊急度割合</h3>
            <div id=\"eq_result\" class=\"equation\"></div>
            <h4 class=\"text-xl font-bold mt-4\">\(t\) 年間の健全率 \( R_i(t;m_i,\\eta_i) \) の推移</h4>
            <div class=\"w-1/2 mx-auto\">
                <canvas id=\"chart_line\"></canvas>
            </div>
            <h4 class=\"text-xl font-bold mt-4\">緊急度割合の変化</h4>
            <div class=\"w-1/2 mx-auto\">
                <canvas id=\"chart_bar\"></canvas>
            </div>
            ———- 表示ここまで ———-
        ";

        $jsAction = "weibull_distribution";
        $unitname = "ワイブル分布に従う健全度推移";
        return view('workbook.unit_js_template', compact('unitname','sentence','jsAction','disp_con'));
    }

    // マルコフ推移確率モデルによる劣化予測
    public function js_markov_process() {
        $th_class = "border-collapse border border-gray-400 w-28";
        $sentence = "
            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">概要</h3>
            <p>下水道管渠の劣化をマルコフ推移確率モデルで予測する場合、ステップ数によって具体的にどう変化するか調べます。</p>

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">参考</h3>
            下水道維持管理について国土交通省が公開している次のページの下部にある、
            下水道事業のストックマネジメント実施に関するガイドライン-2020年版-
            【付録5】管渠の健全度予測式 に記載されている内容を参考にします。
            <p class=\"text-right\">
                <a href=\"https://www.mlit.go.jp/mizukokudo/sewerage/crd_sewerage_tk_000135.html\" target=\"_blank\" rel=\"noreferrer noopener\" aria-label=\" (新しいタブで開く)\">参考：下水道：計画的な改築・維持管理 - 国土交通省</a>
            </p>

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">説明</h3>
            <div>
                <p>基準年度\(t\)において、劣化なし、緊急度iii、緊急度ii、緊急度iの割合を、</p>
                <p>それぞれ \( S_o, S_3, S_2, S_1 \) とします。ここで、\( \sum_{i} S_{i} = 1 \) です。</p>
                \\[
                    \boldsymbol{S_t} = \begin{pmatrix} S_o \\\\ S_3 \\\\ S_2 \\\\ S_1 \\end{pmatrix}
                \\]

                <p>1ステップ後の状態への遷移行列 \( \boldsymbol{P} \) を、次のように表します。</p>
                \\[
                    \boldsymbol{P} = 
                        \\begin{pmatrix}
                            p_{oo} &amp; 0 &amp; 0 &amp; 0 \\\\
                            p_{o3} &amp; p_{33} &amp; 0 &amp; 0 \\\\
                            p_{o2} &amp; p_{32} &amp; p_{22} &amp; 0 \\\\
                            p_{o1} &amp; p_{31} &amp; p_{21} &amp; p_{11}
                        \\end{pmatrix}
                \\]
                \(p_{ij}\) は、緊急度\(i\)から緊急度\(j\)に遷移する確率です。
                緊急度\(i\)から必ずいずれかの緊急度に遷移するため、\( \sum_{k} p_{ik} = 1 \)を満たします。
                また、経年変化で緊急度が回復することはないため、遷移行列の上三角部分の成分は0です。
                \( \boldsymbol{S_t} \) に \( \boldsymbol{P}^n \) を左から作用させることで、\(n\)ステップ後の緊急度の割合 \( \boldsymbol{S}_{t+1} \) が求まります。
            </div>

            <h3 class=\"text-center text-xl p-2 mt-4 bg-green-200\">パラメータを決めて試してみよう</h3>
            <div>
                初期状態での緊急度の割合および推移行列の成分を設定し、
                \(n\)ステップ後の緊急度の割合を求めてみましょう。
                \(n\)には100以下の整数を入力してください。
                <div class=\"set_parameters\">
                    <h4 class=\"text-xl font-bold mt-4\">初期状態の緊急度の割合</h4>
                    <p>\( S_o = \) <input id=\"para_so\" class=\"parameter\" max=\"1000\" type=\"number\" step=\"0.0001\" value=\"1.0\" /></p>
                    <p>\( S_3 = \) <input id=\"para_s3\" class=\"parameter\" max=\"1000\" type=\"number\" step=\"0.0001\" value=\"0.0\" /></p>
                    <p>\( S_2 = \) <input id=\"para_s2\" class=\"parameter\" max=\"1000\" type=\"number\" step=\"0.0001\" value=\"0.0\" /></p>
                    <p>\( S_1 = \) <input id=\"para_s1\" class=\"parameter\" max=\"1000\" type=\"number\" step=\"0.0001\" value=\"0.0\" /></p>

                    <h4 class=\"text-xl font-bold mt-4\">遷移行列の成分</h4>
                    <div class=\"matrix_row\">\( p_{oo} = \) <input id=\"para_poo\" class=\"parameter\" max=\"1\" type=\"number\" step=\"0.0001\" value=\"0.9363\" /></div>
                    <div class=\"matrix_row\">\( p_{o3} = \) <input id=\"para_po3\" class=\"parameter\" max=\"1\" type=\"number\" step=\"0.0001\" value=\"0.0629\" />
                        \( p_{33} = \)
                        <input id=\"para_p33\" class=\"parameter\" max=\"1\" type=\"number\" step=\"0.0001\" value=\"0.9760\" />
                    </div>
                    <div class=\"matrix_row\">\( p_{o2} = \) <input id=\"para_po2\" class=\"parameter\" max=\"1\" type=\"number\" step=\"0.0001\" value=\"0.0009\" />
                        \( p_{32} = \)
                        <input id=\"para_p32\" class=\"parameter\" max=\"1\" type=\"number\" step=\"0.0001\" value=\"0.0239\" />
                        \( p_{22} = \)
                        <input id=\"para_p22\" class=\"parameter\" max=\"1\" type=\"number\" step=\"0.0001\" value=\"0.9861\" />
                    </div>
                    <div class=\"matrix_row\">
                        \( p_{o1} = \)
                        <input id=\"para_po1\" class=\"parameter\" max=\"1\" type=\"number\" step=\"0.0001\" value=\"0.0000\" />
                        \( p_{31} = \)
                        <input id=\"para_p31\" class=\"parameter\" max=\"1\" type=\"number\" step=\"0.0001\" value=\"0.0002\" />
                        \( p_{21} = \)
                        <input id=\"para_p21\" class=\"parameter\" max=\"1\" type=\"number\" step=\"0.0001\" value=\"0.0139\" />
                        \( p_{11} = \)
                        <input id=\"para_p11\" class=\"parameter\" max=\"1\" type=\"number\" step=\"0.0001\" value=\"1.0000\" />
                    </div>
                    <p>ステップ数 \( n = \)<input id=\"para_n\" class=\"parameter\" max=\"100\" min=\"1\" type=\"number\" step=\"1\" value=\"80\" /></p>
                </div>
            </div>
        ";

        $disp_con = "
            ———- 表示ここから ———-
            <h4 class=\"text-xl font-bold mt-4\">\(n\)ステップ後の緊急度割合</h4>
            <div id=\"eq_result\" class=\"equation\"></div>
            <h4 class=\"text-xl font-bold mt-4\">緊急度割合の変化</h4>
            <div class=\"w-1/2 mx-auto\">
                <canvas id=\"display_chart\">meaningless</canvas>
            </div>
            ———- 表示ここまで ———-
        ";

        $jsAction = "markov_process";
        $unitname = "マルコフ推移確率モデルによる劣化予測";
        return view('workbook.unit_js_template', compact('unitname','sentence','jsAction','disp_con'));
    }


    /****** 未反映 積分の意味　*****/
    // <h3>概要</h3>
    // ある関数を積分する様子を図でイメージします。
    // <h3>説明</h3>
    // まず、積分の定義は次のようになっています。

    // \begin{align}
    // \int_{a}^{b} f(x)dx = \lim_{n \to \infty} \sum_{k=1}^n f(x_k) \Delta ・・・(式1)
    // \end{align}

    // 右辺の意味をわかりやすくするために、次のような数直線を考えます。

    // <img src="https://life-research.net/wp-content/uploads/2022/07/7fed04c49c604038126d01fd5dc63c56.png" alt="数直線をn等分する" width="1024" height="514" class="alignnone size-full wp-image-1862" />

    // 積分する範囲を \(n\) 等分し、1区間の幅を\( \Delta(=\frac{b-a}{n}) \)とします。

    // このとき、(式1)の右辺の和は、\(n=10\) のとき、

    // \begin{align}
    // \sum_{k=1}^{10} f(x_k)\Delta = f(x_1)\Delta + f(x_2)\Delta + ・・・ + f(x_{10})\Delta　・・・(式2)
    // \end{align}

    // となり、下図の長方形の面積の和になります。

    // <img src="https://life-research.net/wp-content/uploads/2022/07/65e9fff6c85b1e76738d4a4b7bdb4e81.png" alt="長方形の和として捉える" width="1468" height="770" class="alignnone size-full wp-image-1863" />

    // <h3>試してみよう</h3>
    // ここでは \(f(x)=\sqrt{x}\) として、(式1)の右辺の和を計算してみましょう。

    // 積分する範囲( \(a\) から \(b\) )と、分割する数 \(n\) を入力し、「計算」を押してください。
    // <p class="mb2">\(n=10,20,…\) と大きくしていくと、和が解析解に近づく様子をみてみましょう。</p>

    // <div class="set_parameters">\( a = \)<input id="para_a" class="parameter" type="number" value="0" />
    // \( b = \)<input id="para_b" class="parameter" type="number" value="10" />
    // \( n = \)<input id="para_n" class="parameter" type="number" max="50" min="1" step="1" value="10" /></div>
    // <button id="display_button" type="button">計算</button>

    // ※ \(a\) は \(0\) 以上の値、 \(n\) は50以下の自然数を設定してください

    // ———- 表示ここから ———-
    // <h4>解析解</h4>
    // <div id="genmitsu-kai"></div>
    // <h4>(式1)の右辺の和</h4>
    // <div class="equation">
    // <div id="ans_sum"></div>
    // </div>
    // <div class="canvas_container"><canvas id="myChart">meaningless</canvas></div>
    // ———- 表示ここまで ———-


}