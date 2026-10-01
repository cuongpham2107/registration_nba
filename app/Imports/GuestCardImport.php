<?php

namespace App\Imports;

use App\Models\GuestCard;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class GuestCardImport implements ToCollection, WithHeadingRow
{
    public int $createdCount = 0;
    public int $updatedCount = 0;

    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            // Hỗ trợ cả key tiếng Việt slug, không dấu, và tiếng Anh
            $cardNumber = trim((string)($row['ma_so_the'] ?? $row['card_number'] ?? $row['ma_the'] ?? $row['so_the'] ?? ''));
            $fullName = trim((string)($row['ho_va_ten'] ?? $row['full_name'] ?? $row['ho_ten'] ?? $row['ten'] ?? ''));

            if (empty($cardNumber) && empty($fullName)) {
                continue;
            }

            $rawIssuedAt = $row['ngay_cap'] ?? $row['issued_at'] ?? $row['ngay_het_han'] ?? $row['het_han'] ?? null;
            $issuedAt = null;

            if (!empty($rawIssuedAt)) {
                try {
                    if (is_numeric($rawIssuedAt)) {
                        $issuedAt = ExcelDate::excelToDateTimeObject($rawIssuedAt)->format('Y-m-d');
                    } else {
                        $rawDate = trim((string)$rawIssuedAt);
                        if (preg_match('/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})$/', $rawDate, $matches)) {
                            $issuedAt = sprintf('%04d-%02d-%02d', $matches[3], $matches[2], $matches[1]);
                        } else {
                            $issuedAt = Carbon::parse($rawDate)->format('Y-m-d');
                        }
                    }
                } catch (\Throwable $e) {
                    $issuedAt = null;
                }
            }

            $stt = $row['stt'] ?? ($index + 1);

            $cardData = [
                'stt' => is_numeric($stt) ? (int)$stt : ($index + 1),
                'card_number' => $cardNumber ?: null,
                'full_name' => $fullName ?: null,
                'unit' => !empty($row['don_vi']) ? trim((string)$row['don_vi']) : (!empty($row['unit']) ? trim((string)$row['unit']) : null),
                'unit_abbr' => !empty($row['don_vi_viet_tat']) ? trim((string)$row['don_vi_viet_tat']) : (!empty($row['unit_abbr']) ? trim((string)$row['unit_abbr']) : (!empty($row['dv_viet_tat']) ? trim((string)$row['dv_viet_tat']) : null)),
                'title' => !empty($row['chuc_danh']) ? trim((string)$row['chuc_danh']) : (!empty($row['title']) ? trim((string)$row['title']) : (!empty($row['chuc_vu']) ? trim((string)$row['chuc_vu']) : null)),
                'issued_at' => $issuedAt,
                'issue_area' => !empty($row['khu_vuc_cap']) ? trim((string)$row['khu_vuc_cap']) : (!empty($row['issue_area']) ? trim((string)$row['issue_area']) : (!empty($row['khu_vuc']) ? trim((string)$row['khu_vuc']) : null)),
                'source_section' => !empty($row['nguon']) ? trim((string)$row['nguon']) : (!empty($row['source_section']) ? trim((string)$row['source_section']) : null),
            ];

            if (!empty($cardNumber)) {
                $guestCard = GuestCard::updateOrCreate(
                    ['card_number' => $cardNumber],
                    $cardData
                );

                if ($guestCard->wasRecentlyCreated) {
                    $this->createdCount++;
                } else {
                    $this->updatedCount++;
                }
            } else {
                GuestCard::create($cardData);
                $this->createdCount++;
            }
        }
    }
}
