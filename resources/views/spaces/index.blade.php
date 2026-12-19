<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Spaces — Vault Manager</title></head>
<body>
    <h1>Spaces</h1>
    <ul>
        @foreach ($spaces as $space)
            <li><a href="{{ route('spaces.show', $space) }}">{{ $space->name }}</a></li>
        @endforeach
    </ul>
</body>
</html>
