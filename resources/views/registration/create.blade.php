@extends('registration.layout')

@section('content')
<form method="POST" action="{{ route('registration.send') }}" class="mt-8">
    @csrf
    <label for="email" class="block font-semibold text-slate-700">Adresse e-mail</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus maxlength="190" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3">
    @error('email')<p class="mt-1 text-red-600">{{ $message }}</p>@enderror
    <button type="submit" class="mt-6 w-full cursor-pointer rounded-xl bg-[#123c80] py-3.5 text-base font-bold text-white">Recevoir le code</button>
</form>
@endsection
