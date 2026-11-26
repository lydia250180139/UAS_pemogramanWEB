<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — NEXTRACK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#101B2D] flex items-center justify-center p-4 font-['Inter']">
    <div class="w-full max-w-lg bg-white rounded-2xl shadow-2xl overflow-hidden border border-slate-200">
        <div class="bg-[#101B2D] px-8 py-6 text-white border-b border-slate-800 flex items-center justify-between">
            <a href="{{ route('landing') }}" class="inline-flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-lg bg-[#13B8A6] text-[#101B2D] font-bold flex items-center justify-center text-lg font-['Poppins']">N</span>
                <div>
                    <div class="font-['Poppins'] font-bold text-lg">NEXTRACK</div>
                    <div class="text-xs text-[#13B8A6]">Customer Portal Registration</div>
                </div>
            </a>
            <a href="{{ route('login') }}" class="text-xs text-slate-300 hover:text-white underline">Sign In</a>
        </div>

        <div class="p-8">
            <h1 class="text-xl font-bold text-[#101B2D] font-['Poppins']">Create Shipper Account</h1>
            <p class="text-sm text-slate-500 mt-1 mb-5">Monitor your Southeast Asia → Europe cargo, timelines, and customs alerts.</p>

            @if($errors->any())
                <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('register.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-[#263449] mb-1">Full Name</label>
                        <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm focus:outline-none focus:border-[#13B8A6]">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-[#263449] mb-1">Email Address</label>
                        <input type="email" name="email" value="{{ old('email') }}" required class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm focus:outline-none focus:border-[#13B8A6]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-[#263449] mb-1">Company Name</label>
                        <input type="text" name="company_name" value="{{ old('company_name') }}" class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm focus:outline-none focus:border-[#13B8A6]">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-[#263449] mb-1">Country</label>
                        <select name="country" class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm focus:outline-none focus:border-[#13B8A6]">
                            <option value="">Select country</option>
                            @foreach(array_keys(config('nextrack.country_currencies', [])) as $country)
                                <option value="{{ $country }}" @selected(old('country') === $country)>{{ $country }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-[#263449] mb-1">Phone Number</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm focus:outline-none focus:border-[#13B8A6]">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-[#263449] mb-1">Password (min 8 chars)</label>
                        <input type="password" name="password" required class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm focus:outline-none focus:border-[#13B8A6]">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-[#263449] mb-1">Confirm Password</label>
                        <input type="password" name="password_confirmation" required class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm focus:outline-none focus:border-[#13B8A6]">
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-[#13B8A6] hover:bg-teal-600 text-[#101B2D] font-bold text-sm transition">
                    Create Customer Account
                </button>
            </form>
        </div>
    </div>
</body>
</html>
