<x-layout title="Live classes">
    <h1>Live classes</h1>
    <form class="filters" method="get">
        <x-field name="when" label="Show" :value="$past ? 'past' : 'upcoming'" :options="['upcoming' => 'Live and upcoming', 'past' => 'Past and cancelled']" />
        <x-field name="q" label="Search" type="search" :value="request('q')" placeholder="Class title" />
        <button>Show classes</button>
    </form>
    <section class="card">
        @if ($classes->isEmpty())
            <x-empty title="No classes found">{{ $past ? 'Completed and cancelled classes appear here.' : 'Scheduled classes appear here.' }}</x-empty>
        @else
            <ul class="rows">@foreach ($classes as $class)<x-class-row :$class />@endforeach</ul>
        @endif
        {{ $classes->links() }}
    </section>
    @unless (auth()->user()->isStudent())<p class="meta">To schedule a class, open its <a href="{{ route('courses.index') }}">course</a>.</p>@endunless
</x-layout>
