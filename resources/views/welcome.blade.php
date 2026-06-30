<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chelatama Perkasa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#cbd7ea] text-[#2f3848] antialiased">
    @php
        $features = [
            ['title' => 'Manajemen Proyek', 'copy' => 'Data proyek, nilai kontrak, status, dan client dirapikan dalam satu alur.', 'icon' => 'M4 19V5m0 14h16m-13-4 4-4 3 3 5-7'],
            ['title' => 'Pembayaran Bertahap', 'copy' => 'Pantau pembayaran masuk, sisa tagihan, dan riwayat setiap pekerjaan.', 'icon' => 'M4 7h14a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h12M16 13h4'],
            ['title' => 'Data Client', 'copy' => 'Simpan identitas client dan keterkaitannya dengan pekerjaan yang berjalan.', 'icon' => 'M16 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2M9.5 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm12.5 10v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75'],
            ['title' => 'Project Manager', 'copy' => 'Tentukan penanggung jawab proyek agar koordinasi lebih jelas sejak awal.', 'icon' => 'M10 6V5a2 2 0 0 1 4 0v1M3 9a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Zm0 4h18'],
        ];

        $workflows = [
            'Registrasi proyek dan client',
            'Penetapan project manager',
            'Pencatatan pembayaran',
            'Monitoring progress pekerjaan',
        ];

        $testimonials = [
            ['name' => 'Admin Operasional', 'role' => 'Chelatama Perkasa', 'copy' => 'Informasi proyek lebih mudah dicari dan status pembayaran tidak lagi tercecer.'],
            ['name' => 'Tim Keuangan', 'role' => 'Internal Finance', 'copy' => 'Rekap pembayaran per proyek terasa lebih cepat saat harus mengecek sisa tagihan.'],
            ['name' => 'Project Lead', 'role' => 'Lapangan', 'copy' => 'Data client dan penanggung jawab proyek jadi lebih jelas untuk koordinasi harian.'],
        ];

        $formatShortCurrency = function ($value) {
            $value = (float) $value;

            if ($value >= 1000000000) {
                return 'Rp ' . number_format($value / 1000000000, 1, ',', '.') . 'M';
            }

            if ($value >= 1000000) {
                return 'Rp ' . number_format($value / 1000000, 1, ',', '.') . 'Jt';
            }

            return 'Rp ' . number_format($value, 0, ',', '.');
        };

        $statusLabel = function ($status) {
            return match ($status) {
                'selesai' => 'Done',
                'on-progress' => 'On Progress',
                default => 'Unpaid',
            };
        };

        $featuredProjectName = $featuredProject?->client?->name
            ?? $featuredProject?->project_name
            ?? 'Belum ada proyek';

        $featuredProjectType = $featuredProject?->jenis_pekerjaan ?? 'Project Operation';

        $liveActivities = $recentPayments->map(fn ($payment) => [
            'title' => strtoupper($payment->payment_stage ?? 'progress') . ' masuk',
            'meta' => $formatShortCurrency($payment->amount),
        ]);

        if ($liveActivities->isEmpty()) {
            $liveActivities = $recentProjects->map(fn ($project) => [
                'title' => $project->client?->name ?? $project->project_name ?? 'Proyek baru',
                'meta' => $statusLabel($project->status),
            ])->take(3);
        }

        if ($liveActivities->isEmpty()) {
            $liveActivities = collect([
                ['title' => 'Belum ada aktivitas', 'meta' => 'Input proyek pertama'],
            ]);
        }
    @endphp

    <main class="min-h-screen p-3 sm:p-6 lg:p-10">
        <div class="mx-auto overflow-hidden rounded-[28px] bg-[#f7f9fe] shadow-2xl">
            <header class="mx-auto flex max-w-7xl flex-col gap-4 px-6 py-6 sm:flex-row sm:items-center sm:justify-between lg:px-10">
                <a href="/" class="flex items-center gap-3">
                    <div class="grid h-11 w-11 place-items-center rounded-2xl bg-[#eef3ff] text-lg font-bold text-[#5f78dd]">C</div>
                    <div>
                        <div class="text-base font-semibold text-[#2f3848]">Chelatama Perkasa</div>
                        <div class="text-xs text-zinc-500">Project Partner</div>
                    </div>
                </a>

                <nav class="hidden items-center gap-8 text-xs font-semibold text-zinc-500 md:flex">
                    <a href="#about" class="transition hover:text-[#5f78dd]">About</a>
                    <a href="#features" class="transition hover:text-[#5f78dd]">Features</a>
                    <a href="#workflow" class="transition hover:text-[#5f78dd]">Workflow</a>
                    <a href="#faq" class="transition hover:text-[#5f78dd]">FAQ</a>
                </nav>

                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex w-fit items-center rounded-full bg-[#5f78dd] px-5 py-3 text-xs font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex w-fit items-center rounded-full bg-[#5f78dd] px-5 py-3 text-xs font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                        Sign In
                    </a>
                @endauth
            </header>

            <section class="relative mx-auto grid max-w-7xl grid-cols-1 gap-10 px-6 pb-16 pt-8 lg:grid-cols-[1fr_.9fr] lg:px-10 lg:pb-20 lg:pt-12">
                <div class="flex flex-col justify-center">
                    <p class="text-xs font-bold uppercase tracking-[0.28em] text-[#5f78dd]">Project & Construction Management</p>
                    <h1 class="mt-5 max-w-3xl text-4xl font-semibold leading-tight text-[#2f3848] sm:text-5xl lg:text-6xl">
                        The Future of Digital Project Payments
                    </h1>
                    <p class="mt-6 max-w-2xl text-base leading-8 text-zinc-500">
                        Chelatama Perkasa membantu tim internal menata proyek, client, project manager, dan pembayaran dalam satu sistem yang ringan, jelas, dan siap dipakai setiap hari.
                    </p>
                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        @auth
                            <a href="{{ route('dashboard') }}" class="rounded-full bg-[#5f78dd] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#4b66c7]">Open Dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="rounded-full bg-[#5f78dd] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#4b66c7]">Get Started</a>
                        @endauth
                        <a href="#about" class="rounded-full bg-white px-6 py-3 text-sm font-semibold text-[#2f3848] shadow-sm transition hover:text-[#5f78dd]">Explore System</a>
                    </div>

                    <div class="mt-10 grid max-w-xl grid-cols-3 gap-4">
                        <div>
                            <div class="text-2xl font-semibold text-[#2f3848]">{{ $paidPercent }}%</div>
                            <p class="mt-1 text-xs leading-5 text-zinc-500">Pembayaran masuk</p>
                        </div>
                        <div>
                            <div class="text-2xl font-semibold text-[#2f3848]">{{ number_format($projectCount) }}+</div>
                            <p class="mt-1 text-xs leading-5 text-zinc-500">Catatan pekerjaan</p>
                        </div>
                        <div>
                            <div class="text-2xl font-semibold text-[#2f3848]">{{ number_format($clientCount) }}</div>
                            <p class="mt-1 text-xs leading-5 text-zinc-500">Client tercatat</p>
                        </div>
                    </div>
                </div>

                <div class="relative min-h-[520px]">
                    <div class="absolute left-0 top-6 z-10 w-48 rounded-[22px] bg-white p-5 shadow-xl shadow-blue-100">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-[#2f3848]">Activities</span>
                            <span class="rounded-full bg-[#eef3ff] px-2 py-1 text-[10px] font-semibold text-[#5f78dd]">Live</span>
                        </div>
                        <div class="mt-5 space-y-4">
                            @foreach($liveActivities->take(3) as $activity)
                                <div class="flex items-center gap-3">
                                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-[#eef3ff] text-[#5f78dd]">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="truncate text-[11px] font-semibold text-[#2f3848]">{{ $activity['title'] }}</div>
                                        <div class="text-[10px] text-zinc-400">{{ $activity['meta'] }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="absolute bottom-4 right-0 z-10 w-56 rounded-[24px] bg-white p-5 shadow-xl shadow-blue-100">
                        <p class="text-xs font-semibold text-[#2f3848]">Total Nilai Proyek</p>
                        <div class="mt-3 text-3xl font-semibold text-[#5f78dd]">{{ $formatShortCurrency($totalProjectValue) }}</div>
                        <div class="mt-4 h-2 overflow-hidden rounded-full bg-[#eef3ff]">
                            <div class="h-full rounded-full bg-[#5f78dd]" style="width: {{ $paidPercent }}%"></div>
                        </div>
                        <p class="mt-3 text-[11px] leading-5 text-zinc-500">{{ $paidPercent }}% terbayar dari seluruh nilai proyek yang tercatat.</p>
                    </div>

                    <div class="absolute left-1/2 top-1/2 h-[460px] w-[230px] -translate-x-1/2 -translate-y-1/2 rotate-[-9deg] rounded-[34px] border-[10px] border-[#2f3848] bg-white shadow-2xl">
                        <div class="h-full overflow-hidden rounded-[24px] bg-[#f7f9fe] p-5">
                            <div class="mx-auto h-1.5 w-16 rounded-full bg-[#d6def5]"></div>
                            <div class="mt-8 rounded-3xl bg-[#5f78dd] p-5 text-white">
                                <div class="text-xs text-blue-100">Outstanding</div>
                                <div class="mt-2 text-2xl font-semibold">{{ $formatShortCurrency($outstandingTotal) }}</div>
                            </div>
                            <div class="mt-5 grid grid-cols-2 gap-3">
                                <div class="rounded-2xl bg-white p-3">
                                    <div class="h-8 w-8 rounded-full bg-[#eef3ff]"></div>
                                    <div class="mt-3 h-2 rounded-full bg-[#dfe7fb]"></div>
                                    <div class="mt-2 h-2 w-2/3 rounded-full bg-[#dfe7fb]"></div>
                                </div>
                                <div class="rounded-2xl bg-white p-3">
                                    <div class="h-8 w-8 rounded-full bg-[#fff8dc]"></div>
                                    <div class="mt-3 h-2 rounded-full bg-[#dfe7fb]"></div>
                                    <div class="mt-2 h-2 w-1/2 rounded-full bg-[#dfe7fb]"></div>
                                </div>
                            </div>
                            <div class="mt-5 space-y-3">
                                <div class="rounded-2xl bg-white p-4">
                                    <div class="h-2 rounded-full bg-[#dfe7fb]"></div>
                                    <div class="mt-3 h-2 w-2/3 rounded-full bg-[#dfe7fb]"></div>
                                </div>
                                <div class="rounded-2xl bg-white p-4">
                                    <div class="h-2 rounded-full bg-[#dfe7fb]"></div>
                                    <div class="mt-3 h-2 w-1/2 rounded-full bg-[#dfe7fb]"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="absolute left-[42%] top-[18%] h-[430px] w-[220px] rotate-[10deg] rounded-[34px] border-[10px] border-[#5f78dd] bg-[#eef3ff] shadow-2xl">
                        <div class="h-full overflow-hidden rounded-[24px] bg-[#5f78dd] p-5 text-white">
                            <div class="mx-auto h-1.5 w-16 rounded-full bg-white/30"></div>
                            <div class="mt-16 text-xs font-semibold uppercase tracking-widest text-blue-100">Chelatama</div>
                            <div class="mt-3 text-2xl font-semibold leading-tight">{{ $featuredProjectType }}</div>
                            <div class="mt-12 grid grid-cols-2 gap-3">
                                <div class="rounded-2xl bg-white/15 p-4">
                                    <div class="text-xl font-semibold">{{ number_format($activeProjects) }}</div>
                                    <div class="mt-1 text-[10px] text-blue-100">Active</div>
                                </div>
                                <div class="rounded-2xl bg-white/15 p-4">
                                    <div class="text-xl font-semibold">{{ number_format($completedProjects) }}</div>
                                    <div class="mt-1 text-[10px] text-blue-100">Done</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="border-y border-[#e5ebf7] bg-white/70 px-6 py-10 lg:px-10">
                <div class="mx-auto max-w-7xl">
                    <p class="text-center text-xs font-bold uppercase tracking-[0.25em] text-zinc-400">Partners & Integrations</p>
                    <div class="mt-7 grid grid-cols-2 gap-4 text-center text-sm font-semibold text-zinc-400 sm:grid-cols-3 lg:grid-cols-6">
                        @foreach(['Client Hub', 'Finance', 'Manager', 'Project Flow', 'Payment Log', 'Report'] as $partner)
                            <div class="rounded-2xl bg-[#f7f9fe] px-4 py-4">{{ $partner }}</div>
                        @endforeach
                    </div>
                </div>
            </section>

            <section id="about" class="mx-auto grid max-w-7xl grid-cols-1 gap-10 px-6 py-16 lg:grid-cols-[.9fr_1fr] lg:px-10 lg:py-20">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.25em] text-[#5f78dd]">About Us</p>
                    <h2 class="mt-4 text-3xl font-semibold leading-tight text-[#2f3848] sm:text-4xl">Building the Future of Digital Project Operations</h2>
                    <p class="mt-5 leading-8 text-zinc-500">
                        Sistem ini dibuat sebagai pusat kerja Chelatama Perkasa, dari pencatatan proyek sampai pemantauan pembayaran. Desainnya tetap lembut dan bersih seperti tema sebelumnya, tetapi alurnya dibuat lebih modern mengikuti referensi.
                    </p>
                    <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="rounded-3xl bg-white p-6 shadow-sm">
                            <h3 class="font-semibold text-[#2f3848]">Secure & Reliable</h3>
                            <p class="mt-3 text-sm leading-6 text-zinc-500">Akses sistem berada di area login internal untuk menjaga data pekerjaan.</p>
                        </div>
                        <div class="rounded-3xl bg-white p-6 shadow-sm">
                            <h3 class="font-semibold text-[#2f3848]">Clear Reporting</h3>
                            <p class="mt-3 text-sm leading-6 text-zinc-500">Ringkasan nilai proyek, pembayaran, dan outstanding lebih mudah dibaca.</p>
                        </div>
                    </div>
                </div>

                <div class="relative min-h-[420px] rounded-[28px] bg-[#eef3ff] p-8">
                    <div class="absolute right-8 top-8 h-64 w-64 rounded-[36px] bg-[#5f78dd]"></div>
                    <div class="relative mx-auto mt-4 h-[360px] w-[210px] rotate-[8deg] rounded-[34px] border-[10px] border-[#2f3848] bg-white shadow-2xl">
                        <div class="h-full overflow-hidden rounded-[24px] bg-white p-5">
                            <div class="mx-auto h-1.5 w-16 rounded-full bg-[#d6def5]"></div>
                            <div class="mt-8 rounded-3xl bg-[#eef3ff] p-5">
                                <div class="text-xs text-zinc-500">Current Project</div>
                                <div class="mt-2 text-xl font-semibold text-[#2f3848]">{{ $featuredProjectName }}</div>
                                <div class="mt-2 text-[11px] font-medium text-[#5f78dd]">{{ $featuredProject ? $statusLabel($featuredProject->status) : 'Ready' }}</div>
                            </div>
                            <div class="mt-5 space-y-3">
                                @foreach([
                                    'Manager: ' . ($featuredProject?->projectManager?->name ?? '-'),
                                    'Jenis: ' . $featuredProjectType,
                                    'Nilai: ' . $formatShortCurrency($featuredProject?->total_project ?? 0),
                                ] as $item)
                                    <div class="flex items-center gap-3 rounded-2xl bg-[#f7f9fe] p-3">
                                        <span class="grid h-8 w-8 place-items-center rounded-full bg-[#eef3ff] text-[#5f78dd]">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                        </span>
                                        <span class="text-[11px] font-semibold text-[#2f3848]">{{ $item }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="bg-white px-6 py-16 lg:px-10">
                <div class="mx-auto max-w-7xl">
                    <div class="mx-auto max-w-3xl text-center">
                        <p class="text-xs font-bold uppercase tracking-[0.25em] text-[#5f78dd]">Why Choose Us</p>
                        <h2 class="mt-4 text-3xl font-semibold text-[#2f3848] sm:text-4xl">Why Teams Trust This System for Their Projects</h2>
                        <p class="mt-5 leading-8 text-zinc-500">Tampilan ringkas, data terpusat, dan fitur yang langsung mengikuti kebutuhan operasional Chelatama Perkasa.</p>
                    </div>

                    <div class="mt-10 grid grid-cols-1 gap-5 lg:grid-cols-3">
                        <div class="rounded-[28px] bg-[#fff8dc] p-7">
                            <h3 class="text-xl font-semibold text-[#2f3848]">The Best Project Experience</h3>
                            <div class="mt-8 rounded-[26px] bg-white p-5 shadow-sm">
                                <div class="flex items-center justify-between text-xs text-zinc-500">
                                    <span>Paid</span>
                                    <span>{{ $paidPercent }}%</span>
                                </div>
                                <div class="mt-3 h-3 rounded-full bg-[#eef3ff]">
                                    <div class="h-full rounded-full bg-[#5f78dd]" style="width: {{ $paidPercent }}%"></div>
                                </div>
                                <div class="mt-6 grid grid-cols-2 gap-3">
                                    <div class="rounded-2xl bg-[#f7f9fe] p-4 text-sm font-semibold">{{ number_format($activeProjects) }} Active</div>
                                    <div class="rounded-2xl bg-[#f7f9fe] p-4 text-sm font-semibold">{{ number_format($completedProjects) }} Done</div>
                                </div>
                            </div>
                        </div>
                        <div class="flex min-h-[280px] flex-col justify-end rounded-[28px] bg-[#5f78dd] p-7 text-white">
                            <div class="text-5xl font-semibold">{{ number_format($projectCount) }}+</div>
                            <h3 class="mt-5 text-xl font-semibold">Project Records</h3>
                            <p class="mt-3 text-sm leading-7 text-blue-100">{{ number_format($clientCount) }} client dan {{ number_format($managerCount) }} project manager tercatat di sistem.</p>
                        </div>
                        <div class="rounded-[28px] bg-[#eef3ff] p-7">
                            <h3 class="text-xl font-semibold text-[#2f3848]">Future of Project Payments</h3>
                            <div class="mt-8 rounded-[26px] bg-white p-5 shadow-sm">
                                <div class="grid grid-cols-3 gap-3">
                                    @foreach(['Plan', 'Track', 'Close'] as $step)
                                        <div class="rounded-2xl bg-[#f7f9fe] p-4 text-center text-xs font-semibold text-[#5f78dd]">{{ $step }}</div>
                                    @endforeach
                                </div>
                                <p class="mt-6 text-sm leading-7 text-zinc-500">Alur kerja dibuat sederhana agar tim bisa fokus pada eksekusi proyek.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section id="features" class="bg-[#5f78dd] px-6 py-16 text-white lg:px-10">
                <div class="mx-auto max-w-7xl">
                    <div class="grid grid-cols-1 gap-8 lg:grid-cols-[.9fr_1fr]">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.25em] text-blue-100">Key Features</p>
                            <h2 class="mt-4 text-3xl font-semibold sm:text-4xl">Convenience at Your Fingertips</h2>
                        </div>
                        <p class="leading-8 text-blue-100">Kelola pekerjaan dari tahap input sampai laporan tanpa berpindah catatan. Setiap fitur mengikuti data yang sudah ada di dashboard internal.</p>
                    </div>

                    <div class="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach($features as $feature)
                            <div class="rounded-[24px] bg-white p-6 text-[#2f3848] shadow-sm">
                                <div class="grid h-12 w-12 place-items-center rounded-2xl bg-[#eef3ff] text-[#5f78dd]">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $feature['icon'] }}"/></svg>
                                </div>
                                <h3 class="mt-5 font-semibold">{{ $feature['title'] }}</h3>
                                <p class="mt-3 text-sm leading-6 text-zinc-500">{{ $feature['copy'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <section id="workflow" class="mx-auto grid max-w-7xl grid-cols-1 gap-8 px-6 py-16 lg:grid-cols-[1fr_.9fr] lg:px-10">
                <div class="rounded-[28px] bg-[#2f3848] p-8 text-white">
                    <p class="text-xs font-bold uppercase tracking-[0.25em] text-blue-100">Digital Workflow</p>
                    <h2 class="mt-4 text-3xl font-semibold">Shaping the Future of Project Transactions</h2>
                    <div class="mt-8 grid grid-cols-2 gap-4">
                        @foreach([
                            number_format($activeProjects) . ' Active',
                            number_format($completedProjects) . ' Completed',
                            $paidPercent . '% Paid',
                            $formatShortCurrency($outstandingTotal) . ' Due',
                        ] as $stat)
                            <div class="rounded-2xl bg-white/10 p-5 text-sm font-semibold">{{ $stat }}</div>
                        @endforeach
                    </div>
                </div>
                <div class="grid gap-4">
                    @foreach($workflows as $item)
                        <div class="flex items-center gap-4 rounded-[22px] bg-white p-5 shadow-sm">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[#eef3ff] text-sm font-semibold text-[#5f78dd]">{{ $loop->iteration }}</span>
                            <span class="font-semibold text-[#2f3848]">{{ $item }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="bg-white px-6 py-16 lg:px-10">
                <div class="mx-auto max-w-7xl">
                    <div class="mb-10 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.25em] text-[#5f78dd]">Live Projects</p>
                            <h2 class="mt-4 text-3xl font-semibold text-[#2f3848]">Proyek Terbaru dari Sistem</h2>
                        </div>
                        @auth
                            <a href="{{ route('projects.index') }}" class="text-sm font-semibold text-[#5f78dd] hover:text-[#4b66c7]">Lihat semua proyek</a>
                        @endauth
                    </div>

                    <div class="mb-12 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-4">
                        @forelse($recentProjects as $project)
                            @php
                                $projectName = $project->client?->name ?? $project->project_name ?? 'Proyek';
                                $projectPaidPercent = (float) $project->total_project > 0
                                    ? min(100, round(((float) $project->total_paid / (float) $project->total_project) * 100))
                                    : 0;
                            @endphp
                            <article class="rounded-[24px] border border-[#e5ebf7] p-6">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="rounded-full bg-[#eef3ff] px-3 py-1 text-[11px] font-semibold text-[#5f78dd]">{{ $statusLabel($project->status) }}</span>
                                    <span class="text-[11px] text-zinc-400">Batch {{ $project->batch ?? 1 }}</span>
                                </div>
                                <h3 class="mt-5 min-h-12 text-base font-semibold leading-6 text-[#2f3848]">{{ $projectName }}</h3>
                                <p class="mt-2 text-xs text-zinc-400">{{ $project->jenis_pekerjaan ?? 'Jenis pekerjaan belum diisi' }}</p>
                                <div class="mt-5 h-2 rounded-full bg-[#eef3ff]">
                                    <div class="h-full rounded-full bg-[#5f78dd]" style="width: {{ $projectPaidPercent }}%"></div>
                                </div>
                                <div class="mt-4 flex items-center justify-between text-xs">
                                    <span class="text-zinc-400">Terbayar</span>
                                    <span class="font-semibold text-[#2f3848]">{{ $projectPaidPercent }}%</span>
                                </div>
                            </article>
                        @empty
                            <div class="rounded-[24px] border border-[#e5ebf7] p-6 text-center text-sm text-zinc-500 md:col-span-2 lg:col-span-4">
                                Belum ada proyek yang tercatat. Data akan muncul otomatis setelah proyek dibuat.
                            </div>
                        @endforelse
                    </div>

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                        @foreach($testimonials as $testimonial)
                            <article class="rounded-[24px] border border-[#e5ebf7] p-6">
                                <p class="text-sm leading-7 text-zinc-500">"{{ $testimonial['copy'] }}"</p>
                                <div class="mt-6 flex items-center gap-3">
                                    <div class="grid h-10 w-10 place-items-center rounded-full bg-[#eef3ff] text-sm font-semibold text-[#5f78dd]">{{ substr($testimonial['name'], 0, 1) }}</div>
                                    <div>
                                        <div class="text-sm font-semibold text-[#2f3848]">{{ $testimonial['name'] }}</div>
                                        <div class="text-xs text-zinc-400">{{ $testimonial['role'] }}</div>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>

            <section id="faq" class="mx-auto max-w-7xl px-6 py-16 lg:px-10">
                <div class="mx-auto max-w-3xl text-center">
                    <p class="text-xs font-bold uppercase tracking-[0.25em] text-[#5f78dd]">FAQ</p>
                    <h2 class="mt-4 text-3xl font-semibold text-[#2f3848]">Frequently Asked Questions</h2>
                </div>
                <div class="mx-auto mt-10 max-w-4xl divide-y divide-[#e5ebf7] rounded-[28px] bg-white px-6 shadow-sm">
                    @foreach(['Apakah halaman ini bisa langsung masuk dashboard?', 'Data apa saja yang dikelola sistem?', 'Apakah pembayaran proyek bisa dipantau?', 'Siapa yang dapat mengakses sistem?'] as $question)
                        <details class="group py-5">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-semibold text-[#2f3848]">
                                {{ $question }}
                                <span class="grid h-8 w-8 place-items-center rounded-full bg-[#eef3ff] text-[#5f78dd] transition group-open:rotate-45">+</span>
                            </summary>
                            <p class="mt-4 text-sm leading-7 text-zinc-500">Sistem mengikuti fitur internal Chelatama Perkasa: proyek, client, project manager, pembayaran, dan dashboard ringkasan.</p>
                        </details>
                    @endforeach
                </div>
            </section>

            <footer class="bg-[#2f3848] px-6 py-10 text-white lg:px-10">
                <div class="mx-auto flex max-w-7xl flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="text-lg font-semibold">Chelatama Perkasa</div>
                        <p class="mt-2 text-sm text-zinc-300">Project & Construction Partner</p>
                    </div>
                    @auth
                        <a href="{{ route('dashboard') }}" class="w-fit rounded-full bg-white px-5 py-3 text-sm font-semibold text-[#5f78dd]">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="w-fit rounded-full bg-white px-5 py-3 text-sm font-semibold text-[#5f78dd]">Login Internal</a>
                    @endauth
                </div>
            </footer>
        </div>
    </main>
</body>
</html>
