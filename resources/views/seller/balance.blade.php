@extends('layouts.app')

@section('title', __('seller.balance_title'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">{{ __('seller.balance_title') }}</h1>
                <p class="text-sm text-[var(--text-secondary)]">{{ __('seller.balance_subtitle') }}</p>
            </div>
            <a href="{{ route('seller.dashboard') }}" class="btn-secondary px-4 py-2 text-xs self-start">
                {{ __('app.nav.seller_dashboard') }}
            </a>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="surface-card rounded-2xl p-5 space-y-1">
                <p class="text-xs text-[var(--text-secondary)]">{{ __('seller.metrics.receivable_balance') }}</p>
                <p class="text-2xl font-bold font-mono text-[#D97706] dark:text-[#E5A93C]">
                    Rp{{ number_format($seller->receivable_balance, 0, ',', '.') }}
                </p>
                <p class="text-xs text-[var(--text-secondary)]">{{ __('seller.metrics.receivable_hint') }}</p>
            </div>
            <div class="surface-card rounded-2xl p-5 space-y-1">
                <p class="text-xs text-[var(--text-secondary)]">{{ __('seller.metrics.total_withdrawn') }}</p>
                <p class="text-2xl font-bold font-mono">
                    Rp{{ number_format($seller->total_withdrawn, 0, ',', '.') }}
                </p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-12">
            <section class="lg:col-span-5 surface-card rounded-2xl p-6 space-y-4 self-start">
                <div class="space-y-1">
                    <h2 class="text-lg font-semibold">{{ __('seller.withdraw_form_title') }}</h2>
                    <p class="text-xs text-[var(--text-secondary)]">{{ __('seller.withdraw_min_note') }}</p>
                </div>

                <form method="POST" action="{{ route('seller.balance.withdraw') }}" class="space-y-4">
                    @csrf
                    <x-honeypot />
                    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

                    <div>
                        <label for="amount" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('seller.withdraw_amount') }}</label>
                        <input id="amount" type="number" name="amount" min="50000" max="{{ $seller->receivable_balance }}" step="1000"
                               value="{{ old('amount') }}" required class="input-field font-mono">
                    </div>

                    <div>
                        <label for="bank_name" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('seller.bank_name') }}</label>
                        <input id="bank_name" type="text" name="bank_name" value="{{ old('bank_name', $seller->bank_name) }}" required class="input-field">
                    </div>

                    <div>
                        <label for="bank_account_number" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('seller.bank_account_number') }}</label>
                        <input id="bank_account_number" type="text" name="bank_account_number" value="{{ old('bank_account_number', $seller->bank_account_number) }}" required class="input-field font-mono">
                    </div>

                    <div>
                        <label for="bank_account_holder" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('seller.bank_account_holder') }}</label>
                        <input id="bank_account_holder" type="text" name="bank_account_holder" value="{{ old('bank_account_holder', $seller->bank_account_holder) }}" required class="input-field">
                    </div>

                    <div>
                        <label for="notes" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('seller.withdraw_notes') }}</label>
                        <input id="notes" type="text" name="notes" value="{{ old('notes') }}" class="input-field">
                    </div>

                    <button type="submit" class="btn-accent w-full py-2.5 text-sm cursor-pointer">
                        {{ __('seller.withdraw_submit') }}
                    </button>
                </form>
            </section>

            <section class="lg:col-span-7 surface-card rounded-2xl p-6 space-y-4">
                <h2 class="text-lg font-semibold">{{ __('seller.ledger_title') }}</h2>

                <div class="space-y-3">
                    @forelse ($transactions as $trx)
                        <div class="surface-elevated rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                            <div class="space-y-1">
                                <p class="font-medium text-sm">{{ $trx->description }}</p>
                                <p class="font-mono text-[var(--text-secondary)]">
                                    {{ $trx->reference_code }} &middot; {{ strtoupper($trx->bucket) }} &middot; {{ strtoupper($trx->status) }}
                                </p>
                            </div>
                            <div class="sm:text-right font-mono">
                                <p class="text-sm font-bold {{ $trx->direction === 'credit' ? 'text-emerald-500' : 'text-amber-500' }}">
                                    {{ $trx->direction === 'credit' ? '+' : '-' }}Rp{{ number_format($trx->amount, 0, ',', '.') }}
                                </p>
                                <p class="text-[11px] text-[var(--text-secondary)]">
                                    Rp{{ number_format($trx->balance_before, 0, ',', '.') }} &rarr; Rp{{ number_format($trx->balance_after, 0, ',', '.') }}
                                </p>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-[var(--text-secondary)]">{{ __('seller.no_transactions') }}</p>
                    @endforelse
                </div>

                <div>
                    {{ $transactions->links() }}
                </div>
            </section>
        </div>
    </div>
@endsection
