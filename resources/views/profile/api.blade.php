@extends('layouts.app')

@section('content')
<h1 class="page-title mb-3">Мой профиль · OAuth2 / REST API</h1>
<p>Аккаунт: <strong>{{ auth()->user()->name }}</strong> ({{ '@'.auth()->user()->username }})</p>
<p>Laravel Passport выдаёт персональные OAuth2-токены. Используйте токен в Postman для работы с REST API.</p>

<div class="card p-4 mb-4">
    <h2 class="h5 mb-3">Создать токен для Postman</h2>
    <form method="POST" action="{{ route('profile.api.tokens.store') }}">
        @csrf
        <label for="name" class="form-label">Название токена</label>
        <input id="name" name="name" type="text" class="form-control" value="{{ old('name', 'Postman - ЛР6') }}" minlength="2" maxlength="80" required>
        @error('name')
            <p class="text-danger">{{ $message }}</p>
        @enderror
        <button type="submit" class="btn btn-olive mt-3">Сгенерировать OAuth2-токен</button>
    </form>
</div>

@if(session('new_api_token'))
    <div class="alert alert-warning">
        <h2 class="h5">Ваш новый Bearer token</h2>
        <p>Скопируйте токен сейчас — после обновления страницы он больше не будет показан.</p>
        <textarea readonly rows="5" class="form-control font-monospace" id="issued-token">{{ session('new_api_token') }}</textarea>
        <button type="button" class="btn btn-outline-dark mt-2" onclick="navigator.clipboard.writeText(document.getElementById('issued-token').value)">Копировать токен</button>
    </div>
@endif

<div class="card p-4 mb-4">
    <h2 class="h5 mb-3">Параметры для Postman</h2>
    <p><strong>Тип авторизации:</strong> Bearer Token (OAuth2 Personal Access Token)</p>
    <p><strong>Базовый адрес API:</strong> <code>{{ url('/api') }}</code></p>
    <p><strong>Заголовок:</strong> <code>Authorization: Bearer ВАШ_ТОКЕН</code></p>
    <p><strong>Формат:</strong> <code>Accept: application/json</code>; для POST и PUT также <code>Content-Type: application/json</code>.</p>
    <p><strong>Основная сущность:</strong> <code>GET /api/laureates</code>, <code>GET /api/laureates/{id}</code>, <code>POST /api/laureates</code>, <code>PUT /api/laureates/{id}</code>.</p>
    <p><strong>Комментарии:</strong> <code>GET /api/comments</code>, <code>GET /api/comments/{id}</code>, <code>POST /api/comments</code>, <code>PUT /api/comments/{id}</code>.</p>
    <p class="text-muted small">Поле is_friend показывает, дружит ли владелец записи с владельцем токена.</p>
</div>

<h2 class="h5 mb-3">Активные токены</h2>
<div class="table-responsive">
    <table class="table">
        <thead><tr><th>Название</th><th>Создан</th><th>Действует до</th><th>Действие</th></tr></thead>
        <tbody>
        @forelse($tokens as $token)
            <tr>
                <td>{{ $token->name }}</td>
                <td>{{ $token->created_at?->format('d.m.Y H:i') }}</td>
                <td>{{ $token->expires_at?->format('d.m.Y H:i') }}</td>
                <td>
                    <form method="POST" action="{{ route('profile.api.tokens.destroy', $token->id) }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm" type="submit">Отозвать</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4">Активных токенов пока нет.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
