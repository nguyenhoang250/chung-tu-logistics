<?php

namespace Tests\Feature\Concerns;

use App\Models\ChungTu;
use App\Models\KhachHang;
use App\Models\LoaiChungTu;
use App\Models\LoHang;
use App\Models\MauChecklist;
use App\Models\User;
use App\Services\LoHangService;

trait TaoDuLieuLo
{
    protected function dangNhap(): User
    {
        $u = User::first() ?? User::factory()->create();
        $this->actingAs($u);

        return $u;
    }

    protected function loaiChungTu(string $ma, string $ten): LoaiChungTu
    {
        return LoaiChungTu::where('ma', $ma)->first()
            ?? LoaiChungTu::forceCreate(['ma' => $ma, 'ten' => $ten, 'thu_tu' => 1, 'dang_su_dung' => true]);
    }

    // Mẫu đường biển: Hợp đồng (bắt buộc), B/L (bắt buộc), C/O (không bắt buộc)
    // Mẫu hàng không: Hợp đồng (bắt buộc), Air Waybill (bắt buộc)
    protected function taoMau(string $loaiLo = 'nhap', string $phuongThuc = 'bien'): MauChecklist
    {
        $co = MauChecklist::where('loai_lo', $loaiLo)->where('phuong_thuc_van_chuyen', $phuongThuc)->first();
        if ($co) {
            return $co;
        }

        $mau = MauChecklist::forceCreate([
            'ten' => "Mẫu $loaiLo $phuongThuc",
            'loai_lo' => $loaiLo,
            'phuong_thuc_van_chuyen' => $phuongThuc,
            'mac_dinh' => true,
            'dang_su_dung' => true,
        ]);

        $dong = $phuongThuc === 'bien'
            ? [['HOP_DONG', 'Hợp đồng mua bán', true], ['BL', 'Bill of Lading', true], ['CO', 'Certificate of Origin', false]]
            : [['HOP_DONG', 'Hợp đồng mua bán', true], ['AWB', 'Air Waybill', true]];

        foreach ($dong as $i => [$ma, $ten, $batBuoc]) {
            $mau->chiTiet()->forceCreate([
                'loai_chung_tu_id' => $this->loaiChungTu($ma, $ten)->id,
                'bat_buoc' => $batBuoc,
                'thu_tu' => $i + 1,
            ]);
        }

        return $mau;
    }

    protected function taoKhachHang(string $ma = 'KH001', string $ten = 'Công ty ABC'): KhachHang
    {
        return KhachHang::where('ma_khach_hang', $ma)->first()
            ?? KhachHang::forceCreate(['ma_khach_hang' => $ma, 'ten' => $ten]);
    }

    protected function taoLo(string $loaiLo = 'nhap', string $phuongThuc = 'bien', ?KhachHang $khach = null): LoHang
    {
        $this->taoMau($loaiLo, $phuongThuc);
        $khach ??= $this->taoKhachHang();
        $nguoi = User::first() ?? User::factory()->create();

        return app(LoHangService::class)->tao([
            'khach_hang_id' => $khach->id,
            'loai_lo' => $loaiLo,
            'phuong_thuc_van_chuyen' => $phuongThuc,
        ], $nguoi);
    }

    protected function chungTuCuaLo(LoHang $lo, string $ma): ChungTu
    {
        return $lo->chungTu()->whereHas('loaiChungTu', fn ($q) => $q->where('ma', $ma))->firstOrFail();
    }

    protected function dayDenThongQuan(LoHang $lo): LoHang
    {
        $sv = app(LoHangService::class);

        foreach (['dang_lam_chung_tu', 'da_khai_hai_quan', 'thong_quan'] as $buoc) {
            $lo = $sv->chuyenTrangThai($lo, $buoc);
        }

        return $lo;
    }
}