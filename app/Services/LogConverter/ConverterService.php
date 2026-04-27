<?php

namespace App\Services\LogConverter;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Carbon\Carbon;

/**
 * ログ変換サービス
 * 登録された形式間の変換を管理する
 */
class ConverterService
{
    /** @var array<string, FormatInterface> */
    private array $formats = [];

    public function __construct()
    {
        $this->registerFormat(new HamlabFormat());
        $this->registerFormat(new HamLogFormat());
    }

    /**
     * 形式を登録する
     */
    public function registerFormat(FormatInterface $format): void
    {
        $this->formats[$format->getName()] = $format;
    }

    /**
     * 登録された形式一覧を返す
     *
     * @return array<string, FormatInterface>
     */
    public function getFormats(): array
    {
        return $this->formats;
    }

    /**
     * 指定された形式を返す
     */
    public function getFormat(string $name): ?FormatInterface
    {
        return $this->formats[$name] ?? null;
    }

    /**
     * CSVファイルを読み込んでQsoRecordのコレクションを返す
     *
     * @return Collection<int, QsoRecord>
     */
    public function parseFile(UploadedFile $file, string $formatName): Collection
    {
        $format = $this->getFormat($formatName);
        if (!$format) {
            throw new \InvalidArgumentException("Unknown format: {$formatName}");
        }

        return $format->parse($file);
    }

    /**
     * 日付範囲でフィルタリングする
     *
     * @param Collection<int, QsoRecord> $records
     * @return Collection<int, QsoRecord>
     */
    public function filterByDateRange(Collection $records, ?string $dateFrom, ?string $dateTo): Collection
    {
        return $records->filter(function (QsoRecord $record) use ($dateFrom, $dateTo) {
            if (!$record->date) {
                return true;
            }

            try {
                $date = Carbon::parse($record->date);
            } catch (\Exception) {
                return true;
            }

            if ($dateFrom) {
                $from = Carbon::parse($dateFrom)->startOfDay();
                if ($date->lt($from)) {
                    return false;
                }
            }

            if ($dateTo) {
                $to = Carbon::parse($dateTo)->endOfDay();
                if ($date->gt($to)) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    /**
     * QsoRecordのコレクションをCSV文字列に変換する
     *
     * @param Collection<int, QsoRecord> $records
     */
    public function export(Collection $records, string $formatName): string
    {
        $format = $this->getFormat($formatName);
        if (!$format) {
            throw new \InvalidArgumentException("Unknown format: {$formatName}");
        }

        return $format->export($records);
    }
}
