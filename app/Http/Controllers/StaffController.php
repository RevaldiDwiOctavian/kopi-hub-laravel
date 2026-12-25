<?php

namespace App\Http\Controllers;

use App\Domains\Identity\AuditWriter;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class StaffController extends Controller
{
    public function store(Request $request, AuditWriter $audit): RedirectResponse
    {
        $actor = $this->actor($request);
        $data = $this->validateStaff($request);

        DB::transaction(function () use ($actor, $data, $audit): void {
            $staff = new User;
            $staff->forceFill([...$data, 'outlet_id' => $actor->outlet_id])->save();
            $audit->record($actor, 'staff.created', $staff, $staff->only(['role', 'can_deliver', 'is_active']));
        });

        return back();
    }

    public function update(Request $request, User $staff, AuditWriter $audit): RedirectResponse
    {
        $actor = $this->actor($request);
        abort_unless($actor->outlet_id === $staff->outlet_id, 404);
        $data = $this->validateStaff($request, $staff);

        DB::transaction(function () use ($actor, $staff, $data, $audit, $request): void {
            $locked = User::query()->lockForUpdate()->findOrFail($staff->id);
            abort_unless($actor->outlet_id === $locked->outlet_id, 404);

            if ($actor->is($locked) && ($data['role'] !== 'MANAGER' || ! $data['is_active'])) {
                throw ValidationException::withMessages(['role' => 'Gunakan akun manajer lain untuk mengubah peran atau status akun ini.']);
            }

            $locked->forceFill($data);
            $revoke = $locked->isDirty(['password', 'is_active', 'role', 'can_deliver']);
            $locked->save();

            if ($revoke) {
                $this->forgetSessions($locked);
                $request->session()->flash('status', 'Perubahan disimpan. Sesi akun yang diubah telah dicabut.');
            }

            $audit->record($actor, 'staff.updated', $locked, $locked->only(['role', 'can_deliver', 'is_active']));
        });

        return back();
    }

    public function revoke(Request $request, User $staff, AuditWriter $audit): RedirectResponse
    {
        $actor = $this->actor($request);
        abort_unless($actor->outlet_id === $staff->outlet_id, 404);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        DB::transaction(function () use ($actor, $staff, $audit, $data): void {
            $locked = User::query()->lockForUpdate()->findOrFail($staff->id);
            abort_unless($actor->outlet_id === $locked->outlet_id, 404);
            $this->forgetSessions($locked);
            $audit->record($actor, 'staff.sessions_revoked', $locked, reason: $data['reason']);
        });

        return back();
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->outlet_id !== null, 403);
        Gate::authorize('manage', $actor->outlet()->firstOrFail());

        return $actor;
    }

    /** @return array<string, mixed> */
    private function validateStaff(Request $request, ?User $staff = null): array
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => Str::lower($email)]);
        }
        $unique = Rule::unique('users', 'email');

        if ($staff !== null) {
            $unique->ignore($staff);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:254', $unique],
            'password' => [$staff === null ? 'required' : 'nullable', 'string', 'max:72', Password::min(12)],
            'role' => ['required', Rule::in(['MANAGER', 'CASHIER', 'BARISTA'])],
            'is_active' => ['required', 'boolean'],
            'can_deliver' => ['required', 'boolean'],
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        return $data;
    }

    private function forgetSessions(User $staff): void
    {
        $staff->forceFill(['token_version' => $staff->token_version + 1, 'remember_token' => null])->save();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table((string) config('session.table'))
                ->where('user_id', $staff->id)
                ->delete();
        }
    }
}
