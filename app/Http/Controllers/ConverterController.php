<?php

namespace App\Http\Controllers;

use App\Services\LogConverter\ConverterService;
use Illuminate\Http\Request;

class ConverterController extends Controller
{
    public function __construct(
        private ConverterService $converter,
    ) {}

    /**
     * メイン画面
     */
    public function index()
    {
        $formats = collect($this->converter->getFormats())->map(fn($f) => [
            'name' => $f->getName(),
            'displayName' => $f->getDisplayName(),
        ]);

        return view('converter', [
            'formats' => $formats,
        ]);
    }

    /**
     * アップロード＆プレビュー（AJAX）
     */
    public function preview(Request $request)
    {
        $request->validate([
            'file' => 'required|file',
            'input_format' => 'required|string',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        $inputFormat = $request->input('input_format');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        try {
            $records = $this->converter->parseFile($request->file('file'), $inputFormat);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'ファイルの読み込みに失敗しました: ' . $e->getMessage(),
            ], 422);
        }

        $totalCount = $records->count();

        // 日付範囲でフィルタリング
        $filtered = $this->converter->filterByDateRange($records, $dateFrom, $dateTo);
        $filteredCount = $filtered->count();

        // 日付範囲を検出
        $dates = $filtered->pluck('date')->filter()->sort();
        $minDate = $dates->first();
        $maxDate = $dates->last();

        // プレビューデータ（先頭100件）
        $previewRecords = $filtered->take(100)->map(fn($r) => [
            'callSign' => $r->callSign,
            'date' => $r->date,
            'time' => $r->time,
            'timeZone' => $r->timeZone,
            'rstSent' => $r->rstSent,
            'rstReceived' => $r->rstReceived,
            'frequency' => $r->frequency,
            'mode' => $r->mode,
            'operator' => $r->operator,
            'jccJcg' => $r->jccJcg,
            'gridLocator' => $r->gridLocator,
            'qsl' => $r->qsl,
            'qth' => $r->qth,
        ]);

        return response()->json([
            'totalCount' => $totalCount,
            'filteredCount' => $filteredCount,
            'minDate' => $minDate,
            'maxDate' => $maxDate,
            'preview' => $previewRecords->values(),
        ]);
    }

    /**
     * 変換＆ダウンロード（AJAX — ファイルも再送）
     */
    public function convert(Request $request)
    {
        $request->validate([
            'file' => 'required|file',
            'input_format' => 'required|string',
            'output_format' => 'required|string',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        $inputFormat = $request->input('input_format');
        $outputFormat = $request->input('output_format');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $format = $this->converter->getFormat($outputFormat);
        if (!$format) {
            return response()->json(['error' => '不明な出力形式です。'], 422);
        }

        try {
            $records = $this->converter->parseFile($request->file('file'), $inputFormat);
            $filtered = $this->converter->filterByDateRange($records, $dateFrom, $dateTo);
            $csv = $this->converter->export($filtered, $outputFormat);
        } catch (\Exception $e) {
            return response()->json(['error' => '変換に失敗しました: ' . $e->getMessage()], 422);
        }

        $filename = 'converted_' . now()->format('Ymd_His') . '.' . $format->getFileExtension();

        return response($csv)
            ->header('Content-Type', $format->getContentType())
            ->header('Content-Length', strlen($csv))
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->header('Access-Control-Expose-Headers', 'Content-Disposition');
    }
}
