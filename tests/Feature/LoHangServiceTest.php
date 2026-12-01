<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LoHangService;
use App\Services\TepDinhKemService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Concerns\TaoDuLieuLo;
use Tests\TestCase;

class LoHangServiceTest extends TestCase
{
    use RefreshDatabase, TaoDuLieuLo;

    public function test_tao_lo_sinh_checklist_theo_mau(): void
    {
        $lo = $this->taoLo();

        $this->assertSame(3, $lo->chungTu()->count());
        $this->assertSame(2, $lo->chungTu()->where('bat_buoc', true)->count());
        $this->assertSame(0, $lo->chungTu()->where('trang_thai', '!=', 'thieu')->count());
    }

    public function test_tao_lo_that_bai_khi_chua_co_mau_checklist(): void
    {
        $u = User::factory()->create();
        $kh = $this->taoKhachHang();

        $this->expectException(ValidationException::class);

        app(LoHangService::class)->tao([
            'khach_hang_id' => $kh->id,
            'loai_lo' => 'xuat',
            'phuong_thuc_van_chuyen' => 'hang_khong',
        ], $u);
    }

    public function test_so_ho_so_tang_dan_va_khong_dung_lai_so_cua_lo_da_xoa(): void
    {
        $a = $this->taoLo();
        $this->assertSame('LH-' . now()->year . '-00001', $a->so_ho_so);

        $a->delete();
        $b = $this->taoLo();

        $this->assertSame('LH-' . now()->year . '-00002', $b->so_ho_so);
    }

    public function test_doi_phuong_thuc_sinh_lai_checklist_va_giu_dong_da_chinh_sua(): void
    {
        $this->taoMau('nhap', 'hang_khong');
        $lo = $this->taoLo();
        $this->chungTuCuaLo($lo, 'HOP_DONG')->forceFill(['ghi_chu' => 'giu lai'])->save();

        app(LoHangService::class)->capNhat($lo, [
            'khach_hang_id' => $lo->khach_hang_id,
            'loai_lo' => 'nhap',
            'phuong_thuc_van_chuyen' => 'hang_khong',
        ], User::first());

        $ma = $lo->chungTu()->with('loaiChungTu')->get()->pluck('loaiChungTu.ma')->sort()->values()->all();

        $this->assertSame(['AWB', 'HOP_DONG'], $ma);
        $this->assertSame('giu lai', $this->chungTuCuaLo($lo, 'HOP_DONG')->ghi_chu);
    }

    public function test_khong_doi_duoc_phuong_thuc_khi_lo_da_co_file(): void
    {
        Storage::fake('local');
        $lo = $this->taoLo();

        app(TepDinhKemService::class)->luu(
            $this->chungTuCuaLo($lo, 'HOP_DONG'),
            UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
            User::first(),
        );

        try {
            app(LoHangService::class)->capNhat($lo, [
                'khach_hang_id' => $lo->khach_hang_id,
                'loai_lo' => 'nhap',
                'phuong_thuc_van_chuyen' => 'hang_khong',
            ], User::first());
            $this->fail('Phải bị chặn vì lô đã có file.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('phuong_thuc_van_chuyen', $e->errors());
        }

        $this->assertSame('bien', $lo->fresh()->phuong_thuc_van_chuyen->value);
    }

    public function test_khong_chuyen_trang_thai_nhay_coc(): void
    {
        $lo = $this->taoLo();

        $this->expectException(ValidationException::class);

        app(LoHangService::class)->chuyenTrangThai($lo, 'hoan_tat');
    }

    public function test_chan_hoan_tat_khi_thieu_chung_tu_bat_buoc_va_bao_dung_ten(): void
    {
        $lo = $this->dayDenThongQuan($this->taoLo());

        try {
            app(LoHangService::class)->chuyenTrangThai($lo, 'hoan_tat');
            $this->fail('Phải bị chặn vì còn thiếu chứng từ bắt buộc.');
        } catch (ValidationException $e) {
            $thongBao = $e->errors()['trang_thai'][0];
            $this->assertStringContainsString('Bill of Lading', $thongBao);
            $this->assertStringContainsString('Hợp đồng mua bán', $thongBao);
            $this->assertStringNotContainsString('Certificate of Origin', $thongBao); // C/O không bắt buộc
        }

        $this->assertNull($lo->fresh()->khoa_luc);
    }

    public function test_hoan_tat_khoa_lo_va_giu_ngay_thong_quan(): void
    {
        $lo = $this->dayDenThongQuan($this->taoLo());
        $lo->chungTu()->where('bat_buoc', true)->update(['trang_thai' => 'nhap']);

        $lo = app(LoHangService::class)->chuyenTrangThai($lo, 'hoan_tat');

        $this->assertSame('hoan_tat', $lo->trang_thai->value);
        $this->assertNotNull($lo->khoa_luc);
        $this->assertSame(now()->toDateString(), $lo->ngay_hoan_tat->toDateString());
        $this->assertSame(now()->toDateString(), $lo->ngay_thong_quan->toDateString());

        try {
            app(LoHangService::class)->chuyenTrangThai($lo, 'thong_quan');
            $this->fail('Lô đã khóa thì không chuyển được nữa.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('trang_thai', $e->errors());
        }
    }

    public function test_chung_tu_khong_ap_dung_khong_tinh_vao_chung_tu_bat_buoc(): void
    {
        $lo = $this->dayDenThongQuan($this->taoLo());
        $this->chungTuCuaLo($lo, 'HOP_DONG')->forceFill(['trang_thai' => 'nhap'])->save();
        $this->chungTuCuaLo($lo, 'BL')->forceFill([
            'trang_thai' => 'khong_ap_dung',
            'ly_do_khong_ap_dung' => 'Lô này không có B/L',
        ])->save();

        $lo = app(LoHangService::class)->chuyenTrangThai($lo, 'hoan_tat');

        $this->assertSame('hoan_tat', $lo->trang_thai->value);
    }

    public function test_lui_khoi_thong_quan_thi_xoa_ngay_thong_quan(): void
    {
        $lo = $this->dayDenThongQuan($this->taoLo());
        $this->assertNotNull($lo->ngay_thong_quan);

        $lo = app(LoHangService::class)->chuyenTrangThai($lo, 'da_khai_hai_quan');

        $this->assertNull($lo->ngay_thong_quan);
    }
}