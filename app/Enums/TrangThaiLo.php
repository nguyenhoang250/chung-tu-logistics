<?php

namespace App\Enums;

enum TrangThaiLo: string
{
    case MoiNhan = 'moi_nhan';
    case DangLamChungTu = 'dang_lam_chung_tu';
    case DaKhaiHaiQuan = 'da_khai_hai_quan';
    case ThongQuan = 'thong_quan';
    case HoanTat = 'hoan_tat';

    public static function thuTu(): array
    {
        return [self::MoiNhan, self::DangLamChungTu, self::DaKhaiHaiQuan, self::ThongQuan, self::HoanTat];
    }

    public function viTri(): int
    {
        return array_search($this, self::thuTu(), true);
    }

    public function tiepTheo(): ?self
    {
        return self::thuTu()[$this->viTri() + 1] ?? null;
    }

    public function truoc(): ?self
    {
        $i = $this->viTri() - 1;

        return $i >= 0 ? self::thuTu()[$i] : null;
    }

    public function nhan(): string
    {
        return match ($this) {
            self::MoiNhan => 'Mới nhận',
            self::DangLamChungTu => 'Đang làm chứng từ',
            self::DaKhaiHaiQuan => 'Đã khai hải quan',
            self::ThongQuan => 'Thông quan',
            self::HoanTat => 'Hoàn tất',
        };
    }
}