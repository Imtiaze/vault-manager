<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard — Vault Manager</title>
</head>
<body>
    <h1>Vault Dashboard</h1>
    <ul>
        @foreach ($spaces as $space)
            <li>
                <a href="{{ route('spaces.show', $space) }}">{{ $space->name }}</a>
                ({{ $space->color_code }})
            </li>
        @endforeach
    </ul>
</body>
</html>
