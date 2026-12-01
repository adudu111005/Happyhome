-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th12 01, 2026 lúc 09:43 PM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `happyhome`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `congviec`
--

CREATE TABLE `congviec` (
  `MaCongViec` int(11) NOT NULL,
  `MaNhanVien` int(11) NOT NULL,
  `MaPhong` int(11) DEFAULT NULL,
  `TenCongViec` varchar(150) NOT NULL,
  `MoTa` text DEFAULT NULL,
  `NgayGiao` datetime DEFAULT current_timestamp(),
  `HanHoanThanh` datetime DEFAULT NULL,
  `NgayHoanThanh` datetime DEFAULT NULL,
  `TrangThai` enum('ChoXuLy','DangXuLy','HoanThanh','DaHuy') DEFAULT 'ChoXuLy',
  `GhiChu` text DEFAULT NULL,
  `KetQua` text DEFAULT NULL,
  `MucDoUuTien` varchar(20) DEFAULT NULL,
  `DaXacNhan` tinyint(1) NOT NULL DEFAULT 0,
  `NgayXacNhan` datetime DEFAULT NULL,
  `NhanXetQuanLy` text DEFAULT NULL,
  `MaKienNghi` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `danhgia`
--

CREATE TABLE `danhgia` (
  `MaDanhGia` int(11) NOT NULL,
  `MaKhachThue` int(11) NOT NULL,
  `SoSao` int(11) NOT NULL,
  `NoiDung` text DEFAULT NULL,
  `NgayDanhGia` datetime DEFAULT current_timestamp(),
  `MaPhong` int(11) DEFAULT NULL,
  `LoaiDanhGia` varchar(20) NOT NULL DEFAULT 'DichVu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `hoadon`
--

CREATE TABLE `hoadon` (
  `MaHoaDon` int(11) NOT NULL,
  `MaHopDong` int(11) NOT NULL,
  `Thang` int(11) NOT NULL,
  `Nam` int(11) NOT NULL,
  `TienPhong` decimal(15,2) DEFAULT 0.00,
  `TienDien` decimal(15,2) DEFAULT 0.00,
  `TienNuoc` decimal(15,2) DEFAULT 0.00,
  `TienDichVu` decimal(15,2) DEFAULT 0.00,
  `TongTien` decimal(15,2) NOT NULL,
  `NgayLap` date NOT NULL,
  `HanThanhToan` date DEFAULT NULL,
  `TrangThai` enum('ChuaThanhToan','ThanhToanMotPhan','DaThanhToan') DEFAULT 'ChuaThanhToan'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `hoadon`
--

INSERT INTO `hoadon` (`MaHoaDon`, `MaHopDong`, `Thang`, `Nam`, `TienPhong`, `TienDien`, `TienNuoc`, `TienDichVu`, `TongTien`, `NgayLap`, `HanThanhToan`, `TrangThai`) VALUES
(1, 1, 11, 2026, 30001.00, 0.00, 0.00, 0.00, 30001.00, '2026-11-29', '2026-12-10', 'DaThanhToan');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `hopdong`
--

CREATE TABLE `hopdong` (
  `MaHopDong` int(11) NOT NULL,
  `MaKhachThue` int(11) NOT NULL,
  `MaPhong` int(11) NOT NULL,
  `NgayBatDau` date NOT NULL,
  `NgayKetThuc` date DEFAULT NULL,
  `TienCoc` decimal(15,2) DEFAULT 0.00,
  `GiaThue` decimal(15,2) NOT NULL,
  `TrangThai` enum('ChoDuyet','HieuLuc','HetHan','DaHuy') DEFAULT 'ChoDuyet'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `hopdong`
--

INSERT INTO `hopdong` (`MaHopDong`, `MaKhachThue`, `MaPhong`, `NgayBatDau`, `NgayKetThuc`, `TienCoc`, `GiaThue`, `TrangThai`) VALUES
(1, 4, 1, '2026-11-29', '2027-01-01', 30000.00, 30001.00, 'HieuLuc');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `khachthue`
--

CREATE TABLE `khachthue` (
  `MaKhachThue` int(11) NOT NULL,
  `HoTen` varchar(100) NOT NULL,
  `NgaySinh` date DEFAULT NULL,
  `GioiTinh` enum('Nam','Nu','Khac') DEFAULT NULL,
  `SoDienThoai` varchar(15) NOT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `CCCD` varchar(20) DEFAULT NULL,
  `DiaChi` varchar(255) DEFAULT NULL,
  `MaTaiKhoan` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `khachthue`
--

INSERT INTO `khachthue` (`MaKhachThue`, `HoTen`, `NgaySinh`, `GioiTinh`, `SoDienThoai`, `Email`, `CCCD`, `DiaChi`, `MaTaiKhoan`) VALUES
(4, 'TRAN ANH KHA', NULL, NULL, '0924164824', NULL, '0001938974567', NULL, 3);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `kiennghi`
--

CREATE TABLE `kiennghi` (
  `MaKienNghi` int(11) NOT NULL,
  `MaKhachThue` int(11) NOT NULL,
  `MaPhong` int(11) DEFAULT NULL,
  `TieuDe` varchar(150) NOT NULL,
  `NoiDung` text NOT NULL,
  `NgayGui` datetime DEFAULT current_timestamp(),
  `TrangThai` enum('MoiGui','DangXuLy','DaXuLy','TuChoi') DEFAULT 'MoiGui',
  `MaNhanVien` int(11) DEFAULT NULL,
  `PhanHoi` text DEFAULT NULL,
  `NgayXuLy` datetime DEFAULT NULL,
  `Loai` varchar(20) NOT NULL DEFAULT 'KienNghi',
  `HinhAnh` varchar(255) DEFAULT NULL,
  `MaCongViec` int(11) DEFAULT NULL,
  `NgayTiepNhan` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nhanvien`
--

CREATE TABLE `nhanvien` (
  `MaNhanVien` int(11) NOT NULL,
  `HoTen` varchar(100) NOT NULL,
  `NgaySinh` date DEFAULT NULL,
  `GioiTinh` enum('Nam','Nu','Khac') DEFAULT NULL,
  `SoDienThoai` varchar(15) DEFAULT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `DiaChi` varchar(255) DEFAULT NULL,
  `ChucVu` enum('KyThuat','VeSinh') NOT NULL,
  `NgayVaoLam` date DEFAULT NULL,
  `TrangThai` enum('DangLam','NghiLam') DEFAULT 'DangLam'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `nhanvien`
--

INSERT INTO `nhanvien` (`MaNhanVien`, `HoTen`, `NgaySinh`, `GioiTinh`, `SoDienThoai`, `Email`, `DiaChi`, `ChucVu`, `NgayVaoLam`, `TrangThai`) VALUES
(1, 'Trần Anh Kha', NULL, NULL, '0399249284', 'denhatquocsuamerican@gmail.com', 'ádsda', 'VeSinh', '2026-11-28', 'DangLam');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `phong`
--

CREATE TABLE `phong` (
  `MaPhong` int(11) NOT NULL,
  `TenPhong` varchar(50) NOT NULL,
  `LoaiPhong` enum('PhongTro','SleepBox') NOT NULL,
  `DienTich` decimal(6,2) DEFAULT NULL,
  `GiaThue` decimal(15,2) NOT NULL,
  `MoTa` text DEFAULT NULL,
  `TrangThai` enum('Trong','DaCoNguoiO','DangDonDep','DangSuaChua','NgungChoThue') DEFAULT 'Trong'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `phong`
--

INSERT INTO `phong` (`MaPhong`, `TenPhong`, `LoaiPhong`, `DienTich`, `GiaThue`, `MoTa`, `TrangThai`) VALUES
(1, 'P101', 'PhongTro', 20.00, 2500000.00, 'Phòng có cửa sổ, máy lạnh, WC riêng', 'DaCoNguoiO'),
(2, 'P102', 'PhongTro', 25.50, 3200000.00, 'Phòng rộng, có ban công', 'Trong'),
(3, 'P103', 'PhongTro', 18.00, 2200000.00, 'Phòng tầng trệt, gần cổng', 'Trong'),
(4, 'SB01', 'SleepBox', 4.00, 900000.00, 'Sleep box có ổ cắm và đèn đọc sách', 'Trong'),
(5, 'SB02', 'SleepBox', 4.00, 900000.00, 'Sleep box khu yên tĩnh', 'Trong');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `taikhoan`
--

CREATE TABLE `taikhoan` (
  `MaTaiKhoan` int(11) NOT NULL,
  `TenDangNhap` varchar(50) NOT NULL,
  `MatKhau` varchar(255) NOT NULL,
  `VaiTro` enum('QuanLy','NhanVien','KhachThue') NOT NULL,
  `MaNhanVien` int(11) DEFAULT NULL,
  `MaKhachThue` int(11) DEFAULT NULL,
  `TrangThai` enum('HoatDong','Khoa') DEFAULT 'HoatDong',
  `SoDienThoai` varchar(15) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `taikhoan`
--

INSERT INTO `taikhoan` (`MaTaiKhoan`, `TenDangNhap`, `MatKhau`, `VaiTro`, `MaNhanVien`, `MaKhachThue`, `TrangThai`, `SoDienThoai`) VALUES
(1, 'admin', '$2y$10$Ig7COHmp2my5ynal5fB1vugUDuiwROIj/Jk0DWklI/lQ26VeB/i1a', 'QuanLy', NULL, NULL, 'HoatDong', NULL),
(3, 'adudu111005', '$2y$10$s7tKdy8FaJjbdYibsEHnBeyownlt5YZbqTI5m9Vc1NG7o3Ivg49/G', 'KhachThue', NULL, 4, 'HoatDong', '0924164824'),
(4, 'khawc', '$2y$10$CT2dmevA0yrBr1.Qkm4FQ.z7RoqQbJTVrTTFaK1/s8albSQYyVRtu', 'NhanVien', 1, NULL, 'HoatDong', '0399249284');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `thanhtoan`
--

CREATE TABLE `thanhtoan` (
  `MaThanhToan` int(11) NOT NULL,
  `MaHoaDon` int(11) NOT NULL,
  `SoTien` decimal(15,2) NOT NULL,
  `NgayThanhToan` datetime DEFAULT current_timestamp(),
  `PhuongThuc` enum('TienMat','ChuyenKhoan') NOT NULL,
  `TrangThai` enum('ChoXacNhan','DaXacNhan','TuChoi') DEFAULT 'ChoXacNhan',
  `MaNguoiXacNhan` int(11) DEFAULT NULL,
  `GhiChu` varchar(255) DEFAULT NULL,
  `NgayXacNhan` datetime DEFAULT NULL,
  `LyDoTuChoi` varchar(255) DEFAULT NULL,
  `NguoiGui` varchar(20) NOT NULL DEFAULT 'QuanLy'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `thanhtoan`
--

INSERT INTO `thanhtoan` (`MaThanhToan`, `MaHoaDon`, `SoTien`, `NgayThanhToan`, `PhuongThuc`, `TrangThai`, `MaNguoiXacNhan`, `GhiChu`, `NgayXacNhan`, `LyDoTuChoi`, `NguoiGui`) VALUES
(1, 1, 30001.00, '2026-11-29 12:18:55', 'TienMat', 'DaXacNhan', 1, '', '2026-11-29 18:18:55', NULL, 'QuanLy');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `thuchi`
--

CREATE TABLE `thuchi` (
  `MaThuChi` int(11) NOT NULL,
  `Loai` enum('Thu','Chi') NOT NULL,
  `NoiDung` varchar(255) NOT NULL,
  `SoTien` decimal(15,2) NOT NULL,
  `NgayGiaoDich` date NOT NULL,
  `MaNhanVien` int(11) DEFAULT NULL,
  `MaThanhToan` int(11) DEFAULT NULL,
  `GhiChu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `thuchi`
--

INSERT INTO `thuchi` (`MaThuChi`, `Loai`, `NoiDung`, `SoTien`, `NgayGiaoDich`, `MaNhanVien`, `MaThanhToan`, `GhiChu`) VALUES
(1, 'Thu', 'Tiền thuê phòng', 30001.00, '2026-11-29', NULL, 1, 'Thu tiền hóa đơn HDON1');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `congviec`
--
ALTER TABLE `congviec`
  ADD PRIMARY KEY (`MaCongViec`),
  ADD KEY `MaNhanVien` (`MaNhanVien`),
  ADD KEY `MaPhong` (`MaPhong`);

--
-- Chỉ mục cho bảng `danhgia`
--
ALTER TABLE `danhgia`
  ADD PRIMARY KEY (`MaDanhGia`),
  ADD KEY `MaKhachThue` (`MaKhachThue`);

--
-- Chỉ mục cho bảng `hoadon`
--
ALTER TABLE `hoadon`
  ADD PRIMARY KEY (`MaHoaDon`),
  ADD UNIQUE KEY `MaHopDong` (`MaHopDong`,`Thang`,`Nam`);

--
-- Chỉ mục cho bảng `hopdong`
--
ALTER TABLE `hopdong`
  ADD PRIMARY KEY (`MaHopDong`),
  ADD KEY `MaKhachThue` (`MaKhachThue`),
  ADD KEY `MaPhong` (`MaPhong`);

--
-- Chỉ mục cho bảng `khachthue`
--
ALTER TABLE `khachthue`
  ADD PRIMARY KEY (`MaKhachThue`);

--
-- Chỉ mục cho bảng `kiennghi`
--
ALTER TABLE `kiennghi`
  ADD PRIMARY KEY (`MaKienNghi`),
  ADD KEY `MaKhachThue` (`MaKhachThue`),
  ADD KEY `MaPhong` (`MaPhong`),
  ADD KEY `MaNhanVien` (`MaNhanVien`);

--
-- Chỉ mục cho bảng `nhanvien`
--
ALTER TABLE `nhanvien`
  ADD PRIMARY KEY (`MaNhanVien`);

--
-- Chỉ mục cho bảng `phong`
--
ALTER TABLE `phong`
  ADD PRIMARY KEY (`MaPhong`),
  ADD UNIQUE KEY `TenPhong` (`TenPhong`);

--
-- Chỉ mục cho bảng `taikhoan`
--
ALTER TABLE `taikhoan`
  ADD PRIMARY KEY (`MaTaiKhoan`),
  ADD UNIQUE KEY `TenDangNhap` (`TenDangNhap`),
  ADD UNIQUE KEY `MaNhanVien` (`MaNhanVien`),
  ADD UNIQUE KEY `MaKhachThue` (`MaKhachThue`);

--
-- Chỉ mục cho bảng `thanhtoan`
--
ALTER TABLE `thanhtoan`
  ADD PRIMARY KEY (`MaThanhToan`),
  ADD KEY `MaHoaDon` (`MaHoaDon`),
  ADD KEY `MaNguoiXacNhan` (`MaNguoiXacNhan`);

--
-- Chỉ mục cho bảng `thuchi`
--
ALTER TABLE `thuchi`
  ADD PRIMARY KEY (`MaThuChi`),
  ADD KEY `MaNhanVien` (`MaNhanVien`),
  ADD KEY `MaThanhToan` (`MaThanhToan`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `congviec`
--
ALTER TABLE `congviec`
  MODIFY `MaCongViec` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `danhgia`
--
ALTER TABLE `danhgia`
  MODIFY `MaDanhGia` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `hoadon`
--
ALTER TABLE `hoadon`
  MODIFY `MaHoaDon` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `hopdong`
--
ALTER TABLE `hopdong`
  MODIFY `MaHopDong` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `khachthue`
--
ALTER TABLE `khachthue`
  MODIFY `MaKhachThue` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `kiennghi`
--
ALTER TABLE `kiennghi`
  MODIFY `MaKienNghi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `nhanvien`
--
ALTER TABLE `nhanvien`
  MODIFY `MaNhanVien` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `phong`
--
ALTER TABLE `phong`
  MODIFY `MaPhong` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `taikhoan`
--
ALTER TABLE `taikhoan`
  MODIFY `MaTaiKhoan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `thanhtoan`
--
ALTER TABLE `thanhtoan`
  MODIFY `MaThanhToan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `thuchi`
--
ALTER TABLE `thuchi`
  MODIFY `MaThuChi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `congviec`
--
ALTER TABLE `congviec`
  ADD CONSTRAINT `congviec_ibfk_1` FOREIGN KEY (`MaNhanVien`) REFERENCES `nhanvien` (`MaNhanVien`),
  ADD CONSTRAINT `congviec_ibfk_2` FOREIGN KEY (`MaPhong`) REFERENCES `phong` (`MaPhong`);

--
-- Các ràng buộc cho bảng `hoadon`
--
ALTER TABLE `hoadon`
  ADD CONSTRAINT `hoadon_ibfk_1` FOREIGN KEY (`MaHopDong`) REFERENCES `hopdong` (`MaHopDong`);

--
-- Các ràng buộc cho bảng `hopdong`
--
ALTER TABLE `hopdong`
  ADD CONSTRAINT `hopdong_ibfk_1` FOREIGN KEY (`MaKhachThue`) REFERENCES `khachthue` (`MaKhachThue`),
  ADD CONSTRAINT `hopdong_ibfk_2` FOREIGN KEY (`MaPhong`) REFERENCES `phong` (`MaPhong`);

--
-- Các ràng buộc cho bảng `kiennghi`
--
ALTER TABLE `kiennghi`
  ADD CONSTRAINT `kiennghi_ibfk_1` FOREIGN KEY (`MaKhachThue`) REFERENCES `khachthue` (`MaKhachThue`),
  ADD CONSTRAINT `kiennghi_ibfk_2` FOREIGN KEY (`MaPhong`) REFERENCES `phong` (`MaPhong`),
  ADD CONSTRAINT `kiennghi_ibfk_3` FOREIGN KEY (`MaNhanVien`) REFERENCES `nhanvien` (`MaNhanVien`);

--
-- Các ràng buộc cho bảng `taikhoan`
--
ALTER TABLE `taikhoan`
  ADD CONSTRAINT `taikhoan_ibfk_1` FOREIGN KEY (`MaNhanVien`) REFERENCES `nhanvien` (`MaNhanVien`),
  ADD CONSTRAINT `taikhoan_ibfk_2` FOREIGN KEY (`MaKhachThue`) REFERENCES `khachthue` (`MaKhachThue`);

--
-- Các ràng buộc cho bảng `thanhtoan`
--
ALTER TABLE `thanhtoan`
  ADD CONSTRAINT `thanhtoan_ibfk_1` FOREIGN KEY (`MaHoaDon`) REFERENCES `hoadon` (`MaHoaDon`),
  ADD CONSTRAINT `thanhtoan_ibfk_2` FOREIGN KEY (`MaNguoiXacNhan`) REFERENCES `nhanvien` (`MaNhanVien`);

--
-- Các ràng buộc cho bảng `thuchi`
--
ALTER TABLE `thuchi`
  ADD CONSTRAINT `thuchi_ibfk_1` FOREIGN KEY (`MaNhanVien`) REFERENCES `nhanvien` (`MaNhanVien`),
  ADD CONSTRAINT `thuchi_ibfk_2` FOREIGN KEY (`MaThanhToan`) REFERENCES `thanhtoan` (`MaThanhToan`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
