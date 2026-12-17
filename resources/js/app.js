import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

import $ from 'jquery';
import Chart from 'chart.js/auto';
import BigNumber from 'bignumber.js';
import { vec4, mat4 } from 'gl-matrix';

// chart.jsの表示用グローバル変数
let myChart1 = null;
let myChart2 = null;
let myChart3 = null;
let myChart4 = null;

$(function () {
    // ページを読み込んだ時
    switch (window.pageConfig?.jsAction) {
        case 'sin_cos_integral':
            sin_cos_integral_initial();
            break;
        case 'fraction_division':
            fraction_division_initial();
            break;
    }
    // 表示ボタンが押されたとき
    $('#display-button').on('click', function () {
        // 既存のグラフがあれば破棄
        myChart1 && myChart1.destroy();
        myChart2 && myChart2.destroy();
        myChart3 && myChart3.destroy();
        myChart4 && myChart4.destroy();
        switch (window.pageConfig?.jsAction) {
            case 'long_multiplication':
                long_multiplication();
                break;
            case 'fraction_division':
                fraction_division();
                break;
            case 'n_ary_numeral':
                n_ary_numeral();
                break;
            case 'log_graph':
                log_graph();
                break;
            case 'plane_map_projection':
                plane_map_projection();
                break;
            case 'euclidean_algorithm':
                euclidean_algorithm();
                break;
            case 'series_sums_vs_integrals':
                series_sums_vs_integrals();
                break;
            case 'matrix_notation':
                matrix_notation();
                break;
            case 'superposition_sine_waves':
                superposition_sine_waves();
                break;
            case 'make_harmony':
                    loadAndSound();
                    dispWaveFunc();
                break;
            case 'sin_cos_integral':
                sin_cos_integral();
                break;
            case 'sin_cos_orthogonality':
                sin_cos_orthogonality();
                break;
            case 'joukowski':
                joukowski();
                break;
            case 'standard_map':
                standard_map();
                break;
            case 'taylor_series':
                taylor_series();
                break;
            case 'weibull_distribution':
                weibull_distribution();
                break;
            case 'markov_process':
                markov_process();
                break;
        }
    });
    // 入力パラメータの値が変更された時
    $(".parameter").on('change', function() {
        switch (window.pageConfig?.jsAction) {
            case 'make_harmony':
                // $(".parameter").on('change', function() {
                //     // 再生中の場合は処理を実行
                //     if(audioCtxes.length==3){
                //         // 再生中のaudioCtxを閉じる
                //         releaseAudio();
                //         // 更新されたパラメータで再生
                //         loadAndSound();
                //         dispWaveFunc();
                //     }
                // });
                // break;
        }
    });
});




/*******************************************************
* かけ算のひっ算
********************************************************/
function long_multiplication() {
    // パラメータを取得
    var para_a = Number($("#para_a").val());
    var para_b = Number($("#para_b").val());

    // パラメータチェック
    if (!Number.isInteger(para_a) || !Number.isInteger(para_b)
        || para_a < 10 || para_b < 10 || para_a > 99 || para_b > 99){
        alert('a,bには10〜99の自然数を入力してください。');
        return;
    }

    // 変数定義
    var buff_equation = ''; // 表示する数式
    var para_b_part1 = para_b % 10;
    var para_b_part10 = para_b - (para_b % 10);
    var ans_1 = para_a * para_b_part1;
    var ans_10 = para_a * para_b_part10 / 10;
    var rectangle; // 描画する長方形のdiv要素
    // 表示する数式を生成
    buff_equation = '\\['
    + '\\begin{aligned}'
    + '\\Large{'
    + '\\begin{array}{rr}'
    + '& ' + para_a + ' \\\\'
    + '\\times) & ' + para_b + ' \\\\ \\hline'
    + '& ' + ans_1 + ' \\\\'
    + '& ' + ans_10 + ' \\hspace{0.65em} \\\\ \\hline'
    + '& ' + para_a * para_b
    + '\\end{array}'
    + '}'
    + '\\end{aligned} \\]';
    // 長方形のdiv要素を生成
    rectangle = '<div class="w-1/3 mx-auto"><table>'
    + '<thead>'
    + '<tr>'
    + '<th></th>'
    + '<th>' + para_b_part10 + 'cm</th>'
    + '<th>' + para_b_part1 + 'cm</th>'
    + '</tr>'
    + '</thead>'
    + '<tbody>'
    + '<tr>'
    + '<th class="rotate90">' + para_a + 'cm</th>'
    + '<td class="w-[300px] h-[210px] text-white bg-blue-700 text-center align-middle font-bold">' + para_a * para_b_part10 + '㎠</td>'
    + '<td class="text-white bg-green-600 text-center align-middle font-bold">' + para_a * para_b_part1 + '㎠</td>'
    + '</tr>'
    + '</tbody>'
    + '</table></div>';
    // 生成した数式と図形のdiv要素を出力
    $("#display_equation").html(buff_equation);
    renderMathInElement(document.getElementById("display_equation"));
    $("#display_area").html(rectangle);
    renderMathInElement(document.getElementById("display_area"));

    // 描画拡大率を設定
    var scale; // 長方形の描画拡大率
    var max_size = 300; //長方形の一辺の最大幅(高さ)
    var longer = Math.max(para_a, para_b);
    scale = max_size / longer;
    // 長方形のサイズを設定
    $("#box-custom1").width(para_b_part10 * scale);
    $("#box-custom2").width(para_b_part1 * scale);
    $("#box-custom1").height(para_a * scale);
    $("#box-custom2").height(para_a * scale);
}


/*******************************************************
* 分数のわり算の意味
********************************************************/
// 初期処理
function fraction_division_initial() {   
    // canvas にグラフを表示
    var pi_color = "rgb(240, 230, 140)";
    var ctx1 = document.getElementById('canvas1').getContext('2d');
    myChart1 = new Chart(ctx1, {
        type: 'pie',
        data: {
            labels: [],
            datasets: [{
                backgroundColor: [
                    pi_color,
                    pi_color,
                    pi_color,
                    "rgba(0, 0, 255, 0.1)"
                ],
                data: [1/4, 1/4, 1/4, 1/4]
            }]
        }
    });

    var ctx2 = document.getElementById('canvas2').getContext('2d');
    myChart2 = new Chart(ctx2, {
        type: 'pie',
        data: {
            labels: [],
            datasets: [{
                backgroundColor: [
                    pi_color,
                    pi_color,
                    pi_color,
                    "rgba(0, 0, 255, 0.1)",
                    "rgba(0, 0, 255, 0.1)",
                    "rgba(0, 0, 255, 0.1)",
                    "rgba(0, 0, 255, 0.1)",
                    "rgba(0, 0, 255, 0.1)"
                ],
                data: [1/8, 1/8, 1/8, 1/8, 1/8, 1/8, 1/8, 1/8]
            }]
        }
    });
    $('.example_part *').show();
}

// 表示ボタン押下時
function fraction_division() {   
    fraction_division_initial();

    var pi_color = "rgb(240, 230, 140)";
    var buff_equation;

    // 入力パラメータを取得して数値に変換
    var val1 = Number($("#para_1").val());
    var val2 = Number($("#para_2").val());
    var val3 = Number($("#para_3").val());
    var val4 = Number($("#para_4").val());

    if ( val1 < 1 | val2 < 1 | val3 < 1 | val4 < 1 ) {
        alert("分子と分母には、1〜20の整数を入力してください");
        exit;
    } else if ( val1 > 20 | val2 > 20 | val3 > 20 | val4 > 20 ) {
        alert("分子と分母には、1〜20の整数を入力してください");
        exit;
    } else if ( (val1/val2) > 1 | (val3/val4) > 1 ) {
        alert("それぞれの項が1以下の分数になるように設定してください")
        exit;
    }

    // 計算
    var ans = (val1/val2)/(val3/val4);
    ans = Math.round(ans*100)/100;
    //var koubaisu = val2 * val4;

    // 項ごとに分母で等分し、データセットに格納
    var buff_color1 = [];
    var buff_color2 = [];
    var buff_val1 = [];
    var buff_val2 = [];
    for (var i = 1; i <= val2; i++){
        if (i<=val1){
            buff_color1.push(pi_color);
        } else {
            buff_color1.push("rgba(0, 0, 255, 0.1)");
        }
            buff_val1.push(1/val2);
    }
    for (var i = 1; i <= val4; i++){
        if (i<=val3){
            buff_color2.push(pi_color);
        } else {
            buff_color2.push("rgba(0, 0, 255, 0.1)");
        }
        buff_val2.push(1/val4);
    }

    // buff_equation = 
    //     "\\frac{" + val1 + "}{" + val2 + "} \\div \\frac{" + val3 + "}{" + val4 + "} &= c \\\\ "
    //     + "\\frac{" + val1 + "}{" + val2 + "} &= \\frac{" + val3 + "}{" + val4 + "} × c \\\\ "
    //     + "c &= " + ans;
    // buff_equation = 
    //     "$$ \\frac{\\," + val1 + "\\,}{\\," + val2 + "\\,} \\div \\frac{\\," + val3 + "\\,}{\\," + val4 + "\\,} = " + ans + " $$ "
    //     // + " \\,\\,\\,\\,\\,\\, \\Longleftrightarrow \\,\\,\\,\\,\\,"
    //     + "$$ \\Longleftrightarrow \\frac{\\," + val1 + "\\,}{\\," + val2 + "\\,} = \\frac{\\," + val3 + "\\,}{\\," + val4 + "\\,} × " + ans + " $$ "
    buff_equation = 
        "\\[ \\begin{aligned} \\frac{\\," + val1 + "\\,}{\\," + val2 + "\\,} \\div \\frac{\\," + val3 + "\\,}{\\," + val4 + "\\,} &= " + ans + " \\\\[1em] "
        + " つまり、 \\,\\, \\frac{\\," + val1 + "\\,}{\\," + val2 + "\\,} &= \\frac{\\," + val3 + "\\,}{\\," + val4 + "\\,} × " + ans + " \\end{aligned} \\] "

        // 結果表示
    $("#display_mark1").html("=");
    $("#display_mark2").html("×");
    $('#ans').html(ans);
    $('.char_part').show();
    $("#display_equation").html(buff_equation);
    renderMathInElement(document.getElementById("display_equation"));

    // canvas にグラフを表示
    var ctx3 = document.getElementById('canvas3').getContext('2d');
    myChart3 = new Chart(ctx3, {
        type: 'pie',
        data: {
            labels: [],
            datasets: [{
                backgroundColor: buff_color1,
                data: buff_val1
            }]
        }
    });
    var ctx4 = document.getElementById('canvas4').getContext('2d');
    myChart4 = new Chart(ctx4, {
        type: 'pie',
        data: {
            labels: [],
            datasets: [{
                backgroundColor: buff_color2,
                data: buff_val2
            }]
        }
    });

}


