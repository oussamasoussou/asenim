{{--
    Destinataires d'un document.
    Variables : $current (member_type), $toMembers (bool), $toBoard (bool)
--}}
@php
    $isAdmin = auth()->user()->isAdmin();
    $boardLinked = \App\Models\BoardMember::whereNotNull('user_id')->count();
@endphp

@if ($isAdmin)
    <fieldset class="mb-3">
        {{-- Valeurs par défaut si une case est décochée. Placées avant la légende : Bootstrap
             fait « legend + * { clear: left } », l'élément suivant la légende doit être la grille. --}}
        <input type="hidden" name="send_to_members" value="0">
        <input type="hidden" name="send_to_board" value="0">
        <legend class="form-label">Envoyer à<span class="req" aria-hidden="true">*</span></legend>
        <div class="segmented">
            <input type="checkbox" name="send_to_members" id="send-members" value="1" @checked($toMembers) data-recipient="members">
            <label for="send-members"><i class="bx bx-group"></i><span><strong>Tous les membres</strong><small>Visible dans l’espace Documents des membres</small></span></label>
            <input type="checkbox" name="send_to_board" id="send-board" value="1" @checked($toBoard)>
            <label for="send-board"><i class="bx bx-id-card"></i><span><strong>Bureau exécutif</strong>
                <small>{{ $boardLinked }} {{ $boardLinked > 1 ? 'membres reliés' : 'membre relié' }} à un compte</small></span></label>
        </div>
        @error('send_to_members')<div class="invalid-feedback d-flex"><i class="bx bx-error-circle"></i>{{ $message }}</div>@enderror
        @if ($boardLinked === 0)
            <div class="form-hint text-warning d-flex gap-1 align-items-start mt-2">
                <i class="bx bx-error"></i>
                <span>Aucun membre du Bureau exécutif n’est relié à un compte : reliez-les dans
                    <a href="{{ route('board.index') }}">Bureau exécutif</a> pour qu’ils reçoivent ces documents.</span>
            </div>
        @endif
    </fieldset>

    <fieldset class="mb-0" data-member-filter @if (!$toMembers) hidden @endif>
        <legend class="form-label">Membres concernés</legend>
        <div class="segmented">
            <input type="radio" name="member_type" id="mt-all" value="all_members" @checked($current === 'all_members' || !$current)>
            <label for="mt-all"><i class="bx bx-group"></i><span><strong>Tous</strong><small>Permanents et non permanents</small></span></label>
            <input type="radio" name="member_type" id="mt-permanent" value="permanent" @checked($current === 'permanent')>
            <label for="mt-permanent"><i class="bx bx-badge-check"></i><span><strong>Permanents (GDI)</strong><small>Uniquement les permanents</small></span></label>
            <input type="radio" name="member_type" id="mt-non-permanent" value="non_permanent" @checked($current === 'non_permanent')>
            <label for="mt-non-permanent"><i class="bx bx-time"></i><span><strong>Non permanents</strong><small>Uniquement les non-permanents</small></span></label>
        </div>
        @error('member_type')<div class="invalid-feedback d-flex"><i class="bx bx-error-circle"></i>{{ $message }}</div>@enderror
    </fieldset>

    @once
        @push('scripts')
            <script>
                // Le filtre « Membres concernés » n'a de sens que si « Tous les membres » est coché
                document.addEventListener('change', function (e) {
                    if (!e.target.matches('[data-recipient="members"]')) return;
                    document.querySelector('[data-member-filter]').hidden = !e.target.checked;
                });
            </script>
        @endpush
    @endonce
@else
    <input type="hidden" name="member_type" value="{{ $current ?: 'all_members' }}">
    <div class="alert alert-info mb-0">
        <i class="bx bx-lock-alt"></i>
        <div>Ce document sera visible par vous et par les administrateurs. Un administrateur peut ensuite l’envoyer à tous les membres ou au Bureau exécutif.</div>
    </div>
@endif
