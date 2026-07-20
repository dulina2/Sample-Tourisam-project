@props([
    'position' => 'top-right', // top-right, top-left, bottom-right, bottom-left
    'showFlags' => true,
    'showNames' => true,
    'dropdown' => true,
])

<div class="language-switcher language-switcher--{{ $position }}">
    @if($dropdown)
        <div class="dropdown">
            <button class="dropdown-toggle btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="dropdown">
                @if($showFlags)
                    <span class="flag">{{ \Illuminate\Support\Facades\Blade::render('@langName(app()->getLocale())') }}</span>
                @endif
                @if($showNames)
                    <span class="name">{{ \Illuminate\Support\Facades\Blade::render('@langName(app()->getLocale())') }}</span>
                @endif
                <span class="caret">▼</span>
            </button>
            <ul class="dropdown-menu">
                @foreach(config('languages.supported') as $code => $lang)
                    <li class="dropdown-item {{ $code === app()->getLocale() ? 'active' : '' }}">
                        <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" class="language-link">
                            @if($showFlags)
                                <span class="flag">{{ $lang['flag'] }}</span>
                            @endif
                            @if($showNames)
                                <span class="name">{{ $lang['native_name'] }}</span>
                            @endif
                            @if($code === app()->getLocale())
                                <span class="check">✓</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="language-list">
            @foreach(config('languages.supported') as $code => $lang)
                <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" 
                   class="language-link {{ $code === app()->getLocale() ? 'active' : }}">
                    @if($showFlags)
                        <span class="flag">{{ $lang['flag'] }}</span>
                    @endif
                    @if($showNames)
                        <span class="name">{{ $lang['native_name'] }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    @endif
</div>

<style>
.language-switcher {
    position: relative;
    z-index: 1000;
}

.language-switcher--top-right {
    position: absolute;
    top: 1rem;
    right: 1rem;
}

.language-switcher--top-left {
    position: absolute;
    top: 1rem;
    left: 1rem;
}

.language-switcher--bottom-right {
    position: absolute;
    bottom: 1rem;
    right: 1rem;
}

.language-switcher--bottom-left {
    position: absolute;
    bottom: 1rem;
    left: 1rem;
}

.language-link {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    text-decoration: none;
    color: inherit;
    transition: background-color 0.2s;
}

.language-link:hover {
    background-color: rgba(0, 0, 0, 0.05);
}

.language-link.active {
    background-color: rgba(0, 0, 0, 0.1);
    font-weight: 600;
}

.flag {
    font-size: 1.25rem;
}

.name {
    font-size: 0.875rem;
}

.check {
    margin-left: auto;
    color: #28a745;
}

.language-list {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.language-list .language-link {
    background-color: #f8f9fa;
    border-radius: 0.25rem;
    padding: 0.25rem 0.75rem;
}

.dropdown-menu {
    min-width: 200px;
}

.dropdown-item {
    padding: 0;
}

.dropdown-item .language-link {
    width: 100%;
}
</style>