/*******************************************************
* ユークリッドの互除法
********************************************************/
function euclidean_algorithm() {
    // パラメータを取得
    var para_a = Number($("#para_a").val());
    var para_b = Number($("#para_b").val());

    // パラメータチェック
    if (!Number.isInteger(para_a) || !Number.isInteger(para_b)
        || para_a < 1 || para_b < 1 || para_a > 9999 || para_b > 9999){
        alert('a,bには1〜9999の自然数を入力してください。');
        return;
    }

    // 変数定義
    var div_parent = ''; // 表示するdivの親要素
    var div_child = ''; // 表示するdivの子要素
    var buff_equation = ''; // 表示する数式

    var zoom_rate = 1; // 表示するピクセルサイズの拡大率

    // 表示する正方形の背景色
    const COLOR_SET = ['blue','red','green','pink'];
    const COLOR_MAP = {
        blue: '#3b82f6',
        red: '#ef4444',
        green: '#22c55e',
        pink: '#ec4899'
    };
    var bg_color = new Array(); // 背景色を格納

    // ユークリッドの互除法で最大公約数を求める
    var q = new Array(); // 商を格納
    var r = new Array(); // 余りを格納

    // 変数初期化
    var k = 0;
    q.push(0, 0); // q_0 = q_1 = 0
    r.push(Math.max(para_a, para_b), Math.min(para_a, para_b));
    bg_color.push(COLOR_SET[0]);

    // 互除法実行
    // r_k = q_{k+2} r_{k+1} + r_{k+2} （ kの最大値は100 )
    while(r[k+1] != 0 && k < 100){
        q.push(Math.floor(r[k]/r[k+1]));
        r.push(r[k]%r[k+1]);
        bg_color.push(COLOR_SET[(k+1)%4]);

        k += 1;
    }

    var area_width = 700;
    zoom_rate = area_width / para_a;

    // 表示する数式を生成
    buff_equation = '<div class="text-xl text-center leading-[2]">';
    for(k = 0; k <= q.length - 3; k++) {
        buff_equation += '<p>\\(' + r[k] + '=' + q[k+2] + '\\,\\times\\,\\) <span style="color:'+bg_color[k]+';">\\(' + r[k+1] + '\\)</span> \\(+\\,' + r[k+2] + '\\)</p>';
        // buff_equation += '<p>\\(' + r[k] + '=\\) <span style="color:'+bg_color[k]+';">\\(' + q[k+2] + '×' + r[k+1] + '\\)</span> \\(+\\,' + r[k+2] + '\\)</p>';
    }
    buff_equation += '<p>これより、\\(' + para_a + '\\) と \\(' + para_b + '\\) の最小公倍数は \\(' + r[k] + '\\) です。</p></div>';

    // 表示する図形のdiv要素を生成
    for(k = q.length - 1; k > 1; k--){
        // 正方形を横に並べる
        if(k%2==0) {
            div_parent = '<div class="flex" style="width:'+r[k-2]*zoom_rate+'px; height:'+r[k-1]*zoom_rate+'px;">';
            // 商q[k]分の正方形を追加
            for(let i = 0; i < q[k]; i++){
                // div_parent += '<div style="width:'+r[k-1]*zoom_rate+'px; height:'+r[k-1]*zoom_rate+'px;" class="bg-'+bg_color[k-2]+'-500 box-border border-black border-2"></div>';
                div_parent += '<div class="box-border border-black border-2" '
                    + 'style="width:' + r[k-1]*zoom_rate + 'px; '
                    + 'height:' + r[k-1]*zoom_rate + 'px; '
                    + 'background-color:' + COLOR_MAP[bg_color[k-2]] + '; '
                    + 'flex-shrink:0;"></div>';
            }
            div_parent += div_child; //子要素を追加
            div_parent += '</div>';
            // 親要素を、次のループの子要素にする
            div_child = div_parent;
            // 正方形を縦に並べる
        } else {
            div_parent = '<div style="width:'+r[k-1]*zoom_rate+'px; height:'+r[k-2]*zoom_rate+'px;">';
            // div_parent = '<div style="width:'+r[k-1]*zoom_rate+'px; height:'+r[k-2]*zoom_rate+'px;">';
            // 商q[k]分の正方形を追加
            for(let i = 0; i < q[k]; i++){
                // div_parent += '<div style="width:'+r[k-1]*zoom_rate+'px; height:'+r[k-1]*zoom_rate+'px;" class="bg-'+bg_color[k-2]+'-500 box-border border-black border-2"></div>';
                div_parent += '<div class="box-border border-black border-2" '
                    + 'style="width:' + r[k-1]*zoom_rate + 'px; '
                    + 'height:' + r[k-1]*zoom_rate + 'px; '
                    + 'background-color:' + COLOR_MAP[bg_color[k-2]] + '; '
                    + 'flex-shrink:0;"></div>';
            }
            div_parent += div_child; //子要素を追加
            div_parent += '</div>';
            // 親要素を、次のループの子要素にする
            div_child = div_parent;
        }
    }

    // 生成した数式と図形のdiv要素を出力
    $("#display_equation").html(buff_equation);
    $("#display_area").html('<div style="width:' + area_width + 'px; height:' + para_b*zoom_rate + 'px;" class="mx-auto my-4">' + div_parent + '</div>');
    renderMathInElement(document.getElementById("display_equation"));
    renderMathInElement(document.getElementById("display_area"));
}


/*******************************************************
* 十進数からn進数への変換
********************************************************/
function n_ary_numeral() {
    // パラメータを取得
    var para_a = Number($("#para_a").val());
    var para_b = Number($("#para_b").val());

    // パラメータチェック
    if (!Number.isInteger(para_a) || !Number.isInteger(para_b)
        || para_a < 2 || para_b < 2 || para_a > 999 || para_b > 999){
        alert('基数nと変換する数は、2〜999の自然数を入力してください。');
        return;
    }
    // 変数定義
    var quotient; // 商
    var remainder; // 余り
    var previous_remainder = 0; // １つ前の計算での余り
    var converted = ''; // 変換後(n進数表記)
    var remain_terms; // 残りの項
    var buff_equation; // 数式
    var radix = para_a; // 基数
    var decimal = para_b; // 変換したい十進数

    buff_equation = decimal;

    // 十進数が0になるまで基数で割り続ける
    for (var i = 0; decimal > 0; i++) {
        // 十進数を基数で割る
        quotient = Math.floor(decimal / radix);
        remainder = decimal % radix;

        // 余りの羅列を記録
        converted = remainder + converted;
        // 残りの項を作成
        if (i == 0)
        {
            remain_terms = '';
        }
        else if (i == 1)
        {
            remain_terms = previous_remainder + ' \\times ' + radix + '^{' + (i - 1) + '}';
        }
        else
        {
            remain_terms = previous_remainder + ' \\times ' + radix + '^{' + (i - 1) + '}+' + remain_terms;
        }

        // 数式を追加
        // buff_equation += '&=& (' + quotient + '\\times' + radix + '+' + remainder + ')\\times' + radix + '^{' + i + '}';
        buff_equation += '&= (' + quotient + ' \\times ' + radix + '+' + remainder + ') \\times ' + radix + '^{' + i + '}';
        if (i > 0)
        {
            buff_equation += '+' + remain_terms;
        }
        buff_equation += '\\\\';
        // 値を更新
        decimal = quotient;
        previous_remainder = remainder;
    }
    buff_equation += '&= (' + converted + ')_{' + radix + '}';

    // 生成した数式と図形のdiv要素を出力
    $("#display_equation").html("\\[ \\begin{aligned} " + buff_equation + " \\end{aligned} \\]");
    renderMathInElement(document.getElementById("display_equation"));
}

/*******************************************************
* 対数のグラフ
********************************************************/
function log_graph() {
    // 入力パラメータを取得して数値に変換
    var a = Number($("#para_a").val());
    var x0 = Number($("#val_x0").val());

    // a <= 0 または a > 100 の場合は警告メッセージを表示して処理終了
    if ( a <= 0 | a > 100 ) {
      alert("0 < a <= 100 の範囲で設定してください");
      exit;
    }
	  
    // x0 <= 0 の場合は警告メッセージを表示して処理終了
    if ( x0 <= 0 ) {
      alert("x は0より大きい実数を指定してください");
      exit;
    }

    // mathJaxを適用する数式を生成
	$("#result1").html("$$ f(x) = \\log_{" + a + "}x $$");
    renderMathInElement(document.getElementById("result1"));

	var fx0 = Math.log(x0)/Math.log(a);
	fx0 = Math.round(fx0*1000)/1000;
	  
    // mathJaxを適用する数式を生成
	$("#result2").html(
        "$$ f(" + x0 + ") = \\log_{" + a + "}" + x0 + " = " + fx0 + " $$"
        + "$$ (" + a + "^{" + fx0 + "} = " + x0 + ") $$"
    );
    renderMathInElement(document.getElementById("result2"));
	  
	// 日本語での表現
	$("#word_expression").html(
        "<p class=\"text-center\">「\\(" + a + "\\) を何乗すれば \\(" + x0 + "\\) になるか ⇒ \\(" + fx0 + "\\)」"
        + " つまり 「底を \\(" + a + "\\) とする \\(" + x0 + "\\) の対数は \\(" + fx0 + "\\)」</p>"
    );
    renderMathInElement(document.getElementById("word_expression"));
	  

    // 0 < x <= 2*x0 を1000等分してf(x)を計算
    var x;
    var y = 0.0;
    var R1 = [];
	var R2 = [];
    var dx = 2 * x0 / 1000;
    
    for ( var i = 0; i < 1000; i++) {
      x = 0.1 + i*dx;
      
      y = Math.log(x)/Math.log(a);
      R1.push({x,y});
    }
	
	// 指定した真数での値を取得
	x = x0;
	y = Math.log(x0)/Math.log(a);
	R2.push({x,y})
			   
    // canvas にグラフを表示
    var ctx = document.getElementById('chart_line').getContext('2d');
    myChart1 = new Chart(ctx, {
      type: 'line',
      data: {
        datasets: [
          {
            type: 'line',
            label: 'f(x)',
            data: R1,
            cubicInterpolationMode: 'monotone',
            borderColor: "black",
            fill: false,
            pointRadius: 0, // 点の半径
          },
          {
            type: 'scatter',
            label: '( ' + x0 + ', f(' + x0 + ') )',
            data: R2,
            cubicInterpolationMode: 'monotone',
            borderColor: "blue",
			backgroundColor: "blue",
            fill: false,
            pointRadius: 8, // 点の半径
          },
        ]
	  },
      options: {
            scales: {
                x : {
                        type: 'linear',
                        min: 0,
                        max: x0 * 2,
                        offset: false,
                        grid: {
                            offset: false
                        }
                    },
                y : {
                        min: 0,
                        max: Math.ceil(Math.max.apply(null, R1)) + 1,
                        axis: 'y'
                    }
            }
        // scales: {
		//   x: {
		// 	scaleLabel: {
		// 	 display: true,
		// 	 labelString: 'x'
		// 	}
		//   },			
        //   y: {
		// 	scaleLabel: {
		// 	 display: true,
		// 	 //labelString: 'f(x)'
		// 	}
		// 	/*,
        //     ticks: {
        //       min: 0.0
        //     }*/
        //   }
        // }
      }
    });


    // myChart1 = new Chart(ctx, {
    //     data: {
    //         datasets: [
    //             {
    //                 // 厳密解の曲線
    //                 type: 'line',
    //                 label: 'f(x)',
    //                 data: kai1,
    //                 cubicInterpolationMode: 'monotone',
    //                 borderColor: "blue",
    //                 pointRadius: 0 // 点の半径
    //             },
    //             {
    //                 // 棒グラフ
    //                 type: 'bar',
    //                 label: '(式1)の右辺の和',
    //                 data: kai2,
    //                 borderWidth: 1,
    //                 backgroundColor: "rgba(153,255,51,1)",
    //                 // barThickness: 8
    //                 barPercentage: 1,
    //                 categoryPercentage: 1
    //             },
    //         ]
    //     },
    //     options: {
    //         scales: {
    //             x : {
    //                     type: 'linear',
    //                     min: a,
    //                     max: b,
    //                     offset: false,
    //                     grid: {
    //                         offset: false
    //                     }
    //                 },
    //             y : {
    //                     min: 0,
    //                     max: Math.ceil(Math.max.apply(null, kai2)),
    //                     axis: 'y'
    //                 }
    //         }
    //     }
    // });


        // type: 'line',
        // data: {
        //     datasets: [
        //         {
        //             label: 'f1(t)+f2(t)+f3(t)',
        //             borderWidth: 2,
        //             pointRadius: 0, // 点の半径
        //             borderColor: "blue",
        //             backgroundColor: "rgba(0,0,128,0.5)",
        //             data: F
        //         }
        //     ]
        // },
        // options: {
        //     scales: {
        //         x : {
        //                 type: 'linear',
        //                 min: 0,
        //                 max: trange
        //             },
        //         y : {
        //                 min: -3,
        //                 max: 3
        //             }
        //     }
        // }
}

/*******************************************************
* 地球の陸地を平面地図に投影したときの拡大率を求める
********************************************************/
function plane_map_projection() {
    // パラメータを取得
    var para_theta = Number($("#para_theta").val());
    var para_delta_theta = Number($("#para_delta_theta").val());

    // パラメータチェック
    if (isNaN(para_theta) || isNaN(para_delta_theta)
        || para_theta < 0 || para_delta_theta < 0
        || para_theta >= 90 || para_delta_theta >= 90) {
        alert('緯度および緯度差は0以上90未満の数を入力してください。');
        return;
    } else if ((para_theta + para_delta_theta) >= 90) {
        alert('緯度と緯度差の和が90度未満になるように設定してください。')
    }
    // 東西方向の拡大率αを計算
    var alpha_upper = 1/Math.cos(Math.PI*(para_theta + para_delta_theta)/180);
    var alpha_lower = 1/Math.cos(Math.PI*para_theta/180);
    // 東西方向の拡大率α（低緯度側）の展開式を生成
    var eqn_alpha = '\\[ \\begin{aligned} '
        + '\\alpha(\\theta) &= \\frac{1}{\\cos\\theta}'
        + ' = \\frac{1}{\\cos' + para_theta + '^{\\circ}} '
        + ' \\fallingdotseq ' + Math.round(alpha_lower*1000)/1000 + '\\\\[1em]';
    // 東西方向の拡大率α（高緯度側）の展開式を生成
    eqn_alpha += '\\alpha(\\theta+\\Delta\\theta) &= \\frac{1}{\\cos(\\theta+\\Delta\\theta)}'
    + ' = \\frac{1}{\\cos(' + para_theta + '^\\circ +' + para_delta_theta + '^\\circ)} '
    + ' \\simeq ' + Math.round(alpha_upper*1000)/1000;
    eqn_alpha += ' \\end{aligned} \\]';
    // 数式を表示
    $("#display_eqn_alpha").html(eqn_alpha);
    renderMathInElement(document.getElementById("display_eqn_alpha"));

    // 南北方向の拡大率βを計算
    var numerator_first = Math.tan(Math.PI*(para_theta + para_delta_theta)/180);
    var numerator_second = Math.tan(Math.PI*para_theta/180);
    var denominator = Math.PI*para_delta_theta/180;
    var beta = (numerator_first - numerator_second)/denominator;
    // 南北方向の拡大率βの展開式を生成
    var eqn_beta = '';
    eqn_beta = '\\[ \\begin{aligned} ';
    eqn_beta += '\\beta(\\theta, \\Delta\\theta)'
        + ' &= \\frac{\\tan(\\theta + \\Delta\\theta) - \\tan\\theta}{\\Delta\\theta}'
        + ' = \\frac{\\tan(' + para_theta + '^\\circ +' + para_delta_theta + '^\\circ) - \\tan' + para_theta + '^\\circ}'
        + '{\\pi\\times(' + para_delta_theta + '/180)}\\\\[1em]'
        + ' &= \\frac{' + numerator_first + '-' + numerator_second + '}{' + denominator + '}\\\\[1em]'
        + ' &\\simeq ' + Math.round(beta*1000)/1000;
    eqn_beta += '\\end{aligned} \\]';
    // 数式を表示
    $("#display_eqn_beta").html(eqn_beta);
    renderMathInElement(document.getElementById("display_eqn_beta"));

    // 球面上の正方形のサイズ
    var w = $("#shape_before").width();
    var h = $("#shape_before").height();

    // 平面地図に投影した図形のイメージを作成
    $("#shape_magnified").css({
        "width": (w * alpha_lower) + "px",
        "border-top": (h * beta) + "px solid #e6e6fa",
        "border-bottom": "0",
        "border-left": (w * (alpha_upper - alpha_lower) / 2) + "px solid transparent",
        "border-right": (w * (alpha_upper - alpha_lower) / 2) + "px solid transparent",
        "position": "absolute",
        "left": "20px"
    });
    // イメージに注釈を追記
    $(".shape_caption").css({
        "width": (w * alpha_upper) + "px",
        "height": "20px",
        "text-align": "center"
    })
    $("#caption_upper").html('←北緯' + (para_theta + para_delta_theta) + '\\(^\\circ\\)線上では東西に'
        + Math.round(alpha_upper*1000)/1000 + '倍→');
    $("#caption_lower").html('←北緯' + para_theta + '\\(^\\circ\\)線上では東西に'
        + Math.round(alpha_lower*1000)/1000 + '倍→');
    $("#caption_left").css({
        "width": (h * beta) + "px",
        "height": "20px",
        "text-align": "center",
        "transform": "translate(" + ((h * beta - 20) / 2) + "px, " + ((h * beta - 20) / 2) + "px) rotate(-90deg)",
        "position": "absolute",
        "left": -(h * beta - 20) + "px"
    }).html('←' + Math.round(beta*1000)/1000 + '倍→');

    // 親要素のスタイルを調整
    $(".flex-container").css({
        "display": "flex",
        "position": "relative",
        "height": (h * beta) + "px"
    });
}

