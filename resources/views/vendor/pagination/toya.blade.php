@if ($paginator->hasPages())
    @once
        <style>
            .toya-pag-wrap {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                flex-wrap: wrap;
                padding: 4px 0;
                font-family: inherit;
            }
            .toya-pag-info {
                font-size: 12.5px;
                color: #475569;
                font-weight: 500;
            }
            .toya-pag-info strong {
                color: #0f172a;
                font-weight: 700;
            }
            .toya-pag-controls {
                display: flex;
                align-items: center;
                gap: 6px;
                flex-wrap: wrap;
            }
            .toya-pag-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 34px;
                height: 34px;
                padding: 0 10px;
                border-radius: 8px;
                border: 1px solid #cbd5e1;
                background: #ffffff;
                color: #1e293b;
                font-size: 12.5px;
                font-weight: 600;
                text-decoration: none;
                cursor: pointer;
                transition: all 0.15s ease;
                user-select: none;
                line-height: 1;
            }
            .toya-pag-btn:hover:not(.is-disabled):not(.is-active) {
                background: #f1f5f9;
                border-color: #94a3b8;
                color: #0f172a;
            }
            .toya-pag-btn.is-active {
                background: #1d6fe8;
                border-color: #1d6fe8;
                color: #ffffff;
                box-shadow: 0 1px 3px rgba(29, 111, 232, 0.25);
                cursor: default;
            }
            .toya-pag-btn.is-disabled {
                background: #f8fafc;
                border-color: #e2e8f0;
                color: #94a3b8;
                cursor: not-allowed;
                pointer-events: none;
            }
            .toya-pag-dots {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 24px;
                height: 34px;
                color: #64748b;
                font-size: 13px;
                font-weight: 700;
                letter-spacing: 1px;
            }
            .toya-pag-jump {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                margin-left: 6px;
                padding-left: 10px;
                border-left: 1px solid #e2e8f0;
                font-size: 12px;
                color: #475569;
                font-weight: 500;
            }
            .toya-pag-jump input {
                width: 54px;
                height: 32px;
                padding: 0 7px;
                border: 1px solid #cbd5e1;
                border-radius: 7px;
                font-size: 12.5px;
                font-weight: 600;
                color: #0f172a;
                text-align: center;
                background: #ffffff;
            }
            .toya-pag-jump input:focus {
                outline: none;
                border-color: #1d6fe8;
                box-shadow: 0 0 0 2px rgba(29, 111, 232, 0.15);
            }
            .toya-pag-jump button {
                height: 32px;
                padding: 0 10px;
                border-radius: 7px;
                border: 1px solid #cbd5e1;
                background: #f8fafc;
                color: #1e293b;
                font-size: 12px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.15s ease;
            }
            .toya-pag-jump button:hover {
                background: #1d6fe8;
                border-color: #1d6fe8;
                color: #ffffff;
            }
            @media (max-width: 640px) {
                .toya-pag-wrap {
                    flex-direction: column;
                    align-items: center;
                    text-align: center;
                }
                .toya-pag-jump {
                    margin-left: 0;
                    padding-left: 0;
                    border-left: none;
                    margin-top: 4px;
                }
            }
        </style>
    @endonce

    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $pageName = $paginator->getPageName();

        $windowStart = max(1, $current - 2);
        $windowEnd = min($last, $current + 2);
        if ($current <= 3) {
            $windowEnd = min($last, 5);
        }
        if ($current >= $last - 2) {
            $windowStart = max(1, $last - 4);
        }
    @endphp

    <nav class="toya-pag-wrap" role="navigation" aria-label="Navigasi Halaman">
        <div class="toya-pag-info">
            Menampilkan <strong>{{ number_format($paginator->firstItem() ?? 0, 0, ',', '.') }}</strong>–<strong>{{ number_format($paginator->lastItem() ?? 0, 0, ',', '.') }}</strong>
            dari <strong>{{ number_format($paginator->total(), 0, ',', '.') }}</strong> data
            <span style="color:#94a3b8;margin:0 4px;">•</span>
            Hal. <strong>{{ $current }}</strong> / {{ $last }}
        </div>

        <div class="toya-pag-controls">
            @if ($paginator->onFirstPage())
                <span class="toya-pag-btn is-disabled" aria-disabled="true">&lsaquo; Sebelumnya</span>
            @else
                <a class="toya-pag-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">&lsaquo; Sebelumnya</a>
            @endif

            @if ($windowStart > 1)
                <a class="toya-pag-btn" href="{{ $paginator->url(1) }}">1</a>
                @if ($windowStart > 2)
                    <span class="toya-pag-dots">&hellip;</span>
                @endif
            @endif

            @for ($p = $windowStart; $p <= $windowEnd; $p++)
                @if ($p === $current)
                    <span class="toya-pag-btn is-active" aria-current="page">{{ $p }}</span>
                @else
                    <a class="toya-pag-btn" href="{{ $paginator->url($p) }}">{{ $p }}</a>
                @endif
            @endfor

            @if ($windowEnd < $last)
                @if ($windowEnd < $last - 1)
                    <span class="toya-pag-dots">&hellip;</span>
                @endif
                <a class="toya-pag-btn" href="{{ $paginator->url($last) }}">{{ $last }}</a>
            @endif

            @if ($paginator->hasMorePages())
                <a class="toya-pag-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya &rsaquo;</a>
            @else
                <span class="toya-pag-btn is-disabled" aria-disabled="true">Berikutnya &rsaquo;</span>
            @endif

            @if ($last > 5)
                <form method="GET" action="{{ url()->current() }}" class="toya-pag-jump" data-no-loading="true">
                    @foreach (request()->except($pageName) as $qKey => $qVal)
                        @if (is_array($qVal))
                            @foreach ($qVal as $subVal)
                                <input type="hidden" name="{{ $qKey }}[]" value="{{ $subVal }}">
                            @endforeach
                        @else
                            <input type="hidden" name="{{ $qKey }}" value="{{ $qVal }}">
                        @endif
                    @endforeach
                    <label for="toyaJumpPage_{{ $pageName }}">Ke hal.</label>
                    <input type="number"
                           id="toyaJumpPage_{{ $pageName }}"
                           name="{{ $pageName }}"
                           min="1"
                           max="{{ $last }}"
                           value="{{ $current }}"
                           aria-label="Lompat ke halaman">
                    <button type="submit">Buka</button>
                </form>
            @endif
        </div>
    </nav>
@endif
