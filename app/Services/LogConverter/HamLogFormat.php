<?php

namespace App\Services\LogConverter;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

/**
 * Turbo HAMLOG 形式
 *
 * - エンコーディング: Shift_JIS (CP932)
 * - ヘッダー行: なし（16カラム）
 * - 日付形式: YY/MM/DD
 * - 時刻+TZ: 結合 (例: 10:13U, 19:18J)
 *
 * カラム構成:
 * 0: CallSign
 * 1: Date (YY/MM/DD)
 * 2: Time+TZ (HH:MMx)
 * 3: RST Sent (相手局)
 * 4: RST Received (自局)
 * 5: Frequency
 * 6: Mode
 * 7: JCC/JCG
 * 8: GL
 * 9: QSL Flag
 * 10: Operator
 * 11: QTH
 * 12: Remarks1
 * 13: Remarks2
 * 14: StatusCode
 * 15: hQSL Flag
 */
class HamLogFormat implements FormatInterface
{
    /**
     * QSLフラグ → QSL方法 のマッピング（先頭文字で判定）
     */
    private const QSL_FLAG_TO_METHOD = [
        'D'  => 'Direct',
        'E'  => 'eQSL',
        'N'  => 'No-CARD',
        'J'  => 'JARL',
        'M'  => '',        // Manager経由等、Hamlabには対応なし
        'X'  => '',        // 不明
        'U'  => '',        // UTC timezone flag
    ];

    public function getName(): string
    {
        return 'hamlog';
    }

    public function getDisplayName(): string
    {
        return 'Turbo HAMLOG';
    }

    public function getFileExtension(): string
    {
        return 'csv';
    }

    public function getContentType(): string
    {
        return 'text/csv; charset=Shift_JIS';
    }

    public function parse(UploadedFile $file): Collection
    {
        $content = file_get_contents($file->getRealPath());

        // Shift_JIS → UTF-8 に変換
        $content = mb_convert_encoding($content, 'UTF-8', 'SJIS-win');

        // fgetcsvでストリームパース（クォート内改行に対応）
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $records = collect();

        while (($cols = fgetcsv($stream)) !== false) {
            if (count($cols) < 7) {
                continue;
            }

            // Time+TZ を分離 (例: "10:13U" → time="10:13", tz="U")
            $timeTz = $cols[2] ?? '';
            $time = '';
            $tz = '';
            if (strlen($timeTz) >= 6) {
                $time = substr($timeTz, 0, 5);
                $tz = substr($timeTz, 5);
            }

            // Date を YYYY-MM-DD に変換 (YY/MM/DD → 20YY-MM-DD)
            $dateParts = explode('/', $cols[1] ?? '');
            $date = '';
            if (count($dateParts) === 3) {
                $year = (int) $dateParts[0];
                $fullYear = $year + 2000;
                $date = sprintf('%04d-%02d-%02d', $fullYear, (int) $dateParts[1], (int) $dateParts[2]);
            }

            // QSLフラグからQSL方法を推定
            $qslFlag = $cols[9] ?? '';
            $qsl = $this->qslFlagToMethod($qslFlag);

            $record = new QsoRecord(
                callSign:     $cols[0] ?? '',
                date:         $date,
                time:         $time,
                timeZone:     $tz,
                rstSent:      $cols[3] ?? '',
                rstReceived:  $cols[4] ?? '',
                frequency:    $cols[5] ?? '',
                mode:         $cols[6] ?? '',
                operator:     $cols[10] ?? '',
                jccJcg:       $cols[7] ?? '',
                gridLocator:  $cols[8] ?? '',
                qsl:          $qsl,
                qth:          $cols[11] ?? '',
                remarks1:     $cols[12] ?? '',
                remarks2:     $cols[13] ?? '',
                qslFlag:      $qslFlag,
                statusCode:   $cols[14] ?? '',
                hqslFlag:     $cols[15] ?? '',
            );

            $records->push($record);
        }

        fclose($stream);

        return $records;
    }

    public function export(Collection $records): string
    {
        $output = fopen('php://temp', 'r+');

        foreach ($records as $record) {
            // Date を YY/MM/DD に変換 (YYYY-MM-DD → YY/MM/DD)
            $date = '';
            if ($record->date) {
                $parts = explode('-', $record->date);
                if (count($parts) === 3) {
                    $yy = substr($parts[0], 2);
                    $date = sprintf('%s/%s/%s', $yy, $parts[1], $parts[2]);
                }
            }

            // Time+TZ を結合
            $timeTz = $record->time . $record->timeZone;

            // QSLフラグの決定
            // 元データにqslFlagがあればそれを使用、なければqslから変換
            $qslFlag = $record->qslFlag;
            if ($qslFlag === '') {
                $qslFlag = $this->methodToQslFlag($record->qsl, $record->timeZone);
            }

            // StatusCodeの決定
            // 元データにstatusCodeがあればそれを使用、なければJCC/JCGから推定
            $statusCode = $record->statusCode;
            if ($statusCode === '') {
                $statusCode = $this->guessStatusCode($record->jccJcg);
            }

            fputcsv($output, [
                $record->callSign,
                $date,
                $timeTz,
                $record->rstSent,
                $record->rstReceived,
                $record->frequency,
                $record->mode,
                $record->jccJcg,
                $record->gridLocator,
                $qslFlag,
                $record->operator,
                $record->qth,
                $record->remarks1,
                $record->remarks2,
                $statusCode,
                $record->hqslFlag,
            ]);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        // 改行コードを CR+LF に統一
        $csv = str_replace("\n", "\r\n", $csv);

        // UTF-8 → Shift_JIS に変換
        $csv = mb_convert_encoding($csv, 'SJIS-win', 'UTF-8');

        return $csv;
    }

    /**
     * QSLフラグからQSL方法を推定する
     * CallLog側の複合フラグ (J*, J**, EEE等) から基本的なQSL方法に変換
     */
    private function qslFlagToMethod(string $flag): string
    {
        $flag = trim($flag);
        if ($flag === '') {
            return '';
        }

        // 先頭文字で判定
        $first = $flag[0];

        // N は No-CARD
        if ($first === 'N') {
            return 'No-CARD';
        }
        // D は Direct
        if ($first === 'D') {
            return 'Direct';
        }
        // E は eQSL (E, EE, EEE等)
        if ($first === 'E') {
            return 'eQSL';
        }

        // J系統の判定
        if ($first === 'J') {
            // JE, JEE 等は eQSL 要素を含む
            if (str_contains($flag, 'E')) {
                return 'eQSL';
            }
            return 'JARL';
        }

        return '';
    }

    /**
     * QSL方法からQSLフラグに変換する
     */
    private function methodToQslFlag(string $method, string $timeZone): string
    {
        return match ($method) {
            'Direct'  => 'D',
            'JARL'    => 'J',
            'eQSL'    => 'E',
            'No-CARD' => 'N',
            default   => $timeZone ?: 'J',
        };
    }

    /**
     * JCC/JCGコードからStatusCodeを推定する
     * 国内局（数字のみ）= 0, 海外局（英字含む）= 8
     */
    private function guessStatusCode(string $jccJcg): string
    {
        if ($jccJcg === '') {
            return '0';
        }

        // 数字のみなら国内
        if (preg_match('/^\d+$/', $jccJcg)) {
            return '0';
        }

        // 英字を含む場合は海外
        return '8';
    }
}
