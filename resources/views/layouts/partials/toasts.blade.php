<!-- Flash Toast Notifications (Bootstrap Style) -->
@if (session('success'))
  <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
       class="toast show align-items-center text-bg-dark border-0 position-fixed bottom-0 end-0 m-3 z-3" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="d-flex">
      <div class="toast-body d-flex align-items-center gap-2">
        <i class="bi bi-check-circle-fill text-success"></i>
        <span>{{ session('success') }}</span>
      </div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" @click="show = false"></button>
    </div>
  </div>
@endif

@if (session('error'))
  <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
       class="toast show align-items-center text-bg-danger border-0 position-fixed bottom-0 end-0 m-3 z-3" role="alert">
    <div class="d-flex">
      <div class="toast-body d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <span>{{ session('error') }}</span>
      </div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" @click="show = false"></button>
    </div>
  </div>
@endif

@if (session('info'))
  <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
       class="toast show align-items-center text-bg-primary border-0 position-fixed bottom-0 end-0 m-3 z-3" role="alert">
    <div class="d-flex">
      <div class="toast-body d-flex align-items-center gap-2">
        <i class="bi bi-info-circle-fill"></i>
        <span>{{ session('info') }}</span>
      </div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" @click="show = false"></button>
    </div>
  </div>
@endif

@if (isset($errors) && $errors->any())
  <div x-data="{ show: true }" x-show="show"
       class="toast show align-items-center text-bg-danger border-0 position-fixed bottom-0 end-0 m-3 z-3" role="alert">
    <div class="d-flex">
      <div class="toast-body d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-circle-fill"></i>
        <span>{{ $errors->first() }}</span>
      </div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" @click="show = false"></button>
    </div>
  </div>
@endif
