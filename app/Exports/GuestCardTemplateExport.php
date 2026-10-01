<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class GuestCardTemplateExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles
{
    public function headings(): array
    {
        return [
            'STT',
            'Mã số thẻ',
            'Họ và tên',
            'Đơn vị',
            'Đơn vị viết tắt',
            'Chức danh',
            'Ngày cấp',
            'Khu vực cấp',
            'Nguồn',
        ];
    }

    public function array(): array
    {
        return [
            [
                1,
                'TK-001',
                'Nguyễn Văn An',
                'Công ty Cổ phần Dịch vụ Hàng không',
                'ASGL',
                'Chuyên viên Kỹ thuật',
                '31/12/2026',
                'T1 & T2',
                'Nội bộ',
            ],
            [
                2,
                'TK-002',
                'Trần Thị Bích',
                'Công ty Giao Nhận Quốc Tế',
                'NBA LOG',
                'Nhân viên giao nhận',
                '30/06/2026',
                'Kho NBA',
                'Khách hàng',
            ],
            [
                3,
                'TK-003',
                'Lê Hoàng Long',
                'Công ty TNHH Vận Tải Á Châu',
                'ACTRANS',
                'Lái xe tải',
                '15/08/2026',
                'Ga hàng hóa',
                'Đối tác',
            ],
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1E40AF'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }
}
