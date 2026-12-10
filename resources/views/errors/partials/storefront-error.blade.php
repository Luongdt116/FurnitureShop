<section class="py-5" id="error-page-{{ $code }}" style="min-height: 58vh; display: grid; place-items: center;">
    <div class="container" style="max-width: 640px;">
        <div class="text-center p-4 p-md-5" style="background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: var(--radius-md); box-shadow: var(--shadow-sm);">
            <div class="d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px; border-radius: 50%; background: var(--accent-light); color: var(--accent); font-size: 1.6rem;">
                <i class="{{ $icon ?? 'fas fa-circle-exclamation' }}" aria-hidden="true"></i>
            </div>
            <p class="text-uppercase fw-bold mb-1" style="font-size: 0.8rem; letter-spacing: 0.12em; color: var(--accent);">
                Mã trạng thái HTTP {{ $code }}
            </p>
            <h1 class="font-heading fw-bold mb-3" style="font-size: clamp(1.6rem, 3vw, 2.2rem); color: var(--primary);">
                {{ $heading }}
            </h1>
            <p class="mb-4" style="color: var(--text-secondary); line-height: 1.7;">
                {{ $description }}
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="{{ url('/') }}" class="btn btn-primary">
                    <i class="fas fa-house" aria-hidden="true"></i> Về Trang Chủ
                </a>
                <a href="{{ url('/catalog') }}" class="btn btn-outline">
                    <i class="fas fa-couch" aria-hidden="true"></i> Xem Sản Phẩm
                </a>
            </div>
        </div>
    </div>
</section>
