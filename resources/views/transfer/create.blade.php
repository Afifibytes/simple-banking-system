<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Transfer Money') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="max-w-md mx-auto">
                        <div class="text-center mb-8">
                            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-blue-100">
                                <svg class="h-6 w-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                                </svg>
                            </div>
                            <h3 class="mt-4 text-lg font-medium text-gray-900">Transfer Money</h3>
                            <p class="mt-2 text-sm text-gray-500">
                                Send money to another account instantly
                            </p>
                        </div>

                        <!-- Account Info -->
                        <div class="bg-gray-50 p-4 rounded-lg mb-6">
                            <h4 class="font-medium text-gray-900 mb-2">Your Account</h4>
                            <div class="text-sm text-gray-600">
                                <p><span class="font-medium">Account Number:</span> {{ $account->account_number }}</p>
                                <p><span class="font-medium">Available Balance:</span> ${{ number_format($account->balance, 2) }}</p>
                                <p><span class="font-medium">Status:</span> 
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        {{ ucfirst($account->status) }}
                                    </span>
                                </p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('transfer.store') }}">
                            @csrf
                            
                            <!-- Destination Account -->
                            <div class="mb-4">
                                <x-input-label for="to_account_number" :value="__('Destination Account Number')" />
                                <x-text-input id="to_account_number" class="block mt-1 w-full" type="text" name="to_account_number" 
                                            :value="old('to_account_number')" required autofocus maxlength="10"
                                            placeholder="1234567890" />
                                <x-input-error :messages="$errors->get('to_account_number')" class="mt-2" />
                                <p class="mt-1 text-sm text-gray-500">Enter the 10-digit account number</p>
                            </div>

                            <!-- Amount -->
                            <div class="mb-4">
                                <x-input-label for="amount" :value="__('Amount')" />
                                <x-text-input id="amount" class="block mt-1 w-full" type="number" name="amount" 
                                            :value="old('amount')" required step="0.01" min="0.01" max="1000000"
                                            placeholder="0.00" />
                                <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                                <p class="mt-1 text-sm text-gray-500">
                                    Minimum: $0.01, Maximum: $1,000,000.00 
                                    <span class="text-blue-600">(Available: ${{ number_format($account->balance, 2) }})</span>
                                </p>
                            </div>

                            <!-- Description -->
                            <div class="mb-6">
                                <x-input-label for="description" :value="__('Description (Optional)')" />
                                <x-text-input id="description" class="block mt-1 w-full" type="text" name="description" 
                                            :value="old('description')" maxlength="255"
                                            placeholder="e.g., Payment for services, Gift, etc." />
                                <x-input-error :messages="$errors->get('description')" class="mt-2" />
                                <p class="mt-1 text-sm text-gray-500">Optional description for your records</p>
                            </div>

                            <!-- Warning Notice -->
                            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg class="h-5 w-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-sm font-medium text-yellow-800">
                                            Important Notice
                                        </h3>
                                        <div class="mt-2 text-sm text-yellow-700">
                                            <ul class="list-disc list-inside space-y-1">
                                                <li>Please verify the destination account number carefully</li>
                                                <li>Transfers are processed immediately and cannot be reversed</li>
                                                <li>Ensure you have sufficient balance for the transfer</li>
                                                <li>You cannot transfer money to your own account</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between">
                                <a href="{{ route('dashboard') }}" class="text-sm text-gray-600 hover:text-gray-900">
                                    ← Back to Dashboard
                                </a>
                                
                                <x-primary-button>
                                    {{ __('Transfer Money') }}
                                </x-primary-button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
