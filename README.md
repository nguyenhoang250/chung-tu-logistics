# Hệ thống quản lý chứng từ logistics

Quản lý lô hàng xuất nhập khẩu và chứng từ đi kèm: mỗi lô tự sinh checklist chứng từ theo mẫu, tải file lên từng dòng, theo dõi thiếu/đủ và hạn xử lý, chặn hoàn tất lô khi còn thiếu chứng từ bắt buộc.

## Công nghệ

Laravel, MySQL (InnoDB), React + Inertia.js + Tailwind CSS, Breeze (đăng nhập). Test bằng PHPUnit (`php artisan test`).

## Cài đặt

Cần: PHP 8.3, Composer, Node.js, MySQL.

```powershell
git clone https://github.com/nguyenhoang250/chung-tu-logistics.git
cd chung-tu-logistics
composer install
npm install
copy .env.example .env
php artisan key:generate
```

Tạo một cơ sở dữ liệu MySQL rỗng (utf8mb4), rồi sửa các dòng `DB_*` trong `.env` cho khớp. Sau đó:

```powershell
php artisan migrate --seed
npm run dev
php artisan serve
```

Mở http://127.0.0.1:8000.

### Tài khoản mẫu (do seeder tạo)

| Email | Mật khẩu | Vai trò |
|---|---|---|
| admin@example.com | password | Quản trị viên |
| ly@example.com | password | Nhân viên |

Đổi mật khẩu ngay nếu đưa hệ thống vào dùng thật.

### Giới hạn tải file

Hệ thống nhận PDF, ảnh (JPG, PNG), Word, Excel, tối đa 10 MB mỗi file. PHP mặc định chỉ cho 2 MB, nên cần sửa `php.ini`:

```ini
upload_max_filesize = 12M
post_max_size = 16M
```

Chạy `php -r "echo php_ini_loaded_file();"` để biết file `php.ini` nào đang dùng. Nếu chạy bằng Apache, sửa cả file php.ini của Apache. Khởi động lại máy chủ PHP sau khi sửa.

## Nơi lưu dữ liệu

- Cơ sở dữ liệu: MySQL, tên trong `DB_DATABASE`.
- File chứng từ: `storage/app/private/chung-tu/<id lô>/`. Tên file trên đĩa là UUID, tên gốc chỉ lưu trong cơ sở dữ liệu. Thư mục này không công khai, mọi lượt xem và tải đều đi qua trang web và yêu cầu đăng nhập.
- Xóa lô hoặc chứng từ chỉ là xóa mềm, không mất dữ liệu.

## Sao lưu và phục hồi

Mất chứng từ là sự cố nghiêm trọng. Cần sao lưu **cả hai**: cơ sở dữ liệu và thư mục file. Chỉ có một trong hai thì không phục hồi được đầy đủ.

### Sao lưu

```powershell
powershell -ExecutionPolicy Bypass -File .\sao-luu.ps1
```

Kết quả nằm trong `sao-luu\<ngày_giờ>\`:

- `csdl.sql`: toàn bộ cơ sở dữ liệu
- `tep.zip`: toàn bộ file chứng từ

Script tự tìm `mysqldump` trong WAMP và đọc thông tin kết nối từ `.env`. Nếu không tìm thấy, thêm `-MysqlDump "C:\đường\dẫn\mysqldump.exe"`.

**Sao chép thư mục `sao-luu` sang ổ khác hoặc nơi lưu trữ khác.** Bản sao lưu nằm cùng máy với dữ liệu thì máy hỏng là mất cả hai. Không đưa thư mục này lên GitHub (đã nằm trong `.gitignore`). File `.env` không nằm trong bản sao lưu vì chứa mật khẩu, hãy cất riêng ở nơi an toàn.

### Sao lưu tự động hằng ngày (Windows)

```powershell
schtasks /Create /SC DAILY /ST 22:00 /TN "SaoLuuChungTu" /TR "powershell -NoProfile -ExecutionPolicy Bypass -File D:\chung-tu-logistics\sao-luu.ps1"
```

Sửa đường dẫn cho đúng máy. Script không tự xóa bản cũ, thỉnh thoảng cần dọn thư mục `sao-luu`.

### Phục hồi

**Thao tác này ghi đè dữ liệu hiện tại**, nên sao lưu hiện trạng trước khi chạy.

```powershell
powershell -ExecutionPolicy Bypass -File .\phuc-hoi.ps1 -ThuMuc .\sao-luu\2026-12-01_2200
```

Script hỏi xác nhận, nạp lại `csdl.sql` vào cơ sở dữ liệu trong `.env`, rồi giải nén `tep.zip` vào `storage\app\private`.

**Nên thử phục hồi định kỳ** trên một cơ sở dữ liệu khác để chắc chắn bản sao lưu dùng được:

```powershell
powershell -ExecutionPolicy Bypass -File .\phuc-hoi.ps1 -ThuMuc .\sao-luu\2026-12-01_2200 -CoSoDuLieu thu_phuc_hoi -BoQuaTep
```

## Chạy test

```powershell
php artisan test
```

Test dùng SQLite trong bộ nhớ, không đụng đến dữ liệu thật.

## Phạm vi Bản 1

Đăng nhập, khách hàng, loại chứng từ và mẫu checklist (admin), lô hàng với số hồ sơ tự sinh, checklist theo loại lô, tải file kéo thả (xem trực tiếp PDF và ảnh, giữ phiên bản), chứng từ ngoài mẫu, "Không áp dụng" có lý do, theo dõi bản gốc, trạng thái lô và chặn hoàn tất khi thiếu chứng từ bắt buộc, tìm kiếm và lọc, trang "Việc cần làm".