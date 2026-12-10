@foreach ($navGroups as $group)
    <p class="sidebar-label">{{ $group['label'] }}</p>
    <div class="mb-5 space-y-1">
        @foreach ($group['items'] as $item)
            <a href="{{ route($item['route']) }}" @class(['sidebar-link', 'sidebar-link-active' => $item['active']]) @if ($item['active']) aria-current="page" @endif>
                <x-icon :name="$item['icon']" :size="20" />
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </div>
@endforeach
