<?php

namespace App\Services;

use App\Enums\TrangThaiChungTu;
use App\Enums\TrangThaiLo;
use App\Models\ChungTu;
use App\Models\LoHang;
use App\Models\MauChecklist;
use App\Models\TepDinhKem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoHangService
{
    public function tao(array $duLieu, User $nguoiTao): LoHang
    {
        $mau = $this->timMau($duLieu['loai_lo'], $duLieu['phuong_thuc_van_chuyen']);

        return DB::transaction(function () use ($duLieu, $nguoiTao, $mau) {
            $lo = new LoHang($duLieu);
            $lo->so_ho_so = $this->sinhSoHoSo();
            $lo->nguoi_tao_id = $nguoiTao->id;
            $lo->save();

            // Cờ bat_buoc được sao chép từ mẫu lúc này, đổi mẫu sau không ảnh hưởng lô cũ
            $lo->chungTu()->createMany($this->dongTuMau($mau, $nguoiTao));

            return $lo;
        });
    }

    // Đổi loại lô hoặc phương thức thì checklist phải đổi theo, nên chỉ cho đổi khi chưa có file
    public function capNhat(LoHang $lo, array $duLieu, User $nguoi): LoHang
    {
        $loaiMoi = $duLieu['loai_lo'] ?? $lo->loai_lo->value;
        $ptMoi = $duLieu['phuong_thuc_van_chuyen'] ?? $lo->phuong_thuc_van_chuyen->value;
        $doiPhuongThuc = $ptMoi !== $lo->phuong_thuc_van_chuyen->value;
        $doiMau = $doiPhuongThuc || $loaiMoi !== $lo->loai_lo->value;

        if (! $doiMau) {
            $lo->update($duLieu);

            return $lo;
        }

        if ($this->daCoFile($lo)) {
            throw ValidationException::withMessages([
                ($doiPhuongThuc ? 'phuong_thuc_van_chuyen' : 'loai_lo')
                    => 'Lô đã có file, không đổi được loại lô hoặc phương thức vận chuyển.',
            ]);
        }

        $mau = $this->timMau($loaiMoi, $ptMoi);

        return DB::transaction(function () use ($lo, $duLieu, $mau, $nguoi) {
            $lo->update($duLieu);

            // Dòng chưa ai đụng tới thì bỏ để sinh lại theo mẫu mới.
            // Dòng đã có thao tác (không áp dụng, bản gốc, ghi chú, số chứng từ...) thì giữ.
            $daGiu = [];
            foreach ($lo->chungTu()->get() as $ct) {
                if ($this->daDuocChinhSua($ct)) {
                    $daGiu[] = $ct->loai_chung_tu_id;
                } else {
                    $ct->delete();
                }
            }

            $lo->chungTu()->createMany($this->dongTuMau($mau, $nguoi, $daGiu));

            return $lo;
        });
    }

    // Chỉ đi từng bước: tiến một bước hoặc lùi một bước, lô đã hoàn tất thì khóa
    public function chuyenTrangThai(LoHang $lo, string $dich): LoHang
    {
        return DB::transaction(function () use ($lo, $dich) {
            $lo = LoHang::whereKey($lo->id)->lockForUpdate()->firstOrFail();

            if ($lo->khoa_luc !== null) {
                throw ValidationException::withMessages(['trang_thai' => 'Lô đã hoàn tất và bị khóa.']);
            }

            $hienTai = $lo->trang_thai;
            $moi = TrangThaiLo::tryFrom($dich);

            if (! $moi || ! in_array($moi, [$hienTai->tiepTheo(), $hienTai->truoc()], true)) {
                throw ValidationException::withMessages(['trang_thai' => 'Không chuyển được sang trạng thái này.']);
            }

            $capNhat = ['trang_thai' => $moi];

            if ($moi === TrangThaiLo::ThongQuan) {
                $capNhat['ngay_thong_quan'] = now()->toDateString();
                        } elseif ($hienTai === TrangThaiLo::ThongQuan && $moi === TrangThaiLo::DaKhaiHaiQuan) {
                $capNhat['ngay_thong_quan'] = null; // chỉ xóa khi lùi khỏi Thông quan
            }

            if ($moi === TrangThaiLo::HoanTat) {
                $thieu = $lo->chungTu()
                    ->where('bat_buoc', true)
                    ->where('trang_thai', TrangThaiChungTu::Thieu->value)
                    ->with('loaiChungTu:id,ten')
                    ->get()
                    ->map(fn ($c) => $c->loaiChungTu?->ten)
                    ->filter()
                    ->unique()
                    ->values();

                if ($thieu->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'trang_thai' => 'Lô này thiếu ' . $thieu->implode(', ') . '.',
                    ]);
                }

                $capNhat['ngay_hoan_tat'] = now()->toDateString();
                $capNhat['khoa_luc'] = now();
            }

            $lo->update($capNhat);

            return $lo;
        });
    }

    private function timMau(string $loaiLo, string $phuongThuc): MauChecklist
    {
        $mau = MauChecklist::where('loai_lo', $loaiLo)
            ->where('phuong_thuc_van_chuyen', $phuongThuc)
            ->where('mac_dinh', true)
            ->where('dang_su_dung', true)
            ->with('chiTiet')
            ->first();

        if (! $mau) {
            throw ValidationException::withMessages([
                'loai_lo' => 'Chưa có mẫu checklist mặc định cho loại lô và phương thức này.',
            ]);
        }

        return $mau;
    }

    private function dongTuMau(MauChecklist $mau, User $nguoi, array $boQua = []): array
    {
        return $mau->chiTiet
            ->reject(fn ($ct) => in_array($ct->loai_chung_tu_id, $boQua))
            ->map(fn ($ct) => [
                'loai_chung_tu_id' => $ct->loai_chung_tu_id,
                'bat_buoc' => $ct->bat_buoc,
                'trang_thai' => TrangThaiChungTu::Thieu,
                'nguoi_tao_id' => $nguoi->id,
            ])
            ->values()
            ->all();
    }

    private function daDuocChinhSua(ChungTu $ct): bool
    {
        if ($ct->trang_thai->value !== 'thieu' || $ct->co_ban_goc) {
            return true;
        }

        foreach (['so_chung_tu', 'ben_phat_hanh', 'ngay_phat_hanh', 'han_nop', 'ngay_het_han', 'ghi_chu'] as $cot) {
            if (filled($ct->{$cot})) {
                return true;
            }
        }

        return false;
    }

    private function daCoFile(LoHang $lo): bool
    {
        // Tính cả file và chứng từ đã xóa mềm
        return TepDinhKem::withTrashed()
            ->whereIn('chung_tu_id', ChungTu::withTrashed()->where('lo_hang_id', $lo->id)->select('id'))
            ->exists();
    }

    // Dạng LH-2026-00001. Phải gọi trong transaction. Tính cả lô đã xóa mềm để không dùng lại số cũ.
    private function sinhSoHoSo(): string
    {
        $tienTo = 'LH-' . now()->year . '-';

        $cuoi = LoHang::withTrashed()
            ->where('so_ho_so', 'like', $tienTo . '%')
            ->lockForUpdate()
            ->orderByDesc('so_ho_so')
            ->value('so_ho_so');

        $so = $cuoi ? ((int) substr($cuoi, strlen($tienTo))) + 1 : 1;

        return $tienTo . str_pad((string) $so, 5, '0', STR_PAD_LEFT);
    }
}