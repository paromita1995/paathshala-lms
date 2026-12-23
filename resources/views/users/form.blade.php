<x-layout :title="$account->exists ? 'Edit user' : 'New user'">
    <h1>{{ $account->exists ? 'Edit user' : 'New user' }}</h1>
    <form class="card pad stack form" method="post" action="{{ $account->exists ? route('users.update', $account) : route('users.store') }}">
        @csrf @if ($account->exists) @method('put') @endif
        <x-field name="name" label="Name" :value="$account->name" required maxlength="100" />
        <x-field name="email" label="Email" type="email" :value="$account->email" required />
        <div class="two">
            @if ($account->exists)
                <div class="field"><span><b>Role</b></span><span>{{ ucfirst($account->role->value) }}</span><span class="hint">Fixed after the account is created</span></div>
            @else
                <x-field name="role" label="Role" :options="['student' => 'Student', 'instructor' => 'Instructor', 'admin' => 'Administrator']" />
            @endif
            <x-field name="timezone" label="Time zone" :value="$account->timezone" required hint="For example Asia/Kolkata" />
            <x-field name="password" label="Password" type="password" autocomplete="new-password" :required="! $account->exists" :hint="$account->exists ? 'Leave empty to keep the current password' : 'At least 8 characters with letters and numbers'" />
            <x-field name="password_confirmation" label="Repeat password" type="password" autocomplete="new-password" :required="! $account->exists" />
        </div>
        <x-checkbox name="is_active" label="Active: this person can sign in" :checked="$account->is_active" />
        <div class="end"><a class="btn" href="{{ route('users.index') }}">Cancel</a><button class="primary" data-busy="Saving…">Save user</button></div>
    </form>
</x-layout>
