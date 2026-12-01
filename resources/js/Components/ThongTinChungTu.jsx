import { dinhDangNgay } from '@/constants';
import { router } from '@inertiajs/react';
import { useState } from 'react';

const ngay = (s) => (s ? s.slice(0, 10) : '');

export default function ThongTinChungTu({ chungTu: c, khoa }) {
    const [sua, setSua] = useState(false);
    const [f, setF] = useState({});
    const [dang, setDang] = useState(false);
    const [loi, setLoi] = useState('');

    const khongApDung = c.trang_thai === 'khong_ap_dung';

    const mo = () => {
        setF({
            so_chung_tu: c.so_chung_tu || '',
            ngay_phat_hanh: ngay(c.ngay_phat_hanh),
            ben_phat_hanh: c.ben_phat_hanh || '',
            han_nop: ngay(c.han_nop),
            ngay_het_han: ngay(c.ngay_het_han),
            ghi_chu: c.ghi_chu || '',
        });
        setLoi('');
        setSua(true);
    };

    const doi = (k) => (e) => setF({ ...f, [k]: e.target.value });

    const luu = () =>
        router.patch(route('chung-tu.thong-tin', c.id), f, {
            preserveScroll: true,
            onStart: () => setDang(true),
            onFinish: () => setDang(false),
            onSuccess: () => setSua(false),
            onError: (e) => setLoi(Object.values(e)[0]),
        });

    if (!sua) {
        const trong = !c.so_chung_tu && !c.ngay_phat_hanh && !c.ben_phat_hanh && !c.han_nop && !c.ngay_het_han;

        return (
            <div className="min-w-[10rem] text-xs">
                {c.so_chung_tu && <div className="font-medium text-gray-800">{c.so_chung_tu}</div>}
                {c.ngay_phat_hanh && (
                    <div className="text-gray-500">
                        Phát hành {dinhDangNgay(c.ngay_phat_hanh)}
                        {c.ben_phat_hanh && ` · ${c.ben_phat_hanh}`}
                    </div>
                )}
                {!c.ngay_phat_hanh && c.ben_phat_hanh && <div className="text-gray-500">{c.ben_phat_hanh}</div>}
                {c.han_nop && <div className="text-gray-500">Hạn nộp {dinhDangNgay(c.han_nop)}</div>}
                {c.ngay_het_han && <div className="text-gray-500">Hết hạn {dinhDangNgay(c.ngay_het_han)}</div>}
                {!khoa && !khongApDung && (
                    <button onClick={mo} className="text-indigo-600 hover:underline">
                        {trong ? 'Nhập thông tin' : 'Sửa'}
                    </button>
                )}
            </div>
        );
    }

    const o = 'w-full rounded border-gray-300 py-1 text-xs';

    return (
        <div className="min-w-[15rem] space-y-1 text-xs">
            <input value={f.so_chung_tu} onChange={doi('so_chung_tu')} placeholder="Số chứng từ" maxLength={100} className={o} />
            <input value={f.ben_phat_hanh} onChange={doi('ben_phat_hanh')} placeholder="Bên phát hành" maxLength={255} className={o} />
            <label className="flex items-center gap-2 text-gray-500">
                <span className="w-20 shrink-0">Phát hành</span>
                <input type="date" value={f.ngay_phat_hanh} onChange={doi('ngay_phat_hanh')} className={o} />
            </label>
            <label className="flex items-center gap-2 text-gray-500">
                <span className="w-20 shrink-0">Hạn nộp</span>
                <input type="date" value={f.han_nop} onChange={doi('han_nop')} className={o} />
            </label>
            <label className="flex items-center gap-2 text-gray-500">
                <span className="w-20 shrink-0">Hết hạn</span>
                <input type="date" value={f.ngay_het_han} onChange={doi('ngay_het_han')} className={o} />
            </label>
            <input value={f.ghi_chu} onChange={doi('ghi_chu')} placeholder="Ghi chú" maxLength={500} className={o} />
            <div className="flex gap-3">
                <button onClick={luu} disabled={dang} className="text-indigo-600 hover:underline disabled:opacity-50">
                    {dang ? 'Đang lưu...' : 'Lưu'}
                </button>
                <button onClick={() => setSua(false)} className="text-gray-500 hover:underline">
                    Hủy
                </button>
            </div>
            {loi && <p className="text-red-600">{loi}</p>}
        </div>
    );
}