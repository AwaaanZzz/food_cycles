<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the Gemini quota: one request to the AI at a time per user, and the same request sent twice is answered once.
 * The page itself is locked while the AI works (resources/js/cooking.js); this also covers a reload or a second tab.
 */
class CookOnce
{
    /** Longer than the AI may take with all its fallback models, for when PHP is killed before it can release the lock. */
    private const LONGEST_SECONDS = 300;

    /** A server that handles one request at a time runs the second one right after the first. */
    private const REPEAT_SECONDS = 10;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user()->id;
        $answer = "cook-answer:{$user}:" . $this->fingerprint($request);

        if ($url = Cache::get($answer)) {
            return redirect()->to($url)->with('success', 'Permintaan yang sama terkirim dua kali, jadi hanya dibuat satu.');
        }

        $lock = Cache::lock("cook:{$user}", self::LONGEST_SECONDS);
        if (!$lock->get()) {
            return back()->withInput($request->except('photo'))
                ->with('warning', 'Masih ada masakan yang sedang diracik. Tunggu sebentar, hasilnya muncul di halaman Riwayat atau Menu mingguan.');
        }
        register_shutdown_function(fn () => $lock->release()); // also when PHP runs out of time

        try {
            $response = $next($request);
            $failed = array_intersect(['error', 'errors'], $request->session()->get('_flash.new', []));
            if ($response instanceof RedirectResponse && !$failed) {
                Cache::put($answer, $response->getTargetUrl(), self::REPEAT_SECONDS);
            }

            return $response;
        } finally {
            $lock->release();
        }
    }

    private function fingerprint(Request $request): string
    {
        $files = array_map(fn (UploadedFile $file) => hash_file('sha256', $file->getRealPath()), array_filter($request->allFiles(), fn ($file) => $file instanceof UploadedFile && $file->isValid()));

        return hash('sha256', $request->path() . json_encode([$request->except(['_token', ...array_keys($files)]), $files]));
    }
}
