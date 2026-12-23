@props(['label' => 'Lanjutkan dengan Google'])

{{-- One-click Google sign in / sign up (follows Google's sign-in button guidelines), with an "atau pakai email" divider below --}}
<div>
    <a href="{{ route('auth.google') }}"
       class="flex h-[50px] w-full items-center justify-center gap-3 rounded-lg border-[1.5px] border-[#7c90b0] bg-white text-base font-semibold text-ink transition-colors hover:border-ink focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-sun dark:border-[#6b84ab] dark:bg-night dark:text-slate-50 dark:hover:border-white">
        <svg class="h-5 w-5" viewBox="0 0 48 48" aria-hidden="true">
            <path fill="#FFC107" d="M43.611 20.083H42V20H24v8h11.303c-1.649 4.657-6.08 8-11.303 8-6.627 0-12-5.373-12-12s5.373-12 12-12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 12.955 4 4 12.955 4 24s8.955 20 20 20 20-8.955 20-20c0-1.341-.138-2.65-.389-3.917z"/>
            <path fill="#FF3D00" d="M6.306 14.691l6.571 4.819C14.655 15.108 18.961 12 24 12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 16.318 4 9.656 8.337 6.306 14.691z"/>
            <path fill="#4CAF50" d="M24 44c5.166 0 9.86-1.977 13.409-5.192l-6.19-5.238A11.91 11.91 0 0124 36c-5.202 0-9.619-3.317-11.283-7.946l-6.522 5.025C9.505 39.556 16.227 44 24 44z"/>
            <path fill="#1976D2" d="M43.611 20.083H42V20H24v8h11.303a12.04 12.04 0 01-4.087 5.571l.003-.002 6.19 5.238C36.971 39.205 44 34 44 24c0-1.341-.138-2.65-.389-3.917z"/>
        </svg>
        <span>{{ $label }}</span>
    </a>

    <div class="mt-5 mb-4 flex items-center gap-3.5 text-[15px] text-ink-soft dark:text-[#b4c5de]">
        <span class="flex-1 border-t-2 border-dashed border-[#b9cbe0] dark:border-[#3a5482]"></span>
        atau pakai email
        <span class="flex-1 border-t-2 border-dashed border-[#b9cbe0] dark:border-[#3a5482]"></span>
    </div>
</div>
