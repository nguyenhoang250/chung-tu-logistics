import { TRANG_THAI_LO } from '@/constants';
import { router } from '@inertiajs/react';
import { useState } from 'react';

export default function ChuyenTrangThai({ loHang }) {
    const [dang, setDang] = useState(false);
    const [loi, setLoi] = useState('');

    if (loHang.khoa_luc) return null;

    const thuTu = Object.keys(TRANG_THAI_LO);
    const i = thuTu.indexOf(loHang.trang_thai);
    const tiep = thuTu[i + 1];
    const truoc = thuTu[i - 1];

    const chuyen = (dich) => {
        if (dich === 'hoan_tat' && !confirm('Hoàn tất lô? Sau khi hoàn tất, lô bị khóa và không sửa được nữa.')) {
            return;
        }

        router.patch(
            route('lo-hang.trang-thai', loHang.id),
            { trang_thai: dich },
            {
                preserveScroll: true,
                onStart: () => setDang(true),
                onFinish: () => setDang(false),
                onSuccess: () => setLoi(''),
                onError: (e) => setLoi(Object.values(e)[0]),
            },
        );
    };

    return (
        <div className="bg-white p-4 shadow sm:rounded-lg">
            <div className="flex flex-wrap items-center gap-3 text-sm">
                <span className="text-gray-600">Trạng thái lô:</span>
                <span className={`rounded px-2 py-0.5 text-xs ${TRANG_THAI_LO[loHang.trang_thai]?.mau}`}>
                    {TRANG_THAI_LO[loHang.trang_thai]?.nhan}
                </span>
                {truoc && (
                    <button
                        onClick={() => chuyen(truoc)}
                        disabled={dang}
                        className="text-gray-600 hover:underline disabled:opacity-50"
                    >
                        ← Quay lại "{TRANG_THAI_LO[truoc].nhan}"
                    </button>
                )}
                {tiep && (
                    <button
                        onClick={() => chuyen(tiep)}
                        disabled={dang}
                        className="rounded bg-indigo-600 px-3 py-1 text-white hover:bg-indigo-700 disabled:opacity-50"
                    >
                        Chuyển sang "{TRANG_THAI_LO[tiep].nhan}" →
                    </button>
                )}
            </div>
            {loi && <p className="mt-2 text-sm text-red-600">{loi}</p>}
        </div>
    );
}