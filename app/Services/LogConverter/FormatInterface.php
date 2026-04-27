<?php

namespace App\Services\LogConverter;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

/**
 * ログ形式の共通インターフェース
 * 新しい形式を追加する場合はこのインターフェースを実装する
 */
interface FormatInterface
{
    /**
     * 形式の識別名を返す
     */
    public function getName(): string;

    /**
     * 形式の表示名を返す（UI表示用）
     */
    public function getDisplayName(): string;

    /**
     * 対応するファイル拡張子を返す
     */
    public function getFileExtension(): string;

    /**
     * CSVファイルを読み込み、QsoRecordのコレクションに変換する
     *
     * @param UploadedFile $file アップロードされたCSVファイル
     * @return Collection<int, QsoRecord>
     */
    public function parse(UploadedFile $file): Collection;

    /**
     * QsoRecordのコレクションからCSV文字列を生成する
     *
     * @param Collection<int, QsoRecord> $records
     * @return string CSV文字列（適切なエンコーディングで）
     */
    public function export(Collection $records): string;

    /**
     * エクスポート時のContent-Typeを返す
     */
    public function getContentType(): string;
}
