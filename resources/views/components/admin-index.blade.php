@props(['title', 'subtitle' => null, 'createRoute' => null, 'createLabel' => 'Tambah Data', 'pagination' => null])

<div class="space-y-5">
    <div class="page-head !mb-0">
        <div>
            <h2 class="page-title">{{ $title }}</h2>
            @if($subtitle)
                <p class="page-sub">{{ $subtitle }}</p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            @isset($actions)
                {{ $actions }}
            @endisset
            @if($createRoute)
                <a href="{{ $createRoute }}" class="btn-primary"><i data-lucide="plus"></i> {{ $createLabel }}</a>
            @endif
        </div>
    </div>

    @isset($stats)
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            {{ $stats }}
        </div>
    @endisset

    @isset($sisipan)
        {{ $sisipan }}
    @endisset

    @isset($filters)
        <div class="card card-body">
            {{ $filters }}
        </div>
    @endisset

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-xs font-semibold text-slate-500">
                        {{ $tableHead }}
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    {{ $slot }}
                </tbody>
            </table>
        </div>

        @if($pagination && $pagination->hasPages())
            <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                {{ $pagination->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
