@extends('admin.layout')
@section('content')
<main class="login">
<section>
<div class="hero"><strong class="brand"><svg><use href="#flight"/></svg>Wayline</strong></div>
<form method="post" action="/admin/login">
@csrf
<h1>Admin sign in</h1>
<p>Use your authorized travel account.</p>
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<label>Email address<input required name="email" type="email" value="{{ old('email') }}" autocomplete="username"></label>
<label>Password<input required name="password" type="password" autocomplete="current-password"></label>
<button>Sign in <svg><use href="#arrow"/></svg></button>
</form>
</section></main>
@endsection
