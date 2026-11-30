<?php

namespace App\Http\Controllers;

use App\Models\ChungTu;
use App\Models\LoHang;
use Inertia\Inertia;

class ViecCanLamController extends Controller
{
    // Lô có hạn xử lý trong vòng bấy nhiêu ngày thì tính là "sắp tới hạn".
    // Phải khớp với SO_NGAY_SAP_TOI_HAN trong resources/js/constants.js
    public const SO_NGAY_CANH_BAO = 3;

    private const GIOI_HAN = 50;

    public function __invoke()
    {
        // 1. Lô chưa hoàn tất còn thiếu chứng từ bắt buộc, kèm tên chứng từ thiếu
        $thieu = LoHang::query()
            ->where('trang_thai', '!=', 'hoan_tat')
            ->whereHas('chungTu', fn ($q) => $q->where('bat_buoc', true)->where('trang_thai', 'thieu'))
            ->with([
                'khachHang:id,ten',
                'chungTu' => fn ($q) => $q->where('bat_buoc', true)
                    ->where('trang_thai', 'thieu')
                    ->with('loaiChungTu:id,ten'),
            ])
            ->orderByRaw('han_xu_ly is null')
            ->orderBy('han_xu_ly')
            ->orderByDesc('id')
            ->limit(self::GIOI_HAN)
            ->get()
            ->map(fn ($l) => [
                'id' => $l->id,
                'so_ho_so' => $l->so_ho_so,
                'khach_hang' => $l->khachHang?->ten,
                'trang_thai' => $l->trang_thai->value,
                'han_xu_ly' => $l->han_xu_ly?->format('Y-m-d'),
                'thieu' => $l->chungTu->map(fn ($c) => $c->loaiChungTu?->ten)->filter()->unique()->values(),
            ]);

        // 2. Chứng từ bị trả lại cần bổ sung
        $canBoSung = ChungTu::query()
            ->where('trang_thai', 'can_bo_sung')
            ->whereHas('loHang', fn ($q) => $q->where('trang_thai', '!=', 'hoan_tat'))
            ->with(['loaiChungTu:id,ten', 'loHang:id,so_ho_so'])
            ->latest('id')
            ->limit(self::GIOI_HAN)
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'lo_hang_id' => $c->lo_hang_id,
                'so_ho_so' => $c->loHang?->so_ho_so,
                'ten' => $c->loaiChungTu?->ten,
            ]);

        // 3. Lô quá hạn hoặc sắp tới hạn xử lý
        $sapToiHan = LoHang::query()
            ->where('trang_thai', '!=', 'hoan_tat')
            ->whereNotNull('han_xu_ly')
            ->where('han_xu_ly', '<=', now()->addDays(self::SO_NGAY_CANH_BAO)->toDateString())
            ->with('khachHang:id,ten')
            ->orderBy('han_xu_ly')
            ->limit(self::GIOI_HAN)
            ->get()
            ->map(fn ($l) => [
                'id' => $l->id,
                'so_ho_so' => $l->so_ho_so,
                'khach_hang' => $l->khachHang?->ten,
                'trang_thai' => $l->trang_thai->value,
                'han_xu_ly' => $l->han_xu_ly?->format('Y-m-d'),
            ]);

        return Inertia::render('Dashboard', [
            'thieuChungTu' => $thieu,
            'canBoSung' => $canBoSung,
            'sapToiHan' => $sapToiHan,
            'soNgayCanhBao' => self::SO_NGAY_CANH_BAO,
        ]);
    }
}