/*******************************************************
* 級数和と積分
********************************************************/
// 小数点以下precision位で四捨五入
function round(number, precision) {
    var shift = function (number, precision, reverseShift) {
    if (reverseShift) {
        precision = -precision;
    }
    var numArray = ("" + number).split("e");
    return +(numArray[0] + "e" + (numArray[1] ? (+numArray[1] + precision) : precision));
    };
    return shift(Math.round(shift(number, precision, false)), precision, true);
}
function series_sums_vs_integrals() {
    // 入力パラメータの取得
    var a = Number($("#para_a").val());
    var b = Number($("#para_b").val());
    var n = Number($("#para_n").val());
    var delta = (b - a) / n;

    // 入力値が不適切な場合、警告メッセージを表示して処理終了
    if ( a < 0 ) {
        alert("aは0以上の値を指定してください");
        exit;
    }
    if ( n < 1 ) {
        alert("nは1以上の整数を指定してください");
        exit;
    }
    if ( n > 50 ) {
        alert("nの値が大きいと処理に時間がかかります。ホントは無限大にしたいのですが、50以下の値で我慢してください(>_<)");
        exit;
    }

    // ローカル変数の定義
    var str_buff = ""; // 画面に出力する途中式（展開式）
    var x = 0.0;
    var x1 = 0.0;
    var x2 = 0.0;
    var y = 0.0;
    var y_sum = 0.0;
    var kai1 = [];
    var kai2 = [];
    var area = 0.0;
    var area_sum2 = 0.0;
    var genmitsu_kai = 0.0;

    // 厳密解（に近い近似解）の計算→できれば厳密解をプロットしたい
    for ( var i = 1; i <= 100*n; i++) {
        x = a + i*(delta/100);
        y = Math.sqrt(x);
        area = y*(delta/100);
        kai1.push({x,y});
    }
    genmitsu_kai = (2/3)*(b**(3/2)-a**(3/2));
    genmitsu_kai = round(genmitsu_kai, 2);
    // 厳密解をhtmlに表示
    $("#genmitsu-kai").html("$$ \\int_{a}^{b} \\sqrt{x} dx = \\int_{" + a + "}^{" + b + "} \\sqrt{x} dx \\fallingdotseq " + genmitsu_kai + " $$")
    renderMathInElement(document.getElementById("genmitsu-kai"));

    // 級数和
    for ( var i = 1; i <= n; i++ ) {
        x1 = a + (i-1)*delta;
        x2 = a + i*delta;
        y = Math.sqrt(x2);
        area = y*delta;
        area_sum2 += area;
        str_buff += round(area, 2).toString();
        if (i != n) {
            str_buff += " + ";
        }

        x = x1 + 0.5*delta;
        kai2.push({x,y});
        x = x2 + 0.5*delta;
        kai2.push({x,y});
    }

    $("#ans_sum").html(
        "$$ \\Delta = \\frac{" + b + " - " + a + "}{" + n + "} = " + (b-a)/n + " $$ "
        + "$$ \\sum_{k=1}^{" + n + "} f(x_k)\\Delta = " + str_buff + " = " + round(area_sum2, 2).toString() + " $$"
    );
    renderMathInElement(document.getElementById("ans_sum"));

    // 計算してグラフを書く関数を呼ぶ
    var ctx = document.getElementById('myChart').getContext('2d');
    myChart1 = new Chart(ctx, {
        data: {
            datasets: [
                {
                    // 厳密解の曲線
                    type: 'line',
                    label: 'f(x)',
                    data: kai1,
                    cubicInterpolationMode: 'monotone',
                    borderColor: "blue",
                    pointRadius: 0 // 点の半径
                },
                {
                    // 棒グラフ
                    type: 'bar',
                    label: '(式1)の右辺の和',
                    data: kai2,
                    borderWidth: 1,
                    backgroundColor: "rgba(153,255,51,1)",
                    // barThickness: 8
                    barPercentage: 1,
                    categoryPercentage: 1
                },
            ]
        },
        options: {
            scales: {
                x : {
                        type: 'linear',
                        min: a,
                        max: b,
                        offset: false,
                        grid: {
                            offset: false
                        }
                    },
                y : {
                        min: 0,
                        max: Math.ceil(Math.max.apply(null, kai2)),
                        axis: 'y'
                    }
            }
        }
    });
};

/*******************************************************
* 行列の積と成分表記
********************************************************/
function matrix_notation() {
    // 入力パラメータを取得して数値に変換
    var n = Number($("#para_n").val());
    
    // n < 1 または n > 5 の場合は警告メッセージを表示して処理終了
    if ( n < 1 | n > 5 ) {
      alert("nは1〜5の整数を設定してください");
      exit;
    }
    
    // ---------- 展開式の文字列を生成 ----------
    // A
    var str_A = "\\begin{pmatrix} ";
    for ( var i = 1; i <= n; i++ ) {
      for ( var j = 1; j <= n; j++ ) {
        str_A += "a_{" + i + "" + j + "} & "
      }
      // slice(0, -2)で展開式末尾の"& "を削除
      str_A = str_A.slice(0, -2);
      // 改行文字追加
      str_A += "\\\\ ";
    }
    str_A += "\\end{pmatrix} ";

    // B
    var str_B = "\\begin{pmatrix} \n";
    for ( var i = 1; i <= n; i++ ) {
      for ( var j = 1; j <= n; j++ ) {
        str_B += "b_{" + i + "" + j + "} & "
      }
      str_B = str_B.slice(0, -2);
      str_B += "\\\\ \n";
    }
    str_B += "\\end{pmatrix} \n";

    // C
    var str_C = "\\begin{pmatrix} \n";
    for ( var i = 1; i <= n; i++ ) {
      for ( var j = 1; j <= n; j++ ) {
        str_C += "c_{" + i + "" + j + "} & "
      }
      str_C = str_C.slice(0, -2);
      str_C += "\\\\ \n";
    }
    str_C += "\\end{pmatrix} \n";

    // AB（展開）
    var str_AB1 = "\\begin{pmatrix} ";
    for ( var i = 1; i <= n; i++ ) {
      for ( var j = 1; j <= n; j++ ) {
        for ( var k = 1; k <= n; k++ ) {
          str_AB1 += "a_{" + i + "" + k + "} b_{" + k + "" + j + "} + "
        }
        str_AB1 = str_AB1.slice(0, -2);
        str_AB1 += "& ";
      }
      str_AB1 = str_AB1.slice(0, -2);
      str_AB1 += "\\\\";
    }
    str_AB1 += "\\end{pmatrix}";

    // AB（シグマ表記）
    var str_AB2 = "\\begin\{pmatrix\} \n";
    for ( var i = 1; i <= n; i++ ) {
      for ( var j = 1; j <= n; j++ ) {
        str_AB2 += "\\sum_{k=1}^" + n + " a_{" + i + "k} b_{k" + j + "} & "
      }
      str_AB2 = str_AB2.slice(0, -2);
      str_AB2 += "\\\\ \n";
    }
    str_AB2 += "\\end\{pmatrix\} \n";

    // ABC（展開）
    var str_ABC1 = "\\begin\{pmatrix\} \n";
    for ( var i = 1; i <= n; i++ ) {
      for ( var j = 1; j <= n; j++ ) {
        for ( var l = 1; l <= n; l++ ) {
          str_ABC1 += "(\\sum_{k=1}^" + n + " a_{" + i + "k} b_{k" + l + "} ) c_{" + l + "" + j + "} + "
        }
        str_ABC1 = str_ABC1.slice(0, -2);
        str_ABC1 += "& ";
      }
      str_ABC1 = str_ABC1.slice(0, -2);
      str_ABC1 += "\\\\ \n";
    }
    str_ABC1 += "\\end\{pmatrix\} \n";

    // ABC（シグマ表記）
    var str_ABC2 = "\\begin\{pmatrix\} \n";
    for ( var i = 1; i <= n; i++ ) {
      for ( var j = 1; j <= n; j++ ) {
        str_ABC2 += "\\sum_{l=1}^" + n + " (\\sum_{k=1}^" + n + " a_{" + i + "k} b_{kl}) c_{l" + j + "} & "
      }
      str_ABC2 = str_ABC2.slice(0, -2);
      str_ABC2 += "\\\\ \n";
    }
    str_ABC2 += "\\end\{pmatrix\} \n";

    // ABC（シグマ表記2）
    var str_ABC3 = "\\begin\{pmatrix\} \n";
    for ( var i = 1; i <= n; i++ ) {
      for ( var j = 1; j <= n; j++ ) {
        str_ABC3 += "\\sum_{k,l=1}^" + n + " a_{" + i + "k} b_{kl} c_{l" + j + "} & "
      }
      str_ABC3 = str_ABC3.slice(0, -2);
      str_ABC3 += "\\\\ \n";
    }
    str_ABC3 += "\\end\{pmatrix\} \n";
    
    var f = "\\[ \\begin{aligned} ";
    f += "S &= " + str_A + str_B + str_C + " \\\\ ";
    f += " &= " + str_AB1 + str_C + "\\\\";
    f += " &= " + str_AB2 + str_C + "\\\\";
    f += " &= " + str_ABC1 + "\\\\";
    f += " &= " + str_ABC2 + "\\\\";    
    f += " &= " + str_ABC3 + "\\\\";
    f += " \\end{aligned} \\]";

    $("#result").html(f);
    renderMathInElement(document.getElementById("result"));
}

