@extends('layouts.app')

@section('title', 'Organizer · Bunutan')

@section('content')
<div class="wrap wide">
    <div class="topbar">
        <h1>Organizer</h1>
        <form method="POST" action="{{ route('organizer.logout') }}">
            @csrf
            <button class="small-btn ghost" type="submit">Lumabas</button>
        </form>
    </div>

    @if (session('status'))
        <p class="status" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="error" role="alert">{{ $errors->first() }}</p>
    @endif

    {{-- Magdagdag ng pangalan --}}
    <section class="stack">
        <h3>Magdagdag ng pangalan</h3>
        <form class="stack" method="POST" action="{{ route('organizer.participants.store') }}" autocomplete="off">
            @csrf
            <textarea name="names" id="addInput" rows="5" aria-label="Mga pangalan"
                      placeholder="I-type o i-paste ang mga pangalan dito.&#10;Isang pangalan bawat linya, o paghiwalayin ng kuwit.">{{ old('names') }}</textarea>
            <p class="muted" id="addPreview" aria-live="polite"></p>
            <fieldset class="group-pick">
                <legend>Idagdag bilang:</legend>
                @foreach (\App\Models\Participant::GROUPS as $key => $label)
                    <label><input type="radio" name="group" value="{{ $key }}" @checked(old('group', 'matanda') === $key)> {{ $label }}</label>
                @endforeach
            </fieldset>
            <button class="small-btn" type="submit">Idagdag</button>
        </form>
    </section>

    {{-- Hanapin: sinasala ang mga listahan at ang resulta habang nagta-type --}}
    <section class="stack">
        <input type="search" id="orgSearch" placeholder="Hanapin ang pangalan…" aria-label="Hanapin ang pangalan" autocomplete="off">
        <p class="muted" id="orgSearchInfo" aria-live="polite" hidden></p>
    </section>

    {{-- Listahan bawat grupo --}}
    @foreach ($groups as $group)
        <section class="stack org-group">
            <h3>{{ $group['label'] }} ({{ $group['participants']->count() }})</h3>
            <ul class="plist">
                @forelse ($group['participants'] as $p)
                    @php
                        $tags = collect([
                            in_array($p->id, $spunIds) ? 'nakapag-ikot' : null,
                            in_array($p->id, $pickedIds) ? 'nabunot na' : null,
                            $p->previous_pick_id ? 'may 2nd chance' : null,
                            $p->preset_pick_id ? 'nakatakda: '.($group['participants']->firstWhere('id', $p->preset_pick_id)?->name ?? '—') : null,
                        ])->filter()->implode(' · ');
                    @endphp
                    <li data-name="{{ $p->name }}">
                        <span class="pnum">{{ $p->number }}</span>
                        <span class="pname">{{ $p->name }}</span>
                        @if ($tags !== '')
                            <span class="tag">{{ $tags }}</span>
                        @endif
                        <span class="row-actions">
                            @if (in_array($p->id, $spunIds))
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
                                <button class="remove" type="submit" aria-label="Alisin si {{ $p->name }}">Alisin</button>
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
        </section>
    @endforeach

    {{-- Hindi pa bumubunot: mga hindi pa nakakapag-ikot, bawat grupo --}}
    <section class="stack">
        <h3>Hindi pa bumubunot ({{ $groups->sum(fn ($g) => $g['notSpun']->count()) }})</h3>
        <div class="unpicked">
            @foreach ($groups as $group)
                <div class="unpicked-group">
                    <h4>{{ $group['label'] }} ({{ $group['notSpun']->count() }})</h4>
                    @if ($group['notSpun']->isEmpty())
                        <p class="muted">{{ $group['participants']->isEmpty() ? 'Wala pang pangalan dito.' : 'Nakabunot na ang lahat.' }}</p>
                    @else
                        <ul>
                            @foreach ($group['notSpun'] as $p)
                                <li><span class="pnum">{{ $p->number }}</span> {{ $p->name }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    {{-- Hindi pa nabubunot: mga pangalang available pa sa gulong, bawat grupo --}}
    <section class="stack">
        <h3>Hindi pa nabubunot ({{ $groups->sum(fn ($g) => $g['notPicked']->count()) }})</h3>
        <p class="muted">Mga pangalang available pa at hindi pa napipili sa gulong.</p>
        <div class="unpicked">
            @foreach ($groups as $group)
                <div class="unpicked-group">
                    <h4>{{ $group['label'] }} ({{ $group['notPicked']->count() }})</h4>
                    @if ($group['notPicked']->isEmpty())
                        <p class="muted">{{ $group['participants']->isEmpty() ? 'Wala pang pangalan dito.' : 'Nabunot na ang lahat.' }}</p>
                    @else
                        <ul>
                            @foreach ($group['notPicked'] as $p)
                                <li><span class="pnum">{{ $p->number }}</span> {{ $p->name }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    {{-- Resulta --}}
    <section class="stack">
        <h3>Resulta ({{ $draws->count() }})</h3>
        <details class="reveal-results">
            <summary class="small-btn ghost">Ipakita kung sino ang nakabunot kanino</summary>
            <div class="results">
                @if ($draws->isEmpty())
                    <p class="muted">Wala pang nag-iikot.</p>
                @else
                    <div class="results-search">
                        <input type="search" id="resultsSearch" placeholder="Hanapin sa resulta (nag-ikot, nabunot, grupo, blg.)…" aria-label="Hanapin sa resulta" autocomplete="off">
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
                                        <td data-label="Grupo">{{ $groupLabel }}</td>
                                        <td class="num" data-label="Nabunot"><span class="res-num">Blg. {{ $d->picked_number }}</span> · {{ $d->picked_name }}</td>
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
    <section class="stack">
        <details class="confirm">
            <summary class="small-btn ghost">Magsimula ulit</summary>
            <form class="confirm-body" method="POST" action="{{ route('organizer.reset') }}">
                @csrf
                <span>Buburahin ang lahat ng ikot at resulta. Mananatili ang mga pangalan.</span>
                <button class="small-btn danger" type="submit">Oo, magsimula ulit</button>
            </form>
        </details>
    </section>

    <p class="center"><a class="link" href="{{ route('roulette') }}">Pumunta sa bunutan</a></p>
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
