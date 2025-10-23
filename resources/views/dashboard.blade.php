<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Account Information Card -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6 text-gray-900">
                    <h3 class="text-lg font-semibold mb-4">Account Information</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <p class="text-sm text-gray-600">Account Number</p>
                            <p class="font-semibold">{{ $account->account_number }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Current Balance</p>
                            <p class="font-semibold text-2xl text-green-600">${{ number_format($account->balance, 2) }}</p>
                            <!-- Hidden element for test assertions -->
                            <span class="hidden" data-testid="balance">{{ (int)$account->balance }}</span>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Account Status</p>
                            <p class="font-semibold">
                                <span class="px-2 py-1 text-xs rounded-full {{ $account->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                    {{ ucfirst($account->status) }}
                                </span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6 text-gray-900">
                    <h3 class="text-lg font-semibold mb-4">Quick Actions</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <a href="{{ route('deposit.create') }}" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded text-center">
                            Make Deposit
                        </a>
                        <a href="{{ route('transfer.create') }}" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded text-center">
                            Transfer Funds
                        </a>
                    </div>
                </div>
            </div>

            <!-- Recent Transactions -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <h3 class="text-lg font-semibold mb-4">Recent Transactions</h3>
                    @if($transactions->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full table-auto">
                                <thead>
                                    <tr class="bg-gray-50">
                                        <th class="px-4 py-2 text-left">Date</th>
                                        <th class="px-4 py-2 text-left">Type</th>
                                        <th class="px-4 py-2 text-left">Amount</th>
                                        <th class="px-4 py-2 text-left">Description</th>
                                        <th class="px-4 py-2 text-left">Balance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($transactions as $transaction)
                                        <tr class="border-b border-gray-200">
                                            <td class="px-4 py-2">{{ $transaction->created_at->format('M d, Y H:i') }}</td>
                                            <td class="px-4 py-2">
                                                <span class="px-2 py-1 text-xs rounded-full {{ $transaction->type === 'deposit' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800' }}">
                                                    {{ ucfirst($transaction->type) }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-2 {{ $transaction->type === 'deposit' ? 'text-green-600' : 'text-blue-600' }}">
                                                {{ $transaction->type === 'deposit' ? '+' : '-' }}${{ number_format($transaction->amount, 2) }}
                                            </td>
                                            <td class="px-4 py-2">{{ $transaction->description }}</td>
                                            <td class="px-4 py-2">${{ number_format($transaction->balance_after, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if($transactions->hasPages())
                            <div class="mt-4">
                                {{ $transactions->links() }}
                            </div>
                        @endif
                    @else
                        <p class="text-gray-500">No transactions yet. Start by making a deposit!</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
