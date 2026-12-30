@php
    $user = auth()->user();
    $activeCompany = cookie('active-fiscal-year-id')
        ? config('active-company-name') . ' - ' . localizeNumber(config('active-company-fiscal-year'))
        : __('Please Select a Company');
@endphp

{{--
    Workspace toolbar: the drawer toggle sits on the start side and the dark
    mode switch, company switcher and user menu sit on the end side.
--}}
<header class="sticky top-0 z-30 w-full border-b border-base-200 bg-base-100/90 backdrop-blur-md">
    <div id="components-header-1" class="navbar mx-auto flex min-h-14 w-full max-w-[1430px] items-center justify-between gap-2 px-3">
        <div id="components-header-2" class="flex min-w-0 shrink-0 items-center gap-1">
            <label for="workspace-drawer" class="drawer-button btn btn-ghost btn-square btn-sm xl:hidden"
                aria-label="{{ __('Menu') }}" aria-controls="workspace-mobile-menu">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6.5h16M4 12h16M4 17.5h16" />
                </svg>
            </label>
        </div>

        <nav class="min-w-0" aria-label="{{ __('User menu') }}">
            <ul class="app-main-menu menu menu-horizontal flex shrink-0 flex-nowrap items-center gap-0.5 px-1"
                data-main-menu>
                <li>
                    <label class="swap swap-rotate btn btn-ghost btn-square btn-sm" title="{{ __('Dark mode') }}"
                        aria-label="{{ __('Dark mode') }}">
                        <input type="checkbox" value="dark" class="theme-controller" />

                        <svg class="swap-off h-5 w-5 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path d="M5.64,17l-.71.71a1,1,0,0,0,0,1.41,1,1,0,0,0,1.41,0l.71-.71A1,1,0,0,0,5.64,17ZM5,12a1,1,0,0,0-1-1H3a1,1,0,0,0,0,2H4A1,1,0,0,0,5,12Zm7-7a1,1,0,0,0,1-1V3a1,1,0,0,0-2,0V4A1,1,0,0,0,12,5ZM5.64,7.05a1,1,0,0,0,.7.29,1,1,0,0,0,.71-.29,1,1,0,0,0,0-1.41l-.71-.71A1,1,0,0,0,4.93,6.34Zm12,.29a1,1,0,0,0,.7-.29l.71-.71A1,1,0,1,0,17,5.64a1,1,0,0,0,0,1.41A1,1,0,0,0,17.66,7.34ZM21,11H20a1,1,0,0,0,0,2h1a1,1,0,0,0,0-2Zm-9,8a1,1,0,0,0-1,1v1a1,1,0,0,0,2,0V20A1,1,0,0,0,12,19ZM18.36,17A1,1,0,0,0,17,18.36l.71.71a1,1,0,0,0,1.41,0,1,1,0,0,0,0-1.41ZM12,6.5A5.5,5.5,0,1,0,17.5,12,5.51,5.51,0,0,0,12,6.5Zm0,9A3.5,3.5,0,1,1,15.5,12,3.5,3.5,0,0,1,12,15.5Z" />
                        </svg>

                        <svg class="swap-on h-5 w-5 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path d="M21.64,13a1,1,0,0,0-1.05-.14,8.05,8.05,0,0,1-3.37.73A8.15,8.15,0,0,1,9.08,5.49a8.59,8.59,0,0,1,.25-2A1,1,0,0,0,8,2.36,10.14,10.14,0,1,0,22,14.05,1,1,0,0,0,21.64,13Zm-9.5,6.69A8.14,8.14,0,0,1,7.08,5.22v.27A10.15,10.15,0,0,0,17.22,15.63a9.79,9.79,0,0,0,2.1-.22A8.11,8.11,0,0,1,12.14,19.73Z" />
                        </svg>
                    </label>
                </li>

                <li>
                    <details class="app-main-menu-dropdown" data-main-menu-dropdown>
                        <summary class="whitespace-nowrap" title="{{ $activeCompany }}"
                            aria-label="{{ $activeCompany }}">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M19 21V5a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5m3 0h1m-4-8h1m-1-4h1m4 4h1m-1-4h1M9 3v18" />
                            </svg>
                            <span class="hidden max-w-56 truncate text-sm font-medium md:inline">{{ $activeCompany }}</span>
                        </summary>
                        <ul
                            class="app-main-menu-panel z-50 w-auto min-w-full max-w-[calc(100vw-2rem)] p-2 text-sm ltr:right-0 rtl:left-0 md:w-max">
                            <li class="menu-title">
                                <span class="block truncate text-xs font-semibold">{{ __('Company') }}</span>
                            </li>
                            @foreach ($user->fiscalYears()->with('company:id,name')->get() as $fiscalYear)
                                <li>
                                    <a href="{{ route('change-company', ['company' => $fiscalYear]) }}" data-spa="false"
                                        title="{{ $fiscalYear->company->name . ' - ' . localizeNumber($fiscalYear->year) }}"
                                        class="whitespace-nowrap">{{ $fiscalYear->company->name . ' - ' . localizeNumber($fiscalYear->year) }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                </li>

                <li>
                    <details class="app-main-menu-dropdown" data-main-menu-dropdown>
                        <summary class="whitespace-nowrap" title="{{ $user->name }}" aria-label="{{ $user->name }}">
                            <span
                                class="grid h-7 w-7 place-items-center rounded-full bg-primary/10 text-[11px] font-bold text-primary">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                            <span class="hidden max-w-40 truncate text-sm font-medium md:inline">{{ $user->name }}</span>
                        </summary>
                        <ul
                            class="app-main-menu-panel z-50 w-auto min-w-full max-w-[calc(100vw-2rem)] p-2 text-sm ltr:right-0 rtl:left-0 md:w-max">
                            <li class="menu-title">
                                <span class="block truncate text-xs font-semibold text-base-content">{{ $user->name }}</span>
                                <span
                                    class="mt-0.5 block truncate text-[11px] font-normal text-base-content/60">{{ $user->mobile ?: $user->email }}</span>
                            </li>
                            @can('api-tokens.index')
                                <li><a href="{{ route('api-tokens.index') }}" class="whitespace-nowrap">{{ __('API Tokens') }}</a></li>
                            @endcan
                            @if ($user->employee && $user->can('employee-portal.dashboard'))
                                <li><a href="{{ route('employee-portal.employee.show') }}"
                                        class="whitespace-nowrap">{{ __('My Information') }}</a></li>
                            @endif
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit"
                                        class="w-full whitespace-nowrap text-start">{{ __('Logout') }}</button>
                                </form>
                            </li>
                        </ul>
                    </details>
                </li>
            </ul>
        </nav>
    </div>

    <x-impersonation-banner within-sticky-header />
</header>
