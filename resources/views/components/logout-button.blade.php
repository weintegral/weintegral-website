<form method="POST" action="{{ route('logout') }}">
    @csrf
    <x-button type="submit" variant="outline">Log out</x-button>
</form>