/*******************************************************
* 正弦波の重ね合わせ
********************************************************/
function superposition_sine_waves() {
    // パラメータを取得
    var para_a = Number($("#para_a").val());
    var para_b = Number($("#para_b").val());
    var para_c1 = Number($("#para_c1").val());
    var para_c2 = Number($("#para_c2").val());
    var para_m = Number($("#para_m").val());
    var para_n = Number($("#para_n").val());

    // パラメータチェック
    if ((para_a < -2) || (para_a > 2)){
        alert('aには-2〜2の値を入力してください。');
        return;
    } else if ((para_b < -2) || (para_b > 2)){
        alert('bには-2〜2の値を入力してください。');
        return;
    } else if ((para_c1 < -2) || (para_c1 > 2)){
        alert('c_1には-2〜2の値を入力してください。');
        return;
    } else if ((para_c2 < -2) || (para_c2 > 2)){
        alert('c_2には-2〜2の値を入力してください。');
        return;
    } else if ((para_m < -100) || (para_m > 100)){
        alert('mには-100〜100の値を入力してください。');
        return;
    } else if ((para_n < -100) || (para_n > 100)){
        alert('nには-100〜100の値を入力してください。');
        return;
    }

    // 変数定義
    var a = para_a * Math.PI;
    var b = para_b * Math.PI;
    var c1 = para_c1;
    var c2 = para_c2;
    var m = para_m;
    var n = para_n;
    var char_c1 = c1;
    var char_c2 = c2;
    var char_m = m;
    var char_n = n;
    var ans_f = 0;
    var ans_g = 0;
    var ans_fg = 0;
    var char_f = '';
    var char_g = '';
    var char_fg = '';
    var buff_equation;

    // 表示用の文字を加工
    if(para_m==1){char_m=''};
    if(para_m==-1){char_m='-'};
    if(para_n==1){char_n=''};
    if(para_n==-1){char_n='-'};
    if(para_c1==1){char_c1=''};
    if(para_c1==-1){char_c1='-'};
    if(para_c2==1){char_c2=''};
    if(para_c2==-1){char_c2='-'};

    // f(x)の式を生成
    if(c1==0){
        char_f = 0;
    }else if(para_a==0){
        char_f = char_c1+'\\sin('+char_m+'x)';
    }else if(para_a==1){
        char_f = char_c1+'\\sin('+char_m+'x-\\pi)';
    }else if(para_a==-1){
        char_f = char_c1+'\\sin('+char_m+'x+\\pi)';
    }else if(para_a>0){
        char_f = char_c1+'\\sin('+char_m+'x-'+Math.abs(para_a)+'\\pi)';
    }else{
        char_f = char_c1+'\\sin('+char_m+'x+'+Math.abs(para_a)+'\\pi)';
    }

    // g(x)の式を生成
    if(c2==0){
        char_g = 0;
    }else if(para_b==0){
        char_g = char_c2+'\\sin('+char_n+'x)';
    }else if(para_b==1){
        char_g = char_c2+'\\sin('+char_n+'x-\\pi)';
    }else if(para_b==-1){
        char_g = char_c2+'\\sin('+char_n+'x+\\pi)';
    }else if(para_b>0){
        char_g = char_c2+'\\sin('+char_n+'x-'+Math.abs(para_b)+'\\pi)';
    }else{
        char_g = char_c2+'\\sin('+char_n+'x+'+Math.abs(para_b)+'\\pi)';
    }

    // f(x)+g(x)の式を生成
    if(para_c1==0){
        char_fg = char_g;
    }else if(para_c2==0){
        char_fg = char_f;
    }else if(para_c2>0){
        char_fg = char_f+'+'+char_g;
    }else{
        char_fg = char_f+char_g;
    }

    // 数式を生成して出力(f(x))
    buff_equation = '$$ f(x)=' + char_f + ' $$';
    $("#equation1").html(buff_equation);
    renderMathInElement(document.getElementById("equation1"));

    // 数式を生成して出力(g(x))
    buff_equation = '$$ g(x)=' + char_g + ' $$';
    $("#equation2").html(buff_equation);
    renderMathInElement(document.getElementById("equation2"));

    // 数式を生成して出力(f(x)+g(x))
    buff_equation = '$$ f(x)+g(x)=' + char_fg + ' $$';
    $("#equation3").html(buff_equation);
    renderMathInElement(document.getElementById("equation3"));


    // グラフ作成用の変数定義
    var fx = new Array();
    var gx = new Array();
    var fg = new Array();
    var dx = 0.01;
    var x = 0;
    var y = 0;
    var i = 0;

    // グラフ出力用のデータ生成
    for(x=-2*Math.PI;x<=2*Math.PI;x+=dx){
    // f(x)
    y = c1*Math.sin(m*x-a);
    fx.push({x,y});

    // g(x)
    y = c2*Math.sin(n*x-b);
    gx.push({x,y});

    // f(x)+g(x)
    y = fx[i].y + gx[i].y;
    fg.push({x,y});

    i++;
    }

    // canvasのサイズを設定
    var w = $('.canvas_container').width();
    var h = $('.canvas_container').height();
    $('#canvas1').attr('width', w);
    $('#canvas1').attr('height', h);
    $('#canvas2').attr('width', w);
    $('#canvas2').attr('height', h);
    $('#canvas3').attr('width', w);
    $('#canvas3').attr('height', h);

    // 計算してグラフを書く関数を呼ぶ
    var ctx1 = document.getElementById('canvas1').getContext('2d');
    myChart1 = new Chart(ctx1, {
        type: 'line',
        data: {
            datasets: [
                {
                    label: 'f(x)',
                    pointRadius: 0, // 点の半径
                    borderColor: "blue",
                    backgroundColor: "rgba(0,0,128,0.5)",
                    data: fx,
                    fill: true
                }
            ]
        },
        options: {
            scales: {
                x: 
                {
                    type: 'linear',
                    min: -2*Math.PI,
                    max: 2*Math.PI,
                    ticks: {
                        stepSize: Math.PI / 2,
                        autoSkip: false,
                        callback: function(value) {
                            const n = Math.round(value / (Math.PI / 2));

                            if (n === 0) return '0';
                            if (n === 1) return 'π/2';
                            if (n === -1) return '-π/2';

                            if (n % 2 === 0) {
                                return (n < 0 ? '-' : '') +
                                    (Math.abs(n) / 2 === 1 ? '' : Math.abs(n) / 2) +
                                    'π';
                            }

                            return (n < 0 ? '-' : '') +
                                Math.abs(n) + 'π/2';
                        }
                    }
                }
                ,
                y:
                {
                    min: -4,
                    max: 4
                }
            }
        }
    });

    var ctx2 = document.getElementById('canvas2').getContext('2d');
    myChart2 = new Chart(ctx2, {
        type: 'line',
        data: {
            datasets: [
                {
                    label: 'g(x)',
                    pointRadius: 0, // 点の半径
                    borderColor: "green",
                    backgroundColor: "rgba(0,128,0,0.5)",
                    data: gx,
                    fill: true
                }
            ]
        },
        options: {
            scales: {
                x: 
                {
                    type: 'linear',
                    min: -2*Math.PI,
                    max: 2*Math.PI,
                    ticks: {
                        stepSize: Math.PI / 2,
                        autoSkip: false,
                        callback: function(value) {
                            const n = Math.round(value / (Math.PI / 2));

                            if (n === 0) return '0';
                            if (n === 1) return 'π/2';
                            if (n === -1) return '-π/2';

                            if (n % 2 === 0) {
                                return (n < 0 ? '-' : '') +
                                    (Math.abs(n) / 2 === 1 ? '' : Math.abs(n) / 2) +
                                    'π';
                            }

                            return (n < 0 ? '-' : '') +
                                Math.abs(n) + 'π/2';
                        }
                    }
                }
                ,
                y:
                {
                    min: -4,
                    max: 4
                }
            }
        }
    });

    var ctx3 = document.getElementById('canvas3').getContext('2d');
    myChart3 = new Chart(ctx3, {
        type: 'line',
        data: {
            datasets: [
                {
                    label: 'f(x)+g(x)',
                    pointRadius: 0, // 点の半径
                    borderColor: "skyblue",
                    backgroundColor: "rgba(0,128,128,0.5)",
                    data: fg,
                    fill: true
                }
            ]
        },
        options: {
            scales: {
                x: 
                {
                    type: 'linear',
                    min: -2*Math.PI,
                    max: 2*Math.PI,
                    ticks: {
                        stepSize: Math.PI / 2,
                        autoSkip: false,
                        callback: function(value) {
                            const n = Math.round(value / (Math.PI / 2));

                            if (n === 0) return '0';
                            if (n === 1) return 'π/2';
                            if (n === -1) return '-π/2';

                            if (n % 2 === 0) {
                                return (n < 0 ? '-' : '') +
                                    (Math.abs(n) / 2 === 1 ? '' : Math.abs(n) / 2) +
                                    'π';
                            }

                            return (n < 0 ? '-' : '') +
                                Math.abs(n) + 'π/2';
                        }
                    }
                }
                ,
                y:
                {
                    min: -4,
                    max: 4
                }
            }
        }
    });
}

/*******************************************************
* ３つの音波を重ねて和音をつくる
********************************************************/
// var audioCtxes = new Array();
// window.AudioContext = window.AudioContext || window.webkitAudioContext; //クロスブラウザ対応

// 音を鳴らす処理
// function playSound(hz){

//     var audioCtx = new AudioContext();

//     //音の出力先
//     var audioDestination = audioCtx.destination;

//     //正弦波の音を作成
//     var osciillator = audioCtx.createOscillator();

//     //ヘルツ（周波数）指定
//     osciillator.frequency.value = hz;

//     // 音量
//     //var gainNode = audioCtx.createGain();
//     //gainNode.gain.value = 0.1; // 10 %

//     //出力先のスピーカーに接続
//     osciillator.connect(audioDestination);
//     //gainNode.connect(audioDestination);

//     //音を出す
//     osciillator.start();

//     audioCtxes.push(audioCtx);
// }
const AudioContextClass =
    window.AudioContext || window.webkitAudioContext;
const audioCtx = new AudioContextClass();
// 音を鳴らす処理
async function playSound(hz) {
    if (audioCtx.state === 'suspended') {
        await audioCtx.resume();
    }

    const oscillator = audioCtx.createOscillator();
    const gainNode = audioCtx.createGain();

    const now = audioCtx.currentTime;
    const duration = 1.5;

    oscillator.type = 'sine';
    oscillator.frequency.setValueAtTime(hz, now);

    // 音量を徐々に上げ下げして、クリック音も抑える
    gainNode.gain.setValueAtTime(0, now);
    gainNode.gain.linearRampToValueAtTime(0.12, now + 0.02);
    gainNode.gain.setValueAtTime(0.12, now + duration - 0.03);
    gainNode.gain.linearRampToValueAtTime(0, now + duration);

    oscillator.connect(gainNode);
    gainNode.connect(audioCtx.destination);

    oscillator.start(now);
    oscillator.stop(now + duration);

    oscillator.onended = () => {
        oscillator.disconnect();
        gainNode.disconnect();
    };
}

// Audioを解放
// function releaseAudio(){
//     // 再生中の場合は停止
//     if(audioCtxes.length==3){
//       // audioCtxを閉じる
//       audioCtxes[0].close();
//       audioCtxes[1].close();
//       audioCtxes[2].close();

//       // 配列を空にする
//       audioCtxes.length = 0;
//     }
// }

// パラメータ取得＆再生
function loadAndSound(){
    // 入力パラメータを取得して数値に変換
    var hz1 = Number($("#para_1").val());
    var hz2 = Number($("#para_2").val());
    var hz3 = Number($("#para_3").val());

    // 再生
    playSound(hz1);
    playSound(hz2);
    playSound(hz3);
}

function dispWaveFunc() {
    // 変数定義
    var hz1 = Number($("#para_1").val());
    var hz2 = Number($("#para_2").val());
    var hz3 = Number($("#para_3").val());

    var char_f1 = '';
    var char_f2 = '';
    var char_f3 = '';
    var char_F = '';

    // f1(t)の式を生成
    char_f1 = '\\cos(2\\pi \\times ' + hz1 + ' \\times t)';

    // f2(t)の式を生成
    char_f2 = '\\cos(2\\pi \\times ' + hz2 + ' \\times t)';

    // f3(t)の式を生成
    char_f3 = '\\cos(2\\pi \\times ' + hz3 + ' \\times t)';

    // 合成波の式を生成
    char_F = char_f1 + '+' + char_f2 + '+' + char_f3;

    // 数式を生成して出力(合成波)
    $("#equation1").html('$$ f_{1}(t) + f_{2}(t) + f_{3}(t) = ' + char_f1 + ' + ' + char_f2 + ' + ' + char_f3 + ' $$');
    renderMathInElement(document.getElementById("equation1"));

    // 数式を生成して出力(f1(t))
    $("#equation2").html('$$ f_{1}(t) = ' + char_f1 + ' $$');
    renderMathInElement(document.getElementById("equation2"));

    // 数式を生成して出力(f2(t))
    $("#equation3").html('$$ f_{2}(t) = ' + char_f2 + ' $$');
    renderMathInElement(document.getElementById("equation3"));

    // 数式を生成して出力(f3(t))
    $("#equation4").html('$$ f_{3}(t) = ' + char_f3 + ' $$');
    renderMathInElement(document.getElementById("equation4"));

    // グラフ作成用の変数定義
    var f1 = new Array();
    var f2 = new Array();
    var f3 = new Array();
    var F = new Array();
    var trange = 50/Math.max(hz1,hz2,hz3); // 50回の振動まで表示
    var dt = trange/1000;
    var t = 0;
    var x = 0;
    var y = 0;
    var i = 0;

    // グラフ出力用のデータ生成
    for(t=0;t<=trange;t+=dt){
        // f1(t)
        x = t;
        y = Math.cos(2*Math.PI*hz1*t);
        f1.push({x,y});

        // f2(t)
        x = t;
        y = Math.cos(2*Math.PI*hz2*t);
        f2.push({x,y});

        // f3(t)
        x = t;
        y = Math.cos(2*Math.PI*hz3*t);
        f3.push({x,y});

        // 合成波
        x = t;
        y = f1[i].y + f2[i].y + f3[i].y;
        F.push({x,y});

        i++;
    }

    // canvasのサイズを設定
    var w = $('.canvas_container').width();
    var h = $('.canvas_container').height();
    $('#canvas1').attr('width', w);
    $('#canvas1').attr('height', h);
    $('#canvas2').attr('width', w);
    $('#canvas2').attr('height', h);
    $('#canvas3').attr('width', w);
    $('#canvas3').attr('height', h);
    $('#canvas4').attr('width', w);
    $('#canvas4').attr('height', h);

    // 計算してグラフを書く関数を呼ぶ
    var ctx1 = document.getElementById('canvas1').getContext('2d');
    myChart1 = new Chart(ctx1, {
        type: 'line',
        data: {
            datasets: [
                {
                    label: 'f1(t)+f2(t)+f3(t)',
                    borderWidth: 2,
                    pointRadius: 0, // 点の半径
                    borderColor: "blue",
                    backgroundColor: "rgba(0,0,128,0.5)",
                    data: F
                }
            ]
        },
        options: {
            scales: {
                x : {
                        type: 'linear',
                        min: 0,
                        max: trange
                    },
                y : {
                        min: -3,
                        max: 3
                    }
            }
        }
    });

    var ctx2 = document.getElementById('canvas2').getContext('2d');
    myChart2 = new Chart(ctx2, {
        type: 'line',
        data: {
            datasets: [
                {
                    label: 'f1(t)',
                    borderWidth: 2,
                    pointRadius: 0, // 点の半径
                    tension: 0,
                    borderColor: "green",
                    backgroundColor: "rgba(0,128,0,0.5)",
                    data: f1
                }
            ]
        },
        options: {
            scales: {
                x : {
                        type: 'linear',
                        min: 0,
                        max: trange
                    },
                y : {
                        min: -3,
                        max: 3
                    }
            }
        }
    });

    var ctx3 = document.getElementById('canvas3').getContext('2d');
    myChart3 = new Chart(ctx3, {
        type: 'line',
        data: {
            datasets: [
                {
                    label: 'f2(t)',
                    borderWidth: 2,
                    pointRadius: 0, // 点の半径
                    borderColor: "skyblue",
                    backgroundColor: "rgba(0,128,128,0.5)",
                    data: f2
                }
            ]
        },
        options: {
            scales: {
                x : {
                        type: 'linear',
                        min: 0,
                        max: trange
                    },
                y : {
                        min: -3,
                        max: 3
                    }
            }
        }
    });

    var ctx4 = document.getElementById('canvas4').getContext('2d');
    myChart4 = new Chart(ctx4, {
        type: 'line',
        data: {
            datasets: [
                {
                    label: 'f3(t)',
                    borderWidth: 2,
                    pointRadius: 0, // 点の半径
                    borderColor: "pink",
                    backgroundColor: "rgba(128,0,0,0.5)",
                    data: f3
                }
            ]
        },
        options: {
            scales: {
                x : {
                        type: 'linear',
                        min: 0,
                        max: trange
                    },
                y : {
                        min: -3,
                        max: 3
                    }
            }
        }
    });
}



