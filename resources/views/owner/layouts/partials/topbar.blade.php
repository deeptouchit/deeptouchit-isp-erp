@php
    $ownerHeaderTitle = request()->routeIs('owner.dashboard')
        ? 'Dashboard'
        : (trim(View::yieldContent('page-title')) ?: 'Owner Console');
    $ownerTimezone = config('app.timezone', 'Asia/Dhaka');
    $ownerInitial = strtoupper(mb_substr(trim((string) ($ownerUser->name ?? 'O')), 0, 1)) ?: 'O';
@endphp

<!-- Global Owner Console Header -->
<header class="owner-global-header sticky top-0 z-30 h-12 sm:h-[52px] bg-white/95 backdrop-blur-md border-b border-slate-200/90 px-3 sm:px-5 flex items-center justify-between gap-3">

    <!-- Left Section: Mobile Sidebar Toggle + Clean Page Title -->
    <div class="flex items-center gap-2 min-w-0">
        <button type="button"
                @click="mobileSidebar = true"
                class="lg:hidden w-8 h-8 rounded-md text-slate-600 hover:text-slate-900 hover:bg-slate-100 inline-flex items-center justify-center transition focus:outline-none focus:ring-2 focus:ring-cyan-500/20"
                aria-label="Open Navigation Menu">
            <i class="fas fa-bars text-xs"></i>
        </button>

        <span class="w-7 h-7 rounded-md bg-blue-50 text-blue-600 border border-blue-100 inline-flex items-center justify-center flex-shrink-0">
            <i class="fas fa-layer-group text-[11px]"></i>
        </span>

        <h1 class="text-[13px] font-semibold text-slate-800 tracking-tight truncate whitespace-nowrap">
            {{ $ownerHeaderTitle }}
        </h1>

        <span class="hidden sm:inline-flex items-center gap-1 px-1.5 py-0.5 rounded-[4px] bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-[9px] font-semibold uppercase tracking-wide flex-shrink-0">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
            Live
        </span>
    </div>

    <!-- Right Section: Live Clock, Notifications & Profile Menu -->
    <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">

        <!-- Compact Live System Clock (Desktop) -->
        <div class="hidden md:inline-flex items-center gap-1.5 h-8 px-2.5 rounded-md bg-slate-50 border border-slate-200/80 text-[11px] font-mono text-slate-600 select-none"
             title="Server Time ({{ $ownerTimezone }})"
             x-data="{
                 nowText: '{{ now($ownerTimezone)->format('h:i A') }}',
                 init() {
                     const fmt = new Intl.DateTimeFormat('en-US', { timeZone: '{{ $ownerTimezone }}', hour: '2-digit', minute: '2-digit', hour12: true });
                     const tick = () => { this.nowText = fmt.format(new Date()); };
                     tick();
                     setInterval(tick, 30000);
                 }
             }">
            <i class="far fa-clock text-[10px] text-slate-400"></i>
            <span x-text="nowText">{{ now($ownerTimezone)->format('h:i A') }}</span>
        </div>

        <!-- Notification Bell Widget -->
        <div class="relative" x-data="{
            open: false,
            loading: false,
            unreadCount: {{ (int) $unreadNotifsCount }},
            notifications: [],
            async loadNotifications() {
                this.loading = true;
                try {
                    const res = await fetch('{{ route('owner.notifications.index') }}');
                    const data = await res.json();
                    this.notifications = data.notifications || [];
                    this.unreadCount = data.unread_count || 0;
                } catch (e) {
                    console.error('Failed to load notifications:', e);
                } finally {
                    this.loading = false;
                }
            },
            toggle() {
                this.open = !this.open;
                if (this.open) {
                    this.loadNotifications();
                }
            },
            async markRead(id, link) {
                try {
                    await fetch('/owner/notifications/' + id + '/read', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    });
                    this.unreadCount = Math.max(0, this.unreadCount - 1);
                    if (link && link !== '#') {
                        window.location.href = link;
                    }
                } catch (e) {
                    console.error('Failed to mark notification read:', e);
                }
            },
            async markAllAsRead() {
                try {
                    await fetch('{{ route('owner.notifications.mark-all-read') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    });
                    this.unreadCount = 0;
                    this.notifications = [];
                } catch (e) {
                    console.error('Failed to mark all read:', e);
                }
            }
        }" @click.outside="open = false" @keydown.escape.window="open = false">

            <button type="button"
                    @click="toggle()"
                    class="relative w-8 h-8 rounded-md border border-slate-200/80 bg-white hover:bg-slate-50 text-slate-600 hover:text-slate-900 inline-flex items-center justify-center transition focus:outline-none focus:ring-2 focus:ring-cyan-500/20"
                    aria-label="Notifications"
                    title="Notifications">
                <i class="far fa-bell text-xs"></i>
                <template x-if="unreadCount > 0">
                    <span class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-rose-500 text-white font-bold text-[9px] font-mono flex items-center justify-center ring-2 ring-white"
                          x-text="unreadCount > 99 ? '99+' : unreadCount">
                    </span>
                </template>
            </button>

            <!-- Notification Dropdown Panel -->
            <div x-show="open"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 translate-y-1"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 translate-y-1"
                 class="absolute right-0 mt-1.5 w-80 sm:w-96 bg-white rounded-lg border border-slate-200 shadow-xl z-50 overflow-hidden"
                 x-cloak>

                <div class="px-3.5 py-2.5 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="font-semibold text-xs text-slate-800">Notifications</span>
                        <span class="px-1.5 py-0.5 rounded-[4px] bg-blue-50 text-blue-700 border border-blue-200/80 font-semibold text-[9.5px] font-mono"
                              x-text="unreadCount + ' unread'"></span>
                    </div>
                    <button type="button"
                            x-show="unreadCount > 0"
                            @click="markAllAsRead()"
                            class="text-[10.5px] font-semibold text-cyan-700 hover:text-cyan-800 hover:underline">
                        Mark all read
                    </button>
                </div>

                <div class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                    <template x-if="loading">
                        <div class="py-7 text-center text-slate-400 text-xs flex flex-col items-center justify-center gap-1.5">
                            <i class="fas fa-circle-notch fa-spin text-cyan-600 text-sm"></i>
                            <span>Loading notifications...</span>
                        </div>
                    </template>

                    <template x-if="!loading && notifications.length === 0">
                        <div class="py-8 text-center text-slate-400 text-xs px-4">
                            <i class="fas fa-check-circle text-emerald-500 text-base mb-1.5"></i>
                            <p class="font-semibold text-slate-700 text-xs">No unread notifications</p>
                        </div>
                    </template>

                    <template x-for="notif in notifications" :key="notif.id">
                        <div @click="markRead(notif.id, notif.link)"
                             class="px-3.5 py-2.5 hover:bg-slate-50 transition cursor-pointer flex items-start gap-2.5 group">
                            <div class="w-6 h-6 rounded-md flex-shrink-0 flex items-center justify-center text-[10px]"
                                 :class="notif.priority === 'urgent' ? 'bg-rose-50 text-rose-600 border border-rose-200' : 'bg-blue-50 text-blue-600 border border-blue-200'">
                                <i :class="notif.priority === 'urgent' ? 'fas fa-triangle-exclamation' : 'fas fa-bell'"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-slate-800 text-[11px] truncate group-hover:text-cyan-700" x-text="notif.title"></span>
                                    <span class="text-[9.5px] text-slate-400 font-mono flex-shrink-0" x-text="notif.time_ago"></span>
                                </div>
                                <p class="text-[10.5px] text-slate-500 mt-0.5 line-clamp-2" x-text="notif.message"></p>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="px-3.5 py-2 border-t border-slate-200 bg-slate-50/80 flex items-center justify-between text-[10.5px]">
                    <a href="{{ route('owner.tickets.index') }}" class="font-semibold text-cyan-700 hover:underline">Tickets</a>
                    <a href="{{ route('owner.activity-logs.index') }}" class="font-medium text-slate-500 hover:text-slate-800">Activity Logs</a>
                </div>
            </div>
        </div>

        <!-- Subtle Divider -->
        <div class="h-5 w-px bg-slate-200 hidden sm:block"></div>

        <!-- Clean Profile Dropdown -->
        <div class="relative" x-data="{ userMenuOpen: false }" @click.outside="userMenuOpen = false" @keydown.escape.window="userMenuOpen = false">
            <button type="button"
                    @click="userMenuOpen = !userMenuOpen"
                    class="h-8 pl-1 pr-2 rounded-md border border-transparent hover:border-slate-200 hover:bg-slate-50 inline-flex items-center gap-2 transition focus:outline-none focus:ring-2 focus:ring-cyan-500/20"
                    aria-label="Account Menu">
                <span class="w-6 h-6 rounded-md bg-slate-900 text-white inline-flex items-center justify-center font-semibold text-[10.5px] flex-shrink-0 overflow-hidden">
                    @if(!empty($ownerUser?->avatar_url))
                        <img src="{{ $ownerUser->avatar_url }}" alt="{{ $ownerUser->name }}" class="w-full h-full object-cover">
                    @else
                        {{ $ownerInitial }}
                    @endif
                </span>
                <span class="hidden sm:flex flex-col text-left leading-none">
                    <span class="text-[11px] font-semibold text-slate-800 truncate max-w-[115px]">{{ $ownerUser->name ?? 'Platform Owner' }}</span>
                    <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider mt-0.5">Owner</span>
                </span>
                <i class="fas fa-chevron-down text-[8px] text-slate-400 transition-transform duration-150" :class="userMenuOpen ? 'rotate-180 text-slate-600' : ''"></i>
            </button>

            <div x-show="userMenuOpen"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 translate-y-1"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 translate-y-1"
                 class="absolute right-0 mt-1.5 w-52 bg-white rounded-lg border border-slate-200 shadow-xl z-50 overflow-hidden divide-y divide-slate-100"
                 x-cloak>

                <div class="px-3 py-2.5 bg-slate-50/80">
                    <div class="font-semibold text-xs text-slate-800 truncate">{{ $ownerUser->name ?? 'Platform Owner' }}</div>
                    @if(!empty($ownerUser?->email))
                        <div class="text-[10px] text-slate-500 font-mono truncate mt-0.5">{{ $ownerUser->email }}</div>
                    @endif
                </div>

                <div class="p-1 space-y-0.5 text-xs">
                    <a href="{{ route('owner.profile.edit') }}"
                       class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-slate-700 hover:bg-slate-50 hover:text-cyan-700 font-medium transition">
                        <i class="fas fa-user-gear text-slate-400 text-[11px] w-4 text-center"></i>
                        <span>My Profile</span>
                    </a>
                    <a href="{{ route('owner.settings.index') }}"
                       class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-slate-700 hover:bg-slate-50 hover:text-cyan-700 font-medium transition">
                        <i class="fas fa-sliders text-slate-400 text-[11px] w-4 text-center"></i>
                        <span>Settings</span>
                    </a>
                    <a href="{{ route('owner.security.index') }}"
                       class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-slate-700 hover:bg-slate-50 hover:text-cyan-700 font-medium transition">
                        <i class="fas fa-shield-halved text-slate-400 text-[11px] w-4 text-center"></i>
                        <span>Security</span>
                    </a>
                </div>

                <div class="p-1">
                    <form action="{{ route('owner.logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md text-rose-600 hover:bg-rose-50 font-semibold text-xs transition">
                            <i class="fas fa-arrow-right-from-bracket text-[11px] w-4 text-center"></i>
                            <span>Sign Out</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>
</header>
