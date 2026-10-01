<?php

namespace App\Filament\Resources\GuestCardResource\Pages;

use App\Filament\Resources\GuestCardResource;
use App\Models\GuestCard;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\HtmlString;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ListGuestCards extends ListRecords
{
    protected static string $resource = GuestCardResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('import')
                ->label('Import danh sách thẻ khách')
                ->modalHeading('Import thẻ khách từ file Excel')
                ->modalDescription(new HtmlString('File Excel phải đúng định dạng theo mẫu. Vui lòng tải về mẫu trước khi import. <br><a href="/template_the_khach.xlsx" download class="text-primary-600 hover:underline font-semibold">📥 Tải file mẫu tại đây</a>'))
                ->icon('heroicon-s-arrow-up-on-square')
                ->color('success')
                ->modalSubmitActionLabel('Import dữ liệu')
                ->form([
                    FileUpload::make('file')
                        ->label('Chọn file Excel')
                        ->disk('public')
                        ->preserveFilenames()
                        ->required(),
                ])
                ->action(function (array $data) {
                    try {
                        $file = $data['file'];
                        $filePath = storage_path('app/public/' . $file);

                        if (!file_exists($filePath)) {
                            throw new \Exception('Không tìm thấy file tải lên');
                        }

                        // Đọc file Excel
                        $spreadsheet = IOFactory::load($filePath);
                        $worksheet = $spreadsheet->getActiveSheet();
                        $rows = $worksheet->toArray();

                        // Bỏ qua dòng header (dòng đầu tiên)
                        array_shift($rows);

                        $createdCount = 0;
                        $updatedCount = 0;

                        foreach ($rows as $index => $row) {
                            // Bỏ qua dòng trống
                            if (empty(array_filter($row))) {
                                continue;
                            }

                            $stt = !empty($row[0]) && is_numeric($row[0]) ? (int)$row[0] : ($index + 1);
                            $cardNumber = !empty($row[1]) ? trim((string)$row[1]) : '';
                            $fullName = !empty($row[2]) ? trim((string)$row[2]) : '';
                            $unit = !empty($row[3]) ? trim((string)$row[3]) : null;
                            $unitAbbr = !empty($row[4]) ? trim((string)$row[4]) : null;
                            $title = !empty($row[5]) ? trim((string)$row[5]) : null;
                            $rawIssuedAt = !empty($row[6]) ? trim((string)$row[6]) : null;
                            $issueArea = !empty($row[7]) ? trim((string)$row[7]) : null;
                            $sourceSection = !empty($row[8]) ? trim((string)$row[8]) : null;

                            if (empty($cardNumber) && empty($fullName)) {
                                continue;
                            }

                            $issuedAt = null;
                            if (!empty($rawIssuedAt)) {
                                try {
                                    if (preg_match('/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})$/', $rawIssuedAt, $matches)) {
                                        $issuedAt = sprintf('%04d-%02d-%02d', $matches[3], $matches[2], $matches[1]);
                                    } else {
                                        $issuedAt = Carbon::parse($rawIssuedAt)->format('Y-m-d');
                                    }
                                } catch (\Throwable $e) {
                                    $issuedAt = null;
                                }
                            }

                            $cardData = [
                                'stt' => $stt,
                                'card_number' => $cardNumber ?: null,
                                'full_name' => $fullName ?: null,
                                'unit' => $unit,
                                'unit_abbr' => $unitAbbr,
                                'title' => $title,
                                'issued_at' => $issuedAt,
                                'issue_area' => $issueArea,
                                'source_section' => $sourceSection,
                            ];

                            if (!empty($cardNumber)) {
                                $guestCard = GuestCard::updateOrCreate(
                                    ['card_number' => $cardNumber],
                                    $cardData
                                );

                                if ($guestCard->wasRecentlyCreated) {
                                    $createdCount++;
                                } else {
                                    $updatedCount++;
                                }
                            } else {
                                GuestCard::create($cardData);
                                $createdCount++;
                            }
                        }

                        // Xóa file sau khi xử lý xong
                        if (file_exists($filePath)) {
                            @unlink($filePath);
                        }

                        if ($createdCount === 0 && $updatedCount === 0) {
                            Notification::make()
                                ->title('Không có dữ liệu')
                                ->warning()
                                ->body('Không tìm thấy dòng dữ liệu hợp lệ nào trong file Excel')
                                ->send();
                            return;
                        }

                        Notification::make()
                            ->title('Import thành công')
                            ->success()
                            ->body("Đã thêm {$createdCount} và cập nhật {$updatedCount} thẻ khách")
                            ->send();

                    } catch (\Exception $e) {
                        Notification::make()
                            ->title('Import thất bại')
                            ->danger()
                            ->body('Lỗi: ' . $e->getMessage())
                            ->send();
                    }
                }),

            Actions\CreateAction::make()
                ->modal()
                ->modalHeading('Thêm thẻ khách mới')
                ->modalDescription('Nhập thông tin thẻ khách mới'),
        ];
    }
}
