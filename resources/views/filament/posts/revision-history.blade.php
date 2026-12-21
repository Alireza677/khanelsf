<div dir="rtl">
    <p>۳۰ نسخه اخیر؛ بازگردانی از MCP فقط روی پیش‌نویس مجاز است.</p>
    <ul>
        @forelse ($revisions as $revision)
            <li>#{{ $revision->revision_number }} — {{ $revision->event }} — {{ $revision->created_at }} — {{ $revision->snapshot['title'] ?? '' }}</li>
        @empty
            <li>پس از نخستین ذخیره، تاریخچه ثبت می‌شود.</li>
        @endforelse
    </ul>
</div>
