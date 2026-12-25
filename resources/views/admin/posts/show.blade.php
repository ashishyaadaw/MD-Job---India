<x-layouts.admin :title="'Post #'.$post->id">
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <p class="mb-2 text-[13px]">Status: <b>{{ $post->status }}</b> @if ($post->rejection_reason) — {{ $post->rejection_reason }}@endif @if ($post->trashed()) (deleted by author)@endif</p>
            <x-post-card :post="$post" />
        </div>
        <form method="POST" action="{{ route('admin.posts.moderate', $post->id) }}" class="space-y-3 rounded-2xl border surface p-4 text-[13px]">
            @csrf
            <p class="font-semibold">Decision</p>
            @foreach (['approved' => 'Approve / publish', 'rejected' => 'Reject', 'removed' => 'Remove from feed', 'restored' => 'Restore'] as $k => $label)
                <label class="flex items-center gap-2"><input type="radio" name="decision" value="{{ $k }}" required> {{ $label }}</label>
            @endforeach
            <textarea name="reason" rows="2" maxlength="1000" placeholder="Reason (required for reject/remove; shown to the employer)" class="input"></textarea>
            <x-button type="submit">Record decision</x-button>
        </form>
    </div>
</x-layouts.admin>