/*******************************************************
* 三角関数を任意の区間で積分する
********************************************************/
// 初期処理
function sin_cos_integral_initial() {
    // グラフ作成用の変数定義
    var fsin = new Array();
    var fcos = new Array();
    var a0 = -Math.PI;
    var b0 = Math.PI;
    var dx = 0.01;
    var x = a0;
    var y = 0;

    // グラフ出力用のデータ生成
    for(x = a0; x <= b0; x += dx){
        y = Math.sin(x);
        fsin.push({x,y});

        y = Math.cos(x);
        fcos.push({x,y});
    }

    // canvasのサイズを設定
    var w = $('.canvas_container').width();
    var h = $('.canvas_container').height();
    $('#cv1').attr('width', w);
    $('#cv1').attr('height', h);
    $('#cv2').attr('width', w);
    $('#cv2').attr('height', h);

    // 計算してグラフを書く関数を呼ぶ
    var ctx1 = document.getElementById('cv1').getContext('2d');
    myChart1 = new Chart(ctx1, {
        type: 'line',
        data: {
            datasets: [
                {
                    label: 'sin(x)',
                    pointRadius: 0, // 点の半径
                    borderColor: "blue",
                    backgroundColor: "rgba(0,0,128,0.5)",
                    data: fsin,
                    fill: true
                }
            ]
        },
        options: {
            scales: {
                x: {
                    type: 'linear',
                    min: -2*Math.PI,
                    max: 2*Math.PI,
                    ticks: {
                        stepSize: Math.PI / 2,
                        autoSkip: false,
                        callback: function(value) {
                            const n = Math.round(value / (Math.PI / 2));

                            if (n === 0) return '0';
                            if (n === 1) return 'π/2';
                            if (n === -1) return '-π/2';

                            if (n % 2 === 0) {
                                return (n < 0 ? '-' : '') +
                                    (Math.abs(n) / 2 === 1 ? '' : Math.abs(n) / 2) +
                                    'π';
                            }

                            return (n < 0 ? '-' : '') +
                                Math.abs(n) + 'π/2';
                        }
                    }
                }
                ,
                y: {
                    min: -1,
                    max: 1
                }
            }
        }
    });

    var ctx2 = document.getElementById('cv2').getContext('2d');
    myChart2 = new Chart(ctx2, {
        type: 'line',
        data: {
            datasets: [
                {
                    label: 'cos(x)',
                    pointRadius: 0, // 点の半径
                    borderColor: "green",
                    backgroundColor: "rgba(0,128,0,0.5)",
                    data: fcos,
                    fill: true
                }
            ]
        },
        options: {
            scales: {
                x: {
                    type: 'linear',
                    min: -2*Math.PI,
                    max: 2*Math.PI,
                    ticks: {
                        stepSize: Math.PI / 2,
                        autoSkip: false,
                        callback: function(value) {
                            const n = Math.round(value / (Math.PI / 2));

                            if (n === 0) return '0';
                            if (n === 1) return 'π/2';
                            if (n === -1) return '-π/2';

                            if (n % 2 === 0) {
                                return (n < 0 ? '-' : '') +
                                    (Math.abs(n) / 2 === 1 ? '' : Math.abs(n) / 2) +
                                    'π';
                            }

                            return (n < 0 ? '-' : '') +
                                Math.abs(n) + 'π/2';
                        }
                    }
                },
                y: {
                    min: -1,
                    max: 1
                }
            }
        }
    });
}
// ボタン押下時
function sin_cos_integral() {
    sin_cos_integral_initial();

    // パラメータを取得
    var para_a = Number($("#para_a").val());
    var para_b = Number($("#para_b").val());
    var para_m = Number($("#para_m").val());

    // パラメータチェック
    if ((para_a < -2) || (para_a > 2)){
        alert('aには-2〜2の値を入力してください。');
        return;
    } else if ((para_b < -2) || (para_b > 2)){
        alert('bには-2〜2の値を入力してください。');
        return;
    } else if (para_a > para_b){
        alert('a < b となる値を入力してください。');
        return;
    } else if ((para_m < -100) || (para_m > 100)){
        alert('mには-100〜100の値を入力してください。');
        return;
    }

    // 変数定義
    var a = para_a * Math.PI;
    var b = para_b * Math.PI;
    var m = para_m;
    var char_a = para_a + '\\pi';
    var char_b = para_b + '\\pi';
    var char_m = m;
    var ans_sin = 0;
    var ans_cos = 0;
    var buff_equation = '';

    // 表示用の文字を加工
    if(para_a==0){char_a=0};
    if(para_a==1){char_a='\\pi'};
    if(para_a==-1){char_a='-\\pi'};
    if(para_b==0){char_b=0};
    if(para_b==1){char_b='\\pi'};
    if(para_b==-1){char_b='-\\pi'};
    if(para_m==1){char_m=''};
    if(para_m==-1){char_m='-'};

    // 解析解
    if(m==0){
    ans_sin = 0;
    ans_cos = b - a;
    }else{
    ans_sin = (-1/m)*(Math.cos(m*b) - Math.cos(m*a));
    ans_cos = (1/m)*(Math.sin(m*b) - Math.sin(m*a));
    }
    ans_sin = Math.round(ans_sin*1000)/1000;
    ans_cos = Math.round(ans_cos*1000)/1000;

    // 数式を生成して出力(sin)
    buff_equation = '$$ \\int_{'+char_a+'}^{'+char_b+'} \\sin('+char_m+'x)dx = ' + ans_sin + ' $$';
    $("#equation1").html(buff_equation);
    renderMathInElement(document.getElementById("equation1"));

    // 数式を生成して出力(cos)
    buff_equation = '$$ \\int_{'+char_a+'}^{'+char_b+'} \\cos('+char_m+'x)dx = ' + ans_cos + ' $$';
    $("#equation2").html(buff_equation);
    renderMathInElement(document.getElementById("equation2"));

    // グラフ作成用の変数定義
    var fsin = new Array();
    var fcos = new Array();
    var dx = 0.01;
    var x = 0;
    var y = 0;

    // グラフ出力用のデータ生成
    for(x=a;x<=b;x+=dx){
    y = Math.sin(m*x);
    fsin.push({x,y});

    y = Math.cos(m*x);
    fcos.push({x,y});
    }

    // canvasのサイズを設定
    var w = $('.canvas_container').width();
    var h = $('.canvas_container').height();
    $('#canvas1').attr('width', w);
    $('#canvas1').attr('height', h);
    $('#canvas2').attr('width', w);
    $('#canvas2').attr('height', h);

    // 計算してグラフを書く関数を呼ぶ
    var ctx3 = document.getElementById('canvas1').getContext('2d');
    myChart3 = new Chart(ctx3, {
        type: 'line',
        data: {
            datasets: [
                {
                    label: 'sin(mx)',
                    pointRadius: 0, // 点の半径
                    borderColor: "blue",
                    backgroundColor: "rgba(0,0,128,0.5)",
                    data: fsin,
                    fill: true
                }
            ]
        },
        options: {
            scales: {
                x: 
                {
                    type: 'linear',
                    min: -2*Math.PI,
                    max: 2*Math.PI,
                    ticks: {
                        stepSize: Math.PI / 2,
                        autoSkip: false,
                        callback: function(value) {
                            const n = Math.round(value / (Math.PI / 2));

                            if (n === 0) return '0';
                            if (n === 1) return 'π/2';
                            if (n === -1) return '-π/2';

                            if (n % 2 === 0) {
                                return (n < 0 ? '-' : '') +
                                    (Math.abs(n) / 2 === 1 ? '' : Math.abs(n) / 2) +
                                    'π';
                            }

                            return (n < 0 ? '-' : '') +
                                Math.abs(n) + 'π/2';
                        }
                    }
                }
                ,
                y:
                {
                    min: -1,
                    max: 1
                }
            }
        }
    });

    var ctx4 = document.getElementById('canvas2').getContext('2d');
    myChart4 = new Chart(ctx4, {
        type: 'line',
        data: {
            datasets: [
                {
                    label: 'cos(mx)',
                    pointRadius: 0, // 点の半径
                    borderColor: "green",
                    backgroundColor: "rgba(0,128,0,0.5)",
                    data: fcos,
                    fill: true
                }
            ]
        },
        options: {
            scales: {
                x: 
                {
                    type: 'linear',
                    min: -2*Math.PI,
                    max: 2*Math.PI,
                    ticks: {
                        stepSize: Math.PI / 2,
                        autoSkip: false,
                        callback: function(value) {
                            const n = Math.round(value / (Math.PI / 2));

                            if (n === 0) return '0';
                            if (n === 1) return 'π/2';
                            if (n === -1) return '-π/2';

                            if (n % 2 === 0) {
                                return (n < 0 ? '-' : '') +
                                    (Math.abs(n) / 2 === 1 ? '' : Math.abs(n) / 2) +
                                    'π';
                            }

                            return (n < 0 ? '-' : '') +
                                Math.abs(n) + 'π/2';
                        }
                    }
                }
                ,
                y: 
                {
                    min: -1,
                    max: 1
                }
            }
        }
    });

}

