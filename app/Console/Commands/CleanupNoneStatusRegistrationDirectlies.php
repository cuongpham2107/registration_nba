<?php

namespace App\Console\Commands;

use App\Models\RegisterDirectly;
use App\Models\RegistrationVehicle;
use Illuminate\Console\Command;

class CleanupNoneStatusRegistrationDirectlies extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:cleanup-none-status-registration-directlies';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Xoá mềm bản ghi đăng ký xe chờ duyệt quá 30 phút và xoá hẳn sau 12 giờ';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // 1. Sau 30 phút: Xoá mềm bản ghi đăng ký xe (chỉ khi tạo từ RegistrationVehicle) có status = none mà chưa chuyển trạng thái
        $softDeleted = RegisterDirectly::where('status', 'none')
            ->where('type', 'vehicle')
            ->whereNotNull('id_registration_vehicle')
            ->where('created_at', '<=', now()->subMinutes(30))
            ->delete();

        // 2. Sau 12 giờ: Xoá hẳn (vĩnh viễn) các bản ghi đăng ký xe (chỉ khi tạo từ RegistrationVehicle) đã quá 12 giờ
        $recordsToForceDelete = RegisterDirectly::onlyTrashed()
            ->where('type', 'vehicle')
            ->whereNotNull('id_registration_vehicle')
            ->where(function ($q) {
                $q->where('created_at', '<=', now()->subHours(12))
                    ->orWhere('deleted_at', '<=', now()->subHours(12));
            })
            ->get();

        foreach ($recordsToForceDelete as $record) {
            if ($record->id_registration_vehicle) {
                RegistrationVehicle::where('id', $record->id_registration_vehicle)->delete();
            }
            $record->forceDelete();
        }

        // 3. Bản ghi khách từ phía Registration (hoặc không phải RegistrationVehicle) quá 24 tiếng tính từ start_date
        $deleted1 = RegisterDirectly::where('status', 'none')
            ->whereNull('id_registration_vehicle')
            ->where('start_date', '<=', now()->subHours(24))
            ->delete();

        $this->info("Đã hoàn tất dọn dẹp đăng ký: Xóa mềm sau 30 phút và xóa hẳn sau 12 giờ cho xe khai thác.");
    }
}
