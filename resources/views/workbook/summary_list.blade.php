<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            問題集
        </h2>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.0/dist/katex.min.css">
        <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.0/dist/katex.min.js"></script>
        <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.0/dist/contrib/auto-render.min.js"
            onload="renderMathInElement(document.body);"></script>
    </x-slot>
    <div class="mx-auto px-6 py-4">
        <!-- 変数定義 -->
        @php
            $trClass = '';
            $message = '';
        @endphp
        @if($workbooks->isEmpty())
            <p class="text-center">該当する問題がありません(´･ω･｀)ｺﾞﾒﾝﾈ</p>
        @else
            <div class="ml-10">
                <ul class="list-disc text-left font-bold">
                    <li>復習用の問題集です。<span class="underline">解説を見ても理解できない人は、解説の【　】に書かれている単元の基礎を復習しましょう。</span></li>
                    <li>ページを読み込むたびに、最大 10 件の問題をランダムに表示します。</li>
                </ul>
            </div>
            <p class="text-center">（問題総数：{{ $num_hit }}問）</p>
        @endif
        <!-- 問題表示 -->
        <!-- スマホ表示用 -->
        <div class="sm:hidden">
            @foreach($workbooks as $i => $workbook)
                @php
                    if($workbook->subject == '国語') {
                        $trClass = 'bg-pink-100';
                    } elseif($workbook->subject == '数学' | $workbook->subject == '算数') {
                        $trClass = 'bg-sky-100';
                    } elseif($workbook->subject == '社会') {
                        $trClass = 'bg-yellow-100';
                    } elseif($workbook->subject == '理科') {
                        $trClass = 'bg-green-100';
                    } elseif($workbook->subject == '英語') {
                        $trClass = 'bg-purple-100';
                    }
                @endphp
                <div class="mb-4 p-2 {!! $trClass !!}">
                    <p class="mb-4">{!! $workbook->question !!}</p>
                    <details>
                        <summary>答えを見る
                        </summary>
                        <p>
                            {!! $workbook->answer !!}
                            <button type="button"
                                    onclick="showExplanation({{ $i }})"
                                    class="pl-6 text-blue-600 underline">
                                解説
                            </button>
                        </p>
                    </details>    
                </div>
            @endforeach
        </div>

        <!-- PC表示用 -->
        <div class="hidden sm:block mb-6 max-w-full">
            <table class="border-separate border border-slate-400 m-auto table-fixed">
                <tr class="bg-gray-300">
                    @if(Auth::user()->role == "admin" || Auth::user()->grade == "塾長")
                        <th style="position:sticky;top:0;background-color:white;" class="border border-slate-300 px-6"></th>
                    @endif
                    <th style="position:sticky;top:0;background-color:white;" class="border border-slate-300 px-4 w-2/3">問題</th>
                    <th style="position:sticky;top:0;background-color:white;" class="border border-slate-300 px-4">答え</th>
                </tr>
                @foreach($workbooks as $i => $workbook)
                    @php
                        if($workbook->subject == '国語') {
                            $trClass = 'bg-pink-100';
                        } elseif($workbook->subject == '数学' | $workbook->subject == '算数') {
                            $trClass = 'bg-sky-100';
                        } elseif($workbook->subject == '社会') {
                            $trClass = 'bg-yellow-100';
                        } elseif($workbook->subject == '理科') {
                            $trClass = 'bg-green-100';
                        } elseif($workbook->subject == '英語') {
                            $trClass = 'bg-purple-100';
                        }
                    @endphp
                    <tr class={!! $trClass !!}>
                        @if(Auth::user()->role == "admin" || (Auth::user()->grade == "塾長" && Auth::user()->campus_id == $workbook->campus_id))
                            <td>
                                <a href="{{route('workbook.edit', $workbook)}}" class="text-blue-600">編集</a>
                            </td>
                        @elseif(Auth::user()->grade == "塾長")
                            <td></td>
                        @endif
                        <td class="border border-slate-300 px-4 py-4">
                            {{-- <pre class="font-klee text-xl whitespace-normal">{!! $workbook->question !!}</pre> --}}
                            <pre class="font-klee text-xl whitespace-pre-wrap">{!! $workbook->question !!}</pre>
                        </td>
                        <td class="border border-slate-300 px-4">
                            <details>
                                <summary>答えを見る
                                </summary>
                                <p class="font-klee text-red-500 text-lg">
                                    {!! $workbook->answer !!}
                                    <button type="button"
                                            onclick="showExplanation({{ $i }})"
                                            class="pl-6 text-blue-600 underline">
                                        解説
                                    </button>
                                </p>
                            </details>    
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    </div>

    <!-- モーダル -->
    <div id="explanationModal"
        class="hidden fixed inset-0 z-50 bg-black/50
                flex items-center justify-center p-4"
        onclick="if (event.target === this) closeExplanation()">

        <div class="bg-white rounded-lg shadow-lg
                    w-[95vw] h-[90vh] overflow-y-auto">

            <div class="flex justify-between items-center border-b p-4">
                <h2 class="text-lg font-bold">
                    解説
                </h2>

                <button type="button"
                        onclick="closeExplanation()"
                        class="text-gray-500 text-2xl">
                    ×
                </button>
            </div>

            <div>
            <pre id="explanationContent" class="p-6 text-xl whitespace-normal">
            </pre>
            </div>

        </div>
    </div>

    <script>
        const units = @json(
            collect($workbooks)->pluck('unit')->values()
        );
        const questions = @json(
            collect($workbooks)->pluck('question')->values()
        );
        const answers = @json(
            collect($workbooks)->pluck('answer')->values()
        );
        const explanations = @json(
            collect($workbooks)->pluck('explanation')->values()
        );

        function showExplanation(index) {
            document.getElementById('explanationContent').innerHTML =
                "<p>問題：　" + questions[index]
                    + "</p><p>答え：　" + answers[index] + "　【" + units[index] + "】"
                    + "</p><p>解説：</p><div class=\"pl-4 font-klee\">" + explanations[index] + "</div>";

            document.getElementById('explanationModal')
                .classList.remove('hidden');
        }

        function closeExplanation() {
            document.getElementById('explanationModal')
                .classList.add('hidden');
        }
    </script>
</x-app-layout>