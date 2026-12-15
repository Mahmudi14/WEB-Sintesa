@extends('pages.layout.auth')

@section('title', 'Masuk Admin')

@section('content')

@php
$loginErrors = collect($errors->getMessages())
->except(['email', 'password', 'remember'])
->flatten()
->unique()
->values();

$emailError = $errors->has('email');
$passwordError = $errors->has('password');
$rememberError = $errors->has('remember');
@endphp

<main class="sa-layout">

    <section class="sa-brand-panel">

        <div class="sa-brand-decoration"></div>

        <a href="{{ route('beranda') }}" class="sa-brand">

            <div class="sa-brand-logo">

                <img src="{{ asset('images/logo-sintesa.png') }}" alt="" width="58" height="58">

            </div>

            <div class="sa-brand-copy">

                <strong>SINTESA<span>.</span></strong>

                <small>
                    Sistem Informasi Terpadu<br>
                    Statistik Sosial
                </small>

            </div>

        </a>

        <div class="sa-brand-content">

            <p class="sa-kicker">
                <span></span>
                Administration Portal
            </p>

            <h1>
                Kelola data.<br>
                Sajikan <span>informasi.</span>
            </h1>

            <p class="sa-description">
                Sistem pengelolaan informasi statistik sosial
                yang terintegrasi, akurat, dan mudah diakses
                untuk mendukung pembangunan Sulawesi Barat.
            </p>

            <div class="sa-visual" aria-hidden="true">

                <svg viewBox="0 0 440 180" fill="none">

                    <g stroke="currentColor" opacity=".12">

                        <path d="M0 45H440" />
                        <path d="M0 90H440" />
                        <path d="M0 135H440" />
                        <path d="M0 179H440" />

                    </g>

                    <g fill="#5F9598">

                        <rect x="12" y="116" width="30" height="63" rx="5" opacity=".3" />

                        <rect x="67" y="93" width="30" height="86" rx="5" opacity=".4" />

                        <rect x="122" y="106" width="30" height="73" rx="5" opacity=".45" />

                        <rect x="177" y="65" width="30" height="114" rx="5" opacity=".5" />

                        <rect x="232" y="80" width="30" height="99" rx="5" opacity=".6" />

                        <rect x="287" y="38" width="30" height="141" rx="5" opacity=".7" />

                        <rect x="342" y="60" width="30" height="119" rx="5" opacity=".8" />

                        <rect x="397" y="16" width="30" height="163" rx="5" opacity=".95" />

                    </g>

                    <path d="M27 100 L82 73 L137 86
                            L192 45 L247 59 L302 25
                            L357 40 L412 5" stroke="#B2D9D7" stroke-width="3" stroke-linecap="round"
                        stroke-linejoin="round" />

                    <g fill="#B2D9D7">

                        <circle cx="27" cy="100" r="4" />
                        <circle cx="82" cy="73" r="4" />
                        <circle cx="137" cy="86" r="4" />
                        <circle cx="192" cy="45" r="4" />
                        <circle cx="247" cy="59" r="4" />
                        <circle cx="302" cy="25" r="4" />
                        <circle cx="357" cy="40" r="4" />
                        <circle cx="412" cy="5" r="4" />

                    </g>

                </svg>

            </div>

        </div>

        <div class="sa-institution">

            <div class="sa-institution-logo">

                <img src="{{ asset('images/logo-bps.png') }}" alt="Logo BPS" width="48" height="48">

            </div>

            <div>

                <strong>BPS Provinsi Sulawesi Barat</strong>

                <small>Statistik Sosial</small>

            </div>

        </div>

    </section>

    <section class="sa-form-panel">

        <div class="sa-form-container">

            <a href="{{ route('beranda') }}" class="sa-back">

                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">

                    <path d="M19 12H5m7-7-7 7 7 7" />

                </svg>

                Kembali ke portal

            </a>

            <div class="sa-form-heading">

                <h2>Masuk Admin<span>.</span></h2>

                <p>
                    Masuk menggunakan akun yang telah
                    terdaftar untuk mengakses panel admin.
                </p>

            </div>

            <x-ui.alert />

            @if ($loginErrors->isNotEmpty())

            <div class="sa-alert" role="alert">

                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">

                    <circle cx="12" cy="12" r="9" />

                    <path d="M12 7v6m0 3h.01" />

                </svg>

                <div>

                    <strong>Login belum berhasil</strong>

                    @foreach ($loginErrors as $error)

                    <p>{{ $error }}</p>

                    @endforeach

                </div>

            </div>

            @endif

            <form action="{{ route('login.authenticate') }}" method="POST" class="sa-form"
                x-data="{ showPassword: false }">

                @csrf

                <div class="sa-field">

                    <label for="email">Alamat email</label>

                    <div @class([ 'sa-input-wrap' , 'is-invalid'=> $emailError,
                        ])>

                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                            aria-hidden="true">

                            <rect x="3" y="5" width="18" height="14" rx="3" />

                            <path d="m3 7 9 6 9-6" />

                        </svg>

                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                            placeholder="nama@bps.go.id" autocomplete="username"
                            aria-invalid="{{ $emailError ? 'true' : 'false' }}"
                            aria-describedby="{{ $emailError ? 'email-error' : '' }}" required autofocus>

                    </div>

                    <x-ui.field-error field="email" id="email-error" />

                </div>

                <div class="sa-field">

                    <label for="password">Kata sandi</label>

                    <div @class([ 'sa-input-wrap' , 'is-invalid'=> $passwordError,
                        ])>

                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                            aria-hidden="true">

                            <rect x="5" y="10" width="14" height="11" rx="3" />

                            <path d="M8 10V7a4 4 0 0 1 8 0v3" />

                        </svg>

                        <input type="password" id="password" name="password"
                            x-bind:type="showPassword ? 'text' : 'password'" placeholder="Masukkan kata sandi"
                            autocomplete="current-password" aria-invalid="{{ $passwordError ? 'true' : 'false' }}"
                            aria-describedby="{{ $passwordError ? 'password-error' : '' }}" required>

                        <button class="sa-password-toggle" type="button" x-on:click="showPassword = !showPassword"
                            x-bind:aria-label="showPassword
                                ? 'Sembunyikan kata sandi'
                                : 'Tampilkan kata sandi'" aria-controls="password">

                            <svg x-show="!showPassword" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.7" aria-hidden="true">

                                <path d="M2 12s3.6-7 10-7
                                    10 7 10 7
                                    -3.6 7-10 7
                                    -10-7-10-7Z" />

                                <circle cx="12" cy="12" r="3" />

                            </svg>

                            <svg x-cloak x-show="showPassword" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.7" aria-hidden="true">

                                <path d="m3 3 18 18" />

                                <path d="M10.6 5.1A12 12 0 0 1
                                    12 5c6.4 0 10 7 10 7
                                    a18 18 0 0 1-3 3.8" />

                                <path d="M6.2 6.2C3.5 8.4 2 12 2 12
                                    s3.6 7 10 7c1.9 0 3.6-.6
                                    5-1.5" />

                            </svg>

                        </button>

                    </div>

                    <x-ui.field-error field="password" id="password-error" />

                </div>

                <div class="sa-form-options">

                    <label class="sa-remember">

                        <input type="checkbox" name="remember" value="1"
                            aria-invalid="{{ $rememberError ? 'true' : 'false' }}"
                            aria-describedby="{{ $rememberError ? 'remember-error' : '' }}" @checked(old('remember'))>

                        <span>Ingat saya</span>

                    </label>

                </div>

                <x-ui.field-error field="remember" id="remember-error" />

                <button type="submit" class="sa-submit">

                    Masuk ke Panel Admin

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">

                        <path d="M5 12h14m-7-7 7 7-7 7" />

                    </svg>

                </button>

            </form>

            <div class="sa-security">

                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">

                    <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11" />

                    <path d="m9 12 2 2 4-4" />

                </svg>

                Akses khusus pengguna berwenang

            </div>

        </div>

        <footer class="sa-footer">

            &copy; {{ now()->year }}
            BPS Provinsi Sulawesi Barat

        </footer>

    </section>

</main>

@endsection