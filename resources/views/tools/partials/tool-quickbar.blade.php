@php
    $activeTool = $active ?? '';
    $toolLinks = [
        ['key' => 'hub', 'label' => 'Semua Tools', 'url' => route('tools.index')],
        ['key' => 'program', 'label' => 'Program VDOT', 'url' => route('programs.realistic')],
        ['key' => 'calculator', 'label' => 'Running Lab', 'url' => route('calculator')],
        ['key' => 'pace-pro', 'label' => 'PacePro', 'url' => route('tools.pace-pro')],
        ['key' => 'route', 'label' => 'Route Builder', 'url' => route('tools.buat-rute-lari')],
        ['key' => 'shoe', 'label' => 'Shoe Analyzer', 'url' => route('tools.shoe-analyzer')],
        ['key' => 'form', 'label' => 'Form Analyzer', 'url' => route('tools.form-analyzer')],
        ['key' => 'qr', 'label' => 'QR Generator', 'url' => route('tools.qr-generator')],
        ['key' => 'shortlink', 'label' => 'Shortlink', 'url' => route('tools.shortlink')],
        ['key' => 'trackmaster', 'label' => 'TrackMaster', 'url' => route('tools.trackmaster')],
        ['key' => 'racemaster', 'label' => 'Race Master', 'url' => route('tools.race-master')],
    ];
@endphp
<nav class="rl27-tool-quickbar" aria-label="Navigasi RuangLari Tools">
    <div class="rl27-container">
        <div class="rl27-tool-quickbar-inner">
            @foreach ($toolLinks as $item)
                <a href="{{ $item['url'] }}"
                   class="rl27-tool-pill {{ $activeTool === $item['key'] ? 'is-active' : '' }}"
                   @if($activeTool === $item['key']) aria-current="page" @endif>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </div>
    </div>
</nav>
