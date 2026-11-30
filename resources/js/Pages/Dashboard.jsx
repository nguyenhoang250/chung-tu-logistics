import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { TRANG_THAI_LO, canhBaoHan, dinhDangNgay } from '@/constants';
import { Head, Link } from '@inertiajs/react';

function Khung({ tieuDe, soLuong, trong, children }) {
    return (
        <div className="bg-white p-6 shadow sm:rounded-lg">
            <div className="mb-3 flex items-center justify-between">
                <h3 className="font-semibold text-gray-800">{tieuDe}</h3>
                <span className="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600">{soLuong}</span>
            </div>
            {soLuong === 0 ? <p className="text-sm text-gray-500">{trong}</p> : children}
        </div>
    );
}

function ThongTinHan({ han, trangThai, nguong }) {
    if (!han) return null;
    const cb = canhBaoHan(han, trangThai, nguong);

    return (
        <>
            <span className="text-xs text-gray-500">Hạn {dinhDangNgay(han)}</span>
            {cb && <span className={`rounded px-2 py-0.5 text-xs ${cb.mau}`}>{cb.nhan}</span>}
        </>
    );
}

function DongLo({ l, nguong, children }) {
    const tt = TRANG_THAI_LO[l.trang_thai];

    return (
        <li className="py-3">
            <div className="flex flex-wrap items-center gap-2">
                <Link href={route('lo-hang.show', l.id)} className="font-medium text-indigo-600 hover:underline">
                    {l.so_ho_so}
                </Link>
                <span className="text-gray-600">{l.khach_hang}</span>
                <span className={`rounded px-2 py-0.5 text-xs ${tt?.mau}`}>{tt?.nhan}</span>
                <ThongTinHan han={l.han_xu_ly} trangThai={l.trang_thai} nguong={nguong} />
            </div>
            {children}
        </li>
    );
}

export default function Dashboard({ thieuChungTu = [], canBoSung = [], sapToiHan = [], soNgayCanhBao = 3 }) {
    return (
        <AuthenticatedLayout
            header={<h2 className="text-xl font-semibold leading-tight text-gray-800">Việc cần làm</h2>}
        >
            <Head title="Việc cần làm" />

            <div className="mx-auto max-w-7xl space-y-6 py-8 sm:px-6 lg:px-8">
                <Khung
                    tieuDe="Lô quá hạn hoặc sắp tới hạn xử lý"
                    soLuong={sapToiHan.length}
                    trong="Không có lô nào sắp tới hạn."
                >
                    <ul className="divide-y divide-gray-100 text-sm">
                        {sapToiHan.map((l) => (
                            <DongLo key={l.id} l={l} nguong={soNgayCanhBao} />
                        ))}
                    </ul>
                </Khung>

                <Khung
                    tieuDe="Chứng từ bị trả lại, cần bổ sung"
                    soLuong={canBoSung.length}
                    trong="Không có chứng từ nào cần bổ sung."
                >
                    <ul className="divide-y divide-gray-100 text-sm">
                        {canBoSung.map((c) => (
                            <li key={c.id} className="py-3">
                                <Link
                                    href={route('lo-hang.show', c.lo_hang_id)}
                                    className="font-medium text-indigo-600 hover:underline"
                                >
                                    {c.so_ho_so}
                                </Link>
                                <span className="ml-2 text-gray-700">{c.ten}</span>
                            </li>
                        ))}
                    </ul>
                </Khung>

                <Khung
                    tieuDe="Lô còn thiếu chứng từ bắt buộc"
                    soLuong={thieuChungTu.length}
                    trong="Mọi lô đều đã đủ chứng từ bắt buộc."
                >
                    <ul className="divide-y divide-gray-100 text-sm">
                        {thieuChungTu.map((l) => (
                            <DongLo key={l.id} l={l} nguong={soNgayCanhBao}>
                                <p className="mt-1 text-xs text-red-600">Thiếu: {l.thieu.join(', ')}</p>
                            </DongLo>
                        ))}
                    </ul>
                </Khung>
            </div>
        </AuthenticatedLayout>
    );
}