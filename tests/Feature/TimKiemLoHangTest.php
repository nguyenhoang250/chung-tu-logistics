<?php

namespace Tests\Feature;

use App\Services\LoHangService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Concerns\TaoDuLieuLo;
use Tests\TestCase;

class TimKiemLoHangTest extends TestCase
{
    use RefreshDatabase, TaoDuLieuLo;

    private function soLo(array $loc, int $mong): void
    {
        $this->get(route('lo-hang.index', $loc))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('LoHang/Index')->has('loHang.data', $mong));
    }

    public function test_tim_theo_so_ho_so(): void
    {
        $this->dangNhap();
        $this->taoLo();
        $this->taoLo();

        $this->soLo([], 2);
        $this->soLo(['q' => '00002'], 1);
    }

    public function test_tim_theo_booking_mbl_hbl(): void
    {
        $this->dangNhap();
        $a = $this->taoLo();
        $b = $this->taoLo();
        $a->forceFill(['so_booking' => 'BK-1111'])->save();
        $b->forceFill(['so_mbl' => 'MBL-2222', 'so_hbl' => 'HBL-3333'])->save();

        $this->soLo(['q' => 'BK-1111'], 1);
        $this->soLo(['q' => 'MBL-2222'], 1);
        $this->soLo(['q' => 'HBL-3333'], 1);
    }

    public function test_tim_theo_ten_khach_hang(): void
    {
        $this->dangNhap();
        $abc = $this->taoKhachHang('KH001', 'Công ty ABC');
        $xyz = $this->taoKhachHang('KH002', 'Công ty XYZ');
        $this->taoLo('nhap', 'bien', $abc);
        $this->taoLo('nhap', 'bien', $xyz);

        $this->soLo(['q' => 'XYZ'], 1);
        $this->soLo(['khach_hang_id' => $abc->id], 1);
    }

    public function test_tim_theo_so_chung_tu(): void
    {
        $this->dangNhap();
        $a = $this->taoLo();
        $this->taoLo();
        $this->chungTuCuaLo($a, 'HOP_DONG')->forceFill(['so_chung_tu' => 'HD-777'])->save();

        $this->soLo(['q' => 'HD-777'], 1);
        $this->soLo(['q' => 'khong-co-so-nay'], 0);
    }

    public function test_loc_theo_trang_thai_va_loai_lo(): void
    {
        $this->dangNhap();
        $a = $this->taoLo();
        $this->taoLo();
        $this->taoLo('xuat', 'bien');
        app(LoHangService::class)->chuyenTrangThai($a, 'dang_lam_chung_tu');

        $this->soLo(['trang_thai' => 'dang_lam_chung_tu'], 1);
        $this->soLo(['trang_thai' => 'moi_nhan'], 2);
        $this->soLo(['loai_lo' => 'xuat'], 1);
        $this->soLo(['loai_lo' => 'nhap', 'trang_thai' => 'moi_nhan'], 1);
    }

    public function test_loc_theo_khoang_ngay_va_bao_loi_khi_sai_thu_tu(): void
    {
        $this->dangNhap();
        $this->taoLo();

        $this->soLo(['tu_ngay' => now()->toDateString(), 'den_ngay' => now()->toDateString()], 1);
        $this->soLo(['tu_ngay' => now()->addDay()->toDateString()], 0);

        $this->get(route('lo-hang.index', [
            'tu_ngay' => now()->toDateString(),
            'den_ngay' => now()->subDays(5)->toDateString(),
        ]))->assertSessionHasErrors('den_ngay');
    }
}