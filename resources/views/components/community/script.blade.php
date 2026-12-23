{{-- Alpine state of a community post: save, share and the score. Rendered once per page. --}}
@once
<script>
    window.communityPost = function ({ id, saved, saves, saveUrl, shareUrl, title }) {
        return {
            id, saved, saves,
            busy: false,
            copied: false,
            asked: false, // "Kenapa resep ini?" is open
            async toggle() {
                if (this.busy) return;
                this.busy = true;
                try {
                    const res = await fetch(saveUrl, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content, 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (data.success) {
                        // Keep every copy of this recipe on the page (other feed tabs) in sync
                        this.$dispatch('community-saved', { id: this.id, saved: data.is_saved, saves: data.saves ?? this.saves });
                    }
                } catch (e) {
                    this.$refs.fallback.submit();
                } finally { this.busy = false; }
            },
            synced(detail) {
                if (detail.id === this.id) { this.saved = detail.saved; this.saves = detail.saves; }
            },
            async share() {
                if (navigator.share) {
                    try { await navigator.share({ title, text: 'Coba resep ini di FoodCycle!', url: shareUrl }); return; } catch (e) { if (e.name === 'AbortError') return; }
                }
                try { await navigator.clipboard.writeText(shareUrl); } catch (e) { window.prompt('Salin tautan ini:', shareUrl); }
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            },
        };
    };
</script>
@endonce
