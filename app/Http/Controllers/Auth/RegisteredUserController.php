<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;
use App\Mail\UserCredentialMail;
use Illuminate\Support\Facades\Mail;

class RegisteredUserController extends Controller
{
    //Display the registration view.
    public function create(): View
    {
        return view('auth.register');
    }
    /**
     * Handle an incoming registration request.
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validate = $request->validate([
        'pi_Lname' => ['required', 'string', 'max:255'],
        'pi_fname' => ['required', 'string', 'max:255'],
        'pi_MI' => ['nullable', 'string', 'max:4'], 
        'pi_Password' => [
            'required',
            'string',
            'min:8',
            'confirmed',
            ],
        'pi_Email' => 'required|email|unique:tbl_pi_info,pi_Email',
        'Co_Investigators' => ['string', 'max:255'],
        'pi_title' => ['string', 'max:255','required'],
        'pi_program' => ['required','string','max:255'],
        'pi_school' => ['nullable', 'string', 'max:255'], //testing lang
        'checkmcu' => ['nullable'],
        'pi_LetterOfIntent' => 'required|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        $user = new User();
        $user->pi_ID = $this->generateCustomPIID();
        $user->pi_Lname = $validate['pi_Lname'];
        $user->pi_fname = $validate['pi_fname'];
        $user->pi_MI = $validate['pi_MI'] ?? null; // optional: fallback if null
        $user->pi_Password = Hash::make($validate['pi_Password']);
        $user->pi_Email = $validate['pi_Email'];
        $user->Co_Investigators = $validate['Co_Investigators'];
        $user->pi_program = $validate['pi_program'];
        $user->pi_title = $validate['pi_title'];

        if ($request->has('checkmcu')) {
            // If checkbox checked → use input value
            $user->pi_school = $validate['pi_school'] ?? null;
        } else {
            // If checkbox not checked → default to MCU
            $user->pi_school = "Manila Central University";
        }

        // Create user folder
        $folderPath = 'piFolder/' . $user->pi_ID;
        Storage::makeDirectory($folderPath);

        if ($request->hasFile('pi_LetterOfIntent')) {
            $file = $request->file('pi_LetterOfIntent');
            $filename = $user->pi_ID . '_' . time() . '.' . $file->getClientOriginalExtension(); // optional: unique filename
            $path = $file->storeAs($folderPath, $filename, 'public');

            // Save only the file path in DB
            $user->pi_LetterOfIntent = $path;
            $user->save();
        }

        //$plainPassword = $validate['pi_Password']; // store plain password before hashing
        //Mail::to($user->pi_Email)->send(new UserCredentialMail($user, $plainPassword));
        /*
        $request->validate([
            'userLname' => ['required', 'string', 'max:255'],
            'pi_fname' => ['required', 'string', 'max:255'],
            'userMI' => ['nullable|string|max:4'],
            //'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            //'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            //'email' => $request->email,
            //'password' => Hash::make($request->password),
        ]); */

        event(new Registered($user));

        //Auth::login($user);

        return redirect(route('login', absolute: false));
    }

    private function generateCustomPIID(): string
    {
         $prefix = 'p';

        $latest = User::where('pi_ID', 'like', $prefix . '%')
            ->orderByDesc('pi_ID')
            ->first();

        if (!$latest) {
            return $prefix . '000001';
        }

        $number = (int) substr($latest->pi_ID, 1); // remove the prefix "s"
        $next = $number + 1;

        return $prefix . str_pad($next, 6, '0', STR_PAD_LEFT);
    }
}
