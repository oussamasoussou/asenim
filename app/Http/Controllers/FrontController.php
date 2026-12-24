<?php

namespace App\Http\Controllers;

use App\Models\BoardMember;
use App\Models\ContactMessage;
use App\Models\News;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Site public ASENIM. Les contenus dynamiques proviennent de l'administration :
 * actualités / événements (News), coordonnées (CompanyInfo, via le view composer),
 * messages de contact et demandes d'inscription.
 */
class FrontController extends Controller
{
    public function home()
    {
        $latestNews = $this->publishedNews()->latest('date')->take(6)->get();
        $boardMembers = BoardMember::visible()->ordered()->get();

        return view('front.home', compact('latestNews', 'boardMembers'));
    }

    public function about()
    {
        return view('front.about');
    }

    public function bureau(Request $request)
    {
        $search = trim((string) $request->query('q'));
        $members = BoardMember::visible()->ordered()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('full_name', 'LIKE', "%{$search}%")
                ->orWhere('role', 'LIKE', "%{$search}%")
                ->orWhere('organization', 'LIKE', "%{$search}%")))
            ->get();

        return view('front.bureau', compact('members'));
    }

    public function gallery()
    {
        return view('front.gallery');
    }

    public function icmic()
    {
        return view('front.icmic');
    }

    // ---------------------------------------------------------------- Actualités

    public function news(Request $request)
    {
        $search = trim((string) $request->query('q'));
        $type = $request->query('type') === 'event' ? 'event' : 'news';

        $base = fn () => $this->publishedNews()
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(fn ($q) => $q->where('title', 'LIKE', "%{$search}%")->orWhere('content', 'LIKE', "%{$search}%"));
            });

        // « À la une » : les 3 publications les plus récentes en alternant actualité / événement
        // (masqué pendant une recherche)
        $featured = collect();
        if ($search === '') {
            $latestIds = fn (string $t) => $this->publishedNews()->where('events_news', $t)
                ->orderByDesc('date')->orderByDesc('id')->limit(3)->pluck('id')->all();
            $featuredIds = array_slice($this->alternate($latestIds('news'), $latestIds('event')), 0, 3);
            $featured = News::with('user')->whereIn('id', $featuredIds)->get()
                ->sortBy(fn (News $item) => array_search($item->id, $featuredIds, true))
                ->values();
        }

        // Liste filtrée par les boutons « Actualités » / « Événements » : toutes les publications du type
        // choisi (y compris celles « à la une »), 6 par page
        $counts = [
            'news' => $base()->where('events_news', 'news')->count(),
            'event' => $base()->where('events_news', 'event')->count(),
        ];

        $news = $base()->where('events_news', $type)
            ->orderByDesc('date')->orderByDesc('id')
            ->paginate(6)
            ->withQueryString()
            ->fragment('liste');

        return view('front.news.index', compact('news', 'featured', 'type', 'counts'));
    }

    public function showNews(int $id)
    {
        $news = $this->publishedNews()->findOrFail($id);
        $related = $this->publishedNews()->whereKeyNot($news->id)->latest('date')->take(3)->get();

        return view('front.news.show', compact('news', 'related'));
    }

    /**
     * Fusionne deux listes en alternant leurs éléments : a1, b1, a2, b2… puis le reste de la plus longue.
     */
    private function alternate(array $first, array $second): array
    {
        $result = [];
        for ($i = 0, $max = max(count($first), count($second)); $i < $max; $i++) {
            if (isset($first[$i])) {
                $result[] = $first[$i];
            }
            if (isset($second[$i])) {
                $result[] = $second[$i];
            }
        }

        return $result;
    }

    /**
     * Publications visibles sur le site : non archivées, dont l'auteur n'est pas archivé.
     */
    private function publishedNews(): Builder
    {
        return News::query()->with('user')->whereHas('user');
    }

    // ---------------------------------------------------------------- Contact

    public function contact()
    {
        return view('front.contact');
    }

    public function sendContact(Request $request)
    {
        // Champ piège invisible : rempli uniquement par les robots
        if ($request->filled('website')) {
            return $this->respond($request, 'Merci, votre message a bien été envoyé.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:5000'],
        ], [], [
            'name' => 'nom complet',
            'subject' => 'objet',
            'message' => 'message',
        ]);

        ContactMessage::create($data + ['ip_address' => $request->ip()]);

        return $this->respond($request, 'Merci, votre message a bien été envoyé. L’équipe ASENIM vous répondra dans les meilleurs délais.');
    }

    // ---------------------------------------------------------------- Inscription

    public function register()
    {
        return view('front.register');
    }

    public function storeRegistration(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'terms' => ['sometimes', 'accepted'],
        ], [
            'email.unique' => 'Un compte existe déjà avec cette adresse e-mail. Connectez-vous ou utilisez « Mot de passe oublié ».',
        ], [
            'name' => 'nom et prénom',
        ]);

        // « Nom et prénom » saisi en un seul champ : premier mot = prénom, le reste = nom
        $parts = preg_split('/\s+/', trim($data['name']), 2);
        $firstName = mb_strtoupper($parts[0]);
        $lastName = isset($parts[1]) ? Str::ucfirst(mb_strtolower($parts[1])) : '';

        User::create([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'name' => mb_strtoupper(mb_substr($firstName, 0, 1) . mb_substr($lastName ?: $firstName, 0, 1)),
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => User::ROLES['MEMBRE'],
            'type' => 'permanent',
            'first_connection' => 1,
            'approved_at' => null, // en attente de validation par un administrateur
        ]);

        return $this->respond($request, 'Votre demande d’inscription a bien été envoyée. Un administrateur doit la valider : vous pourrez ensuite vous connecter avec votre adresse e-mail et votre mot de passe.', 201);
    }

    private function respond(Request $request, string $message, int $status = 200)
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message], $status)
            : back()->with('success', $message);
    }
}
