<?php

namespace App\Http\Controllers;

use App\Models\AdminActionLog;
use App\Models\User;
use App\Services\AdminAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAccountController extends Controller
{
    public function __construct(private AdminAccountService $accounts) {}

    public function index(Request $request): View
    {
        return view('pages.admin-administrators', [
            'admins' => User::where('role', 'admin')->orderByRaw("CASE admin_level WHEN 'main' THEN 0 WHEN 'technical' THEN 2 ELSE 1 END")->orderBy('name')->get(),
            'actions' => AdminActionLog::with('actor')->latest('id')->paginate(20),
            'isMain' => $request->user()->isMainAdmin(),
            'isAlone' => $request->user()->actsAsOnlyAdmin(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->assertMainAdmin($request);
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->string('email'))),
            'phone' => preg_replace('/[^0-9]/', '', (string) $request->string('phone')),
        ]);
        $admin = $this->accounts->add($request->user(), $request->validate(User::adminRules()), $request->boolean('technical'));

        return $this->showLink($request, $admin);
    }

    public function link(Request $request, User $admin): RedirectResponse
    {
        $this->assertMainAdmin($request);
        abort_if(! $admin->isAdmin() || $admin->isMainAdmin() || $admin->isActive(), 404);

        return $this->showLink($request, $admin);
    }

    public function suspend(Request $request, User $admin): RedirectResponse
    {
        $this->assertMainAdmin($request);
        abort_unless($admin->isAdmin(), 404);
        $this->accounts->suspend($request->user(), $admin);

        return redirect()->route('admin.administrators.index')->with('success', "{$admin->name} can no longer sign in.");
    }

    private function showLink(Request $request, User $admin): RedirectResponse
    {
        return redirect()->route('admin.administrators.index')
            ->with('setup_link', $this->accounts->setupLink($request->user(), $admin))
            ->with('setup_name', $admin->name);
    }

    private function assertMainAdmin(Request $request): void
    {
        abort_unless($request->user()->isMainAdmin(), 403, 'Only the main admin can add or remove administrators.');
    }
}
