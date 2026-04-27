<?php

namespace App\Services\LogConverter;

/**
 * QSOレコードの中間データ構造（DTO）
 * 全形式の情報を保持できるフィールド群
 */
class QsoRecord
{
    public function __construct(
        // 基本情報
        public string $callSign = '',
        public string $date = '',           // YYYY-MM-DD 形式で統一
        public string $time = '',           // HH:MM 形式
        public string $timeZone = '',       // J, U, etc.

        // RST
        public string $rstSent = '',        // 相手局RST
        public string $rstReceived = '',    // 自局RST

        // 周波数・モード
        public string $frequency = '',
        public string $mode = '',

        // 局情報
        public string $operator = '',       // オペレーター名
        public string $jccJcg = '',         // JCC/JCGコード
        public string $gridLocator = '',    // GL
        public string $zone = '',           // ZONE

        // QSL
        public string $qsl = '',            // QSL方法 (Direct, JARL, eQSL, No-CARD, etc.)
        public string $qth = '',            // QTH（住所・国名）

        // 備考
        public string $remarks1 = '',
        public string $remarks2 = '',

        // Hamlab固有
        public string $location = '',       // 運用場所
        public string $mobileLocation = '', // 移動地
        public string $cqResponse = '',     // CQ/応答
        public string $abc = '',            // ABC
        public string $fill = '',
        public string $shipping = '',
        public string $receipt = '',
        public string $rig = '',
        public string $rigWatt = '',
        public string $antenna = '',
        public string $antennaHeight = '',

        // HamLog固有
        public string $qslFlag = '',        // QSLフラグ (J*, J**, D, E, N, etc.)
        public string $statusCode = '',     // ステータスコード
        public string $hqslFlag = '',       // hQSL/user フラグ
    ) {}

    /**
     * 日付をCarbon等で使いやすい形式に変換済みか確認
     */
    public function getDateAsCarbon(): \Carbon\Carbon
    {
        return \Carbon\Carbon::parse($this->date);
    }
}
