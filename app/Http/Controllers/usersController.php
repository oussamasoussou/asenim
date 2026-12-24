<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserConnectedRequest;
use App\Http\Requests\User\UpdateUserRequest;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class usersController extends Controller
{

    public function showStoreUsers()
    {
        $userConnected = Auth::user();
        return view('pages.users.store', compact('userConnected'));
    }
    public function edit($id)
    {
        $user = User::findOrFail($id);
        $userConnected = Auth::user();
        return view('pages.users.edit', compact('user', 'userConnected'));
    }
    public function editProfessionnelle($id)
    {
        $user = User::findOrFail($id);
        $userConnected = Auth::user();
        return view('pages.users.editProfessionnelle', compact('user', 'userConnected'));
    }
    public function editBiography($id)
    {
        $user = User::findOrFail($id);
        $userConnected = Auth::user();
        return view('pages.users.editBiography', compact('user', 'userConnected'));
    }
   
    public function editConnectedUser()
    {
        $userConnected = Auth::user();
        return view('pages.users.editConnected.personnel', data: compact( 'userConnected'));
    }
    public function editConnectedUserBiography()
    {
        $userConnected = Auth::user();
        return view('pages.users.editConnected.biography', data: compact( 'userConnected'));
    }
    public function editConnectedProfessionnel()
    {
        $userConnected = Auth::user();
        return view('pages.users.editConnected.professionnelle', data: compact( 'userConnected'));
    }
    public function editMembreProfile($id)
    {
        // Ancienne page « tout-en-un » : redirige vers le profil à onglets correspondant.
        $user = User::findOrFail($id);
        $userConnected = Auth::user();

        if ($userConnected->isAdmin() && (int) $user->id !== (int) $userConnected->id) {
            return redirect()->route('users.edit', $user->id);
        }

        return redirect()->route('users.editConnectedUser');
    }
    public function index()
    {
        $userConnected = Auth::user();
        $perPage = request()->get('perPage', 5);
        $page = request()->get('page', 1);

        $perPage = max(1, min(100, (int) $perPage));
        $page = max(1, (int) $page);

        $sort = request()->get('sort', 'first_name');
        if ($sort == 'name') $sort = 'first_name';
        if (!in_array($sort, ['first_name', 'last_name', 'email', 'phone', 'role', 'type', 'created_at', 'deleted_at'], true)) $sort = 'first_name';

        $order = strtolower(request()->get('order', 'asc')) === 'desc' ? 'desc' : 'asc';
        $search = request()->get('search');

        $query = User::approved()->where('id', '!=', $userConnected ? $userConnected->id : 0);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'LIKE', "%{$search}%")
                  ->orWhere('last_name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%")
                  ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"])
                  ->orWhereRaw("CONCAT(last_name, ' ', first_name) LIKE ?", ["%{$search}%"]);
            });
        }

        $totalUsers = $query->count();
        $totalPages = ceil($totalUsers / $perPage);
        $page = min($page, max(1, (int) $totalPages));

        $users = $query->orderBy($sort, $order)
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        if (request()->ajax()) {
            return response()->json([
                'users' => $users,
                'page' => $page,
                'totalPages' => $totalPages,
                'perPage' => $perPage,
                'totalUsers' => $totalUsers
            ]);
        }

        return view('pages.users.index', compact('users', 'userConnected', 'page', 'totalPages', 'perPage', 'totalUsers'));
    }

    public function listArchives()
    {
        $userConnected = Auth::user();
        $perPage = request()->get('perPage', 5);
        $page = request()->get('page', 1);

        $perPage = max(1, min(100, (int) $perPage));
        $page = max(1, (int) $page);

        $sort = request()->get('sort', 'first_name');
        if ($sort == 'name') $sort = 'first_name';
        if (!in_array($sort, ['first_name', 'last_name', 'email', 'phone', 'role', 'type', 'created_at', 'deleted_at'], true)) $sort = 'first_name';

        $order = strtolower(request()->get('order', 'asc')) === 'desc' ? 'desc' : 'asc';
        $search = request()->get('search');

        $query = User::onlyTrashed();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'LIKE', "%{$search}%")
                  ->orWhere('last_name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%")
                  ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"])
                  ->orWhereRaw("CONCAT(last_name, ' ', first_name) LIKE ?", ["%{$search}%"]);
            });
        }

        $totalUsers = $query->count();
        $totalPages = ceil($totalUsers / $perPage);
        $page = min($page, max(1, (int) $totalPages));

        $users = $query->orderBy($sort, $order)
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        if (request()->ajax()) {
            return response()->json([
                'users' => $users,
                'page' => $page,
                'totalPages' => $totalPages,
                'perPage' => $perPage,
                'totalUsers' => $totalUsers
            ]);
        }

        return view('pages.users.archives', compact('users', 'userConnected', 'page', 'totalPages', 'perPage', 'sort', 'order', 'totalUsers'));
    }

    public function store(StoreUserRequest $request)
    {
        try {
            if (Auth::user()->role !== 'admin') {
                return redirect()->route('users.index')->with('error', 'Vous n\'avez pas la permission de créer un utilisateur.');
            }
            $user = new User();

            $validatedData = $request->validated();

            // Mise en forme des noms
            $validatedData['first_name'] = strtoupper($validatedData['first_name']);
            $validatedData['last_name'] = ucfirst(strtolower($validatedData['last_name']));

            // Génération du champ 'name'
            $name = strtoupper(substr($validatedData['first_name'], 0, 1)) . strtoupper(substr($validatedData['last_name'], 0, 1));

            // Téléchargement de l'image
            if ($request->hasFile('image')) {
                $imagePath = $request->file('image')->store('images', 'public');
                $validatedData['image'] = $imagePath;
            } else {
                $validatedData['image'] = null;
            }

            $user->first_name = $validatedData['first_name'];
            $user->last_name = $validatedData['last_name'];
            $user->phone = $validatedData['phone'];
            $user->image = $validatedData['image'];
            $user->role = $validatedData['role'];
            $user->email = $validatedData['email'];
            $user->type = $validatedData['type'];
            $user->password = Hash::make('123456789');
            $user->name = $name;
            $user->first_connection = 1;
            $user->approved_at = now(); // créé par un administrateur : validé d'office
            $user->save();

            return redirect()->route('users.index')->with('success', 'Compte créé. Mot de passe provisoire : 123456789.');
        } catch (\Exception $e) {
            return redirect()->route('users.index')->with('error', 'Une erreur est survenue lors de la création de l\'utilisateur. Veuillez réessayer.');
        }
    }

    // ------------------------------------ User
    public function update(UpdateUserRequest $request, $id)
    {
        try {
            if (Auth::user()->role !== 'admin') {
                return redirect()->route('users.index')->with('error', 'Vous n\'avez pas la permission de modifier un utilisateur.');
            }

            $user = User::findOrFail($id);

            $validatedData = $request->validated();

            $new_email = $validatedData['email'];
            if ($user->email !== $new_email) {
                $emailExists = User::where('email', $new_email)->exists();
                if ($emailExists) {
                    return redirect()->back()->with('error', 'Cette adresse email est déjà utilisée.');
                }
            }

            $new_phone = $validatedData['phone'];
            if ($user->phone !== $new_phone) {
                $phoneExists = User::where('phone', $new_phone)->exists();
                if ($phoneExists) {
                    return redirect()->back()->with('error', 'Ce téléphone est déjà utilisée.');
                }
            }

            // Mise en forme des noms
            $validatedData['first_name'] = strtoupper($validatedData['first_name'] ?? $user->first_name);
            $validatedData['last_name'] = ucfirst(strtolower($validatedData['last_name'] ?? $user->last_name));

            // Génération du champ 'name'
            $name = strtoupper(substr($validatedData['first_name'], 0, 1)) . strtoupper(substr($validatedData['last_name'], 0, 1));

            // Gestion de l'image
            if ($request->hasFile('image')) {
                // Supprimer l'ancienne image si elle existe
                if ($user->image && Storage::exists('public/' . $user->image)) {
                    Storage::delete('public/' . $user->image);
                }

                // Télécharger la nouvelle image
                $imagePath = $request->file('image')->store('images', 'public');
                $validatedData['image'] = $imagePath;
            } else {
                $validatedData['image'] = $user->image;
            }

            $validatedData['birth_date'] = $request->birth_date
                ? \Carbon\Carbon::createFromFormat('Y-m-d', $request->birth_date)->format('Y-m-d')
                : $user->birth_date;

            $user->name = $name;
            if ($request->has('first_name')) {
                $user->first_name = $validatedData['first_name'];
            }
            if ($request->has('last_name')) {
                $user->last_name = $validatedData['last_name'];
            }
            if ($request->has('phone')) {
                $user->phone = $validatedData['phone'];
            }
            if ($request->has('image')) {
                $user->image = $validatedData['image'];
            }
            if ($request->has('role')) {
                $user->role = $validatedData['role'];
            }
            if ($request->has('email')) {
                $user->email = $validatedData['email'];
            }
            if ($request->has('type')) {
                $user->type = $validatedData['type'];
            }
            $user->save();


            return redirect()->back()->with('success', 'Modifications enregistrées.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->route('users.index')->with('error', 'Utilisateur introuvable.');
        } catch (\Exception $e) {
            return redirect()->route('users.index')->with('error', 'Une erreur est survenue lors de la mise à jour de l\'utilisateur. Veuillez réessayer.');
        }
    }
    public function updateProfessionnelleUser(Request $request, $id)
    {
        try {
            $user = User::findOrFail($id);


            if ($request->has('institution')) {
                $user->institution = $request->institution;
            }
            if ($request->has('grade')) {
                $user->grade = $request->grade;
            }
            if ($request->has('orcid')) {
                $user->orcid = $request->orcid;
            }
            if ($request->has('function')) {
                $user->function = $request->function;
            }
            $user->save();

            return redirect()->back()->with('success', 'Modifications enregistrées.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->route('index')->with('error', 'Utilisateur introuvable.');
        } catch (\Exception $e) {
            return redirect()->route('index')->with('error', 'Une erreur est survenue lors de la mise à jour de l\'utilisateur. Veuillez réessayer.');
        }
    }
    public function updateBiographyUser(Request $request, $id)
    {
        try {
            $user = User::findOrFail($id);

            if ($request->has('biography')) {
                $user->biography = $request->biography;
            }
            if ($request->has('activities')) {
                $user->activities = $request->activities;
            }

            $user->save();

            return redirect()->back()->with('success', 'Modifications enregistrées.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->route('index')->with('error', 'Utilisateur introuvable.');
        } catch (\Exception $e) {
            return redirect()->route('index')->with('error', 'Une erreur est survenue lors de la mise à jour de l\'utilisateur. Veuillez réessayer.');
        }
    }

    // ----------------------------- Modifier profile membre ou admin connected
    public function updateUserConnected(UpdateUserConnectedRequest $request)
    {
        try {
            $user = Auth::user();

            $validatedData = $request->validated();

            $new_email = $validatedData['email'];
            if ($user->email !== $new_email) {
                $emailExists = User::where('email', $new_email)->exists();
                if ($emailExists) {
                    return redirect()->back()
                        ->withErrors(['email' => 'Cette adresse email est déjà utilisée.'])
                        ->withInput();
                }
            }

            $new_phone = $validatedData['phone'];
            if ($user->phone !== $new_phone) {
                $phoneExists = User::where('phone', $new_phone)->exists();
                if ($phoneExists) {
                    return redirect()->back()
                        ->withErrors(['phone' => 'Ce téléphone est déjà utilisé.'])
                        ->withInput();
                }
            }

            // Mise en forme des noms
            $validatedData['first_name'] = strtoupper($validatedData['first_name'] ?? $user->first_name);
            $validatedData['last_name'] = ucfirst(strtolower($validatedData['last_name'] ?? $user->last_name));

            // Génération du champ 'name'
            $name = strtoupper(substr($validatedData['first_name'], 0, 1)) . strtoupper(substr($validatedData['last_name'], 0, 1));

            // Gestion de l'image
            if ($request->hasFile('image')) {
                // Supprimer l'ancienne image si elle existe
                if ($user->image && Storage::exists('public/' . $user->image)) {
                    Storage::delete('public/' . $user->image);
                }

                // Télécharger la nouvelle image
                $imagePath = $request->file('image')->store('images', 'public');
                $validatedData['image'] = $imagePath;
            } else {
                $validatedData['image'] = $user->image;
            }

            $validatedData['birth_date'] = $request->birth_date
                ? \Carbon\Carbon::createFromFormat('Y-m-d', $request->birth_date)->format('Y-m-d')
                : $user->birth_date;

            $user->name = $name;
            if ($request->has('first_name')) {
                $user->first_name = $validatedData['first_name'];
            }
            if ($request->has('last_name')) {
                $user->last_name = $validatedData['last_name'];
            }
            if ($request->has('phone')) {
                $user->phone = $validatedData['phone'];
            }
            if ($request->has('email')) {
                $user->email = $validatedData['email'];
            }
            // Le statut (permanent / non permanent) détermine l'accès aux documents :
            // seul un administrateur peut le modifier, y compris sur son propre compte.
            if ($request->has('type') && $user->isAdmin()) {
                $user->type = $validatedData['type'];
            }
            $user->image = $validatedData['image'];
            $user->save();

            return redirect()->back()->with('success', 'Modifications enregistrées.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Une erreur est survenue lors de la mise à jour de l\'utilisateur. Veuillez réessayer.');
        }
    }
    public function updateUserProfessionnelle(Request $request)
    {
        try {
            $user = Auth::user();;

            if ($request->has('institution')) {
                $user->institution = $request->institution;
            }
            if ($request->has('grade')) {
                $user->grade = $request->grade;
            }
            if ($request->has('orcid')) {
                $user->orcid = $request->orcid;
            }
            if ($request->has('function')) {
                $user->function = $request->function;
            }

            $user->save();
            return redirect()->back()->with('success', 'Modifications enregistrées.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->route('index')->with('error', 'Utilisateur introuvable.');
        } catch (\Exception $e) {
            return redirect()->route('index')->with('error', 'Une erreur est survenue lors de la mise à jour de l\'utilisateur. Veuillez réessayer.');
        }
    }
    public function updateUserBiography(Request $request)
    {
        try {
            $user = Auth::user();;

            if ($request->has('biography')) {
                $user->biography = $request->biography;
            }
            if ($request->has('activities')) {
                $user->activities = $request->activities;
            }

            $user->save();


            return redirect()->back()->with('success', 'Modifications enregistrées.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->route('index')->with('error', 'Utilisateur introuvable.');
        } catch (\Exception $e) {
            return redirect()->route('index')->with('error', 'Une erreur est survenue lors de la mise à jour de l\'utilisateur. Veuillez réessayer.');
        }
    }








    // ----------------------------- First connection membre

    public function editFirstConnectionPersonnelle()
    {
        $userConnected = Auth::user();
        return view('pages.users.firstConnection.personnelle', data: compact( 'userConnected'));
    }
    public function editFirstConnectionProfessionnelle()
    {
        $userConnected = Auth::user();
        return view('pages.users.firstConnection.professionnelle', data: compact( 'userConnected'));
    }
    public function editFirstConnectionBiography()
    {
        $userConnected = Auth::user();
        return view('pages.users.firstConnection.biography', data: compact( 'userConnected'));
    }


    public function firstConnectionPersonnelle(UpdateUserConnectedRequest $request)
    {
        try {
            $user = Auth::user();

            $validatedData = $request->validated();

            $new_email = $validatedData['email'];
            if ($user->email !== $new_email) {
                $emailExists = User::where('email', $new_email)->exists();
                if ($emailExists) {
                    return redirect()->back()
                        ->withErrors(['email' => 'Cette adresse email est déjà utilisée.'])
                        ->withInput();
                }
            }

            $new_phone = $validatedData['phone'];
            if ($user->phone !== $new_phone) {
                $phoneExists = User::where('phone', $new_phone)->exists();
                if ($phoneExists) {
                    return redirect()->back()
                        ->withErrors(['phone' => 'Ce téléphone est déjà utilisé.'])
                        ->withInput();
                }
            }

            // Mise en forme des noms
            $validatedData['first_name'] = strtoupper($validatedData['first_name'] ?? $user->first_name);
            $validatedData['last_name'] = ucfirst(strtolower($validatedData['last_name'] ?? $user->last_name));

            // Génération du champ 'name'
            $name = strtoupper(substr($validatedData['first_name'], 0, 1)) . strtoupper(substr($validatedData['last_name'], 0, 1));

            // Gestion de l'image
            if ($request->hasFile('image')) {
                // Supprimer l'ancienne image si elle existe
                if ($user->image && Storage::exists('public/' . $user->image)) {
                    Storage::delete('public/' . $user->image);
                }

                // Télécharger la nouvelle image
                $imagePath = $request->file('image')->store('images', 'public');
                $validatedData['image'] = $imagePath;
            } else {
                $validatedData['image'] = $user->image;
            }

            $validatedData['birth_date'] = $request->birth_date
                ? \Carbon\Carbon::createFromFormat('Y-m-d', $request->birth_date)->format('Y-m-d')
                : $user->birth_date;

            $user->name = $name;
            if ($request->has('first_name')) {
                $user->first_name = $validatedData['first_name'];
            }
            if ($request->has('last_name')) {
                $user->last_name = $validatedData['last_name'];
            }
            if ($request->has('phone')) {
                $user->phone = $validatedData['phone'];
            }
            if ($request->has('email')) {
                $user->email = $validatedData['email'];
            }
            // Le statut (permanent / non permanent) détermine l'accès aux documents :
            // seul un administrateur peut le modifier, y compris sur son propre compte.
            if ($request->has('type') && $user->isAdmin()) {
                $user->type = $validatedData['type'];
            }
            $user->image = $validatedData['image'];
            $user->save();

            return redirect()->route('user.edit.professionnelle.membre.first')->with('success', 'Modifications enregistrées.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->back()->with('error', 'Utilisateur introuvable.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Une erreur est survenue lors de la mise à jour de l\'utilisateur. Veuillez réessayer.');
        }
    }
    public function firstConnectionProfessionnelle(Request $request)
    {
        try {
            $user = Auth::user();;

            if ($request->has('institution')) {
                $user->institution = $request->institution;
            }
            if ($request->has('grade')) {
                $user->grade = $request->grade;
            }
            if ($request->has('orcid')) {
                $user->orcid = $request->orcid;
            }
            if ($request->has('function')) {
                $user->function = $request->function;
            }

            $user->save();
            return redirect()->route('user.edit.biography.membre.first')->with('success', 'Modifications enregistrées.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->route('index')->with('error', 'Utilisateur introuvable.');
        } catch (\Exception $e) {
            return redirect()->route('index')->with('error', 'Une erreur est survenue lors de la mise à jour de l\'utilisateur. Veuillez réessayer.');
        }
    }
    public function firstConnectionBiography(Request $request)
    {
        try {
            $user = Auth::user();;

            if ($request->has('biography')) {
                $user->biography = $request->biography;
            }
            if ($request->has('activities')) {
                $user->activities = $request->activities;
            }
            $user->first_connection =0 ;

            $user->save();


            return redirect()->route('index')->with('success', 'Votre profil est complet. Bienvenue !');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->route('index')->with('error', 'Utilisateur introuvable.');
        } catch (\Exception $e) {
            return redirect()->route('index')->with('error', 'Une erreur est survenue lors de la mise à jour de l\'utilisateur. Veuillez réessayer.');
        }
    }

    public function destroy($id)
    {
        try {
            if (Auth::user()->role !== 'admin') {
                return redirect()->route('users.index')->with('error', 'Vous n\'avez pas la permission de supprimer un utilisateur.');
            }

            $user = User::findOrFail($id);
            $user->delete();

            return redirect()->route('users.index')->with('success', 'Utilisateur archivé. Vous pouvez le restaurer depuis les archives.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->route('users.index')->with('error', 'Utilisateur introuvable.');
        } catch (\Exception $e) {
            return redirect()->route('users.index')->with('error', 'Une erreur est survenue lors de la suppression de l\'utilisateur. Veuillez réessayer.');
        }
    }
    public function restore($id)
    {
        try {
            if (Auth::user()->role !== 'admin') {
                return redirect()->route('users.index')->with('error', 'Vous n\'avez pas la permission de restaure un utilisateur.');
            }


            $user = User::onlyTrashed()->findOrFail($id);
            $user->restore();


            return redirect()->route('users.index')->with('success', 'Compte restauré.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->route('users.index')->with('error', 'Utilisateur introuvable.');
        } catch (\Exception $e) {
            return redirect()->route('users.index')->with('error', 'Une erreur est survenue lors du restore de l\'utilisateur. Veuillez réessayer.');
        }
    }

    public function resetPassword($id)
    {
        try {
            if (Auth::user()->role !== 'admin') {
                return redirect()->route('users.index')->with('error', 'Action non autorisée.');
            }
            $user = User::findOrFail($id);
            $user->password = Hash::make('123456789');
            $user->save();
            return redirect()->back()->with('success', 'Mot de passe réinitialisé à la valeur par défaut (123456789).');
        } catch (\Exception $e) {
            return redirect()->route('users.index')->with('error', 'Utilisateur introuvable.');
        }
    }

    public function editSecurity()
    {
        $userConnected = Auth::user();
        return view('pages.users.security', compact('userConnected'));
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Le mot de passe actuel est requis.',
            'new_password.required' => 'Le nouveau mot de passe est requis.',
            'new_password.min' => 'Le nouveau mot de passe doit faire au moins :min caractères.',
            'new_password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
        ]);

        $user = User::find(Auth::id());
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Le mot de passe actuel est incorrect.']);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return back()->with('success', 'Mot de passe mis à jour avec succès.');
    }

}
