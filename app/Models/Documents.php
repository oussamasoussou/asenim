<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Documents extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'document';

    protected $fillable = [
        'file_path',
        'member_type',
        'send_to_members',
        'send_to_board',
        'file_name',
        'user_id'
    ];

    protected $casts = [
        'member_type' => 'string',
        'send_to_members' => 'boolean',
        'send_to_board' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Documents qu'un utilisateur peut consulter :
     *  - un administrateur voit tout ;
     *  - un membre voit ses propres documents, ceux envoyés à « Tous les membres »
     *    (selon son statut si un filtre est choisi) et, s'il fait partie du Bureau exécutif,
     *    ceux envoyés au Bureau.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        $isBoardMember = BoardMember::where('user_id', $user->id)->exists();

        return $query->where(function (Builder $q) use ($user, $isBoardMember) {
            $q->where('user_id', $user->id)
                ->orWhere(function (Builder $q) use ($user) {
                    $q->where('send_to_members', true)
                        ->where(fn (Builder $q) => $q->where('member_type', 'all_members')->orWhere('member_type', $user->type));
                });

            if ($isBoardMember) {
                $q->orWhere('send_to_board', true);
            }
        });
    }

    public function isPrivate(): bool
    {
        return !$this->send_to_members && !$this->send_to_board;
    }
}