/*******************************************************
* 三角関数の内積と直交性
********************************************************/
function sin_cos_orthogonality() {
    // パラメータを取得
    var para_a = Number($("#para_a").val());
    var para_b = Number($("#para_b").val());
    var para_c1 = Number($("#para_c1").val());
    var para_c2 = Number($("#para_c2").val());
    var para_m = Number($("#para_m").val());
    var para_n = Number($("#para_n").val());
    var radio_f = $("input[name='radio_f']:checked").val();
    var radio_g = $("input[name='radio_g']:checked").val();

    // パラメータチェック
    if ((para_a < -2) || (para_a > 2)){
        alert('aには-2〜2の値を入力してください。');
        return;
    } else if ((para_b < -2) || (para_b > 2)){
        alert('bには-2〜2の値を入力してください。');
        return;
    } else if ((para_c1 < -2) || (para_c1 > 2)){
        alert('c_1には-2〜2の値を入力してください。');
        return;
    } else if ((para_c2 < -2) || (para_c2 > 2)){
        alert('c_2には-2〜2の値を入力してください。');
        return;
    } else if (para_a > para_b){
        alert('a < b となる値を入力してください。');
        return;
    } else if ((para_m < -100) || (para_m > 100)){
        alert('mには-100〜100の値を入力してください。');
        return;
    } else if ((para_n < -100) || (para_n > 100)){
        alert('nには-100〜100の値を入力してください。');
        return;
    }

    // 変数定義
    var a = para_a * Math.PI;
    var b = para_b * Math.PI;
    var c1 = para_c1;
    var c2 = para_c2;
    var m = para_m;
    var n = para_n;
    var char_a = para_a + '\\pi';
    var char_b = para_b + '\\pi';
    var char_c1 = c1;
    var char_c2 = c2;
    var char_c1c2 = c1*c2;
    var char_m = m;
    var char_n = n;
    var ans_f = 0;
    var ans_g = 0;
    var ans_fg = 0;
    var char_f = '';
    var char_g = '';
    var buff_equation;

    // 表示用の文字を加工
    if(para_a==0){char_a=0};
    if(para_a==1){char_a='\\pi'};
    if(para_a==-1){char_a='-\\pi'};
    if(para_b==0){char_b=0};
    if(para_b==1){char_b='\\pi'};
    if(para_b==-1){char_b='-\\pi'};
    if(para_m==1){char_m=''};
    if(para_m==-1){char_m='-'};
    if(para_n==1){char_n=''};
    if(para_n==-1){char_n='-'};
    if(para_c1==1){char_c1=''};
    if(para_c1==-1){char_c1='-'};
    if(para_c2==1){char_c2=''};
    if(para_c2==-1){char_c2='-'};
    if(c1*c2==1){char_c1c2=''};
    if(c1*c2==-1){char_c1c2='-'};

    // 解析解
    // f(x)=c1 sin(mx)
    if(radio_f==0){
        if(m==0){
            ans_f = 0;
        }else{
            ans_f = c1*((-1/m)*(Math.cos(m*b) - Math.cos(m*a)));
        }
    // f(x)=c1 cos(mx)
    }else{
        if(m==0){
            ans_f = c1*(b - a);
        }else{
            ans_f = c1*((1/m)*(Math.sin(m*b) - Math.sin(m*a)));
        }
    }
    // g(x)=c2 sin(nx)
    if(radio_g==2){
        if(n==0){
            ans_g = 0;
        }else{
            ans_g = c2*((-1/n)*(Math.cos(n*b) - Math.cos(n*a)));
        }
    // g(x)=c2 cos(nx)
    }else{
        if(n==0){
            ans_g = c2*(b - a);
        }else{
            ans_g = c2*((1/n)*(Math.sin(n*b) - Math.sin(n*a)));
        }
    }
    // f(x)g(x) = c1 sin(mx) * c2 sin(nx)
    if(radio_f==0 && radio_g==2){
        if(m==n){
            ans_fg = (c1*c2/2)*((b-a) - (1/(2*m))*(Math.sin(2*m*b)-Math.sin(2*m*a)));
        }else{
            ans_fg = (c1*c2/2)*(-(1/(m+n))*(Math.sin((m+n)*b)-Math.sin((m+n)*a)) + (1/(m-n))*(Math.sin((m-n)*b)-Math.sin((m-n)*a)));
        }
    // f(x)g(x) = c1 sin(mx) * c2 cos(nx)
    }else if(radio_f==0 && radio_g==3){
        if(m==n){
            -(c1*c2/(4*m))*(Math.cos(2*m*b)-Math.cos(2*m*a));
        }else{
            ans_fg = (c1*c2/2)*(-(1/(m+n))*(Math.cos((m+n)*b)-Math.cos((m+n)*a)) - (1/(m-n))*(Math.cos((m-n)*b)-Math.cos((m-n)*a)));
        }
    // f(x)g(x) = c1 cos(mx) * c2 sin(nx)
    }else if(radio_f==1 && radio_g==2){
        if(m==n){
            -(c1*c2/(4*m))*(Math.cos(2*m*b)-Math.cos(2*m*a));
        }else{
            ans_fg = (c1*c2/2)*(-(1/(m+n))*(Math.cos((m+n)*b)-Math.cos((m+n)*a)) + (1/(m-n))*(Math.cos((m-n)*b)-Math.cos((m-n)*a)));
        }
    // f(x)g(x) = c1 cos(mx) * c2 cos(nx)
    }else if(radio_f==1 && radio_g==3){
        if(m==n){
            ans_fg = (c1*c2/2)*((b-a) + (1/(2*m))*(Math.sin(2*m*b)-Math.sin(2*m*a)));
        }else{
            ans_fg = (c1*c2/2)*((1/(m+n))*(Math.sin((m+n)*b)-Math.sin((m+n)*a)) + (1/(m-n))*(Math.sin((m-n)*b)-Math.sin((m-n)*a)));
        }
    }

    ans_f = Math.round(ans_f*1000)/1000;
    ans_g = Math.round(ans_g*1000)/1000;
    ans_fg = Math.round(ans_fg*1000)/1000;

    char_f = (radio_f==0) ? 'sin' : 'cos';
    char_g = (radio_g==2) ? 'sin' : 'cos';

    // 数式を生成して出力(f(x))
    buff_equation = '$$ \\int_{'+char_a+'}^{'+char_b+'}'+char_c1+'\\'+char_f+'('+char_m+'x)dx = ' + ans_f + ' $$';
    $("#equation1").html(buff_equation);
    renderMathInElement(document.getElementById("equation1"));

    // 数式を生成して出力(g(x))
    buff_equation = '$$ \\int_{'+char_a+'}^{'+char_b+'}'+char_c2+'\\'+char_g+'('+char_n+'x)dx = ' + ans_g + ' $$';
    $("#equation2").html(buff_equation);
    renderMathInElement(document.getElementById("equation2"));

    // 数式を生成して出力(f(x)g(x))
    buff_equation = '$$ \\int_{'+char_a+'}^{'+char_b+'}'+char_c1c2+'\\'+char_f+'('+char_m+'x)\\'+char_g+'('+char_n+'x)dx = ' + ans_fg + ' $$';
    $("#equation3").html(buff_equation);
    renderMathInElement(document.getElementById("equation3"));

    // グラフ作成用の変数定義
    var fx = new Array();
    var gx = new Array();
    var fg = new Array();
    var dx = 0.01;
    var x = 0;
    var y = 0;
    var i = 0;

    // グラフ出力用のデータ生成
    for(x=a;x<=b;x+=dx){
        // f(x)
        if(radio_f==0){
            y = c1*Math.sin(m*x);
        }else{
            y = c1*Math.cos(m*x);
        }
        fx.push({x,y});

        // g(x)
        if(radio_g==2){
            y = c2*Math.sin(n*x);
        }else{
            y = c2*Math.cos(n*x);
        }
        gx.push({x,y});

        // f(x)g(x)
        y = fx[i].y * gx[i].y;
        fg.push({x,y});

        i++;
    }

    // canvasのサイズを設定
    var w = $('.canvas_container').width();
    var h = $('.canvas_container').height();
    $('#canvas1').attr('width', w);
    $('#canvas1').attr('height', h);
    $('#canvas2').attr('width', w);
    $('#canvas2').attr('height', h);
    $('#canvas3').attr('width', w);
    $('#canvas3').attr('height', h);

    // 計算してグラフを書く関数を呼ぶ
    var ctx1 = document.getElementById('canvas1').getContext('2d');
    myChart1 = new Chart(ctx1, {
        type: 'line',
        data: {
            datasets: [
                {
                    label: 'sin(mx)',
                    pointRadius: 0, // 点の半径
                    borderColor: "blue",
                    backgroundColor: "rgba(0,0,128,0.5)",
                    data: fx,
                    fill: true
                }
            ]
        },
        options: {
            scales: {
                x: 
                {
                    type: 'linear',
                    min: -2*Math.PI,
                    max: 2*Math.PI,
                    ticks: {
                        stepSize: Math.PI / 2,
                        autoSkip: false,
                        callback: function(value) {
                            const n = Math.round(value / (Math.PI / 2));

                            if (n === 0) return '0';
                            if (n === 1) return 'π/2';
                            if (n === -1) return '-π/2';

                            if (n % 2 === 0) {
                                return (n < 0 ? '-' : '') +
                                    (Math.abs(n) / 2 === 1 ? '' : Math.abs(n) / 2) +
                                    'π';
                            }

                            return (n < 0 ? '-' : '') +
                                Math.abs(n) + 'π/2';
                        }
                    }
                }
                ,
                y:
                {
                    min: -4,
                    max: 4
                }
            }
        }
    });

    var ctx2 = document.getElementById('canvas2').getContext('2d');
    myChart2 = new Chart(ctx2, {
        type: 'line',
        data: {
            datasets: [
                {
                    label: 'sin(mx)',
                    pointRadius: 0, // 点の半径
                    borderColor: "green",
                    backgroundColor: "rgba(0,128,0,0.5)",
                    data: gx,
                    fill: true
                }
            ]
        },
        options: {
            scales: {
                x: 
                {
                    type: 'linear',
                    min: -2*Math.PI,
                    max: 2*Math.PI,
                    ticks: {
                        stepSize: Math.PI / 2,
                        autoSkip: false,
                        callback: function(value) {
                            const n = Math.round(value / (Math.PI / 2));

                            if (n === 0) return '0';
                            if (n === 1) return 'π/2';
                            if (n === -1) return '-π/2';

                            if (n % 2 === 0) {
                                return (n < 0 ? '-' : '') +
                                    (Math.abs(n) / 2 === 1 ? '' : Math.abs(n) / 2) +
                                    'π';
                            }

                            return (n < 0 ? '-' : '') +
                                Math.abs(n) + 'π/2';
                        }
                    }
                }
                ,
                y:
                {
                    min: -4,
                    max: 4
                }
            }
        }
    });

    var ctx3 = document.getElementById('canvas3').getContext('2d');
    myChart3 = new Chart(ctx3, {
        type: 'line',
        data: {
            datasets: [
                {
                    label: 'sin(mx)',
                    pointRadius: 0, // 点の半径
                    borderColor: "skyblue",
                    backgroundColor: "rgba(0,128,128,0.5)",
                    data: fg,
                    fill: true
                }
            ]
        },
        options: {
            scales: {
                x: 
                {
                    type: 'linear',
                    min: -2*Math.PI,
                    max: 2*Math.PI,
                    ticks: {
                        stepSize: Math.PI / 2,
                        autoSkip: false,
                        callback: function(value) {
                            const n = Math.round(value / (Math.PI / 2));

                            if (n === 0) return '0';
                            if (n === 1) return 'π/2';
                            if (n === -1) return '-π/2';

                            if (n % 2 === 0) {
                                return (n < 0 ? '-' : '') +
                                    (Math.abs(n) / 2 === 1 ? '' : Math.abs(n) / 2) +
                                    'π';
                            }

                            return (n < 0 ? '-' : '') +
                                Math.abs(n) + 'π/2';
                        }
                    }
                }
                ,
                y:
                {
                    min: -4,
                    max: 4
                }
            }
        }
    });
}

/*******************************************************
* 円形を翼形に写す〜ジューコフスキー変換〜
********************************************************/
function joukowski() {
    // 入力パラメータを取得して数値に変換
    var a = new Number($("#para_a").val());
    var x1 = new Number($("#para_x1").val());
    var y1 = new Number($("#para_y1").val());

    // // n < 1 または n > 100000 の場合は警告メッセージを表示して処理終了
    // if ( n < 1 | n > 100000 ) {
    // alert("nは100000以下の自然数を設定してください");
    // exit;
    // }
    // プロット数
    var n = 300;
    // 変数
    var theta, x, y, y0, r_in, r_out, common_term;
    // プロットするデータを配列に格納
    var plot_data_inner_circle = [];
    var plot_data_outer_circle = [];
    var plot_data_jukovski = [];
    /*******************************
    * 0 <= theta < 2pi でデータを生成
    *******************************/
    for ( var i = 0; i < n; i++) {
        theta = i * (2*Math.PI / n);
        /*******************************
        * 変換前の内接円
        *******************************/
        y0 = a*y1 / (a - x1);
        r_in = Math.sqrt(a**2 + y0**2);
        // x座標とy座標を計算
        x = r_in * Math.cos(theta);
        y = r_in * Math.sin(theta) + y0;
        // 配列に格納（点線にするため、一定間隔でプロット対象から外す）
        if (i % 5 == 0) {
          plot_data_inner_circle.push({x,y});
        }
       
        /*******************************
        * 変換前の外接円
        *******************************/
        // 外接円の半径を算出
        r_out = Math.sqrt((a - x1)**2 + y1**2);

        // x座標とy座標を計算
        x = r_out * Math.cos(theta) + x1;
        y = r_out * Math.sin(theta) + y1;
        // 配列に格納
        plot_data_outer_circle.push({x,y});

        /*******************************
        * ジューコフスキー変換後
        *******************************/
        common_term = a**2 / (r_out**2 + x1**2 + y1**2 + 2*r_out*(x1*Math.cos(theta) + y1*Math.sin(theta))); // 共通部分

        // x座標とy座標を計算
        x = r_out * Math.cos(theta) + x1 + common_term*(r_out*Math.cos(theta) + x1);
        y = r_out * Math.sin(theta) + y1 - common_term*(r_out*Math.sin(theta) + y1);

        // 配列に格納
        plot_data_jukovski.push({x,y});
    }

    /*******************************
    * canvas にグラフを表示
    *******************************/
    // var w = $('.canvas-container').width();
    var h = $('.canvas-container').height();
    $('#canvas_1').attr('width', h);
    $('#canvas_1').attr('height', h);
    $('#canvas_2').attr('width', h);
    $('#canvas_2').attr('height', h);

    // canvas_1
    var ctx1 = document.getElementById('canvas_1').getContext('2d');
    myChart1 = new Chart(ctx1, {
    type: 'scatter',
        data: {
            datasets: [
                {
                    type: 'scatter',
                    data: plot_data_inner_circle,
                    // label: 'n step development',
                    fill: false,
                    borderColor: 'rgba(0,0,0,0)',
                    pointRadius: 0.5,
                    pointBorderColor: 'black'
                },
                {
                    type: 'scatter',
                    data: plot_data_outer_circle,
                    // label: 'n step development',
                    fill: false,
                    borderColor: 'rgba(0,0,0,0)',
                    pointRadius: 0.5,
                    pointBorderColor: 'black'
                }
            ]
        },
        options: {
            scales: {
                x: {
                    type: 'linear',
                    position: 'bottom',
                        ticks: {
                            min: -3*a,
                            max: 3*a
                        }
                },
                y: {
                    ticks: {
                        min: -3*a,
                        max: 3*a
                    }
                }
            },
            legend: {
                display: false
            }
        }
    });

    // canvas_2
    var ctx2 = document.getElementById('canvas_2').getContext('2d');
    myChart2 = new Chart(ctx2, {
        type: 'scatter',
        data: {
            datasets: [
                {
                    type: 'scatter',
                    data: plot_data_jukovski,
                    // label: 'n step development',
                    fill: false,
                    borderColor: 'rgba(0,0,0,0)',
                    pointRadius: 0.5,
                    pointBorderColor: 'black'
                }
            ]
        },
        options: {
            scales: {
                x: {
                    type: 'linear',
                    position: 'bottom',
                    ticks: {
                        min: -3*a,
                        max: 3*a
                    }
                },
                y: {
                    ticks: {
                        min: -3*a,
                        max: 3*a
                    }
                }
            },
            legend: {
            display: false
            }
        }
    });
};

