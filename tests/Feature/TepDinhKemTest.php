<?php

namespace Tests\Feature;

use App\Models\TepDinhKem;
use App\Models\User;
use App\Services\TepDinhKemService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\TaoDuLieuLo;
use Tests\TestCase;

class TepDinhKemTest extends TestCase
{
    use RefreshDatabase, TaoDuLieuLo;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function pdf(string $ten = 'hop-dong.pdf', int $kb = 100): UploadedFile
    {
        return UploadedFile::fake()->create($ten, $kb, 'application/pdf');
    }

    public function test_tai_file_hop_le_luu_ten_ngau_nhien_va_chuyen_trang_thai_sang_nhap(): void
    {
        $this->dangNhap();
        $ct = $this->chungTuCuaLo($this->taoLo(), 'HOP_DONG');

        $this->post(route('chung-tu.tep.store', $ct), ['file' => $this->pdf()])
            ->assertSessionHasNoErrors();

        $tep = TepDinhKem::firstOrFail();
        $this->assertSame('hop-dong.pdf', $tep->ten_goc);
        $this->assertStringNotContainsString('hop-dong', $tep->duong_dan); // tên lưu là UUID
        $this->assertSame(64, strlen($tep->checksum));
        $this->assertSame(1, $tep->phien_ban);
        Storage::disk('local')->assertExists($tep->duong_dan);
        $this->assertSame('nhap', $ct->fresh()->trang_thai->value);
    }

    public function test_tu_choi_file_sai_loai(): void
    {
        $this->dangNhap();
        $ct = $this->chungTuCuaLo($this->taoLo(), 'HOP_DONG');

        $this->post(route('chung-tu.tep.store', $ct), [
            'file' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('tep_dinh_kem', 0);
    }

    public function test_tu_choi_file_qua_10_mb(): void
    {
        $this->dangNhap();
        $ct = $this->chungTuCuaLo($this->taoLo(), 'HOP_DONG');

        $this->post(route('chung-tu.tep.store', $ct), ['file' => $this->pdf('lon.pdf', 10241)])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('tep_dinh_kem', 0);
    }

    public function test_tai_lan_hai_tao_phien_ban_moi_va_chi_mot_ban_hien_hanh(): void
    {
        $this->dangNhap();
        $ct = $this->chungTuCuaLo($this->taoLo(), 'HOP_DONG');

        $this->post(route('chung-tu.tep.store', $ct), ['file' => $this->pdf('v1.pdf')]);
        $this->post(route('chung-tu.tep.store', $ct), ['file' => $this->pdf('v2.pdf')]);

        $this->assertSame(2, $ct->tepDinhKem()->count());
        $this->assertSame(1, $ct->tepHienHanh()->count());
        $this->assertSame('v2.pdf', $ct->tepHienHanh()->first()->ten_goc);
        $this->assertSame(2, $ct->tepHienHanh()->first()->phien_ban);
    }

    public function test_khong_tai_duoc_vao_lo_da_khoa(): void
    {
        $this->dangNhap();
        $lo = $this->taoLo();
        $lo->forceFill(['khoa_luc' => now()])->save();

        $this->post(route('chung-tu.tep.store', $this->chungTuCuaLo($lo, 'HOP_DONG')), ['file' => $this->pdf()])
            ->assertForbidden();

        $this->assertDatabaseCount('tep_dinh_kem', 0);
    }

    public function test_khong_tai_duoc_vao_chung_tu_khong_ap_dung(): void
    {
        $this->dangNhap();
        $ct = $this->chungTuCuaLo($this->taoLo(), 'CO');
        $ct->forceFill(['trang_thai' => 'khong_ap_dung'])->save();

        $this->post(route('chung-tu.tep.store', $ct), ['file' => $this->pdf()])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('tep_dinh_kem', 0);
    }

    public function test_dang_nhap_moi_xem_va_tai_duoc_file(): void
    {
        $this->dangNhap();
        $ct = $this->chungTuCuaLo($this->taoLo(), 'HOP_DONG');
        $tep = app(TepDinhKemService::class)->luu($ct, $this->pdf(), User::first());

        $this->get(route('tep.xem', $tep))->assertOk();
        $this->get(route('tep.tai', $tep))->assertDownload('hop-dong.pdf');
    }

    public function test_chua_dang_nhap_bi_chuyen_sang_trang_dang_nhap(): void
    {
        $ct = $this->chungTuCuaLo($this->taoLo(), 'HOP_DONG');
        $tep = app(TepDinhKemService::class)->luu($ct, $this->pdf(), User::first());

        $this->get(route('tep.xem', $tep))->assertRedirect(route('login'));
        $this->get(route('tep.tai', $tep))->assertRedirect(route('login'));
        $this->post(route('chung-tu.tep.store', $ct), ['file' => $this->pdf()])->assertRedirect(route('login'));
    }
}