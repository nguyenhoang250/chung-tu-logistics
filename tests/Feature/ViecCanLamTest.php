<?php

namespace Tests\Feature;

use App\Services\LoHangService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Concerns\TaoDuLieuLo;
use Tests\TestCase;

class ViecCanLamTest extends TestCase
{
    use RefreshDatabase, TaoDuLieuLo;

    public function test_trang_chu_liet_ke_lo_thieu_chung_tu_kem_ten_chung_tu(): void
    {
        $this->dangNhap();
        $lo = $this->taoLo();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p
                ->component('Dashboard')
                ->has('thieuChungTu', 1, fn (Assert $d) => $d
                    ->where('so_ho_so', $lo->so_ho_so)
                    ->has('thieu', 2) // Hợp đồng và B/L, không có C/O vì không bắt buộc
                    ->etc()));
    }

    public function test_chung_tu_da_co_hoac_khong_ap_dung_thi_het_bi_liet_ke_thieu(): void
    {
        $this->dangNhap();
        $lo = $this->taoLo();
        $this->chungTuCuaLo($lo, 'HOP_DONG')->forceFill(['trang_thai' => 'nhap'])->save();
        $this->chungTuCuaLo($lo, 'BL')->forceFill(['trang_thai' => 'khong_ap_dung'])->save();

        $this->get(route('dashboard'))
            ->assertInertia(fn (Assert $p) => $p->has('thieuChungTu', 0));
    }

    public function test_lo_hoan_tat_khong_xuat_hien_nua(): void
    {
        $this->dangNhap();
        $lo = $this->dayDenThongQuan($this->taoLo());
        $lo->chungTu()->where('bat_buoc', true)->update(['trang_thai' => 'nhap']);
        $lo->forceFill(['han_xu_ly' => now()->subDay()->toDateString()])->save();
        app(LoHangService::class)->chuyenTrangThai($lo, 'hoan_tat');

        $this->get(route('dashboard'))
            ->assertInertia(fn (Assert $p) => $p->has('thieuChungTu', 0)->has('sapToiHan', 0));
    }

    public function test_lo_qua_han_hien_o_khoi_sap_toi_han_con_lo_xa_han_thi_khong(): void
    {
        $this->dangNhap();
        $quaHan = $this->taoLo();
        $xaHan = $this->taoLo();
        $quaHan->forceFill(['han_xu_ly' => now()->subDay()->toDateString()])->save();
        $xaHan->forceFill(['han_xu_ly' => now()->addDays(10)->toDateString()])->save();

        $this->get(route('dashboard'))
            ->assertInertia(fn (Assert $p) => $p
                ->has('sapToiHan', 1, fn (Assert $d) => $d->where('so_ho_so', $quaHan->so_ho_so)->etc()));
    }

    public function test_chua_dang_nhap_khong_vao_duoc_trang_chu(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_chuyen_hoan_tat_qua_http_bao_loi_tieng_viet_neu_thieu_chung_tu(): void
    {
        $this->dangNhap();
        $lo = $this->dayDenThongQuan($this->taoLo());

        $this->patch(route('lo-hang.trang-thai', $lo), ['trang_thai' => 'hoan_tat'])
            ->assertSessionHasErrors('trang_thai');

        $this->assertStringContainsString('Bill of Lading', session('errors')->first('trang_thai'));
        $this->assertSame('thong_quan', $lo->fresh()->trang_thai->value);
    }
}