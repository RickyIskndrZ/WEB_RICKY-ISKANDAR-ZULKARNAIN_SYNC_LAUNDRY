@if(session('success') || $errors->any() || session('error'))
    <div id="global-flash-messages" class="fixed top-20 right-6 z-50 flex flex-col gap-3 min-w-[300px] max-w-sm pointer-events-none">
        @if(session('success'))
            <div class="pointer-events-auto bg-white dark:bg-slate-800 border-l-4 border-emerald-500 shadow-lg rounded-r-lg p-4 flex items-start gap-3 transform transition-all duration-300 translate-x-0 opacity-100 flash-toast">
                <div class="text-emerald-500 shrink-0">
                    <i data-lucide="check-circle" class="w-5 h-5"></i>
                </div>
                <div class="flex-1">
                    <h4 class="text-sm font-bold text-slate-800 dark:text-slate-100">Sukses!</h4>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">{{ session('success') }}</p>
                </div>
                <button type="button" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-300" onclick="this.closest('.flash-toast').remove()">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        @endif

        @if($errors->any() || session('error'))
            <div class="pointer-events-auto bg-white dark:bg-slate-800 border-l-4 border-red-500 shadow-lg rounded-r-lg p-4 flex items-start gap-3 transform transition-all duration-300 translate-x-0 opacity-100 flash-toast">
                <div class="text-red-500 shrink-0">
                    <i data-lucide="alert-circle" class="w-5 h-5"></i>
                </div>
                <div class="flex-1">
                    <h4 class="text-sm font-bold text-slate-800 dark:text-slate-100">Terjadi Kesalahan!</h4>
                    <ul class="text-xs text-slate-600 dark:text-slate-400 mt-0.5 list-disc list-inside">
                        @if(session('error'))
                            <li>{{ session('error') }}</li>
                        @endif
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                <button type="button" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-300" onclick="this.closest('.flash-toast').remove()">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        @endif
    </div>

    <script>
        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            const toasts = document.querySelectorAll('.flash-toast');
            toasts.forEach(toast => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateX(100%)';
                setTimeout(() => toast.remove(), 300);
            });
        }, 5000);
    </script>
@endif
