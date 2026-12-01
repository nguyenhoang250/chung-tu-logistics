import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { LOAI_LO, PHUONG_THUC, TRANG_THAI_LO, canhBaoHan, dinhDangNgay } from '@/constants';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';

const RONG = { q: '', khach_hang_id: '', loai_lo: '', trang_thai: '', tu_ngay: '', den_ngay: '' };

export default function Index({ auth, loHang, boLoc = {}, khachHang = [] }) {
    const { flash, errors } = usePage().props;
    const thanhCong = flash?.thanh_cong;

    const [f, setF] = useState({ ...RONG, ...boLoc });
    const doi = (k) => (e) => setF({ ...f, [k]: e.target.value });
    const dangLoc = Object.values(boLoc).some((v) => v !== '' && v != null);

    const loc = (e) => {
        e.preventDefault();
        const tham = Object.fromEntries(Object.entries(f).filter(([, v]) => v !== '' && v != null));
        router.get(route('lo-hang.index'), tham, { preserveState: true, preserveScroll: true });
    };

    const xoaLoc = () => {
        setF(RONG);
        router.get(route('lo-hang.index'));
    };

    const o = 'rounded border-gray-300 text-sm';

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={<h2 className="text-xl font-semibold text-gray-800">Lô hàng</h2>}
        >
            <Head title="Lô hàng" />
            <div className="mx-auto max-w-7xl py-8 sm:px-6 lg:px-8">
                {thanhCong && (
                    <div className="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{thanhCong}</div>
                )}

                <form onSubmit={loc} className="mb-4 space-y-3 bg-white p-4 shadow sm:rounded-lg">
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <input
                            value={f.q}
                            onChange={doi('q')}
                            placeholder="Số hồ sơ, booking, MBL/HBL, số chứng từ, khách hàng"
                            className={`${o} sm:col-span-2`}
                        />
                        <select value={f.khach_hang_id} onChange={doi('khach_hang_id')} className={o}>
                            <option value="">Mọi khách hàng</option>
                            {khachHang.map((k) => (
                                <option key={k.id} value={k.id}>
                                    {k.ten}
                                </option>
                            ))}
                        </select>
                        <select value={f.loai_lo} onChange={doi('loai_lo')} className={o}>
                            <option value="">Nhập và xuất</option>
                            {Object.entries(LOAI_LO).map(([k, v]) => (
                                <option key={k} value={k}>
                                    {v}
                                </option>
                            ))}
                        </select>
                        <select value={f.trang_thai} onChange={doi('trang_thai')} className={o}>
                            <option value="">Mọi trạng thái</option>
                            {Object.entries(TRANG_THAI_LO).map(([k, v]) => (
                                <option key={k} value={k}>
                                    {v.nhan}
                                </option>
                            ))}
                        </select>
                        <label className="flex items-center gap-2 text-xs text-gray-600">
                            Tạo từ
                            <input type="date" value={f.tu_ngay} onChange={doi('tu_ngay')} className={`${o} flex-1`} />
                        </label>
                        <label className="flex items-center gap-2 text-xs text-gray-600">
                            đến
                            <input type="date" value={f.den_ngay} onChange={doi('den_ngay')} className={`${o} flex-1`} />
                        </label>
                    </div>
                    {errors?.den_ngay && <p className="text-xs text-red-600">{errors.den_ngay}</p>}
                    <div className="flex items-center gap-3 text-sm">
                        <button
                            type="submit"
                            className="rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700"
                        >
                            Lọc
                        </button>
                        {dangLoc && (
                            <button type="button" onClick={xoaLoc} className="text-gray-600 hover:underline">
                                Xóa lọc
                            </button>
                        )}
                        <span className="text-xs text-gray-500">{loHang.total} lô</span>
                        <div className="ml-auto">
                            <Link
                                href={route('lo-hang.create')}
                                className="rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700"
                            >
                                Thêm lô hàng
                            </Link>
                        </div>
                    </div>
                </form>

                <div className="overflow-x-auto bg-white shadow sm:rounded-lg">
                    <table className="min-w-full divide-y divide-gray-200 text-sm">
                        <thead className="bg-gray-50 text-left text-gray-600">
                            <tr>
                                <th className="px-4 py-3">Số hồ sơ</th>
                                <th className="px-4 py-3">Khách hàng</th>
                                <th className="px-4 py-3">Loại lô</th>
                                <th className="px-4 py-3">Booking / MBL</th>
                                <th className="px-4 py-3">Hạn xử lý</th>
                                <th className="px-4 py-3">Trạng thái</th>
                                <th className="px-4 py-3">Bắt buộc / tổng</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100">
                            {loHang.data.length === 0 && (
                                <tr>
                                    <td colSpan="7" className="px-4 py-6 text-center text-gray-500">
                                        {dangLoc ? 'Không có lô nào khớp bộ lọc.' : 'Chưa có lô hàng nào.'}
                                    </td>
                                </tr>
                            )}
                            {loHang.data.map((l) => {
                                const tt = TRANG_THAI_LO[l.trang_thai];
                                const cb = canhBaoHan(l.han_xu_ly, l.trang_thai);
                                return (
                                    <tr key={l.id}>
                                        <td className="px-4 py-3 font-medium">
                                            <Link href={route('lo-hang.show', l.id)} className="text-indigo-600 hover:underline">
                                                {l.so_ho_so}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3">{l.khach_hang?.ten}</td>
                                        <td className="px-4 py-3">
                                            {LOAI_LO[l.loai_lo]}, {PHUONG_THUC[l.phuong_thuc_van_chuyen]?.toLowerCase()}
                                        </td>
                                        <td className="px-4 py-3">{l.so_booking || l.so_mbl || ''}</td>
                                        <td className="px-4 py-3">
                                            {dinhDangNgay(l.han_xu_ly)}
                                            {cb && (
                                                <span className={`ml-2 rounded px-2 py-0.5 text-xs ${cb.mau}`}>{cb.nhan}</span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span className={`rounded px-2 py-0.5 text-xs ${tt?.mau}`}>{tt?.nhan}</span>
                                        </td>
                                        <td className="px-4 py-3">
                                            {l.bat_buoc_count} / {l.chung_tu_count}
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>

                {loHang.links.length > 3 && (
                    <div className="mt-4 flex flex-wrap gap-1">
                        {loHang.links.map((lk, i) =>
                            lk.url ? (
                                <Link
                                    key={i}
                                    href={lk.url}
                                    className={`rounded border px-3 py-1 text-sm ${
                                        lk.active ? 'bg-gray-800 text-white' : 'bg-white text-gray-700 hover:bg-gray-50'
                                    }`}
                                    dangerouslySetInnerHTML={{ __html: lk.label }}
                                />
                            ) : (
                                <span
                                    key={i}
                                    className="rounded border px-3 py-1 text-sm text-gray-400"
                                    dangerouslySetInnerHTML={{ __html: lk.label }}
                                />
                            ),
                        )}
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}