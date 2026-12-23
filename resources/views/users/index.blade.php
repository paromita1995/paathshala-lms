<x-layout title="Users">
    <div class="head"><h1>Users</h1><div class="actions"><a class="btn primary" href="{{ route('users.create') }}">New user</a></div></div>
    <form class="filters" method="get">
        <x-field name="q" label="Search" type="search" :value="request('q')" placeholder="Name or email" />
        <x-field name="role" label="Role" :value="request('role')" :options="['admin' => 'Administrator', 'instructor' => 'Instructor', 'student' => 'Student']" placeholder="Any role" />
        <button>Filter</button>
        @if (request()->hasAny('q', 'role'))<a class="btn" href="{{ route('users.index') }}">Clear</a>@endif
    </form>
    <section class="card">
        @if ($users->isEmpty())
            <x-empty title="No users found">Try another search.</x-empty>
        @else
            <div class="table"><table>
                <thead><tr><th>Name</th><th>Role</th><th>Account</th><th></th></tr></thead>
                <tbody>
                    @foreach ($users as $account)
                        <tr>
                            <td><b>{{ $account->name }}</b><div class="meta">{{ $account->email }}</div></td>
                            <td>{{ ucfirst($account->role->value) }}</td>
                            <td><span class="badge {{ $account->is_active ? 'good' : 'warn' }}">{{ $account->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td><a class="btn small" href="{{ route('users.edit', $account) }}" aria-label="Edit {{ $account->name }}">Edit</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            {{ $users->links() }}
        @endif
    </section>
</x-layout>