/*******************************************************
* 標準写像
********************************************************/
function standard_map() {
    // 入力パラメータを取得して数値に変換
    var p0 = new BigNumber($("#para_p0").val());
    var theta0 = new BigNumber($("#para_theta0").val());
    var k = new BigNumber($("#para_k").val());
    var n = Number($("#para_n").val());

    // n < 1 または n > 100000 の場合は警告メッセージを表示して処理終了
    if ( n < 1 | n > 100000 ) {
    alert("nは100000以下の自然数を設定してください");
    exit;
    }
    
    // nステップ分の座標を計算して配列に格納
    var p1 = new BigNumber(p0);
    var theta1 = new BigNumber(theta0);
    let p2 = new BigNumber(0);
    let theta2 = new BigNumber(0);
    var plot_p = 0.0;
    var plot_theta = 0.0;
    var plot_data = [];
    let x, y;

    plot_theta = theta0.toNumber();
    plot_p = p0.toNumber();
    
    for ( var i = 1; i <= n; i++) {
        p2 = p1.plus(k.times(Math.sin(theta1)));
        p2 = p2.modulo(2*Math.PI);
        if (p2 < 0) {
            p2 = p2.plus(2*Math.PI);
        }
        
        theta2 = theta1.plus(p2);
        theta2 = theta2.modulo(2*Math.PI);
        if (theta2 < 0) {
            theta2 = theta2.plus(2*Math.PI);
        }
        
        x = theta2.toNumber();
        y = p2.toNumber();

        plot_data.push({x,y});
        
        p1 = p2;
        theta1 = theta2;
    }

    // 計算してグラフを書く関数を呼ぶ
    var ctx1 = document.getElementById('chart_plot').getContext('2d');
    myChart1 = new Chart(ctx1, {
        type: 'scatter',
        data: {
            datasets: [
                {
                    label: 'n step development',
                    pointRadius: 0.1, // 点の半径
                    borderColor: "black",
                    backgroundColor: "rgba(0,0,128,0.5)",
                    data: plot_data,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: 
                {
                    type: 'linear',
                    min: 0,
                    max: 2*Math.PI,
                    ticks: {
                        stepSize: Math.PI / 2,
                        autoSkip: false,
                        callback: function(value) {
                            const n = Math.round(value / (Math.PI / 2));

                            if (n === 0) return '0';
                            if (n === 1) return 'π/2';
                            if (n === -1) return '-π/2';

                            if (n % 2 === 0) {
                                return (n < 0 ? '-' : '') +
                                    (Math.abs(n) / 2 === 1 ? '' : Math.abs(n) / 2) +
                                    'π';
                            }

                            return (n < 0 ? '-' : '') +
                                Math.abs(n) + 'π/2';
                        }
                    }
                }
                ,
                y:
                {
                    min: 0,
                    max: 2*Math.PI,
                    ticks: {
                        stepSize: Math.PI / 2,
                        autoSkip: false,
                        callback: function(value) {
                            const n = Math.round(value / (Math.PI / 2));

                            if (n === 0) return '0';
                            if (n === 1) return 'π/2';
                            if (n === -1) return '-π/2';

                            if (n % 2 === 0) {
                                return (n < 0 ? '-' : '') +
                                    (Math.abs(n) / 2 === 1 ? '' : Math.abs(n) / 2) +
                                    'π';
                            }

                            return (n < 0 ? '-' : '') +
                                Math.abs(n) + 'π/2';
                        }
                    }
                }
            }
        }
    });
}

/*******************************************************
* テイラー展開と収束半径
********************************************************/
// 階乗
function fact(n) {
    let res = 1;
    for (let i = 1; i <= n; i++) {
        res *= i;
    }
    return res;
}
function taylor_series() {  
    // 入力パラメータを取得して数値に変換
    var x = Number($("#para_x").val());
    var x0 = Number($("#para_x0").val());
    var n = Number($("#para_n").val());

    // n < 1 または n > 20 の場合は警告メッセージを表示して処理終了
    if ( n < 1 | n > 20 ) {
        alert("nは1〜20の整数を設定してください");
        exit;
    }

    // テイラー展開の各項の係数を計算
    var fx0 = Math.exp(x0);
    var gx0 = [Math.log(1 + x0)];
    for ( var i = 1; i <= n; i++) {
        gx0.push( Math.pow(-1, i + 1) * fact(i - 1) / Math.pow(1 + x0, i) );
    }

    // 展開式の初項
    var str_formula_f1 = "f(x) &\\simeq f(x_0)";
    var str_formula_f2 = " &= e^{x_0}";
    // var str_formula_f3 = " &= " + roundStr(Math.exp(x0), 2);
    var str_formula_f3 = " &= " + round(Math.exp(x0), 2);
    var str_formula_g1 = "g(x) &\\simeq g(x_0)";
    var str_formula_g2 = " &= \\log(1+x_0)";
    // var str_formula_g3 = " &= " + roundStr(Math.log(1 + x0), 2);
    var str_formula_g3 = " &= " + round(Math.log(1 + x0), 2);

    // 展開式と和をn項分生成
    var coef_f = 0.0;
    var coef_g = 0.0;
    var sum_f = Math.exp(x0);
    var sum_g = Math.log(1 + x0);

    for ( var i = 1; i < n; i++ ) {
        // 係数を計算
        // coef_f = (1.0 / math.factorial(i)) * fx0;
        // coef_g = (1.0 / math.factorial(i)) * gx0[i];
        coef_f = (1.0 / fact(i)) * fx0;
        coef_g = (1.0 / fact(i)) * gx0[i];
        
        // 項の値を加算
        sum_f += coef_f * Math.pow(x - x0, i);
        sum_g += coef_g * Math.pow(x - x0, i);
        
        // 展開式の文字列を生成
        str_formula_f1 += " + \\frac{1}{" + i + "!} f^{(" + i + ")}(x_0)(x-x_0)^{" + i + "}";
        str_formula_f2 += " + \\frac{1}{" + i + "!} e^{x_0}(x-x_0)^{" + i + "}";
        str_formula_f3 += " + " + round(coef_f, 2) + "(" + x + " - " + x0 + ")^{" + i + "}";
        
        str_formula_g1 += " + \\frac{1}{" + i + "!} g^{(" + i + ")}(x_0)(x-x_0)^{" + i + "}";
        str_formula_g2 += " + \\frac{1}{" + i + "!} \\frac{(-1)^{" + i + "+1} (" + i + "-1)!}{(1+" + x0 + ")^{" + i + "}} (x-x_0)^{" + i + "}";
        str_formula_g3 += " + " + round(coef_f, 2) + "(" + x + " - " + x0 + ")^{" + i + "}";
    }

    var taylor_series = "\\[\\begin{aligned}"
        + str_formula_f1 + "\\\\"
        + str_formula_f2 + "\\\\"
        + str_formula_f3 + "\\\\"
        + " &= " + round(sum_f, 2) + "\\\\"
        + str_formula_g1 + "\\\\"
        + str_formula_g2 + "\\\\"
        + str_formula_g3 + "\\\\"
        + " &= " + round(sum_g, 2)
        + "\\end{aligned}\\]";
    $("#taylor_series").html(taylor_series);
    renderMathInElement(document.getElementById("taylor_series"));

    // 実際の値
    var correctAnsf = Math.exp(x);
    var correctAnsg = Math.log(1 + x);
    var correctAnsStr
        = "実際の値は、\\( f(" + x + ") = e^{" + x + "} = " + round(correctAnsf, 2) + " \\) 、"
        + "\\( g(" + x + ") = \\log(1+" + x + ") = " + round(correctAnsg, 2) + " \\) です。";
    // $("#correctAns").html("実際の値は、\\( f(" + x + ") = e^{" + x + "} = " + roundStr(correctAnsf, 2) + " \\) 、");
    // $("#correctAns").append("\\( g(" + x + ") = \\log(1+" + x + ") = " + roundStr(correctAnsg, 2) + " \\) です。");

    // // id=correctAns の要素をMathJaxで変換
    // MathJax.Hub.Queue(["Typeset",MathJax.Hub,"correctAns"]);

    $("#correctAns").html(correctAnsStr);
    renderMathInElement(document.getElementById("correctAns"));
}

/*******************************************************
* ワイブル分布に従う健全度推移
********************************************************/
function weibull_distribution () {
    // 入力パラメータを取得して数値に変換
    var m1 = Number($("#para_m1").val());
    var eta1 = Number($("#para_eta1").val());
    var m2 = Number($("#para_m2").val());
    var eta2 = Number($("#para_eta2").val());
    var m3 = Number($("#para_m3").val());
    var eta3 = Number($("#para_eta3").val());
    var t = Number($("#para_t").val());
    
    // t < 1 または t > 100 の場合は警告メッセージを表示して処理終了
    if ( t < 1 | t > 100 ) {
      alert("tは1〜100の整数を設定してください");
      exit;
    }
    
    // 緊急度の割合を計算
    var p_o = Math.exp(-Math.pow(t/eta3, m3));
    var p_3 = Math.exp(-Math.pow(t/eta2, m2)) - Math.exp(-Math.pow(t/eta3, m3));
    var p_2 = Math.exp(-Math.pow(t/eta1, m1)) - Math.exp(-Math.pow(t/eta2, m2));
    var p_1 = 1.0 - Math.exp(-Math.pow(t/eta1, m1));

    // 緊急度の割合を、小数点以下第5位で四捨五入
    p_o = Math.round(p_o*10000)/10000;
    p_3 = Math.round(p_3*10000)/10000;
    p_2 = Math.round(p_2*10000)/10000;
    p_1 = Math.round(p_1*10000)/10000;

    // 数式を生成
    var eq_result = "$$ p_o = " + p_o + ",\\, p_{iii} = " + p_3 + ",\\, p_{ii} = " + p_2 + ",\\, p_i = " + p_1 + " $$";
    // $("#eq_result").html("\\begin\{align\} \n");
    // $("#result").append("p_o = " + p_o + ", p_{iii} = " + p_3 + ", p_{ii} = " + p_2 + ", p_i = " + p_1);
    // $("#result").append("\\end\{align\}");
    $("#eq_result").html(eq_result);
    renderMathInElement(document.getElementById("eq_result"));
    // // id=result の要素をMathJaxで変換
    // MathJax.Hub.Queue(["Typeset",MathJax.Hub,"result"]);

    // 健全率の推移を、t年間を100等分して計算
    var x = 0.0;
    var y = 0.0;
    var R1 = [];
    var R2 = [];
    var R3 = [];
    
    for ( var i = 0; i <= 100; i++) {
      x = i*(t/100);
      
      y = Math.exp(-Math.pow(x/eta1, m1));
      R1.push({x,y});
      
      y = Math.exp(-Math.pow(x/eta2, m2));
      R2.push({x,y});

      y = Math.exp(-Math.pow(x/eta3, m3));
      R3.push({x,y});
    }

    // canvas にグラフを表示（健全率の推移）
    var ctx1 = document.getElementById('chart_line').getContext('2d');
    myChart1 = new Chart(ctx1, {
      type: 'scatter',
      data: {
        datasets: [
          {
            type: 'scatter',
            label: '「緊急度ii〜劣化なし」を健全とした場合の予測式 R1',
            data: R1,
            cubicInterpolationMode: 'monotone',
            borderColor: "red",
            fill: false,
            pointRadius: 1, // 点の半径
          },
          {
            type: 'scatter',
            label: '「緊急度iii〜劣化なし」を健全とした場合の予測式 R2',
            data: R2,
            cubicInterpolationMode: 'monotone',
            borderColor: "green",
            fill: false,
            pointRadius: 1, // 点の半径
          },
          {
            type: 'scatter',
            label: '「劣化なし」のみ健全とした場合の予測式 R3',
            data: R3,
            cubicInterpolationMode: 'monotone',
            borderColor: "blue",
            fill: false,
            pointRadius: 1, // 点の半径
          },
        ]
      },
      options: {
        scales: {
		  x: {
			scaleLabel: {
			 display: true,
			 labelString: '経過年数'
			}
		  },			
          y: {
			scaleLabel: {
			 display: true,
			 labelString: '健全率Ri'
			},
            ticks: {
              min: 0.0
            }
          }
        }
      }
    });
    
    // canvas にグラフを表示（緊急度の変化）
    var ctx2 = document.getElementById('chart_bar').getContext('2d');
    myChart2 = new Chart(ctx2, {
      type: 'bar',
      data: {
        labels: ["布設年度", t + "年後"],
        datasets: [
          { label: "劣化なし", backgroundColor: "blue", data: [1.0, p_o] },
          { label: "緊急度iii", backgroundColor: "green", data: [0.0, p_3] },
          { label: "緊急度ii", backgroundColor: "yellow", data: [0.0, p_2] },
          { label: "緊急度i", backgroundColor: "red", data: [0.0, p_1] }
        ]
      },
      options: {
        scales: {
          x: {
            stacked: true,
            ticks: {
                font : {
                    size: 24
                }
            }
          },
          y: {
            stacked: true,
            ticks: {
              max: 1.0
            }
          }
        }
      }
    });
}

/*******************************************************
* マルコフ推移確率モデルによる劣化予測
********************************************************/
function markov_process () {  
    // 入力パラメータを取得して数値に変換
    var so = Number($("#para_so").val());
    var s3 = Number($("#para_s3").val());
    var s2 = Number($("#para_s2").val());
    var s1 = Number($("#para_s1").val());
    var poo = Number($("#para_poo").val());
    var po3 = Number($("#para_po3").val());
    var po2 = Number($("#para_po2").val());
    var po1 = Number($("#para_po1").val());
    var p33 = Number($("#para_p33").val());
    var p32 = Number($("#para_p32").val());
    var p31 = Number($("#para_p31").val());
    var p22 = Number($("#para_p22").val());
    var p21 = Number($("#para_p21").val());
    var p11 = Number($("#para_p11").val());
    var n = Number($("#para_n").val());
    
    // n < 1 または n > 100 の場合は警告メッセージを表示して処理終了
    if ( n < 1 | n > 100 ) {
      alert("nは1〜100の整数を設定してください");
      exit;
    }
    
    // 初期状態のベクトルを生成
    var st = vec4.fromValues(so, s3, s2, s1);
    
    // 遷移行列を生成
    var matP = mat4.fromValues(poo, po3, po2, po1,
                                0, p33, p32, p31,
                                0, 0, p22, p21,
                                0, 0, 0, p11);

    // matP の要素を、小数点以下第5位で四捨五入して文字列型に変換
    var P_oo = (Math.round(matP[0]*10000)/10000).toString();
    var P_o3 = (Math.round(matP[1]*10000)/10000).toString();
    var P_o2 = (Math.round(matP[2]*10000)/10000).toString();
    var P_o1 = (Math.round(matP[3]*10000)/10000).toString();
    var P_3o = (Math.round(matP[4]*10000)/10000).toString();
    var P_33 = (Math.round(matP[5]*10000)/10000).toString();
    var P_32 = (Math.round(matP[6]*10000)/10000).toString();
    var P_31 = (Math.round(matP[7]*10000)/10000).toString();
    var P_2o = (Math.round(matP[8]*10000)/10000).toString();
    var P_23 = (Math.round(matP[9]*10000)/10000).toString();
    var P_22 = (Math.round(matP[10]*10000)/10000).toString();
    var P_21 = (Math.round(matP[11]*10000)/10000).toString();
    var P_1o = (Math.round(matP[12]*10000)/10000).toString();
    var P_13 = (Math.round(matP[13]*10000)/10000).toString();
    var P_12 = (Math.round(matP[14]*10000)/10000).toString();
    var P_11 = (Math.round(matP[15]*10000)/10000).toString();

    // nステップ分遷移する行列を計算
    var matPn = mat4.create();
    for ( var k = 1; k <= n; k++ ) {
      // matPn に、matPn と matP の行列積を代入
      mat4.multiply(matPn, matPn, matP);
    }

    // matPn の要素を、小数点以下第5位で四捨五入
    var Pn_oo = Math.round(matPn[0]*10000)/10000;
    var Pn_o3 = Math.round(matPn[1]*10000)/10000;
    var Pn_o2 = Math.round(matPn[2]*10000)/10000;
    var Pn_o1 = Math.round(matPn[3]*10000)/10000;
    var Pn_3o = Math.round(matPn[4]*10000)/10000;
    var Pn_33 = Math.round(matPn[5]*10000)/10000;
    var Pn_32 = Math.round(matPn[6]*10000)/10000;
    var Pn_31 = Math.round(matPn[7]*10000)/10000;
    var Pn_2o = Math.round(matPn[8]*10000)/10000;
    var Pn_23 = Math.round(matPn[9]*10000)/10000;
    var Pn_22 = Math.round(matPn[10]*10000)/10000;
    var Pn_21 = Math.round(matPn[11]*10000)/10000;
    var Pn_1o = Math.round(matPn[12]*10000)/10000;
    var Pn_13 = Math.round(matPn[13]*10000)/10000;
    var Pn_12 = Math.round(matPn[14]*10000)/10000;
    var Pn_11 = Math.round(matPn[15]*10000)/10000;

    // nステップ後の状態を計算
    var sn = vec4.create();
    vec4.transformMat4(sn, st, matPn);

    // matPn の要素を、小数点以下第5位で四捨五入
    var sno = Math.round(sn[0]*10000)/10000;
    var sn3 = Math.round(sn[1]*10000)/10000;
    var sn2 = Math.round(sn[2]*10000)/10000;
    var sn1 = Math.round(sn[3]*10000)/10000;
    
    // 数式を生成
    var eq_result = "\\[\\begin{aligned}"
        + "\\boldsymbol{S}_{t+" + n + "} = \\boldsymbol{P}^{" + n + "} \\boldsymbol{S}_t"
        + " &= \\begin{pmatrix}"
            + P_oo + " & " + P_3o + " & " + P_2o + " & " + P_1o + "\\\\"
            + P_o3 + " & " + P_33 + " & " + P_23 + " & " + P_13 + "\\\\"
            + P_o2 + " & " + P_32 + " & " + P_22 + " & " + P_12 + "\\\\"
            + P_o1 + " & " + P_31 + " & " + P_21 + " & " + P_11
        + "\\end{pmatrix}^{" + n + "}"
        + "\\left( \\begin{array}{c} " + so + " \\\\ " + s3 + " \\\\ " + s2 + " \\\\ " + s1 + " \\end{array} \\right) \\\\"
    
        + " &= \\begin{pmatrix}"
            + Pn_oo + " & " + Pn_3o + " & " + Pn_2o + " & " + Pn_1o + "\\\\"
            + Pn_o3 + " & " + Pn_33 + " & " + Pn_23 + " & " + Pn_13 + "\\\\"
            + Pn_o2 + " & " + Pn_32 + " & " + Pn_22 + " & " + Pn_12 + "\\\\"
            + Pn_o1 + " & " + Pn_31 + " & " + Pn_21 + " & " + Pn_11
        + "\\end{pmatrix}"
        + "\\left( \\begin{array}{c} " + so + " \\\\ " + s3 + " \\\\ " + s2 + " \\\\ " + s1 + " \\end{array} \\right) \\\\"
    
        + " &= \\left( \\begin{array}{c} " + sno + " \\\\ " + sn3 + " \\\\ " + sn2 + " \\\\ " + sn1 + " \\end{array} \\right) \\\\"
        + "\\end{aligned}\\]";

    $("#eq_result").html(eq_result);
    renderMathInElement(document.getElementById("eq_result"));

    // canvas にグラフを表示
    var ctx = document.getElementById('display_chart').getContext('2d');
    myChart1 = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: ["初期状態", n + "ステップ後の状態"],
        datasets: [
          { label: "劣化なし", backgroundColor: "blue", data: [so, sno] },
          { label: "緊急度iii", backgroundColor: "green", data: [s3, sn3] },
          { label: "緊急度ii", backgroundColor: "yellow", data: [s2, sn2] },
          { label: "緊急度i", backgroundColor: "red", data: [s1, sn1] }
        ]
      },
      options: {
        scales: {
          x: {
            stacked: true,
            ticks: {
                font : {
                    size: 16
                }
            }
          },
          y: {
            stacked: true,
            ticks: {
              max: 1.0
            }
          }
        }
      }
    });
}

