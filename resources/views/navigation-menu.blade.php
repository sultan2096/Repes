<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <x-application-mark class="block h-9 w-auto" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link href="{{ route('dashboard') }}" :active="request()->routeIs('dashboard')">
                        {{ __('repes.nav.dashboard') }}
                    </x-nav-link>
                    @if (auth()->user()->hasPermission('ptba.read'))
                        <x-nav-link href="{{ route('ptba.index') }}" :active="request()->routeIs('ptba.*')">{{ __('repes.nav.ptba') }}</x-nav-link>
                        <x-nav-link href="{{ route('activites.index') }}" :active="request()->routeIs('activites.*')">{{ __('repes.nav.activities') }}</x-nav-link>
                    @endif
                    @if (auth()->user()->hasPermission('indicators.read'))
                        <x-nav-link href="{{ route('indicateurs.index') }}" :active="request()->routeIs('indicateurs.*')">{{ __('repes.nav.indicators') }}</x-nav-link>
                    @endif
                    @if (auth()->user()->hasPermission('reports.read'))
                        <x-nav-link href="{{ route('reports.index') }}" :active="request()->routeIs('reports.*')">{{ __('repes.nav.reports') }}</x-nav-link>
                    @endif
                    @if (auth()->user()->hasPermission('documents.read'))
                        <x-nav-link href="{{ route('documents.index') }}" :active="request()->routeIs('documents.*')">{{ __('repes.nav.documents') }}</x-nav-link>
                    @endif
                    @if (auth()->user()->hasPermission('meetings.read'))
                        <x-nav-link href="{{ route('meetings.index') }}" :active="request()->routeIs('meetings.*')">{{ __('repes.nav.meetings') }}</x-nav-link>
                    @endif
                    @if (auth()->user()->hasPermission('budget.read') && \App\Support\Repes::enabled('budget'))
                        <x-nav-link href="{{ route('budget.index') }}" :active="request()->routeIs('budget.*')">{{ __('repes.nav.budget') }}</x-nav-link>
                    @endif
                    @if (auth()->user()->hasPermission('parliamentary.access') && \App\Support\Repes::enabled('parliamentary.space'))
                        <x-nav-link href="{{ route('parliament.index') }}" :active="request()->routeIs('parliament.*')">{{ __('repes.nav.parliament') }}</x-nav-link>
                    @endif
                    @if (auth()->user()->hasPermission('ai.use'))
                        <x-nav-link href="{{ route('ai.index') }}" :active="request()->routeIs('ai.*')">{{ __('repes.nav.ai') }}</x-nav-link>
                    @endif
                    @if (auth()->user()->hasPermission('imports.manage'))
                        <x-nav-link href="{{ route('import-export.index') }}" :active="request()->routeIs('import-export.*')">{{ __('repes.nav.import_export') }}</x-nav-link>
                    @endif
                    @if (auth()->user()->hasPermission('surveillance.validate') && \App\Support\Repes::enabled('surveillance'))
                        <x-nav-link href="{{ route('surveillance.index') }}" :active="request()->routeIs('surveillance.*')">{{ __('repes.nav.surveillance') }}</x-nav-link>
                    @endif
                    <x-nav-link href="{{ route('notifications.index') }}" :active="request()->routeIs('notifications.*')">{{ __('repes.nav.notifications') }}</x-nav-link>
                    @if (auth()->user()->hasPermission('partners.read'))
                        <x-nav-link href="{{ route('partners.index') }}" :active="request()->routeIs('partners.*')">{{ __('repes.nav.partners') }}</x-nav-link>
                    @endif
                    @if (auth()->user()->hasPermission('content.manage'))
                        <x-nav-link href="{{ route('admin.content.index') }}" :active="request()->routeIs('admin.content.*')">{{ __('repes.nav.content') }}</x-nav-link>
                    @endif
                    @if (auth()->user()->hasPermission('users.manage'))
                        <x-nav-link href="{{ route('admin.users.index') }}" :active="request()->routeIs('admin.users.*')">
                            {{ __('repes.nav.users') }}
                        </x-nav-link>
                    @endif
                    @if (auth()->user()->hasPermission('audit.view'))
                        <x-nav-link href="{{ route('admin.audit-logs.index') }}" :active="request()->routeIs('admin.audit-logs.*')">
                            {{ __('repes.nav.audit') }}
                        </x-nav-link>
                    @endif
                    <x-nav-link href="{{ route('locale.switch', ['locale' => app()->getLocale() === 'fr' ? 'en' : 'fr']) }}">
                        {{ app()->getLocale() === 'fr' ? 'EN' : 'FR' }}
                    </x-nav-link>
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <!-- Teams Dropdown -->
                @if (Laravel\Jetstream\Jetstream::hasTeamFeatures())
                    <div class="ms-3 relative">
                        <x-dropdown align="right" width="60">
                            <x-slot name="trigger">
                                <span class="inline-flex rounded-md">
                                    <button type="button" class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none focus:bg-gray-50 active:bg-gray-50 transition ease-in-out duration-150">
                                        {{ Auth::user()->currentTeam->name }}

                                        <svg class="ms-2 -me-0.5 size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 15L12 18.75 15.75 15m-7.5-6L12 5.25 15.75 9" />
                                        </svg>
                                    </button>
                                </span>
                            </x-slot>

                            <x-slot name="content">
                                <div class="w-60">
                                    <!-- Team Management -->
                                    <div class="block px-4 py-2 text-xs text-gray-400">
                                        {{ __('Manage Team') }}
                                    </div>

                                    <!-- Team Settings -->
                                    <x-dropdown-link href="{{ route('teams.show', Auth::user()->currentTeam->id) }}">
                                        {{ __('Team Settings') }}
                                    </x-dropdown-link>

                                    @can('create', Laravel\Jetstream\Jetstream::newTeamModel())
                                        <x-dropdown-link href="{{ route('teams.create') }}">
                                            {{ __('Create New Team') }}
                                        </x-dropdown-link>
                                    @endcan

                                    <!-- Team Switcher -->
                                    @if (Auth::user()->allTeams()->count() > 1)
                                        <div class="border-t border-gray-200"></div>

                                        <div class="block px-4 py-2 text-xs text-gray-400">
                                            {{ __('Switch Teams') }}
                                        </div>

                                        @foreach (Auth::user()->allTeams() as $team)
                                            <x-switchable-team :team="$team" />
                                        @endforeach
                                    @endif
                                </div>
                            </x-slot>
                        </x-dropdown>
                    </div>
                @endif

                <!-- Settings Dropdown -->
                <div class="ms-3 relative">
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
                                <button class="flex text-sm border-2 border-transparent rounded-full focus:outline-none focus:border-gray-300 transition">
                                    <img class="size-8 rounded-full object-cover" src="{{ Auth::user()->profile_photo_url }}" alt="{{ Auth::user()->name }}" />
                                </button>
                            @else
                                <span class="inline-flex rounded-md">
                                    <button type="button" class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none focus:bg-gray-50 active:bg-gray-50 transition ease-in-out duration-150">
                                        {{ Auth::user()->name }}

                                        <svg class="ms-2 -me-0.5 size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    </button>
                                </span>
                            @endif
                        </x-slot>

                        <x-slot name="content">
                            <!-- Account Management -->
                            <div class="block px-4 py-2 text-xs text-gray-400">
                                {{ __('Manage Account') }}
                            </div>

                            <x-dropdown-link href="{{ route('profile.show') }}">
                                {{ __('Profile') }}
                            </x-dropdown-link>

                            @if (Laravel\Jetstream\Jetstream::hasApiFeatures())
                                <x-dropdown-link href="{{ route('api-tokens.index') }}">
                                    {{ __('API Tokens') }}
                                </x-dropdown-link>
                            @endif

                            <div class="border-t border-gray-200"></div>

                            <!-- Authentication -->
                            <form method="POST" action="{{ route('logout') }}" x-data>
                                @csrf

                                <x-dropdown-link href="{{ route('logout') }}"
                                         @click.prevent="$root.submit();">
                                    {{ __('Log Out') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="size-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link href="{{ route('dashboard') }}" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>

            hasPermission('ptba.read'))
            <x-responsive-nav-link href="{{ route('ptba.index') }}" :active="request()->routeIs('ptba.*')">{{ __('repes.nav.ptba') }}</x-responsive-nav-link>
            <x-responsive-nav-link href="{{ route('activites.index') }}" :active="request()->routeIs('activites.*')">{{ __('repes.nav.activities') }}</x-responsive-nav-link>
            @endif
            @if (auth()->user()->hasPermission('indicators.read'))
            <x-responsive-nav-link href="{{ route('indicateurs.index') }}" :active="request()->routeIs('indicateurs.*')">{{ __('repes.nav.indicators') }}</x-responsive-nav-link>
            @endif
            @if (auth()->user()->hasPermission('reports.read'))
            <x-responsive-nav-link href="{{ route('reports.index') }}" :active="request()->routeIs('reports.*')">{{ __('repes.nav.reports') }}</x-responsive-nav-link>
            @endif
            @if (auth()->user()->hasPermission('documents.read'))
            <x-responsive-nav-link href="{{ route('documents.index') }}" :active="request()->routeIs('documents.*')">{{ __('repes.nav.documents') }}</x-responsive-nav-link>
            @endif
            @if (auth()->user()->hasPermission('meetings.read'))
            <x-responsive-nav-link href="{{ route('meetings.index') }}" :active="request()->routeIs('meetings.*')">{{ __('repes.nav.meetings') }}</x-responsive-nav-link>
            @endif
            @if (auth()->user()->hasPermission('budget.read') && \App\Support\Repes::enabled('budget'))
            <x-responsive-nav-link href="{{ route('budget.index') }}" :active="request()->routeIs('budget.*')">{{ __('repes.nav.budget') }}</x-responsive-nav-link>
            @endif
            @if (auth()->user()->hasPermission('parliamentary.access') && \App\Support\Repes::enabled('parliamentary.space'))
            <x-responsive-nav-link href="{{ route('parliament.index') }}" :active="request()->routeIs('parliament.*')">{{ __('repes.nav.parliament') }}</x-responsive-nav-link>
            @endif
            @if (auth()->user()->hasPermission('ai.use'))
            <x-responsive-nav-link href="{{ route('ai.index') }}" :active="request()->routeIs('ai.*')">{{ __('repes.nav.ai') }}</x-responsive-nav-link>
            @endif
            @if (auth()->user()->hasPermission('imports.manage'))
            <x-responsive-nav-link href="{{ route('import-export.index') }}" :active="request()->routeIs('import-export.*')">{{ __('repes.nav.import_export') }}</x-responsive-nav-link>
            @endif
            @if (auth()->user()->hasPermission('surveillance.validate') && \App\Support\Repes::enabled('surveillance'))
            <x-responsive-nav-link href="{{ route('surveillance.index') }}" :active="request()->routeIs('surveillance.*')">{{ __('repes.nav.surveillance') }}</x-responsive-nav-link>
            @endif
            <x-responsive-nav-link href="{{ route('notifications.index') }}" :active="request()->routeIs('notifications.*')">{{ __('repes.nav.notifications') }}</x-responsive-nav-link>
            @if (auth()->user()->hasPermission('partners.read'))
            <x-responsive-nav-link href="{{ route('partners.index') }}" :active="request()->routeIs('partners.*')">{{ __('repes.nav.partners') }}</x-responsive-nav-link>
            @endif
            @if (auth()->user()->hasPermission('content.manage'))
            <x-responsive-nav-link href="{{ route('admin.content.index') }}" :active="request()->routeIs('admin.content.*')">{{ __('repes.nav.content') }}</x-responsive-nav-link>
            @endif
            @if (auth()->user()->hasPermission('users.manage'))
            <x-responsive-nav-link href="{{ route('admin.users.index') }}" :active="request()->routeIs('admin.users.*')">
            {{ __('repes.nav.users') }}
            </x-responsive-nav-link>
            @endif
            @if (auth()->user()->hasPermission('audit.view'))
            <x-responsive-nav-link href="{{ route('admin.audit-logs.index') }}" :active="request()->routeIs('admin.audit-logs.*')">
            {{ __('repes.nav.audit') }}
            </x-responsive-nav-link>
            @endif
            <x-responsive-nav-link href="{{ route('locale.switch', ['locale' => app()->getLocale() === 'fr' ? 'en' : 'fr']) }}">
            {{ app()->getLocale() === 'fr' ? 'EN' : 'FR' }}
            </x-responsive-nav-link>        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="flex items-center px-4">
                @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
                    <div class="shrink-0 me-3">
                        <img class="size-10 rounded-full object-cover" src="{{ Auth::user()->profile_photo_url }}" alt="{{ Auth::user()->name }}" />
                    </div>
                @endif

                <div>
                    <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                    <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
                </div>
            </div>

            <div class="mt-3 space-y-1">
                <!-- Account Management -->
                <x-responsive-nav-link href="{{ route('profile.show') }}" :active="request()->routeIs('profile.show')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                @if (Laravel\Jetstream\Jetstream::hasApiFeatures())
                    <x-responsive-nav-link href="{{ route('api-tokens.index') }}" :active="request()->routeIs('api-tokens.index')">
                        {{ __('API Tokens') }}
                    </x-responsive-nav-link>
                @endif

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}" x-data>
                    @csrf

                    <x-responsive-nav-link href="{{ route('logout') }}"
                                   @click.prevent="$root.submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>

                <!-- Team Management -->
                @if (Laravel\Jetstream\Jetstream::hasTeamFeatures())
                    <div class="border-t border-gray-200"></div>

                    <div class="block px-4 py-2 text-xs text-gray-400">
                        {{ __('Manage Team') }}
                    </div>

                    <!-- Team Settings -->
                    <x-responsive-nav-link href="{{ route('teams.show', Auth::user()->currentTeam->id) }}" :active="request()->routeIs('teams.show')">
                        {{ __('Team Settings') }}
                    </x-responsive-nav-link>

                    @can('create', Laravel\Jetstream\Jetstream::newTeamModel())
                        <x-responsive-nav-link href="{{ route('teams.create') }}" :active="request()->routeIs('teams.create')">
                            {{ __('Create New Team') }}
                        </x-responsive-nav-link>
                    @endcan

                    <!-- Team Switcher -->
                    @if (Auth::user()->allTeams()->count() > 1)
                        <div class="border-t border-gray-200"></div>

                        <div class="block px-4 py-2 text-xs text-gray-400">
                            {{ __('Switch Teams') }}
                        </div>

                        @foreach (Auth::user()->allTeams() as $team)
                            <x-switchable-team :team="$team" component="responsive-nav-link" />
                        @endforeach
                    @endif
                @endif
            </div>
        </div>
    </div>
</nav>
