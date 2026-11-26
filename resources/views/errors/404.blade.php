<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 Not Found — NEXTRACK</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#101B2D] text-white flex items-center justify-center p-6">
    <div class="max-w-md w-full bg-white text-[#263449] rounded-2xl p-8 shadow-2xl text-center space-y-4">
        <div class="text-5xl font-extrabold text-[#13B8A6]">404</div>
        <h1 class="text-xl font-bold text-[#101B2D]">Shipment or Page Not Found</h1>
        <p class="text-sm text-slate-600">The requested route or shipment record could not be located.</p>
        <div class="pt-2 flex justify-center gap-3">
            <a href="{{ url('/dashboard') }}" class="px-4 py-2 rounded-lg bg-[#101B2D] text-white text-sm font-semibold">Dashboard</a>
            <a href="{{ url('/') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-semibold">Public Tracker</a>
        </div>
    </div>
</body>
</html>