// 未反映分　積分の意味
/* 空行のクラス */
// .mb1{
// margin-bottom: 1em;
// }
// .mb2{
// margin-bottom: 2em;
// }
// .mb5{
// margin-bottom: 5em;
// }
// /* 画面幅調整 */
// .set_parameters {
// width: 100%;
// }
// .table {
// width: 100%;
// }
// .equation {
// width: 100%;
// }
// /* その他 */
// .canvas_container {
// display: flex;
// align-items: center;
// width: 100%;
// height: 100%;
// }
// .chart_block {
// width: 150px;
// /* background-color: pink; */
// }
// .char_part {
// display: none;
// width: 50px;
// font-size: 30pt;
// text-align: center;
// /* background-color: green; */
// }
// .example_row {
// text-align: center;
// }
// input .parameter {
// width: auto;
// }
// // $(function() {

// // // 小数点以下precision位で四捨五入
// // function round(number, precision) {
// // var shift = function (number, precision, reverseShift) {
// // if (reverseShift) {
// // precision = -precision;
// // }
// // var numArray = ("" + number).split("e");
// // return +(numArray[0] + "e" + (numArray[1] ? (+numArray[1] + precision) : precision));
// // };
// // return shift(Math.round(shift(number, precision, false)), precision, true);
// // }

// // // 計算ボタン押下時
// // $("#display_button").on('click', function() {
// // // 入力パラメータの取得
// // var a = Number($("#para_a").val());
// // var b = Number($("#para_b").val());
// // var n = Number($("#para_n").val());
// // var delta = (b - a) / n;

// // // 入力値が不適切な場合、警告メッセージを表示して処理終了
// // if ( a < 0 ) {
// // alert("aは0以上の値を指定してください");
// // exit;
// // }
// // if ( n < 1 ) {
// // alert("nは1以上の整数を指定してください");
// // exit;
// // }
// // if ( n > 50 ) {
// // alert("nの値が大きいと処理に時間がかかります。\nホントは無限大にしたいのですが、50以下の値で我慢してください(>_<)");
// // exit;
// // }

// // // ローカル変数の定義
// // var str_buff = ""; // 画面に出力する途中式（展開式）
// // var x = 0.0;
// // var x1 = 0.0;
// // var x2 = 0.0;
// // var y = 0.0;
// // var y_sum = 0.0;
// // var kai1 = [];
// // var kai2 = [];
// // var area = 0.0;
// // var area_sum2 = 0.0;
// // var genmitsu_kai = 0.0;

// // // 厳密解（に近い近似解）の計算→できれば厳密解をプロットしたい
// // for ( var i = 1; i <= 100*n; i++) {
// // x = a + i*(delta/100);
// // y = Math.sqrt(x);
// // area = y*(delta/100);
// // kai1.push({x,y});
// // }
// // genmitsu_kai = (2/3)*(b**(3/2)-a**(3/2));
// // genmitsu_kai = round(genmitsu_kai, 2);
// // // 厳密解をhtmlに表示
// // $("#genmitsu-kai").html("\\( \\int_{a}^{b} \\sqrt{x} dx = \\int_{" + a + "}^{" + b + "} \\sqrt{x} dx = " + genmitsu_kai + "\\)")
// // // MathJax.Hub.Typeset($("#genmitsu-kai"), function() { console.log("Done"); });
// // MathJax.Hub.Queue(["Typeset",MathJax.Hub,"genmitsu-kai"]);

// // // 級数和
// // for ( var i = 1; i <= n; i++ ) {
// // x1 = a + (i-1)*delta;
// // x2 = a + i*delta;
// // y = Math.sqrt(x2);
// // area = y*delta;
// // area_sum2 += area;
// // x = x1;
// // kai2.push({x,y});
// // x = x2;
// // kai2.push({x,y});
// // str_buff += round(area, 2).toString();
// // if (i != n) {
// // str_buff += " + ";
// // }
// // }

// // $("#ans_sum").html("\\( \\sum_{k=1}^{n} f(x_k)\\Delta = " + str_buff + "\\) \n" + "\\( = " + round(area_sum2, 2).toString() + "\\)");
// // MathJax.Hub.Queue(["Typeset",MathJax.Hub,"ans_sum"]);

// // // 計算してグラフを書く関数を呼ぶ
// // var ctx = document.getElementById('myChart').getContext('2d');
// // var myChart = new Chart(ctx, {
// // type: 'scatter',
// // data: {
// // datasets: [
// // {
// // type: 'scatter',
// // label: 'f(x)',
// // data: kai1,
// // cubicInterpolationMode: 'monotone',
// // borderColor: "red",
// // pointRadius: 0.1, // 点の半径
// // },
// // {
// // type: 'scatter',
// // label: '(式1)の右辺の和',
// // data: kai2,
// // pointRadius: 0, // 点の半径
// // //cubicInterpolationMode: 'monotone',
// // backgroundColor: "rgba(153,255,51,1)",
// // },

// // ]
// // },
// // options: {
// // elements: {
// // line: {
// // // ベジェ曲線を無効化し、直線で接続する
// // tension: 0,
// // }
// // }
// // }
// // });

// // return false;
// // });

// // });


// // window.Echo = new Echo({
// //     broadcaster: 'reverb',
// //     host: window.location.hostname + ':6001' // .envのREVERB_PORTに合わせて
// // });

// // console.log("Echo is set up");

// // window.Echo.channel('chat-channel')
// //     .listen('.message.sent', (e) => {
// //         const chatBox = document.getElementById('chat-box');
// //         chatBox.innerHTML += `<p><strong>${e.message.user_id}:</strong> ${e.message.message}</p>`;
// //     });
