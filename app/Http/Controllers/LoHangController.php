<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoHangRequest;
use App\Models\KhachHang;
use App\Models\LoHang;
use App\Models\User;
use App\Services\LoHangService;
use App\Models\LoaiChungTu;
use Inertia\Inertia;
use App\Models\TepDinhKem;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Enums\TrangThaiLo;

use Illuminate\Validation\Rule;
class LoHangController extends Controller
{
        public function index(Request $request)
    {
        $loc = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'khach_hang_id' => ['nullable', 'integer'],
            'loai_lo' => ['nullable', Rule::in(['nhap', 'xuat'])],
            'trang_thai' => ['nullable', Rule::in(array_column(TrangThaiLo::cases(), 'value'))],
            'tu_ngay' => ['nullable', 'date'],
            'den_ngay' => ['nullable', 'date', 'after_or_equal:tu_ngay'],
        ], [
            'den_ngay.after_or_equal' => 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu.',
        ]);

        $tuKhoa = trim($loc['q'] ?? '');

        $loHang = LoHang::with('khachHang:id,ma_khach_hang,ten')
            ->withCount([
                'chungTu',
                'chungTu as bat_buoc_count' => fn ($q) => $q->where('bat_buoc', true),
            ])
            ->when($tuKhoa !== '', function ($query) use ($tuKhoa) {
                $like = '%' . addcslashes($tuKhoa, '\\%_') . '%';

                $query->where(function ($w) use ($like) {
                    $w->where('so_ho_so', 'like', $like)
                        ->orWhere('so_booking', 'like', $like)
                        ->orWhere('so_mbl', 'like', $like)
                        ->orWhere('so_hbl', 'like', $like)
                        ->orWhereHas('khachHang', fn ($k) => $k
                            ->where('ten', 'like', $like)
                            ->orWhere('ma_khach_hang', 'like', $like))
                        ->orWhereHas('chungTu', fn ($c) => $c->where('so_chung_tu', 'like', $like));
                });
            })
            ->when($loc['khach_hang_id'] ?? null, fn ($q, $v) => $q->where('khach_hang_id', $v))
            ->when($loc['loai_lo'] ?? null, fn ($q, $v) => $q->where('loai_lo', $v))
            ->when($loc['trang_thai'] ?? null, fn ($q, $v) => $q->where('trang_thai', $v))
            ->when($loc['tu_ngay'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($loc['den_ngay'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('LoHang/Index', [
            'loHang' => $loHang,
            'boLoc' => $loc,
            'khachHang' => KhachHang::orderBy('ten')->get(['id', 'ma_khach_hang', 'ten']),
        ]);
    }

    public function create()
    {
        return Inertia::render('LoHang/Create', $this->duLieuForm());
    }

    public function store(LoHangRequest $request, LoHangService $service)
    {
        $lo = $service->tao($request->validated(), $request->user());

        return redirect()->route('lo-hang.show', $lo)
            ->with('thanh_cong', "Đã tạo lô {$lo->so_ho_so} và sinh checklist.");
    }

           public function show(LoHang $loHang)
    {
        $loHang->load([
            'khachHang:id,ma_khach_hang,ten',
            'nguoiTao:id,name',
            'nhanVienPhuTrach:id,name',
            'chungTu.loaiChungTu:id,ma,ten',
            'chungTu.tepHienHanh',
        ]);
        $loHang->chungTu->loadCount('tepDinhKem');

        return Inertia::render('LoHang/Show', [
            'loHang' => $loHang,
            'loaiChungTu' => LoaiChungTu::where('dang_su_dung', true)
                ->orderBy('thu_tu')
                ->get(['id', 'ma', 'ten']),
        ]);
    }

    public function edit(LoHang $loHang)
    {
        $this->chanNeuKhoa($loHang);

        return Inertia::render('LoHang/Edit', ['loHang' => $loHang] + $this->duLieuForm());
    }

         public function update(LoHangRequest $request, LoHang $loHang, LoHangService $service)
    {
        $this->chanNeuKhoa($loHang);

        $service->capNhat($loHang, $request->validated(), $request->user());

        return redirect()->route('lo-hang.show', $loHang)->with('thanh_cong', 'Đã cập nhật lô hàng.');
    }

    public function chuyenTrangThai(Request $request, LoHang $loHang, LoHangService $service)
    {
        $data = $request->validate(['trang_thai' => ['required', 'string']]);

        $lo = $service->chuyenTrangThai($loHang, $data['trang_thai']);

        return back()->with('thanh_cong', 'Đã chuyển lô sang "' . $lo->trang_thai->nhan() . '".');
    }

    // Xóa mềm
    public function destroy(LoHang $loHang)
    {
        $this->chanNeuKhoa($loHang);

        $loHang->delete();

        return redirect()->route('lo-hang.index')->with('thanh_cong', "Đã xóa lô {$loHang->so_ho_so}.");
    }
        private function daCoFile(LoHang $loHang): bool
    {
        // Tính cả file và chứng từ đã xóa mềm
        return TepDinhKem::withTrashed()
            ->whereIn('chung_tu_id', $loHang->chungTu()->withTrashed()->select('id'))
            ->exists();
    }

    private function chanNeuKhoa(LoHang $loHang): void
    {
        abort_if($loHang->khoa_luc !== null, 403, 'Lô đã hoàn tất và bị khóa.');
    }

    private function duLieuForm(): array
    {
        return [
            'khachHang' => KhachHang::orderBy('ten')->get(['id', 'ma_khach_hang', 'ten']),
            'nhanVien' => User::where('dang_hoat_dong', true)->orderBy('name')->get(['id', 'name']),
            'incoterms' => LoHangRequest::INCOTERMS,
        ];
    }
}