<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TepDinhKemService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\TaoDuLieuLo;
use Tests\TestCase;

class ChungTuTest extends TestCase
{
    use RefreshDatabase, TaoDuLieuLo;

    public function test_khong_ap_dung_bat_buoc_phai_co_ly_do_roi_ap_dung_lai_duoc(): void
    {
        $this->dangNhap();
        $ct = $this->chungTuCuaLo($this->taoLo(), 'CO');

        $this->patch(route('chung-tu.khong-ap-dung', $ct), ['ly_do' => ''])->assertSessionHasErrors('ly_do');
        $this->assertSame('thieu', $ct->fresh()->trang_thai->value);

        $this->patch(route('chung-tu.khong-ap-dung', $ct), ['ly_do' => 'Lô này không cần C/O'])
            ->assertSessionHasNoErrors();
        $ct->refresh();
        $this->assertSame('khong_ap_dung', $ct->trang_thai->value);
        $this->assertSame('Lô này không cần C/O', $ct->ly_do_khong_ap_dung);

        $this->patch(route('chung-tu.ap-dung-lai', $ct));
        $ct->refresh();
        $this->assertSame('thieu', $ct->trang_thai->value);
        $this->assertNull($ct->ly_do_khong_ap_dung);
    }

    public function test_khong_danh_dau_khong_ap_dung_khi_chung_tu_da_co_file(): void
    {
        Storage::fake('local');
        $this->dangNhap();
        $ct = $this->chungTuCuaLo($this->taoLo(), 'HOP_DONG');
        app(TepDinhKemService::class)->luu($ct, UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), User::first());

        $this->patch(route('chung-tu.khong-ap-dung', $ct), ['ly_do' => 'Thử đánh dấu không áp dụng'])
            ->assertSessionHasErrors('ly_do');

        $this->assertSame('nhap', $ct->fresh()->trang_thai->value);
    }

    public function test_them_chung_tu_ngoai_mau_cho_phep_trung_loai_va_khong_bat_buoc(): void
    {
        $this->dangNhap();
        $lo = $this->taoLo();
        $loai = $this->loaiChungTu('TO_KHAI', 'Tờ khai hải quan');

        $this->post(route('lo-hang.chung-tu.store', $lo), ['loai_chung_tu_id' => $loai->id, 'ghi_chu' => 'Tờ khai 1'])
            ->assertSessionHasNoErrors();
        $this->post(route('lo-hang.chung-tu.store', $lo), ['loai_chung_tu_id' => $loai->id, 'ghi_chu' => 'Tờ khai 2'])
            ->assertSessionHasNoErrors();

        $moi = $lo->chungTu()->where('loai_chung_tu_id', $loai->id)->get();
        $this->assertCount(2, $moi);
        $this->assertSame(0, $moi->where('bat_buoc', true)->count());
        $this->assertSame(5, $lo->chungTu()->count()); // 3 dòng của mẫu + 2 dòng ngoài mẫu
    }

    public function test_khong_them_duoc_chung_tu_vao_lo_da_khoa(): void
    {
        $this->dangNhap();
        $lo = $this->taoLo();
        $loai = $this->loaiChungTu('TO_KHAI', 'Tờ khai hải quan');
        $lo->forceFill(['khoa_luc' => now()])->save();

        $this->post(route('lo-hang.chung-tu.store', $lo), ['loai_chung_tu_id' => $loai->id])
            ->assertSessionHasErrors('chung_tu');

        $this->assertSame(3, $lo->chungTu()->count());
    }

    public function test_cap_nhat_ban_goc(): void
    {
        $this->dangNhap();
        $ct = $this->chungTuCuaLo($this->taoLo(), 'HOP_DONG');

        $this->patch(route('chung-tu.ban-goc', $ct), [
            'co_ban_goc' => true,
            'trang_thai_ban_goc' => 'da_gui',
            'vi_tri_ban_giay' => 'Tủ A2',
        ])->assertSessionHasNoErrors();

        $ct->refresh();
        $this->assertTrue($ct->co_ban_goc);
        $this->assertSame('da_gui', $ct->trang_thai_ban_goc->value ?? $ct->trang_thai_ban_goc);
        $this->assertSame('Tủ A2', $ct->vi_tri_ban_giay);

        // Bỏ tích "có bản gốc" thì trạng thái và vị trí được xóa
        $this->patch(route('chung-tu.ban-goc', $ct), ['co_ban_goc' => false]);
        $ct->refresh();
        $this->assertFalse($ct->co_ban_goc);
        $this->assertNull($ct->vi_tri_ban_giay);
    }

    public function test_xoa_chung_tu_la_xoa_mem_va_bi_chan_khi_da_co_file(): void
    {
        Storage::fake('local');
        $this->dangNhap();
        $lo = $this->taoLo();
        $trong = $this->chungTuCuaLo($lo, 'CO');
        $coFile = $this->chungTuCuaLo($lo, 'HOP_DONG');
        app(TepDinhKemService::class)->luu($coFile, UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), User::first());

        $this->delete(route('chung-tu.destroy', $trong));
        $this->assertSoftDeleted('chung_tu', ['id' => $trong->id]);

        $this->delete(route('chung-tu.destroy', $coFile))->assertSessionHasErrors('chung_tu');
        $this->assertNotSoftDeleted('chung_tu', ['id' => $coFile->id]);
    }
        public function test_luu_thong_tin_chung_tu(): void
    {
        $this->dangNhap();
        $ct = $this->chungTuCuaLo($this->taoLo(), 'HOP_DONG');

        $this->patch(route('chung-tu.thong-tin', $ct), [
            'so_chung_tu' => 'HD-2026-009',
            'ngay_phat_hanh' => '2026-12-01',
            'ben_phat_hanh' => 'Công ty ABC',
            'han_nop' => '2026-12-10',
            'ngay_het_han' => '2027-12-01',
            'ghi_chu' => 'Bản scan màu',
        ])->assertSessionHasNoErrors();

        $ct->refresh();
        $this->assertSame('HD-2026-009', $ct->so_chung_tu);
        $this->assertSame('Công ty ABC', $ct->ben_phat_hanh);
        $this->assertSame('Bản scan màu', $ct->ghi_chu);

        // Gửi rỗng thì xóa về trống
        $this->patch(route('chung-tu.thong-tin', $ct), ['so_chung_tu' => '']);
        $this->assertNull($ct->fresh()->so_chung_tu);
    }

    public function test_ngay_het_han_khong_duoc_truoc_ngay_phat_hanh(): void
    {
        $this->dangNhap();
        $ct = $this->chungTuCuaLo($this->taoLo(), 'HOP_DONG');

        $this->patch(route('chung-tu.thong-tin', $ct), [
            'ngay_phat_hanh' => '2026-12-10',
            'ngay_het_han' => '2026-12-01',
        ])->assertSessionHasErrors('ngay_het_han');
    }

    public function test_khong_nhap_thong_tin_khi_lo_da_khoa(): void
    {
        $this->dangNhap();
        $lo = $this->taoLo();
        $ct = $this->chungTuCuaLo($lo, 'HOP_DONG');
        $lo->forceFill(['khoa_luc' => now()])->save();

        $this->patch(route('chung-tu.thong-tin', $ct), ['so_chung_tu' => 'X-1'])
            ->assertSessionHasErrors('chung_tu');

        $this->assertNull($ct->fresh()->so_chung_tu);
    }
}