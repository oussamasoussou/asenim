{{-- Destinataires d'un document (cases cochées par l'administrateur). --}}
@props(['document'])

<div class="d-flex flex-wrap gap-1">
    @if ($document->send_to_members)
        @switch($document->member_type)
            @case('permanent')
                <span class="badge badge-violet"><i class="bx bx-group"></i>Membres permanents</span>
                @break
            @case('non_permanent')
                <span class="badge badge-info"><i class="bx bx-group"></i>Membres non permanents</span>
                @break
            @default
                <span class="badge badge-success"><i class="bx bx-group"></i>Tous les membres</span>
        @endswitch
    @endif
    @if ($document->send_to_board)
        <span class="badge badge-primary"><i class="bx bx-id-card"></i>Bureau exécutif</span>
    @endif
    @if ($document->isPrivate())
        <span class="badge badge-neutral"><i class="bx bx-lock-alt"></i>Privé</span>
    @endif
</div>
