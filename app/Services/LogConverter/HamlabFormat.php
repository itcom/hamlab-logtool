<?php

namespace App\Services\LogConverter;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

/**
 * Hamlab QSO管理 形式
 *
 * - エンコーディング: UTF-8
 * - ヘッダー行: あり（27カラム）
 * - 日付形式: YYYY.MM.DD
 * - 時刻/TZ: 別カラム
 */
class HamlabFormat implements FormatInterface
{
    public function getName(): string
    {
        return 'hamlab';
    }

    public function getDisplayName(): string
    {
        return 'Hamlab QSO管理';
    }

    public function getFileExtension(): string
    {
        return 'csv';
    }

    public function getContentType(): string
    {
        return 'text/csv; charset=UTF-8';
    }

    public function parse(UploadedFile $file): Collection
    {
        $content = file_get_contents($file->getRealPath());
        // BOMを除去
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        // fgetcsvでストリームパース（クォート内改行に対応）
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $records = collect();

        // ヘッダー行をスキップ
        $header = fgetcsv($stream);

        while (($cols = fgetcsv($stream)) !== false) {
            if (count($cols) < 18) {
                continue;
            }

            // 日付を YYYY-MM-DD に変換 (YYYY.MM.DD → YYYY-MM-DD)
            $date = str_replace('.', '-', $cols[5] ?? '');

            $record = new QsoRecord(
                callSign:       $cols[4] ?? '',
                date:           $date,
                time:           $cols[6] ?? '',
                timeZone:       $cols[7] ?? '',
                rstSent:        $cols[8] ?? '',
                rstReceived:    $cols[9] ?? '',
                frequency:      $cols[10] ?? '',
                mode:           $cols[11] ?? '',
                operator:       $cols[12] ?? '',
                jccJcg:         $cols[13] ?? '',
                gridLocator:    $cols[14] ?? '',
                zone:           $cols[15] ?? '',
                qsl:            $cols[16] ?? '',
                qth:            $cols[17] ?? '',
                remarks1:       $cols[18] ?? '',
                remarks2:       $cols[19] ?? '',
                location:       $cols[0] ?? '',
                mobileLocation: $cols[1] ?? '',
                cqResponse:     $cols[2] ?? '',
                abc:            $cols[3] ?? '',
                fill:           $cols[20] ?? '',
                shipping:       $cols[21] ?? '',
                receipt:        $cols[22] ?? '',
                rig:            $cols[23] ?? '',
                rigWatt:        $cols[24] ?? '',
                antenna:        $cols[25] ?? '',
                antennaHeight:  $cols[26] ?? '',
            );

            $records->push($record);
        }

        fclose($stream);

        return $records;
    }

    public function export(Collection $records): string
    {
        $output = fopen('php://temp', 'r+');

        // ヘッダー行
        fputcsv($output, [
            '運用場所', '移動地', 'CQ/応答', 'ABC', 'CallSign', 'Date', 'Time', 'TimeZone',
            '相手局', '自局', '周波数', 'Mode', 'Operator', 'JCC/JCG', 'GL', 'ZONE',
            'QSL', 'QTH', 'Remarks1', 'Remarks2', 'Fill', 'Shipping', 'Receipt',
            'RIG', 'RIG_W', 'ANT', 'ANT_mH',
        ]);

        foreach ($records as $record) {
            // 日付を YYYY.MM.DD に変換 (YYYY-MM-DD → YYYY.MM.DD)
            $date = str_replace('-', '.', $record->date);

            fputcsv($output, [
                $record->location,
                $record->mobileLocation,
                $record->cqResponse,
                $record->abc,
                $record->callSign,
                $date,
                $record->time,
                $record->timeZone,
                $record->rstSent,
                $record->rstReceived,
                $record->frequency,
                $record->mode,
                $record->operator,
                $record->jccJcg,
                $record->gridLocator,
                $record->zone,
                $record->qsl,
                $record->qth,
                $record->remarks1,
                $record->remarks2,
                $record->fill,
                $record->shipping,
                $record->receipt,
                $record->rig,
                $record->rigWatt,
                $record->antenna,
                $record->antennaHeight,
            ]);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        // 改行コードを CR+LF に統一
        $csv = str_replace("\n", "\r\n", $csv);

        return $csv;
    }
}
