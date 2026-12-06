<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - TENO</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: {
            fontFamily: { sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
            animation: { 'fade-in-up': 'fadeInUp 0.8s ease-out' },
            keyframes: { fadeInUp: { '0%': { opacity: '0', transform: 'translateY(20px)' }, '100%': { opacity: '1', transform: 'translateY(0)' } } }
        } } }
    </script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
</head>
<body class="font-sans bg-gradient-to-br from-green-100 via-white to-blue-100 min-h-screen flex flex-col items-center justify-center px-4 py-10">

<a href="{{ route('home') }}" class="flex items-center gap-2 text-teal-800 mb-6">
    <i class="fas fa-map-marker-alt text-yellow-500 text-2xl"></i>
    <span class="text-3xl font-extrabold tracking-tight">TENO</span>
</a>

<div class="bg-white p-8 rounded-2xl shadow-xl w-full max-w-md animate-fade-in-up">
    <div class="text-center mb-7">
        <h1 class="text-3xl font-bold text-gray-800">@yield('judul')</h1>
        <p class="text-sm text-gray-500 mt-1">@yield('sub')</p>
    </div>

    @if (session('error'))
        <div class="bg-red-100 border border-red-300 text-red-700 p-3 mb-5 rounded-lg text-sm">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="bg-red-100 border border-red-300 text-red-700 p-3 mb-5 rounded-lg text-sm">
            <ul class="list-disc pl-5 space-y-0.5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @yield('form')
</div>

<a href="{{ route('kafe.index') }}" class="mt-6 text-sm text-gray-600 hover:text-green-600"><i class="fas fa-arrow-left mr-1"></i>Lanjut mencari kafe tanpa masuk</a>

<script>
function togglePassword(id, ikon) {
    const el = document.getElementById(id), i = document.getElementById(ikon);
    const lihat = el.type === 'password';
    el.type = lihat ? 'text' : 'password';
    i.className = 'fas ' + (lihat ? 'fa-eye-slash' : 'fa-eye');
}
</script>
</body>
</html>
