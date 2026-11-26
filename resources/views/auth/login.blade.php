<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — NEXTRACK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#101B2D] flex items-center justify-center p-4 font-['Inter']">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden border border-slate-200">
        <div class="bg-[#101B2D] px-8 py-6 text-white border-b border-slate-800">
            <a href="{{ route('landing') }}" class="inline-flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-lg bg-[#13B8A6] text-[#101B2D] font-bold flex items-center justify-center text-lg font-['Poppins']">N</span>
                <div>
                    <div class="font-['Poppins'] font-bold text-lg tracking-wide">NEXTRACK</div>
                    <div class="text-xs text-[#13B8A6]">Track Every Shipment, Anywhere in the World.</div>
                </div>
            </a>
        </div>

        <div class="p-8">
            <h1 class="text-xl font-bold text-[#101B2D] font-['Poppins']">Sign in to Control Tower</h1>
            <p class="text-sm text-slate-500 mt-1 mb-6">Access your role dashboard for Southeast Asia → Europe logistics.</p>

            @if(session('success'))
                <div class="mb-4 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">{{ session('success') }}</div>
            @endif

            @if($errors->any())
                <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.attempt') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-medium text-[#263449] mb-1">Work or Customer Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#13B8A6] focus:border-[#13B8A6]">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-[#263449] mb-1">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#13B8A6] focus:border-[#13B8A6]">
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="inline-flex items-center gap-2 text-slate-600">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#13B8A6] focus:ring-[#13B8A6]">
                        <span>Keep me signed in</span>
                    </label>
                    <a href="{{ route('landing') }}" class="text-[#13B8A6] hover:underline font-medium">Public Tracker</a>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-[#101B2D] hover:bg-slate-800 text-white font-semibold text-sm transition">
                    Sign In
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-200 text-center text-sm text-slate-600">
                New international shipper?
                <a href="{{ route('register') }}" class="text-[#13B8A6] font-semibold hover:underline">Create Customer Account</a>
            </div>
        </div>
    </div>
</body>
</html>
