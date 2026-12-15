@props([
'module',
'title',
'indexUrl',
'editUrl',
'notice',
'fields' => [],
'links' => [],
])

<section class="ai-page ai-create-page">

    <div class="ai-crumb">

        <a href="{{ $indexUrl }}">
            {{ $module }}
        </a>

        <x-icon name="chevron-right" />

        <span>Detail</span>

    </div>

    <header class="ai-hero">

        <div>

            <p class="ai-kicker">
                {{ $module }}
            </p>

            <h1>{{ $title }}<span>.</span></h1>

        </div>

    </header>

    <div class="ai-panel ai-form-panel">

        <x-admin.feedback :notice="$notice" />

        <div class="ai-section-head ai-flex">

            <div>

                <h2>Informasi Data</h2>

                <p>Rincian informasi yang tersimpan pada sistem.</p>

            </div>

            <a class="ai-btn ai-outline" href="{{ $editUrl }}">

                <x-icon name="edit" />

                Edit Data

            </a>

        </div>

        <dl class="ai-record-detail">

            @foreach ($fields as $field)

            <div @class([ 'ai-record-field' , 'ai-span'=> $field['full'] ?? false,
                ])>

                <dt>{{ $field['label'] }}</dt>

                <dd>
                    {{ filled($field['value']) ? $field['value'] : '—' }}
                </dd>

            </div>

            @endforeach

            @if ($links)

            <div class="ai-record-field ai-span">

                <dt>Sumber Informasi</dt>

                <dd class="ai-record-links">

                    @foreach ($links as $link)

                    @if (in_array(
                    strtolower((string) parse_url(
                    $link['url'],
                    PHP_URL_SCHEME
                    )),
                    ['http', 'https'],
                    true
                    ))

                    <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer">

                        {{ $link['name'] }}

                        <x-icon name="chevron-right" class="inline-block h-3 w-3" />

                    </a>

                    @else

                    <span>{{ $link['name'] }}</span>

                    @endif

                    @endforeach

                </dd>

            </div>

            @endif

        </dl>

        <div class="ai-form-footer">

            <a class="ai-btn ai-outline" href="{{ $indexUrl }}">

                Kembali

            </a>

            <a class="ai-btn ai-primary" href="{{ $editUrl }}">

                <x-icon name="edit" />

                Edit Data

            </a>

        </div>

    </div>

</section>