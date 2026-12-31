@extends('layouts.app')

@section('title', 'Organizer · Bunutan')

@section('content')
@php
    $totalParticipants = $groups->sum(fn ($g) => $g['participants']->count());
    $notSpunTotal = $groups->sum(fn ($g) => $g['notSpun']->count());
    $notPickedTotal = $groups->sum(fn ($g) => $g['notPicked']->count());
    $groupBreakdown = $groups->map(fn ($g) => $g['label'].': '.$g['participants']->count())->implode(' · ');
@endphp
<div class="wrap wide">
    {{-- Header --}}
    <header class="card topbar">
        <div class="topbar-title">
            <span class="eyebrow">Bunutan Admin</span>
            <h1>Organizer</h1>
            <p class="muted subtitle">Pamahalaan ang listahan, tingnan ang status, at silipin ang resulta.</p>
        </div>
        <div class="topbar-actions">
            <a class="small-btn ghost" href="{{ route('roulette') }}">Pumunta sa bunutan</a>
            <form method="POST" action="{{ route('organizer.logout') }}">
                @csrf
                <button class="small-btn ghost" type="submit">Lumabas</button>
            </form>
        </div>
    </header>

    @if (session('status'))
        <p class="status alert-banner is-ok" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="error alert-banner is-err" role="alert">{{ $errors->first() }}</p>
    @endif

    {{-- Summary Stats --}}
    <section class="stats-grid" aria-label="Buod ng bunutan">
        <div class="card stat-card">
            <span class="stat-label">Lahat ng pangalan</span>
            <strong class="stat-value">{{ $totalParticipants }}</strong>
            <span class="stat-sub">{{ $groupBreakdown }}</span>
        </div>
        <div class="card stat-card stat-spun">
            <span class="stat-label">Nakapag-ikot na</span>
            <strong class="stat-value">{{ $draws->count() }}</strong>
            <span class="stat-sub">naitalang resulta</span>
        </div>
        <div class="card stat-card stat-pending">
            <span class="stat-label">Hindi pa bumubunot</span>
            <strong class="stat-value">{{ $notSpunTotal }}</strong>
            <span class="stat-sub">hindi pa umiikot</span>
        </div>
        <div class="card stat-card stat-available">
            <span class="stat-label">Hindi pa nabubunot</span>
            <strong class="stat-value">{{ $notPickedTotal }}</strong>
            <span class="stat-sub">available pa sa gulong</span>
        </div>
    </section>

    {{-- Magdagdag ng pangalan --}}
    <section class="card add-card stack">
        <h3>Magdagdag ng pangalan</h3>
        <form class="add-grid" method="POST" action="{{ route('organizer.participants.store') }}" autocomplete="off">
            @csrf
            <div class="add-left stack">
                <textarea name="names" id="addInput" rows="4" aria-label="Mga pangalan"
                          placeholder="I-type o i-paste ang mga pangalan dito.&#10;Isang pangalan bawat linya, o paghiwalayin ng kuwit.">{{ old('names') }}</textarea>
                <p class="muted" id="addPreview" aria-live="polite"></p>
            </div>
            <div class="add-right stack">
                <fieldset class="group-pick">
                    <legend>Idagdag bilang:</legend>
                    <div class="group-pick-options">
                        @foreach (\App\Models\Participant::GROUPS as $key => $label)
                            <label class="radio-card" data-group="{{ $key }}">
                                <input type="radio" name="group" value="{{ $key }}" @checked(old('group', 'matanda') === $key)>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <button class="small-btn add-submit" type="submit">Idagdag</button>
            </div>
        </form>
    </section>

    {{-- Hanapin: sinasala ang mga listahan at ang resulta habang nagta-type --}}
    <section class="search-bar stack">
        <div class="search-box">
            <svg class="search-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true">
                <circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/>
                <path d="M20 20l-3.5-3.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            </svg>
            <input type="search" id="orgSearch" placeholder="Hanapin ang pangalan sa Matanda, Bata, at resulta…" aria-label="Hanapin ang pangalan" autocomplete="off">
        </div>
        <p class="muted search-info" id="orgSearchInfo" aria-live="polite" hidden></p>
    </section>

    {{-- 2 vertical scrollable lists: Matanda & Bata --}}
    <div class="groups-grid">
        @foreach ($groups as $group)
            @php
                $gTotal = $group['participants']->count();
                $gSpun = $gTotal - $group['notSpun']->count();
            @endphp
            <section class="card org-group" data-group="{{ $group['key'] }}">
                <div class="group-head">
                    <h3>{{ $group['label'] }} ({{ $gTotal }})</h3>
                    <span class="group-meta">{{ $gSpun }}/{{ $gTotal }} nakapag-ikot</span>
                </div>
                <div class="plist-scroll">
                    <ul class="plist">
                        @forelse ($group['participants'] as $p)
                            @php
                                $isSpun = in_array($p->id, $spunIds);
                                $isPicked = in_array($p->id, $pickedIds);
                                $presetName = $p->preset_pick_id
                                    ? ($group['participants']->firstWhere('id', $p->preset_pick_id)?->name ?? '—')
                                    : null;
                                $hasTags = $isSpun || $isPicked || $p->previous_pick_id || $p->preset_pick_id;
                            @endphp
                            <li data-name="{{ $p->name }}">
                                <span class="pnum">{{ $p->number }}</span>
                                <span class="pname">{{ $p->name }}</span>
                                @if ($hasTags)
                                    <div class="tags">
                                        @if ($isSpun)
                                            <span class="tag-pill is-spun">nakapag-ikot</span>
                                        @endif
                                        @if ($isPicked)
                                            <span class="tag-pill is-picked">nabunot na</span>
                                        @endif
                                        @if ($p->previous_pick_id)
                                            <span class="tag-pill is-second">may 2nd chance</span>
                                        @endif
                                        @if ($p->preset_pick_id)
                                            <span class="tag-pill is-preset">nakatakda: {{ $presetName }}</span>
                                        @endif
                                    </div>
                                @endif
                                <span class="row-actions">
                                    @if ($isSpun)
                                        <form method="POST" action="{{ route('organizer.participants.second-chance', $p) }}" class="second-chance-form" data-name="{{ $p->name }}">
                                            @csrf
                                            <button class="remove second-chance" type="submit" aria-label="Bigyan ng 2nd chance si {{ $p->name }}">2nd chance</button>
                                        </form>
                                    @endif
                                    <button class="remove edit-toggle" type="button" aria-label="Baguhin si {{ $p->name }}">Baguhin</button>
                                    <form method="POST" action="{{ route('organizer.participants.group', $p) }}">
                                        @csrf @method('PATCH')
                                        <button class="remove" type="submit">Ilipat sa {{ $group['key'] === 'matanda' ? 'Bata' : 'Matanda' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('organizer.participants.destroy', $p) }}">
                                        @csrf @method('DELETE')
                                        <button class="remove is-delete" type="submit" aria-label="Alisin si {{ $p->name }}">Alisin</button>
                                    </form>
                                </span>
                                <form class="edit-form" method="POST" action="{{ route('organizer.participants.update', $p) }}" autocomplete="off" hidden>
                                    @csrf @method('PATCH')
                                    <input type="text" name="name" value="{{ $p->name }}" maxlength="60" aria-label="Bagong spelling ng {{ $p->name }}" required>
                                    <label class="preset-pick">
                                        <span>Mabubunot niya</span>
                                        <select name="preset_pick_id">
                                            <option value="">Random (walang nakatakda)</option>
                                            @foreach ($group['participants'] as $other)
                                                @continue($other->id === $p->id)
                                                <option value="{{ $other->id }}" @selected($p->preset_pick_id === $other->id)>{{ $other->name }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <button class="small-btn" type="submit">I-save</button>
                                    <button class="small-btn ghost edit-cancel" type="button">Kanselahin</button>
                                </form>
                            </li>
                        @empty
                            <li class="empty">Wala pang pangalan dito.</li>
                        @endforelse
                        @if ($group['participants']->isNotEmpty())
                            <li class="empty no-match" hidden>Walang tugmang pangalan dito.</li>
                        @endif
                    </ul>
                </div>
            </section>
        @endforeach
    </div>

    {{-- Status panels side by side --}}
    <div class="status-grid">
        {{-- Hindi pa bumubunot: mga hindi pa nakakapag-ikot, bawat grupo --}}
        <section class="card stack status-panel">
            <div class="panel-head">
                <h3>Hindi pa bumubunot ({{ $notSpunTotal }})</h3>
                <p class="muted panel-sub">Mga hindi pa nakakapag-ikot ng gulong.</p>
            </div>
            <div class="unpicked">
                @foreach ($groups as $group)
                    <div class="unpicked-group" data-group="{{ $group['key'] }}">
                        <h4>{{ $group['label'] }} <span class="count-badge">{{ $group['notSpun']->count() }}</span></h4>
                        @if ($group['notSpun']->isEmpty())
                            <p class="muted">{{ $group['participants']->isEmpty() ? 'Wala pang pangalan dito.' : 'Nakabunot na ang lahat.' }}</p>
                        @else
                            <ul>
                                @foreach ($group['notSpun'] as $p)
                                    <li><span class="pnum">{{ $p->number }}</span> <span>{{ $p->name }}</span></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Hindi pa nabubunot: mga pangalang available pa sa gulong, bawat grupo --}}
        <section class="card stack status-panel">
            <div class="panel-head">
                <h3>Hindi pa nabubunot ({{ $notPickedTotal }})</h3>
                <p class="muted panel-sub">Mga pangalang available pa at hindi pa napipili sa gulong.</p>
            </div>
            <div class="unpicked">
                @foreach ($groups as $group)
                    <div class="unpicked-group" data-group="{{ $group['key'] }}">
                        <h4>{{ $group['label'] }} <span class="count-badge">{{ $group['notPicked']->count() }}</span></h4>
                        @if ($group['notPicked']->isEmpty())
                            <p class="muted">{{ $group['participants']->isEmpty() ? 'Wala pang pangalan dito.' : 'Nabunot na ang lahat.' }}</p>
                        @else
                            <ul>
                                @foreach ($group['notPicked'] as $p)
                                    <li><span class="pnum">{{ $p->number }}</span> <span>{{ $p->name }}</span></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    {{-- Resulta --}}
    <section class="card stack results-card">
        <h3>Resulta ({{ $draws->count() }})</h3>
        <details class="reveal-results">
            <summary class="small-btn ghost">Ipakita kung sino ang nakabunot kanino</summary>
            <div class="results">
                @if ($draws->isEmpty())
                    <p class="muted">Wala pang nag-iikot.</p>
                @else
                    <div class="results-search">
                        <div class="search-box">
                            <svg class="search-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/>
                                <path d="M20 20l-3.5-3.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                            <input type="search" id="resultsSearch" placeholder="Hanapin sa resulta (nag-ikot, nabunot, grupo, blg.)…" aria-label="Hanapin sa resulta" autocomplete="off">
                        </div>
                        <p class="muted results-search-info" id="resultsSearchInfo" aria-live="polite" hidden></p>
                    </div>
                    <div class="results-table-wrap">
                        <table>
                            <thead><tr><th>Nag-ikot</th><th>Grupo</th><th>Nabunot</th></tr></thead>
                            <tbody>
                                @foreach ($draws as $d)
                                    @php
                                        $groupLabel = \App\Models\Participant::GROUPS[$d->group] ?? $d->group;
                                    @endphp
                                    <tr data-name="{{ $d->spinner_name }} {{ $d->picked_name }} {{ $groupLabel }} Blg. {{ $d->picked_number }}">
                                        <td data-label="Nag-ikot">{{ $d->spinner_name }}</td>
                                        <td data-label="Grupo"><span class="group-pill" data-group="{{ $d->group }}">{{ $groupLabel }}</span></td>
                                        <td class="num" data-label="Nabunot"><span class="res-value"><span class="res-num">Blg. {{ $d->picked_number }}</span> · {{ $d->picked_name }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="muted no-match" id="resultsNoMatch" hidden>Walang tugmang resulta.</p>
                @endif
            </div>
        </details>
    </section>

    {{-- Magsimula ulit --}}
    <section class="card reset-card">
        <div class="reset-copy">
            <h3>Magsimula ulit</h3>
            <p class="muted">Buburahin ang lahat ng ikot at resulta. Mananatili ang mga pangalan.</p>
        </div>
        <details class="confirm">
            <summary class="small-btn ghost">Magsimula ulit</summary>
            <form class="confirm-body" method="POST" action="{{ route('organizer.reset') }}">
                @csrf
                <span>Sigurado ka bang buburahin ang lahat ng resulta?</span>
                <button class="small-btn danger" type="submit">Oo, magsimula ulit</button>
            </form>
        </details>
    </section>
</div>
@endsection

@push('scripts')
<script>
// Preview how a pasted list will be split (the server does the real split).
(function () {
  const input = document.getElementById("addInput"), out = document.getElementById("addPreview");
  const norm = s => s.trim().replace(/\s+/g, " ").toLowerCase();
  function splitNames(text) {
    const seen = new Set();
    return text.split(/[\r\n\t,;]+/)
      .map(s => s.replace(/^\s*(\d+\s*[.):\-]|[-•*·–])\s*/, "").trim().replace(/\s+/g, " ").slice(0, 60))
      .filter(s => s && !/^\d+$/.test(s) && !seen.has(norm(s)) && seen.add(norm(s)));
  }
  function update() {
    const n = splitNames(input.value);
    out.textContent = n.length > 1 ? n.length + " pangalan ang nakita: " + n.join(", ") : "";
  }
  input.addEventListener("input", update);
  update();

  // Hanapin: hide names (and results) that don't match what's typed
  const search = document.getElementById("orgSearch"), info = document.getElementById("orgSearchInfo");
  const resultsSearch = document.getElementById("resultsSearch");
  const resultsInfo = document.getElementById("resultsSearchInfo");
  const resultsNoMatch = document.getElementById("resultsNoMatch");

  function filterResults() {
    const qOrg = norm(search.value);
    const qRes = resultsSearch ? norm(resultsSearch.value) : "";
    const rows = document.querySelectorAll(".results tbody tr[data-name]");
    let shown = 0;
    rows.forEach(tr => {
      const hay = norm(tr.dataset.name);
      const hit = (!qOrg || hay.includes(qOrg)) && (!qRes || hay.includes(qRes));
      tr.hidden = !hit;
      if (hit) shown++;
    });
    if (resultsInfo) {
      const active = qOrg !== "" || qRes !== "";
      resultsInfo.hidden = !active;
      resultsInfo.textContent = shown + " sa " + rows.length + " na resulta ang tugma.";
    }
    if (resultsNoMatch) resultsNoMatch.hidden = shown > 0;
  }

  search.addEventListener("input", () => {
    const q = norm(search.value);
    let shown = 0, total = 0;
    document.querySelectorAll(".org-group").forEach(section => {
      let groupShown = 0;
      section.querySelectorAll("li[data-name]").forEach(li => {
        const hit = !q || norm(li.dataset.name).includes(q);
        li.hidden = !hit; total++; if (hit) { shown++; groupShown++; }
      });
      const none = section.querySelector(".no-match");
      if (none) none.hidden = groupShown > 0;
    });
    filterResults();
    info.hidden = !q;
    info.textContent = shown + " sa " + total + " na pangalan ang tugma.";
  });

  if (resultsSearch) {
    resultsSearch.addEventListener("input", filterResults);
  }

  // 2nd chance erases a result, so ask first
  document.querySelectorAll(".second-chance-form").forEach(form => form.addEventListener("submit", e => {
    if (!confirm("Bigyan ng 2nd chance si " + form.dataset.name + "?\n\nMabubura ang resulta niya, ibabalik sa gulong ang nabunot niya, at puwede siyang umikot ulit.")) e.preventDefault();
  }));

  // Baguhin: open the spelling form under the name; Kanselahin closes it
  document.querySelectorAll(".plist li[data-name]").forEach(li => {
    const form = li.querySelector(".edit-form"), field = form.querySelector("input[name=name]");
    li.querySelector(".edit-toggle").addEventListener("click", () => {
      form.hidden = !form.hidden;
      if (!form.hidden) { field.focus(); field.select(); }
    });
    li.querySelector(".edit-cancel").addEventListener("click", () => { field.value = li.dataset.name; form.hidden = true; });
  });
})();
</script>
@endpush
