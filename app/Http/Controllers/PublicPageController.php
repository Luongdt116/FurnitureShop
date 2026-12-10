<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PublicPageController extends Controller
{
    public function about(): View
    {
        return view('storefront.page', [
            'title' => 'Câu Chuyện Thương Hiệu AURA LIVING',
            'subtitle' => 'Kiến tạo phong cách sống Bắc Âu vượt thời gian',
            'content' => 'AURA LIVING tự hào mang đến các bộ sưu tập nội thất tối giản, thanh lịch, kết hợp hoàn hảo giữa nét mộc mạc của gỗ sồi tự nhiên và công nghệ gia công chuẩn E1 châu Âu. Từng đường nét thiết kế đều được chăm chút tỉ mỉ nhằm tôn vinh sự ấm cúng trong mỗi không gian sống gia đình.',
        ]);
    }

    public function contact(): View
    {
        return view('storefront.page', [
            'title' => 'Liên Hệ & Trải Nghiệm Showroom',
            'subtitle' => 'Đội ngũ tư vấn thiết kế nội thất luôn sẵn sàng lắng nghe bạn',
            'content' => 'Showroom AURA LIVING: 720A Điện Biên Phủ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh.<br>Hotline: 1800 6868 (Miễn phí cước) &bull; Email: contact@auraliving.vn &bull; Giờ mở cửa: 08:30 - 21:00 hàng ngày.',
        ]);
    }

    public function terms(): View
    {
        return view('storefront.page', [
            'title' => 'Điều Khoản Dịch Vụ & Sử Dụng',
            'subtitle' => 'Quy định bảo vệ quyền lợi khách hàng và giao dịch minh bạch',
            'content' => 'Khi mua sắm tại AURA LIVING, quý khách được đảm bảo quyền lợi đổi trả minh bạch trong 7 ngày, bảo hành kết cấu 5 năm cho các sản phẩm gỗ tự nhiên, và miễn phí vận chuyển tận căn hộ.',
        ]);
    }

    public function returns(): View
    {
        return view('storefront.page', [
            'title' => 'Chính Sách Đổi Trả & Bảo Hành Minh Bạch',
            'subtitle' => 'Quy trình giải quyết nhanh chóng trong 7 ngày theo chuẩn kiểm định',
            'content' => 'Áp dụng cho mọi sản phẩm phát hiện lỗi kỹ thuật gia công hoặc hư hỏng trong quá trình vận chuyển. Đổi hàng mới giữ nguyên quyền lợi bảo hành hoặc hoàn tiền 100% qua phương thức thanh toán ban đầu.',
        ]);
    }
}
